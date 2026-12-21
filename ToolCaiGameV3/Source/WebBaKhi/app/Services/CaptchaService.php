<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Logger;
use App\Core\Request;

class CaptchaService
{
    private const VERIFY_URL       = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';
    private const LOGIN_THRESHOLD  = 3;   // Hiện Captcha từ lần sai thứ 3
    private const FAIL_WINDOW_SEC  = 900; // Cửa sổ đếm 15 phút

    public static function siteKey(): string
    {
        return trim((string) setting('SiteKey', ''));
    }

    public static function secretKey(): string
    {
        return trim((string) setting('SecretKey', ''));
    }

    public static function isEnabled(): bool
    {
        return self::siteKey() !== '' && self::secretKey() !== '';
    }

    public static function shouldRequireForLogin(): bool
    {
        if (!self::isEnabled()) {
            return false;
        }

        return self::getLoginFailCount() >= max(1, (int) config('auth.captcha_login_threshold', self::LOGIN_THRESHOLD));
    }

    public static function recordLoginFail(): int
    {
        $file = self::failFilePath();
        $dir  = dirname($file);
        if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
            return 0;
        }

        $fp = @fopen($file, 'c+');
        if ($fp === false) {
            return 0;
        }

        try {
            if (!flock($fp, LOCK_EX)) {
                return 0;
            }

            $now   = time();
            $raw   = stream_get_contents($fp);
            $state = is_string($raw) && $raw !== '' ? json_decode($raw, true) : null;

            $count = 0;
            if (is_array($state) && isset($state['count'], $state['expires_at']) && (int) $state['expires_at'] > $now) {
                $count = max(0, (int) $state['count']);
            }

            $count++;
            $windowSec = max(60, (int) config('auth.captcha_fail_window_sec', self::FAIL_WINDOW_SEC));
            $payload = json_encode([
                'count'      => $count,
                'expires_at' => $now + $windowSec,
            ]);

            if ($payload !== false) {
                ftruncate($fp, 0);
                rewind($fp);
                fwrite($fp, $payload);
                fflush($fp);
            }

            return $count;
        } finally {
            flock($fp, LOCK_UN);
            fclose($fp);
        }
    }

    public static function clearLoginFails(): void
    {
        $file = self::failFilePath();
        if (is_file($file)) {
            @unlink($file);
        }
    }

    public static function verify(?string $token): bool
    {
        if (!self::isEnabled()) {
            return true;
        }

        $token = is_string($token) ? trim($token) : '';
        if ($token === '') {
            return false;
        }

        $postData = http_build_query([
            'secret'   => self::secretKey(),
            'response' => $token,
            'remoteip' => Request::ip(),
        ]);

        $responseBody = self::postRequest(self::VERIFY_URL, $postData);
        if ($responseBody === null) {
            Logger::warning('Không thể kết nối tới Cloudflare Turnstile API.');
            return false;
        }

        $decoded = json_decode($responseBody, true);
        if (!is_array($decoded)) {
            return false;
        }

        if (empty($decoded['success'])) {
            Logger::warning('Turnstile verify thất bại', [
                'errors' => $decoded['error-codes'] ?? [],
                'ip'     => Request::ip(),
            ]);
            return false;
        }

        return true;
    }

    private static function getLoginFailCount(): int
    {
        $file = self::failFilePath();
        if (!is_file($file)) {
            return 0;
        }

        $raw   = @file_get_contents($file);
        $state = is_string($raw) && $raw !== '' ? json_decode($raw, true) : null;
        if (!is_array($state) || !isset($state['count'], $state['expires_at'])) {
            return 0;
        }

        if ((int) $state['expires_at'] <= time()) {
            @unlink($file);
            return 0;
        }

        return max(0, (int) $state['count']);
    }

    private static function failFilePath(): string
    {
        $dir = dirname(__DIR__, 2) . '/storage/cache/captcha_fails';
        return $dir . '/' . hash('sha256', 'login|' . Request::ip()) . '.json';
    }

    private static function postRequest(string $url, string $postData): ?string
    {
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            if ($ch !== false) {
                curl_setopt_array($ch, [
                    CURLOPT_POST           => true,
                    CURLOPT_POSTFIELDS     => $postData,
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_TIMEOUT        => 5,
                    CURLOPT_CONNECTTIMEOUT => 3,
                    CURLOPT_HTTPHEADER     => ['Content-Type: application/x-www-form-urlencoded'],
                ]);
                $result = curl_exec($ch);
                $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
                curl_close($ch);

                if (is_string($result) && $status >= 200 && $status < 300) {
                    return $result;
                }
                return null;
            }
        }

        $context = stream_context_create([
            'http' => [
                'method'  => 'POST',
                'header'  => "Content-Type: application/x-www-form-urlencoded\r\n",
                'content' => $postData,
                'timeout' => 5,
            ],
        ]);

        $result = @file_get_contents($url, false, $context);
        return is_string($result) ? $result : null;
    }
}
