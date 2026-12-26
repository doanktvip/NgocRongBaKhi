<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Flash;
use App\Core\Request;
use App\Core\Session;
use App\Core\Validator;
use App\Middlewares\RateLimitMiddleware;
use App\Repositories\AccountRepository;
use App\Services\AuthService;
use App\Services\CaptchaService;
use PDOException;

class AuthController extends Controller
{
    public function showLogin(): void
    {
        $redirect = self::sanitizeRedirect((string) Request::query('redirect', ''));
        if ($redirect !== null) {
            Session::set('_login_redirect', $redirect);
        }
        $errors      = Session::get('_login_errors', []);
        $oldUsername = (string) Session::get('_login_old_username', '');
        $oldRemember = (bool) Session::get('_login_old_remember', false);

        Session::remove('_login_errors');
        Session::remove('_login_old_username');
        Session::remove('_login_old_remember');

        $showCaptcha = CaptchaService::shouldRequireForLogin();

        $this->view('auth/login', [
            'title'            => 'Đăng nhập',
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

        $account = AccountRepository::findByUsername($username);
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

        if (AuthService::needsRehash((string) $account['password'])) {
            AccountRepository::updatePassword((int) $account['id'], AuthService::hashPassword($password));
        }

        RateLimitMiddleware::clearLoginLimit($username);
        CaptchaService::clearLoginFails();
        AuthService::loginAccount($account, $remember);

        $postRedirect = self::sanitizeRedirect((string) Request::post('redirect', ''));
        $sessRedirect = self::sanitizeRedirect((string) Session::get('_login_redirect', ''));
        Session::remove('_login_redirect');
        $redirect = $postRedirect ?? $sessRedirect ?? '/';

        Flash::success('Đăng nhập thành công! Chào mừng ' . $account['username'] . '.');
        $this->redirect($redirect);
    }

    public static function sanitizeRedirect(string $redirect): ?string
    {
        $redirect = trim($redirect);
        if (
            $redirect === ''
            || !str_starts_with($redirect, '/')
            || str_starts_with($redirect, '//')
            || str_contains($redirect, '\\')
            || preg_match('/[\x00-\x1F\x7F]/', $redirect) === 1
        ) {
            return null;
        }

        return $redirect;
    }

    public function showRegister(): void
    {
        $errors      = Session::get('_register_errors', []);
        $oldUsername = (string) Session::get('_register_old_username', '');
        $oldEmail    = (string) Session::get('_register_old_email', '');

        Session::remove('_register_errors');
        Session::remove('_register_old_username');
        Session::remove('_register_old_email');

        $showCaptcha = CaptchaService::isEnabled();

        $this->view('auth/register', [
            'title'            => 'Đăng ký',
            'errors'           => is_array($errors) ? $errors : [],
            'oldUsername'      => $oldUsername,
            'oldEmail'         => $oldEmail,
            'showCaptcha'      => $showCaptcha,
            'turnstileSiteKey' => $showCaptcha ? CaptchaService::siteKey() : '',
            'styles'           => ['css/pages/auth.css'],
            'scripts'          => ['js/pages/auth.js'],
        ]);
    }

    public function register(): void
    {
        $username        = strtolower(trim((string) Request::post('username', '')));
        $email           = strtolower(trim((string) Request::post('email', '')));
        $password        = (string) Request::post('password', '');
        $passwordConfirm = (string) Request::post('password_confirmation', '');

        if (CaptchaService::isEnabled()) {
            $cfToken = Request::post('cf-turnstile-response');
            if (!CaptchaService::verify(is_string($cfToken) ? $cfToken : null)) {
                Session::set('_register_old_username', $username);
                Session::set('_register_old_email', $email);
                Flash::error('Vui lòng hoàn thành xác minh bảo mật trước khi đăng ký.');
                $this->redirect('/register');
                return;
            }
        }

        $validator = Validator::make(
            [
                'username'              => $username,
                'email'                 => $email,
                'password'              => $password,
                'password_confirmation' => $passwordConfirm,
            ],
            [
                'username' => 'required|min:4|max:20|alpha_num',
                'email'    => 'required|email|max:255',
                'password' => 'required|min:6|max:50|confirmed',
            ],
            [
                'username' => 'Tên đăng nhập',
                'email'    => 'Email',
                'password' => 'Mật khẩu',
            ]
        );

        if ($validator->passes()) {
            if (AuthService::isReservedUsername($username)) {
                $validator->addError('username', 'Tên đăng nhập này thuộc hệ thống hoặc bị cấm sử dụng.');
            }
            if (AuthService::isWeakPassword($password, $username)) {
                $validator->addError('password', 'Mật khẩu quá yếu, vui lòng chọn mật khẩu khác.');
            }
            if (AccountRepository::existsByUsername($username)) {
                $validator->addError('username', 'Tên đăng nhập này đã có người sử dụng.');
            }
            if (AccountRepository::existsByEmail($email)) {
                $validator->addError('email', 'Địa chỉ email này đã được đăng ký cho tài khoản khác.');
            }
        }

        if ($validator->fails()) {
            Session::set('_register_errors', $validator->errors());
            Session::set('_register_old_username', $username);
            Session::set('_register_old_email', $email);
            $this->redirect('/register');
            return;
        }

        try {
            $newId = AccountRepository::create($username, AuthService::hashPassword($password), $email, Request::ip());
        } catch (PDOException $e) {
            if ((string) $e->getCode() === '23000') {
                $errors = [];
                if (AccountRepository::existsByUsername($username)) {
                    $errors['username'] = ['Tên đăng nhập này đã có người sử dụng.'];
                }
                if (AccountRepository::existsByEmail($email)) {
                    $errors['email'] = ['Địa chỉ email này đã được sử dụng.'];
                }
                if ($errors === []) {
                    $errors['username'] = ['Tên đăng nhập hoặc email đã được sử dụng.'];
                }
                Session::set('_register_errors', $errors);
                Session::set('_register_old_username', $username);
                Session::set('_register_old_email', $email);
                $this->redirect('/register');
                return;
            }
            throw $e;
        }

        $account = AccountRepository::findById($newId);
        if ($account) {
            AuthService::loginAccount($account, false);
            Flash::success('Đăng ký tài khoản thành công! Chào mừng ' . $account['username'] . '.');
            $this->redirect('/');
            return;
        }

        Flash::success('Đăng ký tài khoản thành công! Vui lòng đăng nhập.');
        $this->redirect('/login');
    }

    public function logout(): void
    {
        AuthService::logout();
        Flash::success('Bạn đã đăng xuất khỏi hệ thống.');
        $this->redirect('/');
    }
}
