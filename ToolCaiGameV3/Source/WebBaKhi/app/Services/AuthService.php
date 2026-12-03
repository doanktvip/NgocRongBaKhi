<?php

namespace App\Services;

use App\Core\Csrf;
use App\Core\Logger;
use App\Core\Request;
use App\Core\Session;
use App\Repositories\AccountRepository;
use Throwable;

class AuthService
{
    private const REMEMBER_COOKIE = 'remember_token';
    private const REMEMBER_TTL    = 86400 * 7; // 7 ngày

    private const PBKDF2_PREFIX     = 'pbkdf2$';
    private const PBKDF2_ITERATIONS = 100000;

    /**
     * Băm mật khẩu theo chuẩn PBKDF2-HMAC-SHA256 tương thích 100% giữa PHP và Java 21.
     * Định dạng: pbkdf2$100000$<16_hex_salt>$<64_hex_hash> (95 ký tự, vừa varchar(100)).
     */
    public static function hashPassword(string $password): string
    {
        $salt = bin2hex(random_bytes(8)); // 16 ký tự hex
        $iterations = max(10000, (int) config('auth.pbkdf2_iterations', self::PBKDF2_ITERATIONS));
        $hash = bin2hex(hash_pbkdf2('sha256', $password, $salt, $iterations, 32, true));

        return self::PBKDF2_PREFIX . $iterations . '$' . $salt . '$' . $hash;
    }

    public static function isHashed(string $storedPassword): bool
    {
        return str_starts_with($storedPassword, self::PBKDF2_PREFIX)
            || str_starts_with($storedPassword, '$2y$')
            || str_starts_with($storedPassword, '$2a$')
            || str_starts_with($storedPassword, '$argon2');
    }

    public static function needsRehash(string $storedPassword): bool
    {
        if (!str_starts_with($storedPassword, self::PBKDF2_PREFIX)) {
            return true;
        }
        $parts = explode('$', $storedPassword);
        return count($parts) !== 4 || strlen($parts[3]) !== 64;
    }

    /**
     * So sánh mật khẩu hỗ trợ đồng thời PBKDF2, bcrypt/argon2 và plaintext cũ (tương thích ngược).
     */
    public static function verifyPassword(string $inputPassword, string $storedPassword): bool
    {
        if (str_starts_with($storedPassword, self::PBKDF2_PREFIX)) {
            $parts = explode('$', $storedPassword);
            if (count($parts) !== 4) {
                return false;
            }
            $iterations = (int) $parts[1];
            $salt       = $parts[2];
            $expected   = $parts[3];
            $expectedLen = strlen($expected);
            if ($iterations < 1000 || $salt === '' || !in_array($expectedLen, [32, 64], true) || !ctype_xdigit($expected)) {
                return false;
            }
            $computed = bin2hex(hash_pbkdf2('sha256', $inputPassword, $salt, $iterations, (int) ($expectedLen / 2), true));
            return hash_equals($expected, $computed);
        }

        if (str_starts_with($storedPassword, '$2y$')
            || str_starts_with($storedPassword, '$2a$')
            || str_starts_with($storedPassword, '$argon2')) {
            return password_verify($inputPassword, $storedPassword);
        }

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
            AccountRepository::updateWebTokens($accountId, null, $csrfToken, $ip);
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
            $account = AccountRepository::findById($accountId);
            $storedToken = (string) ($account['token'] ?? '');
            if (!$account || (int) $account['ban'] === 1 || !str_contains($storedToken, '|')) {
                self::clearRememberCookie();
                return;
            }

            [$expectedHash, $expiresAtStr] = explode('|', $storedToken, 2);
            if ((int) $expiresAtStr < time() || !hash_equals($expectedHash, hash('sha256', $rawToken))) {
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
                AccountRepository::clearWebTokens((int) $user['id']);
            } catch (Throwable $e) {
                Logger::warning('Không thể xóa web token khi đăng xuất: ' . $e->getMessage());
            }
        }

        self::clearRememberCookie();
        Session::remove('user');
        self::clearPinSession();
        Session::regenerate();
    }

    public static function isPinVerified(): bool
    {
        $until = (int) Session::get('pin_verified_until', 0);
        if ($until > time()) {
            return true;
        }
        Session::remove('pin_verified_until');
        return false;
    }

    public static function isAdminPinVerified(): bool
    {
        $until = (int) Session::get('admin_pin_verified_until', 0);
        if ($until > time()) {
            return true;
        }
        Session::remove('admin_pin_verified_until');
        return false;
    }

    public static function markPinVerified(): void
    {
        $ttl = max(60, (int) config('auth.pin_web_ttl_sec', 1800));
        Session::set('pin_verified_until', time() + $ttl);
    }

    public static function markAdminPinVerified(): void
    {
        $ttl = max(60, (int) config('auth.pin_admin_ttl_sec', 900));
        Session::set('admin_pin_verified_until', time() + $ttl);
    }

    public static function clearPinSession(): void
    {
        Session::remove('pin_verified_until');
        Session::remove('admin_pin_verified_until');
        Session::remove('_admin_pin_redirect');
    }

    public static function isWeakPin(string $pin): bool
    {
        if (!filter_var(config('auth.reject_weak_pin', true), FILTER_VALIDATE_BOOLEAN)) {
            return false;
        }

        // Lặp 1 số (000000), AAABBB (111222), ABABAB (121212), ABCABC (123123), AABBCC (112233), đối xứng ABCCBA (123321)
        if (preg_match('/^(\d)\1{5}$|^(\d)\2{2}(\d)\3{2}$|^(\d{2})\4{2}$|^(\d{3})\5$|^(\d)\6(\d)\7(\d)\8$|^(\d)(\d)(\d)\11\10\9$/', $pin) === 1) {
            return true;
        }

        // Mọi dãy 6 số tăng/giảm liên tiếp (012345, 234567, 987654...)
        if (str_contains('0123456789', $pin) || str_contains('9876543210', $pin)) {
            return true;
        }

        return false;
    }

    public static function isWeakPassword(string $password, ?string $username = null): bool
    {
        if (!filter_var(config('auth.reject_weak_password', true), FILTER_VALIDATE_BOOLEAN)) {
            return false;
        }

        $trimmed = trim($password);
        if ($trimmed === '') {
            return true;
        }

        $lower = mb_strtolower($trimmed, 'UTF-8');

        // Chứa tên đăng nhập (khi username >= 4 ký tự) hoặc trùng hoàn toàn
        if ($username !== null) {
            $userLower = mb_strtolower(trim($username), 'UTF-8');
            if ($userLower !== '' && ($lower === $userLower || (mb_strlen($userLower, 'UTF-8') >= 4 && str_contains($lower, $userLower)))) {
                return true;
            }
        }

        // Quá ít ký tự khác nhau (aaaaaa, ababab, 111222, 121212...)
        if (count(array_unique(preg_split('//u', $lower, -1, PREG_SPLIT_NO_EMPTY))) < 3) {
            return true;
        }

        // Toàn bộ là chuỗi số tăng/giảm liên tiếp (123456, 2345678, 98765432...)
        if (ctype_digit($lower) && (str_contains('01234567890', $lower) || str_contains('09876543210', $lower))) {
            return true;
        }

        $weakList = [
            'password', 'password1', 'password123', 'pass123', 'matkhau', 'matkhau123',
            'qwerty', 'qwerty123', 'qwertyuiop', 'asdfgh', 'zxcvbn', '1q2w3e4r', '1qaz2wsx',
            '123qwe', 'qwe123', 'abc123', '123abc', '123456a', '12345678a', '123456789a',
            'admin', 'admin123', 'admin1234', 'root123', 'iloveyou', 'anhyeuem', 'khongbiet',
            'ngocrong', 'ngocrong123', 'nrobakhi', 'bakhi123',
        ];

        return in_array($lower, $weakList, true);
    }

    public static function isReservedUsername(string $username): bool
    {
        $lower = strtolower(trim($username));
        if ($lower === '') {
            return false;
        }

        $exact = [
            'root', 'system', 'support', 'hotro', 'ngocrongbakhi', 'bakhi',
            'moderator', 'gamemaster', 'administrator',
        ];
        if (in_array($lower, $exact, true)) {
            return true;
        }

        $keywords = ['admin', 'quantri', 'bqt', 'gm'];
        foreach ($keywords as $kw) {
            if (str_contains($lower, $kw)) {
                return true;
            }
        }

        return false;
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
        $ttlDays   = max(1, (int) config('auth.remember_ttl_days', 7));
        $expiresAt = time() + (86400 * $ttlDays);
        $tokenData = hash('sha256', $rawToken) . '|' . $expiresAt;

        AccountRepository::updateWebTokens($accountId, $tokenData, $csrfToken, $ip);

        if (!headers_sent()) {
            setcookie(self::REMEMBER_COOKIE, $accountId . ':' . $rawToken, [
                'expires'  => $expiresAt,
                'path'     => '/',
                'domain'   => '',
                'secure'   => Request::isHttps(),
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