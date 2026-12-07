const fs = require('node:fs');
const path = require('node:path');
const {execFileSync} = require('node:child_process');
const assets = require('./capture-ourwedding-batch002.cjs');
const work = path.resolve(__dirname, '../storage/app/ourwedding-research/batch-002');
const file = path.join(work, 'media-map.json');
const mapping = fs.existsSync(file) ? JSON.parse(fs.readFileSync(file)) : {};
const missingFile = path.join(work, 'unavailable-demo-portraits.json');
const missing = fs.existsSync(missingFile) ? JSON.parse(fs.readFileSync(missingFile)) : [];
(async () => {
  const todo = JSON.parse(execFileSync('php', [path.join(__dirname, 'localize-ourwedding-batch002-media.php'), '--scan'], {windowsHide: true}).toString());
  for (const [url, fallback] of Object.entries(todo)) {
    if (mapping[url]) continue;
    try { mapping[url] = await assets.download(url); }
    catch (error) {
      if (!/HTTP404/.test(error.message)) throw error;
      mapping[url] = fallback;
      missing.push({url, fallback, reason: error.message});
      fs.writeFileSync(missingFile, JSON.stringify(missing, null, 2) + '\n');
    }
    fs.writeFileSync(file, JSON.stringify(mapping, null, 2) + '\n');
  }
  execFileSync('php', [path.join(__dirname, 'localize-ourwedding-batch002-media.php'), '--apply'], {windowsHide: true, stdio: 'inherit'});
  console.log(`${Object.keys(mapping).length} deferred images resolved; ${missing.length} upstream404 fallbacks.`);
})().catch(error => { console.error(error); process.exitCode = 1; });
