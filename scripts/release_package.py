#!/usr/bin/env python3
"""Package the app and its production Composer dependencies for the hosted site.

No application test suite or public-content approval is required by the builder.
"""
from __future__ import annotations

from hashlib import sha256
import json
from pathlib import Path
import re
import shutil
import stat
import zipfile

CA_BUNDLE = 'vendor/composer/ca-bundle/res/cacert.pem'
ASSET_URL_MAP = 'config/asset-urls.generated.json'
ASSET_URL_MAP_SCHEMA = 'public_asset_urls.v1'
ASSET_URL_MAP_MAX_BYTES = 65536

ROOT_FILES = ('composer.json', 'composer.lock', '.htaccess', 'LICENSE', 'README.md', 'START-CZ.md')
SOURCE_DIRS = ('bin', 'config', 'data', 'db', 'src', 'templates', 'webroot', 'plugins', 'resources')
SHIPPING_DIRS = (*SOURCE_DIRS, 'vendor')
RUNTIME_FILES = ('tmp/.gitkeep', 'tmp/cache/.gitkeep', 'tmp/cache/models/.gitkeep',
                 'tmp/cache/persistent/.gitkeep', 'tmp/cache/views/.gitkeep', 'logs/.gitkeep')
OPERATIONS_FILES = ('scripts/preflight.php', 'docs/PROJECT-README.md')
EXCLUDE_PARTS = {'tests', 'test', '__tests__', '__pycache__', '.git', '.github',
                 'node_modules', '.idea', '.vscode', 'examples', '.phpunit.cache'}
EXCLUDE_NAMES = {'.DS_Store', 'app_local.php', '.env', '.env.local', '.env.production',
                 'id_rsa', 'id_ed25519', 'schema-dump-default.lock'}
EXCLUDE_SUFFIXES = {'.key', '.pem', '.p12', '.pfx', '.sqlite', '.db', '.log', '.bak', '.swp'}
FIXED_DATE = (2026, 11, 14, 12, 0, 0)


class ReleasePackagingError(RuntimeError):
    """A security or completeness failure blocks packaging."""


def _allowed(relative: Path) -> bool:
    # Do not rely on filesystem case sensitivity for secret names. A release
    # built on Linux may later be extracted onto another filesystem.
    parts = tuple(part.lower() for part in relative.parts)
    if any(part in EXCLUDE_PARTS for part in parts):
        return False
    if any(part.startswith('.env') or part in EXCLUDE_NAMES for part in parts):
        return False
    if relative.as_posix() == CA_BUNDLE:
        return True
    if relative.suffix.lower() in EXCLUDE_SUFFIXES:
        return False
    if relative.parts[:2] == ('vendor', 'bin'):
        return False  # Composer bin proxies are unnecessary for the deployed app.
    return True


def _reject_symlink_components(root: Path, relative: Path) -> None:
    """Check every explicit allowlisted component before inspecting its child."""
    current = root
    for part in relative.parts:
        current = current / part
        if current.is_symlink():
            raise ReleasePackagingError(f'Symlink in release input: {relative}')


def collect(root: Path, *, include_vendor: bool) -> list[Path]:
    """Allowlisted files only, never follow symlinks or include private env files."""
    root = root.resolve()
    result: list[Path] = []
    for name in (*ROOT_FILES, *OPERATIONS_FILES, *RUNTIME_FILES):
        relative = Path(name)
        _reject_symlink_components(root, relative)
        path = root / relative
        if path.is_file():
            result.append(path)
    for folder in (SHIPPING_DIRS if include_vendor else SOURCE_DIRS):
        directory = root / folder
        if directory.is_symlink():
            raise ReleasePackagingError(f'Symlink in release input: {folder}')
        if not directory.exists():
            continue
        if not directory.is_dir():
            raise ReleasePackagingError(f'Invalid release directory: {folder}')
        for path in directory.rglob('*'):
            rel = path.relative_to(root)
            if path.is_symlink():
                if _allowed(rel):
                    raise ReleasePackagingError(f'Symlink in release input: {rel}')
                continue
            if not _allowed(rel) or not path.is_file():
                continue
            if not stat.S_ISREG(path.stat().st_mode):
                raise ReleasePackagingError(f'Non-regular release file: {rel}')
            result.append(path)
    return sorted(set(result), key=lambda p: p.relative_to(root).as_posix())


def stage_application(source: Path, destination: Path) -> int:
    """Copy allowlisted source assets (not vendor, caches, secrets or tests)."""
    source = source.resolve()
    destination = destination.resolve()
    if destination == source or source in destination.parents:
        raise ReleasePackagingError('Build workspace must be outside the source tree')
    # The routing map belongs to this exact staged release, never to an
    # earlier local build or untracked file in the source checkout.
    files = [file for file in collect(source, include_vendor=False)
             if file.relative_to(source).as_posix() != ASSET_URL_MAP]
    for file in files:
        rel = file.relative_to(source)
        target = destination / rel
        target.parent.mkdir(parents=True, exist_ok=True)
        shutil.copyfile(file, target)
    asset_count = 0
    asset_urls: dict[str, dict[str, str | int]] = {}
    for asset in (destination / 'webroot/assets').rglob('*'):
        if not asset.is_file() or asset.suffix.lower() not in ('.css', '.js'):
            continue
        if re.search(r'\.[0-9a-f]{12}$', asset.stem):
            continue
        payload = asset.read_bytes()
        digest = sha256(payload).hexdigest()[:12]
        fingerprinted = asset.with_name(f'{asset.stem}.{digest}{asset.suffix}')
        if fingerprinted.exists():
            raise ReleasePackagingError(f'Fingerprint asset path already exists: {fingerprinted.name}')
        fingerprinted.write_bytes(payload)
        key = asset.relative_to(destination / 'webroot').as_posix()
        asset_urls[key] = {'digest': digest, 'bytes': len(payload)}
        asset_count += 1
    asset_map = (json.dumps({'schema': ASSET_URL_MAP_SCHEMA, 'assets': asset_urls},
                            sort_keys=True, separators=(',', ':')) + '\n').encode('utf-8')
    if len(asset_map) > ASSET_URL_MAP_MAX_BYTES:
        raise ReleasePackagingError('Generated asset URL map exceeds the runtime bound')
    map_path = destination / ASSET_URL_MAP
    map_path.parent.mkdir(parents=True, exist_ok=True)
    map_path.write_bytes(asset_map)
    for relative in ('tmp', 'tmp/cache', 'tmp/cache/models', 'tmp/cache/persistent',
                     'tmp/cache/views', 'logs'):
        (destination / relative).mkdir(parents=True, exist_ok=True)
    for required in ('composer.json', 'composer.lock', 'webroot/index.php', 'src/Application.php'):
        if not (destination / required).is_file():
            raise ReleasePackagingError(f'Release input missing: {required}')
    return len(files) + asset_count + 1


def write_archive(stage: Path, output: Path) -> int:
    """Create a safe production ZIP without exposing local secrets."""
    stage = stage.resolve()
    output = output.resolve()
    if stage == output or stage in output.parents:
        raise ReleasePackagingError('Release output must be outside the build workspace')
    if not (stage / 'vendor/autoload.php').is_file():
        raise ReleasePackagingError('Production vendor/autoload.php is missing')
    if not (stage / 'composer.lock').is_file():
        raise ReleasePackagingError('Reproducible composer.lock is missing')
    files = collect(stage, include_vendor=True)
    output.parent.mkdir(parents=True, exist_ok=True)
    with zipfile.ZipFile(output, 'w', compression=zipfile.ZIP_DEFLATED, compresslevel=9) as bundle:
        for file in files:
            rel = file.relative_to(stage).as_posix()
            payload = file.read_bytes()
            info = zipfile.ZipInfo(rel, date_time=FIXED_DATE)
            info.compress_type = zipfile.ZIP_DEFLATED
            info.external_attr = 0o100644 << 16
            bundle.writestr(info, payload, compress_type=zipfile.ZIP_DEFLATED, compresslevel=9)
    return len(files)
