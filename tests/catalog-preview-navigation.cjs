// The owner replaced the simulator workflow with a full-page preview in a new tab.
const assert = require('node:assert/strict');
const {chromium} = require('../storage/app/visual-tools/node_modules/playwright');
const base = process.env.INVITATION_BASE_URL || 'http://127.0.0.1:8017';

(async()=>{
  const browser=await chromium.launch({executablePath:process.env.CHROME_PATH || 'C:/Program Files/Google/Chrome/Application/chrome.exe',headless:true,args:['--mute-audio']});
  try {
    let previewUrl;
    for (const width of [390,1440]) {
      const context=await browser.newContext({viewport:{width,height:844},reducedMotion:'reduce'});
      try {
        const page=await context.newPage();
        await page.goto(base);
        const trigger=page.locator('[data-catalog-preview-open]').first();
        const [preview]=await Promise.all([context.waitForEvent('page'),trigger.click()]);
        await preview.waitForLoadState('domcontentloaded');
        await preview.locator('[data-open-invite]').waitFor({state:'visible'});
        previewUrl=preview.url();
        assert.equal(await preview.evaluate(()=>innerWidth),width,'Preview must use the browser viewport rather than a phone shell.');
        assert.equal(await page.locator('[data-catalog-preview-modal]').isVisible(),false);
        assert.equal(await preview.locator('audio').evaluate(n=>n.paused),true);
        await preview.locator('[data-open-invite]').focus();
        await preview.keyboard.press('Enter');
        await preview.waitForFunction(()=>document.documentElement.classList.contains('source-preview-open'));
        await preview.waitForFunction(()=>!document.querySelector('audio').paused);
        await preview.getByRole('button',{name:'Jeda musik',exact:true}).click();
        assert.equal(await preview.locator('audio').evaluate(n=>n.paused),true);
        await preview.close();
        assert.equal(await trigger.isVisible(),true);
        console.log(`${width}px: catalog opens full-page preview; keyboard opening and music pause work`);
      } finally { await context.close(); }
    }
    const failure=await browser.newPage({reducedMotion:'reduce'});
    try {
      await failure.route('**/*',route=>route.request().resourceType()==='media' ? route.abort() : route.continue());
      await failure.goto(previewUrl);
      await failure.locator('[data-open-invite]').click();
      await failure.waitForFunction(()=>document.documentElement.classList.contains('source-preview-open'));
      await failure.locator('.source-preview-notice').waitFor({state:'visible'});
      assert.match(await failure.locator('.source-preview-notice').textContent(),/Musik belum/);
      assert.equal(await failure.locator('[data-source-content]').evaluate(n=>n.inert),false);
      console.log('Audio failure keeps the invitation content usable');
    } finally { await failure.close(); }
  } finally { await browser.close(); }
})().catch(error=>{console.error(error);process.exitCode=1;});
