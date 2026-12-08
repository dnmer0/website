const $ = s => document.querySelector(s);
const grid = $('#grid'), msg = $('#msg'), more = $('#more');

// Состояние чекбокса: 0 — пусто, 1 — галочка (показать), 2 — минус (убрать)
const st = {};            // key -> 0|1|2
const devs = new Map();   // выбранные студии id -> name
let q = '', next = 1, token = 0;

const SORT = [
  { key: 'pop',  name: 'По популярности', ord: ['-added', 'added'] },
  { key: 'name', name: 'По названию',     ord: ['name', '-name'] },
  { key: 'date', name: 'По дате выхода',  ord: ['-released', 'released'] },
];
SORT.forEach(s => st[s.key] = 0);
st.pop = 1;

const PRICE = [
  { key: 'free', kind: 't', id: 113, name: 'Бесплатная' },
  { key: 'paid', kind: 't', id: 113, name: 'Платная', inv: true },
];
const STORES = [
  { key: 'st1',  id: 1,  name: 'Steam' },
  { key: 'st11', id: 11, name: 'Epic Games' },
  { key: 'st3',  id: 3,  name: 'PlayStation Store' },
  { key: 'st5',  id: 5,  name: 'GOG' },
  { key: 'st9',  id: 9,  name: 'itch.io' },
];
let MP = [{ key: 'mp0', kind: 't', id: 31, name: 'Только одиночная' }];  // виды мультиплеера подгружаются из RAWG
let GENRES = [];

const MSGS = ['Загрузка…', 'Игры со словом «{q}» в названии не найдены. Возможно, мешают фильтры слева.',
              'Ничего не найдено. Снимите часть фильтров.', 'Не удалось загрузить игры. Проверьте соединение.'];

function row(box, label, key, onChange, twoState) {
  const l = document.createElement('label'); l.className = 'row';
  const b = document.createElement('button'); b.type = 'button'; b.className = 'cb';
  b.dataset.s = st[key] || 0;
  b.onclick = () => {
    st[key] = twoState ? (st[key] ? 0 : 1) : ((st[key] || 0) + 1) % 3;
    onChange(key, st[key]);
  };
  l.append(b, label);
  box.append(l);
}

function renderGroup(sel, items, onChange) {
  const box = $(sel); box.innerHTML = '';
  items.forEach(i => row(box, i.name, i.key, (k, s) => { onChange?.(k, s); renderAll(); reload(); }));
}

function renderAll() {
  renderGroup('#f-sort', SORT, (k, s) => {
    // сортировка выбирается одна; минус разворачивает порядок
    if (s) SORT.forEach(o => { if (o.key !== k) st[o.key] = 0; });
  });
  renderGroup('#f-price', PRICE);
  renderGroup('#f-genres', GENRES.map(g => ({ key: 'g' + g.id, name: g.name })));
  renderGroup('#f-mp', MP);
  renderGroup('#f-store', STORES);
  renderDevs([]);
}

function collect() {
  const ig = [], eg = [], it = [], et = [];
  GENRES.forEach(g => { const s = st['g' + g.id]; if (s === 1) ig.push(g.id); if (s === 2) eg.push(g.id); });
  [...PRICE, ...MP].forEach(t => {
    let s = st[t.key]; if (!s) return;
    if (t.inv) s = s === 1 ? 2 : 1;
    (s === 1 ? it : et).push(t.id);
  });
  const is = STORES.filter(t => st[t.key] === 1).map(t => t.id);
  const es = STORES.filter(t => st[t.key] === 2).map(t => t.id);
  const p = new URLSearchParams({ ig, eg, it, et, is, es, dev: [...devs.keys()], q,
    from: $('#r-from').value, to: $('#r-to').value });
  const act = SORT.find(o => st[o.key]);
  p.set('ordering', act ? act.ord[st[act.key] - 1] : '-added');
  return p;
}

async function load(reset) {
  const my = ++token;
  if (reset) { grid.innerHTML = ''; next = 1; }
  msg.textContent = MSGS[0]; more.hidden = true;
  const p = collect(); p.set('page', next);
  try {
    const r = await fetch('api.php?' + p);
    const d = await r.json();
    if (my !== token) return;
    if (d.error) { msg.textContent = d.error; return; }
    d.games.forEach(g => {
      const a = document.createElement('a'); a.className = 'game'; a.href = 'game.php?id=' + g.id;
      const im = document.createElement('img'); im.loading = 'lazy'; im.alt = ''; im.src = g.image;
      const n = document.createElement('span'); n.textContent = g.name;
      a.append(im, n); grid.append(a);
    });
    next = d.next; more.hidden = !next;
    msg.textContent = grid.children.length ? '' : q ? MSGS[1].replace('{q}', q) : MSGS[2];
  } catch (e) { if (my === token) msg.textContent = MSGS[3]; }
}
const reload = () => load(true);
more.onclick = () => load(false);

// поиск по названию
let t1; $('#search').oninput = e => { clearTimeout(t1); t1 = setTimeout(() => { q = e.target.value.trim(); reload(); }, 400); };

// ползунок лет: две точки на одной линии
const rf = $('#r-from'), rt = $('#r-to');
function years(changed) {
  if (+rf.value > +rt.value) (changed === rf ? rt : rf).value = changed.value;
  $('#y-from').textContent = rf.value; $('#y-to').textContent = rt.value;
  const min = +rf.min, span = +rf.max - min;
  $('#fill').style.left = (rf.value - min) / span * 100 + '%';
  $('#fill').style.width = (rt.value - rf.value) / span * 100 + '%';
}
let t2;
[rf, rt].forEach(r => {
  r.oninput = () => years(r);
  r.onchange = () => { clearTimeout(t2); t2 = setTimeout(reload, 150); };
});

// студии: поиск и выбор (только «показать»)
let t3;
$('#dev-q').oninput = e => {
  clearTimeout(t3);
  const v = e.target.value.trim();
  if (!v) return renderDevs([]);
  t3 = setTimeout(async () => {
    try { renderDevs(await (await fetch('api.php?action=developers&search=' + encodeURIComponent(v))).json()); }
    catch (e) { renderDevs([]); }
  }, 350);
};
function renderDevs(found) {
  const box = $('#f-dev'); box.innerHTML = '';
  const list = [...devs].map(([id, name]) => ({ id, name }));
  found.forEach(f => { if (!devs.has(f.id)) list.push(f); });
  list.forEach(d => {
    const key = 'd' + d.id; st[key] = devs.has(d.id) ? 1 : 0;
    row(box, d.name, key, (k, s) => {
      s ? devs.set(d.id, d.name) : devs.delete(d.id);
      renderDevs(found); reload();
    }, true);
  });
}

(async function init() {
  years(rf);
  try { GENRES = await (await fetch('api.php?action=genres')).json(); } catch (e) {}
  try {
    const m = await (await fetch('api.php?action=mptags')).json();
    MP = [...m.map(t => ({ key: 'mp' + t.id, kind: 't', id: t.id, name: t.name })), ...MP];
  } catch (e) {}
  renderAll(); reload();
})();
