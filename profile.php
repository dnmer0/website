<?php
require_once __DIR__ . '/auth.php';
$user = current_user();
if (!$user) { header('Location: index.php?auth=login&next=profile.php'); exit; }
$lib = array_reverse($user['library'] ?? []);   // новые сверху

// Подсчитывает частоту жанров по всем играм пользователя и возвращает топ-N.
function get_top_genres(array $library, int $limit = 5): array {
    $counts = [];
    foreach ($library as $game) {
        $genres = $game['genres'] ?? [];
        if (!is_array($genres)) continue;
        foreach ($genres as $genre) {
            $name = is_array($genre) ? trim((string)($genre['name'] ?? '')) : trim((string)$genre);
            if ($name === '') continue;
            $key = function_exists('mb_strtolower') ? mb_strtolower($name, 'UTF-8') : strtolower($name);
            if (!isset($counts[$key])) $counts[$key] = ['name' => $name, 'count' => 0];
            $counts[$key]['count']++;
        }
    }
    usort($counts, fn($a, $b) => $b['count'] <=> $a['count'] ?: strcasecmp($a['name'], $b['name']));
    return array_slice($counts, 0, max(0, $limit));
}
$topGenres = get_top_genres($user['library'] ?? [], 5);
$avatarLetter = function_exists('mb_substr') ? mb_strtoupper(mb_substr($user['login'], 0, 1, 'UTF-8'), 'UTF-8') : strtoupper(substr($user['login'], 0, 1));
?><!DOCTYPE html>
<html lang="ru"<?= html_attrs() ?>>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($user['login']) ?> — Библиотека игр</title>
<link rel="stylesheet" href="style.css">
<script src="theme.js"></script>
<script src="i18n.js"></script>
<script src="library.js" defer></script>
</head>
<body>
<?php include_once __DIR__ . '/header.php'; ?>
<main class="profile-page">
  <aside class="profile-about">
    <div class="profile-avatar" aria-hidden="true"><?= e($avatarLetter) ?></div>
    <h1><?= e($user['login']) ?></h1>
    <section class="about-block">
      <h2>О себе</h2>
      <p>Пока ничего не указано.</p>
    </section>
    <form method="post" action="logout.php" class="profile-logout">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <button class="profile-logout-button" type="submit">Выйти из аккаунта</button>
    </form>
  </aside>

  <section class="profile-genres">
    <h2>ТОП 5 ЖАНРОВ</h2>
    <p class="profile-muted">По количеству игр в библиотеке</p>
    <?php if ($topGenres): ?>
      <ol class="genre-list">
        <?php foreach ($topGenres as $genre): ?>
          <li><span><?= e($genre['name']) ?></span><strong><?= (int)$genre['count'] ?></strong></li>
        <?php endforeach; ?>
      </ol>
    <?php else: ?>
      <p class="profile-empty-small">Жанры появятся здесь после добавления игр в библиотеку.</p>
      <ol class="genre-list" hidden></ol>
    <?php endif; ?>
    <p class="genre-total">Всего игр: <strong id="lib-count"><?= count($lib) ?></strong></p>
  </section>

  <section class="profile-library" id="library">
    <h2>Библиотека</h2>
    <a class="library-catalog-link" href="index.php">Открыть каталог</a>
    <?php if ($lib): ?>
      <ul class="library-list" id="library-list">
        <?php foreach ($lib as $g): ?>
          <li class="library-list-item" data-card data-genres="<?= e(json_encode($g['genres'] ?? [], JSON_UNESCAPED_UNICODE)) ?>">
            <a class="library-list-game" href="game.php?id=<?= (int)$g['id'] ?>">
              <?php if (!empty($g['image'])): ?><img src="<?= e($g['image']) ?>" alt="" loading="lazy"><?php else: ?><span class="library-no-image">Нет обложки</span><?php endif; ?>
              <span class="library-game-info"><strong><?= e($g['name']) ?></strong><small><?= !empty($g['genres']) ? e(implode(', ', array_map(fn($x) => is_array($x) ? ($x['name'] ?? '') : $x, $g['genres']))) : 'Жанры не указаны' ?></small></span>
            </a>
            <button class="rm library-remove" type="button" data-lib="remove" data-id="<?= (int)$g['id'] ?>" title="Убрать из библиотеки" aria-label="Убрать из библиотеки: <?= e($g['name']) ?>">×</button>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
    <p id="lib-empty" class="profile-empty"<?= $lib ? ' hidden' : '' ?>>Библиотека пуста. Откройте <a href="index.php">каталог</a> и добавьте понравившиеся игры.</p>
  </section>
</main>
</body>
</html>
