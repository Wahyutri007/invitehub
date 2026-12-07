const fs = require('node:fs');
const path = require('node:path');
const crypto = require('node:crypto');
const {execFileSync} = require('node:child_process');
const root = path.resolve(__dirname, '..');
const out = path.join(root, 'public/assets/images/adat/shared');
fs.mkdirSync(out, {recursive:true});
const files = ['orn2.png','orn3.png','orn4.png','orn5.png','orn6.png','bg.png'];
const sources = [];
for (const name of files) {
  const file = path.join(out,name);
  const url = 'https://weddingniadanroni.my.id/assets/tema/deariski/'+name;
  if (!fs.existsSync(file)) execFileSync('curl.exe',['--fail','--silent','--show-error','--location','--proto','=https','--max-time','45','--retry','2','--output',file,url], {stdio:'inherit'});
  const bytes=fs.readFileSync(file);
  if (bytes.subarray(0,8).toString('hex')!=='89504e470d0a1a0a') throw Error('Not a PNG: '+name);
  sources.push({file:'assets/images/adat/shared/'+name,source:url,sha256:crypto.createHash('sha256').update(bytes).digest('hex'),bytes:bytes.length,role:name==='bg.png'?'Paper texture':'Watercolor flower layer'});
  console.log(name+': verified '+bytes.length+' bytes');
}
fs.writeFileSync(path.join(out,'SOURCES.json'),JSON.stringify({reference:'https://weddingniadanroni.my.id/',retrieved_on:'2026-12-06',note:'Decorative theme layers only. No private photographs, guest responses, bank details, scripts or source music copied.',assets:sources},null,2)+'\n');
