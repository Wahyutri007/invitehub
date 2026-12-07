(() => {
  if(window.invitationComponentRuntimeReady)return;
  window.invitationComponentRuntimeReady=true;
  const reduced=matchMedia('(prefers-reduced-motion: reduce)');
  const motion=(node,name,duration=1)=>{
    if(!node)return;
    node.getAnimations().filter(animation=>animation.id==='section-motion').forEach(animation=>animation.cancel());
    if(reduced.matches || name==='none' || name==='original')return;
    const original=getComputedStyle(node).transform;
    const base=original==='none'?'':original;
    const effects={
      'fade-in':{opacity:0},'fade-up':{opacity:0,transform:`${base} translateY(28px)`},
      'slide-left':{opacity:0,transform:`${base} translateX(-28px)`},'slide-right':{opacity:0,transform:`${base} translateX(28px)`},
      'zoom-in':{opacity:0,transform:`${base} scale(.92)`},'flip-up':{opacity:0,transform:`${base} perspective(900px) rotateX(10deg)`},
      'blur-in':{opacity:0,filter:'blur(8px)'}
    };
    if(!effects[name])return;
    const animation=node.animate([effects[name],{opacity:1,transform:original,filter:'blur(0px)'}],{duration:Math.max(.3,Math.min(2,Number(duration)||1))*1000,easing:'cubic-bezier(.2,.65,.3,1)',fill:'both'});
    animation.id='section-motion';
  };
  const coverFrames=[...document.querySelectorAll('[data-section-embed]')].filter(frame=>frame.closest('[data-source-cover],.block-type-cover'));
  const fitCovers=()=>coverFrames.forEach(frame=>{
    const host=frame.parentElement;
    const width=host.clientWidth;
    const scale=Math.min(width/390,innerHeight/844);
    frame.style.width='390px';frame.style.maxWidth='none';frame.style.height='844px';
    frame.style.transformOrigin='top left';frame.style.transform=`scale(${scale})`;
    frame.style.marginLeft=`${Math.max(0,(width-390*scale)/2)}px`;
    host.style.setProperty('height',`${844*scale}px`,'important');
  });
  fitCovers();window.addEventListener('resize',fitCovers,{passive:true});
  window.addEventListener('message',event=>{
    if(event.origin!==location.origin || event.data?.channel!=='invitation-section')return;
    const frame=[...document.querySelectorAll('[data-section-embed]')].find(node=>node.contentWindow===event.source && node.dataset.sectionEmbed===event.data.uid);
    if(!frame)return;
    if(event.data.action==='height' && !coverFrames.includes(frame)){
      const height=Math.ceil(Number(event.data.height));if(Number.isFinite(height)&&height>=80&&height<=8000)frame.style.height=`${height}px`;
    }
    if(event.data.action==='open')frame.closest('[data-source-cover],.block-type-cover')?.querySelector('.invitation-section-open-proxy')?.click();
    if(event.data.action==='copy' && typeof event.data.text==='string')navigator.clipboard?.writeText(event.data.text.slice(0,300)).catch(()=>{});
  });
  const observer=new IntersectionObserver(entries=>entries.forEach(entry=>{
    if(!entry.isIntersecting)return;
    motion(entry.target,entry.target.dataset.sectionAnimation,entry.target.dataset.sectionDuration);
    observer.unobserve(entry.target);
  }),{threshold:.08});
  document.querySelectorAll('[data-section-animation]').forEach(node=>observer.observe(node));
  window.addEventListener('message',event=>{
    if(event.origin!==location.origin || event.source!==parent || event.data?.channel!=='invitation-editor-motion')return;
    const node=[...document.querySelectorAll('[data-block-uid]')].find(node=>node.dataset.blockUid===event.data.uid);
    if(!node)return;
    node.scrollIntoView({behavior:'instant',block:'center'});
    requestAnimationFrame(()=>motion(node,event.data.animation,event.data.duration));
  });
})();
