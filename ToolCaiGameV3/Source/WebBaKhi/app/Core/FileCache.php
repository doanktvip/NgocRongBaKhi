<?php

namespace App\Core;

use App\Contracts\CacheInterface;

class FileCache implements CacheInterface
{
    private string $dir;

    public function __construct(?string $dir = null)
    {
        $this->dir = $dir ?? (dirname(__DIR__, 2) . '/storage/cache');
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $file = $this->pathFor($key);
        if (!is_file($file)) {
            return $default;
        }

        $fp = @fopen($file, 'rb');
        if ($fp === false) {
            return $default;
        }

        try {
            if (!flock($fp, LOCK_SH)) {
                return $default;
            }
            $raw = stream_get_contents($fp);
            flock($fp, LOCK_UN);
        } finally {
            fclose($fp);
        }

        $payload = is_string($raw) ? json_decode($raw, true) : null;
        if (!is_array($payload) || !array_key_exists('value', $payload)) {
            return $default;
        }

        $expiresAt = (int) ($payload['expires_at'] ?? 0);
        if ($expiresAt > 0 && time() > $expiresAt) {
            @unlink($file);
            return $default;
        }

        return $payload['value'];
    }

    public function set(string $key, mixed $value, int $ttl): void
    {
        if (!is_dir($this->dir)) {
            @mkdir($this->dir, 0755, true);
        }

        $file = $this->pathFor($key);
        $payload = json_encode([
            'expires_at' => $ttl > 0 ? time() + $ttl : 0,
            'value' => $value,
        ], JSON_UNESCAPED_UNICODE);

        if ($payload === false) {
            return;
        }

        $fp = @fopen($file, 'cb');
        if ($fp === false) {
            return;
        }

        try {
            if (flock($fp, LOCK_EX)) {
                ftruncate($fp, 0);
                rewind($fp);
                fwrite($fp, $payload);
                fflush($fp);
                flock($fp, LOCK_UN);
            }
        } finally {
            fclose($fp);
        }
    }

    public function remember(string $key, int $ttl, callable $callback): mixed
    {
        if ($ttl > 0) {
            $cached = $this->get($key);
            if ($cached !== null) {
                return $cached;
            }
        }

        $value = $callback();
        if ($ttl > 0) {
            $this->set($key, $value, $ttl);
        }

        return $value;
    }

    public function forget(string $key): void
    {
        $file = $this->pathFor($key);
        if (is_file($file)) {
            @unlink($file);
        }
    }

    private function pathFor(string $key): string
    {
        return $this->dir . '/' . preg_replace('/[^a-zA-Z0-9_-]/', '_', $key) . '.json';
    }
}
