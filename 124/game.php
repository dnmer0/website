<?php
require 'config.php';
$id = (int)($_GET['id'] ?? 0);
$g = $id ? rawg("games/$id") : null;

$steam = '';
if ($g && !empty($g['name'])) {
    $stores = rawg("games/$id/stores");
    foreach ($stores['results'] ?? [] as $s) {
        if ((int)$s['store_id'] === 1) { $steam = $s['url']; break; }   // 1 = Steam
    }
    if (!$steam) $steam = 'https://store.steampowered.com/search/?term=' . urlencode($g['name']);
}
?><!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($g['name'] ?? 'Игра не найдена') ?> — Библиотека игр</title>
<link rel="stylesheet" href="style.css">
<script src="theme.js"></script>
</head>
<body>
<?php include 'header.php'; ?>
<?php if (!$g || empty($g['name'])): ?>
  <p class="msg">Игра не найдена. Вернитесь в каталог и выберите другую.</p>
<?php else: ?>
  <div class="detail">
    <img src="<?= e($g['background_image']) ?>" alt="Постер игры <?= e($g['name']) ?>">
    <div>
      <h1><?= e($g['name']) ?></h1>
      <p class="genres"><?= e(implode(', ', array_column($g['genres'] ?? [], 'name'))) ?></p>
      <div class="desc"><?= nl2br(e($g['description_raw'] ?? 'Описание отсутствует.')) ?></div>
      <a class="steam" href="<?= e($steam) ?>" target="_blank" rel="noopener">Открыть в Steam</a>
    </div>
  </div>
<?php endif; ?>
</body>
</html>
