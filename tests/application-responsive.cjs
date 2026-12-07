const fs = require('node:fs');
const path = require('node:path');
const {chromium} = require('../storage/app/visual-tools/node_modules/playwright');
const root=path.resolve(__dirname,'..'),out=path.join(root,'storage/app/responsive-audit');
process.env.TEMP=process.env.TMP=path.join(out,'temp');
const user=JSON.parse(fs.readFileSync(path.join(root,'storage/app/user-workspace-research/fixture.json')));
const admin=JSON.parse(fs.readFileSync(path.join(root,'storage/app/user-workspace-research/admin-session.json')));
const base='http://127.0.0.1:8000';
const sizes=[[320,568],[375,812],[430,932],[768,1024],[1366,768],[1920,1080]];
const wedding=user.weddings.owner;
const publicPages=['/','/design','/auth/login.php','/auth/register.php','/auth/forgot-password.php','/auth/reset-password.php'];
const userPages=['/dashboard/index.php','/dashboard/weddings/index.php','/dashboard/templates.php','/dashboard/billing.php','/dashboard/payouts.php','/dashboard/notifications.php',`/dashboard/responses.php?wedding_id=${wedding}`,...['details','events','media','components','gifts','guests','share'].map(tab=>`/dashboard/weddings/edit.php?id=${wedding}&tab=${tab}`)];
const adminPages=['index.php','weddings/index.php?scope=all','admin/users.php','admin/packages.php','admin/billing.php','admin/payouts.php','admin/themes.php','admin/templates.php','admin/landing.php','admin/branding.php','admin/ads.php','admin/upgrades.php','admin/system-check.php','admin/activity-logs.php'].map(page=>'/dashboard/'+page);
const results=[];
(async()=>{
 const browser=await chromium.launch({executablePath:'C:/Program Files/Google/Chrome/Application/chrome.exe',headless:true,args:['--mute-audio','--disk-cache-size=1048576','--disable-component-update']});
 try{
  for(const [scope,pages,session] of [['public',publicPages,null],['user',userPages,user],['admin',adminPages,admin]]){
   const context=await browser.newContext({viewport:{width:375,height:812},reducedMotion:'reduce'});
   if(session)await context.addCookies([{name:session.cookie,value:session.session,url:base}]);
   const page=await context.newPage();
   for(const route of pages){
    const row={scope,route,viewports:[],errors:[]};const listener=error=>row.errors.push(error.message);page.on('pageerror',listener);
    try{
     row.status=(await page.goto(base+route,{waitUntil:'domcontentloaded',timeout:30000})).status();
     await page.evaluate(()=>Promise.race([document.fonts.ready,new Promise(resolve=>setTimeout(resolve,2000))]));
     for(const [width,height] of sizes){
      await page.setViewportSize({width,height});await page.evaluate(()=>new Promise(resolve=>requestAnimationFrame(()=>requestAnimationFrame(resolve))));
      row.viewports.push(await page.evaluate(()=>({width:innerWidth,scroll:document.documentElement.scrollWidth,offenders:[...document.querySelectorAll('h1,h2,h3,input,textarea,select,button')].filter(node=>{
       const rect=node.getBoundingClientRect();if(!rect.width||!rect.height)return false;
       for(let parent=node;parent;parent=parent.parentElement){const style=getComputedStyle(parent);if(style.display==='none'||style.visibility==='hidden'||Number(style.opacity)===0)return false;if(parent!==node&&/auto|scroll/.test(style.overflowX)&&parent.scrollWidth>parent.clientWidth+2)return false;}
       if(innerWidth<1000&&node.closest('.dash-sidebar:not(.is-open),.ih-menu:not(.is-open)'))return false;
       return rect.left < -2||rect.right>innerWidth+2;
      }).slice(0,6).map(node=>({tag:node.tagName,class:node.className,text:node.textContent.trim().slice(0,40)}))})));
     }
     row.result=row.status===200&&!row.errors.length&&!row.viewports.some(v=>v.scroll>v.width+2||v.offenders.length)?'passed':'review';
     if(row.result!=='passed'){await page.screenshot({path:path.join(out,`${scope}-${route.replace(/\W/g,'-')}.jpg`),type:'jpeg',quality:70}).catch(()=>{});}
    }catch(error){row.result='failed';row.error=error.message;}
    page.off('pageerror',listener);results.push(row);fs.writeFileSync(path.join(out,'application.json'),JSON.stringify(results,null,2));console.log(`${scope}: ${route} ${row.result}`);
   }
   await context.close();
  }
 }finally{await browser.close();}
 console.log(JSON.stringify({pages:results.length,review:results.filter(row=>row.result!=='passed').map(row=>({scope:row.scope,route:row.route,error:row.error,viewports:row.viewports.filter(v=>v.scroll>v.width+2||v.offenders.length)}))}));
})().catch(error=>{console.error(error);process.exitCode=1;});
