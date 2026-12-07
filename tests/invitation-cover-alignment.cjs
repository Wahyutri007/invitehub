const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const {execFileSync} = require('node:child_process');
const {chromium} = require('../storage/app/visual-tools/node_modules/playwright');

const base = process.env.INVITATION_BASE_URL || 'http://127.0.0.1:8000';
const audit = process.argv.includes('--audit');
const frames = process.argv.includes('--frames');
const ids = process.argv.find(arg => arg.startsWith('--ids='))?.slice(6).split(',').map(Number);
const sizes = process.argv.includes('--six-sizes')
  ? [[320,568],[375,812],[430,932],[768,1024],[1366,768],[1920,1080]]
  : [[320,568],[1366,768]];
const templates = JSON.parse(execFileSync('php', ['-r',
  "require 'vendor/autoload.php';$app=require 'bootstrap/app.php';$app->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap();echo Illuminate\\Support\\Facades\\DB::table('wedding_templates')->where('status','active')->where('slug','like','indoinvite-%')->select('id','slug')->get()->toJson();"
], {encoding:'utf8', windowsHide:true})).filter(row => !ids || ids.includes(row.id));
const output = path.resolve('storage/app/cover-alignment');
fs.mkdirSync(output, {recursive:true});

(async () => {
  assert(templates.length, 'No active templates selected');
  const browser = await chromium.launch({
    executablePath: process.env.CHROME_PATH || 'C:/Program Files/Google/Chrome/Application/chrome.exe',
    headless:true, args:['--mute-audio','--disk-cache-size=1048576','--media-cache-size=1048576']
  });
  const page = await browser.newPage({reducedMotion:'reduce'});
  if (frames) {
    assert(ids, 'Frame mode requires explicit template IDs');
    await page.route('**/__cover-alignment/*', route => {
      const row=templates.find(template=>String(template.id)===route.request().url().split('/').pop());
      route.fulfill({contentType:'text/html',body:fs.readFileSync(path.join(output,`frame-${row.slug.slice(11)}.html`),'utf8')});
    });
  }
  if (!ids) {
    const network = await page.context().newCDPSession(page);
    await network.send('Network.enable');
    await network.send('Network.setBlockedURLs', {urls:['*.png','*.jpg','*.jpeg','*.webp','*.mp3','*.mp4']});
  }
  const results = [];
  try {
    for (const template of templates) {
      for (const [width,height] of sizes) {
        await page.setViewportSize({width,height});
        if (ids || width === sizes[0][0]) {
          const url=frames ? `${base}/__cover-alignment/${template.id}` : `${base}/templates/preview.php?id=${template.id}`;
          const response = await page.goto(url, {waitUntil:'domcontentloaded',timeout:20000});
          assert.equal(response.status(), 200, template.slug);
          await page.evaluate(() => Promise.race([document.fonts.ready,new Promise(resolve => setTimeout(resolve,1500))]));
        } else {
          await page.evaluate(() => new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(resolve))));
        }
        const result = await page.evaluate(() => {
          const cover = document.querySelector('[data-source-cover]');
          const frame = cover?.getBoundingClientRect();
          const visible = node => {
            const box = node.getBoundingClientRect();
            const style = getComputedStyle(node);
            return box.width > 0 && box.height > 0 && style.display !== 'none' && style.visibility !== 'hidden';
          };
          const fields = [...cover.querySelectorAll('[data-inline-field="title"],[data-inline-field="subtitle"],#kpd,[data-open-invite]')]
            .filter(visible).map(node => {
              const box = node.getBoundingClientRect();
              let center = frame.x+frame.width/2;
              let reference = 'cover';
              for (let parent=node.parentElement; parent && parent!==cover; parent=parent.parentElement) {
                const group=parent.parentElement;
                const groupStyle=group && getComputedStyle(group);
                const panel=parent.getBoundingClientRect();
                if (groupStyle?.display==='flex' && groupStyle.flexDirection==='row' && panel.width<group.getBoundingClientRect().width*.95) {
                  const style=getComputedStyle(parent);
                  const scale=panel.width/parseFloat(style.width);
                  center=panel.x+panel.width/2+(parseFloat(style.paddingLeft)-parseFloat(style.paddingRight))*scale/2;
                  reference='column';
                  break;
                }
              }
              return {field:node.dataset.inlineField || (node.matches('[data-open-invite]') ? 'button' : 'guest'),
                align:getComputedStyle(node).textAlign, reference, offset:Math.round((box.x+box.width/2-center)*100)/100,
                width:box.width, bottom:box.bottom, text:node.textContent.trim().slice(0,80),
                parents:[node.parentElement,node.parentElement?.parentElement].filter(Boolean).map(parent=>({class:parent.className,style:parent.getAttribute('style'),width:parent.getBoundingClientRect().width}))};
            });
          return {canvasOffset:Math.round(frame.x+frame.width/2-innerWidth/2), overflow:document.documentElement.scrollWidth-innerWidth, fields};
        });
        const failures = [];
        if (Math.abs(result.canvasOffset)>2) failures.push('canvas');
        if (result.overflow>2) failures.push('overflow');
        for (const field of result.fields) {
          if (field.align !== 'center' || Math.abs(field.offset)>3) failures.push(`${field.field}:${field.align}:${field.offset}`);
        }
        results.push({...template,width,height,...result,failures});
        if (results.length % 20 === 0) {
          fs.writeFileSync(path.join(output,'progress.json'), JSON.stringify(results,null,2));
          console.log(JSON.stringify({checked:results.length,total:templates.length*sizes.length,last:template.slug,failed:results.filter(row=>row.failures.length).length}));
        }
        if (ids) {
          await page.screenshot({path:path.join(output,`${frames?'frame':audit?'before':'after'}-${template.id}-${width}.png`)});
          if (frames) continue;
          await page.evaluate(() => {
            document.querySelector('[data-source-cover]').style.setProperty('text-align','right','important');
            document.querySelector('[data-source-cover] [data-inline-field="title"]').style.setProperty('text-align','left','important');
          });
          assert.equal(await page.locator('[data-source-cover] [data-inline-field="title"]').first().evaluate(node=>getComputedStyle(node).textAlign),'left','Explicit editor title alignment must remain editable');
          await page.locator('[data-open-invite]').first().click();
          await page.waitForFunction(() => document.documentElement.classList.contains('source-preview-open'));
          assert(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth+2), 'Opened invitation overflows');
        }
      }
    }
  } finally {
    await browser.close();
    fs.writeFileSync(path.join(output,`${frames?'frames':audit?'before':'after'}${ids?'-selected':''}.json`), JSON.stringify(results,null,2));
  }
  const failed = results.filter(row => row.failures.length);
  console.log(JSON.stringify({templates:templates.length,viewports:results.length,failed:failed.length,
    affected:[...new Set(failed.map(row => row.id))].length,examples:failed.slice(0,12).map(({id,width,failures})=>({id,width,failures}))}));
  if (!audit) assert.equal(failed.length, 0, 'Cover alignment failures; inspect storage/app/cover-alignment/after*.json');
})().catch(error => { console.error(error); process.exitCode=1; });
