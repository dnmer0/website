// Выбор языка описаний игр: меню в шапке. Сам перевод делает PHP (game.php).
(function () {
  const LANGS = { ru: 'Русский', en: 'English', uk: 'Українська', de: 'Deutsch', fr: 'Français',
                  es: 'Español', it: 'Italiano', pl: 'Polski', tr: 'Türkçe', 'zh-CN': '中文' };
  let lang = 'ru';
  try { lang = localStorage.getItem('lang') || 'ru'; } catch (e) {}
  if (!LANGS[lang]) lang = 'ru';
  document.cookie = 'lang=' + encodeURIComponent(lang) + ';path=/;max-age=31536000;SameSite=Lax';  // для PHP

  document.addEventListener('DOMContentLoaded', () => {
    const btn = document.getElementById('lang'), menu = document.getElementById('lang-menu');
    if (!btn || !menu) return;
    Object.entries(LANGS).forEach(([code, name]) => {
      const b = document.createElement('button');
      b.type = 'button'; b.textContent = name;
      if (code === lang) b.setAttribute('aria-current', 'true');
      b.onclick = () => { try { localStorage.setItem('lang', code); } catch (e) {} location.reload(); };
      menu.append(b);
    });
    btn.onclick = e => { e.stopPropagation(); menu.hidden = !menu.hidden; };
    document.addEventListener('click', () => { menu.hidden = true; });
  });
})();
