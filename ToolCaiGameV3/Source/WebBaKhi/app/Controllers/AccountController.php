<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Flash;
use App\Core\Logger;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Validator;
use App\Core\View;
use App\Repositories\AccountRepository;
use App\Repositories\PlayerRepository;
use App\Services\AuthService;
use App\Services\PinService;
use App\Services\PlayerJsonParser;
use App\Services\ResetTokenService;

class AccountController extends Controller
{
    private function activationCost(): int
    {
        return max(0, (int) config('membership.activation_cost', 10000));
    }

    public function index(): void
    {
        $sessionUser = auth();
        $accountId   = (int) ($sessionUser['id'] ?? 0);
        $account     = AccountRepository::findById($accountId);

        if (!$account) {
            AuthService::logout();
            Flash::error('Không tìm thấy thông tin tài khoản.');
            $this->redirect('/login');
            return;
        }

        $servers = Database::getServers();
        $defaultServerId = !empty($servers) ? (int) $servers[0]['id'] : 1;
        $requestedServerId = (int) Request::query('server', $defaultServerId);
        $selectedServerId = $defaultServerId;
        foreach ($servers as $sv) {
            if ((int) $sv['id'] === $requestedServerId) {
                $selectedServerId = $requestedServerId;
                break;
            }
        }

        $serverUnavailable = false;
        try {
            $playerRow = PlayerRepository::findBasicByAccountId($accountId, $selectedServerId);
        } catch (\Throwable $e) {
            Logger::warning("Không thể tải nhân vật (account #{$accountId}, server #{$selectedServerId}): " . $e->getMessage());
            $playerRow = null;
            $serverUnavailable = true;
        }
        $gender = $playerRow !== null ? (int) $playerRow['gender'] : null;

        $character = $playerRow !== null ? [
            'name'   => (string) $playerRow['name'],
            'power'  => PlayerJsonParser::extractPower($playerRow['data_point'] ?? null),
            'gender' => $gender,
        ] : null;

        $transfers = AccountRepository::getRecentTransfers($accountId, (int) config('pagination.recent_transfers_limit', 5));

        $passwordErrors = Session::get('_acc_pass_errors', []);
        $emailErrors    = Session::get('_acc_email_errors', []);
        $oldEmail       = (string) Session::get('_acc_old_email', $account['email'] ?? '');

        Session::remove('_acc_pass_errors');
        Session::remove('_acc_email_errors');
        Session::remove('_acc_old_email');

        $this->view('account/index', [
            'title'            => 'Hồ sơ tài khoản',
            'account'          => $account,
            'character'        => $character,
            'servers'          => $servers,
            'selectedServerId' => $selectedServerId,
            'activationCost'   => $this->activationCost(),
            'avatarPath'       => PlayerJsonParser::avatarPath($gender, (int) ($account['is_admin'] ?? 0) === 1),
            'transfers'      => $transfers,
            'passwordErrors' => is_array($passwordErrors) ? $passwordErrors : [],
            'emailErrors'    => is_array($emailErrors) ? $emailErrors : [],
            'oldEmail'       => $oldEmail,
            'styles'         => ['css/pages/account.css'],
            'scripts'        => ['js/pages/auth.js'],
        ]);
    }

    public function changePassword(): void
    {
        $accountId   = (int) (auth()['id'] ?? 0);
        $currentPass = (string) Request::post('current_password', '');
        $newPass     = (string) Request::post('new_password', '');
        $confirmPass = (string) Request::post('new_password_confirmation', '');

        $validator = Validator::make(
            [
                'current_password'          => $currentPass,
                'new_password'              => $newPass,
                'new_password_confirmation' => $confirmPass,
            ],
            [
                'current_password' => 'required|min:1|max:100',
                'new_password'     => 'required|min:6|max:50|confirmed',
            ],
            [
                'current_password' => 'Mật khẩu hiện tại',
                'new_password'     => 'Mật khẩu mới',
            ]
        );

        $account = AccountRepository::findById($accountId);
        if (!$account) {
            AuthService::logout();
            $this->redirect('/login');
            return;
        }

        if (!$this->requirePinVerified($account)) {
            $this->redirect('/account#security');
            return;
        }

        if ($validator->passes()) {
            if (AuthService::isWeakPassword($newPass, (string) ($account['username'] ?? ''))) {
                $validator->addError('new_password', 'Mật khẩu mới quá yếu hoặc trùng tên đăng nhập, vui lòng chọn mật khẩu khác.');
            }
            if (!AuthService::verifyPassword($currentPass, (string) $account['password'])) {
                $validator->addError('current_password', 'Mật khẩu hiện tại không chính xác.');
            } elseif (AuthService::verifyPassword($newPass, (string) $account['password'])) {
                $validator->addError('new_password', 'Mật khẩu mới phải khác mật khẩu hiện tại.');
            }
        }

        if ($validator->fails()) {
            Session::set('_acc_pass_errors', $validator->errors());
            $this->redirect('/account#security');
            return;
        }

        AccountRepository::updatePassword($accountId, AuthService::hashPassword($newPass));
        AccountRepository::clearWebTokens($accountId);
        AuthService::clearRememberCookie();
        Session::regenerate();

        Flash::success('Đổi mật khẩu thành công! Các phiên tự động đăng nhập cũ đã được thu hồi.');
        $this->redirect('/account#security');
    }

    public function updateEmail(): void
    {
        $accountId   = (int) (auth()['id'] ?? 0);
        $newEmail    = strtolower(trim((string) Request::post('email', '')));
        $currentPass = (string) Request::post('email_current_password', '');

        $validator = Validator::make(
            [
                'email'                  => $newEmail,
                'email_current_password' => $currentPass,
            ],
            [
                'email'                  => 'required|email|max:255',
                'email_current_password' => 'required|min:1|max:100',
            ],
            [
                'email'                  => 'Email mới',
                'email_current_password' => 'Mật khẩu hiện tại',
            ]
        );

        $account = AccountRepository::findById($accountId);
        if (!$account) {
            AuthService::logout();
            $this->redirect('/login');
            return;
        }

        if (!$this->requirePinVerified($account)) {
            $this->redirect('/account#security');
            return;
        }

        if ($validator->passes()) {
            if (!AuthService::verifyPassword($currentPass, (string) $account['password'])) {
                $validator->addError('email_current_password', 'Mật khẩu hiện tại không chính xác.');
            } elseif (AccountRepository::existsByEmailExceptId($newEmail, $accountId)) {
                $validator->addError('email', 'Địa chỉ email này đã được tài khoản khác sử dụng.');
            }
        }

        if ($validator->fails()) {
            Session::set('_acc_email_errors', $validator->errors());
            Session::set('_acc_old_email', $newEmail);
            $this->redirect('/account#security');
            return;
        }

        try {
            AccountRepository::updateEmail($accountId, $newEmail);
        } catch (\PDOException $e) {
            if ((string) $e->getCode() === '23000') {
                Session::set('_acc_email_errors', ['email' => ['Địa chỉ email này đã được sử dụng.']]);
                Session::set('_acc_old_email', $newEmail);
                $this->redirect('/account#security');
                return;
            }
            throw $e;
        }

        $user = auth() ?? [];
        $user['email'] = $newEmail;
        Session::set('user', $user);

        Flash::success('Cập nhật địa chỉ email thành công.');
        $this->redirect('/account#security');
    }

    public function activate(): void
    {
        $accountId = (int) (auth()['id'] ?? 0);
        $cost      = $this->activationCost();
        $costText  = number_format($cost, 0, ',', '.') . ' đ';
        $result    = AccountRepository::activateMembership($accountId, $cost);

        if ($result === 'not_found') {
            AuthService::logout();
            Flash::error('Không tìm thấy thông tin tài khoản.');
            $this->redirect('/login');
            return;
        }

        if ($result === 'already_active') {
            Flash::error('Tài khoản của bạn đã được mở thành viên trước đó.');
            $this->redirect('/account');
            return;
        }

        if ($result === 'online') {
            Flash::error('Vui lòng thoát nhân vật khỏi game trước khi mở thành viên.');
            $this->redirect('/account');
            return;
        }

        if ($result === 'insufficient_balance') {
            Flash::error("Số dư Web không đủ (cần {$costText}). Vui lòng nạp thêm tiền.");
            $this->redirect('/account');
            return;
        }

        $user = auth() ?? [];
        $user['active'] = 1;
        $user['vnd']    = max(0, (int) ($user['vnd'] ?? 0) - $cost);
        Session::set('user', $user);

        Flash::success("Mở thành viên thành công! Đã trừ {$costText} từ số dư Web.");
        $this->redirect('/account');
    }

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

    public function cancelPasswordReset(): void
    {
        $account = AccountRepository::findById((int) (auth()['id'] ?? 0));
        if (!$account) {
            $this->redirect('/login');
            return;
        }
        if (!$this->requirePinVerified($account)) {
            $this->redirect('/account#security');
            return;
        }

        AccountRepository::updateResetToken((int) $account['id'], null);
        Logger::info('Hủy yêu cầu đặt lại mật khẩu trên trang tài khoản', [
            'account_id' => (int) $account['id'],
            'username'   => $account['username'],
            'ip'         => Request::ip(),
        ]);
        Flash::success('Đã hủy yêu cầu đặt lại mật khẩu.');
        $this->redirect('/account#security');
    }

    private function requirePinVerified(array $account): bool
    {
        if (PinService::isUnlocked($account)) {
            return true;
        }
        Flash::error('Tài khoản đang bảo vệ bằng mã PIN. Vui lòng mở khóa mã PIN trước.');
        return false;
    }
}