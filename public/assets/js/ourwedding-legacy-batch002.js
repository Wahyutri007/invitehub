(() => {
  const root = document.querySelector('[data-ourwedding-classic="002"]');
  if (!root) return;
  const dialog = root.querySelector('[data-ow-classic-gift]');
  let opener;
  root.querySelectorAll('[data-ow-gift-open]').forEach(button => {
    button.setAttribute('aria-haspopup', 'dialog');
    const open = event => { event.preventDefault(); opener = button; if (dialog && !dialog.open) dialog.showModal(); };
    button.addEventListener('click', open);
    if (button.tagName !== 'BUTTON') button.addEventListener('keydown', event => {
      if (event.key === 'Enter' || event.key === ' ') open(event);
    });
  });
  dialog?.querySelector('[data-ow-gift-close]')?.addEventListener('click', () => dialog.close());
  dialog?.addEventListener('click', event => { if (event.target === dialog) dialog.close(); });
  dialog?.addEventListener('close', () => opener?.focus());
})();
