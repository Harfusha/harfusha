<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$issues = [];
$readEnvironment = static function (string $key): ?string {
    $value = $_SERVER[$key] ?? $_ENV[$key] ?? getenv($key);

    return is_string($value) ? $value : null;
};
// Load the same private environment settings as the application itself.
// The extension and PHP version checks still report deficiencies gracefully.
if (is_file($root . '/vendor/autoload.php')) {
    require_once $root . '/vendor/autoload.php';
    if (class_exists(\Dotenv\Dotenv::class) && is_file($root . '/.env')) {
        \Dotenv\Dotenv::createUnsafeImmutable($root)->load();
    }
}

if (PHP_VERSION_ID < 80512 || PHP_VERSION_ID >= 80600) { $issues[] = 'PHP 8.5.12+ (8.5 branch) is required for security and compatibility'; }
foreach (['intl','mbstring','pdo','pdo_mysql','simplexml','json','openssl'] as $extension) {
    if (!extension_loaded($extension)) { $issues[] = 'Missing extension: ' . $extension; }
}
$environment = $readEnvironment('APP_ENV') ?: '';
if (!in_array($environment, ['development','testing','production'], true)) {
    $issues[] = 'APP_ENV must explicitly select development, testing or production';
}
if ($environment === 'production') {
    // Use the exact same production policy as CakePHP bootstrap. A separate,
    // weaker preflight check could approve URLs with fragments/credentials or
    // default repeated salts that the live application then rejects.
    if (!class_exists(\App\Security\DeploymentPolicy::class)) {
        $issues[] = 'Deployment policy unavailable: install Composer dependencies';
    } else {
        try {
            \App\Security\DeploymentPolicy::assertEnvironment(
                $environment,
                filter_var($readEnvironment('DEBUG') ?: 'false', FILTER_VALIDATE_BOOLEAN),
                (string)($readEnvironment('APP_URL') ?: ''),
                (string)($readEnvironment('SECURITY_SALT') ?: ''),
            );
        } catch (\InvalidArgumentException $error) {
            // DeploymentPolicy emits fixed messages, never input secrets.
            $issues[] = $error->getMessage();
        }
    }
    if (!class_exists(\App\Security\DatabaseTlsConfiguration::class)) {
        $issues[] = 'Database transport policy unavailable: install Composer dependencies';
    } else {
        try {
            require_once $root . '/config/paths.php';
            require_once CORE_PATH . 'config' . DS . 'bootstrap.php';
            require_once CAKE . 'functions.php';
            \Cake\Core\Configure::config('default', new \Cake\Core\Configure\Engine\PhpConfig());
            \Cake\Core\Configure::load('app', 'default', false);
            if (is_file(CONFIG . 'app_local.php')) {
                \Cake\Core\Configure::load('app_local', 'default');
            }
            $datasource = \Cake\Core\Configure::read('Datasources.default');
            if (!is_array($datasource)) {
                throw new \InvalidArgumentException('Production MySQL datasource configuration is unavailable');
            }
            \App\Security\DatabaseTlsConfiguration::applyToDatasource(
                $environment,
                (string)($readEnvironment('DB_TRANSPORT') ?: 'tcp'),
                (string)($readEnvironment('DB_SSL_CA') ?: ''),
                (string)($readEnvironment('DB_SOCKET') ?: ''),
                $datasource,
            );
        } catch (\InvalidArgumentException $error) {
            $issues[] = $error->getMessage();
        } catch (\Throwable) {
            $issues[] = 'Production datasource configuration could not be loaded';
        }
    }
    $adminHash = $readEnvironment('ADMIN_PASSWORD_HASH');
    if (!is_string($adminHash) || $adminHash === '' || password_get_info($adminHash)['algoName'] === 'unknown') {
        $issues[] = 'ADMIN_PASSWORD_HASH must be a supported password_hash() value';
    }
    $cron = $readEnvironment('CRON_SECRET');
    if ($cron !== null && $cron !== '' && strlen($cron) < 32) {
        $issues[] = 'Configured CRON_SECRET must be at least 32 characters';
    }
}
if (!is_file($root . '/vendor/autoload.php')) { $issues[] = 'Composer dependencies missing: run composer install'; }
if (!is_file($root . '/composer.lock')) { $issues[] = 'composer.lock missing: resolve dependencies on PHP 8.5 and commit the lock'; }
if (!is_file($root . '/.env')) {
    $issues[] = '.env is missing: configure private secrets';
} elseif ($environment === 'production') {
    $permissions = fileperms($root . '/.env');
    if ($permissions !== false && ($permissions & 0o007) !== 0) {
        $issues[] = '.env is accessible by other users: restrict filesystem permissions';
    }
}
foreach (['tmp','tmp/cache','logs'] as $dir) {
    if (!is_writable($root . '/' . $dir)) { $issues[] = 'Not writable: ' . $dir; }
}
foreach ($issues as $issue) { fwrite(STDERR, 'FAIL ' . $issue . "\n"); }
if ($issues === []) { echo "OK: basic PHP extensions, vendor and filesystem prerequisites detected.\n"; }
exit($issues === [] ? 0 : 1);
