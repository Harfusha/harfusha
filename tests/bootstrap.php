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
$confirmedDatabase = (string)(getenv('DB_NAME') ?: '');
$confirmedHost = (string)(getenv('DB_HOST') ?: '');
$confirmedUser = (string)(getenv('DB_USER') ?: '');
$confirmedTransport = getenv('DB_TRANSPORT');
$confirmedTransport = $confirmedTransport === false || $confirmedTransport === '' ? 'tcp' : $confirmedTransport;
$confirmedPort = getenv('DB_PORT');
$confirmedPort = $confirmedPort === false || $confirmedPort === '' ? '3306' : $confirmedPort;
$confirmedSocket = (string)(getenv('DB_SOCKET') ?: '');
TestDatabaseGuard::assertSafe(
    (string)(getenv('APP_ENV') ?: ''),
    $confirmedDatabase,
    $confirmedHost,
    $confirmedUser,
    (string)(getenv('LAB_TEST_DB_CONFIRM') ?: ''),
    (string)(getenv('LAB_TEST_DB_REMOTE_CONFIRM') ?: ''),
);
require dirname(__DIR__) . '/vendor/autoload.php';
require dirname(__DIR__) . '/config/bootstrap.php';

// Authenticated HTTP fixtures must use the same complete session contract as production.
$_SERVER['ADMIN_PASSWORD_HASH'] = password_hash('disposable-integration-test-only', PASSWORD_DEFAULT);

// CakePHP has now loaded the application and any local overrides. Re-bind
// the effective config to the originally confirmed target before any alias,
// connection opening or destructive migration.
$assertEffectiveTestTarget = static function (mixed $config) use (
    $confirmedDatabase, $confirmedHost, $confirmedUser,
    $confirmedTransport, $confirmedPort, $confirmedSocket,
): void {
    if (!is_array($config)) {
        throw new RuntimeException('Test database configuration is missing');
    }
    $effectiveTransport = \App\Support\Environment::get('DB_TRANSPORT');
    $effectiveTransport = $effectiveTransport === null || $effectiveTransport === '' ? 'tcp' : $effectiveTransport;
    if (strtolower(trim($effectiveTransport)) !== strtolower(trim($confirmedTransport))) {
        throw new RuntimeException('Effective test database transport differs from the confirmed transport');
    }
    TestDatabaseGuard::assertEffectiveDatasource(
        $config,
        (string)(\App\Support\Environment::get('APP_ENV') ?: ''),
        $confirmedDatabase,
        $confirmedHost,
        $confirmedUser,
        $confirmedTransport,
        $confirmedPort,
        $confirmedSocket,
    );
};

// ConnectionHelper aliases every configured connection, not just default.
// This suite owns exactly one confirmed target.
if (ConnectionManager::configured() !== ['default']) {
    throw new RuntimeException('Database tests require exactly one configured datasource before aliasing');
}

// CakePHP Migrations 5 requires an explicit datasource named "test".
$testConfig = ConnectionManager::getConfig('default');
if (!is_array($testConfig)) {
    throw new RuntimeException('Test database configuration is missing');
}
$assertEffectiveTestTarget($testConfig);
ConnectionManager::setConfig('test', $testConfig);
$assertEffectiveTestTarget(ConnectionManager::getConfig('test'));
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
