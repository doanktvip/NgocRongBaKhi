<?php

declare(strict_types=1);

namespace App\Core;

use App\Contracts\CacheInterface;

class FileCache implements CacheInterface
{
    private string $dir;
    /** @var array<string, array{expires_at: int, value: mixed}> */
    private static array $runtimeCache = [];

    public function __construct(?string $dir = null)
    {
        $this->dir = rtrim($dir ?? (dirname(__DIR__, 2) . '/storage/cache'), '/\\');
    }

    public function getDir(): string
    {
        return $this->dir;
    }

    public function clearRuntimeEntry(string $key): void
    {
        unset(self::$runtimeCache[$this->runtimeKey($key)]);
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $now = time();
        $rtKey = $this->runtimeKey($key);

        if (isset(self::$runtimeCache[$rtKey])) {
            $entry = self::$runtimeCache[$rtKey];
            if ($entry['expires_at'] === 0 || $entry['expires_at'] >= $now) {
                return $entry['value'];
            }
            unset(self::$runtimeCache[$rtKey]);
        }

        $payload = $this->readPayload($key);
        if ($payload === null) {
            return $default;
        }

        $expiresAt = (int) ($payload['expires_at'] ?? 0);
        if ($expiresAt > 0 && $now > $expiresAt) {
            return $default;
        }

        self::$runtimeCache[$rtKey] = [
            'expires_at' => $expiresAt,
            'value' => $payload['value'],
        ];

        return $payload['value'];
    }

    public function set(string $key, mixed $value, int $ttl): void
    {
        if (!is_dir($this->dir)) {
            @mkdir($this->dir, 0755, true);
        }

        $expiresAt = $ttl > 0 ? time() + $ttl : 0;
        $payload = json_encode([
            'expires_at' => $expiresAt,
            'value' => $value,
        ], JSON_UNESCAPED_UNICODE);

        if ($payload === false) {
            return;
        }

        $file = $this->pathFor($key);
        $tmpFile = $file . '.' . getmypid() . '.' . mt_rand(1000, 999999) . '.tmp';

        // Ghi atomic qua file tạm + rename để người đọc không bao giờ gặp file JSON dở dang
        if (@file_put_contents($tmpFile, $payload, LOCK_EX) !== false) {
            if (!@rename($tmpFile, $file)) {
                @unlink($file);
                if (!@rename($tmpFile, $file)) {
                    @unlink($tmpFile);
                    return;
                }
            }
        } else {
            @unlink($tmpFile);
            return;
        }

        self::$runtimeCache[$this->runtimeKey($key)] = [
            'expires_at' => $expiresAt,
            'value' => $value,
        ];
    }

    /**
     * Đọc cache có chống Cache Stampede (Thundering Herd) bằng per-key lock.
     * Nếu cache vừa hết hạn và worker khác đang rebuild, các request song song
     * sẽ dùng tạm dữ liệu cũ (stale-while-revalidate) thay vì đồng loạt dồn vào MySQL.
     */
    public function remember(string $key, int $ttl, callable $callback): mixed
    {
        if ($ttl <= 0) {
            return $callback();
        }

        $now = time();
        $rtKey = $this->runtimeKey($key);
        if (isset(self::$runtimeCache[$rtKey])) {
            $entry = self::$runtimeCache[$rtKey];
            if ($entry['expires_at'] === 0 || $entry['expires_at'] >= $now) {
                return $entry['value'];
            }
        }

        $payload = $this->readPayload($key);
        if ($payload !== null) {
            $expiresAt = (int) ($payload['expires_at'] ?? 0);
            if ($expiresAt === 0 || $now <= $expiresAt) {
                self::$runtimeCache[$rtKey] = [
                    'expires_at' => $expiresAt,
                    'value' => $payload['value'],
                ];
                return $payload['value'];
            }
        }

        $hasStale = $payload !== null && array_key_exists('value', $payload);
        $staleValue = $hasStale ? $payload['value'] : null;

        if (!is_dir($this->dir)) {
            @mkdir($this->dir, 0755, true);
        }

        $lockFile = $this->pathFor($key) . '.lock';
        $lockFp = @fopen($lockFile, 'cb');

        if ($lockFp !== false) {
            $gotLock = flock($lockFp, LOCK_EX | LOCK_NB);

            if (!$gotLock) {
                // Worker khác đang rebuild cache này
                if ($hasStale) {
                    fclose($lockFp);
                    return $staleValue;
                }

                // Không có stale data → chờ tối đa để worker kia ghi xong rồi đọc lại
                if (flock($lockFp, LOCK_EX)) {
                    $fresh = $this->get($key);
                    if ($fresh !== null) {
                        flock($lockFp, LOCK_UN);
                        fclose($lockFp);
                        return $fresh;
                    }
                    try {
                        $value = $callback();
                        $this->set($key, $value, $ttl);
                        return $value;
                    } finally {
                        flock($lockFp, LOCK_UN);
                        fclose($lockFp);
                    }
                }

                fclose($lockFp);
            } else {
                try {
                    // Double-check sau khi lấy được lock
                    $fresh = $this->get($key);
                    if ($fresh !== null) {
                        return $fresh;
                    }

                    $value = $callback();
                    $this->set($key, $value, $ttl);
                    return $value;
                } finally {
                    flock($lockFp, LOCK_UN);
                    fclose($lockFp);
                }
            }
        }

        $value = $callback();
        $this->set($key, $value, $ttl);
        return $value;
    }

    public function forget(string $key): void
    {
        unset(self::$runtimeCache[$this->runtimeKey($key)]);
        $file = $this->pathFor($key);
        if (is_file($file)) {
            @unlink($file);
        }
        $lockFile = $file . '.lock';
        if (is_file($lockFile)) {
            @unlink($lockFile);
        }
    }

    private function runtimeKey(string $key): string
    {
        return $this->dir . "\0" . $key;
    }

    /**
     * Dọn các file cache hết hạn cùng file .lock / .tmp mồ côi.
     *
     * @return array{scanned: int, deleted: int}
     */
    public function cleanupExpired(int $maxFiles = 5000): array
    {
        if (!is_dir($this->dir)) {
            return ['scanned' => 0, 'deleted' => 0];
        }

        $maxFiles = max(1, $maxFiles);
        $now = time();
        $orphanCutoff = $now - 3600;
        $scanned = 0;
        $deleted = 0;

        $handle = @opendir($this->dir);
        if ($handle === false) {
            return ['scanned' => 0, 'deleted' => 0];
        }

        try {
            while (($entry = readdir($handle)) !== false) {
                if ($entry === '.' || $entry === '..') {
                    continue;
                }
                $path = $this->dir . '/' . $entry;
                if (!is_file($path)) {
                    continue;
                }

                $scanned++;
                if (str_ends_with($entry, '.json')) {
                    $raw = @file_get_contents($path);
                    if (is_string($raw) && $raw !== '') {
                        $payload = json_decode($raw, true);
                        $expiresAt = is_array($payload) ? (int) ($payload['expires_at'] ?? 0) : 0;
                        if ($expiresAt > 0 && $now > $expiresAt) {
                            if (@unlink($path)) {
                                $deleted++;
                            }
                            $lockPath = $path . '.lock';
                            if (is_file($lockPath)) {
                                @unlink($lockPath);
                            }
                        }
                    }
                } elseif (str_ends_with($entry, '.lock')) {
                    $dataPath = substr($path, 0, -5);
                    $mtime = @filemtime($path);
                    if (!is_file($dataPath) && $mtime !== false && $mtime < $orphanCutoff && @unlink($path)) {
                        $deleted++;
                    }
                } elseif (str_ends_with($entry, '.tmp')) {
                    $mtime = @filemtime($path);
                    if ($mtime !== false && $mtime < $orphanCutoff && @unlink($path)) {
                        $deleted++;
                    }
                }

                if ($scanned >= $maxFiles) {
                    break;
                }
            }
        } finally {
            closedir($handle);
        }

        return ['scanned' => $scanned, 'deleted' => $deleted];
    }

    /**
     * @return array{expires_at?: int, value: mixed}|null
     */
    private function readPayload(string $key): ?array
    {
        $file = $this->pathFor($key);
        if (!is_file($file)) {
            return null;
        }

        $raw = @file_get_contents($file);
        if (!is_string($raw) || $raw === '') {
            return null;
        }

        $payload = json_decode($raw, true);
        if (!is_array($payload) || !array_key_exists('value', $payload)) {
            return null;
        }

        return $payload;
    }

    private function pathFor(string $key): string
    {
        return $this->dir . '/' . preg_replace('/[^a-zA-Z0-9_-]/', '_', $key) . '.json';
    }
}
