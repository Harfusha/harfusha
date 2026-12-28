<?php
declare(strict_types=1);

namespace App\Service;

use App\Domain\OperationsStatus;
use Cake\Database\Connection;
use Cake\Datasource\ConnectionManager;
use DateTimeImmutable;
use DateTimeZone;
use RuntimeException;
use Throwable;

/** Authenticated/CLI-only diagnostics. Never expose this output via a public route. */
final class OperationsService
{
    /** @return array{database:string,storage:string,github:string,github_age_hours:?int,ready:bool} */
    public function report(): array
    {
        $configured = (new ContentRepository())->hasDatabase();
        $reachable = false;
        $schemaReady = false;
        $lastSync = null;
        if ($configured) {
            try {
                $db = ConnectionManager::get('default');
                if (!$db instanceof Connection) {
                    throw new RuntimeException('Unsupported database driver');
                }
                $db->execute('SELECT 1');
                $reachable = true;
                // Zero-row probe validates the migrated schema and the columns
                // required by public rendering, import and editorial audit (including
                // merged_at and closed_at from migration 20261117000100 for OPS05).
                // Unlike a mere SELECT 1, incomplete installations cannot be ready.
                $db->execute('SELECT p.problem_cs, p.solution_en, p.base_revision, p.revision, j.is_public, j.project_slug, j.entry_type, j.search_text, j.revision, j.first_published_at, a.content_digest,
                    ga.repository, ga.merged_at, ga.closed_at, gr.pushed_at, gr.release_tag, gr.release_published_at, gr.release_url, gr.release_checked_at, sr.completed_at
                    FROM project_overrides p, journal_entries j, editorial_audit a,
                    github_activity ga, github_public_repos gr, sync_runs sr
                    LIMIT 0');

                // Confirm all checked-in migrations are registered in cake_migrations / phinxlog
                $migrationTable = $db->execute("SHOW TABLES LIKE 'cake_migrations'")->fetch('num');
                $tableName = is_array($migrationTable)
                    && isset($migrationTable[0])
                    && is_scalar($migrationTable[0])
                    ? (string)$migrationTable[0]
                    : '';
                if ($tableName === '') {
                    $phinx = $db->execute("SHOW TABLES LIKE 'phinxlog'")->fetch('num');
                    $tableName = is_array($phinx)
                        && isset($phinx[0])
                        && is_scalar($phinx[0])
                        ? (string)$phinx[0]
                        : '';
                }
                $required = [];
                $migrationFiles = glob(CONFIG . 'Migrations' . DS . '*.php');
                foreach (is_array($migrationFiles) ? $migrationFiles : [] as $file) {
                    if (preg_match('/^([0-9]{14})_/', basename($file), $matches) === 1) {
                        $required[] = $matches[1];
                    }
                }
                $applied = [];
                if (in_array($tableName, ['cake_migrations', 'phinxlog'], true)) {
                    foreach ($db->execute("SELECT version FROM `{$tableName}`")->fetchAll('assoc') as $migration) {
                        if (is_array($migration) && is_scalar($migration['version'] ?? null)) {
                            $applied[] = (string)$migration['version'];
                        }
                    }
                }
                $searchIndexRow = $db->execute('SELECT COUNT(*) AS missing FROM journal_entries WHERE search_text IS NULL')->fetch('assoc');
                $searchIndexReady = is_array($searchIndexRow)
                    && in_array($searchIndexRow['missing'] ?? null, [0, '0'], true);
                $schemaReady = $required !== [] && array_diff($required, $applied) === [] && $searchIndexReady;

                $row = $db->execute('SELECT completed_at AS last_sync FROM sync_runs WHERE source = :source ORDER BY id DESC LIMIT 1', [
                    'source' => 'github',
                ])->fetch('assoc');
                if (is_array($row) && is_string($row['last_sync'] ?? null)) {
                    $lastSync = new DateTimeImmutable($row['last_sync'], new DateTimeZone('UTC'));
                }
            } catch (Throwable) {
                // Never disclose table names or database driver errors publicly.
                // Distinguish a live connection with missing migrations from an
                // unreachable database; both must fail readiness.
                $schemaReady = false;
                $lastSync = null;
            }
        }

        return OperationsStatus::evaluate(
            $configured,
            $reachable,
            is_writable(TMP) && is_writable(CACHE) && is_writable(LOGS),
            $lastSync,
            new DateTimeImmutable('now', new DateTimeZone('UTC')),
            $schemaReady,
        );
    }
}
