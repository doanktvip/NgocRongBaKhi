<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Flash;
use App\Core\Request;
use App\Core\Session;
use App\Core\Validator;
use App\Core\View;
use App\Middlewares\RateLimitMiddleware;
use App\Repositories\AccountRepository;
use App\Services\AuthService;
use App\Services\CaptchaService;
use App\Services\MailService;
use PDOException;

class AuthController extends Controller
{
    public function showLogin(): void
    {
        $redirect = (string) Request::query('redirect', '');
        if ($redirect !== '' && str_starts_with($redirect, '/') && !str_starts_with($redirect, '//')) {
            $_SESSION['_login_redirect'] = $redirect;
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

        $redirect = (string) ($_SESSION['_login_redirect'] ?? '/');
        unset($_SESSION['_login_redirect']);
        if (!str_starts_with($redirect, '/') || str_starts_with($redirect, '//')) {
            $redirect = '/';
        }

        Flash::success('Đăng nhập thành công! Chào mừng ' . $account['username'] . '.');
        $this->redirect($redirect);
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

    public function showForgotPassword(): void
    {
        $showCaptcha = CaptchaService::isEnabled();

        $this->view('auth/forgot_password', [
            'title'            => 'Quên mật khẩu',
            'showCaptcha'      => $showCaptcha,
            'turnstileSiteKey' => $showCaptcha ? CaptchaService::siteKey() : '',
            'styles'           => ['css/pages/auth.css'],
            'scripts'          => ['js/pages/auth.js'],
        ]);
    }

    public function forgotPassword(): void
    {
        if (CaptchaService::isEnabled()) {
            $cfToken = Request::post('cf-turnstile-response');
            if (!CaptchaService::verify(is_string($cfToken) ? $cfToken : null)) {
                Flash::error('Vui lòng hoàn thành xác minh bảo mật trước khi gửi yêu cầu.');
                $this->redirect('/forgot-password');
                return;
            }
        }

        $email = strtolower(trim((string) Request::post('email', '')));
        $validator = Validator::make(
            ['email' => $email],
            ['email' => 'required|email|max:255'],
            ['email' => 'Email']
        );

        if ($validator->fails()) {
            Flash::error($validator->first('email') ?? 'Email không hợp lệ.');
            $this->redirect('/forgot-password');
            return;
        }

        $account = AccountRepository::findByEmail($email);
        if ($account && (int) $account['ban'] === 0) {
            $accountId = (int) $account['id'];
            $rawToken  = bin2hex(random_bytes(32));
            $ttlSec    = max(300, (int) config('auth.reset_ttl_sec', 1800));
            $expiresAt = time() + $ttlSec;
            $payload   = hash('sha256', $rawToken) . '|' . $expiresAt . '|0';
            AccountRepository::updateResetToken($accountId, $payload);

            $baseUrl   = rtrim((string) env('APP_URL', 'http://localhost'), '/');
            $resetUrl  = $baseUrl . '/reset-password/confirm'
                . '?uid=' . $accountId
                . '&token=' . urlencode($rawToken);
            $cancelUrl = $baseUrl . '/reset-password/cancel'
                . '?uid=' . $accountId
                . '&token=' . urlencode($rawToken);

            $brand = (string) setting('ServerName', config('brand.name', 'Ngọc Rồng Bá Khí'));
            $minutes = (int) round($ttlSec / 60);

            ob_start();
            View::render('emails/reset_password', [
                'brand'     => $brand,
                'username'  => $account['username'],
                'resetUrl'  => $resetUrl,
                'cancelUrl' => $cancelUrl,
                'minutes'   => $minutes,
            ], null);
            $body = (string) ob_get_clean();

            $sent = MailService::send($email, "Khôi phục mật khẩu — {$brand}", $body);
            if (!$sent) {
                AccountRepository::updateResetToken($accountId, null);
                $_SESSION['_reset_watch'] = [
                    'uid'   => 0,
                    'token' => '',
                    'email' => $email,
                ];
            } else {
                $_SESSION['_reset_watch'] = [
                    'uid'   => $accountId,
                    'token' => $rawToken,
                    'email' => $email,
                ];
            }
        } else {
            $_SESSION['_reset_watch'] = [
                'uid'   => 0,
                'token' => '',
                'email' => $email,
            ];
        }

        $this->redirect('/forgot-password/waiting');
    }

    public function showForgotWaiting(): void
    {
        $watch = $_SESSION['_reset_watch'] ?? null;
        if (!is_array($watch) || empty($watch['email'])) {
            $this->redirect('/forgot-password');
            return;
        }

        $this->view('auth/forgot_waiting', [
            'title'  => 'Chờ xác nhận email',
            'email'  => (string) $watch['email'],
            'styles' => ['css/pages/auth.css'],
        ]);
    }

    public function forgotStatus(): void
    {
        header('Content-Type: application/json; charset=UTF-8');

        $watch = $_SESSION['_reset_watch'] ?? null;
        if (!is_array($watch) || empty($watch['uid']) || empty($watch['token'])) {
            echo json_encode(['confirmed' => false, 'expired' => false]);
            return;
        }

        $uid   = (int) $watch['uid'];
        $token = (string) $watch['token'];
        $account = AccountRepository::findResetCandidateById($uid);
        $stored  = (string) ($account['newpass'] ?? '');

        if (!$account || !str_contains($stored, '|')) {
            echo json_encode(['confirmed' => false, 'expired' => true]);
            return;
        }

        [$expectedHash, $expiresAtStr, $confirmedFlag] = array_pad(explode('|', $stored, 3), 3, '0');
        if ((int) $expiresAtStr < time() || !hash_equals($expectedHash, hash('sha256', $token))) {
            echo json_encode(['confirmed' => false, 'expired' => true]);
            return;
        }

        if ($confirmedFlag === '1') {
            unset($_SESSION['_reset_watch']);
            echo json_encode([
                'confirmed' => true,
                'redirect'  => url('/reset-password') . '?uid=' . $uid . '&token=' . urlencode($token),
            ]);
            return;
        }

        echo json_encode(['confirmed' => false, 'expired' => false]);
    }

    public function confirmResetPassword(): void
    {
        if (!headers_sent()) {
            header('Referrer-Policy: no-referrer');
        }

        $uid   = (string) Request::query('uid', '');
        $token = (string) Request::query('token', '');

        if (!ctype_digit($uid) || strlen($token) !== 64 || !ctype_xdigit($token)) {
            Flash::error('Liên kết đặt lại mật khẩu không hợp lệ.');
            $this->redirect('/login');
            return;
        }

        $account = AccountRepository::findResetCandidateById((int) $uid);
        $stored  = (string) ($account['newpass'] ?? '');
        if (!$account || (int) $account['ban'] === 1 || !str_contains($stored, '|')) {
            Flash::error('Liên kết đặt lại mật khẩu không hợp lệ hoặc đã hết hạn.');
            $this->redirect('/forgot-password');
            return;
        }

        [$expectedHash, $expiresAtStr] = array_pad(explode('|', $stored, 3), 3, '0');
        if ((int) $expiresAtStr < time() || !hash_equals($expectedHash, hash('sha256', $token))) {
            Flash::error('Liên kết đặt lại mật khẩu đã hết hạn hoặc không chính xác.');
            $this->redirect('/forgot-password');
            return;
        }

        $this->view('auth/reset_confirm_prompt', [
            'title'  => 'Xác nhận đặt lại mật khẩu',
            'uid'    => (int) $uid,
            'token'  => $token,
            'styles' => ['css/pages/auth.css'],
        ]);
    }

    public function processConfirmResetPassword(): void
    {
        if (!headers_sent()) {
            header('Referrer-Policy: no-referrer');
        }

        $uid   = (string) Request::post('uid', '');
        $token = (string) Request::post('token', '');

        if (!ctype_digit($uid) || strlen($token) !== 64 || !ctype_xdigit($token)) {
            Flash::error('Liên kết đặt lại mật khẩu không hợp lệ.');
            $this->redirect('/login');
            return;
        }

        $account = AccountRepository::findResetCandidateById((int) $uid);
        $stored  = (string) ($account['newpass'] ?? '');
        if (!$account || (int) $account['ban'] === 1 || !str_contains($stored, '|')) {
            Flash::error('Liên kết đặt lại mật khẩu không hợp lệ hoặc đã hết hạn.');
            $this->redirect('/forgot-password');
            return;
        }

        [$expectedHash, $expiresAtStr] = array_pad(explode('|', $stored, 3), 3, '0');
        if ((int) $expiresAtStr < time() || !hash_equals($expectedHash, hash('sha256', $token))) {
            Flash::error('Liên kết đặt lại mật khẩu đã hết hạn hoặc không chính xác.');
            $this->redirect('/forgot-password');
            return;
        }

        AccountRepository::updateResetToken((int) $uid, $expectedHash . '|' . $expiresAtStr . '|1');

        $directUrl = url('/reset-password') . '?uid=' . (int) $uid . '&token=' . urlencode($token);

        $this->view('auth/reset_confirmed', [
            'title'     => 'Đã xác nhận yêu cầu',
            'directUrl' => $directUrl,
            'styles'    => ['css/pages/auth.css'],
        ]);
    }

    public function showCancelResetPassword(): void
    {
        if (!headers_sent()) {
            header('Referrer-Policy: no-referrer');
        }

        $uid   = (string) Request::query('uid', '');
        $token = (string) Request::query('token', '');
        if (!ctype_digit($uid) || strlen($token) !== 64 || !ctype_xdigit($token)) {
            Flash::error('Liên kết hủy yêu cầu không hợp lệ.');
            $this->redirect('/');
            return;
        }

        $account = AccountRepository::findResetCandidateById((int) $uid);
        $stored  = (string) ($account['newpass'] ?? '');
        if (!$account || !str_contains($stored, '|')) {
            Flash::error('Yêu cầu đặt lại mật khẩu không tồn tại hoặc đã hết hạn.');
            $this->redirect('/');
            return;
        }

        [$expectedHash] = array_pad(explode('|', $stored, 3), 3, '0');
        if (!hash_equals($expectedHash, hash('sha256', $token))) {
            Flash::error('Liên kết hủy yêu cầu không chính xác.');
            $this->redirect('/');
            return;
        }

        $this->view('auth/reset_cancel_prompt', [
            'title'     => 'Hủy yêu cầu đặt lại mật khẩu',
            'heading'   => 'Hủy yêu cầu đặt lại mật khẩu',
            'sub'       => 'Nhấn nút bên dưới để hủy ngay yêu cầu đặt lại mật khẩu này.',
            'actionUrl' => url('/reset-password/cancel'),
            'uid'       => (int) $uid,
            'token'     => $token,
            'styles'    => ['css/pages/auth.css'],
        ]);
    }

    public function processCancelResetPassword(): void
    {
        $uid   = (string) Request::post('uid', '');
        $token = (string) Request::post('token', '');
        if (!ctype_digit($uid) || strlen($token) !== 64 || !ctype_xdigit($token)) {
            Flash::error('Liên kết hủy yêu cầu không hợp lệ.');
            $this->redirect('/');
            return;
        }

        $account = AccountRepository::findResetCandidateById((int) $uid);
        $stored  = (string) ($account['newpass'] ?? '');
        if (!$account || !str_contains($stored, '|')) {
            Flash::error('Yêu cầu đặt lại mật khẩu không tồn tại hoặc đã hết hạn.');
            $this->redirect('/');
            return;
        }

        [$expectedHash] = array_pad(explode('|', $stored, 3), 3, '0');
        if (!hash_equals($expectedHash, hash('sha256', $token))) {
            Flash::error('Liên kết hủy yêu cầu không chính xác.');
            $this->redirect('/');
            return;
        }

        AccountRepository::updateResetToken((int) $uid, null);
        Logger::warning('Hủy yêu cầu đặt lại mật khẩu từ link email', [
            'account_id' => (int) $uid,
            'username'   => $account['username'],
            'ip'         => Request::ip(),
        ]);
        Flash::success('Đã hủy yêu cầu đặt lại mật khẩu.');
        $this->redirect('/');
    }

    public function showResetPassword(): void
    {
        if (!headers_sent()) {
            header('Referrer-Policy: no-referrer');
        }

        $uid   = (string) Request::query('uid', '');
        $token = (string) Request::query('token', '');

        if (!ctype_digit($uid) || strlen($token) !== 64 || !ctype_xdigit($token)) {
            Flash::error('Liên kết đặt lại mật khẩu không hợp lệ.');
            $this->redirect('/login');
            return;
        }

        $account = AccountRepository::findResetCandidateById((int) $uid);
        $stored  = (string) ($account['newpass'] ?? '');
        if (!$account || (int) $account['ban'] === 1 || !str_contains($stored, '|')) {
            Flash::error('Liên kết đặt lại mật khẩu không hợp lệ hoặc đã hết hạn.');
            $this->redirect('/forgot-password');
            return;
        }

        [$expectedHash, $expiresAtStr, $confirmedFlag] = array_pad(explode('|', $stored, 3), 3, '0');
        if ($confirmedFlag !== '1' || (int) $expiresAtStr < time() || !hash_equals($expectedHash, hash('sha256', $token))) {
            Flash::error('Liên kết đặt lại mật khẩu đã hết hạn hoặc không chính xác.');
            $this->redirect('/forgot-password');
            return;
        }

        if (AuthService::isWeakPassword($password, (string) ($account['username'] ?? ''))) {
            Flash::error('Mật khẩu mới quá yếu hoặc trùng tên đăng nhập, vui lòng chọn mật khẩu khác.');
            $this->redirect('/reset-password?uid=' . urlencode($uid) . '&token=' . urlencode($token));
            return;
        }

        $this->view('auth/reset_password', [
            'title'   => 'Đặt lại mật khẩu',
            'uid'     => (int) $uid,
            'token'   => $token,
            'styles'  => ['css/pages/auth.css'],
            'scripts' => ['js/pages/auth.js'],
        ]);
    }

    public function resetPassword(): void
    {
        if (!headers_sent()) {
            header('Referrer-Policy: no-referrer');
        }

        $uid      = (string) Request::post('uid', '');
        $token    = (string) Request::post('token', '');
        $password = (string) Request::post('password', '');
        $confirm  = (string) Request::post('password_confirmation', '');

        if (!ctype_digit($uid) || strlen($token) !== 64 || !ctype_xdigit($token)) {
            Flash::error('Liên kết đặt lại mật khẩu không hợp lệ.');
            $this->redirect('/forgot-password');
            return;
        }

        $validator = Validator::make(
            ['password' => $password, 'password_confirmation' => $confirm],
            ['password' => 'required|min:6|max:50|confirmed'],
            ['password' => 'Mật khẩu mới']
        );

        if ($validator->fails()) {
            Flash::error($validator->first('password') ?? 'Mật khẩu không hợp lệ.');
            $this->redirect('/reset-password?uid=' . urlencode($uid) . '&token=' . urlencode($token));
            return;
        }

        $accountId = (int) $uid;
        $account   = AccountRepository::findResetCandidateById($accountId);
        $stored    = (string) ($account['newpass'] ?? '');
        if (!$account || (int) $account['ban'] === 1 || !str_contains($stored, '|')) {
            Flash::error('Liên kết đặt lại mật khẩu không hợp lệ hoặc đã hết hạn.');
            $this->redirect('/forgot-password');
            return;
        }

        [$expectedHash, $expiresAtStr, $confirmedFlag] = array_pad(explode('|', $stored, 3), 3, '0');
        if ($confirmedFlag !== '1' || (int) $expiresAtStr < time() || !hash_equals($expectedHash, hash('sha256', $token))) {
            Flash::error('Liên kết đặt lại mật khẩu đã hết hạn hoặc không chính xác.');
            $this->redirect('/forgot-password');
            return;
        }

        if (AuthService::isWeakPassword($password, (string) ($account['username'] ?? ''))) {
            Flash::error('Mật khẩu mới quá yếu hoặc trùng tên đăng nhập, vui lòng chọn mật khẩu khác.');
            $this->redirect('/reset-password?uid=' . urlencode($uid) . '&token=' . urlencode($token));
            return;
        }

        if (AuthService::isWeakPassword($password, (string) ($account['username'] ?? ''))) {
            Flash::error('Mật khẩu mới quá yếu hoặc trùng tên đăng nhập, vui lòng chọn mật khẩu khác.');
            $this->redirect('/reset-password?uid=' . urlencode($uid) . '&token=' . urlencode($token));
            return;
        }

        AccountRepository::updatePassword($accountId, AuthService::hashPassword($password));
        AccountRepository::clearWebTokens($accountId);

        if (auth() !== null) {
            AuthService::logout();
        }

        Flash::success('Đặt lại mật khẩu thành công! Vui lòng đăng nhập.');
        $this->redirect('/login');
    }
}