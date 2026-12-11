<?php
declare(strict_types=1);

namespace App\Security;

use Cake\Database\Connection;
use Cake\Database\Driver\Mysql;
use InvalidArgumentException;

/** Build production MySQL TLS options without weakening certificate checks. */
final class DatabaseTlsConfiguration
{
    /**
     * Return CakePHP datasource TLS options for a verified production connection.
     *
     * @return array{ssl_ca: string, flags: array<int, bool>}|array{}
     */
    public static function forEnvironment(string $environment, string $caFile): array
    {
        if ($environment !== 'production') {
            return [];
        }

        $isAbsolutePath = DIRECTORY_SEPARATOR === '\\'
            ? str_starts_with($caFile, '\\\\') || (
                strlen($caFile) >= 3 &&
                (($caFile[0] >= 'A' && $caFile[0] <= 'Z') || ($caFile[0] >= 'a' && $caFile[0] <= 'z')) &&
                $caFile[1] === ':' &&
                ($caFile[2] === '\\' || $caFile[2] === '/')
            )
            : str_starts_with($caFile, '/');

        if (!$isAbsolutePath || !is_file($caFile) || !is_readable($caFile)) {
            throw new InvalidArgumentException('Production requires an absolute, readable DB_SSL_CA file');
        }

        $verifyOption = 'Pdo\\Mysql::ATTR_SSL_VERIFY_SERVER_CERT';
        if (!defined($verifyOption)) {
            throw new InvalidArgumentException('Production requires PDO MySQL server-certificate verification support');
        }

        return [
            'ssl_ca' => $caFile,
            'flags' => [constant($verifyOption) => true],
        ];
    }

    /** Reject MySQL hosts that select a local socket instead of TCP. */
    public static function assertTcpHost(mixed $host): void
    {
        $normalizedHost = is_string($host) ? strtolower(rtrim(trim($host), '.')) : '';
        if ($normalizedHost === '' || $normalizedHost === 'localhost') {
            throw new InvalidArgumentException('Production MySQL TLS requires a TCP DB_HOST, not a local socket host');
        }
    }

    /**
     * Reapply TLS controls after private application config has been merged.
     *
     * @param array<string, mixed> $datasource
     * @return array<string, mixed>
     */
    public static function applyToDatasource(string $environment, string $caFile, array $datasource): array
    {
        $tlsOptions = self::forEnvironment($environment, $caFile);
        if ($tlsOptions === []) {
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
        self::assertTcpHost($datasource['host'] ?? null);
        if (isset($datasource['unix_socket']) && (!is_string($datasource['unix_socket']) || trim($datasource['unix_socket']) !== '')) {
            throw new InvalidArgumentException('Production MySQL TLS cannot use a Unix socket');
        }
        $flags = $datasource['flags'] ?? [];
        if (!is_array($flags)) {
            throw new InvalidArgumentException('Production MySQL datasource flags must be an array');
        }

        $datasource['ssl_ca'] = $tlsOptions['ssl_ca'];
        $datasource['flags'] = array_replace($flags, $tlsOptions['flags']);

        return $datasource;
    }
}
