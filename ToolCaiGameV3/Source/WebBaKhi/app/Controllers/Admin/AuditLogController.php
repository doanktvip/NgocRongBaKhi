<?php
namespace App\Controllers\Admin;

use App\Core\View;
use App\Models\AuditLog;
use App\Core\Database;

class AuditLogController {
    public function index(): void {
        $page = max(1, (int)($_GET['page'] ?? 1));
        $limit = 25;
        $offset = ($page - 1) * $limit;

        $logs = AuditLog::getRecent($limit, $offset);
        
        $totalRes = Database::fetchOne("SELECT COUNT(*) as t FROM admin_action_log");
        $total = (int)($totalRes['t'] ?? 0);
        $totalPages = ceil($total / $limit);

        View::render('admin.logs', [
            'title'      => 'Nhật Ký Thao Tác (Audit Log) - NRO Ba Khi',
            'logs'       => $logs,
            'page'       => $page,
            'totalPages' => $totalPages,
            'total'      => $total,
        ], 'admin');
    }
}
