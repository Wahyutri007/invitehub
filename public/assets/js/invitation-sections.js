(() => {
  const reduced = matchMedia('(prefers-reduced-motion: reduce)');
  let lightbox;
  let modalGallery;
  let modalIndex = 0;
  let returnFocus;
  const modalPhoto = () => {
    const image = modalGallery.images[modalIndex];
    lightbox.querySelector('img').src = image.src;
    lightbox.querySelector('img').alt = image.alt;
    lightbox.querySelector('[data-lightbox-status]').textContent = `${modalIndex + 1} / ${modalGallery.images.length}`;
  };
  const modalStep = direction => {
    modalIndex = (modalIndex + direction + modalGallery.images.length) % modalGallery.images.length;
    modalPhoto();
  };
  const openPhoto = (gallery, index, trigger) => {
    if (!lightbox) {
      lightbox = document.createElement('dialog');
      lightbox.className = 'invitation-lightbox';
      lightbox.setAttribute('aria-label', 'Galeri kenangan');
      lightbox.innerHTML = '<button type="button" data-lightbox-close aria-label="Tutup foto">Tutup</button><img alt=""><nav aria-label="Navigasi foto"><button type="button" data-lightbox-prev aria-label="Foto sebelumnya">&#8592;</button><span data-lightbox-status aria-live="polite"></span><button type="button" data-lightbox-next aria-label="Foto berikutnya">&#8594;</button></nav>';
      document.body.append(lightbox);
      lightbox.querySelector('[data-lightbox-close]').addEventListener('click', () => lightbox.close());
      lightbox.querySelector('[data-lightbox-prev]').addEventListener('click', () => modalStep(-1));
      lightbox.querySelector('[data-lightbox-next]').addEventListener('click', () => modalStep(1));
      lightbox.addEventListener('keydown', event => {
        if (event.key === 'ArrowLeft' || event.key === 'ArrowRight') {
          event.preventDefault();
          event.stopPropagation();
          modalStep(event.key === 'ArrowLeft' ? -1 : 1);
        }
      });
      lightbox.addEventListener('close', () => {
        modalGallery.pause('dialog', false);
        returnFocus?.focus({preventScroll:true});
      });
      lightbox.addEventListener('click', event => {
        if (event.target !== lightbox) return;
        const box = lightbox.getBoundingClientRect();
        if (event.clientX < box.left || event.clientX > box.right || event.clientY < box.top || event.clientY > box.bottom) lightbox.close();
      });
    }
    modalGallery = gallery;
    modalIndex = index;
    returnFocus = trigger;
    gallery.pause('dialog', true);
    modalPhoto();
    lightbox.querySelector('nav').hidden = gallery.images.length < 2;
    lightbox.showModal();
  };

  document.querySelectorAll('[data-invitation-gallery]').forEach(container => {
    if (container.dataset.galleryReady) return;
    container.dataset.galleryReady = '1';
    const slides = [...container.querySelectorAll('[data-gallery-slide]')];
    if (!slides.length) return;
    const isBuilder = container.dataset.galleryBuilder === '1';
    const images = slides.map(slide => slide.querySelector('img'));
    const reasons = new Set();
    let index = 0;
    let timer;
    let visible = !('IntersectionObserver' in window);
    let manuallyPaused = reduced.matches || isBuilder;
    let reducedConsent = false;
    const motionBlocked = () => reduced.matches && !reducedConsent;
    const play = container.querySelector('[data-gallery-play]');
    const status = container.querySelector('[data-gallery-status]');
    const stop = () => clearTimeout(timer);
    const schedule = () => {
      stop();
      if (slides.length < 2 || manuallyPaused || motionBlocked() || !visible || document.hidden || reasons.size || isBuilder) return;
      timer = setTimeout(() => show(index + 1), 4200);
    };
    const pause = (reason, on) => {
      if (on) reasons.add(reason); else reasons.delete(reason);
      schedule();
    };
    const show = next => {
      index = (next + slides.length) % slides.length;
      container.dataset.galleryIndex = String(index);
      slides.forEach((slide, position) => {
        const offset = (position - index + slides.length) % slides.length;
        slide.dataset.position = offset === 0 ? 'active' : offset === 1 ? 'next' : offset === slides.length - 1 ? 'prev' : 'hidden';
        slide.setAttribute('aria-hidden', position === index ? 'false' : 'true');
        slide.querySelector('button').tabIndex = position === index && !isBuilder ? 0 : -1;
      });
      if (status) status.textContent = `${index + 1} / ${slides.length}`;
      schedule();
    };
    const playLabel = () => {
      if (!play) return;
      const paused = manuallyPaused || motionBlocked();
      play.textContent = paused ? 'Putar' : 'Jeda';
      play.setAttribute('aria-label', paused ? 'Putar pergantian foto' : 'Jeda pergantian foto');
      play.setAttribute('aria-pressed', paused ? 'true' : 'false');
    };
    container.querySelector('[data-gallery-prev]')?.addEventListener('click', () => show(index - 1));
    container.querySelector('[data-gallery-next]')?.addEventListener('click', () => show(index + 1));
    play?.addEventListener('click', () => {
      manuallyPaused = !manuallyPaused;
      if (!manuallyPaused && reduced.matches) reducedConsent = true;
      if (!manuallyPaused) reasons.delete('focus');
      playLabel();
      schedule();
    });
    container.addEventListener('pointerenter', event => { if (event.pointerType === 'mouse') pause('hover', true); });
    container.addEventListener('pointerleave', () => pause('hover', false));
    container.addEventListener('focusin', event => { if (event.target.matches(':focus-visible')) pause('focus', true); });
    container.addEventListener('focusout', event => { if (!container.contains(event.relatedTarget)) pause('focus', false); });
    container.addEventListener('keydown', event => {
      if (!['ArrowLeft', 'ArrowRight'].includes(event.key) || isBuilder) return;
      event.preventDefault();
      event.stopPropagation();
      show(index + (event.key === 'ArrowLeft' ? -1 : 1));
    });
    let touch;
    container.addEventListener('pointerdown', event => {
      if (event.pointerType === 'touch') touch = {x:event.clientX, y:event.clientY};
    }, {passive:true});
    container.addEventListener('pointerup', event => {
      if (!touch) return;
      const dx = event.clientX - touch.x, dy = event.clientY - touch.y;
      touch = null;
      if (Math.abs(dx) > 45 && Math.abs(dx) > Math.abs(dy)) show(index + (dx < 0 ? 1 : -1));
    }, {passive:true});
    container.addEventListener('pointercancel', () => { touch = null; });
    container.addEventListener('click', event => {
      const trigger = event.target.closest('[data-gallery-open]');
      if (!trigger) return;
      event.preventDefault();
      event.stopImmediatePropagation();
      if (!isBuilder) openPhoto({images, pause}, slides.indexOf(trigger.closest('[data-gallery-slide]')), trigger);
    }, {capture:true});
    document.addEventListener('visibilitychange', schedule);
    reduced.addEventListener('change', () => {
      reducedConsent = false;
      if (reduced.matches) manuallyPaused = true;
      playLabel();
      schedule();
    });
    window.addEventListener('pagehide', stop, {once:true});
    if ('IntersectionObserver' in window) {
      const observer = new IntersectionObserver(entries => {
        visible = entries[0].isIntersecting && entries[0].intersectionRatio >= .1;
        schedule();
      }, {threshold:.1});
      observer.observe(container);
    }
    show(0);
    playLabel();
  });

  document.addEventListener('click', event => {
    const trigger = event.target.closest('[data-source-action="scrollToGalery"],[data-source-dialog*="gallery"],[data-source-dialog*="galery"]');
    if (!trigger) return;
    const target = trigger.dataset.sourceDialog ? document.getElementById(trigger.dataset.sourceDialog) : document.querySelector('#c-galery-id,.galery_cli,[data-source-region="gallery"]');
    if (target?.closest('[data-source-region][hidden],[data-source-kind][hidden],[data-block-type][hidden]')) return;
    const gallery = target?.matches('[data-invitation-gallery]') ? target : target?.querySelector('[data-invitation-gallery]');
    if (!gallery) return;
    const visible = gallery.checkVisibility ? gallery.checkVisibility({checkVisibilityCSS:true,checkOpacity:true}) : getComputedStyle(gallery).visibility === 'visible' && gallery.getClientRects().length > 0;
    if (visible) return;
    event.preventDefault();
    event.stopImmediatePropagation();
    const marker = document.createComment('gallery-position');
    gallery.before(marker);
    const viewer = document.createElement('dialog');
    viewer.className = 'invitation-gallery-viewer';
    viewer.setAttribute('aria-label', 'Galeri kenangan');
    const close = document.createElement('button');
    close.type = 'button';
    close.textContent = 'Tutup';
    close.setAttribute('data-gallery-viewer-close', '');
    close.addEventListener('click', () => viewer.close());
    viewer.append(close, gallery);
    document.body.append(viewer);
    viewer.addEventListener('close', () => {
      marker.before(gallery);
      marker.remove();
      viewer.remove();
      trigger.focus({preventScroll:true});
    }, {once:true});
    viewer.showModal();
  }, {capture:true});
})();
