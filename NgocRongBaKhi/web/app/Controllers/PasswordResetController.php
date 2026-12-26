<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Flash;
use App\Core\Logger;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Validator;
use App\Core\View;
use App\Repositories\AccountRepository;
use App\Services\AuthService;
use App\Services\CaptchaService;
use App\Services\MailService;
use App\Services\ResetTokenService;

class PasswordResetController extends Controller
{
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
                Session::set('_reset_watch', [
                    'uid'   => 0,
                    'token' => '',
                    'email' => $email,
                ]);
            } else {
                Session::set('_reset_watch', [
                    'uid'   => $accountId,
                    'token' => $rawToken,
                    'email' => $email,
                ]);
            }
        } else {
            Session::set('_reset_watch', [
                'uid'   => 0,
                'token' => '',
                'email' => $email,
            ]);
        }

        $this->redirect('/forgot-password/waiting');
    }

    public function showForgotWaiting(): void
    {
        $watch = Session::get('_reset_watch');
        if (!is_array($watch) || empty($watch['email'])) {
            $this->redirect('/forgot-password');
            return;
        }

        $this->view('auth/forgot_waiting', [
            'title'   => 'Chờ xác nhận email',
            'email'   => (string) $watch['email'],
            'styles'  => ['css/pages/auth.css'],
            'scripts' => ['js/pages/forgot-waiting.js'],
        ]);
    }

    public function forgotStatus(): void
    {
        $watch = Session::get('_reset_watch');
        if (!is_array($watch) || empty($watch['uid']) || empty($watch['token'])) {
            $this->json(['confirmed' => false, 'expired' => false]);
            return;
        }

        $uid     = (int) $watch['uid'];
        $token   = (string) $watch['token'];
        $account = AccountRepository::findResetCandidateById($uid);
        $parsed  = $account ? ResetTokenService::verify($account['newpass'] ?? null, $token) : null;

        if ($parsed === null) {
            $this->json(['confirmed' => false, 'expired' => true]);
            return;
        }

        if ($parsed['confirmed']) {
            Session::remove('_reset_watch');
            $this->json([
                'confirmed' => true,
                'redirect'  => url('/reset-password') . '?uid=' . $uid . '&token=' . urlencode($token),
            ]);
            return;
        }

        $this->json(['confirmed' => false, 'expired' => false]);
    }

    public function confirmResetPassword(): void
    {
        if (!headers_sent()) {
            Response::withHeaders(['Referrer-Policy' => 'no-referrer']);
        }

        $uid   = (string) Request::query('uid', '');
        $token = (string) Request::query('token', '');

        if (!ResetTokenService::isValidFormat($uid, $token)) {
            Flash::error('Liên kết đặt lại mật khẩu không hợp lệ.');
            $this->redirect('/login');
            return;
        }

        $account = AccountRepository::findResetCandidateById((int) $uid);
        $stored  = (string) ($account['newpass'] ?? '');
        if (!$account || (int) $account['ban'] === 1 || !ResetTokenService::verify($stored, $token)) {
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
            Response::withHeaders(['Referrer-Policy' => 'no-referrer']);
        }

        $uid   = (string) Request::post('uid', '');
        $token = (string) Request::post('token', '');

        if (!ResetTokenService::isValidFormat($uid, $token)) {
            Flash::error('Liên kết đặt lại mật khẩu không hợp lệ.');
            $this->redirect('/login');
            return;
        }

        $account = AccountRepository::findResetCandidateById((int) $uid);
        $stored  = (string) ($account['newpass'] ?? '');
        if (!$account || (int) $account['ban'] === 1 || !ResetTokenService::verify($stored, $token)) {
            Flash::error('Liên kết đặt lại mật khẩu đã hết hạn hoặc không chính xác.');
            $this->redirect('/forgot-password');
            return;
        }

        $confirmed = ResetTokenService::markConfirmed($stored);
        if ($confirmed !== null) {
            AccountRepository::updateResetToken((int) $uid, $confirmed);
        }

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
            Response::withHeaders(['Referrer-Policy' => 'no-referrer']);
        }

        $uid   = (string) Request::query('uid', '');
        $token = (string) Request::query('token', '');
        if (!ResetTokenService::isValidFormat($uid, $token)) {
            Flash::error('Liên kết hủy yêu cầu không hợp lệ.');
            $this->redirect('/');
            return;
        }

        $account = AccountRepository::findResetCandidateById((int) $uid);
        $stored  = (string) ($account['newpass'] ?? '');
        if (!$account || !ResetTokenService::verify($stored, $token)) {
            Flash::error('Liên kết hủy yêu cầu không chính xác hoặc đã hết hạn.');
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
        if (!ResetTokenService::isValidFormat($uid, $token)) {
            Flash::error('Liên kết hủy yêu cầu không hợp lệ.');
            $this->redirect('/');
            return;
        }

        $account = AccountRepository::findResetCandidateById((int) $uid);
        $stored  = (string) ($account['newpass'] ?? '');
        if (!$account || !ResetTokenService::verify($stored, $token)) {
            Flash::error('Liên kết hủy yêu cầu không chính xác hoặc đã hết hạn.');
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
            Response::withHeaders(['Referrer-Policy' => 'no-referrer']);
        }

        $uid   = (string) Request::query('uid', '');
        $token = (string) Request::query('token', '');

        if (!ResetTokenService::isValidFormat($uid, $token)) {
            Flash::error('Liên kết đặt lại mật khẩu không hợp lệ.');
            $this->redirect('/login');
            return;
        }

        $account = AccountRepository::findResetCandidateById((int) $uid);
        $stored  = (string) ($account['newpass'] ?? '');
        if (!$account || (int) $account['ban'] === 1 || !ResetTokenService::verify($stored, $token, true)) {
            Flash::error('Liên kết đặt lại mật khẩu đã hết hạn hoặc không chính xác.');
            $this->redirect('/forgot-password');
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
            Response::withHeaders(['Referrer-Policy' => 'no-referrer']);
        }

        $uid      = (string) Request::post('uid', '');
        $token    = (string) Request::post('token', '');
        $password = (string) Request::post('password', '');
        $confirm  = (string) Request::post('password_confirmation', '');

        if (!ResetTokenService::isValidFormat($uid, $token)) {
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
        if (!$account || (int) $account['ban'] === 1 || !ResetTokenService::verify($stored, $token, true)) {
            Flash::error('Liên kết đặt lại mật khẩu đã hết hạn hoặc không chính xác.');
            $this->redirect('/forgot-password');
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
