<?php
namespace App\Controllers\Admin;

use App\Core\View;
use App\Core\Auth;
use App\Core\Session;
use App\Models\Account;
use App\Models\AuditLog;

class AccountController {
    public function index(): void {
        $page = max(1, (int)($_GET['page'] ?? 1));
        $limit = 20;
        $offset = ($page - 1) * $limit;
        $keyword = trim($_GET['q'] ?? '');

        $accounts = Account::getList($limit, $offset, $keyword);
        $total = Account::count($keyword);
        $totalPages = ceil($total / $limit);

        View::render('admin.accounts', [
            'title'      => 'Quản Lý Tài Khoản - NRO Ba Khi',
            'accounts'   => $accounts,
            'page'       => $page,
            'totalPages' => $totalPages,
            'total'      => $total,
            'keyword'    => $keyword,
        ], 'admin');
    }

    public function toggleBan(): void {
        if (!Auth::isAdmin()) {
            Session::setFlash('error', 'Cộng tác viên không có quyền khóa/mở khóa tài khoản!');
            redirect('/admin/accounts');
        }

        $id = (int)($_POST['id'] ?? 0);
        $ban = (int)($_POST['ban'] ?? 0);

        $acc = Account::findById($id);
        if (!$acc) {
            Session::setFlash('error', 'Tài khoản không tồn tại!');
            redirect('/admin/accounts');
        }

        // Không được ban Super Admin
        if ((int)$acc['is_admin'] === 2) {
            Session::setFlash('error', 'Không thể thao tác trên tài khoản Super Admin!');
            redirect('/admin/accounts');
        }

        $newBan = ($ban === 1) ? 1 : 0;
        Account::updateBanStatus($id, $newBan);

        $action = ($newBan === 1) ? 'Khóa tài khoản' : 'Mở khóa tài khoản';
        AuditLog::log(
            Auth::id(),
            Auth::user()['username'],
            $action,
            "Tài khoản: {$acc['username']} (ID: {$id})",
            "Trạng thái ban chuyển thành: {$newBan}"
        );

        Session::setFlash('success', "Đã {$action} {$acc['username']} thành công!");
        redirect('/admin/accounts');
    }

    public function setRole(): void {
        if (!Auth::isAdmin()) {
            Session::setFlash('error', 'Chỉ Super Admin mới có quyền phân quyền vai trò!');
            redirect('/admin/accounts');
        }

        $id = (int)($_POST['id'] ?? 0);
        $role = (int)($_POST['role'] ?? 0);

        if ($id === Auth::id()) {
            Session::setFlash('error', 'Bạn không thể tự thay đổi vai trò của chính mình!');
            redirect('/admin/accounts');
        }

        $acc = Account::findById($id);
        if (!$acc) {
            Session::setFlash('error', 'Tài khoản không tồn tại!');
            redirect('/admin/accounts');
        }

        Account::updateAdminRole($id, $role);

        $roleText = match ($role) {
            1 => 'Cộng tác viên (CTV)',
            2 => 'Super Admin',
            default => 'Người chơi'
        };

        AuditLog::log(
            Auth::id(),
            Auth::user()['username'],
            'Phân quyền tài khoản',
            "Tài khoản: {$acc['username']} (ID: {$id})",
            "Cấp quyền: {$roleText} (is_admin = {$role})"
        );

        Session::setFlash('success', "Đã phân quyền {$roleText} cho tài khoản {$acc['username']}!");
        redirect('/admin/accounts');
    }

    public function addMoney(): void {
        if (!Auth::isAdmin()) {
            Session::setFlash('error', 'Cộng tác viên không có quyền nạp tiền hoặc thỏi vàng!');
            redirect('/admin/accounts');
        }

        $id = (int)($_POST['id'] ?? 0);
        $vnd = (int)($_POST['vnd'] ?? 0);
        $goldBar = (int)($_POST['gold_bar'] ?? 0);
        $tongnap = (int)($_POST['tongnap'] ?? 0);

        $acc = Account::findById($id);
        if (!$acc) {
            Session::setFlash('error', 'Tài khoản không tồn tại!');
            redirect('/admin/accounts');
        }

        Account::addMoneyAndGoldBar($id, $vnd, $goldBar, $tongnap);

        AuditLog::log(
            Auth::id(),
            Auth::user()['username'],
            'Cộng tiền / Thỏi vàng',
            "Tài khoản: {$acc['username']} (ID: {$id})",
            "Cộng: +{$vnd} VNĐ, +{$goldBar} Thỏi vàng, +{$tongnap} Tổng nạp"
        );

        Session::setFlash('success', "Đã nạp tiền cho {$acc['username']} thành công!");
        redirect('/admin/accounts');
    }
}
