// Frame and opening runtimes shared by public invitations and the visual builder.
(() => {
  const clamp = (value, min, max, fallback) => {
    const number = Number(value);
    return Math.max(min, Math.min(max, Number.isFinite(number) ? number : fallback));
  };
  const safeUrl = (value) => /^https?:\/\//i.test(String(value || '').trim()) ? String(value).trim() : '';
  const frameAnimations = ['none', 'pulse', 'glow', 'trace', 'breathe', 'float', 'shimmer'];
  const borderStyles = ['solid', 'double', 'dashed', 'dotted', 'solid'];

  const normalizeFrame = (value) => {
    const source = value && typeof value === 'object' && !Array.isArray(value) ? value : {};
    const preset = /^(frame-(0[1-9]|[1-4][0-9]|50)|custom)$/.test(String(source.preset || ''))
      ? String(source.preset)
      : 'none';
    const assetUrl = safeUrl(source.assetUrl);
    return {
      preset: preset === 'custom' && !assetUrl ? 'none' : preset,
      assetUrl,
      assetName: String(source.assetName || '').slice(0, 160),
      color: /^#[0-9a-f]{6}$/i.test(String(source.color || '')) ? String(source.color) : '#b68b2d',
      width: clamp(source.width, 1, 18, 4),
      inset: clamp(source.inset, 0, 80, 12),
      radius: clamp(source.radius, 0, 120, 18),
      opacity: clamp(source.opacity, .1, 1, 1),
      animation: frameAnimations.includes(source.animation) ? source.animation : 'none',
    };
  };

  const ensureFrameParts = (node) => {
    if (node.childElementCount) return;
    const outline = document.createElement('span');
    outline.className = 'invite-frame-outline';
    node.appendChild(outline);
    for (let index = 0; index < 4; index += 1) {
      const corner = document.createElement('span');
      corner.className = `invite-frame-corner corner-${index + 1}`;
      node.appendChild(corner);
    }
  };

  const paintFrame = (node, config, compact = false) => {
    const index = Math.max(1, Math.min(50, Number(String(config.preset).replace('frame-', '')) || 1));
    const family = Math.ceil(index / 5);
    const variant = ((index - 1) % 5) + 1;
    const outline = node.querySelector('.invite-frame-outline');
    node.dataset.frameFamily = String(family);
    node.dataset.frameVariant = String(variant);
    node.style.setProperty('--frame-color', config.color);
    node.style.setProperty('--frame-width', `${compact ? Math.max(1, config.width * .55) : config.width}px`);
    node.style.setProperty('--frame-inset', `${compact ? Math.max(3, config.inset * .35) : config.inset}px`);
    node.style.setProperty('--frame-radius', `${compact ? Math.max(2, config.radius * .35) : config.radius}px`);
    node.style.setProperty('--frame-gap', `${compact ? variant : variant * 2}px`);
    node.style.setProperty('--frame-corner-size', `${compact ? 14 + variant * 2 : 34 + variant * 7}px`);
    node.style.opacity = String(config.opacity);
    if (outline) outline.style.borderStyle = borderStyles[variant - 1];
  };

  const syncFrame = (block, value, builder = false) => {
    if (!block) return normalizeFrame({});
    const config = normalizeFrame(value);
    let node = block.querySelector(':scope > [data-invite-frame]');
    if (config.preset === 'none') {
      node?.remove();
      return config;
    }
    if (!node) {
      node = document.createElement('span');
      node.dataset.inviteFrame = '1';
      node.setAttribute('aria-hidden', 'true');
      block.appendChild(node);
    }
    node.className = `invite-frame-layer frame-animation-${config.animation}${builder ? ' is-builder-frame' : ''}`;
    node.replaceChildren();
    if (config.preset === 'custom') {
      const image = document.createElement('img');
      image.src = config.assetUrl;
      image.alt = '';
      image.draggable = false;
      node.appendChild(image);
      node.classList.add('is-custom-frame');
      node.style.opacity = String(config.opacity);
      node.style.setProperty('--frame-inset', `${config.inset}px`);
    } else {
      ensureFrameParts(node);
      paintFrame(node, config);
    }
    return config;
  };

  const renderFramePreview = (host) => {
    const config = normalizeFrame({
      preset: host.dataset.framePreset,
      color: host.dataset.frameColor,
      width: 4,
      inset: 10,
      radius: 15,
    });
    host.replaceChildren();
    const layer = document.createElement('span');
    layer.className = 'invite-frame-layer is-frame-preview';
    host.appendChild(layer);
    ensureFrameParts(layer);
    paintFrame(layer, config, true);
  };

  const scanFrames = () => {
    document.querySelectorAll('[data-frame-json]').forEach((block) => {
      let value = {};
      try { value = JSON.parse(block.dataset.frameJson || '{}'); } catch (_) { value = {}; }
      syncFrame(block, value, block.closest('[data-builder-renderer="1"]') !== null);
    });
    document.querySelectorAll('[data-v57-frame-preview]').forEach(renderFramePreview);
  };

  window.AdanaFrameRuntime = { animations: frameAnimations, normalize: normalizeFrame, syncBlock: syncFrame, scan: scanFrames };

  const openingNames = Array.from({ length: 50 }, (_, index) => `opening-${String(index + 1).padStart(2, '0')}`);
  const normalizeOpening = (value) => {
    const source = value && typeof value === 'object' && !Array.isArray(value) ? value : {};
    const requested = String(source.preset || 'none');
    const preset = openingNames.includes(requested) || requested === 'custom' ? requested : 'none';
    const assetUrl = safeUrl(source.assetUrl);
    return {
      preset: preset === 'custom' && !assetUrl ? 'none' : preset,
      assetUrl,
      assetName: String(source.assetName || '').slice(0, 160),
      assetType: source.assetType === 'video' ? 'video' : 'image',
      duration: clamp(source.duration, .4, 12, 1.6),
      opacity: clamp(source.opacity, .1, 1, 1),
      fit: source.fit === 'contain' ? 'contain' : 'cover',
    };
  };

  const syncOpening = (block, value, builder = false) => {
    if (!block) return normalizeOpening({});
    const config = normalizeOpening(value);
    let layer = block.querySelector(':scope > [data-invite-opening]');
    if (config.preset !== 'custom') {
      layer?.remove();
      return config;
    }
    if (!layer) {
      layer = document.createElement('span');
      layer.dataset.inviteOpening = '1';
      layer.setAttribute('aria-hidden', 'true');
      block.appendChild(layer);
    }
    layer.className = `invite-opening-layer${builder ? ' is-builder-opening' : ''}`;
    layer.style.setProperty('--opening-opacity', String(config.opacity));
    layer.replaceChildren();
    const media = document.createElement(config.assetType === 'video' ? 'video' : 'img');
    media.src = config.assetUrl;
    media.style.objectFit = config.fit;
    if (media instanceof HTMLVideoElement) {
      media.autoplay = true;
      media.muted = true;
      media.loop = true;
      media.playsInline = true;
    } else {
      media.alt = '';
      media.draggable = false;
    }
    layer.appendChild(media);
    return config;
  };

  const motionFor = (preset) => {
    const index = Math.max(1, Math.min(50, Number(String(preset).replace('opening-', '')) || 1));
    const family = Math.ceil(index / 5);
    const variant = ((index - 1) % 5) + 1;
    const distance = 12 + variant * 8;
    const scale = .74 + variant * .035;
    const angle = 3 + variant * 2;
    const families = {
      1: [{ opacity: 0, transform: `translateY(${distance}px)` }, { opacity: 1, transform: 'translateY(0)' }],
      2: [{ opacity: 0, transform: `translateY(-${distance}px)` }, { opacity: 1, transform: 'translateY(0)' }],
      3: [{ opacity: 0, transform: `translateX(-${distance}px)` }, { opacity: 1, transform: 'translateX(0)' }],
      4: [{ opacity: 0, transform: `translateX(${distance}px)` }, { opacity: 1, transform: 'translateX(0)' }],
      5: [{ opacity: 0, transform: `scale(${scale})` }, { opacity: 1, transform: 'scale(1)' }],
      6: [{ opacity: 0, transform: `scale(1.16) rotate(${angle}deg)` }, { opacity: 1, transform: 'scale(1) rotate(0)' }],
      7: [{ opacity: 0, filter: `blur(${4 + variant * 2}px)` }, { opacity: 1, filter: 'blur(0)' }],
      8: [{ opacity: 0, transform: `perspective(700px) rotateX(${32 + variant * 7}deg)` }, { opacity: 1, transform: 'perspective(700px) rotateX(0)' }],
      9: [{ opacity: .15, clipPath: `inset(${48 - variant * 3}% ${48 - variant * 3}% ${48 - variant * 3}% ${48 - variant * 3}%)` }, { opacity: 1, clipPath: 'inset(0 0 0 0)' }],
      10: [{ opacity: 0, transform: `translateY(${distance}px) scale(.92)` }, { opacity: 1, transform: 'translateY(-5px) scale(1.02)', offset: .72 }, { opacity: 1, transform: 'translateY(0) scale(1)' }],
    };
    return { frames: families[family], variant, index };
  };

  const playOpening = (block, value) => {
    if (!block) return;
    const config = normalizeOpening(value);
    if (config.preset === 'none') return;
    const reduced = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;
    const target = block.querySelector('.invite-cover-content') || block.querySelector(':scope > :not([data-invite-frame]):not([data-invite-opening]):not([data-decoration-id])');
    const layer = block.querySelector(':scope > [data-invite-opening]');
    if (layer) {
      layer.getAnimations?.().forEach((animation) => animation.cancel());
      layer.style.display = '';
      layer.style.opacity = String(config.opacity);
      if (!reduced) {
        layer.animate([
          { opacity: config.opacity },
          { opacity: config.opacity, offset: .7 },
          { opacity: 0 },
        ], { duration: config.duration * 1000, easing: 'ease-in-out', fill: 'forwards' });
      } else layer.style.opacity = '0';
    }
    if (!target || reduced) return;
    const motion = motionFor(config.preset === 'custom' ? 'opening-01' : config.preset);
    target.getAnimations?.().forEach((animation) => animation.cancel());
    target.animate(motion.frames, {
      duration: config.duration * 1000,
      delay: config.preset === 'custom' ? Math.min(900, config.duration * 420) : 0,
      easing: motion.index % 3 === 0 ? 'cubic-bezier(.2,.9,.25,1)' : motion.index % 3 === 1 ? 'ease-out' : 'cubic-bezier(.16,1,.3,1)',
      fill: 'both',
    });
  };

  const scanOpenings = () => {
    const pending = [];
    document.querySelectorAll('[data-opening-json]').forEach((block) => {
      let value = {};
      try { value = JSON.parse(block.dataset.openingJson || '{}'); } catch (_) { value = {}; }
      const builder = block.closest('[data-builder-renderer="1"]') !== null;
      const config = syncOpening(block, value, builder);
      if (!builder && block.dataset.blockType === 'cover' && config.preset !== 'none') pending.push([block, config]);
    });
    if (!pending.length) return;
    // The full-screen loader (cinematic-invitation-v66.js) fires this once it
    // actually steps aside, so the cover reveal plays where the guest can see
    // it instead of finishing underneath an opaque loader. That script runs
    // synchronously earlier in the document, so on pages with no loader the
    // signal may already have fired before this listener attaches -- the
    // window flag catches that case. A short timer is the fallback in case
    // that script is absent or errors before signaling at all.
    let played = false;
    const play = () => {
      if (played) return;
      played = true;
      pending.forEach(([block, config]) => playOpening(block, config));
    };
    if (window.__adanaOpeningReady) play();
    else {
      document.addEventListener('adana:opening-ready', play, { once: true });
      window.setTimeout(play, 2400);
    }
  };

  window.AdanaOpeningRuntime = { names: openingNames, normalize: normalizeOpening, syncBlock: syncOpening, play: playOpening, scan: scanOpenings };
  const scan = () => { scanFrames(); scanOpenings(); };
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', scan);
  else scan();
})();
