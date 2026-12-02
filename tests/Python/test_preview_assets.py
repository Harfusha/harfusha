from __future__ import annotations

import hashlib
import json
import os
from pathlib import Path
import shutil
import sys
import subprocess
import tempfile
import unittest
from unittest.mock import patch

ROOT = Path(__file__).resolve().parents[2]
sys.path.insert(0, str(ROOT / 'scripts'))
from preview_assets import script_contents, stylesheet_contents
from preview_pages import preview_pages, preview_root, require_preview_pages


class PreviewAssetTests(unittest.TestCase):
    def test_renderer_removes_only_unchanged_manifested_pages_in_custom_directory(self) -> None:
        php = shutil.which('php')
        if php is None:
            self.skipTest('PHP CLI is not installed')
        with tempfile.TemporaryDirectory() as directory:
            root = Path(directory)
            stale = root / 'cs/404/index.html'
            modified = root / 'en/retired/index.html'
            legacy = root / 'en/legacy/index.html'
            unrelated = root / 'cs/404/user-note.txt'
            unlisted = root / 'cs/private/index.html'
            stale.parent.mkdir(parents=True)
            marker = '<meta property="og:site_name" content="Harfusha Lab">'
            stale.write_text(marker, encoding='utf-8')
            modified.parent.mkdir(parents=True)
            modified.write_text(marker + ' user edit', encoding='utf-8')
            legacy.parent.mkdir(parents=True)
            legacy.write_text(marker, encoding='utf-8')
            unrelated.write_text('user data', encoding='utf-8')
            unlisted.parent.mkdir(parents=True)
            unlisted.write_text(marker, encoding='utf-8')
            (root / '.harfusha-preview-manifest.json').write_text(json.dumps({
                'generator': 'harfusha-public-preview-v1',
                'pages': {
                    'cs/404/index.html': hashlib.sha256(marker.encode()).hexdigest(),
                    'en/retired/index.html': hashlib.sha256(marker.encode()).hexdigest(),
                },
            }), encoding='utf-8')

            environment = os.environ.copy()
            environment['HAFRUSHA_PREVIEW_DIR'] = os.path.relpath(root, ROOT)
            with patch.dict(os.environ, {'HAFRUSHA_PREVIEW_DIR': environment['HAFRUSHA_PREVIEW_DIR']}):
                self.assertEqual(preview_root(ROOT).resolve(), root.resolve())
            subprocess.run(
                [php, str(ROOT / 'scripts/render-public-preview.php')],
                cwd=ROOT, env=environment, check=True, capture_output=True, text=True,
            )

            self.assertFalse(stale.exists())
            self.assertEqual(modified.read_text(encoding='utf-8'), marker + ' user edit')
            self.assertEqual(legacy.read_text(encoding='utf-8'), marker)
            self.assertEqual(unrelated.read_text(encoding='utf-8'), 'user data')
            self.assertEqual(unlisted.read_text(encoding='utf-8'), marker)
            manifest = json.loads((root / '.harfusha-preview-manifest.json').read_text(encoding='utf-8'))
            self.assertNotIn('cs/404/index.html', manifest['pages'])
            self.assertNotIn('en/retired/index.html', manifest['pages'])
            self.assertNotIn(modified, preview_pages(root))

    def test_preview_page_discovery_requires_a_matching_hash_manifest(self) -> None:
        with tempfile.TemporaryDirectory() as directory:
            root = Path(directory)
            page = root / 'cs/404/index.html'
            page.parent.mkdir(parents=True)
            page.write_text('<meta property="og:site_name" content="Harfusha Lab">', encoding='utf-8')
            manifest_path = root / '.harfusha-preview-manifest.json'
            manifest_path.write_text(json.dumps({
                'generator': 'harfusha-public-preview-v1',
                'pages': ['cs/404/index.html'],
            }), encoding='utf-8')
            self.assertEqual(preview_pages(root), [])
            manifest_path.write_text(json.dumps({
                'generator': 'harfusha-public-preview-v1',
                'pages': {'cs/404/index.html': hashlib.sha256(page.read_bytes()).hexdigest()},
            }), encoding='utf-8')
            self.assertEqual(preview_pages(root), [page])
            page.write_text('user edit', encoding='utf-8')
            self.assertEqual(preview_pages(root), [])

    def test_preview_root_resolves_relative_environment_path_from_repository(self) -> None:
        repository = Path('C:/workspace/harfusha')
        with patch.dict(os.environ, {'HAFRUSHA_PREVIEW_DIR': 'tmp/custom'}):
            self.assertEqual(preview_root(repository), repository / 'tmp/custom')

    def test_invalid_or_symlink_manifest_fails_closed(self) -> None:
        with tempfile.TemporaryDirectory() as directory:
            root = Path(directory)
            with self.assertRaisesRegex(RuntimeError, 'Expected at least'):
                require_preview_pages(root)
            manifest = root / '.harfusha-preview-manifest.json'
            manifest.write_text('{invalid', encoding='utf-8')
            self.assertEqual(preview_pages(root), [])
            with self.assertRaisesRegex(RuntimeError, 'Expected at least'):
                require_preview_pages(root)

    def test_preview_discovery_rejects_incomplete_manifest(self) -> None:
        with tempfile.TemporaryDirectory() as directory:
            root = Path(directory)
            pages = {}
            for index in range(37):
                path = root / 'cs' / f'page-{index}' / 'index.html'
                path.parent.mkdir(parents=True)
                content = f'page {index}'.encode()
                path.write_bytes(content)
                pages[path.relative_to(root).as_posix()] = hashlib.sha256(content).hexdigest()
            (root / '.harfusha-preview-manifest.json').write_text(json.dumps({
                'generator': 'harfusha-public-preview-v1',
                'pages': pages,
            }), encoding='utf-8')
            with self.assertRaisesRegex(RuntimeError, 'at least 38'):
                require_preview_pages(root)

    def test_renderer_refuses_symlinked_route_directory(self) -> None:
        php = shutil.which('php')
        if php is None:
            self.skipTest('PHP CLI is not installed')
        with tempfile.TemporaryDirectory() as directory:
            root = Path(directory) / 'preview'
            outside = Path(directory) / 'outside'
            outside.mkdir()
            sentinel = outside / 'index.html'
            sentinel.write_text('keep outside file', encoding='utf-8')
            route = root / 'cs/projects/local-ai-hub'
            route.parent.mkdir(parents=True)
            try:
                route.symlink_to(outside, target_is_directory=True)
            except OSError as exc:
                self.skipTest(f'Symlink creation unavailable: {exc}')

            environment = os.environ.copy()
            environment['HAFRUSHA_PREVIEW_DIR'] = str(root)
            result = subprocess.run(
                [php, str(ROOT / 'scripts/render-public-preview.php')],
                cwd=ROOT, env=environment, capture_output=True, text=True,
            )

            self.assertNotEqual(result.returncode, 0)
            self.assertEqual(sentinel.read_text(encoding='utf-8'), 'keep outside file')

    def test_renderer_refuses_hardlinked_page_asset_and_manifest_targets(self) -> None:
        php = shutil.which('php')
        if php is None:
            self.skipTest('PHP CLI is not installed')
        for target_kind in ('page', 'asset', 'manifest'):
            with self.subTest(target_kind=target_kind), tempfile.TemporaryDirectory() as directory:
                base = Path(directory)
                root = base / 'preview'
                external = base / 'outside.txt'
                external.write_text('keep hardlinked data', encoding='utf-8')
                if target_kind == 'page':
                    target = root / 'cs/index.html'
                    target.parent.mkdir(parents=True)
                elif target_kind == 'asset':
                    target = root / 'assets/js/app.js'
                    target.parent.mkdir(parents=True)
                else:
                    target = root / '.harfusha-preview-manifest.json'
                    target.parent.mkdir(parents=True)
                    external.write_text(json.dumps({
                        'generator': 'harfusha-public-preview-v1', 'pages': {},
                    }), encoding='utf-8')
                try:
                    os.link(external, target)
                except OSError as exc:
                    self.skipTest(f'Hardlink creation unavailable: {exc}')
                if target.stat().st_nlink < 2:
                    self.skipTest('Filesystem does not report hardlink counts')

                environment = os.environ.copy()
                environment['HAFRUSHA_PREVIEW_DIR'] = str(root)
                result = subprocess.run(
                    [php, str(ROOT / 'scripts/render-public-preview.php')],
                    cwd=ROOT, env=environment, capture_output=True, text=True,
                )

                self.assertNotEqual(result.returncode, 0)
                self.assertEqual(external.read_text(encoding='utf-8'), target.read_text(encoding='utf-8'))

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

    def test_only_declared_styles_are_loaded_in_cascade_order(self) -> None:
        with tempfile.TemporaryDirectory() as directory:
            root = Path(directory)
            styles = root / 'webroot/assets/css'
            styles.mkdir(parents=True)
            first = b'.a{color:red}'
            second = b'.a{color:blue}'
            (styles / 'app.css').write_bytes(first)
            (styles / 'labs.css').write_bytes(second)
            markup = (
                f'<link rel="stylesheet" href="/assets/css/app.{hashlib.sha256(first).hexdigest()[:12]}.css">'
                f'<link href="/assets/css/labs.{hashlib.sha256(second).hexdigest()[:12]}.css" rel="stylesheet">'
            )
            self.assertEqual(stylesheet_contents(root, markup), [first.decode(), second.decode()])
            with self.assertRaises(ValueError):
                stylesheet_contents(root, '<link rel="stylesheet" href="/assets/css/app.000000000000.css">')
