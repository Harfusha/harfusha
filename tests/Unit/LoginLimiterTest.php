<?php
declare(strict_types=1);

namespace App\Test\Unit;

use App\Security\LoginLimiter;
use App\Test\Support\MutableClock;
use Cake\TestSuite\TestCase;
use RuntimeException;

final class LoginLimiterTest extends TestCase
{
    /**
     * @var list<string>
     */
    private array $directories = [];

    protected function tearDown(): void
    {
        foreach ($this->directories as $directory) {
            $files = glob($directory . '/*');
            if ($files === false) {
                throw new RuntimeException('Could not enumerate test limiter files');
            }
            foreach ($files as $file) {
                unlink($file);
            }
            if (is_dir($directory)) {
                rmdir($directory);
            }
        }
        parent::tearDown();
    }

    private function directory(): string
    {
        $dir = sys_get_temp_dir() . '/harfusha-rate-' . bin2hex(random_bytes(8));
        $this->directories[] = $dir;

        return $dir;
    }

    private function requirePosixModeBits(): void
    {
        if (PHP_OS_FAMILY === 'Windows') {
            self::markTestSkipped('PHP on Windows cannot enforce POSIX private modes; Linux CI covers these checks.');
        }
    }

    public function testThrottleStorageIsPrivateEvenWithPermissiveUmask(): void
    {
        $this->requirePosixModeBits();
        $dir = $this->directory();
        self::assertTrue(mkdir($dir, 0755));
        self::assertTrue(chmod($dir, 0755));
        $oldUmask = umask(0022);
        try {
            self::assertTrue((new LoginLimiter($dir))->consume('203.0.113.210'));
        } finally {
            umask($oldUmask);
        }
        clearstatcache(true, $dir);
        self::assertSame(0700, fileperms($dir) & 0777);
        $files = glob($dir . '/login-*.json');
        self::assertIsArray($files);
        self::assertCount(1, $files);
        clearstatcache(true, $files[0]);
        self::assertSame(0600, fileperms($files[0]) & 0777);
    }

    public function testLegacyReadableShardIsTightenedBeforeUse(): void
    {
        $this->requirePosixModeBits();
        $dir = $this->directory();
        $limiter = new LoginLimiter($dir);
        self::assertTrue($limiter->consume('203.0.113.211'));
        $files = glob($dir . '/login-*.json');
        self::assertIsArray($files);
        self::assertCount(1, $files);
        self::assertTrue(chmod($files[0], 0644));
        self::assertTrue($limiter->consume('203.0.113.211'));
        clearstatcache(true, $files[0]);
        self::assertSame(0600, fileperms($files[0]) & 0777);
    }

    public function testFiveAttemptsAreAtomicAndDifferentAddressesAreIsolated(): void
    {
        $this->requirePosixModeBits();
        $dir = $this->directory();
        $limiter = new LoginLimiter($dir);
        for ($i = 0; $i < 5; $i++) {
            self::assertTrue($limiter->consume('203.0.113.15'));
        }
        self::assertFalse($limiter->consume('203.0.113.15'));
        self::assertTrue($limiter->consume('203.0.113.16'));
        self::assertTrue($limiter->clear('203.0.113.15'));
        self::assertTrue($limiter->consume('203.0.113.15'));
    }

    public function testWindowExpiresExactlyAfterFifteenMinutes(): void
    {
        $this->requirePosixModeBits();
        $dir = $this->directory();
        $clockState = new MutableClock(1700000000);
        $clock = static fn(): int => $clockState->now();
        $limiter = new LoginLimiter($dir, $clock);
        for ($i = 0; $i < 5; $i++) {
            self::assertTrue($limiter->consume('198.51.100.18'));
        }
        $clockState->advance(899);
        self::assertFalse($limiter->consume('198.51.100.18'));
        $clockState->advance(1);
        self::assertTrue($limiter->consume('198.51.100.18'));
    }

    public function testShardCapacityFailsClosedWithoutEvictingAnotherAddress(): void
    {
        $this->requirePosixModeBits();
        $dir = $this->directory();
        /** @var array<int, list<string>> $buckets */
        $buckets = [];
        /** @var list<string> $sameShard */
        $sameShard = [];
        $foundThree = false;
        for ($i = 0; $i < 300 && !$foundThree; $i++) {
            $address = '198.51.100.' . $i;
            $bucket = (int)hexdec(substr(hash('sha256', $address), 0, 2)) % 32;
            $buckets[$bucket] ??= [];
            $buckets[$bucket][] = $address;
            if (count($buckets[$bucket]) === 3) {
                $sameShard = $buckets[$bucket];
                $foundThree = true;
            }
        }
        self::assertCount(3, $sameShard);
        $limiter = new LoginLimiter($dir, null, 2);
        self::assertTrue($limiter->consume($sameShard[0]));
        self::assertTrue($limiter->consume($sameShard[1]));
        self::assertFalse($limiter->consume($sameShard[2]));
        for ($i = 0; $i < 4; $i++) {
            self::assertTrue($limiter->consume($sameShard[0]));
        }
        self::assertFalse($limiter->consume($sameShard[0]));
    }

    public function testCorruptFileAndNonDirectoryAlwaysDeny(): void
    {
        $this->requirePosixModeBits();
        $dir = $this->directory();
        $address = '192.0.2.5';
        $limiter = new LoginLimiter($dir);
        self::assertTrue($limiter->consume($address));
        $files = glob($dir . '/*.json');
        self::assertIsArray($files);
        self::assertCount(1, $files);
        file_put_contents($files[0], '{invalid');
        self::assertFalse($limiter->consume($address));
        self::assertFalse($limiter->clear($address));
        self::assertSame('{invalid', file_get_contents($files[0]));
        self::assertFalse($limiter->consume(''));
        self::assertFalse($limiter->consume(str_repeat('x', 129)));

        $path = $this->directory();
        file_put_contents($path, 'not a directory');
        self::assertFalse((new LoginLimiter($path))->consume($address));
        unlink($path);
    }

    public function testEmptyShardFailsClosed(): void
    {
        $dir = $this->directory();
        $address = '192.0.2.6';
        $limiter = new LoginLimiter($dir);
        self::assertTrue($limiter->consume($address));
        $files = glob($dir . '/*.json');
        self::assertIsArray($files);
        self::assertCount(1, $files);
        file_put_contents($files[0], '');

        self::assertFalse($limiter->consume($address));
        self::assertFalse($limiter->clear($address));
        self::assertSame('', file_get_contents($files[0]));
    }


    public function testDuplicateShardIdentitiesFailClosedWithoutReset(): void
    {
        $dir = $this->directory();
        $address = '192.0.2.43';
        $now = 1700000000;
        $limiter = new LoginLimiter($dir, static fn(): int => $now);
        self::assertTrue($limiter->consume($address));
        $files = glob($dir . '/*.json');
        self::assertIsArray($files);
        self::assertCount(1, $files);
        $digest = hash('sha256', $address);
        $escaped = '\\u' . sprintf('%04x', ord($digest[0])) . substr($digest, 1);
        $attempts = json_encode(array_fill(0, 5, $now), JSON_THROW_ON_ERROR);
        foreach ([
            '{"' . $digest . '":' . $attempts . ',"' . $digest . '":[]}',
            '{"' . $escaped . '":' . $attempts . ',"' . $digest . '":[]}',
            '{"' . $digest . '":' . $attempts . ',"' . $escaped . '":[]}',
            '{"' . $escaped . '":' . $attempts . ',"' . $escaped . '":[]}',
        ] as $malformed) {
            self::assertNotFalse(file_put_contents($files[0], $malformed));
            self::assertFalse($limiter->consume($address));
            self::assertFalse($limiter->clear($address));
            self::assertSame($malformed, file_get_contents($files[0]));
        }
    }

    public function testValidPrettyAndEscapedKeyShardsStillUseExistingCounters(): void
    {
        $dir = $this->directory();
        $address = '192.0.2.44';
        $now = 1700000000;
        $limiter = new LoginLimiter($dir, static fn(): int => $now);
        self::assertTrue($limiter->consume($address));
        $files = glob($dir . '/*.json');
        self::assertIsArray($files);
        self::assertCount(1, $files);
        $digest = hash('sha256', $address);
        $escaped = '\\u' . sprintf('%04x', ord($digest[0])) . substr($digest, 1);
        self::assertNotFalse(file_put_contents($files[0], "{\n \"" . $escaped . "\" : [" . $now . "]\n}"));
        for ($count = 1; $count < 5; $count++) {
            self::assertTrue($limiter->consume($address));
        }
        self::assertFalse($limiter->consume($address));
        self::assertTrue($limiter->clear($address));
        // Preserve the existing empty-list representation from older storage.
        self::assertNotFalse(file_put_contents($files[0], '[]'));
        self::assertTrue($limiter->consume($address));
    }

    public function testOrphanedPartialTemporaryFileDoesNotResetLockout(): void
    {
        $dir = $this->directory();
        $address = '192.0.2.7';
        $limiter = new LoginLimiter($dir);
        for ($i = 0; $i < 5; $i++) {
            self::assertTrue($limiter->consume($address));
        }
        $files = glob($dir . '/*.json');
        self::assertIsArray($files);
        self::assertCount(1, $files);
        $activeShard = file_get_contents($files[0]);
        self::assertIsString($activeShard);
        self::assertFalse($limiter->consume($address));

        $temporaryFile = dirname($files[0]) . '/' . basename($files[0], '.json') . '.tmp.' . str_repeat('a', 16);
        self::assertNotFalse(file_put_contents($temporaryFile, '{"partial":'));

        self::assertFalse($limiter->consume($address));
        self::assertSame($activeShard, file_get_contents($files[0]));
    }

    public function testConfiguredHmacKeyPseudonymizesStoredIdentity(): void
    {
        $dir = $this->directory();
        $address = '192.0.2.8';
        $key = 'test-only-hmac-key';
        $limiter = new LoginLimiter($dir, null, 512, $key);

        self::assertTrue($limiter->consume($address));
        $files = glob($dir . '/*.json');
        self::assertIsArray($files);
        self::assertCount(1, $files);
        $shard = file_get_contents($files[0]);
        self::assertIsString($shard);
        self::assertStringContainsString(hash_hmac('sha256', $address, $key), $shard);
        self::assertStringNotContainsString($address, $shard);
        self::assertTrue($limiter->consume($address));
    }

    public function testOversizedFileAndSymlinkAreRejectedWithoutFollowingTarget(): void
    {
        $this->requirePosixModeBits();
        $dir = $this->directory();
        $address = '192.0.2.99';
        $limiter = new LoginLimiter($dir);
        self::assertTrue($limiter->consume($address));
        $files = glob($dir . '/*.json');
        self::assertIsArray($files);
        self::assertCount(1, $files);
        $shardFile = $files[0];
        file_put_contents($shardFile, str_repeat('x', 262145));
        self::assertFalse($limiter->consume($address));

        unlink($shardFile);
        $target = $dir . '/unrelated.json';
        file_put_contents($target, '{}');
        self::assertTrue(symlink($target, $shardFile));
        self::assertFalse($limiter->consume($address));
        self::assertSame('{}', file_get_contents($target));
    }

    public function testClockRollbackDoesNotSilentlyResetCounters(): void
    {
        $this->requirePosixModeBits();
        $clockState = new MutableClock(1700000000);
        $clock = static fn(): int => $clockState->now();
        $limiter = new LoginLimiter($this->directory(), $clock);
        self::assertTrue($limiter->consume('192.0.2.40'));
        $clockState->advance(-1);
        self::assertFalse($limiter->consume('192.0.2.40'));
        self::assertFalse($limiter->clear('192.0.2.40'));
    }

    public function testNumberOfFilesIsBoundedByShardCount(): void
    {
        $this->requirePosixModeBits();
        $dir = $this->directory();
        $limiter = new LoginLimiter($dir);
        for ($i = 0; $i < 400; $i++) {
            self::assertTrue($limiter->consume('test-address-' . $i));
        }
        $files = glob($dir . '/login-*.json');
        self::assertIsArray($files);
        self::assertLessThanOrEqual(32, count($files));
    }
}
