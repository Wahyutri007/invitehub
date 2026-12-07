/* Capture the public demonstration, retaining each theme's actual markup and CSS.
 * No source JavaScript, trackers, credentials or submission endpoints are shipped.
 * Re-run with --refresh to fetch the source HTML again. Assets are content addressed.
 */
const fs = require('node:fs');
const path = require('node:path');
const crypto = require('node:crypto');
const { chromium } = require('../storage/app/visual-tools/node_modules/playwright');
const root = path.resolve(__dirname, '..');
const output = path.join(root, 'resources/catalog/indoinvite/previews');
const assets = path.join(root, 'public/assets/templates/indoinvite');
const cache = path.join(root, 'storage/app/indoinvite-research/source-html');
for (const dir of [output, assets, cache]) fs.mkdirSync(dir, {recursive: true});
const inventory = JSON.parse(fs.readFileSync(path.join(root, 'docs/references/indoinvite-catalog-2026-12-02.json'))).templates;
const manifestPath = path.join(output, 'assets.json');
const manifest = fs.existsSync(manifestPath) ? JSON.parse(fs.readFileSync(manifestPath)) : {};
const pending = new Map();
const allowed = new Set(['indoinvite.com', 'cdn.indoinvite.com', 'fonts.googleapis.com', 'fonts.gstatic.com', 'fonts.cdnfonts.com', 'cdn.jsdelivr.net', 'unpkg.com', 'viding.co']);
const failures = new Map();
const ua = 'Mozilla/5.0 Chrome/131.0.0.0 Safari/537.36';

function selectEntries(catalog, offset=0, count=20) {
  if(!Number.isInteger(offset) || offset<0 || !Number.isInteger(count) || count<1 || count>50 || offset+count>catalog.length)throw Error('Use: node scripts/capture-source-previews.cjs OFFSET [1..50]');
  return catalog.slice(offset,offset+count);
}

async function download(url, css = false) {
  if (url.startsWith('data:') || url.startsWith('#')) return url;
  const parsed = new URL(url);
  if (parsed.protocol !== 'https:' || !allowed.has(parsed.hostname)) throw Error(`Unexpected asset host: ${url}`);
  if (manifest[url] && fs.existsSync(path.join(root, 'public', manifest[url].path))) return '/' + manifest[url].path;
  if (pending.has(url)) return pending.get(url);
  const promise = (async () => {
    let response;
    for (let attempt = 0; attempt < 3; attempt++) {
      try {
        let destination=url;
        for(let redirects=0;redirects<=4;redirects++) {
          const target=new URL(destination);
          if(target.protocol!=='https:' || !allowed.has(target.hostname))throw Error(`Unexpected redirect host: ${destination}`);
          response = await fetch(destination, {signal: AbortSignal.timeout(45000), headers: {'User-Agent': ua}, redirect: 'manual'});
          if(![301,302,303,307,308].includes(response.status))break;
          const location=response.headers.get('location');
          await response.body?.cancel();
          if(!location || redirects===4)throw Error(`Asset redirect limit: ${url}`);
          destination=new URL(location,destination).href;
        }
        if (response.ok) break;
        if (response.status === 404) break;
      } catch (error) { if (attempt === 2) throw error; }
    }
    if (!response?.ok) throw Error(`HTTP ${response?.status} ${url}`);
    let data = Buffer.from(await response.arrayBuffer());
    const type = response.headers.get('content-type') || '';
    css ||= type.includes('text/css');
    if (type.includes('text/html')) throw Error(`HTML returned for asset: ${url}`);
    if (css) data = Buffer.from(await localizeCss(data.toString(), response.url || url));
    const ext = css ? '.css' : type.includes('woff2') ? '.woff2' : type.includes('woff') ? '.woff' : path.extname(parsed.pathname).match(/^\.[a-z0-9]{2,5}$/i)?.[0] || '.bin';
    const name = crypto.createHash('sha256').update(data).digest('hex').slice(0, 24) + ext;
    const relative = 'assets/templates/indoinvite/' + name;
    fs.writeFileSync(path.join(root, 'public', relative), data);
    manifest[url] = {path: relative, sha256: crypto.createHash('sha256').update(data).digest('hex'), bytes: data.length};
    return '/' + relative;
  })();
  pending.set(url, promise);
  try { return await promise; } finally { pending.delete(url); }
}

async function localizeCss(css, base) {
  const refs = [...css.matchAll(/url\(\s*(['"]?)(.*?)\1\s*\)/g)];
  for (const ref of refs) {
    if (!ref[2] || /^(data:|#)/.test(ref[2])) continue;
    const value = ref[2].replaceAll('&quot;', '"').replaceAll('&amp;', '&').replace(/^['"]|['"]$/g, '');
    if (value.startsWith('/assets/templates/indoinvite/')) continue;
    if (value === 'null' || value === 'undefined') { css = css.replaceAll(ref[0], 'none'); continue; }
    let url = new URL(value, base).href;
    if (url === 'http://127.0.0.1:8000/nikah/template/royal/royal-primary/back.webp') url = 'https://indoinvite.com/nikah/template/royal/royal-primary/back.webp';
    let local;
    try { local = await download(url); }
    catch (error) { failures.set(url, error.message); local = 'data:,'; }
    css = css.replaceAll(ref[0], `url(${local})`);
  }
  // @import is present in a few font stylesheets.
  for (const ref of [...css.matchAll(/@import\s+['"]([^'"]+)['"]\s*;/g)]) {
    const url = new URL(ref[1], base).href;
    try { css = css.replaceAll(ref[0], `@import url("${await download(url, true)}");`); }
    catch (error) { failures.set(url, error.message); css = css.replaceAll(ref[0], ''); }
  }
  return css;
}

async function extract(page, html, sourceUrl) {
  await page.setContent(html, {waitUntil: 'domcontentloaded'});
  return page.evaluate(sourceUrl => {
    const absolute = value => { try { return new URL(value, sourceUrl).href; } catch { return ''; } };
    const sheets = [...document.querySelectorAll('style,link[rel="stylesheet"]')].map(n => n.tagName === 'STYLE' ? {text: n.textContent} : {url: absolute(n.getAttribute('href'))});
    const opening = document.querySelector('#btn_open,#btn-envelope') || [...document.querySelectorAll('button,a')].find(n => /Buka (Sampul|Undangan)/i.test(n.textContent));
    if (!opening) throw Error('Source opening control missing');
    let cover = opening.closest('.awal,.awal1,.cover-section,.cover-page,#cover');
    if (!cover) throw Error('Source cover structure unsupported');
    const slidesRoot = cover.closest('.pages1');
    const sourceRoot = slidesRoot || cover.closest('.mob-con') || document.body;
    while (cover.parentElement && cover.parentElement !== sourceRoot) cover = cover.parentElement;
    const siblings = [];
    for (let node = cover.nextElementSibling; node && node.id !== 'menu_id'; node = node.nextElementSibling) {
      if (!['STYLE','SCRIPT','LINK'].includes(node.tagName) && !node.matches('.fh5co-loader')) siblings.push(node);
    }
    const content = document.createElement('div');
    content.style.display = 'contents';
    content.append(...siblings);
    if (!content.childElementCount) throw Error('Source content missing');
    cover.setAttribute('data-source-cover', '');
    opening.setAttribute('data-open-invite', '');
    content.setAttribute('data-source-content', '');
    const menu = document.querySelector('#menu_id');
    const audio = content.querySelector('#playAudio') || document.querySelector('#playAudio');
    let wrapper = document.createElement('main');
    wrapper.className = cover.parentElement.className;
    wrapper.id = cover.parentElement.id;
    wrapper.setAttribute('data-invite-preview-root', '');
    wrapper.append(cover, content);
    if (menu) wrapper.append(menu);
    if (audio && !wrapper.contains(audio)) wrapper.append(audio);
    // Slide themes keep their detail content in JSON string arguments, not DOM sections.
    // Decode that literal as data; never evaluate source JavaScript.
    for (const [index, button] of [...wrapper.querySelectorAll('[onclick]')].entries()) {
      const match = (button.getAttribute('onclick') || '').match(/^\s*openPopupSlide\(\s*'([^']*)'\s*,\s*("(?:\\.|[^"\\])*")\s*\)\s*;?\s*$/s);
      if (!match) continue;
      const html = JSON.parse(match[2]);
      const dialog = document.createElement('dialog');
      dialog.id = `source-detail-${index}`;
      dialog.className = 'source-detail-dialog';
      dialog.setAttribute('aria-label',match[1]);
      const type = /gallery/i.test(match[1]) ? 'gallery' : /story/i.test(match[1]) ? 'story' : /susunan/i.test(match[1]) ? 'schedule' : /rekening|hadiah/i.test(match[1]) ? 'gifts' : /kehadiran/i.test(match[1]) ? 'rsvp' : '';
      dialog.dataset.sourceDetail = type;
      const close = document.createElement('button');
      close.type = 'button'; close.textContent = '×'; close.setAttribute('aria-label','Tutup'); close.dataset.sourceDetailClose = '';
      const body = document.createElement('div');
      body.dataset.sourceDetailBody = type;
      body.innerHTML = html;
      body.querySelectorAll('style').forEach(style => sheets.push({text:style.textContent}));
      dialog.append(close,body);
      wrapper.append(dialog);
      button.dataset.sourceDialog = dialog.id;
    }
    if (slidesRoot) {
      wrapper.setAttribute('data-source-slides','');
      const outer = document.createElement('main');
      outer.className = 'container1 mob-con';
      outer.append(wrapper);
      wrapper = outer;
    }
    const musicUrl = audio?.querySelector('source')?.getAttribute('src') || audio?.getAttribute('src') || '';
    wrapper.querySelectorAll('script,style,link,iframe,object,embed,base,noscript,input[type="hidden"],#playAudioS,#head_buat,#kado-modal,#gift-modal,#login,#data-pernikahan,#img-kado-buka,#tombol-kado-2-nde,[onclick="openShop()"]:not(div)').forEach(n => n.remove());
    const resources = [];
    for (const node of [wrapper, ...wrapper.querySelectorAll('*')]) {
      const action = node.getAttribute('onclick') || '';
      const knownAction = action.match(/^\s*(scrollToHome|scrollToUcapan|scrollToGalery|scrollToMap|playMusik|playMusic|muteMusic|next|prev)\s*\(/)?.[1];
      if (knownAction) node.setAttribute('data-source-action', knownAction);
      if (/copy|salin/i.test(action)) node.setAttribute('data-source-copy', '');
      for (const attr of [...node.attributes]) {
        if (/^on/i.test(attr.name) || ['srcdoc','integrity','crossorigin','nonce','action','formaction','autoplay','srcset'].includes(attr.name)) node.removeAttribute(attr.name);
      }
      if (node.matches('img,source,audio,video')) {
        if (node.getAttribute('data-src')) {
          node.setAttribute('src', node.getAttribute('data-src'));
          node.removeAttribute('data-src');
        }
        for (const attr of ['src','poster']) {
          const value = node.getAttribute(attr);
          if (value) { const url = absolute(value); node.setAttribute(attr, url); resources.push(url); }
        }
        if (node.tagName === 'IMG') node.setAttribute('loading','lazy');
      }
      if (node.hasAttribute('href')) {
        const href = node.getAttribute('href');
        // Keep local section navigation and public maps/calendar links only.
        if (href.startsWith('#')) continue;
        if (/^https:\/\/(maps\.app\.goo\.gl|goo\.gl\/maps|maps\.google\.com|www\.google\.com\/maps|calendar\.google\.com)/.test(href)) {
          node.setAttribute('target', '_blank'); node.setAttribute('rel','noopener noreferrer');
        } else node.setAttribute('href', '#');
      }
    }
    wrapper.querySelectorAll('audio').forEach(n => { n.setAttribute('preload','none'); n.setAttribute('loop',''); });
    const comments = document.createTreeWalker(wrapper, NodeFilter.SHOW_COMMENT);
    const removeComments=[];while(comments.nextNode())removeComments.push(comments.currentNode);
    removeComments.forEach(n=>n.remove());
    wrapper.querySelectorAll('form').forEach(n => { n.setAttribute('data-preview-form',''); n.removeAttribute('method'); });
    const datePart = text => /^\d{4}$/.test(text) ? 'year'
      : /^\d{1,2}(?:\s*-\s*\d{1,2})?$/.test(text) ? 'day'
      : /^(Januari|Februari|Maret|April|Mei|Juni|Juli|Agustus|September|Oktober|November|Desember)$/i.test(text) ? 'month'
      : /^(Senin|Selasa|Rabu|Kamis|Jumat|Sabtu|Minggu|Anggara)$/i.test(text) ? 'weekday'
      : /^\d{1,2}(?:\s*-\s*\d{1,2})?\s*[./-]\s*\d{1,2}\s*[./-]\s*\d{4}$/.test(text) ? 'numeric'
      : /\b(?:Januari|Februari|Maret|April|Mei|Juni|Juli|Agustus|September|Oktober|November|Desember)\b.*\b\d{4}\b/i.test(text) ? 'full' : '';
    for (const card of wrapper.querySelectorAll('.data_acara_cli')) {
      const descendants = [...card.querySelectorAll('*')];
      const title = descendants.find(n=>/^ac\d+-(?:h1|nma)-id1$/.test(n.id))
        || descendants.filter(n=>/^(Resepsi Pernikahan|Akad Pernikahan|Makan Malam)$/.test(n.textContent.trim())).sort((a,b)=>a.querySelectorAll('*').length-b.querySelectorAll('*').length)[0];
      title?.setAttribute('data-source-event-field','title');
      for (const node of descendants) {
        if (node===title || node.matches('a,button,svg,svg *')) continue;
        const text=node.textContent.trim();
        if (node.matches('.custom_time1,.custom_time2,.custom_time3,.jam_acara') || /^ac\d+-(?:jam-id1|h3-id5|p-id2)$/.test(node.id)) node.dataset.sourceEventField='time';
        else if (/^(?:ac\d+-(?:h3-id6|p-id3|almt-id1)|alamat-acara\d+)$/.test(node.id) || node.matches('.alamat_acara')) node.dataset.sourceEventField='location';
        else if (text && ![...node.children].some(child=>datePart(child.textContent.trim()))) {
          const part=datePart(text); if(part)node.dataset.sourceEventDate=part;
        }
      }
    }
    for(const node of wrapper.querySelectorAll('.sd-hari,.sd-tgl,.sd-bulan,.sd-tahun')) {
      node.dataset.sourceEventDate=datePart(node.textContent.trim());
    }
    for (const node of wrapper.querySelectorAll('h1,h2,h3,h4,h5,h6,p,span,div,b,strong')) {
      if (node.closest('.data_acara_cli,form')) continue;
      const part=datePart(node.textContent.trim());
      if (['full','numeric'].includes(part) && ![...node.children].some(child=>['full','numeric'].includes(datePart(child.textContent.trim())))) node.dataset.sourceEventDate=part;
    }
    // Personal greeting and publicly displayed sample content remain exactly as shown.
    const text = [...content.querySelectorAll('h1,h2,h3,p')].map(n => n.textContent.trim()).filter(Boolean);
    return {sheets, body: wrapper.outerHTML, resources: [...new Set(resources)], musicUrl: absolute(musicUrl), text, title: document.title};
  }, sourceUrl);
}

async function main() {
  const range=process.argv.slice(2).filter(arg=>!arg.startsWith('--'));
  const catalogArgument=process.argv.find(arg=>arg.startsWith('--catalog='));
  const catalog=catalogArgument ? JSON.parse(fs.readFileSync(path.resolve(catalogArgument.slice('--catalog='.length)))).templates : inventory;
  const selected=selectEntries(catalog,Number(range[0]??0),Number(range[1]??20));
  const browser = await chromium.launch({executablePath: process.env.CHROME_PATH || 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: true});
  const context = await browser.newContext({javaScriptEnabled: false});
  await context.route('**/*', route => route.request().isNavigationRequest() ? route.continue() : route.abort());
  const entries = process.argv.includes('--first') ? selected.slice(0,1) : selected;
  try {
    for (const entry of entries) {
      const rawPath = path.join(cache, `${entry.event_type ? entry.event_type+'-' : ''}${entry.source_id}.html`);
      const page = await context.newPage();
      let data;
      try {
        if (!fs.existsSync(rawPath) || process.argv.includes('--refresh')) {
          const response=await page.goto(entry.preview_url,{waitUntil:'domcontentloaded',timeout:45000});
          if(!response.ok())throw Error(`${entry.source_id}: HTTP ${response.status()}`);
          fs.writeFileSync(rawPath,await page.content());
        }
        data = await extract(page, fs.readFileSync(rawPath,'utf8'), entry.preview_url);
      } finally { await page.close(); }
      if(entry.demo_primary_name && !data.title.replace(/\s+/g,' ').includes(entry.demo_primary_name))throw Error(`${entry.source_id}: source identity did not match the selected event`);
      let head = '';
      for (const sheet of data.sheets) {
        if (sheet.text) head += '<style>' + await localizeCss(sheet.text, entry.preview_url) + '</style>\n';
        else {
          try { head += `<link rel="stylesheet" href="${await download(sheet.url, true)}">\n`; }
          catch (error) { failures.set(sheet.url, error.message); }
        }
      }
      for (let offset=0; offset<data.resources.length; offset+=6) {
        await Promise.all(data.resources.slice(offset,offset+6).map(async url => {
          let local;
          try { local = await download(url); }
          catch (error) {
            // This logo is already missing (404) in the public demonstration.
            const missingBank = ({
              'https://indoinvite.com/nikah/bank/mestika.png': 'Mestika',
              'https://cdn.indoinvite.com/indoinvite-staging/indoinvite-staging/nikah/bank/sinarmas.webp': 'Sinarmas',
            })[url];
            if (!missingBank) throw error;
            failures.set(url, error.message);
            local = `data:image/svg+xml,%3Csvg xmlns="http://www.w3.org/2000/svg" width="140" height="32"%3E%3Ctext x="0" y="22" font-size="18"%3E${missingBank}%3C/text%3E%3C/svg%3E`;
            local = local.replaceAll('"', '%22');
          }
          data.body = data.body.replaceAll(url.replaceAll('&','&amp;'), local).replaceAll(url, local);
        }));
      }
      data.body = await localizeCss(data.body, entry.preview_url);
      const sourceHtml=fs.readFileSync(rawPath,'utf8');
      const countdown=sourceHtml.match(/simplyCountdown\([^,]+,\s*\{\s*year:\s*(\d{4}),\s*month:\s*(\d+),\s*day:\s*(\d+),[\s\S]*?hours:\s*(\d+),[\s\S]*?minutes:\s*(\d+)/);
      const document = {source_id: entry.source_id, name: entry.name, source_url: entry.preview_url,
        captured_at: new Date().toISOString(), title: data.title, head, body: data.body, text: data.text,
        music: await download(data.musicUrl), stylesheet_failures: [...failures.keys()]};
      if(entry.event_type)document.event_type=entry.event_type;
      if(entry.demo_primary_name)document.demo_primary_name=entry.demo_primary_name;
      if(countdown)document.countdown=`${countdown[1]}-${countdown[2].padStart(2,'0')}-${countdown[3].padStart(2,'0')}T${countdown[4].padStart(2,'0')}:${countdown[5].padStart(2,'0')}:00+07:00`;
      document.demo_photos = Object.entries(manifest).filter(([url, asset]) => /\/upload\/(?!media\/|produk\/)/.test(url) && (head+data.body).includes('/'+asset.path)).map(([,asset])=>'/'+asset.path);
      fs.writeFileSync(path.join(output, `${entry.source_id}.json`), JSON.stringify(document,null,2)+'\n');
      fs.writeFileSync(manifestPath, JSON.stringify(manifest,null,2)+'\n');
      console.log(`${entry.source_id} ${entry.name}: ${data.text.length} source text blocks, ${data.resources.length} media`);
    }
  } finally {
    fs.writeFileSync(manifestPath, JSON.stringify(manifest,null,2)+'\n');
    fs.writeFileSync(path.join(cache,'stylesheet-failures.json'), JSON.stringify([...failures],null,2));
    await browser.close();
  }
}
if (require.main === module) main().catch(error => {console.error(error);process.exitCode=1;});
module.exports = {extract,selectEntries};
