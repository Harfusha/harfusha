"""Read exactly the declared local fingerprinted CSS and JS of an offline preview."""
from __future__ import annotations

import hashlib
from pathlib import Path
import re
from html.parser import HTMLParser


class _Assets(HTMLParser):
    def __init__(self) -> None:
        super().__init__()
        self.scripts: list[str] = []
        self.styles: list[str] = []

    def handle_starttag(self, tag: str, attrs: list[tuple[str, str | None]]) -> None:
        fields = dict(attrs)
        src = fields.get('src')
        href = fields.get('href')
        if tag == 'script' and src:
            self.scripts.append(src)
        if tag == 'link' and fields.get('rel') == 'stylesheet' and href:
            self.styles.append(href)


def _contents(root: Path, urls: list[str], kind: str) -> list[str]:
    output: list[str] = []
    for url in urls:
        match = re.fullmatch(r'/(?:webroot/)?assets/' + kind + r'/([A-Za-z0-9_-]+)\.([0-9a-f]{12})\.' + kind, url)
        if not match:
            raise ValueError(f'Unexpected asset URL in preview: {url}')
        name, digest = match.groups()
        data = (root / 'webroot/assets' / kind / f'{name}.{kind}').read_bytes()
        if not hashlib.sha256(data).hexdigest().startswith(digest):
            raise ValueError(f'Stale asset fingerprint in preview: {url}')
        output.append(data.decode('utf-8'))
    return output


def script_contents(root: Path, markup: str) -> list[str]:
    parser = _Assets()
    parser.feed(markup)
    return _contents(root, parser.scripts, 'js')


def stylesheet_contents(root: Path, markup: str) -> list[str]:
    parser = _Assets()
    parser.feed(markup)
    return _contents(root, parser.styles, 'css')
