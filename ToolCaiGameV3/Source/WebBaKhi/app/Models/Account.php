<?php
namespace App\Models;

use App\Core\Database;

class Account {
    public static function findById(int $id): ?array {
        $sql = "SELECT * FROM `account` WHERE `id` = :id LIMIT 1";
        return Database::fetchOne($sql, ['id' => $id]);
    }

    public static function findByUsername(string $username): ?array {
        $sql = "SELECT * FROM `account` WHERE `username` = :username LIMIT 1";
        return Database::fetchOne($sql, ['username' => $username]);
    }

    public static function create(string $username, string $password, string $email = ''): int {
        return Database::insert('account', [
            'username' => $username,
            'password' => $password,
            'email'    => $email,
            'is_admin' => 0,
            'active'   => 1,
            'vnd'      => 0,
            'tongnap'  => 0,
            'thoi_vang'=> 0,
            'vang'     => 0,
        ]);
    }

    public static function updatePassword(int $id, string $newPassword): bool {
        return Database::update('account', ['password' => $newPassword], '`id` = :id', ['id' => $id]) > 0;
    }

    public static function updateVnd(int $id, int $amount): bool {
        $sql = "UPDATE `account` SET `vnd` = `vnd` + :amount WHERE `id` = :id";
        return Database::query($sql, ['amount' => $amount, 'id' => $id])->rowCount() > 0;
    }

    public static function updateThoiVang(int $id, int $amount): bool {
        $sql = "UPDATE `account` SET `thoi_vang` = `thoi_vang` + :amount WHERE `id` = :id";
        return Database::query($sql, ['amount' => $amount, 'id' => $id])->rowCount() > 0;
    }

    public static function setActive(int $id, int $active = 1): bool {
        return Database::update('account', ['active' => $active], '`id` = :id', ['id' => $id]) > 0;
    }

    public static function setRole(int $id, int $role): bool {
        return Database::update('account', ['is_admin' => $role], '`id` = :id', ['id' => $id]) > 0;
    }

    public static function setBan(int $id, int $ban): bool {
        return Database::update('account', ['ban' => $ban], '`id` = :id', ['id' => $id]) > 0;
    }

    public static function getList(int $limit = 20, int $offset = 0, string $search = '', ?int $role = null): array {
        $where = "1=1";
        $params = [];

        if (!empty($search)) {
            $where .= " AND (`username` LIKE :s OR `id` = :s_id)";
            $params['s'] = "%{$search}%";
            $params['s_id'] = is_numeric($search) ? (int)$search : 0;
        }

        if ($role !== null) {
            $where .= " AND `is_admin` = :role";
            $params['role'] = $role;
        }

        $sql = "SELECT id, username, email, ban, is_admin, active, vnd, tongnap, thoi_vang, vang, create_time, last_time_login 
                FROM `account` WHERE {$where} ORDER BY `id` DESC LIMIT {$limit} OFFSET {$offset}";
        return Database::fetchAll($sql, $params);
    }

    public static function countList(string $search = '', ?int $role = null): int {
        $where = "1=1";
        $params = [];

        if (!empty($search)) {
            $where .= " AND (`username` LIKE :s OR `id` = :s_id)";
            $params['s'] = "%{$search}%";
            $params['s_id'] = is_numeric($search) ? (int)$search : 0;
        }

        if ($role !== null) {
            $where .= " AND `is_admin` = :role";
            $params['role'] = $role;
        }

        $sql = "SELECT COUNT(*) as total FROM `account` WHERE {$where}";
        $row = Database::fetchOne($sql, $params);
        return (int)($row['total'] ?? 0);
    }

    public static function count(string $search = '', ?int $role = null): int {
        return self::countList($search, $role);
    }

    public static function updateBanStatus(int $id, int $ban): bool {
        return self::setBan($id, $ban);
    }

    public static function updateAdminRole(int $id, int $role): bool {
        return self::setRole($id, $role);
    }

    public static function addMoneyAndGoldBar(int $id, int $vnd, int $goldBar, int $tongnap = 0): bool {
        $sql = "UPDATE `account` SET `vnd` = `vnd` + :vnd, `thoi_vang` = `thoi_vang` + :goldBar, `tongnap` = `tongnap` + :tongnap WHERE `id` = :id";
        return Database::query($sql, [
            'vnd'     => $vnd,
            'goldBar' => $goldBar,
            'tongnap' => $tongnap,
            'id'      => $id,
        ])->rowCount() > 0;
    }
}
