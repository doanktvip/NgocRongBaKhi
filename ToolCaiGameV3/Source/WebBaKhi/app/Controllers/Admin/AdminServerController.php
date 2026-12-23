<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Flash;
use App\Core\Logger;
use App\Core\Request;
use App\Repositories\Admin\AdminServerRepository;
use App\Services\Admin\AdminAuditService;
use App\Services\GameServerBridge;
use App\Services\ServerHealthService;

class AdminServerController extends Controller
{
    public function index(): void
    {
        $this->view('admin/servers/index', [
            'title'   => 'Quản lý Máy chủ',
            'servers' => AdminServerRepository::all(),
        ], 'layouts/admin');
    }

    public function update(string $id): void
    {
        $serverId  = ctype_digit($id) ? (int) $id : 0;
        $name      = trim((string) Request::post('name', ''));
        $expRate   = (int) Request::post('exp_rate', 0);
        $maxPlayer = (int) Request::post('max_player', 0);
        $sortOrder = (int) Request::post('sort_order', 0);

        if ($serverId <= 0 || $name === '' || mb_strlen($name, 'UTF-8') > 100 || $expRate < 1 || $maxPlayer < 1 || $sortOrder < 0) {
            Flash::error('Thông số máy chủ không hợp lệ.');
            $this->redirect('/admin/servers');
            return;
        }

        AdminServerRepository::updateInfo($serverId, $name, $expRate, $maxPlayer, $sortOrder);
        Logger::warning('Admin cập nhật thông tin máy chủ', [
            'server_id'  => $serverId,
            'name'       => $name,
            'exp_rate'   => $expRate,
            'max_player' => $maxPlayer,
            'sort_order' => $sortOrder,
            'admin'      => auth()['username'] ?? '',
        ]);
        $sync = GameServerBridge::callServer($serverId, '/api/admin/server/config', [
            'rate_exp_server' => $expRate,
            'max_player'      => $maxPlayer,
        ]);
        AdminAuditService::record('server.update', 'server', $serverId, [
            'name'       => $name,
            'exp_rate'   => $expRate,
            'max_player' => $maxPlayer,
        ]);
        ServerHealthService::clearCache($serverId);
        Flash::success('Đã cập nhật thông tin máy chủ. (' . $sync['message'] . ')');
        $this->redirect('/admin/servers');
    }

    public function toggleActive(string $id): void
    {
        $serverId = ctype_digit($id) ? (int) $id : 0;
        if ($serverId <= 0 || !AdminServerRepository::toggleActive($serverId)) {
            Flash::error('Không tìm thấy máy chủ.');
        } else {
            Logger::warning('Admin bật/tắt trạng thái hoạt động máy chủ', [
                'server_id' => $serverId,
                'admin'     => auth()['username'] ?? '',
            ]);
            AdminAuditService::record('server.toggle', 'server', $serverId);
            ServerHealthService::clearCache($serverId);
            Flash::success('Đã cập nhật trạng thái hoạt động của máy chủ.');
        }

        $this->redirect('/admin/servers');
    }

    public function toggleMaintenance(string $id): void
    {
        $serverId = ctype_digit($id) ? (int) $id : 0;
        $newState = $serverId > 0 ? AdminServerRepository::toggleMaintenance($serverId) : null;
        if ($newState === null) {
            Flash::error('Không tìm thấy máy chủ.');
        } else {
            Logger::warning('Admin bật/tắt bảo trì máy chủ', [
                'server_id'      => $serverId,
                'is_maintenance' => $newState,
                'admin'          => auth()['username'] ?? '',
            ]);
            AdminAuditService::record('server.maintenance', 'server', $serverId, [
                'is_maintenance' => $newState,
            ]);
            ServerHealthService::clearCache($serverId);
            if ($newState === 1) {
                $sync = GameServerBridge::callServer($serverId, '/api/admin/server/maintenance', [
                    'action'  => 'start',
                    'seconds' => 60,
                ]);
                Flash::success('Đã bật bảo trì máy chủ. (' . $sync['message'] . ')');
            } else {
                Flash::success('Đã tắt trạng thái bảo trì của máy chủ trên Web.');
            }
        }

        $this->redirect('/admin/servers');
    }
}
