import base64
import contextlib
import io
import json
from pathlib import Path
import runpy
import shutil
import sys
import tempfile
import unittest
from unittest.mock import patch
from urllib.error import HTTPError


class FontFallbackTest(unittest.TestCase):
    def prepare(self, override):
        with tempfile.TemporaryDirectory() as directory:
            root = Path(directory)
            for folder in ['scripts', 'resources/catalog/indoinvite', 'docs/references',
                           'storage/app/indoinvite-research/captures', 'public/assets/css',
                           'public/assets/images/indoinvite/media']:
                (root / folder).mkdir(parents=True, exist_ok=True)
            script = root / 'scripts/prepare-indoinvite.py'
            shutil.copyfile(Path(__file__).resolve().parents[1] / 'scripts/prepare-indoinvite.py', script)
            image_url = 'https://indoinvite.com/nikah/template/test.png'
            font_url = 'https://indoinvite.com/nikah/template/Spell.ttf'
            image_path = 'assets/images/indoinvite/media/example.png'
            (root / 'public' / image_path).write_bytes(base64.b64decode(
                'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII='))
            files = {
                'resources/catalog/indoinvite/assets.json': {image_url: {'path': image_path}},
                'resources/catalog/indoinvite/font-overrides.json': override,
                'docs/references/indoinvite-catalog-2026-12-02.json': {'templates': [{
                    'source_id': 504, 'name': 'Bear-Brown', 'preview_url': 'https://indoinvite.com/example',
                    'thumbnail_url': image_url,
                }]},
                'storage/app/indoinvite-research/captures/504.json': {
                    'fonts': [{'family': 'Spell', 'source_url': font_url}], 'accent_color': '#aa8800',
                    'sections': {'cover': {'background_url': '', 'background_color': '#ffffff',
                        'text_color': '#212121', 'heading_color': '#212121', 'title_font': 'Spell',
                        'body_font': 'Spell', 'title_size': 32, 'photo': None, 'layers': []}},
                },
            }
            for name, data in files.items():
                (root / name).write_text(json.dumps(data), encoding='utf-8')
            with patch.object(sys, 'argv', [str(script), '0', '1']), contextlib.redirect_stdout(io.StringIO()), \
                    patch('urllib.request.urlopen', side_effect=HTTPError(font_url, 404, 'Not found', {}, None)):
                runpy.run_path(str(script), run_name='__main__')
            return json.loads((root / 'resources/catalog/indoinvite/batch-001.json').read_text())[0]

    def test_explicit_unavailable_font_fallback_is_applied_and_recorded(self):
        result = self.prepare({'Spell': {'key': 'serif', 'reason': 'Source font returns 404.'}})
        self.assertEqual('serif', result['sections']['cover']['title_font_key'])
        self.assertEqual('serif', result['font_adaptations']['Spell']['key'])

    def test_unapproved_missing_font_still_stops_preparation(self):
        with self.assertRaises(HTTPError):
            self.prepare({})


if __name__ == '__main__':
    unittest.main()
