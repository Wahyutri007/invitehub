// Original layered vector illustrations. Run after installing @resvg/resvg-js in storage/app/visual-tools.
const fs = require('node:fs');
const path = require('node:path');
const { Resvg } = require('../storage/app/visual-tools/node_modules/@resvg/resvg-js');
const out = path.resolve('public/assets/images/nusantara');
fs.mkdirSync(out, { recursive: true });
const regions = [
 ['aceh','Masjid Raya Baiturrahman','mosque','#4d7063','#f6e9cf','garden'],
 ['sumatera-utara','Rumah Bolon dan Danau Toba','bolon','#83524d','#f2e0c8','lake'],
 ['sumatera-barat','Rumah Gadang dan perbukitan Minangkabau','gadang','#9a513f','#f3e2c4','hill'],
 ['riau','Istana Siak Sri Indrapura','palace','#a58641','#f6ebce','garden'],
 ['kepulauan-riau','Masjid Penyengat dan pesisir Melayu','penyengat','#b79946','#f6efd3','sea'],
 ['jambi','Menara Gentala Arasy dan Sungai Batanghari','gentala','#9b7548','#f6e8ce','river'],
 ['sumatera-selatan','Jembatan Ampera dan Sungai Musi','ampera','#a85546','#f5e6d0','river'],
 ['bengkulu','Benteng Marlborough','fort','#896d63','#f5e5d4','sea'],
 ['lampung','Mahkota Siger dan bukit Lampung','siger','#a58338','#faf0cf','hill'],
 ['bangka-belitung','Mercusuar Lengkuas dan batu granit','lighthouse','#689493','#f3edda','sea'],
 ['jakarta','Monas dan atap rumah Betawi','monas','#718463','#f3edda','garden'],
 ['banten','Menara Masjid Agung Banten','banten','#7d8060','#f3ecdc','garden'],
 ['jawa-barat','Gedung Sate dan pegunungan Priangan','sate','#667f74','#edf0dd','hill'],
 ['jawa-tengah','Stupa Borobudur','borobudur','#998363','#f6eddd','hill'],
 ['yogyakarta','Tugu Yogyakarta dan pendopo Joglo','tugu','#a0844b','#f8eecf','garden'],
 ['jawa-timur','Bromo dan gapura candi','bromo','#8c7e78','#f4e8db','volcano'],
 ['bali','Candi Bentar dan Meru','bali','#9c6b4a','#f8e8ce','garden'],
 ['nusa-tenggara-barat','Lumbung Sasak dan Rinjani','sasak','#a08461','#f3e8d1','hill'],
 ['nusa-tenggara-timur','Rumah menara Sumba','sumba','#a46f53','#f4e5ca','hill'],
 ['kalimantan-barat','Rumah Panjang','panjang','#7c8056','#f1edd4','forest'],
 ['kalimantan-tengah','Rumah Betang','betang','#947343','#f6ebcf','forest'],
 ['kalimantan-selatan','Rumah Bubungan Tinggi','banjar','#8d7663','#f6e7d4','river'],
 ['kalimantan-timur','Rumah Lamin','lamin','#688263','#eef0d9','forest'],
 ['kalimantan-utara','Rumah Baloy','baloy','#6d8b83','#edf0e0','forest'],
 ['sulawesi-utara','Rumah Walewangko','walewangko','#8d756c','#f6e9db','hill'],
 ['gorontalo','Rumah Dulohupa','dulohupa','#a08a52','#f8efcf','garden'],
 ['sulawesi-tengah','Rumah Tambi','tambi','#81716f','#f0e6db','hill'],
 ['sulawesi-barat','Perahu Sandeq','sandeq','#688e94','#f1eedc','sea'],
 ['sulawesi-selatan','Rumah Tongkonan Toraja','tongkonan','#975b48','#f3e4ca','hill'],
 ['sulawesi-tenggara','Banua Tada Buton','buton','#9a8057','#f5e9d2','sea'],
 ['maluku','Baileo dan pesisir Maluku','baileo','#668c89','#f2ecda','sea'],
 ['maluku-utara','Gamalama dan benteng Ternate','ternate','#778862','#f2ebd5','volcano'],
 ['papua','Kampung dan Danau Sentani','sentani','#678f82','#edf1dd','lake'],
 ['papua-barat','Rumah Kaki Seribu Arfak','arfak','#7d8959','#f1edd3','forest'],
 ['papua-barat-daya','Gugusan karst Raja Ampat','raja-ampat','#518d8a','#ecf0d9','sea'],
 ['papua-tengah','Danau Paniai dan perbukitan','paniai','#86906c','#f2ead5','lake'],
 ['papua-pegunungan','Honai dan Lembah Baliem','honai','#93775b','#f3e6cf','hill'],
 ['papua-selatan','Rumah Jeu dan tepian sungai Asmat','jeu','#8e7954','#f2e8d1','river'],
];
const rect=(x,y,w,h,fill,extra='')=>`<rect x="${x}" y="${y}" width="${w}" height="${h}" fill="${fill}" ${extra}/>`;
const p=(d,fill,stroke='',sw=2)=>`<path d="${d}" fill="${fill}" ${stroke?`stroke="${stroke}" stroke-width="${sw}" stroke-linejoin="round"`:''}/>`;
const line=(x,y,x2,y2,c,w=2)=>`<path d="M${x} ${y}L${x2} ${y2}" fill="none" stroke="${c}" stroke-width="${w}"/>`;
const ellipse=(x,y,rx,ry,c)=>`<ellipse cx="${x}" cy="${y}" rx="${rx}" ry="${ry}" fill="${c}"/>`;
const group=(x,y,s,body)=>`<g transform="translate(${x} ${y}) scale(${s})">${body}</g>`;
const ink='#533f36', gold='#d4b578', cream='#f8eacf', timber='#9c634a', roof='#5d4941';
function windows(x,y,count,step=46,w=22,h=43){return Array.from({length:count},(_,i)=>rect(x+i*step,y,w,h,ink,'rx="7"')+rect(x+i*step+3,y+3,w-6,h-6,gold,'opacity=".22"')+line(x+i*step+w/2,y,x+i*step+w/2,y+h,gold,1)).join('');}
function posts(x,y,count,step=50,h=60){return Array.from({length:count},(_,i)=>rect(x+i*step,y,8,h,ink)+rect(x+i*step+1,y,2,h,gold,'opacity=".4"')).join('');}
function stair(x,y,w=80,count=7){return Array.from({length:count},(_,i)=>rect(x-i*3,y+i*7,w+i*6,7,i%2?timber:gold)).join('');}
function carved(x,y,w,h){return rect(x,y,w,h,timber)+Array.from({length:Math.floor(w/27)},(_,i)=>p(`M${x+14+i*27} ${y+5}q-16 11 0 22q16 -11 0 -22`, 'none',gold,1.5)).join('');}
function stilt({kind='house',width=520,levels=1,legs=9,high=68}={}){
 let x=(1000-width)/2, y=305-levels*27, s=posts(x+14,y+125,legs,(width-30)/(legs-1),high);
 s+=rect(x,y,width,130,timber)+carved(x,y+104,width,26)+windows(x+26,y+25,Math.floor(width/60),60,27,53);
 let d=`M${x-45} ${y+2}L500 ${y-135}L${x+width+45} ${y+2}Z`;
 if(kind==='gadang') d=`M${x-70} ${y+8}Q${x-15} ${y-45} ${x-15} ${y-190}Q${x+58} ${y-25} ${x+125} ${y-85}Q${x+175} ${y-150} ${x+175} ${y-216}Q500 ${y-38} ${x+width-175} ${y-216}Q${x+width-175} ${y-150} ${x+width-125} ${y-85}Q${x+width-58} ${y-25} ${x+width+15} ${y-190}Q${x+width+15} ${y-45} ${x+width+70} ${y+8}Z`;
 if(kind==='bolon'||kind==='tongkonan') d=`M${x-55} ${y-145}Q500 ${y+12} ${x+width+55} ${y-145}Q${x+width+25} ${y-65} ${x+width-15} ${y+4}L${x+15} ${y+4}Q${x-25} ${y-65} ${x-55} ${y-145}Z`;
 if(kind==='sumba') d=`M${x-40} ${y+3}L${x+95} ${y-72}L${x+145} ${y-265}L${x+width-145} ${y-265}L${x+width-95} ${y-72}L${x+width+40} ${y+3}Z`;
 if(kind==='banjar') d=`M${x-50} ${y+4}L${x+140} ${y-40}L500 ${y-240}L${x+width-140} ${y-40}L${x+width+50} ${y+4}Z`;
 if(kind==='tambi') d=`M${x-40} ${y+95}L500 ${y-195}L${x+width+40} ${y+95}Z`;
 if(kind==='sasak') d=`M${x-40} ${y+20}Q${x-35} ${y-190} 500 ${y-172}Q${x+width+35} ${y-190} ${x+width+40} ${y+20}Q500 ${y-30} ${x-40} ${y+20}Z`;
 s+=p(d,roof,gold,4)+p(d,'url(#hatch)');
 if(kind==='tambi') s+=rect(468,y+23,64,96,ink)+carved(450,y+114,100,18);
 if(kind==='dulohupa') s+=p(`M${x+20} ${y-75}L500 ${y-190}L${x+width-20} ${y-75}Z`,roof,gold,3);
 s+=stair(460,y+132,80,Math.floor(high/7));
 if(kind==='walewangko') s+=stair(x-10,y+130,55,9)+stair(x+width-45,y+130,55,9);
 if(kind==='lamin'||kind==='gadang'||kind==='tongkonan') s+=Array.from({length:8},(_,i)=>p(`M${x+24+i*(width-48)/8} ${y+90}q-18 -15 0 -28q18 13 0 28`,'none',gold,2)).join('');
 return s;
}
function dome(x,y,w,color=roof){return p(`M${x-w/2} ${y}Q${x-w/2} ${y-w*.37} ${x} ${y-w*.67}Q${x+w/2} ${y-w*.37} ${x+w/2} ${y}Z`,color,gold,2)+line(x,y-w*.66,x,y-w*.85,gold,3)+ellipse(x,y-w*.84,5,5,gold);}
function mosque(yellow=false){let c=yellow?'#e1c46b':cream,s='';for(const [x,w] of [[230,115],[770,115],[500,185]])s+=rect(x-w/2,285,w,130,c)+dome(x,285,w)+windows(x-w/2+18,325,Math.floor(w/40),40,22,61);s+=rect(260,327,480,105,c)+windows(278,345,10,47,25,62);for(const x of [155,845])s+=rect(x-12,210,24,222,c)+dome(x,210,48)+rect(x-20,265,40,10,gold)+rect(x-20,335,40,9,gold);return s+stair(235,432,530,5);}
function ampera(){let s=rect(55,348,890,20,'#87473d')+rect(55,368,890,9,gold)+p('M30 415Q500 442 970 415L970 451Q500 481 30 451Z','#d5b986');for(const x of [300,650]){s+=rect(x,149,56,279,'#ac594d')+rect(x-9,141,74,15,'#db957a')+rect(x+6,166,44,12,gold)+rect(x+13,200,30,137,'#653f39')+rect(x+18,206,20,125,'#efc895')+rect(x-12,423,80,24,ink);s+=line(x+28,143,x+28,75,'#a85546',4);}s+=rect(300,178,406,22,'#b56553')+rect(300,311,406,14,'#be745e');for(let x=90;x<935;x+=32)s+=line(x,350,x,368,cream,2);for(let x=370;x<650;x+=30)s+=line(x,198,x,312,'#a7614c',3);s+=p('M54 348Q230 350 328 200M678 200Q805 350 946 348','none','#bc7059',4);s+=group(680,465,.6,p('M0 0Q110 26 220 0L194 39H33Z',ink)+rect(64,-30,100,34,timber)+p('M49 -28L102 -65L177 -28Z',roof)+line(102,-68,102,-112,gold,3));return s;}
function tower(kind){let s='';if(kind==='monas')return rect(444,370,112,30,cream)+p('M460 370L474 110H526L540 370Z',cream,gold,2)+rect(457,106,86,24,gold)+p('M478 107Q459 76 500 42Q487 79 519 69Q535 97 513 108Z','#d6b15e')+stair(392,405,216,8)+group(-60,135,.48,stilt({width:440}));if(kind==='tugu')return rect(415,380,170,40,cream)+p('M451 380L470 237H530L549 380Z',cream,gold,3)+rect(447,226,106,23,gold)+p('M467 226L485 138H515L534 226Z',cream,gold,2)+p('M490 138L500 87L510 138Z',gold)+stair(390,422,220,8)+group(490,190,.48,stilt({width:390}));if(kind==='lighthouse')s= p('M441 442L472 153H528L560 442Z',cream,'#a9b1a2',3)+rect(463,138,75,26,roof)+rect(474,110,51,30,cream)+p('M465 112L500 88L535 112Z',roof)+windows(491,185,1,0,18,26)+windows(487,258,1,0,23,28)+rect(481,365,38,77,ink);else{for(let i=0;i<5;i++)s+=rect(410+i*13,393-i*48,180-i*26,48,cream)+rect(398+i*13,385-i*48,204-i*26,10,gold);s+=dome(500,145,58,roof)+stair(375,440,250,7);}return s;}
function gate(){let left=p('M180 458V329H199V283H220V238H244V195H266V150H310V458Z',timber,gold,3);left+=Array.from({length:7},(_,i)=>rect(196+i*14,420-i*37,108-i*12,8,gold)).join('');return left+`<g transform="translate(1000 0) scale(-1 1)">${left}</g>`+stair(175,464,650,6);}
function meru(){let s=posts(680,315,5,28,130);for(let i=0;i<5;i++)s+=p(`M${660+i*12} ${335-i*45}L750 ${284-i*43}L${840-i*12} ${335-i*45}Z`,roof,gold,2);return s;}
function fort(){return p('M100 432L140 329L295 352L350 330H650L705 352L860 329L900 432Z','#b2a08a',gold,3)+rect(353,365,294,74,'#e0d0af')+p('M460 438V404Q500 350 540 404V438Z',ink)+Array.from({length:15},(_,i)=>rect(157+i*48,355,19,22,roof)).join('')+line(498,330,498,215,ink,3)+p('M501 217H552V237H501Z','#aa5d4d')+rect(501,237,51,18,cream);}
function honai(){let s='';for(const [x,y,z] of [[100,280,.8],[590,286,.7],[330,315,1]])s+=group(x,y,z,rect(0,0,245,130,timber)+posts(12,0,15,15,130)+p('M-30 10Q-5 -128 120 -118Q245 -128 275 10Q120 40 -30 10Z','#b29569',roof,3)+p('M-30 10Q-5 -128 120 -118Q245 -128 275 10Q120 40 -30 10Z','url(#hatch)')+p('M88 135V65Q122 26 153 65V135Z',ink));return s;}
function boat(){return p('M132 432Q500 503 854 413L793 466Q500 538 185 476Z',cream,gold,3)+line(490,437,490,90,ink,5)+p('M478 110L188 402H478Z',cream,gold,2)+p('M503 158L735 401H503Z','#e7d5ab',gold,2)+line(100,483,898,483,ink,5)+line(230,450,153,510,ink,4)+line(700,450,801,508,ink,4);}
function landmark(type){
 if(type==='ampera')return ampera(); if(type==='mosque'||type==='penyengat')return mosque(type==='penyengat');
 if(['monas','tugu','banten','lighthouse'].includes(type))return tower(type);
 if(type==='fort'||type==='ternate')return fort(); if(type==='honai')return honai();
 if(type==='sandeq')return boat(); if(type==='bali')return gate()+meru(); if(type==='bromo')return gate();
 if(type==='siger'){let s=p('M170 367L110 150L248 264L267 102L359 236L407 64L468 220L500 37L534 220L595 64L642 236L734 102L753 264L890 150L831 367Q500 446 170 367Z',gold,'#a07b3f',4);for(let i=0;i<9;i++)s+=ellipse(240+i*65,345,12,18,'#ad654b');return s+carved(170,380,660,32);}
 if(type==='borobudur'){let s='';for(let i=0;i<5;i++)s+=rect(110+i*64,450-i*34,780-i*128,34,'#a49479')+rect(103+i*64,446-i*34,794-i*128,7,gold);for(let row=0;row<3;row++)for(let j=0;j<7-row*2;j++)s+=group(160+row*105+j*100,345-row*50,.6,p('M-34 50Q-34 16 0 0Q34 16 34 50Z',roof)+rect(-4,-21,8,27,roof)+rect(-43,48,86,10,gold));return s+dome(500,252,100,'#8b7b63')+line(500,187,500,125,roof,8);}
 if(type==='palace'||type==='sate'){let s=rect(185,300,630,145,cream)+windows(214,343,13,44,23,62)+rect(412,264,175,182,cream)+windows(445,350,3,43,25,75);for(const x of [160,730])s+=rect(x,256,110,191,type==='palace'?'#d9bb68':cream)+windows(x+26,307,2,35,21,54)+p(`M${x-18} 259L${x+55} 196L${x+128} 259Z`,roof,gold,3);s+=p('M165 305L210 260H790L835 305Z',roof,gold,3)+p('M390 271L500 202L610 271Z',roof,gold,3);if(type==='sate')for(let i=0;i<6;i++)s+=ellipse(500,196-i*14,10-i*.8,5,gold);else s+=dome(500,216,93,'#b69543');return s+stair(385,447,230,6);}
 if(type==='gentala')return group(-30,20,1,tower('banten'))+p('M150 456Q450 333 850 440','none',gold,12)+Array.from({length:16},(_,i)=>line(160+i*43,415-Math.sin(i/15*Math.PI)*39,160+i*43,455,roof,2)).join('');
 if(type==='raja-ampat'){let s='';for(const [x,y,w,h]of [[45,418,260,160],[270,375,300,220],[570,431,330,180],[650,290,180,180]])s+=p(`M${x} ${y}Q${x+20} ${y-h} ${x+w*.5} ${y-h}Q${x+w-15} ${y-h*.8} ${x+w} ${y}Z`,'#718968','#547468',3)+p(`M${x+20} ${y}Q${x+w*.45} ${y-95} ${x+w-20} ${y}Z`,'#a4aa7f');return s;}
 if(type==='paniai')return p('M0 413L190 140L363 365L572 117L800 355L1000 189V600H0Z','#86927e')+p('M0 447Q340 357 1000 454V600H0Z','#a5c0ad')+group(450,215,.5,honai());
 const sizes={gadang:570,bolon:490,tongkonan:500,sumba:430,sasak:355,tambi:420,panjang:690,betang:670,lamin:730,baloy:550,banjar:510,walewangko:540,dulohupa:580,buton:450,baileo:640,sentani:490,arfak:610,jeu:700};
 let s=stilt({kind:type,width:sizes[type]||520,legs:type==='arfak'?26:10,high:type==='betang'?100:68});
 if(type==='buton')s=group(30,74,.94,s)+group(180,-92,.64,stilt({width:480}));
 if(type==='sentani')s=group(-95,40,.8,s)+group(540,193,.42,stilt({width:420}));
 if(type==='baileo')s=s.replaceAll(timber,'#b79769');
 return s;
}
const defs=`<defs><linearGradient id="sky" x2="0" y2="1"><stop stop-color="var(--paper)"/><stop offset=".65" stop-color="#f9f2df"/><stop offset="1" stop-color="var(--accent)" stop-opacity=".26"/></linearGradient><pattern id="hatch" width="7" height="7" patternUnits="userSpaceOnUse"><path d="M0 0L7 7" stroke="#e4c594" stroke-opacity=".17" stroke-width="1"/></pattern><filter id="soft"><feGaussianBlur stdDeviation="12"/></filter></defs>`;
function svg(body,w=1000,h=1600,paper='#f3e2c4',accent='#9a513f'){return `<svg xmlns="http://www.w3.org/2000/svg" width="${w}" height="${h}" viewBox="0 0 ${w} ${h}" style="--paper:${paper};--accent:${accent}">${defs.replaceAll('var(--paper)',paper).replaceAll('var(--accent)',accent)}${body}</svg>`;}
function landscape(terrain,accent){let s=ellipse(765,210,96,96,'#fff8e7');s+=p('M-100 1090Q160 920 340 1065Q640 864 1100 1035V1600H-100Z',accent)+p('M-100 1210Q350 1060 560 1170Q780 990 1100 1130V1600H-100Z','#9eaf91');if(['sea','river','lake'].includes(terrain))s+=p('M0 1230Q450 1195 1000 1230V1600H0Z','#a6c3b6')+Array.from({length:12},(_,i)=>p(`M${i%2?0:80} ${1250+i*25}Q400 ${1225+i*25} 970 ${1250+i*25}`,'none','#f6efd9',2)).join('');if(terrain==='volcano')s+=p('M80 1150L510 675L905 1150Z','#9c9e90')+p('M401 796L510 675L606 790L540 771L504 810L470 770Z','#eadbc4');return `<g opacity=".48">${s}</g>`;}
function foliage(accent){let s='';for(const [x,flip] of [[-35,1],[1035,-1]]){let plant='';for(let i=0;i<11;i++){const y=600-i*41;plant+=p(`M20 650Q45 ${y-15} ${95+i*9} ${y-100}`,'none',accent,3)+p(`M${70+i*5} ${y}Q${-20+i*5} ${y-140} ${125+i*8} ${y-90}Q${160+i*6} ${y-15} ${70+i*5} ${y}`,i%2?'#a4ac82':accent);}s+=`<g transform="translate(${x} 0) scale(${flip} 1)" opacity=".9">${plant}</g>`;}return s;}
function cloud(){return `<g fill="#fffaf0" opacity=".72">${p('M-30 140Q10 61 123 91Q180 8 263 76Q350 40 420 125Q510 94 560 154Z','#fffaf0')}${p('M590 62Q650 -15 722 32Q800 -40 878 26Q960 -2 1040 84Z','#fffaf0')}</g>`;}
function render(file,content){fs.writeFileSync(file+'.svg',content);const png=new Resvg(content).render().asPng();fs.writeFileSync(file+'.png',png);}
regions.forEach(([id,label,type,accent,paper,terrain],i)=>{
 const dir=path.join(out,id);fs.mkdirSync(dir,{recursive:true});
 const sky=rect(0,0,1000,1600,'url(#sky)')+landscape(terrain,accent);
 const art=landmark(type);
 render(path.join(dir,'sky'),svg(sky,1000,1600,paper,accent));
 render(path.join(dir,'landmark'),svg(art,1000,600,paper,accent));
 render(path.join(dir,'foreground'),svg(foliage(accent),1000,650,paper,accent));
 render(path.join(dir,'clouds'),svg(cloud(),1000,240,paper,accent));
 render(path.join(dir,'poster'),svg(sky+group(0,940,1,art)+group(0,1010,1,foliage(accent))+group(0,65,1,cloud()),1000,1600,paper,accent));
 console.log(`${i+1}/38 ${id}: ${label}`);
});
fs.writeFileSync(path.join(out,'manifest.json'),JSON.stringify(regions.map(([id,label,type,accent,paper,terrain])=>({id,label,type,accent,paper,terrain})),null,2));
