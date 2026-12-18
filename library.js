// Кнопки библиотеки: «Добавить / Убрать» на странице игры и «×» в профиле.
(function () {
  const root = document.documentElement;

  async function call(action, id) {
    const r = await fetch('api_user.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF': root.dataset.csrf || '' },
      body: JSON.stringify({ action, id })
    });
    const d = await r.json().catch(() => ({}));
    if (!r.ok || d.error) throw new Error(d.error || 'Ошибка сервера');
    return d;
  }

  document.addEventListener('click', async e => {
    const b = e.target.closest('[data-lib]');
    if (!b || b.disabled) return;
    e.preventDefault();
    const add = b.dataset.lib === 'add';
    b.disabled = true;
    try {
      await call(add ? 'lib_add' : 'lib_remove', +b.dataset.id);
      const card = b.closest('[data-card]');
      if (card) {                               // профиль: убираем карточку
        card.remove();
        const left = document.querySelectorAll('[data-card]').length;
        const c = document.getElementById('lib-count'), em = document.getElementById('lib-empty');
        if (c) c.textContent = left;
        if (em) em.hidden = left > 0;
        // Пересчитываем жанры сразу после удаления игры, без перезагрузки страницы.
        const counts = new Map();
        document.querySelectorAll('.library-list-item').forEach(item => {
          let genres = [];
          try { genres = JSON.parse(item.dataset.genres || '[]'); } catch (_) {}
          genres.forEach(genre => {
            const name = typeof genre === 'string' ? genre : genre?.name;
            if (name) counts.set(name, (counts.get(name) || 0) + 1);
          });
        });
        const top = [...counts.entries()].sort((a, b) => b[1] - a[1] || a[0].localeCompare(b[0])).slice(0, 5);
        const list = document.querySelector('.genre-list');
        const empty = document.querySelector('.profile-empty-small');
        if (list) {
          list.replaceChildren(...top.map(([name, count]) => {
            const li = document.createElement('li');
            const label = document.createElement('span'); label.textContent = name;
            const value = document.createElement('strong'); value.textContent = count;
            li.append(label, value); return li;
          }));
          list.hidden = top.length === 0;
        }
        if (empty) empty.hidden = top.length > 0;
        const statsHint = document.querySelector('.genre-statistics .profile-muted');
        if (statsHint && statsHint.classList.contains('genre-total')) statsHint.textContent = 'Всего игр: ' + left;
      } else {                                  // страница игры: меняем кнопку
        b.dataset.lib = add ? 'remove' : 'add';
        b.textContent = add ? b.dataset.textRemove : b.dataset.textAdd;
      }
    } catch (err) {
      alert(err.message);
    } finally {
      b.disabled = false;
    }
  });
})();
