/* Adana Cinematic Invitation v6.6 */
(() => {
  const parse = (value, fallback = {}) => {
    try { const parsed = JSON.parse(value || '{}'); return parsed && typeof parsed === 'object' ? parsed : fallback; }
    catch (_) { return fallback; }
  };
  const root = document.querySelector('[data-invite-preview-root]');
  if (!root) return;
  const builder = root.dataset.builderRenderer === '1';
  const embedded = root.classList.contains('invite-embed-mode');
  const reduced = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;
  const experience = parse(root.dataset.inviteExperience, {});

  // The per-template primary/secondary colors live as inline CSS variables on
  // the <main> root, so anything appended to <body> (loader, ambient layer,
  // section dock) falls back to generic defaults instead of the template's
  // real palette. Copy them up to :root once so every body-level layer stays
  // on-brand.
  const rootStyle = getComputedStyle(root);
  const invitePrimary = rootStyle.getPropertyValue('--invite-primary').trim();
  const inviteSecondary = rootStyle.getPropertyValue('--invite-secondary').trim();
  if (invitePrimary) document.documentElement.style.setProperty('--invite-primary', invitePrimary);
  if (inviteSecondary) document.documentElement.style.setProperty('--invite-secondary', inviteSecondary);

  const motionConfig = (element) => {
    const config = parse(element.dataset.cinematicJson, {});
    return {
      family: String(config.cinematicFamily || 'fade-up'),
      intensity: Math.max(1, Math.min(5, Number(config.cinematicIntensity || 2))),
      duration: Math.max(.25, Math.min(4, Number(config.cinematicDuration || .82))),
      delay: Math.max(0, Math.min(4, Number(config.cinematicDelay || 0))),
      parallax: Math.max(0, Math.min(40, Number(config.cinematicParallax || 0))),
    };
  };
  const prepareMotion = (element) => {
    const config = motionConfig(element);
    if (config.family === 'none') {
      element.dataset.cinematicFamily = 'none';
      element.classList.remove('cinematic-pending');
      element.classList.add('is-cinematic-visible');
      return config;
    }
    element.dataset.cinematicFamily = config.family;
    element.style.setProperty('--cinematic-intensity', String(config.intensity));
    element.style.setProperty('--cinematic-distance', `${10 + (config.intensity * 5)}px`);
    element.style.setProperty('--cinematic-scale', String(1 - (.008 * config.intensity)));
    element.style.setProperty('--cinematic-duration', `${config.duration}s`);
    element.style.setProperty('--cinematic-delay', `${config.delay}s`);
    element.classList.add('cinematic-pending');
    return config;
  };
  const playMotion = (element) => {
    if (!element) return;
    prepareMotion(element);
    element.classList.remove('is-cinematic-visible');
    void element.offsetWidth;
    requestAnimationFrame(() => element.classList.add('is-cinematic-visible'));
  };
  const motionElements = [...root.querySelectorAll('[data-cinematic-json]')];
  motionElements.forEach(prepareMotion);
  document.documentElement.classList.add('cinematic-ready');
  if (reduced || builder || !('IntersectionObserver' in window)) motionElements.forEach((element) => element.classList.add('is-cinematic-visible'));
  else {
    const observer = new IntersectionObserver((entries) => entries.forEach((entry) => {
      if (entry.isIntersecting) {
        entry.target.classList.add('is-cinematic-visible');
        observer.unobserve(entry.target);
      }
    }), { rootMargin: '0px 0px -8% 0px', threshold: .12 });
    motionElements.forEach((element) => observer.observe(element));
  }

  const slideFamilies = [
    'rumah-gadang', 'awan', 'batik-kawung', 'batik-parang', 'gunungan',
    'tirai', 'gelombang', 'kelopak', 'geometris', 'cahaya',
  ];
  const slideDirections = ['center', 'left', 'right', 'up', 'down', 'in', 'out'];
  const slideTransitionConfig = (element, override = {}) => {
    const stored = parse(element?.dataset?.cinematicJson, {});
    const config = { ...stored, ...(override && typeof override === 'object' ? override : {}) };
    const family = slideFamilies.includes(String(config.family || config.slideTransitionFamily))
      ? String(config.family || config.slideTransitionFamily)
      : 'none';
    const direction = slideDirections.includes(String(config.direction || config.slideTransitionDirection))
      ? String(config.direction || config.slideTransitionDirection)
      : 'center';
    return {
      id: String(config.id || config.slideTransition || 'none'),
      family,
      direction,
      variant: Math.max(0, Math.min(10, Number(config.variant || config.slideTransitionVariant || 0))),
      duration: Math.max(.7, Math.min(2.4, Number(config.duration || config.slideTransitionDuration || 1.18))),
    };
  };
  let slideTransitionLayer = null;
  let slideTransitionTimer = 0;
  let slideTransitionTarget = null;
  const ensureSlideTransitionLayer = () => {
    if (slideTransitionLayer?.isConnected) return slideTransitionLayer;
    slideTransitionLayer = document.createElement('div');
    slideTransitionLayer.className = 'invite-slide-transition-v70';
    slideTransitionLayer.setAttribute('aria-hidden', 'true');
    for (let index = 0; index < 6; index += 1) slideTransitionLayer.append(document.createElement('i'));
    document.body.append(slideTransitionLayer);
    return slideTransitionLayer;
  };
  const playSlideTransition = (element, override = {}) => {
    const config = slideTransitionConfig(element, override);
    if (reduced || config.id === 'none' || config.family === 'none') return;
    const layer = ensureSlideTransitionLayer();
    const targetStyle = element ? getComputedStyle(element) : rootStyle;
    const background = targetStyle.backgroundColor;
    const accent = targetStyle.getPropertyValue('--block-accent').trim()
      || targetStyle.getPropertyValue('--invite-primary').trim()
      || invitePrimary
      || '#8b6b3f';
    layer.dataset.family = config.family;
    layer.dataset.direction = config.direction;
    layer.dataset.variant = String(config.variant);
    layer.style.setProperty('--slide-duration', config.duration + 's');
    layer.style.setProperty('--slide-color', background && background !== 'rgba(0, 0, 0, 0)' ? background : '#f8f5ef');
    layer.style.setProperty('--slide-accent', accent);
    if (slideTransitionTarget && slideTransitionTarget !== element) {
      slideTransitionTarget.classList.remove('is-slide-transition-target');
    }
    slideTransitionTarget = element || null;
    if (slideTransitionTarget) {
      slideTransitionTarget.style.setProperty('--slide-reveal-duration', config.duration + 's');
      slideTransitionTarget.classList.remove('is-slide-transition-target');
      void slideTransitionTarget.offsetWidth;
      slideTransitionTarget.classList.add('is-slide-transition-target');
    }
    layer.classList.remove('is-playing');
    void layer.offsetWidth;
    layer.classList.add('is-playing');
    window.clearTimeout(slideTransitionTimer);
    slideTransitionTimer = window.setTimeout(() => {
      layer.classList.remove('is-playing');
      slideTransitionTarget?.classList.remove('is-slide-transition-target');
      slideTransitionTarget = null;
    }, (config.duration * 1000) + 260);
  };
  const syncSlideTransition = (element, style = {}) => {
    if (!element) return;
    const current = parse(element.dataset.cinematicJson, {});
    element.dataset.cinematicJson = JSON.stringify({
      ...current,
      slideTransition: style.slideTransition || 'none',
      slideTransitionFamily: style.slideTransitionFamily || 'none',
      slideTransitionVariant: Number(style.slideTransitionVariant || 0),
      slideTransitionDirection: style.slideTransitionDirection || 'center',
      slideTransitionDuration: Number(style.slideTransitionDuration || 1.18),
    });
  };
  window.AdanaSlideTransitionRuntime = {
    config: slideTransitionConfig,
    syncBlock: syncSlideTransition,
    play: playSlideTransition,
  };

  if (!builder && !reduced && !root.classList.contains('catalog-template-thumbnail') && 'IntersectionObserver' in window) {
    const transitionObserver = new IntersectionObserver((entries) => entries.forEach((entry) => {
      if (!entry.isIntersecting) return;
      transitionObserver.unobserve(entry.target);
      playSlideTransition(entry.target);
    }), { threshold: .38, rootMargin: '-8% 0px -18% 0px' });
    motionElements.slice(1).forEach((element) => {
      if (slideTransitionConfig(element).id !== 'none') transitionObserver.observe(element);
    });
  }

  if (!reduced) {
    let ticking = false;
    const parallax = () => {
      const viewport = window.innerHeight || 800;
      motionElements.forEach((element) => {
        const config = motionConfig(element);
        if (!config.parallax || builder) return;
        const rect = element.getBoundingClientRect();
        const progress = Math.max(-1, Math.min(1, ((rect.top + rect.height / 2) - viewport / 2) / viewport));
        element.style.setProperty('--cinematic-parallax-y', `${Math.round(progress * config.parallax)}px`);
        const content = element.querySelector(':scope > :not(.invite-decoration):not([data-invite-frame]):not([data-invite-opening])');
        if (content) content.style.translate = `0 var(--cinematic-parallax-y)`;
      });
      ticking = false;
    };
    window.addEventListener('scroll', () => { if (!ticking) { ticking = true; requestAnimationFrame(parallax); } }, { passive: true });
    parallax();
  }

  // Content entrance motion (the per-block "opening" playback handled by
  // invitation-special-assets.js) waits for this signal instead of firing on
  // a blind timer, so the cover only reveals itself once the full-screen
  // loader has actually stepped aside.
  const announceReady = () => {
    // Set synchronously so a listener attaching *after* this call (e.g. a
    // sibling script deferring its own setup to DOMContentLoaded) can still
    // detect readiness instead of only relying on catching the live event.
    window.__adanaOpeningReady = true;
    document.dispatchEvent(new CustomEvent('adana:opening-ready'));
  };

  const makeLoader = () => {
    const style = String(experience.loaderStyle || 'none');
    if (builder || embedded || style === 'none') { announceReady(); return; }
    const duration = Math.max(.3, Math.min(8, Number(experience.loaderDuration || 1.2)));
    const names = root.querySelector('.block-type-cover h1')?.textContent?.trim() || 'Undangan';
    const mark = (names.split(/\s*&\s*|\s+/).filter(Boolean).slice(0, 2).map((part) => part[0]).join('').toUpperCase() || 'A').replace(/[<>]/g, '');
    const safeNames = names.replace(/[<>]/g, '');
    const safeText = String(experience.loaderText || 'Membuka undangan').replace(/[<>]/g, '');
    const loader = document.createElement('div');
    loader.className = 'invite-loader-v66';
    loader.dataset.loaderStyle = style;
    loader.setAttribute('role', 'status');
    loader.setAttribute('aria-live', 'polite');
    loader.innerHTML = `<div class="invite-loader-curtain" aria-hidden="true"><i></i><i></i></div><div class="invite-loader-inner"><div class="invite-loader-mark"><svg class="invite-loader-ring" viewBox="0 0 100 100" aria-hidden="true"><circle cx="50" cy="50" r="45"></circle></svg><i class="invite-loader-petal" aria-hidden="true"></i><i class="invite-loader-petal" aria-hidden="true"></i><i class="invite-loader-petal" aria-hidden="true"></i><span class="invite-loader-mark-text">${mark}</span></div><div class="invite-loader-copy"><strong>${safeNames}</strong><small>${safeText}</small></div><div class="invite-loader-meter"><span class="invite-loader-progress"><i></i></span><b class="invite-loader-percent">0<small>%</small></b></div></div>`;
    document.body.append(loader);
    document.body.classList.add('cinematic-loading');
    const bar = loader.querySelector('.invite-loader-progress > i');
    const percent = loader.querySelector('.invite-loader-percent');
    const ring = loader.querySelector('.invite-loader-ring circle');
    const ringLength = 2 * Math.PI * 45;
    if (ring) { ring.style.strokeDasharray = String(ringLength); ring.style.strokeDashoffset = String(ringLength); }
    const started = performance.now();
    const update = (now) => {
      const progress = Math.min(1, (now - started) / (duration * 1000));
      const pct = Math.round(progress * 100);
      if (bar) bar.style.width = `${pct}%`;
      if (percent) percent.firstChild.textContent = String(pct);
      if (ring) ring.style.strokeDashoffset = String(ringLength * (1 - progress));
      if (progress < 1) requestAnimationFrame(update);
      else window.setTimeout(() => {
        loader.classList.add('is-done');
        document.body.classList.remove('cinematic-loading');
        announceReady();
        window.setTimeout(() => loader.remove(), style === 'curtain' ? 980 : 640);
      }, 160);
    };
    requestAnimationFrame(update);
  };
  makeLoader();

  const makeAmbient = () => {
    const effect = String(experience.ambientEffect || 'none');
    // Ambient stays off on the editing canvas (it would fight drag & drop) but
    // runs inside the preview iframe, otherwise picking an effect shows nothing.
    if (builder || reduced || effect === 'none') return;
    const layer = document.createElement('div');
    layer.className = `invite-ambient-layer is-${effect}`;
    for (let index = 0; index < 18; index += 1) {
      const particle = document.createElement('i');
      particle.style.left = `${(index * 37) % 101}%`;
      particle.style.setProperty('--ambient-duration', `${8 + (index % 7)}s`);
      particle.style.setProperty('--ambient-delay', `${-1 * (index % 9)}s`);
      particle.style.setProperty('--ambient-drift', `${-36 + ((index * 17) % 72)}px`);
      layer.append(particle);
    }
    document.body.append(layer);
  };
  makeAmbient();

  const makeMapReveal = () => {
    const cards = [...root.querySelectorAll('.block-type-map .map-card')];
    if (!cards.length) return;
    cards.forEach((card) => {
      if (card.querySelector('.map-pin')) return;
      const ping = document.createElement('i'); ping.className = 'map-pin-ping'; ping.setAttribute('aria-hidden', 'true');
      const pin = document.createElement('i'); pin.className = 'map-pin'; pin.setAttribute('aria-hidden', 'true');
      card.prepend(ping); card.prepend(pin);
    });
    if (builder || reduced || !('IntersectionObserver' in window)) { cards.forEach((card) => card.classList.add('is-map-open')); return; }
    const observer = new IntersectionObserver((entries) => entries.forEach((entry) => {
      if (!entry.isIntersecting) return;
      entry.target.classList.add('is-map-open');
      observer.unobserve(entry.target);
    }), { threshold: .32, rootMargin: '0px 0px -6% 0px' });
    cards.forEach((card) => observer.observe(card));
  };
  makeMapReveal();

  const makeDock = () => {
    const style = String(experience.navigationStyle || 'none');
    if (builder || embedded || style === 'none') return;
    const preferred = [
      ['cover', 'Awal', 'AW'], ['events', 'Acara', 'AC'], ['gallery', 'Galeri', 'GL'],
      ['map', 'Lokasi', 'LO'], ['rsvp', 'RSVP', 'RS'], ['gifts', 'Gift', 'GF'], ['comments', 'Ucapan', 'UC'],
    ];
    const links = [];
    preferred.forEach(([type, label, short]) => {
      let section = root.querySelector(`[data-block-type="${type}"]`);
      if (!section && type === 'gallery') section = root.querySelector('[data-block-type^="photo-"]');
      if (!section || section.hidden) return;
      section.id ||= `invite-nav-${type}`;
      links.push({ section, label, short });
    });
    if (links.length < 2) return;
    const nav = document.createElement('nav');
    nav.className = `invite-section-dock${style === 'minimal' ? ' is-minimal' : ''}`;
    nav.setAttribute('aria-label', 'Navigasi undangan');
    links.forEach(({ section, label, short }) => {
      const link = document.createElement('a');
      link.href = `#${section.id}`; link.textContent = label; link.dataset.short = short;
      nav.append(link);
    });
    document.body.append(nav); root.classList.add('has-section-dock');
    const observer = new IntersectionObserver((entries) => entries.forEach((entry) => {
      if (!entry.isIntersecting) return;
      [...nav.querySelectorAll('a')].forEach((link) => link.classList.toggle('is-active', link.hash === `#${entry.target.id}`));
    }), { threshold: .35 });
    links.forEach(({ section }) => observer.observe(section));
  };
  makeDock();
  root.classList.add(`music-style-${String(experience.musicStyle || 'disc')}`);

  document.querySelectorAll('[data-gift-confirmation-type]').forEach((select) => {
    const form = select.closest('form');
    const sync = () => {
      const physical = select.value === 'physical';
      const transferFields = form?.querySelector('[data-gift-transfer-fields]');
      const physicalFields = form?.querySelector('[data-gift-physical-fields]');
      if (transferFields) transferFields.hidden = physical;
      if (physicalFields) physicalFields.hidden = !physical;
    };
    select.addEventListener('change', sync); sync();
  });

  document.querySelectorAll('[data-download-calendar]').forEach((button) => button.addEventListener('click', () => {
    const date = String(button.dataset.calendarDate || '').replace(/-/g, '');
    if (!/^\d{8}$/.test(date)) return;
    const end = new Date(`${button.dataset.calendarDate}T00:00:00`); end.setDate(end.getDate() + 1);
    const endDate = `${end.getFullYear()}${String(end.getMonth() + 1).padStart(2, '0')}${String(end.getDate()).padStart(2, '0')}`;
    const escapeIcs = (value) => String(value || '').replace(/([,;\\])/g, '\\$1').replace(/\n/g, '\\n');
    const content = ['BEGIN:VCALENDAR','VERSION:2.0','PRODID:-//Adana Invitation//ID','BEGIN:VEVENT',`DTSTART;VALUE=DATE:${date}`,`DTEND;VALUE=DATE:${endDate}`,`SUMMARY:${escapeIcs(button.dataset.calendarTitle)}`,`DESCRIPTION:${escapeIcs(button.dataset.calendarDescription)}`,`LOCATION:${escapeIcs(button.dataset.calendarLocation)}`,'END:VEVENT','END:VCALENDAR'].join('\r\n');
    const link = document.createElement('a'); link.href = URL.createObjectURL(new Blob([content], { type: 'text/calendar;charset=utf-8' })); link.download = 'undangan-acara.ics'; link.click(); URL.revokeObjectURL(link.href);
  }));

  document.querySelectorAll('[data-invite-qr]').forEach((target) => {
    if (!window.QRCode || target.children.length) return;
    new window.QRCode(target, { text: target.dataset.qrValue || location.href, width: 164, height: 164, colorDark: '#172225', colorLight: '#ffffff', correctLevel: window.QRCode.CorrectLevel.H });
  });
  document.querySelectorAll('[data-download-qr]').forEach((button) => button.addEventListener('click', () => {
    const card = button.closest('.guest-qr-card');
    const canvas = card?.querySelector('canvas'); const image = card?.querySelector('[data-invite-qr] img');
    const href = canvas?.toDataURL('image/png') || image?.src;
    if (!href) return;
    const link = document.createElement('a'); link.href = href; link.download = 'qr-tamu.png'; link.click();
  }));

  window.addEventListener('message', (event) => {
    if (event.data?.type !== 'adana-v66-preview-motion') return;
    const target = root.querySelector(`[data-block-uid="${CSS.escape(String(event.data.uid || ''))}"]`);
    playMotion(target);
  });
  document.querySelectorAll('[data-v66-preview-motion]').forEach((button) => button.addEventListener('click', () => {
    const bridge = window.AdanaBuilderBridge;
    const block = bridge?.selectedBlock?.();
    const frame = document.querySelector('[data-v44-preview-frame]');
    if (block && frame?.contentWindow) frame.contentWindow.postMessage({ type: 'adana-v66-preview-motion', uid: block.uid }, location.origin);
  }));
})();
