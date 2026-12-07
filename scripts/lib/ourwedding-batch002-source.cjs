const fs = require('node:fs');
const path = require('node:path');
const {execFile} = require('node:child_process');
const {promisify} = require('node:util');
const run = promisify(execFile);
const work = path.resolve(__dirname, '../../storage/app/ourwedding-research/batch-002');

async function prepare(page, entry) {
  const catalog = JSON.parse(fs.readFileSync(path.join(work, 'catalog.json'), 'utf8').replace(/^\uFEFF/, ''));
  const item = catalog.find(x => x._id === entry.remote_id);
  if (!item.is_dynamic_sub) {
    await page.locator('.main-page #coupleProfile').waitFor({state: 'attached', timeout: 60000});
    return;
  }
  const file = path.join(work, entry.source_id + '-schema.json');
  let response;
  try { response = JSON.parse(fs.readFileSync(file, 'utf8')); } catch {}
  if (!response?.data?.layout_schema?.content?.length) {
    const temporary = file + '.partial';
    await run('curl.exe', ['--ssl-revoke-best-effort', '-L', '--max-time', '60', '-sS', '-A', 'Mozilla/5.0', 'https://api.our-wedding.link/subpreset/' + entry.remote_id, '-o', temporary], {windowsHide: true});
    response = JSON.parse(fs.readFileSync(temporary, 'utf8'));
    if (!response.data?.layout_schema?.content?.length) throw Error('Public schema missing');
    fs.renameSync(temporary, file);
  }
  if (!response.data?.layout_schema?.content?.length) throw Error('Public schema missing');
  await page.waitForFunction(() => document.querySelector('.dynamic-layout')?.__vue__, {timeout: 60000});
  await page.route('**/subpreset/' + entry.remote_id + '**', route => route.fulfill({status: 200, contentType: 'application/json', body: JSON.stringify(response)}));
  await page.evaluate(async ({id, data}) => {
    const component = document.querySelector('.dynamic-layout').__vue__;
    component.$route.query.sub_id = id;
    await Promise.race([component.loadSchema(), new Promise(resolve => setTimeout(resolve, 6000))]);
    if (!component.schema?.content?.length) {
      component.schema = data.layout_schema;
      component.custom_css = data.css || '';
    }
    component.loading = false;
    component.preloading = false;
    // Capture complete sections together; local navigation is supplied by this application.
    if (component.animOn) Object.defineProperty(component, 'animOn', {value: false, configurable: true});
    if (component.onePageOn) Object.defineProperty(component, 'onePageOn', {value: false, configurable: true});
    await component.$nextTick();
  }, {id: entry.remote_id, data: response.data});
  try {
    await page.locator('.dl-col__content [data-type]').first().waitFor({state: 'attached', timeout: 15000});
  } catch (error) {
    const debug = await page.evaluate(() => {
      const c = document.querySelector('.dynamic-layout')?.__vue__;
      return {url: location.href, html: document.body.innerHTML, state: c ? {loading:c.loading,preloading:c.preloading,schema:c.schema,computed:Object.fromEntries(Object.keys(c.$options.computed || {}).map(k=>[k,typeof c[k]==='function'?'function':c[k]])),render:c.$options.render.toString()} : null};
    });
    fs.writeFileSync(path.join(work, entry.source_id+'-debug.json'), JSON.stringify(debug));
    throw error;
  }
}

async function extractLegacy(page) {
  return page.evaluate(() => {
    const original = document.querySelector('.main-page');
    if (!original) throw Error('Legacy source root missing');
    const fonts = [...new Set([...original.querySelectorAll('*')].map(n => getComputedStyle(n).fontFamily))];
    const sheets = [...document.styleSheets].map(sheet => {
      try {
        return {base: sheet.href || location.href, text: [...sheet.cssRules].filter(rule => rule.type !== 5 || fonts.some(f => f.includes(rule.style.fontFamily.replaceAll('"', '').replaceAll("'", '')))).map(rule => rule.cssText).join('\n')};
      } catch { return sheet.href ? {url: sheet.href} : null; }
    }).filter(Boolean);
    const clone = original.cloneNode(true);
    clone.dataset.invitePreviewRoot = '';
    clone.classList.add('ow-legacy', 'dynamic-layout', 'template-layout');
    const cover = clone.querySelector('#welcome');
    const content = clone.querySelector('#wrapperUndangan');
    if (!cover || !content) throw Error('Legacy cover/content missing');
    cover.dataset.sourceCover = '';
    content.dataset.sourceContent = '';
    cover.classList.add('dl-col__cover');
    content.classList.add('dl-col__content');
    clone.querySelector('.layout-cover')?.classList.add('dl-col');
    // Keep the cover outside the scrollable content, as in the dynamic source contract.
    content.parentNode.insertBefore(cover, content);
    const sections = {'.separatorQuotes': 'intro', '#quote': 'quote', '#coupleProfile': 'couple', '#galleries': 'gallery', '#weddingDetail': 'events', '#rsvp': 'rsvp', '#live': 'live', '#pay': 'gifts', '#wishes': 'comments', '#footer': 'footer'};
    for (const [selector, kind] of Object.entries(sections)) {
      const node = clone.querySelector(selector);
      if (node) node.dataset.sourceKind = kind;
    }
    const bind = (selector, template) => clone.querySelectorAll(selector).forEach(node => node.dataset.owText = template);
    for (const [sourceRole, role] of [['male', 'pria'], ['female', 'wanita']]) {
      bind('.couple_' + sourceRole + '_complete_name', '{{nama_' + role + '}}');
      bind('.couple_' + sourceRole + '_nick_name', '{{nama_panggilan_' + role + '}}');
      bind('.couple_' + sourceRole + '_father_full_name', '{{ayah_' + role + '}}');
      bind('.couple_' + sourceRole + '_mother_full_name', '{{ibu_' + role + '}}');
      clone.querySelectorAll('.' + sourceRole + ' .imgWrapper').forEach(n => n.dataset.owPhoto = sourceRole === 'male' ? 'groom' : 'bride');
      clone.querySelectorAll('.couple_' + sourceRole + '_child_number,.couple_' + sourceRole + '_info,.instagram-profil').forEach(n => n.dataset.owDemoOnly = '');
    }
    const couple = clone.querySelector('#coupleProfile');
    const name = role => couple?.querySelector('.couple_' + role + '_complete_name')?.textContent.trim() || (role === 'female' ? 'Adinda' : 'John');
    if (!cover.querySelector('h1,h2,h3,p')) {
      const overlay = cover.querySelector('.wrap-overlay') || cover;
      const title = document.createElement('div');
      title.className = 'ow-legacy-cover-text';
      title.innerHTML = '<p>The Wedding of</p><h1 data-ow-text="{{nama_panggilan_pria}} &amp; {{nama_panggilan_wanita}}"></h1>';
      title.querySelector('h1').textContent = name('male') + ' & ' + name('female');
      overlay.appendChild(title);
    }
    const opening = document.createElement('button');
    opening.type = 'button'; opening.dataset.openInvite = ''; opening.textContent = 'Buka Undangan'; opening.className = 'ow-legacy-open';
    (cover.querySelector('.ow-legacy-cover-text') || cover).appendChild(opening);
    const events = clone.querySelectorAll('.item-rundown');
    events.forEach((event, index) => {
      event.dataset.owDemoContent = '';
      for (const [selector, template] of Object.entries({'.schedule_title': `{{rd.${index}.title_schedule}}`, '.schedule_date': '{{tanggal_pernikahan}}', '.schedule_time': `{{rd.${index}.time:mulai}}`, '.schedule_address': '{{alamat}}'})) event.querySelectorAll(selector).forEach(n => n.dataset.owText = template);
    });
    bind('.date_wedding,.wedding_date', '{{tanggal_pernikahan}}');
    clone.querySelectorAll('#adressWrapper p').forEach(n => n.dataset.owText = '{{alamat}}');
    clone.querySelectorAll('#adressWrapper a,.item-rundown a').forEach(n => n.dataset.owHref = '{{link_lokasi}}');
    for (const [selector, type] of [['#rsvp', 'rsvp'], ['#wishes', 'wishes'], ['#pay', 'gift']]) {
      const node = clone.querySelector(selector);
      if (node) { const wrapper = document.createElement('div'); wrapper.dataset.type = type; while (node.firstChild) wrapper.appendChild(node.firstChild); node.appendChild(wrapper); }
    }
    const gallery = clone.querySelector('#galleries #sync1') || clone.querySelector('#images-slider');
    if (gallery) gallery.dataset.owGallery = '';
    clone.querySelectorAll('.custom-design-wrapper,#bottom-bar,.trigger-custom-design,.loading-screen,#also_inviting,#live').forEach(n => n.remove());
    const audio = clone.querySelector('audio');
    if (audio) { audio.id = 'playAudio'; audio.preload = 'none'; }
    const musicControl = clone.querySelector('.music-control');
    if (musicControl) { musicControl.dataset.sourceAction = 'playMusic'; musicControl.classList.add('dl-music-btn'); }
    const demoPhotos = new Set();
    for (const node of clone.querySelectorAll('[data-foto-asli],.imgWrapper img,#galleries img')) {
      const value = node.getAttribute('data-foto-asli') || node.src;
      if (value && !value.includes('/contenful/contoh-preset/')) demoPhotos.add(value);
    }
    clone.querySelectorAll('script,noscript,iframe,object,embed,base,link,style').forEach(n => n.remove());
    const resources = new Set();
    for (const node of [clone, ...clone.querySelectorAll('*')]) {
      for (const attr of [...node.attributes]) if (/^on/i.test(attr.name) || ['srcdoc','action','formaction','ping','srcset','data-srcset','autoplay'].includes(attr.name)) node.removeAttribute(attr.name);
      if (node.hasAttribute('href')) {
        const value = node.getAttribute('href');
        if (value && !value.startsWith('#')) node.setAttribute('href', '#');
      }
      for (const attr of ['src', 'poster']) {
        const value = node.getAttribute(attr);
        if (value && !value.startsWith('data:')) { const absolute = new URL(value, location.href).href; node.setAttribute(attr, absolute); resources.add(absolute); }
      }
      if (node.matches('img')) node.loading = cover.contains(node) ? 'eager' : 'lazy';
      if (node.matches('form')) { node.dataset.previewForm = ''; node.removeAttribute('method'); }
    }
    return {rendered: original.outerHTML, body: clone.outerHTML, sheets, resources: [...resources], demo_photos: [...demoPhotos], music: audio?.src || '', title: document.title, bindings: [], body_class: document.body.className};
  });
}

module.exports = {prepare, extractLegacy};
