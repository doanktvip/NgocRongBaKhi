<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Flash;
use App\Core\Logger;
use App\Core\Request;
use App\Core\Session;
use App\Repositories\ServerRepository;
use App\Services\Admin\AdminAuditService;
use App\Services\Admin\GameSyncQueue;
use App\Services\GameServerBridge;
use App\Services\ServerHealthService;

class AdminSyncController extends Controller
{
    public function index(): void
    {
        $pending = GameSyncQueue::getPending();
        $pendingMap = [];
        foreach ($pending as $item) {
            $pendingMap[$item['module']] = $item;
        }

        $servers = ServerRepository::getActiveServers();
        $serversHealth = ServerHealthService::getAllActiveServersHealth();
        $lastReport = Session::get('_last_sync_report', null);
        if ($lastReport !== null) {
            Session::remove('_last_sync_report');
        }

        $this->view('admin/sync/index', [
            'title'         => 'Đồng bộ dữ liệu Game',
            'scripts'       => ['js/pages/admin-sync.js'],
            'pending'       => $pending,
            'pendingMap'    => $pendingMap,
            'allModules'    => GameSyncQueue::MODULES,
            'servers'       => $servers,
            'serversHealth' => $serversHealth,
            'autoSync'      => GameSyncQueue::isAutoSyncEnabled(),
            'lastReport'    => is_array($lastReport) ? $lastReport : null,
        ], 'layouts/admin');
    }

    public function push(): void
    {
        $mode = (string) Request::post('mode', 'pending');
        $serverRaw = trim((string) Request::post('server_id', 'all'));
        $targetServerId = ($serverRaw !== 'all' && ctype_digit($serverRaw)) ? (int) $serverRaw : null;

        if ($mode === 'selected') {
            $rawModules = Request::post('modules', []);
            $selected = [];
            if (is_array($rawModules)) {
                foreach ($rawModules as $m) {
                    $key = trim((string) $m);
                    if (isset(GameSyncQueue::MODULES[$key])) {
                        $selected[] = $key;
                    }
                }
            }
            $modulesToPush = GameSyncQueue::orderedModules($selected);
        } else {
            $pending = GameSyncQueue::getPending();
            $modulesToPush = GameSyncQueue::orderedModules(
                array_map(static fn (array $row): string => $row['module'], $pending)
            );
        }

        if (empty($modulesToPush)) {
            Flash::error('Không có module nào được chọn hoặc đang chờ đồng bộ.');
            $this->redirect('/admin/sync');
            return;
        }

        $activeServers = ServerRepository::getActiveServers();
        $serverNames = [];
        foreach ($activeServers as $sv) {
            $serverNames[(int) $sv['id']] = (string) ($sv['name'] ?? ('Server #' . (int) $sv['id']));
        }

        $cleared = [];
        $reportRows = [];
        $okModules = 0;

        foreach ($modulesToPush as $moduleKey) {
            $def = GameSyncQueue::MODULES[$moduleKey];
            $endpoint = $def['endpoint'];
            $payload = $def['payload'];

            if ($targetServerId !== null) {
                $res = GameServerBridge::callServer($targetServerId, $endpoint, $payload);
                $synced = $res['synced'];
                $perServer = [
                    $targetServerId => [
                        'server_name' => $serverNames[$targetServerId] ?? ('Server #' . $targetServerId),
                        'synced'      => $synced,
                        'message'     => $res['message'],
                    ],
                ];
                if ($synced && count($activeServers) <= 1) {
                    $cleared[] = $moduleKey;
                }
            } else {
                $res = GameServerBridge::broadcastAllActiveServers($endpoint, $payload);
                $synced = $res['synced'];
                $perServer = [];
                foreach ($res['data'] as $svId => $svRes) {
                    if (!is_array($svRes)) {
                        continue;
                    }
                    $sid = (int) $svId;
                    $perServer[$sid] = [
                        'server_name' => $serverNames[$sid] ?? ('Server #' . $sid),
                        'synced'      => !empty($svRes['synced']),
                        'message'     => (string) ($svRes['message'] ?? ''),
                    ];
                }
                if ($synced) {
                    $cleared[] = $moduleKey;
                }
            }

            if ($synced) {
                $okModules++;
            }

            $reportRows[] = [
                'module'     => $moduleKey,
                'label'      => $def['label'],
                'endpoint'   => $endpoint,
                'synced'     => $synced,
                'message'    => $res['message'],
                'per_server' => $perServer,
            ];
        }

        if (!empty($cleared)) {
            GameSyncQueue::clear($cleared);
        }

        $totalModules = count($modulesToPush);
        $report = [
            'pushed_at'   => date('Y-m-d H:i:s'),
            'admin'       => (string) (auth()['username'] ?? 'Admin'),
            'target'      => $targetServerId !== null ? ($serverNames[$targetServerId] ?? ('Server #' . $targetServerId)) : 'Tất cả máy chủ đang bật',
            'ok_count'    => $okModules,
            'total_count' => $totalModules,
            'cleared'     => $cleared,
            'rows'        => $reportRows,
        ];
        Session::set('_last_sync_report', $report);

        Logger::info('Admin đẩy đồng bộ dữ liệu Game', [
            'admin'   => $report['admin'],
            'target'  => $report['target'],
            'modules' => $modulesToPush,
            'ok'      => $okModules,
            'total'   => $totalModules,
        ]);
        AdminAuditService::record('sync.push', 'game_sync', $targetServerId !== null ? ('server#' . $targetServerId) : 'all', [
            'modules' => implode(',', $modulesToPush),
            'ok'      => $okModules,
            'total'   => $totalModules,
        ]);
        ServerHealthService::clearCache($targetServerId);

        if ($okModules === $totalModules) {
            Flash::success("Đã đồng bộ thành công {$okModules}/{$totalModules} module sang Game Server.");
        } elseif ($okModules > 0) {
            Flash::error("Đồng bộ hoàn tất một phần ({$okModules}/{$totalModules} module thành công). Các module lỗi vẫn giữ trong hàng đợi.");
        } else {
            Flash::error("Không thể đồng bộ sang Game Server (0/{$totalModules} module thành công). Hãy kiểm tra trạng thái máy chủ Java.");
        }

        $this->redirect('/admin/sync');
    }
}
