// Run against the local seeded app: node tests/regional-browser.cjs
const { chromium } = require('../storage/app/visual-tools/node_modules/playwright');
const assert = require('node:assert/strict');
(async () => {
  const browser = await chromium.launch({ executablePath: process.env.CHROME_PATH || 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: true });
  const results = [];
  try {
    for (const width of [390, 1440]) {
      const context = await browser.newContext({ viewport: { width, height: 960 } });
      const page = await context.newPage();
      const errors = []; page.on('pageerror', error => errors.push(error.message));
      for (const [id, scene] of [[process.env.SUMBAR_TEMPLATE_ID || 562, 'sumatera-barat'], [process.env.SUMSEL_TEMPLATE_ID || 566, 'sumatera-selatan']]) {
        await page.goto(`http://127.0.0.1:8000/templates/preview.php?id=${id}`, { waitUntil: 'networkidle' });
        await page.waitForTimeout(1900);
        const cover = page.locator('.block-type-cover');
        assert.equal(await cover.getAttribute('data-regional-scene'), scene);
        assert.equal(await cover.locator('.invite-decoration').count(), 5);
        const landmark = cover.locator('[data-decoration-id="regional-landmark"] img');
        assert.ok(await landmark.evaluate(image => image.complete && image.naturalWidth > 0));
        assert.ok((await landmark.boundingBox()).width >= Math.min(width * .8, 800));
        assert.equal(await page.evaluate(() => document.documentElement.scrollWidth > innerWidth), false);
        assert.notEqual(await cover.locator('[data-decoration-id="regional-clouds"] img').evaluate(image => getComputedStyle(image).animationName), 'none');
        await page.screenshot({ path: `storage/app/${scene}-${width}.png` });
        const section = page.locator('.regional-scene:not(.block-type-cover)').first();
        await section.scrollIntoViewIfNeeded();
        await page.waitForTimeout(300);
        assert.match(await section.getAttribute('class'), /regional-revealed/);
        assert.equal(await section.getAttribute('data-regional-transition'), scene === 'sumatera-selatan' ? 'water' : 'mist');
        await page.emulateMedia({ reducedMotion: 'reduce' });
        assert.equal(await cover.locator('[data-decoration-id="regional-clouds"] img').evaluate(image => getComputedStyle(image).animationName), 'none');
        await page.emulateMedia({ reducedMotion: 'no-preference' });
        results.push({ width, scene, layers: 5, overflow: false, reducedMotion: 'passed' });
      }
      assert.deepEqual(errors, []);
      await context.close();
    }
    console.log(JSON.stringify(results, null, 2));
  } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
