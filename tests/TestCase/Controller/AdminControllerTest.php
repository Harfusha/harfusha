<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use App\Domain\JournalSearchTextV1;
use App\Support\Html;
use App\Test\Support\HttpIntegrationTestCase;
use Cake\Database\Connection;
use Cake\Datasource\ConnectionManager;
use RuntimeException;

final class AdminControllerTest extends HttpIntegrationTestCase
{
    public function testAdminPagesAlwaysUseFingerprintBasedAssets(): void
    {
        $css = Html::versionedAsset('assets/css/app.css');
        $this->get('/admin');
        $this->assertResponseOk();
        $this->assertResponseContains($css);

        $this->actingAsAdmin();
        $this->get('/admin');
        $this->assertResponseOk();
        $this->assertResponseContains($css);
        $this->assertResponseContains(Html::versionedAsset('assets/js/admin.js'));
        $this->assertResponseNotContains(Html::versionedAsset('assets/js/lab-core.js'));
    }

    public function testLoginPageSetsNoStoreAndNoIndex(): void
    {
        $this->get('/admin');
        $this->assertResponseOk();
        $this->assertHeaderContains('Cache-Control', 'no-store');
        $this->assertHeaderContains('X-Robots-Tag', 'noindex');
    }

    public function testSaveConfirmationCannotBeForgedByQueryString(): void
    {
        $this->actingAsAdmin();
        $this->get('/admin?saved=1');
        $this->assertResponseOk();
        $this->assertResponseNotContains('Changes saved successfully.');
    }

    public function testSuccessfulSaveReceiptIsOnlyDisplayedOnce(): void
    {
        $this->actingAsAdmin(['lab.saveConfirmed' => true]);
        $this->get('/admin');
        $this->assertResponseOk();
        $this->assertResponseContains('role="status"');
        $this->assertResponseContains('Changes saved successfully.');

        // IntegrationTestTrait seeds its _session state afresh for every
        // request; inspect the actual response session to test consumption.
        $this->assertSessionNotHasKey('lab.saveConfirmed');
    }

    public function testIncompleteDatabaseSchemaDisablesAdminEditorButtons(): void
    {
        $connection = ConnectionManager::get('default');
        if (!$connection instanceof Connection) {
            throw new RuntimeException('Expected disposable MySQL test database');
        }
        // Include an existing draft: previously only new-entry buttons were
        // disabled, leaving management actions active on an incomplete schema.
        $title = 'Readiness gate editorial fixture';
        $connection->execute(
            'INSERT INTO journal_entries
                (title_cs,title_en,body_cs,body_en,category,source_url,is_public,published_at,search_text)
                VALUES (:title_cs,:title_en,:body_cs,:body_en,:category,:source_url,:is_public,UTC_TIMESTAMP(),:search_text)',
            [
                'title_cs' => 'Test připravenosti', 'title_en' => $title,
                'body_cs' => 'Test', 'body_en' => 'Test', 'category' => 'Testing',
                'source_url' => '', 'is_public' => 0,
                'search_text' => JournalSearchTextV1::fromRecord([
                    'title_cs' => 'Test připravenosti', 'title_en' => $title,
                    'body_cs' => 'Test', 'body_en' => 'Test', 'category' => 'Testing', 'project_slug' => '',
                ]),
            ],
        );
        try {
            $connection->execute('CREATE TEMPORARY TABLE editorial_audit (id BIGINT NOT NULL)');
            $this->actingAsAdmin();
            $this->get('/admin');
            $this->assertResponseOk();
            $this->assertResponseContains('Editorial changes are unavailable');
            $this->assertResponseContains('Journal editing is unavailable until the database and migrations are ready. Any readable notes remain read-only.');
            $this->assertResponseContains($title);
            $this->assertResponseNotContains('Journal entries are unavailable until the database and migrations are ready.');
            $this->assertResponseContains('Audited changes are unavailable until the database and migrations are ready.');
            $this->assertResponseNotContains('No audited changes available.');
            $this->assertResponseContains('type="submit" disabled>Save project</button>');
            $this->assertResponseContains('type="submit" disabled>Save journal note</button>');
            $this->assertResponseContains('type="submit" disabled>Save changes</button>');
            $this->assertResponseContains('type="submit" disabled>Publish</button>');
        } finally {
            $connection->execute('DROP TEMPORARY TABLE IF EXISTS editorial_audit');
            $connection->execute('DELETE FROM journal_entries WHERE title_en = :title', ['title' => $title]);
        }
    }

    public function testAuditReadFailureIsNotRenderedAsAnEmptyHistory(): void
    {
        $connection = ConnectionManager::get('default');
        if (!$connection instanceof Connection) {
            throw new RuntimeException('Expected disposable MySQL test database');
        }
        // Keep every readiness-probed column present. A malformed stored value
        // fails only audit DTO hydration, after the schema readiness gate passes.
        try {
            $connection->execute('CREATE TEMPORARY TABLE editorial_audit (
                id BIGINT NOT NULL AUTO_INCREMENT PRIMARY KEY,
                entity_type VARCHAR(32) NULL,
                entity_key VARCHAR(100) NOT NULL,
                action VARCHAR(32) NOT NULL,
                content_digest CHAR(64) NOT NULL,
                occurred_at DATETIME NOT NULL
            )');
            $connection->execute("INSERT INTO editorial_audit
                (entity_type, entity_key, action, content_digest, occurred_at)
                VALUES (NULL, 'fixture', 'update', REPEAT('a', 64), UTC_TIMESTAMP())");
            $this->actingAsAdmin();
            $this->get('/admin');
            $this->assertResponseOk();
            $this->assertResponseNotContains('Editorial changes are unavailable');
            $this->assertResponseContains('Audited changes could not be loaded. Try again later.');
            $this->assertResponseNotContains('No audited changes available.');
            $this->assertResponseNotContains('Invalid persisted string');
            $row = $connection->execute('SELECT COUNT(*) AS total FROM editorial_audit')
                ->fetch('assoc');
            self::assertIsArray($row);
            self::assertContains($row['total'] ?? null, [1, '1']);
        } finally {
            $connection->execute('DROP TEMPORARY TABLE IF EXISTS editorial_audit');
        }
    }

    public function testEmptyEditorialReadsRemainValidWhenQueriesSucceed(): void
    {
        $connection = ConnectionManager::get('default');
        if (!$connection instanceof Connection) {
            throw new RuntimeException('Expected disposable MySQL test database');
        }
        // Empty connection-local shadows preserve the real database and keep
        // the complete production schema visible to readiness checks.
        try {
            $connection->execute('CREATE TEMPORARY TABLE journal_entries (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                title_cs VARCHAR(240) NOT NULL, title_en VARCHAR(240) NOT NULL,
                body_cs TEXT NOT NULL, body_en TEXT NOT NULL,
                category VARCHAR(40) NOT NULL, source_url VARCHAR(255) NOT NULL DEFAULT \'\',
                is_public TINYINT(1) NOT NULL DEFAULT 1, published_at DATETIME NOT NULL,
                project_slug VARCHAR(80) NOT NULL DEFAULT \'\',
                entry_type VARCHAR(20) NOT NULL DEFAULT \'note\',
                revision INT UNSIGNED NOT NULL DEFAULT 1,
                first_published_at DATETIME NULL, created_at DATETIME NULL, updated_at DATETIME NULL,
                search_text MEDIUMTEXT CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL
            )');
            $connection->execute('CREATE TEMPORARY TABLE editorial_audit (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                entity_type VARCHAR(32) NOT NULL, entity_key VARCHAR(100) NOT NULL,
                action VARCHAR(32) NOT NULL, content_digest VARCHAR(64) NOT NULL,
                occurred_at DATETIME NOT NULL
            )');
            $this->actingAsAdmin();
            $this->get('/admin');
            $this->assertResponseOk();
            $this->assertResponseNotContains('Editorial changes are unavailable');
            $this->assertResponseContains('No database journal entries yet.');
            $this->assertResponseContains('No audited changes available.');
            $this->assertResponseNotContains('could not be loaded');
        } finally {
            $connection->execute('DROP TEMPORARY TABLE IF EXISTS editorial_audit');
            $connection->execute('DROP TEMPORARY TABLE IF EXISTS journal_entries');
        }
    }

    public function testJournalReadFailureDoesNotMasqueradeAsEmptyPage(): void
    {
        $connection = ConnectionManager::get('default');
        if (!$connection instanceof Connection) {
            throw new RuntimeException('Expected disposable MySQL test database');
        }
        try {
            // Shadow the real table on this connection only. COUNT remains valid,
            // but the required title value makes journal DTO hydration fail.
            $connection->execute('CREATE TEMPORARY TABLE journal_entries (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                title_cs VARCHAR(240) NOT NULL, title_en VARCHAR(240) NULL,
                body_cs TEXT NOT NULL, body_en TEXT NOT NULL,
                category VARCHAR(40) NOT NULL, source_url VARCHAR(255) NOT NULL DEFAULT \'\',
                is_public TINYINT(1) NOT NULL DEFAULT 1, published_at DATETIME NOT NULL,
                project_slug VARCHAR(80) NOT NULL DEFAULT \'\',
                entry_type VARCHAR(20) NOT NULL DEFAULT \'note\',
                revision INT UNSIGNED NOT NULL DEFAULT 1,
                first_published_at DATETIME NULL, created_at DATETIME NULL, updated_at DATETIME NULL,
                search_text MEDIUMTEXT CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL
            )');
            $connection->execute('INSERT INTO journal_entries
                (title_cs, title_en, body_cs, body_en, category, source_url, is_public,
                 published_at, project_slug, entry_type, revision, search_text)
                VALUES (\'Zápis testu\', NULL, \'Obsah\', \'Body\', \'Testing\', \'\', 0,
                 UTC_TIMESTAMP(), \'\', \'note\', 1, \'fixture\')');
            $this->actingAsAdmin();
            $this->get('/admin?journal_page=1');
            $this->assertResponseOk();
            $this->assertResponseNotContains('Editorial changes are unavailable');
            $this->assertResponseContains('Journal entries could not be loaded. Try again later.');
            $this->assertResponseNotContains('No database journal entries yet.');
            $this->assertResponseNotContains('No journal entries match this search.');
            $row = $connection->execute('SELECT COUNT(*) AS total FROM journal_entries')
                ->fetch('assoc');
            self::assertIsArray($row);
            self::assertContains($row['total'] ?? null, [1, '1']);
        } finally {
            $connection->execute('DROP TEMPORARY TABLE IF EXISTS journal_entries');
        }
    }

    public function testIncompleteDatabaseSchemaRejectsEveryEditorialWrite(): void
    {
        $connection = ConnectionManager::get('default');
        if (!$connection instanceof Connection) {
            throw new RuntimeException('Expected disposable MySQL test database');
        }
        $connection->execute('CREATE TEMPORARY TABLE editorial_audit (id BIGINT NOT NULL)');
        try {
            $this->actingAsAdmin();
            $this->enableCsrfToken();
            $this->post('/admin/project', [
                'slug' => 'local-ai-hub', 'status' => 'active',
                'summary_cs' => 'Text', 'summary_en' => 'Text',
                'problem_cs' => '', 'problem_en' => '', 'solution_cs' => '', 'solution_en' => '',
            ]);
            $this->assertResponseCode(503);
            $this->post('/admin/journal', [
                'category' => 'Testing', 'title_cs' => 'Zápis', 'title_en' => 'Note',
                'body_cs' => 'Obsah', 'body_en' => 'Body', 'visibility' => 'draft',
            ]);
            $this->assertResponseCode(503);
            $this->post('/admin/journal/update', ['id' => '1', 'operation' => 'publish']);
            $this->assertResponseCode(503);
        } finally {
            $connection->execute('DROP TEMPORARY TABLE IF EXISTS editorial_audit');
        }
    }

    public function testProjectEditFailsWithoutSession(): void
    {
        $this->enableCsrfToken();
        $this->post('/admin/project', ['slug' => 'local-ai-hub','summary_cs' => 'x','summary_en' => 'y','status' => 'active']);
        $this->assertResponseCode(403);
    }

    public function testJournalUpdateFailsWithoutSession(): void
    {
        $this->enableCsrfToken();
        $this->post('/admin/journal/update', ['id' => '1','operation' => 'publish']);
        $this->assertResponseCode(403);
    }

    public function testUnknownAdminActionNotRoutable(): void
    {
        $this->get('/admin/invoke-any-method');
        $this->assertResponseCode(404);
    }

    public function testProjectSelectionRendersValuesWithoutJavaScript(): void
    {
        $this->actingAsAdmin();
        $this->get('/admin?project=mutaui');
        $this->assertResponseOk();
        $this->assertResponseContains('name="slug" value="mutaui"');
        $this->assertResponseContains('name="revision_token"');
        $this->assertResponseContains('name="project_slug"');
    }
}
