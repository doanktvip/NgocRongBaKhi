<?php
namespace App\Controllers\Admin;

use App\Core\View;
use App\Core\Database;
use App\Models\AuditLog;
use App\Models\Account;
use App\Models\Player;

class DashboardController {
    public function index(): void {
        // Thống kê tổng quan
        $totalAccount = Account::count('');
        $totalPlayer = Database::fetchOne("SELECT COUNT(*) as t FROM player")['t'] ?? 0;
        
        $totalNapRes = Database::fetchOne("SELECT SUM(tongnap) as t FROM account");
        $totalNap = (int)($totalNapRes['t'] ?? 0);

        $totalBanRes = Database::fetchOne("SELECT COUNT(*) as t FROM account WHERE ban = 1");
        $totalBan = (int)($totalBanRes['t'] ?? 0);

        $totalModRes = Database::fetchOne("SELECT COUNT(*) as t FROM account WHERE is_admin = 1");
        $totalMod = (int)($totalModRes['t'] ?? 0);

        $totalAdminRes = Database::fetchOne("SELECT COUNT(*) as t FROM account WHERE is_admin = 2");
        $totalAdmin = (int)($totalAdminRes['t'] ?? 0);

        // 5 thao tác admin gần nhất
        $recentLogs = AuditLog::getRecent(8);

        // 5 người chơi sức mạnh cao nhất
        $topPlayers = Player::getTopPower(5);

        View::render('admin.dashboard', [
            'title'        => 'Bảng Điều Khiển Quản Trị - NRO Ba Khi',
            'totalAccount' => $totalAccount,
            'totalPlayer'  => $totalPlayer,
            'totalNap'     => $totalNap,
            'totalBan'     => $totalBan,
            'totalMod'     => $totalMod,
            'totalAdmin'   => $totalAdmin,
            'recentLogs'   => $recentLogs,
            'topPlayers'   => $topPlayers,
        ], 'admin');
    }
}
