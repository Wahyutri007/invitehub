const assert = require('node:assert/strict');
const test = require('node:test');
const { chromium } = require('../storage/app/visual-tools/node_modules/playwright');
const { inspect } = require('../scripts/capture-indoinvite.cjs');

test('legacy cover portraits are captured without importing their source photograph', async () => {
  const browser = await chromium.launch({
    executablePath: process.env.CHROME_PATH || 'C:/Program Files/Google/Chrome/Application/chrome.exe',
    headless: true,
  });
  try {
    const page = await browser.newPage({ viewport: { width: 390, height: 844 } });
    await page.route('**/*', route => route.abort());
    await page.setContent(`<main class="cover-section" style="width:390px;height:844px">
      <h1>Contoh Undangan</h1><p>Foto contoh</p>
      <div class="sampul_legacy" style="width:250px;height:250px;border-radius:200px;background-image:url('https://cdn.indoinvite.com/nikah/upload/example.jpeg')"></div>
      <button id="btn_open">Buka Sampul</button>
    </main>`);
    const captured = await inspect(page);
    assert.deepEqual(captured.sections.cover.photo, { width: 250, height: 250, radius: '200px' });
    assert.equal(captured.sections.cover.photo_background, false);
    assert.equal(captured.sections.cover.layers.length, 0);
    assert.equal(JSON.stringify(captured).includes('example.jpeg'), false);

    await page.locator('.sampul_legacy').evaluate(node => { node.className = 'portrait-custom'; });
    assert.deepEqual((await inspect(page)).sections.cover.photo, captured.sections.cover.photo,
      'source themes use different class names for the same portrait layout');

    await page.locator('.portrait-custom').evaluate(node => {
      node.style.backgroundImage = "url('https://cdn.indoinvite.com/nikah/upload/media/ornament.png')";
    });
    assert.equal((await inspect(page)).sections.cover.photo, null, 'decorative artwork is not a portrait');

    await page.locator('.portrait-custom').evaluate(node => {
      node.style.backgroundImage = "url('https://cdn.indoinvite.com/nikah/upload/example.jpeg')";
      node.style.width = '390px';
      node.style.height = '844px';
    });
    const fullPhoto = (await inspect(page)).sections.cover;
    assert.equal(fullPhoto.photo, null, 'full canvas photos must not create a second portrait');
    assert.equal(fullPhoto.photo_background, true);
  } finally {
    await browser.close();
  }
});
