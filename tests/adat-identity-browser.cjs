const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const {chromium} = require('../storage/app/visual-tools/node_modules/playwright');
const root = path.resolve(__dirname, '..');
const out = path.join(root, 'storage/app/private/adat-art-direction-20261207/browser');
const base = process.env.INVITATION_BASE_URL || 'http://127.0.0.1:8017';
const targets = JSON.parse(fs.readFileSync(path.join(root, 'storage/app/adat-fidelity/targets.json')));
const identities = JSON.parse(fs.readFileSync(path.join(root, 'public/assets/images/adat/scenic-v4/manifest.json')));
const catalogOnly = process.argv.includes('--catalog-only');
const selected = catalogOnly ? [] : process.argv.includes('--first') ? targets.filter(t => [1,3,12,17,29,37].includes(Number(t.slug.slice(5)))) : targets;
process.env.TEMP = process.env.TMP = path.join(root, 'storage/app/visual-tools/tmp');
fs.mkdirSync(out, {recursive: true});

(async () => {
  const browser = await chromium.launch({executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: true, args: ['--mute-audio']});
  const report = {previews: [], searches: []};
  try {
    for (const target of selected) {
      const identity = identities.find(row => row.id === target.region);
      assert.ok(identity);
      const page = await browser.newPage({viewport: {width: 390, height: 844}, reducedMotion: 'reduce'});
      const errors = [];
      page.on('pageerror', error => errors.push(error.message));
      try {
        const response = await page.goto(base+'/templates/preview.php?id='+target.id, {waitUntil: 'load'});
        assert.equal(response.status(), 200);
        await page.evaluate(() => document.fonts.ready);
        const cover = await page.evaluate(() => {
          const title = document.querySelector('.adat-cover-title').getBoundingClientRect();
          const photo = document.querySelector('.adat-cover-photo').getBoundingClientRect();
          const stage = document.querySelector('.adat-cover-stage').getBoundingClientRect();
          return {titleBottom:title.bottom,photoTop:photo.top,photoCenter:photo.x+photo.width/2,stageCenter:stage.x+stage.width/2};
        });
        assert.ok(cover.titleBottom < cover.photoTop, 'Title must remain clear of the portrait');
        assert.ok(Math.abs(cover.photoCenter-cover.stageCenter)<1, 'Portrait must be centered');
        await page.screenshot({path:path.join(out,target.slug+'-cover.png')});
        await page.getByRole('button', {name: 'Buka Undangan', exact: true}).click();
        await page.waitForFunction(() => document.documentElement.classList.contains('source-preview-open'));
        await page.locator('.adat-ornamental-frame').evaluate(node => node.decode());
        const metrics = await page.evaluate(() => {
          const art=document.querySelector('.adat-ornamental-frame'),box=art.getBoundingClientRect();
          const canvas=document.createElement('canvas');canvas.width=art.naturalWidth;canvas.height=art.naturalHeight;
          const context=canvas.getContext('2d');context.drawImage(art,0,0);
          const alpha=(x,y)=>context.getImageData(Math.floor(x*canvas.width),Math.floor(y*canvas.height),1,1).data[3];
          return {overflow:document.documentElement.scrollWidth>innerWidth+1,art:art.getAttribute('src'),width:box.width,
            centerAlpha:alpha(.5,.5),titleAlpha:alpha(.5,.05),pointerEvents:getComputedStyle(art).pointerEvents,
            rejectedArtwork:[...document.images].some(n=>/\/adat\/(ornaments|watercolor-v2)\//.test(n.src))};
        });
        assert.equal(metrics.art, '/assets/images/adat/scenic-v4/'+target.region+'.png');
        assert.ok(metrics.width>300 && metrics.width<=390);
        assert.equal(metrics.overflow,false);
        assert.ok(metrics.centerAlpha<10,'Portrait opening must be transparent');
        assert.ok(metrics.titleAlpha<10,'Name area must be transparent');
        assert.equal(metrics.pointerEvents,'none');
        assert.equal(metrics.rejectedArtwork,false);
        assert.deepEqual(errors,[]);
        await page.locator('.adat-opening').screenshot({path:path.join(out,target.slug+'-opening.png')});
        report.previews.push({slug:target.slug,region:target.region,tradition:identity.tradition,sha256:identity.sha256,...cover,...metrics});
        console.log(target.slug+': '+identity.tradition+' scenery passed');
      } finally {await page.close();}
    }
    assert.equal(new Set(report.previews.map(row=>row.sha256)).size,selected.length);
    for (const width of [390, 1440]) {
      const page = await browser.newPage({viewport: {width, height: 1000}, reducedMotion: 'reduce'});
      try {
        for (const [query, tradition] of [['Adat Padang','Minangkabau'],['Gorga merah','Batak Toba'],['Kanekes','Baduy'],['Jogja','Jawa Yogyakarta'],['Mega mendung','Cirebon'],['Karawo','Gorontalo'],['Ikat Sumba','Sumba'],['batak sumatra utara','Batak Toba'],['Padang songket','Minangkabau'],["pa'ssura",'Toraja'],['Bali','Bali'],['Baduy Banten','Baduy'],['Tanean Lanjhang','Madura'],['Lamin Benuaq','Dayak Benuaq'],['Souraja','Kaili'],['Kambik','Moi']]) {
          await page.goto(base+'/design?category=adat', {waitUntil:'load'});
          const search=page.getByRole('searchbox',{name:'Cari desain',exact:true});
          await search.fill(query);
          await Promise.all([page.waitForURL(url=>url.searchParams.get('q')===query),search.press('Enter')]);
          const card=page.locator('.dc-card:has(.dc-adat-style)').filter({hasText:tradition}).first();
          await card.waitFor();
          assert.ok(await card.locator('.dc-adat-style').innerText());
          assert.ok(await card.locator('.dc-adat-ornaments').innerText());
          const summary=card.locator('.dc-adat-details summary');
          await summary.focus();await page.keyboard.press('Enter');
          assert.equal(await card.locator('details').getAttribute('open'),'');
          assert.match(await card.locator('.dc-adat-note').innerText(),/Inspirasi visual/);
          assert.equal(await page.evaluate(()=>document.documentElement.scrollWidth>innerWidth+1),false);
          if(query==='Adat Padang')await page.screenshot({path:path.join(out,'catalog-'+width+'.png'),fullPage:true});
          report.searches.push({query,tradition,width,detailsKeyboard:true,passed:true});
          console.log('Search '+query+' at '+width+'px passed');
        }
      } finally {await page.close();}
    }
  } finally {
    await browser.close();
    const filename=catalogOnly?'report-catalog.json':process.argv.includes('--first')?'report-first.json':'report.json';
    fs.writeFileSync(path.join(out,filename),JSON.stringify(report,null,2));
  }
})().catch(error=>{console.error(error);process.exitCode=1;});
