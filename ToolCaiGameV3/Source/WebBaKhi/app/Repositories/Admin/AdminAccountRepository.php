<?php

declare(strict_types=1);

namespace App\Repositories\Admin;

use App\Core\Database;
use PDO;

class AdminAccountRepository
{
    /** @return array{items: array<int, array<string, mixed>>, total: int} */
    public static function paginate(int $page, int $perPage = 20, string $keyword = '', string $filter = 'all'): array
    {
        $pdo = Database::getInstance();
        $page = max(1, $page);
        $perPage = max(1, min(50, $perPage));
        $offset = ($page - 1) * $perPage;

        $where = 'WHERE 1=1';
        $params = [];

        $keyword = trim($keyword);
        if ($keyword !== '') {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $keyword);
            $where .= " AND (username LIKE ? ESCAPE '\\\\' OR email LIKE ? ESCAPE '\\\\')";
            $like = '%' . $escaped . '%';
            $params[] = [$like, PDO::PARAM_STR];
            $params[] = [$like, PDO::PARAM_STR];
        }

        if ($filter === 'banned') {
            $where .= ' AND ban = 1';
        } elseif ($filter === 'online') {
            $where .= ' AND server_login > 0';
        } elseif ($filter === 'admin') {
            $where .= ' AND is_admin = 1';
        }

        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM account {$where}");
        foreach ($params as $i => [$val, $type]) {
            $countStmt->bindValue($i + 1, $val, $type);
        }
        $countStmt->execute();
        $total = (int) $countStmt->fetchColumn();

        $sql = "SELECT id, username, email, ban, is_admin, active, vnd, hong_ngoc, tongnap, server_login, create_time
                FROM account
                {$where}
                ORDER BY id DESC
                LIMIT ? OFFSET ?";
        $stmt = $pdo->prepare($sql);
        $idx = 1;
        foreach ($params as [$val, $type]) {
            $stmt->bindValue($idx++, $val, $type);
        }
        $stmt->bindValue($idx++, $perPage, PDO::PARAM_INT);
        $stmt->bindValue($idx, $offset, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'items' => $stmt->fetchAll() ?: [],
            'total' => $total,
        ];
    }

    /** @return array<string, mixed>|null */
    public static function findById(int $id): ?array
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare(
            'SELECT id, username, email, ban, is_admin, active, vnd, hong_ngoc, tongnap,
                    server_login, ip_address, create_time, pin, pin_unlocked
             FROM account
             WHERE id = ?
             LIMIT 1'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    public static function toggleBan(int $id): bool
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare(
            'UPDATE account
             SET ban = IF(ban = 1, 0, 1),
                 token = IF(ban = 1, NULL, token),
                 xsrf_token = IF(ban = 1, NULL, xsrf_token)
             WHERE id = ? AND is_admin = 0'
        );
        $stmt->execute([$id]);
        (new \App\Core\FileCache())->forget('accounts:banned_map');

        return $stmt->rowCount() > 0;
    }

    public static function toggleActive(int $id): bool
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('UPDATE account SET active = IF(active = 1, 0, 1) WHERE id = ?');
        $stmt->execute([$id]);
        (new \App\Core\FileCache())->forget('accounts:banned_map');

        return $stmt->rowCount() > 0;
    }

    public static function adjustBalance(int $id, string $column, int $delta): string
    {
        if (!in_array($column, ['vnd', 'hong_ngoc'], true) || $delta === 0) {
            return 'invalid';
        }

        return Database::transaction(function (PDO $pdo) use ($id, $column, $delta): string {
            $stmt = $pdo->prepare('SELECT id, server_login, vnd, hong_ngoc FROM account WHERE id = ? LIMIT 1 FOR UPDATE');
            $stmt->execute([$id]);
            $row = $stmt->fetch();
            if (!$row) {
                return 'not_found';
            }
            if ($column === 'vnd' && (int) ($row['server_login'] ?? -1) > 0) {
                return 'online';
            }

            $current = (int) ($row[$column] ?? 0);
            $next = $current + $delta;
            if ($next < 0) {
                return 'insufficient';
            }

            $upd = $pdo->prepare("UPDATE account SET {$column} = ? WHERE id = ?");
            $upd->execute([$next, $id]);

            return $upd->rowCount() > 0 ? 'ok' : 'not_found';
        });
    }

    public static function resetPin(int $id): bool
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare(
            'UPDATE account
             SET pin = NULL, pin_unlocked = 0, pin_reset_token = NULL
             WHERE id = ? AND is_admin = 0 AND server_login <= 0'
        );
        $stmt->execute([$id]);
        (new \App\Core\FileCache())->forget('accounts:banned_map');

        return $stmt->rowCount() > 0;
    }
}
