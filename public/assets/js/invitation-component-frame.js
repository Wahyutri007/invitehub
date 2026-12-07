(() => {
  const body = document.body;
  const uid = body.dataset.sectionUid;
  const origin = new URL(document.baseURI).origin;
  const send = (action, data={}) => parent.postMessage({channel:'invitation-section',uid,action,...data},origin);
  const roots = [...document.querySelectorAll('[data-section-root]')];
  const layout=document.querySelector('.dynamic-layout');
  const canvas=document.querySelector('[data-section-canvas]');
  const fitLayout=()=>{
    if(canvas){canvas.style.width='390px';canvas.style.marginInline='auto';canvas.style.zoom=String(Math.min(1,innerWidth/390));}
    if(layout){
      layout.style.setProperty('--ow-preview-scale','1');layout.style.setProperty('--ow-cover-height','844px');
      layout.querySelectorAll('.dl-col').forEach(column=>{column.style.setProperty('width','390px','important');column.style.setProperty('margin-inline','auto','important');});
    }
    document.querySelectorAll('.wb-ratiobox > .wb-children').forEach(children=>{
      const width=parseFloat(children.style.width);
      if(!width)return;
      const scale=Math.min(1,children.parentElement.clientWidth/width);
      children.parentElement.style.setProperty('--wb-gs',String(scale));
      children.style.setProperty('--wb-gs',String(scale));
    });
  };
  fitLayout();window.addEventListener('resize',fitLayout,{passive:true});
  let pending;
  const measure = () => {
    cancelAnimationFrame(pending);
    pending=requestAnimationFrame(() => {
      const bottoms=roots.map(node=>node.getBoundingClientRect().bottom+scrollY);
      const height=Math.ceil(Math.max(80,...bottoms));
      send('height',{height:Math.min(8000,height)});
    });
  };
  const observer=new ResizeObserver(measure);
  roots.forEach(node=>observer.observe(node));
  window.addEventListener('load',measure);
  document.fonts?.ready.then(measure);
  document.querySelectorAll('img').forEach(image=>{image.loading='eager';image.addEventListener('load',measure,{once:true});});
  document.addEventListener('click',async event=>{
    const download=(url,name)=>{const anchor=document.createElement('a');anchor.href=url;anchor.download=name;anchor.click();};
    if(event.target.closest('[data-component-download-qr]')){const canvas=document.querySelector('[data-component-qr] canvas');if(canvas)download(canvas.toDataURL('image/png'),'kartu-tamu.png');}
    const calendar=event.target.closest('[data-component-calendar]');
    if(calendar){
      const escape=value=>value.replace(/\\/g,'\\\\').replace(/\r?\n/g,'\\n').replace(/,/g,'\\,').replace(/;/g,'\\;');
      const start=new Date(calendar.dataset.calendarStart);const end=new Date(start.getTime()+3600000);const format=date=>date.toISOString().replace(/[-:]/g,'').replace(/\.\d{3}/,'');
      const ics=['BEGIN:VCALENDAR','VERSION:2.0','PRODID:-//Invite Hub//Undangan//ID','BEGIN:VEVENT',`UID:${uid}@invite-hub`,`DTSTAMP:${format(new Date())}`,`DTSTART:${format(start)}`,`DTEND:${format(end)}`,`SUMMARY:${escape(calendar.dataset.calendarTitle)}`,`LOCATION:${escape(calendar.dataset.calendarLocation)}`,'END:VEVENT','END:VCALENDAR'].join('\r\n');
      const url=URL.createObjectURL(new Blob([ics],{type:'text/calendar;charset=utf-8'}));download(url,'tanggal-acara.ics');setTimeout(()=>URL.revokeObjectURL(url),1000);
    }
    const opener=event.target.closest('[data-open-invite]');
    if(opener && body.dataset.sectionType==='cover'){
      event.preventDefault();event.stopImmediatePropagation();send('open');return;
    }
    const copy=event.target.closest('[data-component-copy],[data-source-copy]');
    if(copy){
      event.preventDefault();
      const value=copy.dataset.componentCopy||copy.dataset.sourceCopy||copy.closest('article,.rek_each_soft_white,.rek_body')?.querySelector('.rek_norek,.rek_no,.rek_nomor,.no_rek')?.textContent.trim();
      if(value)try{await navigator.clipboard.writeText(value);const old=copy.textContent;copy.textContent='Tersalin';setTimeout(()=>copy.textContent=old,1800);}catch{send('copy',{text:value});}
    }
    const toggle=event.target.closest('[data-akad-toggle]');
    if(toggle){const panel=document.querySelector(toggle.dataset.akadToggle);if(panel){panel.hidden=!panel.hidden;panel.style.display=panel.hidden?'none':'block';measure();}}
    const giftOpen=event.target.closest('[data-ow-gift-open]');
    const giftClose=event.target.closest('[data-ow-gift-close]');
    if(giftOpen){event.preventDefault();document.querySelector('dialog[data-ow-gifts],dialog')?.show();scrollTo(0,0);measure();}
    if(giftClose){event.preventDefault();giftClose.closest('dialog')?.close();}
  },{capture:true});
  document.querySelectorAll('form').forEach(form=>{
    form.target='_top';
    form.addEventListener('submit',event=>{
      if(body.dataset.sectionPreview!=='1')return;
      event.preventDefault();
      let notice=form.querySelector('[data-component-notice]');
      if(!notice){notice=document.createElement('p');notice.dataset.componentNotice='';notice.setAttribute('role','status');form.append(notice);}
      notice.hidden=false;notice.textContent='Form hanya dapat dikirim pada undangan yang sudah diterbitkan.';measure();
    });
  });
  const countdown=document.querySelector('[data-component-countdown]');
  if(countdown){const tick=()=>{const seconds=Math.max(0,Math.floor((Date.parse(countdown.dataset.componentCountdown)-Date.now())/1000));countdown.textContent=`${Math.floor(seconds/86400)} hari · ${Math.floor(seconds%86400/3600)} jam · ${Math.floor(seconds%3600/60)} menit`;};tick();setInterval(tick,60000);}
  const deadline=Date.parse(body.dataset.sourceCountdown||'');
  const clocks=[...document.querySelectorAll('.simply-countdown,[data-akad-countdown],[data-type="countdown"],[data-ow-date="countdown"]')];
  if(Number.isFinite(deadline)&&clocks.length){
    const tick=()=>{
      const seconds=Math.max(0,Math.floor((deadline-Date.now())/1000));
      const values=[Math.floor(seconds/86400),Math.floor(seconds%86400/3600),Math.floor(seconds%3600/60),seconds%60];
      clocks.forEach(clock=>{
        const slots=[...clock.querySelectorAll('.simply-amount,.wb-countdown__value,.countdown-value,.countdown-number,[data-countdown-part]')];
        if(slots.length>=4)slots.slice(0,4).forEach((slot,index)=>slot.textContent=String(values[index]).padStart(2,'0'));
        else if(clock.matches('[data-akad-countdown]'))['days','hours','minutes','seconds'].forEach((part,index)=>clock.querySelectorAll(`[data-${part}]`).forEach(slot=>slot.textContent=String(values[index]).padStart(2,'0')));
        else clock.textContent=`${values[0]} hari · ${values[1]} jam · ${values[2]} menit`;
      });
    };tick();setInterval(tick,1000);
  }
  document.querySelectorAll('[data-aos],.wow').forEach(node=>node.classList.add('aos-animate','animated','akad-revealed','ow-animation-visible'));
  const qr=document.querySelector('[data-component-qr]');
  if(qr&&window.QRCode)new QRCode(qr,{text:qr.dataset.qrValue,width:184,height:184,correctLevel:QRCode.CorrectLevel.M});
  measure();
})();
