"""List intact page files owned by the offline preview renderer."""
from __future__ import annotations

import hashlib
import json
import os
from pathlib import Path, PurePosixPath
import re

_GENERATOR = 'harfusha-public-preview-v1'
MIN_PREVIEW_PAGES = 38
_PAGE_PATH = re.compile(r'(?:cs|en)/(?:[A-Za-z0-9_-]+/)*index\.html\Z')
_DIGEST = re.compile(r'[0-9a-f]{64}\Z')


def preview_root(repository_root: Path) -> Path:
    """Resolve HAFRUSHA_PREVIEW_DIR the same way as the PHP renderer."""
    configured = os.environ.get('HAFRUSHA_PREVIEW_DIR')
    if not configured:
        return repository_root / 'tmp' / 'public-preview'
    path = Path(configured)
    return path if path.is_absolute() else repository_root / path


def preview_pages(root: Path) -> list[Path]:
    """Return manifest-owned pages whose bytes still match the recorded hash."""
    manifest_path = root / '.harfusha-preview-manifest.json'
    if manifest_path.is_symlink():
        return []
    try:
        manifest = json.loads(manifest_path.read_text(encoding='utf-8'))
    except (OSError, json.JSONDecodeError):
        return []
    pages = manifest.get('pages') if isinstance(manifest, dict) and manifest.get('generator') == _GENERATOR else None
    if not isinstance(pages, dict):
        return []

    resolved_root = root.resolve()
    output = []
    for relative, expected in pages.items():
        if not isinstance(relative, str) or not _PAGE_PATH.fullmatch(relative):
            continue
        if not isinstance(expected, str) or not _DIGEST.fullmatch(expected):
            continue
        path = root.joinpath(*PurePosixPath(relative).parts)
        if path.is_symlink() or not path.is_file():
            continue
        try:
            path.resolve(strict=True).relative_to(resolved_root)
        except (OSError, ValueError):
            continue
        try:
            if hashlib.sha256(path.read_bytes()).hexdigest() == expected:
                output.append(path)
        except OSError:
            continue
    return sorted(output)


def require_preview_pages(root: Path) -> list[Path]:
    """Fail closed when no intact renderer-owned page can be discovered."""
    pages = preview_pages(root)
    if len(pages) < MIN_PREVIEW_PAGES:
        raise RuntimeError(f'Expected at least {MIN_PREVIEW_PAGES} manifest-verified pages in {root}, found {len(pages)}')
    return pages
