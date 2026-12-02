from __future__ import annotations

import importlib.util
import os
import subprocess
from pathlib import Path
from unittest import TestCase, mock

ROOT = Path(__file__).resolve().parents[2]
SPEC = importlib.util.spec_from_file_location("backup_round_trip", ROOT / "tests/Python/backup_round_trip.py")
assert SPEC is not None and SPEC.loader is not None
ROUND_TRIP = importlib.util.module_from_spec(SPEC)
SPEC.loader.exec_module(ROUND_TRIP)


class BackupRoundTripTests(TestCase):
    def test_missing_ci_flag_or_database_confirmation_never_runs_docker(self) -> None:
        for invalid in (
            {"GITHUB_ACTIONS": None},
            {"LAB_TEST_DB_CONFIRM": ""},
            {"LAB_TEST_DB_CONFIRM": "another_database"},
            {"DB_NAME": "production"},
        ):
            env = {
                "GITHUB_ACTIONS": "true",
                "MYSQL_CONTAINER": "test-container",
                "APP_ENV": "testing",
                "DB_NAME": "harfusha_lab_ci",
                "LAB_TEST_DB_CONFIRM": "harfusha_lab_ci",
                "DB_USER": "lab_ci",
            }
            for name, value in invalid.items():
                if value is None:
                    env.pop(name)
                else:
                    env[name] = value
            with self.subTest(invalid=invalid), mock.patch.dict(os.environ, env, clear=True), \
                    mock.patch.object(ROUND_TRIP.subprocess, "run") as run:
                self.assertEqual(ROUND_TRIP.main(), 2)
                run.assert_not_called()

    def test_existing_restore_database_is_never_dropped(self) -> None:
        env = self.valid_env()
        with mock.patch.dict(os.environ, env, clear=True), \
                mock.patch.object(ROUND_TRIP, "run", side_effect=RuntimeError("database already exists")) as run, \
                mock.patch.object(ROUND_TRIP.subprocess, "run") as subprocess_run:
            with self.assertRaisesRegex(RuntimeError, "already exists"):
                ROUND_TRIP.main()

        self.assertEqual(run.call_count, 1)
        self.assertIn("CREATE DATABASE harfusha_recovery_ci", run.call_args.args[0][-1])
        subprocess_run.assert_not_called()

    def test_target_drop_runs_even_when_source_cleanup_fails(self) -> None:
        env = self.valid_env()
        records = (
            '["ci-recovery-a", "Summary cs", "Summary en", "active", "Problem cs", "Problem en", "Solution cs", "Solution en", "base", 3, "2026-12-03 12:00:00"]\n'
            '["Draft", "draft", "body", "body", "Recovery", "", 0, "2026-12-03 12:00:00", "", "note", 1, null, "2026-12-03 12:00:00", "2026-12-03 12:00:00", "search"]\n'
            '["Published", "published", "body", "body", "Recovery", "", 1, "2026-12-03 12:10:00", "", "note", 1, "2026-12-03 12:10:00", "2026-12-03 12:00:00", "2026-12-03 12:10:00", "search"]\n'
        )
        completed = subprocess.CompletedProcess(args=[], returncode=0, stdout="", stderr="")
        dump_ran = False
        restore_ran = False

        def run_command(command, **kwargs):
            nonlocal dump_ran, restore_ran
            if command[-1].startswith("DROP DATABASE"):
                return completed
            if "--database=harfusha_lab_ci" in command and command[-1].startswith("DELETE FROM"):
                raise subprocess.CalledProcessError(1, command, stderr="source cleanup failed")
            if "mysqldump" in command:
                kwargs["stdout"].write("CREATE TABLE fixture;")
                dump_ran = True
            if command[-1] == "harfusha_recovery_ci" and kwargs.get("stdin") is not None:
                restore_ran = True
            return completed

        with mock.patch.dict(os.environ, env, clear=True), \
                mock.patch.object(ROUND_TRIP, "run", side_effect=["", "", records, records]), \
                mock.patch.object(ROUND_TRIP.subprocess, "run", side_effect=run_command) as subprocess_run:
            with self.assertRaises(subprocess.CalledProcessError) as failure:
                ROUND_TRIP.main()

        self.assertTrue(dump_ran)
        self.assertTrue(restore_ran)
        self.assertEqual(failure.exception.stderr, "source cleanup failed")
        self.assertTrue(any(call.args[0][-1].startswith("DROP DATABASE harfusha_recovery_ci") for call in subprocess_run.call_args_list))

    @staticmethod
    def valid_env() -> dict[str, str]:
        return {
            "GITHUB_ACTIONS": "true",
            "MYSQL_CONTAINER": "test-container",
            "APP_ENV": "testing",
            "DB_NAME": "harfusha_lab_ci",
            "LAB_TEST_DB_CONFIRM": "harfusha_lab_ci",
            "DB_USER": "lab_ci",
            "DB_PASS": "test-user",
            "MYSQL_ROOT_PASSWORD": "test-root",
        }


if __name__ == "__main__":
    import unittest
    unittest.main()
