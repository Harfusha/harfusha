from __future__ import annotations

import hashlib
from pathlib import Path
import sys
import tempfile
import unittest

ROOT = Path(__file__).resolve().parents[2]
sys.path.insert(0, str(ROOT / 'scripts'))
from preview_assets import script_contents


class PreviewAssetTests(unittest.TestCase):
    def test_only_declared_fingerprinted_scripts_are_loaded_in_order(self) -> None:
        with tempfile.TemporaryDirectory() as directory:
            root = Path(directory)
            scripts = root / 'webroot/assets/js'
            scripts.mkdir(parents=True)
            first = b'const first = true;'
            second = b'const second = true;'
            (scripts / 'app.js').write_bytes(first)
            (scripts / 'labs.js').write_bytes(second)
            (scripts / 'admin.js').write_text('not requested', encoding='utf-8')
            markup = (
                f'<script src="/assets/js/app.{hashlib.sha256(first).hexdigest()[:12]}.js"></script>'
                f'<script src="/webroot/assets/js/labs.{hashlib.sha256(second).hexdigest()[:12]}.js" defer></script>'
            )
            self.assertEqual(script_contents(root, markup), [first.decode(), second.decode()])
            with self.assertRaises(ValueError):
                script_contents(root, '<script src="/assets/js/app.000000000000.js"></script>')
            with self.assertRaises(ValueError):
                script_contents(root, '<script src="https://example.com/app.js"></script>')
