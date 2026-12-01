<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Flash;
use App\Core\Request;
use App\Core\Session;
use App\Core\Validator;
use App\Middlewares\RateLimitMiddleware;
use App\Models\Account;
use App\Services\AuthService;
use App\Services\CaptchaService;

class AuthController extends Controller
{
    public function showLogin(): void
    {
        $errors      = Session::get('_login_errors', []);
        $oldUsername = (string) Session::get('_login_old_username', '');
        $oldRemember = (bool) Session::get('_login_old_remember', false);

        Session::remove('_login_errors');
        Session::remove('_login_old_username');
        Session::remove('_login_old_remember');

        $showCaptcha = CaptchaService::shouldRequireForLogin();

        $this->view('auth/login', [
            'title'            => 'Đăng nhập — ' . setting('ServerName', env('APP_NAME', 'Ngọc Rồng Ba Khí')),
            'errors'           => is_array($errors) ? $errors : [],
            'oldUsername'      => $oldUsername,
            'oldRemember'      => $oldRemember,
            'showCaptcha'      => $showCaptcha,
            'turnstileSiteKey' => $showCaptcha ? CaptchaService::siteKey() : '',
            'styles'           => ['css/pages/auth.css'],
            'scripts'          => ['js/pages/auth.js'],
        ]);
    }

    public function login(): void
    {
        $username = trim((string) Request::post('username', ''));
        $password = (string) Request::post('password', '');
        $remember = Request::post('remember') === '1';

        if (CaptchaService::shouldRequireForLogin()) {
            $cfToken = Request::post('cf-turnstile-response');
            if (!CaptchaService::verify(is_string($cfToken) ? $cfToken : null)) {
                Session::set('_login_old_username', $username);
                Session::set('_login_old_remember', $remember);
                Flash::error('Vui lòng hoàn thành xác minh bảo mật trước khi đăng nhập.');
                $this->redirect('/login');
                return;
            }
        }

        $validator = Validator::make(
            ['username' => $username, 'password' => $password],
            [
                'username' => 'required|min:3|max:20|alpha_num',
                'password' => 'required|min:1|max:100',
            ],
            [
                'username' => 'Tên đăng nhập',
                'password' => 'Mật khẩu',
            ]
        );

        if ($validator->fails()) {
            Session::set('_login_errors', $validator->errors());
            Session::set('_login_old_username', $username);
            Session::set('_login_old_remember', $remember);
            $this->redirect('/login');
            return;
        }

        $account = Account::findByUsername($username);
        if (!$account || !AuthService::verifyPassword($password, (string) $account['password'])) {
            CaptchaService::recordLoginFail();
            Session::set('_login_old_username', $username);
            Session::set('_login_old_remember', $remember);
            Flash::error('Tên đăng nhập hoặc mật khẩu không chính xác.');
            $this->redirect('/login');
            return;
        }

        if ((int) $account['ban'] === 1) {
            Session::set('_login_old_username', $username);
            Flash::error('Tài khoản của bạn đang bị khóa. Vui lòng liên hệ Quản trị viên.');
            $this->redirect('/login');
            return;
        }

        RateLimitMiddleware::clearLoginLimit($username);
        CaptchaService::clearLoginFails();
        AuthService::loginAccount($account, $remember);

        Flash::success('Đăng nhập thành công! Chào mừng ' . $account['username'] . '.');
        $this->redirect('/');
    }

    public function logout(): void
    {
        AuthService::logout();
        Flash::success('Bạn đã đăng xuất khỏi hệ thống.');
        $this->redirect('/');
    }
}