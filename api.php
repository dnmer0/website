<?php
require_once __DIR__ . '/config.php';
header('Content-Type: application/json; charset=utf-8');

$ids = fn($k) => array_values(array_filter(array_map('intval', explode(',', $_GET[$k] ?? ''))));
$action = $_GET['action'] ?? 'games';

if ($action === 'genres') {
    $d = rawg('genres', ['ordering' => 'name']);
    echo json_encode(array_map(fn($g) => ['id' => $g['id'], 'name' => $g['name']], $d['results'] ?? []));
    exit;
}

if ($action === 'mptags') {
    // Виды мультиплеера берём из тегов RAWG: Multiplayer, Co-op, Online Co-Op, PvP и т.п.
    $cache = sys_get_temp_dir() . '/gamelib_mptags_v2.json';
    if (is_file($cache) && time() - filemtime($cache) < 86400) { readfile($cache); exit; }
    $res = []; $seen = [];
    $allowed = ['multiplayer','coop','onlinecoop','localcoop','localmultiplayer','pvp','onlinepvp','splitscreen','crossplatformmultiplayer','massivelymultiplayer','matchmaking'];
    for ($pg = 1; $pg <= 4; $pg++) {
        $d = rawg('tags', ['page_size' => 40, 'page' => $pg, 'ordering' => '-games_count']);
        foreach ($d['results'] ?? [] as $t) {
            if (($t['language'] ?? 'eng') !== 'eng') continue;
            // Только настоящие виды мультиплеера; дубли вроде "cooperative" и "Online multiplayer" не берём
            $key = preg_replace('/[^a-z]/', '', strtolower($t['name']));
            if (in_array($key, $allowed, true) && !isset($seen[$key])) { $seen[$key] = 1; $res[] = ['id' => $t['id'], 'name' => $t['name']]; }
        }
    }
    $json = json_encode(array_slice($res, 0, 12), JSON_UNESCAPED_UNICODE);
    if ($res) @file_put_contents($cache, $json);
    echo $json; exit;
}

if ($action === 'developers') {
    $d = rawg('developers', ['search' => $_GET['search'] ?? '', 'page_size' => 8]);
    echo json_encode(array_map(fn($g) => ['id' => $g['id'], 'name' => $g['name']], $d['results'] ?? []));
    exit;
}

// Список игр. inc/exc — жанры (ig/eg) и теги (it/et).
// RAWG сам умеет только "хотя бы один из", поэтому первый включённый
// жанр/тег уходит в запрос, а остальное (все включённые + исключённые) проверяется здесь.
$ig = $ids('ig'); $eg = $ids('eg'); $it = $ids('it'); $et = $ids('et');
$is = $ids('is'); $es = $ids('es');   // магазины: показать / убрать
$from = max(1970, (int)($_GET['from'] ?? 1970));
$to   = min(2030, (int)($_GET['to'] ?? 2030));
$params = [
    'page_size' => 40,
    'ordering'  => $_GET['ordering'] ?? '-added',
    'dates'     => "$from-01-01,$to-12-31",
];
// Строгий поиск: название должно содержать введённый текст целиком (подряд, без учёта регистра)
$norm = fn($t) => preg_replace('/\s+/u', ' ', (function_exists('mb_strtolower') ? mb_strtolower(trim($t), 'UTF-8') : strtolower(trim($t))));
$query = $norm($_GET['q'] ?? '');
if ($query !== '') { $params['search'] = trim($_GET['q']); $params['search_precise'] = 'true'; }
if ($ig) $params['genres'] = $ig[0];
if ($it) $params['tags'] = $it[0];
if ($is) $params['stores'] = implode(',', $is);   // игра хотя бы в одном из выбранных магазинов
if ($d = $ids('dev')) $params['developers'] = implode(',', $d);

$out = []; $p = max(1, (int)($_GET['page'] ?? 1)); $has = true;
for ($i = 0; $i < 4 && $has && count($out) < 20; $i++) {
    $data = rawg('games', $params + ['page' => $p]);
    if ($data === null) { http_response_code(502); echo json_encode(['error' => 'Ошибка RAWG: ' . ($GLOBALS['rawg_error'] ?: 'нет ответа')]); exit; }
    foreach ($data['results'] ?? [] as $g) {
        $gi = array_column($g['genres'] ?? [], 'id');
        $ti = array_column($g['tags'] ?? [], 'id');
        $si = array_column(array_column($g['stores'] ?? [], 'store'), 'id');
        if ($es && array_intersect($es, $si)) continue;
        if (array_diff($ig, $gi) || array_diff($it, $ti)) continue;
        if (array_intersect($eg, $gi) || array_intersect($et, $ti)) continue;
        if (empty($g['background_image'])) continue;
        if ($query !== '' && strpos($norm($g['name']), $query) === false) continue;
        $out[] = ['id' => $g['id'], 'name' => $g['name'], 'image' => $g['background_image'], 'released' => $g['released'] ?? ''];
    }
    $has = !empty($data['next']);
    $p++;
}
echo json_encode(['games' => $out, 'next' => $has ? $p : null]);
