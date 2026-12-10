#!/usr/bin/env python3
"""Reproducible recovery verification script for OPS03 and OPS06."""
import hashlib
import os
import re
import subprocess
import sys
import time
from datetime import datetime, timezone
from pathlib import Path

BACKUP_FILE = ''
CONTAINER_NAME = 'harfusha-mysql-ci'
CONTAINER_ID = ''
TEST_DB = 'harfusha_recovery_test'
ROOT_PASSWORD = ''
USER = 'lab_ci'
PASSWORD = ''


def docker_mysql_env(password: str) -> dict[str, str]:
    env = os.environ.copy()
    env['MYSQL_PWD'] = password
    return env

def inspect_disposable_container() -> str | None:
    command = [
        'docker', 'inspect', '--type', 'container',
        '--format', '{{.Id}}|{{.State.Running}}|{{index .Config.Labels "org.harfusha.recovery-disposable"}}',
        CONTAINER_NAME,
    ]
    try:
        result = subprocess.run(command, stdout=subprocess.PIPE, stderr=subprocess.PIPE, text=True)
    except OSError:
        return None
    if result.returncode != 0:
        return None
    parts = result.stdout.strip().split('|')
    if (
        len(parts) != 3
        or re.fullmatch(r'[0-9a-f]{64}', parts[0]) is None
        or parts[1:] != ['true', 'true']
    ):
        return None
    return parts[0]

def run_admin_mysql(sql: str) -> str:
    cmd = [
        'docker', 'exec', '-i', '-e', 'MYSQL_PWD', CONTAINER_ID,
        'mysql', '-uroot', '-e', sql
    ]
    res = subprocess.run(cmd, stdout=subprocess.PIPE, stderr=subprocess.PIPE, text=True,
                         env=docker_mysql_env(ROOT_PASSWORD))
    if res.returncode != 0:
        raise RuntimeError(f"MySQL admin error: {res.stderr}")
    return res.stdout

def run_mysql_cmd(sql: str) -> str:
    cmd = [
        'docker', 'exec', '-i', '-e', 'MYSQL_PWD', CONTAINER_ID,
        'mysql', f'-u{USER}', '-e', sql
    ]
    res = subprocess.run(cmd, stdout=subprocess.PIPE, stderr=subprocess.PIPE, text=True,
                         env=docker_mysql_env(PASSWORD))
    if res.returncode != 0:
        raise RuntimeError(f"MySQL error: {res.stderr}")
    return res.stdout

def restore_backup(sql_file: str, db_name: str) -> float:
    cmd = [
        'docker', 'exec', '-i', '-e', 'MYSQL_PWD', CONTAINER_ID,
        'mysql', f'-u{USER}', db_name
    ]
    with open(sql_file, 'rb') as f:
        start = time.perf_counter()
        res = subprocess.run(cmd, stdin=f, stdout=subprocess.PIPE, stderr=subprocess.PIPE, text=True,
                             env=docker_mysql_env(PASSWORD))
        duration = time.perf_counter() - start
    if res.returncode != 0:
        raise RuntimeError(f"Restore error: {res.stderr}")
    return duration

def main() -> int:
    global BACKUP_FILE, CONTAINER_NAME, CONTAINER_ID, TEST_DB, ROOT_PASSWORD, PASSWORD
    required = (
        'HARFUSHA_RECOVERY_BACKUP_FILE',
        'HARFUSHA_RECOVERY_ROOT_PASSWORD',
        'HARFUSHA_RECOVERY_PASSWORD',
        'HARFUSHA_RECOVERY_CONTAINER',
        'HARFUSHA_RECOVERY_DATABASE',
        'HARFUSHA_RECOVERY_TARGET_CONFIRM',
    )
    missing = [name for name in required if not os.environ.get(name)]
    if missing:
        print('FAIL: Set required environment variables: ' + ', '.join(missing), file=sys.stderr)
        return 2

    BACKUP_FILE = os.environ['HARFUSHA_RECOVERY_BACKUP_FILE']
    ROOT_PASSWORD = os.environ['HARFUSHA_RECOVERY_ROOT_PASSWORD']
    PASSWORD = os.environ['HARFUSHA_RECOVERY_PASSWORD']
    container_name = os.environ['HARFUSHA_RECOVERY_CONTAINER']
    database_name = os.environ['HARFUSHA_RECOVERY_DATABASE']
    confirmation = os.environ['HARFUSHA_RECOVERY_TARGET_CONFIRM']
    if (
        re.fullmatch(r'harfusha-recovery-[a-z0-9][a-z0-9-]*', container_name) is None
        or re.fullmatch(r'harfusha_recovery_[a-z0-9_]+', database_name) is None
        or confirmation != f'{container_name}/{database_name}'
    ):
        print(
            'FAIL: Recovery target must use a harfusha-recovery-* container and '
            'harfusha_recovery_* database, with HARFUSHA_RECOVERY_TARGET_CONFIRM='
            '<container>/<database>.',
            file=sys.stderr,
        )
        return 2
    CONTAINER_NAME = container_name
    TEST_DB = database_name
    if not os.path.exists(BACKUP_FILE):
        print(f"FAIL: Backup file not found: {BACKUP_FILE}", file=sys.stderr)
        return 1
    CONTAINER_ID = inspect_disposable_container()
    if CONTAINER_ID is None:
        print(
            'FAIL: Recovery container must exist, be running, and have label '
            'org.harfusha.recovery-disposable=true.',
            file=sys.stderr,
        )
        return 2

    with open(BACKUP_FILE, 'rb') as f:
        data = f.read()
    sha256 = hashlib.sha256(data).hexdigest()
    size = len(data)

    print(f"=== DB Recovery Verification (OPS03 / OPS06) ===")
    print(f"Source file:   {BACKUP_FILE}")
    print(f"File size:     {size} bytes")
    print(f"SHA-256:       {sha256}")
    modified = datetime.fromtimestamp(Path(BACKUP_FILE).stat().st_mtime, timezone.utc)
    print(f"File modified UTC: {modified:%Y-%m-%d %H:%M:%S}")
    print(f"Target:        {CONTAINER_NAME}/{TEST_DB} (disposable only)")

    # Step 1: Create isolated temporary database
    print("\n1. Preparing isolated recovery database...")
    run_admin_mysql(f"CREATE DATABASE {TEST_DB} CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci; GRANT ALL PRIVILEGES ON {TEST_DB}.* TO '{USER}'@'%'; FLUSH PRIVILEGES;")

    # Step 2: Restore backup
    print("2. Restoring database from backup...")
    duration = restore_backup(BACKUP_FILE, TEST_DB)
    print(f"   SQL import duration: {duration:.3f} s")

    # Step 3: Verify migration versions
    print("3. Validating migration versions...")
    migrations_out = run_mysql_cmd(f"USE {TEST_DB}; SELECT id, version, migration_name FROM cake_migrations ORDER BY id;")
    print(migrations_out.strip())
    migration_files = sorted((Path(__file__).resolve().parents[1] / 'config' / 'Migrations').glob('[0-9]*_*.php'))
    if not migration_files:
        print('FAIL: No checked-in migration files found!', file=sys.stderr)
        return 1
    applied = {tuple(line.split()[-2:]) for line in migrations_out.splitlines() if len(line.split()) >= 2}
    for path in migration_files:
        version, migration = path.stem.split('_', 1)
        if (version, migration) not in applied:
            print(f"FAIL: Migration {version} {migration} missing!", file=sys.stderr)
            return 1

    # Step 4: Verify critical columns (merged_at, closed_at)
    print("\n4. Validating table schema and columns...")
    cols_out = run_mysql_cmd(f"USE {TEST_DB}; SHOW COLUMNS FROM github_activity LIKE '%_at';")
    print(cols_out.strip())
    if 'merged_at' not in cols_out or 'closed_at' not in cols_out:
        print("FAIL: Columns merged_at or closed_at missing in github_activity!", file=sys.stderr)
        return 1

    for table, required_columns in (
        ('project_overrides', ('base_revision', 'revision')),
        ('journal_entries', ('project_slug', 'entry_type', 'revision', 'first_published_at', 'created_at', 'updated_at', 'search_text')),
        ('github_public_repos', ('release_tag', 'release_published_at', 'release_url', 'release_checked_at')),
    ):
        restored_columns = run_mysql_cmd(f"USE {TEST_DB}; SHOW COLUMNS FROM {table};")
        print(restored_columns.strip())
        names = {line.split()[0] for line in restored_columns.splitlines() if line.strip()}
        if not set(required_columns) <= names:
            print(f"FAIL: Missing required columns in {table}!", file=sys.stderr)
            return 1

    missing_search = run_mysql_cmd(f"USE {TEST_DB}; SELECT COUNT(*) AS missing_search_text FROM journal_entries WHERE search_text IS NULL;")
    if missing_search.strip().splitlines() != ['missing_search_text', '0']:
        print('FAIL: Journal search index is incomplete or could not be verified!', file=sys.stderr)
        return 1

    # Step 5: Verify record counts
    print("\n5. Checking restored key table counts...")
    counts_sql = f"""
    USE {TEST_DB};
    SELECT 'github_activity' AS tbl, COUNT(*) AS cnt FROM github_activity
    UNION ALL SELECT 'github_public_repos', COUNT(*) FROM github_public_repos
    UNION ALL SELECT 'project_overrides', COUNT(*) FROM project_overrides
    UNION ALL SELECT 'journal_entries', COUNT(*) FROM journal_entries
    UNION ALL SELECT 'editorial_audit', COUNT(*) FROM editorial_audit
    UNION ALL SELECT 'sync_runs', COUNT(*) FROM sync_runs;
    """
    counts_out = run_mysql_cmd(counts_sql)
    print(counts_out.strip())

    # Step 6: Cleanup isolated database
    run_admin_mysql(f"DROP DATABASE IF EXISTS {TEST_DB};")
    print("\n6. Isolated test database cleaned up.")
    print("Recovery verification completed successfully (PASS).")
    return 0

if __name__ == '__main__':
    sys.exit(main())
