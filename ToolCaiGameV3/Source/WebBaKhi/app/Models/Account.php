<?php

namespace App\Models;

use App\Core\Database;

class Account
{
    public static function findByUsername(string $username): ?array
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare(
            'SELECT id, username, password, email, ban, is_admin, active,
                    vnd, thoi_vang, tongnap, ip_address, token, xsrf_token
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
            'SELECT id, username, password, email, ban, is_admin, active,
                    vnd, thoi_vang, tongnap, ip_address, token, xsrf_token
             FROM account
             WHERE id = ?
             LIMIT 1'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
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
}