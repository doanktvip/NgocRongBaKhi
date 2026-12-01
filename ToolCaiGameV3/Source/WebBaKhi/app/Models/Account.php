<?php

namespace App\Models;

use App\Core\Database;

class Account
{
    public static function findByUsername(string $username): ?array
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare(
            'SELECT id, username, password, email, create_time, ban, is_admin, active,
                    vnd, hong_ngoc, tongnap, ip_address, token, xsrf_token
             FROM account
             WHERE username = ?
             LIMIT 1'
        );
        $stmt->execute([$username]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    public static function findById(int $id): ?array
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare(
            'SELECT id, username, password, email, create_time, ban, is_admin, active,
                    vnd, hong_ngoc, tongnap, ip_address, token, xsrf_token
             FROM account
             WHERE id = ?
             LIMIT 1'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    public static function existsByUsername(string $username): bool
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('SELECT 1 FROM account WHERE username = ? LIMIT 1');
        $stmt->execute([$username]);

        return (bool) $stmt->fetchColumn();
    }

    public static function existsByEmail(string $email): bool
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('SELECT 1 FROM account WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);

        return (bool) $stmt->fetchColumn();
    }

    public static function existsByEmailExceptId(string $email, int $excludeId): bool
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('SELECT 1 FROM account WHERE email = ? AND id <> ? LIMIT 1');
        $stmt->execute([$email, $excludeId]);

        return (bool) $stmt->fetchColumn();
    }

    public static function create(string $username, string $password, string $email, string $ip): int
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare(
            'INSERT INTO account (username, password, email, ip_address)
             VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([$username, $password, $email, $ip]);

        return (int) $pdo->lastInsertId();
    }

    public static function updatePassword(int $id, string $newPassword): void
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('UPDATE account SET password = ? WHERE id = ?');
        $stmt->execute([$newPassword, $id]);
    }

    public static function updateEmail(int $id, string $newEmail): void
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('UPDATE account SET email = ? WHERE id = ?');
        $stmt->execute([$newEmail, $id]);
    }

    public static function updateWebTokens(int $id, ?string $tokenHash, ?string $xsrfToken, ?string $ip = null): void
    {
        $pdo = Database::getInstance();

        if ($ip !== null) {
            $stmt = $pdo->prepare(
                'UPDATE account
                 SET token = ?, xsrf_token = ?, ip_address = ?
                 WHERE id = ?'
            );
            $stmt->execute([$tokenHash, $xsrfToken, $ip, $id]);
            return;
        }

        $stmt = $pdo->prepare(
            'UPDATE account
             SET token = ?, xsrf_token = ?
             WHERE id = ?'
        );
        $stmt->execute([$tokenHash, $xsrfToken, $id]);
    }

    public static function clearWebTokens(int $id): void
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare(
            'UPDATE account
             SET token = NULL, xsrf_token = NULL
             WHERE id = ?'
        );
        $stmt->execute([$id]);
    }

    public static function getRecentTransfers(int $accountId, int $limit = 5): array
    {
        $limit = max(1, min(20, $limit));
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare(
            "SELECT id, transaction_id, amount, hong_ngoc_nhan, bank_name, status, is_credited, created_at
             FROM bank_transfers
             WHERE account_id = ?
             ORDER BY id DESC
             LIMIT {$limit}"
        );
        $stmt->execute([$accountId]);

        return $stmt->fetchAll() ?: [];
    }
}