<?php

namespace App\Repositories;

use App\Core\Database;
use App\Core\Paginator;
use PDO;

class AccountRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM account WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $id]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function findByUsername(string $username): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM account WHERE username = :username LIMIT 1");
        $stmt->execute(['username' => $username]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function findByEmail(string $email): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM account WHERE email = :email LIMIT 1");
        $stmt->execute(['email' => $email]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function create(string $username, string $password, ?string $email = null, ?string $ip = null): int
    {
        $stmt = $this->db->prepare("INSERT INTO account (username, password, email, ban, is_admin, ip_address, active, thoi_vang, vnd, tongnap, create_time) VALUES (:username, :password, :email, 0, 0, :ip, 0, 0, 0, 0, NOW())");
        $stmt->execute([
            'username' => $username,
            'password' => $password,
            'email' => $email,
            'ip' => $ip
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function updatePassword(int $id, string $newPassword): bool
    {
        $stmt = $this->db->prepare("UPDATE account SET password = :password, newpass = NULL WHERE id = :id");
        return $stmt->execute(['password' => $newPassword, 'id' => $id]);
    }

    public function setResetToken(int $id, string $token): bool
    {
        $stmt = $this->db->prepare("UPDATE account SET token = :token WHERE id = :id");
        return $stmt->execute(['token' => $token, 'id' => $id]);
    }

    public function findByResetToken(string $token): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM account WHERE token = :token AND token IS NOT NULL AND token != '' LIMIT 1");
        $stmt->execute(['token' => $token]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function setBan(int $id, int $ban): bool
    {
        $stmt = $this->db->prepare("UPDATE account SET ban = :ban WHERE id = :id");
        return $stmt->execute(['ban' => $ban, 'id' => $id]);
    }

    public function setBanStatus(int $id, int $status): bool
    {
        return $this->setBan($id, $status);
    }

    public function setAdmin(int $id, int $isAdmin): bool
    {
        $stmt = $this->db->prepare("UPDATE account SET is_admin = :is_admin WHERE id = :id");
        return $stmt->execute(['is_admin' => $isAdmin, 'id' => $id]);
    }

    public function setActive(int $id, int $active): bool
    {
        $stmt = $this->db->prepare("UPDATE account SET active = :active WHERE id = :id");
        return $stmt->execute(['active' => $active, 'id' => $id]);
    }

    public function adjustVnd(int $id, int $amount): bool
    {
        $stmt = $this->db->prepare("UPDATE account SET vnd = GREATEST(0, vnd + :amount) WHERE id = :id");
        return $stmt->execute(['amount' => $amount, 'id' => $id]);
    }

    public function adjustThoiVang(int $id, int $amount): bool
    {
        $stmt = $this->db->prepare("UPDATE account SET thoi_vang = GREATEST(0, thoi_vang + :amount) WHERE id = :id");
        return $stmt->execute(['amount' => $amount, 'id' => $id]);
    }

    public function adjustBalance(int $id, int $vnd, int $thoiVang): bool
    {
        $okVnd = ($vnd !== 0) ? $this->adjustVnd($id, $vnd) : true;
        $okTv  = ($thoiVang !== 0) ? $this->adjustThoiVang($id, $thoiVang) : true;
        return $okVnd && $okTv;
    }

    public function resetServerLogin(int $id): bool
    {
        $stmt = $this->db->prepare("UPDATE account SET server_login = -1 WHERE id = :id");
        return $stmt->execute(['id' => $id]);
    }

    public function countAll(?string $keyword = null): int
    {
        if ($keyword !== null && $keyword !== '') {
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM account WHERE username LIKE :kw OR id = :kw_id OR ip_address LIKE :kw_ip");
            $stmt->execute([
                'kw' => "%{$keyword}%",
                'kw_id' => is_numeric($keyword) ? (int)$keyword : -1,
                'kw_ip' => "%{$keyword}%"
            ]);
            return (int)$stmt->fetchColumn();
        }
        return (int)$this->db->query("SELECT COUNT(*) FROM account")->fetchColumn();
    }

    public function countBanned(): int
    {
        return (int)$this->db->query("SELECT COUNT(*) FROM account WHERE ban = 1")->fetchColumn();
    }

    public function countActiveUsers(): int
    {
        return (int)$this->db->query("SELECT COUNT(*) FROM account WHERE active = 1")->fetchColumn();
    }

    public function getList(int $limit, int $offset, ?string $keyword = null): array
    {
        if ($keyword !== null && $keyword !== '') {
            $stmt = $this->db->prepare("SELECT id, username, email, ban, is_admin, active, vnd, tongnap, thoi_vang, ip_address, create_time, last_time_login FROM account WHERE username LIKE :kw OR id = :kw_id OR ip_address LIKE :kw_ip ORDER BY id DESC LIMIT :limit OFFSET :offset");
            $stmt->bindValue(':kw', "%{$keyword}%");
            $stmt->bindValue(':kw_id', is_numeric($keyword) ? (int)$keyword : -1, PDO::PARAM_INT);
            $stmt->bindValue(':kw_ip', "%{$keyword}%");
        } else {
            $stmt = $this->db->prepare("SELECT id, username, email, ban, is_admin, active, vnd, tongnap, thoi_vang, ip_address, create_time, last_time_login FROM account ORDER BY id DESC LIMIT :limit OFFSET :offset");
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getPaginatedAccounts(?string $search = '', int $page = 1, int $perPage = 20): Paginator
    {
        $total = $this->countAll($search);
        $offset = ($page - 1) * $perPage;
        $items = $this->getList($perPage, $offset, $search);
        return new Paginator($items, $total, $page, $perPage);
    }

    public function getSuspectCloneIps(int $min = 3): array
    {
        $stmt = $this->db->prepare("
            SELECT ip_address, COUNT(*) as account_count 
            FROM account 
            WHERE ip_address IS NOT NULL AND ip_address != '' AND ip_address != '127.0.0.1' 
            GROUP BY ip_address 
            HAVING account_count >= :min 
            ORDER BY account_count DESC 
            LIMIT 50
        ");
        $stmt->bindValue(':min', $min, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function banAccountsByIp(string $ip): int
    {
        $stmt = $this->db->prepare("UPDATE account SET ban = 1 WHERE ip_address = :ip");
        $stmt->execute(['ip' => $ip]);
        return $stmt->rowCount();
    }

    public function isIpBanned(string $ip): bool
    {
        try {
            $stmt = $this->db->prepare("SELECT id FROM banned_ips WHERE ip_address = :ip LIMIT 1");
            $stmt->execute(['ip' => $ip]);
            return (bool)$stmt->fetch();
        } catch (\Throwable $e) {
            return false;
        }
    }

    public function banIp(string $ip, string $reason = 'Clone spam', int $bannedBy = 0): bool
    {
        try {
            $stmt = $this->db->prepare("INSERT INTO banned_ips (ip_address, reason, banned_by, created_at) VALUES (:ip, :reason, :by) ON DUPLICATE KEY UPDATE reason = :reason_up");
            return $stmt->execute([
                'ip' => $ip,
                'reason' => $reason,
                'by' => $bannedBy,
                'reason_up' => $reason
            ]);
        } catch (\Throwable $e) {
            return false;
        }
    }

    public function banAllByIp(string $ip): int
    {
        $this->banIp($ip, 'Mass clone ban by admin');
        return $this->banAccountsByIp($ip);
    }

    public function getReferralsByAccountId(int $accountId): array
    {
        try {
            $sql = "SELECT a.username, a.active, a.created_at 
                    FROM referrals r 
                    JOIN account a ON r.referee_id = a.id 
                    WHERE r.referrer_id = :id 
                    ORDER BY r.id DESC";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':id' => $accountId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (\Throwable $e) {
            return [];
        }
    }
}
