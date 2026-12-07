const path = require('node:path');
const fs = require('node:fs');
const {chromium} = require('../storage/app/visual-tools/node_modules/playwright');
const root = path.resolve(__dirname, '..');
const work = path.join(root, 'storage/app/template-polish');
process.env.TEMP = process.env.TMP = path.join(work, 'temp');
(async () => {
 const browser = await chromium.launch({executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: true, args: ['--mute-audio','--disable-component-update','--disk-cache-size=1048576']});
 try {
  const page = await browser.newPage({viewport:{width:390,height:844},reducedMotion:'reduce'});
  await page.route('**/*', route=>route.request().resourceType()==='media'?route.abort():route.continue());
  await page.goto('http://127.0.0.1:8000/templates/preview.php?id='+(process.argv[2]||5682));
  const coverMode=process.argv.includes('--cover');
  if(coverMode)await page.setViewportSize({width:320,height:568});
  if(!coverMode)await page.locator('[data-open-invite]').click();
  const control=page.locator('[data-source-action="scrollToGalery"]:visible').first();
  if(!coverMode&&await control.count())await control.click();
  const target=page.locator(coverMode?'[data-open-invite]':'[data-gallery-next]').first();
  await target.scrollIntoViewIfNeeded();
  console.log(JSON.stringify(await target.evaluate(node=>{
   const parents=[];
   for(let p=node;p&&parents.length<12;p=p.parentElement){const s=getComputedStyle(p),r=p.getBoundingClientRect();parents.push({tag:p.tagName,id:p.id,class:p.className,style:p.getAttribute('style'),position:s.position,overflow:s.overflow,transform:s.transform,rect:{x:r.x,y:r.y,w:r.width,h:r.height},client:p.clientHeight,scroll:p.scrollHeight});}
   const r=node.getBoundingClientRect();
   const hit=document.elementFromPoint(r.x+r.width/2,r.y+r.height/2);
   const gallery=node.closest('.galery_cli');
   const siblings=gallery?.parentElement?[...gallery.parentElement.children].map(n=>{const s=getComputedStyle(n),r=n.getBoundingClientRect();return {tag:n.tagName,id:n.id,class:n.className,top:r.top,bottom:r.bottom,height:r.height,margin:s.margin,position:s.position,z:s.zIndex,transform:s.transform}}):[];
   const coverWrapper=document.querySelector('.cover-wrapper');
   const wrapper=coverWrapper&&{matches:coverWrapper.matches('.source-preview-closed body[data-source-provider="indoinvite"] .cover-section .cover-wrapper'),display:getComputedStyle(coverWrapper).display,align:getComputedStyle(coverWrapper).alignItems,justify:getComputedStyle(coverWrapper).justifyContent,maxHeight:getComputedStyle(coverWrapper).maxHeight,inline:coverWrapper.getAttribute('style')};
   const extras=[...document.querySelectorAll('#galleries img:not([data-gallery-slide] img),.quoteGalleries,[class^="shapeGalleries"]')].map(n=>({tag:n.tagName,class:n.className,parent:n.parentElement.className,text:n.textContent.slice(0,100),rect:JSON.stringify(n.getBoundingClientRect()),src:n.getAttribute('src')}));
   return {parents,siblings,wrapper,extras,hit:hit?.outerHTML.slice(0,500),actions:[...document.querySelectorAll('[data-source-action]')].map(n=>({action:n.dataset.sourceAction,text:n.textContent.slice(0,40)}))};
  }),null,2));
  await page.screenshot({path:path.join(work,'inspection-'+(process.argv[2]||5682)+'.jpg'),type:'jpeg',quality:80});
 }finally{await browser.close();}
})().catch(e=>{console.error(e);process.exitCode=1});
