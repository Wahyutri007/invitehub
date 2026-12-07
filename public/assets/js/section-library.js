(() => {
  const form=document.querySelector('[data-section-editor]');
  if(!form)return;
  const data=JSON.parse(document.querySelector('[data-section-data]').textContent);
  const list=form.querySelector('[data-section-list]');
  const library=document.querySelector('[data-section-library]');
  const results=library.querySelector('[data-section-results]');
  const search=library.querySelector('[data-section-search]');
  const eventFilter=library.querySelector('[data-section-event]');
  const demo=document.querySelector('[data-section-demo]');
  const demoFrame=demo.querySelector('iframe');
  const announcement=document.querySelector('[data-section-announcement]');
  const perPage=18;
  let type='story',page=0,replacing=null,libraryTrigger;
  const field=(row,name)=>row.querySelector(`[data-section-field="${name}"]`);
  const rows=()=>[...list.querySelectorAll('[data-section-row]')];
  const activeRows=()=>rows().filter(row=>!row.hidden);
  const announce=text=>{announcement.textContent=text;};
  const dirty=()=>form.dispatchEvent(new Event('input',{bubbles:true}));
  const element=(tag,className,text)=>{const node=document.createElement(tag);if(className)node.className=className;if(text!==undefined)node.textContent=text;return node;};
  const sync=()=>{
    let number=0;
    rows().forEach((row,index)=>{
      row.querySelectorAll('[data-section-field]').forEach(input=>input.name=`sections[${index}][${input.dataset.sectionField}]`);
      if(row.hidden)return;
      row.querySelector('[data-section-number]').textContent=++number;
      const cover=row.dataset.sectionType==='cover';
      row.querySelector('[data-section-up]').disabled=cover || activeRows().indexOf(row)<=1;
      row.querySelector('[data-section-down]').disabled=cover || activeRows().at(-1)===row;
      const visible=cover || field(row,'visible').checked;
      row.querySelector('[data-section-visibility]').textContent=visible?'Tampil':'Disembunyikan';
      row.classList.toggle('is-hidden-section',!visible);
    });
    form.querySelector('[data-section-count]').textContent=number;
    const removed=rows().filter(row=>row.hidden);
    form.querySelector('[data-section-removed]').hidden=!removed.length;
    const restoreList=form.querySelector('[data-section-restore-list]');
    restoreList.replaceChildren();
    removed.forEach(row=>{const button=element('button','uw-text-link','Urungkan: '+data.definitions[row.dataset.sectionType].label);button.type='button';button.addEventListener('click',()=>{row.hidden=false;field(row,'remove').value='0';sync();dirty();});restoreList.append(button);});
  };
  const selectPreset=(row,item)=>{
    field(row,'preset').value=item.key;
    row.querySelector('[data-section-variant]').textContent=item.template_name;
    row.querySelector('[data-section-reset]').hidden=row.dataset.sectionNew==='1';
    dirty();announce(`${item.label} memakai desain ${item.template_name}. Simpan susunan untuk menerapkannya.`);
  };
  const newRow=item=>{
    if(activeRows().length>=80){announce('Maksimal 80 bagian dalam satu undangan.');return;}
    const row=document.querySelector('[data-section-row-template]').content.firstElementChild.cloneNode(true);
    row.dataset.sectionType=item.type;row.dataset.sectionOriginal=item.key;row.dataset.sectionNew='1';
    field(row,'uid').value='new-'+crypto.randomUUID();
    row.querySelector('[data-section-label]').textContent=item.label;
    const defaults=data.definitions[item.type].content;
    ['title','subtitle','body','button_label','button_url'].forEach(name=>field(row,name).value=defaults[name]||'');
    field(row,'visible').disabled=false;field(row,'visible').checked=true;
    field(row,'animation').value='original';
    row.querySelector('[data-section-cover-hint]').hidden=true;
    const fields=data.definitions[item.type].fields;
    row.querySelector('[data-section-subtitle-field]').hidden=!fields.includes('subtitle');
    row.querySelector('[data-section-body-field]').hidden=!fields.includes('body');
    row.querySelector('[data-section-story-help]').hidden=item.type!=='story';
    row.querySelector('[data-section-button-field]').hidden=!fields.includes('button_label');
    row.querySelector('[data-section-link-field]').hidden=!fields.includes('button_url');
    row.querySelector('[data-section-remove]').hidden=false;row.querySelector('[data-section-duplicate]').hidden=false;
    list.append(row);selectPreset(row,item);row.open=true;sync();return row;
  };
  const preview=(item,row=null)=>{
    const url=new URL(form.dataset.previewEndpoint,location.href);
    url.searchParams.set('id',form.dataset.weddingId);url.searchParams.set('preset',item.key);
    if(row && row.dataset.sectionNew!=='1')url.searchParams.set('uid',field(row,'uid').value);
    document.querySelector('#section-demo-title').textContent=`${item.label} · ${item.template_name}`;
    demoFrame.src=url.href;demoFrame.style.height='844px';demo.showModal();
  };
  const render=()=>{
    const query=search.value.trim().toLocaleLowerCase('id');
    const matches=data.items.filter(item=>item.type===type && (eventFilter.value==='all'||item.event_type==='all'||item.event_type===data.event) && `${item.template_name} ${item.label} ${item.slug}`.toLocaleLowerCase('id').includes(query));
    page=Math.max(0,Math.min(page,Math.max(0,Math.ceil(matches.length/perPage)-1)));
    results.replaceChildren();
    if(!matches.length)results.append(element('p','uw-library-empty','Belum ada variasi yang cocok. Coba nama desain lain atau pilih Semua acara.'));
    matches.slice(page*perPage,(page+1)*perPage).forEach(item=>{
      const card=element('article','uw-library-choice');
      card.dataset.sectionPreset=item.key;
      const head=element('div','uw-library-choice-heading');
      if(item.thumbnail){const image=element('img');image.src=item.thumbnail;image.alt='';image.loading='lazy';head.append(image);}else head.append(element('span','uw-library-basic-icon','◇'));
      const copy=element('div');copy.append(element('h3','',item.template_name),element('p','',item.template_id?item.label:'Tampilan sederhana yang mudah disesuaikan'));head.append(copy);card.append(head);
      if(item.premium)card.append(element('small','uw-library-premium',item.available?'Termasuk paketmu':'Memerlukan Premium'));
      const actions=element('div','uw-library-choice-actions');
      const view=element('button','uw-button','Lihat bagian');view.type='button';view.disabled=!item.available;view.addEventListener('click',()=>preview(item,replacing));
      const choose=element('button','uw-button uw-primary',replacing?'Gunakan':'Tambah');choose.type='button';choose.disabled=!item.available;choose.addEventListener('click',()=>{
        const chosen=replacing || newRow(item);if(replacing)selectPreset(replacing,item);
        library.close();if(chosen){chosen.open=true;chosen.scrollIntoView({behavior:'instant',block:'center'});}
      });actions.append(view,choose);card.append(actions);results.append(card);
    });
    library.querySelector('[data-section-page-label]').textContent=matches.length?`${page*perPage+1}–${Math.min((page+1)*perPage,matches.length)} dari ${matches.length} variasi`:'0 variasi';
    library.querySelector('[data-section-page-prev]').disabled=page===0;
    library.querySelector('[data-section-page-next]').disabled=(page+1)*perPage>=matches.length;
    library.querySelectorAll('[data-section-group]').forEach(button=>{button.setAttribute('aria-pressed',String(button.dataset.sectionGroup===type));button.disabled=replacing?button.dataset.sectionGroup!==type:button.dataset.sectionGroup==='cover';});
  };
  const openLibrary=(row,trigger)=>{
    replacing=row;libraryTrigger=trigger;type=row?.dataset.sectionType || (data.definitions.story?'story':data.items.find(item=>item.type!=='cover').type);page=0;search.value='';
    library.querySelector('#section-library-title').textContent=row?`Ganti ${data.definitions[type].label.toLowerCase()}`:'Tambahkan bagian undangan';
    library.querySelector('[data-section-library-help]').textContent=row?'Pilih variasi untuk jenis bagian ini. Tulisanmu tetap tersimpan.':'Pilih jenis komponen, lalu gunakan variasi dari desain yang kamu suka.';
    render();library.showModal();
    library.querySelector('[data-section-group][aria-pressed="true"]')?.scrollIntoView({block:'nearest',inline:'center'});
  };
  form.querySelector('[data-section-add]').addEventListener('click',event=>openLibrary(null,event.currentTarget));
  library.querySelector('[data-section-library-close]').addEventListener('click',()=>library.close());
  library.addEventListener('close',()=>libraryTrigger?.focus({preventScroll:true}));
  demo.querySelector('[data-section-demo-close]').addEventListener('click',()=>demo.close());
  demo.addEventListener('close',()=>demoFrame.removeAttribute('src'));
  library.querySelectorAll('[data-section-group]').forEach(button=>button.addEventListener('click',()=>{type=button.dataset.sectionGroup;page=0;render();}));
  search.addEventListener('input',()=>{page=0;render();});eventFilter.addEventListener('change',()=>{page=0;render();});
  library.querySelector('[data-section-page-prev]').addEventListener('click',()=>{page--;render();results.scrollIntoView({block:'start'});});
  library.querySelector('[data-section-page-next]').addEventListener('click',()=>{page++;render();results.scrollIntoView({block:'start'});});
  const sampleMotion=row=>{
    const name=field(row,'animation').value;
    const duration=Number(field(row,'duration').value);
    const node=row.querySelector('.uw-motion-sample');
    const starts={'fade-in':{opacity:0},'fade-up':{opacity:0,transform:'translateY(18px)'},'slide-left':{opacity:0,transform:'translateX(-22px)'},'slide-right':{opacity:0,transform:'translateX(22px)'},'zoom-in':{opacity:0,transform:'scale(.7)'},'flip-up':{opacity:0,transform:'perspective(300px) rotateX(35deg)'},'blur-in':{opacity:0,filter:'blur(6px)'}};
    if(starts[name]&&!matchMedia('(prefers-reduced-motion: reduce)').matches)node.animate([starts[name],{opacity:1,transform:'none',filter:'blur(0px)'}],{duration:duration*1000,easing:'cubic-bezier(.2,.65,.3,1)'});
    const live=document.querySelector('[data-uw-preview] iframe');
    live?.contentWindow.postMessage({channel:'invitation-editor-motion',uid:field(row,'uid').value,animation:name,duration},new URL(live.src).origin);
    announce(name==='original'?'Animasi asli dari desain tetap digunakan.':name==='none'?'Bagian ini tampil tanpa animasi.':'Animasi dicoba pada contoh dan preview bagian yang sudah tersimpan.');
  };
  form.addEventListener('click',event=>{
    const row=event.target.closest('[data-section-row]');if(!row)return;
    if(event.target.closest('[data-section-replace]'))openLibrary(row,event.target);
    if(event.target.closest('[data-section-preview]')){const key=field(row,'preset').value;const item=data.items.find(item=>item.key===(key&&key!=='original'?key:row.dataset.sectionOriginal));if(item)preview(item,row);}
    if(event.target.closest('[data-section-reset]')){field(row,'preset').value='original';row.querySelector('[data-section-variant]').textContent='Desain awal';row.querySelector('[data-section-reset]').hidden=true;dirty();}
    if(event.target.closest('[data-section-motion-preview]'))sampleMotion(row);
    if(event.target.closest('[data-section-up]')){const active=activeRows();const index=active.indexOf(row);if(index>1){active[index-1].before(row);sync();dirty();}}
    if(event.target.closest('[data-section-down]')){const active=activeRows();const index=active.indexOf(row);if(index>0&&index<active.length-1){active[index+1].after(row);sync();dirty();}}
    if(event.target.closest('[data-section-remove]')&&row.dataset.sectionType!=='cover'){
      if(row.dataset.sectionNew==='1')row.remove();else{row.hidden=true;field(row,'remove').value='1';}
      sync();dirty();announce('Bagian akan dihapus setelah susunan disimpan.');
    }
    if(event.target.closest('[data-section-duplicate]')&&row.dataset.sectionType!=='cover'&&activeRows().length<80){
      const copy=row.cloneNode(true);row.querySelectorAll('[data-section-field]').forEach(input=>{const target=field(copy,input.dataset.sectionField);target.value=input.value;target.checked=input.checked;});
      copy.dataset.sectionNew='1';field(copy,'uid').value='new-'+crypto.randomUUID();field(copy,'preset').value=field(row,'preset').value&&field(row,'preset').value!=='original'?field(row,'preset').value:row.dataset.sectionOriginal;
      copy.querySelector('[data-section-reset]').hidden=true;row.after(copy);copy.open=true;sync();dirty();announce('Bagian diduplikat.');
    }
  });
  form.addEventListener('change',event=>{const row=event.target.closest('[data-section-row]');if(!row)return;if(event.target.dataset.sectionField==='visible')sync();if(['animation','duration'].includes(event.target.dataset.sectionField))sampleMotion(row);});
  form.addEventListener('submit',sync);
  window.addEventListener('message',event=>{
    if(event.origin!==location.origin||event.source!==demoFrame.contentWindow||event.data?.channel!=='invitation-section')return;
    if(event.data.action==='height'){const height=Number(event.data.height);if(Number.isFinite(height))demoFrame.style.height=`${Math.max(100,Math.min(8000,height))}px`;}
  });
  sync();
})();
