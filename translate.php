<?php
require_once __DIR__ . '/i18n.php';
header('Content-Type: application/json; charset=utf-8');
$in = json_decode(file_get_contents('php://input'), true) ?: [];
$lang = $in['lang'] ?? '';
$src = in_array($in['src'] ?? '', ['ru', 'en'], true) ? $in['src'] : 'auto';
$texts = array_slice(array_map('strval', $in['texts'] ?? []), 0, 80);
$texts = array_map(fn($t) => mb_substr($t, 0, 300), $texts);
if (!isset(LANGS[$lang])) { http_response_code(400); echo '{"error":"lang"}'; exit; }
echo json_encode(['texts' => tr_texts($texts, $lang, $src)], JSON_UNESCAPED_UNICODE);
