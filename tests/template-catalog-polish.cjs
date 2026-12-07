const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');
const {execFileSync} = require('node:child_process');
const {chromium} = require('../storage/app/visual-tools/node_modules/playwright');
const root = path.resolve(__dirname, '..');
const work = path.join(root, 'storage/app/template-polish');
fs.mkdirSync(path.join(work, 'temp'), {recursive: true});
fs.mkdirSync(path.join(work, 'screenshots'), {recursive: true});
process.env.TEMP = process.env.TMP = path.join(work, 'temp');
process.env.PW_TEST_SCREENSHOT_NO_FONTS_READY = '1';
const stage = JSON.parse(execFileSync('php', ['scripts/stage-template-catalog-polish.php'], {cwd: root, windowsHide: true, maxBuffer: 8 * 1024 * 1024}));
const base = (process.env.INVITATION_BASE_URL || stage.base).replace(/\/$/, '');
const selection = process.argv.find(arg => arg.startsWith('--ids='))?.slice(6).split(',').map(Number);
const name = process.argv.find(arg => arg.startsWith('--name='))?.slice(7) || 'catalog';
const templates = stage.templates.filter(row => !selection || selection.includes(row.id));
const thumbnails = path.join(root, 'public/assets/images/invitation-theme-packs/thumbnails');
fs.mkdirSync(thumbnails, {recursive: true});
const sizes = [[320, 568], [390, 844], [768, 1024], [1440, 900]];
const results = [];
const represented = new Set();

function metrics(closed) {
  const visible = node => {
    if (node.closest('.owl-stage,.splide__list,.swiper-wrapper')) return false;
    const rect = node.getBoundingClientRect();
    if (!rect.width || !rect.height) return false;
    for (let parent = node; parent; parent = parent.parentElement) {
      const style = getComputedStyle(parent);
      if (style.display === 'none' || style.visibility === 'hidden' || Number(style.opacity) === 0) return false;
      if (parent !== node && /auto|scroll/.test(style.overflowX) && parent.scrollWidth > parent.clientWidth + 2) return false;
    }
    return true;
  };
  const opening = [...document.querySelectorAll('[data-open-invite]')].find(visible)?.getBoundingClientRect();
  const outside = closed ? [] : [...document.querySelectorAll('h1,h2,h3,p,input,textarea,select,.invitation-gallery-controls')].filter(visible).filter(node => {
    const rect = node.getBoundingClientRect();
    return rect.left < -2 || rect.right > innerWidth + 2;
  }).slice(0, 8).map(node => ({tag: node.tagName, class: node.className, text: node.textContent.trim().slice(0, 80)}));
  const main = [...document.querySelectorAll('.dynamic-layout .dl-col,.container1,.pages1,.invite-page')].filter(visible).find(node => node.getBoundingClientRect().width > 200)?.getBoundingClientRect();
  return {width: innerWidth, height: innerHeight, scroll: document.documentElement.scrollWidth, outside,
    opening: opening ? {x: opening.x, y: opening.y, width: opening.width, height: opening.height} : null,
    centerOffset: main ? Math.round(main.left + main.width / 2 - innerWidth / 2) : null};
}

(async () => {
  const browser = await chromium.launch({executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: true,
    args: ['--mute-audio', '--disable-component-update', '--disk-cache-size=1048576', '--media-cache-size=1048576']});
  const context = await browser.newContext({viewport: {width: 390, height: 844}, reducedMotion: 'reduce'});
  context.setDefaultTimeout(7000);
  await context.route('**/*', route => route.request().resourceType() === 'media' ? route.abort() : route.continue());
  fs.writeFileSync(path.join(work, name + '-inventory.json'), JSON.stringify(stage, null, 2));
  let cursor = 0;
  try {
    await Promise.all(Array.from({length: 3}, async () => {
      const page = await context.newPage();
      while (cursor < templates.length) {
        const template = templates[cursor++];
        const row = {...template, closed: [], opened: [], errors: [], missing: []};
        const onError = error => row.errors.push(error.message);
        const onResponse = response => {if (response.status() >= 400 && response.url().includes('/assets/') && response.request().resourceType() !== 'media') row.missing.push(`${response.status()} ${response.url()}`);};
        page.on('pageerror', onError);
        page.on('response', onResponse);
        try {
          await page.setViewportSize({width: 390, height: 844});
          const response = await page.goto(`${base}/templates/preview.php?id=${template.id}`, {waitUntil: 'load', timeout: 45000});
          assert.equal(response.status(), 200, 'Preview response');
          await page.evaluate(() => Promise.race([document.fonts.ready, new Promise(resolve => setTimeout(resolve, 2000))]));
          await page.screenshot({path: path.join(thumbnails, template.slug + '.jpg'), type: 'jpeg', quality: 82, timeout: 10000});
          for (const [width, height] of sizes) {
            await page.setViewportSize({width, height});
            await page.waitForTimeout(90);
            await page.locator('[data-open-invite]').first().scrollIntoViewIfNeeded();
            row.closed.push(await page.evaluate(metrics, true));
          }
          await page.setViewportSize({width: 390, height: 844});
          await page.locator('[data-open-invite]').first().click({timeout: 7000});
          await page.evaluate(async () => {
            document.querySelectorAll('img').forEach(image => image.loading = 'eager');
            await Promise.race([Promise.all([...document.images].map(image => image.decode().catch(() => {}))), new Promise(resolve => setTimeout(resolve, 4500))]);
          });
          row.media = await page.evaluate(() => ({
            themed: [...new Set([...document.images].map(image => image.src).filter(src => src.includes('/invitation-theme-packs/')))],
            broken: [...document.images].filter(image => image.getAttribute('src') && !image.naturalWidth).map(image => image.src),
            galleries: [...document.querySelectorAll('[data-invitation-gallery]')].map(gallery => ({count: gallery.querySelectorAll('[data-gallery-slide]').length, unique: new Set([...gallery.querySelectorAll('[data-gallery-slide] img')].map(image => image.src)).size})),
          }));
          for (const [width, height] of sizes) {
            await page.setViewportSize({width, height});
            await page.waitForTimeout(100);
            await page.evaluate(() => new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(resolve))));
            row.opened.push(await page.evaluate(metrics, false));
          }
          await page.setViewportSize({width: 390, height: 844});
          const slideKey = await page.locator('[data-invitation-gallery]').first().evaluate(gallery => gallery.closest('.page1')?.dataset.sourceSlideKey).catch(() => null);
          if (slideKey) await page.locator(`[data-source-slide-target="${slideKey}"]`).first().click();
          const navigation = page.locator('[data-source-action="scrollToGalery"]:visible,[data-source-dialog*="gallery"]:visible,[data-source-dialog*="galery"]:visible').first();
          if (!slideKey && await navigation.count()) await navigation.click();
          await page.waitForTimeout(180);
          const gallery = page.locator('[data-invitation-gallery]:visible').first();
          if (await gallery.count()) {
            await gallery.scrollIntoViewIfNeeded();
            const next = gallery.locator('[data-gallery-next]');
            if (await next.count()) {
              const before = await gallery.getAttribute('data-gallery-index');
              await next.click();
              assert.notEqual(await gallery.getAttribute('data-gallery-index'), before, 'Gallery advances');
            }
            await gallery.locator('[data-position="active"] [data-gallery-open]').click();
            assert.equal(await page.locator('.invitation-lightbox[open]').count(), 1, 'Lightbox opens');
            await page.keyboard.press('Escape');
            assert.equal(await page.locator('.invitation-lightbox[open]').count(), 0, 'Escape closes lightbox');
          }
          if (!represented.has(template.pack + '-' + template.provider)) {
            represented.add(template.pack + '-' + template.provider);
            await page.screenshot({path: path.join(work, 'screenshots', template.slug + '-opened.jpg'), fullPage: true, type: 'jpeg', quality: 72});
            if (await gallery.count()) await gallery.screenshot({path: path.join(work, 'screenshots', template.slug + '-gallery.jpg'), type: 'jpeg', quality: 80});
          }
          assert.deepEqual(row.errors, [], 'JavaScript errors');
          assert.deepEqual(row.missing, [], 'Missing assets');
          assert.deepEqual(row.media.broken, [], 'Broken images');
          assert(row.media.themed.length >= 2 || row.media.galleries.length, 'Invitation uses varied themed illustrations');
          assert(row.media.themed.every(src => src.includes('/' + template.pack + '/')), 'Illustrations match theme');
          assert(row.media.galleries.every(gallery => gallery.count === 6 && gallery.unique === 6), 'Every demo gallery has six different scenes');
          for (const viewport of row.opened) {
            assert(viewport.scroll <= viewport.width + 2 && !viewport.outside.length, `Content fits ${viewport.width}px`);
            assert(viewport.centerOffset === null || Math.abs(viewport.centerOffset) <= 5, `Content centered ${viewport.width}px`);
          }
          for (const viewport of row.closed) {
            assert(viewport.scroll <= viewport.width + 2, `Closed cover fits ${viewport.width}px`);
            if (viewport.opening) assert(viewport.opening.y >= -1 && viewport.opening.y + viewport.opening.height <= viewport.height + 1, `Opening reachable ${viewport.width}x${viewport.height}`);
          }
          row.result = 'passed';
        } catch (error) {
          row.result = 'review';
          row.error = error.message;
          await page.screenshot({path: path.join(work, 'screenshots', template.slug + '-review.jpg'), type: 'jpeg', quality: 72}).catch(() => {});
          console.log(`${template.slug}: ${error.message}`);
        } finally {
          page.off('pageerror', onError);
          page.off('response', onResponse);
          results.push(row);
          fs.writeFileSync(path.join(work, name + '.json'), JSON.stringify(results, null, 2));
          if (results.length % 10 === 0) console.log(`${name}: ${results.length}/${templates.length}, review=${results.filter(row => row.result !== 'passed').length}`);
        }
      }
      await page.close();
    }));
  } finally { await browser.close(); }
  console.log(JSON.stringify({templates: results.length, passed: results.filter(row => row.result === 'passed').length, review: results.filter(row => row.result !== 'passed').map(row => ({id: row.id, slug: row.slug, error: row.error}))}));
  if (results.some(row => row.result !== 'passed')) process.exitCode = 1;
})().catch(error => {console.error(error); process.exitCode = 1;});
