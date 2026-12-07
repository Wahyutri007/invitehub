/* Adana Photo Studio v6.5 - frame-first photo composition for public and builder canvases. */
(() => {
  const clamp = (value, min, max, fallback) => {
    const number = Number(value);
    return Number.isFinite(number) ? Math.max(min, Math.min(max, number)) : fallback;
  };
  const safeUrl = (value) => /^https?:\/\//i.test(String(value || '').trim()) ? String(value).trim() : '';
  const uid = () => `photo-${Date.now().toString(36)}${Math.random().toString(36).slice(2, 9)}`;
  const FRAME_FAMILIES = ['minimal','hairline','double','mat','polaroid','film','instant','arch','cathedral','oval','circle','hexagon','diamond','scallop','floral','batik','art-deco','royal','glass','convex'];
  const ANIMATION_FAMILIES = ['none','fade','float','sway','pulse','zoom','slide-left','slide-right','depth','depth-out','convex','concave','orbit','tilt','flip','reveal','blur','bounce','shimmer','drift'];
  const LAYOUTS = ['free','grid','masonry','scroll-left','scroll-right','depth','convex','filmstrip','stack'];

  const normalizeItem = (source = {}) => {
    const frameFamily = FRAME_FAMILIES.includes(source.frameFamily) ? source.frameFamily : 'minimal';
    const animationFamily = ANIMATION_FAMILIES.includes(source.animationFamily) ? source.animationFamily : 'none';
    return {
      id: String(source.id || uid()).replace(/[^a-zA-Z0-9_-]/g, ''),
      name: String(source.name || 'Foto').slice(0, 120),
      src: safeUrl(source.src),
      caption: String(source.caption || '').slice(0, 240),
      x: clamp(source.x, -20, 120, 50),
      y: clamp(source.y, -20, 120, 50),
      width: clamp(source.width, 8, 140, 38),
      height: clamp(source.height, 8, 140, 46),
      rotation: clamp(source.rotation, -180, 180, 0),
      opacity: clamp(source.opacity, .1, 1, 1),
      zIndex: Math.round(clamp(source.zIndex, 1, 30, 4)),
      framePreset: String(source.framePreset || 'photo-frame-001'),
      frameFamily,
      frameVariant: Math.round(clamp(source.frameVariant, 1, 5, 1)),
      animation: String(source.animation || 'photo-animation-001'),
      animationFamily,
      duration: clamp(source.duration, .6, 30, 6),
      delay: clamp(source.delay, 0, 12, 0),
      objectFit: source.objectFit === 'contain' ? 'contain' : 'cover',
      objectPositionX: clamp(source.objectPositionX, 0, 100, 50),
      objectPositionY: clamp(source.objectPositionY, 0, 100, 50),
      borderColor: /^#[0-9a-f]{6}$/i.test(String(source.borderColor || '')) ? source.borderColor : '#ffffff',
      borderWidth: clamp(source.borderWidth, 0, 20, 0),
      radius: clamp(source.radius, 0, 100, 0),
      shadow: clamp(source.shadow, 0, 50, 18),
    };
  };

  const itemStyle = (item) => {
    const style = document.createElement('style');
    style.textContent = '';
    return [
      `--photo-x:${item.x}%`, `--photo-y:${item.y}%`, `--photo-width:${item.width}%`, `--photo-height:${item.height}%`,
      `--photo-rotation:${item.rotation}deg`, `--photo-opacity:${item.opacity}`, `--photo-z:${item.zIndex}`,
      `--photo-fit:${item.objectFit}`, `--photo-crop-x:${item.objectPositionX}%`, `--photo-crop-y:${item.objectPositionY}%`,
      `--photo-border-color:${item.borderColor}`, `--photo-border-width:${item.borderWidth}px`, `--photo-radius:${item.radius}px`,
      `--photo-shadow:${item.shadow}`, `--photo-duration:${item.duration}s`, `--photo-delay:${item.delay}s`,
    ].join(';');
  };

  const renderItem = (item, builder, selectedId) => {
    const figure = document.createElement('figure');
    figure.className = `builder-photo-item${builder && item.id === selectedId ? ' is-builder-photo-selected' : ''}`;
    figure.dataset.photoItemId = item.id;
    figure.dataset.photoX = String(item.x);
    figure.dataset.photoY = String(item.y);
    figure.dataset.photoWidth = String(item.width);
    figure.dataset.photoHeight = String(item.height);
    figure.dataset.photoRotation = String(item.rotation);
    figure.style.cssText = itemStyle(item);
    const motion = document.createElement('div');
    motion.className = `builder-photo-motion photo-animation-${item.animationFamily}`;
    motion.style.animationDelay = `${item.delay}s`;
    const frame = document.createElement('div');
    frame.className = `builder-photo-frame photo-frame-${item.frameFamily} frame-variant-${item.frameVariant}`;
    if (item.src) {
      const image = document.createElement('img');
      image.src = item.src;
      image.alt = item.caption || item.name || 'Foto undangan';
      image.loading = 'lazy';
      image.draggable = false;
      frame.appendChild(image);
    } else {
      const placeholder = document.createElement('div');
      placeholder.className = 'builder-photo-placeholder';
      placeholder.innerHTML = '<div><strong>Jatuhkan foto di sini</strong><small>Pilih gambar dari Media Library</small></div>';
      frame.appendChild(placeholder);
    }
    motion.appendChild(frame);
    figure.appendChild(motion);
    if (item.caption) {
      const caption = document.createElement('figcaption');
      caption.textContent = item.caption;
      figure.appendChild(caption);
    }
    if (builder) {
      const controls = document.createElement('span');
      controls.className = 'builder-photo-controls';
      controls.innerHTML = '<button type="button" data-photo-action="duplicate" title="Duplikat foto">Duplikat</button><button type="button" class="is-danger" data-photo-action="delete" title="Hapus foto">Hapus</button>';
      figure.tabIndex = 0;
      const rotate = document.createElement('button');
      rotate.type = 'button';
      rotate.className = 'builder-photo-rotate';
      rotate.dataset.photoRotate = '1';
      rotate.title = 'Tarik untuk memutar';
      rotate.setAttribute('aria-label', 'Putar foto');
      rotate.textContent = 'R';
      const resizeHandles = ['nw', 'n', 'ne', 'e', 'se', 's', 'sw', 'w'].map((direction) => {
        const resize = document.createElement('button');
        resize.type = 'button';
        resize.className = 'builder-photo-resize';
        resize.dataset.photoResize = direction;
        resize.title = 'Tarik untuk mengubah ukuran foto';
        resize.setAttribute('aria-label', 'Ubah ukuran foto');
        return resize;
      });
      figure.append(controls, rotate, ...resizeHandles);
    }
    return figure;
  };

  const parseItems = (node) => {
    try { return JSON.parse(node?.dataset.mediaItemsJson || '[]').map(normalizeItem); }
    catch (_) { return []; }
  };
  const ensureStage = (block, layout = 'free', height = 560) => {
    let stage = block.querySelector('[data-photo-stage]');
    if (!stage) {
      stage = document.createElement('div');
      stage.className = 'builder-photo-stage';
      stage.dataset.photoStage = '1';
      const coverContent = block.querySelector(':scope > .invite-cover-content');
      if (coverContent) coverContent.insertBefore(stage, coverContent.querySelector('.block-subtitle, h1'));
      else block.appendChild(stage);
    }
    stage.dataset.mediaLayout = LAYOUTS.includes(layout) ? layout : 'free';
    stage.style.setProperty('--photo-stage-height', `${clamp(height, 240, 1200, 560)}px`);
    return stage;
  };
  const syncBlock = (block, items, layout = 'free', height = 560, selectedId = '', builder = false) => {
    if (!block) return;
    const normalized = Array.isArray(items) ? items.map(normalizeItem) : [];
    const isPhotoBlock = ['gallery','photo-showcase','photo-collage','photo-carousel','photo-stack'].includes(block.dataset.blockType || '');
    let stage = block.querySelector('[data-photo-stage]');
    if (!normalized.length && !isPhotoBlock) {
      stage?.remove();
      return;
    }
    stage = ensureStage(block, layout, height);
    stage.dataset.mediaItemsJson = JSON.stringify(normalized);
    stage.innerHTML = '';
    normalized.forEach((item) => stage.appendChild(renderItem(item, builder, selectedId)));
    if (!normalized.length && builder) {
      const empty = document.createElement('div');
      empty.className = 'builder-photo-stage-empty';
      empty.innerHTML = '<div><strong>Area foto masih kosong</strong><small>Pilih Frame Foto, lalu jatuhkan gambar dari Media.</small></div>';
      stage.appendChild(empty);
    }
  };
  const scan = () => {
    document.querySelectorAll('[data-photo-stage]').forEach((stage) => {
      const block = stage.closest('[data-block-uid]');
      if (!block) return;
      syncBlock(block, parseItems(stage), stage.dataset.mediaLayout || 'free', Number(stage.dataset.mediaHeight || 560), '', Boolean(block.closest('[data-builder-renderer="1"]')));
    });
  };
  window.AdanaPhotoRuntime = { normalizeItem, syncBlock, scan, layouts: LAYOUTS };
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', scan);
  else scan();

  const builderRoot = document.querySelector('[data-builder-renderer="1"]');
  if (!builderRoot || window.parent === window) return;
  const origin = window.location.origin;
  let selectedPhotoId = '';
  const selectPhoto = (figure, notify = true) => {
    if (!figure) return;
    const block = figure.closest('[data-block-uid]');
    selectedPhotoId = figure.dataset.photoItemId || '';
    builderRoot.dataset.selectionKind = 'photo';
    builderRoot.querySelectorAll('[data-photo-item-id]').forEach((node) => node.classList.toggle('is-builder-photo-selected', node === figure));
    if (notify) window.parent.postMessage({ type: 'adana-v65-photo-select', uid: block?.dataset.blockUid || '', photoId: selectedPhotoId }, origin);
  };
  builderRoot.addEventListener('pointerdown', (event) => {
    const figure = event.target.closest('[data-photo-item-id]');
    if (!figure) return;
    const block = figure.closest('[data-block-uid]');
    const stage = figure.closest('[data-photo-stage]');
    if (!block || !stage) return;
    event.preventDefault();
    event.stopImmediatePropagation();
    selectPhoto(figure, true);
    figure.focus({ preventScroll: true });
    const action = event.target.closest('[data-photo-action]')?.dataset.photoAction;
    if (action) {
      window.parent.postMessage({ type: `adana-v65-photo-${action}`, uid: block.dataset.blockUid || '', photoId: selectedPhotoId }, origin);
      return;
    }
    const resizeHandle = event.target.closest('[data-photo-resize]');
    const resizing = Boolean(resizeHandle);
    const resizeDirection = resizeHandle?.dataset.photoResize || 'se';
    const rotating = Boolean(event.target.closest('[data-photo-rotate]'));
    if (stage.dataset.mediaLayout !== 'free') stage.dataset.mediaLayout = 'free';
    const rect = stage.getBoundingClientRect();
    const figureRect = figure.getBoundingClientRect();
    const startX = event.clientX;
    const startY = event.clientY;
    const start = {
      x: Number(figure.dataset.photoX) || 50,
      y: Number(figure.dataset.photoY) || 50,
      width: Number(figure.dataset.photoWidth) || Math.max(8, figureRect.width / Math.max(1, rect.width) * 100),
      height: Number(figure.dataset.photoHeight) || Math.max(8, figureRect.height / Math.max(1, rect.height) * 100),
      rotation: Number(figure.dataset.photoRotation) || 0,
    };
    let changed = false;
    figure.setPointerCapture?.(event.pointerId);
    const move = (moveEvent) => {
      const dx = moveEvent.clientX - startX;
      const dy = moveEvent.clientY - startY;
      if (!changed && Math.hypot(dx, dy) < 2) return;
      let patch;
      if (rotating) {
        const centerX = figureRect.left + figureRect.width / 2;
        const centerY = figureRect.top + figureRect.height / 2;
        patch = { rotation: Math.round(Math.atan2(moveEvent.clientY - centerY, moveEvent.clientX - centerX) * 180 / Math.PI + 90) };
      } else if (resizing) {
        const deltaX = dx / Math.max(1, rect.width) * 100;
        const deltaY = dy / Math.max(1, rect.height) * 100;
        const widthDelta = resizeDirection.includes('e') ? deltaX : resizeDirection.includes('w') ? -deltaX : 0;
        const heightDelta = resizeDirection.includes('s') ? deltaY : resizeDirection.includes('n') ? -deltaY : 0;
        const width = clamp(start.width + widthDelta, 8, 140, start.width);
        const height = clamp(start.height + heightDelta, 8, 140, start.height);
        patch = {
          x: clamp(start.x + (width - start.width) * (resizeDirection.includes('w') ? -.5 : .5), -20, 120, start.x),
          y: clamp(start.y + (height - start.height) * (resizeDirection.includes('n') ? -.5 : .5), -20, 120, start.y),
          width,
          height,
        };
      } else {
        patch = {
          x: clamp(start.x + dx / Math.max(1, rect.width) * 100, -20, 120, start.x),
          y: clamp(start.y + dy / Math.max(1, rect.height) * 100, -20, 120, start.y),
        };
      }
      if (!changed) {
        changed = true;
        window.parent.postMessage({ type: 'adana-v65-photo-change', phase: 'start', uid: block.dataset.blockUid || '', photoId: selectedPhotoId, patch }, origin);
      }
      Object.entries(patch).forEach(([key, value]) => {
        figure.dataset[`photo${key.charAt(0).toUpperCase()}${key.slice(1)}`] = String(value);
        if (key === 'x') figure.style.setProperty('--photo-x', `${value}%`);
        if (key === 'y') figure.style.setProperty('--photo-y', `${value}%`);
        if (key === 'width') figure.style.setProperty('--photo-width', `${value}%`);
        if (key === 'height') figure.style.setProperty('--photo-height', `${value}%`);
        if (key === 'rotation') figure.style.setProperty('--photo-rotation', `${value}deg`);
      });
      window.parent.postMessage({ type: 'adana-v65-photo-change', phase: 'move', uid: block.dataset.blockUid || '', photoId: selectedPhotoId, patch }, origin);
    };
    const end = (endEvent) => {
      figure.releasePointerCapture?.(endEvent.pointerId);
      window.removeEventListener('pointermove', move);
      window.removeEventListener('pointerup', end);
      window.removeEventListener('pointercancel', end);
      if (changed) window.parent.postMessage({
        type: 'adana-v65-photo-change', phase: 'end', uid: block.dataset.blockUid || '', photoId: selectedPhotoId,
        patch: { x: Number(figure.dataset.photoX), y: Number(figure.dataset.photoY), width: Number(figure.dataset.photoWidth), height: Number(figure.dataset.photoHeight), rotation: Number(figure.dataset.photoRotation) },
      }, origin);
    };
    window.addEventListener('pointermove', move);
    window.addEventListener('pointerup', end);
    window.addEventListener('pointercancel', end);
  }, true);
  builderRoot.addEventListener('click', (event) => {
    const figure = event.target.closest('[data-photo-item-id]');
    if (!figure) return;
    event.preventDefault();
    event.stopImmediatePropagation();
    selectPhoto(figure, true);
  }, true);
  builderRoot.addEventListener('keydown', (event) => {
    if (!['Delete', 'Backspace'].includes(event.key) || !selectedPhotoId || event.target.closest('input,textarea,select,[contenteditable=true]')) return;
    const figure = builderRoot.querySelector(`[data-photo-item-id="${CSS.escape(selectedPhotoId)}"]`);
    const block = figure?.closest('[data-block-uid]');
    if (!figure || !block) return;
    event.preventDefault();
    event.stopImmediatePropagation();
    window.parent.postMessage({ type: 'adana-v65-photo-delete', uid: block.dataset.blockUid || '', photoId: selectedPhotoId }, origin);
  }, true);
  window.addEventListener('message', (event) => {
    if (event.origin !== origin || event.data?.type !== 'adana-v44-state') return;
    const blocks = Array.isArray(event.data.blocks) ? event.data.blocks : [];
    const activePhotoId = event.data.selectionKind === 'photo' ? selectedPhotoId : '';
    blocks.forEach((blockData) => {
      const block = builderRoot.querySelector(`[data-block-uid="${CSS.escape(String(blockData.uid || ''))}"]`);
      if (!block) return;
      syncBlock(block, blockData.style?.mediaItems || [], blockData.style?.mediaLayout || 'free', blockData.style?.mediaHeight || 560, activePhotoId, true);
    });
    if (activePhotoId && builderRoot.querySelector(`[data-photo-item-id="${CSS.escape(activePhotoId)}"]`)) builderRoot.dataset.selectionKind = 'photo';
  });
})();

// Parent-side inspector, libraries, drop routing, and state persistence.
(() => {
  const ready = (callback) => document.readyState === 'loading' ? document.addEventListener('DOMContentLoaded', callback) : callback();
  ready(() => {
    const root = document.querySelector('[data-true-builder]');
    if (!root) return;
    const boot = () => {
      const bridge = window.AdanaBuilderBridge;
      if (!bridge) { window.setTimeout(boot, 40); return; }
      const deepClone = (value) => JSON.parse(JSON.stringify(value));
      const catalogNode = root.querySelector('[data-v65-photo-catalog]');
      let catalog = { frames: [], animations: [] };
      try { catalog = JSON.parse(catalogNode?.textContent || '{}'); } catch (_) { catalog = { frames: [], animations: [] }; }
      const frameMap = new Map((catalog.frames || []).map((item) => [String(item.id), item]));
      const animationMap = new Map((catalog.animations || []).map((item) => [String(item.id), item]));
      const library = root.querySelector('[data-v65-photo-frame-library]');
      const stage = root.querySelector('[data-v44-stage]');
      const dropOverlay = root.querySelector('[data-v50-canvas-drop]');
      const previewFrame = root.querySelector('[data-v44-preview-frame]');
      const editor = root.querySelector('[data-v65-photo-editor]');
      const empty = root.querySelector('[data-v65-photo-empty]');
      const fields = [...root.querySelectorAll('[data-v65-photo-field]')];
      const galleryFields = [...root.querySelectorAll('[data-v65-gallery-field]')];
      let selectedPhotoId = '';
      let selectedPhotoUid = '';
      let frameDragPreset = '';
      let inputHistoryKey = '';

      const state = () => bridge.getState();
      const blockByUid = (blockUid) => state().blocks.find((block) => String(block.uid) === String(blockUid)) || null;
      const selectedBlock = () => blockByUid(selectedPhotoUid) || bridge.selectedBlock();
      const items = (block, create = false) => {
        if (!block) return [];
        block.style ||= {};
        if (!Array.isArray(block.style.mediaItems) && create) block.style.mediaItems = [];
        return Array.isArray(block.style.mediaItems) ? block.style.mediaItems : [];
      };
      const selectedPhoto = () => items(selectedBlock()).find((item) => String(item.id) === String(selectedPhotoId)) || null;
      const frameDefinition = (preset) => frameMap.get(String(preset || '')) || catalog.frames?.[0] || { id: 'photo-frame-001', family: 'minimal', variant: 1, name: 'Minimal Satu' };
      const animationDefinition = (preset) => animationMap.get(String(preset || '')) || catalog.animations?.[0] || { id: 'photo-animation-001', family: 'none', duration: 6 };
      const newPhoto = (preset, patch = {}) => {
        const frame = frameDefinition(preset);
        const animation = animationDefinition('photo-animation-001');
        return window.AdanaPhotoRuntime.normalizeItem({
          id: `photo-${Date.now().toString(36)}${Math.random().toString(36).slice(2, 8)}`,
          name: frame.name || 'Foto', framePreset: frame.id, frameFamily: frame.family, frameVariant: frame.variant,
          animation: animation.id, animationFamily: animation.family, duration: animation.duration,
          x: 50, y: 50, width: 38, height: 46, ...patch,
        });
      };
      const selectPhoto = (blockUid, photoId, switchTab = true) => {
        selectedPhotoUid = String(blockUid || '');
        selectedPhotoId = String(photoId || '');
        if (selectedPhotoUid) bridge.selectBlock(selectedPhotoUid, 'photo');
        bridge.setSelectionKind?.('photo');
        renderInspector();
        bridge.postState();
        if (switchTab) bridge.setTab('photo');
      };
      const mark = () => { bridge.renderAll(); bridge.markDirty(false); renderInspector(); };
      const addFrame = (preset, blockUid = '', position = {}) => {
        const block = blockByUid(blockUid) || bridge.selectedBlock();
        if (!block) return;
        const list = items(block, true);
        if (list.length >= 40) { window.alert('Maksimal 40 foto pada satu komponen.'); return; }
        bridge.pushHistory();
        const stagger = list.length % 6;
        const item = newPhoto(preset, { x: position.x ?? (32 + stagger * 7), y: position.y ?? (30 + stagger * 8), zIndex: list.length + 4 });
        list.push(item);
        block.style.mediaLayout ||= 'free';
        block.style.mediaHeight ||= 560;
        selectedPhotoUid = block.uid;
        selectedPhotoId = item.id;
        bridge.setSelectionKind?.('photo');
        mark();
        bridge.setTab('photo');
      };
      const setPhotoSource = (url, name = '') => {
        const item = selectedPhoto();
        if (!item || !/^https?:\/\//i.test(String(url || ''))) return false;
        bridge.pushHistory();
        item.src = String(url);
        if (name) item.name = String(name).slice(0, 120);
        mark();
        return true;
      };
      const duplicatePhoto = () => {
        const block = selectedBlock();
        const item = selectedPhoto();
        if (!block || !item) return;
        bridge.pushHistory();
        const copy = deepClone(item);
        copy.id = `photo-${Date.now().toString(36)}${Math.random().toString(36).slice(2, 8)}`;
        copy.name = `${item.name || 'Foto'} salinan`;
        copy.x = Math.min(120, Number(item.x || 50) + 5);
        copy.y = Math.min(120, Number(item.y || 50) + 5);
        copy.zIndex = Math.min(30, Number(item.zIndex || 4) + 1);
        items(block, true).push(copy);
        selectedPhotoId = copy.id;
        mark();
      };
      const deletePhoto = () => {
        const block = selectedBlock();
        if (!block || !selectedPhotoId) return;
        bridge.pushHistory();
        block.style.mediaItems = items(block).filter((item) => String(item.id) !== String(selectedPhotoId));
        selectedPhotoId = block.style.mediaItems[0]?.id || '';
        bridge.setSelectionKind?.(selectedPhotoId ? 'photo' : 'block');
        mark();
      };
      const renderInspector = () => {
        const block = selectedBlock();
        const item = selectedPhoto();
        if (empty) empty.hidden = Boolean(item);
        if (editor) editor.hidden = !item;
        const preview = root.querySelector('[data-v65-photo-preview]');
        if (preview) preview.style.backgroundImage = item?.src ? `url("${String(item.src).replace(/["'()]/g, '')}")` : '';
        const name = root.querySelector('[data-v65-photo-name]');
        if (name) name.textContent = item?.name || 'Frame kosong';
        fields.forEach((input) => {
          if (!item) return;
          const value = item[input.dataset.v65PhotoField] ?? '';
          if (input.type === 'number' && Number.isFinite(Number(value))) {
            const step = Number(input.step || 1);
            input.value = String(step < 1 ? Math.round(Number(value) * 100) / 100 : Math.round(Number(value)));
          } else input.value = value;
        });
        galleryFields.forEach((input) => {
          if (!block) return;
          const field = input.dataset.v65GalleryField;
          input.value = block.style?.[field] ?? (field === 'mediaLayout' ? 'free' : 560);
        });
        library?.querySelectorAll('[data-v65-add-photo-frame]').forEach((button) => button.classList.toggle('is-active', Boolean(item) && button.dataset.v65AddPhotoFrame === item.framePreset));
      };
      const canvasPhotoTarget = (clientX, clientY) => {
        if (!previewFrame?.contentDocument) return null;
        const rect = previewFrame.getBoundingClientRect();
        const visualX = clientX - rect.left;
        const visualY = clientY - rect.top;
        if (visualX < 0 || visualY < 0 || visualX > rect.width || visualY > rect.height) return null;
        const scaleX = (previewFrame.contentWindow?.innerWidth || rect.width) / Math.max(1, rect.width);
        const scaleY = (previewFrame.contentWindow?.innerHeight || rect.height) / Math.max(1, rect.height);
        const x = visualX * scaleX;
        const y = visualY * scaleY;
        const node = previewFrame.contentDocument.elementFromPoint(x, y);
        const figure = node?.closest('[data-photo-item-id]');
        const block = node?.closest('[data-block-uid]');
        if (!block) return null;
        const blockRect = block.getBoundingClientRect();
        return {
          uid: block.dataset.blockUid || '', photoId: figure?.dataset.photoItemId || '',
          x: Math.max(-20, Math.min(120, (x - blockRect.left) / Math.max(1, blockRect.width) * 100)),
          y: Math.max(-20, Math.min(120, (y - blockRect.top) / Math.max(1, blockRect.height) * 100)),
        };
      };

      library?.addEventListener('click', (event) => {
        const button = event.target.closest('[data-v65-add-photo-frame]');
        if (button) addFrame(button.dataset.v65AddPhotoFrame);
      });
      library?.addEventListener('dragstart', (event) => {
        const button = event.target.closest('[data-v65-add-photo-frame]');
        if (!button) return;
        frameDragPreset = button.dataset.v65AddPhotoFrame || '';
        event.dataTransfer.effectAllowed = 'copy';
        event.dataTransfer.setData('text/plain', `photo-frame:${frameDragPreset}`);
        stage?.classList.add('is-library-dragging');
        if (dropOverlay) { dropOverlay.querySelector('strong').textContent = 'Letakkan frame foto'; dropOverlay.querySelector('span').textContent = 'Lepas pada posisi yang diinginkan'; }
      });
      library?.addEventListener('dragend', () => { frameDragPreset = ''; stage?.classList.remove('is-library-dragging'); });
      const filterLibrary = () => {
        const query = String(root.querySelector('[data-v65-photo-frame-search]')?.value || '').trim().toLowerCase();
        const category = String(root.querySelector('[data-v65-photo-frame-category]')?.value || '').trim().toLowerCase();
        library?.querySelectorAll('[data-v65-add-photo-frame]').forEach((button) => {
          button.hidden = Boolean((query && !String(button.dataset.frameSearch || '').includes(query)) || (category && button.dataset.frameCategory !== category));
        });
      };
      root.querySelector('[data-v65-photo-frame-search]')?.addEventListener('input', filterLibrary);
      root.querySelector('[data-v65-photo-frame-category]')?.addEventListener('change', filterLibrary);
      root.querySelector('[data-v65-open-photo-frames]')?.addEventListener('click', () => bridge.setSidebarPanel('photo-frames'));
      root.querySelector('[data-v65-add-empty-photo]')?.addEventListener('click', () => addFrame('photo-frame-001'));
      root.querySelector('[data-v65-photo-duplicate]')?.addEventListener('click', duplicatePhoto);
      root.querySelector('[data-v65-photo-delete]')?.addEventListener('click', deletePhoto);
      root.querySelectorAll('[data-v65-photo-layer]').forEach((button) => button.addEventListener('click', () => {
        const item = selectedPhoto();
        if (!item) return;
        bridge.pushHistory();
        item.zIndex = Math.max(1, Math.min(30, Number(item.zIndex || 4) + (button.dataset.v65PhotoLayer === 'up' ? 1 : -1)));
        mark();
      }));
      root.querySelector('[data-v65-photo-preview-animation]')?.addEventListener('click', () => {
        const item = selectedPhoto();
        if (!item || !previewFrame?.contentDocument) return;
        const motion = previewFrame.contentDocument.querySelector(`[data-photo-item-id="${CSS.escape(String(item.id))}"] .builder-photo-motion`);
        if (!motion) return;
        const className = `photo-animation-${item.animationFamily || 'none'}`;
        motion.classList.remove(className); void motion.offsetWidth; motion.classList.add(className);
      });
      fields.forEach((input) => {
        input.addEventListener('focus', () => { inputHistoryKey = `${selectedPhotoUid}:${selectedPhotoId}:${input.dataset.v65PhotoField}`; bridge.pushHistory(); });
        input.addEventListener('input', () => {
          const item = selectedPhoto();
          if (!item) return;
          const field = input.dataset.v65PhotoField;
          let value = input.value;
          if (input.type === 'range' || input.type === 'number') value = Number(value);
          item[field] = value;
          if (field === 'framePreset') {
            const frame = frameDefinition(value); item.frameFamily = frame.family; item.frameVariant = frame.variant; item.name = frame.name || item.name;
          }
          if (field === 'animation') {
            const animation = animationDefinition(value); item.animationFamily = animation.family; item.duration = Number(animation.duration || item.duration || 6);
          }
          renderInspector();
          bridge.markDirty(false);
        });
        input.addEventListener('blur', () => { inputHistoryKey = ''; });
      });
      galleryFields.forEach((input) => input.addEventListener('input', () => {
        const block = selectedBlock();
        if (!block) return;
        bridge.pushHistory();
        block.style ||= {};
        block.style[input.dataset.v65GalleryField] = ['range', 'number'].includes(input.type) ? Number(input.value) : input.value;
        renderInspector();
        bridge.markDirty(false);
      }));

      root.addEventListener('adana:media-use-photo', (event) => {
        const url = String(event.detail?.url || '');
        const name = String(event.detail?.name || 'Foto');
        if (bridge.getSelectionKind?.() !== 'photo') {
          selectedPhotoUid = String(bridge.selectedBlock()?.uid || '');
          selectedPhotoId = '';
        }
        if (!setPhotoSource(url, name)) {
          addFrame('photo-frame-001');
          setPhotoSource(url, name);
        }
      });
      const isImageFileList = (fileList) => [...(fileList || [])].some((file) => /^image\/(jpeg|png|webp)$/i.test(file.type || ''));
      const uploadFilesToPhoto = async (fileList, blockUid, photoId) => {
        if (!blockUid || !photoId || !bridge.uploadMediaFiles) return false;
        selectPhoto(blockUid, photoId, true);
        const assets = await bridge.uploadMediaFiles([...fileList]);
        const asset = assets.find((item) => item?.url);
        if (!asset?.url) return false;
        return setPhotoSource(asset.url, asset.name || 'Foto');
      };
      dropOverlay?.addEventListener('drop', (event) => {
        const target = canvasPhotoTarget(event.clientX, event.clientY);
        if (target?.photoId && isImageFileList(event.dataTransfer?.files || [])) {
          event.preventDefault(); event.stopImmediatePropagation();
          const files = [...(event.dataTransfer?.files || [])];
          uploadFilesToPhoto(files, target.uid, target.photoId).finally(() => stage?.classList.remove('is-library-dragging'));
          return;
        }
        const transfer = String(event.dataTransfer?.getData('text/plain') || '');
        const framePreset = frameDragPreset || (transfer.startsWith('photo-frame:') ? transfer.slice(12) : '');
        if (framePreset && target?.uid) {
          event.preventDefault(); event.stopImmediatePropagation();
          frameDragPreset = ''; stage?.classList.remove('is-library-dragging');
          addFrame(framePreset, target.uid, { x: target.x, y: target.y });
          return;
        }
        if (!transfer.startsWith('media:')) return;
        const targetPhotoId = target?.photoId || selectedPhotoId;
        const targetUid = target?.uid || selectedPhotoUid;
        const block = blockByUid(targetUid);
        const item = items(block).find((photo) => String(photo.id) === String(targetPhotoId));
        if (!item) return;
        event.preventDefault(); event.stopImmediatePropagation();
        selectedPhotoUid = block.uid; selectedPhotoId = item.id;
        setPhotoSource(transfer.slice(6), 'Foto media');
        stage?.classList.remove('is-library-dragging');
      }, true);
      window.addEventListener('message', (event) => {
        if (event.origin !== window.location.origin) return;
        const data = event.data || {};
        if (data.type === 'adana-v66-file-drop' && data.photoId) {
          uploadFilesToPhoto(data.files || [], data.uid, data.photoId).finally(() => stage?.classList.remove('is-library-dragging'));
          return;
        }
        if (data.type === 'adana-v65-photo-select') selectPhoto(data.uid, data.photoId, true);
        if (data.type === 'adana-v65-photo-duplicate') { selectPhoto(data.uid, data.photoId, false); duplicatePhoto(); }
        if (data.type === 'adana-v65-photo-delete') { selectPhoto(data.uid, data.photoId, false); deletePhoto(); }
        if (data.type === 'adana-v65-photo-change') {
          const block = blockByUid(data.uid);
          const item = items(block).find((photo) => String(photo.id) === String(data.photoId));
          if (!block || !item) return;
          selectedPhotoUid = block.uid; selectedPhotoId = item.id;
          if (data.phase === 'start') bridge.pushHistory();
          Object.assign(item, data.patch || {});
          if (Object.keys(data.patch || {}).some((key) => ['x', 'y', 'width', 'height', 'rotation'].includes(key))) block.style.mediaLayout = 'free';
          if (data.phase === 'end') { bridge.markDirty(false); renderInspector(); }
        }
      });
      document.addEventListener('adana:builder-rendered', renderInspector);
      renderInspector();
    };
    boot();
  });
})();
