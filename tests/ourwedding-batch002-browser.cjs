const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');
const {execFileSync} = require('node:child_process');
const {chromium} = require('../storage/app/visual-tools/node_modules/playwright');
const root = path.resolve(__dirname, '..');
const work = path.join(root, 'storage/app/ourwedding-research/batch-002/validation');
fs.mkdirSync(work, {recursive: true});
const stage = JSON.parse(execFileSync('php', ['scripts/stage-ourwedding-batch002.php', ...(process.argv.includes('--available') ? ['--available'] : [])], {cwd: root, maxBuffer: 80 * 1024 * 1024, windowsHide: true}).toString());
const base = process.env.INVITATION_BASE_URL || 'http://127.0.0.1:8000';
const installed = process.argv.includes('--installed');
const receipt = installed ? JSON.parse(fs.readFileSync(path.join(root, 'storage/app/private/ourwedding-batch002-20261203/installed.json'))) : null;
const catalogFile = path.join(root, 'resources/catalog/ourwedding/batch-002.json');
const catalog = fs.existsSync(catalogFile) ? JSON.parse(fs.readFileSync(catalogFile)) : [];
const onlyId = process.argv.find(argument => argument.startsWith('--id='))?.slice(5);

(async () => {
  const taskTemp = path.join(work, 'temp');
  fs.mkdirSync(taskTemp, {recursive:true});
  process.env.TEMP = taskTemp;
  process.env.TMP = taskTemp;
  const browser = await chromium.launch({executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: true});
  const results = [];
  try {
    for (const width of [390, 1440]) {
      const context = await browser.newContext({viewport: {width, height: 844}, reducedMotion: 'reduce'});
      for (const entry of stage.pages) {
        if (onlyId && String(entry.id) !== onlyId) continue;
        const page = await context.newPage(), errors = [], badAssets = [], external = [];
        page.on('pageerror', error => errors.push(error.message));
        page.on('response', response => { if (response.status() >= 400 && response.url().includes('/assets/')) badAssets.push(response.url()); });
        await page.route('**/*', async route => {
          const url = route.request().url();
          if (url === `${base}/ourwedding-batch002-stage/${entry.id}`) return route.fulfill({contentType: 'text/html', body: entry.html.split(stage.base).join(base)});
          if (/^https?:/.test(url) && new URL(url).origin !== new URL(base).origin) { external.push(url); return route.abort(); }
          return route.continue();
        });
        try {
          const nativeIndex = receipt?.slugs.indexOf('ourwedding-' + entry.id);
          const url = installed ? `${base}/templates/preview.php?id=${receipt.ids[nativeIndex]}` : `${base}/ourwedding-batch002-stage/${entry.id}`;
          const response = await page.goto(url, {waitUntil: 'load', timeout: 45000});
          assert.equal(response.status(), 200);
          await page.evaluate(() => document.fonts.ready);
          const open = page.locator('[data-open-invite]').first();
          await open.waitFor({state: 'visible'});
          if (width === 390 && !installed) {
            const design = catalog.find(design => design.source_id === entry.id);
            const target = design?.preview_image || `assets/images/ourwedding/batch-002/${entry.id}.jpg`;
            fs.mkdirSync(path.dirname(path.join(root, 'public', target)), {recursive:true});
            await page.screenshot({path: path.join(root, 'public', target), ...(target.endsWith('.jpg') ? {type:'jpeg', quality:85} : {})});
          }
          await open.click();
          await page.waitForFunction(() => document.documentElement.classList.contains('source-preview-open'));
          if (entry.music) {
            await page.waitForFunction(() => document.querySelector('audio')?.currentTime > 0.1, null, {timeout:15000});
            const music = page.locator('[data-source-action="playMusic"]:visible').first();
            if (await music.count()) {
              await music.click();
              assert(await page.locator('audio').first().evaluate(audio => audio.paused));
              await music.click();
              await page.waitForFunction(() => !document.querySelector('audio').paused);
            }
          }
          await page.evaluate(async () => {
            const height = Math.min(document.documentElement.scrollHeight, 30000);
            for (let y = 0; y <= height; y += 650) { window.scrollTo(0, y); await new Promise(resolve => setTimeout(resolve, 15)); }
          });
          await page.waitForTimeout(200);
          const metrics = await page.evaluate(async () => {
            document.querySelectorAll('img').forEach(image => image.loading = 'eager');
            await Promise.all([...document.images].filter(image => image.getAttribute('src')).map(image => image.decode().catch(() => {})));
            return {width: document.documentElement.clientWidth, scrollWidth: document.documentElement.scrollWidth, text: document.querySelector('[data-source-content]')?.innerText.trim().length || 0, texts: [...document.querySelector('[data-source-content]').querySelectorAll('h1,h2,h3,h4,h5,h6,p')].map(node => node.textContent.trim()).filter(Boolean), broken: [...document.images].filter(image => image.getAttribute('src') && image.naturalWidth === 0).map(image => image.src)};
          });
          assert.ok(metrics.text > 100, 'Invitation content missing');
          assert.ok(metrics.scrollWidth <= metrics.width + 2, `Horizontal overflow: ${metrics.scrollWidth}/${metrics.width}`);
          assert.deepEqual(metrics.broken, [], 'Broken images');
          assert.deepEqual(errors, [], 'JavaScript errors');
          assert.deepEqual(badAssets, [], 'Unavailable local assets');
          assert.deepEqual(external, [], 'External resource requests');
          if (entry.text.length) assert.deepEqual(metrics.texts, entry.text, 'Source text changed');
          const gift = page.locator('[data-ow-gift-open]').first();
          if (await gift.count()) {
            await gift.click();
            assert(await page.locator('[data-ow-classic-gift]').evaluate(dialog => dialog.open));
            await page.locator('[data-ow-gift-close]').click();
          }
          results.push({id: entry.id, name: entry.name, width, status: 'passed', ...metrics});
          console.log(`${width} ${entry.name}: passed`);
        } catch (error) {
          results.push({id: entry.id, name: entry.name, width, status: 'failed', error: error.message, errors, badAssets, external});
          await page.screenshot({path: path.join(work, `${entry.id}-${width}-failure.png`)}).catch(() => {});
          console.error(`${width} ${entry.name}: ${error.message}`);
          process.exitCode = 1;
        } finally { await page.close(); }
      }
      await context.close();
    }
  } finally {
    fs.writeFileSync(path.join(work, installed ? 'native-results.json' : 'browser-results.json'), JSON.stringify(results, null, 2));
    await browser.close();
  }
})().catch(error => { console.error(error); process.exitCode = 1; });
