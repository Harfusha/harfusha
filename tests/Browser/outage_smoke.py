#!/usr/bin/env python3
"""Check localized recovery links with an unreachable, isolated database target."""
from __future__ import annotations

from html.parser import HTMLParser
import os
from pathlib import Path
import shutil
import socket
import subprocess
import sys
import time
from urllib.error import HTTPError, URLError
from urllib.parse import urljoin, urlsplit
from urllib.request import urlopen


ROOT = Path(__file__).resolve().parents[2]
TIMEOUT = 15


class Links(HTMLParser):
    def __init__(self) -> None:
        super().__init__()
        self.hrefs: list[str] = []

    def handle_starttag(self, tag: str, attrs: list[tuple[str, str | None]]) -> None:
        if tag == 'a':
            href = dict(attrs).get('href')
            if href is not None:
                self.hrefs.append(href)


def get(url: str) -> tuple[int, str]:
    try:
        with urlopen(url, timeout=TIMEOUT) as response:
            return response.status, response.read().decode('utf-8', errors='replace')
    except HTTPError as error:
        return error.code, error.read().decode('utf-8', errors='replace')


def links(body: str) -> set[str]:
    parser = Links()
    parser.feed(body)
    return set(parser.hrefs)


def free_port() -> int:
    with socket.socket(socket.AF_INET, socket.SOCK_STREAM) as probe:
        probe.bind(('127.0.0.1', 0))
        return int(probe.getsockname()[1])


def stop(server: subprocess.Popen[str]) -> None:
    if server.poll() is not None:
        return
    server.terminate()
    try:
        server.wait(timeout=5)
    except subprocess.TimeoutExpired:
        server.kill()
        server.wait(timeout=5)


def start_server(php: str, env: dict[str, str]) -> tuple[subprocess.Popen[str], str]:
    for _ in range(5):
        port = free_port()
        base_url = f'http://127.0.0.1:{port}'
        env['APP_URL'] = base_url
        server = subprocess.Popen(
            [php, '-S', f'127.0.0.1:{port}', '-t', 'webroot', 'webroot/index.php'],
            cwd=ROOT,
            env=env,
            stdout=subprocess.DEVNULL,
            stderr=subprocess.DEVNULL,
            text=True,
        )
        deadline = time.monotonic() + TIMEOUT
        while time.monotonic() < deadline:
            if server.poll() is not None:
                break
            try:
                status, _ = get(base_url + '/cs/about')
                if status == 200:
                    return server, base_url
            except (TimeoutError, URLError, OSError):
                time.sleep(0.1)
        stop(server)
    raise RuntimeError('PHP built-in server did not start on an available loopback port')


def check_page(base_url: str, path: str, status_expected: int, targets: set[str], *, resolve_targets: bool = True) -> None:
    status, body = get(urljoin(base_url, path))
    assert status == status_expected, f'{path}: expected HTTP {status_expected}, got {status}'
    found = links(body)
    missing = targets - found
    assert not missing, f'{path}: missing links {sorted(missing)}; found {sorted(found)}'
    if resolve_targets:
        for target in targets:
            target_url = urljoin(base_url, target)
            target_status, _ = get(target_url)
            assert target_status == 200, f'{path}: {target} returned HTTP {target_status}'


def main() -> int:
    # CakePHP loads this file after app.php, so its presence could silently point elsewhere.
    local_config = ROOT / 'config' / 'app_local.php'
    if os.path.lexists(local_config):
        print(f'REFUSED: {local_config} exists; remove it from this isolated test checkout before running.', file=sys.stderr)
        return 2

    php = shutil.which('php')
    if php is None:
        print('PHP executable not found', file=sys.stderr)
        return 2

    db_socket = socket.socket(socket.AF_INET, socket.SOCK_STREAM)
    try:
        db_socket.bind(('127.0.0.1', 0))
        db_port = int(db_socket.getsockname()[1])
        # A bound non-listening socket reserves the port and guarantees DB connects fail.
        env = {key: os.environ[key] for key in ('PATH', 'SystemRoot', 'WINDIR', 'TEMP', 'TMP') if key in os.environ}
        env.update({
            'APP_ENV': 'testing',
            'DEBUG': 'false',
            'APP_URL': 'http://127.0.0.1',
            'SECURITY_SALT': '0123456789abcdef0123456789abcdef0123456789abcdef0123456789abcdef',
            'DB_HOST': '127.0.0.1',
            'DB_PORT': str(db_port),
            'DB_NAME': 'harfusha_outage_smoke',
            'DB_USER': 'outage_smoke',
            'DB_PASS': 'not-a-real-password',
        })
        server, base_url = start_server(php, env)
        for locale in ('cs', 'en'):
            recovery = {f'/{locale}/about', f'/{locale}/journal'}
            check_page(base_url, f'/{locale}/projects/nonexistent', 503, recovery)
            not_found = {f'/{locale}/projects', f'/{locale}/'}
            check_page(base_url, f'/{locale}/not-a-real-page', 404, not_found, resolve_targets=False)
    finally:
        if 'server' in locals():
            stop(server)
        db_socket.close()

    print('DB outage recovery links and localized 404 links passed for cs and en.')
    return 0


if __name__ == '__main__':
    try:
        raise SystemExit(main())
    except (AssertionError, RuntimeError) as error:
        print(f'FAIL: {error}', file=sys.stderr)
        raise SystemExit(1) from error
