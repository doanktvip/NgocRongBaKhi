<?php

namespace App\Controllers;

use App\Repositories\AccountRepo;

class AuthController
{
    private AccountRepo $accountRepo;

    public function __construct()
    {
        $this->accountRepo = new AccountRepo();
    }

    public function showLogin(): void
    {
        $error = $_SESSION['flash_error'] ?? null;
        $success = $_SESSION['flash_success'] ?? null;
        unset($_SESSION['flash_error'], $_SESSION['flash_success']);

        $viewFile = dirname(__DIR__) . '/Views/auth/login.php';
        $layoutFile = dirname(__DIR__) . '/Views/layouts/main.php';

        ob_start();
        require $viewFile;
        $content = ob_get_clean();

        $pageTitle = "Đăng Nhập - Ngọc Rồng Ba Khi";
        require $layoutFile;
    }

    public function login(): void
    {
        $username = trim($_POST['username'] ?? '');
        $password = trim($_POST['password'] ?? '');

        if ($username === '' || $password === '') {
            $_SESSION['flash_error'] = "Vui lòng nhập tài khoản và mật khẩu.";
            header('Location: /auth/login');
            exit();
        }

        $account = $this->accountRepo->findByUsername($username);
        if (!$account || $account['password'] !== $password) {
            $_SESSION['flash_error'] = "Tài khoản hoặc mật khẩu không chính xác.";
            header('Location: /auth/login');
            exit();
        }

        if (!empty($account['ban']) && $account['ban'] == 1) {
            $_SESSION['flash_error'] = "Tài khoản của bạn đang bị khóa!";
            header('Location: /auth/login');
            exit();
        }

        $_SESSION['user_id'] = $account['id'];
        $_SESSION['username'] = $account['username'];
        $_SESSION['is_admin'] = $account['is_admin'];

        header('Location: /');
        exit();
    }

    public function showRegister(): void
    {
        $error = $_SESSION['flash_error'] ?? null;
        $success = $_SESSION['flash_success'] ?? null;
        unset($_SESSION['flash_error'], $_SESSION['flash_success']);

        $viewFile = dirname(__DIR__) . '/Views/auth/register.php';
        $layoutFile = dirname(__DIR__) . '/Views/layouts/main.php';

        ob_start();
        require $viewFile;
        $content = ob_get_clean();

        $pageTitle = "Đăng Ký - Ngọc Rồng Ba Khi";
        require $layoutFile;
    }

    public function register(): void
    {
        $username = trim($_POST['username'] ?? '');
        $password = trim($_POST['password'] ?? '');
        $repassword = trim($_POST['repassword'] ?? '');

        if ($username === '' || $password === '' || $repassword === '') {
            $_SESSION['flash_error'] = "Vui lòng điền đầy đủ các trường.";
            header('Location: /auth/register');
            exit();
        }

        if ($password !== $repassword) {
            $_SESSION['flash_error'] = "Mật khẩu xác nhận không trùng khớp.";
            header('Location: /auth/register');
            exit();
        }

        if (strlen($username) < 4 || strlen($username) > 20) {
            $_SESSION['flash_error'] = "Tên tài khoản từ 4 đến 20 ký tự.";
            header('Location: /auth/register');
            exit();
        }

        $existing = $this->accountRepo->findByUsername($username);
        if ($existing) {
            $_SESSION['flash_error'] = "Tài khoản này đã tồn tại.";
            header('Location: /auth/register');
            exit();
        }

        $ok = $this->accountRepo->create($username, $password);
        if ($ok) {
            $_SESSION['flash_success'] = "Đăng ký thành công! Hãy đăng nhập ngay.";
            header('Location: /auth/login');
        } else {
            $_SESSION['flash_error'] = "Có lỗi xảy ra trong quá trình đăng ký.";
            header('Location: /auth/register');
        }
        exit();
    }

    public function logout(): void
    {
        unset($_SESSION['user_id'], $_SESSION['username'], $_SESSION['is_admin']);
        session_destroy();
        header('Location: /');
        exit();
    }
}
