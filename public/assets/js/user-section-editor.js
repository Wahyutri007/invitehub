(() => {
  const preview = document.querySelector('[data-uw-preview]');
  if (!preview) return;
  const frame = preview.querySelector('iframe');
  const viewport = preview.querySelector('[data-uw-preview-viewport]');
  let dialog;
  const fit = () => {
    const available = preview.querySelector('.uw-preview-frame').clientWidth - 16;
    if (available <= 0) return;
    const scale = Math.min(1, available / 390, Math.max(320, innerHeight - 180) / 844);
    viewport.style.width = `${390 * scale}px`;
    viewport.style.height = `${844 * scale}px`;
    viewport.style.setProperty('--uw-preview-scale', scale);
  };
  new ResizeObserver(fit).observe(preview.querySelector('.uw-preview-frame'));
  window.addEventListener('resize', () => {
    if (innerWidth > 850 && dialog?.open) dialog.close();
    fit();
  });
  preview.querySelector('[data-uw-preview-refresh]').addEventListener('click', () => {
    const url = new URL(frame.src);
    url.searchParams.set('_preview', Date.now());
    frame.src = url.href;
  });
  const trigger = document.querySelector('[data-uw-preview-open]');
  trigger?.addEventListener('click', () => {
    if (dialog?.open) return;
    const marker = document.createComment('preview-position');
    preview.before(marker);
    dialog = document.createElement('dialog');
    dialog.className = 'uw-preview-dialog';
    dialog.setAttribute('aria-label', 'Preview undangan');
    dialog.append(preview);
    document.body.append(dialog);
    dialog.addEventListener('close', () => {
      marker.before(preview);
      marker.remove();
      dialog.remove();
      trigger.focus({preventScroll:true});
      fit();
    }, {once:true});
    dialog.showModal();
    fit();
  });
  preview.querySelector('[data-uw-preview-close]').addEventListener('click', () => dialog?.close());
  fit();
})();
