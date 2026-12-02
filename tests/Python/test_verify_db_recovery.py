from __future__ import annotations

import importlib.util
import os
import tempfile
from contextlib import redirect_stdout
from datetime import datetime, timezone
from pathlib import Path
from unittest import TestCase, mock
import io

ROOT = Path(__file__).resolve().parents[2]
SPEC = importlib.util.spec_from_file_location('verify_db_recovery', ROOT / 'scripts/verify-db-recovery.py')
assert SPEC is not None and SPEC.loader is not None
RECOVERY = importlib.util.module_from_spec(SPEC)
SPEC.loader.exec_module(RECOVERY)
MIGRATIONS = ('20261112000100 CreateLabTables\n'
              '20261112000200 AddEditorialFields\n'
              '20261113000100 AddEditorialAudit\n'
              '20261117000100 AddGithubActivityEventTimes\n'
              '20261202000100 AddEditorialRevisions\n'
              '20261202000200 AddPublicReleaseMetadata\n'
              '20261202000300 AddJournalSearchText\n')


class RecoveryCommandTests(TestCase):
    def test_incomplete_journal_search_restore_must_fail(self) -> None:
        for missing in ('migration', 'old_migration', 'mismatched_name', 'column', 'backfill'):
            with self.subTest(missing=missing), tempfile.TemporaryDirectory() as directory:
                backup = Path(directory) / 'backup.sql'
                backup.write_bytes(b'fixture')
                env = {'HARFUSHA_RECOVERY_BACKUP_FILE': str(backup),
                       'HARFUSHA_RECOVERY_ROOT_PASSWORD': 'test-root',
                       'HARFUSHA_RECOVERY_PASSWORD': 'test-user'}
                history = MIGRATIONS
                if missing == 'migration':
                    history = history.replace('20261202000300 AddJournalSearchText\n', '')
                elif missing == 'old_migration':
                    history = history.replace('20261112000100 CreateLabTables\n', '')
                elif missing == 'mismatched_name':
                    history = history.replace('20261112000100 CreateLabTables', '20261112000100 AddEditorialFields')
                journal = 'project_slug\nentry_type\nrevision\nfirst_published_at\ncreated_at\nupdated_at\n'
                if missing != 'column':
                    journal += 'search_text\n'
                with mock.patch.dict(os.environ, env, clear=False), \
                        mock.patch.object(RECOVERY, 'run_admin_mysql', return_value=''), \
                        mock.patch.object(RECOVERY, 'restore_backup', return_value=0.01), \
                        mock.patch.object(RECOVERY, 'run_mysql_cmd', side_effect=[
                            history, 'merged_at closed_at', 'base_revision\nrevision', journal,
                            'release_tag\nrelease_published_at\nrelease_url\nrelease_checked_at',
                            'missing_search_text\n1' if missing == 'backfill' else 'missing_search_text\n0',
                            'github_activity 1',
                        ]), redirect_stdout(io.StringIO()):
                    self.assertEqual(RECOVERY.main(), 1)

    def test_mysql_environment_flag_precedes_container_for_every_exec(self) -> None:
        completed = mock.Mock(returncode=0, stdout='ok', stderr='')
        with mock.patch.object(RECOVERY.subprocess, 'run', return_value=completed) as run:
            RECOVERY.run_admin_mysql('SELECT 1')
            RECOVERY.run_mysql_cmd('SELECT 1')
            with tempfile.TemporaryDirectory() as directory:
                backup = Path(directory) / 'backup.sql'
                backup.write_bytes(b'fixture')
                RECOVERY.restore_backup(str(backup), 'test_db')

        for call in run.call_args_list:
            command = call.args[0]
            self.assertEqual(command[0:3], ['docker', 'exec', '-i'])
            self.assertEqual(command[3:5], ['-e', 'MYSQL_PWD'])
            container = command.index(RECOVERY.CONTAINER_NAME)
            self.assertGreater(container, command.index('MYSQL_PWD'))
            self.assertEqual(command[container + 1], 'mysql')

    def test_report_uses_backup_file_mtime_and_never_fixed_timestamp(self) -> None:
        with tempfile.TemporaryDirectory() as directory:
            backup = Path(directory) / 'backup.sql'
            backup.write_text('fixture', encoding='utf-8')
            timestamp = 1790000000
            os.utime(backup, (timestamp, timestamp))
            expected = datetime.fromtimestamp(timestamp, timezone.utc).strftime('%Y-%m-%d %H:%M:%S')
            env = {
                'HARFUSHA_RECOVERY_BACKUP_FILE': str(backup),
                'HARFUSHA_RECOVERY_ROOT_PASSWORD': 'test-root',
                'HARFUSHA_RECOVERY_PASSWORD': 'test-user',
            }
            output = io.StringIO()
            with mock.patch.dict(os.environ, env, clear=False), \
                    mock.patch.object(RECOVERY, 'run_admin_mysql', return_value=''), \
                    mock.patch.object(RECOVERY, 'restore_backup', return_value=0.01), \
                    mock.patch.object(RECOVERY, 'run_mysql_cmd', side_effect=[
                        MIGRATIONS,
                        'merged_at closed_at',
                        'base_revision\nrevision',
                        'project_slug\nentry_type\nrevision\nfirst_published_at\ncreated_at\nupdated_at\nsearch_text',
                        'release_tag\nrelease_published_at\nrelease_url\nrelease_checked_at',
                        'missing_search_text\n0',
                        'github_activity 1',
                    ]), redirect_stdout(output):
                self.assertEqual(RECOVERY.main(), 0)

        self.assertIn(f'File modified UTC: {expected}', output.getvalue())
        self.assertNotIn('2026-11-20 15:13:59', output.getvalue())


if __name__ == '__main__':
    import unittest
    unittest.main()
