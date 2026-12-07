const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const {execFileSync} = require('node:child_process');
const {chromium} = require('../storage/app/visual-tools/node_modules/playwright');
const base = process.env.INVITATION_BASE_URL || 'http://127.0.0.1:8017';
const out = path.resolve('storage/app/indoinvite-research/source-validation');
fs.mkdirSync(out,{recursive:true});
const all = JSON.parse(execFileSync('php',['-r',`require 'vendor/autoload.php';$app=require 'bootstrap/app.php';$app->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap();echo Illuminate\\Support\\Facades\\DB::table('wedding_templates')->where('status','active')->select('id','slug','name')->get()->toJson();`],{encoding:'utf8',maxBuffer:4000000}));
const idsOption = process.argv.find(argument => argument.startsWith('--ids='));
const ids = idsOption ? idsOption.slice(6).split(',').map(Number) : null;
if (ids) {
 assert(ids.length && ids.every(id => Number.isInteger(id) && id > 0), 'Expected positive source IDs');
 assert.equal(new Set(ids).size, ids.length, 'Duplicate source IDs');
 assert.equal(all.filter(row => ids.includes(Number(row.slug.replace('indoinvite-','')))).length, ids.length, 'A requested source is not installed');
}
const selected = ids ? all.filter(row => ids.includes(Number(row.slug.replace('indoinvite-','')))) : process.argv.includes('--first') ? all.slice(0,1) : all;
const report = [];
(async()=>{
 const browser=await chromium.launch({executablePath:process.env.CHROME_PATH||'C:/Program Files/Google/Chrome/Application/chrome.exe',headless:true,args:['--mute-audio']});
 try {
  for(const row of selected) {
   const sourceId=Number(row.slug.replace('indoinvite-',''));
   const docPath=`resources/catalog/indoinvite/previews/${sourceId}.json`;
   assert(fs.existsSync(docPath),`${row.slug} source document missing`);
   for(const width of [390,1440]) {
    const page=await browser.newPage({viewport:{width,height:844},reducedMotion:'reduce'});
    const errors=[],remote=[];
    page.on('pageerror',e=>errors.push(e.message));
    page.on('request',r=>{if(!r.url().startsWith(base)&&!r.url().startsWith('data:'))remote.push(r.url());});
    const response=await page.goto(`${base}/templates/preview.php?id=${row.id}`,{waitUntil:'load'});
    assert.equal(response.status(),200);
    await page.evaluate(()=>document.fonts.ready);
    await page.locator('[data-open-invite]').waitFor({state:'visible'});
    await page.screenshot({path:`${out}/${sourceId}-${width}-cover.png`});
    assert.equal(await page.locator('[data-source-content]').evaluate(n=>n.inert),true);
    await page.locator('[data-open-invite]').click();
    await page.waitForFunction(()=>document.querySelector('#playAudio')?.currentTime>.1,{},{timeout:10000});
    assert.equal(await page.locator('[data-source-content]').evaluate(n=>n.inert),false);
    await page.screenshot({path:`${out}/${sourceId}-${width}-open.png`});
    const metrics=await page.evaluate(async()=>{
     for(const img of document.querySelectorAll('img'))img.loading='eager';
     await Promise.all([...document.images].map(img=>img.decode().catch(()=>{})));
     return {width:innerWidth,scrollWidth:document.documentElement.scrollWidth,broken:[...document.images].filter(i=>!i.closest('dialog')&&(!i.complete||i.naturalWidth===0)).map(i=>i.src),text:[...document.querySelectorAll('[data-source-content] h1,[data-source-content] h2,[data-source-content] h3,[data-source-content] p')].map(n=>n.textContent.trim()).filter(Boolean)};
    });
    const source=JSON.parse(fs.readFileSync(docPath));
    assert.deepEqual(metrics.text,source.text,`${row.slug}: source content changed`);
    assert(metrics.scrollWidth<=width+1,`${row.slug}: overflow ${metrics.scrollWidth}`);
    assert.deepEqual(metrics.broken,[],`${row.slug}: missing images`);
    assert.deepEqual(remote,[],`${row.slug}: external requests`);
    assert.deepEqual(errors,[],`${row.slug}: script errors`);
    report.push({sourceId,width,sourceTextBlocks:metrics.text.length,opening:true,music:true});
    console.log(`${sourceId} ${width}: source text, opening, music, local assets OK`);
    await page.close();
   }
  }
 } finally {await browser.close();fs.writeFileSync(`${out}/report.json`,JSON.stringify(report,null,2));}
})().catch(e=>{console.error(e);process.exitCode=1;});
