<?php
namespace App\Controllers;

use App\Core\View;
use App\Models\Player;
use App\Models\Account;

class HomeController {
    public function index(): void {
        View::render('user.home', [
            'title' => 'Ngọc Rồng Ba Khi - Server Chuẩn 2D Hay Nhất',
        ]);
    }

    public function ranking(): void {
        $topPower = Player::getTopPower(20);

        // Top nạp
        $topNap = Account::getList(20, 0, '', null);
        // Lọc tài khoản admin test
        $topNap = array_filter($topNap, fn($a) => (int)$a['is_admin'] === 0);
        usort($topNap, fn($a, $b) => $b['tongnap'] <=> $a['tongnap']);
        $topNap = array_slice($topNap, 0, 20);

        View::render('user.ranking', [
            'title'    => 'Bảng Xếp Hạng - Ngọc Rồng Ba Khi',
            'topPower' => $topPower,
            'topNap'   => $topNap,
        ]);
    }

    public function download(): void {
        View::render('user.download', [
            'title' => 'Tải Game Ngọc Rồng Ba Khi (Android, PC)',
        ]);
    }
}
