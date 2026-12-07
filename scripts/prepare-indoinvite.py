"""Prepare one observed browser batch as native template design data and local assets."""
import hashlib
import json
import pathlib
import re
import sys
import urllib.parse
import urllib.request

ROOT = pathlib.Path(__file__).resolve().parent.parent
PUBLIC = ROOT / 'public'
CATALOG = ROOT / 'resources/catalog/indoinvite'
MEDIA = PUBLIC / 'assets/images/indoinvite/media'
FONTS = PUBLIC / 'assets/fonts/indoinvite'
PREVIEWS = PUBLIC / 'assets/images/indoinvite/previews'
for directory in [CATALOG, MEDIA, FONTS, PREVIEWS]:
    directory.mkdir(parents=True, exist_ok=True)

def read_json(path, default):
    return json.loads(path.read_text(encoding='utf-8')) if path.exists() else default

assets = read_json(CATALOG / 'assets.json', {})
fonts = read_json(CATALOG / 'fonts.json', {})
color_overrides = read_json(CATALOG / 'color-overrides.json', {})
font_overrides = read_json(CATALOG / 'font-overrides.json', {})

def get(url):
    parsed = urllib.parse.urlsplit(url)
    if parsed.scheme != 'https' or parsed.hostname not in {'indoinvite.com', 'cdn.indoinvite.com', 'media.indoinvite.com', 'sin1.contabostorage.com', 'fonts.gstatic.com', 'fonts.googleapis.com', 'viding.co'}:
        raise ValueError('Asset host is outside the observed source hosts')
    url = urllib.parse.urlunsplit((parsed.scheme, parsed.netloc, urllib.parse.quote(urllib.parse.unquote(parsed.path), safe='/:'), parsed.query, ''))
    request = urllib.request.Request(url, headers={'User-Agent': 'Mozilla/5.0'})
    with urllib.request.urlopen(request, timeout=35) as response:
        content = response.read(12 * 1024 * 1024 + 1)
    if len(content) > 12 * 1024 * 1024:
        raise ValueError('Asset exceeds 12 MiB')
    return content

def download(url, font=False):
    if url in assets and (PUBLIC / assets[url]['path']).is_file():
        return assets[url]['path']
    extension = pathlib.Path(urllib.parse.urlsplit(url).path).suffix.lower()
    allowed = ['.ttf', '.otf', '.woff', '.woff2'] if font else ['.png', '.webp', '.jpg', '.jpeg', '.gif']
    if extension not in allowed:
        raise ValueError(f'Unsupported asset format: {extension}')
    content = get(url)
    if font:
        if content[:4] not in [b'wOFF', b'wOF2', b'OTTO', b'\x00\x01\x00\x00', b'ttcf']:
            raise ValueError('Invalid font response')
    elif not (content.startswith(b'\x89PNG') or content.startswith(b'\xff\xd8') or content.startswith(b'GIF8') or content[:4] == b'RIFF'):
        raise ValueError('Invalid image response')
    filename = hashlib.sha256(url.encode()).hexdigest()[:20] + extension
    destination = (FONTS if font else MEDIA) / filename
    destination.write_bytes(content)
    relative = destination.relative_to(PUBLIC).as_posix()
    assets[url] = {'path': relative, 'sha256': hashlib.sha256(content).hexdigest(), 'bytes': len(content)}
    return relative

def font_key(stack, source_fonts):
    family = stack.split(',')[0].strip().strip('"\'')
    if family in font_overrides:
        override = font_overrides[family]
        if override.get('key') not in {'serif', 'sans', 'script'} or not override.get('reason'):
            raise ValueError(f'Invalid documented font fallback: {family}')
        return override['key']
    if not re.fullmatch(r'[\w .-]{1,80}', family):
        return 'serif'
    key = 'ii-' + hashlib.sha256(family.lower().encode()).hexdigest()[:12]
    if key in fonts and (PUBLIC / fonts[key]['asset']).is_file():
        return key
    if key in fonts:
        source = next((url for url, asset in assets.items() if asset['path'] == fonts[key]['asset']), None)
        if not source:
            raise ValueError(f'Missing cached font asset: {family}')
        download(source, font=True)
        return key
    source = next((row['source_url'] for row in source_fonts if row['family'].lower() == family.lower()), None)
    if not source:
        try:
            css = get('https://fonts.googleapis.com/css2?family=' + urllib.parse.quote(family) + '&display=swap').decode()
            sources = re.findall(r'url\((https://fonts\.gstatic\.com/[^)]+)\)', css)
            source = sources[-1] if sources else None
        except Exception:
            source = None
    if not source:
        return 'sans' if any(term in stack.lower() for term in ['sans', 'arial', 'poppins']) else 'serif'
    local = download(source, font=True)
    fonts[key] = {'label': family, 'stack': f'"Invitation {family}",serif', 'asset': local}
    return key

def hex_color(value, fallback='#ffffff'):
    if re.fullmatch(r'#[0-9a-fA-F]{6}', value or ''):
        return value.lower()
    channels = re.findall(r'[\d.]+', value or '')
    if len(channels) >= 3:
        return '#' + ''.join(f'{max(0,min(255,round(float(v)))):02x}' for v in channels[:3])
    return fallback

offset = int(sys.argv[1]) if len(sys.argv) > 1 else 0
count = int(sys.argv[2]) if len(sys.argv) > 2 else 20
if offset < 0 or not 1 <= count <= 20:
    raise ValueError('Use: python scripts/prepare-indoinvite.py OFFSET [1..20]')
entries = read_json(ROOT / 'docs/references/indoinvite-catalog-2026-12-02.json', {})['templates'][offset:offset+count]
prepared = []
try:
    for entry in entries:
        capture = ROOT / f'storage/app/indoinvite-research/captures/{entry["source_id"]}.json'
        data = read_json(capture, None)
        if data is None:
            raise ValueError(f'Missing browser capture for {entry["source_id"]}')
        sections = {}
        for name, section in data['sections'].items():
            background = download(section['background_url']) if section['background_url'] else ''
            if section.get('photo_background'):
                background = 'assets/images/category-covers/wedding.jpg'
            sections[name] = {
                'background_image': background,
                'background_color': hex_color(section['background_color']),
                'text_color': hex_color(section['text_color'], '#302820'),
                'heading_color': hex_color(section['heading_color'], '#302820'),
                'title_font_key': font_key(section['title_font'], data['fonts']),
                'body_font_key': font_key(section['body_font'], data['fonts']),
                'title_size': section['title_size'],
                'photo_background': section.get('photo_background', False),
                'photo': section['photo'],
                'layers': [{**{key:value for key,value in layer.items() if key != 'source_url'}, 'src': download(layer['source_url'])} for layer in section['layers']],
            }
            if 'composition' in section:
                composition = section['composition']
                for item in composition.values():
                    if isinstance(item, dict) and item.get('font'):
                        item['font_key'] = font_key(item.pop('font'), data['fonts'])
                sections[name]['composition'] = composition
                sections[name]['source_title'] = section.get('source_title', '')
                sections[name]['source_selector'] = section.get('source_selector', '')
                frame = section.get('portrait_frame')
                if frame:
                    sections[name]['portrait_frame'] = {key:value for key,value in frame.items() if key not in ('source_url','font')}
                    sections[name]['portrait_frame']['src'] = download(frame['source_url'])
                profiles = []
                for profile in section.get('profiles', []):
                    for key in ('name','photo','frame'):
                        item = profile.get(key)
                        if not item:
                            continue
                        if item.get('font'):
                            item['font_key'] = font_key(item.pop('font'), data['fonts'])
                        if item.get('source_url'):
                            item['src'] = download(item.pop('source_url'))
                    profiles.append(profile)
                sections[name]['profiles'] = profiles
        for name, colors in color_overrides.get(str(entry['source_id']), {}).items():
            if name in sections:
                for field in ('text_color', 'heading_color'):
                    if field in colors:
                        sections[name][field] = hex_color(colors[field])
        thumbnail = download(entry['thumbnail_url'])
        preview = PREVIEWS / f'theme-{entry["source_id"]}{pathlib.Path(thumbnail).suffix}'
        if not preview.exists():
            preview.write_bytes((PUBLIC / thumbnail).read_bytes())
        lower = entry['name'].lower()
        category = 'slideshow' if 'slide' in lower else 'nusantara' if any(x in lower for x in ['bali','java']) else 'floral' if any(x in lower for x in ['flower','nature','classic','floral']) else 'elegant'
        prepared.append({
            'source_id': entry['source_id'], 'name': entry['name'], 'category': category,
            'source_url': entry['preview_url'], 'preview_image': preview.relative_to(PUBLIC).as_posix(),
            'accent_color': hex_color(data['accent_color'], '#b68b2d'), 'sections': sections,
            **({'section_order': data['section_order']} if data.get('section_order') else {}),
            'adaptation': 'Native editable blocks and local artwork; demo photographs replaced with local sample media; animations adapted to the local builder.',
            'font_adaptations': {family: override for family, override in font_overrides.items()
                if any(section[field].split(',')[0].strip().strip('"\'') == family
                    for section in data['sections'].values() for field in ('title_font', 'body_font'))},
        })
        print(f'{entry["source_id"]} {entry["name"]}: local assets prepared', flush=True)
    destination = CATALOG / f'batch-{offset//20+1:03}.json'
    destination.write_text(json.dumps(prepared, ensure_ascii=False, indent=2)+'\n', encoding='utf-8')
    print(f'Saved {destination.relative_to(ROOT)} ({len(prepared)} themes)', flush=True)
finally:
    (CATALOG / 'assets.json').write_text(json.dumps(assets, ensure_ascii=False, indent=2)+'\n', encoding='utf-8')
    (CATALOG / 'fonts.json').write_text(json.dumps(fonts, ensure_ascii=False, indent=2)+'\n', encoding='utf-8')
    css = '\n'.join('@font-face{font-family:"Invitation '+entry['label']+'";src:url("../'+entry['asset'].removeprefix('assets/')+'");font-display:swap}' for entry in fonts.values())
    (PUBLIC / 'assets/css/imported-template-fonts.css').write_text(css+'\n', encoding='utf-8')
