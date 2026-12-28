<?php
declare(strict_types=1);

namespace App\Security;

use Closure;
use InvalidArgumentException;
use JsonException;
use stdClass;
use Throwable;

// phpcs:disable Generic.PHP.NoSilencedErrors.Discouraged -- Filesystem calls intentionally fail closed;
// each suppressed operation is explicitly checked and denied on failure.

/**
 * Crash-safe, bounded, fail-closed login throttle for shared hosting without Redis.
 *
 * Uses a dedicated lock file per shard (`login-<shard>.lock`) and atomic temp-file
 * replacement (`rename`) so a process crash during write never leaves a zero-byte
 * shard that resets active lockouts. Existing zero-byte or corrupt shards fail closed.
 */
final readonly class LoginLimiter
{
    private const int SHARD_COUNT = 32;
    private const int WINDOW_SECONDS = 900;
    private const int MAX_ATTEMPTS = 5;
    private const int MAX_SHARD_BYTES = 262144;
    private const int DEFAULT_MAX_IDENTITIES = 512;

    /**
     * @var \Closure():int
     */
    private Closure $clock;

    /**
     * @param (\Closure():int)|null $clock Test-only deterministic clock.
     */
    public function __construct(
        private string $directory,
        ?Closure $clock = null,
        private int $maxIdentitiesPerShard = self::DEFAULT_MAX_IDENTITIES,
        private ?string $hmacKey = null,
    ) {
        if ($maxIdentitiesPerShard < 1 || $maxIdentitiesPerShard > self::DEFAULT_MAX_IDENTITIES) {
            throw new InvalidArgumentException('Invalid per-shard identity limit');
        }
        $this->clock = $clock ?? static fn(): int => time();
    }

    /**
     * Atomically reserves one login attempt, regardless of whether credentials
     * will later be valid. Returns false on throttling or ANY storage failure.
     */
    public function consume(string $address): bool
    {
        return $this->mutate($address, false);
    }

    /**
     * Reset the counter after a successful login. Authentication must not be
     * granted when this operation fails, otherwise an attacker could bypass
     * the throttle by forcing storage failures.
     */
    public function clear(string $address): bool
    {
        return $this->mutate($address, true);
    }

    /**
     * Compute the pseudonymized identity digest stored in the shard.
     */
    private function identityDigest(string $address): string
    {
        if (is_string($this->hmacKey) && $this->hmacKey !== '') {
            return hash_hmac('sha256', $address, $this->hmacKey);
        }

        return hash('sha256', $address);
    }

    /**
     * Atomically update the bounded on-disk login throttle.
     */
    private function mutate(string $address, bool $clear): bool
    {
        if ($address === '' || strlen($address) > 128 || str_contains($address, "\0")) {
            return false;
        }
        if (!$this->ensurePrivateDirectory()) {
            return false;
        }
        $identity = $this->identityDigest($address);
        $shard = (int)hexdec(substr($identity, 0, 2)) % self::SHARD_COUNT;
        $baseDir = rtrim($this->directory, '/\\');
        $lockPath = $baseDir . '/login-' . $shard . '.lock';
        $dataPath = $baseDir . '/login-' . $shard . '.json';

        if (self::pathIsLink($lockPath) || self::pathIsLink($dataPath)) {
            return false;
        }

        $lockHandle = @fopen($lockPath, 'c+b');
        if ($lockHandle === false) {
            return false;
        }

        try {
            if (!@flock($lockHandle, LOCK_EX)) {
                return false;
            }
            if (!$this->verifyPrivateRegularFile($lockPath, $lockHandle)) {
                return false;
            }

            $now = ($this->clock)();
            $entries = $this->readShard($dataPath, $now);
            if ($entries === null) {
                return false;
            }
            if ($clear) {
                unset($entries[$identity]);
            } else {
                $attempts = $entries[$identity] ?? [];
                if (count($attempts) >= self::MAX_ATTEMPTS) {
                    return false;
                }
                if ($attempts === [] && count($entries) >= $this->maxIdentitiesPerShard) {
                    // Never evict an active identity: that would make flooding
                    // the bucket a way to reset other users' lockouts.
                    return false;
                }
                $attempts[] = $now;
                $entries[$identity] = $attempts;
            }

            return $this->writeAtomic($baseDir, $shard, $dataPath, $entries);
        } catch (Throwable) {
            return false;
        } finally {
            @flock($lockHandle, LOCK_UN);
            fclose($lockHandle);
        }
    }

    /**
     * Verify that an open descriptor refers to a private regular file at the given path.
     *
     * @param resource $handle
     */
    private function verifyPrivateRegularFile(string $path, $handle): bool
    {
        clearstatcache(true, $path);
        $pathname = @lstat($path);
        $descriptor = @fstat($handle);
        if (
            !is_array($pathname) || !is_array($descriptor) ||
            $pathname['ino'] !== $descriptor['ino'] || $pathname['dev'] !== $descriptor['dev'] ||
            ($pathname['mode'] & 0170000) !== 0100000
        ) {
            return false;
        }
        if (DIRECTORY_SEPARATOR !== '\\' && ($pathname['mode'] & 0077) !== 0) {
            if (!@chmod($path, 0600)) {
                return false;
            }
            clearstatcache(true, $path);
            $secured = @lstat($path);
            if (
                !is_array($secured) || ($secured['mode'] & 0077) !== 0 ||
                $secured['ino'] !== $descriptor['ino'] || $secured['dev'] !== $descriptor['dev']
            ) {
                return false;
            }
        }

        return true;
    }

    /**
     * Detect symlinks before opening security-sensitive state.
     */
    private static function pathIsLink(string $path): bool
    {
        clearstatcache(true, $path);

        return is_link($path);
    }

    /**
     * Check that persistent throttle storage is private and writable.
     */
    private function ensurePrivateDirectory(): bool
    {
        if (is_link($this->directory)) {
            return false;
        }
        if (!is_dir($this->directory) && !@mkdir($this->directory, 0700, true) && !is_dir($this->directory)) {
            return false;
        }
        clearstatcache(true, $this->directory);
        $info = @lstat($this->directory);
        if (!is_array($info) || ($info['mode'] & 0170000) !== 0040000) {
            return false;
        }
        if (DIRECTORY_SEPARATOR !== '\\' && ($info['mode'] & 0077) !== 0) {
            if (!@chmod($this->directory, 0700)) {
                return false;
            }
            clearstatcache(true, $this->directory);
            $secured = @lstat($this->directory);
            if (
                !is_array($secured) || ($secured['mode'] & 0077) !== 0 ||
                $secured['ino'] !== $info['ino'] || $secured['dev'] !== $info['dev']
            ) {
                return false;
            }
        }

        return is_writable($this->directory);
    }

    /**
     * Read shard JSON atomically; missing file is initial empty state, whereas
     * an existing zero-byte or corrupt file fails closed.
     *
     * @return array<string,list<int>>|null
     */
    private function readShard(string $dataPath, int $now): ?array
    {
        clearstatcache(true, $dataPath);
        if (!file_exists($dataPath)) {
            return [];
        }
        if (is_link($dataPath)) {
            return null;
        }
        $handle = @fopen($dataPath, 'rb');
        if ($handle === false) {
            return null;
        }
        try {
            if (!$this->verifyPrivateRegularFile($dataPath, $handle)) {
                return null;
            }
            $raw = @stream_get_contents($handle, self::MAX_SHARD_BYTES + 1);
        } finally {
            fclose($handle);
        }

        if (!is_string($raw) || $raw === '' || strlen($raw) > self::MAX_SHARD_BYTES) {
            return null;
        }
        try {
            $decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return null;
        }
        if (
            !is_array($decoded) || (array_is_list($decoded) && $decoded !== []) ||
            count($decoded) > $this->maxIdentitiesPerShard
        ) {
            return null;
        }
        // The shard schema contains exactly two JSON quote delimiters per
        // identity key and no string values (only arrays of integers). An
        // associative decode collapses duplicate object keys, including
        // escaped equivalents; reject the discarded members before use.
        if (substr_count($raw, '"') !== 2 * count($decoded)) {
            return null;
        }
        $clean = [];
        foreach ($decoded as $key => $timestamps) {
            if (
                !is_string($key) || preg_match('/^[a-f0-9]{64}$/D', $key) !== 1 ||
                !is_array($timestamps) || !array_is_list($timestamps) ||
                count($timestamps) > self::MAX_ATTEMPTS
            ) {
                return null;
            }
            $recent = [];
            foreach ($timestamps as $stamp) {
                if (!is_int($stamp) || $stamp < 0) {
                    return null;
                }
                // Clock rollback is a storage anomaly, not a reason to
                // discard an active lockout and silently allow more attempts.
                if ($stamp > $now) {
                    return null;
                }
                if ($stamp > $now - self::WINDOW_SECONDS) {
                    $recent[] = $stamp;
                }
            }
            if ($recent !== []) {
                $clean[$key] = $recent;
            }
        }

        return $clean;
    }

    /**
     * Write shard state to a private temp file and atomically rename into place.
     *
     * @param array<string,list<int>> $entries
     */
    private function writeAtomic(string $baseDir, int $shard, string $dataPath, array $entries): bool
    {
        $json = json_encode($entries === [] ? new stdClass() : $entries, JSON_THROW_ON_ERROR);
        if (strlen($json) > self::MAX_SHARD_BYTES) {
            return false;
        }
        $tmpPath = $baseDir . '/login-' . $shard . '.tmp.' . bin2hex(random_bytes(8));
        $tmpHandle = @fopen($tmpPath, 'xb');
        if ($tmpHandle === false) {
            return false;
        }
        $ok = false;
        try {
            $chmodOk = DIRECTORY_SEPARATOR === '\\' || @chmod($tmpPath, 0600);
            if ($chmodOk) {
                $length = strlen($json);
                $offset = 0;
                $writeFailed = false;
                while ($offset < $length) {
                    $written = @fwrite($tmpHandle, substr($json, $offset));
                    if ($written === false || $written === 0) {
                        $writeFailed = true;
                        break;
                    }
                    $offset += $written;
                }
                if (!$writeFailed && @fflush($tmpHandle)) {
                    $ok = true;
                }
            }
        } finally {
            fclose($tmpHandle);
        }

        if (!$ok || !@rename($tmpPath, $dataPath)) {
            @unlink($tmpPath);

            return false;
        }

        return true;
    }
}

// phpcs:enable Generic.PHP.NoSilencedErrors.Discouraged
