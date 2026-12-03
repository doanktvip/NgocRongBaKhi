<?php

namespace App\Models;

use App\Repositories\AccountRepository;

class Account
{
    public static function findByUsername(string $username): ?array
    {
        return AccountRepository::findByUsername($username);
    }

    public static function findById(int $id): ?array
    {
        return AccountRepository::findById($id);
    }

    public static function existsByUsername(string $username): bool
    {
        return AccountRepository::existsByUsername($username);
    }

    public static function existsByEmail(string $email): bool
    {
        return AccountRepository::existsByEmail($email);
    }

    public static function existsByEmailExceptId(string $email, int $excludeId): bool
    {
        return AccountRepository::existsByEmailExceptId($email, $excludeId);
    }

    public static function create(string $username, string $password, string $email, string $ip): int
    {
        return AccountRepository::create($username, $password, $email, $ip);
    }

    public static function updatePassword(int $id, string $newPassword): void
    {
        AccountRepository::updatePassword($id, $newPassword);
    }

    public static function findByEmail(string $email): ?array
    {
        return AccountRepository::findByEmail($email);
    }

    public static function findResetCandidateById(int $id): ?array
    {
        return AccountRepository::findResetCandidateById($id);
    }

    public static function updateResetToken(int $id, ?string $tokenPayload): void
    {
        AccountRepository::updateResetToken($id, $tokenPayload);
    }

    public static function updateEmail(int $id, string $newEmail): void
    {
        AccountRepository::updateEmail($id, $newEmail);
    }

    public static function updateWebTokens(int $id, ?string $tokenHash, ?string $xsrfToken, ?string $ip = null): void
    {
        AccountRepository::updateWebTokens($id, $tokenHash, $xsrfToken, $ip);
    }

    public static function updatePin(int $id, string $pinHash): void
    {
        AccountRepository::updatePin($id, $pinHash);
    }

    public static function updatePinUnlocked(int $id, int $unlocked): void
    {
        AccountRepository::updatePinUnlocked($id, $unlocked);
    }

    public static function updatePinResetRequest(int $id, string $tokenHash, int $resetAt): void
    {
        AccountRepository::updatePinResetRequest($id, $tokenHash, $resetAt);
    }

    public static function clearPinReset(int $id): void
    {
        AccountRepository::clearPinReset($id);
    }

    public static function clearPinResetAndPin(int $id): void
    {
        AccountRepository::clearPinResetAndPin($id);
    }

    public static function clearWebTokens(int $id): void
    {
        AccountRepository::clearWebTokens($id);
    }

    public static function getRecentTransfers(int $accountId, int $limit = 5): array
    {
        return AccountRepository::getRecentTransfers($accountId, $limit);
    }

    public static function activateMembership(int $accountId, int $cost): string
    {
        return AccountRepository::activateMembership($accountId, $cost);
    }
}
