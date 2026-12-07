<?php
require 'config.php';
header('Content-Type: application/json; charset=utf-8');

$ids = fn($k) => array_values(array_filter(array_map('intval', explode(',', $_GET[$k] ?? ''))));
$action = $_GET['action'] ?? 'games';

if ($action === 'genres') {
    $d = rawg('genres', ['ordering' => 'name']);
    echo json_encode(array_map(fn($g) => ['id' => $g['id'], 'name' => $g['name']], $d['results'] ?? []));
    exit;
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
$from = max(1970, (int)($_GET['from'] ?? 1970));
$to   = min(2030, (int)($_GET['to'] ?? 2030));
$params = [
    'page_size' => 40,
    'ordering'  => $_GET['ordering'] ?? '-added',
    'dates'     => "$from-01-01,$to-12-31",
];
if (($_GET['q'] ?? '') !== '')   $params['search'] = $_GET['q'];
if ($ig) $params['genres'] = $ig[0];
if ($it) $params['tags'] = $it[0];
if ($d = $ids('dev')) $params['developers'] = implode(',', $d);

$out = []; $p = max(1, (int)($_GET['page'] ?? 1)); $has = true;
for ($i = 0; $i < 4 && $has && count($out) < 20; $i++) {
    $data = rawg('games', $params + ['page' => $p]);
    if ($data === null) { http_response_code(502); echo json_encode(['error' => 'Ошибка RAWG: ' . ($GLOBALS['rawg_error'] ?: 'нет ответа')]); exit; }
    foreach ($data['results'] ?? [] as $g) {
        $gi = array_column($g['genres'] ?? [], 'id');
        $ti = array_column($g['tags'] ?? [], 'id');
        if (array_diff($ig, $gi) || array_diff($it, $ti)) continue;
        if (array_intersect($eg, $gi) || array_intersect($et, $ti)) continue;
        if (empty($g['background_image'])) continue;
        $out[] = ['id' => $g['id'], 'name' => $g['name'], 'image' => $g['background_image'], 'released' => $g['released'] ?? ''];
    }
    $has = !empty($data['next']);
    $p++;
}
echo json_encode(['games' => $out, 'next' => $has ? $p : null]);
