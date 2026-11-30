<?php

namespace App\Core;

/**
 * Sliding Window Counter Rate Limiter (File-based + flock)
 * Không cần Redis hay bảng SQL phụ; an toàn đa luồng trên XAMPP/Apache.
 */
class RateLimiter
{
    private string $storageDir;

    public function __construct(?string $storageDir = null)
    {
        $this->storageDir = $storageDir ?? dirname(__DIR__, 2) . '/storage/cache/rate_limits';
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

        if (!$this->ensureStorageDir()) {
            return $this->failOpenResult($maxAttempts, $windowSeconds, $now);
        }

        // Dọn rác file hết hạn theo xác suất 1% để tránh phình thư mục cache
        if (mt_rand(1, 100) === 1) {
            $this->gc($now);
        }

        $filePath = $this->filePath($key);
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

    /**
     * Xóa bộ đếm cho một key (ví dụ: sau khi đăng nhập thành công).
     */
    public function clear(string $key): void
    {
        $filePath = $this->filePath($key);
        if (is_file($filePath)) {
            @unlink($filePath);
        }
    }

    private function calculateRetryAfter(
        int $count,
        int $prevCount,
        int $maxAttempts,
        int $windowSeconds,
        float $elapsedInWindow
    ): int {
        // Nếu riêng cửa sổ hiện tại đã chạm ngưỡng, phải chờ hết cửa sổ hiện tại
        if ($count >= $maxAttempts || $prevCount <= 0) {
            $wait = $windowSeconds - $elapsedInWindow;
            return max(1, min($windowSeconds, (int) ceil($wait)));
        }

        // Giải: count + prevCount * (window - targetElapsed) / window < maxAttempts
        $allowedWeight = ($maxAttempts - $count) / $prevCount;
        $targetElapsed = $windowSeconds * (1.0 - $allowedWeight);
        $wait          = $targetElapsed - $elapsedInWindow;

        return max(1, min($windowSeconds, (int) ceil($wait)));
    }

    private function filePath(string $key): string
    {
        return rtrim($this->storageDir, '/\\') . '/' . hash('sha256', $key) . '.json';
    }

    private function ensureStorageDir(): bool
    {
        if (is_dir($this->storageDir)) {
            return is_writable($this->storageDir);
        }

        return @mkdir($this->storageDir, 0755, true) || is_dir($this->storageDir);
    }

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

    private function gc(float $now): void
    {
        $files = @glob(rtrim($this->storageDir, '/\\') . '/*.json');
        if (!is_array($files)) {
            return;
        }

        $cutoff = (int) $now - 3600;
        foreach ($files as $file) {
            $mtime = @filemtime($file);
            if ($mtime !== false && $mtime < $cutoff) {
                @unlink($file);
            }
        }
    }
}
