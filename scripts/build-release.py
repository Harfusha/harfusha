#!/usr/bin/env python3
"""Fail-closed, vendor-inclusive release builder for a machine running PHP 8.5.

Only builds after the real Composer, PHPStan, PHPUnit, MySQL and client test suite
returns success. This cannot be run in the isolated authoring environment.
"""
from __future__ import annotations
from pathlib import Path

from release_package import collect, stage_application, write_archive
from client_gates import client_test_files
import argparse
import secrets
import os
import shutil
import tempfile
import tarfile
import subprocess
import sys

ROOT=Path(__file__).resolve().parents[1]


def require(command: list[str]) -> None:
    print('Gate:', ' '.join(command), flush=True)
    subprocess.run(command, cwd=ROOT, check=True)


def composer_command() -> list[str]:
    phar = os.environ.get('COMPOSER_PHAR', '')
    if os.name == 'nt' and phar:
        if not Path(phar).is_file():
            raise SystemExit('COMPOSER_PHAR must point to an installed composer.phar')
        return ['php', phar]

    cmd = shutil.which('composer')
    return [cmd] if cmd else ['composer']


def verify_client_tests(root: Path) -> None:
    require(['node', '--test', *client_test_files(root)])


def verify_client_types(root: Path, tsc: str) -> None:
    assets = sorted((root / 'webroot/assets/js').glob('*.js'))
    if not assets or any(asset.is_symlink() or not asset.is_file() for asset in assets):
        raise RuntimeError('No JavaScript modules or unsafe JavaScript asset')
    require(['node', tsc, '--noEmit', '--allowJs', '--checkJs', '--strict', '--target', 'ES2022',
             '--lib', 'ES2022,DOM,DOM.Iterable', *(str(asset) for asset in assets)])


def main() -> None:
    parser=argparse.ArgumentParser(description='Verify, build and archive the production PHP 8.5 application')
    parser.add_argument('--output',type=Path,required=True)
    args=parser.parse_args()
    commit = subprocess.check_output(['git', 'rev-parse', 'HEAD'], cwd=ROOT, text=True).strip()
    subprocess.run(['git', 'diff', '--quiet', 'HEAD', '--'], cwd=ROOT, check=True)
    for file in ('composer.lock','vendor/autoload.php'):
        if not (ROOT/file).is_file():
            raise SystemExit(f'{file} is missing. Install Composer dependencies and commit the lockfile first.')
    php=subprocess.run(['php','-r','echo PHP_VERSION_ID;'],capture_output=True,text=True,check=True)
    if not (80512<=int(php.stdout.strip())<80600):
        raise SystemExit('Build requires PHP 8.5.12+ within the 8.5 branch')
    php_requirements="foreach(['intl','mbstring','pdo_mysql','simplexml','openssl'] as $e){if(!extension_loaded($e)){fwrite(STDERR,'Missing '.$e.PHP_EOL);exit(1);}}"
    require(['php','-r',php_requirements])
    composer = composer_command()
    if not shutil.which(composer[0]) or not shutil.which('node'):
        raise SystemExit('Composer and Node.js needed to run release gates on the build machine')
    # All checks must run BEFORE uninstalling dev packages, on the exact source
    # revision that will be archived. DB tests require a disposable MySQL DB.
    require(composer + ['validate','--strict'])
    require(composer + ['audit','--locked'])
    if os.environ.get('APP_ENV') != 'testing' or os.environ.get('APP_URL') != 'http://localhost:8765':
        raise SystemExit('Release gates require APP_ENV=testing and APP_URL=http://localhost:8765 (disposable DB)')
    # Never let a release-builder run migrations against a database whose name
    # might point to production. Explicit disposable database naming required.
    database = os.environ.get('DB_NAME', '')
    confirmation = os.environ.get('LAB_TEST_DB_CONFIRM', '')
    if not database.endswith(('_test', '_testing', '_ci')) or not database or database != confirmation:
        raise SystemExit('Release gate requires disposable DB_NAME and matching LAB_TEST_DB_CONFIRM')
    if os.environ.get('DB_HOST') not in ('localhost', '127.0.0.1', '::1', 'db'):
        raise SystemExit('Release gate requires local/container DB_HOST')
    if os.environ.get('DB_USER', '').lower() in ('', 'root', 'admin', 'administrator'):
        raise SystemExit('Release gate requires a dedicated unprivileged DB_USER')
    require(['php','bin/cake.php','migrations','migrate'])
    require(composer + ['quality'])
    print('Gate: start actual CakePHP HTTP smoke with ephemeral admin credentials', flush=True)
    smoke_env = os.environ.copy()
    smoke_env['LAB_SMOKE_ADMIN_PASSWORD'] = secrets.token_urlsafe(36)
    smoke_env['ADMIN_PASSWORD_HASH'] = subprocess.run(
        ['php', '-r', 'echo password_hash(getenv("LAB_SMOKE_ADMIN_PASSWORD"), PASSWORD_DEFAULT);'],
        env=smoke_env, text=True, capture_output=True, check=True,
    ).stdout
    python = sys.executable or 'python3'
    with (ROOT / 'tmp/http-smoke.log').open('w', encoding='utf-8') as log:
        server = subprocess.Popen(['php','-S','127.0.0.1:8765','-t','webroot','webroot/index.php'],
            cwd=ROOT, env=smoke_env, stdout=log, stderr=subprocess.STDOUT)
        try:
            subprocess.run([python, 'scripts/http-smoke.py'], cwd=ROOT, env=smoke_env, check=True)
            for browser in ('chromium', 'firefox', 'webkit'):
                command = [python, 'tests/Browser/server_smoke.py', '--base-url', 'http://localhost:8765', '--browser', browser]
                if browser == 'chromium':
                    command.append('--check-editor-errors')
                subprocess.run(command, cwd=ROOT, env=smoke_env, check=True)
        finally:
            server.terminate()
            try:
                server.wait(timeout=5)
            except subprocess.TimeoutExpired:
                server.kill()
                server.wait(timeout=5)
    require([python,'scripts/audit-public.py'])
    require([python,'-m','unittest','discover','-s','tests/Python','-v'])
    # Human review receipt is mandatory; never fabricate this in automated CI.
    require([python,'scripts/review-public-content.py','--verify'])
    require([python,'scripts/audit-rendered.py'])
    require([python,'scripts/audit-a11y.py'])
    for asset in sorted((ROOT / 'webroot/assets/js').glob('*.js')):
        require(['node', '--check', str(asset)])
    verify_client_tests(ROOT)
    # Real Chromium DOM smoke (renders offline templates, not CakePHP HTTP E2E).
    require([python,'tests/Browser/smoke.py'] + (['--chromium', os.environ['CHROMIUM_PATH']] if os.environ.get('CHROMIUM_PATH') else []))
    # TypeScript is a required release gate, not hosted code.
    tsc=ROOT/'node_modules/typescript/bin/tsc'
    if not tsc.is_file():
        raise SystemExit('Install typescript@5.8.3 on build machine for strict JavaScript checks')
    verify_client_types(ROOT, str(tsc))
    require([python,'scripts/review-public-content.py','--verify'])
    out=args.output.resolve()
    if out.is_relative_to(ROOT):
        raise SystemExit('Release ZIP must be written outside the application tree')
    # Never mutate the audited vendor directory or risk shipping development
    # dependencies. Build the deployable tree from the reviewed source/lock
    # inside a disposable directory and install only production dependencies.
    with tempfile.TemporaryDirectory(prefix='harfusha-prod-build-') as temp:
        stage = Path(temp) / 'app'
        stage.mkdir(parents=True)
        snapshot = Path(temp) / 'source'
        snapshot.mkdir()
        source_tar = Path(temp) / 'source.tar'
        subprocess.run(['git', 'archive', '--format=tar', '--output', str(source_tar), commit],
                       cwd=ROOT, check=True)
        with tarfile.open(source_tar) as archive:
            for member in archive.getmembers():
                if not (member.isfile() or member.isdir()):
                    raise SystemExit(f'Unsupported entry in committed source: {member.name}')
            archive.extractall(snapshot, filter='data')
        # The clean tracked-tree check above proves worktree content matches Git
        # after configured clean filters (including Windows CRLF normalization).
        # Compare paths here to reject ignored or untracked release inputs; raw
        # worktree bytes can differ from the LF-normalized Git archive on Windows.
        expected = {p.relative_to(snapshot).as_posix() for p in collect(snapshot, include_vendor=False)}
        actual = {p.relative_to(ROOT).as_posix() for p in collect(ROOT, include_vendor=False)}
        if actual != expected:
            extra = sorted(actual - expected)
            missing = sorted(expected - actual)
            raise SystemExit(f'Release input paths differ from the committed snapshot; extra={extra[:10]}, missing={missing[:10]}')
        count = stage_application(snapshot, stage)
        print(f'Gate: staging {count} reviewed source files in isolated directory', flush=True)
        print('Gate: Composer production-only install in staging', flush=True)
        subprocess.run(composer + ['install','--no-dev','--prefer-dist',
                        '--optimize-autoloader','--no-interaction','--no-progress'],
                       cwd=stage, check=True)
        subprocess.run(composer + ['check-platform-reqs','--no-dev'], cwd=stage, check=True)
        files, digest = write_archive(stage, out)
    print(f'Production ZIP: {out}, commit={commit}, files={files}, SHA256={digest}')

if __name__=='__main__':main()
