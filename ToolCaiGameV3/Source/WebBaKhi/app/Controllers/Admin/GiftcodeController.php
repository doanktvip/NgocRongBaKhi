<?php
namespace App\Controllers\Admin;

use App\Core\View;
use App\Core\Auth;
use App\Core\Session;
use App\Models\Giftcode;
use App\Models\AuditLog;

class GiftcodeController {
    public function index(): void {
        $page = max(1, (int)($_GET['page'] ?? 1));
        $limit = 20;
        $offset = ($page - 1) * $limit;

        $giftcodes = Giftcode::getAll($limit, $offset);
        $total = Giftcode::countAll();
        $totalPages = ceil($total / $limit);

        View::render('admin.giftcode', [
            'title'      => 'Quản Lý Giftcode - NRO Ba Khi',
            'giftcodes'  => $giftcodes,
            'page'       => $page,
            'totalPages' => $totalPages,
            'total'      => $total,
        ], 'admin');
    }

    public function create(): void {
        if (!Auth::isAdmin()) {
            Session::setFlash('error', 'Cộng tác viên không có quyền tạo giftcode!');
            redirect('/admin/giftcode');
        }

        $code = trim($_POST['code'] ?? '');
        $count = (int)($_POST['count'] ?? 100);
        $expired = trim($_POST['expired'] ?? '2030-01-01 00:00:00');

        $gold = (int)($_POST['gold'] ?? 0);
        $gem = (int)($_POST['gem'] ?? 0);
        $ruby = (int)($_POST['ruby'] ?? 0);

        if (empty($code)) {
            // Tự sinh mã 8 ký tự
            $code = strtoupper(substr(md5(uniqid(rand(), true)), 0, 8));
        }

        $detail = [
            'gold' => $gold,
            'gem'  => $gem,
            'ruby' => $ruby,
            'item' => [] // danh sách vật phẩm nếu có
        ];

        // Xử lý vật phẩm nếu có nhập
        if (!empty($_POST['item_id'])) {
            $itemId = (int)$_POST['item_id'];
            $itemQuantity = max(1, (int)($_POST['item_quantity'] ?? 1));
            $detail['item'][] = [
                'id'       => $itemId,
                'quantity' => $itemQuantity,
                'options'  => []
            ];
        }

        $ok = Giftcode::create($code, $count, $detail, $expired);
        if ($ok) {
            AuditLog::log(
                Auth::id(),
                Auth::user()['username'],
                'Tạo Giftcode',
                "Mã code: {$code}",
                "Lượt: {$count}, Vàng: {$gold}, Ngọc: {$gem}, HSD: {$expired}"
            );
            Session::setFlash('success', "Đã tạo Giftcode [{$code}] thành công!");
        } else {
            Session::setFlash('error', 'Tạo Giftcode thất bại, mã có thể đã tồn tại!');
        }

        redirect('/admin/giftcode');
    }

    public function delete(): void {
        if (!Auth::isAdmin()) {
            Session::setFlash('error', 'Cộng tác viên không có quyền xóa giftcode!');
            redirect('/admin/giftcode');
        }

        $id = (int)($_POST['id'] ?? 0);
        $code = trim($_POST['code'] ?? '');

        Giftcode::delete($id);

        AuditLog::log(
            Auth::id(),
            Auth::user()['username'],
            'Xóa Giftcode',
            "Mã: {$code} (ID: {$id})",
            "Đã xóa khỏi hệ thống"
        );

        Session::setFlash('success', "Đã xóa Giftcode thành công!");
        redirect('/admin/giftcode');
    }
}
