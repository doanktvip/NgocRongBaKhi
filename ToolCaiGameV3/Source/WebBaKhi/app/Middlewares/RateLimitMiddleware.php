<?php

namespace App\Middlewares;

use App\Core\Logger;
use App\Core\RateLimiter;
use App\Core\Request;
use App\Core\Response;

class RateLimitMiddleware
{
    private const GLOBAL_EXEMPT_PREFIXES = [
        '/api/webhook',
        '/api/sepay',
    ];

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
     * Preset đăng nhập:
     * - Tối đa 5 lần / 60s theo cặp IP + username
     * - Tối đa 15 lần / 60s theo riêng IP (chống thử nhiều tài khoản từ 1 IP)
     */
    public static function login(): callable
    {
        return static function (?Request $request = null): bool {
            if (!filter_var(env('RATE_LIMIT_ENABLED', true), FILTER_VALIDATE_BOOLEAN)) {
                return true;
            }

            if (!self::check(15, 60, 'ip', 'auth_login_ip')) {
                return false;
            }

            return self::check(5, 60, 'ip_field:username', 'auth_login');
        };
    }

    public static function register(): callable
    {
        return self::limit(3, 600, 'ip', 'auth_register');
    }

    public static function sensitive(): callable
    {
        return self::limit(10, 60, 'user', null);
    }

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