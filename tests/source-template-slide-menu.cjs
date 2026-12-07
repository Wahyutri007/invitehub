const assert = require('node:assert/strict');
const {execFileSync} = require('node:child_process');
const {chromium} = require('../storage/app/visual-tools/node_modules/playwright');
const base = process.env.INVITATION_BASE_URL || 'http://127.0.0.1:8017';
const fixture = `require 'vendor/autoload.php';$app=require 'bootstrap/app.php';$app->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap();
$source=App\\Support\\SourceTemplatePreview::document(['slug'=>'indoinvite-'.$argv[1]]);$blocks=[];
foreach(App\\Support\\SourceTemplatePreview::defaults($source) as $type=>$content)$blocks[]=['type'=>$type,'uid'=>'nav-'.$type,'visible'=>$type!=='gallery','content'=>$content,'style'=>[]];
if($argv[2]==='reorder'){$rsvp=array_values(array_filter($blocks,fn($b)=>$b['type']==='rsvp'))[0];$blocks=array_values(array_filter($blocks,fn($b)=>$b['type']!=='rsvp'));array_splice($blocks,1,0,[$rsvp]);}
$sourceDocument=App\\Support\\SourceTemplatePreview::compose($source,$blocks);$isBuilder=false;
echo json_encode(['base'=>rtrim(base_url(),'/'),'html'=>view('public.source-template-preview',compact('sourceDocument','isBuilder'))->render()]);`;

(async () => {
  const browser=await chromium.launch({executablePath:process.env.CHROME_PATH || 'C:/Program Files/Google/Chrome/Application/chrome.exe',headless:true,args:['--mute-audio']});
  try {
    for(const id of [502,493]) for(const mode of ['hide','reorder']) {
      const rendered=JSON.parse(execFileSync('php',['-r',fixture,String(id),mode],{encoding:'utf8',maxBuffer:3000000}));
      const page=await browser.newPage({viewport:{width:390,height:844},reducedMotion:'reduce'});
      await page.route(`${base}/__slide-menu-check`,route=>route.fulfill({contentType:'text/html',body:rendered.html.split(rendered.base).join(base)}));
      await page.goto(`${base}/__slide-menu-check`);
      await page.locator('[data-open-invite]').click();
      await page.waitForFunction(()=>document.documentElement.classList.contains('source-preview-open'));
      const rsvp=page.locator('.splide-menu .splide__slide').filter({hasText:'RSVP'});
      await rsvp.click();
      assert.equal(await page.locator('[data-source-content] > .page1[aria-hidden="false"]').count(),1);
      assert((await page.locator('[data-source-content] > .page1[aria-hidden="false"] .kehadiran_cli').count()) > 0, `${id}/${mode}: RSVP must open its own slide`);
      assert.equal(await page.locator('.splide-menu .splide__slide').filter({hasText:'Galeri'}).isVisible(),false, 'Hidden gallery must not remain in the slide menu');
      console.log(`${id}/${mode}: menu follows visible slide identity`);
      await page.close();
    }
  } finally {await browser.close();}
})().catch(error=>{console.error(error);process.exitCode=1;});
