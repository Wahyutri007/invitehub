const fs=require('node:fs');
const path=require('node:path');
const assert=require('node:assert/strict');
const {chromium}=require('../storage/app/visual-tools/node_modules/playwright');
const work=path.resolve(__dirname,'../storage/app/section-editor');
process.env.TEMP=process.env.TMP=path.join(work,'temp');
process.env.PW_TEST_SCREENSHOT_NO_FONTS_READY='1';
const base=process.env.INVITATION_BASE_URL||'http://127.0.0.1:8000';
const fixture=JSON.parse(fs.readFileSync(path.join(work,'fixtures.json')))[0];
const results=[];
(async()=>{
 assert(process.env.SECTION_TEST_PASSWORD);
 const browser=await chromium.launch({executablePath:'C:/Program Files/Google/Chrome/Application/chrome.exe',headless:true,args:['--mute-audio']});
 try{
  const context=await browser.newContext({viewport:{width:390,height:844},reducedMotion:'reduce',acceptDownloads:true});
  await context.route('**/*',route=>route.request().resourceType()==='media'?route.abort():route.continue());
  const page=await context.newPage();const errors=[];page.on('pageerror',error=>errors.push(error.message));
  await page.goto(base+'/auth/login.php');await page.locator('[name=email]').fill(process.env.SECTION_TEST_EMAIL||'premium@undangan.test');await page.locator('[name=password]').fill(process.env.SECTION_TEST_PASSWORD);await Promise.all([page.waitForURL('**/dashboard/index.php'),page.getByRole('button',{name:'Login',exact:true}).click()]);
  await page.goto(`${base}/dashboard/weddings/edit.php?id=${fixture.id}&tab=design`);
  const data=JSON.parse(await page.locator('[data-section-data]').textContent());
  let selected=data.items.filter(item=>item.template_id===null || ['indoinvite-161','akaddigitech-2319','ourwedding-580790444','ourwedding-449113513'].includes(item.slug)&&['cover','couple','events','gallery','story','gifts','rsvp','countdown'].includes(item.type));
  const keys=process.argv.find(arg=>arg.startsWith('--keys='))?.slice(7).split(',');
  if(keys)selected=selected.filter(item=>keys.includes(item.key));
  for(const item of selected){
   const firstError=errors.length;
   try{
    await page.setViewportSize({width:390,height:844});
    const response=await page.goto(`${base}/dashboard/weddings/section-preview.php?id=${fixture.id}&preset=${item.key}`,{waitUntil:'load'});assert.equal(response.status(),200);
    await page.evaluate(()=>Promise.race([document.fonts.ready,new Promise(resolve=>setTimeout(resolve,1800))]));
    assert(await page.locator('[data-section-root]').first().isVisible(),'Section is visible');
    for(const width of [390,320]){
     await page.setViewportSize({width,height:844});await page.waitForTimeout(60);
     const outside=await page.locator('[data-section-root]').evaluateAll(roots=>{
      const all=roots.flatMap(root=>[...root.querySelectorAll('h1,h2,h3,p,input,select,textarea')]);
      return all.filter(node=>{
       const rect=node.getBoundingClientRect();if(!rect.width||!rect.height||node.closest('[hidden],[aria-hidden="true"],.invitation-gallery-slide:not([data-position="active"])'))return false;
       for(let parent=node;parent;parent=parent.parentElement){const style=getComputedStyle(parent);if(style.display==='none'||style.visibility==='hidden'||Number(style.opacity)===0)return false;}
       return rect.left<-2||rect.right>innerWidth+2;
      }).slice(0,3).map(node=>({tag:node.tagName,text:node.textContent.trim().slice(0,45)}));
     });
     assert.deepEqual(outside,[],`Text/form clipping at ${width}px`);
    }
    if(item.type==='cover'){
     const opener=page.locator('[data-open-invite]').first();assert(await opener.isVisible());
     assert(await opener.evaluate(node=>{const rect=node.getBoundingClientRect();return rect.top>=0&&rect.bottom<=innerHeight;}),'Complete opening cover');
    }
    if(item.type==='gifts'){
     const account=page.getByText('000000',{exact:true}).first();
     if(!await account.isVisible()){
      const trigger=page.locator('[data-akad-toggle],[data-ow-gift-open],[data-source-dialog]').first();if(await trigger.count())await trigger.click();
     }
     assert(await account.isVisible(),'Owner bank details must be usable');
     assert(await account.evaluate(node=>{const root=node.closest('[data-section-root]');return node.getBoundingClientRect().bottom<=root.getBoundingClientRect().bottom+2;}),'Bank panel must expand the embedded section');
    }
    if(item.type==='rsvp'){
     const form=page.locator('form').first();assert(await form.count());
     assert.equal(await form.locator('[name=wedding_id]').inputValue(),String(fixture.id));
     assert(await form.locator('[name=attendance]').count(),'RSVP attendance payload');
    }
    if(item.key==='builtin-guest-qr'){
     assert.equal(await page.locator('[data-component-qr] canvas').count(),1);
     const download=page.waitForEvent('download');await page.locator('[data-component-download-qr]').click();const file=await download;assert.equal(file.suggestedFilename(),'kartu-tamu.png');await file.delete();
    }
    if(item.key==='builtin-save-date'){
     const download=page.waitForEvent('download');await page.locator('[data-component-calendar]').click();const file=await download;assert.equal(file.suggestedFilename(),'tanggal-acara.ics');await file.delete();
    }
    assert.deepEqual(errors.slice(firstError),[],'JavaScript errors');
    results.push({key:item.key,type:item.type,template:item.template_name,status:'passed'});
   }catch(error){results.push({key:item.key,type:item.type,template:item.template_name,status:'failed',error:error.message});await page.screenshot({path:path.join(work,`${item.key}-preview-failure.jpg`),type:'jpeg',quality:75}).catch(()=>{});process.exitCode=1;}
   console.log(`${item.key}: ${results.at(-1).status}${results.at(-1).error?' '+results.at(-1).error:''}`);
  }
 }finally{const file=path.join(work,'section-previews-results.json');const previous=fs.existsSync(file)?JSON.parse(fs.readFileSync(file)):[];const updated=new Map(previous.map(row=>[row.key,row]));results.forEach(row=>updated.set(row.key,row));fs.writeFileSync(file,JSON.stringify([...updated.values()],null,2));await browser.close();}
})().catch(error=>{console.error(error);process.exitCode=1;});
