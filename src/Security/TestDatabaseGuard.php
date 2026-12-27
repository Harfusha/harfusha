<?php
declare(strict_types=1);

namespace App\Security;

use RuntimeException;

/**
 * Destructive integration tests must never run against an accidental live DB.
 * Tests require an explicit confirmation, a testing environment and a
 * non-privileged account. Remote targets need host-and-schema confirmation.
 */
final class TestDatabaseGuard
{
    /**
     * Initialize validated dependencies and immutable configuration.
     */
    private function __construct()
    {
    }

    /**
     * Ensure integration tests can only target a confirmed disposable database.
     */
    public static function assertSafe(
        string $environment,
        string $database,
        string $host,
        string $username,
        string $confirmation,
        string $remoteConfirmation = '',
    ): void {
        if ($environment !== 'testing') {
            throw new RuntimeException('Database tests require APP_ENV=testing');
        }
        if ($database === '' || $host === '') {
            throw new RuntimeException('Database tests require explicit DB_HOST and DB_NAME');
        }
        if ($username === '' || in_array(strtolower($username), ['root', 'admin', 'administrator'], true)) {
            throw new RuntimeException('Database tests require a dedicated non-privileged database account');
        }

        if (in_array(strtolower($host), ['localhost', '127.0.0.1', '::1', 'db'], true)) {
            if (preg_match('/^[a-z][a-z0-9_]{2,62}_(?:test|testing|ci)$/D', $database) !== 1) {
                throw new RuntimeException('Database tests require a clearly named disposable schema');
            }
            if ($confirmation === '' || !hash_equals($database, $confirmation)) {
                throw new RuntimeException('Database tests require LAB_TEST_DB_CONFIRM matching DB_NAME');
            }

            return;
        }

        if ($remoteConfirmation === '' || !hash_equals($host . '/' . $database, $remoteConfirmation)) {
            throw new RuntimeException('Remote DB tests require LAB_TEST_DB_REMOTE_CONFIRM matching DB_HOST/DB_NAME');
        }
    }

    /**
     * Bind CakePHP's effective datasource to the target confirmed before bootstrap.
     *
     * @param array<array-key, mixed> $datasource
     */
    public static function assertEffectiveDatasource(
        array $datasource,
        string $environment,
        string $database,
        string $host,
        string $username,
        string $transport,
        string $port,
        string $socketPath,
    ): void {
        if ($environment !== 'testing' ||
            ($datasource['database'] ?? null) !== $database ||
            ($datasource['host'] ?? null) !== $host ||
            ($datasource['username'] ?? null) !== $username
        ) {
            throw new RuntimeException('Effective test datasource differs from the confirmed test target');
        }
        if (($datasource['className'] ?? null) !== 'Cake\\Database\\Connection' ||
            ($datasource['driver'] ?? null) !== 'Cake\\Database\\Driver\\Mysql' ||
            ($datasource['persistent'] ?? false) !== false
        ) {
            throw new RuntimeException('Database tests require the ordinary non-persistent MySQL datasource');
        }
        // Alternate connection descriptors or startup SQL would bypass the
        // host/schema/account binding. Never open a connection to inspect them.
        foreach (['url', 'dsn'] as $override) {
            if (array_key_exists($override, $datasource)) {
                throw new RuntimeException('Database tests do not allow alternate datasource routing or initialization');
            }
        }
        foreach (['read', 'write', 'init', 'options'] as $override) {
            if (array_key_exists($override, $datasource) && $datasource[$override] !== []) {
                throw new RuntimeException('Database tests do not allow alternate datasource routing or initialization');
            }
        }

        // CakePHP interpolates these values into the MySQL DSN; a separator
        // inside even a confirmed string is not a single endpoint component.
        if (trim($host) !== $host || trim($database) !== $database || trim($socketPath) !== $socketPath ||
            preg_match('/[;\\x00-\\x1f\\x7f]/', $host . $database . $socketPath) === 1 ||
            preg_match('/[\\x00-\\x1f\\x7f]/', $username) === 1
        ) {
            throw new RuntimeException('Database test target contains an invalid endpoint component');
        }
        $encoding = $datasource['encoding'] ?? '';
        $timezone = $datasource['timezone'] ?? '';
        if (!is_string($encoding) || preg_match('/^[a-zA-Z0-9_]*$/D', $encoding) !== 1 ||
            !is_string($timezone) || preg_match('~^[a-zA-Z0-9_+/:.-]*$~D', $timezone) !== 1
        ) {
            throw new RuntimeException('Database test datasource has an invalid initialization option');
        }

        $socket = $datasource['unix_socket'] ?? '';
        $transport = strtolower(trim($transport));
        if ($transport === 'tcp') {
            $expectedPort = self::port($port);
            // PDO_MYSQL on Unix treats localhost as an implicit default
            // socket and ignores the TCP port. Require an unambiguous host.
            if (in_array(strtolower($host), ['localhost', '.'], true) ||
                $socketPath !== '' || $socket !== '' || $expectedPort === null ||
                self::port($datasource['port'] ?? null) !== $expectedPort
            ) {
                throw new RuntimeException('Effective test datasource differs from the confirmed TCP endpoint');
            }
        } elseif ($transport === 'unix_socket') {
            if (strtolower($host) !== 'localhost' || !str_starts_with($socketPath, '/') ||
                $socket !== $socketPath || ($datasource['port'] ?? null) !== null
            ) {
                throw new RuntimeException('Effective test datasource differs from the confirmed Unix socket endpoint');
            }
        } else {
            throw new RuntimeException('Database tests require an explicit supported database transport');
        }

        // Permit TLS and ordinary timeout options for explicitly confirmed
        // remote test databases, not driver options that can select another
        // destination or run connection-init SQL.
        $flags = $datasource['flags'] ?? [];
        if (!is_array($flags)) {
            throw new RuntimeException('Database test datasource flags must be an array');
        }
        $allowedFlags = [];
        foreach ([
            'PDO::ATTR_TIMEOUT', 'PDO::ATTR_ERRMODE', 'PDO::ATTR_DEFAULT_FETCH_MODE',
            'PDO::ATTR_EMULATE_PREPARES', 'PDO::ATTR_STRINGIFY_FETCHES', 'PDO::ATTR_CASE',
            'Pdo\\Mysql::ATTR_USE_BUFFERED_QUERY',
            'Pdo\\Mysql::ATTR_SSL_CA', 'Pdo\\Mysql::ATTR_SSL_CAPATH',
            'Pdo\\Mysql::ATTR_SSL_CERT', 'Pdo\\Mysql::ATTR_SSL_KEY',
            'Pdo\\Mysql::ATTR_SSL_CIPHER', 'Pdo\\Mysql::ATTR_SSL_VERIFY_SERVER_CERT',
        ] as $option) {
            if (defined($option)) {
                $flag = constant($option);
                if (is_int($flag)) {
                    $allowedFlags[] = $flag;
                }
            }
        }
        foreach (array_keys($flags) as $flag) {
            if (!in_array($flag, $allowedFlags, true)) {
                throw new RuntimeException('Database test datasource has an unconfirmed driver option');
            }
        }
    }

    private static function port(mixed $value): ?int
    {
        if (is_string($value) && preg_match('/^[0-9]{1,5}$/D', $value) === 1) {
            $value = (int)$value;
        }

        return is_int($value) && $value >= 1 && $value <= 65535 ? $value : null;
    }
}
