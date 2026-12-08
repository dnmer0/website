<?php /* $withSearch = true на главной */ ?>
<header class="top">
  <a class="brand" href="index.php">Библиотека игр</a>
  <?php if (!empty($withSearch)): ?>
    <input id="search" type="search" placeholder="Название игры" autocomplete="off">
  <?php else: ?>
    <a class="back" href="index.php">К каталогу</a><span class="grow"></span>
  <?php endif; ?>
  <div class="lang">
    <button id="lang" class="icon" type="button" title="Язык описаний игр" aria-label="Язык описаний игр">
      <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c3 3 3 15 0 18M12 3c-3 3-3 15 0 18"/></svg>
    </button>
    <div id="lang-menu" class="menu" hidden></div>
  </div>
  <button id="theme" class="icon" type="button" title="Тема сайта" aria-label="Сменить тему">
    <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="4"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3M5 5l2 2M17 17l2 2M19 5l-2 2M7 17l-2 2"/></svg>
  </button>
  <a class="icon" href="#" title="Аккаунт" aria-label="Аккаунт">
    <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="8" r="4"/><path d="M4 21c1-4 4-6 8-6s7 2 8 6"/></svg>
  </a>
</header>
