<?php

declare(strict_types=1);

namespace App\Repositories\Admin;

use App\Core\Database;
use PDO;

class AdminContentRepository
{
    /** @return array{items: array<int, array<string, mixed>>, total: int} */
    public static function paginateEvents(int $page, int $perPage = 5): array
    {
        $pdo = Database::getInstance();
        $page = max(1, $page);
        $perPage = max(1, min(50, $perPage));
        $offset = ($page - 1) * $perPage;

        $total = (int) $pdo->query('SELECT COUNT(*) FROM event')->fetchColumn();
        $stmt = $pdo->prepare('SELECT id, name, title, is_active AS active FROM event ORDER BY id DESC LIMIT :limit OFFSET :offset');
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'items' => $stmt->fetchAll() ?: [],
            'total' => $total,
        ];
    }

    public static function createEvent(string $name): void
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('INSERT INTO event (name, title, is_active) VALUES (?, ?, 1)');
        $stmt->execute([$name, $name]);
        (new \App\Core\FileCache())->forget('home:events');
    }

    public static function toggleEvent(int $id): bool
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('UPDATE event SET is_active = IF(is_active = 1, 0, 1) WHERE id = ?');
        $stmt->execute([$id]);
        (new \App\Core\FileCache())->forget('home:events');

        return $stmt->rowCount() > 0;
    }

    public static function deleteEvent(int $id): bool
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('DELETE FROM event WHERE id = ?');
        $stmt->execute([$id]);
        (new \App\Core\FileCache())->forget('home:events');

        return $stmt->rowCount() > 0;
    }

    /** @return array{items: array<int, array<string, mixed>>, total: int} */
    public static function paginateNotifies(int $page, int $perPage = 5): array
    {
        $pdo = Database::getInstance();
        $page = max(1, $page);
        $perPage = max(1, min(50, $perPage));
        $offset = ($page - 1) * $perPage;

        $total = (int) $pdo->query('SELECT COUNT(*) FROM notify')->fetchColumn();
        $stmt = $pdo->prepare('SELECT id, name, text AS content FROM notify ORDER BY id DESC LIMIT :limit OFFSET :offset');
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'items' => $stmt->fetchAll() ?: [],
            'total' => $total,
        ];
    }

    public static function createNotify(string $name, string $content): void
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('INSERT INTO notify (name, text) VALUES (?, ?)');
        $stmt->execute([$name, $content]);
        (new \App\Core\FileCache())->forget('home:notifies');
    }

    public static function deleteNotify(int $id): bool
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('DELETE FROM notify WHERE id = ?');
        $stmt->execute([$id]);
        (new \App\Core\FileCache())->forget('home:notifies');

        return $stmt->rowCount() > 0;
    }

    /** @return array{items: array<int, array<string, mixed>>, total: int} */
    public static function paginatePosts(int $page, int $perPage = 15): array
    {
        $pdo = Database::getInstance();
        $page = max(1, $page);
        $perPage = max(1, min(50, $perPage));
        $offset = ($page - 1) * $perPage;

        $total = (int) $pdo->query('SELECT COUNT(*) FROM posts')->fetchColumn();
        $stmt = $pdo->prepare(
            'SELECT p.id, p.tieude, p.theloai, p.ghimbai, p.trangthai, p.likes, p.created_at, a.username
             FROM posts p
             INNER JOIN account a ON a.id = p.account_id
             ORDER BY p.id DESC
             LIMIT ? OFFSET ?'
        );
        $stmt->bindValue(1, $perPage, PDO::PARAM_INT);
        $stmt->bindValue(2, $offset, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'items' => $stmt->fetchAll() ?: [],
            'total' => $total,
        ];
    }

    public static function togglePostStatus(int $id): bool
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('UPDATE posts SET trangthai = IF(trangthai = 0, -1, 0) WHERE id = ?');
        $stmt->execute([$id]);

        return $stmt->rowCount() > 0;
    }

    public static function togglePostPin(int $id): bool
    {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare('UPDATE posts SET ghimbai = IF(ghimbai = 1, 0, 1) WHERE id = ?');
        $stmt->execute([$id]);

        return $stmt->rowCount() > 0;
    }
}
