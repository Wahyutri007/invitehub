const {extractLegacy: extractSharedLegacy} = require('./ourwedding-batch002-source.cjs');

async function extractLegacy(page) {
  await page.waitForFunction(() => document.querySelector('#main-wrap')?.__vue__, {timeout:30000}).catch(() => {});
  await page.evaluate(() => {
    const root = document.querySelector('.main-page');
    if (!root || root.querySelector('#wrapperUndangan')) return;
    const layout = root.querySelector('.layout-cover');
    if (!layout) return;
    const cover = layout.querySelector('#welcome');
    const content = document.createElement('div'); content.id = 'wrapperUndangan';
    for (const child of [...layout.children]) if (child !== cover) content.appendChild(child);
    layout.appendChild(content);
  });
  const data = await extractSharedLegacy(page);
  data.legacy = true;
  data.body = await normalizeLegacyHtml(page, data.body);

  return data;
}

async function normalizeLegacyHtml(page, html) {
  return page.evaluate(html => {
    const dom = new DOMParser().parseFromString(html, 'text/html');
    const source = dom.querySelector('.main-page');
    source.dataset.ourweddingClassic = '002';
    source.classList.remove('style-desktop');
    const nativeOpening = source.querySelector('#button-open');
    if (nativeOpening) {
      source.querySelector('.ow-legacy-open')?.remove();
      nativeOpening.dataset.openInvite = ''; nativeOpening.setAttribute('role', 'button'); nativeOpening.tabIndex = 0;
    }
    const opening = source.querySelector('[data-open-invite]');
    if (opening && !source.querySelector('[data-ow-guest]')) {
      const guest = dom.createElement('p'); guest.dataset.owGuest = ''; guest.dataset.owText = '{{nama_tamu}}'; guest.textContent = 'Nama Tamu'; opening.before(guest);
    }
    for (const [role, token] of [['female', 'wanita'], ['male', 'pria']]) {
      source.querySelectorAll('#coupleProfile .' + role + ' h4').forEach(node => node.dataset.owText = '{{nama_' + token + '}}');
    }
    source.querySelector('#weddingDetail')?.removeAttribute('data-source-kind');
    const countdown = source.querySelector('#countdown');
    if (countdown) { countdown.dataset.sourceKind = 'countdown'; countdown.dataset.type = 'countdown'; }
    source.querySelectorAll('.item-rundown').forEach(event => {
      event.dataset.sourceKind = 'events'; event.removeAttribute('data-ow-demo-content');
      for (const [selector, template] of Object.entries({'.schedule_title': '{{rd.0.title_schedule}}', '.schedule_time': '{{rd.0.time:mulai}}', '.schedule_date': '{{tanggal_pernikahan}}', '.schedule_address,.schedule_adress': '{{alamat}}'})) event.querySelectorAll(selector).forEach(node => node.dataset.owText = template);
      event.querySelectorAll('a').forEach(node => node.dataset.owHref = '{{link_lokasi}}');
    });
    source.querySelectorAll('#date-text').forEach(node => node.dataset.owText = '{{tanggal_pernikahan}}');
    source.querySelectorAll('#couple-name-wrap').forEach(node => node.dataset.owText = '{{nama_panggilan_wanita}} & {{nama_panggilan_pria}}');
    const story = source.querySelector('#story');
    if (story) {
      story.dataset.sourceKind = 'story';
      [...story.children].filter(node => !/^H[1-6]$/.test(node.tagName)).forEach(node => node.dataset.owDemoOnly = '');
      const body = dom.createElement('div'); body.dataset.sourceDetailBody = 'story'; story.appendChild(body);
    }
    const gallery = source.querySelector('#galleries');
    if (gallery) gallery.classList.add('galery_cli');
    const gift = source.querySelector('#pay');
    if (gift) {
      const old = gift.querySelector('[data-type="gift"]');
      if (old) { while (old.firstChild) old.before(old.firstChild); old.remove(); }
      const trigger = gift.querySelector('#pay-button,a,button');
      if (trigger) { trigger.dataset.owGiftOpen = ''; trigger.setAttribute('role', 'button'); trigger.tabIndex = 0; }
      const dialog = dom.createElement('dialog'); dialog.dataset.owClassicGift = ''; dialog.setAttribute('aria-label','Hadiah');
      const close = dom.createElement('button'); close.type = 'button'; close.dataset.owGiftClose = ''; close.textContent = 'Tutup';
      const body = dom.createElement('div'); body.dataset.type = 'gift'; body.innerHTML = '<p>Detail hadiah tersedia pada undangan pemilik.</p>';
      dialog.append(close, body); gift.appendChild(dialog);
    }
    return source.outerHTML;
  }, html);
}

async function ensureOpening(page) {
  await page.evaluate(() => {
    const cover = document.querySelector('.dynamic-layout .dl-col__cover');
    if (!cover || cover.querySelector('[data-type="open_button"] a,[data-type="open_button"] button')) return;
    let block = cover.querySelector('[data-type="open_button"]');
    if (!block) { block = document.createElement('div'); block.dataset.type = 'open_button'; cover.appendChild(block); }
    const props = block.__vue__?.$props?.block?.props || {};
    const button = document.createElement('button'); button.type = 'button'; button.textContent = props.text || 'Buka Undangan';
    button.style.cssText = 'font:inherit;padding:12px 24px;border:1px solid currentColor;border-radius:6px;cursor:pointer';
    if (props.bg && /^#[a-f0-9]{3,8}$/i.test(props.bg)) button.style.backgroundColor = props.bg;
    if (props.color && /^#[a-f0-9]{3,8}$/i.test(props.color)) button.style.color = props.color;
    block.appendChild(button);
  });
}

module.exports = {extractLegacy, ensureOpening, normalizeLegacyHtml};
