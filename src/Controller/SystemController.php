<?php
declare(strict_types=1);

namespace App\Controller;

use App\Domain\JournalFeed;
use App\Domain\ProjectCatalog;
use App\Domain\PublicRouteRegistry;
use App\Domain\PublicSitemap;
use App\Service\ContentRepository;
use App\Service\GithubSyncService;
use App\Support\Environment;
use App\Support\GithubSyncFailure;
use App\Support\Html;
use App\Support\HttpConditionalResponder;
use App\Support\Language;
use Cake\Core\Configure;
use Cake\Http\Exception\NotFoundException;
use Cake\Http\Response;
use Cake\Log\Log;
use RuntimeException;
use Throwable;

final class SystemController extends AppController
{
    /**
     * Return a minimal public liveness response.
     */
    public function health(): Response
    {
        return $this->response->withType('text')->withHeader('Cache-Control', 'no-store')->withStringBody('ok');
    }

    /**
     * Resolve the configured canonical web origin.
     */
    private function origin(): string
    {
        $value = Configure::read('App.fullBaseUrl');
        if (!is_string($value) || $value === '') {
            throw new RuntimeException('Missing canonical application origin');
        }

        return rtrim($value, '/');
    }

    /**
     * Return the discoverable localized website URLs.
     */
    public function sitemap(ContentRepository $content, PublicRouteRegistry $registry, ProjectCatalog $catalog): Response
    {
        $origin = $this->origin();
        // Only the reviewed catalogue defines which project routes exist.
        // Editorial text/status and imported release metadata cannot change a slug.
        $pages = $registry->sitemapRoutes($catalog->projects());
        $journal = $content->sitemapJournalEntries();
        if ($journal['incomplete']) {
            // A successful sitemap would present an unavailable editorial
            // stream as a complete replacement for previously known URLs.
            return $this->response
                ->withStatus(503)
                ->withHeader('Content-Type', 'text/plain; charset=UTF-8')
                ->withHeader('Cache-Control', 'no-store')
                ->withoutHeader('ETag')
                ->withStringBody('Sitemap is temporarily unavailable.');
        }

        $lastmods = [];
        $latestJournalDate = null;
        foreach ($journal['entries'] as $entry) {
            $journalRoute = 'journal/' . $entry['entry_id'];
            $pages[] = $journalRoute;
            $publishedAt = $entry['published_at'];
            $date = substr($publishedAt, 0, 10);
            if (
                preg_match('~^(\d{4})-(\d{2})-(\d{2})$~D', $date, $parts) === 1 &&
                checkdate((int)$parts[2], (int)$parts[3], (int)$parts[1])
            ) {
                $lastmods[$journalRoute] = $date;
                if ($latestJournalDate === null || $date > $latestJournalDate) {
                    $latestJournalDate = $date;
                }
            }
        }
        if ($latestJournalDate !== null) {
            $lastmods['journal'] = $latestJournalDate;
        }

        $imageMap = [
            'projects/local-ai-hub' => [
                [
                    'loc' => '/assets/img/local-ai-hub-architecture.webp',
                    'title' => 'Local AI Hub Architecture Blueprint',
                ],
            ],
            'projects/mutaui' => [
                ['loc' => '/assets/img/mutaui-overview-cs-light.webp', 'title' => 'MutaUI Overview Light'],
                ['loc' => '/assets/img/mutaui-overview-en-dark.webp', 'title' => 'MutaUI Overview Dark'],
                ['loc' => '/assets/img/mutaui-forward-cs-dark.webp', 'title' => 'MutaUI Port Forwarding'],
                ['loc' => '/assets/img/mutaui-sync-en-light.webp', 'title' => 'MutaUI Sync Status'],
            ],
            'projects/woodbound' => [
                ['loc' => '/assets/img/woodbound-region-development.webp', 'title' => 'Woodbound Region Development'],
            ],
        ];

        $body = PublicSitemap::render($origin, $pages, $lastmods, $imageMap);

        return HttpConditionalResponder::respond(
            $this->request,
            $this->response,
            $body,
            'application/xml; charset=UTF-8',
            'no-store',
        );
    }

    /**
     * Return the public, read-only activity feed.
     */
    public function feed(ContentRepository $content): Response
    {
        $code = $this->request->getParam('lang');
        if (!is_string($code) || !in_array($code, ['cs', 'en'], true)) {
            throw new NotFoundException();
        }
        $result = $content->recentJournalResult(30);
        if ($result['incomplete']) {
            // An RSS client cannot distinguish an incomplete curated fallback
            // from a complete new feed. Preserve its previous verified copy.
            return $this->response
                ->withStatus(503)
                ->withHeader('Content-Type', 'text/plain; charset=UTF-8')
                ->withHeader('Cache-Control', 'no-store')
                ->withoutHeader('ETag')
                ->withStringBody($code === 'cs'
                    ? 'Vývojový deník je dočasně nedostupný.'
                    : 'Journal feed is temporarily unavailable.');
        }
        $xml = JournalFeed::render(
            $this->origin(),
            new Language($code),
            $result['entries'],
        );

        return HttpConditionalResponder::respond(
            $this->request,
            $this->response,
            $xml,
            'application/rss+xml; charset=UTF-8',
            'no-store',
        );
    }

    /**
     * Authorize the scheduled GitHub synchronization endpoint.
     */
    public function sync(GithubSyncService $syncService): Response
    {
        $secret = Environment::get('CRON_SECRET');
        $provided = $this->request->getHeaderLine('X-Cron-Token');
        if (!is_string($secret) || strlen($secret) < 32 || $provided === '' || !hash_equals($secret, $provided)) {
            return $this->response->withStatus(403)->withStringBody('Forbidden');
        }
        try {
            $summary = $syncService->synchronize();

            return $this->response->withType('json')->withStringBody(Html::json($summary));
        } catch (Throwable $error) {
            try {
                Log::error(
                    'GitHub synchronization failed: ' . get_class($error)
                    . ' [' . GithubSyncFailure::describe($error) . ']',
                );
            } catch (Throwable) {
                error_log('GitHub synchronization failed; application log unavailable');
            }

            return $this->response->withStatus(502)->withStringBody('Synchronization failed');
        }
    }
}
