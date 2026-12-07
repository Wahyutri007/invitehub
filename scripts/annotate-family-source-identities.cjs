// Mark only the known demo identity paragraphs; source text/layout stays intact.
const fs = require('node:fs');
const assert = require('node:assert/strict');
const manifest = JSON.parse(fs.readFileSync('docs/references/indoinvite-khitanan-aqiqah-2026-12-03.json'));
for (const entry of manifest.templates) {
    const file = `resources/catalog/indoinvite/previews/${entry.source_id}.json`;
    const source = JSON.parse(fs.readFileSync(file));
    assert.equal(source.event_type, entry.event_type);
    source.source_region_version = 2;
    if (entry.event_type !== 'khitanan') {
        fs.writeFileSync(file, JSON.stringify(source, null, 2) + '\n');
        continue;
    }
    const before = source.body;
    const found = {family: 0, relatives: 0};
    source.body = source.body.replace(/<p\b[^>]*>(?:(?!<\/p>)[\s\S])*<\/p>/g, paragraph => {
        let attribute;
        if (paragraph.includes('Saeful Anwar')) {
            found.family++;
            attribute = 'data-source-owner-field="bride_parent"';
        } else if (/Putra Ketiga|Rahmawati/.test(paragraph)) {
            found.relatives++;
            attribute = 'data-source-demo-only=""';
        }
        return attribute && !paragraph.includes(attribute) ? paragraph.replace('<p', `<p ${attribute}`) : paragraph;
    });
    assert.deepEqual(found, {family: 1, relatives: 2}, `Unexpected source identity layout: ${entry.source_id}`);
    const withoutMarkers = body => body.replace(/ data-source-owner-field="bride_parent"| data-source-demo-only=""/g, '');
    assert.equal(withoutMarkers(source.body), withoutMarkers(before));
    fs.writeFileSync(file, JSON.stringify(source, null, 2) + '\n');
}
console.log('20 source region versions set; 10 Khitanan identity groups marked without changing source text or layout.');
