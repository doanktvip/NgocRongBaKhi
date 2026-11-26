<?php
namespace App\Controllers\Admin;

use App\Core\View;
use App\Core\Auth;
use App\Core\Session;
use App\Models\Player;
use App\Models\AuditLog;

class PlayerController {
    public function index(): void {
        $page = max(1, (int)($_GET['page'] ?? 1));
        $limit = 20;
        $offset = ($page - 1) * $limit;
        $keyword = trim($_GET['q'] ?? '');

        $players = Player::getList($limit, $offset, $keyword);
        $total = Player::count($keyword);
        $totalPages = ceil($total / $limit);

        View::render('admin.players', [
            'title'      => 'Quản Lý Nhân Vật - NRO Ba Khi',
            'players'    => $players,
            'page'       => $page,
            'totalPages' => $totalPages,
            'total'      => $total,
            'keyword'    => $keyword,
        ], 'admin');
    }

    public function detail(): void {
        $id = (int)($_GET['id'] ?? 0);
        $player = Player::findById($id);

        if (!$player) {
            Session::setFlash('error', 'Không tìm thấy nhân vật!');
            redirect('/admin/players');
        }

        $isOnline = Player::isOnline($id);

        // Parse vật phẩm trên người và hành trang kèm Icon hình ảnh
        $bodyItems = Player::parseItems($player['items_body'] ?? '');
        $bagItems = Player::parseItems($player['items_bag'] ?? '');
        $boxItems = Player::parseItems($player['items_box'] ?? '');

        View::render('admin.player_detail', [
            'title'     => "Chi Tiết Nhân Vật: {$player['name']} - NRO Ba Khi",
            'player'    => $player,
            'isOnline'  => $isOnline,
            'bodyItems' => $bodyItems,
            'bagItems'  => $bagItems,
            'boxItems'  => $boxItems,
        ], 'admin');
    }

    public function update(): void {
        // Chỉ Super Admin mới được sửa chỉ số nhân vật
        if (!Auth::isAdmin()) {
            Session::setFlash('error', 'Cộng tác viên (CTV) chỉ có quyền tra cứu, không có quyền sửa chỉ số nhân vật!');
            redirect('/admin/players');
        }

        $id = (int)($_POST['id'] ?? 0);
        $player = Player::findById($id);

        if (!$player) {
            Session::setFlash('error', 'Không tìm thấy nhân vật!');
            redirect('/admin/players');
        }

        // CHỐT CHẶN BẢO VỆ RAM (Điều 16 GEMINI.md): Kiểm tra trạng thái Online
        if (Player::isOnline($id)) {
            Session::setFlash('error', 'CẢNH BÁO BẢO VỆ DỮ LIỆU: Nhân vật đang ONLINE trong Game! Vui lòng yêu cầu người chơi thoát game trước khi chỉnh sửa để tránh bị RAM Server ghi đè mất dữ liệu.');
            redirect("/admin/players/detail?id={$id}");
        }

        $power = (int)($_POST['power'] ?? $player['power']);
        $tiemNang = (int)($_POST['tiem_nang'] ?? 0);
        $hpg = (int)($_POST['hpg'] ?? 2000);
        $mpg = (int)($_POST['mpg'] ?? 2000);
        $dameg = (int)($_POST['dameg'] ?? 100);

        $gold = (int)($_POST['gold'] ?? $player['gold']);
        $gem = (int)($_POST['gem'] ?? $player['gem']);
        $ruby = (int)($_POST['ruby'] ?? $player['ruby']);

        // Cập nhật điểm data_point
        $dataPoint = $player['data_point_raw'] ?? [];
        if (count($dataPoint) >= 14) {
            $dataPoint[1] = $power;
            $dataPoint[2] = $tiemNang;
            $dataPoint[5] = $hpg;
            $dataPoint[6] = $mpg;
            $dataPoint[7] = $dameg;
        }
        Player::updateDataPoint($id, $dataPoint);

        // Cập nhật tiền tệ data_inventory
        $dataInventory = $player['data_inventory_raw'] ?? [0, 0, 0, 0, 0];
        if (count($dataInventory) >= 3) {
            $dataInventory[0] = $gold;
            $dataInventory[1] = $gem;
            $dataInventory[2] = $ruby;
        }
        Player::updateDataInventory($id, $dataInventory);

        AuditLog::log(
            Auth::id(),
            Auth::user()['username'],
            'Chỉnh sửa nhân vật',
            "Nhân vật: {$player['name']} (ID: {$id})",
            "Chỉ số mới: SM: {$power}, TN: {$tiemNang}, HP: {$hpg}, KI: {$mpg}, SD: {$dameg}, Vàng: {$gold}, Ngọc: {$gem}, Ruby: {$ruby}"
        );

        Session::setFlash('success', "Đã cập nhật chỉ số nhân vật {$player['name']} thành công!");
        redirect("/admin/players/detail?id={$id}");
    }
}
