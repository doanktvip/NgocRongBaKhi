<?php

namespace App\Services;

use App\Core\Csrf;
use App\Core\Logger;
use App\Core\Request;
use App\Core\Session;
use App\Models\Account;
use Throwable;

class AuthService
{
    private const REMEMBER_COOKIE = 'remember_token';
    private const REMEMBER_TTL    = 86400 * 7; // 7 ngày

    /**
     * So sánh mật khẩu hiện tại (plain text khớp Java Server).
     * Sau này nâng cấp băm mật khẩu chỉ cần sửa duy nhất hàm này.
     */
    public static function verifyPassword(string $inputPassword, string $storedPassword): bool
    {
        return hash_equals($storedPassword, $inputPassword);
    }

    /**
     * Thiết lập phiên đăng nhập + tùy chọn tự động đăng nhập (Remember Me).
     */
    public static function loginAccount(array $account, bool $remember = false): void
    {
        Session::regenerate();
        self::storeUserSession($account);

        $accountId = (int) $account['id'];
        $csrfToken = Csrf::token();
        $ip        = Request::ip();

        if ($remember) {
            self::issueRememberToken($accountId, $csrfToken, $ip);
        } else {
            self::clearRememberCookie();
            Account::updateWebTokens($accountId, null, $csrfToken, $ip);
        }
    }

    /**
     * Tự động đăng nhập từ cookie remember_token (chạy 1 lần trong public/index.php).
     */
    public static function attemptAutoLogin(): void
    {
        if (Session::has('user')) {
            return;
        }

        $cookie = $_COOKIE[self::REMEMBER_COOKIE] ?? '';
        if (!is_string($cookie) || !str_contains($cookie, ':')) {
            return;
        }

        [$idPart, $rawToken] = explode(':', $cookie, 2);
        if (!ctype_digit($idPart) || strlen($rawToken) !== 64 || !ctype_xdigit($rawToken)) {
            self::clearRememberCookie();
            return;
        }

        $accountId = (int) $idPart;

        try {
            $account = Account::findById($accountId);
            if (
                !$account
                || (int) $account['ban'] === 1
                || empty($account['token'])
                || !hash_equals((string) $account['token'], hash('sha256', $rawToken))
            ) {
                self::clearRememberCookie();
                return;
            }

            // Phục hồi session + xoay vòng token mới để chống tái sử dụng cookie cũ
            Session::regenerate();
            self::storeUserSession($account);
            self::issueRememberToken($accountId, Csrf::token(), Request::ip());
        } catch (Throwable $e) {
            Logger::warning('Auto-login lỗi: ' . $e->getMessage());
        }
    }

    /**
     * Đăng xuất: xóa token trong DB, hủy cookie và xóa session.
     */
    public static function logout(): void
    {
        $user = auth();
        if (is_array($user) && !empty($user['id'])) {
            try {
                Account::clearWebTokens((int) $user['id']);
            } catch (Throwable $e) {
                Logger::warning('Không thể xóa web token khi đăng xuất: ' . $e->getMessage());
            }
        }

        self::clearRememberCookie();
        Session::destroy();
    }

    public static function clearRememberCookie(): void
    {
        unset($_COOKIE[self::REMEMBER_COOKIE]);
        if (headers_sent()) {
            return;
        }

        setcookie(self::REMEMBER_COOKIE, '', [
            'expires'  => time() - 3600,
            'path'     => '/',
            'domain'   => '',
            'secure'   => self::isHttps(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    private static function storeUserSession(array $account): void
    {
        Session::set('user', [
            'id'        => (int) $account['id'],
            'username'  => (string) $account['username'],
            'email'     => (string) ($account['email'] ?? ''),
            'ban'       => (int) $account['ban'],
            'is_admin'  => (int) $account['is_admin'],
            'active'    => (int) $account['active'],
            'vnd'       => (int) $account['vnd'],
            'hong_ngoc' => (int) $account['hong_ngoc'],
            'tongnap'   => (int) $account['tongnap'],
        ]);
    }

    private static function issueRememberToken(int $accountId, string $csrfToken, string $ip): void
    {
        $rawToken  = bin2hex(random_bytes(32)); // 64 ký tự hex
        $tokenHash = hash('sha256', $rawToken);

        Account::updateWebTokens($accountId, $tokenHash, $csrfToken, $ip);

        if (!headers_sent()) {
            setcookie(self::REMEMBER_COOKIE, $accountId . ':' . $rawToken, [
                'expires'  => time() + self::REMEMBER_TTL,
                'path'     => '/',
                'domain'   => '',
                'secure'   => self::isHttps(),
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        }
    }

    private static function isHttps(): bool
    {
        $trustProxy = filter_var(env('TRUST_PROXY', false), FILTER_VALIDATE_BOOLEAN);
        $forwardedProto = strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''));

        return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (int) ($_SERVER['SERVER_PORT'] ?? 80) === 443
            || ($trustProxy && $forwardedProto === 'https');
    }
}