<?php
declare(strict_types=1);

use App\Security\TestDatabaseGuard;
use Cake\Database\Connection;
use Cake\Database\SchemaCache;
use Cake\Datasource\ConnectionManager;
use Cake\TestSuite\ConnectionHelper;
use Migrations\TestSuite\Migrator;

// Check the database target BEFORE loading CakePHP or running any fixtures.
// Never trust a filename suffix as proof that the database is disposable.
require_once dirname(__DIR__) . '/src/Security/TestDatabaseGuard.php';
TestDatabaseGuard::assertSafe(
    (string)(getenv('APP_ENV') ?: ''),
    (string)(getenv('DB_NAME') ?: ''),
    (string)(getenv('DB_HOST') ?: ''),
    (string)(getenv('DB_USER') ?: ''),
    (string)(getenv('LAB_TEST_DB_CONFIRM') ?: ''),
    (string)(getenv('LAB_TEST_DB_REMOTE_CONFIRM') ?: ''),
);
require dirname(__DIR__) . '/vendor/autoload.php';
require dirname(__DIR__) . '/config/bootstrap.php';

// Authenticated HTTP fixtures must use the same complete session contract as production.
$_SERVER['ADMIN_PASSWORD_HASH'] = password_hash('disposable-integration-test-only', PASSWORD_DEFAULT);

// The guard above confirmed the explicit target and non-privileged DB account.
// CakePHP Migrations 5 requires an explicit datasource named "test".
$testConfig = ConnectionManager::getConfig('default');
if (!is_array($testConfig)) {
    throw new RuntimeException('Test database configuration is missing');
}
ConnectionManager::setConfig('test', $testConfig);
ConnectionHelper::addTestAliases();
(new Migrator())->run();
$defaultConnection = ConnectionManager::get('default');
if (!$defaultConnection instanceof Connection) {
    throw new RuntimeException('Default test database connection is missing');
}
// Test bootstrap migrations can change columns while persistent model metadata is stale.
(new SchemaCache($defaultConnection))->clear();
$testConnection = ConnectionManager::get('test');
if (!$testConnection instanceof Connection) {
    throw new RuntimeException('Test database connection is missing');
}
(new SchemaCache($testConnection))->clear();
