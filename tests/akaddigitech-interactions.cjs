const assert=require('node:assert/strict');
const fs=require('node:fs');
const {chromium}=require('../storage/app/visual-tools/node_modules/playwright');
const base=process.env.INVITATION_BASE_URL||'http://127.0.0.1:8028';
const source=JSON.parse(fs.readFileSync('resources/catalog/akaddigitech/previews/5379.json'));
(async()=>{
 const browser=await chromium.launch({executablePath:'C:/Program Files/Google/Chrome/Application/chrome.exe',headless:true,args:['--mute-audio']});
 try{
  const fixture=await browser.newPage();
  await fixture.addInitScript(()=>{
   let now=new Date('2027-01-01T00:00:00Z').getTime(),sequence=0;
   const callbacks=new Map();Date.now=()=>now;
   window.setInterval=callback=>{callbacks.set(++sequence,callback);return sequence;};
   window.clearInterval=id=>callbacks.delete(id);
   window.advance=milliseconds=>{now+=milliseconds;callbacks.forEach(callback=>callback());};
  });
  await fixture.route(base+'/__akad-regressions',route=>route.fulfill({contentType:'text/html',body:`<!doctype html><body data-source-personalized="1"><div data-date="2027-01-01T00:01:00Z"><span data-seconds></span></div><form id="preview" data-preview-form action="${base}/api/rsvp.php"></form><form id="live" action="${base}/api/rsvp.php"></form><script src="/assets/js/akaddigitech-preview.js"></script></body>`}));
  await fixture.goto(base+'/__akad-regressions');
  assert.equal(await fixture.locator('#preview').evaluate(form=>!form.dispatchEvent(new Event('submit',{cancelable:true}))),true,'Owner preview forms must prevent submission to real APIs');
  assert.equal(await fixture.locator('#live').evaluate(form=>!form.dispatchEvent(new Event('submit',{cancelable:true}))),false,'Published owner forms remain usable');
  await fixture.evaluate(()=>{
   Object.defineProperty(document,'hidden',{configurable:true,value:true});document.dispatchEvent(new Event('visibilitychange'));
   Object.defineProperty(document,'hidden',{configurable:true,value:false});document.dispatchEvent(new Event('visibilitychange'));advance(1000);
  });
  assert.equal(await fixture.locator('[data-seconds]').textContent(),'59','Countdown must continue after switching tabs');
  await fixture.close();
  const page=await browser.newPage({viewport:{width:390,height:844},reducedMotion:'reduce'});
  await page.addInitScript(()=>{Date.now=()=>new Date('2027-01-01T00:00:00Z').getTime();});
  const vendors=(source.vendor_scripts||[]).map(src=>`<script src="${src}" defer></script>`).join('');
  await page.route(base+'/__akad-interactions',route=>route.fulfill({status:200,contentType:'text/html',body:`<!doctype html><html class="source-preview-closed"><head><meta name="viewport" content="width=device-width,initial-scale=1">${source.head}<link rel="stylesheet" href="/assets/css/akaddigitech-preview.css">${vendors}<script src="/assets/js/akaddigitech-preview.js" defer></script></head><body class="${source.body_class}" data-source-countdown="2027-01-10T00:00:00Z">${source.body}<div class="source-preview-notice" hidden></div><dialog class="source-gallery-dialog"><button>Tutup</button><img></dialog></body></html>`}));
  await page.goto(base+'/__akad-interactions',{waitUntil:'load'});
  await page.locator('[data-open-invite]').first().click();
  await page.locator('#particles-js canvas').waitFor({state:'attached'});
  assert.equal(Number(await page.locator('[data-days]').first().textContent()),9,'Countdown must use the owner event date');
  const gift=page.locator('[data-akad-gift-panel]').first();
  assert.equal(await gift.evaluate(node=>node.hidden||getComputedStyle(node).display==='none'),true);
  await page.locator('[data-akad-gift-toggle]').first().click();
  assert.equal(await gift.evaluate(node=>node.hidden),false,'Gift button must reveal local gift details');
  const gallery=page.locator('.elementor-gallery__container').first();
  assert((await gallery.boundingBox())?.height>0,'Native gallery must have visible image rows');
  await gallery.locator('a[href]').first().click();
  assert.equal(await page.locator('.source-gallery-dialog').evaluate(node=>node.open),true,'Gallery opens a local photo dialog');
  const installation=JSON.parse(fs.readFileSync('storage/app/akaddigitech-research/batch-001/installation.json'));
  const elegant=installation.installed.find(row=>row.slug==='akaddigitech-4919');
  await page.goto(base+'/templates/preview.php?id='+elegant.id);
  await page.locator('[data-open-invite]:visible').first().click();
  for(const width of [390,1440]){
   await page.setViewportSize({width,height:844});
   await page.waitForTimeout(100);
   assert.equal(await page.locator('#audio-container:visible').count(),1,'Responsive variants must expose one music control');
   await page.locator('#audio-container:visible').click();
  }
  console.log('Owner countdown, gift toggle, native gallery, local photo dialog passed.');
 }finally{await browser.close();}
})().catch(error=>{console.error(error);process.exitCode=1;});
