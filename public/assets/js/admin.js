// Menu latéral masquable (mémorisé), saisie OTP, majuscules forcées.
document.addEventListener('DOMContentLoaded', () => {
  const layout = document.querySelector('.layout');
  if (layout && localStorage.getItem('rp-nav') === 'collapsed') layout.classList.add('collapsed');
  document.querySelectorAll('[data-toggle-nav]').forEach(b => b.addEventListener('click', () => {
    if (window.innerWidth <= 960) return layout.classList.toggle('open');
    layout.classList.toggle('collapsed');
    localStorage.setItem('rp-nav', layout.classList.contains('collapsed') ? 'collapsed' : 'open');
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
