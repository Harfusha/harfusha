<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use App\Controller\AdminController;
use App\Domain\JournalSearchTextV1;
use App\Domain\ProjectCatalog;
use App\Service\ContentRepository;
use App\Test\Support\HttpIntegrationTestCase;
use Cake\Database\Connection;
use Cake\Datasource\ConnectionManager;
use RuntimeException;

/**
 * Real HTTP -> ORM -> MySQL persistence verification.
 * Runs only against the explicitly confirmed disposable CI database.
 */
final class EditorialPersistenceTest extends HttpIntegrationTestCase
{
    private static function db(): Connection
    {
        $connection = ConnectionManager::get('default');
        if (!$connection instanceof Connection) {
            throw new RuntimeException('Test requires a real CakePHP database connection');
        }

        return $connection;
    }

    /**
     * @param array<string, string|int> $params
     * @return array<string, mixed>
     */
    private static function row(Connection $db, string $sql, array $params = []): array
    {
        $row = $db->execute($sql, $params)->fetch('assoc');
        if (!is_array($row)) {
            throw new RuntimeException('Expected persisted database row');
        }
        /** @var array<string, mixed> $row */
        return $row;
    }

    private static function text(mixed $value): string
    {
        if (!is_string($value)) {
            throw new RuntimeException('Expected text from the database');
        }

        return $value;
    }

    private static function number(mixed $value): int
    {
        if (is_int($value)) {
            return $value;
        }
        if (is_string($value) && ctype_digit($value)) {
            return (int)$value;
        }
        throw new RuntimeException('Expected integer from the database');
    }

    /**
     * The audit insert can fail even when the schema's required columns exist.
     * No partially updated project must survive that failed transaction.
     */
    public function testProjectChangeRollsBackWhenAuditInsertFails(): void
    {
        $db = self::db();
        $slug = 'local-ai-hub';
        $db->execute('DELETE FROM project_overrides WHERE slug = :slug', ['slug' => $slug]);
        $db->execute('CREATE TEMPORARY TABLE editorial_audit (
            id INT AUTO_INCREMENT PRIMARY KEY, entity_type VARCHAR(32),
            entity_key VARCHAR(100), action VARCHAR(32),
            content_digest CHAR(1) NOT NULL, occurred_at DATETIME
        )');
        try {
            $this->actingAsAdmin();
            $this->enableCsrfToken();
            $this->post('/admin/project', [
                'slug' => $slug,
                'revision_token' => self::projectToken($slug),
                'status' => 'maintenance',
                'summary_cs' => 'Test rollback',
                'summary_en' => 'Audit failure must roll back',
                'problem_cs' => '',
                'problem_en' => '',
                'solution_cs' => '',
                'solution_en' => '',
            ]);
            $this->assertResponseCode(503);
            $row = self::row($db, 'SELECT COUNT(*) AS total
                FROM project_overrides WHERE slug = :slug', ['slug' => $slug]);
            self::assertSame(0, self::number($row['total'] ?? null));
        } finally {
            $db->execute('DROP TEMPORARY TABLE IF EXISTS editorial_audit');
            $db->execute('DELETE FROM project_overrides WHERE slug = :slug', ['slug' => $slug]);
        }
    }

    /** An audit failure must not leave a partially published journal record. */
    public function testJournalCreationRollsBackWhenAuditInsertFails(): void
    {
        $db = self::db();
        $title = 'Audit receipt failure regression';
        $db->execute('CREATE TEMPORARY TABLE editorial_audit (
            id INT AUTO_INCREMENT PRIMARY KEY, entity_type VARCHAR(32),
            entity_key VARCHAR(100), action VARCHAR(32),
            content_digest CHAR(1) NOT NULL, occurred_at DATETIME
        )');
        try {
            $this->actingAsAdmin();
            $this->enableCsrfToken();
            $this->post('/admin/journal', [
                'category' => 'Integration',
                'title_cs' => 'Test vrácení změny',
                'title_en' => $title,
                'body_cs' => 'Původní zápis',
                'body_en' => 'No partial publication',
                'visibility' => 'public',
            ]);
            $this->assertResponseCode(503);
            $row = self::row($db, 'SELECT COUNT(*) AS total
                FROM journal_entries WHERE title_en = :title', ['title' => $title]);
            self::assertSame(0, self::number($row['total'] ?? null));
        } finally {
            $db->execute('DROP TEMPORARY TABLE IF EXISTS editorial_audit');
            $db->execute('DELETE FROM journal_entries WHERE title_en = :title', ['title' => $title]);
        }
    }

    public function testProjectOverridePersistsAndProducesAuditReceipt(): void
    {
        $this->actingAsAdmin();
        $this->enableCsrfToken();
        $values = [
            'slug' => 'local-ai-hub', 'status' => 'maintenance',
            'revision_token' => self::projectToken('local-ai-hub'),
            'summary_cs' => 'Ověřený text pro test', 'summary_en' => 'Verified integration text',
            'problem_cs' => '', 'problem_en' => '', 'solution_cs' => '', 'solution_en' => '',
        ];
        $db = self::db();
        try {
            $this->post('/admin/project', $values);
            $this->assertRedirect('/admin?saved=1');
            $this->post('/admin/project', $values);
            $this->assertResponseCode(409);
            $record = self::row($db, 'SELECT summary_en,status FROM project_overrides WHERE slug = :slug', [
                'slug' => 'local-ai-hub',
            ]);
            self::assertSame('Verified integration text', self::text($record['summary_en'] ?? null));
            self::assertSame('maintenance', self::text($record['status'] ?? null));
            $audit = self::row($db, 'SELECT COUNT(*) AS total FROM editorial_audit WHERE entity_type = :type AND entity_key = :key', [
                'type' => 'project', 'key' => 'local-ai-hub',
            ]);
            self::assertGreaterThan(0, self::number($audit['total'] ?? null));
        } finally {
            $db->execute('DELETE FROM editorial_audit WHERE entity_type = :type AND entity_key = :key', [
                'type' => 'project', 'key' => 'local-ai-hub',
            ]);
            $db->execute('DELETE FROM project_overrides WHERE slug = :slug', ['slug' => 'local-ai-hub']);
        }
    }

    /** A disposable shadow of the editorial table, including its nonbinary slug collation. */
    private static function shadowProjectOverrides(Connection $db): void
    {
        $db->execute('CREATE TEMPORARY TABLE project_overrides (
            slug VARCHAR(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci PRIMARY KEY,
            summary_cs TEXT NOT NULL, summary_en TEXT NOT NULL, status VARCHAR(20) NOT NULL,
            problem_cs TEXT NULL, problem_en TEXT NULL, solution_cs TEXT NULL, solution_en TEXT NULL,
            updated_at DATETIME NULL, base_revision VARCHAR(64) NOT NULL, revision INT UNSIGNED NOT NULL
        )');
    }

    private static function insertDetailOverride(Connection $db, string $slug, string $baseRevision, int $revision): void
    {
        $db->execute("INSERT INTO project_overrides
            (slug, summary_cs, summary_en, status, problem_cs, problem_en, solution_cs, solution_en, base_revision, revision)
            VALUES (:slug, 'Ověřený test detailu', 'Verified detail isolation fixture', 'maintenance', '', '', '', '', :base, :revision)", [
            'slug' => $slug, 'base' => $baseRevision, 'revision' => $revision,
        ]);
    }

    public function testProjectDetailsIsolateUnrelatedCorruptEditorialRows(): void
    {
        $db = self::db();
        $catalog = new ProjectCatalog(ROOT . '/data');
        $valid = $catalog->find('local-ai-hub');
        $corrupt = $catalog->find('mutaui');
        self::assertNotNull($valid);
        self::assertNotNull($corrupt);
        self::shadowProjectOverrides($db);
        try {
            self::insertDetailOverride($db, $valid->slug, $valid->editorialContentRevision(), 2);
            self::insertDetailOverride($db, $corrupt->slug, $corrupt->editorialContentRevision(), 0);
            // An unreviewed database row cannot create another public project.
            self::insertDetailOverride($db, 'editorial-only-fixture', str_repeat('0', 64), 1);
            foreach (['/en/projects/', '/api/v1/projects/'] as $prefix) {
                $this->get($prefix . 'local-ai-hub?lang=en');
                $this->assertResponseOk();
                $this->assertResponseContains('Verified detail isolation fixture');
                $this->get($prefix . 'mutaui?lang=en');
                $this->assertResponseCode(503);
                $this->get($prefix . 'editorial-only-fixture?lang=en');
                $this->assertResponseCode(404);
                $this->get($prefix . 'unknown-detail-fixture?lang=en');
                $this->assertResponseCode(404);
            }
            // The aggregate still requires every curated editorial row to be valid.
            $this->get('/api/v1/projects?lang=en');
            $this->assertResponseCode(503);

            // Sitemap route existence is curated-only; an unrelated corrupt
            // editorial projection cannot hide known canonical project URLs,
            // and an unreviewed editorial row cannot invent a new route.
            $this->get('/sitemap.xml');
            $this->assertResponseOk();
            foreach ($catalog->projects() as $project) {
                foreach (['cs', 'en'] as $locale) {
                    $this->assertResponseContains('/' . $locale . '/projects/' . $project->slug . '</loc>');
                }
            }
            $this->assertResponseNotContains('/projects/editorial-only-fixture');
            $this->assertResponseNotContains('/projects/unknown-detail-fixture');
            $this->assertResponseNotContains('Verified detail isolation fixture');
        } finally {
            $db->execute('DROP TEMPORARY TABLE IF EXISTS project_overrides');
        }
    }

    public function testProjectDetailRetainsCanonicalSlugAndStaleEditorialRevision(): void
    {
        $db = self::db();
        $source = (new ProjectCatalog(ROOT . '/data'))->find('local-ai-hub');
        self::assertNotNull($source);
        self::shadowProjectOverrides($db);
        try {
            self::insertDetailOverride($db, 'LOCAL-AI-HUB', $source->editorialContentRevision(), 3);
            // Establish the SQL collation witness: the lower-case lookup matches the alias.
            $row = self::row($db, 'SELECT slug FROM project_overrides WHERE slug = :slug', ['slug' => $source->slug]);
            self::assertSame('LOCAL-AI-HUB', $row['slug']);
            $repository = new ContentRepository();
            self::assertNull($repository->findProject('LOCAL-AI-HUB'));
            $detail = $repository->findProject($source->slug);
            self::assertNotNull($detail);
            self::assertSame($source->summaryEn, $detail->summaryEn);
            self::assertSame(0, $detail->editorialRevision);

            // A canonical, stale override retains curated prose and its actual revision receipt.
            $db->execute('UPDATE project_overrides SET slug = :slug, base_revision = :base', [
                'slug' => $source->slug, 'base' => str_repeat('0', 64),
            ]);
            $detail = $repository->findProject($source->slug);
            self::assertNotNull($detail);
            self::assertSame($source->summaryEn, $detail->summaryEn);
            self::assertSame(3, $detail->editorialRevision);
            self::assertTrue($detail->editorialStale);

            // The next read observes a real correction; no stale request-level cache was added.
            $db->execute('UPDATE project_overrides SET base_revision = :base', ['base' => $source->editorialContentRevision()]);
            $detail = $repository->findProject($source->slug);
            self::assertNotNull($detail);
            self::assertSame('Verified detail isolation fixture', $detail->summaryEn);
            self::assertSame(3, $detail->editorialRevision);
            self::assertFalse($detail->editorialStale);
        } finally {
            $db->execute('DROP TEMPORARY TABLE IF EXISTS project_overrides');
        }
    }

    public function testProjectDetailPreservesOptionalReleaseReceiptGate(): void
    {
        $db = self::db();
        $source = (new ProjectCatalog(ROOT . '/data'))->find('local-ai-hub');
        self::assertNotNull($source);
        self::shadowProjectOverrides($db);
        try {
            self::insertDetailOverride($db, $source->slug, $source->editorialContentRevision(), 2);
            $db->execute('CREATE TEMPORARY TABLE github_public_repos (
                repo_url VARCHAR(255), release_tag VARCHAR(100), release_published_at DATETIME,
                release_url VARCHAR(512), release_checked_at DATETIME
            )');
            try {
                $db->execute('CREATE TEMPORARY TABLE sync_runs (source VARCHAR(40), completed_at DATETIME)');
                try {
                    $tag = 'fixture-detail-release';
                    $checked = gmdate('Y-m-d H:i:s', time() - 30);
                    $beforeCheck = gmdate('Y-m-d H:i:s', time() - 60);
                    $db->execute('INSERT INTO github_public_repos VALUES (:repo, :tag, :published, :url, :checked)', [
                        'repo' => $source->repo, 'tag' => $tag, 'published' => $beforeCheck,
                        'url' => $source->repo . '/releases/tag/' . $tag, 'checked' => $checked,
                    ]);
                    $db->execute("INSERT INTO sync_runs VALUES ('github', :completed)", ['completed' => $beforeCheck]);
                    $repository = new ContentRepository();
                    $detail = $repository->findProject($source->slug);
                    self::assertNotNull($detail);
                    self::assertSame($source->latestPublicRelease, $detail->latestPublicRelease);
                    self::assertSame('Verified detail isolation fixture', $detail->summaryEn);
                    $db->execute("UPDATE sync_runs SET completed_at = :completed WHERE source = 'github'", ['completed' => $checked]);
                    $detail = $repository->findProject($source->slug);
                    self::assertNotNull($detail);
                    self::assertSame($tag, $detail->latestPublicRelease);
                    self::assertSame(2, $detail->editorialRevision);
                    self::assertSame($checked, $detail->releaseCheckedAt);
                    $editorial = $repository->findProject($source->slug, includeImportedReleases: false);
                    self::assertNotNull($editorial);
                    self::assertSame($source->latestPublicRelease, $editorial->latestPublicRelease);
                    self::assertSame($source->releaseCheckedAt, $editorial->releaseCheckedAt);
                    self::assertSame(AdminController::projectRevisionToken($detail), AdminController::projectRevisionToken($editorial));

                    $catalogue = [];
                    foreach ($repository->projects(includeImportedReleases: false) as $entry) {
                        $catalogue[$entry->slug] = $entry;
                    }
                    self::assertArrayHasKey($source->slug, $catalogue);
                    self::assertSame($editorial->summaryEn, $catalogue[$source->slug]->summaryEn);
                    self::assertSame(2, $catalogue[$source->slug]->editorialRevision);
                    self::assertSame($source->latestPublicRelease, $catalogue[$source->slug]->latestPublicRelease);
                    self::assertSame(AdminController::projectRevisionToken($detail), AdminController::projectRevisionToken($catalogue[$source->slug]));
                } finally {
                    $db->execute('DROP TEMPORARY TABLE IF EXISTS sync_runs');
                }
            } finally {
                $db->execute('DROP TEMPORARY TABLE IF EXISTS github_public_repos');
            }
        } finally {
            $db->execute('DROP TEMPORARY TABLE IF EXISTS project_overrides');
        }
    }

    public function testProjectResetPreservesAuditAndRejectsStaleToken(): void
    {
        $this->actingAsAdmin();
        $this->enableCsrfToken();
        $slug = 'local-ai-hub';
        $db = self::db();
        try {
            $this->get('/admin');
            $this->assertResponseOk();
            $this->assertResponseContains('<form action="/admin/project" method="post" data-editor-action>');
            $this->assertResponseContains('<input type="hidden" name="operation" value="reset">');
            $this->post('/admin/project', [
                'slug' => $slug, 'status' => 'maintenance', 'revision_token' => self::projectToken($slug),
                'summary_cs' => 'Změněný text', 'summary_en' => 'Changed text',
                'problem_cs' => '', 'problem_en' => '', 'solution_cs' => '', 'solution_en' => '',
            ]);
            $this->assertRedirect('/admin?saved=1');
            $token = self::projectToken($slug);
            $this->post('/admin/project', ['slug' => $slug, 'revision_token' => $token, 'operation' => 'reset']);
            $this->assertResponseCode(422);
            $this->post('/admin/project', ['slug' => $slug, 'revision_token' => $token, 'operation' => 'reset', 'confirm_reset' => 'yes']);
            $this->assertRedirect('/admin?saved=1');
            $source = (new ProjectCatalog(ROOT . '/data'))->find($slug);
            self::assertNotNull($source);
            $record = self::row($db, 'SELECT summary_cs, summary_en, revision FROM project_overrides WHERE slug = :slug', ['slug' => $slug]);
            self::assertSame($source->summaryCs, self::text($record['summary_cs'] ?? null));
            self::assertSame($source->summaryEn, self::text($record['summary_en'] ?? null));
            self::assertGreaterThan(1, self::number($record['revision'] ?? null));
            $audit = self::row($db, "SELECT COUNT(*) AS total FROM editorial_audit WHERE entity_type = 'project' AND entity_key = :slug AND action IN ('update', 'reset')", ['slug' => $slug]);
            self::assertGreaterThanOrEqual(2, self::number($audit['total'] ?? null));
            $this->post('/admin/project', ['slug' => $slug, 'revision_token' => $token, 'operation' => 'reset', 'confirm_reset' => 'yes']);
            $this->assertResponseCode(409);
        } finally {
            $db->execute("DELETE FROM editorial_audit WHERE entity_type = 'project' AND entity_key = :slug", ['slug' => $slug]);
            $db->execute('DELETE FROM project_overrides WHERE slug = :slug', ['slug' => $slug]);
        }
    }

    public function testAjaxEditorialReceiptOnlyFollowsSuccessfulMutation(): void
    {
        $this->actingAsAdmin();
        $this->enableCsrfToken();
        $db = self::db();
        $slug = 'local-ai-hub';
        $title = 'AJAX receipt ' . bin2hex(random_bytes(6));
        $id = 0;
        $receiptRequest = ['headers' => ['X-Harfusha-Editorial-Response' => 'receipt-v1']];
        try {
            $projectToken = self::projectToken($slug);
            $this->configRequest($receiptRequest);
            $this->post('/admin/project', [
                'slug' => $slug, 'revision_token' => $projectToken,
                'operation' => 'reset', 'confirm_reset' => 'yes',
            ]);
            $this->assertResponseCode(204);
            $this->assertHeaderContains('X-Harfusha-Editorial-Receipt', 'save-v1');
            $this->assertHeaderContains('Cache-Control', 'no-store');
            $this->configRequest($receiptRequest);
            $this->post('/admin/project', [
                'slug' => $slug, 'revision_token' => $projectToken,
                'operation' => 'reset', 'confirm_reset' => 'yes',
            ]);
            $this->assertResponseCode(409);
            $this->assertHeaderNotContains('X-Harfusha-Editorial-Receipt', 'save-v1');

            $values = [
                'category' => 'Integration', 'title_cs' => 'Test potvrzení', 'title_en' => $title,
                'body_cs' => 'Testovací koncept', 'body_en' => 'Test draft', 'visibility' => 'draft',
                'project_slug' => 'harfusha-lab', 'entry_type' => 'fix', 'source_url' => '/projects/harfusha-lab',
            ];
            $this->configRequest($receiptRequest);
            $this->post('/admin/journal', $values);
            $this->assertResponseCode(204);
            $this->assertHeaderContains('X-Harfusha-Editorial-Receipt', 'save-v1');
            $row = self::row($db, 'SELECT id, revision FROM journal_entries WHERE title_en = :title', ['title' => $title]);
            $id = self::number($row['id'] ?? null);
            self::assertSame(1, self::number($row['revision'] ?? null));
            $journalToken = self::journalToken($id);
            $this->configRequest($receiptRequest);
            $this->post('/admin/journal/update', [
                'id' => (string)$id, 'operation' => 'save', 'revision_token' => $journalToken,
                ...array_replace($values, ['body_en' => 'Updated test draft']),
            ]);
            $this->assertResponseCode(204);
            $this->assertHeaderContains('X-Harfusha-Editorial-Receipt', 'save-v1');
            $row = self::row($db, 'SELECT body_en, revision FROM journal_entries WHERE id = :id', ['id' => $id]);
            self::assertSame('Updated test draft', self::text($row['body_en'] ?? null));
            self::assertSame(2, self::number($row['revision'] ?? null));
            $this->configRequest($receiptRequest);
            $this->post('/admin/journal/update', [
                'id' => (string)$id, 'operation' => 'publish', 'revision_token' => $journalToken,
            ]);
            $this->assertResponseCode(409);
            $this->assertHeaderNotContains('X-Harfusha-Editorial-Receipt', 'save-v1');
        } finally {
            $db->execute("DELETE FROM editorial_audit WHERE entity_type = 'project' AND entity_key = :slug", ['slug' => $slug]);
            $db->execute('DELETE FROM project_overrides WHERE slug = :slug', ['slug' => $slug]);
            // Recover the exact synthetic fixture even if an assertion fails
            // after its create transaction but before its ID was recorded.
            if ($id === 0) {
                $record = $db->execute('SELECT id FROM journal_entries WHERE title_en = :title', ['title' => $title])->fetch('assoc');
                if (is_array($record)) {
                    $id = self::number($record['id'] ?? null);
                }
            }
            if ($id !== 0) {
                $db->execute('DELETE FROM editorial_audit WHERE entity_type = :type AND entity_key = :key', [
                    'type' => 'journal', 'key' => (string)$id,
                ]);
                $db->execute('DELETE FROM journal_entries WHERE id = :id', ['id' => $id]);
            }
        }
    }

    public function testDraftCanBePublishedAndUnpublishedWithoutLeakingHtml(): void
    {
        $this->actingAsAdmin();
        $this->enableCsrfToken();
        $id = 0;
        $db = self::db();
        $values = [
            'category' => 'Integration', 'title_cs' => 'Jednorázový test', 'title_en' => 'One-time test',
            'body_cs' => '<script>alert(1)</script> běžný text',
            'body_en' => '<script>alert(1)</script> plain text', 'visibility' => 'draft',
            'project_slug' => 'harfusha-lab', 'entry_type' => 'fix', 'source_url' => '/projects/harfusha-lab',
        ];
        try {
            $this->post('/admin/journal', $values);
            $this->assertRedirect('/admin?saved=1');
            // The POST sets a server-side receipt. The CakePHP integration
            // harness does not propagate mutated sessions between requests,
            // so explicitly seed the next request as a redirected browser would.
            $this->assertSession(true, 'lab.saveConfirmed');
            $this->actingAsAdmin(['lab.saveConfirmed' => true]);
            $this->get('/admin?saved=1');
            $this->assertResponseOk();
            $this->assertResponseContains('Changes saved successfully.');
            $this->assertSessionNotHasKey('lab.saveConfirmed');
            $row = self::row($db, 'SELECT id,is_public,search_text FROM journal_entries WHERE title_en = :title ORDER BY id DESC LIMIT 1', [
                'title' => 'One-time test',
            ]);
            $id = self::number($row['id'] ?? null);
            self::assertSame(0, self::number($row['is_public'] ?? null));
            self::assertSame(JournalSearchTextV1::fromRecord($values), self::text($row['search_text'] ?? null));

            $updatedValues = array_replace($values, [
                'title_cs' => 'Změněný jednorázový test',
                'title_en' => 'Updated one-time test',
                'body_cs' => '<script>alert(1)</script> změněný text',
                'body_en' => '<script>alert(1)</script> updated text',
            ]);
            $this->post('/admin/journal/update', [
                'id' => (string)$id,
                'operation' => 'save',
                'revision_token' => self::journalToken($id),
                ...$updatedValues,
            ]);
            $this->assertRedirect('/admin?saved=1#manage-notes');
            $this->assertSession(true, 'lab.saveConfirmed');
            $row = self::row($db, 'SELECT search_text FROM journal_entries WHERE id = :id', ['id' => $id]);
            self::assertSame(JournalSearchTextV1::fromRecord($updatedValues), self::text($row['search_text'] ?? null));

            $this->post('/admin/journal/update', ['id' => (string)$id, 'operation' => 'publish', 'revision_token' => self::journalToken($id)]);
            $this->assertRedirect('/admin?saved=1#manage-notes');
            $row = self::row($db, 'SELECT is_public,published_at FROM journal_entries WHERE id = :id', ['id' => $id]);
            self::assertSame(1, self::number($row['is_public'] ?? null));
            self::assertNotEmpty($row['published_at'] ?? null);

            // An already public note must keep its original publication date
            // even when an administrator submits the publish operation again.
            $connectionDate = '2024-01-02 03:04:05';
            $db->execute('UPDATE journal_entries SET published_at = :published WHERE id = :id', [
                'published' => $connectionDate, 'id' => $id,
            ]);
            $this->post('/admin/journal/update', ['id' => (string)$id, 'operation' => 'publish', 'revision_token' => self::journalToken($id)]);
            $this->assertRedirect('/admin?saved=1#manage-notes');
            $row = self::row($db, 'SELECT published_at FROM journal_entries WHERE id = :id', ['id' => $id]);
            self::assertSame($connectionDate, self::text($row['published_at'] ?? null));
            // Keep this new post in the RSS feed's latest-30 window below.
            $db->execute('UPDATE journal_entries SET published_at = :published WHERE id = :id', [
                'published' => gmdate('Y-m-d H:i:s'), 'id' => $id,
            ]);

            $this->get('/cs/journal');
            $this->assertResponseOk();
            $this->assertResponseContains('&lt;script&gt;alert(1)&lt;/script&gt;');
            $this->assertResponseContains('id="entry-db-' . $id . '"');

            $this->get('/cs/feed.xml');
            $this->assertResponseOk();
            $this->assertResponseContains('/cs/journal/entry-db-' . $id);

            $this->post('/admin/journal/update', ['id' => (string)$id, 'operation' => 'unpublish', 'revision_token' => self::journalToken($id)]);
            $this->assertRedirect('/admin?saved=1#manage-notes');
            $row = self::row($db, 'SELECT is_public FROM journal_entries WHERE id = :id', ['id' => $id]);
            self::assertSame(0, self::number($row['is_public'] ?? null));
            $publishedBefore = self::row($db, 'SELECT published_at FROM journal_entries WHERE id = :id', ['id' => $id]);
            $this->post('/admin/journal/update', ['id' => (string)$id, 'operation' => 'publish', 'revision_token' => self::journalToken($id)]);
            $this->assertRedirect('/admin?saved=1#manage-notes');
            $publishedAfter = self::row($db, 'SELECT published_at FROM journal_entries WHERE id = :id', ['id' => $id]);
            self::assertSame($publishedBefore, $publishedAfter);
            $this->post('/admin/journal/update', ['id' => (string)$id, 'operation' => 'unpublish', 'revision_token' => self::journalToken($id)]);
            $this->assertRedirect('/admin?saved=1#manage-notes');

            // Unpublication must disappear immediately from both languages
            // and their RSS feeds, not just from the database flag.
            foreach (['cs', 'en'] as $locale) {
                $this->get('/' . $locale . '/journal');
                $this->assertResponseOk();
                $this->assertResponseNotContains('id="entry-db-' . $id . '"');
                $this->get('/' . $locale . '/feed.xml');
                $this->assertResponseOk();
                $this->assertResponseNotContains('/' . $locale . '/journal#entry-db-' . $id);
            }
        } finally {
            if ($id !== 0) {
                $db->execute('DELETE FROM editorial_audit WHERE entity_type = :type AND entity_key = :key', [
                    'type' => 'journal', 'key' => (string)$id,
                ]);
                $db->execute('DELETE FROM journal_entries WHERE id = :id', ['id' => $id]);
            }
        }
    }

    public function testAdminSearchFiltersNotesAndPreservesQueryAcrossPages(): void
    {
        $db = self::db();
        $search = 'admin-search-' . bin2hex(random_bytes(6));
        $now = date('Y-m-d H:i:s');
        try {
            for ($i = 0; $i < 31; $i++) {
                $db->execute('INSERT INTO journal_entries
                    (title_cs, title_en, body_cs, body_en, category, source_url, is_public,
                     published_at, project_slug, entry_type, revision, search_text)
                    VALUES (:title_cs, :title_en, :body_cs, :body_en, :category, :source_url,
                     0, :published_at, :project_slug, :entry_type, 1, :search_text)', [
                    'title_cs' => 'Zápis ' . $i,
                    'title_en' => $search . '-' . $i,
                    'body_cs' => 'Tělo testovacího zápisu',
                    'body_en' => 'Test entry body',
                    'category' => 'Integration',
                    'source_url' => '',
                    'published_at' => $now,
                    'project_slug' => '',
                    'entry_type' => 'note',
                    'search_text' => JournalSearchTextV1::fromRecord([
                        'title_cs' => 'Zápis ' . $i, 'title_en' => $search . '-' . $i,
                        'body_cs' => 'Tělo testovacího zápisu', 'body_en' => 'Test entry body',
                        'category' => 'Integration', 'project_slug' => '',
                    ]),
                ]);
            }
            $this->actingAsAdmin();
            $this->get('/admin?' . http_build_query(['journal_search' => $search]));
            $this->assertResponseOk();
            $this->assertResponseContains('31 notes');
            $this->assertResponseContains('journal_search=' . $search);
            $this->assertResponseContains($search . '-30');
            $this->assertResponseNotContains($search . '-0');

            $this->get('/admin?' . http_build_query(['journal_search' => $search, 'journal_page' => 2]));
            $this->assertResponseOk();
            $this->assertResponseContains($search . '-0');
            $this->assertResponseContains('journal_search=' . $search);

            $this->get('/admin?' . http_build_query(['journal_search' => $search . '-no-match']));
            $this->assertResponseOk();
            $this->assertResponseContains('No journal entries match this search.');
        } finally {
            $db->execute('DELETE FROM journal_entries WHERE title_en LIKE :prefix', ['prefix' => $search . '-%']);
        }
    }

    public function testAdminSearchTreatsLikeWildcardsLiterally(): void
    {
        $db = self::db();
        $prefix = 'literal-search-' . bin2hex(random_bytes(6));
        $exact = $prefix . '%_needle';
        $wildcardMatch = $prefix . 'anythingXneedle';
        $now = date('Y-m-d H:i:s');
        try {
            foreach ([$exact, $wildcardMatch] as $title) {
                $db->execute('INSERT INTO journal_entries
                    (title_cs, title_en, body_cs, body_en, category, source_url, is_public,
                     published_at, project_slug, entry_type, revision, search_text)
                    VALUES (:title_cs, :title_en, :body_cs, :body_en, :category, :source_url,
                     0, :published_at, :project_slug, :entry_type, 1, :search_text)', [
                    'title_cs' => 'Zápis literal', 'title_en' => $title,
                    'body_cs' => 'Tělo testovacího zápisu', 'body_en' => 'Test entry body',
                    'category' => 'Integration', 'source_url' => '', 'published_at' => $now,
                    'project_slug' => '', 'entry_type' => 'note',
                    'search_text' => JournalSearchTextV1::fromRecord([
                        'title_cs' => 'Zápis literal', 'title_en' => $title,
                        'body_cs' => 'Tělo testovacího zápisu', 'body_en' => 'Test entry body',
                        'category' => 'Integration', 'project_slug' => '',
                    ]),
                ]);
            }
            $this->actingAsAdmin();
            $this->get('/admin?' . http_build_query(['journal_search' => '%_needle']));
            $this->assertResponseOk();
            self::assertSame(1, (new ContentRepository())->editorialJournalCount('%_needle'));
            $this->assertResponseContains($exact);
            $this->assertResponseNotContains($wildcardMatch);
        } finally {
            $db->execute('DELETE FROM journal_entries WHERE title_en IN (:exact, :wildcard)', [
                'exact' => $exact, 'wildcard' => $wildcardMatch,
            ]);
        }
    }

    private static function projectToken(string $slug): string
    {
        $project = (new ContentRepository())->findProject($slug);
        if ($project === null) {
            throw new RuntimeException('Expected project fixture');
        }

        return AdminController::projectRevisionToken($project);
    }

    private static function journalToken(int $id): string
    {
        $entries = (new ContentRepository())->editorialJournal();
        self::assertNotNull($entries);
        foreach ($entries as $entry) {
            if ($entry['id'] === $id) {
                return AdminController::journalRevisionToken($entry);
            }
        }
        throw new RuntimeException('Expected journal fixture');
    }

    public function testProjectWritesRequireCurrentRevision(): void
    {
        $this->actingAsAdmin();
        $this->enableCsrfToken();
        $values = [
            'slug' => 'local-ai-hub', 'status' => 'active',
            'summary_cs' => 'Text', 'summary_en' => 'Text',
            'problem_cs' => '', 'problem_en' => '', 'solution_cs' => '', 'solution_en' => '',
        ];
        $this->post('/admin/project', $values);
        $this->assertResponseCode(422);
        $this->post('/admin/project', [...$values, 'revision_token' => str_repeat('0', 64)]);
        $this->assertResponseCode(409);
    }
}
