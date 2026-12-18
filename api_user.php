<?php
require_once __DIR__ . '/auth.php';
header('Content-Type: application/json; charset=utf-8');

function fail(int $code, string $msg): void { http_response_code($code); echo json_encode(['error' => $msg], JSON_UNESCAPED_UNICODE); exit; }

if ($_SERVER['REQUEST_METHOD'] !== 'POST') fail(405, 'Только POST');
$u = current_user();
if (!$u) fail(401, 'Нужно войти в аккаунт');
if (!csrf_ok($_SERVER['HTTP_X_CSRF'] ?? null)) fail(403, 'Сессия устарела, обновите страницу');

$in = json_decode(file_get_contents('php://input'), true) ?: [];
$action = $in['action'] ?? '';
$uid = $u['uid'];

if ($action === 'theme') {
    $theme = $in['theme'] ?? '';
    if (!in_array($theme, ['dark', 'light'], true)) fail(400, 'Неизвестная тема');
    db_update(function (array &$db) use ($uid, $theme) { if (isset($db['users'][$uid])) $db['users'][$uid]['theme'] = $theme; });
    echo json_encode(['ok' => true]); exit;
}

$id = (int)($in['id'] ?? 0);
if ($id <= 0) fail(400, 'Неверный id игры');

if ($action === 'fav_add' || $action === 'fav_remove') {
    if ($action === 'fav_add') {
        $g = rawg("games/$id");
        if (!$g || empty($g['name'])) fail(404, 'Игра не найдена');
        $item = ['id' => $id, 'name' => $g['name'], 'image' => $g['background_image'] ?? '', 'genres' => array_values(array_map(fn($genre) => $genre['name'], $g['genres'] ?? []))];
        db_update(function (array &$db) use ($uid, $item) {
            if (!isset($db['users'][$uid])) return;
            $db['users'][$uid]['favorites'] ??= [];
            $db['users'][$uid]['library'] ??= [];

            // Любимая игра всегда должна находиться и в библиотеке.
            $inFavorites = false;
            foreach ($db['users'][$uid]['favorites'] as $x) {
                if ((int)($x['id'] ?? 0) === $item['id']) { $inFavorites = true; break; }
            }
            if (!$inFavorites) $db['users'][$uid]['favorites'][] = $item;

            $inLibrary = false;
            foreach ($db['users'][$uid]['library'] as $x) {
                if ((int)($x['id'] ?? 0) === $item['id']) { $inLibrary = true; break; }
            }
            if (!$inLibrary) {
                $item['added'] = date('Y-m-d');
                $db['users'][$uid]['library'][] = $item;
            }
        });
        echo json_encode(['ok' => true, 'in' => true]); exit;
    }
    db_update(function (array &$db) use ($uid, $id) {
        if (!isset($db['users'][$uid])) return;
        $db['users'][$uid]['favorites'] = array_values(array_filter($db['users'][$uid]['favorites'] ?? [], fn($x) => (int)$x['id'] !== $id));
    });
    echo json_encode(['ok' => true, 'in' => false]); exit;
}

if ($action === 'lib_add') {
    // название и картинку берём у RAWG, а не от клиента
    $g = rawg("games/$id");
    if (!$g || empty($g['name'])) fail(404, 'Игра не найдена');
    $item = ['id' => $id, 'name' => $g['name'], 'image' => $g['background_image'] ?? '', 'genres' => array_values(array_map(fn($genre) => $genre['name'], $g['genres'] ?? [])), 'added' => date('Y-m-d')];
    db_update(function (array &$db) use ($uid, $item) {
        if (!isset($db['users'][$uid])) return;
        foreach ($db['users'][$uid]['library'] as $x) if ((int)$x['id'] === $item['id']) return;
        $db['users'][$uid]['library'][] = $item;
    });
    echo json_encode(['ok' => true, 'in' => true]); exit;
}

if ($action === 'lib_remove') {
    db_update(function (array &$db) use ($uid, $id) {
        if (!isset($db['users'][$uid])) return;
        // Удаление из библиотеки также снимает отметку «любимая».
        $db['users'][$uid]['library'] = array_values(array_filter($db['users'][$uid]['library'] ?? [], fn($x) => (int)($x['id'] ?? 0) !== $id));
        $db['users'][$uid]['favorites'] = array_values(array_filter($db['users'][$uid]['favorites'] ?? [], fn($x) => (int)($x['id'] ?? 0) !== $id));
    });
    echo json_encode(['ok' => true, 'in' => false, 'favorite' => false]); exit;
}

fail(400, 'Неизвестное действие');
