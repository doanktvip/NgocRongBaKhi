<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Core\Flash;
use App\Core\Session;
use App\Services\AuthService;
use App\Services\MailService;
use App\Repositories\AccountRepository;

class AuthController extends Controller
{
    private AuthService $authService;
    private AccountRepository $accountRepo;

    public function __construct()
    {
        $this->authService = new AuthService();
        $this->accountRepo = new AccountRepository();
    }

    public function showLogin(): void
    {
        if (Session::has('user_id')) {
            $this->redirect(url('/account/profile'));
            return;
        }

        $this->view('auth/login', [
            'title' => 'Đăng Nhập - Ngọc Rồng Ba Khí'
        ]);
    }

    public function login(): void
    {
        $username = trim(Request::input('username', ''));
        $password = trim(Request::input('password', ''));

        if (empty($username) || empty($password)) {
            Flash::error('Vui lòng nhập đầy đủ Tên đăng nhập và Mật khẩu.');
            $this->redirect(url('/login'));
            return;
        }

        $result = $this->authService->login($username, $password);

        if ($result['success']) {
            Flash::success($result['message']);
            $this->redirect(url('/account/profile'));
        } else {
            Flash::error($result['message']);
            $this->redirect(url('/login'));
        }
    }

    public function showRegister(): void
    {
        if (Session::has('user_id')) {
            $this->redirect(url('/account/profile'));
            return;
        }

        $ref = Request::input('ref', '');

        $this->view('auth/register', [
            'title' => 'Đăng Ký Tài Khoản Mới - Ngọc Rồng Ba Khí',
            'ref'   => $ref
        ]);
    }

    public function register(): void
    {
        $username        = strtolower(trim(Request::input('username', '')));
        $password        = trim(Request::input('password', ''));
        $passwordConfirm = trim(Request::input('password_confirmation', ''));
        $email           = trim(Request::input('email', ''));
        $refCode         = trim(Request::input('ref', ''));

        // Kiểm tra hợp lệ
        if (strlen($username) < 4 || strlen($username) > 20 || !preg_match('/^[a-z0-9_]+$/', $username)) {
            Flash::error('Tên đăng nhập phải từ 4-20 ký tự chữ thường, số hoặc dấu gạch dưới.');
            $this->redirect(url('/register'));
            return;
        }

        if (strlen($password) < 6) {
            Flash::error('Mật khẩu phải có độ dài từ 6 ký tự trở lên.');
            $this->redirect(url('/register'));
            return;
        }

        if ($password !== $passwordConfirm) {
            Flash::error('Mật khẩu xác nhận không khớp.');
            $this->redirect(url('/register'));
            return;
        }

        if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Flash::error('Địa chỉ email không đúng định dạng.');
            $this->redirect(url('/register'));
            return;
        }

        $ip = Request::ip();
        $result = $this->authService->register($username, $password, $email ?: null, $refCode ?: null, $ip);

        if ($result['success']) {
            Flash::success($result['message']);
            $this->redirect(url('/login'));
        } else {
            Flash::error($result['message']);
            $this->redirect(url('/register'));
        }
    }

    public function showForgot(): void
    {
        $this->view('auth/forgot', [
            'title' => 'Khôi Phục Mật Khẩu - Ngọc Rồng Ba Khí'
        ]);
    }

    public function forgot(): void
    {
        $username = trim(Request::input('username', ''));
        $email = trim(Request::input('email', ''));

        if (empty($username) || empty($email)) {
            Flash::error('Vui lòng điền đầy đủ tài khoản và email đã đăng ký.');
            $this->redirect(url('/forgot-password'));
            return;
        }

        $account = $this->accountRepo->findByUsername($username);
        if (!$account || strcasecmp($account['email'] ?? '', $email) !== 0) {
            Flash::error('Thông tin tài khoản hoặc email không khớp với hệ thống.');
            $this->redirect(url('/forgot-password'));
            return;
        }

        // Tạo token khôi phục
        $token = bin2hex(random_bytes(24));
        Session::set("reset_token_{$username}", [
            'token'   => $token,
            'expires' => time() + 1800 // 30 phút
        ]);

        $mailService = new MailService();
        $mailService->sendPasswordResetLink($email, $username, $token);

        Flash::success('Hệ thống đã gửi liên kết khôi phục mật khẩu vào hòm thư email của bạn.');
        $this->redirect(url('/login'));
    }

    public function logout(): void
    {
        Session::destroy();
        $this->redirect(url('/login'));
    }
}
