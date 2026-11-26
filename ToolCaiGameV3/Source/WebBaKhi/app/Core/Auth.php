<?php
namespace App\Core;

use App\Models\Account;

/**
 * Authentication & Role-Based Access Control (RBAC)
 * Roles:
 *   0: Player (Người chơi)
 *   1: Moderator (Cộng tác viên / CTV / Mod)
 *   2: Super Admin (Quản trị viên tối cao)
 */
class Auth {
    private static ?array $user = null;

    public static function check(): bool {
        Session::start();
        return Session::has('user_id');
    }

    public static function user(): ?array {
        if (self::$user !== null) {
            return self::$user;
        }
        if (!self::check()) {
            return null;
        }
        $userId = (int) Session::get('user_id');
        self::$user = Account::findById($userId);
        return self::$user;
    }

    public static function id(): ?int {
        return Session::get('user_id');
    }

    public static function role(): int {
        $u = self::user();
        return $u ? (int)($u['is_admin'] ?? 0) : 0;
    }

    public static function isPlayer(): bool {
        return self::role() === 0;
    }

    public static function isMod(): bool {
        return self::role() >= 1; // Cả CTV (1) và Admin (2) đều có quyền Mod
    }

    public static function isAdmin(): bool {
        return self::role() === 2; // Chỉ Super Admin mới có quyền Admin tối cao
    }

    public static function login(array $account): void {
        Session::start();
        Session::set('user_id', $account['id']);
        Session::set('username', $account['username']);
        Session::set('role', (int)($account['is_admin'] ?? 0));
        self::$user = $account;
    }

    public static function logout(): void {
        Session::remove('user_id');
        Session::remove('username');
        Session::remove('role');
        self::$user = null;
    }

    /**
     * Hỗ trợ đồng thời cả mật khẩu mã hóa Bcrypt và plaintext cũ của server NRO
     */
    public static function verifyPassword(string $plain, string $stored): bool {
        if (password_verify($plain, $stored)) {
            return true;
        }
        // Tương thích ngược với mật khẩu dạng plaintext cũ
        return $plain === $stored;
    }

    public static function hashPassword(string $plain): string {
        return password_hash($plain, PASSWORD_BCRYPT);
    }
}
