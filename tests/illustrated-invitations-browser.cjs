const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');
const {execFileSync} = require('node:child_process');
const {chromium} = require('../storage/app/visual-tools/node_modules/playwright');
const root = path.resolve(__dirname, '..');
const work = path.join(root, 'storage/app/illustrated-invitations/validation');
fs.mkdirSync(path.join(work, 'temp'), {recursive:true});
process.env.TEMP = process.env.TMP = path.join(work, 'temp');
process.env.PW_TEST_SCREENSHOT_NO_FONTS_READY = '1';
const stage = JSON.parse(execFileSync('php', ['scripts/stage-illustrated-invitations.php'], {cwd:root, windowsHide:true, maxBuffer:30*1024*1024}).toString());
const base = process.env.INVITATION_BASE_URL || stage.base;
const selected = process.argv.find(argument => argument.startsWith('--id='))?.slice(5);
const prior = process.argv.includes('--failed') ? JSON.parse(fs.readFileSync(path.join(work,'catalog-results.json'))) : [];
const failedIds = new Set(prior.filter(row=>row.status!=='passed').map(row=>row.id));
const results = [];

(async () => {
  const browser = await chromium.launch({executablePath:'C:/Program Files/Google/Chrome/Application/chrome.exe',headless:true,args:['--mute-audio','--disk-cache-size=1048576','--disable-component-update']});
  try {
    if (!process.argv.includes('--catalog-only')) {
      for (const width of [390,1440]) {
        const context = await browser.newContext({viewport:{width,height:900},reducedMotion:'no-preference'});
        const page = await context.newPage();
        const errors=[];
        page.on('pageerror',error=>errors.push(error.message));
        await page.route(base+'/illustrated-fixture',route=>route.fulfill({contentType:'text/html',body:stage.fixture.split(stage.base).join(base)}));
        await page.goto(base+'/illustrated-fixture',{waitUntil:'load'});
        const gallery = page.locator('#gallery [data-invitation-gallery]');
        await gallery.scrollIntoViewIfNeeded();
        await page.waitForFunction(()=>document.querySelector('#gallery [data-invitation-gallery]').dataset.galleryIndex!=='0',{},{timeout:6500});
        await gallery.locator('[data-gallery-play]').click();
        await page.mouse.move(0,0);
        const paused=await gallery.getAttribute('data-gallery-index');
        await page.waitForTimeout(4400);
        assert.equal(await gallery.getAttribute('data-gallery-index'),paused,'Manual pause must stop autoplay');
        await gallery.locator('[data-gallery-next]').click();
        const next=await gallery.getAttribute('data-gallery-index');
        assert.notEqual(next,paused);
        await gallery.locator('[data-gallery-prev]').click();
        assert.equal(await gallery.getAttribute('data-gallery-index'),paused);
        await gallery.locator('[data-gallery-play]').click();
        await page.mouse.move(0,0);
        await page.waitForFunction(old=>document.querySelector('#gallery [data-invitation-gallery]').dataset.galleryIndex!==old,paused,{timeout:6500});
        await gallery.locator('[data-gallery-play]').click();
        const beforeSwipe=Number(await gallery.getAttribute('data-gallery-index'));
        await gallery.dispatchEvent('pointerdown',{pointerType:'touch',clientX:300,clientY:200});
        await gallery.dispatchEvent('pointerup',{pointerType:'touch',clientX:100,clientY:200});
        assert.equal(Number(await gallery.getAttribute('data-gallery-index')),(beforeSwipe+1)%3);
        const opener=gallery.locator('[data-position="active"] [data-gallery-open]');
        await opener.click();
        const dialog=page.locator('.invitation-lightbox');
        assert(await dialog.evaluate(node=>node.open));
        const photo=await dialog.locator('img').getAttribute('src');
        await dialog.locator('[data-lightbox-next]').click();
        assert.notEqual(await dialog.locator('img').getAttribute('src'),photo);
        await page.keyboard.press('Escape');
        assert(!(await dialog.evaluate(node=>node.open)));
        assert(await opener.evaluate(node=>document.activeElement===node));
        await page.evaluate(()=>{
          const gallery=document.querySelector('#gallery [data-invitation-gallery]');
          const panel=document.createElement('div');panel.id='hidden-gallery';panel.style.display='none';
          const trigger=document.createElement('button');trigger.dataset.sourceDialog='hidden-gallery';trigger.textContent='Buka galeri tersembunyi';
          document.querySelector('#gallery').append(panel,trigger);panel.append(gallery);
        });
        await page.locator('[data-source-dialog="hidden-gallery"]').click();
        assert(await page.locator('.invitation-gallery-viewer').evaluate(node=>node.open));
        assert(await page.locator('.invitation-gallery-viewer [data-invitation-gallery]').isVisible());
        await page.locator('[data-gallery-viewer-close]').click();
        assert(!(await gallery.isVisible()));
        await page.evaluate(()=>{
          const gallery=document.querySelector('#hidden-gallery [data-invitation-gallery]');
          const panel=document.getElementById('hidden-gallery');panel.hidden=true;panel.dataset.sourceRegion='gallery';
          panel.style.display='';
        });
        await page.locator('[data-source-dialog="hidden-gallery"]').click();
        assert.equal(await page.locator('.invitation-gallery-viewer[open]').count(),0,'Disabled gallery must remain hidden');
        await page.evaluate(()=>{
          document.querySelector('#gallery').append(document.querySelector('#hidden-gallery [data-invitation-gallery]'));
          document.getElementById('hidden-gallery').remove();
          document.querySelector('[data-source-dialog="hidden-gallery"]').remove();
        });
        assert.equal(await page.locator('#single [data-gallery-play]').count(),0);
        await page.locator('#single [data-gallery-open]').click();
        assert.equal(await dialog.locator('nav').evaluate(node=>getComputedStyle(node).display),'none');
        await page.keyboard.press('Escape');
        await page.locator('#story').scrollIntoViewIfNeeded();
        await page.screenshot({path:path.join(work,`story-${width}.jpg`),type:'jpeg',quality:80});
        await page.locator('#gallery').scrollIntoViewIfNeeded();
        await page.screenshot({path:path.join(work,`gallery-${width}.jpg`),type:'jpeg',quality:80});
        assert(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1),'Horizontal overflow');
        assert.deepEqual(errors,[]);
        results.push({kind:'interaction',width,status:'passed'});
        console.log(`${width}: autoplay/pause/arrows/swipe/lightbox/story passed`);
        await context.close();
      }
      const context=await browser.newContext({viewport:{width:390,height:900},reducedMotion:'reduce'});
      const page=await context.newPage();
      await page.route(base+'/illustrated-fixture',route=>route.fulfill({contentType:'text/html',body:stage.fixture.split(stage.base).join(base)}));
      await page.goto(base+'/illustrated-fixture');
      await page.waitForTimeout(4500);
      assert.equal(await page.locator('#gallery [data-invitation-gallery]').getAttribute('data-gallery-index'),'0');
      assert.equal(await page.locator('#gallery [data-gallery-play]').textContent(),'Putar');
      await page.locator('#gallery [data-gallery-play]').click();
      await page.mouse.move(0,0);
      await page.waitForFunction(()=>document.querySelector('#gallery [data-invitation-gallery]').dataset.galleryIndex!=='0',null,{timeout:6500});
      results.push({kind:'reduced-motion',status:'passed'});
      console.log('Reduced motion: autoplay stopped');
      await context.close();
    }
    if (process.argv.includes('--catalog') || process.argv.includes('--catalog-only')) {
      const context=await browser.newContext({viewport:{width:390,height:844},reducedMotion:'reduce'});
      const directory=path.join(root,'public/assets/images/illustrated-invitations/thumbnails');
      fs.mkdirSync(directory,{recursive:true});
      for(const template of stage.templates.filter(row=>(!selected||String(row.id)===selected)&&(!process.argv.includes('--failed')||failedIds.has(row.id)))) {
        const page=await context.newPage();
        console.log(`${template.slug}: loading`);
        await page.route('**/*',route=>route.request().resourceType()==='media'?route.abort():route.continue());
        const errors=[],missing=[],borrowed=[];
        page.on('pageerror',error=>errors.push(error.message));
        page.on('response',response=>{if(response.status()>=400&&response.url().includes('/assets/'))missing.push(response.url());});
        page.on('request',request=>{if(template.borrowed.some(url=>url&&request.url().includes(url)))borrowed.push(request.url());});
        try {
          const response=await page.goto(`${base}/templates/preview.php?id=${template.id}`,{waitUntil:'load',timeout:45000});
          assert.equal(response.status(),200);
          await page.evaluate(()=>Promise.race([document.fonts.ready,new Promise(resolve=>setTimeout(resolve,5000))]));
          await page.screenshot({path:path.join(directory,template.slug+'.jpg'),type:'jpeg',quality:82,timeout:10000});
          const open=page.locator('[data-open-invite]').first();
          if(await open.count()) {
            await open.click({timeout:5000});
            await page.waitForFunction(()=>document.documentElement.classList.contains('source-preview-open')||!document.querySelector('[data-source-provider]'),null,{timeout:5000});
          }
          await page.evaluate(async()=>{
            document.querySelectorAll('img').forEach(image=>image.loading='eager');
            await Promise.race([Promise.all([...document.images].map(image=>image.decode().catch(()=>{}))),new Promise(resolve=>setTimeout(resolve,6000))]);
          });
          const metrics=await page.evaluate(()=>({width:innerWidth,scroll:document.documentElement.scrollWidth,galleries:document.querySelectorAll('[data-invitation-gallery]').length,stories:document.querySelectorAll('[data-invitation-story]').length,broken:[...document.images].filter(image=>image.getAttribute('src')&&!image.naturalWidth).map(image=>image.src)}));
          assert.deepEqual(errors,[],'JavaScript errors');
          assert.deepEqual(missing,[],'Unavailable local images');
          assert.deepEqual(borrowed,[],'Borrowed photographs requested');
          assert.deepEqual(metrics.broken,[],'Broken images');
          assert(metrics.scroll<=metrics.width+2,'Horizontal overflow');
          if(template.has_gallery)assert(metrics.galleries>0,'Photo gallery must use the new slideshow');
          if (process.argv.includes('--interactions')) {
            if (!await page.locator('[data-invitation-gallery]:visible').count()) {
              const galleryLink=page.locator('[data-source-action="scrollToGalery"]:visible,[data-source-dialog*="gallery"]:visible,[data-source-dialog*="galery"]:visible').first();
              if(await galleryLink.count()) {
                await galleryLink.click();
                await page.locator('[data-invitation-gallery]:visible').first().waitFor({state:'visible',timeout:5000});
              }
            }
            const gallery=page.locator('[data-invitation-gallery]:visible').first();
            if(await gallery.count()) {
              await gallery.scrollIntoViewIfNeeded();
              const active=gallery.locator('[data-position="active"] [data-gallery-open]');
              await active.click();
              assert(await page.locator('.invitation-lightbox').evaluate(node=>node.open),'New lightbox must open');
              assert.equal(await page.locator('.source-gallery-dialog[open]').count(),0,'Source lightbox must not also open');
              await page.keyboard.press('Escape');
              assert.equal(await page.locator('.invitation-lightbox[open]').count(),0);
              await gallery.screenshot({path:path.join(work,`${template.slug}-gallery.jpg`),type:'jpeg',quality:80});
            }
            const story=page.locator('[data-invitation-story]:visible').first();
            if(await story.count())await story.screenshot({path:path.join(work,`${template.slug}-story.jpg`),type:'jpeg',quality:80});
          }
          results.push({kind:'catalog',id:template.id,slug:template.slug,status:'passed',...metrics});
          console.log(`${template.slug}: illustrated preview passed`);
        } catch(error) {
          const diagnostics=await page.evaluate(()=>{
            const target=document.querySelector('#c-galery-id,.galery_cli,[data-source-region="gallery"]');
            return {target:target?.outerHTML.slice(0,500),viewers:document.querySelectorAll('.invitation-gallery-viewer').length,galleries:[...document.querySelectorAll('[data-invitation-gallery]')].map(gallery=>({parent:gallery.parentElement.id,ready:gallery.dataset.galleryReady,visible:gallery.checkVisibility?.({checkVisibilityCSS:true,checkOpacity:true}),visibility:getComputedStyle(gallery).visibility,rects:gallery.getClientRects().length}))};
          }).catch(()=>null);
          results.push({kind:'catalog',id:template.id,slug:template.slug,status:'failed',error:error.message,errors,missing,borrowed,diagnostics});
          await page.screenshot({path:path.join(work,`${template.slug}-failure.jpg`),type:'jpeg',quality:70}).catch(()=>{});
          console.error(`${template.slug}: ${error.message}`);
          process.exitCode=1;
        } finally { await page.close(); }
      }
      await context.close();
    }
  } finally {
    const filename=selected?`results-${selected}.json`:process.argv.includes('--failed')?'catalog-recheck-results.json':process.argv.includes('--catalog-only')?'catalog-results.json':'browser-results.json';
    fs.writeFileSync(path.join(work,filename),JSON.stringify(results,null,2)+'\n');
    if(process.argv.includes('--failed')) {
      const updated=new Map(results.map(row=>[row.id,row]));
      fs.writeFileSync(path.join(work,'catalog-final-results.json'),JSON.stringify(prior.map(row=>updated.get(row.id)||row),null,2)+'\n');
    }
    await browser.close();
  }
})().catch(error=>{console.error(error);process.exitCode=1;});
