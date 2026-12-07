/* Regional artwork uses editable decoration layers, shared by public pages and the canvas. */
(() => {
  const root = document.querySelector('[data-invite-preview-root]');
  if (!root) return;
  const reduced = matchMedia('(prefers-reduced-motion: reduce)');
  const builder = root.dataset.builderRenderer === '1';
  const active = new Set();
  const observer = 'IntersectionObserver' in window ? new IntersectionObserver(entries => {
    entries.forEach(({ target, isIntersecting }) => {
      target.classList.toggle('regional-in-view', isIntersecting);
      if (isIntersecting) { target.classList.add('regional-revealed'); active.add(target); }
      else active.delete(target);
    });
  }, { threshold: .08 }) : null;
  const syncBlock = (node, style = {}, editing = builder) => {
    if (Object.hasOwn(style, 'regionalScene')) node.dataset.regionalScene = style.regionalScene || '';
    if (Object.hasOwn(style, 'regionalMotion')) node.dataset.regionalMotion = style.regionalMotion;
    const id = node.dataset.regionalScene;
    if (!id) { node.classList.remove('regional-scene'); observer?.unobserve(node); active.delete(node); return; }
    node.classList.add('regional-scene');
    node.classList.toggle('regional-static', editing || reduced.matches || node.dataset.regionalMotion === 'none');
    const water = ['sumatera-utara','sumatera-selatan','jambi','kepulauan-riau','bangka-belitung','bengkulu','kalimantan-selatan','sulawesi-barat','sulawesi-tenggara','maluku','papua','papua-barat-daya','papua-tengah','papua-selatan'].includes(id);
    node.dataset.regionalTransition = water ? 'water' : (/bali|yogyakarta|jawa/.test(id) ? 'veil' : 'mist');
    if (editing || reduced.matches || !observer) node.classList.add('regional-revealed');
    else observer.observe(node);
  };
  const scan = () => root.querySelectorAll('[data-regional-scene]').forEach(node => syncBlock(node));
  window.AdanaRegionalRuntime = { syncBlock, scan };
  scan();
  let scheduled = false;
  const update = () => {
    scheduled = false;
    if (builder || reduced.matches) return;
    active.forEach(node => {
      if (node.dataset.regionalMotion !== 'cinematic') { node.style.setProperty('--regional-depth', '0px'); return; }
      const bounds = node.getBoundingClientRect();
      const progress = Math.max(-1, Math.min(1, (innerHeight / 2 - bounds.top - bounds.height / 2) / innerHeight));
      node.style.setProperty('--regional-depth', (progress * 18).toFixed(2) + 'px');
    });
  };
  addEventListener('scroll', () => { if (!scheduled) { scheduled = true; requestAnimationFrame(update); } }, { passive: true });
  reduced.addEventListener('change', scan);
})();
