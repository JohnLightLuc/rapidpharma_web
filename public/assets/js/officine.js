// Espace pharmacie : menu, cloche, son, fenêtres, comptes à rebours et formulaires des écrans.
const $ = (s, el = document) => el.querySelector(s);
const $$ = (s, el = document) => [...el.querySelectorAll(s)];
const pad = n => String(n).padStart(2, '0');
const fcfa = n => Math.round(n).toLocaleString('fr-FR').replace(/ | /g, ' ') + ' FCFA';

document.addEventListener('DOMContentLoaded', () => {
  // Menu latéral : réduit sur ordinateur (mémorisé), tiroir sur mobile.
  const app = $('[data-app]');
  const navIcon = $('[data-nav-icon]');
  const setIcon = () => { if (navIcon) navIcon.textContent = app.classList.contains('mini') ? 'left_panel_open' : 'left_panel_close'; };
  if (app && localStorage.getItem('rp-off-nav') === 'mini' && innerWidth > 960) app.classList.add('mini');
  if (app) setIcon();
  $$('[data-toggle-nav]').forEach(b => b.addEventListener('click', () => {
    if (innerWidth <= 960) return app.classList.toggle('open');
    app.classList.toggle('mini');
    localStorage.setItem('rp-off-nav', app.classList.contains('mini') ? 'mini' : 'full');
    setIcon();
  }));

  // Cloche
  const bell = $('[data-bell]');
  if (bell) {
    $('[data-bell-toggle]', bell).addEventListener('click', e => { e.stopPropagation(); bell.classList.toggle('open'); e.currentTarget.setAttribute('aria-expanded', bell.classList.contains('open')); });
    document.addEventListener('click', e => { if (!bell.contains(e.target)) bell.classList.remove('open'); });
  }

  // Son des alertes : une note quand le nombre de requêtes en attente augmente.
  const sound = $('[data-sound]');
  if (sound) {
    const on = () => localStorage.getItem('rp-sound') !== 'off';
    const paint = () => { sound.classList.toggle('on', on()); $('.ms', sound).textContent = on() ? 'volume_up' : 'volume_off'; sound.title = on() ? 'Couper le son des alertes' : 'Activer le son des alertes'; };
    paint();
    sound.addEventListener('click', () => { localStorage.setItem('rp-sound', on() ? 'off' : 'on'); paint(); });
    const badge = $('a.nav-item[href$="/requetes"] .nav-badge');
    const pending = badge ? +badge.textContent : 0;
    const before = +(sessionStorage.getItem('rp-pending') || 0);
    sessionStorage.setItem('rp-pending', pending);
    if (on() && pending > before) {
      try { const C = window.AudioContext || window.webkitAudioContext; const ac = new C(); [0, .18].forEach(t => { const o = ac.createOscillator(), g = ac.createGain(); o.frequency.value = 880; g.gain.setValueAtTime(.12, ac.currentTime + t); g.gain.exponentialRampToValueAtTime(.001, ac.currentTime + t + .15); o.connect(g).connect(ac.destination); o.start(ac.currentTime + t); o.stop(ac.currentTime + t + .16); }); } catch (e) {}
    }
  }

  // Fenêtres : [data-open="id"] ouvre, [data-close] ou Échap ferme.
  const close = m => { m.hidden = true; };
  $$('[data-open]').forEach(b => b.addEventListener('click', e => { e.preventDefault(); const m = document.getElementById(b.dataset.open); if (m) { m.hidden = false; const f = $('input:not([type=hidden]),textarea', m); if (f && !b.dataset.nofocus) f.focus(); } }));
  $$('[data-modal]').forEach(m => $$('[data-close]', m).forEach(c => c.addEventListener('click', e => { e.preventDefault(); if (m.dataset.back) location.href = m.dataset.back; else close(m); })));
  document.addEventListener('keydown', e => { if (e.key === 'Escape') $$('[data-modal]:not([hidden])').forEach(m => { if (m.dataset.back) location.href = m.dataset.back; else close(m); }); });

  // Code à 6 chiffres reçu par SMS : envoi automatique.
  $$('[data-otp]').forEach(i => i.addEventListener('input', () => { i.value = i.value.replace(/\D/g, '').slice(0, 6); if (i.value.length === 6) i.form.submit(); }));
  $$('[data-uppercase]').forEach(i => i.addEventListener('input', () => { const p = i.selectionStart; i.value = i.value.toUpperCase(); i.setSelectionRange(p, p); }));
  const cd = $('[data-resend-in]');
  if (cd) { let s = +cd.dataset.resendIn; const btn = $('[data-resend]'); const t = setInterval(() => { s--; cd.textContent = s > 0 ? ' · renvoi possible dans ' + s + ' s' : ''; if (s <= 0) { clearInterval(t); if (btn) btn.disabled = false; } }, 1000); }

  // Comptes à rebours : data-left-to="ISO" ; classes hot (< 30 min) et late.
  const fmtLeft = s => s >= 3600 ? Math.floor(s / 3600) + ' h ' + pad(Math.floor(s % 3600 / 60)) + ' min' : Math.floor(s / 60) + ' min ' + pad(s % 60) + ' s';
  const tick = () => $$('[data-left-to]').forEach(el => {
    const s = Math.floor((new Date(el.dataset.leftTo) - Date.now()) / 1000);
    const box = el.closest('[data-left-box]') || el;
    el.textContent = s > 0 ? (el.dataset.prefix || '') + fmtLeft(s) : (el.dataset.late || 'Délai dépassé');
    box.classList.toggle('hot', s > 0 && s < 1800);
    box.classList.toggle('late', s <= 0);
  });
  tick(); setInterval(tick, 1000);

  // Écran ouvert : actualisation, sauf pendant une saisie ou une fenêtre ouverte.
  $$('[data-autorefresh]').forEach(el => setInterval(() => {
    const a = document.activeElement;
    if ((a && ['INPUT', 'TEXTAREA', 'SELECT'].includes(a.tagName) && a.value) || $('[data-modal]:not([hidden])') || $('.dirty')) return;
    location.reload();
  }, +el.dataset.autorefresh * 1000));

  answerForm(); pickupForm(); teamForms(); chat(); profile(); signup(); articleForm(); codeScreen();
});

// W20 · Réponse à une requête : cocher, quantité, prix, total et type de réponse.
function answerForm() {
  const f = $('[data-answer]');
  if (!f) return;
  const list = $('[data-lines]', f);
  const update = () => {
    const lines = $$('[data-line]', f);
    let on = 0, total = 0, bad = false;
    lines.forEach(l => {
      const chk = $('[data-avail]', l), q = $('[data-q]', l), p = $('[data-price]', l), name = $('[data-name]', l);
      l.classList.toggle('on', chk.checked);
      const sub = (+q.value || 0) * (+p.value || 0);
      $('[data-sub]', l).textContent = p.value ? fcfa(sub) : '';
      if (chk.checked) { on++; total += sub; if (!p.value || (name && !name.value.trim())) bad = true; }
    });
    const all = on === lines.length && on > 0;
    f.classList.toggle('has-on', on > 0);
    $('[data-has]', f).hidden = on === 0;
    $('[data-none]', f).hidden = on > 0;
    $('[data-count]', f).textContent = on + ' / ' + lines.length + ' disponible(s) · ' + fcfa(total);
    const send = $('[data-send]', f);
    send.textContent = 'Envoyer · ' + (all ? 'Tout disponible' : 'En partie');
    send.classList.toggle('orange', !all);
    send.dataset.bad = bad ? '1' : '';
  };
  f.addEventListener('click', e => {
    const b = e.target.closest('[data-step]');
    if (b) { e.preventDefault(); const q = $('[data-q]', b.closest('[data-line]')); q.value = Math.max(1, Math.min(99, (+q.value || 1) + (+b.dataset.step))); update(); }
    const rm = e.target.closest('[data-remove]');
    if (rm) { e.preventDefault(); rm.closest('[data-line]').remove(); update(); }
  });
  f.addEventListener('input', update);
  f.addEventListener('change', update);
  const add = $('[data-add-line]', f);
  if (add) add.addEventListener('click', e => {
    e.preventDefault();
    const i = Date.now();
    const tpl = $('#line-template').innerHTML.replaceAll('__i__', i);
    list.insertAdjacentHTML('beforeend', tpl);
    update();
    $('[data-name]', list.lastElementChild).focus();
  });
  $('[data-send]', f).addEventListener('click', e => {
    if (e.currentTarget.dataset.bad) { e.preventDefault(); const err = $('[data-form-err]', f); err.hidden = false; }
  });
  update();
}

// W40 · Retrait : le code saisi doit être celui de la mise de côté.
function pickupForm() {
  const f = $('[data-pickup]');
  if (!f) return;
  const input = $('[data-pickup-code]', f), expected = f.dataset.expected.replace(/\s/g, '');
  const update = () => {
    const v = input.value.replace(/\s/g, '').toUpperCase();
    const ok = v.length === 6 && v === expected, bad = v.length === 6 && !ok;
    input.classList.toggle('ok', ok); input.classList.toggle('bad', bad);
    $('[data-pickup-ok]', f).hidden = !ok;
    $('[data-pickup-bad]', f).hidden = !bad;
    const ready = ok && $('input[name=counter_payment]:checked', f) && $('input[name=prescription_checked]', f).checked;
    $('[data-pickup-send]', f).classList.toggle('off', !ready);
    $('[data-pickup-send]', f).disabled = !ready;
  };
  f.addEventListener('input', update); f.addEventListener('change', update); update();
}

// W80 · Équipe : modifications à valider, « Tout cocher ».
function teamForms() {
  $$('[data-member]').forEach(f => {
    const card = f.closest('.member');
    const snap = () => new URLSearchParams(new FormData(f)).toString();
    const first = snap();
    const update = () => {
      card.classList.toggle('dirty', snap() !== first);
      const boxes = $$('input[name="rights[]"]', f), n = boxes.filter(b => b.checked).length;
      boxes.forEach(b => { const ck = $('.ck', b.closest('.right')); if (ck) ck.textContent = b.checked ? 'check_box' : 'check_box_outline_blank'; });
      const cnt = $('[data-rcount]', card); if (cnt) cnt.textContent = '· ' + n + ' / ' + boxes.length + ' menus';
      const all = $('[data-all]', card); if (all) all.textContent = n === boxes.length ? 'Tout décocher' : 'Tout cocher';
    };
    f.addEventListener('change', update);
    const all = $('[data-all]', card);
    if (all) all.addEventListener('click', e => { e.preventDefault(); const boxes = $$('input[name="rights[]"]', f); const to = !boxes.every(b => b.checked); boxes.forEach(b => b.checked = to); update(); });
    const cancel = $('[data-cancel]', card);
    if (cancel) cancel.addEventListener('click', e => { e.preventDefault(); f.reset(); update(); });
    update();
  });
  // Ajout d'un assistant : droits proposés
  $$('[data-rights-pick]').forEach(b => b.addEventListener('click', () => { const i = $('input', b); i.checked = !i.checked; b.classList.toggle('on', i.checked); }));
}

// W50 · Discussions : réponses rapides, pièce jointe, fil en bas.
function chat() {
  const thread = $('[data-thread]');
  if (thread) thread.scrollTop = thread.scrollHeight;
  const f = $('[data-composer]');
  if (!f) return;
  $$('[data-quick]').forEach(b => b.addEventListener('click', () => { $('input[name=body]', f).value = b.dataset.quick; f.submit(); }));
  const file = $('input[type=file]', f);
  file.addEventListener('change', () => { $('.attach', f).classList.toggle('has', file.files.length > 0); $('.attach', f).title = file.files.length ? file.files[0].name : 'Joindre une photo ou une ordonnance'; });
}

// W90 · Profil : jours fermés, recherche dans le référentiel des prises en charge, carte.
function profile() {
  $$('[data-hour]').forEach(h => { const c = $('input[type=checkbox]', h); const u = () => h.classList.toggle('closed', !c.checked); c.addEventListener('change', u); u(); });
  const q = $('[data-agr-q]');
  if (q) {
    const catalog = JSON.parse(q.dataset.catalog || '[]');
    const taken = JSON.parse(q.dataset.taken || '[]').map(s => s.toLowerCase());
    const sugg = $('[data-agr-sugg]'), add = $('[data-agr-add]'), hint = $('[data-agr-hint]'), form = $('[data-agr-form]');
    const pick = name => { $('input[name=name]', form).value = name; form.submit(); };
    const render = () => {
      const v = q.value.trim().toLowerCase();
      const hits = catalog.filter(o => !taken.includes(o.name.toLowerCase()) && (!v || o.name.toLowerCase().includes(v) || (o.sigle || '').toLowerCase().includes(v))).slice(0, v ? 8 : 4);
      sugg.innerHTML = '';
      hits.forEach(o => { const b = document.createElement('button'); b.type = 'button'; b.className = 'chip dash'; b.textContent = '+ ' + o.name; b.onclick = () => pick(o.name); sugg.appendChild(b); });
      const exact = catalog.some(o => o.name.toLowerCase() === v || (o.sigle || '').toLowerCase() === v);
      const none = v.length >= 2 && !exact && !hits.length;
      add.hidden = hint.hidden = !none;
      $('[data-agr-label]', add).textContent = q.value.trim().toUpperCase();
    };
    q.addEventListener('input', render);
    q.addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); const first = $('button', sugg); if (first) first.click(); else if (!add.hidden) add.click(); } });
    add.addEventListener('click', () => pick(q.value.trim()));
    render();
  }
  const map = $('[data-map]');
  if (map && window.L) {
    const lat = $('input[name=lat]'), lng = $('input[name=lng]');
    const start = [+map.dataset.lat || 5.345, +map.dataset.lng || -4.024];
    const m = L.map(map, { zoomControl: true }).setView(start, map.dataset.lat ? 16 : 12);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '© OpenStreetMap' }).addTo(m);
    const mk = L.marker(start, { draggable: !map.dataset.readonly }).addTo(m);
    const set = p => { mk.setLatLng(p); if (lat) { lat.value = p.lat.toFixed(6); lng.value = p.lng.toFixed(6); } const c = $('[data-coords]'); if (c) c.textContent = p.lat.toFixed(5) + ', ' + p.lng.toFixed(5); };
    mk.on('dragend', () => set(mk.getLatLng()));
    if (!map.dataset.readonly) m.on('click', e => set(e.latlng));
    $$('[data-locate-map]').forEach(b => b.addEventListener('click', () => navigator.geolocation && navigator.geolocation.getCurrentPosition(p => { const ll = L.latLng(p.coords.latitude, p.coords.longitude); set(ll); m.setView(ll, 17); })));
  }
}

// W02 · Inscription : position partagée ou lien Google Maps, commune seulement à Abidjan, pièces jointes.
function signup() {
  $$('[data-locate]').forEach(b => b.addEventListener('click', () => {
    if (!navigator.geolocation) return;
    b.disabled = true;
    navigator.geolocation.getCurrentPosition(p => { b.form.lat.value = p.coords.latitude.toFixed(6); b.form.lng.value = p.coords.longitude.toFixed(6); b.classList.add('ok'); $('span:last-child', b).textContent = 'Position enregistrée · ' + p.coords.latitude.toFixed(5) + ', ' + p.coords.longitude.toFixed(5); b.disabled = false; },
      () => { b.disabled = false; alert('Position indisponible : collez un lien Google Maps.'); });
  }));
  $$('[data-maps-link]').forEach(i => i.addEventListener('input', () => {
    const m = i.value.match(/@(-?\d+\.\d+),(-?\d+\.\d+)/) || i.value.match(/[?&](?:q|ll|query)=(-?\d+\.\d+),\s*(-?\d+\.\d+)/) || i.value.match(/(-?\d+\.\d+),\s*(-?\d+\.\d+)/);
    if (m) { i.form.lat.value = (+m[1]).toFixed(6); i.form.lng.value = (+m[2]).toFixed(6); i.style.borderColor = '#0B7A68'; }
  }));
  const ville = $('[data-ville]');
  if (ville) { const box = $('[data-commune]'); const sync = () => { const on = ville.value === 'Abidjan'; box.hidden = !on; $('select', box).required = on; }; ville.addEventListener('change', sync); sync(); }
  $$('.doc input[type=file]').forEach(i => i.addEventListener('change', () => { const d = i.closest('.doc'); if (i.files.length) { d.classList.add('ok'); $('span', d).textContent = i.files[0].name; $('.ms', d).textContent = 'check_circle'; } }));
}

// W60 · Conseil : aperçu de l'image.
function articleForm() {
  $$('[data-cover]').forEach(i => i.addEventListener('change', () => {
    const drop = i.closest('.cover-drop');
    if (i.files[0]) { drop.style.backgroundImage = 'url(' + URL.createObjectURL(i.files[0]) + ')'; $('[data-cover-label]', drop).textContent = ''; }
  }));
}

// W30 · Remise d'un code : mode de remise.
function codeScreen() {
  $$('[data-code-mode]').forEach(b => b.addEventListener('click', () => {
    $$('[data-code-mode]').forEach(x => x.classList.toggle('on', x === b));
    $$('[data-mode-panel]').forEach(p => p.hidden = p.dataset.modePanel !== b.dataset.codeMode);
  }));
  $$('[data-print]').forEach(b => b.addEventListener('click', () => window.print()));
}

// W75 · Étiquette de la box : seule la carte du QR code part à l'impression.
document.addEventListener('click', e => {
  const b = e.target.closest('[data-print-el]');
  if (!b) return;
  const el = document.querySelector(b.dataset.printEl);
  const w = window.open('', '_blank', 'width=480,height=640');
  w.document.write('<!DOCTYPE html><html lang="fr"><head><meta charset="utf-8"><title>Étiquette</title><link rel="stylesheet" href="' + document.querySelector('link[href*="officine.css"]').href + '"><link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet"></head><body style="background:#fff;padding:24px">' + el.outerHTML + '</body></html>');
  w.document.close();
  w.onload = () => { w.focus(); w.print(); };
});
