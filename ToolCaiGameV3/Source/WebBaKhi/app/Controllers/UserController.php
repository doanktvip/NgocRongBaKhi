<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Core\View;
use App\Core\Session;
use App\Models\Account;
use App\Models\Player;

class UserController {
    public function profile(): void {
        $u = Auth::user();
        $players = Player::findByAccountId((int)$u['id']);

        // Parse thông tin từng nhân vật
        $parsedPlayers = [];
        foreach ($players as $p) {
            $dp = json_decode($p['data_point'] ?? '[]', true);
            $inv = json_decode($p['data_inventory'] ?? '[]', true);
            $parsedPlayers[] = [
                'id'       => $p['id'],
                'name'     => $p['name'],
                'gender'   => (int)$p['gender'],
                'gender_name' => $p['gender'] == 0 ? 'Trái Đất' : ($p['gender'] == 1 ? 'Namếc' : 'Xayda'),
                'power'    => isset($dp[1]) ? (float)$dp[1] : 0,
                'tiem_nang'=> isset($dp[2]) ? (float)$dp[2] : 0,
                'gold'     => isset($inv[0]) ? (int)$inv[0] : 0,
                'gem'      => isset($inv[1]) ? (int)$inv[1] : 0,
            ];
        }

        View::render('user.profile', [
            'title'   => 'Quản Lý Tài Khoản - ' . htmlspecialchars($u['username']),
            'user'    => $u,
            'players' => $parsedPlayers,
            'success' => Session::getFlash('success'),
            'error'   => Session::getFlash('error'),
        ]);
    }

    /**
     * Mở thành viên (Kích hoạt Active) bằng 20.000 VNĐ
     */
    public function activate(): void {
        $u = Auth::user();
        if ((int)$u['active'] === 1) {
            Session::setFlash('error', 'Tài khoản của bạn đã được kích hoạt thành viên từ trước!');
            View::redirect('/tai-khoan');
        }

        $cost = 20000;
        if ((int)$u['vnd'] < $cost) {
            Session::setFlash('error', 'Số dư không đủ! Bạn cần tối thiểu 20.000 VNĐ để mở thành viên.');
            View::redirect('/tai-khoan');
        }

        Account::updateVnd($u['id'], -$cost);
        Account::setActive($u['id'], 1);
        Session::setFlash('success', 'Mở thành viên thành công! Bạn đã có thể giao dịch và đổi thỏi vàng.');
        View::redirect('/tai-khoan');
    }

    /**
     * Đổi VNĐ sang thỏi vàng
     * Tỉ lệ ví dụ: 10.000 VNĐ = 10 thỏi vàng
     */
    public function exchangeGoldBar(): void {
        $u = Auth::user();
        $amountVnd = (int)($_POST['vnd_amount'] ?? 0);

        if ($amountVnd <= 0 || $amountVnd % 10000 !== 0) {
            Session::setFlash('error', 'Số tiền quy đổi phải là bội số của 10.000 VNĐ!');
            View::redirect('/tai-khoan');
        }

        if ((int)$u['vnd'] < $amountVnd) {
            Session::setFlash('error', 'Số dư VNĐ không đủ để quy đổi!');
            View::redirect('/tai-khoan');
        }

        $thoiVang = (int)($amountVnd / 1000); // 10k VND = 10 thỏi
        Account::updateVnd($u['id'], -$amountVnd);
        Account::updateThoiVang($u['id'], $thoiVang);

        Session::setFlash('success', "Đổi thành công {$amountVnd} VNĐ nhận {$thoiVang} thỏi vàng vào tài khoản!");
        View::redirect('/tai-khoan');
    }
}
