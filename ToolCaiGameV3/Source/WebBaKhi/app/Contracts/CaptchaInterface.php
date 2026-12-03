<?php

namespace App\Contracts;

interface CaptchaInterface
{
    public static function isEnabled(): bool;

    public static function siteKey(): string;

    public static function verify(?string $token): bool;
}
