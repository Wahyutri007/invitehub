// Capture public visual data only. No source scripts, forms, or demo guest data are imported.
const fs = require('node:fs');
const path = require('node:path');
const { chromium } = require('../storage/app/visual-tools/node_modules/playwright');

const start = Number(process.argv[2] || 0);
const size = Math.min(20, Number(process.argv[3] || 20));
if (!Number.isInteger(start) || start < 0 || !Number.isInteger(size) || size < 1) throw Error('Use: node scripts/capture-indoinvite.cjs OFFSET [1..20]');
const catalog = JSON.parse(fs.readFileSync('docs/references/indoinvite-catalog-2026-12-02.json', 'utf8'));
const out = path.resolve('storage/app/indoinvite-research/captures');
fs.mkdirSync(out, { recursive: true });

async function inspect(page) {
  return page.evaluate(() => {
    const urlOf = value => /url\(["']?([^"')]+)["']?\)/.exec(value || '')?.[1] || '';
    const art = url => /\/nikah\/template\/|\/upload\/media\//i.test(url) && !/\.(ttf|otf|woff2?)(\?|$)/i.test(url);
    const css = element => getComputedStyle(element);
    const rect = element => element.getBoundingClientRect();
    const button = document.querySelector('#btn_open, #btn-envelope') || [...document.querySelectorAll('button,a')].find(e => /Buka (Sampul|Undangan)/i.test(e.textContent));
    if (!button) throw Error('Opening button not found');
    let cover = button.closest('.awal, .cover-section, .cover-page, #cover');
    if (!cover) {
      cover = button;
      while (cover.parentElement && (rect(cover).height < innerHeight * .8 || rect(cover).width < innerWidth * .8)) cover = cover.parentElement;
    }
    const opaque = value => value && !/rgba\([^)]*,\s*0\)$/.test(value) && value !== 'transparent';
    const color = element => {
      for (let node = element; node; node = node.parentElement) if (opaque(css(node).backgroundColor)) return css(node).backgroundColor;
      return 'rgb(255,255,255)';
    };
    const describe = (element, type) => {
      const box = rect(element);
      const descendants = [element, ...element.querySelectorAll('*')];
      const backgrounds = descendants.map(node => ({ node, url: urlOf(css(node).backgroundImage), box: rect(node) }))
        .filter(item => art(item.url) && item.box.width > 200 && item.box.height > 200);
      let background = backgrounds.sort((a, b) => b.box.width * b.box.height - a.box.width * a.box.height)[0]?.url || '';
      if (!background) {
        for (let node = element.parentElement; node; node = node.parentElement) {
          const url = urlOf(css(node).backgroundImage);
          if (art(url)) { background = url; break; }
        }
      }
      const layers = descendants.filter(node => node.tagName === 'IMG' && art(node.currentSrc || node.src))
        .filter(node => rect(node).width > 16 && rect(node).height > 16)
        .filter(node => !/sampul.frame|foto-(pria|wanita)-frame|border/i.test(node.className + node.id))
        .map(node => {
          const s = css(node), r = rect(node);
          const matrix = s.transform === 'none' ? null : new DOMMatrix(s.transform);
          return {
            source_url: node.currentSrc || node.src,
            x: +((r.x - box.x + r.width / 2) / box.width * 100).toFixed(3),
            y: +((r.y - box.y + r.height / 2) / box.height * 100).toFixed(3),
            width: +(r.width / box.width * 100).toFixed(3),
            opacity: Number(s.opacity),
            rotation: matrix && matrix.a >= 0 ? Math.round(Math.atan2(matrix.b, matrix.a) * 180 / Math.PI) : 0,
            flipX: Boolean(matrix && matrix.a < 0),
            animation: /goyang|sway|swing/i.test(node.className) ? 'sway' : 'none',
            zIndex: 2,
          };
        }).filter(layer => layer.x >= -20 && layer.x <= 120 && layer.y >= -20 && layer.y <= 120).slice(0, 24);
      const headings = [...element.querySelectorAll('h1,h2,.cover-title')].filter(node => rect(node).width > 0);
      const heading = headings.sort((a,b) => parseFloat(css(b).fontSize) - parseFloat(css(a).fontSize))[0] || element;
      const body = element.querySelector('p') || element;
      const photo = descendants.find(node => {
        const r = rect(node);
        return /\/upload\/(?!media\/)/.test(urlOf(css(node).backgroundImage) || node.src || '')
          && r.width > 32 && r.height > 32 && r.width < box.width * .9 && r.height < box.height * .8;
      });
      const geometry = node => {
        const r=rect(node), s=css(node);
        return {x: +(r.x-box.x).toFixed(2), y: +(r.y-box.y).toFixed(2), width:+r.width.toFixed(2), height:+r.height.toFixed(2),
          radius:s.borderRadius, border:s.border, object_fit:s.objectFit, object_position:s.objectPosition,
          font:s.fontFamily, font_size:parseFloat(s.fontSize), line_height:parseFloat(s.lineHeight)||parseFloat(s.fontSize)*1.4,
          color:s.color, weight:s.fontWeight, text_align:s.textAlign, background:s.backgroundColor};
      };
      const frame = element.querySelector('img.c-sampul-frame,img.foto-pria-frame,img.foto-wanita-frame,img[id*="border"],img[class*="sampul-frame"]');
      const portraitFrame=frame&&art(frame.currentSrc||frame.src)?{...geometry(frame),source_url:frame.currentSrc||frame.src}:null;
      const names=element.querySelector('.panggilan_mempelai_cli h1,h1.panggilan_mempelai_cli,.nama_acara_cli h1,h1.nama_acara_cli,.cover-title')||headings[0];
      const textNode = pattern => [...element.querySelectorAll('h1,h2,h3,p,span,div,a')].filter(n=>rect(n).width>0&&pattern.test(n.textContent.trim())&&n.textContent.trim().length<350).sort((a,b)=>a.textContent.length-b.textContent.length)[0];
      const coverTitle=element.querySelector('h3')||textNode(/^(THE WEDDING OF|Happy Wedding)$/i);
      const sourceSelector=[...element.classList].find(name=>/^(?:[a-z]+-section|box-\d+|box-akhir|awal)$/.test(name));
      const composition={width:box.width,height:box.height};
      if(names)composition.names=geometry(names);
      if(photo)composition.photo=geometry(photo);
      if(coverTitle&&coverTitle!==names)composition.eyebrow=geometry(coverTitle);
      if(type==='cover')composition.button=geometry(button);
      for(const [key,node] of Object.entries({
        description:type==='cover'?textNode(/^Tanpa Mengurangi Rasa Hormat/i):null,
        guest:type==='cover'?textNode(/^Kepada(?:\s|$)/i):null,
        countdown:element.querySelector('.simply-countdown,.countdown-wrapper,.countdown'),
        calendar:[...element.querySelectorAll('a')].find(n=>/Save To Calendar/i.test(n.textContent)),
        quote:element.querySelector('.ayat_cli,.quote_cli,.quotes_cli')||textNode(/^(Dan di antara|Di antara tanda)/i),
        thanks:type==='footer'?textNode(/^Terima\s?kasih$/i):null,
      })) if(node)composition[key]=geometry(node);
      const profiles=['pria','wanita'].map((sex,index)=>{
        const info=element.querySelector(`.data_${sex}_cli`);
        if(!info)return null;
        const portrait=element.querySelector(`.foto-${sex},.foto_${sex},[id="foto-${sex}"]`)||descendants.find(n=>new RegExp(`foto.?${sex}`).test(n.className||'')&&/\/upload\/(?!media\/)/.test(urlOf(css(n).backgroundImage)||n.src||''));
        const photoFrame=element.querySelector(`img.foto-${sex}-frame`);
        return {role:index?'bride':'groom',name:info.querySelector('h1,h2')?geometry(info.querySelector('h1,h2')):null,
          photo:portrait?geometry(portrait):null,frame:photoFrame&&art(photoFrame.currentSrc||photoFrame.src)?{...geometry(photoFrame),source_url:photoFrame.currentSrc||photoFrame.src}:null};
      }).filter(Boolean);
      const semanticTitle = {events:'.c-acara-nm',rsvp:'.fh5co-heading-c h2',gifts:'.titip_hadiah_cli h1,h1.titip_hadiah_cli',schedule:'.susunan_acara_cli h1'}[type];
      const titleText=(type==='cover'?coverTitle:semanticTitle?element.querySelector(semanticTitle)||headings[0]:headings[0])?.textContent.trim()||'';
      return {
        source_selector:sourceSelector?'.'+sourceSelector:element.id?'#'+element.id:element.tagName.toLowerCase(),
        source_title: /Justin|Sisca|Groom|Bride/i.test(titleText)?'':titleText.slice(0,120),
        composition, portrait_frame:portraitFrame, profiles,
        background_url: background, background_color: color(element), text_color: css(body).color,
        photo_background: !background && descendants.some(node => /\/upload\/(?!media\/)/.test(urlOf(css(node).backgroundImage) || node.src || '') && rect(node).width > box.width * .7 && rect(node).height > 250),
        heading_color: css(heading).color, title_font: css(heading).fontFamily, body_font: css(body).fontFamily,
        title_size: parseFloat(css(heading).fontSize), layers,
        photo: photo ? { width: Math.round(rect(photo).width), height: Math.round(rect(photo).height), radius: css(photo).borderRadius } : null,
      };
    };
    const sectionAncestor = node => {
      if(!node)return null;
      const explicit=node.closest('section,.header-section,.couple-section,.acara-section,.story-section,.venue-section,.rsvp-section,.thank-section,.box-akhir,.box-1,.box-2,.box-3,.box-4,.box-5,.box-6,.swiper-slide,.splide__slide');
      if(explicit&&explicit!==cover&&rect(explicit).width>200)return explicit;
      while(node.parentElement&&node.parentElement!==document.body&&(rect(node).height<250||rect(node).width<innerWidth*.8))node=node.parentElement;
      return node;
    };
    const region = (selector,pattern) => sectionAncestor(document.querySelector(selector)||[...document.querySelectorAll('h1,h2,h3')].find(e=>pattern.test(e.textContent)&&rect(e).width>0));
    const regions = {
      cover,
      intro: document.querySelector('.header-section,.box-1'),
      couple: region('.data_pria_cli,.data_wanita_cli', /Tobias Justin|Sisca Chol|Mempelai/),
      events: region('.data_acara_cli,.c-acara-nm', /Save The Date|Resepsi Pernikahan/),
      story: document.querySelector('#c-story-id,.story_cli'),
      gallery: document.querySelector('#c-galery-id,.galery_cli'),
      schedule: document.querySelector('.susunan_acara_cli'),
      rsvp: document.querySelector('#c-kehadiran-id,.kehadiran_cli')||region('.rsvp-section', /Kehadiran/),
      gifts: region('.titip_hadiah_cli,#c-rekening-id', /Titip Hadiah|Wedding Gift/),
      footer: document.querySelector('.thank-section,.box-akhir')||region('.closing-section', /^Terima\s?kasih$/i),
    };
    if(!regions.footer){
      const last=[...document.querySelectorAll('.box-6')].filter(n=>!n.querySelector('#c-kehadiran-id,.kehadiran_cli'));
      regions.footer=last.at(-1)||null;
    }
    const entries=Object.entries(regions).filter(([,node])=>node&&rect(node).width>0);
    const sections = Object.fromEntries(entries.map(([type,node])=>[type,describe(node,type)]));
    const section_order=entries.sort(([a,na],[b,nb])=>a==='cover'?-1:b==='cover'?1:na===nb?0:na.compareDocumentPosition(nb)&Node.DOCUMENT_POSITION_FOLLOWING?-1:1).map(([type])=>type);
    const usedFonts = new Set(Object.values(sections).flatMap(section => [section.title_font, section.body_font]).map(font=>font.split(',')[0].trim().replace(/["']/g,'')));
    const fonts = [];
    const scan = rules => { for (const rule of rules) {
      if (rule.type === CSSRule.FONT_FACE_RULE) {
        const family = rule.style.getPropertyValue('font-family').replace(/["']/g,'').trim();
        const source = urlOf(rule.style.getPropertyValue('src'));
        if (usedFonts.has(family) && source) fonts.push({family, source_url: new URL(source,location.href).href});
      }
    }};
    for (const sheet of document.styleSheets) { try { scan(sheet.cssRules); } catch {} }
    return {sections, section_order, accent_color: css(button).backgroundColor, fonts, used_fonts: [...usedFonts], viewport: {width:innerWidth,height:innerHeight}};
  });
}

if (require.main === module) (async () => {
  const browser = await chromium.launch({executablePath:'C:/Program Files/Google/Chrome/Application/chrome.exe',headless:true});
  try {
    const context = await browser.newContext({viewport:{width:390,height:844},deviceScaleFactor:1});
    // Avoid unrelated purchases, trackers, video players and analytics while inspecting designs.
    await context.route('**/*',route => {
      const request=route.request();
      if (request.isNavigationRequest() && request.frame().parentFrame()) return route.abort();
      if (/google-analytics|googletagmanager|facebook\.net|doubleclick|tiktok|hotjar/.test(request.url())) return route.abort();
      return route.continue();
    });
    for (const entry of catalog.templates.slice(start,start+size)) {
      const destination=path.join(out,`${entry.source_id}.json`);
      if (fs.existsSync(destination) && !process.argv.includes('--refresh')) { console.log(`${entry.source_id} cached`); continue; }
      const page=await context.newPage();
      try {
        // Source pages may keep DOMContentLoaded waiting on unrelated third-party scripts.
        await page.goto(entry.preview_url,{waitUntil:'commit',timeout:45000});
        await page.waitForFunction(()=>document.querySelector('#btn_open,#btn-envelope') || [...document.querySelectorAll('button,a')].some(e=>/Buka (Sampul|Undangan)/i.test(e.textContent)),null,{timeout:20000});
        await page.waitForLoadState('load',{timeout:20000}).catch(()=>{});
        await Promise.race([page.evaluate(()=>document.fonts.ready),new Promise(resolve=>setTimeout(resolve,8000))]);
        await page.addStyleTag({content:'*,*::before,*::after{animation:none!important;transition:none!important}[data-aos]{opacity:1!important;transform:none!important}'});
        await page.evaluate(async()=>{
          const root=document.querySelector('.awal,.cover-section')||document.body;
          await Promise.race([
            Promise.all([...root.querySelectorAll('img')].map(img=>{img.loading='eager';return img.decode().catch(()=>{});})),
            new Promise(resolve=>setTimeout(resolve,12000)),
          ]);
        });
        await page.evaluate(()=>{document.querySelectorAll('audio,video').forEach(e=>e.pause());});
        const tip=page.getByRole('button',{name:'OK',exact:true});
        if (await tip.isVisible().catch(()=>false)) await tip.click({timeout:2000}).catch(()=>{});
        const data=await inspect(page);
        if (!data.sections.cover.background_url && !data.sections.cover.layers.length && !data.sections.cover.photo_background) throw Error('Cover has no captured artwork');
        fs.writeFileSync(destination,JSON.stringify({...entry,...data},null,2)+'\n');
        // Record the visual composition; screenshots stay outside the shipped application.
        await page.screenshot({path:path.join(out,`${entry.source_id}.png`),timeout:15000}).catch(()=>{});
        console.log(`${entry.source_id} ${entry.name}: ${Object.keys(data.sections).length} sections, ${data.sections.cover.layers.length} cover layers`);
      } catch(error) { console.error(`${entry.source_id} FAILED: ${error.message.split('\n')[0]}`); process.exitCode=1; }
      finally { await page.close(); }
    }
  } finally { await browser.close(); }
})().catch(error=>{console.error(error);process.exitCode=1;});

module.exports = { inspect };
