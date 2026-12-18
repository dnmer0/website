<?php
require_once __DIR__ . '/auth.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: index.php'); exit; }
$next = safe_next($_POST['next'] ?? 'index.php');
$act = (string)($_POST['action'] ?? '');
$error = '';
if (!in_array($act, ['login', 'register'], true)) $error = 'Неизвестное действие.';
elseif (!csrf_ok($_POST['csrf'] ?? null)) $error = 'Сессия устарела. Обновите страницу и попробуйте снова.';
elseif ($act === 'login') $error = login_user((string)($_POST['login'] ?? ''), (string)($_POST['password'] ?? '')) ?? '';
else {
    $pass = (string)($_POST['password'] ?? '');
    if ($pass !== (string)($_POST['password2'] ?? '')) $error = 'Пароли не совпадают.';
    else $error = register_user((string)($_POST['login'] ?? ''), $pass, (string)($_POST['theme'] ?? 'dark')) ?? '';
}
if ($error !== '') {
    $_SESSION['auth_flash'] = ['mode' => $act === 'login' ? 'login' : 'register', 'error' => $error, 'login' => (string)($_POST['login'] ?? '')];
    header('Location: ' . $next . (str_contains($next, '?') ? '&' : '?') . 'auth=' . ($act === 'login' ? 'login' : 'register'));
    exit;
}
header('Location: ' . $next);
exit;
