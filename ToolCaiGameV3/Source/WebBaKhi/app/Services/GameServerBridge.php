<?php

namespace App\Services;

use App\Core\Database;
use App\Core\Logger;
use Throwable;

class GameServerBridge
{
    public static function callServer(int $serverId, string $endpoint, array $payload = [], string $method = 'POST'): array
    {
        if (!filter_var(config('game_bridge.enabled', true), FILTER_VALIDATE_BOOLEAN)) {
            return ['synced' => false, 'message' => 'GameBridge đang tắt.', 'data' => []];
        }

        try {
            $pdo = Database::getInstance();
            $stmt = $pdo->prepare('SELECT id, name, admin_api_host, admin_api_port, is_active FROM servers WHERE id = ? LIMIT 1');
            $stmt->execute([$serverId]);
            $sv = $stmt->fetch();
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

    public static function broadcastAllActiveServers(string $endpoint, array $payload = [], string $method = 'POST'): array
    {
        if (!filter_var(config('game_bridge.enabled', true), FILTER_VALIDATE_BOOLEAN)) {
            return ['synced' => false, 'message' => 'GameBridge đang tắt.', 'data' => []];
        }

        try {
            $pdo = Database::getInstance();
            $stmt = $pdo->query('SELECT id, name, admin_api_host, admin_api_port FROM servers WHERE is_active = 1 ORDER BY sort_order ASC, id ASC');
            $servers = $stmt ? ($stmt->fetchAll() ?: []) : [];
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

    private static function sendToHost(string $host, int $port, string $endpoint, array $payload, string $method): array
    {
        $secretEnv = (string) config('game_bridge.secret_env', 'ADMIN_API_SECRET');
        $secret    = trim((string) env($secretEnv, ''));
        if ($secret === '' || $secret === 'CHANGE_ME_STRONG_SECRET_64_HEX') {
            return ['synced' => false, 'message' => 'Chưa cấu hình ADMIN_API_SECRET.', 'data' => []];
        }

        $body = empty($payload) ? '' : (string) json_encode($payload, JSON_UNESCAPED_UNICODE);
        $ts   = (string) time();
        $sig  = hash_hmac('sha256', $ts . '.' . $body, $secret);
        $url  = 'http://' . $host . ':' . $port . $endpoint;

        $connectTimeoutMs = max(200, (int) config('game_bridge.connect_timeout_ms', 1000));
        $timeoutMs        = max(500, (int) config('game_bridge.timeout_ms', 2500));

        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER    => true,
                CURLOPT_CUSTOMREQUEST     => strtoupper($method),
                CURLOPT_POSTFIELDS        => $body,
                CURLOPT_CONNECTTIMEOUT_MS => $connectTimeoutMs,
                CURLOPT_TIMEOUT_MS        => $timeoutMs,
                CURLOPT_HTTPHEADER        => [
                    'Content-Type: application/json; charset=UTF-8',
                    'X-Admin-Secret: ' . $secret,
                    'X-Admin-Timestamp: ' . $ts,
                    'X-Admin-Signature: ' . $sig,
                ],
            ]);
            $raw  = curl_exec($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $err  = curl_error($ch);
            curl_close($ch);

            if ($raw === false || $code < 200 || $code >= 300) {
                return ['synced' => false, 'message' => $err !== '' ? $err : "HTTP {$code}", 'data' => []];
            }
            $decoded = json_decode((string) $raw, true);
            $ok = is_array($decoded) && !empty($decoded['ok']);
            return [
                'synced'  => $ok,
                'message' => is_array($decoded) ? (string) ($decoded['message'] ?? ($ok ? 'OK' : 'ERROR')) : 'INVALID_JSON',
                'data'    => is_array($decoded) && is_array($decoded['data'] ?? null) ? $decoded['data'] : [],
            ];
        }

        return ['synced' => false, 'message' => 'Thiếu extension cURL.', 'data' => []];
    }
}
