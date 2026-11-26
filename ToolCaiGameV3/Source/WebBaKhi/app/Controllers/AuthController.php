<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Core\View;
use App\Core\Session;
use App\Models\Account;

class AuthController {
    public function showLogin(): void {
        if (Auth::check()) {
            View::redirect('/tai-khoan');
        }
        View::render('user.login', [
            'title' => 'Đăng Nhập - Ngọc Rồng Ba Khi',
            'error' => Session::getFlash('error'),
            'success' => Session::getFlash('success'),
        ]);
    }

    public function login(): void {
        $username = trim($_POST['username'] ?? '');
        $password = trim($_POST['password'] ?? '');

        if (empty($username) || empty($password)) {
            Session::setFlash('error', 'Vui lòng nhập đầy đủ tên đăng nhập và mật khẩu!');
            View::redirect('/dang-nhap');
        }

        $acc = Account::findByUsername($username);
        if (!$acc) {
            Session::setFlash('error', 'Tài khoản không tồn tại!');
            View::redirect('/dang-nhap');
        }

        if ((int)$acc['ban'] === 1) {
            Session::setFlash('error', 'Tài khoản này đang bị khóa vi phạm quy định!');
            View::redirect('/dang-nhap');
        }

        if (!Auth::verifyPassword($password, $acc['password'])) {
            Session::setFlash('error', 'Mật khẩu không chính xác!');
            View::redirect('/dang-nhap');
        }

        // Đăng nhập thành công
        Auth::login($acc);
        Session::setFlash('success', 'Đăng nhập thành công! Chào mừng bạn trở lại.');

        if (Auth::isMod()) {
            View::redirect('/admin');
        } else {
            View::redirect('/tai-khoan');
        }
    }

    public function showRegister(): void {
        if (Auth::check()) {
            View::redirect('/tai-khoan');
        }
        View::render('user.register', [
            'title' => 'Đăng Ký Tài Khoản - Ngọc Rồng Ba Khi',
            'error' => Session::getFlash('error'),
            'success' => Session::getFlash('success'),
        ]);
    }

    public function register(): void {
        $username = trim($_POST['username'] ?? '');
        $password = trim($_POST['password'] ?? '');
        $repass   = trim($_POST['repass'] ?? '');

        if (empty($username) || empty($password)) {
            Session::setFlash('error', 'Vui lòng nhập đầy đủ thông tin!');
            View::redirect('/dang-ky');
        }

        if (strlen($username) < 4 || strlen($username) > 20) {
            Session::setFlash('error', 'Tên đăng nhập phải từ 4 đến 20 ký tự!');
            View::redirect('/dang-ky');
        }

        if (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
            Session::setFlash('error', 'Tên đăng nhập chỉ được chứa chữ cái, số và dấu gạch dưới!');
            View::redirect('/dang-ky');
        }

        if ($password !== $repass) {
            Session::setFlash('error', 'Mật khẩu xác nhận không khớp!');
            View::redirect('/dang-ky');
        }

        if (Account::findByUsername($username)) {
            Session::setFlash('error', 'Tên tài khoản này đã được sử dụng!');
            View::redirect('/dang-ky');
        }

        // Đăng ký mới
        $newId = Account::create($username, $password);
        if ($newId > 0) {
            Session::setFlash('success', 'Đăng ký tài khoản thành công! Vui lòng đăng nhập.');
            View::redirect('/dang-nhap');
        } else {
            Session::setFlash('error', 'Đã xảy ra lỗi khi tạo tài khoản, vui lòng thử lại.');
            View::redirect('/dang-ky');
        }
    }

    public function logout(): void {
        Auth::logout();
        Session::setFlash('success', 'Bạn đã đăng xuất thành công.');
        View::redirect('/dang-nhap');
    }

    public function changePassword(): void {
        if (!Auth::check()) {
            View::redirect('/dang-nhap');
        }
        $oldPass = trim($_POST['old_password'] ?? '');
        $newPass = trim($_POST['new_password'] ?? '');
        $rePass  = trim($_POST['re_password'] ?? '');

        $u = Auth::user();
        if (!Auth::verifyPassword($oldPass, $u['password'])) {
            Session::setFlash('error', 'Mật khẩu hiện tại không chính xác!');
            View::redirect('/tai-khoan');
        }

        if (strlen($newPass) < 6) {
            Session::setFlash('error', 'Mật khẩu mới phải từ 6 ký tự trở lên!');
            View::redirect('/tai-khoan');
        }

        if ($newPass !== $rePass) {
            Session::setFlash('error', 'Xác nhận mật khẩu mới không khớp!');
            View::redirect('/tai-khoan');
        }

        Account::updatePassword($u['id'], $newPass);
        Session::setFlash('success', 'Đổi mật khẩu thành công!');
        View::redirect('/tai-khoan');
    }
}
