// Menu latéral masquable (mémorisé), saisie OTP, majuscules forcées.
document.addEventListener('DOMContentLoaded', () => {
  const layout = document.querySelector('.layout');
  if (layout && localStorage.getItem('rp-off-nav') === 'collapsed') layout.classList.add('collapsed');
  document.querySelectorAll('[data-toggle-nav]').forEach(b => b.addEventListener('click', () => {
    if (window.innerWidth <= 960) return layout.classList.toggle('open');
    layout.classList.toggle('collapsed');
    localStorage.setItem('rp-off-nav', layout.classList.contains('collapsed') ? 'collapsed' : 'open');
  }));

  const otp = document.querySelectorAll('.otp input');
  const hidden = document.querySelector('input[name="code"]');
  const sync = () => { if (hidden) hidden.value = [...otp].map(i => i.value).join(''); };
  otp.forEach((inp, i) => {
    inp.addEventListener('input', () => { inp.value = inp.value.replace(/\D/g, '').slice(-1); if (inp.value && otp[i + 1]) otp[i + 1].focus(); sync(); if (hidden.value.length === otp.length) inp.form.submit(); });
    inp.addEventListener('keydown', e => { if (e.key === 'Backspace' && !inp.value && otp[i - 1]) otp[i - 1].focus(); });
    inp.addEventListener('paste', e => { const d = (e.clipboardData.getData('text') || '').replace(/\D/g, ''); if (!d) return; e.preventDefault(); otp.forEach((o, j) => o.value = d[j] || ''); sync(); });
  });

  document.querySelectorAll('[data-uppercase]').forEach(i => i.addEventListener('input', () => { const p = i.selectionStart; i.value = i.value.toUpperCase(); i.setSelectionRange(p, p); }));

  const cd = document.querySelector('[data-countdown]');
  if (cd) { let s = +cd.dataset.countdown; const btn = document.querySelector('[data-resend]'); const t = setInterval(() => { s--; cd.textContent = s > 0 ? 'Renvoyer dans ' + s + ' s' : ''; if (s <= 0) { clearInterval(t); if (btn) btn.disabled = false; } }, 1000); }
});

// Compte à rebours de retrait : <span data-deadline="ISO">
document.querySelectorAll('[data-deadline]').forEach(el => {
  const end = new Date(el.dataset.deadline).getTime();
  const tick = () => { const s = Math.max(0, Math.floor((end - Date.now()) / 1000)); el.textContent = s ? Math.floor(s / 3600) + ' h ' + String(Math.floor(s % 3600 / 60)).padStart(2, '0') + ' min' : 'Délai dépassé'; el.style.color = s < 1800 ? '#A8322A' : ''; };
  tick(); setInterval(tick, 30000);
});
// Réponse à une requête : total recalculé à la saisie
const resp = document.querySelector('[data-response-form]');
if (resp) { const upd = () => { let t = 0; resp.querySelectorAll('[data-line]').forEach(l => { const price = l.querySelector('[data-price]'); const on = l.querySelector('[data-avail]').checked; price.disabled = !on; if (on) t += (+price.value || 0) * (+l.querySelector('[data-q]').value || 1); }); resp.querySelector('[data-total]').textContent = t.toLocaleString('fr-FR') + ' F'; }; resp.addEventListener('input', upd); resp.addEventListener('change', upd); upd(); }
// Inscription : position de la pharmacie, commune seulement à Abidjan
document.querySelectorAll('[data-locate]').forEach(b => b.addEventListener('click', () => {
  if (!navigator.geolocation) return;
  b.disabled = true;
  navigator.geolocation.getCurrentPosition(p => { b.form.lat.value = p.coords.latitude.toFixed(6); b.form.lng.value = p.coords.longitude.toFixed(6); b.textContent = 'Position enregistrée'; }, () => { b.disabled = false; alert('Position indisponible : saisissez les coordonnées.'); });
}));
const ville = document.querySelector('[data-ville]');
if (ville) { const box = document.querySelector('[data-commune]'); const sync = () => { const on = ville.value === 'Abidjan'; box.style.display = on ? '' : 'none'; box.querySelector('select').required = on; }; ville.addEventListener('change', sync); sync(); }
// Écran ouvert : actualisation sauf pendant une saisie
document.querySelectorAll('[data-autorefresh]').forEach(el => setInterval(() => { const a = document.activeElement; if (!(a && ['INPUT', 'TEXTAREA', 'SELECT'].includes(a.tagName) && a.value)) location.reload(); }, +el.dataset.autorefresh * 1000));
