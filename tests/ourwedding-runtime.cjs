const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const {execFileSync} = require('node:child_process');
const workspace = path.resolve(__dirname,'..');
const runtimeTemp = path.join(workspace,'storage/app/ourwedding-research/runtime-temp');
assert(runtimeTemp.startsWith(workspace + path.sep), 'Browser scratch must remain inside the workspace');
fs.mkdirSync(runtimeTemp,{recursive:true});
process.env.TEMP = runtimeTemp;
process.env.TMP = runtimeTemp;
const {chromium} = require('../storage/app/visual-tools/node_modules/playwright');

const base = process.env.INVITATION_BASE_URL || 'http://127.0.0.1:8000';
const pixel = color => 'data:image/svg+xml,' + encodeURIComponent(`<svg xmlns="http://www.w3.org/2000/svg" width="390" height="300"><rect width="390" height="300" fill="${color}"/></svg>`);
const wave = Buffer.alloc(16044);
wave.write('RIFF',0);wave.writeUInt32LE(16036,4);wave.write('WAVEfmt ',8);wave.writeUInt32LE(16,16);wave.writeUInt16LE(1,20);wave.writeUInt16LE(1,22);wave.writeUInt32LE(8000,24);wave.writeUInt32LE(16000,28);wave.writeUInt16LE(2,32);wave.writeUInt16LE(16,34);wave.write('data',36);wave.writeUInt32LE(16000,40);
const fixture = `<style>
  body{margin:0}.dynamic-layout{position:relative}.dl-desktop{position:relative;min-height:100vh}.dl-side{position:fixed;top:0;bottom:0;background:#ddd;width:calc(50vw - 195px)}.dl-side--left{left:0}.dl-side--right{right:0}.dl-col{width:390px;margin:0 auto;transform:translateZ(0)}.dl-col__cover{position:relative;width:390px;z-index:10}.dl-col__content{display:none}.widget-block{box-sizing:border-box}.wb-children{width:390px}.wow{visibility:hidden;opacity:0}.dl-desktop [data-type="open_button"]{display:none!important}.animate__animated{animation:ow-entrance 1s}.dl-desktop:not(.dl-opened) .dl-col__content .animate__animated{animation:none!important}@keyframes ow-entrance{from{transform:translateY(8px)}to{transform:translateY(0)}}
  @media(max-width:767px){.dl-side{display:none}}
</style><div class="dynamic-layout"><audio id="playAudio" src="data:audio/wav;base64,${wave.toString('base64')}" loop></audio><a class="dl-music-btn off" href="#" data-source-action="playMusic">Music</a><div class="dl-desktop dl-desktop--center"><aside class="dl-side dl-side--left"></aside><main class="dl-col">
  <div class="dl-col__cover" data-source-cover><div class="wb-ratiobox" data-type="canvas" style="position:relative;height:var(--wb-hr,844px);--wb-gs:1;--wb-hr:844px;overflow:hidden"><div class="wb-children" style="position:absolute;top:0;left:0;width:390px;height:844px;transform:translate(var(--wb-gx,0px),var(--wb-gt,0px)) scale(var(--wb-gs,1));transform-origin:left top"><p>Wedding invitation</p><div data-type="open_button" style="position:absolute;top:662px;left:0;width:390px"><a href="#" data-open-invite>Open invitation</a></div><div data-type="video" style="position:absolute;inset:0;z-index:10"><div class="video-block" hideuntilopen="true"><video style="width:390px;height:844px"></video></div></div></div></div></div>
  <div class="dl-col__content" data-source-content><section data-source-kind="intro" data-type="canvas" style="height:900px"><div data-ow-demo-content hidden style="display:block">Hidden demo story</div><div data-ow-date="calendar" hidden style="display:block">Hidden calendar</div><p class="wow animate__animated">Visible on opening</p><div data-type="countdown"><span class="wb-countdown__value">0</span><span class="wb-countdown__value">0</span><span class="wb-countdown__value">0</span><span class="wb-countdown__value">0</span></div><div data-type="date" data-ow-date="countdown"><div class="date-block"><div class="db-countdown"><div class="db-cd"><span data-source-countdown="days">197</span><small>days</small></div><div class="db-cd"><span data-source-countdown="hours">12</span><small>hours</small></div><div class="db-cd"><span data-source-countdown="minutes">30</span><small>minutes</small></div><div class="db-cd"><span data-source-countdown="seconds">10</span><small>seconds</small></div></div></div></div></section>
  <section><a href="#" data-ow-scroll="preview-canvas">Go to section</a><a href="#" data-ow-scroll="Ucapan">Go to wishes</a></section><section data-source-kind="gallery"><div class="ow-gallery-grid galery_cli" data-ow-gallery><div class="image-block"><img class="is-loading" src="${pixel('tomato')}" alt="First photograph"><div class="image-block__loading">Loading</div></div><img src="${pixel('steelblue')}" alt="Second photograph"></div></section>
  <section data-source-kind="gifts"><div data-type="gift"><div class="gift-widget"><div class="gw"><div class="gw__tabs"><button class="gw__tab is-active">Direct Transfer</button><button class="gw__tab">Send Gift</button></div><div class="gw__panel"><div class="gw__bank"><div class="gw__bank-num"><span>1234567890</span><button class="gw__copy">Copy</button></div><button class="gw__qrbtn">SHOW QR</button></div></div></div></div></div></section>
  <section data-source-kind="comments" data-block-id="preview-canvas"><p class="wow animate__animated">Visible on scroll</p><form data-preview-form><input name="name"><button>Submit</button></form></section></div>
</main><aside class="dl-side dl-side--right"></aside></div></div>`;

function documentHtml(body, head = '') {
  return `<!doctype html><html class="source-preview-closed"><head><meta name="viewport" content="width=device-width, initial-scale=1">${head}<link rel="stylesheet" href="/assets/css/ourwedding-preview.css"><link rel="stylesheet" href="/assets/css/source-template-preview.css"><script defer src="/assets/js/ourwedding-preview.js"></script><script defer src="/assets/js/source-template-preview.js"></script></head><body data-source-provider="ourwedding" data-source-countdown="2027-01-10T00:00:00Z">${body}<div class="source-preview-notice" hidden></div><dialog class="source-gallery-dialog"><button type="button" aria-label="Tutup foto">×</button><img alt="Foto galeri"></dialog></body></html>`;
}

(async () => {
  let browser;
  try {
    browser = await chromium.launch({executablePath:'C:/Program Files/Google/Chrome/Application/chrome.exe', headless:true, args:['--mute-audio','--disable-gpu-shader-disk-cache','--disable-component-update','--disk-cache-size=1048576','--media-cache-size=1048576']});
    const page = await browser.newPage({viewport:{width:390,height:844},reducedMotion:'reduce'});
    const errors = [], external = [], missing = [];
    page.on('pageerror', error => errors.push(error.message));
    page.on('request', request => {if (/^https?:/.test(request.url()) && !request.url().startsWith(base + '/')) external.push(request.url());});
    page.on('response', response => {if (response.status() >= 400 && response.url().startsWith(base + '/assets/')) missing.push(`${response.status()} ${response.url()}`);});
    await page.addInitScript(() => {Date.now = () => new Date('2027-01-01T00:00:00Z').getTime();});
    await page.route(base + '/__ourwedding-runtime', route => route.fulfill({contentType:'text/html',body:documentHtml(fixture)}));
    await page.goto(base + '/__ourwedding-runtime', {waitUntil:'load'});
    assert.equal(await page.locator('[data-open-invite]').isVisible(),true,'The source demo stylesheet must not hide the local opening button');
    for (const selector of ['[data-ow-demo-content][hidden]','[data-ow-date][hidden]']) {
      assert.equal(await page.locator(selector).evaluate(node => getComputedStyle(node).display),'none','Explicitly hidden source demo widgets must remain hidden');
    }
    for (const [width,height] of [[390,667],[320,568],[390,844]]) {
      await page.setViewportSize({width,height});
      await page.evaluate(() => new Promise(resolve => requestAnimationFrame(resolve)));
      const opening = await page.locator('[data-open-invite]').boundingBox();
      assert(opening.y >= 0 && opening.y + opening.height <= height,`${width}×${height}: opening must fit the locked cover viewport ${JSON.stringify(opening)}`);
    }
    await page.locator('[data-open-invite]').click();
    await page.waitForFunction(() => document.documentElement.classList.contains('source-preview-open'));
    assert.equal(await page.locator('[data-source-content]').isVisible(), true, 'Opening must reveal the captured content column');
    assert.equal(await page.locator('[data-source-content]').evaluate(node => node.inert), false, 'Opening must enable content controls');
    assert.equal(await page.locator('.wow').first().evaluate(node => getComputedStyle(node).visibility), 'visible', 'Source animations must be visible locally');
    await page.emulateMedia({reducedMotion:'no-preference'});
    assert.equal(await page.locator('.wow').first().evaluate(node => getComputedStyle(node).animationName),'ow-entrance','Opening must release the source animation gate');
    await page.emulateMedia({reducedMotion:'reduce'});
    await page.waitForFunction(() => !document.querySelector('#playAudio').paused);
    assert.equal(await page.locator('.dl-music-btn').evaluate(node => node.classList.contains('off')),false,'Source music icon reflects playback');
    await page.locator('.dl-music-btn').click();
    assert.equal(await page.locator('#playAudio').evaluate(node => node.paused),true,'Music control pauses local audio');
    assert.equal(await page.locator('.dl-music-btn').getAttribute('aria-pressed'),'false','Music control exposes its paused state');
    assert.equal(await page.locator('.image-block__loading').isVisible(),false,'Captured loading overlays must clear after local images load');
    assert.equal(await page.locator('.image-block img').evaluate(node => node.classList.contains('is-loading')),false,'Local images leave the captured loading state');
    assert.equal(await page.locator('.wb-countdown__value').first().textContent(), '09', 'Countdown must use the owner event date');
    assert.equal(await page.locator('[data-source-countdown="days"]').textContent(), '09', 'Native source date widgets must count down to the owner event');
    for (const width of [320,390,1440]) {
      await page.setViewportSize({width,height:844});
      await page.waitForFunction(() => document.documentElement.scrollWidth <= innerWidth);
      const bounds = await page.locator('.dl-col').boundingBox();
      assert(bounds.width <= Math.min(390,width)+1, `${width}px column should fit the viewport`);
      assert(bounds.x >= -1 && bounds.x + bounds.width <= width+1, `${width}px column must remain inside the viewport`);
    }
    await page.setViewportSize({width:390,height:844});
    const first = page.locator('.ow-gallery-grid img').first();
    await first.focus();
    await page.keyboard.press('Enter');
    assert.equal(await page.locator('.source-gallery-dialog').evaluate(node => node.open),true,'Gallery opens using the keyboard');
    const firstSrc = await page.locator('.source-gallery-dialog img').getAttribute('src');
    await page.keyboard.press('ArrowRight');
    assert.notEqual(await page.locator('.source-gallery-dialog img').getAttribute('src'),firstSrc,'Arrow keys select the next photograph');
    await page.keyboard.press('Escape');
    assert.equal(await page.locator('.source-gallery-dialog').evaluate(node => node.open),false,'Escape closes the gallery');
    assert.equal(await first.evaluate(node => node === document.activeElement),true,'Closing the gallery returns focus to its photograph');
    await page.locator('.wow').last().scrollIntoViewIfNeeded();
    assert.equal(await page.locator('.wow').last().evaluate(node => getComputedStyle(node).opacity),'1','Scrolled content must remain visible');
    await page.locator('.gw__tab').nth(1).click();
    assert.equal(await page.locator('.gw__tab').nth(1).getAttribute('aria-selected'),'true','Native gift tabs expose the selected option');
    assert.equal(await page.locator('[data-ow-gift-preview]').isVisible(),true,'Unavailable source gift panels show a local preview response');
    await page.locator('.gw__tab').first().click();
    assert.equal(await page.locator('.gw__bank').isVisible(),true,'Returning to transfer preserves the account card');
    await page.locator('.gw__qrbtn').click();
    assert.match(await page.locator('.source-preview-notice').textContent(),/QR/,'An uncaptured source QR action explains its local preview state');
    assert.equal(await page.locator('form[data-preview-form]').evaluate(form => !form.dispatchEvent(new Event('submit',{cancelable:true}))),true,'Preview forms cannot post to the source');
    for (const link of await page.locator('[data-ow-scroll]').all()) {
      await link.click();
      assert((await page.locator('[data-block-id="preview-canvas"]').boundingBox()).y < 844,'Source section controls must scroll to canvas IDs and semantic targets');
    }
    assert.deepEqual(errors,[], 'Runtime must not throw JavaScript errors');
    assert.deepEqual(external,[], 'Runtime must not request external services');
    console.log('Our-Wedding runtime fixture: opening, 320/390/1440 layout, countdown, keyboard gallery, animations, and local forms passed.');

    const sourceDir = path.join(__dirname,'../resources/catalog/ourwedding/previews');
    const manifest = JSON.parse(fs.readFileSync(path.join(__dirname,'../docs/references/ourwedding-20-2026-12-03.json'))).templates;
    const sourceIds = new Set(manifest.map(entry => String(entry.source_id)));
    const selectedSource = process.argv.find(argument => argument.startsWith('--source='))?.slice(9);
    const sources = fs.existsSync(sourceDir) && !process.argv.includes('--fixture') && !process.argv.includes('--owner') ? fs.readdirSync(sourceDir).filter(name => name !== 'assets.json' && name.endsWith('.json') && (process.argv.includes('--all') || sourceIds.has(name.replace('.json',''))) && (!selectedSource || name === selectedSource + '.json')) : [];
    if (process.argv.includes('--require-all')) assert.equal(sources.length,manifest.length,'Every requested source document must be available');
    for (const name of sources) {
      const source = JSON.parse(fs.readFileSync(path.join(sourceDir,name)));
      const url = base + '/__ourwedding-source-' + source.source_id;
      await page.route(url, route => route.fulfill({contentType:'text/html',body:documentHtml(source.body,source.head)}));
      await page.goto(url, {waitUntil:'load'});
      for (const [width,height] of [[390,667],[320,568],[390,844]]) {
        await page.setViewportSize({width,height});
        await page.evaluate(() => new Promise(resolve => requestAnimationFrame(resolve)));
        const opening = await page.locator('[data-open-invite]').first().boundingBox();
        assert(opening.y >= -1 && opening.y + opening.height <= height+1,`${source.source_id}: ${width}×${height} opening fits the locked cover`);
      }
      if (process.argv.includes('--screenshots')) await page.screenshot({path:`storage/app/ourwedding-research/runtime-${source.source_id}-cover.png`});
      await page.locator('[data-open-invite]').first().click();
      await page.waitForFunction(() => document.documentElement.classList.contains('source-preview-open'));
      assert.equal(await page.locator('[data-source-content]').isVisible(),true,`${source.source_id}: opened content is visible`);
      for (const countdown of await page.locator('[data-ow-date="countdown"]').all()) {
        const days = countdown.locator('[data-source-countdown="days"],.ow-countdown-value').first();
        assert.equal(await days.textContent(),'09',`${source.source_id}: native countdown uses the local event date`);
      }
      if (source.music) {
        await page.waitForFunction(() => !document.querySelector('#playAudio').paused);
        await page.locator('[data-source-music-toggle]').click();
        assert.equal(await page.locator('#playAudio').evaluate(node => node.paused),true,`${source.source_id}: music can be paused`);
      }
      for (const width of [320,390,1440]) {
        await page.setViewportSize({width,height:844});
        await page.waitForFunction(() => document.documentElement.scrollWidth <= innerWidth);
        const bounds = await page.locator('.dl-col').boundingBox();
        assert(bounds.width <= Math.min(390,width)+1,`${source.source_id}: ${width}px width fits`);
        if (process.argv.includes('--screenshots')) await page.screenshot({path:`storage/app/ourwedding-research/runtime-${source.source_id}-open-${width}.png`});
      }
      for (const section of await page.locator('[data-source-content] > [data-source-kind]').all()) {
        await section.scrollIntoViewIfNeeded();
        assert((await section.boundingBox()).height > 0,`${source.source_id}: sections retain their height`);
      }
      const photos = page.locator('[data-source-content] [data-ow-gallery] img,[data-source-content] .ow-gallery-grid img,[data-source-content] [data-type="grid"] img,[data-source-content] [data-type="gallery"] img');
      if (await photos.count()) {
        await photos.first().scrollIntoViewIfNeeded();
        await photos.first().focus();
        await page.keyboard.press('Enter');
        assert.equal(await page.locator('.source-gallery-dialog').evaluate(node => node.open),true,`${source.source_id}: native gallery opens using the keyboard`);
        await page.keyboard.press('Escape');
      }
      console.log(`Our-Wedding source ${source.source_id}: open and responsive sections passed.`);
    }
    if (!process.argv.includes('--fixture') && !selectedSource) {
      const ownerFailures = [];
      for (const id of [901938047,606065566]) {
        if (!fs.existsSync(path.join(sourceDir,id + '.json'))) continue;
        const render = data => JSON.parse(execFileSync('php',['scripts/render-ourwedding-stage.php',String(id),...(data ? ['--personalized'] : [])],{cwd:workspace,encoding:'utf8',input:data ? JSON.stringify(data) : undefined,maxBuffer:6000000}));
        const original = render();
        const owner = {
          wedding:{id:8,title:'Mira dan Bayu',bride_name:'Mira Test',bride_nickname:'Mira',bride_parent:'Keluarga Mira',groom_name:'Bayu Test',groom_nickname:'Bayu',groom_parent:'Keluarga Bayu',cover_photo:base + '/assets/images/category-covers/wedding.jpg'},
          guest:null,events:[{title:'Akad Pemilik',event_type:'akad',event_date:'2029-07-20',event_time:'10:30',venue:'Gedung Baru',address:'Jalan Pemilik',map_url:'https://maps.google.com/?q=Baru'}],
          gifts:[],gallery:[],comments:[],runtimeCaps:{music:true},isPreview:true,
          blocks:[...new Set([...original.types,'story','schedule'])].map(type => ({uid:'owner-' + type,type,visible:true,content:['story','schedule'].includes(type) ? {body:(type === 'story' ? 'Cerita pemilik: Kami bertemu, saling mengenal, dan memilih untuk melangkah bersama. ' : 'Susunan acara pemilik: Penyambutan tamu, akad pernikahan, ramah tamah, dan doa penutup. ').repeat(5)} : {}}))
        };
        const rendered = render(owner);
        const ownerUrl = base + '/__ourwedding-owner-' + id;
        await page.route(ownerUrl,route => route.fulfill({contentType:'text/html',body:rendered.html.split(rendered.base).join(base)}));
        await page.setViewportSize({width:390,height:844});
        await page.goto(ownerUrl,{waitUntil:'load'});
        await page.evaluate(() => document.fonts.ready);
        await page.locator('[data-open-invite]').first().click();
        await page.waitForFunction(() => document.documentElement.classList.contains('source-preview-open'));
        const bodies = page.locator('[data-source-owner-body]');
        assert.deepEqual(await bodies.evaluateAll(nodes => [...new Set(nodes.map(node => node.closest('[data-source-region]')?.dataset.sourceRegion))].sort()),['schedule','story'],`${id}: story and schedule keep their edited body`);
        for (const body of await bodies.all()) {
          await body.evaluate(node => (node.closest('[data-source-region]') || node.parentElement).scrollIntoView({block:'start'}));
          const geometry = await body.evaluate(node => {
            const box = node.getBoundingClientRect();
            const clippers = [];
            for (let parent=node.parentElement;parent && parent !== document.body;parent=parent.parentElement) {
              if (!/hidden|clip/.test(getComputedStyle(parent).overflowY)) continue;
              const clip = parent.getBoundingClientRect();
              if (box.top < clip.top-1 || box.bottom > clip.bottom+1) clippers.push({class:parent.className,top:clip.top,bottom:clip.bottom});
            }
            return {type:node.closest('[data-source-region]')?.dataset.sourceRegion,width:box.width,height:box.height,top:box.top,bottom:box.bottom,visibility:getComputedStyle(node).visibility,clippers};
          });
          await page.screenshot({path:`storage/app/ourwedding-research/runtime-owner-${id}-${geometry.type}.jpg`,type:'jpeg',quality:75});
          if (!geometry.width || !geometry.height || geometry.visibility !== 'visible' || geometry.clippers.length) ownerFailures.push({source:id,...geometry});
        }
      }
      assert.deepEqual(ownerFailures,[],'Edited owner story and schedule bodies must be visible inside source clipping boundaries');
      console.log('Personalized Senja and Love Line story/schedule bodies fit their source clipping boundaries.');
    }
    assert.deepEqual(errors,[], 'Source previews must not throw JavaScript errors');
    assert.deepEqual(external,[], 'Source previews must not request external services');
    assert.deepEqual(missing,[], 'Local source assets must be available');
    console.log(`Verified ${sources.length} captured Our-Wedding source documents.`);
  } finally {
    await browser?.close();
    fs.rmSync(runtimeTemp,{recursive:true,force:true});
  }
})().catch(error => {console.error(error);process.exitCode = 1;});
