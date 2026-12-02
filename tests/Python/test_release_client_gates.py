"""Regression tests for release-builder gate discovery without invoking a production build."""
from __future__ import annotations

import importlib.util
from pathlib import Path
import tempfile
import unittest
from unittest import mock
import sys

ROOT = Path(__file__).resolve().parents[2]
sys.path.insert(0, str(ROOT / 'scripts'))
SPEC = importlib.util.spec_from_file_location('harfusha_release_builder', ROOT / 'scripts/build-release.py')
assert SPEC is not None and SPEC.loader is not None
BUILDER = importlib.util.module_from_spec(SPEC)
SPEC.loader.exec_module(BUILDER)


class ReleaseClientGateTests(unittest.TestCase):
    def test_typescript_checks_every_javascript_module(self) -> None:
        with tempfile.TemporaryDirectory() as temp:
            root = Path(temp)
            assets = root / 'webroot/assets/js'
            assets.mkdir(parents=True)
            (assets / 'z.js').write_text('', encoding='utf-8')
            (assets / 'a.js').write_text('', encoding='utf-8')
            (assets / 'ignore.txt').write_text('', encoding='utf-8')
            self.assertTrue(hasattr(BUILDER, 'verify_client_types'))
            with mock.patch.object(BUILDER, 'require') as command:
                BUILDER.verify_client_types(root, 'tsc')
            command.assert_called_once_with([
                'node', 'tsc', '--noEmit', '--allowJs', '--checkJs', '--strict', '--target', 'ES2022',
                '--lib', 'ES2022,DOM,DOM.Iterable',
                str(assets / 'a.js'), str(assets / 'z.js'),
            ])

    def test_typescript_gate_fails_when_no_javascript_modules_exist(self) -> None:
        self.assertTrue(hasattr(BUILDER, 'verify_client_types'))
        with tempfile.TemporaryDirectory() as temp:
            with self.assertRaisesRegex(RuntimeError, 'No JavaScript modules'):
                BUILDER.verify_client_types(Path(temp), 'tsc')

    def test_typescript_gate_rejects_symlinked_javascript(self) -> None:
        with tempfile.TemporaryDirectory() as temp:
            root = Path(temp)
            assets = root / 'webroot/assets/js'
            assets.mkdir(parents=True)
            target = root / 'external.js'
            target.write_text('', encoding='utf-8')
            try:
                (assets / 'linked.js').symlink_to(target)
            except OSError as error:
                if getattr(error, 'winerror', None) == 1314:
                    self.skipTest('Windows symlink privilege is required')
                raise
            with self.assertRaisesRegex(RuntimeError, 'unsafe JavaScript asset'):
                BUILDER.verify_client_types(root, 'tsc')

    def test_every_client_regression_file_is_included_in_sorted_order(self) -> None:
        with tempfile.TemporaryDirectory() as temp:
            root = Path(temp)
            tests = root / 'tests/Client'
            tests.mkdir(parents=True)
            (tests / 'z.test.cjs').write_text('', encoding='utf-8')
            (tests / 'a.test.cjs').write_text('', encoding='utf-8')
            (tests / 'helper.cjs').write_text('', encoding='utf-8')
            self.assertEqual(
                BUILDER.client_test_files(root),
                ['tests/Client/a.test.cjs', 'tests/Client/z.test.cjs'],
            )
            with mock.patch.object(BUILDER, 'require') as command:
                BUILDER.verify_client_tests(root)
            command.assert_called_once_with([
                'node', '--test', 'tests/Client/a.test.cjs', 'tests/Client/z.test.cjs',
            ])

    def test_production_builder_rejects_symlinked_regression_file(self) -> None:
        with tempfile.TemporaryDirectory() as temp:
            root = Path(temp)
            tests = root / 'tests/Client'
            tests.mkdir(parents=True)
            real = tests / 'safe.test.cjs'
            real.write_text('', encoding='utf-8')
            try:
                (tests / 'external.test.cjs').symlink_to(real)
            except OSError as error:
                if getattr(error, 'winerror', None) == 1314:
                    self.skipTest('Windows symlink privilege is required')
                raise
            with self.assertRaisesRegex(RuntimeError, 'Unsafe browser-core test'):
                BUILDER.client_test_files(root)

    def test_missing_client_suite_fails_closed(self) -> None:
        with tempfile.TemporaryDirectory() as temp:
            with self.assertRaisesRegex(RuntimeError, 'No browser-core regression tests'):
                BUILDER.client_test_files(Path(temp))


if __name__ == '__main__':
    unittest.main()
