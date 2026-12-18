<?php
require_once __DIR__ . '/auth.php';
$user = current_user();
if (!$user) { header('Location: index.php?auth=login&next=library.php'); exit; }
$games = array_reverse($user['library'] ?? []);
$favoriteIds = array_map(fn($x) => (int)($x['id'] ?? 0), $user['favorites'] ?? []);
?><!DOCTYPE html>
<html lang="ru"<?= html_attrs() ?>>
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Моя библиотека — Библиотека игр</title>
<link rel="stylesheet" href="style.css"><script src="theme.js"></script><script src="i18n.js"></script><script src="library.js" defer></script>
</head>
<body>
<?php include_once __DIR__ . '/header.php'; ?>
<main class="user-library-page">
  <div class="user-library-heading"><div><p class="eyebrow">ВАША КОЛЛЕКЦИЯ</p><h1>Моя библиотека</h1><p class="profile-muted">Игры, которые вы сохранили.</p></div><span class="library-total" id="library-total"><?= count($games) ?> игр</span></div>
  <?php if ($games): ?>
    <div class="user-library-grid" id="user-library-grid">
      <?php foreach ($games as $g): ?>
        <article class="user-library-card" data-card>
          <div class="user-library-cover-wrap">
            <a class="user-library-cover" href="game.php?id=<?= (int)$g['id'] ?>"><?php if (!empty($g['image'])): ?><img src="<?= e($g['image']) ?>" alt="Обложка <?= e($g['name']) ?>" loading="lazy"><?php else: ?><span>Нет обложки</span><?php endif; ?></a>
            <button class="library-card-favorite<?= in_array((int)$g['id'], $favoriteIds, true) ? ' is-favorite' : '' ?>" type="button" data-fav="<?= in_array((int)$g['id'], $favoriteIds, true) ? 'remove' : 'add' ?>" data-id="<?= (int)$g['id'] ?>" aria-pressed="<?= in_array((int)$g['id'], $favoriteIds, true) ? 'true' : 'false' ?>" title="<?= in_array((int)$g['id'], $favoriteIds, true) ? 'Убрать из любимых' : 'Добавить в любимые' ?>" aria-label="<?= in_array((int)$g['id'], $favoriteIds, true) ? 'Убрать из любимых: ' : 'Добавить в любимые: ' ?><?= e($g['name']) ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1.1-1.1a5.5 5.5 0 0 0-7.8 7.8l1.1 1.1L12 21l7.8-7.5 1.1-1.1a5.5 5.5 0 0 0-.1-7.8Z"/></svg></button>
          </div>
          <div class="user-library-card-info"><a href="game.php?id=<?= (int)$g['id'] ?>"><?= e($g['name']) ?></a><small><?= !empty($g['genres']) ? e(implode(', ', array_map(fn($x) => is_array($x) ? ($x['name'] ?? '') : $x, $g['genres']))) : 'Жанры не указаны' ?></small><button class="library-card-remove" type="button" data-lib="remove" data-id="<?= (int)$g['id'] ?>">Убрать из библиотеки</button></div>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
  <p id="lib-empty" class="library-page-empty"<?= $games ? ' hidden' : '' ?>>Здесь пока пусто. <a href="index.php">Перейти в каталог</a> и добавить игры в библиотеку.</p>
</main>
</body></html>
