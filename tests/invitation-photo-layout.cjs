const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');
const {chromium} = require('../storage/app/visual-tools/node_modules/playwright');
const out = path.resolve(__dirname, '../storage/app/responsive-audit');
process.env.TEMP = process.env.TMP = path.join(out, 'temp');
const base = 'http://127.0.0.1:8000';
const stage = JSON.parse(fs.readFileSync(path.join(out, 'personalized.json')));
const sizes = [[320,568],[375,812],[430,932],[768,1024],[1366,768],[1920,1080]];
const results = [];

(async () => {
  const browser = await chromium.launch({executablePath:'C:/Program Files/Google/Chrome/Application/chrome.exe',headless:true,args:['--mute-audio','--disable-component-update','--disk-cache-size=1048576']});
  try {
    const context = await browser.newContext({reducedMotion:'reduce'});
    await context.route('**/*', route => route.request().resourceType() === 'media' ? route.abort() : route.continue());
    for (const document of process.argv.includes('--frames-only') ? [] : stage.documents) {
      const page = await context.newPage();
      const errors = [];
      page.on('pageerror', error => errors.push(error.message));
      const address = `${base}/__responsive/${document.provider}`;
      await page.route(address, route => route.fulfill({contentType:'text/html',body:fs.readFileSync(path.join(out, document.file),'utf8')}));
      await page.goto(address, {waitUntil:'domcontentloaded'});
      const retainedUploads = await page.content();
      for (const upload of stage.uploads) assert(retainedUploads.includes(upload.relative_path),document.provider+' must retain every uploaded photo: '+upload.relative_path+'; title='+await page.title());
      await page.evaluate(() => Promise.race([document.fonts.ready,new Promise(resolve => setTimeout(resolve,2000))]));
      await page.evaluate(async () => {
        const images = [...document.querySelectorAll('img[src*="/uploads/"]')];
        await Promise.all(images.map(image => {image.loading='eager';return image.decode().catch(()=>{});}));
      });
      const checks = [];
      for (const [width,height] of sizes) {
        await page.setViewportSize({width,height});
        await page.reload({waitUntil:'domcontentloaded'});
        await page.evaluate(async () => {
          await document.fonts.ready;
          await Promise.all([...document.querySelectorAll('img[src*="/uploads/"]')].map(image => {image.loading='eager';return image.decode().catch(()=>{});}));
        });
        for (const state of ['cover','open']) {
          if (state === 'open') await page.evaluate(() => document.querySelector('[data-open-invite]')?.click());
          await page.evaluate(() => new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(resolve))));
          const check = await page.evaluate(() => {
            const images = [...document.querySelectorAll('img[src*="/uploads/"]')].map(image => {
              const style = getComputedStyle(image);
              return {fit:style.objectFit,position:style.objectPosition,clip:style.clipPath,mask:style.maskImage,radius:style.borderRadius,loaded:image.complete&&image.naturalWidth>0};
            });
            const backgrounds = [...document.querySelectorAll('*')].filter(node => getComputedStyle(node).backgroundImage.includes('/uploads/')).map(node => ({size:getComputedStyle(node).backgroundSize,position:getComputedStyle(node).backgroundPosition,selector:node.tagName+'.'+node.className}));
            return {images,backgrounds,width:innerWidth,scroll:document.documentElement.scrollWidth};
          });
          assert(check.images.length + check.backgrounds.length > 0, document.provider+' must retain uploaded photos');
          assert(check.backgrounds.length > 0,document.provider+' uploaded cover must be used as a background');
          for (const image of check.images) {
            assert(image.loaded, document.provider+' uploaded image must load');
            assert.equal(image.fit,'contain',document.provider+' uploaded image must fit completely');
            assert.equal(image.clip,'none');
            assert.equal(image.mask,'none');
            assert.equal(parseFloat(image.radius),0);
          }
          for (const background of check.backgrounds) assert.equal(background.size,'contain',document.provider+' '+background.selector+' cover background must fit completely');
          assert(check.scroll <= width+2,document.provider+' must not overflow horizontally');
          checks.push({width,state,images:check.images.length,backgrounds:check.backgrounds.length});
        }
      }
      await page.setViewportSize({width:375,height:812});
      const gallery = page.locator('[data-invitation-gallery]').first();
      assert(await gallery.count(),document.provider+' personalized gallery exists');
      await gallery.scrollIntoViewIfNeeded();
      await gallery.screenshot({path:path.join(out,`${document.provider}-portrait-gallery.png`)});
      await gallery.locator('[data-gallery-next]').click();
      await gallery.screenshot({path:path.join(out,`${document.provider}-wide-gallery.png`)});
      await gallery.locator('[data-position="active"] [data-gallery-open]').click();
      const dialog = page.locator('.invitation-lightbox');
      assert(await dialog.evaluate(node=>node.open));
      assert.equal(await dialog.locator('img').evaluate(node=>getComputedStyle(node).objectFit),'contain');
      await page.screenshot({path:path.join(out,`${document.provider}-wide-lightbox.png`)});
      await page.keyboard.press('Escape');
      assert.equal(await dialog.evaluate(node=>node.open),false);
      assert.deepEqual(errors,[]);
      results.push({provider:document.provider,checks,lightbox:'passed'});
      await page.close();
    }
    // A masked avatar and a fixed background exercise frames outside imported themes.
    const page = await context.newPage({viewport:{width:375,height:812}});
    const upload = '/'+stage.uploads[0].relative_path;
    await page.route(base+'/__responsive/frame',route=>route.fulfill({contentType:'text/html',body:`<link rel="stylesheet" href="/assets/css/invitation-layout-v64.css"><link rel="stylesheet" href="/assets/css/photo-studio-v65.css"><link rel="stylesheet" href="/assets/css/invitation-responsive.css"><script defer src="/assets/js/invitation-responsive.js"></script><div id="frame" style="width:240px;height:240px;overflow:hidden;border-radius:50%;clip-path:circle(45%);margin:auto"><img src="${upload}" style="width:100%;height:100%;object-fit:cover"></div><div id="background" style="width:240px;height:240px;background:url(${upload}) center/cover;margin:auto"></div><div id="native-frame" class="invite-cover-photo" style="display:block;width:240px;height:240px;--cover-photo-scale:1.6;margin:auto"><i style="background-image:url(${upload})"></i></div><div style="width:240px;margin:auto"><div id="diamond" class="builder-photo-frame photo-frame-diamond" style="width:240px;height:120px;padding:12%"><img src="${upload}" style="width:100%;height:100%"></div></div>`}));
    await page.goto(base+'/__responsive/frame',{waitUntil:'load'});
    assert.deepEqual(await page.locator('#frame').evaluate(node=>({radius:getComputedStyle(node).borderRadius,clip:getComputedStyle(node).clipPath})),{radius:'0px',clip:'none'});
    assert.equal(await page.locator('#background').evaluate(node=>getComputedStyle(node).backgroundSize),'contain');
    const nativeFrame = await page.locator('#native-frame').evaluate(node=>{const frame=node.getBoundingClientRect(),photo=node.querySelector('i').getBoundingClientRect();return {left:photo.left-frame.left,right:photo.right-frame.right,top:photo.top-frame.top,bottom:photo.bottom-frame.bottom};});
    assert(nativeFrame.left>=-1&&nativeFrame.right<=1&&nativeFrame.top>=-1&&nativeFrame.bottom<=1,'Native cover photo must remain inside its clipping frame');
    assert.equal(await page.locator('#diamond').evaluate(node=>getComputedStyle(node).clipPath),'none','Padded photo frames must not cut off photo corners');
    await page.screenshot({path:path.join(out,'whole-photo-frame.png')});
  } finally {
    fs.writeFileSync(path.join(out,process.argv.includes('--frames-only')?'photo-frames.json':'photo-layout.json'),JSON.stringify(results,null,2));
    await browser.close();
  }
  console.log(JSON.stringify({providers:results.length,viewportStates:results.reduce((sum,row)=>sum+row.checks.length,0),result:'passed'}));
})().catch(error=>{console.error(error);process.exitCode=1;});
