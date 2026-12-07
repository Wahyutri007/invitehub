"""Build catalog thumbnails from verified local browser screenshots, never source demo cards."""
import json
import sys
from pathlib import Path

from PIL import Image

ROOT = Path(__file__).resolve().parent.parent
source_preview = '--source' in sys.argv
CAPTURES = ROOT / ('storage/app/indoinvite-research/source-validation' if source_preview else 'storage/app/indoinvite-research/local')
checks = json.loads((CAPTURES / ('report.json' if source_preview else 'validation.json')).read_text())
verified = {(f'indoinvite-{item["sourceId"]}', item['width']) for item in checks if item['opening'] and item['music']} if source_preview else {(item['slug'], item['width']) for item in checks if item['result'] == 'passed'}


def capture_path(source_id):
    return CAPTURES / (f'{source_id}-390-cover.png' if source_preview else f'indoinvite-{source_id}-390.png')
batches = [(file, json.loads(file.read_text(encoding='utf-8')))
           for file in sorted((ROOT / 'resources/catalog/indoinvite').glob('batch-*.json'))]

# Check the entire input before replacing any public preview.
for _, templates in batches:
    for template in templates:
        slug = f'indoinvite-{template["source_id"]}'
        if not all((slug, width) in verified for width in (390, 1440)):
            raise ValueError(f'Browser verification missing: {slug}')
        with Image.open(capture_path(template['source_id'])) as image:
            image.verify()

count = 0
for file, templates in batches:
    for template in templates:
        source_id = template['source_id']
        relative = f'assets/images/indoinvite/previews/theme-{source_id}.webp'
        target = ROOT / 'public' / relative
        with Image.open(capture_path(source_id)) as image:
            image.convert('RGB').save(target.with_suffix('.tmp'), format='WEBP', quality=88)
        target.with_suffix('.tmp').replace(target)
        template['preview_image'] = relative
        template['preview_origin'] = 'local-source-browser-render' if source_preview else 'local-browser-render'
        count += 1
    file.write_text(json.dumps(templates, ensure_ascii=False, indent=2) + '\n', encoding='utf-8')
print(f'{count} local preview thumbnails generated')
