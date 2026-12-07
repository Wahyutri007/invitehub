const fs = require('node:fs');
const path = require('node:path');
const {execFileSync} = require('node:child_process');
const {chromium} = require('../storage/app/visual-tools/node_modules/playwright');
const root = path.resolve(__dirname, '..');
const output = path.join(root, 'storage/app/responsive-audit');
fs.mkdirSync(path.join(output, 'temp'), {recursive:true});
process.env.TEMP = process.env.TMP = path.join(output, 'temp');
const base = process.env.INVITATION_BASE_URL || 'http://127.0.0.1:8000';
const all = JSON.parse(execFileSync('php', ['-r', "require 'vendor/autoload.php';$app=require 'bootstrap/app.php';$app->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap();echo Illuminate\\Support\\Facades\\DB::table('wedding_templates')->where('status','active')->orderBy('id')->get(['id','slug','name'])->toJson();"], {cwd:root, windowsHide:true, maxBuffer:8*1024*1024}));
const selection = process.argv.find(arg=>arg.startsWith('--ids='))?.slice(6).split(',').map(Number);
const templates = selection ? all.filter(row=>selection.includes(row.id)) : all;
const name = process.argv.find(arg=>arg.startsWith('--name='))?.slice(7) || 'baseline';
const sizes = [[320,568],[375,812],[430,932],[768,1024],[1366,768],[1920,1080]];
const results = [];

(async () => {
 const browser = await chromium.launch({executablePath:'C:/Program Files/Google/Chrome/Application/chrome.exe',headless:true,args:['--mute-audio','--disable-component-update','--disk-cache-size=1048576','--media-cache-size=1048576']});
 const context = await browser.newContext({viewport:{width:320,height:568},reducedMotion:'reduce'});
 await context.route('**/*',route=>route.request().resourceType()==='media' ? route.abort() : route.continue());
 let cursor = 0;
 try {
  await Promise.all(Array.from({length:3}, async()=>{
   const page = await context.newPage();
   while(cursor < templates.length){
    const template = templates[cursor++];
    const row = {id:template.id,slug:template.slug,viewports:[],errors:[]};
    const onError = error=>row.errors.push(error.message);
    page.on('pageerror',onError);
    try {
     const response = await page.goto(`${base}/templates/preview.php?id=${template.id}`, {waitUntil:'domcontentloaded',timeout:25000});
     row.status = response.status();
     await page.evaluate(()=>Promise.race([document.fonts.ready,new Promise(resolve=>setTimeout(resolve,2000))]));
     await page.evaluate(()=>document.querySelector('[data-open-invite]')?.click());
     for(const [width,height] of sizes){
      await page.setViewportSize({width,height});
      await page.waitForTimeout(100);
      await page.evaluate(()=>new Promise(resolve=>requestAnimationFrame(()=>requestAnimationFrame(resolve))));
      const metrics = await page.evaluate(()=>{
       const visible = node=>{
        if(node.closest('.owl-stage,.splide__list,.swiper-wrapper')) return false;
        const r=node.getBoundingClientRect();
        if(!r.width || !r.height) return false;
        for(let parent=node;parent;parent=parent.parentElement){
         const style=getComputedStyle(parent);
         if(style.display==='none'||style.visibility==='hidden'||Number(style.opacity)===0) return false;
         if(parent!==node && /auto|scroll/.test(style.overflowX) && parent.scrollWidth>parent.clientWidth+2) return false;
        }
        return true;
       };
       const candidates = [...document.querySelectorAll('.dynamic-layout .dl-col,.container1,.pages1,.invite-page,[data-ourwedding-classic] .layout-cover')].filter(visible);
       const main = candidates.find(node=>node.getBoundingClientRect().width>200);
       const rect = main?.getBoundingClientRect();
       const legacyRect = [...document.querySelectorAll('.scrollableUndangan')].filter(visible)[0]?.getBoundingClientRect();
       const outside = [...document.querySelectorAll('h1,h2,h3,p,input,textarea,select')].filter(visible).filter(node=>{const r=node.getBoundingClientRect();return r.left < -2 || r.right>innerWidth+2;}).slice(0,5).map(node=>({tag:node.tagName,class:node.className,text:node.textContent.trim().slice(0,45)}));
       return {width:innerWidth,scroll:document.documentElement.scrollWidth,opened:document.documentElement.classList.contains('source-preview-open'),main:rect?{left:Math.round(rect.left),width:Math.round(rect.width),centerOffset:Math.round(rect.left+rect.width/2-innerWidth/2)}:null,legacy:legacyRect?{left:Math.round(legacyRect.left),width:Math.round(legacyRect.width),centerOffset:Math.round(legacyRect.left+legacyRect.width/2-innerWidth/2)}:null,outside};
      });
      row.viewports.push({...metrics,height});
     }
     const broken = row.viewports.some(v=>v.scroll>v.width+2 || v.outside.length || v.main && Math.abs(v.main.centerOffset)>5 || v.legacy && Math.abs(v.legacy.centerOffset)>5);
     row.result = row.status===200 && !row.errors.length && !broken ? 'passed' : 'review';
     if(row.result==='review' && results.filter(r=>r.result==='review').length < 12){await page.screenshot({path:path.join(output,`${name}-${template.slug}.jpg`),type:'jpeg',quality:72}).catch(()=>{});}
    } catch(error){row.result='failed';row.error=error.message;}
    page.off('pageerror',onError);
    results.push(row);
    if(results.length%12===0) {fs.writeFileSync(path.join(output,`${name}.json`),JSON.stringify(results,null,2));console.log(`${name}: ${results.length}/${templates.length}, review=${results.filter(r=>r.result!=='passed').length}`);}
   }
   await page.close();
  }));
 } finally {
  fs.writeFileSync(path.join(output,`${name}.json`),JSON.stringify(results,null,2));
  await browser.close();
 }
 console.log(JSON.stringify({templates:results.length,viewports:results.reduce((n,r)=>n+r.viewports.length,0),passed:results.filter(r=>r.result==='passed').length,review:results.filter(r=>r.result!=='passed').map(r=>({id:r.id,slug:r.slug,error:r.error,viewports:r.viewports.filter(v=>v.scroll>v.width+2||v.outside.length||v.main&&Math.abs(v.main.centerOffset)>5||v.legacy&&Math.abs(v.legacy.centerOffset)>5)}))}));
})().catch(error=>{console.error(error);process.exitCode=1;});
