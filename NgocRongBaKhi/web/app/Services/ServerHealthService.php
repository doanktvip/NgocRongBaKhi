<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\FileCache;
use App\Core\Logger;
use App\Repositories\ServerRepository;
use Throwable;

/**
 * Giám sát trạng thái sức khỏe Realtime của các máy chủ Game qua GET /api/admin/health.
 * Kết hợp FileCache ngắn (12 giây) và circuit breaker của GameServerBridge để tránh làm treo web.
 */
class ServerHealthService
{
    private const CACHE_TTL_SEC = 12;

    /**
     * @return array<int, array{
     *     id: int,
     *     name: string,
     *     online: bool,
     *     online_players: int,
     *     rate_exp_server: int,
     *     max_player: int,
     *     maintenance_running: bool,
     *     vs_item: int,
     *     message: string,
     *     checked_at: string
     * }>
     */
    public static function getAllActiveServersHealth(bool $forceRefresh = false): array
    {
        try {
            $servers = ServerRepository::getActiveServers();
        } catch (Throwable $e) {
            Logger::warning('ServerHealthService: không thể nạp danh sách máy chủ: ' . $e->getMessage());
            return [];
        }

        if ($servers === []) {
            return [];
        }

        $cache = new FileCache();
        $list = [];

        foreach ($servers as $sv) {
            $id = (int) ($sv['id'] ?? 0);
            if ($id <= 0) {
                continue;
            }

            $cacheKey = 'server_health_' . $id;
            if ($forceRefresh) {
                $cache->forget($cacheKey);
            }

            $entry = $cache->remember($cacheKey, self::CACHE_TTL_SEC, static function () use ($sv, $id): array {
                return self::probeServer($id, $sv);
            });

            if (is_array($entry)) {
                $list[] = self::normalizeEntry($entry, $id, $sv);
            }
        }

        return $list;
    }

    /**
     * @param array<int, array{
     *     id: int,
     *     name: string,
     *     online: bool,
     *     online_players: int,
     *     rate_exp_server: int,
     *     max_player: int,
     *     maintenance_running: bool,
     *     vs_item: int,
     *     message: string,
     *     checked_at: string
     * }> $serversHealth
     * @return array{
     *     total_servers: int,
     *     online_servers: int,
     *     total_online_players: int,
     *     any_maintenance: bool
     * }
     */
    public static function summarize(array $serversHealth): array
    {
        $totalServers = count($serversHealth);
        $onlineServers = 0;
        $totalPlayers = 0;
        $anyMaintenance = false;

        foreach ($serversHealth as $item) {
            if ($item['online']) {
                $onlineServers++;
                $totalPlayers += max(0, $item['online_players']);
            }
            if ($item['maintenance_running']) {
                $anyMaintenance = true;
            }
        }

        return [
            'total_servers'        => $totalServers,
            'online_servers'       => $onlineServers,
            'total_online_players' => $totalPlayers,
            'any_maintenance'      => $anyMaintenance,
        ];
    }

    public static function clearCache(?int $serverId = null): void
    {
        $cache = new FileCache();
        if ($serverId !== null && $serverId > 0) {
            $cache->forget('server_health_' . $serverId);
            return;
        }

        try {
            foreach (ServerRepository::getActiveServers() as $sv) {
                $id = (int) ($sv['id'] ?? 0);
                if ($id > 0) {
                    $cache->forget('server_health_' . $id);
                }
            }
        } catch (Throwable $e) {
            Logger::warning('ServerHealthService::clearCache error: ' . $e->getMessage());
        }
    }

    /**
     * @param array<string, mixed> $sv
     * @return array<string, mixed>
     */
    private static function probeServer(int $serverId, array $sv): array
    {
        $fallbackExp = max(1, (int) ($sv['exp_rate'] ?? 1));
        $fallbackMax = max(1, (int) ($sv['max_player'] ?? 1000));
        $fallbackMaint = (int) ($sv['is_maintenance'] ?? 0) === 1;
        $name = (string) ($sv['name'] ?? ('Server #' . $serverId));

        $res = GameServerBridge::callServer($serverId, '/api/admin/health', [], 'GET');
        $isOnline = $res['synced'];
        $data = $res['data'];

        return [
            'id'                  => $serverId,
            'name'                => $name,
            'online'              => $isOnline,
            'online_players'      => $isOnline ? max(0, (int) ($data['online_players'] ?? 0)) : 0,
            'rate_exp_server'     => $isOnline ? max(1, (int) ($data['rate_exp_server'] ?? $fallbackExp)) : $fallbackExp,
            'max_player'          => $isOnline ? max(1, (int) ($data['max_player'] ?? $fallbackMax)) : $fallbackMax,
            'maintenance_running' => $isOnline ? !empty($data['maintenance_running']) : $fallbackMaint,
            'vs_item'             => $isOnline ? (int) ($data['vs_item'] ?? 0) : 0,
            'message'             => $res['message'],
            'checked_at'          => date('H:i:s'),
        ];
    }

    /**
     * @param array<mixed> $entry
     * @param array<string, mixed> $sv
     * @return array{
     *     id: int,
     *     name: string,
     *     online: bool,
     *     online_players: int,
     *     rate_exp_server: int,
     *     max_player: int,
     *     maintenance_running: bool,
     *     vs_item: int,
     *     message: string,
     *     checked_at: string
     * }
     */
    private static function normalizeEntry(array $entry, int $serverId, array $sv): array
    {
        return [
            'id'                  => $serverId,
            'name'                => (string) ($entry['name'] ?? ($sv['name'] ?? ('Server #' . $serverId))),
            'online'              => !empty($entry['online']),
            'online_players'      => max(0, (int) ($entry['online_players'] ?? 0)),
            'rate_exp_server'     => max(1, (int) ($entry['rate_exp_server'] ?? ($sv['exp_rate'] ?? 1))),
            'max_player'          => max(1, (int) ($entry['max_player'] ?? ($sv['max_player'] ?? 1000))),
            'maintenance_running' => !empty($entry['maintenance_running']),
            'vs_item'             => (int) ($entry['vs_item'] ?? 0),
            'message'             => (string) ($entry['message'] ?? ''),
            'checked_at'          => (string) ($entry['checked_at'] ?? ''),
        ];
    }
}
