<?php
// Пользователи, сессии и хранилище data/users.json.
// В users.json учётные данные (логин + хэш пароля) лежат зашифрованными (AES-256-GCM),
// а тема и библиотека игр — открытым текстом. Ключ шифрования создаётся при первом запуске в data/secret.key.
// Подключайте этот файл в самом начале страницы, до любого вывода (нужен session_start).
require_once __DIR__ . '/config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

const DATA_DIR   = __DIR__ . '/data';
const USERS_FILE = DATA_DIR . '/users.json';
const KEY_FILE   = DATA_DIR . '/secret.key';

function data_init(): void {
    if (!is_dir(DATA_DIR)) @mkdir(DATA_DIR, 0700, true);
    $ht = DATA_DIR . '/.htaccess';
    if (!is_file($ht)) @file_put_contents($ht, "Require all denied\n");   // Apache; на nginx закройте /data в конфиге
    if (!is_file(KEY_FILE)) @file_put_contents(KEY_FILE, base64_encode(random_bytes(32)), LOCK_EX);
}

function secret_key(): string {
    static $k = null;
    if ($k === null) {
        data_init();
        $k = base64_decode(trim((string)@file_get_contents(KEY_FILE)));
        if (strlen($k) !== 32) throw new RuntimeException('Повреждён data/secret.key');
    }
    return $k;
}

function enc(array $v): string {
    $iv = random_bytes(12);
    $c = openssl_encrypt(json_encode($v, JSON_UNESCAPED_UNICODE), 'aes-256-gcm', secret_key(), OPENSSL_RAW_DATA, $iv, $tag);
    return base64_encode($iv . $tag . $c);
}

function dec(string $s): ?array {
    $b = base64_decode($s, true);
    if ($b === false || strlen($b) < 29) return null;
    $j = openssl_decrypt(substr($b, 28), 'aes-256-gcm', secret_key(), OPENSSL_RAW_DATA, substr($b, 0, 12), substr($b, 12, 16));
    $a = $j === false ? null : json_decode($j, true);
    return is_array($a) ? $a : null;
}

// Ключ записи в users.json: HMAC от логина, чтобы сам логин в файле не светился
function uid(string $login): string {
    return hash_hmac('sha256', mb_strtolower(trim($login), 'UTF-8'), secret_key());
}

function db_read(): array {
    if (!is_file(USERS_FILE)) return ['users' => []];
    $h = fopen(USERS_FILE, 'r');
    if (!$h) return ['users' => []];
    flock($h, LOCK_SH);
    $db = json_decode(stream_get_contents($h), true);
    flock($h, LOCK_UN); fclose($h);
    return is_array($db) && is_array($db['users'] ?? null) ? $db : ['users' => []];
}

// Читает, меняет и записывает users.json под блокировкой. $fn получает базу по ссылке.
function db_update(callable $fn) {
    data_init();
    $h = fopen(USERS_FILE, 'c+');
    if (!$h) throw new RuntimeException('Не удалось открыть data/users.json');
    flock($h, LOCK_EX);
    $db = json_decode(stream_get_contents($h), true);
    if (!is_array($db) || !is_array($db['users'] ?? null)) $db = ['users' => []];
    $res = $fn($db);
    rewind($h); ftruncate($h, 0);
    fwrite($h, json_encode($db, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    fflush($h); flock($h, LOCK_UN); fclose($h);
    return $res;
}

function start_session(string $id): void {
    session_regenerate_id(true);
    $_SESSION['uid'] = $id;
}

// Возвращает текст ошибки или null при успехе (пользователь сразу входит в аккаунт)
function register_user(string $login, string $pass, string $theme): ?string {
    $login = trim($login);
    if (!preg_match('/^[\p{L}\p{N}_.\-]{3,32}$/u', $login)) return 'Логин: от 3 до 32 символов — буквы, цифры, «_», «.» или «-».';
    if (strlen($pass) < 6) return 'Пароль должен быть не короче 6 символов.';
    if (strlen($pass) > 200) return 'Пароль слишком длинный.';
    $theme = $theme === 'light' ? 'light' : 'dark';
    $id = uid($login);
    $err = db_update(function (array &$db) use ($id, $login, $pass, $theme) {
        if (isset($db['users'][$id])) return 'Пользователь с таким логином уже существует.';
        $db['users'][$id] = [
            'cred'    => enc(['login' => $login, 'hash' => password_hash($pass, PASSWORD_DEFAULT)]),
            'theme'   => $theme,
            'library' => [],
            'favorites' => [],
        ];
        return null;
    });
    if ($err) return $err;
    start_session($id);
    return null;
}

function login_user(string $login, string $pass): ?string {
    $id = uid($login);
    $e = db_read()['users'][$id] ?? null;
    $c = $e ? dec($e['cred'] ?? '') : null;
    if (!$c || !password_verify($pass, $c['hash'] ?? '')) { usleep(400000); return 'Неверный логин или пароль.'; }
    start_session($id);
    return null;
}

function logout_user(): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 3600, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

// ['uid','login','theme','library'] или null, если не вошли
function current_user(): ?array {
    static $u = false;
    if ($u !== false) return $u;
    $u = null;
    $id = $_SESSION['uid'] ?? null;
    if ($id) {
        $e = db_read()['users'][$id] ?? null;
        $c = $e ? dec($e['cred'] ?? '') : null;
        if ($c) $u = ['uid' => $id, 'login' => $c['login'], 'theme' => ($e['theme'] ?? '') === 'light' ? 'light' : 'dark', 'library' => $e['library'] ?? [], 'favorites' => $e['favorites'] ?? []];
        else unset($_SESSION['uid']);
    }
    return $u;
}

function csrf_token(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(16)); }
function csrf_ok($t): bool { return is_string($t) && $t !== '' && hash_equals($_SESSION['csrf'] ?? '', $t); }

// Атрибуты для <html>: тема из аккаунта и CSRF-токен (читает theme.js и library.js)
function html_attrs(): string {
    $u = current_user();
    return $u ? ' data-user-theme="' . $u['theme'] . '" data-csrf="' . csrf_token() . '"' : '';
}

function in_library(array $u, int $id): bool {
    foreach ($u['library'] as $g) if ((int)$g['id'] === $id) return true;
    return false;
}

// Разрешаем возврат только на свои страницы вида game.php?id=5
function safe_next($n): string {
    return is_string($n) && preg_match('~^[a-z_]+\.php(\?[\w=&%.\-]*)?$~i', $n) ? $n : 'profile.php';
}
