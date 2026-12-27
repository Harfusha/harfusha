<?php
declare(strict_types=1);

namespace App\Test\Unit;

use App\Security\TestDatabaseGuard;
use App\Support\Environment;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class TestDatabaseGuardTest extends TestCase
{
    public function testAcceptsExplicitlyConfirmedIsolatedDatabase(): void
    {
        TestDatabaseGuard::assertSafe('testing', 'harfusha_lab_ci', '127.0.0.1', 'lab_ci', 'harfusha_lab_ci');
        $this->expectNotToPerformAssertions();
    }

    public function testAcceptsExplicitlyConfirmedRemoteTestDatabase(): void
    {
        TestDatabaseGuard::assertSafe('testing', 'harfusha_lab', 'db.example.test', 'lab_ci', '', 'db.example.test/harfusha_lab');
        $this->expectNotToPerformAssertions();
    }

    #[DataProvider('unsafeTargets')]
    public function testRejectsUnsafeDatabaseTargets(string $env, string $db, string $host, string $user, string $confirm, string $remoteConfirm): void
    {
        $this->expectException(RuntimeException::class);
        TestDatabaseGuard::assertSafe($env, $db, $host, $user, $confirm, $remoteConfirm);
    }

    /** @return iterable<string,array{string,string,string,string,string,string}> */
    public static function unsafeTargets(): iterable
    {
        yield 'production environment' => ['production', 'harfusha_lab_ci', 'localhost', 'lab_ci', 'harfusha_lab_ci', ''];
        yield 'development environment' => ['development', 'harfusha_lab_ci', 'localhost', 'lab_ci', 'harfusha_lab_ci', ''];
        yield 'production schema' => ['testing', 'harfusha_lab', 'localhost', 'lab_ci', 'harfusha_lab', ''];
        yield 'other confirmation' => ['testing', 'harfusha_lab_ci', 'localhost', 'lab_ci', 'not_the_database', ''];
        yield 'no confirmation' => ['testing', 'harfusha_lab_ci', 'localhost', 'lab_ci', '', ''];
        yield 'unconfirmed external database' => ['testing', 'harfusha_lab_ci', 'db.production.tld', 'lab_ci', 'harfusha_lab_ci', ''];
        yield 'mismatched remote confirmation' => ['testing', 'harfusha_lab_ci', 'db.production.tld', 'lab_ci', '', 'db.production.tld/other_schema'];
        yield 'empty remote schema' => ['testing', '', 'db.production.tld', 'lab_ci', '', 'db.production.tld/'];
        yield 'empty remote host' => ['testing', 'harfusha_lab_ci', '', 'lab_ci', '', '/harfusha_lab_ci'];
        yield 'root database account' => ['testing', 'harfusha_lab_ci', 'localhost', 'root', 'harfusha_lab_ci', ''];
    }

    public function testAcceptsMatchingEffectiveLocalAndExplicitRemoteEndpoints(): void
    {
        $local = self::datasource() + ['init' => [], 'read' => [], 'write' => []];
        TestDatabaseGuard::assertSafe('testing', 'harfusha_lab_ci', '127.0.0.1', 'lab_ci', 'harfusha_lab_ci');
        TestDatabaseGuard::assertEffectiveDatasource(
            $local, 'testing', 'harfusha_lab_ci', '127.0.0.1', 'lab_ci', 'tcp', '3307', '',
        );

        $remoteFlags = [\PDO::ATTR_TIMEOUT => 2];
        $sslVerify = defined('Pdo\\Mysql::ATTR_SSL_VERIFY_SERVER_CERT')
            ? constant('Pdo\\Mysql::ATTR_SSL_VERIFY_SERVER_CERT') : null;
        if (is_int($sslVerify)) {
            $remoteFlags[$sslVerify] = true;
        }
        $remote = array_replace($local, [
            'host' => 'db.example.test', 'database' => 'remote_disposable',
            'port' => '3308', 'flags' => $remoteFlags,
        ]);
        TestDatabaseGuard::assertSafe('testing', 'remote_disposable', 'db.example.test', 'lab_ci', '', 'db.example.test/remote_disposable');
        TestDatabaseGuard::assertEffectiveDatasource(
            $remote, 'testing', 'remote_disposable', 'db.example.test', 'lab_ci', 'tcp', '3308', '',
        );

        $socket = array_replace($local, ['host' => 'localhost', 'port' => null, 'unix_socket' => '/tmp/disposable-test.sock']);
        TestDatabaseGuard::assertSafe('testing', 'harfusha_lab_ci', 'localhost', 'lab_ci', 'harfusha_lab_ci');
        TestDatabaseGuard::assertEffectiveDatasource(
            $socket, 'testing', 'harfusha_lab_ci', 'localhost', 'lab_ci', 'unix_socket', '3306', '/tmp/disposable-test.sock',
        );
        $this->expectNotToPerformAssertions();
    }

    /** @param array<string,mixed> $overrides */
    #[DataProvider('unconfirmedEffectiveTargets')]
    public function testRejectsEffectiveDatabaseOverrides(
        array $overrides,
        string $environment = 'testing',
        string $transport = 'tcp',
        string $port = '3307',
        string $socket = '',
    ): void {
        // This is the target that passed the initial process-environment guard.
        TestDatabaseGuard::assertSafe('testing', 'harfusha_lab_ci', '127.0.0.1', 'lab_ci', 'harfusha_lab_ci');
        $this->expectException(RuntimeException::class);
        TestDatabaseGuard::assertEffectiveDatasource(
            array_replace(self::datasource(), $overrides),
            $environment, 'harfusha_lab_ci', '127.0.0.1', 'lab_ci', $transport, $port, $socket,
        );
    }

    /** @return iterable<string,array{0:array<string,mixed>,1?:string,2?:string,3?:string,4?:string}> */
    public static function unconfirmedEffectiveTargets(): iterable
    {
        yield 'different host' => [['host' => 'foreign.example.test']];
        yield 'different database' => [['database' => 'foreign_db']];
        yield 'different username' => [['username' => 'admin']];
        yield 'effective production' => [[], 'production'];
        yield 'different port' => [['port' => 3306]];
        yield 'missing port' => [['port' => null]];
        yield 'unexpected socket' => [['unix_socket' => '/tmp/other.sock']];
        yield 'socket without explicit transport' => [[], 'testing', 'tcp', '3307', '/tmp/other.sock'];
        yield 'socket without confirmed local host' => [['port' => null, 'unix_socket' => '/tmp/other.sock'], 'testing', 'unix_socket', '3307', '/tmp/other.sock'];
        yield 'unsupported transport' => [[], 'testing', 'other'];
        yield 'invalid confirmed port' => [[], 'testing', 'tcp', '3307;dbname=foreign'];
        yield 'invalid effective port' => [['port' => '3307;dbname=foreign']];
        yield 'other class' => [['className' => 'OtherConnection']];
        yield 'other driver' => [['driver' => 'OtherDriver']];
        yield 'persistent connection' => [['persistent' => true]];
        yield 'url override' => [['url' => 'mysql://fixture.invalid/foreign_db']];
        yield 'dsn override' => [['dsn' => 'mysql:dbname=foreign_db']];
        yield 'read route override' => [['read' => ['host' => 'foreign.example.test']]];
        yield 'write route override' => [['write' => ['database' => 'foreign_db']]];
        yield 'connection init' => [['init' => ['USE foreign_db']]];
        yield 'connection options' => [['options' => [99999 => 'fixture']]];
        yield 'unknown driver flag' => [['flags' => [99999 => 'fixture']]];
        yield 'wrong flag shape' => [['flags' => 'fixture']];
        yield 'charset DSN override' => [['encoding' => 'utf8mb4;dbname=foreign_db']];
        yield 'timezone init override' => [['timezone' => "UTC'; USE foreign_db"]];
    }

    public function testLocalhostCannotAuthorizeAnImplicitSocketAsTcp(): void
    {
        TestDatabaseGuard::assertSafe('testing', 'harfusha_lab_ci', 'localhost', 'lab_ci', 'harfusha_lab_ci');
        $this->expectException(RuntimeException::class);
        TestDatabaseGuard::assertEffectiveDatasource(
            array_replace(self::datasource(), ['host' => 'localhost']),
            'testing', 'harfusha_lab_ci', 'localhost', 'lab_ci', 'tcp', '3307', '',
        );
    }

    public function testWhitespaceCannotAlterAConfirmedDsnComponent(): void
    {
        $database = 'remote_disposable ';
        TestDatabaseGuard::assertSafe('testing', $database, 'db.example.test', 'lab_ci', '', 'db.example.test/' . $database);
        $this->expectException(RuntimeException::class);
        TestDatabaseGuard::assertEffectiveDatasource(
            array_replace(self::datasource(), ['host' => 'db.example.test', 'database' => $database]),
            'testing', $database, 'db.example.test', 'lab_ci', 'tcp', '3307', '',
        );
    }

    public function testServerEnvironmentOverrideCannotReuseProcessConfirmation(): void
    {
        $previousProcess = getenv('DB_NAME');
        $hadServerValue = array_key_exists('DB_NAME', $_SERVER);
        $previousServerValue = $_SERVER['DB_NAME'] ?? null;
        try {
            self::assertTrue(putenv('DB_NAME=harfusha_lab_ci'));
            $_SERVER['DB_NAME'] = 'foreign_schema';
            $confirmed = (string)getenv('DB_NAME');
            TestDatabaseGuard::assertSafe('testing', $confirmed, '127.0.0.1', 'lab_ci', $confirmed);
            self::assertSame('foreign_schema', Environment::get('DB_NAME'));
            $this->expectException(RuntimeException::class);
            TestDatabaseGuard::assertEffectiveDatasource(
                array_replace(self::datasource(), ['database' => Environment::get('DB_NAME')]),
                'testing', $confirmed, '127.0.0.1', 'lab_ci', 'tcp', '3307', '',
            );
        } finally {
            putenv($previousProcess === false ? 'DB_NAME' : 'DB_NAME=' . $previousProcess);
            if ($hadServerValue) {
                $_SERVER['DB_NAME'] = $previousServerValue;
            } else {
                unset($_SERVER['DB_NAME']);
            }
        }
    }

    public function testDoesNotTreatConfirmedDsnInjectionAsOneRemoteEndpoint(): void
    {
        $db = 'remote_disposable;dbname=foreign_db';
        TestDatabaseGuard::assertSafe('testing', $db, 'db.example.test', 'lab_ci', '', 'db.example.test/' . $db);
        $this->expectException(RuntimeException::class);
        TestDatabaseGuard::assertEffectiveDatasource(
            array_replace(self::datasource(), ['database' => $db, 'host' => 'db.example.test']),
            'testing', $db, 'db.example.test', 'lab_ci', 'tcp', '3307', '',
        );
    }

    /** @return array<string,mixed> */
    private static function datasource(): array
    {
        return [
            'className' => 'Cake\\Database\\Connection', 'driver' => 'Cake\\Database\\Driver\\Mysql',
            'host' => '127.0.0.1', 'database' => 'harfusha_lab_ci', 'username' => 'lab_ci',
            'port' => 3307, 'unix_socket' => null, 'persistent' => false,
            'encoding' => 'utf8mb4', 'timezone' => 'UTC', 'flags' => [],
        ];
    }
}
