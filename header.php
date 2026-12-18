<?php
/* $withSearch = true на главной */
require_once __DIR__ . '/auth.php';
$me = current_user();
$requestedNext = $_GET['next'] ?? '';
$currentUrl = basename($_SERVER['PHP_SELF'] ?? 'index.php');
if (!empty($_SERVER['QUERY_STRING'])) $currentUrl .= '?' . $_SERVER['QUERY_STRING'];
$authNext = safe_next($requestedNext !== '' ? $requestedNext : $currentUrl);
$authFlash = $_SESSION['auth_flash'] ?? null;
unset($_SESSION['auth_flash']);
$authMode = is_array($authFlash) ? ($authFlash['mode'] ?? 'register') : ($_GET['auth'] ?? 'register');
$authMode = $authMode === 'login' ? 'login' : 'register';
$authError = is_array($authFlash) ? (string)($authFlash['error'] ?? '') : '';
$authLogin = is_array($authFlash) ? (string)($authFlash['login'] ?? '') : '';
$autoOpenAuth = !$me && (is_array($authFlash) || isset($_GET['auth']));
?>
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
  <?php if ($me): ?>
    <div class="account">
      <button id="profile-toggle" class="icon on" type="button" title="<?= e($me['login']) ?>" aria-label="Меню профиля" aria-expanded="false" aria-controls="profile-menu">
        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="8" r="4"/><path d="M4 21c1-4 4-6 8-6s7 2 8 6"/></svg>
      </button>
      <nav id="profile-menu" class="account-menu profile-menu" hidden aria-label="Меню пользователя">
        <a href="profile.php">Мой профиль</a>
        <a href="profile.php#library">Библиотека</a>
      </nav>
    </div>
  <?php else: ?>
    <div class="account">
      <button id="account-toggle" class="icon" type="button" title="Войти или зарегистрироваться" aria-label="Войти или зарегистрироваться" aria-expanded="<?= $autoOpenAuth ? 'true' : 'false' ?>" aria-controls="account-menu">
        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="8" r="4"/><path d="M4 21c1-4 4-6 8-6s7 2 8 6"/></svg>
      </button>
      <div id="account-menu" class="account-menu" <?= $autoOpenAuth ? '' : 'hidden' ?>>
        <form class="account-form" method="post" action="login.php" data-auth-form="register" <?= $authMode === 'register' ? '' : 'hidden' ?>>
          <h2>Регистрация</h2>
          <input type="hidden" name="action" value="register">
          <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="next" value="<?= e($authNext) ?>">
          <input type="hidden" name="theme" value="dark">
          <label class="field">Логин<input type="text" name="login" value="<?= e($authLogin) ?>" autocomplete="username" minlength="3" maxlength="32" required></label>
          <label class="field">Пароль<input type="password" name="password" autocomplete="new-password" minlength="6" required></label>
          <label class="field">Повторите пароль<input type="password" name="password2" autocomplete="new-password" minlength="6" required></label>
          <p class="hint">Создайте аккаунт, чтобы сохранять игры в своей библиотеке.</p>
          <?php if ($authMode === 'register' && $authError): ?><p class="err" role="alert"><?= e($authError) ?></p><?php endif; ?>
          <button class="btn" type="submit">Зарегистрироваться</button>
          <button class="account-switch" type="button" data-auth-switch="login">Есть аккаунт? Войти</button>
        </form>
        <form class="account-form" method="post" action="login.php" data-auth-form="login" <?= $authMode === 'login' ? '' : 'hidden' ?>>
          <h2>Вход</h2>
          <input type="hidden" name="action" value="login">
          <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="next" value="<?= e($authNext) ?>">
          <label class="field">Логин<input type="text" name="login" value="<?= e($authLogin) ?>" autocomplete="username" required></label>
          <label class="field">Пароль<input type="password" name="password" autocomplete="current-password" required></label>
          <?php if ($authMode === 'login' && $authError): ?><p class="err" role="alert"><?= e($authError) ?></p><?php endif; ?>
          <button class="btn" type="submit">Войти</button>
          <button class="account-switch" type="button" data-auth-switch="register">Нет аккаунта? Зарегистрироваться</button>
        </form>
      </div>
    </div>
  <?php endif; ?>
</header>
<?php if ($me): ?>
<script>
(() => {
  const toggle = document.getElementById('profile-toggle');
  const menu = document.getElementById('profile-menu');
  if (!toggle || !menu) return;
  const setOpen = (open) => { menu.hidden = !open; toggle.setAttribute('aria-expanded', String(open)); };
  toggle.addEventListener('click', () => setOpen(menu.hidden));
  document.addEventListener('click', (event) => { if (!menu.hidden && !menu.parentElement.contains(event.target)) setOpen(false); });
  document.addEventListener('keydown', (event) => { if (event.key === 'Escape' && !menu.hidden) { setOpen(false); toggle.focus(); } });
})();
</script>
<?php endif; ?>
<?php if (!$me): ?>
<script>
(() => {
  const toggle = document.getElementById('account-toggle');
  const menu = document.getElementById('account-menu');
  if (!toggle || !menu) return;
  const setOpen = (open) => { menu.hidden = !open; toggle.setAttribute('aria-expanded', String(open)); };
  toggle.addEventListener('click', () => setOpen(menu.hidden));
  menu.querySelectorAll('[data-auth-switch]').forEach((button) => {
    button.addEventListener('click', () => {
      const mode = button.dataset.authSwitch;
      menu.querySelectorAll('[data-auth-form]').forEach((form) => { form.hidden = form.dataset.authForm !== mode; });
      const target = menu.querySelector('[data-auth-form="' + mode + '"] input[name="login"]');
      if (target) target.focus();
    });
  });
  document.addEventListener('click', (event) => { if (!menu.hidden && !menu.parentElement.contains(event.target)) setOpen(false); });
  document.addEventListener('keydown', (event) => { if (event.key === 'Escape' && !menu.hidden) { setOpen(false); toggle.focus(); } });
  if (!menu.hidden) { const active = menu.querySelector('[data-auth-form]:not([hidden]) input[name="login"]'); if (active) active.focus(); }
})();
</script>
<?php endif; ?>
