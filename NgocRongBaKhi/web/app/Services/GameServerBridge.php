<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\FileCache;
use App\Core\Logger;
use App\Repositories\ServerRepository;
use Throwable;

class GameServerBridge
{
    private const CIRCUIT_BREAKER_TTL_SEC = 15;

    /**
     * @param array<string, mixed> $payload
     * @return array{synced: bool, message: string, data: array<mixed>, uncertain?: bool}
     */
    public static function callServer(int $serverId, string $endpoint, array $payload = [], string $method = 'POST'): array
    {
        if (!filter_var(config('game_bridge.enabled', true), FILTER_VALIDATE_BOOLEAN)) {
            return ['synced' => false, 'message' => 'GameBridge đang tắt.', 'data' => []];
        }

        try {
            $sv = ServerRepository::findById($serverId);
            if (!$sv) {
                return ['synced' => false, 'message' => "Không tìm thấy máy chủ #{$serverId}.", 'data' => []];
            }

            return self::sendToHost(
                (string) ($sv['admin_api_host'] ?? '127.0.0.1'),
                (int) ($sv['admin_api_port'] ?? 14446),
                $endpoint,
                $payload,
                $method
            );
        } catch (Throwable $e) {
            Logger::warning('GameServerBridge::callServer error: ' . $e->getMessage());
            return ['synced' => false, 'message' => 'Không kết nối được tới Game Server.', 'data' => []];
        }
    }

    /**
     * @param array<string, mixed> $payload
     * @return array{synced: bool, message: string, data: array<mixed>}
     */
    public static function broadcastAllActiveServers(string $endpoint, array $payload = [], string $method = 'POST'): array
    {
        if (!filter_var(config('game_bridge.enabled', true), FILTER_VALIDATE_BOOLEAN)) {
            return ['synced' => false, 'message' => 'GameBridge đang tắt.', 'data' => []];
        }

        try {
            $servers = ServerRepository::getActiveServers();
            if (empty($servers)) {
                return ['synced' => false, 'message' => 'Không có máy chủ nào đang bật.', 'data' => []];
            }

            $okCount = 0;
            $results = [];
            foreach ($servers as $sv) {
                $res = self::sendToHost(
                    (string) ($sv['admin_api_host'] ?? '127.0.0.1'),
                    (int) ($sv['admin_api_port'] ?? 14446),
                    $endpoint,
                    $payload,
                    $method
                );
                if (!empty($res['synced'])) {
                    $okCount++;
                }
                $results[(int) $sv['id']] = $res;
            }

            $total = count($servers);
            return [
                'synced'  => $okCount === $total,
                'message' => $okCount === $total
                    ? "Đã đồng bộ live tới {$okCount}/{$total} máy chủ."
                    : "Đã đồng bộ {$okCount}/{$total} máy chủ (server chưa bật hoặc không phản hồi).",
                'data'    => $results,
            ];
        } catch (Throwable $e) {
            Logger::warning('GameServerBridge::broadcastAllActiveServers error: ' . $e->getMessage());
            return ['synced' => false, 'message' => 'Lỗi kết nối Game Server.', 'data' => []];
        }
    }

    /**
     * @param array<string, mixed> $payload
     * @return array{synced: bool, message: string, data: array<mixed>, uncertain?: bool}
     */
    private static function sendToHost(string $host, int $port, string $endpoint, array $payload, string $method): array
    {
        $secretEnv = (string) config('game_bridge.secret_env', 'ADMIN_API_SECRET');
        $secret    = trim((string) env($secretEnv, ''));
        if ($secret === '' || $secret === 'CHANGE_ME_STRONG_SECRET_64_HEX') {
            return ['synced' => false, 'message' => 'Chưa cấu hình ADMIN_API_SECRET.', 'data' => [], 'uncertain' => false];
        }

        // Circuit breaker ngắn (15s) tránh làm treo PHP worker khi Game Server đang tắt/bảo trì
        $cbKey = self::circuitBreakerKey($host, $port);
        $cache = new FileCache();
        if ($cache->get($cbKey) === true) {
            return ['synced' => false, 'message' => 'Game Server tạm không phản hồi (bỏ qua nhanh).', 'data' => [], 'uncertain' => false];
        }

        $upperMethod = strtoupper($method);
        $body = ($upperMethod === 'GET' || empty($payload))
            ? ''
            : (string) json_encode($payload, JSON_UNESCAPED_UNICODE);
        $ts   = (string) time();
        $sig  = self::signRequest($ts, $body, $secret);
        $url  = 'http://' . $host . ':' . $port . $endpoint;

        $connectTimeoutMs = max(200, (int) config('game_bridge.connect_timeout_ms', 1000));
        $timeoutMs        = max(500, (int) config('game_bridge.timeout_ms', 2500));

        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            $curlOpts = [
                CURLOPT_RETURNTRANSFER    => true,
                CURLOPT_CUSTOMREQUEST     => $upperMethod,
                CURLOPT_CONNECTTIMEOUT_MS => $connectTimeoutMs,
                CURLOPT_TIMEOUT_MS        => $timeoutMs,
                CURLOPT_HTTPHEADER        => [
                    'Content-Type: application/json; charset=UTF-8',
                    'X-Admin-Secret: ' . $secret,
                    'X-Admin-Timestamp: ' . $ts,
                    'X-Admin-Signature: ' . $sig,
                ],
            ];
            if ($upperMethod !== 'GET') {
                $curlOpts[CURLOPT_POSTFIELDS] = $body;
            }
            curl_setopt_array($ch, $curlOpts);
            $raw   = curl_exec($ch);
            $code  = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $errno = curl_errno($ch);
            $err   = curl_error($ch);
            curl_close($ch);

            if ($raw === false || $code < 200 || $code >= 300) {
                $uncertain = false;
                if ($raw === false) {
                    $cache->set($cbKey, true, self::CIRCUIT_BREAKER_TTL_SEC);
                    // Các lỗi không thể kết nối TCP (chưa gửi request tới Java) là chắc chắn chưa xử lý;
                    // ngược lại (timeout sau khi đã nối, ngắt kết nối giữa chừng) là không chắc chắn.
                    $definiteNotSent = in_array($errno, [
                        CURLE_COULDNT_RESOLVE_PROXY,
                        CURLE_COULDNT_RESOLVE_HOST,
                        CURLE_COULDNT_CONNECT,
                    ], true);
                    $uncertain = !$definiteNotSent;
                } elseif ($code >= 500) {
                    $uncertain = true;
                }
                return [
                    'synced'    => false,
                    'message'   => $err !== '' ? $err : "HTTP {$code}",
                    'data'      => [],
                    'uncertain' => $uncertain,
                ];
            }

            $decoded = json_decode((string) $raw, true);
            $ok = is_array($decoded) && !empty($decoded['ok']);
            return [
                'synced'    => $ok,
                'message'   => is_array($decoded) ? (string) ($decoded['message'] ?? ($ok ? 'OK' : 'ERROR')) : 'INVALID_JSON',
                'data'      => is_array($decoded) && is_array($decoded['data'] ?? null) ? $decoded['data'] : [],
                'uncertain' => false,
            ];
        }

        return ['synced' => false, 'message' => 'Thiếu extension cURL.', 'data' => [], 'uncertain' => false];
    }

    public static function signRequest(string $timestamp, string $body, string $secret): string
    {
        return hash_hmac('sha256', $timestamp . '.' . $body, $secret);
    }

    public static function circuitBreakerKey(string $host, int $port): string
    {
        return 'bridge_down_' . preg_replace('/[^a-zA-Z0-9_-]/', '_', $host . '_' . $port);
    }

    public static function isCircuitOpen(string $host, int $port, ?FileCache $cache = null): bool
    {
        $store = $cache ?? new FileCache();
        return $store->get(self::circuitBreakerKey($host, $port)) === true;
    }

    public static function tripCircuit(string $host, int $port, ?FileCache $cache = null, int $ttlSec = self::CIRCUIT_BREAKER_TTL_SEC): void
    {
        $store = $cache ?? new FileCache();
        $store->set(self::circuitBreakerKey($host, $port), true, max(1, $ttlSec));
    }

    public static function resetCircuit(string $host, int $port, ?FileCache $cache = null): void
    {
        $store = $cache ?? new FileCache();
        $store->forget(self::circuitBreakerKey($host, $port));
    }
}
