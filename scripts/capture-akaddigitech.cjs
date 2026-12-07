/* Import observed public source markup and assets; no source scripts or endpoints. */
const fs = require('node:fs');
const path = require('node:path');
const crypto = require('node:crypto');
const {chromium} = require('../storage/app/visual-tools/node_modules/playwright');
const fetch = require('./lib/source-fetch.cjs');
const root = path.resolve(__dirname, '..');
const work = path.join(root, 'storage/app/akaddigitech-research/batch-001');
const output = path.join(root, 'resources/catalog/akaddigitech/previews');
const assetDirectory = path.join(root, 'public/assets/templates/akaddigitech');
for (const directory of [output, assetDirectory]) fs.mkdirSync(directory, {recursive:true});
const inventory = JSON.parse(fs.readFileSync(path.join(work, 'inventory.json')));
const manifestPath = path.join(output, 'assets.json');
const manifest = fs.existsSync(manifestPath) ? JSON.parse(fs.readFileSync(manifestPath)) : {};
const pending = new Map();
const failures = new Map();
const allowed = new Set(['inv.akaddigitech.id','fonts.googleapis.com','fonts.gstatic.com','cdn.jsdelivr.net','unpkg.com','lottie.host','s.w.org','media.tenor.com','media1.tenor.com','secure.gravatar.com']);
const escapeAttribute = value => value.replaceAll('&','&amp;').replaceAll('"','&quot;');
function nativeParticles(html) {
 const effects=new Map();
 for(const match of html.matchAll(/particlesJS\(\s*["']([\w-]+)["']\s*,\s*(\{[\s\S]*?\})\s*\)/g))effects.set(match[1],{id:match[1],config:JSON.parse(match[2])});
 return [...effects.values()];
}
async function download(url, css=false) {
  if (/^(data:|#|\/assets\/templates\/akaddigitech\/)/.test(url)) return url;
  const parsed=new URL(url);
  if(parsed.protocol!=='https:' || !allowed.has(parsed.hostname)) throw Error(`Unexpected asset: ${url}`);
  if(manifest[url] && fs.existsSync(path.join(root,'public',manifest[url].path)))return '/'+manifest[url].path;
  if(pending.has(url))return pending.get(url);
  const promise=(async()=>{
    let response, destination=url;
    for(let redirects=0;redirects<5;redirects++) {
      const target=new URL(destination);
      if(target.protocol!=='https:' || !allowed.has(target.hostname))throw Error(`Unexpected redirect: ${destination}`);
      for(let attempt=0;attempt<3;attempt++) {
        try {
          response=await fetch(destination,{redirect:'manual',headers:{'User-Agent':'Mozilla/5.0 Chrome/131.0.0.0 Safari/537.36'}});
          if(response.ok || response.status===404 || response.status<500)break;
        } catch(error) {if(attempt===2)throw error;}
      }
      if(![301,302,303,307,308].includes(response.status))break;
      destination=new URL(response.headers.get('location'),destination).href;
    }
    if(!response?.ok)throw Error(`HTTP ${response?.status} ${url}`);
    const contentType=response.headers.get('content-type')||'';
    if(contentType.includes('text/html'))throw Error(`Asset is HTML: ${url}`);
    let data=Buffer.from(await response.arrayBuffer());
    css ||= contentType.includes('text/css');
    if(css)data=Buffer.from(await localizeCss(data.toString(),response.url||url));
    const ext=css?'.css':contentType.includes('woff2')?'.woff2':contentType.includes('woff')?'.woff':path.extname(parsed.pathname).match(/^\.[a-z0-9]{2,6}$/i)?.[0]||'.bin';
    const hash=crypto.createHash('sha256').update(data).digest('hex');
    const relative='assets/templates/akaddigitech/'+hash.slice(0,24)+ext;
    fs.writeFileSync(path.join(root,'public',relative),data);
    manifest[url]={path:relative,sha256:hash,bytes:data.length};
    return '/'+relative;
  })();
  pending.set(url,promise);
  try{return await promise;}finally{pending.delete(url);}
}
async function localizeCss(css,base) {
  for(const ref of [...css.matchAll(/url\(\s*(['"]?)(.*?)\1\s*\)/g)]) {
    if(!ref[2] || /^(data:|#|\/assets\/templates\/akaddigitech\/)/.test(ref[2]))continue;
    const value=ref[2].replaceAll('&amp;','&').replaceAll('&quot;','"').replace(/^['"]|['"]$/g,'');
    const url=new URL(value,base).href;
    try {css=css.replaceAll(ref[0],`url(${await download(url)})`);}
    catch(error){failures.set(url,error.message);css=css.replaceAll(ref[0],'none');}
  }
  for(const ref of [...css.matchAll(/@import\s+['"]([^'"]+)['"]\s*;/g)]) {
    const url=new URL(ref[1],base).href;
    try{css=css.replaceAll(ref[0],`@import url("${await download(url,true)}");`);}
    catch(error){failures.set(url,error.message);css=css.replaceAll(ref[0],'');}
  }
  return css;
}
function photoBackgrounds(document) {
 const photos=new Set(document.demo_photos);
 const styles=[document.head];
 for(const match of document.head.matchAll(/href="(\/assets\/templates\/akaddigitech\/[a-f0-9]+\.css)"/g))styles.push(fs.readFileSync(path.join(root,'public',match[1]),'utf8'));
 const backgrounds=new Map();
 for(const css of styles)for(const rule of css.matchAll(/([^{}]+)\{([^{}]*)\}/g)){
  const image=rule[2].match(/background-image\s*:\s*url\(\s*['"]?([^'"\s)]+)/)?.[1];
  if(!photos.has(image))continue;
  for(const selector of rule[1].split(',').map(value=>value.trim())){
   if(selector.startsWith(`.elementor-${document.source_id} `)&&!/[{},<]/.test(selector))backgrounds.set(selector,{selector,path:image});
  }
 }
 return [...backgrounds.values()];
}
async function extract(page,html,entry) {
 return page.evaluate(({html,entry})=>{
  const dom=new DOMParser().parseFromString(html,'text/html');
  const post=dom.querySelector('[data-elementor-type="wp-post"],[data-elementor-type="wp-page"]');
  if(!post)throw Error('Source post not found');
  const absolute=value=>new URL(value,entry.source_url).href;
  const sheets=[...dom.querySelectorAll('style,link[rel="stylesheet"]')].map(node=>node.tagName==='STYLE'?{text:node.textContent}:{url:absolute(node.getAttribute('href')),media:node.getAttribute('media')||'all'});
  const bodyClass=dom.body.className;
  post.querySelectorAll('script,noscript,iframe,object,embed,base,#stickerModal,#sticker_preview_wrapper,#sticker_preview,.sticker-modal,.sticker-picker,.akd-sticker-picker,#preloader-akad,#preloader,.preloader').forEach(node=>node.remove());
  const openingCandidates=[...post.querySelectorAll('#tombol-buka,#tombolbuka,#btnOpens,.btn-buka')];
  const opening=openingCandidates[0]||[...post.querySelectorAll('a,button')].find(node=>/buka|begin|masuk/i.test(node.textContent));
  if(!opening)throw Error('Opening control not found');
  let cover=opening;
  for(let parent=cover.parentElement;parent&&parent!==post;parent=parent.parentElement){
   if(parent.querySelectorAll('h1,h2,h3').length>8)break;
   cover=parent;
  }
  cover.setAttribute('data-source-cover','');
  for(const control of openingCandidates.length?openingCandidates:[opening]){
   const button=control.matches('a,button')?control:control.querySelector('a,button')||control;
   button.setAttribute('data-open-invite','');
   button.setAttribute('role','button');button.setAttribute('tabindex','0');
   if(button.tagName==='A')button.setAttribute('href','#');
  }
  const parent=cover.parentElement;
  const content=dom.createElement('div');content.setAttribute('data-source-content','');content.style.display='contents';
  for(const child of [...parent.children])if(child!==cover)content.append(child);
  parent.append(content);
  for(const node of post.querySelectorAll('*')){
   for(const attribute of [...node.attributes]){
    if(/^on/i.test(attribute.name)||['srcdoc','action','formaction','ping'].includes(attribute.name))node.removeAttribute(attribute.name);
   }
   if(node.tagName==='A'){
    const href=node.getAttribute('href')||'';
    if(/^javascript:/i.test(href))node.setAttribute('href','#');
    else if(href&&!href.startsWith('#'))node.setAttribute('href',absolute(href));
    node.setAttribute('rel','noopener noreferrer');
   }
   if(node.tagName==='IMG'){
    const src=node.getAttribute('data-lazy-src')||node.getAttribute('data-src')||node.getAttribute('src');
    if(src&&!src.startsWith('data:'))node.setAttribute('src',absolute(src));
    node.removeAttribute('srcset');node.removeAttribute('sizes');node.removeAttribute('data-lazy-srcset');
    node.setAttribute('loading','lazy');
   }
   if(node.tagName==='SOURCE'){
    const src=node.getAttribute('src');
    if(src)node.setAttribute('src',absolute(src));
    node.removeAttribute('srcset');
   }
   if(node.hasAttribute('data-settings')){
    try{
     const settings=JSON.parse(node.getAttribute('data-settings'));
     const gallery=settings.background_slideshow_gallery||[];
     if(gallery.length){
      node.setAttribute('data-akad-slideshow',JSON.stringify(gallery.map(item=>absolute(item.url))));
      node.setAttribute('data-akad-slide-duration',String(settings.background_slideshow_slide_duration||5000));
      const slideshow=dom.createElement('div');slideshow.className='elementor-background-slideshow';
      gallery.forEach((item,i)=>{const slide=dom.createElement('div');slide.className='elementor-background-slideshow__slide';slide.setAttribute('data-akad-slide','');slide.style.opacity=i?'0':'1';const image=dom.createElement('div');image.className='elementor-background-slideshow__slide__image';image.style.backgroundImage=`url("${absolute(item.url)}")`;slide.append(image);slideshow.append(slide);});
      node.prepend(slideshow);
     }
    }catch{}
   }
  }
  const photoUrls=new Set([...post.querySelectorAll('img[src]')].map(n=>n.getAttribute('src')).filter(src=>/uploads\//.test(src)&&!/(?:logo|bank|bca|bri|mandiri|ornamen|ornament|flower|frame|gunungan|wayang|pattern|border|leaf|daun)/i.test(src)));
  for(const slide of post.querySelectorAll('[data-akad-slideshow]'))for(const url of JSON.parse(slide.getAttribute('data-akad-slideshow')))photoUrls.add(url);
  for(const image of cover.querySelectorAll('img'))image.loading='eager';
  const resources=new Set();
  for(const node of post.querySelectorAll('[src],[poster],[data-akad-slideshow]')){
   for(const attribute of ['src','poster']){
    const value=node.getAttribute(attribute);if(value&&!value.startsWith('data:'))resources.add(absolute(value));
   }
   if(node.hasAttribute('data-akad-slideshow'))for(const value of JSON.parse(node.getAttribute('data-akad-slideshow')))resources.add(value);
  }
  for(const link of post.querySelectorAll('a[href]'))if(/\.(jpe?g|png|webp|gif)(\?|$)/i.test(link.href))resources.add(link.href);
  const text=[...post.querySelectorAll('h1,h2,h3,h4,p')].map(n=>n.textContent.trim()).filter(Boolean);
  return {body:post.outerHTML,body_class:bodyClass,head:sheets,resources:[...resources],demo_photos:[...photoUrls],text,title:dom.title,music:post.querySelector('audio source')?.getAttribute('src')||post.querySelector('audio')?.getAttribute('src')||'',cover_id:cover.getAttribute('data-id')};
 },{html,entry});
}
async function capture(page,entry){
 const target=path.join(output,entry.source_id+'.json');
 if(fs.existsSync(target)&&!process.argv.includes('--refresh')){console.log(`${entry.source_id} cached`);return;}
 const raw=fs.readFileSync(entry.cache,'utf8');
 const data=await extract(page,raw,entry);
 const particleEffects=nativeParticles(raw);
 let body=await localizeCss(data.body,entry.source_url);
 const needed=[...new Set([...data.resources,data.music,entry.thumbnail_url].filter(Boolean))];
 const replacements=new Map();
 for(let start=0;start<needed.length;start+=6){
  const settled=await Promise.allSettled(needed.slice(start,start+6).map(async url=>{
   try{return [url,await download(url)];}catch(error){failures.set(url,error.message);throw error;}
  }));
  for(const item of settled)if(item.status==='fulfilled')replacements.set(...item.value);
  const failed=settled.find(item=>item.status==='rejected');
  if(failed)throw failed.reason;
 }
 let head='';
 for(const sheet of data.head){
  if(sheet.url){try{head+=`<link rel="stylesheet" href="${escapeAttribute(await download(sheet.url,true))}" media="${escapeAttribute(sheet.media)}">\n`;}catch(error){failures.set(sheet.url,error.message);throw error;}}
  else head+=`<style>${await localizeCss(sheet.text,entry.source_url)}</style>\n`;
 }
 for(const [url,local]of replacements){body=body.replaceAll(url,local).replaceAll(url.replaceAll('/','\\/'),local);head=head.replaceAll(url,local);}
 const document={provider:'akaddigitech',source_id:entry.source_id,source_url:entry.source_url,event_type:'wedding',source_region_version:2,title:data.title,body_class:data.body_class,head,body,text:data.text,music:replacements.get(data.music)||'',demo_photos:data.demo_photos.map(url=>replacements.get(url)).filter(Boolean),thumbnail:replacements.get(entry.thumbnail_url),cover_id:data.cover_id};
 if(particleEffects.length){
  document.particle_effects=particleEffects;
  document.particle_library=await download('https://cdn.jsdelivr.net/particles.js/2.0.0/particles.min.js');
  document.vendor_scripts=[document.particle_library];
  for(const effect of particleEffects)document.body=document.body.replace(`id="${effect.id}"`,`id="${effect.id}" data-akad-particles="${escapeAttribute(JSON.stringify(effect.config))}"`);
 }
 document.demo_backgrounds=photoBackgrounds(document);
 fs.writeFileSync(target,JSON.stringify(document,null,2)+'\n');
 fs.writeFileSync(manifestPath,JSON.stringify(manifest,null,2)+'\n');
 console.log(`${entry.source_id} ${entry.name}: ${needed.length} local resources, ${data.text.length} text blocks`);
}
if(require.main===module)(async()=>{
 const browser=await chromium.launch({executablePath:'C:/Program Files/Google/Chrome/Application/chrome.exe',headless:true});
 try{
  const page=await browser.newPage();
  const offset=Number(process.argv[2]||0), count=Number(process.argv[3]||20);
  for(const entry of inventory.slice(offset,offset+count))await capture(page,entry);
 }finally{
  fs.writeFileSync(manifestPath,JSON.stringify(manifest,null,2)+'\n');
  fs.writeFileSync(path.join(work,'asset-failures.json'),JSON.stringify([...failures],null,2)+'\n');
  await browser.close();
 }
})().catch(error=>{console.error(error);process.exitCode=1;});
module.exports={download,localizeCss,extract,photoBackgrounds,nativeParticles,persist:()=>fs.writeFileSync(manifestPath,JSON.stringify({...JSON.parse(fs.readFileSync(manifestPath,'utf8')),...manifest},null,2)+'\n')};
