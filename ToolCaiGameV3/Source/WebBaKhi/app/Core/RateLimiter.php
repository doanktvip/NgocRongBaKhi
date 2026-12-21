<?php

declare(strict_types=1);

namespace App\Core;

use Throwable;

/**
 * Sliding Window Counter Rate Limiter
 * - Ưu tiên Redis nếu cấu hình REDIS_HOST và có extension ext-redis (scale ngang được).
 * - Tự động fallback sang file sharded 2 cấp + flock (không chạy glob() quét toàn thư mục).
 */
class RateLimiter
{
    private string $storageDir;
    private static mixed $redisClient = false; // false = chưa khởi tạo, null = không khả dụng

    public function __construct(?string $storageDir = null)
    {
        $this->storageDir = rtrim($storageDir ?? (dirname(__DIR__, 2) . '/storage/cache/rate_limits'), '/\\');
    }

    /**
     * Kiểm tra và ghi nhận 1 lượt truy cập theo thuật toán Sliding Window Counter.
     *
     * @return array{
     *     allowed: bool,
     *     limit: int,
     *     remaining: int,
     *     retry_after: int,
     *     reset_at: int
     * }
     */
    public function attempt(string $key, int $maxAttempts, int $windowSeconds): array
    {
        $maxAttempts   = max(1, $maxAttempts);
        $windowSeconds = max(1, $windowSeconds);
        $now           = microtime(true);

        $redis = $this->redis();
        if ($redis !== null) {
            try {
                return $this->attemptRedis($redis, $key, $maxAttempts, $windowSeconds, $now);
            } catch (Throwable $e) {
                Logger::warning('RateLimiter Redis lỗi, fallback sang file: ' . $e->getMessage());
            }
        }

        return $this->attemptFile($key, $maxAttempts, $windowSeconds, $now);
    }

    /**
     * Xóa bộ đếm cho một key (ví dụ: sau khi đăng nhập thành công).
     */
    public function clear(string $key): void
    {
        $redis = $this->redis();
        if ($redis !== null) {
            try {
                $prefix = 'rl:' . hash('sha256', $key) . ':';
                $now = time();
                // Xóa các bucket cửa sổ gần nhất cho key này (mặc định 60s/600s/900s)
                foreach ([60, 600, 900] as $win) {
                    $cw = (int) floor($now / $win);
                    $redis->del($prefix . $win . ':' . $cw, $prefix . $win . ':' . ($cw - 1));
                }
            } catch (Throwable) {
                // Bỏ qua nếu Redis tạm lỗi
            }
        }

        $filePath = $this->filePath($key);
        if (is_file($filePath)) {
            @unlink($filePath);
        }
    }

    /**
     * Dọn rác file hết hạn (chỉ nên gọi qua Cron/CLI, không gọi trong HTTP request nóng).
     */
    public function cleanupExpired(int $maxAgeSeconds = 3600, int $maxFiles = 5000): int
    {
        if (!is_dir($this->storageDir)) {
            return 0;
        }

        $cutoff  = time() - max(60, $maxAgeSeconds);
        $deleted = 0;
        $scanned = 0;

        $subdirs = @scandir($this->storageDir);
        if (!is_array($subdirs)) {
            return 0;
        }

        foreach ($subdirs as $sub) {
            if ($sub === '.' || $sub === '..') {
                continue;
            }
            $dir = $this->storageDir . '/' . $sub;
            if (!is_dir($dir)) {
                continue;
            }
            $handle = @opendir($dir);
            if ($handle === false) {
                continue;
            }
            while (($entry = readdir($handle)) !== false) {
                if ($entry === '.' || $entry === '..' || !str_ends_with($entry, '.json')) {
                    continue;
                }
                $scanned++;
                $file = $dir . '/' . $entry;
                $mtime = @filemtime($file);
                if ($mtime !== false && $mtime < $cutoff && @unlink($file)) {
                    $deleted++;
                }
                if ($scanned >= $maxFiles) {
                    closedir($handle);
                    return $deleted;
                }
            }
            closedir($handle);
        }

        return $deleted;
    }

    /**
     * @return array{allowed: bool, limit: int, remaining: int, retry_after: int, reset_at: int}
     */
    private function attemptRedis(object $redis, string $key, int $maxAttempts, int $windowSeconds, float $now): array
    {
        $currentWindow   = (int) floor($now / $windowSeconds);
        $elapsedInWindow = $now - ($currentWindow * $windowSeconds);
        $prevWeight      = max(0.0, ($windowSeconds - $elapsedInWindow) / $windowSeconds);

        $hash    = hash('sha256', $key);
        $curKey  = "rl:{$hash}:{$windowSeconds}:{$currentWindow}";
        $prevKey = "rl:{$hash}:{$windowSeconds}:" . ($currentWindow - 1);

        $prevCount = max(0, (int) $redis->get($prevKey));
        $count     = max(0, (int) $redis->get($curKey));

        $estimated = $count + ($prevCount * $prevWeight);
        if ($estimated >= $maxAttempts) {
            $retryAfter = $this->calculateRetryAfter($count, $prevCount, $maxAttempts, $windowSeconds, $elapsedInWindow);
            return [
                'allowed'     => false,
                'limit'       => $maxAttempts,
                'remaining'   => 0,
                'retry_after' => $retryAfter,
                'reset_at'    => (int) ceil($now + $retryAfter),
            ];
        }

        $newCount = (int) $redis->incr($curKey);
        if ($newCount === 1) {
            $redis->expire($curKey, $windowSeconds * 2 + 5);
        }

        $newEstimated = $newCount + ($prevCount * $prevWeight);
        $remaining    = max(0, (int) floor($maxAttempts - $newEstimated));

        return [
            'allowed'     => true,
            'limit'       => $maxAttempts,
            'remaining'   => $remaining,
            'retry_after' => 0,
            'reset_at'    => (int) (($currentWindow + 1) * $windowSeconds),
        ];
    }

    /**
     * @return array{allowed: bool, limit: int, remaining: int, retry_after: int, reset_at: int}
     */
    private function attemptFile(string $key, int $maxAttempts, int $windowSeconds, float $now): array
    {
        $filePath = $this->filePath($key);
        $shardDir = dirname($filePath);

        if (!$this->ensureDir($shardDir)) {
            return $this->failOpenResult($maxAttempts, $windowSeconds, $now);
        }

        $fp = @fopen($filePath, 'c+');
        if ($fp === false) {
            Logger::warning("RateLimiter không thể mở file khóa: {$filePath}");
            return $this->failOpenResult($maxAttempts, $windowSeconds, $now);
        }

        try {
            if (!flock($fp, LOCK_EX)) {
                Logger::warning("RateLimiter không thể lấy khóa flock: {$filePath}");
                return $this->failOpenResult($maxAttempts, $windowSeconds, $now);
            }

            $raw   = stream_get_contents($fp);
            $state = is_string($raw) && $raw !== '' ? json_decode($raw, true) : null;

            $currentWindow   = (int) floor($now / $windowSeconds);
            $elapsedInWindow = $now - ($currentWindow * $windowSeconds);
            $prevWeight      = max(0.0, ($windowSeconds - $elapsedInWindow) / $windowSeconds);

            $count     = 0;
            $prevCount = 0;

            if (is_array($state) && isset($state['window'], $state['count'])) {
                $savedWindow = (int) $state['window'];
                if ($savedWindow === $currentWindow) {
                    $count     = max(0, (int) $state['count']);
                    $prevCount = max(0, (int) ($state['prev_count'] ?? 0));
                } elseif ($savedWindow === $currentWindow - 1) {
                    $prevCount = max(0, (int) $state['count']);
                    $count     = 0;
                }
            }

            $estimated = $count + ($prevCount * $prevWeight);
            if ($estimated >= $maxAttempts) {
                $retryAfter = $this->calculateRetryAfter(
                    $count,
                    $prevCount,
                    $maxAttempts,
                    $windowSeconds,
                    $elapsedInWindow
                );

                return [
                    'allowed'     => false,
                    'limit'       => $maxAttempts,
                    'remaining'   => 0,
                    'retry_after' => $retryAfter,
                    'reset_at'    => (int) ceil($now + $retryAfter),
                ];
            }

            $count++;
            $newEstimated = $count + ($prevCount * $prevWeight);
            $remaining    = max(0, (int) floor($maxAttempts - $newEstimated));

            $payload = json_encode([
                'window'     => $currentWindow,
                'count'      => $count,
                'prev_count' => $prevCount,
                'expires_at' => (int) (($currentWindow + 2) * $windowSeconds),
            ], JSON_UNESCAPED_UNICODE);

            if ($payload !== false) {
                ftruncate($fp, 0);
                rewind($fp);
                fwrite($fp, $payload);
                fflush($fp);
            }

            return [
                'allowed'     => true,
                'limit'       => $maxAttempts,
                'remaining'   => $remaining,
                'retry_after' => 0,
                'reset_at'    => (int) (($currentWindow + 1) * $windowSeconds),
            ];
        } finally {
            flock($fp, LOCK_UN);
            fclose($fp);
        }
    }

    private function redis(): ?object
    {
        if (self::$redisClient !== false) {
            return is_object(self::$redisClient) ? self::$redisClient : null;
        }

        $host = trim((string) env('REDIS_HOST', ''));
        if ($host === '' || !class_exists(\Redis::class)) {
            self::$redisClient = null;
            return null;
        }

        try {
            $port     = (int) env('REDIS_PORT', 6379);
            $timeout  = 0.5;
            $password = (string) env('REDIS_PASSWORD', '');
            $db       = (int) env('REDIS_DB', 0);

            $client = new \Redis();
            if (!$client->connect($host, $port, $timeout)) {
                self::$redisClient = null;
                return null;
            }
            if ($password !== '') {
                $client->auth($password);
            }
            if ($db > 0) {
                $client->select($db);
            }
            self::$redisClient = $client;
            return $client;
        } catch (Throwable) {
            self::$redisClient = null;
            return null;
        }
    }

    private function calculateRetryAfter(
        int $count,
        int $prevCount,
        int $maxAttempts,
        int $windowSeconds,
        float $elapsedInWindow
    ): int {
        if ($count >= $maxAttempts || $prevCount <= 0) {
            $wait = $windowSeconds - $elapsedInWindow;
            return max(1, min($windowSeconds, (int) ceil($wait)));
        }

        $allowedWeight = ($maxAttempts - $count) / $prevCount;
        $targetElapsed = $windowSeconds * (1.0 - $allowedWeight);
        $wait          = $targetElapsed - $elapsedInWindow;

        return max(1, min($windowSeconds, (int) ceil($wait)));
    }

    private function filePath(string $key): string
    {
        $hash = hash('sha256', $key);
        $shard = substr($hash, 0, 2);
        return $this->storageDir . '/' . $shard . '/' . $hash . '.json';
    }

    private function ensureDir(string $dir): bool
    {
        if (is_dir($dir)) {
            return is_writable($dir);
        }

        return @mkdir($dir, 0755, true) || is_dir($dir);
    }

    /**
     * @return array{allowed: bool, limit: int, remaining: int, retry_after: int, reset_at: int}
     */
    private function failOpenResult(int $maxAttempts, int $windowSeconds, float $now): array
    {
        return [
            'allowed'     => true,
            'limit'       => $maxAttempts,
            'remaining'   => $maxAttempts,
            'retry_after' => 0,
            'reset_at'    => (int) ceil($now + $windowSeconds),
        ];
    }
}
