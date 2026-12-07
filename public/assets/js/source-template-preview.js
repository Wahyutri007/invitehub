/* Local interactions only. The captured demonstration never posts to its source. */
(() => {
  const root = document.documentElement;
  const cover = document.querySelector('[data-source-cover]');
  const content = document.querySelector('[data-source-content]');
  const audio = document.querySelector('#playAudio');
  const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const builder = document.body.dataset.sourceBuilder === '1';
  const notice = document.querySelector('.source-preview-notice');
  let noticeTimer;
  let opened = false;
  let scrolling = false;
  let scrollTimer;
  const slidesRoot = document.querySelector('[data-source-slides]');
  const slides = slidesRoot ? [...content.querySelectorAll(':scope > .page1')] : [];
  const slideMenu = [...document.querySelectorAll('.splide-menu .splide__slide')].map((item, index) => {
    const key = item.dataset.sourceSlideTarget;
    const target = key ? slides.find(slide => slide.dataset.sourceSlideKey === key) : slides[Math.max(0,index-1)];
    item.hidden = !target;
    return {item, target, opening:index === 0};
  });
  let slideIndex = 0;
  let slideTimer;
  const photoCarousels = [...document.querySelectorAll('.splide:not(.splide-menu)')].map(node => {
    const photos = [...(node.querySelector('.splide__list')?.children || [])].filter(item => item.classList.contains('splide__slide'));
    if (!photos.length) return null;
    node.classList.add('source-photo-carousel');
    const select = index => photos.forEach((photo, i) => {
      photo.classList.toggle('source-photo-slide-active', i === index);
      photo.inert = i !== index;
      photo.setAttribute('aria-hidden', String(i !== index));
    });
    select(0);
    return {photos, select, timer: null};
  }).filter(Boolean);
  const selectSlide = index => {
    slideIndex = Math.max(0,Math.min(slides.length-1,index));
    slides.forEach((slide,i)=>{
      slide.style.transform=`translateY(${-slideIndex*100}%)`;
      slide.inert=i!==slideIndex;
      slide.setAttribute('aria-hidden',String(i!==slideIndex));
      if(i===slideIndex)slide.querySelectorAll('[data-aos]').forEach(n=>n.classList.add('aos-animate'));
    });
    slideMenu.forEach(({item,target,opening}) => item.classList.toggle('is-active', !opening && target === slides[slideIndex]));
    slidesRoot.dataset.activeSlide=String(slideIndex);
  };
  const announce = message => {
    clearTimeout(noticeTimer);
    notice.textContent = message;
    notice.hidden = false;
    noticeTimer = setTimeout(() => { notice.hidden = true; }, 3500);
  };
  if (content) content.inert = !builder;
  document.querySelectorAll('[data-aos]').forEach(node => node.classList.add('aos-init'));
  const observer = new IntersectionObserver(entries => entries.forEach(entry => {
    if (entry.isIntersecting) entry.target.classList.add('aos-animate');
  }), {threshold: .05});
  document.querySelectorAll('[data-aos]').forEach(node => observer.observe(node));
  cover?.querySelectorAll('[data-aos]').forEach(node => node.classList.add('aos-animate'));
  cover?.querySelectorAll('img').forEach(node => { node.loading = 'eager'; });
  let musicControl = document.querySelector('#mute,#music_1,#icon-music,[data-source-action="playMusic"],[data-source-action="playMusik"]');
  if (!musicControl && audio?.querySelector('source[src],source[data-src]') || !musicControl && audio?.getAttribute('src')) {
    musicControl = document.createElement('button');
    musicControl.type = 'button';
    musicControl.className = 'source-music-control';
    musicControl.textContent = '♫';
    document.body.append(musicControl);
  }
  if (musicControl) musicControl.dataset.sourceMusicToggle = '';
  const musicState = () => {
    musicControl?.setAttribute('aria-pressed', String(audio && !audio.paused));
    musicControl?.setAttribute('aria-label', audio?.paused ? 'Putar musik' : 'Jeda musik');
  };
  let playIntent = 0;
  const pause = () => { playIntent++; audio?.pause(); };
  const play = () => {
    if (!audio || !opened || builder) return;
    const intent = ++playIntent;
    audio.play().then(() => { if (intent !== playIntent || document.hidden) audio.pause(); })
      .catch(() => { if (intent === playIntent) announce('Musik belum dapat diputar. Ketuk tombol musik untuk mencoba lagi.'); });
  };
  audio?.addEventListener('play', musicState);
  audio?.addEventListener('pause', musicState);
  const musicFailed = () => { pause(); musicState(); if(opened)announce('Musik belum dapat diputar. Ketuk tombol musik untuk mencoba lagi.'); };
  audio?.addEventListener('error',musicFailed);
  audio?.querySelectorAll('source').forEach(source=>source.addEventListener('error',musicFailed));
  const open = async (event, autoplay = true) => {
    event?.preventDefault();
    if(builder)return;
    if (opened) return;
    opened = true;
    if (autoplay) play();
    if (autoplay && !reduced && cover?.animate) await cover.animate([{opacity:1,transform:'translateY(0)'},{opacity:0,transform:'translateY(100%)'}], {duration:500,easing:'ease-in'}).finished.catch(()=>{});
    if (cover) cover.hidden = true;
    if (content) content.inert = false;
    root.classList.replace('source-preview-closed','source-preview-open');
    document.body.style.overflow = 'auto';
    if(slides.length){
      root.classList.add('source-preview-slides');
      document.querySelector('#menu_btn_1')?.style.setProperty('display','block');
      selectSlide(0);
      if(!reduced)slideTimer=setInterval(()=>selectSlide((slideIndex+1)%slides.length),8000);
    }
    window.scrollTo(0,0);
    if (!reduced && !builder) photoCarousels.forEach(carousel => {
      if (carousel.photos.length < 2) return;
      let index = 0;
      carousel.timer = setInterval(() => carousel.select(index = (index + 1) % carousel.photos.length), 5000);
    });
    content?.querySelectorAll('[data-aos]').forEach(node => {
      const box = node.getBoundingClientRect();
      if (box.top < innerHeight && box.bottom > 0) node.classList.add('aos-animate');
    });
  };
  document.querySelectorAll('[data-open-invite]').forEach(button => button.addEventListener('click',open));
  const toggleMusic = () => { if (audio?.paused) play(); else pause(); };
  musicControl?.addEventListener('click',toggleMusic);
  musicState();
  const scrollTo = selector => {
    const target = document.querySelector(selector);
    const dialog = target?.closest('dialog');
    if (dialog && !dialog.open) dialog.showModal();
    const index = slides.indexOf(target?.closest('.page1'));
    if (index >= 0) { clearInterval(slideTimer); selectSlide(index); }
    else target?.scrollIntoView({behavior:reduced?'instant':'smooth',block:'start'});
  };
  const actions = {scrollToHome:()=>scrollTo('#page,#page1'),scrollToUcapan:()=>scrollTo('#push_ucapan,.kehadiran_cli'),scrollToGalery:()=>scrollTo('#c-galery-id,.galery_cli'),scrollToMap:()=>scrollTo('.map_id2,.data_acara_cli'),playMusic:toggleMusic,playMusik:toggleMusic,muteMusic:toggleMusic};
  document.querySelectorAll('[data-source-action]').forEach(node => {
    if (node === musicControl) return;
    node.tabIndex = 0; node.setAttribute('role','button');
    node.addEventListener('click',()=>actions[node.dataset.sourceAction]?.());
    node.addEventListener('keydown',event=>{if(event.key==='Enter'||event.key===' '){event.preventDefault();node.click();}});
  });
  if (musicControl) { musicControl.tabIndex=0; musicControl.setAttribute('role','button'); musicControl.addEventListener('keydown',event=>{if(event.key==='Enter'||event.key===' '){event.preventDefault();toggleMusic();}}); }
  const stopBackgroundMedia = () => { pause(); clearInterval(slideTimer); clearInterval(scrollTimer); photoCarousels.forEach(carousel => clearInterval(carousel.timer)); scrolling=false; };
  window.addEventListener('pagehide',stopBackgroundMedia);
  document.addEventListener('visibilitychange',()=>{if(document.hidden)stopBackgroundMedia();});
  const countdownDate = Date.parse(document.body.dataset.sourceCountdown || '');
  const countdowns = [...document.querySelectorAll('.simply-countdown')];
  if (Number.isFinite(countdownDate)) {
    const updateCountdown = () => {
      let remaining = Math.max(0,Math.floor((countdownDate-Date.now())/1000));
      const values = [Math.floor(remaining/86400),Math.floor(remaining%86400/3600),Math.floor(remaining%3600/60),remaining%60];
      countdowns.forEach(node => {
        if (!node.childElementCount) ['Hari','Jam','Menit','Detik'].forEach(label => {
          const section=document.createElement('div');section.className='simply-section';
          const inner=document.createElement('div');
          const amount=document.createElement('span');amount.className='simply-amount';
          const word=document.createElement('span');word.className='simply-word';word.textContent=label;
          inner.append(amount,word);section.append(inner);node.append(section);
        });
        node.querySelectorAll('.simply-amount').forEach((amount,i)=>amount.textContent=String(values[i]).padStart(2,'0'));
      });
    };
    updateCountdown();
    if (countdowns.length) {
      const calendar=document.createElement('a');
      calendar.className='btn source-calendar';
      calendar.textContent='Save To Calendar';
      calendar.target='_blank';calendar.rel='noopener noreferrer';
      const format=date=>date.toISOString().replace(/[-:]/g,'').replace(/\.\d{3}Z$/,'Z');
      const url=new URL('https://calendar.google.com/calendar/u/0/r/eventedit');
      url.searchParams.set('text',document.title);
      url.searchParams.set('dates',`${format(new Date(countdownDate))}/${format(new Date(countdownDate+3600000))}`);
      calendar.href=url.href;
      countdowns[0].after(calendar);
    }
    const timer=setInterval(updateCountdown,1000);
    window.addEventListener('pagehide',()=>clearInterval(timer),{once:true});
  }
  document.querySelectorAll('[data-source-dialog]').forEach(button=>button.addEventListener('click',event=>{
    event.preventDefault();
    const dialog=document.getElementById(button.dataset.sourceDialog);
    if (dialog instanceof HTMLDialogElement) { clearInterval(slideTimer); dialog.showModal(); }
  }));
  document.querySelectorAll('.source-detail-dialog').forEach(dialog=>{
    dialog.querySelector('[data-source-detail-close]')?.addEventListener('click',()=>dialog.close());
    dialog.addEventListener('click',event=>{if(event.target===dialog)dialog.close();});
  });
  document.querySelectorAll('form[data-preview-form]').forEach(form => form.addEventListener('submit',event=>{event.preventDefault();announce('Ini contoh undangan. Data tidak dikirim.');}));
  document.querySelectorAll('[data-source-copy]').forEach(button=>button.addEventListener('click',async()=>{
    const card = button.closest('[class*="rek_each"],.rek_body') || button.parentElement;
    const value = card?.querySelector('.rek_norek,.rek_no,.rek_nomor,.no_rek')?.textContent.trim() || card?.textContent.match(/\b\d[\d ]{5,}\d\b/)?.[0];
    if (!value) return;
    try { await navigator.clipboard.writeText(value); announce('Nomor rekening disalin.'); } catch { announce(value); }
  }));
  const gallery = document.querySelector('.source-gallery-dialog');
  gallery?.querySelector('button').addEventListener('click',()=>gallery.close());
  gallery?.addEventListener('click',event=>{if(event.target===gallery)gallery.close();});
  document.querySelectorAll('.galery_cli [data-bg]').forEach(photo => {
    const src = photo.getAttribute('data-bg');
    if (!gallery || !src?.startsWith('/assets/templates/indoinvite/')) return;
    photo.tabIndex = 0;
    photo.setAttribute('role', 'button');
    photo.setAttribute('aria-label', 'Buka foto galeri');
    photo.addEventListener('click', event => {
      event.preventDefault();
      gallery.querySelector('img').src = src;
      gallery.showModal();
    });
    photo.addEventListener('keydown', event => {
      if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); photo.click(); }
    });
  });
  document.querySelectorAll('.galery_cli img,#c-galery-id img,[data-source-detail="gallery"] img').forEach(img=>{
    if (img.closest('[data-invitation-gallery]')) return;
    (img.closest('a') || img).addEventListener('click',event=>{event.preventDefault();gallery.querySelector('img').src=img.currentSrc || img.src;gallery.showModal();});
  });
  document.querySelectorAll('#auto_scroll,#scroll_auto,#auto-scroll').forEach(button=>button.addEventListener('click',()=>{
    scrolling=!scrolling;clearInterval(scrollTimer);
    button.setAttribute('aria-pressed',String(scrolling));
    if(scrolling)scrollTimer=setInterval(()=>window.scrollBy(0,1),30);
  }));
  // Bootstrap-style details/modals are local to the invitation, never remote forms.
  document.querySelectorAll('[data-toggle="collapse"]').forEach(button=>button.addEventListener('click',event=>{
    event.preventDefault();const selector=button.getAttribute('data-target')||button.getAttribute('href');
    if(selector&&/^#[\w-]+$/.test(selector)){const panel=document.querySelector(selector);panel?.classList.toggle('in');button.setAttribute('aria-expanded',String(panel?.classList.contains('in')));}
  }));
  if(slides.length){
    slideMenu.forEach(({item,target})=>{
      item.tabIndex=0;item.setAttribute('role','button');
      const go=()=>{const index=slides.indexOf(target);if(index<0)return;clearInterval(slideTimer);selectSlide(index);};
      item.addEventListener('click',go);
      item.addEventListener('keydown',e=>{if(e.key==='Enter')go();});
    });
    document.addEventListener('keydown',e=>{
      if(!opened||e.target.closest('input,textarea,select,dialog[open]'))return;
      if(['ArrowRight','ArrowDown','ArrowLeft','ArrowUp'].includes(e.key)){
        e.preventDefault();clearInterval(slideTimer);selectSlide(slideIndex+(['ArrowRight','ArrowDown'].includes(e.key)?1:-1));
      }
    });
    let touchStart;
    slidesRoot.addEventListener('touchstart',e=>{touchStart=e.touches[0].clientY;},{passive:true});
    slidesRoot.addEventListener('touchend',e=>{const delta=touchStart-e.changedTouches[0].clientY;if(Math.abs(delta)>60){clearInterval(slideTimer);selectSlide(slideIndex+(delta>0?1:-1));}},{passive:true});
    let wheelLock=false;
    slidesRoot.addEventListener('wheel',e=>{if(!opened||wheelLock||Math.abs(e.deltaY)<10||e.target.closest('textarea,.splide-menu'))return;wheelLock=true;clearInterval(slideTimer);selectSlide(slideIndex+(e.deltaY>0?1:-1));setTimeout(()=>{wheelLock=false;},500);},{passive:true});
  }
  if (!builder && /^(success)$/.test(new URLSearchParams(location.search).get('rsvp') || new URLSearchParams(location.search).get('comment') || '')) {
    open(null,false).then(()=>scrollTo(location.hash === '#comments' ? '#comments' : '#rsvp-done'));
  }
  if (!builder && (!cover || cover.hidden)) open(null,false);
  if(builder){
    document.querySelectorAll('[data-aos]').forEach(node=>node.classList.add('aos-animate'));
    const origin=location.origin;
    document.addEventListener('click',event=>{
      const block=event.target.closest('[data-block-uid]');
      if(!block)return;
      if(event.target.closest('a,button'))event.preventDefault();
      parent.postMessage({type:'adana-v44-select',uid:block.dataset.blockUid},origin);
    });
    document.addEventListener('input',event=>{
      const field=event.target.closest('[data-inline-field]');const block=field?.closest('[data-block-uid]');
      if(field&&block)parent.postMessage({type:'adana-v44-inline-update',uid:block.dataset.blockUid,field:field.dataset.inlineField,value:field.innerText.trim()},origin);
    });
    window.addEventListener('message',event=>{
      if(event.origin!==origin||event.source!==parent)return;
      if(event.data?.type==='adana-v642-scroll-selected')document.querySelector(`[data-block-uid="${CSS.escape(String(event.data.uid))}"]`)?.scrollIntoView({block:'center'});
      if(event.data?.type!=='adana-v44-state')return;
      for(const block of event.data.blocks||[]){
        const node=document.querySelector(`[data-block-uid="${CSS.escape(String(block.uid))}"]`);if(!node)continue;
        node.hidden=block.visible===false;
        node.classList.toggle('source-builder-selected',block.uid===event.data.selectedUid);
        for(const field of node.querySelectorAll('[data-inline-field]')){
          const value=block.content?.[field.dataset.inlineField];
          if(typeof value==='string'&&value!==field.dataset.sourceDefaultContent&&document.activeElement!==field&&field.textContent.trim()!==value)field.textContent=value;
        }
      }
      const basic=event.data.basic||{};
      if (document.body.dataset.sourceProvider === 'adat') document.querySelectorAll('[data-source-owner-field]').forEach(node => {
        const value=basic[node.dataset.sourceOwnerField];
        if (typeof value === 'string') node.textContent=value;
      });
      for(const [selector,key] of [['.nama_panggilan_pria_gr','groom_nickname'],['.nama_panggilan_wanita_gr','bride_nickname'],['.nama_acara_gr','title']]){
        if(typeof basic[key]==='string')document.querySelectorAll(selector).forEach(n=>n.textContent=basic[key]);
      }
    });
    parent.postMessage({type:'adana-v44-ready'},origin);
  }
})();
