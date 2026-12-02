#!/usr/bin/env python3
"""Exercise a real MySQL dump and restore using only the two disposable CI schemas."""
import os
import secrets
import subprocess
import sys
import tempfile
from pathlib import Path


SOURCE_DB = "harfusha_lab_ci"
RESTORE_DB = "harfusha_recovery_ci"


def run(command: list[str], *, env: dict[str, str], input_file=None) -> str:
    result = subprocess.run(command, env=env, stdin=input_file, capture_output=True, text=True)
    if result.returncode:
        raise RuntimeError(f"{command[0]} failed ({result.returncode}): {result.stderr.strip()}")
    return result.stdout


def sql_value(value: str) -> str:
    return "'" + value.replace("\\", "\\\\").replace("'", "''") + "'"


def main() -> int:
    if (
        os.environ.get("GITHUB_ACTIONS") != "true"
        or not os.environ.get("MYSQL_CONTAINER")
        or os.environ.get("APP_ENV") != "testing"
        or os.environ.get("DB_NAME") != SOURCE_DB
        or os.environ.get("LAB_TEST_DB_CONFIRM") != SOURCE_DB
        or os.environ.get("DB_USER") != "lab_ci"
    ):
        print("Refusing backup round-trip outside the named CI test database", file=sys.stderr)
        return 2
    user = os.environ["DB_USER"]
    password = os.environ["DB_PASS"]
    target_password = os.environ["MYSQL_ROOT_PASSWORD"]
    container = os.environ["MYSQL_CONTAINER"]
    prefix = "ci-recovery-" + secrets.token_hex(8)
    override_slug = prefix
    draft_title = prefix + "-draft"
    public_title = prefix + "-published"
    created = "2026-12-03 12:00:00"
    first_published = "2026-12-03 12:10:00"
    published = "2026-12-03 12:10:00"
    override = (
        override_slug, "Override cs", "Override en", "active", "Problem cs", "Problem en",
        "Solution cs", "Solution en", "revision-base", "3", created,
    )
    journal_columns = (
        "title_cs", "title_en", "body_cs", "body_en", "category", "source_url", "is_public",
        "published_at", "project_slug", "entry_type", "revision", "first_published_at",
        "created_at", "updated_at", "search_text",
    )
    draft = (
        "Návrh", draft_title, "Draft body cs", "Draft body en", "Recovery", "", "0", created,
        "", "note", "1", "NULL", created, created, "Draft body cs Draft body en",
    )
    public = (
        "Zveřejněno", public_title, "Published body cs", "Published body en", "Recovery", "", "1",
        published, "", "note", "1", first_published, created, published,
        "Published body cs Published body en",
    )

    mysql_env = os.environ.copy() | {"MYSQL_PWD": password}
    root_env = mysql_env | {"MYSQL_PWD": target_password}
    docker = ["docker", "exec", "-i", "-e", "MYSQL_PWD", container]
    tcp = ["--protocol=TCP", "--host=127.0.0.1"]
    mysql = docker + ["mysql", *tcp, "--user=" + user, "--batch", "--skip-column-names"]
    root_mysql = docker + ["mysql", "--user=root", "--batch", "--skip-column-names"]
    dump = docker + ["mysqldump", *tcp, "--user=" + user, "--single-transaction", "--no-tablespaces", SOURCE_DB]
    source_insert = """
INSERT INTO project_overrides
  (slug, summary_cs, summary_en, status, problem_cs, problem_en, solution_cs, solution_en,
   base_revision, revision, updated_at)
VALUES ({override});
INSERT INTO journal_entries ({columns}) VALUES ({draft}), ({public});
""".format(
        override=", ".join(sql_value(value) for value in override),
        columns=", ".join(journal_columns),
        draft=", ".join((sql_value(value) if value != "NULL" else value) for value in draft),
        public=", ".join((sql_value(value) if value != "NULL" else value) for value in public),
    )

    with tempfile.TemporaryDirectory(prefix="harfusha-recovery-") as temp:
        dump_path = Path(temp) / "database.sql"
        target_created = False
        source_seeded = False
        try:
            run(root_mysql + ["--execute", f"CREATE DATABASE {RESTORE_DB} CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"], env=root_env)
            target_created = True
            run(root_mysql + ["--execute", f"GRANT ALL PRIVILEGES ON {RESTORE_DB}.* TO '{user}'@'%'"], env=root_env)
            source_seeded = True
            subprocess.run(mysql + [SOURCE_DB], input=source_insert, env=mysql_env, capture_output=True, text=True, check=True)

            select = f"""
SELECT JSON_ARRAY(slug, summary_cs, summary_en, status, problem_cs, problem_en, solution_cs,
                  solution_en, base_revision, revision, updated_at)
FROM project_overrides WHERE slug = {sql_value(override_slug)};
SELECT JSON_ARRAY(title_cs, title_en, body_cs, body_en, category, source_url, is_public,
                  published_at, project_slug, entry_type, revision, first_published_at,
                  created_at, updated_at, search_text)
FROM journal_entries WHERE title_en IN ({sql_value(draft_title)}, {sql_value(public_title)})
ORDER BY title_en;
"""
            original = run(mysql + ["--database=" + SOURCE_DB, "--execute", select], env=mysql_env)
            with dump_path.open("w", encoding="utf-8") as backup:
                result = subprocess.run(dump, env=mysql_env, stdout=backup, stderr=subprocess.PIPE, text=True)
            if result.returncode:
                raise RuntimeError(f"mysqldump failed ({result.returncode}): {result.stderr.strip()}")
            if dump_path.stat().st_size == 0:
                raise RuntimeError("mysqldump produced an empty backup")
            with dump_path.open("r", encoding="utf-8") as backup:
                subprocess.run(mysql + [RESTORE_DB], env=mysql_env, stdin=backup, capture_output=True, text=True, check=True)
            restored = run(mysql + ["--database=" + RESTORE_DB, "--execute", select], env=mysql_env)
            if restored != original:
                raise RuntimeError(f"restored fixture values differ from source\nsource:\n{original}restored:\n{restored}")
            lines = original.splitlines()
            if len(lines) != 3 or "null" not in lines[1].lower() or first_published not in lines[2]:
                raise RuntimeError("source fixture did not contain the expected draft and first publication")
        finally:
            cleanup = f"DELETE FROM project_overrides WHERE slug = {sql_value(override_slug)}; DELETE FROM journal_entries WHERE title_en IN ({sql_value(draft_title)}, {sql_value(public_title)});"
            try:
                if source_seeded:
                    subprocess.run(mysql + ["--database=" + SOURCE_DB, "--execute", cleanup], env=mysql_env, capture_output=True, text=True, check=True)
            finally:
                if target_created:
                    subprocess.run(root_mysql + ["--execute", f"DROP DATABASE {RESTORE_DB};"], env=root_env, capture_output=True, text=True, check=True)
    print(f"PASS: MySQL dump restored into {RESTORE_DB}; project override, draft and first-published journal values match.")
    return 0


if __name__ == "__main__":
    try:
        raise SystemExit(main())
    except (KeyError, OSError, RuntimeError, subprocess.CalledProcessError) as error:
        print(f"FAIL: {error}", file=sys.stderr)
        raise SystemExit(1)
