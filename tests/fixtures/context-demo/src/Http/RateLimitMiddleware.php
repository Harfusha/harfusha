<?php
namespace Demo\Http;

use Demo\Auth\LoginLimiter;

final class RateLimitMiddleware
{
    public function __construct(private LoginLimiter $limiter) {}
    public function allows(string $address): bool { return $this->limiter->allows($address); }
}
