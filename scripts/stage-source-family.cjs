const fs=require('node:fs');
const path=require('node:path');
const assert=require('node:assert/strict');
const {execFileSync}=require('node:child_process');
const {chromium}=require('../storage/app/visual-tools/node_modules/playwright');
const manifest=JSON.parse(fs.readFileSync('docs/references/indoinvite-khitanan-aqiqah-2026-12-03.json'));
const base=process.env.INVITATION_BASE_URL || 'http://127.0.0.1:8017';
const out=path.resolve('storage/app/indoinvite-research/family-validation');
fs.mkdirSync(out,{recursive:true});
const report=[],designs=[];
const hex=(value,fallback)=>{const parts=(value || '').match(/[\d.]+/g);return parts?.length>=3 ? '#'+parts.slice(0,3).map(n=>Math.max(0,Math.min(255,Math.round(Number(n)))).toString(16).padStart(2,'0')).join('') : fallback;};

(async()=>{
 const browser=await chromium.launch({executablePath:process.env.CHROME_PATH || 'C:/Program Files/Google/Chrome/Application/chrome.exe',headless:true,args:['--mute-audio']});
 try {
  for(const entry of manifest.templates){
   const source=JSON.parse(fs.readFileSync(`resources/catalog/indoinvite/previews/${entry.source_id}.json`));
   assert.equal(source.event_type,entry.event_type);
   assert.equal(source.source_url,entry.preview_url);
   const rendered=JSON.parse(execFileSync('php',['scripts/render-source-stage.php',String(entry.source_id)],{encoding:'utf8',maxBuffer:3000000}));
   let colors;
   for(const width of [390,1440]){
    const page=await browser.newPage({viewport:{width,height:844},reducedMotion:'reduce'});
    const errors=[],remote=[];
    page.on('pageerror',e=>errors.push(e.message));
    page.on('request',r=>{if(!r.url().startsWith(base)&&!r.url().startsWith('data:'))remote.push(r.url());});
    await page.route(`${base}/__source-stage/*`,route=>route.fulfill({contentType:'text/html',body:rendered.html.split(rendered.base).join(base)}));
    try {
     await page.goto(`${base}/__source-stage/${entry.source_id}`,{waitUntil:'load'});
     await page.evaluate(()=>document.fonts.ready);
     await page.locator('[data-open-invite]').waitFor({state:'visible'});
     await page.screenshot({path:`${out}/${entry.source_id}-${width}-cover.png`});
     colors=await page.locator('[data-source-cover]').evaluate(n=>({background:getComputedStyle(n).backgroundColor,heading:getComputedStyle(n.querySelector('h1,h2,h3') || n).color,text:getComputedStyle(n).color}));
     await page.locator('[data-open-invite]').click();
     await page.waitForFunction(()=>document.documentElement.classList.contains('source-preview-open'));
     await page.waitForFunction(()=>document.querySelector('audio')?.currentTime>.1,null,{timeout:12000});
     const metrics=await page.evaluate(async()=>{
      document.querySelectorAll('img').forEach(n=>n.loading='eager');
      await Promise.all([...document.images].map(n=>n.decode().catch(()=>{})));
      return {width:document.documentElement.scrollWidth,text:[...document.querySelectorAll('[data-source-content] h1,[data-source-content] h2,[data-source-content] h3,[data-source-content] p')].map(n=>n.textContent.trim()).filter(Boolean),broken:[...document.images].filter(n=>!n.closest('dialog')&&(!n.complete||!n.naturalWidth)).map(n=>n.src)};
     });
     assert.deepEqual(metrics.text,source.text,`${entry.source_id}: source content differs`);
     assert(metrics.width<=width+1,`${entry.source_id}: overflow ${metrics.width}`);
     assert.deepEqual(metrics.broken,[],`${entry.source_id}: broken images`);
     assert.deepEqual(remote,[],`${entry.source_id}: non-local resources`);
     assert.deepEqual(errors,[],`${entry.source_id}: JS errors`);
     await page.screenshot({path:`${out}/${entry.source_id}-${width}-open.png`});
     report.push({sourceId:entry.source_id,eventType:entry.event_type,width,opening:true,music:true,sourceTextBlocks:metrics.text.length});
    } finally {await page.close();}
   }
   const relative=`assets/images/indoinvite/previews/theme-${entry.source_id}.png`;
   fs.copyFileSync(`${out}/${entry.source_id}-390-cover.png`,path.resolve('public',relative));
   const category=source.body.includes('data-source-slides') ? 'slideshow' : /Java|Padang/i.test(entry.name) ? 'nusantara' : /Classic|Snow|Pink|Floral/i.test(entry.name) ? 'floral' : 'elegant';
   designs.push({source_id:entry.source_id,event_type:entry.event_type,name:entry.name,category,source_url:entry.preview_url,preview_image:relative,preview_origin:'local-source-browser-render',accent_color:hex(colors.heading,'#665544'),sections:{cover:{background_image:'',background_color:hex(colors.background,'#ffffff'),text_color:hex(colors.text,'#222222'),heading_color:hex(colors.heading,'#222222'),title_font_key:'serif',body_font_key:'sans',title_size:40,layers:[]}},adaptation:'Source document and local assets; child and family fields personalize through local invitation data.'});
   console.log(`${entry.source_id} ${entry.event_type}: source content, media and both widths verified`);
   fs.writeFileSync(`${out}/report.json`,JSON.stringify(report,null,2));
  }
  assert.equal(designs.length,20);
  fs.writeFileSync('resources/catalog/indoinvite/batch-002.json',JSON.stringify(designs,null,2)+'\n');
 } finally {await browser.close();fs.writeFileSync(`${out}/report.json`,JSON.stringify(report,null,2));}
})().catch(e=>{console.error(e);process.exitCode=1;});
