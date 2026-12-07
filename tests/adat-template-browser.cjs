const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const {execFileSync} = require('node:child_process');
const {chromium} = require('../storage/app/visual-tools/node_modules/playwright');
const base = process.env.INVITATION_BASE_URL || 'http://127.0.0.1:8017';
const out = path.resolve('storage/app/adat-reference/previews');
const thumbs = path.resolve('public/assets/images/adat/thumbnails');
fs.mkdirSync(thumbs,{recursive:true});
execFileSync('php',['scripts/render-adat-previews.php'],{stdio:'inherit'});
const all = JSON.parse(fs.readFileSync(path.join(out,'index.json')));
const rows = process.argv.includes('--first') ? all.slice(2,3) : all;
const report = [];
const types={'.css':'text/css','.js':'text/javascript','.png':'image/png','.jpg':'image/jpeg','.webp':'image/webp','.svg':'image/svg+xml','.ttf':'font/ttf','.otf':'font/otf','.mp3':'audio/mpeg'};
(async()=>{
  const browser = await chromium.launch({executablePath:process.env.CHROME_PATH || 'C:/Program Files/Google/Chrome/Application/chrome.exe',headless:true,args:['--mute-audio']});
  try {
    for(const row of rows) for(const width of [390,1440]) {
      const page = await browser.newPage({viewport:{width,height:844},reducedMotion:'reduce'});
      const errors=[],remote=[];
      page.on('pageerror',e=>errors.push(e.message));
      page.on('request',r=>{if(!r.url().startsWith(base)&&!r.url().startsWith('data:'))remote.push(r.url());});
      const html=fs.readFileSync(path.join(out,row.slug+'.html'),'utf8').replaceAll('http://localhost',base).replaceAll('http://127.0.0.1:8000',base);
      await page.route(`${base}/**`,route=>{
        const pathname=new URL(route.request().url()).pathname;
        if(pathname===`/__adat_stage/${row.slug}`)return route.fulfill({contentType:'text/html',body:html});
        const file=path.resolve('public','.'+decodeURIComponent(pathname));
        if(file.startsWith(path.resolve('public')+path.sep)&&fs.existsSync(file)&&fs.statSync(file).isFile())return route.fulfill({contentType:types[path.extname(file)]||'application/octet-stream',body:fs.readFileSync(file)});
        return route.continue();
      });
      try {
        await page.goto(`${base}/__adat_stage/${row.slug}`,{waitUntil:'load'});
        await page.evaluate(()=>document.fonts.ready);
        const open=page.getByRole('button',{name:'Buka Undangan',exact:true});
        await open.waitFor();
        assert.equal(await page.locator('[data-source-content]').evaluate(n=>n.inert),true);
        await page.screenshot({path:path.join(out,`${row.slug}-${width}-cover.png`)});
        await open.focus();await page.keyboard.press('Enter');
        await page.waitForFunction(()=>document.documentElement.classList.contains('source-preview-open'));
        await page.waitForFunction(()=>document.querySelector('audio').currentTime>.1,null,{timeout:15000});
        assert.equal(await page.locator('[data-source-content]').evaluate(n=>n.inert),false);
        const metrics=await page.evaluate(async()=>{
          for(const img of document.images)img.loading='eager';
          await Promise.all([...document.images].map(img=>img.decode().catch(()=>{})));
          return {overflow:document.documentElement.scrollWidth>innerWidth+1,broken:[...document.images].filter(n=>!n.closest('dialog')&&(!n.complete||!n.naturalWidth)).map(n=>n.src),photo:document.querySelector('.adat-frame-photo').getAttribute('src')};
        });
        assert.equal(metrics.overflow,false,row.slug+': overflow');
        assert.deepEqual(metrics.broken,[],row.slug+': broken images');
        assert.match(metrics.photo,/\/adat\/shared\/couple-portrait-v2.png$/,'Original sample portraits should remain in the catalog example');
        if(width===390)await page.screenshot({path:path.join(thumbs,row.slug+'.jpg'),type:'jpeg',quality:87});
        await page.screenshot({path:path.join(out,`${row.slug}-${width}-open.png`)});
        if(row===rows[0]) {
          await page.getByRole('button',{name:'Jeda musik',exact:true}).click();
          assert.equal(await page.locator('audio').evaluate(n=>n.paused),true);
          const photo=page.locator('.galery_cli img').first();await photo.scrollIntoViewIfNeeded();await photo.click();
          assert.equal(await page.locator('dialog[open]').count(),1);await page.keyboard.press('Escape');
          const form=page.locator('form[data-preview-form]');await form.scrollIntoViewIfNeeded();
          await form.locator('input[name=guest_name]').fill('Tamu Contoh');await form.locator('textarea').fill('Selamat berbahagia');
          await form.getByRole('button',{name:'Kirim Ucapan'}).click();await page.locator('.source-preview-notice').waitFor({state:'visible'});
          assert.match(await page.locator('.source-preview-notice').innerText(),/Data tidak dikirim/);
        }
        assert.deepEqual(errors,[],row.slug+': JavaScript errors');assert.deepEqual(remote,[],row.slug+': remote resources');
        report.push({...row,width,opening:true,music:true,images:true,overflow:false});
        console.log(`${row.slug} ${row.province} ${width}px: passed`);
      } finally {await page.close();}
    }
  } finally {await browser.close();fs.writeFileSync(path.join(out,'report.json'),JSON.stringify(report,null,2));}
})().catch(error=>{console.error(error);process.exitCode=1;});
