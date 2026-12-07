const fs=require('node:fs'),path=require('node:path'),assert=require('node:assert/strict');
const {chromium}=require('../storage/app/visual-tools/node_modules/playwright');
const root=path.resolve(__dirname,'..'),out=path.join(root,'storage/app/catalog-legibility');
const inventory=JSON.parse(fs.readFileSync(path.join(out,'affected.json'),'utf8').replace(/^\uFEFF/,''));
const base=process.env.INVITATION_BASE_URL||'http://127.0.0.1:8000';
const only=process.argv.find(arg=>arg.startsWith('--ids='))?.slice(6).split(',').map(Number);
const templates=inventory.affected.filter(row=>!only||only.includes(Number(row.id)));
const results=[];
process.env.PW_TEST_SCREENSHOT_NO_FONTS_READY='1';
(async()=>{
 const browser=await chromium.launch({executablePath:'C:/Program Files/Google/Chrome/Application/chrome.exe',headless:true,args:['--mute-audio']});
 const context=await browser.newContext({viewport:{width:390,height:844},reducedMotion:'reduce'});
 await context.route('**/*',route=>route.request().resourceType()==='media'?route.abort():route.continue());
 let cursor=0;
 try{await Promise.all(Array.from({length:2},async()=>{
  const page=await context.newPage();let row;
  page.on('pageerror',error=>row?.errors.push(error.message));
  while(cursor<templates.length){
   const template=templates[cursor++];row={id:template.id,name:template.name,errors:[],status:'failed'};
   try{
    await page.setViewportSize({width:390,height:844});
    const response=await page.goto(`${base}/templates/preview.php?id=${template.id}`,{waitUntil:'load',timeout:45000});assert.equal(response.status(),200);
    await page.evaluate(()=>Promise.race([document.fonts.ready,new Promise(resolve=>setTimeout(resolve,2000))]));
    await page.locator('[data-source-cover] img').evaluateAll(images=>Promise.all(images.map(image=>image.decode().catch(()=>{}))));
    const html=await page.content();
    for(const artwork of template.preserved_artwork)assert(html.includes(artwork),`Original artwork remains: ${artwork}`);
    for(const width of [390,320]){
     await page.setViewportSize({width,height:844});await page.waitForTimeout(100);
     const outside=await page.locator('[data-source-cover]').evaluateAll(roots=>roots.flatMap(root=>[...root.querySelectorAll('h1,h2,h3,p')]).filter(node=>{
      const r=node.getBoundingClientRect();if(!r.width||!r.height)return false;
      for(let p=node;p;p=p.parentElement){const s=getComputedStyle(p);if(s.display==='none'||s.visibility==='hidden'||Number(s.opacity)===0)return false;}
      return r.left<-2||r.right>innerWidth+2;
     }).map(node=>node.textContent.trim().slice(0,50)));
     assert.deepEqual(outside,[],`Cover text fits ${width}px`);
    }
    await page.setViewportSize({width:390,height:844});await page.waitForTimeout(100);
    const bytes=await page.screenshot({type:'jpeg',quality:85});
    const destination=path.join(root,'public/assets/images/invitation-theme-packs/thumbnails',template.slug+'.jpg');
    const temporary=destination+'.artwork-tmp';fs.writeFileSync(temporary,bytes);fs.renameSync(temporary,destination);
    if([5722,5723,5725,5726,5727].includes(Number(template.id)))fs.writeFileSync(path.join(out,`${template.id}-after.jpg`),bytes);
    assert.deepEqual(row.errors,[]);row.status='passed';
   }catch(error){row.error=error.message;process.exitCode=1;await page.screenshot({path:path.join(out,`${template.id}-review.jpg`),type:'jpeg',quality:80}).catch(()=>{});}
   results.push(row);console.log(`${row.id} ${row.name}: ${row.status}${row.error?' '+row.error:''}`);
  }await page.close();
 }));}finally{
  const file=path.join(out,'artwork-browser-results.json');const previous=only&&fs.existsSync(file)?JSON.parse(fs.readFileSync(file)):[];const merged=new Map(previous.map(row=>[row.id,row]));results.forEach(row=>merged.set(row.id,row));fs.writeFileSync(file,JSON.stringify([...merged.values()],null,2));await browser.close();
 }
})();
