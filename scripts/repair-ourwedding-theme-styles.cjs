const fs=require('node:fs'),path=require('node:path'),crypto=require('node:crypto');
const {chromium}=require('../storage/app/visual-tools/node_modules/playwright');
const {download,localizeCss}=require('./capture-ourwedding-batch002.cjs');
const root=path.resolve(__dirname,'..'),work=path.join(root,'storage/app/responsive-audit/legacy-repair');
fs.mkdirSync(work+'/temp',{recursive:true});process.env.TEMP=process.env.TMP=work+'/temp';
const inventory=JSON.parse(fs.readFileSync(path.join(root,'storage/app/responsive-audit/inventory.json')));
const selected=process.argv.find(s=>s.startsWith('--id='))?.slice(5);
const sources=inventory.filter(t=>t.slug.startsWith('ourwedding-')).map(t=>({template:t,file:path.join(root,'resources/catalog/ourwedding/previews/'+t.slug.slice(11)+'.json')})).filter(t=>fs.existsSync(t.file)).map(t=>({...t,source:JSON.parse(fs.readFileSync(t.file))})).filter(t=>t.source.legacy&&(selected?String(t.source.source_id)===selected:process.argv.includes('--all'))).filter(t=>!process.argv.includes('--missing')||!t.source.recovered_theme_styles?.length);
(async()=>{const browser=await chromium.launch({executablePath:'C:/Program Files/Google/Chrome/Application/chrome.exe',headless:true,args:['--mute-audio','--disable-component-update','--disk-cache-size=1048576']});const results=[];try{
 const context=await browser.newContext({viewport:{width:390,height:844},reducedMotion:'reduce'});await context.route('**/*',r=>{const request=r.request();return ['image','font','media'].includes(request.resourceType())||/googletagmanager|google-analytics|facebook\.net|clarity\.ms|youtube\.com|maps\.google/.test(request.url())?r.abort():r.continue();});
 for(const entry of sources){const page=await context.newPage();try{
  await page.goto(entry.source.source_url.replace('/design/coba/','/design/'),{waitUntil:'commit',timeout:30000});
  await page.waitForFunction(()=>[...document.styleSheets].some(s=>s.href&&/css-tema\//.test(s.href)),{},{timeout:30000});
  await page.evaluate(()=>Promise.race([document.fonts.ready,new Promise(r=>setTimeout(r,3000))]));
  const styles=await page.evaluate(()=>{const root=document.querySelector('.main-page'),fonts=[...new Set([...root.querySelectorAll('*')].map(n=>getComputedStyle(n).fontFamily.toLowerCase()))];const result=[];for(const sheet of document.styleSheets){if(sheet.href&&/css-tema\/|cdn-uploads\.owlink\.id\/css\//.test(sheet.href)){result.push({url:sheet.href});continue;}try{const faces=[...sheet.cssRules].filter(r=>r.type===5&&fonts.some(f=>f.includes(r.style.fontFamily.replaceAll('"','').replaceAll("'",'').toLowerCase())));if(faces.length)result.push({base:sheet.href||location.href,text:faces.map(r=>r.cssText).join('\n')});}catch{}}return result;});
  const localized=[];for(const sheet of styles){if(sheet.url){localized.push(await download(sheet.url,true));continue;}const css=await localizeCss(sheet.text,sheet.base);const name=crypto.createHash('sha256').update(css).digest('hex').slice(0,24)+'.css',relative='/assets/templates/ourwedding/batch-002/'+name;fs.writeFileSync(path.join(root,'public'+relative),css);localized.push(relative);}
  const fresh=JSON.parse(fs.readFileSync(entry.file));
  for(const url of [...new Set(localized)])if(!fresh.head.includes(url))fresh.head+='<link rel="stylesheet" href="'+url+'">\n';
  fresh.recovered_theme_styles=[...new Set([...(fresh.recovered_theme_styles||[]),...localized])];
  fs.writeFileSync(entry.file,JSON.stringify(fresh,null,4)+'\n');results.push({id:entry.template.id,name:entry.template.name,styles:localized.length,result:'restored'});console.log(entry.template.name+': '+localized.length+' theme/font styles restored');
 }catch(error){results.push({id:entry.template.id,name:entry.template.name,error:error.message,result:'failed'});console.error(entry.template.name+': '+error.message);process.exitCode=1;}finally{await page.close();}}
 }finally{fs.writeFileSync(work+'/restored-styles.json',JSON.stringify(results,null,2));await browser.close();}})().catch(e=>{console.error(e);process.exitCode=1});
