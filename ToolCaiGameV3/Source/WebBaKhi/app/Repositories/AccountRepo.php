<?php

namespace App\Repositories;

use App\Config\Database;
use PDO;

class AccountRepo
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function findByUsername(string $username): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM account WHERE username = :username LIMIT 1");
        $stmt->execute(['username' => $username]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM account WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function create(string $username, string $password): bool
    {
        $stmt = $this->db->prepare("INSERT INTO account (username, password, create_time, is_admin, active, ban) VALUES (:username, :password, NOW(), 0, 1, 0)");
        return $stmt->execute([
            'username' => $username,
            'password' => $password
        ]);
    }

    public function getAll(int $limit = 50, int $offset = 0): array
    {
        $stmt = $this->db->prepare("SELECT id, username, is_admin, active, ban, vnd, create_time FROM account ORDER BY id DESC LIMIT :limit OFFSET :offset");
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function countAll(): int
    {
        $stmt = $this->db->query("SELECT COUNT(*) FROM account");
        return (int)$stmt->fetchColumn();
    }

    public function setAdmin(int $id, int $isAdmin): bool
    {
        $stmt = $this->db->prepare("UPDATE account SET is_admin = :is_admin WHERE id = :id");
        return $stmt->execute(['is_admin' => $isAdmin, 'id' => $id]);
    }

    public function setBan(int $id, int $ban): bool
    {
        $stmt = $this->db->prepare("UPDATE account SET ban = :ban WHERE id = :id");
        return $stmt->execute(['ban' => $ban, 'id' => $id]);
    }
}
