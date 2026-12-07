(() => {
  const root=document.documentElement;
  const covers=[...document.querySelectorAll('[data-source-cover]')];
  const contents=[...document.querySelectorAll('[data-source-content]')];
  const builder=document.body.dataset.sourceBuilder==='1';
  const reduced=matchMedia('(prefers-reduced-motion: reduce)').matches;
  const audio=document.querySelector('audio');
  document.querySelectorAll('audio').forEach(duplicate=>{if(duplicate!==audio){duplicate.pause();duplicate.remove();}});
  const notice=document.querySelector('.source-preview-notice');
  let opened=builder, noticeTimer;
  const timers=[];
  const announce=text=>{if(!notice)return;notice.textContent=text;notice.hidden=false;clearTimeout(noticeTimer);noticeTimer=setTimeout(()=>notice.hidden=true,3500);};
  contents.forEach(content=>content.inert=!builder);
  const musicControls=[...document.querySelectorAll('#audio-container')];
  let activeMusicControl;
  const placeMusicControls=()=>{
    if(!opened||builder)return;
    activeMusicControl??=musicControls.find(control=>control.getBoundingClientRect().width>0);
    const control=activeMusicControl;if(!control)return;
    const widget=control.closest('.elementor-widget')||control;
    musicControls.forEach(other=>{const duplicate=other.closest('.elementor-widget')||other;if(duplicate!==widget)duplicate.hidden=true;});
    const post=control.closest('[data-elementor-id]');
    if(post&&widget.parentElement!==post)post.append(widget);
    widget.classList.add('akad-audio-control');
    const box=control.getBoundingClientRect();
    if(box.width&&(box.right<=0||box.left>=innerWidth)){
      widget.classList.add('akad-audio-visible');
    }
  };
  window.addEventListener('load',placeMusicControls);
  window.addEventListener('resize',placeMusicControls);
  const musicState=()=>{
    const playing=audio&&!audio.paused;
    musicControls.forEach(control=>{
      control.setAttribute('aria-label',playing?'Jeda musik':'Putar musik');
      control.setAttribute('aria-pressed',String(playing));
      const muted=control.querySelector('#unmute-sound'),unmuted=control.querySelector('#mute-sound');
      if(muted)muted.style.display=playing?'none':'';
      if(unmuted)unmuted.style.display=playing?'':'none';
    });
  };
  const play=()=>{if(audio&&opened&&!builder)audio.play().catch(()=>announce('Ketuk tombol musik untuk memutar musik.'));};
  audio?.addEventListener('play',musicState);
  audio?.addEventListener('pause',musicState);
  musicControls.forEach(control=>{control.setAttribute('role','button');control.tabIndex=0;control.addEventListener('click',()=>audio?.paused?play():audio?.pause());control.addEventListener('keydown',event=>{if(event.key==='Enter'||event.key===' '){event.preventDefault();control.click();}});});
  musicState();
  const open=event=>{
    event?.preventDefault();if(opened||builder)return;
    opened=true;contents.forEach(content=>content.inert=false);
    covers.forEach(cover=>cover.hidden=true);
    root.classList.replace('source-preview-closed','source-preview-open');
    document.body.classList.add('scroll-enabled');
    window.scrollTo(0,0);placeMusicControls();play();
  };
  document.querySelectorAll('[data-open-invite]').forEach(button=>{
    button.addEventListener('click',open);
    if(button.tagName!=='BUTTON'&&button.tagName!=='A')button.addEventListener('keydown',event=>{if(event.key==='Enter'||event.key===' '){event.preventDefault();open(event);}});
  });
  document.querySelectorAll('.e-con').forEach(node=>node.classList.add('e-lazyloaded'));
  const reveal=node=>{
    node.classList.remove('elementor-invisible');
    try{const settings=JSON.parse(node.dataset.settings||'{}');const animation=settings._animation||settings.animation;if(animation&&animation!=='none'&&!reduced){node.classList.add('animated',animation);node.style.animationDelay=(settings._animation_delay||0)+'ms';}}catch{}
    if(node.hasAttribute('data-aos'))node.classList.add('aos-animate');
    if(node.classList.contains('elemen-telat'))node.classList.add('muncul-sekarang');
    node.classList.add('akad-revealed');
  };
  const pendingReveals=new Map();
  const observer=new IntersectionObserver(entries=>entries.forEach(entry=>{
    if(!entry.isIntersecting)return;
    (pendingReveals.get(entry.target)||[]).forEach(reveal);
    pendingReveals.delete(entry.target);observer.unobserve(entry.target);
  }),{threshold:.02});
  const observe=node=>{
    const target=node.matches('.muncul-kiri,.muncul-kanan')?node.parentElement:node;
    const pending=pendingReveals.get(target)||[];pending.push(node);pendingReveals.set(target,pending);observer.observe(target);
  };
  document.querySelectorAll('.elementor-invisible,[data-settings*="animation"],.muncul,.muncul-kiri,.muncul-kanan,.zoom,.elemen-telat').forEach(observe);
  document.querySelectorAll('[data-aos]').forEach(node=>{
    node.classList.add('aos-init');
    if(reduced)node.classList.add('aos-animate');else observe(node);
  });
  document.querySelectorAll('.elementor-widget-gallery').forEach(widget=>{
    const container=widget.querySelector('.elementor-gallery__container');if(!container||!window.EGallery)return;
    let settings={};try{settings=JSON.parse(widget.dataset.settings||'{}');}catch{}
    new window.EGallery({container,type:settings.gallery_layout||'grid',columns:settings.columns||3,horizontalGap:settings.gap?.size??10,verticalGap:settings.gap?.size??10,idealRowHeight:settings.ideal_row_height?.size||200,lazyLoad:false,breakpoints:{1024:{columns:settings.columns_tablet||3,horizontalGap:settings.gap_tablet?.size??10,verticalGap:settings.gap_tablet?.size??10,idealRowHeight:settings.ideal_row_height_tablet?.size||150},767:{columns:settings.columns_mobile||2,horizontalGap:settings.gap_mobile?.size??10,verticalGap:settings.gap_mobile?.size??10,idealRowHeight:settings.ideal_row_height_mobile?.size||150}}});
  });
  document.querySelectorAll('.elementor-widget-image-carousel').forEach(widget=>{
    const container=widget.querySelector('.swiper,.swiper-container');if(!container||!window.Swiper)return;
    let settings={};try{settings=JSON.parse(widget.dataset.settings||'{}');}catch{}
    new window.Swiper(container,{slidesPerView:Number(settings.slides_to_show_mobile)||1,loop:settings.infinite!=='no',speed:settings.speed||500,autoplay:!reduced&&!builder&&settings.autoplay!=='no'?{delay:settings.autoplay_speed||5000}:false,navigation:{nextEl:widget.querySelector('.elementor-swiper-button-next'),prevEl:widget.querySelector('.elementor-swiper-button-prev')},pagination:{el:widget.querySelector('.swiper-pagination'),clickable:true},breakpoints:{768:{slidesPerView:Number(settings.slides_to_show_tablet)||1},1024:{slidesPerView:Number(settings.slides_to_show)||1}}});
  });
  document.querySelectorAll('[data-akad-lottie]').forEach(widget=>{
    const container=widget.querySelector('.e-lottie__animation');if(!container||!window.lottie)return;
    let settings={};try{settings=JSON.parse(widget.dataset.settings||'{}');}catch{}
    const animation=window.lottie.loadAnimation({container,renderer:'svg',loop:!reduced&&settings.loop!=='no',autoplay:!reduced&&!builder,path:widget.dataset.akadLottie});
    if(reduced||builder)animation.addEventListener('DOMLoaded',()=>animation.goToAndStop(0,true));
  });
  document.querySelectorAll('[data-akad-particles]').forEach(widget=>{
    if(!window.particlesJS)return;
    const settings=JSON.parse(widget.dataset.akadParticles);
    if(reduced||builder)settings.particles.move.enable=false;
    window.particlesJS(widget.id,settings);
  });
  const giftToggles=[...document.querySelectorAll('[data-akad-gift-toggle]')];
  if(!builder&&giftToggles.length)document.querySelectorAll('[data-akad-native-gift]').forEach(panel=>panel.hidden=true);
  giftToggles.forEach(button=>button.addEventListener('click',event=>{
    event.preventDefault();const panel=document.querySelector('[data-akad-gift-panel]');if(panel){const open=panel.hidden||getComputedStyle(panel).display==='none';panel.hidden=!open;panel.classList.toggle('akad-gift-open',open);button.setAttribute('aria-expanded',String(open));}
  }));
  document.querySelectorAll('[data-date]').forEach(countdown=>{
    const date=Date.parse(document.body.dataset.sourceCountdown||countdown.dataset.date||'');if(!Number.isFinite(date))return;
    const update=()=>{
      let remaining=Math.max(0,Math.floor((date-Date.now())/1000));
      const parts={days:Math.floor(remaining/86400),hours:Math.floor(remaining%86400/3600),minutes:Math.floor(remaining%3600/60),seconds:remaining%60};
      for(const [part,value]of Object.entries(parts))countdown.querySelectorAll(`[data-${part}]`).forEach(node=>node.textContent=String(value).padStart(2,'0'));
    };
    update();if(!builder)timers.push(setInterval(update,1000));
  });
  document.querySelectorAll('[data-akad-slideshow]').forEach(node=>{
    const slides=[...node.querySelectorAll(':scope > .elementor-background-slideshow > [data-akad-slide]')];
    if(slides.length<2||reduced||builder)return;
    let active=0;timers.push(setInterval(()=>{slides[active].style.opacity='0';active=(active+1)%slides.length;slides[active].style.opacity='1';},Math.max(2000,Number(node.dataset.akadSlideDuration)||5000)));
  });
  const dialog=document.querySelector('.source-gallery-dialog');
  document.querySelectorAll('[data-source-kind="gallery"] a[href]').forEach(link=>link.addEventListener('click',event=>{
    if(!/\.(?:jpe?g|png|webp|gif)(?:\?|$)/i.test(link.href))return;
    event.preventDefault();const image=dialog?.querySelector('img');if(image){image.src=link.href;image.alt=link.querySelector('img')?.alt||'Foto galeri';dialog.showModal();}
  }));
  dialog?.querySelector('button')?.addEventListener('click',()=>dialog.close());
  dialog?.addEventListener('click',event=>{if(event.target===dialog)dialog.close();});
  document.querySelectorAll('a[href^="#"]').forEach(link=>link.addEventListener('click',event=>{
    if(link.hasAttribute('data-open-invite'))return;
    const id=link.getAttribute('href').slice(1);if(!id||id.startsWith('elementor-action')){event.preventDefault();return;}
    const target=document.getElementById(id);if(target){event.preventDefault();target.scrollIntoView({behavior:reduced?'instant':'smooth'});}
  }));
  document.querySelectorAll('form').forEach(form=>{
    if(!form.hasAttribute('data-preview-form')&&document.body.dataset.sourcePersonalized==='1'&&form.getAttribute('action')?.startsWith(location.origin))return;
    form.addEventListener('submit',event=>{event.preventDefault();announce('Ini contoh undangan. Konfirmasi tersedia pada undangan Anda.');});
  });
  document.addEventListener('click',async event=>{
    const button=event.target.closest('[data-source-copy]');if(!button)return;
    const number=button.dataset.sourceCopy||button.closest('article,.elementor-widget-container')?.querySelector('.rek_norek,[data-akad-account]')?.textContent?.trim();
    if(number){try{await navigator.clipboard.writeText(number);announce('Nomor rekening disalin.');}catch{announce('Nomor rekening: '+number);}}
  });
  const stop=()=>{audio?.pause();timers.forEach(clearInterval);};
  document.addEventListener('visibilitychange',()=>{if(document.hidden)audio?.pause();});
  window.addEventListener('pagehide',stop);
})();
