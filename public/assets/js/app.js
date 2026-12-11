/* Football Betting Simulation — vanilla JS (DOM, events, validation, Fetch/AJAX) */
(function () {
  'use strict';

  const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
  const base = (document.querySelector('meta[name="base-url"]')?.content || '').replace(/\/$/, '');
  const api = (path) => base + '/api/' + path;

  /* ---------- mobile menu ---------- */
  const toggle = document.querySelector('.nav-toggle');
  const nav = document.getElementById('main-nav');
  toggle?.addEventListener('click', () => {
    const open = nav.classList.toggle('open');
    toggle.setAttribute('aria-expanded', String(open));
  });

  /* ---------- confirm dialogs (no inline JS because of the CSP) ---------- */
  document.addEventListener('submit', (ev) => {
    const msg = ev.target.dataset?.confirm;
    if (msg && !window.confirm(msg)) ev.preventDefault();
  });

  /* ---------- client-side validation (server re-validates everything) ---------- */
  const rules = {
    username: (v) => (/^[A-Za-z0-9_]{3,24}$/.test(v) ? '' : 'Username must be 3–24 characters: letters, numbers or underscore.'),
    email: (v) => (/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(v) && v.length <= 100 ? '' : 'Enter a valid email address.'),
    password: (v) => (v.length >= 8 && /[A-Za-z]/.test(v) && /\d/.test(v) ? '' : 'Password must be at least 8 characters and contain a letter and a number.'),
    new_password: (v) => (v === '' || rules.password(v) === '' ? '' : rules.password(v)),
    current_password: (v) => (v ? '' : 'Enter your current password.'),
    home_team: (v) => (v.length >= 2 && v.length <= 50 ? '' : 'Home team must be 2–50 characters.'),
    away_team: (v) => (v.length >= 2 && v.length <= 50 ? '' : 'Away team must be 2–50 characters.'),
    match_date: (v) => (v ? '' : 'Choose a date and time.'),
    home_score: (v) => (v === '' || (/^\d+$/.test(v) && +v <= 99) ? '' : 'Score must be 0–99.'),
    away_score: (v) => (v === '' || (/^\d+$/.test(v) && +v <= 99) ? '' : 'Score must be 0–99.'),
  };

  function setError(form, name, message) {
    const input = form.elements[name];
    const slot = form.querySelector('.field-error[data-for="' + name + '"]');
    if (slot) slot.textContent = message;
    input?.classList.toggle('invalid', Boolean(message));
  }

  function validateForm(form) {
    let ok = true;
    const kind = form.dataset.validate;
    for (const el of form.elements) {
      if (!el.name || el.type === 'hidden' || el.type === 'submit') continue;
      let msg = '';
      const v = el.value.trim();
      if (kind === 'login') {
        if (v === '') msg = 'This field is required.';
      } else if (kind === 'result') {
        if (!/^\d+$/.test(v) || +v > 99) msg = 'Score 0–99';
      } else if (rules[el.name]) {
        msg = rules[el.name](el.type === 'password' ? el.value : v);
      }
      if (kind === 'register' && el.name === 'password_confirm' && el.value !== form.elements.password.value) {
        msg = 'Passwords do not match.';
      }
      if (kind === 'match' && el.name === 'away_team' && !msg &&
          v.toLowerCase() === form.elements.home_team.value.trim().toLowerCase()) {
        msg = 'Home and away teams must be different.';
      }
      if (kind === 'match' && (el.name === 'home_score' || el.name === 'away_score') && !msg) {
        const other = form.elements[el.name === 'home_score' ? 'away_score' : 'home_score'].value.trim();
        if ((v === '') !== (other === '')) msg = 'Fill in both scores, or leave both empty.';
      }
      if (kind === 'result') { el.classList.toggle('invalid', Boolean(msg)); } else { setError(form, el.name, msg); }
      if (msg) ok = false;
    }
    return ok;
  }

  document.querySelectorAll('form[data-validate]').forEach((form) => {
    form.addEventListener('submit', (ev) => { if (!validateForm(form)) ev.preventDefault(); });
    form.addEventListener('blur', (ev) => {
      if (ev.target.name && form.dataset.validate !== 'login' && form.dataset.validate !== 'result' && rules[ev.target.name]) {
        setError(form, ev.target.name, rules[ev.target.name](ev.target.value.trim()));
      }
    }, true);
  });

  /* ---------- helpers to build DOM safely (textContent => no XSS) ---------- */
  function el(tag, props = {}, children = []) {
    const n = document.createElement(tag);
    for (const [k, v] of Object.entries(props)) {
      if (k === 'class') n.className = v; else if (k === 'text') n.textContent = v; else n.setAttribute(k, v);
    }
    children.forEach((c) => n.append(c));
    return n;
  }
  const LABELS = { home: 'Home win', draw: 'Draw', away: 'Away win' };

  function renderCard(m, canPredict, loggedIn) {
    const card = el('article', { class: 'match-card', 'data-match-id': m.match_id });
    card.append(el('div', { class: 'match-meta' }, [
      el('span', { class: 'badge ' + m.status, text: m.status.toUpperCase() }),
      el('span', { text: m.match_date + ' CAT' }),
    ]));
    card.append(el('div', { class: 'teams' }, [
      el('div', { text: m.home_team }),
      el('strong', { text: m.status === 'finished' ? m.home_score + ' – ' + m.away_score : 'VS' }),
      el('div', { text: m.away_team }),
    ]));
    if (m.open && canPredict) {
      const form = el('form', { class: 'predict-form', method: 'post', action: base + '/predict/' + m.match_id, 'data-match-id': m.match_id });
      form.append(el('input', { type: 'hidden', name: 'csrf_token', value: csrf }));
      form.append(el('div', { class: 'market-label', text: 'YOUR PREDICTION' }));
      const outs = el('div', { class: 'outcomes' });
      for (const k of ['home', 'draw', 'away']) {
        const input = el('input', { type: 'radio', name: 'outcome', value: k, required: 'required' });
        if (m.my_prediction === k) input.checked = true;
        outs.append(el('label', {}, [input, el('span', { text: LABELS[k] })]));
      }
      form.append(outs);
      form.append(el('button', { class: 'full', type: 'submit', text: m.my_prediction ? 'Update prediction' : 'Submit prediction' }));
      form.append(el('p', { class: 'predict-msg muted', 'aria-live': 'polite' }));
      card.append(form);
    } else if (m.open && loggedIn) {
      card.append(el('p', { class: 'muted', text: 'Admins record results from the admin panel.' }));
    } else if (m.open) {
      card.append(el('p', { class: 'muted' }, [el('a', { href: base + '/login', text: 'Log in' }), ' to predict this match.']));
    } else if (m.status === 'finished') {
      let t = 'Result recorded';
      if (m.my_prediction) t += ' · you picked ' + LABELS[m.my_prediction] + ' · ' + (m.my_points > 0 ? '+' + m.my_points + ' pts' : '0 pts');
      card.append(el('p', { class: 'result', text: t }));
    } else {
      card.append(el('p', { class: 'muted', text: 'Predictions closed · awaiting result' + (m.my_prediction ? ' · you picked ' + LABELS[m.my_prediction] : '') }));
    }
    return card;
  }

  /* ---------- LIVE SEARCH: GET /api/matches?q=&status= (Fetch + JSON) ---------- */
  const grid = document.getElementById('match-grid');
  const searchInput = document.getElementById('match-search');
  const statusSel = document.getElementById('match-status');
  const info = document.getElementById('search-info');
  let timer = null, controller = null;

  async function runSearch() {
    controller?.abort();
    controller = new AbortController();
    const params = new URLSearchParams({ q: searchInput.value.trim(), status: statusSel.value });
    try {
      const res = await fetch(api('matches') + '?' + params, { headers: { Accept: 'application/json' }, credentials: 'same-origin', signal: controller.signal });
      if (!res.ok) throw new Error('HTTP ' + res.status);
      const data = await res.json();
      grid.replaceChildren();
      const loggedIn = document.querySelector('.main-nav form[action$="/logout"]') !== null;
      data.matches.forEach((m) => grid.append(renderCard(m, data.can_predict, loggedIn)));
      if (!data.matches.length) grid.append(el('p', { class: 'empty', text: 'No matches found.' }));
      info.textContent = data.count + ' match' + (data.count === 1 ? '' : 'es') + ' found';
    } catch (err) {
      if (err.name !== 'AbortError') info.textContent = 'Search failed — please try again.';
    }
  }
  if (grid && searchInput) {
    searchInput.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(runSearch, 250); });
    statusSel.addEventListener('change', runSearch);
    searchInput.closest('form').addEventListener('submit', (ev) => { ev.preventDefault(); runSearch(); });
  }

  /* ---------- ASYNC PREDICT: POST /api/predict (JSON body + CSRF header) ---------- */
  document.addEventListener('submit', async (ev) => {
    const form = ev.target;
    if (!form.classList?.contains('predict-form')) return;
    ev.preventDefault();
    const msg = form.querySelector('.predict-msg');
    const choice = form.querySelector('input[name="outcome"]:checked');
    if (!choice) { msg.className = 'predict-msg err'; msg.textContent = 'Pick home win, draw or away win first.'; return; }
    const btn = form.querySelector('button[type="submit"]');
    btn.disabled = true;
    try {
      const res = await fetch(api('predict'), {
        method: 'POST', credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-Token': csrf },
        body: JSON.stringify({ match_id: Number(form.dataset.matchId), outcome: choice.value }),
      });
      const data = await res.json();
      if (!res.ok) throw new Error(data.error || 'Could not save prediction.');
      msg.className = 'predict-msg ok';
      msg.textContent = 'Saved: ' + data.label;
      btn.textContent = 'Update prediction';
    } catch (err) {
      msg.className = 'predict-msg err';
      msg.textContent = err.message;
    } finally {
      btn.disabled = false;
    }
  });

  /* ---------- LIVE LEADERBOARD: GET /api/leaderboard every 15 s ---------- */
  const board = document.getElementById('leaderboard-body');
  if (board) {
    const me = document.querySelector('.main-nav a[href$="/profile"]')?.textContent.trim();
    const refresh = async () => {
      try {
        const res = await fetch(api('leaderboard'), { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
        if (!res.ok) return;
        const { leaderboard } = await res.json();
        board.replaceChildren();
        leaderboard.forEach((r) => {
          const tr = el('tr', { class: r.username === me ? 'me' : '' }, [
            el('td', { text: String(r.rank) }), el('td', { text: r.username }),
            el('td', {}, [el('strong', { text: String(r.total_points) })]),
            el('td', { text: r.correct + ' / ' + r.settled }), el('td', { text: 'just now' }),
          ]);
          board.append(tr);
        });
        if (!leaderboard.length) board.append(el('tr', {}, [el('td', { colspan: '5', text: 'No players yet.' })]));
      } catch (e) { /* keep the old table on network errors */ }
    };
    setInterval(refresh, 15000);
  }
})();
