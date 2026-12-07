/* The captured design keeps its artwork; these interactions run only on this site. */
(() => {
  const layout = document.querySelector('.dynamic-layout');
  if (!layout) return;
  const root = document.documentElement;
  const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;
  root.classList.add('ow-preview');
  if (layout.classList.contains('ow-legacy')) root.classList.add('ow-legacy-preview');
  const syncOpening = () => {
    const opened = root.classList.contains('source-preview-open') || document.body.dataset.sourceBuilder === '1';
    layout.querySelector('.dl-desktop')?.classList.toggle('dl-opened',opened);
  };
  syncOpening();
  const openingObserver = new MutationObserver(syncOpening);
  openingObserver.observe(root,{attributes:true,attributeFilter:['class']});
  window.addEventListener('pagehide', () => openingObserver.disconnect(), {once:true});

  const coverCanvases = [...layout.querySelectorAll('[data-source-cover] > .wb-ratiobox')].map(canvas => {
    const children = canvas.querySelector(':scope > .wb-children');
    const height = children?.style.height.endsWith('px') ? parseFloat(children.style.height) : 0;
    const width = children?.style.width.endsWith('px') ? parseFloat(children.style.width) : 390;
    return {canvas,height,width};
  }).filter(item => item.height > 0);
  const fitColumn = () => {
    const available = Math.min(root.clientWidth, window.innerWidth);
    const scale = Math.min(1, available / 390);
    const coverHeight = window.innerHeight / scale;
    layout.style.setProperty('--ow-preview-scale', String(scale));
    layout.style.setProperty('--ow-cover-height', `${coverHeight}px`);
    coverCanvases.forEach(({canvas,height,width}) => {
      const fit = Math.min(1,coverHeight / height);
      canvas.style.setProperty('--wb-gs',String(fit));
      canvas.style.setProperty('--wb-hr',`${height * fit}px`);
      canvas.style.setProperty('--wb-gx',`${(390-width * fit)/2}px`);
      canvas.style.setProperty('--wb-gt','0px');
    });
  };
  fitColumn();
  window.addEventListener('resize', fitColumn, {passive:true});
  layout.querySelectorAll('[data-source-cover]').forEach(cover => {
    const canvas = cover.querySelector('[data-type="canvas"]');
    if (canvas) cover.style.backgroundColor = getComputedStyle(canvas).backgroundColor;
  });
  layout.querySelectorAll('[data-open-invite]').forEach(button => {
    if (!button.matches('button,input')) button.addEventListener('keydown', event => {
      if (event.key === ' ') {event.preventDefault();button.click();}
    });
  });
  layout.querySelectorAll('.image-block img').forEach(image => {
    const complete = () => {
      image.classList.remove('is-loading');
      image.closest('.image-block')?.querySelector('.image-block__loading')?.remove();
    };
    if (image.complete) complete();
    else {image.addEventListener('load',complete,{once:true});image.addEventListener('error',complete,{once:true});}
  });
  layout.querySelectorAll('[data-ow-scroll],[data-source-dialog]').forEach(control => {
    if (!control.matches('a,button,input')) {
      control.tabIndex = 0;
      control.setAttribute('role','button');
    }
    control.addEventListener('keydown',event => {
      if (control.matches('button,input')) return;
      if (event.key === ' ' || event.key === 'Enter' && !control.matches('a')) {
        event.preventDefault();control.click();
      }
    });
  });
  layout.addEventListener('click',event => {
    const control = event.target.closest('[data-ow-scroll]');
    if (!control) return;
    const key = control.dataset.owScroll.trim().replace(/^#/,'');
    let target = layout.querySelector(`[data-block-id="${CSS.escape(key)}"]`);
    if (!target) {
      const kind = /rsvp|kehadiran|attendance/i.test(key) ? 'rsvp'
        : /ucapan|wish|comment/i.test(key) ? 'comments'
        : /galer|gallery/i.test(key) ? 'gallery'
        : /gift|hadiah/i.test(key) ? 'gifts'
        : /acara|event|map/i.test(key) ? 'events'
        : /home|intro|cover/i.test(key) ? 'intro' : null;
      if (kind) target = layout.querySelector(`[data-source-kind="${kind}"]`);
    }
    if (target) {event.preventDefault();target.scrollIntoView({behavior:reduced?'instant':'smooth',block:'start'});}
  });

  const animated = layout.querySelectorAll('.wow,.animate__animated,[data-ow-animation]');
  if (reduced || !('IntersectionObserver' in window)) {
    animated.forEach(node => node.classList.add('ow-animation-visible'));
  } else {
    const observer = new IntersectionObserver(entries => entries.forEach(entry => {
      if (!entry.isIntersecting) return;
      entry.target.classList.add('ow-animation-visible');
      observer.unobserve(entry.target);
    }), {threshold:0.01});
    animated.forEach(node => observer.observe(node));
    window.addEventListener('pagehide', () => observer.disconnect(), {once:true});
  }

  const audio = layout.querySelector('#playAudio');
  const music = layout.querySelector('.dl-music-btn');
  const musicState = () => {
    music?.classList.toggle('off', !audio || audio.paused);
    music?.classList.toggle('on', Boolean(audio && !audio.paused));
  };
  music?.addEventListener('click', event => event.preventDefault());
  audio?.addEventListener('play', musicState);
  audio?.addEventListener('pause', musicState);
  musicState();

  const countdowns = [...layout.querySelectorAll('[data-type="countdown"],[data-ow-date="countdown"]')];
  const deadline = Date.parse(document.body.dataset.sourceCountdown || '');
  if (countdowns.length && Number.isFinite(deadline)) {
    const amounts = countdowns.map(node => {
      let fields = [...node.querySelectorAll('[data-source-countdown],[data-countdown-part],.wb-countdown__value,.countdown-value,.countdown-number')];
      if (fields.length !== 4) fields = [...node.querySelectorAll('*')].filter(child => !child.childElementCount && /^\d+$/.test(child.textContent.trim())).slice(0,4);
      if (fields.length !== 4) {
        const wrapper = document.createElement('div');
        wrapper.className = 'ow-countdown';
        fields = ['Hari','Jam','Menit','Detik'].map(label => {
          const unit = document.createElement('div');
          const value = document.createElement('span');
          const word = document.createElement('span');
          value.className = 'ow-countdown-value';
          word.textContent = label;
          unit.append(value,word);wrapper.append(unit);
          return value;
        });
        node.replaceChildren(wrapper);
      }
      return fields;
    });
    const updateCountdown = () => {
      const seconds = Math.max(0, Math.floor((deadline - Date.now()) / 1000));
      const values = [Math.floor(seconds/86400),Math.floor(seconds%86400/3600),Math.floor(seconds%3600/60),seconds%60];
      amounts.forEach(fields => fields.forEach((field,index) => {field.textContent = String(values[index]).padStart(2,'0');}));
    };
    updateCountdown();
    const timer = setInterval(updateCountdown,1000);
    window.addEventListener('pagehide', () => clearInterval(timer), {once:true});
  }

  const photographs = [...layout.querySelectorAll('[data-ow-gallery] img,.ow-gallery-grid img,[data-type="grid"] img,[data-type="gallery"] img')];
  const gallery = document.querySelector('.source-gallery-dialog');
  if (gallery && photographs.length) {
    const image = gallery.querySelector('img');
    let selected = 0;
    let opener;
    const status = document.createElement('p');
    status.className = 'ow-gallery-status';
    status.setAttribute('aria-live','polite');
    gallery.append(status);
    const showPhoto = index => {
      selected = (index + photographs.length) % photographs.length;
      const photograph = photographs[selected];
      image.src = photograph.currentSrc || photograph.src;
      image.alt = photograph.alt || 'Foto galeri';
      status.textContent = `${selected + 1} / ${photographs.length}`;
    };
    const openPhoto = (index,target) => {
      opener = target;
      showPhoto(index);
      if (!gallery.open) gallery.showModal();
    };
    photographs.forEach((photograph,index) => {
      const target = photograph.closest('a,button') || photograph;
      target.tabIndex = 0;
      if (!target.matches('button')) target.setAttribute('role','button');
      target.setAttribute('aria-label', `Buka foto galeri${photograph.alt ? ': ' + photograph.alt : ''}`);
      target.addEventListener('click', event => {
        event.preventDefault();event.stopImmediatePropagation();openPhoto(index,target);
      }, true);
      target.addEventListener('keydown', event => {
        if (event.key !== 'Enter' && event.key !== ' ') return;
        event.preventDefault();event.stopImmediatePropagation();openPhoto(index,target);
      });
    });
    for (const [direction,label,symbol] of [[-1,'Foto sebelumnya','‹'],[1,'Foto berikutnya','›']]) {
      const button = document.createElement('button');
      button.type = 'button';
      button.className = `ow-gallery-nav ${direction < 0 ? 'ow-gallery-prev' : 'ow-gallery-next'}`;
      button.setAttribute('aria-label',label);
      button.textContent = symbol;
      button.hidden = photographs.length < 2;
      button.addEventListener('click', () => showPhoto(selected + direction));
      gallery.append(button);
    }
    gallery.addEventListener('keydown', event => {
      if (event.key !== 'ArrowLeft' && event.key !== 'ArrowRight') return;
      event.preventDefault();event.stopPropagation();
      showPhoto(selected + (event.key === 'ArrowRight' ? 1 : -1));
    });
    gallery.addEventListener('close', () => opener?.focus({preventScroll:true}));
  }

  // Vue only rendered the active demo panel. Keep its other controls local.
  layout.querySelectorAll('.gift-widget .gw').forEach((widget,widgetIndex) => {
    const tablist = widget.querySelector('.gw__tabs');
    const tabs = [...widget.querySelectorAll('.gw__tab')];
    const original = widget.querySelector('.gw__panel');
    const initial = Math.max(0,tabs.findIndex(tab => tab.classList.contains('is-active')));
    if (!original || !tabs.length) return;
    tablist?.setAttribute('role','tablist');
    const panels = tabs.map((tab,index) => {
      const panel = index === initial ? original : original.cloneNode(false);
      panel.id = `ow-gift-${widgetIndex}-${index}`;
      panel.setAttribute('role','tabpanel');
      tab.setAttribute('role','tab');
      tab.setAttribute('aria-controls',panel.id);
      if (panel !== original) {
        panel.dataset.owGiftPreview = '';
        panel.textContent = 'Ini contoh undangan. Detail hadiah dapat diisi oleh pemilik undangan.';
        widget.append(panel);
      }
      return panel;
    });
    const select = index => tabs.forEach((tab,position) => {
      const active = position === index;
      tab.classList.toggle('is-active',active);
      tab.setAttribute('aria-selected',String(active));
      panels[position].hidden = !active;
    });
    select(initial);
    tabs.forEach((tab,index) => tab.addEventListener('click',event => {event.preventDefault();select(index);}));
    widget.querySelectorAll('.gw__bank').forEach(bank => {
      bank.classList.add('rek_body');
      bank.querySelector('.gw__bank-num span')?.classList.add('no_rek');
      bank.querySelectorAll('.gw__copy').forEach(button => {button.dataset.sourceCopy = '';});
    });
    widget.querySelectorAll('.gw__qrbtn').forEach(button => button.addEventListener('click',event => {
      event.preventDefault();
      const notice = document.querySelector('.source-preview-notice');
      if (!notice) return;
      notice.textContent = 'Ini contoh undangan. Kode QR dapat diisi pada data hadiah.';
      notice.hidden = false;
    }));
  });
})();
