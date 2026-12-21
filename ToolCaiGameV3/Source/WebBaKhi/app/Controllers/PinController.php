<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Flash;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Repositories\AccountRepository;
use App\Services\AuthService;
use App\Services\PinService;
use App\Services\ResetTokenService;

class PinController extends Controller
{
    public function updatePin(): void
    {
        $account = AccountRepository::findById((int) (auth()['id'] ?? 0));
        if (!$account) {
            AuthService::logout();
            $this->redirect('/login');
            return;
        }

        $res = PinService::updatePin(
            $account,
            trim((string) Request::post('new_pin', '')),
            trim((string) Request::post('new_pin_confirmation', '')),
            trim((string) Request::post('current_pin', '')),
            (string) Request::post('password', '')
        );

        if (!$res['ok']) {
            Flash::error($res['error']);
        } else {
            Flash::success('Cập nhật mã PIN thành công.');
        }
        $this->redirect('/account#security');
    }

    public function verifyPinSession(): void
    {
        $account = AccountRepository::findById((int) (auth()['id'] ?? 0));
        if (!$account || empty($account['pin'])) {
            $this->redirect('/account#security');
            return;
        }

        $res = PinService::unlock($account, trim((string) Request::post('pin', '')));
        if (!$res['ok']) {
            Flash::error($res['error']);
        } else {
            Flash::success('Đã mở khóa mã PIN thành công.');
        }
        $this->redirect('/account#security');
    }

    public function lockPin(): void
    {
        $account = AccountRepository::findById((int) (auth()['id'] ?? 0));
        if (!$account) {
            $this->redirect('/login');
            return;
        }

        $res = PinService::lock($account);
        if (!$res['ok']) {
            Flash::error($res['error']);
        } else {
            Flash::success('Đã khóa mã PIN.');
        }
        $this->redirect('/account#security');
    }

    public function showAdminPin(): void
    {
        $account = AccountRepository::findById((int) (auth()['id'] ?? 0));
        if (!$account || (int) ($account['is_admin'] ?? 0) !== 1) {
            $this->redirect('/');
            return;
        }
        if (empty($account['pin'])) {
            Flash::error('Vui lòng cài đặt mã PIN trước.');
            $this->redirect('/account#security');
            return;
        }
        if (AuthService::isAdminPinVerified()) {
            $this->redirect('/admin');
            return;
        }

        $this->redirect('/?admin_pin=1');
    }

    public function verifyAdminPin(): void
    {
        $account = AccountRepository::findById((int) (auth()['id'] ?? 0));
        if (!$account || (int) ($account['is_admin'] ?? 0) !== 1 || empty($account['pin'])) {
            $this->redirect('/');
            return;
        }

        $res = PinService::unlock($account, trim((string) Request::post('pin', '')));
        if (!$res['ok']) {
            Flash::error($res['error']);
            $this->redirect('/?admin_pin=1');
            return;
        }

        $redirect = (string) Session::get('_admin_pin_redirect', '/admin');
        Session::remove('_admin_pin_redirect');
        if (!str_starts_with($redirect, '/') || str_starts_with($redirect, '//')) {
            $redirect = '/admin';
        }

        $this->redirect($redirect);
    }

    public function requestPinReset(): void
    {
        $account = AccountRepository::findById((int) (auth()['id'] ?? 0));
        if (!$account || empty($account['pin'])) {
            $this->redirect('/account#security');
            return;
        }

        $res = PinService::requestReset($account);
        if (!$res['ok']) {
            Flash::error($res['error']);
            $this->redirect('/account#security');
            return;
        }

        $this->redirect('/pin-reset/waiting');
    }

    public function showPinWaiting(): void
    {
        $watch = Session::get('_pin_reset_watch');
        if (!is_array($watch) || empty($watch['email'])) {
            $this->redirect('/account#security');
            return;
        }

        $this->view('auth/forgot_waiting', [
            'title'       => 'Chờ xác nhận đặt lại mã PIN',
            'heading'     => 'Đang chờ xác nhận email',
            'description' => 'Hãy mở hộp thư (trên máy tính hoặc điện thoại) và bấm nút <strong>"Đặt lại mã PIN"</strong>. Trang này sẽ <strong>tự động chuyển</strong> sang bước nhập mã PIN mới ngay khi bạn xác nhận.',
            'email'       => (string) $watch['email'],
            'statusUrl'   => url('/pin-reset/status'),
            'backUrl'     => url('/account#security'),
            'backLabel'   => 'Quay lại tài khoản',
            'styles'      => ['css/pages/auth.css'],
        ]);
    }

    public function pinResetStatus(): void
    {
        $this->json(PinService::getResetStatus());
    }

    public function confirmResetPin(): void
    {
        if (!headers_sent()) {
            Response::withHeaders(['Referrer-Policy' => 'no-referrer']);
        }

        $uid   = (string) Request::query('uid', '');
        $token = (string) Request::query('token', '');
        $account = ResetTokenService::isValidFormat($uid, $token) ? AccountRepository::findById((int) $uid) : null;
        if (!$account || (int) ($account['ban'] ?? 0) === 1 || ResetTokenService::verify($account['pin_reset_token'] ?? null, $token) === null) {
            Flash::error('Liên kết đặt lại mã PIN không hợp lệ hoặc đã hết hạn.');
            $this->redirect('/');
            return;
        }

        $this->view('auth/reset_confirm_prompt', [
            'title'     => 'Xác nhận đặt lại mã PIN',
            'heading'   => 'Xác nhận đặt lại mã PIN',
            'sub'       => 'Nhấn nút bên dưới để xác nhận yêu cầu đặt lại mã PIN cho tài khoản của bạn.',
            'actionUrl' => url('/pin-reset/confirm'),
            'btnLabel'  => 'Xác nhận đặt lại mã PIN',
            'uid'       => (int) $uid,
            'token'     => $token,
            'styles'    => ['css/pages/auth.css'],
        ]);
    }

    public function processConfirmResetPin(): void
    {
        if (!headers_sent()) {
            Response::withHeaders(['Referrer-Policy' => 'no-referrer']);
        }

        $res = PinService::confirmReset((string) Request::post('uid', ''), (string) Request::post('token', ''));
        if (!$res['ok']) {
            Flash::error($res['error']);
            $this->redirect('/');
            return;
        }

        $this->view('auth/reset_confirmed', [
            'title'      => 'Đã xác nhận yêu cầu',
            'heading'    => 'Đã xác nhận yêu cầu',
            'sub'        => 'Yêu cầu đặt lại mã PIN của bạn đã được xác nhận thành công.',
            'infoText'   => 'Nếu bạn đang mở trang web trên máy tính, trình duyệt trên máy tính sẽ <strong>tự động chuyển</strong> sang trang đặt lại mã PIN trong vài giây.',
            'promptText' => 'Hoặc bạn có thể bấm nút bên dưới để đặt lại mã PIN ngay trên thiết bị này:',
            'btnLabel'   => 'Đặt lại mã PIN ngay',
            'directUrl'  => $res['directUrl'],
            'styles'     => ['css/pages/auth.css'],
        ]);
    }

    public function showResetPin(): void
    {
        if (!headers_sent()) {
            Response::withHeaders(['Referrer-Policy' => 'no-referrer']);
        }

        $uid   = (string) Request::query('uid', '');
        $token = (string) Request::query('token', '');
        $account = ResetTokenService::isValidFormat($uid, $token) ? AccountRepository::findById((int) $uid) : null;
        if (!$account || (int) ($account['ban'] ?? 0) === 1 || ResetTokenService::verify($account['pin_reset_token'] ?? null, $token, true) === null) {
            Flash::error('Liên kết đặt lại mã PIN không hợp lệ hoặc chưa được xác nhận.');
            $this->redirect('/');
            return;
        }

        $this->view('auth/reset_pin', [
            'title'  => 'Đặt lại mã PIN mới',
            'uid'    => (int) $uid,
            'token'  => $token,
            'styles' => ['css/pages/auth.css'],
        ]);
    }

    public function processResetPin(): void
    {
        if (!headers_sent()) {
            Response::withHeaders(['Referrer-Policy' => 'no-referrer']);
        }

        $uid   = (string) Request::post('uid', '');
        $token = (string) Request::post('token', '');
        $res   = PinService::completeReset(
            $uid,
            $token,
            trim((string) Request::post('new_pin', '')),
            trim((string) Request::post('new_pin_confirmation', ''))
        );

        if (!$res['ok']) {
            Flash::error($res['error']);
            $this->redirect(!empty($res['fatal']) ? '/' : '/pin-reset?uid=' . (int) $uid . '&token=' . urlencode($token));
            return;
        }

        Flash::success('Đặt lại mã PIN thành công! Vui lòng sử dụng mã PIN mới.');
        $this->redirect(auth() !== null ? '/account#security' : '/login');
    }

    public function cancelPinReset(): void
    {
        $account = AccountRepository::findById((int) (auth()['id'] ?? 0));
        if (!$account || empty($account['pin'])) {
            $this->redirect('/account#security');
            return;
        }

        $res = PinService::cancelResetByPin($account, trim((string) Request::post('pin', '')));
        if (!$res['ok']) {
            Flash::error($res['error']);
        } else {
            Flash::success('Đã hủy yêu cầu đặt lại mã PIN.');
        }
        $this->redirect('/account#security');
    }

    public function showCancelPinResetEmail(): void
    {
        if (!headers_sent()) {
            Response::withHeaders(['Referrer-Policy' => 'no-referrer']);
        }

        $uid   = (string) Request::query('uid', '');
        $token = (string) Request::query('token', '');
        $account = ResetTokenService::isValidFormat($uid, $token) ? AccountRepository::findById((int) $uid) : null;
        if (!$account || ResetTokenService::verify($account['pin_reset_token'] ?? null, $token) === null) {
            Flash::error('Yêu cầu đặt lại mã PIN không tồn tại hoặc đã hết hạn.');
            $this->redirect('/');
            return;
        }

        $this->view('auth/reset_cancel_prompt', [
            'title'     => 'Hủy yêu cầu đặt lại mã PIN',
            'heading'   => 'Hủy yêu cầu đặt lại mã PIN',
            'sub'       => 'Nhấn nút bên dưới để hủy ngay yêu cầu đặt lại mã PIN và giữ nguyên mã PIN hiện tại.',
            'actionUrl' => url('/pin-reset/cancel'),
            'uid'       => (int) $uid,
            'token'     => $token,
            'styles'    => ['css/pages/auth.css'],
        ]);
    }

    public function processCancelPinResetEmail(): void
    {
        $res = PinService::cancelResetByEmail((string) Request::post('uid', ''), (string) Request::post('token', ''));
        if (!$res['ok']) {
            Flash::error($res['error']);
        } else {
            Flash::success('Đã hủy yêu cầu đặt lại mã PIN thành công. Tài khoản của bạn vẫn được bảo vệ.');
        }
        $this->redirect('/');
    }
}
