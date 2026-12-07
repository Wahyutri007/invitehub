const assert = require('node:assert/strict');
const {test} = require('node:test');
const {execFileSync} = require('node:child_process');
const {chromium} = require('../storage/app/visual-tools/node_modules/playwright');

const base = process.env.INVITATION_BASE_URL || 'http://127.0.0.1:8017';
const rows = JSON.parse(execFileSync('php', ['-r', "require 'vendor/autoload.php';$app=require 'bootstrap/app.php';$app->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap();echo Illuminate\\Support\\Facades\\DB::table('wedding_templates')->where('status','active')->pluck('id','slug')->toJson();"], {encoding:'utf8'}));

async function preview(source, check, motion='reduce') {
  const browser = await chromium.launch({executablePath:process.env.CHROME_PATH || 'C:/Program Files/Google/Chrome/Application/chrome.exe',headless:true,args:['--mute-audio']});
  try {
    const page = await browser.newPage({viewport:{width:390,height:844},reducedMotion:motion});
    await page.goto(`${base}/templates/preview.php?id=${rows[`indoinvite-${source}`]}`);
    await page.locator('[data-open-invite]').click();
    await page.waitForFunction(() => document.documentElement.classList.contains('source-preview-open'));
    await check(page);
  } finally {
    await browser.close();
  }
}

test('source countdown renders all four units locally', async () => {
  await preview(161, async page => {
    assert.equal(await page.locator('.simply-countdown').first().locator('.simply-amount').count(),4);
    assert.match(await page.locator('.source-calendar').getAttribute('href'),/^https:\/\/calendar\.google\.com\/calendar\//);
  });
});

test('normal-motion sections reveal as the invitation is scrolled', async () => {
  await preview(161, async page => {
    const name=page.getByRole('heading',{name:'Tobias Justin',exact:true});
    await name.scrollIntoViewIfNeeded();
    await page.waitForFunction(() => {
      const heading=[...document.querySelectorAll('h1,h2,h3')].find(n=>n.textContent.trim()==='Tobias Justin');
      return heading && Number(getComputedStyle(heading).opacity)>.99 && heading.getBoundingClientRect().left>=0;
    });
    const gallery=page.locator('.galery_cli img').first();
    await gallery.scrollIntoViewIfNeeded();
    await gallery.click();
    assert.equal(await page.locator('.source-gallery-dialog[open]').count(),1);
    await page.keyboard.press('Escape');
  }, 'no-preference');
});

test('preview music can be paused, resumed and stops when the page is hidden', async () => {
  await preview(161, async page => {
    await page.waitForFunction(() => !document.querySelector('audio').paused);
    const toggle = page.getByRole('button',{name:'Jeda musik',exact:true});
    assert.equal(await toggle.count(),1,'Every musical preview needs an accessible pause control.');
    await toggle.click();
    assert.equal(await page.locator('audio').evaluate(n=>n.paused),true);
    await page.getByRole('button',{name:'Putar musik',exact:true}).click();
    await page.waitForFunction(() => !document.querySelector('audio').paused);
    await page.evaluate(() => window.dispatchEvent(new Event('pagehide')));
    assert.equal(await page.locator('audio').evaluate(n=>n.paused),true);
  });
});

for (const source of [520,521]) {
  test(`slide ${source} opens its source schedule popup`, async () => {
    await preview(source, async page => {
      const position = await page.locator('#btn-popup-susunan-acara').evaluate(button => [...document.querySelectorAll('[data-source-content] > .page1')].indexOf(button.closest('.page1')));
      assert(position>=0);
      for(let i=0;i<position;i++)await page.keyboard.press('ArrowDown');
      await page.locator('#btn-popup-susunan-acara').click();
      assert.equal(await page.locator('.source-detail-dialog[open]').count(),1,'Source slide details must remain accessible after extraction.');
      assert.match(await page.locator('.source-detail-dialog[open]').innerText(),/Persiapan dan Kedatangan Tamu/);
      await page.keyboard.press('Escape');
      assert.equal(await page.locator('.source-detail-dialog[open]').count(),0);
    });
  });
}
