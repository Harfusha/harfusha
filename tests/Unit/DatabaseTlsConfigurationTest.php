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
        self::assertSame([], DatabaseTlsConfiguration::forEnvironment('testing', ''));
        self::assertSame([], DatabaseTlsConfiguration::forEnvironment('development', ''));
    }

    public function testProductionRejectsMissingRelativeAndNonFileCaPaths(): void
    {
        $relativeMissingPath = 'relative-ca-' . bin2hex(random_bytes(6)) . '.pem';
        foreach (['', $relativeMissingPath, sys_get_temp_dir()] as $path) {
            try {
                DatabaseTlsConfiguration::forEnvironment('production', $path);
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
            $datasource = DatabaseTlsConfiguration::applyToDatasource('production', $caFile, [
                'className' => Connection::class,
                'driver' => Mysql::class,
                'host' => 'db.staging.example',
                'ssl_ca' => 'wrong-ca.pem',
                'flags' => [$verifyOption => false, PDO::ATTR_TIMEOUT => 3],
            ]);

            self::assertSame($caFile, $datasource['ssl_ca']);
            self::assertSame(true, $datasource['flags'][$verifyOption]);
            self::assertSame(3, $datasource['flags'][PDO::ATTR_TIMEOUT]);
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
            DatabaseTlsConfiguration::applyToDatasource('production', $caFile, [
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
                    DatabaseTlsConfiguration::applyToDatasource('production', $caFile, $base + ['host' => $localHost]);
                    self::fail('Production local socket host was accepted');
                } catch (InvalidArgumentException $error) {
                    self::assertStringContainsString('local socket host', $error->getMessage());
                }
            }

            $base['host'] = 'db.staging.example';
            $base['unix_socket'] = '/run/mysql/mysql.sock';
            $this->expectException(InvalidArgumentException::class);
            DatabaseTlsConfiguration::applyToDatasource('production', $caFile, $base);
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
            DatabaseTlsConfiguration::applyToDatasource('production', $caFile, [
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
            DatabaseTlsConfiguration::applyToDatasource('production', $caFile, [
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
                DatabaseTlsConfiguration::forEnvironment('production', $caFile);

                return;
            }

            $options = DatabaseTlsConfiguration::forEnvironment('production', $caFile);
            self::assertSame($caFile, $options['ssl_ca']);
            self::assertSame([constant('Pdo\\Mysql::ATTR_SSL_VERIFY_SERVER_CERT') => true], $options['flags']);
        } finally {
            unlink($caFile);
        }
    }
}
