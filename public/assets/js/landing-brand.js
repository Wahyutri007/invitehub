(() => {
  const header = document.querySelector('[data-brand-header]');
  if (!header) return;
  document.body.classList.add('ih-enhanced');
  const toggle = header.querySelector('[data-brand-toggle]');
  const menu = header.querySelector('[data-brand-menu]');
  const backdrop = document.querySelector('[data-brand-backdrop]');
  const mobile = window.matchMedia('(max-width: 1000px)');
  const setMenu = (open, restoreFocus = true) => {
    const active = open && mobile.matches;
    header.classList.toggle('is-open', active);
    toggle.setAttribute('aria-expanded', String(active));
    toggle.setAttribute('aria-label', active ? 'Tutup menu navigasi' : 'Buka menu navigasi');
    menu.inert = mobile.matches && !active;
    backdrop.hidden = !active;
    document.body.classList.toggle('ih-menu-open', active);
    if (active) menu.querySelector('a').focus();
    else if (restoreFocus) toggle.focus();
  };
  toggle.addEventListener('click', () => setMenu(!header.classList.contains('is-open')));
  header.querySelector('[data-brand-close]').addEventListener('click', () => setMenu(false));
  backdrop.addEventListener('click', () => setMenu(false));
  menu.querySelectorAll('a').forEach(link => link.addEventListener('click', () => setMenu(false, false)));
  document.addEventListener('keydown', event => {
    if (!header.classList.contains('is-open')) return;
    if (event.key === 'Escape') { setMenu(false); return; }
    if (event.key !== 'Tab') return;
    const controls = [...menu.querySelectorAll('a,button')].filter(element => element.offsetParent !== null);
    const first = controls[0];
    const last = controls[controls.length - 1];
    if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); }
    else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
  });
  mobile.addEventListener('change', () => setMenu(false, false));
  setMenu(false, false);

  document.querySelectorAll('[data-ad-id]').forEach(ad => {
    try { if (localStorage.getItem(`adanaDismissedAd:${ad.dataset.adId}`) === '1') ad.hidden = true; } catch (_) {}
  });
  document.querySelectorAll('[data-dismiss-ad]').forEach(button => button.addEventListener('click', () => {
    const ad = button.closest('[data-ad-id]');
    if (!ad) return;
    ad.hidden = true;
    try { localStorage.setItem(`adanaDismissedAd:${ad.dataset.adId}`, '1'); } catch (_) {}
  }));
})();
