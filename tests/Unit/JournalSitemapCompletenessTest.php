<?php
declare(strict_types=1);

namespace App\Test\Unit;

use App\Controller\SystemController;
use App\Domain\ProjectCatalog;
use App\Domain\PublicRouteRegistry;
use App\Service\ContentRepository;
use Cake\Core\Configure;
use Cake\Database\Connection;
use Cake\Database\StatementInterface;
use Cake\Datasource\ConnectionManager;
use Cake\Http\Response;
use Cake\Http\ServerRequest;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/** Isolated curated data and mocked statement streams; never connects to a database. */
final class JournalSitemapCompletenessTest extends TestCase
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
        $this->directory = sys_get_temp_dir() . '/synthetic-sitemap-' . bin2hex(random_bytes(8));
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

    private function sitemap(?string $etag = null): Response
    {
        $request = new ServerRequest();
        if ($etag !== null) {
            $request = $request->withHeader('If-None-Match', $etag);
        }
        $controller = new SystemController($request, 'System');
        $controller->setResponse(new Response());
        $catalog = new ProjectCatalog($this->directory);

        return $controller->sitemap(new ContentRepository($catalog), new PublicRouteRegistry(), $catalog);
    }

    private function withMockConnection(Connection $db, callable $action): void
    {
        $name = 'synthetic-sitemap-' . bin2hex(random_bytes(6));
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

    /** @return array<string,mixed> */
    private static function validRow(): array
    {
        return [
            'id' => 42, 'title_cs' => 'Syntetický databázový zápisek', 'title_en' => 'Synthetic database note',
            'body_cs' => 'Pouze test.', 'body_en' => 'Fixture only.', 'category' => 'Development',
            'source_url' => '', 'project_slug' => '', 'entry_type' => 'note',
            'published_at' => '2030-01-02 03:04:05',
        ];
    }

    private function assertUnavailable(Response $response): void
    {
        self::assertSame(503, $response->getStatusCode());
        self::assertSame('no-store', $response->getHeaderLine('Cache-Control'));
        self::assertSame('', $response->getHeaderLine('ETag'));
        self::assertStringStartsWith('text/plain', $response->getHeaderLine('Content-Type'));
        self::assertSame('Sitemap is temporarily unavailable.', (string)$response->getBody());
    }

    public function testIntentionallyCuratedOnlyAndVerifiedEmptyDatabaseKeepTheIdenticalSitemap(): void
    {
        Configure::write('Lab.databaseEnabled', false);
        $static = $this->sitemap();
        self::assertSame(200, $static->getStatusCode());
        $body = (string)$static->getBody();
        self::assertStringContainsString('/cs/journal/entry-synthetic-note</loc>', $body);
        self::assertStringContainsString('/en/journal/entry-synthetic-note</loc>', $body);
        $tag = '"' . hash('sha256', $body) . '"';
        self::assertSame($tag, $static->getHeaderLine('ETag'));
        self::assertSame('no-store', $static->getHeaderLine('Cache-Control'));
        self::assertSame(304, $this->sitemap($tag)->getStatusCode());

        $db = $this->createMock(Connection::class);
        $statement = $this->createMock(StatementInterface::class);
        $statement->expects($this->once())->method('fetch')->with('assoc')->willReturn(false);
        $statement->expects($this->once())->method('errorCode')->willReturn('00000');
        $statement->expects($this->once())->method('closeCursor');
        $db->expects($this->once())->method('execute')->with(self::stringContains('WHERE is_public = 1'))
            ->willReturn($statement);
        $this->withMockConnection($db, function () use ($body, $tag): void {
            $response = $this->sitemap();
            self::assertSame(200, $response->getStatusCode());
            self::assertSame($body, (string)$response->getBody());
            self::assertSame($tag, $response->getHeaderLine('ETag'));
        });
    }

    public function testCompletedDatabaseStreamKeepsValidRoutesAndOmitsKnownInvalidRows(): void
    {
        $db = $this->createMock(Connection::class);
        $statement = $this->createMock(StatementInterface::class);
        $statement->expects($this->exactly(3))->method('fetch')->with('assoc')
            ->willReturnOnConsecutiveCalls(self::validRow(), array_replace(self::validRow(), [
                'id' => 43, 'body_en' => '',
            ]), false);
        $statement->expects($this->once())->method('errorCode')->willReturn('00000');
        $statement->expects($this->once())->method('closeCursor');
        $db->expects($this->once())->method('execute')->with(self::stringContains('WHERE is_public = 1'))
            ->willReturn($statement);
        $this->withMockConnection($db, function (): void {
            $response = $this->sitemap();
            self::assertSame(200, $response->getStatusCode());
            $body = (string)$response->getBody();
            foreach (['cs', 'en'] as $locale) {
                self::assertStringContainsString('/' . $locale . '/journal/entry-db-42</loc>', $body);
                self::assertStringContainsString('/' . $locale . '/journal/entry-synthetic-note</loc>', $body);
            }
            self::assertStringNotContainsString('entry-db-43', $body);
            self::assertStringContainsString('<lastmod>2030-01-02</lastmod>', $body);
            self::assertSame('"' . hash('sha256', $body) . '"', $response->getHeaderLine('ETag'));
        });
    }

    public function testConfiguredDatabaseReadFailureNeverReturnsCuratedOnly200Or304(): void
    {
        Configure::write('Lab.databaseEnabled', false);
        $previousTag = $this->sitemap()->getHeaderLine('ETag');
        foreach (['query', 'stream-error', 'stream-throw', 'row-shape', 'close-error'] as $mode) {
            $db = $this->createMock(Connection::class);
            $execute = $db->expects($this->once())->method('execute')
                ->with(self::stringContains('WHERE is_public = 1'));
            if ($mode === 'query') {
                $execute->willThrowException(new RuntimeException('private synthetic SQL failure'));
            } else {
                $statement = $this->createMock(StatementInterface::class);
                $execute->willReturn($statement);
                if ($mode === 'stream-throw') {
                    $count = 0;
                    $statement->expects($this->exactly(2))->method('fetch')->with('assoc')
                        ->willReturnCallback(static function () use (&$count): array {
                            if (++$count === 1) {
                                return self::validRow();
                            }
                            throw new RuntimeException('private synthetic stream failure');
                        });
                } else {
                    $statement->expects($this->exactly(2))->method('fetch')->with('assoc')
                        ->willReturnOnConsecutiveCalls(self::validRow(), $mode === 'row-shape' ? ['invalid positional row'] : false);
                }
                if ($mode === 'stream-error' || $mode === 'close-error') {
                    $statement->expects($this->once())->method('errorCode')
                        ->willReturn($mode === 'stream-error' ? 'HY000' : '00000');
                } else {
                    $statement->expects($this->never())->method('errorCode');
                }
                $close = $statement->expects($this->once())->method('closeCursor');
                if ($mode === 'close-error') {
                    $close->willThrowException(new RuntimeException('private synthetic close failure'));
                }
            }
            $this->withMockConnection($db, function () use ($mode, $previousTag): void {
                $this->assertUnavailable($this->sitemap($mode === 'query' ? '*' : $previousTag));
            });
        }
    }
}
