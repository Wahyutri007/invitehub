const fs=require('node:fs'),path=require('node:path'),assert=require('node:assert/strict');
const {chromium}=require('../storage/app/visual-tools/node_modules/playwright');
const out=path.resolve(__dirname,'../storage/app/responsive-audit');
process.env.TEMP=process.env.TMP=path.join(out,'temp');
const fixture=JSON.parse(fs.readFileSync(path.join(out,'../user-workspace-research/fixture.json')));
const stage=JSON.parse(fs.readFileSync(path.join(out,'personalized.json')));
const base='http://127.0.0.1:8000';
(async()=>{
 const browser=await chromium.launch({executablePath:'C:/Program Files/Google/Chrome/Application/chrome.exe',headless:true,args:['--mute-audio','--disable-component-update']});
 const checks=[];
 try{
  const context=await browser.newContext({reducedMotion:'reduce'});
  await context.addCookies([{name:fixture.cookie,value:fixture.session,url:base}]);
  const page=await context.newPage();
  for(const [name,route] of [['home','/'],['catalog','/design'],['editor',`/dashboard/weddings/edit.php?id=${stage.invitation.id}`],['media',`/dashboard/weddings/edit.php?id=${stage.invitation.id}&tab=media`],['own-preview',`/u/${stage.invitation.slug}?preview=1`],['legacy-preview','/templates/preview.php?id=5852']]){
   assert.equal((await page.goto(base+route,{waitUntil:'domcontentloaded'})).status(),200);
   await page.evaluate(()=>Promise.race([document.fonts.ready,new Promise(resolve=>setTimeout(resolve,2000))]));
   if(name.includes('preview'))await page.evaluate(()=>document.querySelector('[data-open-invite]')?.click());
   for(const width of [375,1366]){
    await page.setViewportSize({width,height:900});await page.waitForTimeout(100);
    assert(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+2),name+' must fit width');
    await page.screenshot({path:path.join(out,`${name}-${width}.png`)});
   }
   await page.setViewportSize({width:320,height:568});
   if(name==='home'){
    await page.locator('[data-brand-toggle]').click();
    assert.equal(await page.locator('[data-brand-toggle]').getAttribute('aria-expanded'),'true');
    assert(await page.locator('[data-brand-menu]').evaluate(n=>{const r=n.getBoundingClientRect();return r.left>=0&&r.right<=innerWidth+1}));
    await page.locator('[data-brand-close]').click();
    assert.equal(await page.locator('[data-brand-toggle]').getAttribute('aria-expanded'),'false');
   }
   if(name==='editor'){
    await page.locator('.uw-account summary').click();
    assert(await page.locator('.uw-account>div').evaluate(n=>{const r=n.getBoundingClientRect();return r.left>=0&&r.right<=innerWidth+1}));
   }
   checks.push(name);
  }
  const tunnels=await fetch('http://127.0.0.1:4040/api/tunnels').then(r=>r.json());
  const tunnel=tunnels.tunnels.find(t=>t.public_url.startsWith('https://'));
  if(tunnel){
   const remote=await browser.newContext({viewport:{width:375,height:812},extraHTTPHeaders:{'ngrok-skip-browser-warning':'1'},reducedMotion:'reduce'});
   const ngrok=await remote.newPage();
   const response=await ngrok.goto(tunnel.public_url+'/design',{waitUntil:'domcontentloaded',timeout:45000});
   assert.equal(response.status(),200);
   const assets=await ngrok.evaluate(()=>[...document.querySelectorAll('link[rel=stylesheet],script[src]')].map(n=>n.href||n.src));
   assert(assets.some(url=>url.includes('invitation-responsive.css?v=2')));
   assert(assets.every(url=>!url.includes('127.0.0.1')&&!url.includes('localhost')));
   assert((await ngrok.locator('.ih-header').evaluate(n=>getComputedStyle(n).display))!=='inline');
   await ngrok.screenshot({path:path.join(out,'ngrok-catalog-mobile.png')});
   checks.push('ngrok-catalog-assets');
  }
 }finally{await browser.close()}
 fs.writeFileSync(path.join(out,'ui-smoke.json'),JSON.stringify({checks,result:'passed'},null,2));
 console.log(JSON.stringify({checks,result:'passed'}));
})().catch(error=>{console.error(error);process.exitCode=1});
