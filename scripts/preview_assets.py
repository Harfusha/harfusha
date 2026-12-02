"""Read the exact local, fingerprinted scripts emitted by an offline preview."""
from __future__ import annotations

import hashlib
from pathlib import Path
import re
from html.parser import HTMLParser


class _Scripts(HTMLParser):
    def __init__(self) -> None:
        super().__init__()
        self.urls: list[str] = []

    def handle_starttag(self, tag: str, attrs: list[tuple[str, str | None]]) -> None:
        if tag != 'script':
            return
        src = dict(attrs).get('src')
        if src:
            self.urls.append(src)


def script_contents(root: Path, markup: str) -> list[str]:
    parser = _Scripts()
    parser.feed(markup)
    output: list[str] = []
    for url in parser.urls:
        match = re.fullmatch(r'/(?:webroot/)?assets/js/([A-Za-z0-9_-]+)\.([0-9a-f]{12})\.js', url)
        if not match:
            raise ValueError(f'Unexpected script URL in preview: {url}')
        name, digest = match.groups()
        data = (root / 'webroot/assets/js' / f'{name}.js').read_bytes()
        if not hashlib.sha256(data).hexdigest().startswith(digest):
            raise ValueError(f'Stale script fingerprint in preview: {url}')
        output.append(data.decode('utf-8'))
    return output
