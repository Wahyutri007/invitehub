const fs=require('node:fs'),path=require('node:path'),assert=require('node:assert/strict');
const {execFileSync}=require('node:child_process');
const {chromium}=require('../storage/app/visual-tools/node_modules/playwright');
const base=process.env.INVITATION_BASE_URL||'http://127.0.0.1:8000';
const installed=process.argv.includes('--installed');
const work=path.resolve('storage/app/ourwedding-research/'+(installed?'installed':'staging'));
fs.mkdirSync(work,{recursive:true});
const temp=path.join(work,'temp');fs.mkdirSync(temp,{recursive:true});process.env.TEMP=temp;process.env.TMP=temp;
const inventory=JSON.parse(fs.readFileSync('docs/references/ourwedding-20-2026-12-03.json')).templates;
const installedRows=installed?JSON.parse(execFileSync('php',['-r',"require 'vendor/autoload.php';$app=require 'bootstrap/app.php';$app->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap();echo Illuminate\\Support\\Facades\\DB::table('wedding_templates')->where('slug','like','ourwedding-%')->get(['id','slug'])->toJson();"],{encoding:'utf8',maxBuffer:1000000})):[];
const report=[],designs=[];
const hex=value=>{const n=value.match(/[\d.]+/g);return n?.length>=3?'#'+n.slice(0,3).map(x=>Math.round(Number(x)).toString(16).padStart(2,'0')).join(''):'#333333'};
(async()=>{
 const browser=await chromium.launch({executablePath:'C:/Program Files/Google/Chrome/Application/chrome.exe',headless:true,args:['--mute-audio','--disable-gpu-shader-disk-cache','--disable-component-update','--disk-cache-size=1048576','--media-cache-size=1048576']});
 try{
  for(const entry of inventory){
   const doc=JSON.parse(fs.readFileSync(`resources/catalog/ourwedding/previews/${entry.source_id}.json`));
   const rendered=installed?null:JSON.parse(execFileSync('php',['scripts/render-ourwedding-stage.php',String(entry.source_id)],{encoding:'utf8',maxBuffer:6000000}));
   const html=rendered?.html.split(rendered.base).join(base);
   const row=installedRows.find(row=>row.slug===`ourwedding-${entry.source_id}`);
   if(installed)assert(row,`${entry.name}: installed catalog row missing`);
   let palette;
   for(const width of [390,1440]){
    const page=await browser.newPage({viewport:{width,height:844},reducedMotion:'reduce',serviceWorkers:'block'});
    const errors=[],remote=[],failed=[];
    page.on('pageerror',e=>errors.push(e.message));
    page.on('request',r=>{if(!r.url().startsWith(base)&&!r.url().startsWith('data:'))remote.push(r.url())});
    page.on('response',r=>{if(r.status()>=400)failed.push([r.status(),r.url()])});
    if(!installed)await page.route(`${base}/__ourwedding_stage/*`,r=>r.fulfill({contentType:'text/html',body:html}));
    try{
     const response=await page.goto(installed?`${base}/templates/preview.php?id=${row.id}`:`${base}/__ourwedding_stage/${entry.source_id}`,{waitUntil:'load'});
     assert.equal(response.status(),200);
     await page.evaluate(()=>document.fonts.ready);
     await page.locator('[data-open-invite]').first().waitFor({state:'visible'});
     assert.equal(await page.locator('[data-source-content]').evaluate(n=>n.inert),true);
     const colors=await page.locator('[data-source-cover]').evaluate(n=>{
      const nodes=[...n.querySelectorAll('.text-block,h1,h2,h3')];
      const heading=nodes.sort((a,b)=>parseFloat(getComputedStyle(b).fontSize)-parseFloat(getComputedStyle(a).fontSize))[0]||n;
      const canvas=n.querySelector('[data-type="canvas"]')||n;
      return {background:getComputedStyle(canvas).backgroundColor,text:getComputedStyle(n).color,heading:getComputedStyle(heading).color,titleSize:parseFloat(getComputedStyle(heading).fontSize)};
     });
     if(width===390)palette=colors;
     if(width===390)await page.screenshot({path:path.join(work,`${entry.source_id}-${width}-cover.jpg`),type:'jpeg',quality:80});
     await page.locator('[data-open-invite]').first().click();
     await page.waitForFunction(()=>document.querySelector('#playAudio')?.currentTime>.1,{},{timeout:15000});
     assert.equal(await page.locator('[data-source-content]').evaluate(n=>n.inert),false);
     const metrics=await page.evaluate(async()=>{
      for(const img of document.images)img.loading='eager';
      await Promise.all([...document.images].map(i=>i.decode().catch(()=>{})));
      return {scrollWidth:document.documentElement.scrollWidth,broken:[...document.images].filter(i=>!i.closest('dialog')&&i.hasAttribute('src')&&(!i.complete||i.naturalWidth===0)).map(i=>i.src),text:[...document.querySelector('[data-source-content]').querySelectorAll('h1,h2,h3,p')].map(n=>n.textContent.trim()).filter(Boolean)};
     });
     assert(metrics.scrollWidth<=width+1,`${entry.name}: overflow ${metrics.scrollWidth}/${width}`);
     assert.deepEqual(metrics.broken,[],`${entry.name}: missing images`);
     assert.deepEqual(metrics.text,doc.text,`${entry.name}: source text changed`);
     assert.deepEqual(remote,[],`${entry.name}: remote request`);
     assert.deepEqual(failed,[],`${entry.name}: failed resource`);
     assert.deepEqual(errors,[],`${entry.name}: script errors`);
     if(process.env.OURWEDDING_DIAGNOSTICS==='1')await page.screenshot({path:path.join(work,`${entry.source_id}-${width}-open.jpg`),type:'jpeg',quality:70});
     report.push({provider:'ourwedding',sourceId:entry.source_id,width,opening:true,music:true,sourceText:true,localAssets:true});
     console.log(`${entry.name} ${width}: opening/music/text/assets/width passed`);
    }finally{await page.close();}
   }
   designs.push({provider:'ourwedding',source_id:entry.source_id,name:entry.name,event_type:'wedding',source_url:entry.source_url,category:entry.tags.includes('adat')?'nusantara':entry.tags.includes('floral')?'floral':entry.tags.includes('minimalis')?'minimalist':'elegant',preview_image:`assets/images/ourwedding/previews/theme-${entry.source_id}.webp`,preview_origin:'local-source-browser-render',accent_color:hex(palette.heading),sections:{cover:{background_image:'',background_color:palette.background==='rgba(0, 0, 0, 0)'?'#ffffff':hex(palette.background),text_color:hex(palette.text),heading_color:hex(palette.heading),title_font_key:'serif',body_font_key:'sans',title_size:palette.titleSize,layers:[]}},adaptation:'Rendered source artwork, typography and layout with local assets; source widgets bound to local owner data and forms.'});
  }
 }finally{await browser.close();fs.writeFileSync(path.join(work,'report.json'),JSON.stringify(report,null,2));fs.writeFileSync(path.join(work,'staged-batch.json'),JSON.stringify(designs,null,2));}
 assert.equal(designs.length,20);
})().catch(error=>{console.error(error);process.exitCode=1});
