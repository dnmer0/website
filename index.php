<?php
require_once __DIR__ . '/auth.php';
$catalogUser = current_user();
$catalogLibraryIds = array_map(fn($g) => (int)($g['id'] ?? 0), $catalogUser['library'] ?? []);
$catalogFavoriteIds = array_map(fn($g) => (int)($g['id'] ?? 0), $catalogUser['favorites'] ?? []);
?><!DOCTYPE html>
<html lang="ru"<?= html_attrs() ?>>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Библиотека игр</title>
<link rel="stylesheet" href="style.css">
<script src="theme.js"></script>
<script src="i18n.js"></script>
<script>window.CATALOG_USER = <?= json_encode(['loggedIn' => (bool)$catalogUser, 'library' => $catalogLibraryIds, 'favorites' => $catalogFavoriteIds], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;</script>
</head>
<body>
<?php $withSearch = true; include_once __DIR__ . '/header.php'; ?>
<div class="layout">
  <aside class="side">
    <section>
      <h2>Фильтры поиска</h2>
      <div id="f-sort" class="list"></div>
      <div id="f-price" class="list"></div>
    </section>
    <section>
      <h2>Жанры</h2>
      <div id="f-genres" class="list scroll"></div>
    </section>
    <section>
      <h2>Мультиплеер</h2>
      <div id="f-mp" class="list"></div>
    </section>
    <section>
      <h2>Магазин</h2>
      <div id="f-store" class="list"></div>
    </section>
    <section>
      <h2>Год выхода</h2>
      <div class="years"><span id="y-from">1980</span><span id="y-to">2026</span></div>
      <div class="range">
        <div class="fill" id="fill"></div>
        <input id="r-from" type="range" min="1980" max="2026" value="1980">
        <input id="r-to" type="range" min="1980" max="2026" value="2026">
      </div>
    </section>
    <section>
      <h2>Игровая студия</h2>
      <input id="dev-q" type="search" placeholder="Название студии" autocomplete="off">
      <div id="f-dev" class="list"></div>
    </section>
  </aside>

  <main>
    <div id="grid" class="grid"></div>
    <p id="msg" class="msg"></p>
    <button id="more" class="more" type="button" hidden>Показать ещё</button>
  </main>
</div>
<script src="app.js"></script>
</body>
</html>
