// Local browser regression check. See docs/INDOINVITE-BATCHES.md for setup.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { execFileSync } = require('node:child_process');
const { chromium } = require('../storage/app/visual-tools/node_modules/playwright');

const root = path.resolve(__dirname, '..');
const catalog = JSON.parse(execFileSync(process.env.PHP_BINARY || 'php', ['-r', `
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap();
echo json_encode(['base_url' => base_url(), 'templates' => Illuminate\\Support\\Facades\\DB::table('wedding_templates')
    ->where('slug', 'like', 'indoinvite-%')->orderBy('sort_order')->get(['id', 'slug', 'blocks_json'])]);
`], { cwd: root, encoding: 'utf8', maxBuffer: 32 * 1024 * 1024 }));
const base = process.env.INVITATION_BASE_URL || catalog.base_url;
const output = path.join(root, 'storage/app/indoinvite-research/local');
fs.mkdirSync(output, { recursive: true });

(async () => {
  assert.ok(catalog.templates.length > 0, 'Install a prepared batch before browser validation');
  const browser = await chromium.launch({
    executablePath: process.env.CHROME_PATH || 'C:/Program Files/Google/Chrome/Application/chrome.exe',
    headless: true,
  });
  const results = [];
  try {
    for (const width of [390, 1440]) {
      const context = await browser.newContext({ viewport: { width, height: 844 } });
      for (const template of catalog.templates) {
        const page = await context.newPage();
        const errors = [];
        page.on('pageerror', error => errors.push(error.message));
        page.on('response', response => {
          if (response.url().startsWith(base) && response.status() >= 400) errors.push(`${response.status()} ${response.url()}`);
        });
        const response = await page.goto(new URL(`templates/preview.php?id=${template.id}`, base).href);
        assert.equal(response.status(), 200, template.slug);
        await page.evaluate(async () => {
          await document.fonts.ready;
          await Promise.all([...document.images].map(image => { image.loading = 'eager'; return image.decode().catch(() => {}); }));
        });
        const blocks = JSON.parse(template.blocks_json);
        assert.equal(await page.locator('.wedding-block').count(), blocks.length, template.slug);
        const cover = page.locator('.block-type-cover');
        await page.waitForFunction(expected => document.querySelector('.block-type-cover').querySelectorAll('.invite-decoration').length === expected, blocks[0].style.decorations.length);
        assert.equal(await cover.locator('[data-photo-stage]').count(), blocks[0].style.mediaItems.length ? 1 : 0, `${template.slug} has duplicate portrait stages`);
        assert.equal(await cover.locator('[data-photo-item-id]').count(), blocks[0].style.mediaItems.length, `${template.slug} has duplicate portraits`);
        const state = await page.evaluate(() => {
          const cover = document.querySelector('.block-type-cover');
          return {
            overflow: document.documentElement.scrollWidth > innerWidth,
            background: getComputedStyle(cover).backgroundImage,
            brokenImages: [...document.images].filter(image => !image.complete || !image.naturalWidth).map(image => image.src),
            sourceRequests: performance.getEntriesByType('resource').map(entry => entry.name).filter(url => /^https?:\/\/([^/]*\.)?indoinvite\.com\//i.test(url)),
            remoteForms: [...document.forms].filter(form => form.action && new URL(form.action).origin !== location.origin).map(form => form.action),
          };
        });
        assert.equal(state.overflow, false, `${template.slug} at ${width}px overflows`);
        assert.doesNotMatch(state.background, /\/previews\/|template-catalog/, `${template.slug} uses a catalog thumbnail as its background`);
        if (!blocks[0].style.backgroundImage) assert.equal(state.background, 'none', `${template.slug} must retain its solid background`);
        assert.deepEqual(state.brokenImages, [], template.slug);
        assert.deepEqual(state.sourceRequests, [], template.slug);
        assert.deepEqual(state.remoteForms, [], template.slug);
        assert.deepEqual(errors, [], template.slug);
        // Screenshots record the rendered composition; they stay in private development storage.
        if (width === 390 || template === catalog.templates[0]) {
          await cover.screenshot({ path: path.join(output, `${template.slug}-${width}.png`), animations: 'disabled' });
        }
        await page.locator('[data-open-invite]').click();
        await page.locator('main.is-preview-open').waitFor();
        await page.waitForFunction(() => {
          const audio = document.getElementById('inviteMusic');
          return audio && !audio.paused && audio.currentTime > .05;
        });
        assert.equal(await page.locator('.block-type-intro').isVisible(), true, `${template.slug} opening must reveal the content`);
        assert.deepEqual(errors, [], `${template.slug} opening has JavaScript errors`);
        results.push({ slug: template.slug, width, blocks: blocks.length, opening: true, music: true, result: 'passed' });
        console.log(`${template.slug} ${width}px passed`);
        await page.close();
      }
      await context.close();
    }
  } finally { await browser.close(); }
  fs.writeFileSync(path.join(output, 'validation.json'), JSON.stringify(results, null, 2) + '\n');
  console.log(`${results.length} template/viewport checks passed`);
})().catch(error => { console.error(error); process.exitCode = 1; });
