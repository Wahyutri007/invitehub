const fs = require('node:fs');
const path = require('node:path');
const {execFileSync} = require('node:child_process');
const crypto = require('node:crypto');

const root = path.resolve(__dirname, '..');
const manifest = JSON.parse(fs.readFileSync(path.join(root, 'docs/references/invitation-theme-media-generation.json')));
const target = path.join(root, 'public/assets/images/invitation-theme-packs');
const artifacts = [];
fs.mkdirSync(path.join(target, 'sheets'), {recursive: true});
for (const pack of manifest.packs) {
  const sheet = path.join(target, 'sheets', pack.pack + '.png');
  if (!fs.existsSync(sheet)) fs.copyFileSync(pack.source, sheet);
  fs.mkdirSync(path.join(target, pack.pack), {recursive: true});
  for (let index = 0; index < 6; index++) {
    const file = path.join(target, pack.pack, index + '.webp');
    execFileSync('ffmpeg', ['-v', 'error', '-i', sheet, '-vf', `crop=iw/3:ih/2:${index % 3}*iw/3:${Math.floor(index / 3)}*ih/2`, '-frames:v', '1', '-c:v', 'libwebp', '-quality', '88', '-compression_level', '6', '-y', file], {windowsHide: true});
    artifacts.push({pack: pack.pack, index, file: path.relative(root, file).replaceAll('\\', '/'), bytes: fs.statSync(file).size, sha256: crypto.createHash('sha256').update(fs.readFileSync(file)).digest('hex')});
  }
  console.log(`${pack.pack}: six WebP illustrations`);
}
fs.writeFileSync(path.join(root, 'docs/references/invitation-theme-media-assets.json'), JSON.stringify(artifacts, null, 2) + '\n');
