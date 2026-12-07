const fs = require('node:fs');
const path = require('node:path');
const crypto = require('node:crypto');
const {execFileSync} = require('node:child_process');
const root = path.resolve(__dirname, '..');
const work = path.join(root, 'storage/app/ourwedding-research');
const source = 'https://api.our-wedding.link/subpreset/6ab888e1099ae674b6f66631';
const schemaFile = path.join(work, 'boarding-schema.json');
if (!fs.existsSync(schemaFile)) execFileSync('curl.exe', ['-sS', '--fail', '--max-time', '60', source, '-o', schemaFile], {windowsHide: true});
const schema = JSON.parse(fs.readFileSync(schemaFile)).data.layout_schema;
const file = path.join(root, 'resources/catalog/ourwedding/previews/1948227394.json');
const document = JSON.parse(fs.readFileSync(file));
if (document.overlay_capture) throw Error('Boarding Pass overlays are already enriched.');
const escape = value => String(value).replaceAll('&', '&amp;').replaceAll('<', '&lt;').replaceAll('>', '&gt;').replaceAll('"', '&quot;');
const bindings = [];
const walk = block => {if (block.click?.action === 'overlay') bindings.push(block); (block.children || []).forEach(walk);};
schema.content.forEach(walk);
for (const binding of bindings) {
  const token = `data-block-id="${binding.id}"`;
  if (!document.body.includes(token)) throw Error('Overlay trigger is missing: ' + binding.id);
  document.body = document.body.replace(token, `${token} data-source-dialog="${escape(binding.click.overlayId)}" role="button" tabindex="0" aria-haspopup="dialog"`);
}
for (const overlay of schema.overlays) {
  let sections = '';
  for (const block of overlay.blocks) {
    const paragraphs = (block.children || []).filter(child => child.type === 'text' && child.props?.text?.trim()).map(child => {
      const text = child.props.text.replaceAll('&middot;', '·');
      const bound = text.includes('{{') ? ` data-ow-text="${escape(text)}"` : '';
      const preview = text.replaceAll('{{nama_panggilan_pria}}', 'Rendi').replaceAll('{{nama_panggilan_wanita}}', 'Siska');
      const tag = Number(child.props.size) >= 26 && !/^\d+$/.test(text) ? 'h2' : 'p';
      return `<${tag}${bound}>${escape(preview)}</${tag}>`;
    }).join('');
    if (paragraphs) sections += `<section>${paragraphs}</section>`;
  }
  document.body += `<dialog id="${escape(overlay.id)}" class="source-detail-dialog ow-info-dialog" aria-label="${escape(overlay.name)}"><button type="button" data-source-detail-close aria-label="Kembali ke undangan">Kembali</button>${sections}</dialog>`;
}
document.overlay_capture = {source, schema_sha256: crypto.createHash('sha256').update(fs.readFileSync(schemaFile)).digest('hex'), overlay_ids: schema.overlays.map(overlay => overlay.id), trigger_count: bindings.length, adaptation: 'Original source information in a responsive local dialog. Source accommodation map controls had empty destinations and are omitted.'};
fs.writeFileSync(file, JSON.stringify(document, null, 2) + '\n');
console.log(`${bindings.length} source actions connected to ${schema.overlays.length} local guest information dialog.`);
