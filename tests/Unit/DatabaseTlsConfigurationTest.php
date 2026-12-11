<?php
declare(strict_types=1);

namespace App\Test\Unit;

use App\Security\DatabaseTlsConfiguration;
use Cake\Database\Connection;
use Cake\Database\Driver\Mysql;
use Cake\Database\Driver\Sqlite;
use InvalidArgumentException;
use PDO;
use PHPUnit\Framework\TestCase;
use stdClass;

final class DatabaseTlsConfigurationTest extends TestCase
{
    public function testTestingAndDevelopmentRemainWithoutTlsOverrides(): void
    {
        self::assertSame([], DatabaseTlsConfiguration::forEnvironment('testing', 'tcp', '', ''));
        self::assertSame([], DatabaseTlsConfiguration::forEnvironment('development', 'tcp', '', ''));
    }

    public function testProductionRejectsMissingRelativeAndNonFileCaPaths(): void
    {
        $relativeMissingPath = 'relative-ca-' . bin2hex(random_bytes(6)) . '.pem';
        foreach (['', $relativeMissingPath, sys_get_temp_dir()] as $path) {
            try {
                DatabaseTlsConfiguration::forEnvironment('production', 'tcp', $path, '');
                self::fail('Unsafe MySQL CA path was accepted');
            } catch (InvalidArgumentException $error) {
                self::assertStringContainsString('DB_SSL_CA', $error->getMessage());
                if ($path !== '') {
                    self::assertStringNotContainsString($path, $error->getMessage());
                }
            }
        }
    }

    public function testProductionReassertsTlsAfterPrivateDatasourceOverrides(): void
    {
        $caFile = tempnam(sys_get_temp_dir(), 'harfusha-ca-');
        self::assertNotFalse($caFile);

        try {
            self::assertNotFalse(file_put_contents($caFile, "CA test fixture\n"));
            $verifyOption = constant('Pdo\Mysql::ATTR_SSL_VERIFY_SERVER_CERT');
            $datasource = DatabaseTlsConfiguration::applyToDatasource('production', 'tcp', $caFile, '', [
                'className' => Connection::class,
                'driver' => Mysql::class,
                'host' => 'db.staging.example',
                'ssl_ca' => 'wrong-ca.pem',
                'flags' => [$verifyOption => false, PDO::ATTR_TIMEOUT => 3],
            ]);

            self::assertSame($caFile, $datasource['ssl_ca'] ?? null);
            $flags = $datasource['flags'] ?? null;
            self::assertIsArray($flags);
            self::assertSame(true, $flags[$verifyOption] ?? null);
            self::assertSame(3, $flags[PDO::ATTR_TIMEOUT] ?? null);
        } finally {
            unlink($caFile);
        }
    }

    public function testProductionRejectsDatasourceDriverThatCannotApplyMysqlTls(): void
    {
        $caFile = tempnam(sys_get_temp_dir(), 'harfusha-ca-');
        self::assertNotFalse($caFile);

        try {
            self::assertNotFalse(file_put_contents($caFile, "CA test fixture\n"));
            $this->expectException(InvalidArgumentException::class);
            DatabaseTlsConfiguration::applyToDatasource('production', 'tcp', $caFile, '', [
                'className' => Connection::class,
                'driver' => Sqlite::class,
                'host' => 'db.staging.example',
            ]);
        } finally {
            unlink($caFile);
        }
    }

    public function testProductionRejectsSocketAndLocalhostConnections(): void
    {
        $caFile = tempnam(sys_get_temp_dir(), 'harfusha-ca-');
        self::assertNotFalse($caFile);

        try {
            self::assertNotFalse(file_put_contents($caFile, "CA test fixture\n"));
            $base = [
                'className' => Connection::class,
                'driver' => Mysql::class,
            ];
            foreach (['localhost.', 'LOCALHOST', '.'] as $localHost) {
                try {
                    DatabaseTlsConfiguration::applyToDatasource('production', 'tcp', $caFile, '', $base + ['host' => $localHost]);
                    self::fail('Production local socket host was accepted');
                } catch (InvalidArgumentException $error) {
                    self::assertStringContainsString('local socket host', $error->getMessage());
                }
            }

            $base['host'] = 'db.staging.example';
            $base['unix_socket'] = '/run/mysql/mysql.sock';
            $this->expectException(InvalidArgumentException::class);
            DatabaseTlsConfiguration::applyToDatasource('production', 'tcp', $caFile, '', $base);
        } finally {
            unlink($caFile);
        }
    }

    public function testProductionRejectsCustomConnectionClass(): void
    {
        $caFile = tempnam(sys_get_temp_dir(), 'harfusha-ca-');
        self::assertNotFalse($caFile);

        try {
            self::assertNotFalse(file_put_contents($caFile, "CA test fixture\n"));
            $this->expectException(InvalidArgumentException::class);
            DatabaseTlsConfiguration::applyToDatasource('production', 'tcp', $caFile, '', [
                'className' => stdClass::class,
                'driver' => Mysql::class,
                'host' => 'db.staging.example',
            ]);
        } finally {
            unlink($caFile);
        }
    }

    public function testProductionRejectsDatasourceUrlOverrides(): void
    {
        $caFile = tempnam(sys_get_temp_dir(), 'harfusha-ca-');
        self::assertNotFalse($caFile);

        try {
            self::assertNotFalse(file_put_contents($caFile, "CA test fixture\n"));
            $this->expectException(InvalidArgumentException::class);
            DatabaseTlsConfiguration::applyToDatasource('production', 'tcp', $caFile, '', [
                'className' => Connection::class,
                'driver' => Mysql::class,
                'host' => 'db.staging.example',
                'url' => 'mysql://user:fixture@localhost/portfolio?ssl_ca=wrong-ca.pem',
            ]);
        } finally {
            unlink($caFile);
        }
    }

    public function testProductionPassesCaAndServerVerificationToCakePhp(): void
    {
        $caFile = tempnam(sys_get_temp_dir(), 'harfusha-ca-');
        self::assertNotFalse($caFile);

        try {
            self::assertNotFalse(file_put_contents($caFile, "CA test fixture\n"));
            if (!defined('Pdo\\Mysql::ATTR_SSL_VERIFY_SERVER_CERT')) {
                $this->expectException(InvalidArgumentException::class);
                DatabaseTlsConfiguration::forEnvironment('production', 'tcp', $caFile, '');

                return;
            }

            $options = DatabaseTlsConfiguration::forEnvironment('production', 'tcp', $caFile, '');
            self::assertSame($caFile, $options['ssl_ca'] ?? null);
            self::assertSame([constant('Pdo\\Mysql::ATTR_SSL_VERIFY_SERVER_CERT') => true], $options['flags']);
        } finally {
            unlink($caFile);
        }
    }

    public function testProductionAllowsExplicitLocalSocketWithoutTls(): void
    {
        $socket = DIRECTORY_SEPARATOR === '\\' ? 'C:\\mysql\\mysql.sock' : '/run/mysqld/mysqld.sock';
        $datasource = DatabaseTlsConfiguration::applyToDatasource('production', 'unix_socket', '', $socket, [
            'className' => Connection::class,
            'driver' => Mysql::class,
            'host' => 'localhost',
            'port' => 3306,
            'flags' => [PDO::ATTR_TIMEOUT => 3],
        ]);

        self::assertSame('localhost', $datasource['host'] ?? null);
        self::assertSame($socket, $datasource['unix_socket'] ?? null);
        self::assertArrayNotHasKey('port', $datasource);
        self::assertArrayNotHasKey('ssl_ca', $datasource);
        self::assertSame([PDO::ATTR_TIMEOUT => 3], $datasource['flags'] ?? null);
    }

    public function testProductionRejectsSocketModeForRemoteHost(): void
    {
        $this->expectException(InvalidArgumentException::class);
        DatabaseTlsConfiguration::applyToDatasource('production', 'unix_socket', '', '/run/mysqld/mysqld.sock', [
            'className' => Connection::class,
            'driver' => Mysql::class,
            'host' => 'db.staging.example',
        ]);
    }

    public function testProductionRejectsTlsCaInSocketMode(): void
    {
        $this->expectException(InvalidArgumentException::class);
        DatabaseTlsConfiguration::forEnvironment('production', 'unix_socket', '/private/provider-ca.pem', '/run/mysqld/mysqld.sock');
    }

    public function testProductionRejectsSocketPathInTcpMode(): void
    {
        $this->expectException(InvalidArgumentException::class);
        DatabaseTlsConfiguration::forEnvironment('production', 'tcp', '/private/provider-ca.pem', '/run/mysqld/mysqld.sock');
    }

    public function testProductionRejectsRelativeSocketPath(): void
    {
        $this->expectException(InvalidArgumentException::class);
        DatabaseTlsConfiguration::forEnvironment('production', 'unix_socket', '', 'mysql.sock');
    }

    public function testProductionRejectsMissingSocketPath(): void
    {
        $this->expectException(InvalidArgumentException::class);
        DatabaseTlsConfiguration::forEnvironment('production', 'unix_socket', '', '');
    }

    public function testProductionRejectsUnknownTransport(): void
    {
        $this->expectException(InvalidArgumentException::class);
        DatabaseTlsConfiguration::forEnvironment('production', 'automatic', '', '');
    }

    public function testProductionRejectsPrivateSocketOverride(): void
    {
        $this->expectException(InvalidArgumentException::class);
        DatabaseTlsConfiguration::applyToDatasource('production', 'unix_socket', '', '/run/mysqld/mysqld.sock', [
            'className' => Connection::class,
            'driver' => Mysql::class,
            'host' => 'localhost',
            'unix_socket' => '/tmp/other.sock',
        ]);
    }

    public function testProductionSocketModeRemovesTlsOverridesAfterPrivateConfig(): void
    {
        $socket = DIRECTORY_SEPARATOR === '\\' ? 'C:\\mysql\\mysql.sock' : '/run/mysqld/mysqld.sock';
        $sslCa = constant('Pdo\\Mysql::ATTR_SSL_CA');
        $verifyOption = constant('Pdo\\Mysql::ATTR_SSL_VERIFY_SERVER_CERT');
        $datasource = DatabaseTlsConfiguration::applyToDatasource('production', 'unix_socket', '', $socket, [
            'className' => Connection::class,
            'driver' => Mysql::class,
            'host' => 'localhost',
            'unix_socket' => $socket,
            'ssl_ca' => '/private/old-ca.pem',
            'flags' => [$sslCa => '/private/old-ca.pem', $verifyOption => true, PDO::ATTR_TIMEOUT => 2],
        ]);

        self::assertArrayNotHasKey('ssl_ca', $datasource);
        $flags = $datasource['flags'] ?? null;
        self::assertIsArray($flags);
        self::assertArrayNotHasKey($sslCa, $flags);
        self::assertArrayNotHasKey($verifyOption, $flags);
        self::assertSame(2, $flags[PDO::ATTR_TIMEOUT] ?? null);
    }
}
