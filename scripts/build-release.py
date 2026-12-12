#!/usr/bin/env python3
"""Build a production ZIP for Harfusha's single staging host.

This command installs locked production Composer dependencies in a temporary
container and packages the current source tree. It does not run the application
test suite or require a public-content approval receipt.
"""
from __future__ import annotations

import argparse
import os
from pathlib import Path
import subprocess
import tempfile

ROOT = Path(__file__).resolve().parents[1]
DEFAULT_IMAGE = 'harfusha-php85-ci:20261118'

from release_package import stage_application, write_archive
from verify_archive import verify_archive


def main() -> None:
    parser = argparse.ArgumentParser(description='Build a production ZIP for the staging host')
    parser.add_argument('--output', type=Path, default=ROOT.parent / 'harfusha-release.zip')
    args = parser.parse_args()

    output = args.output.resolve()
    if output.is_relative_to(ROOT):
        raise SystemExit('Output ZIP must be outside the source root')
    output.parent.mkdir(parents=True, exist_ok=True)

    with tempfile.TemporaryDirectory(prefix='harfusha-release-') as temporary:
        work = Path(temporary)
        app = work / 'app'
        app.mkdir()
        container = f'harfusha-build-{os.getpid()}'
        try:
            print('Copying application files to temporary staging...')
            count = stage_application(ROOT, app)
            print(f'Copied {count} files.')

            subprocess.run(['docker', 'rm', '-f', container], capture_output=True)
            subprocess.run(['docker', 'run', '-d', '--name', container, DEFAULT_IMAGE, 'sleep', '300'], check=True)
            subprocess.run(['docker', 'exec', container, 'mkdir', '-p', '/app'], check=True)
            subprocess.run(['docker', 'cp', f'{app}/.', f'{container}:/app/'], check=True)
            subprocess.run([
                'docker', 'exec', '-w', '/app', container,
                'composer', 'install', '--no-dev', '--prefer-dist',
                '--optimize-autoloader', '--no-interaction', '--no-progress',
            ], check=True)
            print('Copying production dependencies into the temporary package...')
            subprocess.run(['docker', 'cp', f'{container}:/app/vendor', str(app / 'vendor')], check=True)
        finally:
            subprocess.run(['docker', 'rm', '-f', container], capture_output=True)

        files, _digest = write_archive(app, output)
        verify_archive(output, variant='production')
        print(f'Production ZIP ready: {output} ({files} files)')


if __name__ == '__main__':
    main()
