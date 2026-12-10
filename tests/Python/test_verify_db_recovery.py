from __future__ import annotations

import importlib.util
import os
import tempfile
from contextlib import redirect_stderr, redirect_stdout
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
                       'HARFUSHA_RECOVERY_PASSWORD': 'test-user',
                       'HARFUSHA_RECOVERY_CONTAINER': 'harfusha-recovery-unit',
                       'HARFUSHA_RECOVERY_DATABASE': 'harfusha_recovery_unit',
                       'HARFUSHA_RECOVERY_TARGET_CONFIRM': 'harfusha-recovery-unit/harfusha_recovery_unit'}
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
                        mock.patch.object(RECOVERY, 'inspect_disposable_container', return_value='a' * 64), \
                        mock.patch.object(RECOVERY, 'run_admin_mysql', return_value=''), \
                        mock.patch.object(RECOVERY, 'restore_backup', return_value=0.01), \
                        mock.patch.object(RECOVERY, 'run_mysql_cmd', side_effect=[
                            history, 'merged_at closed_at', 'base_revision\nrevision', journal,
                            'release_tag\nrelease_published_at\nrelease_url\nrelease_checked_at',
                            'missing_search_text\n1' if missing == 'backfill' else 'missing_search_text\n0',
                            'github_activity 1',
                        ]), redirect_stdout(io.StringIO()):
                    self.assertEqual(RECOVERY.main(), 1)

    def test_unverified_container_stops_before_database_changes(self) -> None:
        with tempfile.TemporaryDirectory() as directory:
            backup = Path(directory) / 'backup.sql'
            backup.write_bytes(b'fixture')
            env = {
                'HARFUSHA_RECOVERY_BACKUP_FILE': str(backup),
                'HARFUSHA_RECOVERY_ROOT_PASSWORD': 'test-root',
                'HARFUSHA_RECOVERY_PASSWORD': 'test-user',
                'HARFUSHA_RECOVERY_CONTAINER': 'harfusha-recovery-unit',
                'HARFUSHA_RECOVERY_DATABASE': 'harfusha_recovery_unit',
                'HARFUSHA_RECOVERY_TARGET_CONFIRM': 'harfusha-recovery-unit/harfusha_recovery_unit',
            }
            with mock.patch.dict(os.environ, env, clear=True), \
                    mock.patch.object(RECOVERY, 'inspect_disposable_container', return_value=None), \
                    mock.patch.object(RECOVERY, 'run_admin_mysql') as admin, \
                    mock.patch.object(RECOVERY, 'run_mysql_cmd') as mysql, \
                    redirect_stdout(io.StringIO()), redirect_stderr(io.StringIO()):
                self.assertEqual(RECOVERY.main(), 2)
                admin.assert_not_called()
                mysql.assert_not_called()

    def test_mysql_environment_flag_precedes_container_for_every_exec(self) -> None:
        completed = mock.Mock(returncode=0, stdout='ok', stderr='')
        container_id = 'c' * 64
        with mock.patch.object(RECOVERY, 'CONTAINER_ID', container_id), \
                mock.patch.object(RECOVERY.subprocess, 'run', return_value=completed) as run:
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
            self.assertEqual(command[3:5], ['-e', 'MYSQL_PWD'])
            self.assertEqual(command[5], container_id)
            self.assertNotIn(RECOVERY.CONTAINER_NAME, command)
            self.assertEqual(command[6], 'mysql')

    def test_disposable_container_inspection_returns_only_a_running_labeled_id(self) -> None:
        container_id = 'a' * 64
        for result, expected in (
            (mock.Mock(returncode=0, stdout=f'{container_id}|true|true\n'), container_id),
            (mock.Mock(returncode=0, stdout=f'{container_id}|false|true\n'), None),
            (mock.Mock(returncode=0, stdout=f'{container_id}|true|false\n'), None),
            (mock.Mock(returncode=0, stdout='bad-id|true|true\n'), None),
            (mock.Mock(returncode=1, stdout=''), None),
        ):
            with self.subTest(expected=expected), mock.patch.object(RECOVERY.subprocess, 'run', return_value=result) as run:
                self.assertEqual(RECOVERY.inspect_disposable_container(), expected)
                command = run.call_args.args[0]
                self.assertEqual(command[:4], ['docker', 'inspect', '--type', 'container'])
                self.assertEqual(command[4], '--format')
                self.assertIn('org.harfusha.recovery-disposable', command[5])
                self.assertEqual(command[-1], RECOVERY.CONTAINER_NAME)

    def test_all_execs_use_the_id_returned_by_name_inspection(self) -> None:
        container_name = 'harfusha-recovery-unit'
        container_id = 'b' * 64
        with tempfile.TemporaryDirectory() as directory:
            backup = Path(directory) / 'backup.sql'
            backup.write_bytes(b'fixture')
            env = {
                'HARFUSHA_RECOVERY_BACKUP_FILE': str(backup),
                'HARFUSHA_RECOVERY_ROOT_PASSWORD': 'test-root',
                'HARFUSHA_RECOVERY_PASSWORD': 'test-user',
                'HARFUSHA_RECOVERY_CONTAINER': container_name,
                'HARFUSHA_RECOVERY_DATABASE': 'harfusha_recovery_unit',
                'HARFUSHA_RECOVERY_TARGET_CONFIRM': f'{container_name}/harfusha_recovery_unit',
            }
            results = [
                mock.Mock(returncode=0, stdout=f'{container_id}|true|true\n', stderr=''),
                mock.Mock(returncode=0, stdout='', stderr=''),
                mock.Mock(returncode=0, stdout='', stderr=''),
                mock.Mock(returncode=0, stdout=MIGRATIONS, stderr=''),
                mock.Mock(returncode=0, stdout='merged_at closed_at', stderr=''),
                mock.Mock(returncode=0, stdout='base_revision\nrevision', stderr=''),
                mock.Mock(returncode=0, stdout='project_slug\nentry_type\nrevision\nfirst_published_at\ncreated_at\nupdated_at\nsearch_text', stderr=''),
                mock.Mock(returncode=0, stdout='release_tag\nrelease_published_at\nrelease_url\nrelease_checked_at', stderr=''),
                mock.Mock(returncode=0, stdout='missing_search_text\n0', stderr=''),
                mock.Mock(returncode=0, stdout='github_activity 1', stderr=''),
                mock.Mock(returncode=0, stdout='', stderr=''),
            ]
            with mock.patch.dict(os.environ, env, clear=True), \
                    mock.patch.object(RECOVERY.subprocess, 'run', side_effect=results) as run, \
                    redirect_stdout(io.StringIO()):
                self.assertEqual(RECOVERY.main(), 0)

        commands = [call.args[0] for call in run.call_args_list]
        self.assertEqual(commands[0][-1], container_name)
        for command in commands[1:]:
            self.assertEqual(command[0:3], ['docker', 'exec', '-i'])
            self.assertEqual(command[5], container_id)
            self.assertNotIn(container_name, command)

    def test_destructive_target_requires_recovery_names_and_exact_confirmation(self) -> None:
        with tempfile.TemporaryDirectory() as directory:
            backup = Path(directory) / 'backup.sql'
            backup.write_bytes(b'fixture')
            base_env = {
                'HARFUSHA_RECOVERY_BACKUP_FILE': str(backup),
                'HARFUSHA_RECOVERY_ROOT_PASSWORD': 'test-root',
                'HARFUSHA_RECOVERY_PASSWORD': 'test-user',
            }
            cases = (
                base_env,
                base_env | {
                    'HARFUSHA_RECOVERY_CONTAINER': 'production-mysql',
                    'HARFUSHA_RECOVERY_DATABASE': 'harfusha_recovery_unit',
                    'HARFUSHA_RECOVERY_TARGET_CONFIRM': 'production-mysql/harfusha_recovery_unit',
                },
                base_env | {
                    'HARFUSHA_RECOVERY_CONTAINER': 'harfusha-recovery-unit',
                    'HARFUSHA_RECOVERY_DATABASE': 'harfusha_recovery_unit',
                    'HARFUSHA_RECOVERY_TARGET_CONFIRM': 'harfusha-recovery-other/harfusha_recovery_unit',
                },
            )
            for env in cases:
                with self.subTest(env=env), mock.patch.dict(os.environ, env, clear=True), \
                        mock.patch.object(RECOVERY, 'run_admin_mysql') as admin, \
                        mock.patch.object(RECOVERY, 'run_mysql_cmd') as mysql, \
                        redirect_stdout(io.StringIO()), redirect_stderr(io.StringIO()):
                    self.assertEqual(RECOVERY.main(), 2)
                    admin.assert_not_called()
                    mysql.assert_not_called()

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
                'HARFUSHA_RECOVERY_CONTAINER': 'harfusha-recovery-unit',
                'HARFUSHA_RECOVERY_DATABASE': 'harfusha_recovery_unit',
                'HARFUSHA_RECOVERY_TARGET_CONFIRM': 'harfusha-recovery-unit/harfusha_recovery_unit',
            }
            output = io.StringIO()
            with mock.patch.dict(os.environ, env, clear=False), \
                    mock.patch.object(RECOVERY, 'inspect_disposable_container', return_value='a' * 64), \
                    mock.patch.object(RECOVERY, 'run_admin_mysql', return_value='') as admin, \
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
        self.assertIn('Target:        harfusha-recovery-unit/harfusha_recovery_unit', output.getvalue())
        self.assertNotIn('2026-11-20 15:13:59', output.getvalue())
        initial_setup = admin.call_args_list[0].args[0]
        self.assertIn('CREATE DATABASE harfusha_recovery_unit', initial_setup)
        self.assertNotIn('DROP DATABASE', initial_setup)
        self.assertIn('DROP DATABASE IF EXISTS harfusha_recovery_unit', admin.call_args_list[-1].args[0])


if __name__ == '__main__':
    import unittest
    unittest.main()
