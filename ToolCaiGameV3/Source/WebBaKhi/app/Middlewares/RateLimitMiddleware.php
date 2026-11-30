<?php

namespace App\Middlewares;

use App\Core\Logger;
use App\Core\RateLimiter;
use App\Core\Request;
use App\Core\Response;

/**
 * Middleware giới hạn tần suất request (Rate Limiting) tương thích với Router của WebBaKhi.
 *
 * Cách dùng:
 * - Global (mặc định trong Router::$globalMiddlewares): RateLimitMiddleware::class
 * - Theo từng route:
 *     Router::post('/login', [AuthController::class, 'login'], [RateLimitMiddleware::login()]);
 *     Router::post('/register', [AuthController::class, 'register'], [RateLimitMiddleware::register()]);
 *     Router::post('/account/exchange', [...], [AuthMiddleware::class, RateLimitMiddleware::sensitive()]);
 *     Router::post('/custom', [...], [RateLimitMiddleware::limit(20, 60, 'user', 'custom')]);
 */
class RateLimitMiddleware
{
    private const GLOBAL_EXEMPT_PREFIXES = [
        '/api/webhook',
        '/api/sepay',
    ];

    /**
     * Xử lý mặc định khi gắn làm Global Middleware trong Router.
     */
    public function handle(?Request $request = null): bool
    {
        if (!$this->isEnabled()) {
            return true;
        }

        $path = Request::path();
        foreach (self::GLOBAL_EXEMPT_PREFIXES as $prefix) {
            if ($path === $prefix || str_starts_with($path, $prefix . '/')) {
                return true;
            }
        }

        $maxAttempts   = max(1, (int) env('RATE_LIMIT_GLOBAL_MAX', 90));
        $windowSeconds = max(1, (int) env('RATE_LIMIT_GLOBAL_WINDOW', 60));

        return self::check($maxAttempts, $windowSeconds, 'user', 'global');
    }

    /**
     * Tạo middleware giới hạn riêng cho từng route hoặc Router::group().
     *
     * @param int         $maxAttempts   Số request tối đa trong cửa sổ thời gian
     * @param int         $windowSeconds Độ dài cửa sổ (giây)
     * @param string      $by            Chiến lược định danh: 'ip' | 'user' | 'ip_field:<tên_field>'
     * @param string|null $bucket        Tên nhóm bộ đếm (mặc định tự tách theo METHOD:PATH)
     */
    public static function limit(
        int $maxAttempts,
        int $windowSeconds = 60,
        string $by = 'ip',
        ?string $bucket = null
    ): callable {
        return static function (?Request $request = null) use ($maxAttempts, $windowSeconds, $by, $bucket): bool {
            if (!filter_var(env('RATE_LIMIT_ENABLED', true), FILTER_VALIDATE_BOOLEAN)) {
                return true;
            }

            return self::check($maxAttempts, $windowSeconds, $by, $bucket);
        };
    }

    /**
     * Preset cho đăng nhập: 5 lần / 60 giây theo cặp IP + username.
     */
    public static function login(): callable
    {
        return self::limit(5, 60, 'ip_field:username', 'auth_login');
    }

    /**
     * Preset cho đăng ký / quên mật khẩu: 3 lần / 10 phút theo IP.
     */
    public static function register(): callable
    {
        return self::limit(3, 600, 'ip', 'auth_register');
    }

    /**
     * Preset cho thao tác nhạy cảm (đổi mật khẩu, quy đổi, kích hoạt, đăng bài/bình luận): 10 lần / 60 giây.
     */
    public static function sensitive(): callable
    {
        return self::limit(10, 60, 'user', null);
    }

    /**
     * Xóa bộ đếm đăng nhập khi người dùng xác thực thành công.
     */
    public static function clearLoginLimit(string $username): void
    {
        $normalized = strtolower(trim($username));
        $key = 'auth_login|ip:' . Request::ip() . '|username:' . $normalized;
        (new RateLimiter())->clear($key);
    }

    private static function check(
        int $maxAttempts,
        int $windowSeconds,
        string $by,
        ?string $bucket
    ): bool {
        $bucketName = $bucket ?? (Request::method() . ':' . Request::path());
        $identifier = self::resolveIdentifier($by);
        $key        = $bucketName . '|' . $identifier;

        $limiter = new RateLimiter();
        $result  = $limiter->attempt($key, $maxAttempts, $windowSeconds);

        if (!headers_sent()) {
            header('X-RateLimit-Limit: ' . $result['limit']);
            header('X-RateLimit-Remaining: ' . $result['remaining']);
            header('X-RateLimit-Reset: ' . $result['reset_at']);
        }

        if (!$result['allowed']) {
            $retryAfter = $result['retry_after'];

            if (!headers_sent()) {
                header('Retry-After: ' . $retryAfter);
            }

            Logger::warning("Rate limit exceeded [{$bucketName}] ({$identifier}) - Retry after {$retryAfter}s");

            Response::abort(
                429,
                "Bạn thao tác quá nhanh. Vui lòng thử lại sau {$retryAfter} giây."
            );
            return false;
        }

        return true;
    }

    private static function resolveIdentifier(string $by): string
    {
        $ip = Request::ip();

        if ($by === 'user') {
            $user = auth();
            if (is_array($user) && isset($user['id'])) {
                return 'user:' . (int) $user['id'];
            }
            return 'ip:' . $ip;
        }

        if (str_starts_with($by, 'ip_field:')) {
            $field = substr($by, strlen('ip_field:'));
            $value = Request::post($field) ?? Request::json($field) ?? '';
            $normalized = is_string($value) ? strtolower(trim($value)) : '';
            return 'ip:' . $ip . '|' . $field . ':' . $normalized;
        }

        return 'ip:' . $ip;
    }

    private function isEnabled(): bool
    {
        return filter_var(env('RATE_LIMIT_ENABLED', true), FILTER_VALIDATE_BOOLEAN);
    }
}
