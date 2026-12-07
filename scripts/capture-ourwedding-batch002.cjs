/* Save the rendered public design and local media; source application code is not shipped. */
const fs=require('node:fs'),path=require('node:path'),crypto=require('node:crypto'),zlib=require('node:zlib');
const {chromium}=require('../storage/app/visual-tools/node_modules/playwright');
const fetch=require('./lib/source-fetch.cjs');
const root=path.resolve(__dirname,'..'),work=path.join(root,'storage/app/ourwedding-research/batch-002');
const output=path.join(root,'resources/catalog/ourwedding/previews'),assets=path.join(root,'public/assets/templates/ourwedding/batch-002');
for(const dir of [work,output,assets,path.join(work,'rendered')])fs.mkdirSync(dir,{recursive:true});
const inventory=JSON.parse(fs.readFileSync(path.join(root,'docs/references/ourwedding-batch002-2026-12-03.json'))).templates;
const manifestPath=path.join(work,'assets.json'),manifest=fs.existsSync(manifestPath)?JSON.parse(fs.readFileSync(manifestPath)):{};

const sharedManifest={};
for(const other of ['resources/catalog/ourwedding/previews/assets.json','storage/app/ourwedding-research/batch-003/assets.json']){const f=path.join(root,other);if(fs.existsSync(f)){try{Object.assign(sharedManifest,JSON.parse(fs.readFileSync(f)));}catch{}}}
const allowed=new Set(['our-wedding.link','api.our-wedding.link','api.owlink.id','cdn-uploads.owlink.id','owlink.id','fonts.googleapis.com','fonts.gstatic.com','cdnjs.cloudflare.com','fastly.jsdelivr.net','cdn.jsdelivr.net','images.unsplash.com','images.ctfassets.net','assets.ctfassets.net']);
const pending=new Map(),failures=[];
const unavailableStylesPath=path.join(work,'unavailable-styles.json');
const unavailableStyles=fs.existsSync(unavailableStylesPath)?JSON.parse(fs.readFileSync(unavailableStylesPath)):{};
const writeBytes=(target,value)=>{const temporary=target+'.tmp';fs.writeFileSync(temporary,value);fs.renameSync(temporary,target);};
const writeJson=(target,value)=>writeBytes(target,JSON.stringify(value,null,2)+'\n');
const persist=()=>writeJson(manifestPath,manifest);
const availableBytes=()=>{const disk=fs.statfsSync(root);return disk.bavail*disk.bsize;};
const urlRefs=/url\(\s*(?:(['"])(.*?)\1|([^)]*))\s*\)/gs;
async function localizeCss(css,base,html=false){
 for(const match of [...css.matchAll(urlRefs)]){
  let value=(match[2]??match[3]).trim().replaceAll('&quot;','"').replaceAll('&#39;',"'").replaceAll('&amp;','&');
  if((value.startsWith('"')&&value.endsWith('"'))||(value.startsWith("'")&&value.endsWith("'")))value=value.slice(1,-1);
  if(!value||/^(data:|#|%23|\/assets\/templates\/ourwedding\/)/.test(value))continue;
  const url=new URL(value.replaceAll('&amp;','&'),base).href;
  const quote=html?'&quot;':'"';
  try{css=css.replaceAll(match[0],`url(${quote}${await download(url)}${quote})`);}
  catch(error){
   if(!/^HTTP404 /.test(error.message)||!/\.(?:ttf|otf|woff2?)(?:\?|$)/i.test(url))throw error;
   unavailableStyles[url]='HTTP404';writeJson(unavailableStylesPath,unavailableStyles);
   css=css.replaceAll(match[0],'local("__source_font_unavailable__")');
  }
 }
 for(const match of [...css.matchAll(/@import\s+(?:url\()?['"]([^'"]+)['"]\)?\s*;/g)]){
  if(match[1].startsWith('/assets/templates/ourwedding/'))continue;
  css=css.replaceAll(match[0],`@import url("${await download(new URL(match[1],base).href,true)}");`);
 }
 return css;
}
async function download(url,css=false){
 if(/^(data:|#|\/assets\/templates\/ourwedding\/)/.test(url))return url;
 const cached=manifest[url]||sharedManifest[url];
 if(cached?.path?.startsWith('assets/')&&!cached.path.includes('..')){const file=path.join(root,'public',cached.path);if(fs.existsSync(file)&&fs.statSync(file).size===cached.bytes&&crypto.createHash('sha256').update(fs.readFileSync(file)).digest('hex')===cached.sha256){manifest[url]=cached;return '/'+cached.path;}}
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
   const publicBirdSprite=destination==='https://s3-us-west-2.amazonaws.com/s.cdpn.io/174479/bird-cells-new.svg';
   if(target.protocol!=='https:'||!allowed.has(target.hostname)&&!publicBirdSprite)throw Error(`Unexpected resource host: ${destination}`);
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
  const sha256=crypto.createHash('sha256').update(bytes).digest('hex'),relative=`assets/templates/ourwedding/batch-002/${sha256.slice(0,24)}${ext}`;
  fs.writeFileSync(path.join(root,'public',relative),bytes);
  manifest[url]={path:relative,sha256,bytes:bytes.length};
  persist();
  return '/'+relative;
 })();
 pending.set(url,promise);
 try{return await promise;}finally{pending.delete(url);}
}
const {extract:extractDynamic,enrichSource}=require('./capture-ourwedding.cjs');
const {prepare}=require('./lib/ourwedding-batch002-source.cjs');
const {extractLegacy,ensureOpening}=require('./lib/ourwedding-batch002-normalize.cjs');
async function capture(page,entry){
 const target=path.join(output,entry.source_id+'.json');
 if(fs.existsSync(target)&&!process.argv.includes('--refresh')){console.log(`${entry.name}: cached`);return;}
 const extractedPath=path.join(work,'rendered',entry.source_id+'-extracted.json');
 const compressedPath=extractedPath+'.gz';
 let data;
 if(process.argv.includes('--reuse-source'))for(const cached of [compressedPath,extractedPath]){
  if(!fs.existsSync(cached))continue;
  try{data=JSON.parse(cached.endsWith('.gz')?zlib.gunzipSync(fs.readFileSync(cached)):fs.readFileSync(cached));console.log(`${entry.name}: resuming saved source`);break;}
  catch{console.warn(`${entry.name}: incomplete source cache; reloading source`);}
 }
 if(!data){
  console.log(`${entry.name}: loading source`);
  await page.goto(entry.source_url,{waitUntil:'commit',timeout:60000});
  await prepare(page,entry);
  await ensureOpening(page);
  await page.evaluate(()=>Promise.race([document.fonts.ready,new Promise(resolve=>setTimeout(resolve,20000))]));
  data=await (await page.locator('.dynamic-layout').count()?extractDynamic(page):extractLegacy(page));
  writeBytes(compressedPath,zlib.gzipSync(JSON.stringify(data)));
  console.log(`${entry.name}: extracted ${data.resources.length} media and ${data.sheets.length} stylesheets`);
  if(process.argv.includes('--screenshots')){
   process.env.PW_TEST_SCREENSHOT_NO_FONTS_READY='1';
   try{await page.screenshot({path:path.join(work,'rendered',entry.source_id+'-source.jpg'),type:'jpeg',quality:65,timeout:10000});}
   catch(error){console.warn(`${entry.name}: source screenshot unavailable (${error.message.split('\n')[0]})`);}
  }
 }
 if(!data.legacy)await enrichSource(page,data);
 const replacements=new Map();
 for(let start=0;start<data.resources.length;start+=6){
  for(const [url,local]of await Promise.all(data.resources.slice(start,start+6).map(async url=>[url,await download(url)])))replacements.set(url,local);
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
  else {const css=await localizeCss(sheet.text,sheet.base);const hash=crypto.createHash('sha256').update(css).digest('hex').slice(0,24);fs.writeFileSync(path.join(assets,hash+'.css'),css);head+=`<link rel="stylesheet" href="/assets/templates/ourwedding/batch-002/${hash}.css">\n`;}
 }
 let body=await localizeCss(data.body,entry.source_url,true);
 for(const [url,local]of replacements)body=body.replaceAll(url.replaceAll('&','&amp;'),local).replaceAll(url,local);
 head+='<link rel="stylesheet" href="/assets/css/ourwedding-preview.css">\n';
 if(data.legacy)head+='<link rel="stylesheet" href="/assets/css/ourwedding-legacy-batch002.css">\n';
 const doc={provider:'ourwedding',source_id:entry.source_id,remote_id:entry.remote_id,source_slug:entry.source_slug,source_url:entry.source_url,event_type:'wedding',source_region_version:2,title:data.title,body_class:data.body_class,head,body,music:replacements.get(data.music)||'',demo_photos:data.demo_photos.map(url=>replacements.get(url)).filter(Boolean),vendor_scripts:['/assets/js/ourwedding-preview.js',...(data.legacy?['/assets/js/ourwedding-legacy-batch002.js']:[])],source_unavailable_styles:sourceUnavailableStyles,legacy:!!data.legacy};
 await page.route('**/*',r=>r.abort());
 await page.setContent(body,{waitUntil:'domcontentloaded'});
 doc.text=await page.locator('[data-source-content]').evaluate(n=>[...n.querySelectorAll('h1,h2,h3,h4,h5,h6,p')].map(e=>e.textContent.trim()).filter(Boolean));
 await page.unroute('**/*');
 writeJson(target,doc);persist();
 console.log(`${entry.name} (${entry.source_id}): ${data.resources.length} media, ${doc.text.length} text blocks`);
}
if(require.main===module)(async()=>{
 const taskTemp=path.resolve(work,'temp');
 if(!taskTemp.startsWith(work+path.sep))throw Error('Capture temp directory is outside its workspace');
 process.env.TEMP=taskTemp;process.env.TMP=taskTemp;
 const offset=Number(process.argv[2]||0),count=Number(process.argv[3]||20);
 fs.mkdirSync(taskTemp,{recursive:true});
 writeBytes(path.join(work,'capture.pid'),String(process.pid));
 const browser=await chromium.launch({executablePath:'C:/Program Files/Google/Chrome/Application/chrome.exe',headless:true,args:['--mute-audio','--disk-cache-size=1048576','--media-cache-size=1048576','--disable-gpu-shader-disk-cache','--disable-component-update','--renderer-process-limit=2','--disable-features=MediaRouter,OptimizationHints,AutofillServerCommunication']});
 try{
  const queue=inventory.slice(offset,offset+count);
  await Promise.all(Array.from({length:Math.min(2,queue.length)},async()=>{
   const context=await browser.newContext({viewport:{width:1262,height:844},reducedMotion:'reduce',serviceWorkers:'block'});
   await context.route(/googletagmanager|google-analytics|facebook\.net|clarity\.ms/,r=>r.abort());
   try{
    while(queue.length){
     const entry=queue.shift();
     if(fs.existsSync(path.join(output,entry.source_id+'.json'))&&!process.argv.includes('--refresh')){console.log(`${entry.name}: cached`);continue;}
     if(availableBytes()<50*1024*1024){failures.push({source_id:entry.source_id,message:'Stopped: workspace free space below 50 MB'});process.exitCode=1;break;}
     const page=await context.newPage();
     try{await capture(page,entry);}
     catch(error){failures.push({source_id:entry.source_id,message:error.message});console.error(`${entry.name}: ${error.message}`);process.exitCode=1;}
     finally{await page.close();persist();}
    }
   }finally{await context.close();}
  }));
 }finally{await browser.close();persist();writeJson(path.join(work,'failures.json'),failures);}
})().catch(error=>{console.error(error);process.exitCode=1});
module.exports={download,localizeCss};
