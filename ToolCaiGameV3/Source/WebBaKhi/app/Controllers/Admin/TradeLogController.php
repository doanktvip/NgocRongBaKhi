<?php
namespace App\Controllers\Admin;

use App\Core\View;
use App\Models\HistoryTransaction;

class TradeLogController {
    public function index(): void {
        $page = max(1, (int)($_GET['page'] ?? 1));
        $limit = 25;
        $offset = ($page - 1) * $limit;
        $keyword = trim($_GET['q'] ?? '');

        $logs = HistoryTransaction::search($keyword, $limit, $offset);
        $total = HistoryTransaction::count($keyword);
        $totalPages = ceil($total / $limit);

        View::render('admin.tradelog', [
            'title'      => 'Tra Cứu Lịch Sử Giao Dịch - NRO Ba Khi',
            'logs'       => $logs,
            'page'       => $page,
            'totalPages' => $totalPages,
            'total'      => $total,
            'keyword'    => $keyword,
        ], 'admin');
    }
}
