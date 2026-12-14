// Menu latéral (réduit mémorisé), menu du compte, panneaux et fenêtres, saisie OTP, lignes cliquables.
document.addEventListener('DOMContentLoaded', () => {
  const app = document.querySelector('[data-app]');
  const narrow = () => window.innerWidth < 1000;
  if (app && localStorage.getItem('rp-nav') === 'mini') app.classList.add('mini');
  document.querySelectorAll('[data-toggle-nav]').forEach(b => b.addEventListener('click', () => {
    if (narrow()) return app.classList.toggle('open');
    app.classList.toggle('mini');
    localStorage.setItem('rp-nav', app.classList.contains('mini') ? 'mini' : 'full');
  }));
  document.querySelectorAll('[data-close-nav]').forEach(b => b.addEventListener('click', () => app.classList.remove('open')));

  // Menu du compte
  document.querySelectorAll('[data-menu]').forEach(m => {
    m.querySelector('[data-menu-toggle]').addEventListener('click', e => { e.stopPropagation(); m.classList.toggle('open'); });
  });
  document.addEventListener('click', e => document.querySelectorAll('[data-menu].open').forEach(m => { if (!m.contains(e.target)) m.classList.remove('open'); }));

  // Panneaux et fenêtres : data-open="#id" affiche, data-close masque.
  const open = sel => { const el = document.querySelector(sel); if (!el) return; el.hidden = false; const f = el.querySelector('[autofocus],input:not([type=hidden]),textarea,select'); if (f) setTimeout(() => f.focus(), 50); };
  document.addEventListener('click', e => {
    const o = e.target.closest('[data-open]');
    if (o) { e.preventDefault(); return open(o.dataset.open); }
    const c = e.target.closest('[data-close]');
    if (c) { e.preventDefault(); const host = c.closest('[hidden], [data-overlay]') || c.closest('div[id]'); if (host) host.hidden = true; }
  });
  document.addEventListener('keydown', e => {
    if (e.key !== 'Escape') return;
    document.querySelectorAll('[data-menu].open').forEach(m => m.classList.remove('open'));
    document.querySelectorAll('[data-overlay]:not([hidden]), #notifs:not([hidden])').forEach(o => o.hidden = true);
  });
  document.querySelectorAll('[data-overlay][data-show]').forEach(o => o.hidden = false);

  // Lignes de tableau cliquables
  document.addEventListener('click', e => {
    const tr = e.target.closest('tr[data-href]');
    if (!tr || e.target.closest('a,button,input,select,label,form')) return;
    if (e.metaKey || e.ctrlKey) return window.open(tr.dataset.href, '_blank');
    window.location = tr.dataset.href;
  });

  // Confirmation avant une action sensible
  document.querySelectorAll('form[data-confirm]').forEach(f => f.addEventListener('submit', e => { if (!confirm(f.dataset.confirm)) e.preventDefault(); }));

  // Saisie OTP
  const otp = document.querySelectorAll('.otp input');
  const hidden = document.querySelector('input[name="code"]');
  const sync = () => { if (hidden) hidden.value = [...otp].map(i => i.value).join(''); };
  otp.forEach((inp, i) => {
    inp.addEventListener('input', () => { inp.value = inp.value.replace(/\D/g, '').slice(-1); if (inp.value && otp[i + 1]) otp[i + 1].focus(); sync(); if (hidden.value.length === otp.length) inp.form.submit(); });
    inp.addEventListener('keydown', e => { if (e.key === 'Backspace' && !inp.value && otp[i - 1]) otp[i - 1].focus(); });
    inp.addEventListener('paste', e => { const d = (e.clipboardData.getData('text') || '').replace(/\D/g, ''); if (!d) return; e.preventDefault(); otp.forEach((o, j) => o.value = d[j] || ''); sync(); if (hidden.value.length === otp.length) inp.form.submit(); });
  });
  if (otp[0]) otp[0].focus();

  document.querySelectorAll('[data-uppercase]').forEach(i => i.addEventListener('input', () => { const p = i.selectionStart; i.value = i.value.toUpperCase(); i.setSelectionRange(p, p); }));

  // Compte à rebours avant de pouvoir renvoyer un code
  const cd = document.querySelector('[data-countdown]');
  if (cd) {
    let s = +cd.dataset.countdown; const btn = document.querySelector('[data-resend]');
    const tick = () => { if (s > 0) { cd.textContent = 'Renvoyer dans ' + s + ' s'; btn && (btn.disabled = true); } else { cd.textContent = 'Renvoyer le code'; btn && (btn.disabled = false); } };
    tick(); const t = setInterval(() => { s--; tick(); if (s <= 0) clearInterval(t); }, 1000);
  }

  // Filtres qui s'appliquent dès qu'on les change
  document.querySelectorAll('[data-autosubmit]').forEach(el => el.addEventListener('change', () => el.form.submit()));

  // Champs numériques à boutons − / +
  document.querySelectorAll('[data-stepper]').forEach(st => {
    const input = st.querySelector('input');
    st.querySelectorAll('[data-step]').forEach(b => b.addEventListener('click', () => {
      const step = +input.step || 1, v = (+input.value || 0) + step * +b.dataset.step;
      input.value = Math.min(+input.max, Math.max(+input.min, v));
      input.dispatchEvent(new Event('input', { bubbles: true }));
    }));
  });
  const share = document.querySelector('input[name="reservation[pharmacy_share]"]'), rest = document.querySelector('[data-share-rest]');
  if (share && rest) share.addEventListener('input', () => { rest.textContent = 'RapidPharma : ' + (100 - (+share.value || 0)) + ' %'; });

  // Réponse ou note interne d'un ticket
  document.querySelectorAll('[data-reply]').forEach(f => {
    const ta = f.querySelector('textarea'), hint = f.querySelector('[data-reply-hint]');
    const sync = () => {
      const note = f.querySelector('input[name=internal]:checked')?.value === '1';
      f.classList.toggle('is-note', note);
      f.querySelectorAll('.seg label').forEach(l => l.classList.toggle('on', l.querySelector('input').checked));
      ta.placeholder = note ? ta.dataset.phNote : ta.dataset.phReply;
      if (hint) hint.textContent = note ? 'Visible par l’équipe seulement. Ctrl + Entrée pour enregistrer.' : 'Le demandeur est notifié dans son application. Ctrl + Entrée pour envoyer.';
    };
    f.querySelectorAll('input[name=internal]').forEach(r => r.addEventListener('change', sync));
    ta.addEventListener('keydown', e => { if (e.key === 'Enter' && (e.ctrlKey || e.metaKey) && ta.value.trim()) f.requestSubmit(); });
    sync();
  });

  // Rayon de diffusion : schéma et nombre d'officines couvertes
  document.querySelectorAll('[data-radius]').forEach(card => {
    const range = card.querySelector('input[type=range]'), span = +card.dataset.span, pts = JSON.parse(card.dataset.points || '[]');
    const circle = card.querySelector('[data-radius-circle]'), dots = card.querySelector('[data-radius-dots]');
    const value = card.querySelector('[data-radius-value]'), count = card.querySelector('[data-radius-count]');
    const maxInput = document.querySelector('input[name=radius_max]'), maxCircle = card.querySelector('[data-radius-max]');
    const ns = 'http://www.w3.org/2000/svg';
    const draw = () => {
      const r = +range.value, scale = 100 / span;
      circle.setAttribute('r', r * scale);
      range.style.setProperty('--p', ((r - range.min) / (range.max - range.min) * 100) + '%');
      value.textContent = String(r).replace('.', ',');
      if (maxInput && maxCircle) maxCircle.setAttribute('r', Math.min(+maxInput.value, span) * scale);
      dots.innerHTML = ''; let n = 0;
      pts.forEach(p => {
        const d = Math.hypot(p.x, p.y); if (d > span) return;
        const inside = d <= r; n += inside;
        const c = document.createElementNS(ns, 'circle');
        c.setAttribute('cx', p.x * scale); c.setAttribute('cy', p.y * scale); c.setAttribute('r', 3.2);
        c.setAttribute('fill', inside ? '#0A4A40' : '#F4B36B');
        dots.appendChild(c);
      });
      if (count) count.textContent = n;
    };
    range.addEventListener('input', draw); maxInput?.addEventListener('input', draw); draw();
  });

  // Toast éphémère
  document.querySelectorAll('.toast').forEach(t => setTimeout(() => t.remove(), 4000));
});

// Cloche : filtre des notifications par onglet (toutes, non lues, officines, support, finances).
document.querySelectorAll('[data-notifs]').forEach(drawer => {
  const tabs = drawer.querySelectorAll('[data-notif-tab]');
  tabs.forEach(tab => tab.addEventListener('click', () => {
    const k = tab.dataset.notifTab;
    tabs.forEach(t => { t.classList.toggle('on', t === tab); t.setAttribute('aria-selected', t === tab ? 'true' : 'false'); });
    let shown = 0;
    drawer.querySelectorAll('.notif[data-tab]').forEach(n => {
      const ok = k === 'all' || (k === 'unread' ? n.dataset.unread === '1' : n.dataset.tab === k);
      n.hidden = !ok; if (ok) shown++;
    });
    drawer.querySelectorAll('[data-notif-group]').forEach(g => {
      let el = g.nextElementSibling, any = false;
      while (el && el.matches('.notif')) { if (!el.hidden) any = true; el = el.nextElementSibling; }
      g.hidden = !any;
    });
    const empty = drawer.querySelector('[data-notif-empty]');
    if (empty) empty.hidden = shown > 0;
  }));
});
