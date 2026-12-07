document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('[data-countdown]').forEach((el) => {
    const target = new Date(el.dataset.countdown).getTime();
    const slots = el.querySelectorAll('strong');
    const tick = () => {
      const diff = Math.max(0, target - Date.now());
      const d = Math.floor(diff / (1000 * 60 * 60 * 24));
      const h = Math.floor((diff / (1000 * 60 * 60)) % 24);
      const m = Math.floor((diff / (1000 * 60)) % 60);
      const s = Math.floor((diff / 1000) % 60);
      [d, h, m, s].forEach((v, i) => { if (slots[i]) slots[i].textContent = String(v).padStart(2, '0'); });
    };
    tick();
    setInterval(tick, 1000);
  });

  const music = document.getElementById('inviteMusic');
  const toggle = document.querySelector('[data-music-toggle]');
  const openBtn = document.querySelector('[data-open-invite]');
  const musicStatus = document.querySelector('[data-music-status]');
  const updateMusicControl = () => {
    if (!toggle || !music) return;
    toggle.textContent = music.paused ? '♪' : '❚❚';
    toggle.setAttribute('aria-pressed', String(!music.paused));
    toggle.setAttribute('aria-label', music.paused ? 'Putar musik' : 'Jeda musik');
  };
  const playMusic = () => {
    if (!music) return;
    music.play().then(() => {
      if (musicStatus) musicStatus.textContent = '';
    }).catch(() => {
      if (musicStatus) musicStatus.textContent = 'Musik belum dapat diputar. Ketuk tombol musik untuk mencoba lagi.';
      updateMusicControl();
    });
  };
  if (openBtn) openBtn.addEventListener('click', playMusic);
  if (toggle && music) {
    toggle.addEventListener('click', () => {
      if (music.paused) playMusic();
      else music.pause();
    });
    music.addEventListener('play', updateMusicControl);
    music.addEventListener('pause', updateMusicControl);
    music.addEventListener('error', () => {
      if (musicStatus) musicStatus.textContent = 'Musik belum tersedia. Silakan ulang preview.';
      updateMusicControl();
    });
    updateMusicControl();
  }

  const preview = document.querySelector('[data-interactive-preview]');
  if (preview) {
    const cover = preview.querySelector('.block-type-cover');
    const contents = [...preview.querySelectorAll(':scope > .wedding-block:not(.block-type-cover)')];
    const finishOpening = () => {
      preview.classList.replace('is-preview-closed', 'is-preview-open');
      if (cover) cover.hidden = true;
      contents.forEach(section => { section.inert = false; });
      window.scrollTo({ top: 0, behavior: 'instant' });
      if (contents[0]) {
        contents[0].tabIndex = -1;
        contents[0].focus({ preventScroll: true });
      }
    };
    contents.forEach(section => { section.inert = Boolean(cover && openBtn); });
    if (!cover || !openBtn) finishOpening();
    else openBtn.addEventListener('click', () => {
      if (openBtn.disabled) return;
      openBtn.disabled = true;
      const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
      if (reduced || !cover.animate) { finishOpening(); return; }
      cover.animate([{ opacity: 1, transform: 'translateY(0)' }, { opacity: 0, transform: 'translateY(-12%)' }],
        { duration: 650, easing: 'cubic-bezier(.4,0,.2,1)', fill: 'forwards' }).finished.then(finishOpening, finishOpening);
    });
    document.addEventListener('keydown', event => {
      if (event.key === 'Escape' && window.parent !== window) {
        window.parent.postMessage({ type: 'adana:preview-close' }, window.location.origin);
      }
    });
  }
});

// v4.3 Drag & Drop Builder + exact public-renderer live preview
(() => {
  const afterElement = (container, y) => {
    const items = [...container.querySelectorAll('.builder-item:not(.dragging)')];
    return items.reduce((closest, child) => {
      const box = child.getBoundingClientRect();
      const offset = y - box.top - box.height / 2;
      if (offset < 0 && offset > closest.offset) return { offset, element: child };
      return closest;
    }, { offset: Number.NEGATIVE_INFINITY, element: null }).element;
  };

  const initBuilder = (form) => {
    const list = form.querySelector('[data-sortable-sections]');
    const hidden = form.querySelector('[data-section-data]');
    const preview = form.querySelector('[data-builder-preview]');
    const realFrame = form.querySelector('[data-real-preview-frame]');
    if (!list || !hidden) return;

    const getItems = () => [...list.querySelectorAll('.builder-item')];

    const serialize = () => {
      const data = getItems().map((item) => {
        const input = item.querySelector('.builder-title-input');
        const toggle = item.querySelector('.builder-visible-toggle');
        const locked = item.dataset.locked === '1';
        const label = item.querySelector('.builder-item-head strong')?.textContent?.trim() || item.dataset.sectionKey;
        return {
          key: item.dataset.sectionKey,
          title: input ? input.value.trim() : label,
          visible: locked || !toggle || toggle.checked,
        };
      });
      hidden.value = JSON.stringify(data);
      return data;
    };

    const sendToRealPreview = (data) => {
      if (!realFrame?.contentWindow) return;
      realFrame.contentWindow.postMessage({
        type: 'adana-wedding-layout-preview',
        sections: data,
      }, window.location.origin);
    };

    const renderPreview = () => {
      const data = serialize();
      if (preview) {
        preview.innerHTML = '';
        if (!data.length) {
          preview.innerHTML = '<div class="builder-empty">Belum ada section.</div>';
        } else {
          data.forEach((section, index) => {
            const pill = document.createElement('div');
            pill.className = 'preview-section-pill' + (section.visible ? '' : ' is-hidden');
            const title = document.createElement('strong');
            title.textContent = section.title || section.key;
            const number = document.createElement('small');
            number.textContent = section.visible ? String(index + 1).padStart(2, '0') : 'Hidden';
            pill.append(title, number);
            preview.appendChild(pill);
          });
        }
      }
      sendToRealPreview(data);
    };

    let dragged = null;
    getItems().forEach((item) => {
      item.addEventListener('dragstart', () => {
        dragged = item;
        item.classList.add('dragging');
      });
      item.addEventListener('dragend', () => {
        item.classList.remove('dragging');
        dragged = null;
        renderPreview();
      });
    });

    list.addEventListener('dragover', (event) => {
      event.preventDefault();
      if (!dragged) return;
      const after = afterElement(list, event.clientY);
      if (after == null) list.appendChild(dragged);
      else list.insertBefore(dragged, after);
    });

    list.addEventListener('click', (event) => {
      const up = event.target.closest('.builder-up');
      const down = event.target.closest('.builder-down');
      if (!up && !down) return;
      const item = event.target.closest('.builder-item');
      if (!item) return;
      if (up && item.previousElementSibling) list.insertBefore(item, item.previousElementSibling);
      if (down && item.nextElementSibling) list.insertBefore(item.nextElementSibling, item);
      renderPreview();
    });

    list.addEventListener('input', renderPreview);
    list.addEventListener('change', renderPreview);
    form.addEventListener('submit', serialize);
    realFrame?.addEventListener('load', () => {
      // The iframe uses the exact public renderer. Send current unsaved builder state after it is ready.
      window.setTimeout(renderPreview, 50);
    });
    window.addEventListener('message', (event) => {
      if (event.origin !== window.location.origin) return;
      if (event.data?.type === 'adana-wedding-preview-ready') renderPreview();
    });
    renderPreview();
  };

  document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-section-builder]').forEach(initBuilder);
  });
})();

// Apply unsaved builder state inside the embedded, real invitation renderer.
(() => {
  const root = document.querySelector('[data-invite-preview-root]');
  if (!root || !root.classList.contains('invite-embed-mode')) return;

  const applyLayout = (sections) => {
    if (!Array.isArray(sections)) return;
    const nodes = new Map(
      [...root.querySelectorAll('[data-section-key]')].map((node) => [node.dataset.sectionKey, node])
    );

    sections.forEach((section) => {
      const node = nodes.get(String(section.key || ''));
      if (!node) return;
      node.hidden = !section.visible;
      const title = node.querySelector('[data-section-title]');
      if (title) title.textContent = section.title || section.key;
      root.appendChild(node);
    });

    root.querySelectorAll('[data-section-key]').forEach((node) => {
      if (node.id === 'content') node.removeAttribute('id');
    });
    const firstContent = sections
      .filter((section) => section.visible && section.key !== 'cover')
      .map((section) => nodes.get(String(section.key || '')))
      .find(Boolean);
    if (firstContent) firstContent.id = 'content';
  };

  window.addEventListener('message', (event) => {
    if (event.origin !== window.location.origin) return;
    if (event.data?.type !== 'adana-wedding-layout-preview') return;
    applyLayout(event.data.sections);
  });

  if (window.parent !== window) {
    window.parent.postMessage({ type: 'adana-wedding-preview-ready' }, window.location.origin);
  }
})();

// v5.1 Canva-like visual create editor.
(() => {
  const ready = (callback) => {
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', callback);
    else callback();
  };

  ready(() => {
    const form = document.querySelector('[data-create-builder]');
    if (!form) return;

    const palette = form.querySelector('[data-component-palette]');
    const canvas = form.querySelector('[data-create-canvas]');
    const hidden = form.querySelector('[data-create-section-data]');
    const frame = form.querySelector('[data-create-frame]');
    const stage = form.querySelector('[data-create-stage]');
    const empty = form.querySelector('[data-canvas-empty]');
    const selectedLabel = form.querySelector('[data-selected-section-label]');
    const selectedTitle = form.querySelector('[data-selected-section-title]');
    const selectedUp = form.querySelector('[data-selected-up]');
    const selectedDown = form.querySelector('[data-selected-down]');
    const selectedRemove = form.querySelector('[data-selected-remove]');
    const saveState = form.querySelector('[data-builder-save-state]');
    const dropLabel = form.querySelector('[data-create-drop-label]');
    const zoomInput = form.querySelector('[data-create-zoom]');
    const zoomOutput = form.querySelector('[data-create-zoom-output]');

    if (!palette || !canvas || !hidden || !frame) return;

    const paletteButtons = () => [...palette.querySelectorAll('[data-builder-block]')];
    const blocks = () => [...canvas.querySelectorAll('[data-create-block]')];
    const metaFor = (key) => {
      const source = palette.querySelector(`[data-builder-block][data-section-key="${CSS.escape(String(key))}"]`);
      if (!source) return null;
      return {
        key: String(key),
        label: source.dataset.label || String(key),
        title: source.dataset.title || source.dataset.label || String(key),
        description: source.dataset.description || '',
        locked: source.dataset.locked === '1',
      };
    };

    let selectedBlock = canvas.querySelector('[data-create-block].is-selected') || blocks()[0] || null;
    let draggedBlock = null;
    let paletteDragKey = '';
    let dropBefore = null;

    const markDirty = () => {
      if (!saveState) return;
      saveState.textContent = 'Belum disimpan';
      saveState.classList.add('is-dirty');
    };

    const button = (label, attribute, className = '') => {
      const node = document.createElement('button');
      node.type = 'button';
      node.textContent = label;
      if (attribute) node.setAttribute(attribute, '');
      if (className) node.className = className;
      return node;
    };

    const makeBlock = (meta, customTitle = '') => {
      const section = document.createElement('section');
      section.className = `create-canvas-block create-live-section create-section-${meta.key}`;
      section.draggable = true;
      section.dataset.createBlock = '';
      section.dataset.sectionKey = meta.key;
      section.dataset.label = meta.label;
      section.dataset.description = meta.description;
      section.dataset.locked = meta.locked ? '1' : '0';
      section.dataset.title = customTitle || meta.title;

      const toolbar = document.createElement('div');
      toolbar.className = 'create-selection-toolbar';
      const drag = button('Geser', '', 'create-drag-handle');
      drag.title = 'Geser section';
      const label = document.createElement('span');
      label.textContent = meta.label;
      toolbar.append(drag, label, button('Naik', 'data-create-inline-up'), button('Turun', 'data-create-inline-down'));
      if (meta.locked) {
        const badge = document.createElement('b');
        badge.textContent = 'Wajib';
        toolbar.appendChild(badge);
      } else toolbar.appendChild(button('Hapus', 'data-remove-create-block', 'danger'));

      const visual = document.createElement('div');
      visual.className = 'create-section-visual';
      const kicker = document.createElement('small');
      kicker.className = 'create-section-kicker';
      kicker.textContent = meta.label;
      const weddingTitle = document.createElement('span');
      weddingTitle.className = 'create-live-wedding-title';
      weddingTitle.dataset.liveWeddingTitle = '';
      weddingTitle.textContent = 'The Wedding of Alya & Raka';
      const title = document.createElement('h3');
      title.contentEditable = 'true';
      title.spellcheck = false;
      title.dataset.createInlineTitle = '';
      title.dataset.createBlockTitle = '';
      title.textContent = customTitle || meta.title;
      const names = document.createElement('div');
      names.className = 'create-cover-names';
      const bride = document.createElement('strong');
      bride.dataset.liveBride = '';
      bride.textContent = 'Alya';
      const ampersand = document.createElement('i');
      ampersand.textContent = '&';
      const groom = document.createElement('strong');
      groom.dataset.liveGroom = '';
      groom.textContent = 'Raka';
      names.append(bride, ampersand, groom);
      const description = document.createElement('p');
      description.dataset.createLiveDescription = '';
      description.textContent = meta.description;
      const demo = document.createElement('div');
      demo.className = 'create-section-demo';
      demo.setAttribute('aria-hidden', 'true');
      for (let index = 0; index < 4; index += 1) demo.appendChild(document.createElement('i'));
      const demoButton = document.createElement('span');
      demoButton.className = 'create-demo-button';
      demoButton.textContent = 'Lihat Detail';
      visual.append(kicker, weddingTitle, title, names, description, demo, demoButton);
      section.append(toolbar, visual);
      return section;
    };

    const serialize = () => {
      const active = new Set();
      const payload = blocks().map((block, index) => {
        active.add(block.dataset.sectionKey);
        return {
          key: block.dataset.sectionKey,
          title: block.dataset.title || block.dataset.label || block.dataset.sectionKey,
          visible: true,
          sort_order: (index + 1) * 10,
        };
      });
      paletteButtons().forEach((paletteButton) => {
        const key = paletteButton.dataset.sectionKey;
        if (active.has(key)) return;
        payload.push({
          key,
          title: paletteButton.dataset.title || paletteButton.dataset.label || key,
          visible: paletteButton.dataset.locked === '1',
          sort_order: (payload.length + 1) * 10,
        });
      });
      hidden.value = JSON.stringify(payload);
      return payload;
    };

    const updatePaletteState = () => {
      const active = new Set(blocks().map((block) => block.dataset.sectionKey));
      paletteButtons().forEach((paletteButton) => {
        const added = active.has(paletteButton.dataset.sectionKey);
        paletteButton.disabled = added;
        paletteButton.classList.toggle('is-added', added);
        const action = paletteButton.querySelector('.component-action');
        if (action) action.textContent = added ? 'Dipakai' : 'Tambah';
      });
      if (empty) empty.hidden = blocks().length > 0;
    };

    const refreshContent = () => {
      const brideName = form.querySelector('[data-preview-bride]')?.value.trim();
      const brideNick = form.querySelector('[data-preview-bride-nick]')?.value.trim();
      const groomName = form.querySelector('[data-preview-groom]')?.value.trim();
      const groomNick = form.querySelector('[data-preview-groom-nick]')?.value.trim();
      const weddingTitle = form.querySelector('[data-preview-title]')?.value.trim() || 'The Wedding of Alya & Raka';
      const bride = brideNick || brideName || 'Alya';
      const groom = groomNick || groomName || 'Raka';
      canvas.querySelectorAll('[data-live-bride]').forEach((node) => { node.textContent = bride; });
      canvas.querySelectorAll('[data-live-groom]').forEach((node) => { node.textContent = groom; });
      canvas.querySelectorAll('[data-live-wedding-title]').forEach((node) => { node.textContent = weddingTitle; });
      const quote = form.querySelector('[name="quote"]')?.value.trim();
      const quoteBlock = blocks().find((block) => block.dataset.sectionKey === 'quote');
      if (quoteBlock) quoteBlock.querySelector('[data-create-live-description]').textContent = quote || quoteBlock.dataset.description || '';
    };

    const refreshTheme = () => {
      const option = form.querySelector('[data-preview-theme]')?.selectedOptions?.[0];
      if (!option) return;
      canvas.style.setProperty('--create-primary', option.dataset.primary || '#b88725');
      canvas.style.setProperty('--create-secondary', option.dataset.secondary || '#f4eee5');
    };

    const refreshCover = () => {
      const cover = blocks().find((block) => block.dataset.sectionKey === 'cover');
      if (!cover) return;
      const url = form.querySelector('[data-preview-cover]')?.value.trim() || '';
      cover.style.backgroundImage = url ? `url("${url.replace(/["'()]/g, '')}")` : '';
      cover.classList.toggle('has-image', Boolean(url));
    };

    const renderState = () => {
      serialize();
      refreshContent();
      refreshTheme();
      refreshCover();
      updatePaletteState();
    };

    const selectBlock = (block) => {
      if (!block) return;
      blocks().forEach((item) => item.classList.toggle('is-selected', item === block));
      selectedBlock = block;
      if (selectedLabel) selectedLabel.textContent = block.dataset.label || block.dataset.sectionKey;
      if (selectedTitle) selectedTitle.value = block.dataset.title || '';
      const locked = block.dataset.locked === '1';
      if (selectedRemove) selectedRemove.disabled = locked;
      if (selectedUp) selectedUp.disabled = block === blocks()[0];
      if (selectedDown) selectedDown.disabled = block === blocks()[blocks().length - 1];
    };

    const insertBlock = (key, before = null) => {
      if (blocks().some((block) => block.dataset.sectionKey === key)) return null;
      const meta = metaFor(key);
      if (!meta) return null;
      const block = makeBlock(meta);
      let target = before;
      if (!target && selectedBlock?.nextElementSibling?.matches('[data-create-block]')) target = selectedBlock.nextElementSibling;
      if (target) canvas.insertBefore(block, target);
      else canvas.appendChild(block);
      selectBlock(block);
      renderState();
      markDirty();
      block.scrollIntoView({ behavior: 'smooth', block: 'center' });
      return block;
    };

    const removeBlock = (block) => {
      if (!block || block.dataset.locked === '1') return;
      const siblings = blocks();
      const index = siblings.indexOf(block);
      block.remove();
      const next = blocks()[Math.min(index, blocks().length - 1)] || blocks()[0] || null;
      selectedBlock = next;
      if (next) selectBlock(next);
      renderState();
      markDirty();
    };

    const moveBlock = (block, direction) => {
      if (!block) return;
      if (direction < 0 && block.previousElementSibling?.matches('[data-create-block]')) canvas.insertBefore(block, block.previousElementSibling);
      if (direction > 0 && block.nextElementSibling?.matches('[data-create-block]')) canvas.insertBefore(block.nextElementSibling, block);
      selectBlock(block);
      renderState();
      markDirty();
    };

    const clearDropState = () => {
      blocks().forEach((block) => block.classList.remove('is-drop-before'));
      canvas.classList.remove('is-drop-end');
      stage?.classList.remove('is-palette-dragging');
      dropBefore = null;
    };

    const getDropBefore = (clientY) => blocks().filter((block) => block !== draggedBlock).find((block) => {
      const rect = block.getBoundingClientRect();
      return clientY < rect.top + rect.height / 2;
    }) || null;

    palette.addEventListener('click', (event) => {
      const paletteButton = event.target.closest('[data-builder-block]');
      if (!paletteButton || paletteButton.disabled) return;
      insertBlock(paletteButton.dataset.sectionKey);
    });
    palette.addEventListener('dragstart', (event) => {
      const paletteButton = event.target.closest('[data-builder-block]');
      if (!paletteButton || paletteButton.disabled) return;
      paletteDragKey = paletteButton.dataset.sectionKey || '';
      draggedBlock = null;
      event.dataTransfer.effectAllowed = 'copy';
      event.dataTransfer.setData('text/plain', `section:${paletteDragKey}`);
      stage?.classList.add('is-palette-dragging');
      if (dropLabel) dropLabel.textContent = paletteButton.dataset.label || '';
    });
    palette.addEventListener('dragend', () => {
      paletteDragKey = '';
      clearDropState();
    });

    canvas.addEventListener('dragstart', (event) => {
      const block = event.target.closest('[data-create-block]');
      if (!block) return;
      draggedBlock = block;
      paletteDragKey = '';
      block.classList.add('is-dragging');
      event.dataTransfer.effectAllowed = 'move';
      event.dataTransfer.setData('text/plain', `section:${block.dataset.sectionKey || ''}`);
      selectBlock(block);
    });
    canvas.addEventListener('dragover', (event) => {
      event.preventDefault();
      event.dataTransfer.dropEffect = paletteDragKey ? 'copy' : 'move';
      blocks().forEach((block) => block.classList.remove('is-drop-before'));
      canvas.classList.remove('is-drop-end');
      dropBefore = getDropBefore(event.clientY);
      if (dropBefore) dropBefore.classList.add('is-drop-before');
      else canvas.classList.add('is-drop-end');
    });
    canvas.addEventListener('drop', (event) => {
      event.preventDefault();
      const target = dropBefore;
      if (paletteDragKey) insertBlock(paletteDragKey, target);
      else if (draggedBlock) {
        if (target) canvas.insertBefore(draggedBlock, target);
        else canvas.appendChild(draggedBlock);
        selectBlock(draggedBlock);
        renderState();
        markDirty();
      }
      paletteDragKey = '';
      draggedBlock = null;
      clearDropState();
    });
    canvas.addEventListener('dragend', (event) => {
      event.target.closest('[data-create-block]')?.classList.remove('is-dragging');
      draggedBlock = null;
      clearDropState();
    });

    canvas.addEventListener('click', (event) => {
      const block = event.target.closest('[data-create-block]');
      if (!block) return;
      selectBlock(block);
      if (event.target.closest('[data-remove-create-block]')) removeBlock(block);
      else if (event.target.closest('[data-create-inline-up]')) moveBlock(block, -1);
      else if (event.target.closest('[data-create-inline-down]')) moveBlock(block, 1);
    });
    canvas.addEventListener('input', (event) => {
      const title = event.target.closest('[data-create-inline-title]');
      if (!title) return;
      const block = title.closest('[data-create-block]');
      const value = title.innerText.replace(/\s+/g, ' ').trim();
      block.dataset.title = value || block.dataset.label || block.dataset.sectionKey;
      if (selectedTitle && block === selectedBlock) selectedTitle.value = block.dataset.title;
      serialize();
      markDirty();
    });
    canvas.addEventListener('keydown', (event) => {
      if (!event.target.matches('[data-create-inline-title]') || event.key !== 'Enter') return;
      event.preventDefault();
      event.target.blur();
    });

    selectedTitle?.addEventListener('input', () => {
      if (!selectedBlock) return;
      selectedBlock.dataset.title = selectedTitle.value.trim() || selectedBlock.dataset.label || selectedBlock.dataset.sectionKey;
      const title = selectedBlock.querySelector('[data-create-inline-title]');
      if (title && document.activeElement !== title) title.textContent = selectedBlock.dataset.title;
      serialize();
      markDirty();
    });
    selectedUp?.addEventListener('click', () => moveBlock(selectedBlock, -1));
    selectedDown?.addEventListener('click', () => moveBlock(selectedBlock, 1));
    selectedRemove?.addEventListener('click', () => removeBlock(selectedBlock));

    form.querySelector('[data-create-component-search]')?.addEventListener('input', (event) => {
      const query = event.target.value.trim().toLowerCase();
      paletteButtons().forEach((paletteButton) => paletteButton.classList.toggle('is-hidden-by-search', query && !String(paletteButton.dataset.searchText || '').includes(query)));
    });
    form.querySelectorAll('[data-create-device]').forEach((deviceButton) => deviceButton.addEventListener('click', () => {
      const device = ['mobile', 'tablet', 'desktop'].includes(deviceButton.dataset.createDevice) ? deviceButton.dataset.createDevice : 'mobile';
      form.querySelectorAll('[data-create-device]').forEach((item) => item.classList.toggle('is-active', item === deviceButton));
      frame.classList.remove('device-mobile', 'device-tablet', 'device-desktop');
      frame.classList.add(`device-${device}`);
    }));
    zoomInput?.addEventListener('input', () => {
      const zoom = Math.max(55, Math.min(110, Number(zoomInput.value) || 82));
      frame.style.zoom = String(zoom / 100);
      if (zoomOutput) zoomOutput.textContent = `${zoom}%`;
    });

    form.addEventListener('input', (event) => {
      if (event.target.matches('[data-preview-title],[data-preview-bride],[data-preview-bride-nick],[data-preview-groom],[data-preview-groom-nick],[name="quote"]')) refreshContent();
      if (event.target.matches('[data-preview-cover]')) refreshCover();
      if (!event.target.matches('[data-selected-section-title],[data-create-inline-title],[data-create-zoom],[data-create-component-search]')) markDirty();
    });
    form.addEventListener('change', (event) => {
      if (event.target.matches('[data-preview-theme]')) refreshTheme();
      markDirty();
    });
    form.addEventListener('submit', (event) => {
      const activeBlocks = blocks();
      if (!activeBlocks.some((block) => block.dataset.sectionKey === 'cover')) {
        event.preventDefault();
        alert('Cover Pembuka wajib ada di canvas.');
        return;
      }
      if (activeBlocks.length < 2) {
        event.preventDefault();
        alert('Tambahkan minimal satu section isi selain Cover Pembuka.');
        return;
      }
      serialize();
      if (saveState) {
        saveState.textContent = 'Menyimpan...';
        saveState.classList.remove('is-dirty');
      }
    });

    updatePaletteState();
    if (selectedBlock) selectBlock(selectedBlock);
    renderState();
    if (zoomInput) zoomInput.dispatchEvent(new Event('input'));
  });
})();
// v4.4 public helpers
(() => {
  document.addEventListener('click', async (event) => {
    const button = event.target.closest('[data-copy-text]');
    if (!button) return;
    const original = button.textContent;
    try {
      await navigator.clipboard.writeText(button.dataset.copyText || '');
      button.textContent = 'Tersalin';
    } catch (_) {
      button.textContent = 'Gagal';
    }
    window.setTimeout(() => { button.textContent = original; }, 1400);
  });
})();

// v5.5 reusable ornament renderer for public invitations, catalogs, and builder previews.
(() => {
  const animations = ['none', 'float', 'sway', 'pulse', 'spin', 'drift', 'shimmer'];
  const effects = ['none', 'soft', 'gold', 'rose', 'sage', 'monochrome', 'vintage', 'glow', 'shadow', 'frosted'];
  const blendModes = ['normal', 'multiply', 'screen', 'overlay', 'soft-light'];
  const effectFilters = {
    none: '',
    soft: 'contrast(.94) saturate(.86)',
    gold: 'sepia(.62) saturate(1.45) hue-rotate(350deg)',
    rose: 'sepia(.3) saturate(1.42) hue-rotate(300deg)',
    sage: 'sepia(.24) saturate(.76) hue-rotate(58deg)',
    monochrome: 'grayscale(1)',
    vintage: 'sepia(.5) contrast(.9) saturate(.76)',
    glow: 'drop-shadow(0 0 9px rgba(255,239,183,.92))',
    shadow: 'drop-shadow(0 10px 8px rgba(24,29,33,.38))',
    frosted: 'brightness(1.14) contrast(.88) saturate(.68)',
  };
  const clamp = (value, min, max, fallback) => {
    const number = Number(value);
    return Math.max(min, Math.min(max, Number.isFinite(number) ? number : fallback));
  };
  const normalize = (items) => (Array.isArray(items) ? items : []).slice(0, 24).map((item, index) => ({
    id: String(item?.id || `decor-${index}`).replace(/[^a-zA-Z0-9_-]/g, '') || `decor-${index}`,
    name: String(item?.name || 'Ornamen').slice(0, 120),
    src: String(item?.src || ''),
    x: clamp(item?.x, -20, 120, 50),
    y: clamp(item?.y, -20, 120, 50),
    width: clamp(item?.width, 8, 180, 42),
    opacity: clamp(item?.opacity, .05, 1, 1),
    rotation: clamp(item?.rotation, -180, 180, 0),
    flipX: Boolean(item?.flipX),
    flipY: Boolean(item?.flipY),
    animation: animations.includes(item?.animation) ? item.animation : 'none',
    duration: clamp(item?.duration, 1, 20, 6),
    zIndex: Number(item?.zIndex) >= 6 ? 6 : 2,
    effect: effects.includes(item?.effect) ? item.effect : 'none',
    blendMode: blendModes.includes(item?.blendMode) ? item.blendMode : 'normal',
    blur: clamp(item?.blur, 0, 12, 0),
    brightness: clamp(item?.brightness, .3, 2, 1),
    saturation: clamp(item?.saturation, 0, 2, 1),
    hue: clamp(item?.hue, -180, 180, 0),
    shadow: clamp(item?.shadow, 0, 30, 0),
  })).filter((item) => /^https?:\/\//i.test(item.src));

  const syncBlock = (block, items, selectedId = '', builder = false) => {
    if (!block) return [];
    const decorations = normalize(items);
    const existing = new Map([...block.querySelectorAll(':scope > [data-decoration-id]')].map((node) => [node.dataset.decorationId, node]));
    decorations.forEach((item) => {
      let node = existing.get(item.id);
      if (!node) {
        node = document.createElement('span');
        node.dataset.decorationId = item.id;
        node.setAttribute('aria-hidden', 'true');
        const image = document.createElement('img');
        image.className = 'invite-decoration-asset';
        image.alt = '';
        image.draggable = false;
        node.appendChild(image);
        block.appendChild(node);
      }
      existing.delete(item.id);
      node.className = `invite-decoration${String(selectedId) === item.id ? ' is-builder-selected' : ''}`;
      node.dataset.decorationX = String(item.x);
      node.dataset.decorationY = String(item.y);
      node.dataset.decorationWidth = String(item.width);
      node.style.left = `${item.x}%`;
      node.style.top = `${item.y}%`;
      node.style.width = `${item.width}%`;
      node.style.opacity = String(item.opacity);
      node.style.zIndex = String(item.zIndex);
      node.style.mixBlendMode = item.blendMode;
      node.style.transform = `translate(-50%,-50%) rotate(${item.rotation}deg) scaleX(${item.flipX ? -1 : 1}) scaleY(${item.flipY ? -1 : 1})`;
      node.style.setProperty('--decoration-duration', `${item.duration}s`);
      const customFilters = [
        effectFilters[item.effect],
        item.blur ? `blur(${item.blur}px)` : '',
        item.brightness !== 1 ? `brightness(${item.brightness})` : '',
        item.saturation !== 1 ? `saturate(${item.saturation})` : '',
        item.hue ? `hue-rotate(${item.hue}deg)` : '',
        item.shadow ? `drop-shadow(0 ${Math.max(2, item.shadow * .45)}px ${item.shadow}px rgba(18,24,28,.42))` : '',
      ].filter(Boolean).join(' ');
      node.style.filter = customFilters;
      node.title = builder ? item.name : '';
      const image = node.querySelector('.invite-decoration-asset');
      image.src = item.src;
      image.className = `invite-decoration-asset decoration-animation-${item.animation}`;
      if (builder && !node.querySelector('[data-v67-decoration-toolbar]')) {
        const toolbar = document.createElement('span');
        toolbar.className = 'v67-decoration-toolbar';
        toolbar.dataset.v67DecorationToolbar = '1';
        toolbar.innerHTML = '<button type="button" data-v67-decoration-action="duplicate">Duplikat</button><button type="button" class="is-danger" data-v67-decoration-action="delete">Hapus</button>';
        node.appendChild(toolbar);
      }
      if (builder && !node.querySelector('[data-v54-decoration-resize]')) {
        ['nw', 'ne', 'se', 'sw'].forEach((direction) => {
          const resize = document.createElement('button');
          resize.type = 'button';
          resize.className = 'v54-decoration-resize';
          resize.dataset.v54DecorationResize = direction;
          resize.title = 'Tarik sudut untuk mengubah ukuran ornamen';
          resize.setAttribute('aria-label', 'Ubah ukuran ornamen');
          node.appendChild(resize);
        });
      }
    });
    existing.forEach((node) => node.remove());
    return decorations;
  };

  const scan = () => {
    document.querySelectorAll('[data-decoration-json]').forEach((block) => {
      let items = [];
      try { items = JSON.parse(block.dataset.decorationJson || '[]'); } catch (_) { items = []; }
      syncBlock(block, items, '', block.closest('[data-builder-renderer="1"]') !== null);
    });
  };

  window.AdanaDecorationRuntime = { animations, effects, blendModes, normalize, syncBlock, scan };
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', scan);
  else scan();
})();

// v5.6 free-position element renderer shared by public output and the visual editor.
(() => {
  const fields = ['title', 'subtitle', 'body', 'button_label', 'headline', 'date', 'guest'];
  const fonts = {
    inherit: 'inherit',
    serif: 'Georgia,"Times New Roman",serif',
    editorial: '"Palatino Linotype",Palatino,"Book Antiqua",serif',
    luxury: '"Times New Roman",Georgia,serif',
    garamond: 'Garamond,"Times New Roman",serif',
    cambria: 'Cambria,Georgia,serif',
    bookman: '"Bookman Old Style",Georgia,serif',
    bodoni: 'Bodoni MT,Didot,Georgia,serif',
    sans: 'Arial,Helvetica,sans-serif',
    modern: 'Inter,"Segoe UI",Arial,sans-serif',
    humanist: 'Calibri,Candara,"Segoe UI",sans-serif',
    geometric: 'Century Gothic,Futura,Arial,sans-serif',
    condensed: '"Arial Narrow","Roboto Condensed",Arial,sans-serif',
    rounded: '"Trebuchet MS",Verdana,sans-serif',
    tahoma: 'Tahoma,Verdana,sans-serif',
    typewriter: '"Courier New",Courier,monospace',
    mono: 'Consolas,"Liberation Mono",monospace',
    script: '"Brush Script MT","Segoe Script",cursive',
    calligraphy: '"Lucida Calligraphy","Apple Chancery",cursive',
    handwriting: '"Segoe Print","Comic Sans MS",cursive',
    copperplate: 'Copperplate,"Copperplate Gothic Light",serif',
  };
  const clamp = (value, min, max, fallback) => {
    const number = Number(value);
    return Math.max(min, Math.min(max, Number.isFinite(number) ? number : fallback));
  };
  const targetFor = (block, field) => {
    if (!block || !fields.includes(String(field))) return null;
    return block.querySelector(`[data-inline-field="${CSS.escape(String(field))}"]`)
      || (field === 'title' ? block.querySelector('[data-section-title]') : null);
  };
  const normalize = (items) => {
    const source = items && typeof items === 'object' && !Array.isArray(items) ? items : {};
    return Object.fromEntries(fields.flatMap((field) => {
      const item = source[field];
      if (!item || typeof item !== 'object' || Array.isArray(item)) return [];
      const fontFamily = Object.hasOwn(fonts, item.fontFamily) ? item.fontFamily : 'inherit';
      const alignment = ['inherit', 'left', 'center', 'right'].includes(item.alignment) ? item.alignment : 'inherit';
      return [[field, {
        x: clamp(item.x, -100, 100, 0),
        y: clamp(item.y, -100, 100, 0),
        width: clamp(item.width, 10, 140, 100),
        fontSize: clamp(item.fontSize, 0, 180, 0),
        rotation: clamp(item.rotation, -180, 180, 0),
        opacity: clamp(item.opacity, .1, 1, 1),
        zIndex: Number(item.zIndex) >= 8 ? 8 : 5,
        fontFamily,
        alignment,
      }]];
    }));
  };
  const clearTarget = (target) => {
    ['position', 'left', 'top', 'width', 'maxWidth', 'transform', 'opacity', 'zIndex', 'fontFamily', 'fontSize', 'textAlign'].forEach((property) => target.style[property] = '');
    delete target.dataset.elementX;
    delete target.dataset.elementY;
    delete target.dataset.elementWidth;
    delete target.dataset.elementFontSize;
    delete target.dataset.elementRotation;
  };
  const syncBlock = (block, items, selectedField = '', builder = false) => {
    if (!block) return {};
    const layouts = normalize(items);
    fields.forEach((field) => {
      const target = targetFor(block, field);
      if (!target) return;
      const item = layouts[field];
      target.classList.toggle('is-builder-element-selected', builder && selectedField === field);
      if (!item) {
        if (target.dataset.elementLayoutApplied === '1') clearTarget(target);
        delete target.dataset.elementLayoutApplied;
        return;
      }
      target.dataset.elementLayoutApplied = '1';
      target.dataset.elementX = String(item.x);
      target.dataset.elementY = String(item.y);
      target.dataset.elementWidth = String(item.width);
      target.dataset.elementFontSize = String(item.fontSize);
      target.dataset.elementRotation = String(item.rotation);
      target.style.position = 'relative';
      target.style.left = `${item.x}%`;
      target.style.top = `${item.y}%`;
      target.style.width = `${item.width}%`;
      target.style.maxWidth = 'none';
      target.style.transform = `rotate(${item.rotation}deg)`;
      target.style.opacity = String(item.opacity);
      target.style.zIndex = String(item.zIndex);
      target.style.fontFamily = item.fontFamily === 'inherit' ? '' : fonts[item.fontFamily];
      if (item.fontSize > 0) target.style.setProperty('font-size', `${item.fontSize}px`, 'important');
      else target.style.removeProperty('font-size');
      target.style.textAlign = item.alignment === 'inherit' ? '' : item.alignment;
    });
    return layouts;
  };
  const scan = () => {
    document.querySelectorAll('[data-element-layout-json]').forEach((block) => {
      let items = {};
      try { items = JSON.parse(block.dataset.elementLayoutJson || '{}'); } catch (_) { items = {}; }
      syncBlock(block, items, '', block.closest('[data-builder-renderer="1"]') !== null);
    });
  };
  window.AdanaElementRuntime = { fields, fonts, clamp, normalize, targetFor, syncBlock, scan };
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', scan);
  else scan();
})();
// v4.4 iframe-side bridge: exact public renderer becomes an editable canvas.
(() => {
  const root = document.querySelector('[data-builder-renderer="1"]');
  if (!root || window.parent === window) return;
  const origin = window.location.origin;
  document.documentElement.style.scrollBehavior = 'auto';
  let selectedUid = '';
  let selectedDecorationId = '';
  let selectedElementField = '';
  let inlineTimer = null;
  let canvasDragUid = '';
  let canvasDropTarget = null;
  let canvasDropPlacement = 'after';
  let placementDecoration = null;
  const builderAnimationNames = ['none', 'fade-up', 'fade-down', 'fade-left', 'fade-right', 'fade-in', 'zoom-in', 'zoom-out', 'slide-left', 'slide-right', 'flip-up', 'rotate-in', 'blur-in', 'bounce-in'];
  const builderAnimationClasses = builderAnimationNames.map((name) => `block-animation-${name}`);
  const builderBorderStyles = ['none', 'line', 'double', 'dashed', 'corners'];
  const builderBorderAnimations = ['none', 'pulse', 'glow', 'trace', 'breathe'];
  const builderBorderClasses = [...builderBorderStyles.map((name) => `block-border-${name}`), ...builderBorderAnimations.map((name) => `block-border-animation-${name}`)];
  const findBlock = (uid) => root.querySelector(`[data-block-uid="${CSS.escape(String(uid))}"]`);
  const applyStyle = (node, style = {}, type = '') => {
    const color = (value) => typeof value === 'string' && value.trim() ? value.trim() : '';
    node.style.backgroundColor = color(style.backgroundColor);
    node.style.color = color(style.textColor);
    if (color(style.accentColor)) node.style.setProperty('--block-accent', color(style.accentColor));
    else node.style.removeProperty('--block-accent');
    if (color(style.headingColor)) node.style.setProperty('--block-heading-color', color(style.headingColor));
    else node.style.removeProperty('--block-heading-color');
    if (Number(style.canvasWidth) > 0) {
      node.style.maxWidth = `${Math.max(320, Math.min(960, Number(style.canvasWidth)))}px`;
      node.style.width = '100%';
      node.style.marginInline = 'auto';
    }
    const blockAlignment = ['left', 'center', 'right'].includes(style.alignment) ? style.alignment : 'center';
    const resolveAlignment = (value) => ['left', 'center', 'right'].includes(value) ? value : blockAlignment;
    node.style.textAlign = blockAlignment;
    node.style.setProperty('--block-align', blockAlignment);
    node.style.setProperty('--block-title-align', resolveAlignment(style.titleAlignment));
    node.style.setProperty('--block-subtitle-align', resolveAlignment(style.subtitleAlignment));
    node.style.setProperty('--block-body-align', resolveAlignment(style.bodyAlignment));
    node.style.setProperty('--block-title-max-width', `${Math.max(240, Math.min(1600, Number(style.titleMaxWidth) || 900))}px`);
    node.style.setProperty('--block-subtitle-max-width', `${Math.max(240, Math.min(1600, Number(style.subtitleMaxWidth) || 720))}px`);
    node.style.setProperty('--block-body-max-width', `${Math.max(240, Math.min(1600, Number(style.bodyMaxWidth) || 760))}px`);
    node.style.setProperty('--block-padding-top', `${Math.max(0, Math.min(240, Number(style.paddingTop) || 72))}px`);
    node.style.setProperty('--block-padding-bottom', `${Math.max(0, Math.min(240, Number(style.paddingBottom) || 72))}px`);
    node.style.minHeight = Number(style.minHeight) > 0 ? `${Math.max(120, Math.min(1600, Number(style.minHeight)))}px` : '';
    node.style.setProperty('--block-title-size', `${Math.max(18, Math.min(120, Number(style.titleSize) || 42))}px`);
    node.style.setProperty('--block-subtitle-size', `${Math.max(10, Math.min(72, Number(style.subtitleSize) || 18))}px`);
    node.style.setProperty('--block-body-size', `${Math.max(10, Math.min(40, Number(style.bodySize) || 16))}px`);
    node.style.setProperty('--block-title-weight', String(Math.max(100, Math.min(900, Number(style.titleWeight) || 700))));
    node.style.setProperty('--block-subtitle-weight', String(Math.max(100, Math.min(900, Number(style.subtitleWeight) || 600))));
    node.style.setProperty('--block-body-weight', String(Math.max(100, Math.min(900, Number(style.bodyWeight) || 400))));
    node.style.setProperty('--block-title-line-height', String(Math.max(.8, Math.min(2.4, Number(style.titleLineHeight) || 1.12))));
    node.style.setProperty('--block-subtitle-line-height', String(Math.max(.8, Math.min(2.4, Number(style.subtitleLineHeight) || 1.45))));
    node.style.setProperty('--block-body-line-height', String(Math.max(.8, Math.min(2.6, Number(style.bodyLineHeight) || 1.75))));
    node.style.setProperty('--block-title-letter-spacing', `${Math.max(-4, Math.min(20, Number(style.titleLetterSpacing) || 0))}px`);
    node.style.setProperty('--block-subtitle-letter-spacing', `${Math.max(-4, Math.min(20, Number(style.subtitleLetterSpacing) || 0))}px`);
    node.style.setProperty('--block-body-letter-spacing', `${Math.max(-2, Math.min(12, Number(style.bodyLetterSpacing) || 0))}px`);
    node.style.setProperty('--block-title-transform', ['none', 'uppercase', 'lowercase', 'capitalize'].includes(style.titleTransform) ? style.titleTransform : 'none');
    node.style.setProperty('--block-border-color', color(style.borderColor) || '#b68b2d');
    node.style.setProperty('--block-border-width', `${Math.max(1, Math.min(12, Number(style.borderWidth) || 2))}px`);
    node.style.setProperty('--block-border-radius', `${Math.max(0, Math.min(80, Number(style.borderRadius) || 0))}px`);
    node.style.setProperty('--block-border-inset', `${Math.max(0, Math.min(60, Number(style.borderInset) || 18))}px`);
    const borderStyle = builderBorderStyles.includes(style.borderStyle) ? style.borderStyle : 'none';
    const borderAnimation = builderBorderAnimations.includes(style.borderAnimation) ? style.borderAnimation : 'none';
    node.classList.remove(...builderBorderClasses);
    node.classList.add(`block-border-${borderStyle}`, `block-border-animation-${borderAnimation}`);    const fonts = window.AdanaElementRuntime?.fonts || { inherit: 'inherit' };
    const baseFont = fonts[style.fontFamily] || 'inherit';
    const resolveFont = (key) => key && key !== 'inherit' && fonts[key] ? fonts[key] : 'var(--block-font,inherit)';
    node.style.setProperty('--block-font', baseFont);
    node.style.setProperty('--block-title-font', resolveFont(style.titleFontFamily));
    node.style.setProperty('--block-subtitle-font', resolveFont(style.subtitleFontFamily));
    node.style.setProperty('--block-body-font', resolveFont(style.bodyFontFamily));
    const animation = builderAnimationNames.includes(style.animation) ? style.animation : 'fade-up';
    const animationClass = `block-animation-${animation}`;
    if (!node.classList.contains(animationClass)) {
      node.classList.remove(...builderAnimationClasses);
      node.classList.add(animationClass);
    }
    const coverModes = ['full', 'split-left', 'split-right', 'card-left', 'card-right'];
    const coverMode = coverModes.includes(style.coverMediaMode) ? style.coverMediaMode : 'full';
    const photoX = Math.max(0, Math.min(100, Number(style.backgroundPositionX) || 50));
    const photoY = Math.max(0, Math.min(100, Number(style.backgroundPositionY) || 50));
    const photoScale = Math.max(100, Math.min(180, Number(style.backgroundScale) || 100));
    node.dataset.builderBackgroundX = String(photoX);
    node.dataset.builderBackgroundY = String(photoY);
    node.dataset.builderBackgroundScale = String(photoScale);
    node.classList.remove(...coverModes.map((mode) => `cover-media-${mode}`));
    if (type === 'cover') node.classList.add(`cover-media-${coverMode}`);
    node.style.setProperty('--cover-photo-x', `${photoX}%`);
    node.style.setProperty('--cover-photo-y', `${photoY}%`);
    node.style.setProperty('--cover-photo-scale', String(photoScale / 100));
    if (typeof style.backgroundImage === 'string' && /^https?:\/\//i.test(style.backgroundImage.trim())) {
      const overlay = Math.max(0, Math.min(.9, Number(style.overlay) || 0));
      const safe = style.backgroundImage.replace(/["'()]/g, '');
      const photoLayer = node.querySelector('.invite-cover-photo>i');
      if (photoLayer) photoLayer.style.backgroundImage = `url("${safe}")`;
      if (type !== 'cover' || coverMode === 'full') {
        node.style.backgroundImage = `linear-gradient(rgba(0,0,0,${overlay}),rgba(0,0,0,${overlay})),url("${safe}")`;
        node.style.backgroundSize = photoScale > 100 ? `${photoScale}% auto` : 'cover';
        node.style.backgroundPosition = `${photoX}% ${photoY}%`;
      } else {
        node.style.backgroundImage = '';
      }
    } else {
      node.style.backgroundImage = style.backgroundFallback === 'none' ? 'none' : '';
      const photoLayer = node.querySelector('.invite-cover-photo>i');
      if (photoLayer) photoLayer.style.backgroundImage = '';
    }
  };

  const clearCanvasDropState = () => {
    root.querySelectorAll('.is-builder-drop-before,.is-builder-drop-after').forEach((node) => node.classList.remove('is-builder-drop-before', 'is-builder-drop-after'));
    canvasDropTarget = null;
    canvasDropPlacement = 'after';
  };

  const ensureCanvasResizeHandles = () => {
    root.querySelectorAll('[data-block-uid]').forEach((node) => {
      if (node.querySelector(':scope > [data-v53-resize-handle]')) return;
      const handle = document.createElement('button');
      handle.type = 'button';
      handle.className = 'v53-canvas-resize-handle';
      handle.dataset.v53ResizeHandle = '1';
      handle.setAttribute('aria-label', 'Ubah tinggi komponen');
      handle.title = 'Tarik untuk mengubah tinggi komponen';
      node.appendChild(handle);
    });
  };

  const ensureCanvasDragHandles = () => {
    root.querySelectorAll('[data-block-uid]').forEach((node) => {
      if (node.querySelector(':scope > [data-v491-canvas-handle]')) return;
      const handle = document.createElement('button');
      handle.type = 'button';
      handle.className = 'v491-canvas-drag-handle';
      handle.dataset.v491CanvasHandle = '1';
      handle.draggable = true;
      handle.setAttribute('aria-label', 'Geser urutan section');
      handle.title = 'Tarik untuk mengubah urutan section';
      handle.textContent = 'Move';
      if (node.dataset.blockType === 'cover' || node.classList.contains('invite-cover')) {
        handle.disabled = true;
        handle.draggable = false;
        handle.title = 'Cover selalu berada di posisi pertama';
      }
      node.prepend(handle);
    });
  };

  const ensureCanvasContextTools = () => {
    root.querySelectorAll('[data-block-uid]').forEach((node) => {
      if (!node.querySelector(':scope > [data-v67-block-toolbar]')) {
        const toolbar = document.createElement('span');
        toolbar.className = 'v67-block-toolbar';
        toolbar.dataset.v67BlockToolbar = '1';
        const backgroundMove = document.createElement('button');
        backgroundMove.type = 'button';
        backgroundMove.dataset.v67BackgroundPan = '1';
        backgroundMove.textContent = 'Geser foto';
        backgroundMove.title = 'Tarik ke semua arah untuk menggeser foto latar';
        const clearBackground = document.createElement('button');
        clearBackground.type = 'button';
        clearBackground.dataset.v67BlockAction = 'clear-background';
        clearBackground.textContent = 'Lepas foto';
        const duplicate = document.createElement('button');
        duplicate.type = 'button';
        duplicate.dataset.v67BlockAction = 'duplicate';
        duplicate.textContent = 'Duplikat';
        const remove = document.createElement('button');
        remove.type = 'button';
        remove.className = 'is-danger';
        remove.dataset.v67BlockAction = 'delete';
        remove.textContent = 'Hapus';
        const locked = node.dataset.blockType === 'cover' || node.classList.contains('invite-cover');
        duplicate.disabled = locked;
        remove.disabled = locked;
        toolbar.append(backgroundMove, clearBackground, duplicate, remove);
        node.appendChild(toolbar);
      }
      if (!node.querySelector(':scope > [data-v67-background-resize]')) {
        const backgroundResize = document.createElement('button');
        backgroundResize.type = 'button';
        backgroundResize.className = 'v67-background-resize';
        backgroundResize.dataset.v67BackgroundResize = '1';
        backgroundResize.title = 'Tarik untuk memperbesar atau memperkecil foto latar';
        backgroundResize.setAttribute('aria-label', 'Ubah ukuran foto latar');
        node.appendChild(backgroundResize);
      }
    });
  };

  const inlineTextSelector = '[data-inline-field],[data-section-title]';
  const lockInlineEditors = () => {
    root.querySelectorAll(inlineTextSelector).forEach((target) => {
      if (target.dataset.builderTextEditing === '1') return;
      target.contentEditable = 'false';
      target.dataset.builderTextTarget = '1';
      target.spellcheck = true;
    });
  };
  const stopInlineEditing = (target) => {
    if (!target) return;
    target.contentEditable = 'false';
    delete target.dataset.builderTextEditing;
    target.classList.remove('is-builder-text-editing');
    root.classList.remove('is-builder-text-editing');
  };
  const startInlineEditing = (target, clientX = null, clientY = null) => {
    if (!target) return;
    root.querySelectorAll('[data-builder-text-editing="1"]').forEach((item) => {
      if (item !== target) stopInlineEditing(item);
    });
    target.dataset.builderTextEditing = '1';
    target.contentEditable = 'true';
    target.classList.add('is-builder-text-editing');
    root.classList.add('is-builder-text-editing');
    target.focus({ preventScroll: true });
    const selection = window.getSelection();
    let range = Number.isFinite(clientX) && Number.isFinite(clientY) ? document.caretRangeFromPoint?.(clientX, clientY) : null;
    if (!range || !target.contains(range.startContainer)) {
      range = document.createRange();
      range.selectNodeContents(target);
      range.collapse(false);
    }
    selection?.removeAllRanges();
    selection?.addRange(range);
  };

  const elementDefaultsFor = (target, block) => {
    const targetRect = target.getBoundingClientRect();
    const blockRect = block.getBoundingClientRect();
    const computed = window.getComputedStyle(target);
    return {
      x: Number(target.dataset.elementX) || 0,
      y: Number(target.dataset.elementY) || 0,
      width: Number(target.dataset.elementWidth) || Math.max(10, Math.min(140, (targetRect.width / Math.max(1, blockRect.width)) * 100)),
      fontSize: Number(target.dataset.elementFontSize) || parseFloat(computed.fontSize) || 16,
      rotation: Number(target.dataset.elementRotation) || 0,
      opacity: Number(computed.opacity) || 1,
      zIndex: Number(computed.zIndex) >= 8 ? 8 : 5,
      fontFamily: 'inherit',
      alignment: 'inherit',
    };
  };

  const positionElementOverlay = (overlay, block, target) => {
    if (!overlay || !block || !target) return;
    const blockRect = block.getBoundingClientRect();
    const targetRect = target.getBoundingClientRect();
    overlay.style.left = `${targetRect.left - blockRect.left}px`;
    overlay.style.top = `${targetRect.top - blockRect.top}px`;
    overlay.style.width = `${targetRect.width}px`;
    overlay.style.height = `${targetRect.height}px`;
  };
  const refreshElementOverlayBounds = () => {
    const overlay = root.querySelector('[data-v56-element-overlay]');
    const block = findBlock(selectedUid);
    const target = window.AdanaElementRuntime?.targetFor(block, selectedElementField);
    positionElementOverlay(overlay, block, target);
  };
  const syncElementOverlay = () => {
    root.querySelectorAll('[data-v56-element-overlay]').forEach((node) => node.remove());
    if (!selectedUid || !selectedElementField) return;
    const block = findBlock(selectedUid);
    const target = window.AdanaElementRuntime?.targetFor(block, selectedElementField);
    if (!block || !target || target.hidden) return;
    const overlay = document.createElement('span');
    overlay.className = 'v56-element-overlay';
    overlay.dataset.v56ElementOverlay = '1';
    positionElementOverlay(overlay, block, target);
    const controls = document.createElement('span');
    controls.className = 'v67-element-toolbar';
    const edit = document.createElement('button');
    edit.type = 'button';
    edit.dataset.v67ElementAction = 'edit';
    edit.textContent = 'Edit teks';
    edit.title = 'Ubah isi teks';
    const smaller = document.createElement('button');
    smaller.type = 'button';
    smaller.dataset.v67ElementAction = 'font-smaller';
    smaller.textContent = '-';
    smaller.title = 'Kecilkan ukuran teks';
    const fontSize = document.createElement('span');
    fontSize.className = 'v67-element-font-size';
    fontSize.textContent = String(Math.round(parseFloat(window.getComputedStyle(target).fontSize) || 16));
    const larger = document.createElement('button');
    larger.type = 'button';
    const data = larger.dataset;
    data.v67ElementAction = 'font-larger';
    larger.textContent = '+';
    larger.title = 'Besarkan ukuran teks';
    const remove = document.createElement('button');
    remove.type = 'button';
    remove.className = 'is-danger';
    remove.dataset.v67ElementAction = 'delete';
    remove.textContent = 'Hapus';
    remove.title = 'Hapus elemen teks ini';
    controls.append(edit, smaller, fontSize, larger, remove);
    const resizeHandles = ['nw', 'n', 'ne', 'e', 'se', 's', 'sw', 'w'].map((direction) => {
      const resize = document.createElement('button');
      resize.type = 'button';
      resize.dataset.v56ElementResize = direction;
      resize.setAttribute('aria-label', 'Ubah ukuran teks');
      resize.title = direction.length === 1 ? 'Tarik untuk mengubah lebar atau tinggi teks' : 'Tarik sudut untuk mengubah ukuran teks';
      return resize;
    });
    overlay.append(controls, ...resizeHandles);
    block.appendChild(overlay);
  };

  const applyState = (payload) => {
    const blocks = Array.isArray(payload.blocks) ? payload.blocks : [];
    const nodes = new Map([...root.querySelectorAll('[data-block-uid]')].map((node) => [node.dataset.blockUid, node]));
    const nextSelectedUid = String(payload.selectedUid || '');
    const nextDecorationId = String(payload.selectedDecorationId || '');
    const nextElementField = String(payload.selectedElementField || '');
    const hadSelectionBefore = Boolean(selectedUid);
    const selectedBefore = findBlock(selectedUid || nextSelectedUid);
    const selectedTopBefore = selectedBefore ? selectedBefore.getBoundingClientRect().top : null;
    const scrollBefore = { x: window.scrollX, y: window.scrollY };
    placementDecoration = payload.placementDecoration && /^https?:\/\//i.test(String(payload.placementDecoration.url || '')) ? payload.placementDecoration : null;
    root.classList.toggle('is-decoration-placement-mode', Boolean(placementDecoration));

    blocks.forEach((block) => {
      const node = nodes.get(String(block.uid || ''));
      if (!node) return;
      node.hidden = !block.visible;
      node.classList.toggle('is-builder-selected', String(block.uid) === nextSelectedUid);
      node.classList.toggle('has-builder-background', typeof block.style?.backgroundImage === 'string' && /^https?:\/\//i.test(block.style.backgroundImage.trim()));
      const content = block.content || {};
      Object.entries(content).forEach(([field, value]) => {
        const target = node.querySelector(`[data-inline-field="${CSS.escape(field)}"]`)
          || (field === 'title' ? node.querySelector('[data-section-title]') : null);
        if (target && document.activeElement !== target && target.textContent !== String(value || '')) {
          target.textContent = value || '';
        }
      });
      applyStyle(node, block.style || {}, block.type || '');
      window.AdanaDecorationRuntime?.syncBlock(node, block.style?.decorations || [], nextDecorationId, true);
      window.AdanaElementRuntime?.syncBlock(node, block.style?.elements || {}, String(block.uid) === nextSelectedUid ? nextElementField : '', true);
      window.AdanaFrameRuntime?.syncBlock(node, block.style?.frame || {}, true);
      window.AdanaOpeningRuntime?.syncBlock(node, block.style?.opening || {}, true);
      window.AdanaSlideTransitionRuntime?.syncBlock(node, block.style || {});
      window.AdanaRegionalRuntime?.syncBlock(node, block.style || {}, true);
    });

    const desiredNodes = blocks.map((block) => nodes.get(String(block.uid || ''))).filter(Boolean);
    const currentNodes = [...root.querySelectorAll(':scope > [data-block-uid]')].filter((node) => desiredNodes.includes(node));
    const orderChanged = desiredNodes.length !== currentNodes.length
      || desiredNodes.some((node, index) => currentNodes[index] !== node);
    if (orderChanged) {
      const fragment = document.createDocumentFragment();
      desiredNodes.forEach((node) => fragment.appendChild(node));
      root.appendChild(fragment);
    }

    root.querySelectorAll('[data-block-uid]').forEach((node) => {
      if (!blocks.some((block) => String(block.uid) === node.dataset.blockUid)) node.hidden = true;
      if (node.id === 'content') node.removeAttribute('id');
    });
    const firstContent = blocks
      .filter((block) => block.visible && block.type !== 'cover')
      .map((block) => nodes.get(String(block.uid)))
      .find(Boolean);
    if (firstContent) firstContent.id = 'content';
    selectedUid = nextSelectedUid;
    selectedDecorationId = nextDecorationId;
    selectedElementField = nextElementField;
    root.dataset.selectionKind = ['block', 'element', 'decoration', 'photo'].includes(payload.selectionKind) ? payload.selectionKind : (nextDecorationId ? 'decoration' : nextElementField ? 'element' : 'block');
    ensureCanvasDragHandles();
    ensureCanvasResizeHandles();
    ensureCanvasContextTools();
    lockInlineEditors();

    requestAnimationFrame(() => {
      syncElementOverlay();
      const selectedAfter = findBlock(selectedUid);
      if (!hadSelectionBefore && selectedAfter) {
        selectedAfter.scrollIntoView({ block: 'center', behavior: 'auto' });
      } else if (selectedTopBefore !== null && selectedAfter) {
        const delta = selectedAfter.getBoundingClientRect().top - selectedTopBefore;
        window.scrollTo(scrollBefore.x, Math.max(0, scrollBefore.y + delta));
      } else {
        window.scrollTo(scrollBefore.x, scrollBefore.y);
      }
    });
  };

  ensureCanvasDragHandles();
  ensureCanvasResizeHandles();
  ensureCanvasContextTools();
  lockInlineEditors();

  root.addEventListener('pointerdown', (event) => {
    if (placementDecoration) {
      event.preventDefault();
      return;
    }

    const blockAction = event.target.closest('[data-v67-block-action]');
    if (blockAction) {
      const block = blockAction.closest('[data-block-uid]');
      if (!block) return;
      event.preventDefault();
      event.stopPropagation();
      selectedUid = block.dataset.blockUid || '';
      selectedDecorationId = '';
      selectedElementField = '';
      root.dataset.selectionKind = 'block';
      window.parent.postMessage({ type: 'adana-v67-block-action', uid: selectedUid, action: blockAction.dataset.v67BlockAction || '' }, origin);
      return;
    }

    const elementAction = event.target.closest('[data-v67-element-action]');
    if (elementAction) {
      const block = elementAction.closest('[data-block-uid]');
      if (!block || !selectedElementField) return;
      event.preventDefault();
      event.stopPropagation();
      selectedUid = block.dataset.blockUid || '';
      root.dataset.selectionKind = 'element';
      const action = elementAction.dataset.v67ElementAction || '';
      const target = window.AdanaElementRuntime?.targetFor(block, selectedElementField);
      if (action === 'edit') startInlineEditing(target);
      else window.parent.postMessage({ type: 'adana-v67-element-action', uid: selectedUid, field: selectedElementField, action }, origin);
      return;
    }

    const backgroundControl = event.target.closest('[data-v67-background-pan],[data-v67-background-resize]');
    const backgroundSurface = event.target.closest('[data-inline-field],[data-section-title],[data-decoration-id],[data-photo-item-id],button,a,input,textarea,select,label,form,[contenteditable=true]')
      ? null
      : event.target.closest('[data-block-uid].has-builder-background');
    const backgroundBlock = backgroundControl?.closest('[data-block-uid]') || backgroundSurface;
    if (backgroundBlock) {
      const block = backgroundBlock;
      if (!block.classList.contains('has-builder-background')) return;
      event.preventDefault();
      event.stopPropagation();
      selectedUid = block.dataset.blockUid || '';
      selectedDecorationId = '';
      selectedElementField = '';
      root.dataset.selectionKind = 'block';
      root.querySelectorAll('[data-block-uid]').forEach((item) => item.classList.toggle('is-builder-selected', item === block));
      const dragTarget = backgroundControl || block;
      const resizingBackground = Boolean(backgroundControl?.hasAttribute('data-v67-background-resize'));
      const rect = block.getBoundingClientRect();
      const startX = event.clientX;
      const startY = event.clientY;
      const start = {
        x: Number(block.dataset.builderBackgroundX) || 50,
        y: Number(block.dataset.builderBackgroundY) || 50,
        scale: Number(block.dataset.builderBackgroundScale) || 100,
      };
      let changed = false;
      dragTarget.setPointerCapture?.(event.pointerId);
      const move = (moveEvent) => {
        const dx = moveEvent.clientX - startX;
        const dy = moveEvent.clientY - startY;
        if (!changed && Math.hypot(dx, dy) < 2) return;
        const patch = resizingBackground
          ? { backgroundScale: Math.max(100, Math.min(180, start.scale + ((dx + dy) / Math.max(1, rect.width + rect.height)) * 220)) }
          : {
              backgroundPositionX: Math.max(0, Math.min(100, start.x + (dx / Math.max(1, rect.width)) * 100)),
              backgroundPositionY: Math.max(0, Math.min(100, start.y + (dy / Math.max(1, rect.height)) * 100)),
            };
        if (!changed) {
          changed = true;
          window.parent.postMessage({ type: 'adana-v67-background-change', phase: 'start', uid: selectedUid, patch }, origin);
        }
        if (Object.hasOwn(patch, 'backgroundPositionX')) {
          block.dataset.builderBackgroundX = String(patch.backgroundPositionX);
          block.dataset.builderBackgroundY = String(patch.backgroundPositionY);
          block.style.setProperty('--cover-photo-x', `${patch.backgroundPositionX}%`);
          block.style.setProperty('--cover-photo-y', `${patch.backgroundPositionY}%`);
          block.style.backgroundPosition = `${patch.backgroundPositionX}% ${patch.backgroundPositionY}%`;
        }
        if (Object.hasOwn(patch, 'backgroundScale')) {
          block.dataset.builderBackgroundScale = String(patch.backgroundScale);
          block.style.setProperty('--cover-photo-scale', String(patch.backgroundScale / 100));
          block.style.backgroundSize = patch.backgroundScale > 100 ? `${patch.backgroundScale}% auto` : 'cover';
        }
        window.parent.postMessage({ type: 'adana-v67-background-change', phase: 'move', uid: selectedUid, patch }, origin);
      };
      const end = (endEvent) => {
        dragTarget.releasePointerCapture?.(endEvent.pointerId);
        window.removeEventListener('pointermove', move);
        window.removeEventListener('pointerup', end);
        window.removeEventListener('pointercancel', end);
        if (changed) {
          const patch = resizingBackground
            ? { backgroundScale: Number(block.dataset.builderBackgroundScale) || start.scale }
            : { backgroundPositionX: Number(block.dataset.builderBackgroundX) || start.x, backgroundPositionY: Number(block.dataset.builderBackgroundY) || start.y };
          window.parent.postMessage({ type: 'adana-v67-background-change', phase: 'end', uid: selectedUid, patch }, origin);
        }
      };
      window.addEventListener('pointermove', move);
      window.addEventListener('pointerup', end);
      window.addEventListener('pointercancel', end);
      return;
    }

    const decoration = event.target.closest('[data-decoration-id]');
    if (decoration) {
      const block = decoration.closest('[data-block-uid]');
      if (!block) return;
      event.preventDefault();
      event.stopPropagation();
      selectedUid = block.dataset.blockUid || '';
      selectedDecorationId = decoration.dataset.decorationId || '';
      selectedElementField = '';
      root.dataset.selectionKind = 'decoration';
      root.querySelectorAll('[data-block-uid]').forEach((item) => item.classList.toggle('is-builder-selected', item === block));
      root.querySelectorAll('[data-decoration-id]').forEach((item) => item.classList.toggle('is-builder-selected', item === decoration));
      window.parent.postMessage({ type: 'adana-v54-select-decoration', uid: selectedUid, decorationId: selectedDecorationId }, origin);
      const decorationAction = event.target.closest('[data-v67-decoration-action]')?.dataset.v67DecorationAction;
      if (decorationAction) {
        window.parent.postMessage({ type: 'adana-v67-decoration-action', uid: selectedUid, decorationId: selectedDecorationId, action: decorationAction }, origin);
        return;
      }
      const resizeHandle = event.target.closest('[data-v54-decoration-resize]');
      const resizing = Boolean(resizeHandle);
      const resizeDirection = resizeHandle?.dataset.v54DecorationResize || 'se';
      const blockRect = block.getBoundingClientRect();
      const decorationRect = decoration.getBoundingClientRect();
      const startX = event.clientX;
      const startY = event.clientY;
      const start = {
        x: Number(decoration.dataset.decorationX) || 50,
        y: Number(decoration.dataset.decorationY) || 50,
        width: Number(decoration.dataset.decorationWidth) || 42,
      };
      let changed = false;
      decoration.setPointerCapture?.(event.pointerId);
      const move = (moveEvent) => {
        let patch;
        if (resizing) {
          const horizontalPixels = (moveEvent.clientX - startX) * (resizeDirection.includes('w') ? -1 : 1);
          const verticalPixels = (moveEvent.clientY - startY) * (resizeDirection.includes('n') ? -1 : 1);
          const verticalAsWidth = verticalPixels * (decorationRect.width / Math.max(1, decorationRect.height));
          const growthPixels = Math.abs(horizontalPixels) >= Math.abs(verticalAsWidth) ? horizontalPixels : verticalAsWidth;
          const signedDelta = (growthPixels / Math.max(1, blockRect.width)) * 100;
          const width = Math.max(8, Math.min(180, start.width + signedDelta));
          const appliedDelta = width - start.width;
          const appliedHeight = appliedDelta
            * (blockRect.width / Math.max(1, blockRect.height))
            * (decorationRect.height / Math.max(1, decorationRect.width));
          patch = {
            width,
            x: Math.max(-20, Math.min(120, start.x + appliedDelta * (resizeDirection.includes('w') ? -.5 : .5))),
            y: Math.max(-20, Math.min(120, start.y + appliedHeight * (resizeDirection.includes('n') ? -.5 : .5))),
          };
        } else {
          patch = {
              x: Math.max(-20, Math.min(120, start.x + ((moveEvent.clientX - startX) / Math.max(1, blockRect.width)) * 100)),
              y: Math.max(-20, Math.min(120, start.y + ((moveEvent.clientY - startY) / Math.max(1, blockRect.height)) * 100)),
          };
        }
        if (!changed) {
          changed = true;
          window.parent.postMessage({ type: 'adana-v54-decoration-change', phase: 'start', uid: selectedUid, decorationId: selectedDecorationId, patch }, origin);
        }
        if (Object.prototype.hasOwnProperty.call(patch, 'x')) {
          decoration.style.left = `${patch.x}%`;
          decoration.dataset.decorationX = String(patch.x);
        }
        if (Object.prototype.hasOwnProperty.call(patch, 'y')) {
          decoration.style.top = `${patch.y}%`;
          decoration.dataset.decorationY = String(patch.y);
        }
        if (Object.prototype.hasOwnProperty.call(patch, 'width')) {
          decoration.style.width = `${patch.width}%`;
          decoration.dataset.decorationWidth = String(patch.width);
        }
        window.parent.postMessage({ type: 'adana-v54-decoration-change', phase: 'move', uid: selectedUid, decorationId: selectedDecorationId, patch }, origin);
      };
      const end = (endEvent) => {
        decoration.releasePointerCapture?.(endEvent.pointerId);
        window.removeEventListener('pointermove', move);
        window.removeEventListener('pointerup', end);
        window.removeEventListener('pointercancel', end);
        if (changed) {
          const patch = resizing
            ? { width: Number(decoration.dataset.decorationWidth) || start.width, x: Number(decoration.dataset.decorationX) || start.x, y: Number(decoration.dataset.decorationY) || start.y }
            : { x: Number(decoration.dataset.decorationX) || start.x, y: Number(decoration.dataset.decorationY) || start.y };
          window.parent.postMessage({ type: 'adana-v54-decoration-change', phase: 'end', uid: selectedUid, decorationId: selectedDecorationId, patch }, origin);
        }
      };
      window.addEventListener('pointermove', move);
      window.addEventListener('pointerup', end);
      window.addEventListener('pointercancel', end);
      return;
    }
    const elementResize = event.target.closest('[data-v56-element-resize]');
    if (elementResize) {
      const block = elementResize.closest('[data-block-uid]');
      const target = window.AdanaElementRuntime?.targetFor(block, selectedElementField);
      if (!block || !target || !selectedElementField) return;
      event.preventDefault();
      event.stopPropagation();
      const blockRect = block.getBoundingClientRect();
      const defaults = elementDefaultsFor(target, block);
      const startX = event.clientX;
      const startY = event.clientY;
      const startRect = target.getBoundingClientRect();
      const direction = elementResize.dataset.v56ElementResize || 'se';
      let changed = false;
      elementResize.setPointerCapture?.(event.pointerId);
      const move = (moveEvent) => {
        const deltaX = moveEvent.clientX - startX;
        const deltaY = moveEvent.clientY - startY;
        if (!changed && Math.hypot(deltaX, deltaY) < 2) return;
        const patch = {};
        if (direction.includes('e') || direction.includes('w')) {
          const deltaPercent = (deltaX / Math.max(1, blockRect.width)) * 100;
          const signedDelta = direction.includes('w') ? -deltaPercent : deltaPercent;
          patch.width = Math.max(10, Math.min(140, defaults.width + signedDelta));
          if (direction.includes('w')) patch.x = Math.max(-100, Math.min(100, defaults.x - (patch.width - defaults.width)));
        }
        if (direction.includes('n') || direction.includes('s')) {
          const signedHeight = direction.includes('n') ? -deltaY : deltaY;
          const scale = Math.max(.25, (startRect.height + signedHeight) / Math.max(1, startRect.height));
          patch.fontSize = Math.max(6, Math.min(180, Math.round(defaults.fontSize * scale)));
          if (direction.includes('n')) patch.y = Math.max(-100, Math.min(100, defaults.y - ((patch.fontSize - defaults.fontSize) / Math.max(1, blockRect.height)) * 100));
        }
        if (!changed) {
          changed = true;
          window.parent.postMessage({ type: 'adana-v56-element-change', phase: 'start', uid: selectedUid, field: selectedElementField, patch }, origin);
        }
        if (Object.hasOwn(patch, 'width')) {
          target.style.width = `${patch.width}%`;
          target.dataset.elementWidth = String(patch.width);
        }
        if (Object.hasOwn(patch, 'fontSize')) {
          target.style.setProperty('font-size', `${patch.fontSize}px`, 'important');
          target.dataset.elementFontSize = String(patch.fontSize);
        }
        if (Object.hasOwn(patch, 'x')) {
          target.style.left = `${patch.x}%`;
          target.dataset.elementX = String(patch.x);
        }
        if (Object.hasOwn(patch, 'y')) {
          target.style.top = `${patch.y}%`;
          target.dataset.elementY = String(patch.y);
        }
        refreshElementOverlayBounds();
        window.parent.postMessage({ type: 'adana-v56-element-change', phase: 'move', uid: selectedUid, field: selectedElementField, patch }, origin);
      };
      const end = (endEvent) => {
        elementResize.releasePointerCapture?.(endEvent.pointerId);
        window.removeEventListener('pointermove', move);
        window.removeEventListener('pointerup', end);
        window.removeEventListener('pointercancel', end);
        if (changed) window.parent.postMessage({
          type: 'adana-v56-element-change',
          phase: 'end',
          uid: selectedUid,
          field: selectedElementField,
          patch: {
            x: Number(target.dataset.elementX) || 0,
            y: Number(target.dataset.elementY) || 0,
            width: Number(target.dataset.elementWidth) || defaults.width,
            fontSize: Number(target.dataset.elementFontSize) || defaults.fontSize,
          },
        }, origin);
      };
      window.addEventListener('pointermove', move);
      window.addEventListener('pointerup', end);
      window.addEventListener('pointercancel', end);
      return;
    }
    const elementTarget = event.target.closest(inlineTextSelector);
    if (elementTarget) {
      const block = elementTarget.closest('[data-block-uid]');
      if (!block || elementTarget.dataset.builderTextEditing === '1') return;
      event.preventDefault();
      event.stopPropagation();
      const field = elementTarget.dataset.inlineField || 'title';
      const wasSelected = root.dataset.selectionKind === 'element'
        && String(selectedUid) === String(block.dataset.blockUid || '')
        && selectedElementField === field;
      selectedUid = block.dataset.blockUid || '';
      selectedDecorationId = '';
      selectedElementField = field;
      root.dataset.selectionKind = 'element';
      const defaults = elementDefaultsFor(elementTarget, block);
      window.parent.postMessage({ type: 'adana-v56-select-element', uid: selectedUid, field, defaults }, origin);
      root.querySelectorAll('[data-block-uid]').forEach((item) => item.classList.toggle('is-builder-selected', item === block));
      root.querySelectorAll('[data-decoration-id]').forEach((item) => item.classList.remove('is-builder-selected'));
      root.querySelectorAll('.is-builder-element-selected').forEach((item) => item.classList.toggle('is-builder-element-selected', item === elementTarget));
      requestAnimationFrame(syncElementOverlay);
      if (event.detail >= 2) {
        startInlineEditing(elementTarget, event.clientX, event.clientY);
        return;
      }
      const startX = event.clientX;
      const startY = event.clientY;
      const blockRect = block.getBoundingClientRect();
      let changed = false;
      elementTarget.setPointerCapture?.(event.pointerId);
      const move = (moveEvent) => {
        const deltaX = moveEvent.clientX - startX;
        const deltaY = moveEvent.clientY - startY;
        if (!changed && Math.hypot(deltaX, deltaY) < 3) return;
        const patch = {
          x: Math.max(-100, Math.min(100, defaults.x + (deltaX / Math.max(1, blockRect.width)) * 100)),
          y: Math.max(-100, Math.min(100, defaults.y + (deltaY / Math.max(1, blockRect.height)) * 100)),
        };
        if (!changed) {
          changed = true;
          window.getSelection()?.removeAllRanges();
          window.parent.postMessage({ type: 'adana-v56-element-change', phase: 'start', uid: selectedUid, field, defaults, patch }, origin);
        }
        elementTarget.style.position = 'relative';
        elementTarget.style.left = `${patch.x}%`;
        elementTarget.style.top = `${patch.y}%`;
        elementTarget.dataset.elementX = String(patch.x);
        elementTarget.dataset.elementY = String(patch.y);
        refreshElementOverlayBounds();
        window.parent.postMessage({ type: 'adana-v56-element-change', phase: 'move', uid: selectedUid, field, defaults, patch }, origin);
      };
      const end = (endEvent) => {
        elementTarget.releasePointerCapture?.(endEvent.pointerId);
        window.removeEventListener('pointermove', move);
        window.removeEventListener('pointerup', end);
        window.removeEventListener('pointercancel', end);
        if (changed) {
          window.parent.postMessage({ type: 'adana-v56-element-change', phase: 'end', uid: selectedUid, field, defaults, patch: { x: Number(elementTarget.dataset.elementX), y: Number(elementTarget.dataset.elementY) } }, origin);
        } else if (wasSelected) {
          startInlineEditing(elementTarget, endEvent.clientX, endEvent.clientY);
        }
      };
      window.addEventListener('pointermove', move);
      window.addEventListener('pointerup', end);
      window.addEventListener('pointercancel', end);
      return;
    }
    const handle = event.target.closest('[data-v53-resize-handle]');
    if (!handle) return;
    const block = handle.closest('[data-block-uid]');
    if (!block) return;
    event.preventDefault();
    event.stopPropagation();
    selectedUid = block.dataset.blockUid || '';
    selectedDecorationId = '';
    selectedElementField = '';
    root.dataset.selectionKind = 'block';
    const startY = event.clientY;
    const startHeight = block.getBoundingClientRect().height;
    handle.setPointerCapture?.(event.pointerId);
    window.parent.postMessage({ type: 'adana-v53-resize', phase: 'start', uid: selectedUid, minHeight: Math.round(startHeight) }, origin);
    const move = (moveEvent) => {
      const next = Math.max(120, Math.min(1600, Math.round(startHeight + moveEvent.clientY - startY)));
      block.style.minHeight = `${next}px`;
      window.parent.postMessage({ type: 'adana-v53-resize', phase: 'move', uid: selectedUid, minHeight: next }, origin);
    };
    const end = (endEvent) => {
      handle.releasePointerCapture?.(endEvent.pointerId);
      window.removeEventListener('pointermove', move);
      window.removeEventListener('pointerup', end);
      window.parent.postMessage({ type: 'adana-v53-resize', phase: 'end', uid: selectedUid, minHeight: Math.round(block.getBoundingClientRect().height) }, origin);
    };
    window.addEventListener('pointermove', move);
    window.addEventListener('pointerup', end);
  });

  root.addEventListener('dragstart', (event) => {
    const handle = event.target.closest('[data-v491-canvas-handle]');
    if (!handle || handle.disabled) return;
    const block = handle.closest('[data-block-uid]');
    if (!block || block.dataset.blockType === 'cover') return;
    canvasDragUid = block.dataset.blockUid || '';
    block.classList.add('is-builder-dragging');
    event.dataTransfer.effectAllowed = 'move';
    event.dataTransfer.setData('text/plain', `uid:${canvasDragUid}`);
    event.stopPropagation();
  });

  const isBuilderImageFileDrop = (event) => {
    const items = [...(event.dataTransfer?.items || [])];
    if (items.some((item) => item.kind === 'file' && /^image\/(jpeg|png|webp)$/i.test(item.type || ''))) return true;
    return [...(event.dataTransfer?.files || [])].some((file) => /^image\/(jpeg|png|webp)$/i.test(file.type || ''));
  };

  root.addEventListener('dragover', (event) => {
    if (!isBuilderImageFileDrop(event)) return;
    event.preventDefault();
    event.stopPropagation();
    if (event.dataTransfer) event.dataTransfer.dropEffect = 'copy';
    window.parent.postMessage({ type: 'adana-v66-file-drag' }, origin);
  });

  root.addEventListener('drop', (event) => {
    if (!isBuilderImageFileDrop(event)) return;
    event.preventDefault();
    event.stopPropagation();
    const photo = event.target.closest('[data-photo-item-id]');
    const block = event.target.closest('[data-block-uid]');
    const files = [...(event.dataTransfer?.files || [])].filter((file) => /^image\/(jpeg|png|webp)$/i.test(file.type || '')).slice(0, 10);
    window.parent.postMessage({ type: 'adana-v66-file-drop', uid: block?.dataset.blockUid || selectedUid || '', photoId: photo?.dataset.photoItemId || '', files }, origin);
  });

  root.addEventListener('dragover', (event) => {
    if (!canvasDragUid) return;
    const target = event.target.closest('[data-block-uid]');
    if (!target || target.dataset.blockUid === canvasDragUid) return;
    event.preventDefault();
    clearCanvasDropState();
    const rect = target.getBoundingClientRect();
    canvasDropPlacement = event.clientY < rect.top + rect.height / 2 ? 'before' : 'after';
    canvasDropTarget = target;
    target.classList.add(canvasDropPlacement === 'before' ? 'is-builder-drop-before' : 'is-builder-drop-after');
    event.dataTransfer.dropEffect = 'move';
  });

  root.addEventListener('drop', (event) => {
    if (!canvasDragUid || !canvasDropTarget) return;
    event.preventDefault();
    const targetUid = canvasDropTarget.dataset.blockUid || '';
    const placement = canvasDropPlacement;
    clearCanvasDropState();
    window.parent.postMessage({ type: 'adana-v491-reorder', uid: canvasDragUid, targetUid, placement }, origin);
  });

  root.addEventListener('dragend', () => {
    root.querySelectorAll('.is-builder-dragging').forEach((node) => node.classList.remove('is-builder-dragging'));
    clearCanvasDropState();
    canvasDragUid = '';
  });

  root.addEventListener('dblclick', (event) => {
    const target = event.target.closest(inlineTextSelector);
    if (!target) return;
    event.preventDefault();
    event.stopPropagation();
    startInlineEditing(target, event.clientX, event.clientY);
  });

  root.addEventListener('focusout', (event) => {
    const target = event.target.closest('[data-builder-text-editing="1"]');
    if (target) window.setTimeout(() => {
      if (document.activeElement !== target) stopInlineEditing(target);
    }, 0);
  });

  root.addEventListener('click', (event) => {
    if (placementDecoration) {
      const block = event.target.closest('[data-block-uid]');
      if (!block) return;
      event.preventDefault();
      event.stopPropagation();
      const rect = block.getBoundingClientRect();
      const x = Math.max(-20, Math.min(120, ((event.clientX - rect.left) / Math.max(1, rect.width)) * 100));
      const y = Math.max(-20, Math.min(120, ((event.clientY - rect.top) / Math.max(1, rect.height)) * 100));
      window.parent.postMessage({ type: 'adana-v55-place-decoration', uid: block.dataset.blockUid || '', x, y }, origin);
      return;
    }
    if (event.target.closest('[data-v67-block-toolbar],[data-v67-background-resize],[data-v67-element-action],[data-v67-decoration-action],[data-v56-element-resize]')) {
      event.preventDefault();
      event.stopPropagation();
      return;
    }
    const decoration = event.target.closest('[data-decoration-id]');
    if (decoration) {
      const block = decoration.closest('[data-block-uid]');
      if (!block) return;
      event.preventDefault();
      event.stopPropagation();
      selectedUid = block.dataset.blockUid || '';
      selectedDecorationId = decoration.dataset.decorationId || '';
      selectedElementField = '';
      root.dataset.selectionKind = 'decoration';
      root.querySelectorAll('[data-block-uid]').forEach((item) => item.classList.toggle('is-builder-selected', item === block));
      root.querySelectorAll('[data-decoration-id]').forEach((item) => item.classList.toggle('is-builder-selected', item === decoration));
      window.parent.postMessage({ type: 'adana-v54-select-decoration', uid: selectedUid, decorationId: selectedDecorationId }, origin);
      return;
    }
    const elementTarget = event.target.closest(inlineTextSelector);
    if (elementTarget) {
      const block = elementTarget.closest('[data-block-uid]');
      if (!block) return;
      if (elementTarget.dataset.builderTextEditing === '1') {
        event.stopPropagation();
        return;
      }
      if (elementTarget.closest('a')) event.preventDefault();
      event.stopPropagation();
      selectedUid = block.dataset.blockUid || '';
      selectedDecorationId = '';
      selectedElementField = elementTarget.dataset.inlineField || 'title';
      root.dataset.selectionKind = 'element';
      window.parent.postMessage({ type: 'adana-v56-select-element', uid: selectedUid, field: selectedElementField, defaults: elementDefaultsFor(elementTarget, block) }, origin);
      requestAnimationFrame(syncElementOverlay);
      return;
    }
    if (event.target.closest('[data-photo-item-id]')) {
      event.preventDefault();
      event.stopPropagation();
      return;
    }
    if (event.target.closest('[data-v491-canvas-handle]')) {
      event.preventDefault();
      event.stopPropagation();
      return;
    }
    const block = event.target.closest('[data-block-uid]');
    if (!block) return;
    const editable = event.target.closest('[contenteditable=true]');
    if (!editable) event.preventDefault();
    event.stopPropagation();
    selectedUid = block.dataset.blockUid || '';
    selectedDecorationId = '';
    selectedElementField = '';
    root.dataset.selectionKind = 'block';
    root.querySelectorAll('[data-decoration-id]').forEach((item) => item.classList.remove('is-builder-selected'));
    root.querySelectorAll('[data-block-uid]').forEach((item) => item.classList.toggle('is-builder-selected', item === block));
    window.parent.postMessage({ type: 'adana-v44-select', uid: selectedUid }, origin);
  });

  root.addEventListener('keydown', (event) => {
    if (event.target.matches('[contenteditable=true]')) {
      if (event.key === 'Escape') {
        event.preventDefault();
        event.target.blur();
        return;
      }
      if (event.key === 'Enter' && event.target.dataset.inlineField !== 'body') {
        event.preventDefault();
        event.target.blur();
      }
      return;
    }
    if (!['Delete', 'Backspace'].includes(event.key) || event.target.closest('input,textarea,select')) return;
    const kind = root.dataset.selectionKind || 'block';
    if (kind === 'photo') return;
    if (kind === 'decoration' && selectedDecorationId) {
      event.preventDefault();
      window.parent.postMessage({ type: 'adana-v67-decoration-action', uid: selectedUid, decorationId: selectedDecorationId, action: 'delete' }, origin);
    } else if (kind === 'element' && selectedElementField) {
      event.preventDefault();
      window.parent.postMessage({ type: 'adana-v67-element-action', uid: selectedUid, field: selectedElementField, action: 'delete' }, origin);
    } else if (kind === 'block' && selectedUid) {
      event.preventDefault();
      window.parent.postMessage({ type: 'adana-v67-block-action', uid: selectedUid, action: 'delete' }, origin);
    }
  });

  root.addEventListener('input', (event) => {
    const field = event.target.closest('[data-inline-field]');
    if (!field) return;
    const block = field.closest('[data-block-uid]');
    if (!block) return;
    clearTimeout(inlineTimer);
    inlineTimer = setTimeout(() => {
      window.parent.postMessage({
        type: 'adana-v44-inline-update',
        uid: block.dataset.blockUid,
        field: field.dataset.inlineField,
        value: field.innerText.trim(),
      }, origin);
    }, 350);
  });

  window.addEventListener('message', (event) => {
    if (event.origin !== origin) return;
    if (event.data?.type === 'adana-v70-preview-transition') {
      const node = findBlock(String(event.data.uid || ''));
      if (node) window.AdanaSlideTransitionRuntime?.play(node, event.data.transition || {});
      return;
    }
    if (event.data?.type === 'adana-v57-preview-opening') {
      const node = findBlock(String(event.data.uid || ''));
      if (node) window.AdanaOpeningRuntime?.play(node, event.data.opening || {});
      return;
    }
    if (event.data?.type === 'adana-v50-preview-animation') {
      const node = findBlock(String(event.data.uid || ''));
      if (!node) return;
      const animation = builderAnimationNames.includes(event.data.animation) ? event.data.animation : 'fade-up';
      node.classList.remove(...builderAnimationClasses);
      void node.offsetWidth;
      node.classList.add(`block-animation-${animation}`);
      return;
    }
    if (event.data?.type === 'adana-v642-scroll-selected') {
      const selected = findBlock(String(event.data.uid || ''));
      selected?.scrollIntoView({ block: 'center', behavior: 'smooth' });
      return;
    }
    if (event.data?.type === 'adana-v44-state') applyState(event.data);
  });

  window.parent.postMessage({ type: 'adana-v44-ready' }, origin);
})();

// v4.4 parent-side True Visual Builder.
(() => {
  const ready = (callback) => {
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', callback);
    else callback();
  };

  ready(() => {
    const root = document.querySelector('[data-true-builder]');
    if (!root) return;
    const initialNode = root.querySelector('[data-builder-initial]');
    let initial;
    try { initial = JSON.parse(initialNode?.textContent || '{}'); }
    catch (_) { return; }
    if (!initial || !Array.isArray(initial.blocks)) return;

    const deepClone = (value) => JSON.parse(JSON.stringify(value));
    let state = { blocks: deepClone(initial.blocks), basic: deepClone(initial.basic || {}) };
    let selectedDecorationId = '';
    let selectedElementField = '';
    let elementSelectionDefaults = {};
    let selectedUid = state.blocks.find((block) => block.visible)?.uid || state.blocks[0]?.uid || '';
    let selectionKind = 'block';
    let saveTimer = null;
    let dirty = false;
    let saving = false;
    let savePromise = Promise.resolve(true);
    let currentDevice = 'mobile';
    let structureNeedsReload = false;
    let changeVersion = 0;
    let layerDragUid = '';
    let paletteDragType = '';
    let mediaDragUrl = '';
    let pendingDecoration = null;
    let decorationDragPreset = null;
    let lastDecorationDragAt = 0;
    const undoStack = [];
    const redoStack = [];
    const maxHistory = 60;

    const frame = root.querySelector('[data-v44-preview-frame]');
    const stage = root.querySelector('[data-v44-stage]');
    const layers = root.querySelector('[data-v44-layers]');
    const palette = root.querySelector('[data-v44-palette]');
    const saveState = root.querySelector('[data-v44-save-state]');
    const saveStateText = saveState?.querySelector('span');
    const inspectorEmpty = root.querySelector('[data-v44-inspector-empty]');
    const inspectorBody = root.querySelector('[data-v44-inspector-body]');
    const selectedLabel = root.querySelector('[data-v44-selected-label]');
    const selectedActions = root.querySelector('.v44-selected-actions');
    const visibleInput = root.querySelector('[data-v44-visible]');
    const duplicateButton = root.querySelector('[data-v44-duplicate]');
    const deleteButton = root.querySelector('[data-v44-delete]');
    const moveUpButton = root.querySelector('[data-v491-move-up]');
    const moveDownButton = root.querySelector('[data-v491-move-down]');
    const contentInputs = [...root.querySelectorAll('[data-v44-content-field]')];
    const styleInputs = [...root.querySelectorAll('[data-v44-style-field]')];
    const basicInputs = [...root.querySelectorAll('[data-v44-basic]')];
    const overlayOutput = root.querySelector('[data-v44-overlay-output]');
    const typographyOutputs = [...root.querySelectorAll('[data-v452-output-for]')];
    const storyHelp = root.querySelector('[data-v44-story-help]');
    const openPreviewButton = root.querySelector('[data-v461-open-preview]');
    const canvasDrop = root.querySelector('[data-v50-canvas-drop]');
    const canvasDropTitle = root.querySelector('[data-v50-canvas-drop-title]');
    const canvasDropSubtitle = root.querySelector('[data-v50-canvas-drop-subtitle]');
    const mediaLibrary = root.querySelector('[data-v50-media-library]');
    const mediaFileInput = root.querySelector('[data-v50-media-file]');
    const mediaUploadDrop = root.querySelector('[data-v50-media-upload-drop]');
    const mediaUploadStatus = root.querySelector('[data-v50-upload-status]');
    const backgroundPreview = root.querySelector('[data-v50-background-preview]');
    const animationButtons = [...root.querySelectorAll('[data-v50-animation]')];
    const slideTransitionCards = [...root.querySelectorAll('[data-v70-transition-card],[data-v70-transition="none"]')];
    const slideTransitionSearch = root.querySelector('[data-v70-transition-search]');
    const slideTransitionCategory = root.querySelector('[data-v70-transition-category]');
    const slideTransitionSelected = root.querySelector('[data-v70-transition-selected]');
    const canvasSelection = root.querySelector('[data-v50-canvas-selection]');
    const decorationEmpty = root.querySelector('[data-v54-decoration-empty]');
    const decorationEditor = root.querySelector('[data-v54-decoration-editor]');
    const decorationList = root.querySelector('[data-v54-decoration-list]');
    const decorationPreview = root.querySelector('[data-v54-decoration-preview]');
    const decorationName = root.querySelector('[data-v54-decoration-name]');
    const decorationInputs = [...root.querySelectorAll('[data-v54-decoration-field]')];
    const decorationOutputs = [...root.querySelectorAll('[data-v54-output-for]')];
    const decorationLibrary = root.querySelector('[data-v54-decoration-library]');
    const decorationPlacementStatus = root.querySelector('[data-v55-placement-status]');
    const decorationPlacementPreview = root.querySelector('[data-v55-placement-preview]');
    const decorationPlacementName = root.querySelector('[data-v55-placement-name]');
    const elementEmpty = root.querySelector('[data-v56-element-empty]');
    const elementEditor = root.querySelector('[data-v56-element-editor]');
    const elementName = root.querySelector('[data-v56-element-name]');
    const elementInputs = [...root.querySelectorAll('[data-v56-element-field]')];
    const elementOutputs = [...root.querySelectorAll('[data-v56-output-for]')];
    const frameLibrary = root.querySelector('[data-v57-frame-library]');
    const frameInputs = [...root.querySelectorAll('[data-v57-frame-field]')];
    const frameFileInput = root.querySelector('[data-v57-frame-file]');
    const frameUploadStatus = root.querySelector('[data-v57-frame-status]');
    const openingLibrary = root.querySelector('[data-v57-opening-library]');
    const openingInputs = [...root.querySelectorAll('[data-v57-opening-field]')];
    const openingFileInput = root.querySelector('[data-v57-opening-file]');
    const openingUploadStatus = root.querySelector('[data-v57-opening-status]');
    const ornamentFileInput = root.querySelector('[data-v57-ornament-file]');
    const ornamentUploadStatus = root.querySelector('[data-v57-ornament-status]');
    const coverFileInputs = [...root.querySelectorAll('[data-v64-cover-file]')];
    const coverUploadStatuses = [...root.querySelectorAll('[data-v64-cover-status]')];
    const coverPanel = root.querySelector('[data-v64-cover-panel]');
    const coverModeButtons = [...root.querySelectorAll('[data-v64-cover-mode]')];
    const canvasZoomInput = root.querySelector('[data-v64-canvas-zoom]');
    const canvasZoomOutput = root.querySelector('[data-v64-canvas-zoom-output]');

    const definitionFor = (type) => initial.definitions?.[type] || null;
    const selectedBlock = () => state.blocks.find((block) => String(block.uid) === String(selectedUid)) || null;
    const setSelectionKind = (kind = 'block') => {
      selectionKind = ['block', 'element', 'decoration', 'photo'].includes(kind) ? kind : 'block';
      root.dataset.builderSelectionKind = selectionKind;
      if (selectedActions) selectedActions.hidden = selectionKind !== 'block';
    };
    setSelectionKind('block');
    const snapshot = () => deepClone({ state, selectedUid, selectedDecorationId, selectedElementField, selectionKind });
    const restore = (snap, reload = true) => {
      state = deepClone(snap.state);
      selectedUid = snap.selectedUid;
      selectedDecorationId = snap.selectedDecorationId || '';
      selectedElementField = snap.selectedElementField || '';
      setSelectionKind(snap.selectionKind || (selectedDecorationId ? 'decoration' : selectedElementField ? 'element' : 'block'));
      elementSelectionDefaults = {};
      structureNeedsReload = structureNeedsReload || reload;
      renderAll();
      markDirty(reload);
    };
    const pushHistory = () => {
      undoStack.push(snapshot());
      if (undoStack.length > maxHistory) undoStack.shift();
      redoStack.length = 0;
      updateHistoryButtons();
    };
    const updateHistoryButtons = () => {
      const undo = root.querySelector('[data-v44-undo]');
      const redo = root.querySelector('[data-v44-redo]');
      if (undo) undo.disabled = !undoStack.length;
      if (redo) redo.disabled = !redoStack.length;
    };
    const setSaveState = (mode, text) => {
      if (!saveState) return;
      saveState.classList.remove('is-dirty', 'is-saving', 'is-error');
      if (mode) saveState.classList.add(`is-${mode}`);
      if (saveStateText) saveStateText.textContent = text;
    };
    const postState = () => {
      if (!frame?.contentWindow) return;
      const previewBlocks = initial.mode === 'template'
        ? state.blocks.map((block) => ({ ...block, content: Object.fromEntries(Object.entries(block.content || {}).map(([key, value]) => [key, typeof value === 'string' ? Object.entries(initial.templateTokens || {}).reduce((text, [token, sample]) => text.split(token).join(sample), value) : value])) }))
        : state.blocks;
      frame.contentWindow.postMessage({ type: 'adana-v44-state', blocks: previewBlocks, basic: state.basic, selectedUid, selectedDecorationId, selectedElementField, selectionKind, placementDecoration: pendingDecoration }, window.location.origin);
    };
    const revealSelectedInCanvas = (delay = 80) => {
      if (!selectedUid || !frame?.contentWindow) return;
      window.setTimeout(() => frame.contentWindow?.postMessage({ type: 'adana-v642-scroll-selected', uid: selectedUid }, window.location.origin), delay);
    };
    const markDirty = (reload = false) => {
      changeVersion += 1;
      dirty = true;
      structureNeedsReload = structureNeedsReload || reload;
      setSaveState('dirty', 'Perubahan belum disimpan');
      clearTimeout(saveTimer);
      saveTimer = setTimeout(() => saveNow(), 900);
      postState();
    };
    const newUid = () => {
      if (window.crypto?.randomUUID) return `block-${window.crypto.randomUUID().replace(/-/g, '').slice(0, 14)}`;
      return `block-${Date.now().toString(36)}${Math.random().toString(36).slice(2, 9)}`;
    };
    const normalizeColor = (value, fallback) => /^#[0-9a-f]{6}$/i.test(String(value || '')) ? value : fallback;
    const setSidebarPanel = (name) => {
      root.querySelectorAll('[data-v50-sidebar-tab]').forEach((button) => button.classList.toggle('is-active', button.dataset.v50SidebarTab === name));
      root.querySelectorAll('[data-v50-sidebar-panel]').forEach((panel) => panel.classList.toggle('is-active', panel.dataset.v50SidebarPanel === name));
    };
    const showCanvasDrop = (kind, title, subtitle = '') => {
      stage?.classList.add('is-library-dragging');
      stage?.setAttribute('data-drag-kind', kind);
      if (canvasDropTitle) canvasDropTitle.textContent = title;
      if (canvasDropSubtitle) canvasDropSubtitle.textContent = subtitle;
    };
    const clearLibraryDrag = () => {
      stage?.classList.remove('is-library-dragging');
      stage?.removeAttribute('data-drag-kind');
      paletteDragType = '';
      mediaDragUrl = '';
      decorationDragPreset = null;
    };
    const canvasTargetUid = (clientX, clientY) => {
      if (!frame?.contentDocument) return '';
      const rect = frame.getBoundingClientRect();
      const x = clientX - rect.left;
      const y = clientY - rect.top;
      if (x < 0 || y < 0 || x > rect.width || y > rect.height) return '';
      return frame.contentDocument.elementFromPoint(x, y)?.closest('[data-block-uid]')?.dataset.blockUid || '';
    };
    const canvasDecorationPlacement = (clientX, clientY) => {
      if (!frame?.contentDocument) return null;
      const frameRect = frame.getBoundingClientRect();
      const localX = clientX - frameRect.left;
      const localY = clientY - frameRect.top;
      if (localX < 0 || localY < 0 || localX > frameRect.width || localY > frameRect.height) return null;
      const blockNode = frame.contentDocument.elementFromPoint(localX, localY)?.closest('[data-block-uid]');
      if (!blockNode) return null;
      const blockRect = blockNode.getBoundingClientRect();
      return {
        uid: blockNode.dataset.blockUid || '',
        x: Math.max(-20, Math.min(120, ((localX - blockRect.left) / Math.max(1, blockRect.width)) * 100)),
        y: Math.max(-20, Math.min(120, ((localY - blockRect.top) / Math.max(1, blockRect.height)) * 100)),
      };
    };
    const canvasInsertIndex = (clientY) => {
      if (!frame?.contentDocument) return smartInsertIndex();
      const frameRect = frame.getBoundingClientRect();
      const y = clientY - frameRect.top;
      const nodes = [...frame.contentDocument.querySelectorAll('[data-block-uid]')].filter((node) => !node.hidden);
      for (const node of nodes) {
        const rect = node.getBoundingClientRect();
        if (y < rect.top + rect.height / 2) {
          const index = state.blocks.findIndex((block) => String(block.uid) === String(node.dataset.blockUid));
          if (index >= 0) return index;
        }
      }
      return state.blocks.length;
    };
    const applyMediaToSelected = (url, setAsCover = false) => {
      const target = setAsCover ? state.blocks.find((block) => block.type === 'cover') : selectedBlock();
      if (!target || !/^https?:\/\//i.test(String(url || ''))) return;
      pushHistory();
      target.style ||= {};
      target.style.backgroundImage = String(url);
      if (!Number.isFinite(Number(target.style.overlay))) target.style.overlay = .35;
      if (setAsCover || target.type === 'cover') state.basic.cover_photo = String(url);
      selectedUid = target.uid;
      setSelectionKind('block');
      renderAll();
      markDirty(false);
    };
    const closeMediaMenus = (except = null) => {
      mediaLibrary?.querySelectorAll('[data-v67-media-menu]').forEach((menu) => {
        menu.hidden = menu !== except;
        menu.closest('[data-v50-media-item]')?.classList.toggle('is-menu-open', menu === except);
      });
    };
    const enhanceMediaItem = (article) => {
      if (!article || article.dataset.v67MediaReady === '1') return article;
      article.dataset.v67MediaReady = '1';
      const thumb = article.querySelector(':scope > .v50-media-thumb');
      const meta = article.querySelector(':scope > div');
      if (!thumb || !meta) return article;
      delete thumb.dataset.v50UseMedia;
      thumb.dataset.v67MediaMenuToggle = '1';
      thumb.title = 'Pilih penggunaan gambar';
      meta.querySelectorAll('[data-v54-use-decoration],[data-v50-set-cover],[data-v65-use-photo]').forEach((button) => { button.hidden = true; });
      const use = document.createElement('button');
      use.type = 'button';
      use.className = 'v67-media-use';
      use.dataset.v67MediaMenuToggle = '1';
      use.textContent = 'Gunakan';
      const menu = document.createElement('div');
      menu.className = 'v67-media-menu';
      menu.dataset.v67MediaMenu = '1';
      menu.hidden = true;
      menu.innerHTML = '<button type="button" data-v67-media-use="background">Latar section</button><button type="button" data-v67-media-use="cover">Cover utama</button><button type="button" data-v67-media-use="photo">Isi frame foto</button><button type="button" data-v67-media-use="decoration">Ornamen bebas</button>';
      meta.append(use, menu);
      return article;
    };
    const createMediaItem = (asset) => {
      if (!mediaLibrary || !asset?.url) return null;
      const url = String(asset.url);
      const existing = [...mediaLibrary.querySelectorAll('[data-v50-media-item]')].find((item) => String(item.dataset.mediaUrl || '') === url);
      if (existing) {
        enhanceMediaItem(existing);
        mediaLibrary.prepend(existing);
        return existing;
      }
      mediaLibrary.querySelector('[data-v50-media-empty]')?.remove();
      const article = document.createElement('article');
      article.className = 'v50-media-item';
      article.draggable = true;
      article.dataset.v50MediaItem = '1';
      article.dataset.mediaUrl = String(asset.url);
      article.dataset.mediaName = String(asset.name || 'Gambar');
      const thumb = document.createElement('button');
      thumb.type = 'button';
      thumb.className = 'v50-media-thumb';
      thumb.dataset.v50UseMedia = '1';
      thumb.title = 'Gunakan sebagai background block';
      const image = document.createElement('img');
      image.src = String(asset.url);
      image.alt = String(asset.name || 'Gambar');
      image.loading = 'lazy';
      thumb.appendChild(image);
      const meta = document.createElement('div');
      const name = document.createElement('strong');
      name.textContent = String(asset.name || 'Gambar');
      name.title = name.textContent;
      const cover = document.createElement('button');
      cover.type = 'button';
      cover.dataset.v50SetCover = '1';
      cover.textContent = 'Cover';
      const ornament = document.createElement('button');
      ornament.type = 'button';
      ornament.dataset.v54UseDecoration = '1';
      ornament.textContent = 'Tempel';
      meta.append(name, ornament, cover);
      article.append(thumb, meta);
      mediaLibrary.prepend(article);
      return enhanceMediaItem(article);
    };
    mediaLibrary?.querySelectorAll('[data-v50-media-item]').forEach(enhanceMediaItem);
    const uploadedImageCache = new Map();
    const uploadBuilderAsset = async (file, assetKind = 'image') => {
      if (!file || !initial.mediaUploadUrl) throw new Error('Endpoint upload belum tersedia.');
      const body = new FormData();
      body.append(initial.mode === 'template' ? 'template_id' : 'wedding_id', String(initial.mode === 'template' ? initial.templateId : initial.weddingId));
      body.append('csrf_token', String(initial.csrfToken));
      body.append('asset_kind', assetKind);
      body.append('media_file', file, file.name);
      const response = await fetch(initial.mediaUploadUrl, { method: 'POST', headers: { 'X-CSRF-Token': initial.csrfToken }, credentials: 'same-origin', body });
      const result = await response.json().catch(() => ({}));
      if (!response.ok || !result.ok || !result.asset) throw new Error(result.message || 'Upload gagal.');
      return result.asset;
    };
    const builderImageFiles = (fileList) => [...(fileList || [])].filter((file) => /^image\/(jpeg|png|webp)$/i.test(file.type || ''));
    const hasBuilderImageDrop = (event) => {
      const items = [...(event.dataTransfer?.items || [])];
      if (items.some((item) => item.kind === 'file' && /^image\/(jpeg|png|webp)$/i.test(item.type || ''))) return true;
      return builderImageFiles(event.dataTransfer?.files || []).length > 0;
    };
    const uploadMediaFiles = async (fileList) => {
      const files = builderImageFiles(fileList).slice(0, 10);
      if (!files.length || !initial.mediaUploadUrl) {
        if (mediaUploadStatus) mediaUploadStatus.textContent = 'Pilih file JPG, PNG, atau WebP.';
        return [];
      }
      setSidebarPanel('media');
      if (mediaFileInput) mediaFileInput.disabled = true;
      let uploaded = 0;
      let reused = 0;
      const uploadedAssets = [];
      const errors = [];
      for (const [index, file] of files.entries()) {
        if (mediaUploadStatus) mediaUploadStatus.textContent = `Menyiapkan ${index + 1} dari ${files.length} gambar...`;
        const fingerprint = `${file.name}:${file.size}:${file.lastModified}`;
        try {
          let asset = uploadedImageCache.get(fingerprint);
          if (asset) reused += 1;
          else {
            asset = await uploadBuilderAsset(file, 'image');
            uploadedImageCache.set(fingerprint, asset);
            uploaded += 1;
          }
          createMediaItem(asset);
          uploadedAssets.push(asset);
        } catch (error) {
          errors.push(error.message || 'Upload gagal.');
        }
      }
      if (mediaFileInput) {
        mediaFileInput.disabled = false;
        mediaFileInput.value = '';
      }
      if (mediaUploadStatus) {
        const ready = uploadedAssets.length;
        mediaUploadStatus.textContent = errors.length
          ? `${ready} gambar siap. ${errors[0]}`
          : reused > 0
            ? `${ready} gambar siap, file yang sama dipakai ulang tanpa upload baru.`
            : `${ready} gambar tersimpan dan bisa dipakai di mana saja.`;
      }
      return uploadedAssets;
    };
    const handleCanvasImageDropFiles = async (fileList, targetUid = '', event = null) => {
      const files = builderImageFiles(fileList).slice(0, 10);
      if (!files.length) return false;
      const droppedUid = String(targetUid || '') || (event ? canvasTargetUid(event.clientX, event.clientY) : '');
      if (droppedUid) selectedUid = droppedUid;
      showCanvasDrop('media', 'Mengupload gambar', 'Gambar akan dipasang ke komponen tujuan');
      try {
        const assets = await uploadMediaFiles(files);
        const asset = assets.find((item) => item?.url);
        clearLibraryDrag();
        if (!asset?.url) return false;
        applyMediaToSelected(asset.url, false);
        if (mediaUploadStatus) mediaUploadStatus.textContent = 'Gambar terpasang di komponen terpilih.';
        return true;
      } catch (error) {
        clearLibraryDrag();
        if (mediaUploadStatus) mediaUploadStatus.textContent = error.message || 'Upload gambar gagal.';
        return false;
      }
    };

    const previewSelectedAnimation = () => {
      const block = selectedBlock();
      if (!block || !frame?.contentWindow) return;
      frame.contentWindow.postMessage({ type: 'adana-v50-preview-animation', uid: block.uid, animation: block.style?.animation || 'fade-up' }, window.location.origin);
    };
    const coverBlock = () => state.blocks.find((block) => block.type === 'cover') || null;
    const renderSpecialPanels = (block = selectedBlock()) => {
      const frameConfig = window.AdanaFrameRuntime?.normalize(block?.style?.frame || {}) || {};
      frameInputs.forEach((input) => { input.value = frameConfig[input.dataset.v57FrameField] ?? input.value; });
      frameLibrary?.querySelectorAll('[data-v57-frame-preset]').forEach((button) => button.classList.toggle('is-active', button.dataset.v57FramePreset === frameConfig.preset));
      root.querySelectorAll('[data-v57-custom-frame-url]').forEach((button) => button.classList.toggle('is-active', frameConfig.preset === 'custom' && button.dataset.v57CustomFrameUrl === frameConfig.assetUrl));
      const cover = coverBlock();
      const openingConfig = window.AdanaOpeningRuntime?.normalize(cover?.style?.opening || {}) || {};
      openingInputs.forEach((input) => { input.value = openingConfig[input.dataset.v57OpeningField] ?? input.value; });
      openingLibrary?.querySelectorAll('[data-v57-opening-preset]').forEach((button) => button.classList.toggle('is-active', button.dataset.v57OpeningPreset === openingConfig.preset));
      root.querySelectorAll('[data-v57-custom-opening-url]').forEach((button) => button.classList.toggle('is-active', openingConfig.preset === 'custom' && button.dataset.v57CustomOpeningUrl === openingConfig.assetUrl));
    };
    const applyFrame = (patch) => {
      const block = selectedBlock();
      if (!block) return;
      pushHistory();
      block.style ||= {};
      block.style.frame = { ...(window.AdanaFrameRuntime?.normalize(block.style.frame || {}) || {}), ...patch };
      renderSpecialPanels(block);
      markDirty(false);
    };
    const applyOpening = (patch, preview = true) => {
      const cover = coverBlock();
      if (!cover) return;
      pushHistory();
      cover.style ||= {};
      cover.style.opening = { ...(window.AdanaOpeningRuntime?.normalize(cover.style.opening || {}) || {}), ...patch };
      selectedUid = cover.uid;
      renderAll();
      markDirty(false);
      if (preview) window.setTimeout(() => frame?.contentWindow?.postMessage({ type: 'adana-v57-preview-opening', uid: cover.uid, opening: cover.style.opening }, window.location.origin), 60);
    };
    // Applies a whole motion package at once: per-section motion and ornament
    // animation across every block, experience settings on the cover only
    // (non-cover blocks have loader/navigation forced off server-side).
    const applyMotionPreset = (button) => {
      const preset = button?.dataset;
      if (!preset || !Array.isArray(state.blocks) || !state.blocks.length) return;
      pushHistory();
      const decorationAnimation = String(preset.presetDecoration || 'none');
      state.blocks.forEach((block) => {
        block.style ||= {};
        block.style.cinematicMotion = String(preset.presetMotion || 'section-motion-002');
        block.style.cinematicParallax = Number(preset.presetParallax || 0);
        if (Array.isArray(block.style.decorations)) {
          block.style.decorations.forEach((decoration) => { decoration.animation = decorationAnimation; });
        }
      });
      const cover = coverBlock();
      if (cover) {
        cover.style.ambientEffect = String(preset.presetAmbient || 'none');
        cover.style.loaderStyle = String(preset.presetLoader || 'none');
        cover.style.navigationStyle = String(preset.presetNavigation || 'none');
        cover.style.musicStyle = String(preset.presetMusic || 'disc');
      }
      renderAll();
      markDirty(false);
    };
    root.addEventListener('click', (event) => {
      const button = event.target.closest('[data-v69-motion-preset]');
      if (button) applyMotionPreset(button);
    });

    const slideTransitionFamilies = [
      ['rumah-gadang', 'Rumah Gadang'], ['awan', 'Awan'],
      ['batik-kawung', 'Batik Kawung'], ['batik-parang', 'Batik Parang'],
      ['gunungan', 'Gunungan'], ['tirai', 'Tirai'], ['gelombang', 'Gelombang'],
      ['kelopak', 'Kelopak'], ['geometris', 'Geometris'], ['cahaya', 'Cahaya'],
    ];
    const slideTransitionDirections = ['center', 'left', 'right', 'left', 'right', 'up', 'down', 'in', 'out', 'center'];
    const slideTransitionDurations = [.98, .78, 1.24, 1.02, 1.02, 1.08, 1.08, 1.12, 1.12, 1.42];
    const slideTransitionForCard = (card) => {
      if (!card || card.dataset.v70Transition === 'none') {
        return {
          id: 'none', family: 'none', familyLabel: 'Tanpa transisi',
          categoryLabel: '', variant: 0, direction: 'center', duration: .98, name: 'Tanpa transisi',
        };
      }
      const number = Math.max(1, Math.min(100, Number(card.dataset.transitionNumber) || 1));
      const familyIndex = Math.floor((number - 1) / 10);
      const variant = ((number - 1) % 10) + 1;
      const family = slideTransitionFamilies[familyIndex] || slideTransitionFamilies[0];
      return {
        id: String(card.dataset.v70Transition || ('slide-transition-' + String(number).padStart(3, '0'))),
        family: String(card.dataset.transitionFamily || family[0]),
        familyLabel: String(card.dataset.transitionFamilyLabel || family[1]),
        categoryLabel: String(card.dataset.transitionCategory || ''),
        variant: Number(card.dataset.transitionVariant || variant),
        direction: String(card.dataset.transitionDirection || slideTransitionDirections[variant - 1]),
        duration: Number(card.dataset.transitionDuration || (Math.round((slideTransitionDurations[variant - 1] + ((familyIndex % 3) * .04)) * 100) / 100)),
        name: String(card.dataset.transitionName || family[1]),
      };
    };
    const currentSlideTransition = (block = selectedBlock()) => {
      const id = String(block?.style?.slideTransition || 'none');
      if (id === 'none') return slideTransitionForCard(null);
      const number = Number(id.match(/(\d{3})$/)?.[1] || 0);
      const card = slideTransitionCards.find((item) => Number(item.dataset.transitionNumber) === number);
      return card ? slideTransitionForCard(card) : slideTransitionForCard(null);
    };
    const renderSlideTransitionInspector = (block = selectedBlock()) => {
      const current = currentSlideTransition(block);
      slideTransitionCards.forEach((card) => {
        const transition = slideTransitionForCard(card);
        const active = transition.id === current.id;
        card.classList.toggle('is-active', active);
        card.setAttribute('aria-pressed', String(active));
      });
      if (slideTransitionSelected) slideTransitionSelected.textContent = current.name;
    };
    const previewSlideTransition = (transition = currentSlideTransition()) => {
      const block = selectedBlock();
      if (!block || transition.id === 'none') return;
      frame?.contentWindow?.postMessage({
        type: 'adana-v70-preview-transition',
        uid: block.uid,
        transition,
      }, window.location.origin);
    };
    const filterSlideTransitions = () => {
      const query = String(slideTransitionSearch?.value || '').trim().toLowerCase();
      const category = String(slideTransitionCategory?.value || '').trim().toLowerCase();
      slideTransitionCards.forEach((card) => {
        const transition = slideTransitionForCard(card);
        const text = (transition.name + ' ' + transition.familyLabel).toLowerCase();
        const matchesQuery = !query || text.includes(query);
        const matchesCategory = !category || transition.categoryLabel.toLowerCase() === category;
        card.hidden = !matchesQuery || !matchesCategory;
      });
    };
    root.addEventListener('click', (event) => {
      const transitionCard = event.target.closest('[data-v70-transition-card],[data-v70-transition="none"]');
      if (transitionCard) {
        const block = selectedBlock();
        if (!block) return;
        const transition = slideTransitionForCard(transitionCard);
        pushHistory();
        block.style ||= {};
        Object.assign(block.style, {
          slideTransition: transition.id,
          slideTransitionFamily: transition.family,
          slideTransitionVariant: transition.variant,
          slideTransitionDirection: transition.direction,
          slideTransitionDuration: transition.duration,
        });
        renderSlideTransitionInspector(block);
        markDirty(false);
        window.setTimeout(() => previewSlideTransition(transition), 40);
        return;
      }
      if (event.target.closest('[data-v70-preview-transition]')) previewSlideTransition();
    });
    slideTransitionSearch?.addEventListener('input', filterSlideTransitions);
    slideTransitionCategory?.addEventListener('change', filterSlideTransitions);

    const createUploadedOrnamentCard = (asset) => {
      if (!decorationLibrary || !asset?.url) return null;
      const button = document.createElement('button');
      button.type = 'button';
      button.draggable = true;
      button.className = 'v54-decoration-card';
      button.dataset.v54AddDecoration = '1';
      button.dataset.decorationUrl = String(asset.url);
      button.dataset.decorationName = String(asset.name || 'Ornamen upload');
      button.dataset.decorationCategory = 'upload';
      button.dataset.decorationSearch = `${String(asset.name || '').toLowerCase()} upload`;
      button.dataset.decorationX = '50';
      button.dataset.decorationY = '50';
      button.dataset.decorationWidth = '42';
      button.dataset.decorationOpacity = '1';
      button.dataset.decorationRotation = '0';
      button.dataset.decorationAnimation = 'none';
      button.dataset.decorationEffect = 'none';
      button.dataset.decorationZIndex = '2';
      const preview = document.createElement('span');
      const image = document.createElement('img');
      image.src = String(asset.url);
      image.alt = '';
      preview.appendChild(image);
      const name = document.createElement('strong');
      name.textContent = String(asset.name || 'Ornamen upload');
      const category = document.createElement('small');
      category.textContent = 'Upload Anda';
      button.append(preview, name, category);
      decorationLibrary.prepend(button);
      return button;
    };    const selectedDecoration = () => {
      const block = selectedBlock();
      const items = Array.isArray(block?.style?.decorations) ? block.style.decorations : [];
      return items.find((item) => String(item.id) === String(selectedDecorationId)) || null;
    };
    const decorationPresetFromButton = (button) => ({
      url: String(button?.dataset.decorationUrl || ''),
      name: String(button?.dataset.decorationName || 'Ornamen'),
      defaults: {
        x: Number(button?.dataset.decorationX || 50),
        y: Number(button?.dataset.decorationY || 50),
        width: Number(button?.dataset.decorationWidth || 42),
        opacity: Number(button?.dataset.decorationOpacity || 1),
        rotation: Number(button?.dataset.decorationRotation || 0),
        flipX: button?.dataset.decorationFlipX === '1',
        flipY: button?.dataset.decorationFlipY === '1',
        animation: String(button?.dataset.decorationAnimation || 'none'),
        effect: String(button?.dataset.decorationEffect || 'none'),
        zIndex: Number(button?.dataset.decorationZIndex || 2),
      },
    });
    const clearPendingDecoration = (sync = true) => {
      pendingDecoration = null;
      stage?.classList.remove('is-decoration-placing');
      decorationLibrary?.querySelectorAll('[data-v54-add-decoration]').forEach((button) => button.classList.remove('is-placement-active'));
      if (decorationPlacementStatus) decorationPlacementStatus.hidden = true;
      if (sync) postState();
    };
    const setPendingDecoration = (preset, sourceButton = null) => {
      if (!preset || !/^https?:\/\//i.test(String(preset.url || ''))) return;
      pendingDecoration = deepClone(preset);
      stage?.classList.add('is-decoration-placing');
      decorationLibrary?.querySelectorAll('[data-v54-add-decoration]').forEach((button) => button.classList.toggle('is-placement-active', button === sourceButton));
      if (decorationPlacementStatus) decorationPlacementStatus.hidden = false;
      if (decorationPlacementPreview) decorationPlacementPreview.src = pendingDecoration.url;
      if (decorationPlacementName) decorationPlacementName.textContent = pendingDecoration.name;
      postState();
    };    const addDecoration = (url, name = 'Ornamen', defaults = {}) => {
      const block = selectedBlock();
      if (!block || !/^https?:\/\//i.test(String(url || ''))) return;
      block.style ||= {};
      block.style.decorations = Array.isArray(block.style.decorations) ? block.style.decorations : [];
      if (block.style.decorations.length >= 24) {
        window.alert('Maksimal 24 ornamen pada satu section.');
        return;
      }
      pushHistory();
      const id = newUid().replace(/^block-/, 'decor-');
      const item = {
        id,
        name: String(name || 'Ornamen').slice(0, 120),
        src: String(url),
        x: Number(defaults.x ?? 50),
        y: Number(defaults.y ?? 50),
        width: Number(defaults.width ?? 42),
        opacity: Number(defaults.opacity ?? 1),
        rotation: Number(defaults.rotation ?? 0),
        flipX: Boolean(defaults.flipX),
        flipY: Boolean(defaults.flipY),
        animation: String(defaults.animation || 'none'),
        duration: Number(defaults.duration ?? 6),
        zIndex: Number(defaults.zIndex ?? 2),
        effect: String(defaults.effect || 'none'),
        blendMode: String(defaults.blendMode || 'normal'),
        blur: Number(defaults.blur ?? 0),
        brightness: Number(defaults.brightness ?? 1),
        saturation: Number(defaults.saturation ?? 1),
        hue: Number(defaults.hue ?? 0),
        shadow: Number(defaults.shadow ?? 0),
      };
      block.style.decorations.push(item);
      selectedDecorationId = id;
      selectedElementField = '';
      clearPendingDecoration(false);
      renderAll();
      setTab('decoration');
      markDirty(false);
    };

    const renderLayers = () => {
      if (!layers) return;
      layers.innerHTML = '';
      state.blocks.forEach((block) => {
        const def = definitionFor(block.type) || { label: block.type, icon: '?' };
        const chip = document.createElement('button');
        chip.type = 'button';
        chip.className = `v44-layer${block.uid === selectedUid ? ' is-selected' : ''}${block.visible ? '' : ' is-hidden'}`;
        chip.draggable = true;
        chip.dataset.uid = block.uid;
        const icon = document.createElement('span');
        icon.textContent = def.icon || '?';
        const label = document.createElement('em');
        label.textContent = block.content?.title || def.label;
        chip.append(icon, label);
        layers.appendChild(chip);
      });
    };

    const setTab = (name) => {
      root.querySelectorAll('[data-v44-tab]').forEach((button) => button.classList.toggle('is-active', button.dataset.v44Tab === name));
      root.querySelectorAll('[data-v44-panel]').forEach((panel) => panel.classList.toggle('is-active', panel.dataset.v44Panel === name));
    };


    const defaultElementLayout = (field, defaults = elementSelectionDefaults) => ({
      x: Number(defaults?.x) || 0,
      y: Number(defaults?.y) || 0,
      width: Math.max(10, Math.min(140, Number(defaults?.width) || (field === 'button_label' ? 42 : field === 'body' ? 82 : field === 'date' ? 52 : field === 'guest' ? 76 : 88))),
      fontSize: Math.max(0, Math.min(180, Number(defaults?.fontSize) || 0)),
      rotation: Number(defaults?.rotation) || 0,
      opacity: Math.max(.1, Math.min(1, Number(defaults?.opacity) || 1)),
      zIndex: Number(defaults?.zIndex) >= 8 ? 8 : 5,
      fontFamily: String(defaults?.fontFamily || 'inherit'),
      alignment: String(defaults?.alignment || 'inherit'),
    });
    const selectedElementLayout = (create = false, defaults = elementSelectionDefaults) => {
      const block = selectedBlock();
      if (!block || !selectedElementField) return null;
      block.style ||= {};
      block.style.elements = block.style.elements && typeof block.style.elements === 'object' && !Array.isArray(block.style.elements) ? block.style.elements : {};
      if (!block.style.elements[selectedElementField] && create) block.style.elements[selectedElementField] = defaultElementLayout(selectedElementField, defaults);
      return block.style.elements[selectedElementField] || defaultElementLayout(selectedElementField, defaults);
    };
    const deleteSelectedElement = () => {
      const block = selectedBlock();
      const field = selectedElementField;
      if (!block || !field) return;
      pushHistory();
      block.content ||= {};
      block.content[field] = '';
      if (block.style?.elements) delete block.style.elements[field];
      selectedElementField = '';
      elementSelectionDefaults = {};
      setSelectionKind('block');
      renderAll();
      markDirty(false);
    };
    const renderElementInspector = (block = selectedBlock()) => {
      const def = block ? definitionFor(block.type) : null;
      const available = Boolean(block && selectedElementField && ((def?.fields || []).includes(selectedElementField) || (block.type === 'cover' && ['headline', 'date', 'guest'].includes(selectedElementField))));
      if (elementEmpty) elementEmpty.hidden = available;
      if (elementEditor) elementEditor.hidden = !available;
      if (!available) return;
      const labels = { title: 'Judul', subtitle: 'Subjudul', body: 'Isi', button_label: 'Tombol', headline: 'Nama utama', date: 'Tanggal', guest: 'Nama tamu' };
      if (elementName) elementName.textContent = labels[selectedElementField] || selectedElementField;
      const layout = selectedElementLayout(false);
      elementInputs.forEach((input) => {
        const field = input.dataset.v56ElementField;
        const value = layout?.[field] ?? '';
        input.value = ['x', 'y', 'width', 'fontSize', 'rotation'].includes(field) && Number.isFinite(Number(value)) ? String(Math.round(Number(value))) : value;
        if (field === 'fontFamily') input.style.fontFamily = window.AdanaElementRuntime?.fonts?.[input.value] || '';
      });
      elementOutputs.forEach((output) => {
        const field = output.dataset.v56OutputFor || '';
        const value = layout?.[field] ?? '';
        const numeric = Number(value);
        output.textContent = `${Number.isFinite(numeric) ? Math.round(numeric) : value}${output.dataset.suffix || ''}`;
      });
    };

    const renderDecorationInspector = (block = selectedBlock()) => {
      const items = Array.isArray(block?.style?.decorations) ? block.style.decorations : [];
      if (items.length && !items.some((item) => String(item.id) === String(selectedDecorationId))) selectedDecorationId = String(items[0].id || '');
      const selected = selectedDecoration();
      if (decorationEmpty) decorationEmpty.hidden = items.length > 0;
      if (decorationEditor) decorationEditor.hidden = !selected;
      if (decorationList) {
        decorationList.innerHTML = '';
        items.forEach((item, index) => {
          const button = document.createElement('button');
          button.type = 'button';
          button.dataset.v54SelectDecoration = String(item.id || '');
          button.className = String(item.id) === String(selectedDecorationId) ? 'is-active' : '';
          const image = document.createElement('img');
          image.src = String(item.src || '');
          image.alt = '';
          const label = document.createElement('span');
          label.textContent = String(item.name || `Ornamen ${index + 1}`);
          button.append(image, label);
          decorationList.appendChild(button);
        });
      }
      if (!selected) return;
      if (decorationPreview) decorationPreview.src = String(selected.src || '');
      if (decorationName) decorationName.textContent = String(selected.name || 'Ornamen');
      decorationInputs.forEach((input) => {
        const field = input.dataset.v54DecorationField;
        const value = selected[field] ?? '';
        if (input.type === 'number' && Number.isFinite(Number(value))) {
          const step = Number(input.step || 1);
          input.value = String(step < 1 ? Math.round(Number(value) * 100) / 100 : Math.round(Number(value)));
        } else input.value = value;
      });
      decorationOutputs.forEach((output) => {
        const field = output.dataset.v54OutputFor || '';
        const value = selected[field] ?? '';
        const suffix = output.dataset.suffix || '';
        const numeric = Number(value);
        output.textContent = `${Number.isFinite(numeric) ? Math.round(numeric * 100) / 100 : value}${suffix}`;
      });
    };

    const renderInspector = () => {
      const block = selectedBlock();
      if (!block) {
        if (inspectorEmpty) inspectorEmpty.hidden = false;
        if (inspectorBody) inspectorBody.hidden = true;
        if (selectedLabel) selectedLabel.textContent = 'Pilih block pada canvas';
        renderDecorationInspector(null);
        renderElementInspector(null);
        renderSpecialPanels(null);
        root.classList.remove('is-cover-selected');
        if (coverPanel) coverPanel.hidden = true;
        return;
      }
      const def = definitionFor(block.type) || { label: block.type, fields: ['title'], locked: false };
      const coverSelected = block.type === 'cover';
      root.classList.toggle('is-cover-selected', coverSelected);
      if (coverPanel) coverPanel.hidden = !coverSelected;
      coverModeButtons.forEach((button) => button.classList.toggle('is-active', coverSelected && button.dataset.v64CoverMode === (block.style?.coverMediaMode || 'full')));
      if (inspectorEmpty) inspectorEmpty.hidden = true;
      if (inspectorBody) inspectorBody.hidden = false;
      if (selectedLabel) selectedLabel.textContent = def.label;
      if (visibleInput) {
        visibleInput.checked = Boolean(block.visible);
        visibleInput.disabled = Boolean(def.locked);
      }
      if (deleteButton) deleteButton.disabled = Boolean(def.locked);
      if (duplicateButton) duplicateButton.disabled = Boolean(def.locked);
      const selectedIndex = state.blocks.findIndex((item) => String(item.uid) === String(block.uid));
      const minimumIndex = state.blocks[0]?.type === 'cover' ? 1 : 0;
      if (moveUpButton) moveUpButton.disabled = Boolean(def.locked) || selectedIndex <= minimumIndex;
      if (moveDownButton) moveDownButton.disabled = Boolean(def.locked) || selectedIndex < 0 || selectedIndex >= state.blocks.length - 1;
      contentInputs.forEach((input) => {
        const field = input.dataset.v44ContentField;
        input.value = block.content?.[field] ?? '';
        const wrapper = root.querySelector(`[data-v44-field-wrap="${CSS.escape(field)}"]`);
        if (wrapper) wrapper.hidden = !def.fields?.includes(field);
      });
      if (storyHelp) storyHelp.hidden = block.type !== 'story';
      styleInputs.forEach((input) => {
        const field = input.dataset.v44StyleField;
        const value = block.style?.[field];
        if (input.type === 'color') {
          const fallback = field === 'backgroundColor' ? '#fffaf3' : field === 'textColor' ? '#2f251d' : '#b68b2d';
          input.value = normalizeColor(value, fallback);
        } else input.value = value ?? '';
      });
      if (overlayOutput) overlayOutput.textContent = Number(block.style?.overlay ?? .35).toFixed(2);
      typographyOutputs.forEach((output) => {
        const field = output.dataset.v452OutputFor || '';
        const value = block.style?.[field] ?? '';
        const suffix = output.dataset.suffix || '';
        const numeric = Number(value);
        output.textContent = Number.isFinite(numeric) ? `${Math.round(numeric * 100) / 100}${suffix}` : `${value}${suffix}`;
      });
      animationButtons.forEach((button) => button.classList.toggle('is-active', button.dataset.v50Animation === (block.style?.animation || 'fade-up')));
      renderSlideTransitionInspector(block);
      if (backgroundPreview) {
        const imageUrl = String(block.style?.backgroundImage || '');
        backgroundPreview.classList.toggle('has-image', /^https?:\/\//i.test(imageUrl));
        backgroundPreview.style.backgroundImage = /^https?:\/\//i.test(imageUrl) ? `url("${imageUrl.replace(/["'()]/g, '')}")` : '';
        const label = backgroundPreview.querySelector('span');
        if (label) label.textContent = imageUrl ? 'Background aktif' : 'Tanpa gambar';
      }
      if (canvasSelection) canvasSelection.textContent = def.label;
      renderDecorationInspector(block);
      renderElementInspector(block);
      renderSpecialPanels(block);
    };

    const renderBasic = () => {
      basicInputs.forEach((input) => {
        const key = input.dataset.v44Basic;
        input.value = state.basic?.[key] ?? '';
      });
    };

    const renderAll = () => {
      renderLayers();
      renderInspector();
      renderBasic();
      postState();
      updateHistoryButtons();
    };

    const saveNow = () => {
      clearTimeout(saveTimer);
      if (saving) return savePromise;
      if (!dirty) return Promise.resolve(true);
      saving = true;
      setSaveState('saving', 'Menyimpan...');
      const reloadAfter = structureNeedsReload;
      const versionAtSave = changeVersion;
      savePromise = (async () => {
        try {
          const response = await fetch(initial.saveUrl, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': initial.csrfToken },
            credentials: 'same-origin',
            body: JSON.stringify(initial.mode === 'template'
              ? { template_id: initial.templateId, csrf_token: initial.csrfToken, blocks: state.blocks, basic: state.basic }
              : { wedding_id: initial.weddingId, csrf_token: initial.csrfToken, blocks: state.blocks, basic: state.basic }),
          });
          const result = await response.json().catch(() => ({}));
          if (!response.ok || !result.ok) throw new Error(result.message || 'Gagal menyimpan perubahan.');
          if (initial.mode === 'template' && result.slug) {
            state.basic.slug = result.slug;
            const statusBadge = root.querySelector('[data-template-workflow-status]');
            const publishButton = root.querySelector('[data-template-publish]');
            const published = result.status === 'active';
            if (statusBadge) { statusBadge.textContent = published ? 'Terbit' : 'Draft'; statusBadge.classList.toggle('is-active', published); }
            if (publishButton) publishButton.textContent = published ? 'Tarik dari Katalog' : 'Terbitkan';
          }
          const hasNewerChanges = changeVersion !== versionAtSave;
          if (!hasNewerChanges && Array.isArray(result.blocks)) state.blocks = result.blocks;
          dirty = hasNewerChanges;
          if (!hasNewerChanges) structureNeedsReload = false;
          setSaveState(hasNewerChanges ? 'dirty' : '', hasNewerChanges ? 'Ada perubahan baru...' : `Tersimpan ${result.saved_at || ''}`.trim());
          renderLayers();
          if (reloadAfter && !hasNewerChanges && frame) {
            const url = new URL(initial.previewUrl, window.location.href);
            url.searchParams.set('_v461', String(Date.now()));
            frame.src = url.toString();
          } else postState();
          if (hasNewerChanges) {
            clearTimeout(saveTimer);
            saveTimer = setTimeout(() => saveNow(), 450);
          }
          return true;
        } catch (error) {
          setSaveState('error', error.message || 'Gagal menyimpan');
          dirty = true;
          return false;
        } finally {
          saving = false;
        }
      })();
      return savePromise;
    };

    const smartInsertIndex = () => {
      const selectedIndex = state.blocks.findIndex((block) => String(block.uid) === String(selectedUid));
      if (selectedIndex >= 0) return selectedIndex + 1;
      const footerIndex = state.blocks.findIndex((block) => block.type === 'footer');
      return footerIndex >= 0 ? footerIndex : state.blocks.length;
    };

    const addBlock = (type, index = null) => {
      const def = definitionFor(type);
      if (!def) return;
      if (def.locked) {
        const existing = state.blocks.find((block) => block.type === type);
        if (existing) { selectedUid = existing.uid; renderAll(); return; }
      }
      pushHistory();
      const block = { uid: newUid(), type, visible: true, content: deepClone(def.content || {}), style: deepClone(def.style || {}) };
      const requestedIndex = Number.isInteger(index) ? index : smartInsertIndex();
      const minimumIndex = state.blocks[0]?.type === 'cover' ? 1 : 0;
      const safeIndex = Math.max(minimumIndex, Math.min(requestedIndex, state.blocks.length));
      state.blocks.splice(safeIndex, 0, block);
      selectedUid = block.uid;
      setSelectionKind('block');
      renderAll();
      layers?.querySelector(`[data-uid="${CSS.escape(String(block.uid))}"]`)?.scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'center' });
      markDirty(true);
    };


    const regionalPanel = root.querySelector('.nusantara-generator');
    if (regionalPanel) {
      const themes = JSON.parse(regionalPanel.querySelector('[data-nusantara-themes]').textContent);
      const provinceInput = regionalPanel.querySelector('[data-nusantara-province]');
      const colorInput = regionalPanel.querySelector('[data-nusantara-color]');
      const traditionInput = regionalPanel.querySelector('[data-nusantara-tradition]');
      const chosenTheme = () => themes.find((theme) => theme.id === provinceInput.value) || themes[0];
      const updateProvince = () => {
        const theme = chosenTheme();
        colorInput.value = theme.style.accentColor;
        regionalPanel.querySelector('[data-nusantara-traditions]').textContent = theme.scene?.label || theme.traditions;
        const picture = regionalPanel.querySelector('[data-nusantara-poster]');
        if (picture) { picture.src = theme.poster; picture.alt = theme.scene?.label || theme.province; }
      };
      provinceInput.addEventListener('change', updateProvince);
      const savedScene = state.blocks.find(block => block.type === 'cover')?.style?.regionalScene;
      const savedTheme = themes.find(theme => theme.style.regionalScene === savedScene);
      if (savedTheme) provinceInput.value = savedTheme.id;
      updateProvince();
      const applyRegional = (generate) => {
        const theme = chosenTheme();
        if (!theme) return;
        pushHistory();
        if (generate) {
          const types = ['cover', ...Array.from(regionalPanel.querySelectorAll('[data-nusantara-component]:checked'), (input) => input.value), 'footer'];
          state.blocks = types.flatMap((type) => {
            const existing = state.blocks.filter((block) => block.type === type);
            if (existing.length) return existing;
            const def = definitionFor(type);
            return def ? [{ uid: newUid(), type, visible: true, content: deepClone(def.content || {}), style: deepClone(def.style || {}) }] : [];
          });
        }
        const motion = regionalPanel.querySelector('[data-nusantara-motion]').value;
        state.blocks.forEach((block) => {
          block.style = { ...block.style, ...deepClone(theme.style), accentColor: colorInput.value, regionalMotion: motion };
          if (block.type === 'footer' && theme.ending) Object.assign(block.style, deepClone(theme.ending));
          if (block.type === 'cover') {
            Object.assign(block.style, deepClone(theme.cover));
            if (traditionInput.value.trim()) block.content.subtitle = traditionInput.value.trim();
            block.style.frame.color = colorInput.value;

          }
          if (motion !== 'cinematic') {
            block.style.cinematicParallax = 0;
            block.style.ambientEffect = 'none';
            block.style.decorations.forEach((decoration) => { decoration.animation = 'none'; });
          }
          if (motion === 'none') {
            block.style.animation = 'none';
            block.style.cinematicMotion = 'none';
            block.style.slideTransition = 'none';
            block.style.loaderStyle = 'none';
            block.style.borderAnimation = 'none';
            if (block.style.frame) block.style.frame.animation = 'none';
            if (block.style.opening) block.style.opening.preset = 'none';
            (block.style.mediaItems || []).forEach((item) => { item.animation = 'none'; });
            Object.values(block.style.elements || {}).forEach((element) => {
              if (element && typeof element === 'object') element.animation = 'none';
            });
          }
        });
        selectedUid = state.blocks[0]?.uid || '';
        selectedDecorationId = '';
        setSelectionKind('block');
        renderAll();
        markDirty(generate);
        regionalPanel.querySelector('[data-nusantara-status]').textContent =
          theme.province + (traditionInput.value.trim() ? ' · ' + traditionInput.value.trim() : '') +
          ': ' + state.blocks.length + ' komponen siap diedit. Perubahan masuk antrean simpan.';
      };
      regionalPanel.querySelectorAll('[data-nusantara-layer]').forEach(button => button.addEventListener('click', () => {
        const theme = chosenTheme();
        const layer = theme.layers?.find(item => item.id === 'regional-' + button.dataset.nusantaraLayer);
        const target = selectedBlock();
        if (!layer || !target) return;
        if ((target.style.decorations || []).length >= 24) {
          regionalPanel.querySelector('[data-nusantara-status]').textContent = 'Komponen ini sudah memiliki 24 ornamen. Hapus satu ornamen sebelum menambahkan lagi.';
          return;
        }
        pushHistory();
        target.style.regionalScene = theme.scene.id;
        target.style.regionalMotion ||= 'cinematic';
        target.style.decorations ||= [];
        target.style.decorations.push({ ...deepClone(layer), id: newUid(), width: 85, y: 78 });
        renderAll(); markDirty(false);
        regionalPanel.querySelector('[data-nusantara-status]').textContent = layer.name + ' ditambahkan ke komponen terpilih.';
      }));
      regionalPanel.querySelector('[data-nusantara-apply]').addEventListener('click', () => applyRegional(false));
      regionalPanel.querySelector('[data-nusantara-generate]').addEventListener('click', () => applyRegional(true));
    }

    const moveSelectedBy = (delta) => {
      const block = selectedBlock();
      const def = block ? definitionFor(block.type) : null;
      if (!block || def?.locked) return;
      const from = state.blocks.findIndex((item) => String(item.uid) === String(block.uid));
      const minimumIndex = state.blocks[0]?.type === 'cover' ? 1 : 0;
      const to = Math.max(minimumIndex, Math.min(state.blocks.length - 1, from + delta));
      if (from < 0 || to === from) return;
      pushHistory();
      const [moved] = state.blocks.splice(from, 1);
      state.blocks.splice(to, 0, moved);
      selectedUid = moved.uid;
      renderAll();
      layers?.querySelector(`[data-uid="${CSS.escape(String(moved.uid))}"]`)?.scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'center' });
      markDirty(false);
    };

    const moveUidRelativeTo = (uid, targetUid, placement = 'after') => {
      const from = state.blocks.findIndex((block) => String(block.uid) === String(uid));
      let targetIndex = state.blocks.findIndex((block) => String(block.uid) === String(targetUid));
      if (from < 0 || targetIndex < 0 || from === targetIndex) return;
      const moving = state.blocks[from];
      if (definitionFor(moving.type)?.locked) return;
      pushHistory();
      const [moved] = state.blocks.splice(from, 1);
      targetIndex = state.blocks.findIndex((block) => String(block.uid) === String(targetUid));
      if (placement === 'after') targetIndex += 1;
      const minimumIndex = state.blocks[0]?.type === 'cover' ? 1 : 0;
      targetIndex = Math.max(minimumIndex, Math.min(targetIndex, state.blocks.length));
      state.blocks.splice(targetIndex, 0, moved);
      selectedUid = moved.uid;
      renderAll();
      markDirty(false);
    };

    const removeSelected = () => {
      const block = selectedBlock();
      const def = block ? definitionFor(block.type) : null;
      if (!block || def?.locked) return;
      pushHistory();
      const index = state.blocks.findIndex((item) => item.uid === block.uid);
      state.blocks.splice(index, 1);
      selectedUid = state.blocks[Math.min(index, state.blocks.length - 1)]?.uid || state.blocks[0]?.uid || '';
      selectedDecorationId = '';
      selectedElementField = '';
      setSelectionKind('block');
      renderAll();
      markDirty(true);
    };

    const duplicateSelected = () => {
      const block = selectedBlock();
      if (!block || definitionFor(block.type)?.locked) return;
      pushHistory();
      const index = state.blocks.findIndex((item) => item.uid === block.uid);
      const copy = deepClone(block);
      copy.uid = newUid();
      copy.content.title = `${copy.content.title || definitionFor(copy.type)?.title || 'Block'} — Salinan`;
      state.blocks.splice(index + 1, 0, copy);
      selectedUid = copy.uid;
      selectedDecorationId = '';
      selectedElementField = '';
      setSelectionKind('block');
      renderAll();
      markDirty(true);
    };

    ornamentFileInput?.addEventListener('change', async () => {
      const file = ornamentFileInput.files?.[0];
      if (!file) return;
      ornamentFileInput.disabled = true;
      if (ornamentUploadStatus) ornamentUploadStatus.textContent = 'Mengupload ornamen...';
      try {
        const asset = await uploadBuilderAsset(file, 'image');
        createMediaItem(asset);
        const button = createUploadedOrnamentCard(asset);
        setPendingDecoration({ url: asset.url, name: asset.name || 'Ornamen upload', defaults: {} }, button);
        if (ornamentUploadStatus) ornamentUploadStatus.textContent = 'Tersimpan. Klik posisi pada canvas.';
      } catch (error) {
        if (ornamentUploadStatus) ornamentUploadStatus.textContent = error.message || 'Upload gagal.';
      } finally {
        ornamentFileInput.disabled = false;
        ornamentFileInput.value = '';
      }
    });
    frameFileInput?.addEventListener('change', async () => {
      const file = frameFileInput.files?.[0];
      if (!file) return;
      frameFileInput.disabled = true;
      if (frameUploadStatus) frameUploadStatus.textContent = 'Mengupload bingkai...';
      try {
        const asset = await uploadBuilderAsset(file, 'image');
        createMediaItem(asset);
        applyFrame({ preset: 'custom', assetUrl: asset.url, assetName: asset.name || 'Bingkai upload' });
        if (frameUploadStatus) frameUploadStatus.textContent = 'Bingkai terpasang dan tersimpan di Media.';
      } catch (error) {
        if (frameUploadStatus) frameUploadStatus.textContent = error.message || 'Upload gagal.';
      } finally {
        frameFileInput.disabled = false;
        frameFileInput.value = '';
      }
    });
    openingFileInput?.addEventListener('change', async () => {
      const file = openingFileInput.files?.[0];
      if (!file) return;
      const assetKind = /^(image\/gif|video\/(mp4|webm))$/i.test(file.type) ? 'video' : 'image';
      openingFileInput.disabled = true;
      if (openingUploadStatus) openingUploadStatus.textContent = 'Mengupload opening...';
      try {
        const asset = await uploadBuilderAsset(file, assetKind);
        if (asset.kind === 'image') createMediaItem(asset);
        applyOpening({ preset: 'custom', assetUrl: asset.url, assetName: asset.name || 'Opening upload', assetType: asset.kind === 'video' ? 'video' : 'image' });
        if (openingUploadStatus) openingUploadStatus.textContent = 'Opening terpasang pada Cover Pembuka.';
      } catch (error) {
        if (openingUploadStatus) openingUploadStatus.textContent = error.message || 'Upload gagal.';
      } finally {
        openingFileInput.disabled = false;
        openingFileInput.value = '';
      }
    });
    frameLibrary?.addEventListener('click', (event) => {
      const button = event.target.closest('[data-v57-frame-preset]');
      if (!button) return;
      applyFrame({ preset: button.dataset.v57FramePreset, assetUrl: '', assetName: '', color: button.dataset.frameColor || '#b68b2d' });
    });
    root.querySelector('[data-v57-frame-search]')?.addEventListener('input', (event) => {
      const query = event.target.value.trim().toLowerCase();
      frameLibrary?.querySelectorAll('[data-v57-frame-preset]').forEach((button) => button.classList.toggle('is-hidden-by-search', query && !String(button.dataset.frameSearchText || '').includes(query)));
    });
    root.querySelectorAll('[data-v57-custom-frame-url]').forEach((button) => button.addEventListener('click', () => applyFrame({ preset: 'custom', assetUrl: button.dataset.v57CustomFrameUrl, assetName: button.dataset.v57CustomFrameName || 'Bingkai custom' })));
    frameInputs.forEach((input) => input.addEventListener('input', () => {
      const numeric = ['width', 'inset', 'radius', 'opacity'].includes(input.dataset.v57FrameField);
      applyFrame({ [input.dataset.v57FrameField]: numeric ? Number(input.value) : input.value });
    }));
    root.querySelector('[data-v57-remove-frame]')?.addEventListener('click', () => applyFrame({ preset: 'none', assetUrl: '', assetName: '' }));
    openingLibrary?.addEventListener('click', (event) => {
      const button = event.target.closest('[data-v57-opening-preset]');
      if (!button) return;
      applyOpening({ preset: button.dataset.v57OpeningPreset, assetUrl: '', assetName: '', assetType: 'image', duration: Number(button.dataset.openingDuration || 1.6) });
    });
    root.querySelector('[data-v57-opening-search]')?.addEventListener('input', (event) => {
      const query = event.target.value.trim().toLowerCase();
      openingLibrary?.querySelectorAll('[data-v57-opening-preset]').forEach((button) => button.classList.toggle('is-hidden-by-search', query && !String(button.dataset.openingSearchText || '').includes(query)));
    });
    root.querySelectorAll('[data-v57-custom-opening-url]').forEach((button) => button.addEventListener('click', () => applyOpening({ preset: 'custom', assetUrl: button.dataset.v57CustomOpeningUrl, assetName: button.dataset.v57CustomOpeningName || 'Opening custom', assetType: button.dataset.v57CustomOpeningType === 'video' ? 'video' : 'image' })));
    openingInputs.forEach((input) => input.addEventListener('input', () => {
      const cover = coverBlock();
      if (!cover) return;
      pushHistory();
      cover.style ||= {};
      const current = window.AdanaOpeningRuntime?.normalize(cover.style.opening || {}) || {};
      const field = input.dataset.v57OpeningField;
      cover.style.opening = { ...current, [field]: ['duration', 'opacity'].includes(field) ? Number(input.value) : input.value };
      renderSpecialPanels();
      markDirty(false);
    }));
    root.querySelector('[data-v57-preview-opening]')?.addEventListener('click', () => {
      const cover = coverBlock();
      if (cover) frame?.contentWindow?.postMessage({ type: 'adana-v57-preview-opening', uid: cover.uid, opening: cover.style?.opening || {} }, window.location.origin);
    });
    root.querySelector('[data-v57-remove-opening]')?.addEventListener('click', () => applyOpening({ preset: 'none', assetUrl: '', assetName: '' }, false));
    root.querySelectorAll('[data-v50-sidebar-tab]').forEach((button) => button.addEventListener('click', () => setSidebarPanel(button.dataset.v50SidebarTab)));
    root.querySelector('[data-v50-open-media-panel]')?.addEventListener('click', () => setSidebarPanel('media'));
    root.querySelector('[data-v50-clear-background]')?.addEventListener('click', () => {
      const block = selectedBlock();
      if (!block) return;
      pushHistory();
      block.style ||= {};
      block.style.backgroundImage = '';
      if (block.type === 'cover') state.basic.cover_photo = '';
      renderAll();
      markDirty(false);
    });
    const setCoverUploadStatus = (message) => coverUploadStatuses.forEach((status) => { status.textContent = message; });
    const uploadCoverFile = async (input) => {
      const file = input?.files?.[0];
      if (!file || !/^image\/(jpeg|png|webp)$/i.test(file.type)) {
        setCoverUploadStatus('Gunakan JPG, PNG, atau WebP.');
        return;
      }
      coverFileInputs.forEach((item) => { item.disabled = true; });
      setCoverUploadStatus('Mengupload foto...');
      try {
        const asset = await uploadBuilderAsset(file, 'image');
        createMediaItem(asset);
        applyMediaToSelected(asset.url, true);
        if (initial.mode === 'template') state.basic.preview_image = asset.url;
        renderBasic();
        markDirty(false);
        setCoverUploadStatus('Foto cover terpasang.');
      } catch (error) {
        setCoverUploadStatus(error.message || 'Upload foto gagal.');
      } finally {
        coverFileInputs.forEach((item) => { item.disabled = false; item.value = ''; });
      }
    };
    coverFileInputs.forEach((input) => input.addEventListener('change', () => uploadCoverFile(input)));
    coverModeButtons.forEach((button) => button.addEventListener('click', () => {
      const cover = coverBlock();
      if (!cover) return;
      pushHistory();
      cover.style ||= {};
      cover.style.coverMediaMode = button.dataset.v64CoverMode || 'full';
      selectedUid = cover.uid;
      renderAll();
      markDirty(false);
    }));
    const applyCanvasZoom = () => {
      const value = Math.max(60, Math.min(110, Number(canvasZoomInput?.value) || 90));
      stage?.style.setProperty('--studio-canvas-zoom', String(value / 100));
      if (canvasZoomOutput) canvasZoomOutput.textContent = `${value}%`;
    };
    canvasZoomInput?.addEventListener('input', applyCanvasZoom);
    applyCanvasZoom();
    mediaFileInput?.addEventListener('change', () => uploadMediaFiles(mediaFileInput.files));
    mediaUploadDrop?.addEventListener('dragover', (event) => { event.preventDefault(); mediaUploadDrop.classList.add('is-dragging'); });
    mediaUploadDrop?.addEventListener('dragleave', () => mediaUploadDrop.classList.remove('is-dragging'));
    mediaUploadDrop?.addEventListener('drop', (event) => {
      event.preventDefault();
      mediaUploadDrop.classList.remove('is-dragging');
      uploadMediaFiles(event.dataTransfer.files);
    });
    ['dragenter', 'dragover'].forEach((type) => stage?.addEventListener(type, (event) => {
      if (!hasBuilderImageDrop(event)) return;
      event.preventDefault();
      if (event.dataTransfer) event.dataTransfer.dropEffect = 'copy';
      const targetUid = canvasTargetUid(event.clientX, event.clientY);
      showCanvasDrop('media', 'Pasang gambar', targetUid ? 'Lepas untuk mengganti gambar block tujuan' : 'Lepas di canvas atau pilih block dulu');
    }));
    stage?.addEventListener('drop', (event) => {
      if (!hasBuilderImageDrop(event)) return;
      event.preventDefault();
      event.stopPropagation();
      handleCanvasImageDropFiles(event.dataTransfer?.files || [], '', event);
    });

    root.querySelector('[data-v50-media-search]')?.addEventListener('input', (event) => {
      const query = event.target.value.trim().toLowerCase();
      mediaLibrary?.querySelectorAll('[data-v50-media-item]').forEach((item) => item.classList.toggle('is-hidden-by-search', query && !String(item.dataset.mediaName || '').toLowerCase().includes(query)));
    });
    mediaLibrary?.addEventListener('click', (event) => {
      const item = event.target.closest('[data-v50-media-item]');
      if (!item) return;
      const toggle = event.target.closest('[data-v67-media-menu-toggle]');
      if (toggle) {
        event.preventDefault();
        event.stopPropagation();
        const menu = item.querySelector('[data-v67-media-menu]');
        const willOpen = Boolean(menu?.hidden);
        closeMediaMenus(willOpen ? menu : null);
        return;
      }
      const action = event.target.closest('[data-v67-media-use]')?.dataset.v67MediaUse;
      if (action) {
        event.preventDefault();
        event.stopPropagation();
        const url = item.dataset.mediaUrl || '';
        const name = item.dataset.mediaName || 'Gambar';
        closeMediaMenus();
        if (action === 'background') applyMediaToSelected(url, false);
        if (action === 'cover') applyMediaToSelected(url, true);
        if (action === 'photo') root.dispatchEvent(new CustomEvent('adana:media-use-photo', { detail: { url, name } }));
        if (action === 'decoration') setPendingDecoration({ url, name, defaults: {} });
        return;
      }
      if (event.target.closest('[data-v54-use-decoration]')) setPendingDecoration({ url: item.dataset.mediaUrl, name: item.dataset.mediaName || 'Ornamen upload', defaults: {} });
      else if (event.target.closest('[data-v50-set-cover]')) applyMediaToSelected(item.dataset.mediaUrl, true);
      else if (event.target.closest('[data-v50-use-media]')) applyMediaToSelected(item.dataset.mediaUrl, false);
    });
    root.addEventListener('click', (event) => {
      if (!event.target.closest('[data-v50-media-item]')) closeMediaMenus();
    });
    decorationLibrary?.addEventListener('click', (event) => {
      const button = event.target.closest('[data-v54-add-decoration]');
      if (!button || Date.now() - lastDecorationDragAt < 250) return;
      setPendingDecoration(decorationPresetFromButton(button), button);
    });
    decorationLibrary?.addEventListener('dragstart', (event) => {
      const button = event.target.closest('[data-v54-add-decoration]');
      if (!button) return;
      decorationDragPreset = decorationPresetFromButton(button);
      paletteDragType = '';
      mediaDragUrl = '';
      lastDecorationDragAt = Date.now();
      event.dataTransfer.effectAllowed = 'copy';
      event.dataTransfer.setData('text/plain', `ornament:${decorationDragPreset.url}`);
      showCanvasDrop('decoration', 'Letakkan ornamen', decorationDragPreset.name);
    });
    decorationLibrary?.addEventListener('dragend', () => {
      lastDecorationDragAt = Date.now();
      clearLibraryDrag();
    });
    const filterDecorationLibrary = () => {
      const query = String(root.querySelector('[data-v55-decoration-search]')?.value || '').trim().toLowerCase();
      const category = String(root.querySelector('[data-v55-decoration-category]')?.value || '').trim().toLowerCase();
      decorationLibrary?.querySelectorAll('[data-v54-add-decoration]').forEach((button) => {
        const matchesQuery = !query || String(button.dataset.decorationSearch || '').includes(query);
        const matchesCategory = !category || String(button.dataset.decorationCategory || '') === category;
        button.classList.toggle('is-hidden-by-search', !matchesQuery || !matchesCategory);
      });
    };
    root.querySelector('[data-v55-decoration-search]')?.addEventListener('input', filterDecorationLibrary);
    root.querySelector('[data-v55-decoration-category]')?.addEventListener('change', filterDecorationLibrary);
    root.querySelector('[data-v55-cancel-placement]')?.addEventListener('click', () => clearPendingDecoration());
    decorationList?.addEventListener('click', (event) => {
      const button = event.target.closest('[data-v54-select-decoration]');
      if (!button) return;
      selectedDecorationId = button.dataset.v54SelectDecoration || '';
      selectedElementField = '';
      setSelectionKind('decoration');
      renderDecorationInspector();
      postState();
    });
    root.querySelectorAll('[data-v54-position]').forEach((button) => button.addEventListener('click', () => {
      const item = selectedDecoration();
      if (!item) return;
      const positions = { 'top-left': [12, 12], 'top-right': [88, 12], 'bottom-left': [12, 88], 'bottom-right': [88, 88], center: [50, 50] };
      const position = positions[button.dataset.v54Position] || positions.center;
      pushHistory();
      item.x = position[0];
      item.y = position[1];
      renderDecorationInspector();
      markDirty(false);
    }));
    root.querySelectorAll('[data-v54-flip]').forEach((button) => button.addEventListener('click', () => {
      const item = selectedDecoration();
      if (!item) return;
      pushHistory();
      const field = button.dataset.v54Flip === 'y' ? 'flipY' : 'flipX';
      item[field] = !item[field];
      markDirty(false);
    }));
    root.querySelector('[data-v54-duplicate]')?.addEventListener('click', () => {
      const block = selectedBlock();
      const item = selectedDecoration();
      if (!block || !item) return;
      pushHistory();
      const copy = deepClone(item);
      copy.id = newUid().replace(/^block-/, 'decor-');
      copy.name = `${copy.name || 'Ornamen'} - Salinan`;
      copy.x = Math.min(120, Number(copy.x || 50) + 5);
      copy.y = Math.min(120, Number(copy.y || 50) + 5);
      block.style.decorations.push(copy);
      selectedDecorationId = copy.id;
      renderAll();
      markDirty(false);
    });
    root.querySelector('[data-v54-delete]')?.addEventListener('click', () => {
      const block = selectedBlock();
      if (!block || !selectedDecorationId) return;
      pushHistory();
      block.style.decorations = (block.style.decorations || []).filter((item) => String(item.id) !== String(selectedDecorationId));
      selectedDecorationId = block.style.decorations[0]?.id || '';
      setSelectionKind(selectedDecorationId ? 'decoration' : 'block');
      renderAll();
      markDirty(false);
    });
    mediaLibrary?.addEventListener('dragstart', (event) => {
      const item = event.target.closest('[data-v50-media-item]');
      if (!item) return;
      mediaDragUrl = item.dataset.mediaUrl || '';
      paletteDragType = '';
      event.dataTransfer.effectAllowed = 'copy';
      event.dataTransfer.setData('text/plain', `media:${mediaDragUrl}`);
      showCanvasDrop('media', 'Pasang gambar', 'Lepas pada block tujuan');
    });
    mediaLibrary?.addEventListener('dragend', clearLibraryDrag);
    canvasDrop?.addEventListener('dragover', (event) => { event.preventDefault(); event.dataTransfer.dropEffect = 'copy'; });
    canvasDrop?.addEventListener('drop', (event) => {
      event.preventDefault();
      if (decorationDragPreset) {
        const preset = deepClone(decorationDragPreset);
        const placement = canvasDecorationPlacement(event.clientX, event.clientY);
        clearLibraryDrag();
        if (!placement?.uid) return;
        selectedUid = placement.uid;
        addDecoration(preset.url, preset.name, { ...(preset.defaults || {}), x: placement.x, y: placement.y });
        return;
      }
      const transferValue = String(event.dataTransfer?.getData('text/plain') || '');
      const droppedType = paletteDragType || (transferValue.startsWith('type:') ? transferValue.slice(5) : '');
      if (droppedType) {
        const index = canvasInsertIndex(event.clientY);
        clearLibraryDrag();
        addBlock(droppedType, index);
        revealSelectedInCanvas(20);
        window.setTimeout(() => saveNow(), 0);
        return;
      }
      if (mediaDragUrl) {
        const url = mediaDragUrl;
        const targetUid = canvasTargetUid(event.clientX, event.clientY);
        if (targetUid) selectedUid = targetUid;
        clearLibraryDrag();
        applyMediaToSelected(url, false);
      }
    });
    animationButtons.forEach((button) => button.addEventListener('click', () => {
      const block = selectedBlock();
      if (!block) return;
      pushHistory();
      block.style ||= {};
      block.style.animation = button.dataset.v50Animation || 'none';
      renderInspector();
      markDirty(false);
      window.setTimeout(previewSelectedAnimation, 30);
    }));
    root.querySelector('[data-v50-preview-animation]')?.addEventListener('click', previewSelectedAnimation);
    palette?.addEventListener('click', (event) => {
      const button = event.target.closest('[data-v44-add-type]');
      if (!button) return;
      addBlock(button.dataset.v44AddType);
      revealSelectedInCanvas(20);
      window.setTimeout(() => saveNow(), 0);
    });
    palette?.addEventListener('dragstart', (event) => {
      const button = event.target.closest('[data-v44-add-type]');
      if (!button) return;
      paletteDragType = button.dataset.v44AddType || '';
      layerDragUid = '';
      event.dataTransfer.effectAllowed = 'copy';
      event.dataTransfer.setData('text/plain', `type:${paletteDragType}`);
      showCanvasDrop('component', 'Tambah komponen', button.querySelector('strong')?.textContent || '');
    });
    palette?.addEventListener('dragend', clearLibraryDrag);

    layers?.addEventListener('click', (event) => {
      const chip = event.target.closest('[data-uid]');
      if (!chip) return;
      selectedUid = chip.dataset.uid;
      selectedDecorationId = '';
      selectedElementField = '';
      setSelectionKind('block');
      renderAll();
      revealSelectedInCanvas(20);
    });
    layers?.addEventListener('dragstart', (event) => {
      const chip = event.target.closest('[data-uid]');
      if (!chip) return;
      const draggedStateBlock = state.blocks.find((block) => String(block.uid) === String(chip.dataset.uid || ''));
      if (!draggedStateBlock || definitionFor(draggedStateBlock.type)?.locked) {
        event.preventDefault();
        return;
      }
      layerDragUid = chip.dataset.uid || '';
      paletteDragType = '';
      chip.classList.add('is-dragging');
      event.dataTransfer.effectAllowed = 'move';
      event.dataTransfer.setData('text/plain', `uid:${layerDragUid}`);
    });
    layers?.addEventListener('dragend', (event) => {
      event.target.closest('[data-uid]')?.classList.remove('is-dragging');
      layers.classList.remove('is-drop-target');
    });
    layers?.addEventListener('dragover', (event) => {
      event.preventDefault();
      layers.classList.add('is-drop-target');
    });
    layers?.addEventListener('dragleave', () => layers.classList.remove('is-drop-target'));
    layers?.addEventListener('drop', (event) => {
      event.preventDefault();
      layers.classList.remove('is-drop-target');
      const chips = [...layers.querySelectorAll('[data-uid]')];
      const target = event.target.closest('[data-uid]');
      let targetIndex = target ? chips.indexOf(target) : state.blocks.length;
      if (target) {
        const box = target.getBoundingClientRect();
        const multiRow = layers.scrollHeight > layers.clientHeight + 8;
        const afterTarget = multiRow
          ? event.clientY > box.top + box.height / 2
          : event.clientX > box.left + box.width / 2;
        if (afterTarget) targetIndex += 1;
      }
      if (mediaDragUrl) {
        if (target?.dataset.uid) selectedUid = target.dataset.uid;
        const url = mediaDragUrl;
        clearLibraryDrag();
        applyMediaToSelected(url, false);
      } else if (paletteDragType) {
        const type = paletteDragType;
        addBlock(type, targetIndex);
        revealSelectedInCanvas(20);
        window.setTimeout(() => saveNow(), 0);
      } else if (layerDragUid) {
        const from = state.blocks.findIndex((block) => block.uid === layerDragUid);
        if (from < 0) return;
        pushHistory();
        const [moved] = state.blocks.splice(from, 1);
        if (from < targetIndex) targetIndex -= 1;
        const minimumIndex = state.blocks[0]?.type === 'cover' ? 1 : 0;
        state.blocks.splice(Math.max(minimumIndex, targetIndex), 0, moved);
        selectedUid = moved.uid;
        renderAll();
        markDirty(false);
      }
      paletteDragType = '';
      mediaDragUrl = '';
      layerDragUid = '';
      stage?.classList.remove('is-library-dragging');
    });

    root.querySelector('[data-v44-component-search]')?.addEventListener('input', (event) => {
      const query = event.target.value.trim().toLowerCase();
      root.querySelectorAll('[data-search-text]').forEach((item) => item.classList.toggle('is-hidden-by-search', query && !item.dataset.searchText.includes(query)));
    });

    visibleInput?.addEventListener('change', () => {
      const block = selectedBlock();
      const def = block ? definitionFor(block.type) : null;
      if (!block || def?.locked) return;
      pushHistory();
      block.visible = visibleInput.checked;
      renderLayers();
      markDirty(false);
    });
    duplicateButton?.addEventListener('click', duplicateSelected);
    deleteButton?.addEventListener('click', removeSelected);
    moveUpButton?.addEventListener('click', () => moveSelectedBy(-1));
    moveDownButton?.addEventListener('click', () => moveSelectedBy(1));

    let inspectorHistoryField = '';
    root.addEventListener('focusin', (event) => {
      const input = event.target.closest('[data-v44-content-field],[data-v44-style-field],[data-v44-basic],[data-v54-decoration-field],[data-v56-element-field],[data-v57-frame-field],[data-v57-opening-field]');
      if (!input) return;
      const key = `${input.dataset.v44ContentField || input.dataset.v44StyleField || input.dataset.v44Basic || input.dataset.v54DecorationField || input.dataset.v56ElementField}:${selectedUid}:${selectedDecorationId}:${selectedElementField}`;
      if (key !== inspectorHistoryField) {
        pushHistory();
        inspectorHistoryField = key;
      }
    });
    root.addEventListener('focusout', (event) => {
      if (event.target.matches('[data-v44-content-field],[data-v44-style-field],[data-v44-basic],[data-v54-decoration-field],[data-v56-element-field],[data-v57-frame-field],[data-v57-opening-field]')) window.setTimeout(() => { inspectorHistoryField = ''; }, 0);
    });

    contentInputs.forEach((input) => input.addEventListener('input', () => {
      const block = selectedBlock();
      if (!block) return;
      block.content ||= {};
      block.content[input.dataset.v44ContentField] = input.value;
      if (input.dataset.v44ContentField === 'title') renderLayers();
      markDirty(false);
    }));
    styleInputs.forEach((input) => input.addEventListener('input', () => {
      const block = selectedBlock();
      if (!block) return;
      block.style ||= {};
      const field = input.dataset.v44StyleField;
      const numericStyleFields = ['paddingTop', 'paddingBottom', 'minHeight', 'titleMaxWidth', 'subtitleMaxWidth', 'bodyMaxWidth', 'titleSize', 'subtitleSize', 'bodySize', 'overlay', 'titleWeight', 'subtitleWeight', 'bodyWeight', 'titleLineHeight', 'subtitleLineHeight', 'bodyLineHeight', 'titleLetterSpacing', 'subtitleLetterSpacing', 'bodyLetterSpacing', 'borderWidth', 'borderRadius', 'borderInset', 'backgroundPositionX', 'backgroundPositionY', 'backgroundScale', 'cinematicDuration', 'cinematicDelay', 'cinematicParallax', 'loaderDuration'];
      block.style[field] = numericStyleFields.includes(field) ? Number(input.value) : input.value;
      if (field === 'overlay' && overlayOutput) overlayOutput.textContent = Number(input.value).toFixed(2);
      typographyOutputs.filter((output) => output.dataset.v452OutputFor === field).forEach((output) => {
        const suffix = output.dataset.suffix || '';
        const numeric = Number(input.value);
        output.textContent = `${Number.isFinite(numeric) ? Math.round(numeric * 100) / 100 : input.value}${suffix}`;
      });
      markDirty(false);
    }));
    elementInputs.forEach((input) => input.addEventListener('input', () => {
      const layout = selectedElementLayout(true);
      if (!layout) return;
      const field = input.dataset.v56ElementField;
      const numericFields = ['x', 'y', 'width', 'fontSize', 'rotation', 'opacity', 'zIndex'];
      layout[field] = numericFields.includes(field) ? Number(input.value) : input.value;
      if (field === 'fontFamily') input.style.fontFamily = window.AdanaElementRuntime?.fonts?.[input.value] || '';
      renderElementInspector();
      markDirty(false);
    }));
    root.querySelector('[data-v67-delete-element]')?.addEventListener('click', deleteSelectedElement);
    root.querySelector('[data-v56-reset-element]')?.addEventListener('click', () => {
      const block = selectedBlock();
      if (!block?.style?.elements || !selectedElementField) return;
      pushHistory();
      delete block.style.elements[selectedElementField];
      elementSelectionDefaults = {};
      renderElementInspector();
      markDirty(false);
    });
    decorationInputs.forEach((input) => input.addEventListener('input', () => {
      const item = selectedDecoration();
      if (!item) return;
      const field = input.dataset.v54DecorationField;
      const numericFields = ['x', 'y', 'width', 'opacity', 'rotation', 'duration', 'zIndex', 'blur', 'brightness', 'saturation', 'hue', 'shadow'];
      item[field] = numericFields.includes(field) ? Number(input.value) : input.value;
      renderDecorationInspector();
      markDirty(false);
    }));
    decorationInputs.filter((input) => input.tagName === 'SELECT').forEach((input) => input.addEventListener('change', () => {
      const item = selectedDecoration();
      if (!item) return;
      const field = input.dataset.v54DecorationField;
      item[field] = field === 'zIndex' ? Number(input.value) : input.value;
      renderDecorationInspector();
      markDirty(false);
    }));
    basicInputs.forEach((input) => input.addEventListener('input', () => {
      const key = input.dataset.v44Basic;
      state.basic[key] = key === 'theme_id' ? Number(input.value) : input.value;
      markDirty(true);
    }));
    basicInputs.forEach((input) => input.addEventListener('change', () => {
      const key = input.dataset.v44Basic;
      state.basic[key] = key === 'theme_id' ? Number(input.value) : input.value;
      markDirty(true);
    }));

    root.querySelector('[data-v44-reset-style]')?.addEventListener('click', () => {
      const block = selectedBlock();
      const def = block ? definitionFor(block.type) : null;
      if (!block || !def) return;
      pushHistory();
      block.style = deepClone(def.style || {});
      renderInspector();
      markDirty(false);
    });

    const v47LayoutPresets = {
      centered: {
        alignment: 'center', titleAlignment: 'center', subtitleAlignment: 'center', bodyAlignment: 'center',
        titleMaxWidth: 900, subtitleMaxWidth: 720, bodyMaxWidth: 760,
      },
      editorial: {
        alignment: 'left', titleAlignment: 'left', subtitleAlignment: 'left', bodyAlignment: 'left',
        titleMaxWidth: 820, subtitleMaxWidth: 720, bodyMaxWidth: 760,
        titleFontFamily: 'editorial', subtitleFontFamily: 'modern', bodyFontFamily: 'modern',
      },
      compact: {
        alignment: 'center', titleAlignment: 'center', subtitleAlignment: 'center', bodyAlignment: 'center',
        titleMaxWidth: 680, subtitleMaxWidth: 560, bodyMaxWidth: 620,
        paddingTop: 42, paddingBottom: 42, titleSize: 34, subtitleSize: 18, bodySize: 15,
      },
      luxury: {
        alignment: 'center', titleAlignment: 'center', subtitleAlignment: 'center', bodyAlignment: 'center',
        titleMaxWidth: 980, subtitleMaxWidth: 760, bodyMaxWidth: 820,
        paddingTop: 96, paddingBottom: 96, fontFamily: 'luxury', titleFontFamily: 'luxury',
        titleSize: 54, subtitleSize: 22, bodySize: 16,
      },
      syari: {
        alignment: 'center', titleAlignment: 'center', subtitleAlignment: 'center', bodyAlignment: 'center',
        titleMaxWidth: 900, subtitleMaxWidth: 720, bodyMaxWidth: 760,
        paddingTop: 72, paddingBottom: 72, fontFamily: 'serif', titleFontFamily: 'serif',
        subtitleFontFamily: 'modern', bodyFontFamily: 'modern', backgroundColor: '#f4f7ef',
        textColor: '#274536', accentColor: '#8b9b6e', titleSize: 40, subtitleSize: 18, bodySize: 16,
        titleWeight: 700, subtitleWeight: 500, bodyWeight: 400, titleLineHeight: 1.18,
        subtitleLineHeight: 1.55, bodyLineHeight: 1.85, titleLetterSpacing: 0, subtitleLetterSpacing: 0, bodyLetterSpacing: 0,
      },
    };
    root.querySelectorAll('[data-v47-preset]').forEach((button) => button.addEventListener('click', () => {
      const block = selectedBlock();
      const preset = v47LayoutPresets[button.dataset.v47Preset || ''];
      if (!block || !preset) return;
      pushHistory();
      block.style ||= {};
      Object.assign(block.style, deepClone(preset));
      renderInspector();
      markDirty(false);
    }));

    root.querySelector('[data-v48-syari-starter]')?.addEventListener('click', () => {
      if (!window.confirm('Terapkan starter syar’i? Musik akan dikosongkan dan block salam/adab akan disiapkan.')) return;
      pushHistory();
      const createBlock = (type) => {
        const definition = definitionFor(type);
        if (!definition) return null;
        return { uid: newUid(), type, visible: true, content: deepClone(definition.content || {}), style: deepClone(definition.style || {}) };
      };
      let intro = state.blocks.find((block) => block.type === 'intro');
      if (!intro) {
        intro = createBlock('intro');
        if (intro) state.blocks.splice(Math.min(1, state.blocks.length), 0, intro);
      }
      if (intro) {
        intro.visible = true;
        intro.content.title = "Assalamu'alaikum";
        intro.content.subtitle = 'Dengan memohon rahmat dan ridho Allah SWT';
        intro.content.body = 'Merupakan suatu kehormatan dan kebahagiaan bagi kami apabila Bapak/Ibu/Saudara/i berkenan hadir serta memberikan doa restu.';
        Object.assign(intro.style, v47LayoutPresets.syari);
      }
      let adab = state.blocks.find((block) => block.type === 'adab');
      if (!adab) {
        adab = createBlock('adab');
        if (adab) {
          const introIndex = Math.max(0, state.blocks.findIndex((block) => block === intro));
          state.blocks.splice(introIndex + 1, 0, adab);
        }
      }
      if (adab) {
        adab.visible = true;
        Object.assign(adab.style, v47LayoutPresets.syari);
        selectedUid = adab.uid;
      }
      state.basic.music_url = '';
      structureNeedsReload = true;
      renderAll();
      markDirty(true);
    });

    root.querySelector('[data-v47-apply-typography-all]')?.addEventListener('click', () => {
      const source = selectedBlock();
      if (!source) return;
      const fields = [
        'fontFamily', 'titleFontFamily', 'subtitleFontFamily', 'bodyFontFamily',
        'titleSize', 'subtitleSize', 'bodySize', 'titleWeight', 'subtitleWeight', 'bodyWeight',
        'titleLineHeight', 'subtitleLineHeight', 'bodyLineHeight',
        'titleLetterSpacing', 'subtitleLetterSpacing', 'bodyLetterSpacing', 'titleTransform',
      ];
      pushHistory();
      state.blocks.forEach((block) => {
        block.style ||= {};
        fields.forEach((field) => {
          if (Object.prototype.hasOwnProperty.call(source.style || {}, field)) block.style[field] = source.style[field];
        });
      });
      renderInspector();
      markDirty(false);
    });

    root.querySelectorAll('[data-v44-tab]').forEach((button) => button.addEventListener('click', () => setTab(button.dataset.v44Tab)));
    root.querySelectorAll('[data-device]').forEach((button) => button.addEventListener('click', () => {
      currentDevice = ['desktop', 'tablet', 'mobile'].includes(button.dataset.device) ? button.dataset.device : 'mobile';
      root.querySelectorAll('[data-device]').forEach((item) => item.classList.toggle('is-active', item === button));
      stage.classList.remove('device-desktop', 'device-tablet', 'device-mobile');
      stage.classList.add(`device-${currentDevice}`);
    }));

    openPreviewButton?.addEventListener('click', async () => {
      const originalText = openPreviewButton.textContent;
      const previewWindow = window.open('about:blank', '_blank');
      if (previewWindow) previewWindow.opener = null;
      openPreviewButton.disabled = true;
      openPreviewButton.textContent = dirty || saving ? 'Menyimpan...' : 'Membuka...';
      let saved = true;
      for (let attempt = 0; attempt < 3 && (dirty || saving); attempt += 1) {
        saved = await saveNow();
        if (!saved) break;
      }
      openPreviewButton.disabled = false;
      openPreviewButton.textContent = originalText;
      if (!saved || dirty || saving) {
        previewWindow?.close();
        return;
      }
      const url = new URL(initial.exactPreviewUrl || initial.openPreviewUrl, window.location.href);
      url.searchParams.set('device', currentDevice);
      url.searchParams.set('_v461', String(Date.now()));
      if (previewWindow) previewWindow.location.href = url.toString();
      else window.location.href = url.toString();
    });

    root.querySelector('[data-v44-save]')?.addEventListener('click', () => {
      dirty = true;
      saveNow();
    });
    root.querySelector('[data-v44-undo]')?.addEventListener('click', () => {
      if (!undoStack.length) return;
      redoStack.push(snapshot());
      restore(undoStack.pop(), true);
      updateHistoryButtons();
    });
    root.querySelector('[data-v44-redo]')?.addEventListener('click', () => {
      if (!redoStack.length) return;
      undoStack.push(snapshot());
      restore(redoStack.pop(), true);
      updateHistoryButtons();
    });

    window.addEventListener('keydown', (event) => {
      if (event.key === 'Escape' && pendingDecoration) { event.preventDefault(); clearPendingDecoration(); return; }
      if (event.altKey && event.key === 'ArrowUp') { event.preventDefault(); moveSelectedBy(-1); return; }
      if (event.altKey && event.key === 'ArrowDown') { event.preventDefault(); moveSelectedBy(1); return; }
      if (!(event.ctrlKey || event.metaKey)) return;
      if (event.key.toLowerCase() === 's') { event.preventDefault(); dirty = true; saveNow(); }
      if (event.key.toLowerCase() === 'z' && !event.shiftKey) { event.preventDefault(); root.querySelector('[data-v44-undo]')?.click(); }
      if (event.key.toLowerCase() === 'y' || (event.key.toLowerCase() === 'z' && event.shiftKey)) { event.preventDefault(); root.querySelector('[data-v44-redo]')?.click(); }
    });

    frame?.addEventListener('load', () => window.setTimeout(() => {
      postState();
      revealSelectedInCanvas(120);
    }, 80));
    window.addEventListener('message', (event) => {
      if (event.origin !== window.location.origin) return;
      if (event.data?.type === 'adana-v67-block-action') {
        const block = state.blocks.find((item) => String(item.uid) === String(event.data.uid || ''));
        if (!block) return;
        selectedUid = block.uid;
        selectedDecorationId = '';
        selectedElementField = '';
        setSelectionKind('block');
        const action = String(event.data.action || '');
        if (action === 'duplicate') duplicateSelected();
        if (action === 'delete') removeSelected();
        if (action === 'clear-background') {
          pushHistory();
          block.style ||= {};
          block.style.backgroundImage = '';
          if (block.type === 'cover') state.basic.cover_photo = '';
          renderAll();
          markDirty(false);
        }
        return;
      }
      if (event.data?.type === 'adana-v67-background-change') {
        const block = state.blocks.find((item) => String(item.uid) === String(event.data.uid || ''));
        if (!block) return;
        selectedUid = block.uid;
        selectedDecorationId = '';
        selectedElementField = '';
        setSelectionKind('block');
        if (event.data.phase === 'start') pushHistory();
        block.style ||= {};
        Object.assign(block.style, event.data.patch || {});
        renderInspector();
        if (event.data.phase === 'end') markDirty(false);
        return;
      }
      if (event.data?.type === 'adana-v67-element-action') {
        const block = state.blocks.find((item) => String(item.uid) === String(event.data.uid || ''));
        const field = String(event.data.field || '');
        if (!block || !window.AdanaElementRuntime?.fields.includes(field)) return;
        selectedUid = block.uid;
        selectedDecorationId = '';
        selectedElementField = field;
        setSelectionKind('element');
        const action = String(event.data.action || '');
        if (action === 'delete') {
          deleteSelectedElement();
          return;
        }
        if (action === 'font-smaller' || action === 'font-larger') {
          pushHistory();
          const layout = selectedElementLayout(true, elementSelectionDefaults);
          const currentSize = Number(layout.fontSize) > 0 ? Number(layout.fontSize) : Number(elementSelectionDefaults.fontSize) || 16;
          layout.fontSize = Math.max(6, Math.min(180, Math.round(currentSize) + (action === 'font-larger' ? 1 : -1)));
          renderElementInspector(block);
          markDirty(false);
        }
        return;
      }
      if (event.data?.type === 'adana-v67-decoration-action') {
        const block = state.blocks.find((item) => String(item.uid) === String(event.data.uid || ''));
        const decorationId = String(event.data.decorationId || '');
        if (!block || !(block.style?.decorations || []).some((item) => String(item.id) === decorationId)) return;
        selectedUid = block.uid;
        selectedDecorationId = decorationId;
        selectedElementField = '';
        setSelectionKind('decoration');
        renderDecorationInspector(block);
        const selector = event.data.action === 'duplicate' ? '[data-v54-duplicate]' : event.data.action === 'delete' ? '[data-v54-delete]' : '';
        if (selector) root.querySelector(selector)?.click();
        return;
      }
      if (event.data?.type === 'adana-v66-file-drag') {
        showCanvasDrop('media', 'Pasang gambar', 'Lepas pada block tujuan');
        return;
      }
      if (event.data?.type === 'adana-v66-file-drop') {
        if (event.data.photoId) return;
        handleCanvasImageDropFiles(event.data.files || [], String(event.data.uid || ''));
        return;
      }
      if (event.data?.type === 'adana-v44-ready') {
        postState();
        revealSelectedInCanvas(100);
      }
      if (event.data?.type === 'adana-v44-select') {
        selectedUid = String(event.data.uid || '');
        selectedDecorationId = '';
        selectedElementField = '';
        setSelectionKind('block');
        elementSelectionDefaults = {};
        renderLayers();
        renderInspector();
        renderBasic();
        updateHistoryButtons();
      }
      if (event.data?.type === 'adana-v55-place-decoration') {
        if (!pendingDecoration) return;
        const target = state.blocks.find((item) => String(item.uid) === String(event.data.uid || ''));
        if (!target) return;
        const preset = deepClone(pendingDecoration);
        selectedUid = target.uid;
        addDecoration(preset.url, preset.name, { ...(preset.defaults || {}), x: Number(event.data.x ?? 50), y: Number(event.data.y ?? 50) });
      }
      if (event.data?.type === 'adana-v54-select-decoration') {
        selectedUid = String(event.data.uid || '');
        selectedDecorationId = String(event.data.decorationId || '');
        selectedElementField = '';
        setSelectionKind('decoration');
        elementSelectionDefaults = {};
        renderLayers();
        renderInspector();
        setTab('decoration');
      }
      if (event.data?.type === 'adana-v54-decoration-change') {
        const block = state.blocks.find((item) => String(item.uid) === String(event.data.uid || ''));
        const decoration = (block?.style?.decorations || []).find((item) => String(item.id) === String(event.data.decorationId || ''));
        if (!block || !decoration) return;
        selectedUid = block.uid;
        selectedDecorationId = decoration.id;
        if (event.data.phase === 'start') pushHistory();
        Object.assign(decoration, event.data.patch || {});
        renderDecorationInspector(block);
        if (event.data.phase === 'end') markDirty(false);
      }
      if (event.data?.type === 'adana-v56-select-element') {
        selectedUid = String(event.data.uid || '');
        selectedElementField = String(event.data.field || '');
        selectedDecorationId = '';
        setSelectionKind('element');
        elementSelectionDefaults = event.data.defaults && typeof event.data.defaults === 'object' ? deepClone(event.data.defaults) : {};
        renderLayers();
        renderInspector();
        setTab('element');
        postState();
      }
      if (event.data?.type === 'adana-v56-element-change') {
        const block = state.blocks.find((item) => String(item.uid) === String(event.data.uid || ''));
        const field = String(event.data.field || '');
        if (!block || !window.AdanaElementRuntime?.fields.includes(field)) return;
        selectedUid = block.uid;
        selectedElementField = field;
        selectedDecorationId = '';
        elementSelectionDefaults = event.data.defaults && typeof event.data.defaults === 'object' ? deepClone(event.data.defaults) : elementSelectionDefaults;
        if (event.data.phase === 'start') pushHistory();
        const layout = selectedElementLayout(true, elementSelectionDefaults);
        Object.assign(layout, event.data.patch || {});
        renderElementInspector(block);
        if (event.data.phase === 'end') markDirty(false);
      }      if (event.data?.type === 'adana-v491-reorder') {
        moveUidRelativeTo(String(event.data.uid || ''), String(event.data.targetUid || ''), event.data.placement === 'before' ? 'before' : 'after');
      }
      if (event.data?.type === 'adana-v53-resize') {
        const block = state.blocks.find((item) => String(item.uid) === String(event.data.uid || ''));
        if (!block) return;
        selectedUid = block.uid;
        if (event.data.phase === 'start') pushHistory();
        block.style ||= {};
        block.style.minHeight = Math.max(120, Math.min(1600, Number(event.data.minHeight) || 120));
        renderInspector();
        if (event.data.phase === 'end') markDirty(false);
        else postState();
      }      if (event.data?.type === 'adana-v44-inline-update') {
        const block = state.blocks.find((item) => String(item.uid) === String(event.data.uid));
        if (!block || !event.data.field) return;
        pushHistory();
        block.content ||= {};
        block.content[event.data.field] = String(event.data.value || '');
        selectedUid = block.uid;
        renderLayers();
        renderInspector();
        markDirty(false);
      }
    });

    let lastTemplateContentInput = null;
    contentInputs.forEach((input) => input.addEventListener('focus', () => { lastTemplateContentInput = input; }));
    root.querySelectorAll('[data-template-token]').forEach((button) => button.addEventListener('click', () => {
      const input = lastTemplateContentInput && !lastTemplateContentInput.closest('[hidden]') ? lastTemplateContentInput : contentInputs.find((item) => !item.closest('[hidden]'));
      if (!input) return;
      input.focus();
      const token = button.dataset.templateToken || '';
      const start = Number.isInteger(input.selectionStart) ? input.selectionStart : input.value.length;
      const end = Number.isInteger(input.selectionEnd) ? input.selectionEnd : start;
      input.value = `${input.value.slice(0, start)}${token}${input.value.slice(end)}`;
      input.setSelectionRange?.(start + token.length, start + token.length);
      input.dispatchEvent(new Event('input', { bubbles: true }));
    }));

    root.querySelector('[data-template-publish]')?.addEventListener('click', async () => {
      const published = state.basic.status === 'active';
      pushHistory();
      state.basic.status = published ? 'inactive' : 'active';
      dirty = true;
      renderBasic();
      await saveNow();
    });

    window.addEventListener('beforeunload', (event) => {
      if (!dirty || saving) return;
      event.preventDefault();
      event.returnValue = '';
    });

    window.AdanaBuilderBridge = {
      getState: () => state,
      selectedBlock,
      getSelectionKind: () => selectionKind,
      setSelectionKind,
      selectBlock: (uid, kind = 'block') => {
        if (!state.blocks.some((block) => String(block.uid) === String(uid))) return;
        selectedUid = String(uid);
        if (kind === 'block') {
          selectedDecorationId = '';
          selectedElementField = '';
        }
        setSelectionKind(kind);
        elementSelectionDefaults = {};
        renderLayers();
        renderInspector();
        renderBasic();
      },
      pushHistory,
      renderAll: () => {
        renderAll();
        document.dispatchEvent(new CustomEvent('adana:builder-rendered'));
      },
      markDirty,
      postState,
      setTab,
      setSidebarPanel,
      uploadMediaFiles,
      newUid,
      saveNow,
    };
    document.dispatchEvent(new CustomEvent('adana:builder-ready'));
    renderAll();
    setTab('content');
  });
})();

// v4.5 Media Manager + builder media picker
(() => {
  document.querySelectorAll('[data-v45-media-target]').forEach((select) => {
    select.addEventListener('change', () => {
      const value = select.value;
      if (!value) return;
      const [scope, field] = String(select.dataset.v45MediaTarget || '').split('.');
      const selector = scope === 'style'
        ? `[data-v44-style-field="${CSS.escape(field || '')}"]`
        : `[data-v44-basic="${CSS.escape(field || '')}"]`;
      const input = document.querySelector(selector);
      if (!input) return;
      input.value = value;
      input.dispatchEvent(new Event('input', { bubbles: true }));
      input.dispatchEvent(new Event('change', { bubbles: true }));
      select.value = '';
    });
  });

  document.querySelectorAll('[data-media-drop]').forEach((form) => {
    const input = form.querySelector('input[type="file"]');
    const label = form.querySelector('[data-media-file-label]');
    if (!input || !label) return;
    const update = () => {
      const files = [...(input.files || [])];
      label.textContent = files.length ? `${files.length} file dipilih: ${files.slice(0, 3).map((file) => file.name).join(', ')}${files.length > 3 ? '…' : ''}` : 'Belum ada file dipilih';
    };
    input.addEventListener('change', update);
    ['dragenter', 'dragover'].forEach((type) => form.addEventListener(type, (event) => {
      event.preventDefault();
      form.classList.add('is-dragging');
    }));
    ['dragleave', 'drop'].forEach((type) => form.addEventListener(type, () => form.classList.remove('is-dragging')));
  });

  const gallery = document.querySelector('[data-gallery-sort]');
  if (gallery) {
    let dragged = null;
    gallery.addEventListener('dragstart', (event) => {
      const item = event.target.closest('[data-gallery-sort-item]');
      if (!item) return;
      dragged = item;
      item.classList.add('is-dragging');
      event.dataTransfer.effectAllowed = 'move';
    });
    gallery.addEventListener('dragover', (event) => {
      event.preventDefault();
      const target = event.target.closest('[data-gallery-sort-item]');
      if (!dragged || !target || target === dragged) return;
      const rect = target.getBoundingClientRect();
      gallery.insertBefore(dragged, event.clientY < rect.top + rect.height / 2 ? target : target.nextSibling);
    });
    gallery.addEventListener('dragend', () => {
      dragged?.classList.remove('is-dragging');
      dragged = null;
    });
    gallery.addEventListener('click', (event) => {
      const move = event.target.closest('[data-gallery-move]');
      if (move) {
        const item = move.closest('[data-gallery-sort-item]');
        if (item && move.dataset.galleryMove === 'up' && item.previousElementSibling) gallery.insertBefore(item, item.previousElementSibling);
        if (item && move.dataset.galleryMove === 'down' && item.nextElementSibling) gallery.insertBefore(item.nextElementSibling, item);
      }
      const toggle = event.target.closest('[data-gallery-caption-toggle]');
      if (toggle) {
        const editor = toggle.closest('[data-gallery-sort-item]')?.querySelector('.gallery-caption-editor');
        if (editor) editor.hidden = !editor.hidden;
      }
      const submit = event.target.closest('[data-caption-submit]');
      if (submit) {
        const item = submit.closest('[data-gallery-sort-item]');
        const form = document.querySelector('[data-caption-form]');
        if (!item || !form) return;
        form.querySelector('[name="gallery_id"]').value = submit.dataset.galleryId || '';
        form.querySelector('[name="caption"]').value = item.querySelector('[data-caption-value]')?.value || '';
        form.submit();
      }
    });
  }
})();

// v4.6.0 — Guest & RSVP Pro interactions
(() => {
  const ready = (fn) => document.readyState === 'loading' ? document.addEventListener('DOMContentLoaded', fn) : fn();
  ready(() => {
    document.querySelectorAll('[data-copy-value]').forEach((button) => {
      button.addEventListener('click', async () => {
        const value = button.dataset.copyValue || '';
        try {
          await navigator.clipboard.writeText(value);
          const original = button.textContent;
          button.textContent = 'Tersalin';
          setTimeout(() => { button.textContent = original; }, 1400);
        } catch (_) {
          const input = button.closest('.guest-link-cell')?.querySelector('input');
          input?.select();
          document.execCommand('copy');
        }
      });
    });

    const bulkForm = document.querySelector('[data-bulk-guest-form]');
    if (bulkForm) {
      const selectAll = bulkForm.querySelector('[data-select-all-guests]');
      const checks = [...bulkForm.querySelectorAll('[data-guest-check]')];
      selectAll?.addEventListener('change', () => checks.forEach((check) => { check.checked = selectAll.checked; }));
      checks.forEach((check) => check.addEventListener('change', () => {
        if (selectAll) selectAll.checked = checks.length > 0 && checks.every((item) => item.checked);
      }));
      bulkForm.addEventListener('submit', (event) => {
        const selected = checks.filter((item) => item.checked).length;
        const action = bulkForm.querySelector('[name="bulk_action"]')?.value || '';
        if (!selected) {
          event.preventDefault();
          alert('Pilih minimal satu tamu.');
          return;
        }
        if (action === 'delete' && !confirm(`Hapus ${selected} tamu terpilih?`)) event.preventDefault();
      });
    }

    document.querySelectorAll('[data-toggle-guest-edit]').forEach((button) => {
      button.addEventListener('click', () => {
        const target = button.dataset.toggleGuestEdit;
        const panel = document.querySelector(`[data-guest-edit-panel="${CSS.escape(target)}"]`);
        if (!panel) return;
        panel.open = true;
        panel.scrollIntoView({ behavior: 'smooth', block: 'center' });
      });
    });

    document.querySelectorAll('.block-type-rsvp form').forEach((form) => {
      const attendance = form.querySelector('[name="attendance"]');
      const pax = form.querySelector('[name="pax"]');
      if (!attendance || !pax) return;
      const sync = () => {
        const attending = attendance.value === 'hadir';
        pax.disabled = !attending;
        pax.closest('label')?.classList.toggle('is-disabled-field', !attending);
      };
      attendance.addEventListener('change', sync);
      sync();
    });
  });
})();

// Mark invitation as sent before opening WhatsApp.
(() => {
  const ready = (fn) => document.readyState === 'loading' ? document.addEventListener('DOMContentLoaded', fn) : fn();
  ready(() => {
    document.querySelectorAll('[data-send-whatsapp]').forEach((button) => {
      button.addEventListener('click', async () => {
        const popup = window.open('', '_blank');
        if (popup) popup.opener = null;
        button.disabled = true;
        const original = button.textContent;
        button.textContent = 'Membuka...';
        try {
          const body = new URLSearchParams({
            csrf_token: button.dataset.csrf || '',
            wedding_id: button.dataset.weddingId || '',
            guest_id: button.dataset.guestId || '',
          });
          const response = await fetch(button.dataset.markUrl || '', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8' },
            body,
            credentials: 'same-origin',
          });
          const result = await response.json();
          if (!response.ok || !result.ok) throw new Error(result.message || 'Gagal menandai pengiriman.');
          if (popup) popup.location.href = button.dataset.waUrl || '';
          else window.open(button.dataset.waUrl || '', '_blank', 'noopener');
          button.textContent = 'Terkirim';
        } catch (error) {
          if (popup) popup.location.href = button.dataset.waUrl || '';
          alert(error.message || 'WhatsApp dibuka, tetapi status terkirim gagal disimpan.');
          button.textContent = original;
        } finally {
          window.setTimeout(() => { button.disabled = false; if (button.textContent === 'Terkirim') button.textContent = original; }, 1800);
        }
      });
    });
  });
})();

// v5.0.1 Package discount form helpers.
(() => {
  const ready = (fn) => document.readyState === 'loading' ? document.addEventListener('DOMContentLoaded', fn) : fn();
  ready(() => {
    document.querySelectorAll('form.package-form').forEach((form) => {
      const type = form.querySelector('[name="discount_type"]');
      const value = form.querySelector('[name="discount_value"]');
      const start = form.querySelector('[name="discount_start_at"]');
      const end = form.querySelector('[name="discount_end_at"]');
      if (!type || !value) return;

      const syncType = () => {
        const disabled = type.value === 'none';
        value.disabled = disabled;
        value.closest('label')?.classList.toggle('is-disabled-field', disabled);
        if (type.value === 'percent') {
          value.max = '100';
          value.placeholder = 'Contoh: 20';
        } else if (type.value === 'fixed') {
          value.removeAttribute('max');
          value.placeholder = 'Contoh: 25000';
        } else {
          value.removeAttribute('max');
          value.value = '0';
          value.placeholder = '0';
        }
      };

      type.addEventListener('change', syncType);
      syncType();

      form.addEventListener('submit', (event) => {
        if (start?.value && end?.value && new Date(end.value) < new Date(start.value)) {
          event.preventDefault();
          alert('Tanggal selesai promo tidak boleh lebih awal dari tanggal mulai.');
          end.focus();
        }
      });
    });
  });
})();

// v5.2.0 Stable responsive landing navigation and internal promotion dismiss controls.
(() => {
  const ready = (fn) => document.readyState === 'loading' ? document.addEventListener('DOMContentLoaded', fn) : fn();
  ready(() => {
    const nav = document.querySelector('[data-landing-nav]');
    const toggle = document.querySelector('[data-landing-menu-toggle]');
    const menu = document.querySelector('[data-landing-menu]');
    const closeButton = document.querySelector('[data-landing-menu-close]');
    const backdrop = document.querySelector('[data-landing-menu-backdrop]');
    const mobileQuery = window.matchMedia('(max-width: 980px)');
    let lastFocused = null;

    const focusableSelector = 'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';

    const setMenuState = (open, { restoreFocus = true } = {}) => {
      if (!nav || !toggle || !menu) return;
      const mobile = mobileQuery.matches;
      const shouldOpen = Boolean(open && mobile);

      nav.classList.toggle('is-open', shouldOpen);
      toggle.setAttribute('aria-expanded', shouldOpen ? 'true' : 'false');
      toggle.setAttribute('aria-label', shouldOpen ? 'Tutup menu navigasi' : 'Buka menu navigasi');
      menu.setAttribute('aria-hidden', mobile ? (shouldOpen ? 'false' : 'true') : 'false');
      document.body.classList.toggle('landing-menu-open', shouldOpen);

      if (backdrop) backdrop.setAttribute('aria-hidden', shouldOpen ? 'false' : 'true');

      if (shouldOpen) {
        lastFocused = document.activeElement;
        window.requestAnimationFrame(() => {
          const first = menu.querySelector(focusableSelector);
          first?.focus({ preventScroll: true });
        });
      } else if (restoreFocus && lastFocused instanceof HTMLElement) {
        lastFocused.focus({ preventScroll: true });
        lastFocused = null;
      }
    };

    const closeMenu = (options) => setMenuState(false, options);
    const openMenu = () => setMenuState(true, { restoreFocus: false });

    toggle?.addEventListener('click', () => {
      const open = toggle.getAttribute('aria-expanded') === 'true';
      open ? closeMenu() : openMenu();
    });
    closeButton?.addEventListener('click', () => closeMenu());
    backdrop?.addEventListener('click', () => closeMenu());

    menu?.querySelectorAll('a').forEach((link) => link.addEventListener('click', () => closeMenu({ restoreFocus: false })));

    document.addEventListener('keydown', (event) => {
      if (event.key === 'Escape' && nav?.classList.contains('is-open')) {
        event.preventDefault();
        closeMenu();
        return;
      }

      if (event.key === 'Tab' && nav?.classList.contains('is-open') && menu) {
        const focusable = [...menu.querySelectorAll(focusableSelector)].filter((item) => item.offsetParent !== null);
        if (!focusable.length) return;
        const first = focusable[0];
        const last = focusable[focusable.length - 1];
        if (event.shiftKey && document.activeElement === first) {
          event.preventDefault();
          last.focus();
        } else if (!event.shiftKey && document.activeElement === last) {
          event.preventDefault();
          first.focus();
        }
      }
    });

    const handleViewportChange = () => {
      closeMenu({ restoreFocus: false });
      if (menu) menu.setAttribute('aria-hidden', mobileQuery.matches ? 'true' : 'false');
    };
    mobileQuery.addEventListener?.('change', handleViewportChange);
    window.addEventListener('orientationchange', handleViewportChange);
    handleViewportChange();

    const sections = [...document.querySelectorAll('section[id]')];
    const navLinks = [...(menu?.querySelectorAll('nav a[href^="#"]') || [])];
    if ('IntersectionObserver' in window && sections.length && navLinks.length) {
      const linkById = new Map(navLinks.map((link) => [link.getAttribute('href')?.slice(1), link]));
      const observer = new IntersectionObserver((entries) => {
        const visible = entries
          .filter((entry) => entry.isIntersecting)
          .sort((a, b) => b.intersectionRatio - a.intersectionRatio)[0];
        if (!visible?.target?.id) return;
        navLinks.forEach((link) => link.classList.remove('is-active'));
        linkById.get(visible.target.id)?.classList.add('is-active');
      }, { rootMargin: '-35% 0px -55% 0px', threshold: [0.01, 0.15, 0.4] });
      sections.forEach((section) => observer.observe(section));
    }

    document.querySelectorAll('[data-ad-id]').forEach((ad) => {
      const id = ad.dataset.adId;
      if (!id) return;
      try {
        if (localStorage.getItem(`adanaDismissedAd:${id}`) === '1') ad.hidden = true;
      } catch (_) {}
    });

    document.querySelectorAll('[data-dismiss-ad]').forEach((button) => {
      button.addEventListener('click', () => {
        const id = button.dataset.dismissAd;
        const ad = button.closest('[data-ad-id]');
        if (ad) ad.hidden = true;
        try { localStorage.setItem(`adanaDismissedAd:${id}`, '1'); } catch (_) {}
      });
    });
  });
})();

// v5.2.1 — Responsive dashboard sidebar drawer
(() => {
  const ready = (callback) => {
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', callback);
    else callback();
  };

  ready(() => {
    const body = document.body;
    const sidebar = document.querySelector('[data-dash-sidebar]');
    const toggle = document.querySelector('[data-dash-menu-toggle]');
    const closeButton = document.querySelector('[data-dash-sidebar-close]');
    const backdrop = document.querySelector('[data-dash-sidebar-backdrop]');
    if (!sidebar || !toggle) return;

    const mobileQuery = window.matchMedia('(max-width: 1180px)');
    let lastFocused = null;

    const setOpen = (open, restoreFocus = true) => {
      const shouldOpen = Boolean(open && mobileQuery.matches);
      body.classList.toggle('dash-sidebar-open', shouldOpen);
      toggle.setAttribute('aria-expanded', shouldOpen ? 'true' : 'false');
      toggle.setAttribute('aria-label', shouldOpen ? 'Tutup menu dashboard' : 'Buka menu dashboard');
      sidebar.setAttribute('aria-hidden', mobileQuery.matches && !shouldOpen ? 'true' : 'false');
      if (mobileQuery.matches && !shouldOpen) sidebar.setAttribute('inert', '');
      else sidebar.removeAttribute('inert');
      backdrop?.setAttribute('aria-hidden', shouldOpen ? 'false' : 'true');

      if (shouldOpen) {
        lastFocused = document.activeElement;
        window.requestAnimationFrame(() => {
          const firstLink = sidebar.querySelector('a, button:not([disabled])');
          firstLink?.focus({ preventScroll: true });
        });
      } else if (restoreFocus && lastFocused instanceof HTMLElement) {
        lastFocused.focus({ preventScroll: true });
        lastFocused = null;
      }
    };

    toggle.addEventListener('click', () => setOpen(!body.classList.contains('dash-sidebar-open')));
    closeButton?.addEventListener('click', () => setOpen(false));
    backdrop?.addEventListener('click', () => setOpen(false));

    sidebar.querySelectorAll('a').forEach((link) => {
      link.addEventListener('click', () => {
        if (mobileQuery.matches) setOpen(false, false);
      });
    });

    document.addEventListener('keydown', (event) => {
      if (!body.classList.contains('dash-sidebar-open')) return;
      if (event.key === 'Escape') {
        event.preventDefault();
        setOpen(false);
        return;
      }
      if (event.key !== 'Tab') return;
      const focusable = Array.from(sidebar.querySelectorAll('a[href],button:not([disabled]),input:not([disabled]),select:not([disabled]),textarea:not([disabled]),[tabindex]:not([tabindex="-1"])'))
        .filter((element) => element instanceof HTMLElement && !element.hidden && element.offsetParent !== null);
      if (!focusable.length) return;
      const first = focusable[0];
      const last = focusable[focusable.length - 1];
      if (event.shiftKey && document.activeElement === first) {
        event.preventDefault();
        last.focus();
      } else if (!event.shiftKey && document.activeElement === last) {
        event.preventDefault();
        first.focus();
      }
    });

    const syncViewport = () => {
      if (!mobileQuery.matches) {
        body.classList.remove('dash-sidebar-open');
        toggle.setAttribute('aria-expanded', 'false');
        sidebar.setAttribute('aria-hidden', 'false');
        sidebar.removeAttribute('inert');
        backdrop?.setAttribute('aria-hidden', 'true');
      } else {
        setOpen(false, false);
      }
    };

    mobileQuery.addEventListener?.('change', syncViewport);
    window.addEventListener('orientationchange', syncViewport);
    syncViewport();
  });
})();

// v5.4.0 — Flexible package duration controls
(() => {
  const ready = (callback) => {
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', callback);
    else callback();
  };

  ready(() => {
    document.querySelectorAll('.package-form').forEach((form) => {
      const typeSelect = form.querySelector('[data-duration-type]');
      if (!typeSelect) return;

      const fixedField = form.querySelector('.duration-fixed-field');
      const weddingField = form.querySelector('.duration-wedding-field');
      const presets = form.querySelector('[data-duration-presets]');
      const durationInput = form.querySelector('input[name="duration_days"]');
      const graceInput = form.querySelector('input[name="grace_days"]');
      const priceInput = form.querySelector('input[name="price"]');

      const setFieldState = (field, input, active) => {
        if (field) field.hidden = !active;
        if (!input) return;
        input.disabled = !active;
        input.setAttribute('aria-hidden', active ? 'false' : 'true');
        if (input.name === 'duration_days') input.min = active ? '1' : '0';
        if (active && input.name === 'duration_days' && Number(input.value || 0) < 1) {
          input.value = '365';
        }
      };

      const sync = () => {
        const freePackage = Number(priceInput?.value || 0) <= 0;
        if (freePackage && typeSelect.value !== 'lifetime') typeSelect.value = 'lifetime';
        const type = typeSelect.value;
        const fixedActive = type === 'fixed_days';
        const weddingActive = type === 'wedding_date';

        setFieldState(fixedField, durationInput, fixedActive);
        setFieldState(weddingField, graceInput, weddingActive);
        if (presets) presets.hidden = !fixedActive;

        typeSelect.querySelectorAll('option').forEach((option) => {
          option.disabled = freePackage ? option.value !== 'lifetime' : false;
        });
        presets?.querySelectorAll('[data-duration-days]').forEach((button) => {
          button.disabled = !fixedActive;
          button.classList.toggle('is-active', fixedActive && Number(button.dataset.durationDays) === Number(durationInput?.value || 0));
        });
      };

      typeSelect.addEventListener('change', sync);
      priceInput?.addEventListener('input', sync);
      durationInput?.addEventListener('input', sync);
      presets?.querySelectorAll('[data-duration-days]').forEach((button) => {
        button.addEventListener('click', () => {
          if (!durationInput) return;
          durationInput.value = button.dataset.durationDays || '365';
          durationInput.dispatchEvent(new Event('input', { bubbles: true }));
        });
      });
      sync();
    });
  });
})();

// v5.7.0 — Publish & Share Center
(() => {
  const ready = (cb) => document.readyState === 'loading' ? document.addEventListener('DOMContentLoaded', cb) : cb();
  ready(() => {
    const trackShare = (element, channel) => {
      const endpoint = element?.dataset.trackUrl;
      const weddingId = Number(element?.dataset.weddingId || 0);
      if (!endpoint || !weddingId) return;
      const payload = {
        wedding_id: weddingId,
        guest_id: Number(element.dataset.guestId || 0),
        channel: channel || element.dataset.shareAction || 'copy'
      };
      fetch(endpoint, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload),
        keepalive: true
      }).catch(() => {});
    };

    document.querySelectorAll('[data-share-action]').forEach((element) => {
      element.addEventListener('click', async (event) => {
        const channel = element.dataset.shareAction || 'copy';
        if (channel === 'copy') {
          event.preventDefault();
          const value = element.dataset.shareUrl || document.querySelector('[data-share-url-input]')?.value || window.location.href;
          try {
            await navigator.clipboard.writeText(value);
            const original = element.textContent;
            element.textContent = 'Tersalin ✓';
            window.setTimeout(() => { element.textContent = original; }, 1600);
          } catch (_) {
            window.prompt('Salin link berikut:', value);
          }
        }
        trackShare(element, channel);
      });
    });

    document.querySelectorAll('[data-native-share]').forEach((button) => {
      button.addEventListener('click', async () => {
        const shareData = {
          title: button.dataset.shareTitle || document.title,
          text: button.dataset.shareText || '',
          url: button.dataset.shareUrl || window.location.href
        };
        if (navigator.share) {
          try {
            await navigator.share(shareData);
            trackShare(button, 'native');
          } catch (_) {}
        } else {
          try {
            await navigator.clipboard.writeText(shareData.url);
            trackShare(button, 'copy');
            window.alert('Browser tidak mendukung Share. Link sudah disalin.');
          } catch (_) {
            window.prompt('Salin link berikut:', shareData.url);
          }
        }
      });
    });

    document.querySelectorAll('[data-share-image-value]').forEach((button) => {
      button.addEventListener('click', () => {
        const input = document.querySelector('input[name="social_image"]');
        if (!input) return;
        input.value = button.dataset.shareImageValue || '';
        input.dispatchEvent(new Event('input', { bubbles: true }));
        document.querySelectorAll('[data-share-image-value]').forEach((item) => item.classList.toggle('is-selected', item === button));
      });
    });

    const toggle = document.querySelector('[data-invite-share-toggle]');
    const sheet = document.querySelector('[data-invite-share-sheet]');
    const close = document.querySelector('[data-invite-share-close]');
    const backdrop = document.querySelector('[data-invite-share-backdrop]');
    if (toggle && sheet) {
      const setOpen = (open) => {
        sheet.hidden = !open;
        if (backdrop) backdrop.hidden = !open;
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        document.body.classList.toggle('invite-share-open', open);
      };
      toggle.addEventListener('click', () => setOpen(sheet.hidden));
      close?.addEventListener('click', () => setOpen(false));
      backdrop?.addEventListener('click', () => setOpen(false));
      document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !sheet.hidden) setOpen(false);
      });
    }
  });
})();

// v5.2 Super Admin component studio live preview.
(() => {
  const root = document.querySelector('[data-component-studio]');
  if (!root) return;
  const preview = root.querySelector('[data-component-studio-preview]');
  const form = root.querySelector('[data-component-studio-form]');
  if (!preview || !form) return;
  const borderStyles = ['none', 'line', 'double', 'dashed', 'corners'];
  const borderAnimations = ['none', 'pulse', 'glow', 'trace', 'breathe'];
  const update = () => {
    const value = (selector) => form.querySelector(selector)?.value || '';
    preview.querySelector('[data-studio-preview-title]').textContent = value('[data-studio-content="title"]') || 'Judul Komponen';
    preview.querySelector('[data-studio-preview-subtitle]').textContent = value('[data-studio-content="subtitle"]');
    preview.querySelector('[data-studio-preview-body]').textContent = value('[data-studio-content="body"]');
    preview.querySelector('[data-studio-preview-category]').textContent = form.querySelector('[data-studio-category]')?.selectedOptions?.[0]?.textContent || 'Undangan Umum';
    preview.style.backgroundColor = value('[data-studio-style="backgroundColor"]') || '#ffffff';
    preview.style.color = value('[data-studio-style="textColor"]') || '#2f251d';
    preview.style.setProperty('--block-border-color', value('[data-studio-style="borderColor"]') || '#b68b2d');
    preview.style.setProperty('--block-border-width', `${Math.max(1, Number(value('[data-studio-style="borderWidth"]')) || 2)}px`);
    preview.style.setProperty('--block-border-radius', `${Math.max(0, Number(value('[data-studio-style="borderRadius"]')) || 0)}px`);
    preview.style.setProperty('--block-border-inset', `${Math.max(0, Number(value('[data-studio-style="borderInset"]')) || 18)}px`);
    preview.classList.remove(...borderStyles.map((name) => `block-border-${name}`), ...borderAnimations.map((name) => `block-border-animation-${name}`));
    preview.classList.add(`block-border-${value('[data-studio-style="borderStyle"]') || 'none'}`, `block-border-animation-${value('[data-studio-style="borderAnimation"]') || 'none'}`);
  };
  form.addEventListener('input', update);
  form.addEventListener('change', update);
  update();
})();

/* Searchable local music picker */
(() => {
  const stopOtherTracks = (active) => {
    document.querySelectorAll('[data-music-library] audio,[data-media-audio-library] audio').forEach((audio) => {
      if (audio !== active && !audio.paused) audio.pause();
    });
  };

  document.querySelectorAll('[data-music-library]').forEach((library) => {
    const search = library.querySelector('[data-music-search]');
    const items = [...library.querySelectorAll('[data-music-item]')];
    const musicInput = document.querySelector('[data-v44-basic="music_url"]');
    const activeLabel = library.querySelector('[data-music-active-label]');

    const markActive = () => {
      const activeUrl = String(musicInput?.value || '');
      items.forEach((item) => item.classList.toggle('is-active', item.querySelector('[data-music-use]')?.dataset.musicUrl === activeUrl));
      if (activeLabel) activeLabel.textContent = activeUrl ? 'Musik aktif' : 'Belum dipilih';
    };
    const updateMusic = (url) => {
      if (!musicInput) return;
      musicInput.value = url;
      musicInput.dispatchEvent(new Event('input', { bubbles: true }));
      musicInput.dispatchEvent(new Event('change', { bubbles: true }));
      markActive();
    };

    search?.addEventListener('input', () => {
      const query = search.value.trim().toLowerCase();
      items.forEach((item) => item.classList.toggle('is-filtered', Boolean(query) && !String(item.dataset.musicSearchValue || '').includes(query)));
    });
    library.addEventListener('click', (event) => {
      const useButton = event.target.closest('[data-music-use]');
      if (useButton) {
        updateMusic(String(useButton.dataset.musicUrl || ''));
        if (activeLabel) activeLabel.textContent = String(useButton.dataset.musicName || 'Musik') + ' dipilih';
      }
      if (event.target.closest('[data-music-clear]')) updateMusic('');
    });
    library.querySelectorAll('audio').forEach((audio) => audio.addEventListener('play', () => stopOtherTracks(audio)));
    markActive();
  });

  document.querySelectorAll('[data-media-audio-library]').forEach((library) => {
    const search = library.querySelector('[data-media-music-search]');
    const items = [...library.querySelectorAll('[data-media-music-item]')];
    search?.addEventListener('input', () => {
      const query = search.value.trim().toLowerCase();
      items.forEach((item) => item.classList.toggle('is-filtered', Boolean(query) && !String(item.dataset.musicSearchValue || '').includes(query)));
    });
    library.querySelectorAll('audio').forEach((audio) => audio.addEventListener('play', () => stopOtherTracks(audio)));
  });
})();
