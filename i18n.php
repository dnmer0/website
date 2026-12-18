<?php
// Перевод через бесплатный (неофициальный) endpoint Google Translate. Результаты кэшируются в файлах.
require_once __DIR__ . '/config.php';

const LANGS = ['ru' => 'Русский', 'en' => 'English', 'uk' => 'Українська', 'de' => 'Deutsch', 'fr' => 'Français',
               'es' => 'Español', 'it' => 'Italiano', 'pl' => 'Polski', 'tr' => 'Türkçe', 'zh-CN' => '中文'];

function current_lang(): string { $l = $_COOKIE['lang'] ?? 'ru'; return isset(LANGS[$l]) ? $l : 'ru'; }

function tr_call(string $text, string $to, string $from): ?string {
    $url = 'https://translate.googleapis.com/translate_a/single?client=gtx&dt=t&sl=' . urlencode($from) . '&tl=' . urlencode($to);
    $body = http_build_query(['q' => $text], '', '&');
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => $body, CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 15, CURLOPT_USERAGENT => 'Mozilla/5.0',
            CURLOPT_SSL_VERIFYPEER => !RAWG_INSECURE_SSL, CURLOPT_SSL_VERIFYHOST => RAWG_INSECURE_SSL ? 0 : 2]);
        $r = curl_exec($ch);
    } else {
        $ctx = stream_context_create([
            'http' => ['method' => 'POST', 'timeout' => 15, 'content' => $body,
                       'header' => "Content-Type: application/x-www-form-urlencoded\r\nUser-Agent: Mozilla/5.0\r\n"],
            'ssl'  => ['verify_peer' => !RAWG_INSECURE_SSL, 'verify_peer_name' => !RAWG_INSECURE_SSL]]);
        $r = @file_get_contents($url, false, $ctx);
    }
    $j = $r ? json_decode($r, true) : null;
    if (!is_array($j[0] ?? null)) return null;
    $s = '';
    foreach ($j[0] as $seg) $s .= $seg[0] ?? '';
    return $s;
}

// Переводит список строк. Для строк, которые не удалось перевести, возвращает null (их не кэшируем).
function tr_texts(array $texts, string $to, string $from = 'auto'): array {
    if (!isset(LANGS[$to])) return array_fill(0, count($texts), null);
    if ($from === $to) return array_values($texts);
    $file = sys_get_temp_dir() . '/gamelib_tr_' . $to . '.json';
    $cache = is_file($file) ? (json_decode(file_get_contents($file), true) ?: []) : [];
    $out = []; $todo = [];
    foreach (array_values($texts) as $i => $t) {
        $k = md5($t);
        if (trim($t) === '') $out[$i] = $t;
        elseif (isset($cache[$k])) $out[$i] = $cache[$k];
        else { $out[$i] = null; $todo[$i] = $t; }
    }
    $groups = []; $g = []; $len = 0;
    foreach ($todo as $i => $t) {
        if ($g && ($len + strlen($t) > 3500 || count($g) >= 40)) { $groups[] = $g; $g = []; $len = 0; }
        $g[$i] = $t; $len += strlen($t) + 1;
    }
    if ($g) $groups[] = $g;
    foreach ($groups as $g) {
        $res = tr_call(implode("\n", $g), $to, $from);
        $lines = $res === null ? null : explode("\n", $res);
        if ($lines !== null && count($lines) === count($g)) {
            $j = 0; foreach ($g as $i => $t) $out[$i] = trim($lines[$j++]);
        } else {                        // построчно, если пакетный ответ не сошёлся
            foreach ($g as $i => $t) $out[$i] = count($g) === 1 && $res !== null ? $res : tr_call($t, $to, $from);
        }
        foreach ($g as $i => $t) if ($out[$i] !== null && $out[$i] !== '') $cache[md5($t)] = $out[$i];
    }
    if ($groups) @file_put_contents($file, json_encode($cache, JSON_UNESCAPED_UNICODE));
    return $out;
}

// Длинный текст (описание игры): режем по строкам на куски и переводим.
function tr_long(string $text, string $to): ?string {
    $chunks = []; $cur = '';
    foreach (preg_split('/\R/u', $text) as $line) {
        if ($cur !== '' && strlen($cur) + strlen($line) > 3000) { $chunks[] = $cur; $cur = ''; }
        $cur .= ($cur === '' ? '' : "\n") . $line;
    }
    if ($cur !== '') $chunks[] = $cur;
    $res = tr_texts($chunks, $to, 'auto');
    return in_array(null, $res, true) ? null : implode("\n", $res);
}
