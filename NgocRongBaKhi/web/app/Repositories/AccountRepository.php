<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

class AccountRepository
{
    /** @return array<string, mixed>|null */
    public static function findByUsername(string $username): ?array
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare(
            'SELECT id, username, password, email, create_time, ban, is_admin, active,
                    vnd, hong_ngoc, tongnap, ip_address, token, xsrf_token, server_login,
                    newpass, pin, pin_unlocked, pin_reset_token
             FROM account
             WHERE username = ?
             LIMIT 1'
        );
        $stmt->execute([$username]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    /** @return array<string, mixed>|null */
    public static function findById(int $id): ?array
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare(
            'SELECT id, username, password, email, create_time, ban, is_admin, active,
                    vnd, hong_ngoc, tongnap, ip_address, token, xsrf_token, server_login,
                    newpass, pin, pin_unlocked, pin_reset_token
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

    public static function create(string $username, string $passwordHash, string $email, string $ip): int
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare(
            'INSERT INTO account (username, password, email, ip_address)
             VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([$username, $passwordHash, $email, $ip]);

        return (int) $pdo->lastInsertId();
    }

    public static function updatePassword(int $id, string $passwordHash): void
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('UPDATE account SET password = ?, newpass = NULL WHERE id = ?');
        $stmt->execute([$passwordHash, $id]);
    }

    /** @return array<string, mixed>|null */
    public static function findByEmail(string $email): ?array
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare(
            'SELECT id, username, email, ban, newpass
             FROM account
             WHERE email = ?
             LIMIT 1'
        );
        $stmt->execute([$email]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    /** @return array<string, mixed>|null */
    public static function findResetCandidateById(int $id): ?array
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare(
            'SELECT id, username, ban, newpass
             FROM account
             WHERE id = ?
             LIMIT 1'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    public static function updateResetToken(int $id, ?string $tokenPayload): void
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('UPDATE account SET newpass = ? WHERE id = ?');
        $stmt->execute([$tokenPayload, $id]);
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

    public static function updatePin(int $id, string $pinHash): void
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('UPDATE account SET pin = ? WHERE id = ?');
        $stmt->execute([$pinHash, $id]);
    }

    public static function updatePinUnlocked(int $id, int $unlocked): void
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('UPDATE account SET pin_unlocked = ? WHERE id = ?');
        $stmt->execute([$unlocked ? 1 : 0, $id]);
    }

    public static function updatePinResetRequest(int $id, ?string $tokenPayload): void
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('UPDATE account SET pin_reset_token = ? WHERE id = ?');
        $stmt->execute([$tokenPayload, $id]);
    }

    public static function clearPinReset(int $id): void
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('UPDATE account SET pin_reset_token = NULL WHERE id = ?');
        $stmt->execute([$id]);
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

    /** @return array<int, array<string, mixed>> */
    public static function getRecentTransfers(int $accountId, int $limit = 5): array
    {
        $limit = max(1, min(20, $limit));
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare(
            'SELECT id, transaction_id, amount, hong_ngoc_nhan, bank_name, status, is_credited, created_at
             FROM bank_transfers
             WHERE account_id = ?
             ORDER BY id DESC
             LIMIT ?'
        );
        $stmt->bindValue(1, $accountId, PDO::PARAM_INT);
        $stmt->bindValue(2, $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll() ?: [];
    }

    /**
     * Kích hoạt thành viên nguyên tử (atomic) bằng số dư Web.
     * Trả về: ok | already_active | online | insufficient_balance | not_found
     */
    public static function activateMembership(int $accountId, int $cost): string
    {
        return Database::transaction(static function (PDO $pdo) use ($accountId, $cost): string {
            $stmt = $pdo->prepare(
                'SELECT id, active, vnd, server_login
                 FROM account
                 WHERE id = ?
                 LIMIT 1
                 FOR UPDATE'
            );
            $stmt->execute([$accountId]);
            $row = $stmt->fetch();

            if (!is_array($row)) {
                return 'not_found';
            }
            if ((int) $row['active'] === 1) {
                return 'already_active';
            }
            if ((int) ($row['server_login'] ?? -1) > 0) {
                return 'online';
            }
            if ((int) $row['vnd'] < $cost) {
                return 'insufficient_balance';
            }

            $upd = $pdo->prepare(
                'UPDATE account
                 SET vnd = vnd - ?, active = 1
                 WHERE id = ? AND active = 0 AND vnd >= ?'
            );
            $upd->execute([$cost, $accountId, $cost]);

            return $upd->rowCount() > 0 ? 'ok' : 'insufficient_balance';
        });
    }

    /**
     * @return array<string, mixed>|null
     */
    /** @return array<string, mixed>|null */
    public static function findAdminAuthById(int $id): ?array
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('SELECT id, ban, is_admin, pin FROM account WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    /** @return array<string, mixed>|null */
    public static function findSessionAccountById(int $id): ?array
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare(
            'SELECT id, username, email, ban, is_admin, active, vnd, hong_ngoc, tongnap, server_login
             FROM account
             WHERE id = ?
             LIMIT 1'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }
}
