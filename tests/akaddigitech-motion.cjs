const assert = require('node:assert/strict');
const {chromium} = require('../storage/app/visual-tools/node_modules/playwright');
const base = process.env.INVITATION_BASE_URL || 'http://127.0.0.1:8000';

(async () => {
  const browser = await chromium.launch({executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: true, args: ['--disk-cache-size=1048576', '--disable-gpu-shader-disk-cache']});
  try {
    for (const reducedMotion of ['no-preference', 'reduce']) {
      const page = await browser.newPage({viewport: {width: 390, height: 844}, reducedMotion});
      await page.route(base + '/__akad-motion', route => route.fulfill({contentType: 'text/html', body: `<!doctype html><html class="source-preview-open"><head><link rel="stylesheet" href="/assets/css/akaddigitech-preview.css"><style>[data-aos]{opacity:0;transform:translateY(60px)}[data-aos].aos-animate{opacity:1;transform:none}.elemen-telat{opacity:0!important}.elemen-telat.muncul-sekarang{opacity:1!important}.muncul-kiri{opacity:0;transform:translateX(-110%);transition:transform 1s linear}.akad-revealed.muncul-kiri{opacity:1;transform:none}</style></head><body data-source-builder="1"><p data-aos="fade-up">Nama pemilik</p><p id="delayed" class="elemen-telat" data-aos="fade-up">Judul undangan</p><p id="side" class="muncul-kiri">Nama pasangan</p><div style="height:1200px"></div><p id="event" data-aos="fade-up">Acara pemilik</p><script src="/assets/js/akaddigitech-preview.js"></script></body></html>`}));
      await page.goto(base + '/__akad-motion');
      await page.waitForFunction(() => getComputedStyle(document.querySelector('[data-aos]')).opacity === '1', null, {timeout: 2000});
      await page.waitForFunction(() => ['delayed', 'side'].every(id => getComputedStyle(document.getElementById(id)).opacity === '1'), null, {timeout: 2000}).catch(async error => { console.error(await page.locator('#delayed,#side').evaluateAll(nodes => nodes.map(n => ({id:n.id,cls:n.className,opacity:getComputedStyle(n).opacity,box:n.getBoundingClientRect().toJSON()})))); throw error; });
      if (reducedMotion === 'reduce') assert.equal(await page.locator('#side').evaluate(node => getComputedStyle(node).transitionDuration), '0s', 'Reduced motion must disable source CSS transitions');
      await page.locator('#event').scrollIntoViewIfNeeded();
      await page.waitForFunction(() => getComputedStyle(document.querySelector('#event')).opacity === '1', null, {timeout: 2000});
      assert.equal(await page.locator('#event').evaluate(node => getComputedStyle(node).transform), 'none');
      await page.close();
      console.log(`Motion content visible: ${reducedMotion}`);
    }
  } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
