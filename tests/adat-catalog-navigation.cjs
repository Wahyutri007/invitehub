const assert=require('node:assert/strict');
const fs=require('node:fs');
const {execFileSync}=require('node:child_process');
const {chromium}=require('../storage/app/visual-tools/node_modules/playwright');
const base=process.env.INVITATION_BASE_URL||'http://127.0.0.1:8017';
const rows=JSON.parse(execFileSync('php',['-r',"require 'vendor/autoload.php';$app=require 'bootstrap/app.php';$app->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap();echo Illuminate\\Support\\Facades\\DB::table('wedding_templates')->where('slug','like','adat-%')->select('id','slug','name','category')->get()->toJson();"],{encoding:'utf8'}));
(async()=>{
 assert.equal(rows.length,38);
 const browser=await chromium.launch({executablePath:'C:/Program Files/Google/Chrome/Application/chrome.exe',headless:true,args:['--mute-audio']});
 try{
  const context=await browser.newContext({viewport:{width:1440,height:1000},reducedMotion:'reduce'});
  const page=await context.newPage();
  const response=await page.goto(`${base}/design?category=adat&q=Sumatera%20Barat`,{waitUntil:'domcontentloaded',timeout:60000});
  assert.equal(response.status(),200);
  const row=rows.find(row=>row.slug==='adat-3');
  const trigger=page.locator(`a[href*="templates/preview.php?id=${row.id}"]`).first();
  await trigger.waitFor({state:'visible'});
  await page.screenshot({path:'storage/app/adat-reference/catalog-installed.png'});
  const [preview]=await Promise.all([context.waitForEvent('page'),trigger.click()]);
  await preview.waitForLoadState('domcontentloaded');
  assert.equal(await preview.locator('body').getAttribute('data-source-provider'),'adat');
  await preview.getByRole('button',{name:'Buka Undangan',exact:true}).click();
  await preview.waitForFunction(()=>document.querySelector('audio').currentTime>.1,null,{timeout:15000});
  assert.match(await preview.locator('.adat-invitation').getAttribute('data-adat-province'),/sumatera-barat/);
  await preview.screenshot({path:'storage/app/adat-reference/installed-preview.png'});
  const statuses=[];
  for(const row of rows){const response=await page.request.get(`${base}/templates/preview.php?id=${row.id}`,{timeout:60000});assert.equal(response.status(),200,row.slug);assert.match(await response.text(),/data-source-provider="adat"/);statuses.push({slug:row.slug,status:response.status()});}
  fs.writeFileSync('storage/app/adat-reference/installed-navigation.json',JSON.stringify(statuses,null,2));
  console.log('38 installed preview endpoints return200; Adat catalog search opens full-page preview with working music.');
  await context.close();
 }finally{await browser.close();}
})().catch(e=>{console.error(e);process.exitCode=1});
