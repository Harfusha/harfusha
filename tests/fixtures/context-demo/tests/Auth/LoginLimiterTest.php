<?php
declare(strict_types=1);

namespace Demo\Tests\Auth;

use Demo\Auth\LoginLimiter;
use PHPUnit\Framework\TestCase;

final class LoginLimiterTest extends TestCase
{
    public function testAllowsNonEmptyAddress(): void
    {
        self::assertTrue((new LoginLimiter())->allows('127.0.0.1'));
    }
}
