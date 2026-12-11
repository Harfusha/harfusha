<?php
declare(strict_types=1);

namespace App\Security;

use Cake\Database\Connection;
use Cake\Database\Driver\Mysql;
use InvalidArgumentException;

/** Enforce explicit, non-fallback production MySQL transports. */
final class DatabaseTlsConfiguration
{
    /**
     * Return CakePHP datasource options for production TCP TLS or a local socket.
     *
     * @return array{}|array{transport: 'unix_socket', unix_socket: string}|array{transport: 'tcp', ssl_ca: string, flags: array<int, bool>}
     */
    public static function forEnvironment(string $environment, string $transport, string $caFile, string $socketPath): array
    {
        if ($environment !== 'production') {
            return [];
        }

        $transport = strtolower(trim($transport));
        if ($transport === 'unix_socket') {
            if ($caFile !== '') {
                throw new InvalidArgumentException('Production Unix socket mode does not accept DB_SSL_CA');
            }
            if (!self::isAbsolutePath($socketPath)) {
                throw new InvalidArgumentException('Production Unix socket mode requires an absolute DB_SOCKET path');
            }

            return ['transport' => 'unix_socket', 'unix_socket' => $socketPath];
        }

        if ($transport !== 'tcp') {
            throw new InvalidArgumentException('Production DB_TRANSPORT must be tcp or unix_socket');
        }
        if ($socketPath !== '') {
            throw new InvalidArgumentException('Production TCP mode does not accept DB_SOCKET');
        }
        if (!self::isAbsolutePath($caFile) || !is_file($caFile) || !is_readable($caFile)) {
            throw new InvalidArgumentException('Production TCP mode requires an absolute, readable DB_SSL_CA file');
        }
        $verifyOption = 'Pdo\\Mysql::ATTR_SSL_VERIFY_SERVER_CERT';
        if (!defined($verifyOption)) {
            throw new InvalidArgumentException('Production TCP mode requires PDO MySQL server-certificate verification support');
        }

        return ['transport' => 'tcp', 'ssl_ca' => $caFile, 'flags' => [constant($verifyOption) => true]];
    }

    /** Check whether a configuration path is absolute on this host. */
    private static function isAbsolutePath(string $path): bool
    {
        if (DIRECTORY_SEPARATOR !== '\\') {
            return str_starts_with($path, '/');
        }

        return str_starts_with($path, '\\\\') || (
            strlen($path) >= 3 &&
            (($path[0] >= 'A' && $path[0] <= 'Z') || ($path[0] >= 'a' && $path[0] <= 'z')) &&
            $path[1] === ':' &&
            ($path[2] === '\\' || $path[2] === '/')
        );
    }

    /** Reject hosts that PDO/mysqlnd may interpret as a local socket. */
    public static function assertTcpHost(mixed $host): void
    {
        $normalizedHost = is_string($host) ? strtolower(rtrim(trim($host), '.')) : '';
        if ($normalizedHost === '' || $normalizedHost === 'localhost') {
            throw new InvalidArgumentException('Production MySQL TCP mode requires a non-local DB_HOST, not a local socket host');
        }
    }

    /** Require the explicit host-local socket selector. */
    private static function assertLocalSocketHost(mixed $host): void
    {
        $normalizedHost = is_string($host) ? strtolower(trim($host)) : '';
        if ($normalizedHost !== 'localhost') {
            throw new InvalidArgumentException('Production MySQL Unix socket mode requires DB_HOST=localhost');
        }
    }

    /**
     * Reapply TLS controls after private application config has been merged.
     *
     * @param array<string, mixed> $datasource
     * @return array<string, mixed>
     */
    public static function applyToDatasource(
        string $environment,
        string $transport,
        string $caFile,
        string $socketPath,
        array $datasource,
    ): array {
        $transportOptions = self::forEnvironment($environment, $transport, $caFile, $socketPath);
        if ($transportOptions === []) {
            return $datasource;
        }

        if (($datasource['driver'] ?? null) !== Mysql::class) {
            throw new InvalidArgumentException('Production MySQL TLS requires the CakePHP MySQL driver');
        }
        if (($datasource['className'] ?? null) !== Connection::class) {
            throw new InvalidArgumentException('Production MySQL TLS requires the CakePHP connection class');
        }
        if (array_key_exists('url', $datasource)) {
            throw new InvalidArgumentException('Production MySQL TLS does not allow datasource URL overrides');
        }
        $flags = $datasource['flags'] ?? [];
        if (!is_array($flags)) {
            throw new InvalidArgumentException('Production MySQL datasource flags must be an array');
        }

        if ($transportOptions['transport'] === 'unix_socket') {
            self::assertLocalSocketHost($datasource['host'] ?? null);
            $existingSocket = $datasource['unix_socket'] ?? '';
            if ($existingSocket !== '' && $existingSocket !== $socketPath) {
                throw new InvalidArgumentException('Production MySQL Unix socket cannot be overridden by local configuration');
            }
            unset($datasource['ssl_ca'], $datasource['ssl_capath'], $datasource['ssl_cert'], $datasource['ssl_key'], $datasource['ssl_cipher']);
            foreach (
                [
                'Pdo\\Mysql::ATTR_SSL_CA',
                'Pdo\\Mysql::ATTR_SSL_CAPATH',
                'Pdo\\Mysql::ATTR_SSL_CERT',
                'Pdo\\Mysql::ATTR_SSL_KEY',
                'Pdo\\Mysql::ATTR_SSL_CIPHER',
                'Pdo\\Mysql::ATTR_SSL_VERIFY_SERVER_CERT',
                ] as $option
            ) {
                if (defined($option)) {
                    unset($flags[constant($option)]);
                }
            }
            $datasource['host'] = 'localhost';
            $datasource['unix_socket'] = $socketPath;
            unset($datasource['port']);
            $datasource['flags'] = $flags;

            return $datasource;
        }

        self::assertTcpHost($datasource['host'] ?? null);
        if (isset($datasource['unix_socket']) && (!is_string($datasource['unix_socket']) || trim($datasource['unix_socket']) !== '')) {
            throw new InvalidArgumentException('Production MySQL TCP mode cannot use a Unix socket');
        }
        unset($datasource['unix_socket']);
        $datasource['ssl_ca'] = $transportOptions['ssl_ca'];
        $datasource['flags'] = array_replace($flags, $transportOptions['flags']);

        return $datasource;
    }
}
