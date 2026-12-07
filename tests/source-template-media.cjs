const assert = require('node:assert/strict');
const {execFileSync} = require('node:child_process');
const {chromium} = require('../storage/app/visual-tools/node_modules/playwright');
const base = process.env.INVITATION_BASE_URL || 'http://127.0.0.1:8017';

(async () => {
  const rendered = JSON.parse(execFileSync('php', ['scripts/render-source-stage.php', '503'], {encoding:'utf8', maxBuffer:3000000}));
  const browser = await chromium.launch({executablePath:process.env.CHROME_PATH || 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless:true, args:['--mute-audio']});
  try {
    for (const width of [390,1440]) {
      const page = await browser.newPage({viewport:{width,height:844}, reducedMotion:'no-preference'});
      const remote = [], errors = [];
      page.on('request', request => { if (!request.url().startsWith(base) && !request.url().startsWith('data:')) remote.push(request.url()); });
      page.on('pageerror', error => errors.push(error.message));
      await page.route(`${base}/__media-check`, route => route.fulfill({contentType:'text/html', body:rendered.html.split(rendered.base).join(base)}));
      await page.goto(`${base}/__media-check`);
      await page.locator('[data-open-invite]').click();
      await page.waitForFunction(() => document.documentElement.classList.contains('source-preview-open'));
      const carousel = page.locator('.header-section .splide:not(.splide-menu)').first();
      assert.equal(await carousel.evaluate(n => getComputedStyle(n).visibility), 'visible', 'Source hero photograph carousel must be visible.');
      const slide = carousel.locator('.splide__slide').first();
      const photoWidth = await slide.evaluate(n => n.getBoundingClientRect().width);
      assert(photoWidth > 300 && photoWidth <= Math.min(width,480), 'Hero pictures must fill the source canvas.');
      assert.equal(await slide.evaluate(n => getComputedStyle(n).opacity), '1');
      assert.match(await slide.evaluate(n => getComputedStyle(n).backgroundImage), /\/assets\/templates\/indoinvite\//);
      await page.waitForFunction(() => document.querySelector('.header-section .splide')?.querySelectorAll('.splide__slide')[1]?.classList.contains('source-photo-slide-active'), null, {timeout:8000});
      assert.equal(await carousel.locator('.source-photo-slide-active').count(), 1);
      assert.equal(await carousel.locator('.splide__slide').nth(1).evaluate(n => n.classList.contains('source-photo-slide-active')), true, 'Hero pictures must advance after opening.');
      const background = page.locator('.lazy-background[data-bg]').first();
      assert.match(await background.evaluate(n => getComputedStyle(n).backgroundImage), /\/assets\/templates\/indoinvite\//);
      await background.scrollIntoViewIfNeeded();
      await background.click();
      assert.equal(await page.locator('.source-gallery-dialog[open]').count(),1, 'Background gallery photos must open the local lightbox.');
      assert.match(await page.locator('.source-gallery-dialog img').getAttribute('src'), /\/assets\/templates\/indoinvite\//);
      assert.deepEqual(remote, []);
      assert.deepEqual(errors, []);
      console.log(`${width}px: hero photo carousel, localized gallery and lightbox passed`);
      await page.close();
    }
  } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
