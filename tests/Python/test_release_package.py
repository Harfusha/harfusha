"""Production archive packaging must remain fail-closed without Composer installed."""
from __future__ import annotations

import hashlib
from pathlib import Path
import sys
import tempfile
import unittest
import zipfile

ROOT = Path(__file__).resolve().parents[2]
sys.path.insert(0, str(ROOT / 'scripts'))
from release_package import ReleasePackagingError, collect, stage_application, write_archive  # noqa: E402


class ReleasePackageTests(unittest.TestCase):
    def setUp(self) -> None:
        self.temp = tempfile.TemporaryDirectory()
        self.addCleanup(self.temp.cleanup)
        self.base = Path(self.temp.name)
        self.src = self.base / 'src'
        self.src.mkdir()
        for name, content in {
            'composer.json': '{}', 'composer.lock': '{}', 'webroot/index.php': '<?php',
            'webroot/assets/js/app.js': 'alert(1)', 'src/Application.php': '<?php',
            'scripts/preflight.php': '<?php', 'data/projects.json': '[]',
            'README.md': 'Hello', 'tests/secret.txt': 'not for production',
            '.env': 'DB_PASS=SECRET', 'config/app_local.php': '<?php // password',
            'webroot/.env.production': 'exposed?', 'logs/secret.log': 'private',
            'webroot/.ENV.production': 'mixed-case-secret',
            'config/APP_LOCAL.PHP': 'mixed-case-config',
            'config/Migrations/schema-dump-default.lock': 'generated migration lock',
        }.items():
            file = self.src / name
            file.parent.mkdir(parents=True, exist_ok=True)
            file.write_text(content)

    def _stage(self) -> Path:
        stage = self.base / 'stage'
        stage_application(self.src, stage)
        return stage

    def test_build_area_does_not_copy_private_files_or_tests(self) -> None:
        stage = self._stage()
        self.assertTrue((stage / 'scripts/preflight.php').exists())
        self.assertFalse((stage / '.env').exists())
        self.assertFalse((stage / 'tests/secret.txt').exists())
        self.assertFalse((stage / 'config/app_local.php').exists())
        self.assertFalse((stage / 'config/APP_LOCAL.PHP').exists())
        self.assertFalse((stage / 'config/Migrations/schema-dump-default.lock').exists())
        self.assertFalse((stage / 'webroot/.env.production').exists())
        self.assertFalse((stage / 'webroot/.ENV.production').exists())
        self.assertFalse((stage / 'logs/secret.log').exists())

    def test_build_area_creates_immutable_paths_for_public_assets(self) -> None:
        stage = self._stage()
        source = stage / 'webroot/assets/js/app.js'
        digest = hashlib.sha256(source.read_bytes()).hexdigest()[:12]
        fingerprinted = source.with_name(f'app.{digest}.js')

        self.assertTrue(fingerprinted.is_file())
        self.assertEqual(fingerprinted.read_bytes(), source.read_bytes())

    def test_zip_has_runtime_dependencies_without_hash_manifest_or_secrets(self) -> None:
        stage = self._stage()
        vendor = stage / 'vendor'
        vendor.mkdir()
        (vendor / 'autoload.php').write_text('<?php // composer')
        (vendor / 'package.php').write_text('<?php // runtime')
        (vendor / 'bin').mkdir()
        (vendor / 'bin/phpunit').write_text('dev proxy, not shipped')
        out = self.base / 'result.zip'
        count = write_archive(stage, out)
        self.assertGreater(count, 5)
        with zipfile.ZipFile(out) as archive:
            self.assertIsNone(archive.testzip())
            names = set(archive.namelist())
            self.assertNotIn('SHA256SUMS', names)
            self.assertIn('vendor/autoload.php', names)
            self.assertIn('scripts/preflight.php', names)
            self.assertNotIn('vendor/bin/phpunit', names)
            self.assertNotIn('config/app_local.php', names)
            self.assertNotIn('.env', names)
            self.assertEqual(count, len(names))

    def test_collect_includes_only_public_ca_bundle(self) -> None:
        vendor = self.src / 'vendor/composer/ca-bundle/res'
        vendor.mkdir(parents=True)
        (vendor / 'cacert.pem').write_bytes(b'public bundle')
        (vendor / 'private.pem').write_bytes(b'private key')
        paths = {p.relative_to(self.src).as_posix() for p in collect(self.src, include_vendor=True)}
        self.assertIn('vendor/composer/ca-bundle/res/cacert.pem', paths)
        self.assertNotIn('vendor/composer/ca-bundle/res/private.pem', paths)

    def test_missing_vendor_rejects_release(self) -> None:
        stage = self._stage()
        with self.assertRaisesRegex(ReleasePackagingError, 'autoload'):
            write_archive(stage, self.base / 'fail.zip')

    def test_symlink_inside_public_tree_rejected(self) -> None:
        try:
            (self.src / 'webroot/leak.txt').symlink_to(self.src / '.env')
        except OSError:
            self.skipTest('No symlink support')
        with self.assertRaisesRegex(ReleasePackagingError, 'Symlink'):
            collect(self.src, include_vendor=False)

    def test_explicit_operations_file_parent_symlink_rejected(self) -> None:
        outside = self.base / 'synthetic-docs'
        outside.mkdir()
        (outside / 'PROJECT-README.md').write_text('synthetic outside content')
        try:
            (self.src / 'docs').symlink_to(outside, target_is_directory=True)
        except OSError:
            self.skipTest('No symlink support')
        with self.assertRaisesRegex(ReleasePackagingError, 'Symlink'):
            collect(self.src, include_vendor=False)

    def test_explicit_runtime_file_intermediate_symlink_rejected(self) -> None:
        outside = self.base / 'synthetic-cache'
        (outside / 'models').mkdir(parents=True)
        (outside / 'models/.gitkeep').write_text('synthetic outside content')
        (self.src / 'tmp').mkdir()
        try:
            (self.src / 'tmp/cache').symlink_to(outside, target_is_directory=True)
        except OSError:
            self.skipTest('No symlink support')
        with self.assertRaisesRegex(ReleasePackagingError, 'Symlink'):
            collect(self.src, include_vendor=False)

    def test_dangling_allowlisted_directory_symlink_rejected(self) -> None:
        try:
            (self.src / 'plugins').symlink_to(self.base / 'not-created', target_is_directory=True)
        except OSError:
            self.skipTest('No symlink support')
        with self.assertRaisesRegex(ReleasePackagingError, 'Symlink'):
            collect(self.src, include_vendor=False)

    def test_build_area_inside_source_rejected(self) -> None:
        with self.assertRaises(ReleasePackagingError):
            stage_application(self.src, self.src / 'inside')

    def test_output_inside_stage_rejected(self) -> None:
        stage = self._stage()
        (stage / 'vendor').mkdir()
        (stage / 'vendor/autoload.php').write_text('<?php')
        with self.assertRaises(ReleasePackagingError):
            write_archive(stage, stage / 'release.zip')


if __name__ == '__main__':
    unittest.main()
