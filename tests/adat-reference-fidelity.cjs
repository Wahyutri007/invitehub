const assert=require('node:assert/strict'),fs=require('node:fs'),path=require('node:path');
const {chromium}=require('../storage/app/visual-tools/node_modules/playwright');
const root=path.resolve(__dirname,'..'),out=path.join(root,'storage/app/adat-fidelity/qa');
const base=process.env.INVITATION_BASE_URL||'http://127.0.0.1:8017';
const targets=JSON.parse(fs.readFileSync(path.join(root,'storage/app/adat-fidelity/targets.json')));
const manifest=JSON.parse(fs.readFileSync(path.join(root,'public/assets/images/adat/scenic-v4/manifest.json')));
const first=process.argv.includes('--first');
const slugs=(process.argv.find(value=>value.startsWith('--slugs='))||'').slice(8).split(',').filter(Boolean);
const selected=first?targets.filter(r=>r.slug==='adat-3'):slugs.length?targets.filter(r=>slugs.includes(r.slug)):targets;
if(slugs.length)assert.equal(selected.length,new Set(slugs).size,'Every requested Adat slug must exist');
process.env.TEMP=process.env.TMP=path.join(root,'storage/app/visual-tools/tmp');
fs.mkdirSync(out,{recursive:true});
(async()=>{
 const browser=await chromium.launch({executablePath:'C:/Program Files/Google/Chrome/Application/chrome.exe',headless:true,args:['--mute-audio']});
 const report=[];
 try {
  for(const target of selected){
   const id=Number(target.slug.slice(5)),region=target.region;assert.ok(manifest.some(r=>r.id===region));
   const sizes=[{width:390,height:844},{width:1440,height:900}];
   if([1,3,17,19,29,37,38].includes(id))sizes.push({width:320,height:568},{width:568,height:320});
   for(const size of sizes){
    const page=await browser.newPage({viewport:size,reducedMotion:'reduce'}),errors=[],remote=[],failed=[];
    page.on('pageerror',e=>errors.push(e.message));page.on('request',r=>{if(!r.url().startsWith(base)&&!r.url().startsWith('data:'))remote.push(r.url());});
    page.on('response',r=>{if(r.status()>=400)failed.push(r.status()+' '+r.url());});
    try{
     const response=await page.goto(`${base}/templates/preview.php?id=${target.id}`,{waitUntil:'load'});assert.equal(response.status(),200);
     await page.evaluate(()=>document.fonts.ready);
     const button=page.getByRole('button',{name:'Buka Undangan',exact:true});
     if(size.height>=800){const box=await button.boundingBox();assert.ok(box.y+box.height<=size.height,'Opening button should fit the first screen');}
     await button.scrollIntoViewIfNeeded();
     assert.equal(await page.locator('[data-source-content]').evaluate(n=>n.inert),true);
     const hit=await button.evaluate(n=>{const r=n.getBoundingClientRect();return n.contains(document.elementFromPoint(r.x+r.width/2,r.y+r.height/2));});assert.equal(hit,true,'Opening button obstructed');
     if(size.width===390)await page.screenshot({path:path.join(out,target.slug+'-cover.png')});
     await button.focus();await page.keyboard.press('Enter');await page.waitForFunction(()=>document.documentElement.classList.contains('source-preview-open'));
     assert.equal(await page.locator('[data-source-content]').evaluate(n=>n.inert),false);
     await page.waitForFunction(()=>document.querySelector('audio').currentTime>.1,null,{timeout:15000});
     const metrics=await page.evaluate(async()=>{
      for(const img of document.images)img.loading='eager';await Promise.all([...document.images].map(n=>n.decode().catch(()=>{})));
      const frame=document.querySelector('.adat-ornamental-frame'),photo=document.querySelector('.adat-frame-photo');
      return {overflow:document.documentElement.scrollWidth>innerWidth+1,broken:[...document.images].filter(n=>!n.closest('dialog')&&(!n.complete||!n.naturalWidth)).map(n=>n.src),art:frame.getAttribute('src'),photo:photo.getAttribute('src'),font:getComputedStyle(document.querySelector('.adat-invitation')).fontFamily,
       invalidAnchors:[...document.querySelectorAll('.adat-navigation a')].filter(n=>!document.querySelector(n.getAttribute('href'))).map(n=>n.getAttribute('href')),
       overlayNavigation:getComputedStyle(document.querySelector('.adat-navigation')).position==='fixed',
       blockingArt:[...document.querySelectorAll('.adat-decoration')].filter(n=>getComputedStyle(n).pointerEvents!=='none').map(n=>n.className)};
     });
     assert.equal(metrics.overflow,false,target.slug+' overflow');assert.deepEqual(metrics.broken,[]);assert.equal(metrics.art,`/assets/images/adat/scenic-v4/${region}.png`);
     assert.match(metrics.photo,/\/adat\/shared\/couple-portrait-v2.png$/);assert.match(metrics.font,/Adat Bodoni/);assert.deepEqual(metrics.invalidAnchors,[]);assert.equal(metrics.overlayNavigation,false);assert.deepEqual(metrics.blockingArt,[]);
     if(size.width===390){
      await page.locator('.adat-opening').screenshot({path:path.join(out,target.slug+'-opening.png')});
      assert.equal(await page.locator('.adat-section-title').evaluate(n=>getComputedStyle(n).opacity),'1','Opening title must remain visible after scrolling');
      await page.locator('.adat-opening').scrollIntoViewIfNeeded();await page.evaluate(()=>scrollTo(0,0));
      const opening=await page.locator('.adat-opening').boundingBox();
      await page.screenshot({path:path.join(root,'public/assets/images/adat/thumbnails',target.slug+'.jpg'),type:'jpeg',quality:87,clip:{x:opening.x,y:0,width:opening.width,height:Math.min(800,size.height)}});
     }
     if(id===3&&size.width===390){
      await page.locator('.adat-couple').screenshot({path:path.join(out,'representative-couple.png')});
      await page.locator('.adat-events').screenshot({path:path.join(out,'representative-events.png')});
      await page.getByRole('button',{name:'Jeda musik',exact:true}).click();assert.equal(await page.locator('audio').evaluate(n=>n.paused),true);
      await page.getByRole('button',{name:'Putar musik',exact:true}).click();await page.waitForFunction(()=>!document.querySelector('audio').paused);
      const openPhoto=page.locator('[data-gallery-open]').first();await openPhoto.scrollIntoViewIfNeeded();await openPhoto.click();await page.locator('dialog[open]').waitFor();await page.keyboard.press('Escape');assert.equal(await page.locator('dialog[open]').count(),0);
      const form=page.locator('form[data-preview-form]');await form.scrollIntoViewIfNeeded();await form.locator('input[name=guest_name]').fill('Tamu Pemeriksaan');await form.locator('textarea').fill('Contoh ucapan lokal');
      await form.getByRole('button',{name:'Kirim Ucapan'}).click();await page.locator('.source-preview-notice').waitFor({state:'visible'});assert.match(await page.locator('.source-preview-notice').innerText(),/Data tidak dikirim/);
     }
     assert.deepEqual(errors,[]);assert.deepEqual(remote,[]);assert.deepEqual(failed,[]);
     report.push({slug:target.slug,region,...size,opening:true,music:true,images:true,overflow:false,local:true});console.log(`${target.slug} ${region} ${size.width}x${size.height}: passed`);
    }finally{await page.close();}
   }
  }
 }finally{await browser.close();fs.writeFileSync(path.join(out,first?'report-first.json':slugs.length?'report-selected.json':'report.json'),JSON.stringify(report,null,2));}
})().catch(error=>{console.error(error);process.exitCode=1;});
