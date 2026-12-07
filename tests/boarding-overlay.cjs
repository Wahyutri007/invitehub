const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');
const {execFileSync} = require('node:child_process');
const {chromium} = require('../storage/app/visual-tools/node_modules/playwright');
const root = path.resolve(__dirname, '..');
const work = path.join(root, 'storage/app/template-polish');
fs.mkdirSync(path.join(work, 'temp'), {recursive: true});
process.env.TEMP = process.env.TMP = path.join(work, 'temp');
const stage = JSON.parse(execFileSync('php', ['scripts/stage-template-catalog-polish.php'], {cwd: root, windowsHide: true}));
const template = stage.templates.find(row => row.slug === 'ourwedding-1948227394');
assert(template);
(async () => {
  const browser = await chromium.launch({executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: true, args: ['--mute-audio', '--disable-component-update', '--disk-cache-size=1048576']});
  try {
    const page = await browser.newPage({viewport: {width: 320, height: 568}, reducedMotion: 'reduce'});
    const errors = [];
    page.on('pageerror', error => errors.push(error.message));
    await page.goto(stage.base.replace(/\/$/, '') + '/templates/preview.php?id=' + template.id, {waitUntil: 'load'});
    await page.locator('[data-open-invite]').click();
    for (const suffix of ['46', '47', '48', '49', '4a']) {
      const control = page.locator(`[data-block-id="text-muj93xg8-${suffix}"]`);
      assert.equal(await control.getAttribute('role'), 'button', 'Guest information must be a keyboard-accessible action');
      await control.scrollIntoViewIfNeeded();
      await control.focus();
      await page.keyboard.press('Enter');
      const dialog = page.locator('#ov-tiket-pulau-info');
      assert(await dialog.evaluate(node => node.open), 'Guest information opens');
      for (const text of ['Sebelum Berangkat', 'Linen & Warna Pantai', 'Bawa Serta']) assert((await dialog.textContent()).includes(text));
      assert(await dialog.locator('[data-source-detail-close]').isVisible());
      assert(await dialog.evaluate(node => node.getBoundingClientRect().right <= innerWidth && node.scrollWidth <= node.clientWidth + 1));
      await page.keyboard.press('Escape');
      assert(!(await dialog.evaluate(node => node.open)), 'Escape closes guest information');
      assert(await control.evaluate(node => node === document.activeElement), 'Focus returns to the trigger');
    }
    assert.deepEqual(errors, []);
    console.log('Boarding Pass: five guest info actions work with keyboard, Escape, focus restoration and 320px layout.');
  } finally { await browser.close(); }
})().catch(error => {console.error(error); process.exitCode = 1;});
