<?php
require 'config.php';
$id = (int)($_GET['id'] ?? 0);
$g = $id ? rawg("games/$id") : null;

// Магазины, для которых показываем кнопку: id в RAWG => подпись. Добавьте сюда другие (5 GOG, 2 Xbox, 6 Nintendo).
$STORES = [1 => 'Steam', 11 => 'Epic Games', 3 => 'PlayStation Store'];
$links = [];
if ($g && !empty($g['name'])) {
    foreach (rawg("games/$id/stores")['results'] ?? [] as $s) {
        $sid = (int)$s['store_id'];
        if (isset($STORES[$sid]) && !empty($s['url']) && !isset($links[$sid])) $links[$sid] = $s['url'];
    }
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
      <?php if ($links): ?>
        <div class="stores">
          <?php foreach ($STORES as $sid => $label): if (isset($links[$sid])): ?>
            <a class="steam" href="<?= e($links[$sid]) ?>" target="_blank" rel="noopener"><?= e($label) ?></a>
          <?php endif; endforeach; ?>
        </div>
      <?php else: ?>
        <p class="genres">Ссылок на Steam, Epic Games и PlayStation Store для этой игры нет.</p>
      <?php endif; ?>
    </div>
  </div>
<?php endif; ?>
</body>
</html>
