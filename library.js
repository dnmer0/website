
// Управление библиотекой и списком любимых игр.
(function () {
  const root = document.documentElement;

  async function call(action, id) {
    const r = await fetch('api_user.php', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF': root.dataset.csrf || ''
      },
      body: JSON.stringify({ action, id })
    });

    const d = await r.json().catch(() => ({}));

    if (!r.ok || d.error) {
      throw new Error(d.error || 'Ошибка сервера');
    }

    return d;
  }

  function updateLibraryCount() {
    const count = document.querySelectorAll('.user-library-card').length;

    const total = document.getElementById('library-total');
    const empty = document.querySelector('.library-page-empty');

    if (total) total.textContent = count + ' игр';
    if (empty) empty.hidden = count > 0;
  }

  document.addEventListener('click', async e => {
    const b = e.target.closest('[data-lib], [data-fav]');

    if (!b || b.disabled) return;

    e.preventDefault();

    const favorite = b.hasAttribute('data-fav');

    const add = favorite
      ? b.dataset.fav === 'add'
      : b.dataset.lib === 'add';

    const action = favorite
      ? (add ? 'fav_add' : 'fav_remove')
      : (add ? 'lib_add' : 'lib_remove');

    b.disabled = true;

    try {
      await call(action, Number(b.dataset.id));

      const card = b.closest('[data-card]');

      if (favorite) {
        // Сердечко в библиотеке только переключает избранное.
        if (b.classList.contains('library-card-favorite')) {
          b.dataset.fav = add ? 'remove' : 'add';

          b.classList.toggle('is-favorite', add);

          b.setAttribute(
            'aria-pressed',
            add ? 'true' : 'false'
          );

          b.title = add
            ? 'Убрать из любимых'
            : 'Добавить в любимые';

          b.setAttribute(
            'aria-label',
            (add ? 'Убрать из любимых: ' : 'Добавить в любимые: ') +
            (
              b.closest('.user-library-card')
                ?.querySelector('.user-library-card-info>a')
                ?.textContent || 'игра'
            )
          );

        } else if (card) {
          // Удаление из списка любимых в профиле.
          card.remove();

          const left = document.querySelectorAll(
            '#favorites-list [data-card]'
          ).length;

          const empty = document.getElementById('fav-empty');

          if (empty) empty.hidden = left > 0;

        } else {
          b.dataset.fav = add ? 'remove' : 'add';

          b.textContent = add
            ? b.dataset.textRemove
            : b.dataset.textAdd;
        }

        // Добавление в любимые автоматически добавляет в библиотеку.
        if (add) {
          const libButton = document.querySelector(
            '[data-lib][data-id="' + b.dataset.id + '"]'
          );

          if (libButton) {
            libButton.dataset.lib = 'remove';

            if (libButton.dataset.textRemove) {
              libButton.textContent = libButton.dataset.textRemove;
            }
          }
        }

      } else if (card) {
        // Удаляем игру из библиотеки.
        const removedId = String(b.dataset.id);

        card.remove();

        // Если игра была любимой, убираем её и из списка любимых.
        const favoriteCard = document.querySelector(
          '#favorites-list [data-card]'
        );

        if (favoriteCard) {
          const favoriteButton = favoriteCard.querySelector(
            '[data-id="' + removedId + '"]'
          );

          if (favoriteButton) {
            favoriteButton.closest('[data-card]')?.remove();
          }
        }

        const favLeft = document.querySelectorAll(
          '#favorites-list [data-card]'
        ).length;

        const favEmpty = document.getElementById('fav-empty');

        if (favEmpty) {
          favEmpty.hidden = favLeft > 0;
        }

        updateLibraryCount();

      } else {
        b.dataset.lib = add ? 'remove' : 'add';

        b.textContent = add
          ? b.dataset.textRemove
          : b.dataset.textAdd;
      }

      const profileCount = document.querySelector(
        '.genre-total strong'
      );

      if (profileCount && !favorite) {
        profileCount.textContent =
          document.querySelectorAll('.library-list-item').length;
      }

    } catch (err) {
      alert(err.message);

    } finally {
      b.disabled = false;
    }
  });
})();
