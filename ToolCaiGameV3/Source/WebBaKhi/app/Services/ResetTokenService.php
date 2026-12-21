<?php

declare(strict_types=1);

namespace App\Services;

class ResetTokenService
{
    /**
     * @return array{raw: string, payload: string, expiresAt: int}
     */
    public static function generate(int $ttlSec): array
    {
        $ttlSec = max(300, $ttlSec);
        $raw = bin2hex(random_bytes(32));
        $expiresAt = time() + $ttlSec;
        $payload = hash('sha256', $raw) . '|' . $expiresAt . '|0';

        return [
            'raw'       => $raw,
            'payload'   => $payload,
            'expiresAt' => $expiresAt,
        ];
    }

    /**
     * @return array{hash: string, expiresAt: int, confirmed: bool}|null
     */
    public static function parse(?string $stored): ?array
    {
        if ($stored === null || !str_contains($stored, '|')) {
            return null;
        }

        [$hash, $expiresAtStr, $confirmedFlag] = array_pad(explode('|', $stored, 3), 3, '0');
        if ($hash === '' || !ctype_digit($expiresAtStr)) {
            return null;
        }

        return [
            'hash'      => $hash,
            'expiresAt' => (int) $expiresAtStr,
            'confirmed' => $confirmedFlag === '1',
        ];
    }

    public static function isPending(?string $stored): bool
    {
        $parsed = self::parse($stored);
        return $parsed !== null && $parsed['expiresAt'] > time();
    }

    public static function isValidFormat(string $uid, string $token): bool
    {
        return ctype_digit($uid) && strlen($token) === 64 && ctype_xdigit($token);
    }

    /**
     * @return array{hash: string, expiresAt: int, confirmed: bool}|null
     */
    public static function verify(?string $stored, string $rawToken, bool $requireConfirmed = false): ?array
    {
        $parsed = self::parse($stored);
        if ($parsed === null || $parsed['expiresAt'] < time()) {
            return null;
        }

        if (!hash_equals($parsed['hash'], hash('sha256', $rawToken))) {
            return null;
        }

        if ($requireConfirmed && !$parsed['confirmed']) {
            return null;
        }

        return $parsed;
    }

    public static function markConfirmed(string $stored): ?string
    {
        $parsed = self::parse($stored);
        if ($parsed === null) {
            return null;
        }

        return $parsed['hash'] . '|' . $parsed['expiresAt'] . '|1';
    }
}
