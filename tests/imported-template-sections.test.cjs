const assert = require('node:assert/strict');
const test = require('node:test');
const { chromium } = require('../storage/app/visual-tools/node_modules/playwright');
const { inspect } = require('../scripts/capture-indoinvite.cjs');

test('capture follows semantic content, includes the inner hero and retains portrait frames', async () => {
 const browser=await chromium.launch({executablePath:process.env.CHROME_PATH||'C:/Program Files/Google/Chrome/Application/chrome.exe',headless:true});
 try {
  const page=await browser.newPage({viewport:{width:390,height:844}});
  await page.route('**/*',r=>r.abort());
  await page.setContent(`<style>body{margin:0}section{width:390px;min-height:400px}.photo{width:180px;height:180px;background-image:url('https://cdn.indoinvite.com/nikah/upload/sample.jpeg')}.frame{width:210px;height:210px}</style>
  <section class="cover-section"><h3>Happy Wedding</h3><div class="photo"></div><img class="c-sampul-frame frame" src="https://indoinvite.com/nikah/template/a/frame.png"><h1 class="panggilan_mempelai_cli">Names</h1><button id="btn_open">Buka Sampul</button></section>
  <section class="header-section box-1"><h1 class="nama_acara_cli">The Wedding</h1><p>Welcome</p></section>
  <section class="couple-section box-2"><div class="data_pria_cli"><h1>Groom</h1></div><div class="data_wanita_cli"><h1>Bride</h1></div></section>
  <section class="acara-section box-3"><h1 class="c-acara-nm">Save The Date</h1><div class="data_acara_cli"><h2>Resepsi</h2></div></section>
  <section class="venue-section box-5"><h1 class="titip_hadiah_cli">Titip Hadiah</h1></section>
  <section class="rsvp-section box-6"><div id="c-kehadiran-id"><h2>Kehadiran</h2></div></section>
  <section class="thank-section box-akhir"><h1>Terimakasih</h1></section>`);
  const result=await inspect(page);
  assert.equal(result.sections.events.source_selector,'.acara-section');
  assert.equal(result.sections.gifts.source_selector,'.venue-section');
  assert.equal(result.sections.footer.source_selector,'.thank-section');
  assert.ok(result.sections.intro, 'hero after opening must be captured independently');
  assert.ok(result.sections.cover.portrait_frame?.source_url.endsWith('/frame.png'), 'original portrait frame must survive');
  assert.deepEqual(result.section_order,['cover','intro','couple','events','gifts','rsvp','footer']);
 } finally {await browser.close();}
});
