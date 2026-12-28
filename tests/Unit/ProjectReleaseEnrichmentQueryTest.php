<?php
declare(strict_types=1);

namespace App\Test\Unit;

use App\Domain\Project;
use App\Domain\ProjectCatalog;
use App\Service\ContentRepository;
use Cake\Database\Connection;
use Cake\Database\Driver;
use Cake\Datasource\ConnectionManager;
use PHPUnit\Framework\TestCase;
use Psr\Log\AbstractLogger;
use ReflectionMethod;
use ReflectionProperty;
use Stringable;

final class ProjectReleaseEnrichmentQueryTest extends TestCase
{
    public function testOnlyApprovedPublicProjectsReadTheReleaseCache(): void
    {
        $catalog = new ProjectCatalog(ROOT . '/data');
        $content = new ContentRepository($catalog);
        self::assertTrue($content->hasDatabase());
        $connection = ConnectionManager::get('default');
        self::assertInstanceOf(Connection::class, $connection);
        // Connection::execute uses the write driver even for this SELECT.
        $driver = $connection->getWriteDriver();
        $logger = new class extends AbstractLogger {
            /** @var list<string> */
            public array $releaseQueries = [];

            /** @param mixed[] $context */
            public function log(mixed $level, string|Stringable $message, array $context = []): void
            {
                if (str_contains((string)$message, 'FROM github_public_repos g')) {
                    $this->releaseQueries[] = (string)$message;
                }
            }
        };
        // Restore the exact previous nullable logger and query-logging state
        // after the disposable test connection has served this fixture.
        $loggerProperty = new ReflectionProperty(Driver::class, 'logger');
        $loggingProperty = new ReflectionProperty(Driver::class, 'logQueries');
        $previousLogger = $loggerProperty->getValue($driver);
        $previousLogging = $loggingProperty->getValue($driver);
        $driver->setLogger($logger);

        try {
            $projects = $catalog->projects();
            $private = array_values(array_filter(
                $projects,
                static fn(Project $project): bool => $project->private || $project->repo === '',
            ));
            $public = array_values(array_filter(
                $projects,
                static fn(Project $project): bool => !$project->private && $project->repo !== '',
            ));
            self::assertNotEmpty($private);
            self::assertNotEmpty($public);

            foreach ($private as $project) {
                $logger->releaseQueries = [];
                $found = $content->findProject($project->slug);
                self::assertNotNull($found);
                self::assertSame($project->slug, $found->slug);
                self::assertSame($project->private, $found->private);
                self::assertSame([], $logger->releaseQueries, $project->slug);
            }

            $helper = new ReflectionMethod(ContentRepository::class, 'withImportedReleases');
            $logger->releaseQueries = [];
            self::assertSame([], $helper->invoke($content, []));
            self::assertSame($private, $helper->invoke($content, $private));
            self::assertSame([], $logger->releaseQueries);

            foreach ($public as $project) {
                $logger->releaseQueries = [];
                $found = $content->findProject($project->slug);
                self::assertNotNull($found);
                self::assertSame($project->slug, $found->slug);
                self::assertCount(1, $logger->releaseQueries, $project->slug);
            }

            $logger->releaseQueries = [];
            self::assertCount(count($projects), $content->projects());
            self::assertCount(1, $logger->releaseQueries);
            $logger->releaseQueries = [];
            self::assertCount(count($projects), $content->projects(false));
            self::assertSame([], $logger->releaseQueries);
        } finally {
            $loggerProperty->setValue($driver, $previousLogger);
            $loggingProperty->setValue($driver, $previousLogging);
        }
    }
}
