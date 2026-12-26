<?php

declare(strict_types=1);

namespace App\Middlewares;

use App\Contracts\MiddlewareInterface;
use App\Core\Logger;
use App\Core\RateLimiter;
use App\Core\Request;
use App\Core\Response;

class RateLimitMiddleware implements MiddlewareInterface
{
    public function handle(?Request $request = null): bool
    {
        if (!$this->isEnabled()) {
            return true;
        }

        $path = Request::path();
        $rateExempt = config('rate_limit.exempt_prefixes', []);
        if (is_array($rateExempt)) {
            foreach ($rateExempt as $prefix) {
                if (is_string($prefix) && $prefix !== '' && str_starts_with($path, $prefix)) {
                    return true;
                }
            }
        }
        $exemptPrefixes = config('security.exempt_prefixes', ['/api/webhook', '/api/sepay']);
        if (is_array($exemptPrefixes)) {
            foreach ($exemptPrefixes as $prefix) {
                if ($path === $prefix || str_starts_with($path, $prefix . '/')) {
                    return true;
                }
            }
        }

        $maxAttempts   = max(1, (int) config('rate_limit.global_max', 90));
        $windowSeconds = max(1, (int) config('rate_limit.global_window_sec', 60));

        return self::check($maxAttempts, $windowSeconds, 'user', 'global');
    }

    public static function limit(
        int $maxAttempts,
        int $windowSeconds = 60,
        string $by = 'ip',
        ?string $bucket = null
    ): callable {
        return static function (?Request $request = null) use ($maxAttempts, $windowSeconds, $by, $bucket): bool {
            if (!filter_var(config('rate_limit.enabled', true), FILTER_VALIDATE_BOOLEAN)) {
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
    public static function forumPost(): callable
    {
        return self::limit(
            max(1, (int) config('rate_limit.forum_post_max', 3)),
            max(1, (int) config('rate_limit.forum_post_window_sec', 600)),
            'user',
            'forum_post'
        );
    }

    public static function forumComment(): callable
    {
        return self::limit(
            max(1, (int) config('rate_limit.forum_comment_max', 5)),
            max(1, (int) config('rate_limit.forum_comment_window_sec', 60)),
            'user',
            'forum_comment'
        );
    }

    public static function forumLike(): callable
    {
        return self::limit(
            max(1, (int) config('rate_limit.forum_like_max', 20)),
            max(1, (int) config('rate_limit.forum_like_window_sec', 60)),
            'user',
            'forum_like'
        );
    }

    public static function forumUpload(): callable
    {
        return self::limit(
            max(1, (int) config('rate_limit.forum_upload_max', 15)),
            max(1, (int) config('rate_limit.forum_upload_window_sec', 600)),
            'user',
            'forum_upload'
        );
    }

    public static function forumDelete(): callable
    {
        return self::limit(
            max(1, (int) config('rate_limit.forum_delete_max', 10)),
            max(1, (int) config('rate_limit.forum_delete_window_sec', 60)),
            'user',
            'forum_delete'
        );
    }

    public static function forumReadComments(): callable
    {
        return self::limit(
            max(1, (int) config('rate_limit.forum_comments_read_max', 30)),
            max(1, (int) config('rate_limit.forum_comments_read_window_sec', 60)),
            'ip',
            'forum_comments_read'
        );
    }

    public static function forumSearch(): callable
    {
        return self::limit(
            max(1, (int) config('rate_limit.forum_search_max', 20)),
            max(1, (int) config('rate_limit.forum_search_window_sec', 60)),
            'ip',
            'forum_search'
        );
    }

    public static function pinVerify(): callable
    {
        return self::limit(
            max(1, (int) config('rate_limit.pin_verify_max', 5)),
            max(1, (int) config('rate_limit.pin_verify_window_sec', 900)),
            'user',
            'pin_verify'
        );
    }

    public static function login(): callable
    {
        return static function (?Request $request = null): bool {
            if (!filter_var(config('rate_limit.enabled', true), FILTER_VALIDATE_BOOLEAN)) {
                return true;
            }

            if (!self::check((int) config('rate_limit.login_ip_max', 15), (int) config('rate_limit.login_ip_window_sec', 60), 'ip', 'auth_login_ip')) {
                return false;
            }

            return self::check((int) config('rate_limit.login_user_max', 5), (int) config('rate_limit.login_user_window_sec', 60), 'ip_field:username', 'auth_login');
        };
    }

    public static function register(): callable
    {
        return self::limit((int) config('rate_limit.register_max', 3), (int) config('rate_limit.register_window_sec', 600), 'ip', 'auth_register');
    }

    public static function forgotPassword(): callable
    {
        return static function (?Request $request = null): bool {
            if (!filter_var(config('rate_limit.enabled', true), FILTER_VALIDATE_BOOLEAN)) {
                return true;
            }

            if (!self::check(
                (int) config('rate_limit.forgot_ip_max', 3),
                (int) config('rate_limit.forgot_ip_window_sec', 600),
                'ip',
                'auth_forgot_ip'
            )) {
                return false;
            }

            return self::check(
                (int) config('rate_limit.forgot_email_max', 1),
                (int) config('rate_limit.forgot_email_window_sec', 60),
                'ip_field:email',
                'auth_forgot_email'
            );
        };
    }

    public static function sensitive(): callable
    {
        return self::limit((int) config('rate_limit.sensitive_max', 10), (int) config('rate_limit.sensitive_window_sec', 60), 'user', null);
    }

    public static function adminWrite(): callable
    {
        return self::limit(
            max(1, (int) config('rate_limit.admin_write_max', 45)),
            max(1, (int) config('rate_limit.admin_write_window_sec', 60)),
            'user',
            'admin_write'
        );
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
        return filter_var(config('rate_limit.enabled', true), FILTER_VALIDATE_BOOLEAN);
    }
}
