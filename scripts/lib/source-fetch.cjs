const fs=require('node:fs');
const path=require('node:path');
const crypto=require('node:crypto');
const {promisify}=require('node:util');
const execFile=promisify(require('node:child_process').execFile);
const directory=path.resolve(__dirname,'../../storage/app/akaddigitech-research/batch-001/network');
fs.mkdirSync(directory,{recursive:true});

module.exports=async(url,options={})=>{
 const key=crypto.randomUUID(),body=path.join(directory,key+'.body'),head=path.join(directory,key+'.headers');
 const args=['--ssl-revoke-best-effort','--ipv4','--connect-timeout','15','--max-time','180','--silent','--show-error','--compressed','--dump-header',head,'--output',body,'--write-out','%{http_code}\n%{url_effective}'];
 if(options.redirect!=='manual')args.push('--location','--max-redirs','4');
 for(const [name,value]of Object.entries(options.headers||{}))args.push('--header',`${name}: ${value}`);
 args.push(String(url));
 try{
  const {stdout}=await execFile('curl.exe',args,{windowsHide:true,maxBuffer:100000});
  const [status,effectiveUrl]=stdout.trim().split('\n');
  const blocks=fs.readFileSync(head,'utf8').trim().split(/\r?\n\r?\n/),headers=new Headers();
  for(const line of blocks.at(-1).split(/\r?\n/).slice(1)){
   const colon=line.indexOf(':');if(colon>0)headers.append(line.slice(0,colon),line.slice(colon+1).trim());
  }
  const response=new Response(['204','205','304'].includes(status)?null:fs.readFileSync(body),{status:Number(status),headers});
  Object.defineProperty(response,'url',{value:effectiveUrl});
  return response;
 }finally{for(const file of[body,head])if(fs.existsSync(file))fs.unlinkSync(file);}
};
