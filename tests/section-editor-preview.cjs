const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');
const {chromium} = require('../storage/app/visual-tools/node_modules/playwright');
const out = path.resolve(__dirname, '../storage/app/section-editor');
fs.mkdirSync(path.join(out, 'temp'), {recursive:true});
process.env.TEMP = process.env.TMP = path.join(out, 'temp');
process.env.PW_TEST_SCREENSHOT_NO_FONTS_READY = '1';
const base = process.env.INVITATION_BASE_URL || 'http://127.0.0.1:8000';

(async () => {
  assert(process.env.SECTION_TEST_PASSWORD, 'Supply SECTION_TEST_PASSWORD without saving credentials in this script');
  const browser = await chromium.launch({executablePath:'C:/Program Files/Google/Chrome/Application/chrome.exe',headless:true,args:['--mute-audio']});
  try {
    const context = await browser.newContext({viewport:{width:1440,height:1000},reducedMotion:'reduce'});
    await context.route('**/*', route => route.request().resourceType()==='media' ? route.abort() : route.continue());
    const page = await context.newPage();
    const errors=[];
    page.on('pageerror',error=>errors.push(error.message));
    await page.goto(base+'/auth/login.php');
    await page.locator('[name=email]').fill(process.env.SECTION_TEST_EMAIL || 'premium@undangan.test');
    await page.locator('[name=password]').fill(process.env.SECTION_TEST_PASSWORD);
    await Promise.all([page.waitForURL('**/dashboard/index.php'), page.getByRole('button',{name:'Login',exact:true}).click()]);
    await page.goto(base+'/dashboard/weddings/edit.php?id='+(process.env.SECTION_TEST_WEDDING || '30')+'&tab=events');
    const frameElement=page.locator('.uw-preview iframe');
    await frameElement.waitFor();
    const frame=await frameElement.elementHandle().then(handle=>handle.contentFrame());
    await frame.waitForLoadState('load');
    await frame.evaluate(()=>Promise.race([document.fonts.ready,new Promise(resolve=>setTimeout(resolve,3000))]));
    assert.deepEqual(await frame.evaluate(()=>[innerWidth,innerHeight]),[390,844],'Preview must use a complete virtual phone canvas');
    const cover=await frame.evaluate(()=>{
      const opener=document.querySelector('[data-source-cover] [data-open-invite]');
      const first=document.querySelector('[data-source-cover] .elementor-widget-heading');
      return {button:opener?.getBoundingClientRect().toJSON(),first:first?.getBoundingClientRect().toJSON(),height:innerHeight};
    });
    assert(cover.button && cover.button.y>=0 && cover.button.bottom<=cover.height,'Open button must fit without scrolling');
    assert(!cover.first || cover.first.y>=-1,'First heading must not be clipped');
    const backgrounds=await frame.locator('[data-source-cover]').evaluateAll(nodes=>nodes.flatMap(node=>[node,...node.querySelectorAll('*')]).map(node=>getComputedStyle(node).backgroundImage).filter(value=>value.includes('invitation-theme-packs')));
    assert(backgrounds.length,'Cover must display the invitation illustration rather than a template mockup');
    for(const background of backgrounds){
      const url=background.match(/url\(["']?(.*?)["']?\)/)?.[1];
      if(url)assert(await frame.evaluate(url=>new Promise(resolve=>{const image=new Image();image.onload=()=>resolve(true);image.onerror=()=>resolve(false);image.src=url;}),url),'Cover illustration must load');
    }
    await page.screenshot({path:path.join(out,'preview-desktop.jpg'),type:'jpeg',quality:82});
    await frame.locator('[data-open-invite]').first().click();
    await frame.waitForFunction(()=>document.documentElement.classList.contains('source-preview-open'));
    await page.getByRole('button',{name:'Ulangi preview'}).click();
    await page.waitForTimeout(500);
    await page.setViewportSize({width:375,height:812});
    await page.getByRole('button',{name:'Preview undangan',exact:true}).click();
    assert(await page.locator('.uw-preview').isVisible(),'Mobile preview must be available');
    await page.screenshot({path:path.join(out,'preview-mobile.jpg'),type:'jpeg',quality:82});
    await page.getByRole('button',{name:'Tutup preview'}).click();
    await page.keyboard.press('Tab');
    assert(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1),'Workspace overflow');
    assert.deepEqual(errors,[]);
    console.log('Desktop/mobile: complete cover, opening, refresh and preview panel passed');
  } finally { await browser.close(); }
})().catch(error=>{console.error(error);process.exitCode=1;});
