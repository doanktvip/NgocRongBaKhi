<?php

namespace App\Contracts;

interface CaptchaInterface
{
    public function enabled(): bool;

    public function getSiteKey(): string;

    public function verifyToken(?string $token): bool;
}
