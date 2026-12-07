/* Save the rendered public design and local media; source application code is not shipped. */
const fs=require('node:fs'),path=require('node:path'),crypto=require('node:crypto'),zlib=require('node:zlib');
const {chromium}=require('../storage/app/visual-tools/node_modules/playwright');
const execute=require('node:util').promisify(require('node:child_process').execFile);
const root=path.resolve(__dirname,'..'),work=path.join(root,'storage/app/ourwedding-research');
const output=path.join(root,'resources/catalog/ourwedding/previews'),assets=path.join(root,'public/assets/templates/ourwedding');
for(const dir of [work,output,assets,path.join(work,'rendered')])fs.mkdirSync(dir,{recursive:true});
const inventory=JSON.parse(fs.readFileSync(path.join(root,'docs/references/ourwedding-20-2026-12-03.json'))).templates;
const manifestPath=path.join(output,'assets.json'),manifest=fs.existsSync(manifestPath)?JSON.parse(fs.readFileSync(manifestPath)):{};
const allowed=new Set(['our-wedding.link','api.our-wedding.link','cdn-uploads.owlink.id','owlink.id','fonts.googleapis.com','fonts.gstatic.com','cdnjs.cloudflare.com','fastly.jsdelivr.net','cdn.jsdelivr.net','images.pexels.com']);
const pending=new Map(),failures=[];
const unavailableStylesPath=path.join(work,'unavailable-styles.json');
const unavailableStyles=fs.existsSync(unavailableStylesPath)?JSON.parse(fs.readFileSync(unavailableStylesPath)):{};
const writeBytes=(target,value)=>{const temporary=target+'.tmp';fs.writeFileSync(temporary,value);fs.renameSync(temporary,target);};
const writeJson=(target,value)=>writeBytes(target,JSON.stringify(value,null,2)+'\n');
const persist=()=>writeJson(manifestPath,manifest);
const availableBytes=()=>{const disk=fs.statfsSync(root);return disk.bavail*disk.bsize;};
async function fetchOnce(url,options={}){
 const network=path.join(work,'network');fs.mkdirSync(network,{recursive:true});
 const key=crypto.randomUUID(),body=path.join(network,key+'.body'),head=path.join(network,key+'.headers');
 const args=['--ssl-revoke-best-effort','--ipv4','--connect-timeout','15','--max-time','180','--silent','--show-error','--compressed','--dump-header',head,'--output',body,'--write-out','%{http_code}\n%{url_effective}'];
 if(options.redirect!=='manual')args.push('--location','--max-redirs','4');
 for(const [name,value]of Object.entries(options.headers||{}))args.push('--header',`${name}: ${value}`);
 args.push(String(url));
 try{
  const {stdout}=await execute('curl.exe',args,{windowsHide:true,maxBuffer:100000});
  const [status,effectiveUrl]=stdout.trim().split('\n'),blocks=fs.readFileSync(head,'utf8').trim().split(/\r?\n\r?\n/),headers=new Headers();
  for(const line of blocks.at(-1).split(/\r?\n/).slice(1)){const colon=line.indexOf(':');if(colon>0)headers.append(line.slice(0,colon),line.slice(colon+1).trim());}
  const response=new Response(['204','205','304'].includes(status)?null:fs.readFileSync(body),{status:Number(status),headers});
  Object.defineProperty(response,'url',{value:effectiveUrl});return response;
 }finally{for(const file of [body,head])if(fs.existsSync(file))fs.unlinkSync(file);}
}
async function fetch(url,options){
 for(let attempt=0;attempt<3;attempt++){
  try{const response=await fetchOnce(url,options);if(attempt===2||!(response.status===429||response.status>=500))return response;}
  catch(error){if(attempt===2||!/curl:\s*\((?:5|6|7|18|28|35|52|55|56)\)/.test(error.message))throw error;}
  await new Promise(resolve=>setTimeout(resolve,500*(attempt+1)));
 }
}
const urlRefs=/url\(\s*(?:(['"])(.*?)\1|([^)]*))\s*\)/gs;
async function localizeCss(css,base,html=false){
 for(const match of [...css.matchAll(urlRefs)]){
  let value=(match[2]??match[3]).trim().replaceAll('&quot;','"').replaceAll('&#39;',"'").replaceAll('&amp;','&');
  if((value.startsWith('"')&&value.endsWith('"'))||(value.startsWith("'")&&value.endsWith("'")))value=value.slice(1,-1);
  if(!value||/^(data:|#|%23|\/assets\/templates\/ourwedding\/)/.test(value))continue;
  const url=new URL(value.replaceAll('&amp;','&'),base).href;
  const quote=html?'&quot;':'"';
  css=css.replaceAll(match[0],`url(${quote}${await download(url)}${quote})`);
 }
 for(const match of [...css.matchAll(/@import\s+(?:url\()?['"]([^'"]+)['"]\)?\s*;/g)]){
  if(match[1].startsWith('/assets/templates/ourwedding/'))continue;
  css=css.replaceAll(match[0],`@import url("${await download(new URL(match[1],base).href,true)}");`);
 }
 return css;
}
async function download(url,css=false){
 if(/^(data:|#|\/assets\/templates\/ourwedding\/)/.test(url))return url;
 if(manifest[url]&&fs.existsSync(path.join(root,'public',manifest[url].path)))return '/'+manifest[url].path;
 if(pending.has(url))return pending.get(url);
 const promise=(async()=>{
  if(availableBytes()<8*1024*1024)throw Error('Stopped: workspace free space below 8 MB');
  let destination=url;
  // The public image proxy wraps the original public CDN URL.
  const wrapped=url.match(/^https:\/\/owlink\.id\/_ipx\/[^/]+\/(https:\/\/cdn-uploads\.owlink\.id\/.*)$/);
  if(wrapped)destination=wrapped[1];
  let response;
  for(let redirect=0;redirect<5;redirect++){
   const target=new URL(destination);
   if(target.protocol!=='https:'||!allowed.has(target.hostname))throw Error(`Unexpected resource host: ${destination}`);
   response=await fetch(destination,{redirect:'manual',headers:{'User-Agent':'Mozilla/5.0'}});
   if(![301,302,303,307,308].includes(response.status))break;
   destination=new URL(response.headers.get('location'),destination).href;
  }
  if(!response?.ok)throw Error(`HTTP${response?.status} ${url}`);
  const type=response.headers.get('content-type')||'';
  if(type.includes('text/html'))throw Error(`HTML returned for resource ${url}`);
  let bytes=Buffer.from(await response.arrayBuffer());
  css ||= type.includes('text/css');
  if(css)bytes=Buffer.from(await localizeCss(bytes.toString(),destination));
  const ext=css?'.css':type.includes('woff2')?'.woff2':type.includes('woff')?'.woff':path.extname(new URL(destination).pathname).match(/^\.[\w]{2,5}$/)?.[0]||'.bin';
  const sha256=crypto.createHash('sha256').update(bytes).digest('hex'),relative=`assets/templates/ourwedding/${sha256.slice(0,24)}${ext}`;
  fs.writeFileSync(path.join(root,'public',relative),bytes);
  manifest[url]={path:relative,sha256,bytes:bytes.length};
  persist();
  return '/'+relative;
 })();
 pending.set(url,promise);
 try{return await promise;}finally{pending.delete(url);}
}
async function hydrateSource(page){
 const snapshot=await page.evaluate(()=>({cover:document.querySelector('.dl-col__cover')?.outerHTML,coverStyle:document.querySelector('.dl-col__cover')?.getAttribute('style'),bindings:[...document.querySelectorAll('.dynamic-layout [data-block-id]')].map(n=>({id:n.dataset.blockId,type:n.dataset.type,props:n.__vue__?.$props?.block?.props||{},click:n.__vue__?.$props?.block?.click||{}}))}));
 await page.locator('.dl-col__cover [data-type="open_button"] a,.dl-col__cover [data-type="open_button"] button').first().evaluate(node=>node.click());
 await page.locator('.dynamic-layout [data-type="text"] .text-block-wrap').first().waitFor({state:'attached',timeout:60000});
 const sections=page.locator('.dl-col__content > [data-type="canvas"]');
 for(let i=0;i<await sections.count();i++)await sections.nth(i).evaluate(node=>node.scrollIntoView({block:'start'}));
 await page.evaluate(()=>Promise.race([document.fonts.ready,new Promise(resolve=>setTimeout(resolve,10000))]));
 await page.waitForFunction(()=>{
  const widgets=[...document.querySelectorAll('.dynamic-layout [data-type="text"]')].filter(n=>{const p=n.__vue__?.$props?.block?.props;return p?.text?.trim()&&!p.hideIfEmpty;});
  return widgets.length===0||widgets.every(n=>n.querySelector('.text-block-wrap'));
 },{},{timeout:30000});
 await page.evaluate(()=>document.querySelectorAll('audio,video').forEach(media=>media.pause()));
 return snapshot;
}
async function extract(page,snapshot={}){
 return page.evaluate(snapshot=>{
  const source=document.querySelector('.dynamic-layout');
  if(!source)throw Error('Dynamic design root missing');
  const rendered=source.outerHTML;
  const fonts=[...new Set([...source.querySelectorAll('*')].map(n=>getComputedStyle(n).fontFamily))];
  const sheets=[...document.styleSheets].map(sheet=>{
   try{return {base:sheet.href||location.href,text:[...sheet.cssRules].filter(rule=>rule.type!==5||fonts.some(f=>f.includes(rule.style.fontFamily.replaceAll('"','').replaceAll("'",'')))).map(rule=>rule.cssText).join('\n')}}
   catch{return sheet.href?{url:sheet.href}:null;}
  }).filter(Boolean);
  const bindings=[...source.querySelectorAll('[data-block-id]')].map(n=>n.__vue__?.$props?.block?{id:n.dataset.blockId,type:n.dataset.type,props:n.__vue__.$props.block.props||{},click:n.__vue__.$props.block.click||{}}:snapshot.bindings?.find(b=>b.id===n.dataset.blockId)).filter(Boolean);
  for(const binding of snapshot.bindings||[])if(!bindings.some(b=>b.id===binding.id))bindings.push(binding);
  const clone=source.cloneNode(true),content=clone.querySelector('.dl-col__content');
  if(!clone.querySelector('.dl-col__cover')&&snapshot.cover)clone.querySelector('.dl-col')?.insertAdjacentHTML('afterbegin',snapshot.cover);
  const cover=clone.querySelector('.dl-col__cover');
  if(!cover||!content)throw Error('Design cover/content missing');
  for(const node of [clone,...clone.querySelectorAll('.dl-opened')])node.classList.remove('dl-opened');
  if(snapshot.cover){if(snapshot.coverStyle)cover.setAttribute('style',snapshot.coverStyle);else cover.removeAttribute('style');}
  clone.dataset.invitePreviewRoot='';cover.dataset.sourceCover='';content.dataset.sourceContent='';
  const opening=cover.querySelector('[data-type="open_button"] a,[data-type="open_button"] button');
  if(!opening)throw Error('Opening control missing');
  opening.dataset.openInvite='';opening.setAttribute('role','button');opening.tabIndex=0;
  const audio=clone.querySelector('audio');if(audio){audio.id='playAudio';audio.preload='none';}
  const music=clone.querySelector('.dl-music-btn');if(music)music.dataset.sourceAction='playMusic';
  const classify=section=>{
   const text=section.textContent.trim();
   if(section.querySelector('[data-type="rsvp"]'))return 'rsvp';
   if(section.querySelector('[data-type="wishes"],[data-type="wishFields"]'))return 'comments';
   if(section.querySelector('[data-type="gift"]'))return 'gifts';
   if(section.querySelector('[data-type="grid"],[data-type="gallery"]'))return 'gallery';
   const fields=bindings.filter(b=>section.querySelector(`[data-block-id="${b.id}"]`));
   if(fields.some(b=>/\{\{nama_(pria|wanita)\}\}/.test(b.props.text||'')))return 'couple';
   if(fields.some(b=>/\{\{st\./.test(b.props.text||'')))return 'story';
   if(fields.some(b=>/\{\{alamat/.test(b.props.text||'')))return 'events';
   if(fields.some(b=>/\{\{rd\./.test(b.props.text||'')))return 'schedule';
   if(/dress.?code|Dress\s+Code/i.test(text))return 'quote';
   if(fields.some(b=>/\{\{kata_penutup\}\}/.test(b.props.text||'')))return 'footer';
   return 'intro';
  };
  for(const section of content.children){
   if(section.matches('footer.dl-brand'))continue;
   section.dataset.sourceKind=classify(section);
  }
  const demoPhotos=new Set();
  for(const binding of bindings){
   const node=clone.querySelector(`[data-block-id="${binding.id}"]`);if(!node)continue;
   if(binding.type==='text'&&/\{\{/.test(binding.props.text||'')){
    const text=node.querySelector('.text-block')||node;
    text.dataset.owText=binding.props.text;
   }
   if(binding.type==='button'||binding.type==='link'){
    const button=node.querySelector('a,button');
    if(button){
     if(/\{\{/.test(binding.props.url||''))button.dataset.owHref=binding.props.url;
     if(/\{\{/.test(binding.props.text||''))button.dataset.owButton=binding.props.text;
     if(/ig_(pria|wanita)/.test((binding.props.url||'')+(binding.props.text||'')))node.dataset.owDemoOnly='';
    }
   }
   if(binding.type==='image'){
    const image=node.querySelector('img');
    if(image&&(/\.(jpe?g)(\?|$)/i.test(binding.props.src||'')||/^\{\{/.test(binding.props.src||''))){
     node.dataset.owPhoto='cover';
     for(let group=node.parentElement;group&&!group.hasAttribute('data-source-kind')&&group!==cover;group=group.parentElement){
      const labels=bindings.filter(b=>b.type==='text'&&group.querySelector(`[data-block-id="${b.id}"]`)).map(b=>b.props.text||'').join(' ');
      const groom=/\{\{nama_pria\}\}/.test(labels),bride=/\{\{nama_wanita\}\}/.test(labels);
      if(groom&&bride)break;
      if(groom||bride){node.dataset.owPhoto=groom?'groom':'bride';break;}
     }
     for(const img of node.querySelectorAll('img'))demoPhotos.add(img.src);
    }
   }
   if(binding.type==='grid'&&binding.props.dinamis){
    node.dataset.owGallery='';for(const img of node.querySelectorAll('img'))demoPhotos.add(img.src);
   }
  }
  for(const section of clone.querySelectorAll('[data-source-kind="story"],[data-source-kind="schedule"]')){
   for(const group of section.querySelectorAll('[data-type="group"]'))if(group.querySelector('[data-ow-text*="st."],[data-ow-text*="rd."]'))group.dataset.owDemoContent='';
  }
  clone.querySelectorAll('script,noscript,iframe,object,embed,base,link,style').forEach(n=>n.remove());
  const resources=new Set();
  for(const node of [clone,...clone.querySelectorAll('*')]){
   for(const attr of [...node.attributes])if(/^on/i.test(attr.name)||['srcdoc','action','formaction','ping','srcset','data-srcset','autoplay'].includes(attr.name))node.removeAttribute(attr.name);
   for(const attr of ['src','poster']){
    const value=node.getAttribute(attr);if(value&&!value.startsWith('data:')){const absolute=new URL(value,location.href).href;node.setAttribute(attr,absolute);resources.add(absolute);}
   }
   if(node.matches('form')){node.dataset.previewForm='';node.removeAttribute('method');}
   if(node.matches('img')){node.loading='lazy';node.removeAttribute('data-src');}
   if(node.hasAttribute('href')){
    const value=node.getAttribute('href');
    if(value&&!value.startsWith('#')){
     const url=new URL(value,location.href);
     if(url.protocol==='https:'&&['www.google.com','maps.google.com','maps.app.goo.gl','calendar.google.com'].includes(url.hostname)){node.setAttribute('href',url.href);node.setAttribute('rel','noopener noreferrer');}
     else node.setAttribute('href','#');
    }
   }
  }
  cover.querySelectorAll('img').forEach(img=>img.loading='eager');
  return {rendered,body:clone.outerHTML,sheets,resources:[...resources],demo_photos:[...demoPhotos],music:audio?.src,title:document.title,bindings,body_class:document.body.className};
 },snapshot);
}
async function enrichSource(page,data){
 const result=await page.evaluate(({html,bindings})=>{
  const document=new DOMParser().parseFromString(html,'text/html');
  const source=document.querySelector('[data-invite-preview-root]');
  const eventPattern=/\{\{rd\.(\d+)\.(?:date|schedule_address|schedule_location)/g;
  const indices=element=>[...new Set([...element.querySelectorAll('[data-ow-text],[data-ow-href]')].flatMap(n=>[...(n.dataset.owText||n.dataset.owHref||'').matchAll(eventPattern)].map(m=>m[1])))];
  const demoPhotos=new Set();
  for(const binding of bindings){
   const node=source.querySelector(`[data-block-id="${binding.id}"]`);if(!node)continue;
   if(binding.click?.action==='music'){
    node.dataset.sourceAction='playMusic';
    if(!node.querySelector('a,button')){node.setAttribute('role','button');node.tabIndex=0;node.setAttribute('aria-label','Putar atau jeda musik');}
   }
   if(binding.click?.action==='scroll'&&binding.click.scrollTo){node.dataset.owScroll=binding.click.scrollTo;if(!node.querySelector('a,button')){node.setAttribute('role','button');node.tabIndex=0;}}
   if(binding.type==='button'||binding.type==='link'){
    const button=node.querySelector('a,button');
    if(button){if(/\{\{/.test(binding.props.url||''))button.dataset.owHref=binding.props.url;if(/\{\{/.test(binding.props.text||''))button.dataset.owButton=binding.props.text;}
    if(/ig_(pria|wanita)/.test((binding.props.url||'')+(binding.props.text||'')))node.dataset.owDemoOnly='';
   }
   if(binding.type==='wishFields'){node.dataset.owWishes='';const section=node.closest('[data-source-kind]');if(section)section.dataset.sourceKind='comments';}
   if(binding.type==='date'&&binding.props.useWedding){
    node.dataset.owDate=binding.props.format||'full-day';
    if(binding.props.format==='countdown')node.querySelectorAll('.db-cd > span').forEach((span,i)=>{span.dataset.sourceCountdown=['days','hours','minutes','seconds'][i]||'';});
   }
   if(binding.type==='add_calendar'&&binding.props.source==='wedding'){
    const button=node.querySelector('a,button');if(button)button.dataset.owCalendar='';
   }
   const images=binding.props.images||[];
   const photoCollection=images.length>0&&images.every(image=>/\.(?:jpe?g)(?:\?|$)/i.test(typeof image==='string'?image:image.src||'')||/^\{\{/.test(typeof image==='string'?image:image.src||''));
   if((['grid','slider','gallery'].includes(binding.type))&&(binding.props.dinamis||photoCollection)){
    node.dataset.owGallery='';for(const image of node.querySelectorAll('img'))demoPhotos.add(image.src);
    const section=node.closest('[data-source-kind]');if(section)section.dataset.sourceKind='gallery';
   }
  }
  for(const section of source.querySelectorAll('[data-source-kind]')){
   const labels=[...section.querySelectorAll('[data-ow-text]')].map(n=>n.dataset.owText).join(' ');
   if(indices(section).length){
    section.dataset.sourceKind='events';
    section.querySelectorAll('[data-ow-demo-content]').forEach(n=>n.removeAttribute('data-ow-demo-content'));
    for(const label of section.querySelectorAll('[data-ow-text]')){
     const match=label.dataset.owText.match(/\{\{rd\.(\d+)\.date/);if(!match)continue;
     let card=label.closest('[data-type="group"],[data-type="block"]');
     if(!card||!section.contains(card))card=section;
     if(card===section&&indices(section).length>1)continue;
     for(let ancestor=card.parentElement;ancestor&&ancestor!==section;ancestor=ancestor.parentElement){
      if(ancestor.matches('[data-type="group"],[data-type="block"]')&&indices(ancestor).length===1)card=ancestor;
     }
     card.dataset.owEventSlot=match[1];
    }
   }
   for(const label of section.querySelectorAll('[data-ow-text]')){
    if(!/\{\{ws\.\d+\./.test(label.dataset.owText))continue;
    const group=label.closest('[data-type="group"],[data-type="block"]');
    if(group&&group!==section&&section.contains(group))group.dataset.owDemoContent='';
   }
   if(section.dataset.sourceKind==='couple'){
    const groom=/\{\{nama_pria\}\}/.test(labels),bride=/\{\{nama_wanita\}\}/.test(labels);
    if(groom!==bride)section.querySelectorAll('[data-ow-photo]').forEach(n=>n.dataset.owPhoto=groom?'groom':'bride');
    else{
     const fields=[...section.querySelectorAll('[data-ow-photo],[data-ow-text]')],photos=fields.filter(n=>n.hasAttribute('data-ow-photo'));
     const candidates=photos.map(photo=>{
      const next=fields.slice(fields.indexOf(photo)+1).find(n=>n.hasAttribute('data-ow-photo')||/\{\{nama_(pria|wanita)\}\}/.test(n.dataset.owText||''));
      return {photo,role:next?.dataset.owText?.match(/\{\{nama_(pria|wanita)\}\}/)?.[1]};
     }).filter(n=>n.role);
     if(photos.length===2&&candidates.length===2&&new Set(candidates.map(n=>n.role)).size===2)for(const {photo,role}of candidates)photo.dataset.owPhoto=role==='pria'?'groom':'bride';
    }
   }
  }
  const absoluteImages=bindings.filter(b=>b.type==='image'&&/^https:\/\//.test(b.props.src||''));
  const textWidgets=bindings.filter(b=>b.type==='text'&&b.props.text?.trim());
  const requiredText=textWidgets.filter(b=>!b.props.hideIfEmpty);
  const missingText=requiredText.filter(b=>!source.querySelector(`[data-block-id="${b.id}"] .text-block-wrap`)).map(b=>b.id);
  const missingImages=absoluteImages.filter(b=>!source.querySelector(`[data-block-id="${b.id}"] img`)).map(b=>b.id);
  const stats={bound_widgets:bindings.length,expected_text_widgets:textWidgets.length,required_text_widgets:requiredText.length,rendered_text_widgets:source.querySelectorAll('[data-type="text"] .text-block-wrap').length,missing_required_text_widgets:missingText,expected_absolute_image_widgets:absoluteImages.length,rendered_absolute_image_widgets:absoluteImages.length-missingImages.length,missing_absolute_image_widgets:missingImages,rendered_images:source.querySelectorAll('img').length,photo_collections:source.querySelectorAll('[data-ow-gallery]').length};
  return {body:source.outerHTML,demo_photos:[...demoPhotos],stats};
 },{html:data.body,bindings:data.bindings});
 data.body=result.body;data.demo_photos=[...new Set([...data.demo_photos,...result.demo_photos])];data.capture_stats=result.stats;
 return data;
}
async function capture(page,entry){
 const target=path.join(output,entry.source_id+'.json');
 if(fs.existsSync(target)&&!process.argv.includes('--refresh')){console.log(`${entry.name}: cached`);return;}
 const extractedPath=path.join(work,'rendered',entry.source_id+'-extracted.json');
 const compressedPath=extractedPath+'.gz';
 let data;
 if(process.argv.includes('--reuse-source'))for(const cached of [compressedPath,extractedPath]){
  if(!fs.existsSync(cached))continue;
  try{
   data=JSON.parse(cached.endsWith('.gz')?zlib.gunzipSync(fs.readFileSync(cached)):fs.readFileSync(cached));
   if(data.bindings.filter(b=>b.type==='text'&&b.props.text?.trim()).length>5&&!/class="text-block(?:-wrap|\s|")/.test(data.rendered)){data=null;console.warn(`${entry.name}: cached widgets were not hydrated; reloading source`);break;}
   console.log(`${entry.name}: resuming saved source`);break;
  }
  catch{console.warn(`${entry.name}: incomplete source cache; reloading source`);}
 }
 if(!data){
  console.log(`${entry.name}: loading source`);
  await page.goto(entry.source_url,{waitUntil:'domcontentloaded',timeout:90000});
  await page.locator('.dynamic-layout .dl-col__content [data-type]').first().waitFor({state:'attached',timeout:90000});
  // Widgets mount asynchronously after the source canvas; wait for the real opening control before cloning.
  await page.locator('.dl-col__cover [data-type="open_button"] a,.dl-col__cover [data-type="open_button"] button').first().waitFor({state:'attached',timeout:60000});
  await page.evaluate(()=>Promise.race([document.fonts.ready,new Promise(resolve=>setTimeout(resolve,20000))]));
  const snapshot=await hydrateSource(page);
  data=await extract(page,snapshot);
  writeBytes(compressedPath,zlib.gzipSync(JSON.stringify(data)));
  console.log(`${entry.name}: extracted ${data.resources.length} media and ${data.sheets.length} stylesheets`);
  if(process.argv.includes('--screenshots')){
   process.env.PW_TEST_SCREENSHOT_NO_FONTS_READY='1';
   try{await page.screenshot({path:path.join(work,'rendered',entry.source_id+'-source.jpg'),type:'jpeg',quality:65,timeout:10000});}
   catch(error){console.warn(`${entry.name}: source screenshot unavailable (${error.message.split('\n')[0]})`);}
  }
 }
 await enrichSource(page,data);
 const replacements=new Map(),sourceUnavailableMedia=[];
 for(let start=0;start<data.resources.length;start+=2){
  for(const [url,local]of await Promise.all(data.resources.slice(start,start+2).map(async url=>{
   try{return [url,await download(url)];}
   catch(error){
    if(url!==data.music||!/^HTTP404 /.test(error.message))throw error;
    const candidates=[...inventory].sort((a,b)=>(b.source_id===606065566)-(a.source_id===606065566));
    for(const candidate of candidates){
     const file=path.join(output,candidate.source_id+'.json');if(!fs.existsSync(file))continue;
     const fallback=JSON.parse(fs.readFileSync(file));if(!fallback.music?.startsWith('/assets/templates/ourwedding/')||!fs.existsSync(path.join(root,'public',fallback.music)))continue;
     const original=Object.entries(manifest).find(([,asset])=>'/'+asset.path===fallback.music)?.[0];
     sourceUnavailableMedia.push({url,reason:'HTTP404',replacement_path:fallback.music,replacement_source_url:original||null,replacement_template_url:fallback.source_url,captured_at:new Date().toISOString()});
     console.warn(`${entry.name}: unavailable source audio replaced with cached audio from ${candidate.name}`);return [url,fallback.music];
    }
    throw error;
   }
  })))replacements.set(url,local);
 }
 let head='';const sourceUnavailableStyles=[];
 for(const sheet of data.sheets){
  // Source font aliases resolve through its theme; the unresolved Google URLs themselves return HTTP 400.
  if(sheet.url&&/^https:\/\/fonts\.googleapis\.com\/css\?family=master:/.test(sheet.url))continue;
  if(sheet.url){
   if(unavailableStyles[sheet.url]){sourceUnavailableStyles.push({url:sheet.url,reason:unavailableStyles[sheet.url]});continue;}
   try{head+=`<link rel="stylesheet" href="${await download(sheet.url,true)}">\n`;}
   catch(error){
    if(!/^HTTP(?:400|404) /.test(error.message))throw error;
    unavailableStyles[sheet.url]=error.message.split(' ')[0];sourceUnavailableStyles.push({url:sheet.url,reason:unavailableStyles[sheet.url]});
    fs.writeFileSync(unavailableStylesPath,JSON.stringify(unavailableStyles,null,2)+'\n');
    console.warn(`${entry.name}: source stylesheet unavailable (${unavailableStyles[sheet.url]}) ${sheet.url}`);
   }
  }
  else {const css=await localizeCss(sheet.text,sheet.base);const hash=crypto.createHash('sha256').update(css).digest('hex').slice(0,24);fs.writeFileSync(path.join(assets,hash+'.css'),css);head+=`<link rel="stylesheet" href="/assets/templates/ourwedding/${hash}.css">\n`;}
 }
 let body=await localizeCss(data.body,entry.source_url,true);
 for(const [url,local]of [...replacements].sort((a,b)=>b[0].length-a[0].length))body=body.replaceAll(url.replaceAll('&','&amp;'),local).replaceAll(url,local);
 head+='<link rel="stylesheet" href="/assets/css/ourwedding-preview.css">\n';
 const doc={provider:'ourwedding',source_id:entry.source_id,remote_id:entry.remote_id,source_slug:entry.source_slug,source_url:entry.source_url,event_type:'wedding',source_region_version:2,title:data.title,body_class:data.body_class,head,body,music:replacements.get(data.music),demo_photos:data.demo_photos.map(url=>replacements.get(url)).filter(Boolean),vendor_scripts:['/assets/js/ourwedding-preview.js'],source_unavailable_styles:sourceUnavailableStyles,source_unavailable_media:sourceUnavailableMedia,capture_stats:data.capture_stats};
 doc.text=await page.evaluate(html=>{const parsed=new DOMParser().parseFromString(html,'text/html');return [...parsed.querySelector('[data-source-content]').querySelectorAll('h1,h2,h3,p')].map(n=>n.textContent.trim()).filter(Boolean);},body);
 writeJson(target,doc);persist();
 console.log(`${entry.name} (${entry.source_id}): ${data.resources.length} media, ${doc.text.length} text blocks`);
}
if(require.main===module)(async()=>{
 const taskTemp=path.resolve(work,'temp');
 if(!taskTemp.startsWith(work+path.sep))throw Error('Capture temp directory is outside its workspace');
 process.env.TEMP=taskTemp;process.env.TMP=taskTemp;
 const offset=Number(process.argv[2]||0),count=Number(process.argv[3]||20);
 try{
  for(const entry of inventory.slice(offset,offset+count)){
   if(fs.existsSync(path.join(output,entry.source_id+'.json'))&&!process.argv.includes('--refresh')){console.log(`${entry.name}: cached`);continue;}
   if(availableBytes()<15*1024*1024){failures.push({source_id:entry.source_id,message:'Stopped: workspace free space below 15 MB'});console.error('Capture stopped: workspace free space below 15 MB');process.exitCode=1;break;}
   fs.mkdirSync(taskTemp,{recursive:true});
   let browser;
   try{
    browser=await chromium.launch({executablePath:'C:/Program Files/Google/Chrome/Application/chrome.exe',headless:true,args:['--mute-audio','--disk-cache-size=1048576','--media-cache-size=1048576','--disable-gpu-shader-disk-cache','--disable-component-update','--disable-features=MediaRouter,OptimizationHints,AutofillServerCommunication']});
    // Desktop source markup contains the complete invitation while its mobile variant is mounted after opening.
    const context=await browser.newContext({viewport:{width:1262,height:844},reducedMotion:'reduce',serviceWorkers:'block'});
    await context.route(/googletagmanager|google-analytics|facebook\.net|clarity\.ms/,r=>r.abort());
    const page=await context.newPage();await capture(page,entry);
   }catch(error){failures.push({source_id:entry.source_id,message:error.message});console.error(`${entry.name}: ${error.message}`);process.exitCode=1;if(error.message.startsWith('Stopped:'))break;}
   finally{if(browser)await browser.close();if(taskTemp.startsWith(work+path.sep))fs.rmSync(taskTemp,{recursive:true,force:true});persist();}
  }
 }finally{persist();writeJson(path.join(work,'failures.json'),failures);}
})().catch(error=>{console.error(error);process.exitCode=1});
module.exports={download,localizeCss,extract,enrichSource};
