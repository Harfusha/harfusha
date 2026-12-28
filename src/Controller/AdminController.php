<?php
declare(strict_types=1);

namespace App\Controller;

use App\Domain\EditorialInput;
use App\Domain\JournalSearchTextV1;
use App\Domain\Project;
use App\Domain\ProjectCatalog;
use App\Model\Table\JournalEntriesTable;
use App\Model\Table\ProjectOverridesTable;
use App\Security\AdminCredentials;
use App\Security\LoginLimiter;
use App\Security\TrustedProxy;
use App\Service\ContentRepository;
use App\Service\EditorialAuditTrail;
use App\Service\OperationsService;
use App\Support\Environment;
use Cake\Database\Connection;
use Cake\Datasource\ConnectionManager;
use Cake\Http\Response;
use Cake\ORM\TableRegistry;
use Closure;
use DateTimeImmutable;
use DateTimeInterface;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

final class AdminController extends AppController
{
    private const int SESSION_IDLE_SECONDS = 3600;
    private const int SESSION_ABSOLUTE_SECONDS = 28800;

    /**
     * Compute a deterministic optimistic-locking token for a project state.
     */
    public static function projectRevisionToken(Project $project): string
    {
        return hash('sha256', implode("\0", [
            $project->slug,
            $project->status,
            $project->summaryCs,
            $project->summaryEn,
            $project->problemCs,
            $project->problemEn,
            $project->solutionCs,
            $project->solutionEn,
            (string)$project->editorialRevision,
            $project->editorialStale ? 'stale' : 'current',
        ]));
    }

    /**
     * Compute a deterministic optimistic-locking token for a journal row.
     *
     * @param array{id:int,category:string,title_cs:string,title_en:string,body_cs:string,body_en:string,is_public:bool,project_slug:string,entry_type:string,source_url:string,revision:int} $entry
     */
    public static function journalRevisionToken(array $entry): string
    {
        return hash('sha256', implode("\0", [
            (string)$entry['id'],
            $entry['category'],
            $entry['title_cs'],
            $entry['title_en'],
            $entry['body_cs'],
            $entry['body_en'],
            $entry['is_public'] ? '1' : '0',
            $entry['project_slug'],
            $entry['entry_type'],
            $entry['source_url'],
            (string)$entry['revision'],
        ]));
    }

    /**
     * Check the server-side authenticated session, idle/absolute timeouts,
     * and credential-rotation binding (N-SEC-04).
     */
    private function authenticated(): bool
    {
        $session = $this->request->getSession();
        if ($session->read('lab.admin') !== true) {
            return false;
        }
        $now = time();
        $loginAt = $session->read('lab.admin_login_at');
        $lastSeen = $session->read('lab.admin_last_seen_at');
        if (
            !is_int($loginAt) || !is_int($lastSeen) ||
            $loginAt > $now || $lastSeen > $now || $lastSeen < $loginAt ||
            $now - $loginAt > self::SESSION_ABSOLUTE_SECONDS ||
            $now - $lastSeen > self::SESSION_IDLE_SECONDS
        ) {
            $this->clearAdminSession();

            return false;
        }
        $storedHash = Environment::get('ADMIN_PASSWORD_HASH');
        $sessionDigest = $session->read('lab.admin_cred_digest');
        if (
            !is_string($storedHash) || $storedHash === '' ||
            password_get_info($storedHash)['algo'] === null ||
            !is_string($sessionDigest) || !hash_equals(AdminCredentials::sessionDigest($storedHash), $sessionDigest)
        ) {
            $this->clearAdminSession();

            return false;
        }
        $session->write('lab.admin_last_seen_at', $now);

        return true;
    }

    /**
     * Clear all admin session keys.
     */
    private function clearAdminSession(): void
    {
        $session = $this->request->getSession();
        $session->delete('lab.admin');
        $session->delete('lab.admin_login_at');
        $session->delete('lab.admin_last_seen_at');
        $session->delete('lab.admin_cred_digest');
        $session->delete('lab.saveConfirmed');
    }

    /**
     * The HTTP editor must enforce the same migration readiness gate as its
     * disabled buttons, even when a caller submits a form directly.
     */
    private function editableDatabase(OperationsService $operations): bool
    {
        return $operations->report()['database'] === 'ok';
    }

    /**
     * Read a validated scalar from an editorial form.
     */
    private function formValue(string $key, int $max): string
    {
        $value = $this->request->getData($key);
        if (!is_string($value) || strlen($value) > $max * 4) {
            return '';
        }
        $value = trim($value);

        return mb_strlen($value, 'UTF-8') <= $max ? $value : '';
    }

    /**
     * Render the private administrative dashboard.
     */
    public function index(ContentRepository $content, OperationsService $operationsService, ProjectCatalog $catalog): Response
    {
        $this->viewBuilder()->disableAutoLayout();
        $this->response = $this->response->withHeader('Cache-Control', 'no-store')
            ->withHeader('X-Robots-Tag', 'noindex, nofollow');
        $csrfValue = $this->request->getAttribute('csrfToken');
        $this->set('csrf', is_string($csrfValue) ? $csrfValue : '');
        if (!$this->authenticated()) {
            $adminHash = Environment::get('ADMIN_PASSWORD_HASH');
            $this->set('enabled', is_string($adminHash) && $adminHash !== '');
            $this->set('loginError', $this->request->getQuery('error') !== null);

            return $this->render('login');
        }
        $session = $this->request->getSession();
        $this->set('saveConfirmed', $session->read('lab.saveConfirmed') === true);
        $session->delete('lab.saveConfirmed');
        $operations = $operationsService->report();
        $dbEnabled = $operations['database'] === 'ok';
        // Existing notes may still be read-only on a reachable, incomplete
        // schema. A conclusively unreachable/unconfigured DB cannot supply them.
        $journalReadAllowed = in_array($operations['database'], ['ok', 'schema-incomplete'], true);
        $projects = $dbEnabled ? $content->projects(includeImportedReleases: false) : $catalog->projects();
        $selectedSlug = $this->request->getQuery('project');
        $selectedProject = $projects[0] ?? null;
        foreach ($projects as $project) {
            if ($project->slug === $selectedSlug) {
                $selectedProject = $project;
                break;
            }
        }
        // Only the selected project's forms carry an optimistic revision token.
        $projectTokens = $selectedProject === null ? [] : [
            $selectedProject->slug => self::projectRevisionToken($selectedProject),
        ];
        $requestedSearch = $this->request->getQuery('journal_search', '');
        $journalSearch = is_string($requestedSearch) ? mb_substr(trim($requestedSearch), 0, 100, 'UTF-8') : '';
        $totalNotes = $journalReadAllowed ? $content->editorialJournalCount($journalSearch) : null;
        $totalPages = $totalNotes === null ? null : max(1, (int)ceil($totalNotes / 30));
        $requestedPage = $this->request->getQuery('journal_page', '1');
        $requestedPage = is_string($requestedPage) && ctype_digit($requestedPage)
            ? max(1, (int)$requestedPage)
            : 1;
        $journalPage = $totalPages === null ? $requestedPage : min($totalPages, $requestedPage);
        $journalEntries = $journalReadAllowed ? $content->editorialJournal($journalPage, $journalSearch) : null;
        $this->set('selectedProject', $selectedProject);
        $this->set('staleOverride', $selectedProject !== null && $selectedProject->editorialStale
            ? $content->editorialOverride($selectedProject->slug) : []);
        $this->set('journalPage', $journalPage);
        $this->set('journalSearch', $journalSearch);
        $this->set('journalTotalPages', $totalPages);
        $this->set('journalTotalCount', $totalNotes);
        $journalTokens = [];
        foreach ($journalEntries ?? [] as $entry) {
            $journalTokens[$entry['id']] = self::journalRevisionToken($entry);
        }
        $this->set('projects', $projects);
        $this->set('projectTokens', $projectTokens);
        $this->set('dbEnabled', $dbEnabled);
        $this->set('journalEntries', $journalEntries);
        $this->set('journalTokens', $journalTokens);
        $this->set('auditEntries', $dbEnabled ? $content->editorialAudit() : null);
        $this->set('operations', $operations);

        return $this->render('index');
    }

    /**
     * Validate credentials and create an authenticated session.
     */
    public function login(TrustedProxy $trustedProxy): Response
    {
        $this->request->allowMethod(['post']);
        $client = $trustedProxy->clientIp($this->request);
        $limiterDirectory = TMP . (Environment::get('APP_ENV') === 'testing' ? 'auth-test' : 'auth');
        $salt = Environment::get('SECURITY_SALT');
        $limiter = new LoginLimiter($limiterDirectory, null, 512, is_string($salt) && $salt !== '' ? $salt : null);
        if (!$limiter->consume($client)) {
            return $this->response->withStatus(429)->withHeader('Retry-After', '900')
                ->withStringBody('Too many login attempts');
        }
        $password = $this->request->getData('password');
        $stored = Environment::get('ADMIN_PASSWORD_HASH');
        if (!AdminCredentials::verify($password, $stored)) {
            return $this->redirect('/admin?error=1', 303) ?? $this->response;
        }
        if (!$limiter->clear($client)) {
            return $this->response->withStatus(503)->withStringBody('Login temporarily unavailable');
        }
        $now = time();
        $session = $this->request->getSession();
        $session->renew();
        $session->write('lab.admin', true);
        $session->write('lab.admin_login_at', $now);
        $session->write('lab.admin_last_seen_at', $now);
        $session->write('lab.admin_cred_digest', AdminCredentials::sessionDigest($stored));

        return $this->redirect('/admin', 303) ?? $this->response;
    }

    /**
     * Invalidate the active administrator session completely.
     */
    public function logout(): Response
    {
        $this->clearAdminSession();
        $this->request->getSession()->destroy();

        return $this->redirect('/admin', 303) ?? $this->response;
    }

    /**
     * Apply a validated editorial override to a project case study.
     */
    public function project(ContentRepository $content, OperationsService $operations, ProjectCatalog $catalog): Response
    {
        $this->request->allowMethod(['post']);
        if (!$this->authenticated()) {
            return $this->response->withStatus(403)->withStringBody('Forbidden');
        }
        $operation = $this->request->getData('operation');
        if ($operation !== null && $operation !== 'reset') {
            return $this->response->withStatus(422)->withStringBody('Invalid project operation');
        }
        if ($operation === 'reset' && $this->request->getData('confirm_reset') !== 'yes') {
            return $this->response->withStatus(422)->withStringBody('Confirm project reset');
        }
        $slug = $this->request->getData('slug');
        if (!is_string($slug) || preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $slug) !== 1) {
            return $this->response->withStatus(422)->withStringBody('Invalid project update');
        }
        if ($operation !== 'reset') {
            try {
                $data = EditorialInput::project($this->request->getData());
            } catch (InvalidArgumentException) {
                return $this->response->withStatus(422)->withStringBody('Invalid project update');
            }
        }
        if (!$this->editableDatabase($operations)) {
            return $this->response->withStatus(503)->withStringBody('Editorial storage unavailable');
        }
        $submittedToken = $this->request->getData('revision_token');
        if (!is_string($submittedToken) || preg_match('/^[a-f0-9]{64}$/D', $submittedToken) !== 1) {
            return $this->response->withStatus(422)->withStringBody('A valid revision token is required');
        }
        try {
            $db = self::editorialConnection();
            self::acquireEditorialLock($db);
            try {
                // All editorial updates use the same database-scoped lock. The
                // read and revision check must happen after acquiring it, even
                // for a project that has no override row yet.
                $currentProject = $content->findProject($slug, includeImportedReleases: false);
                $sourceProject = $catalog->find($slug);
                if ($currentProject === null || $sourceProject === null) {
                    return $this->response->withStatus(422)->withStringBody('Unknown project');
                }
                if (!hash_equals(self::projectRevisionToken($currentProject), $submittedToken)) {
                    return $this->response->withStatus(409)->withStringBody(
                        'Conflict: this project was modified in another session. Reload /admin and retry.',
                    );
                }
                $table = TableRegistry::getTableLocator()->get(ProjectOverridesTable::class);
                if ($operation === 'reset') {
                    $data = [
                        'slug' => $slug, 'status' => $sourceProject->status,
                        'summary_cs' => $sourceProject->summaryCs, 'summary_en' => $sourceProject->summaryEn,
                        'problem_cs' => $sourceProject->problemCs, 'problem_en' => $sourceProject->problemEn,
                        'solution_cs' => $sourceProject->solutionCs, 'solution_en' => $sourceProject->solutionEn,
                    ];
                }
                $record = $table->find()->where(['slug' => $slug])->first() ?? $table->newEmptyEntity();
                $revision = $currentProject->editorialRevision + 1;
                $updated = [...$data, 'base_revision' => $sourceProject->editorialContentRevision(), 'revision' => $revision];
                self::inEditorialTransaction(
                    $db,
                    static function (Connection $connection) use ($table, $record, $updated, $operation): void {
                        $table->saveOrFail($table->patchEntity($record, $updated));
                        EditorialAuditTrail::record($connection, 'project', $updated['slug'], $operation === 'reset' ? 'reset' : 'update', $updated);
                    },
                );
            } finally {
                self::releaseEditorialLock($db);
            }
        } catch (Throwable $error) {
            error_log('Project update failed: ' . get_class($error));

            return $this->response->withStatus(503)->withStringBody('Database write failed');
        }

        return $this->editorialSaveConfirmed();
    }

    /**
     * Create a new editorial journal entry.
     */
    public function journal(OperationsService $operations, ProjectCatalog $catalog): Response
    {
        $this->request->allowMethod(['post']);
        if (!$this->authenticated()) {
            return $this->response->withStatus(403)->withStringBody('Forbidden');
        }
        try {
            $values = EditorialInput::journal($this->request->getData());
            self::validateJournalProject($catalog, $values['project_slug'], $values['source_url']);
            $isPublic = EditorialInput::isPublic($this->request->getData('visibility'));
        } catch (InvalidArgumentException) {
            return $this->response->withStatus(422)->withStringBody('Invalid journal entry');
        }
        if (!$this->editableDatabase($operations)) {
            return $this->response->withStatus(503)->withStringBody('Editorial storage unavailable');
        }
        try {
            $table = TableRegistry::getTableLocator()->get(JournalEntriesTable::class);
            $now = new DateTimeImmutable('now');
            $record = $table->newEntity([...$values,
                'published_at' => $now,
                'first_published_at' => $isPublic ? $now : null,
                'created_at' => $now,
                'updated_at' => $now,
                'revision' => 1,
                'is_public' => $isPublic,
            ]);
            // Derived field stays outside request mass assignment and is always present for NOT NULL storage.
            $record->set('search_text', JournalSearchTextV1::fromRecord($values));
            $db = ConnectionManager::get('default');
            if (!$db instanceof Connection) {
                throw new RuntimeException('Invalid editorial database');
            }
            self::acquireEditorialLock($db);
            try {
                $committed = $db->transactional(
                    static function (Connection $connection) use ($table, $record, $values, $isPublic): bool {
                        try {
                            $table->saveOrFail($record);
                            $id = $record->get('id');
                            if (!is_int($id) && !(is_string($id) && ctype_digit($id))) {
                                return false;
                            }
                            EditorialAuditTrail::record($connection, 'journal', (string)$id, 'create', [...$values, 'is_public' => $isPublic]);

                            return true;
                        } catch (Throwable $error) {
                            error_log('Journal transaction rollback: ' . get_class($error));

                            return false;
                        }
                    },
                );
            } finally {
                self::releaseEditorialLock($db);
            }
            if ($committed !== true) {
                throw new RuntimeException('Journal transaction failed');
            }
        } catch (Throwable $error) {
            error_log('Journal update failed: ' . get_class($error));

            return $this->response->withStatus(503)->withStringBody('Database write failed');
        }

        return $this->editorialSaveConfirmed();
    }

    /**
     * Existing entry can be updated or hidden without removing the audit history.
     */
    public function journalUpdate(OperationsService $operations, ProjectCatalog $catalog): Response
    {
        $this->request->allowMethod(['post']);
        if (!$this->authenticated()) {
            return $this->response->withStatus(403)->withStringBody('Forbidden');
        }
        try {
            $id = EditorialInput::positiveId($this->request->getData('id'));
        } catch (InvalidArgumentException) {
            return $this->response->withStatus(422)->withStringBody('Invalid entry ID');
        }
        $action = $this->formValue('operation', 20);
        if (!in_array($action, ['save', 'publish', 'unpublish'], true)) {
            return $this->response->withStatus(422)->withStringBody('Invalid operation');
        }
        if (!$this->editableDatabase($operations)) {
            return $this->response->withStatus(503)->withStringBody('Editorial storage unavailable');
        }
        $submittedToken = $this->request->getData('revision_token');
        if (!is_string($submittedToken) || preg_match('/^[a-f0-9]{64}$/D', $submittedToken) !== 1) {
            return $this->response->withStatus(422)->withStringBody('A valid revision token is required');
        }
        try {
            $db = self::editorialConnection();
            self::acquireEditorialLock($db);
            try {
                $table = TableRegistry::getTableLocator()->get(JournalEntriesTable::class);
                $entry = $table->find()->where(['id' => $id])->first();
                if ($entry === null) {
                    return $this->response->withStatus(404)->withStringBody('Entry not found');
                }
                $asString = static fn(mixed $v): string => is_scalar($v) ? (string)$v : '';
                $revision = $entry->get('revision');
                if (!is_int($revision) || $revision < 1) {
                    throw new RuntimeException('Invalid journal revision');
                }
                $currentRow = [
                    'id' => $id,
                    'category' => $asString($entry->get('category')),
                    'title_cs' => $asString($entry->get('title_cs')),
                    'title_en' => $asString($entry->get('title_en')),
                    'body_cs' => $asString($entry->get('body_cs')),
                    'body_en' => $asString($entry->get('body_en')),
                    'is_public' => in_array($entry->get('is_public'), [true, 1, '1'], true),
                    'project_slug' => $asString($entry->get('project_slug')),
                    'entry_type' => $asString($entry->get('entry_type')),
                    'source_url' => $asString($entry->get('source_url')),
                    'revision' => $revision,
                ];
                if (!hash_equals(self::journalRevisionToken($currentRow), $submittedToken)) {
                    return $this->response->withStatus(409)->withStringBody(
                        'Conflict: this journal note was modified in another session. Reload /admin and retry.',
                    );
                }
                /** @var array<string, mixed> $auditValues */
                $auditValues = ['is_public' => $action === 'publish'];
                if ($action === 'save') {
                    try {
                        $values = EditorialInput::journal($this->request->getData());
                        self::validateJournalProject($catalog, $values['project_slug'], $values['source_url']);
                    } catch (InvalidArgumentException) {
                        return $this->response->withStatus(422)->withStringBody('Invalid entry content');
                    }
                    $entry = $table->patchEntity($entry, $values);
                    $entry->set('search_text', JournalSearchTextV1::fromRecord($values));
                    $auditValues = $values;
                } else {
                    $status = $action === 'publish';
                    $changes = ['is_public' => $status];
                    if ($status && !$currentRow['is_public'] && !($entry->get('first_published_at') instanceof DateTimeInterface)) {
                        $changes['published_at'] = new DateTimeImmutable('now');
                        $changes['first_published_at'] = $changes['published_at'];
                    }
                    $entry = $table->patchEntity($entry, $changes);
                }
                $entry->set('revision', $revision + 1);
                $entry->set('updated_at', new DateTimeImmutable('now'));
                self::inEditorialTransaction(
                    $db,
                    static function (Connection $connection) use ($table, $entry, $id, $action, $auditValues): void {
                        $table->saveOrFail($entry);
                        EditorialAuditTrail::record(
                            $connection,
                            'journal',
                            (string)$id,
                            $action === 'save' ? 'update' : $action,
                            $auditValues,
                        );
                    },
                );
            } finally {
                self::releaseEditorialLock($db);
            }
        } catch (Throwable $error) {
            error_log('Journal update failed: ' . get_class($error));

            return $this->response->withStatus(503)->withStringBody('Database write failed');
        }

        return $this->editorialSaveConfirmed(manageNotes: true);
    }

    /**
     * Return a positive save receipt only after the authenticated editorial
     * transaction and lock cleanup have completed. Normal form navigation
     * returns to the relevant editor section and preserves the session flash.
     */
    private function editorialSaveConfirmed(bool $manageNotes = false): Response
    {
        $this->request->getSession()->write('lab.saveConfirmed', true);
        if ($this->request->getHeaderLine('X-Harfusha-Editorial-Response') === 'receipt-v1') {
            return $this->response->withStatus(204)
                ->withHeader('X-Harfusha-Editorial-Receipt', 'save-v1')
                ->withHeader('Cache-Control', 'no-store');
        }

        $target = '/admin?saved=1' . ($manageNotes ? '#manage-notes' : '');

        return $this->redirect($target, 303) ?? $this->response;
    }

    /** Reject unknown project links before any journal mutation. */
    private static function validateJournalProject(ProjectCatalog $catalog, string $project, string $source): void
    {
        if ($project !== '' && $project !== 'open-source' && $catalog->find($project) === null) {
            throw new InvalidArgumentException('Unknown journal project');
        }
        if (str_starts_with($source, '/projects/') && $catalog->find(substr($source, 10)) === null) {
            throw new InvalidArgumentException('Unknown journal source project');
        }
    }

    /** Get the authoritative editorial database connection. */
    private static function editorialConnection(): Connection
    {
        $db = ConnectionManager::get('default');
        if (!$db instanceof Connection) {
            throw new RuntimeException('Invalid editorial database');
        }

        return $db;
    }

    /** Serialize the small editorial write workload across PHP workers. */
    private static function acquireEditorialLock(Connection $db): void
    {
        $row = $db->execute("SELECT GET_LOCK(SHA2(CONCAT(DATABASE(), ':harfusha:editorial'), 256), 5) AS acquired")
            ->fetch('assoc');
        if (!is_array($row) || !in_array($row['acquired'] ?? null, [1, '1'], true)) {
            throw new RuntimeException('Editorial storage is busy');
        }
    }

    /** A connection-scoped advisory lock must be released even on early return. */
    private static function releaseEditorialLock(Connection $db): void
    {
        try {
            $db->execute("SELECT RELEASE_LOCK(SHA2(CONCAT(DATABASE(), ':harfusha:editorial'), 256))");
        } catch (Throwable $error) {
            error_log('Editorial lock release failed: ' . get_class($error));
            $db->getDriver()->disconnect();
        }
    }

    /**
     * @param-immediately-invoked-callable $callback
     * @param \Closure(\Cake\Database\Connection):void $callback
     */
    private static function inEditorialTransaction(Connection $db, Closure $callback): void
    {
        $db->transactional($callback);
    }
}
