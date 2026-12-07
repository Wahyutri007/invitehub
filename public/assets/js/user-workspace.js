(() => {
  let dirty = false;
  const editForm = document.querySelector('[data-uw-edit-form]');
  editForm?.addEventListener('input', () => {
    dirty = true;
    const state = editForm.querySelector('[data-uw-save-state]');
    if (state) {
      state.textContent = 'Ada perubahan yang belum disimpan';
      state.setAttribute('data-uw-dirty', '');
    }
  });
  window.addEventListener('beforeunload', event => {
    if (!dirty) return;
    event.preventDefault();
    event.returnValue = '';
  });
  const syncEvents = () => {
    const mode = document.querySelector('[name="reception_mode"]:checked')?.value;
    document.querySelectorAll('[data-uw-separate]').forEach(panel => { panel.hidden = mode !== 'separate'; });
    document.querySelectorAll('.uw-event-panel').forEach(panel => {
      const active = panel.querySelector('[data-uw-event-toggle]')?.checked && !panel.hidden;
      panel.classList.toggle('is-off', !active);
      panel.querySelectorAll('.uw-event-fields input, .uw-event-fields textarea').forEach(input => {
        input.disabled = !active;
        input.required = !!active && /\[(title|event_date|event_time|venue)\]$/.test(input.name);
      });
    });
  };
  document.addEventListener('change', event => {
    if (event.target.matches('[name="reception_mode"], [data-uw-event-toggle]')) syncEvents();
  });
  syncEvents();
  document.addEventListener('click', async event => {
    const confirmButton = event.target.closest('[data-uw-confirm]');
    if (confirmButton && !window.confirm(confirmButton.dataset.uwConfirm)) {
      event.preventDefault();
      return;
    }
    const button = event.target.closest('[data-uw-copy]');
    if (!button) return;
    const text = button.dataset.uwCopy;
    try {
      if (navigator.clipboard && window.isSecureContext) {
        await navigator.clipboard.writeText(text);
      } else {
        const field = document.createElement('textarea');
        field.value = text;
        field.style.cssText = 'position:fixed;left:-9999px;top:0';
        document.body.append(field);
        field.select();
        const copied = document.execCommand('copy');
        field.remove();
        if (!copied) throw new Error('copy');
      }
      const label = button.textContent;
      button.textContent = 'Tersalin';
      button.setAttribute('aria-live', 'polite');
      setTimeout(() => { button.textContent = label; }, 2000);
    } catch {
      window.prompt('Salin link undangan ini:', text);
    }
  });
  document.addEventListener('submit', () => { dirty = false; });
})();
