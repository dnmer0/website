(function () {
  const root = document.documentElement;
  // data-user-theme есть только у вошедшего пользователя: тема из аккаунта важнее localStorage
  const logged = 'userTheme' in root.dataset;
  let t = 'dark';
  try { t = localStorage.getItem('theme') || 'dark'; } catch (e) {}
  if (logged) {
    t = root.dataset.userTheme;
    try { localStorage.setItem('theme', t); } catch (e) {}
  }
  root.dataset.theme = t;

  // форма регистрации забирает текущую тему
  function syncInputs() {
    document.querySelectorAll('input[name=theme]').forEach(function (i) { i.value = root.dataset.theme; });
  }

  document.addEventListener('DOMContentLoaded', function () {
    syncInputs();
    document.getElementById('theme').addEventListener('click', function () {
      const n = root.dataset.theme === 'dark' ? 'light' : 'dark';
      root.dataset.theme = n;
      try { localStorage.setItem('theme', n); } catch (e) {}
      syncInputs();
      if (logged) {
        fetch('api_user.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'X-CSRF': root.dataset.csrf || '' },
          body: JSON.stringify({ action: 'theme', theme: n })
        }).catch(function () {});
      }
    });
  });
})();
