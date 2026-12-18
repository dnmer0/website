<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/i18n.php';

// RAWG отдаёт одно поле описания, но в нём нередко лежат сразу несколько языков.
// Вытаскиваем русскую часть, если она есть; иначе вернём null (и покажем английский оригинал).
function ru_description(string $t): ?string {
    $lines = preg_split('/\R/u', $t);
    $other = '/^(English|Español|Deutsch|Français|Italiano|Português|Polski|Türkçe|Čeština|日本語|中文|한국어)\s*:?$/ui';
    // 1) раздел с заголовком «Русский»
    $out = []; $in = false;
    foreach ($lines as $l) {
        $x = trim($l);
        if (!$in) { if (preg_match('/^(Русский|Russian|Русская версия)\s*:?$/ui', $x)) $in = true; continue; }
        if (preg_match($other, $x)) break;
        $out[] = $l;
    }
    $r = trim(implode("\n", $out));
    if (mb_strlen($r) > 40) return $r;
    // 2) строки, где преобладает кириллица
    $ru = array_filter($lines, function ($l) {
        $cyr = preg_match_all('/[А-Яа-яЁё]/u', $l);
        $all = preg_match_all('/\p{L}/u', $l);
        return $all > 0 && $cyr / $all > 0.5;
    });
    $r = trim(implode("\n", $ru));
    return mb_strlen($r) > 80 ? $r : null;
}
$id = (int)($_GET['id'] ?? 0);
$g = $id ? rawg("games/$id") : null;

// Магазины, для которых показываем кнопку: id в RAWG => подпись. Добавьте сюда другие (2 Xbox, 6 Nintendo).
$STORES = [1 => 'Steam', 11 => 'Epic Games', 3 => 'PlayStation Store', 9 => 'itch.io', 5 => 'GOG'];
$links = [];
if ($g && !empty($g['name'])) {
    foreach (rawg("games/$id/stores")['results'] ?? [] as $s) {
        $sid = (int)$s['store_id'];
        if (isset($STORES[$sid]) && !empty($s['url']) && !isset($links[$sid])) $links[$sid] = $s['url'];
    }
    // Прямые ссылки RAWG на PS Store устарели и ведут на страницу ошибки, поэтому ведём на поиск по названию
    if (isset($links[3])) $links[3] = 'https://store.playstation.com/search/' . rawurlencode($g['name']);
    // У многих инди-игр страница itch.io указана как официальный сайт, а не как магазин
    if (!isset($links[9]) && preg_match('~^https?://([a-z0-9-]+\.)?itch\.io(/|$)~i', $g['website'] ?? '')) $links[9] = $g['website'];
}
$lang = current_lang();
$user = current_user();
$inLib = $user && $id && in_library($user, $id);
$inFav = $user && $id && in_array($id, array_map(fn($x) => (int)$x['id'], $user['favorites'] ?? []), true);
$genreText = ''; $descText = '';
if ($g && !empty($g['name'])) {
    // переводится только описание (при сбое перевода останется оригинал)
    $genreText = implode(', ', array_column($g['genres'] ?? [], 'name'));
    $raw = trim($g['description_raw'] ?? '');
    if ($raw !== '') $descText = $lang === 'ru' ? (ru_description($raw) ?? tr_long($raw, 'ru') ?? $raw) : (tr_long($raw, $lang) ?? $raw);
}
?><!DOCTYPE html>
<html lang="ru"<?= html_attrs() ?>>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($g['name'] ?? 'Игра не найдена') ?> — Библиотека игр</title>
<link rel="stylesheet" href="style.css">
<script src="theme.js"></script>
<script src="i18n.js"></script>
<script src="library.js" defer></script>
</head>
<body>
<?php include_once __DIR__ . '/header.php'; ?>
<?php if (!$g || empty($g['name'])): ?>
  <p class="msg">Игра не найдена. Вернитесь в каталог и выберите другую.</p>
<?php else: ?>
  <div class="poster"><img src="<?= e($g['background_image']) ?>" alt="Постер игры <?= e($g['name']) ?>"></div>
  <div class="info">
    <div class="text">
      <h1><?= e($g['name']) ?></h1>
      <p class="genres"><?= e($genreText) ?></p>
      <div class="desc"><?php if ($descText !== ''): ?><?= nl2br(e($descText)) ?><?php else: ?><span>Описание отсутствует.</span><?php endif; ?></div>
    </div>
    <div class="actions">
      <div class="libbox">
        <h2>Библиотека</h2>
        <?php if ($user): ?>
          <button type="button" class="store alt" data-lib="<?= $inLib ? 'remove' : 'add' ?>" data-id="<?= $id ?>"
                  data-text-add="Добавить в собственную библиотеку" data-text-remove="Убрать из библиотеки"><?= $inLib ? 'Убрать из библиотеки' : 'Добавить в собственную библиотеку' ?></button>
        <?php else: ?>
          <a class="store alt" href="index.php?auth=login&amp;next=<?= rawurlencode('game.php?id=' . $id) ?>">Добавить в собственную библиотеку</a>
          <p class="genres">Войдите, чтобы сохранять игры.</p>
        <?php endif; ?>
        <h2 class="favorite-heading">Избранное</h2>
        <?php if ($user): ?>
          <button type="button" class="store alt" data-fav="<?= $inFav ? 'remove' : 'add' ?>" data-id="<?= $id ?>" data-text-add="Добавить в любимые игры" data-text-remove="Убрать из любимых игр"><?= $inFav ? 'Убрать из любимых игр' : 'Добавить в любимые игры' ?></button>
        <?php else: ?>
          <a class="store alt" href="index.php?auth=login&amp;next=<?= rawurlencode('game.php?id=' . $id) ?>">Добавить в любимые игры</a>
        <?php endif; ?>
      </div>
    <aside class="buy">
      <h2>Где купить</h2>
      <?php if ($links): ?>
        <?php foreach ($STORES as $sid => $label): if (isset($links[$sid])): ?>
          <a class="store" href="<?= e($links[$sid]) ?>" target="_blank" rel="noopener"><?= e($label) ?></a>
        <?php endif; endforeach; ?>
      <?php else: ?>
        <p class="genres">Игры нет в Steam, Epic Games, PlayStation Store, itch.io и GOG.</p>
      <?php endif; ?>
    </aside>
    </div>
  </div>
<?php endif; ?>
</body>
</html>
