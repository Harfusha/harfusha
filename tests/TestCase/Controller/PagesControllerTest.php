<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use App\Domain\JournalFeed;
use App\Domain\ProjectCatalog;
use App\Support\Html;
use App\Test\Support\HttpIntegrationTestCase;
use Cake\Database\Connection;
use Cake\Database\Driver;
use Cake\Datasource\ConnectionManager;
use Psr\Log\AbstractLogger;
use ReflectionProperty;
use Stringable;

/** These integration tests require installed CakePHP vendor dependencies. */
final class PagesControllerTest extends HttpIntegrationTestCase
{
    public function testPublicProjectListsSkipUnusedReleaseEnrichment(): void
    {
        $connection = ConnectionManager::get('default');
        self::assertInstanceOf(Connection::class, $connection);
        $driver = $connection->getWriteDriver();
        $logger = new class extends AbstractLogger {
            public int $releaseQueries = 0;

            /** @param mixed[] $context */
            public function log(mixed $level, string|Stringable $message, array $context = []): void
            {
                if (str_contains((string)$message, 'FROM github_public_repos g')) {
                    $this->releaseQueries++;
                }
            }
        };
        $loggerProperty = new ReflectionProperty(Driver::class, 'logger');
        $loggingProperty = new ReflectionProperty(Driver::class, 'logQueries');
        $previousLogger = $loggerProperty->getValue($driver);
        $previousLogging = $loggingProperty->getValue($driver);
        $driver->setLogger($logger);
        $loggingProperty->setValue($driver, true);

        try {
            foreach (['cs', 'en'] as $locale) {
                foreach (['/', '/projects', '/connections', '/decisions', '/maker'] as $route) {
                    $logger->releaseQueries = 0;
                    $this->get('/' . $locale . $route);
                    $this->assertResponseOk();
                    $this->assertResponseContains('Harfusha');
                    self::assertSame(0, $logger->releaseQueries, $locale . $route);
                }
            }

            // The detail template actually renders release evidence.
            $logger->releaseQueries = 0;
            $this->get('/en/projects/local-ai-hub');
            $this->assertResponseOk();
            $this->assertResponseContains('Local AI Hub');
            self::assertSame(1, $logger->releaseQueries);
        } finally {
            $loggerProperty->setValue($driver, $previousLogger);
            $loggingProperty->setValue($driver, $previousLogging);
        }
    }

    public function testPublicAndErrorPagesUseContentFingerprintAssets(): void
    {
        $css = Html::versionedAsset('assets/css/app.css');
        $this->get('/en/');
        $this->assertResponseOk();
        $this->assertResponseContains($css);
        $this->assertResponseContains(Html::versionedAsset('assets/js/app.js'));

        $this->get('/en/projects/not-a-real-project');
        $this->assertResponseCode(404);
        $this->assertResponseContains($css);
        $this->assertResponseContains(Html::versionedAsset('assets/js/theme-init.js'));
    }

    public function testHomeShowsSelectedWorkWithoutUnsupportedSitewideCounters(): void
    {
        $this->get('/en/');
        $this->assertResponseOk();
        $this->assertResponseContains('Merged open-source contributions');
        $this->assertResponseContains('Selected projects');
        $this->assertResponseContains('GitHub PR #18957');
        $this->assertResponseNotContains('<strong>26</strong><span>repositories inventoried');
        $this->assertResponseNotContains('<strong>62</strong><span>merged external PRs');
    }

    public function testNowPageIncludesRecentJournalEntries(): void
    {
        $entries = (new ProjectCatalog(ROOT . '/data'))->journal();
        self::assertNotEmpty($entries);
        $id = JournalFeed::entryId($entries[0]);
        $this->get('/en/');
        $this->assertResponseOk();
        $selectedIds = [
            'entry-mutaui-profile-migration-20261128',
            'entry-local-ai-hub-git-memory-20261128',
            'entry-2b193e653bdea98e7a8f',
        ];
        foreach ($selectedIds as $selectedId) {
            $this->assertResponseContains('/en/journal/' . $selectedId);
        }
        $this->get('/en/now');
        $this->assertResponseOk();
        $this->assertResponseContains('/en/journal/' . $id);
        $this->get('/en/journal');
        $this->assertResponseOk();
        $this->assertResponseContains('id="' . $id . '"');
        $this->get('/cs/now');
        $this->assertResponseOk();
        $this->assertResponseContains('/cs/journal/' . $id);
        $this->get('/cs/journal');
        $this->assertResponseOk();
        $this->assertResponseContains('id="' . $id . '"');
    }

    public function testOpenSourcePageDoesNotClaimTheFirstImportIsPending(): void
    {
        foreach (['/cs/open-source', '/en/open-source'] as $path) {
            $this->get($path);
            $this->assertResponseOk();
            $this->assertResponseNotContains('před prvním importem');
            $this->assertResponseNotContains('until the first import');
        }
    }

    public function testMergedContributionsArePresentedAsMergedWork(): void
    {
        $this->get('/cs/open-source');
        $this->assertResponseOk();
        $this->assertResponseContains('Sloučeno do jádra');

        $this->get('/en/open-source');
        $this->assertResponseOk();
        $this->assertResponseContains('Merged in core');
    }

    public function testNowPageIncludesAHistoryOfPublicWork(): void
    {
        $this->get('/cs/now');
        $this->assertResponseOk();
        $this->assertResponseContains('Historie příspěvků');
        $this->assertResponseContains('data-now-activity');
        $this->assertResponseContains('data-now-notes');
        $this->assertResponseContains('6.1.0: metadata vydání odpovídají tagu');
    }

    public function testJournalHasAnExpandedSourceLinkedTimeline(): void
    {
        $entries = (new ProjectCatalog(ROOT . '/data'))->journal();
        self::assertGreaterThanOrEqual(14, count($entries));
        $this->get('/en/journal?q=6.1.0');
        $this->assertResponseOk();
        $this->assertResponseContains('6.1.0: release metadata has to match its source');
        $this->assertResponseContains('CHANGELOG.md');

        $this->get('/en/journal?q=scale%20before%20projection');
        $this->assertResponseOk();
        $this->assertResponseContains('Scan2CAD: scale before projection');
    }

    public function testDecisionCardsCompareAlternativesWithoutDeclaringThemInadequate(): void
    {
        $this->get('/cs/decisions');
        $this->assertResponseOk();
        $this->assertResponseContains('>ALTERNATIVA</span>');
        $this->assertResponseContains('Craftcloud');
        $this->assertResponseContains('Spotify Jam');
        $this->assertResponseContains('Jam už umožňuje více lidem přidávat skladby do sdílené fronty a poslouchat spolu.');
        $this->assertResponseContains('Scan2CAD Studio');
    }

    public function testProjectMapIsAnIndexInsteadOfGuessingRelationships(): void
    {
        $this->get('/cs/connections');
        $this->assertResponseOk();
        $this->assertResponseContains('>Skupiny projektů</h1>');
        $this->assertResponseContains('data-map-category');
        $this->assertResponseContains('data-map-state');
        $this->assertResponseContains('data-map-project');
        $this->assertResponseContains('data-filter-reset');
        $this->assertResponseContains('Tiskov');
        $this->assertResponseContains('Discord bot');
        $this->assertResponseNotContains('spolupracují');
    }

    public function testRetiredPlaygroundLinkRedirectsToTheCuratedNetworkModel(): void
    {
        $this->get('/cs/playground');
        $this->assertResponseCode(301);
        $this->assertRedirect('/cs/homelab');
    }

    public function testProjectsDoNotFakeUnavailableOrUnimplementedInteractions(): void
    {
        $this->get('/cs/projects/local-ai-hub');
        $this->assertResponseOk();
        $this->assertResponseContains('Otevřít zdrojový kód');
        $this->assertResponseNotContains('/playground');
        $this->assertResponseNotContains('data-hub-run');

        $this->get('/cs/projects/scan2cad');
        $this->assertResponseOk();
        $this->assertResponseContains('Zkoumám, jak ze skenu odvodit rozměry dílu a převést je na upravitelnou geometrii v CADu.');
        $this->assertResponseContains('Důkazy a omezení');
        $this->assertResponseNotContains('/playground');
        $this->assertResponseNotContains('data-scan-scale');

        $this->get('/cs/projects/tiskov');
        $this->assertResponseOk();
        $this->assertResponseContains('Raspberry Pi');
        $this->assertResponseNotContains('data-print-next');

        $this->get('/cs/projects/discord-bot');
        $this->assertResponseOk();
        $this->assertResponseContains('Provozní konfigurace definuje samostatnou systemd jednotku');
        $this->assertResponseContains('Dostupné veřejné podklady nepotvrzují její aktuální běh');
        $this->assertResponseNotContains('Služba běží jako izolovaná systemd jednotka');
        $this->assertResponseContains('Spravovat službu přes Ansible a systemd');
        $this->assertResponseNotContains('data-discord-role');
    }

    public function testLandingPageWorksWithoutDatabase(): void
    {
        $this->get('/cs/');
        $this->assertResponseOk();
        $this->assertResponseContains('Harfusha');
    }

    public function testHomeLabContainsSafeSerializedModel(): void
    {
        $this->get('/en/homelab');
        $this->assertResponseOk();
        $this->assertResponseContains('topology-data');
        $this->assertResponseContains('Unbound');
        $this->assertResponseContains('Restic');
        $this->assertResponseContains('CUPS');
        $this->assertResponseContains('DoT/DoH');
        $this->assertResponseNotContains('192.168.');
    }

    public function testConnectionsRenderIndependentProjectIndex(): void
    {
        $this->get('/cs/connections');
        $this->assertResponseOk();
        $this->assertResponseContains('data-map-project');
        $this->assertResponseNotContains('project-map-route');
        $this->assertResponseNotContains('maker-lab');
        $this->assertResponseNotContains('192.168.');
        $this->get('/en/connections');
        $this->assertResponseOk();
        $this->assertResponseContains('>Project groups</h1>');
        $this->assertResponseContains('data-map-project');
        $this->assertResponseNotContains('maker-lab');
    }

    public function testMakerOverviewSeparatesTheProjectsAndOmitsUnverifiedEntries(): void
    {
        self::assertSame([], (new ProjectCatalog(ROOT . '/data'))->maker());
        foreach (['/cs/projects', '/en/projects'] as $path) {
            $this->get($path);
            $this->assertResponseOk();
            $this->assertResponseContains('data-stage aria-label=');
            $this->assertResponseContains('data-stage-value="prototype"');
            $this->assertResponseNotContains('maker-lab');
        }
        foreach (['/cs/projects/maker-lab', '/en/projects/maker-lab'] as $path) {
            $this->get($path);
            $this->assertResponseCode(404);
        }
        $this->get('/cs/maker');
        $this->assertResponseOk();
        $this->assertResponseContains('Dva samostatné projekty');
        $this->assertResponseContains('Scan2CAD Studio');
        $this->assertResponseContains('Tiskov');
        $this->assertResponseContains('Beta');
        $this->assertResponseContains('Návrh');
        $this->assertResponseNotContains('Solární sušička filamentu');
        $this->get('/en/maker');
        $this->assertResponseOk();
        $this->assertResponseContains('Two distinct projects');
        $this->assertResponseContains('Proposal');
    }

    public function testUnknownProjectReturns404(): void
    {
        $this->get('/cs/projects/nonexistent');
        $this->assertResponseCode(404);
        $this->get('/cs/projects/maker-lab');
        $this->assertResponseCode(404);
    }

    public function testHarfushaLabCaseStudyRendersVerifiableEvidenceAndDecisions(): void
    {
        $this->get('/cs/projects/harfusha-lab');
        $this->assertResponseOk();
        $this->assertResponseContains('Harfusha Lab');
        $this->assertResponseContains('CakePHP 5');
        $this->assertResponseContains('data-claim-id="lab.cakephp-ssr.v1"');
        $this->assertResponseContains('Struktura webu a jeho zdrojový kód');

        $this->get('/en/projects/harfusha-lab');
        $this->assertResponseOk();
        $this->assertResponseContains('CakePHP 5 renders the project catalog, journal, and case studies on the server.');
        $this->assertResponseContains('data-claim-id="lab.cakephp-ssr.v1"');
        $this->assertResponseContains('Site structure and source code');
    }

    public function testJournalEntryMetadataHasNoLanguageBleed(): void
    {
        $entries = (new ProjectCatalog(ROOT . '/data'))->journal();
        self::assertNotEmpty($entries);
        $entry = $entries[0];
        $id = JournalFeed::entryId($entry);
        $titleCs = is_string($entry['title_cs'] ?? null) ? $entry['title_cs'] : '';
        $titleEn = is_string($entry['title_en'] ?? null) ? $entry['title_en'] : '';
        self::assertNotSame('', $titleCs);
        self::assertNotSame('', $titleEn);

        $this->get('/cs/journal/' . $id);
        $this->assertResponseOk();
        $this->assertResponseContains('<title>' . Html::escape($titleCs . ' | Vývojový deník') . '</title>');

        $this->get('/en/journal/' . $id);
        $this->assertResponseOk();
        $this->assertResponseContains('<title>' . Html::escape($titleEn . ' | Development Journal') . '</title>');
    }

    public function testNowPageTitleMatchesNavigation(): void
    {
        $this->get('/cs/now');
        $this->assertResponseOk();
        $this->assertResponseContains('<title>Poslední změny | Harfusha</title>');

        $this->get('/en/now');
        $this->assertResponseOk();
        $this->assertResponseContains('<title>Recent changes | Harfusha</title>');
    }

    public function testCronRequiresHeader(): void
    {
        $this->post('/cron/github');
        $this->assertResponseCode(403);
    }

    public function testPageSpecificAssetsAreOnlyLoadedOnTheirOwningRoutes(): void
    {
        $this->get('/en/');
        $this->assertResponseOk();
        $this->assertResponseNotContains(Html::versionedAsset('assets/js/homelab.js'));
        $this->assertResponseNotContains(Html::versionedAsset('assets/js/labs.js'));
        $this->assertResponseNotContains(Html::versionedAsset('assets/js/admin.js'));

        $this->get('/en/homelab');
        $this->assertResponseOk();
        $this->assertResponseContains(Html::versionedAsset('assets/js/lab-core.js'));
        $this->assertResponseContains(Html::versionedAsset('assets/js/homelab.js'));
        $this->assertResponseNotContains(Html::versionedAsset('assets/js/labs.js'));

        $this->get('/en/projects/local-ai-hub');
        $this->assertResponseOk();
        $this->assertResponseContains(Html::versionedAsset('assets/js/labs.js'));
        $this->assertResponseNotContains(Html::versionedAsset('assets/js/homelab.js'));
    }
}
