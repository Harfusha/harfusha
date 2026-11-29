<?php
namespace Demo\Auth;

final class LoginLimiter
{
    public function allows(string $address): bool
    {
        return $address !== '';
    }
}
