<?php
declare(strict_types=1);

namespace App\Test\Unit;

use App\Controller\SystemController;
use App\Domain\ProjectCatalog;
use App\Service\ContentRepository;
use Cake\Core\Configure;
use Cake\Database\Connection;
use Cake\Database\StatementInterface;
use Cake\Datasource\ConnectionManager;
use Cake\Http\Response;
use Cake\Http\ServerRequest;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/** Isolated curated data and mocked SQL receipts; never connects to a database. */
final class JournalFeedCompletenessTest extends TestCase
{
    private string $directory;
    private mixed $oldEnabled;
    private mixed $oldOrigin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->oldEnabled = Configure::read('Lab.databaseEnabled');
        $this->oldOrigin = Configure::read('App.fullBaseUrl');
        Configure::write('App.fullBaseUrl', 'https://portfolio.example');
        $this->directory = sys_get_temp_dir() . '/synthetic-feed-' . bin2hex(random_bytes(8));
        self::assertTrue(mkdir($this->directory, 0700));
        self::assertNotFalse(file_put_contents($this->directory . '/projects.json', '[]'));
        self::assertNotFalse(file_put_contents($this->directory . '/journal.json', json_encode([[
            'stable_id' => 'entry-synthetic-note',
            'title_cs' => 'Syntetický zápisek',
            'title_en' => 'Synthetic note',
            'body_cs' => 'Pouze test.',
            'body_en' => 'Fixture only.',
            'category' => 'Desktop',
            'published_at' => '2030-01-01',
        ]], JSON_THROW_ON_ERROR)));
    }

    protected function tearDown(): void
    {
        Configure::write('Lab.databaseEnabled', $this->oldEnabled);
        Configure::write('App.fullBaseUrl', $this->oldOrigin);
        unlink($this->directory . '/journal.json');
        unlink($this->directory . '/projects.json');
        rmdir($this->directory);
        parent::tearDown();
    }

    private function feed(string $locale, ?string $etag = null): Response
    {
        $request = (new ServerRequest())->withParam('lang', $locale);
        if ($etag !== null) {
            $request = $request->withHeader('If-None-Match', $etag);
        }
        $controller = new SystemController($request, 'System');
        $controller->setResponse(new Response());

        return $controller->feed(new ContentRepository(new ProjectCatalog($this->directory)));
    }

    private function withMockConnection(Connection $db, callable $action): void
    {
        $name = 'synthetic-feed-' . bin2hex(random_bytes(6));
        $previous = ConnectionManager::aliases()['default'] ?? null;
        ConnectionManager::setConfig($name, $db);
        ConnectionManager::alias($name, 'default');
        try {
            Configure::write('Lab.databaseEnabled', true);
            $action();
        } finally {
            if ($previous === null) {
                ConnectionManager::dropAlias('default');
            } else {
                ConnectionManager::alias($previous, 'default');
            }
            ConnectionManager::drop($name);
        }
    }

    public function testIntentionallyCuratedOnlyFeedRemainsCompleteAndConditional(): void
    {
        Configure::write('Lab.databaseEnabled', false);
        foreach (['cs', 'en'] as $locale) {
            $response = $this->feed($locale);
            self::assertSame(200, $response->getStatusCode());
            $body = (string)$response->getBody();
            self::assertStringContainsString('<rss version="2.0">', $body);
            self::assertStringContainsString('/' . $locale . '/journal/entry-synthetic-note', $body);
            self::assertSame('no-store', $response->getHeaderLine('Cache-Control'));
            $etag = '"' . hash('sha256', $body) . '"';
            self::assertSame($etag, $response->getHeaderLine('ETag'));
            $conditional = $this->feed($locale, $etag);
            self::assertSame(304, $conditional->getStatusCode());
            self::assertSame('', (string)$conditional->getBody());
        }
    }

    public function testFailedConfiguredReadCannotReturnPartialRssOr304(): void
    {
        $db = $this->createMock(Connection::class);
        $statement = $this->createMock(StatementInterface::class);
        $db->expects($this->exactly(2))->method('inTransaction')->willReturnOnConsecutiveCalls(false, true);
        $db->expects($this->once())->method('begin');
        $db->expects($this->never())->method('commit');
        $db->expects($this->once())->method('rollback')->willReturn(true);
        $db->expects($this->exactly(2))->method('execute')
            ->willReturnCallback(static function (string $sql) use ($statement): StatementInterface {
                if ($sql === 'SET TRANSACTION ISOLATION LEVEL REPEATABLE READ') {
                    return $statement;
                }
                throw new RuntimeException('private synthetic SQL failure');
            });
        $this->withMockConnection($db, function (): void {
            $response = $this->feed('en', '*');
            self::assertSame(503, $response->getStatusCode());
            self::assertSame('no-store', $response->getHeaderLine('Cache-Control'));
            self::assertSame('', $response->getHeaderLine('ETag'));
            self::assertStringStartsWith('text/plain', $response->getHeaderLine('Content-Type'));
            self::assertSame('Journal feed is temporarily unavailable.', (string)$response->getBody());
        });
    }

    public function testOmittedSelectedDatabasePayloadCannotBePresentAsCompleteFeed(): void
    {
        $db = $this->createMock(Connection::class);
        $statement = $this->createMock(StatementInterface::class);
        $rank = $this->createMock(StatementInterface::class);
        $payload = $this->createMock(StatementInterface::class);
        $rank->expects($this->once())->method('fetchAll')->with('assoc')->willReturn([
            ['entry_key' => 'entry-db-2', 'published_at' => '2030-01-02 00:00:00', 'db_id' => 2],
            ['entry_key' => 'entry-synthetic-note', 'published_at' => '2030-01-01 00:00:00', 'db_id' => null],
        ]);
        $payload->expects($this->once())->method('fetchAll')->with('assoc')->willReturn([['id' => 2]]);
        $db->expects($this->once())->method('inTransaction')->willReturn(false);
        $db->expects($this->once())->method('begin');
        $db->expects($this->once())->method('commit')->willReturn(true);
        $db->expects($this->never())->method('rollback');
        $db->expects($this->exactly(3))->method('execute')
            ->willReturnOnConsecutiveCalls($statement, $rank, $payload);
        $this->withMockConnection($db, function (): void {
            $response = $this->feed('cs', '*');
            self::assertSame(503, $response->getStatusCode());
            self::assertSame('no-store', $response->getHeaderLine('Cache-Control'));
            self::assertSame('', $response->getHeaderLine('ETag'));
            self::assertSame('Vývojový deník je dočasně nedostupný.', (string)$response->getBody());
        });
    }
}
