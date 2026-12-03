<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Flash;
use App\Core\Logger;
use App\Core\Request;
use App\Core\Session;
use App\Core\Validator;
use App\Models\Account;
use App\Models\Player;
use App\Services\AuthService;
use App\Services\PlayerJsonParser;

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
        $account     = Account::findById($accountId);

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
            $playerRow = Player::findBasicByAccountId($accountId, $selectedServerId);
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

        $transfers = Account::getRecentTransfers($accountId, (int) config('pagination.recent_transfers_limit', 5));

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

        $account = Account::findById($accountId);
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

        Account::updatePassword($accountId, AuthService::hashPassword($newPass));
        Account::clearWebTokens($accountId);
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

        $account = Account::findById($accountId);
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
            } elseif (Account::existsByEmailExceptId($newEmail, $accountId)) {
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
            Account::updateEmail($accountId, $newEmail);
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
        $result    = Account::activateMembership($accountId, $cost);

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
        $sessionUser = auth();
        $accountId   = (int) ($sessionUser['id'] ?? 0);
        $account     = Account::findById($accountId);

        if (!$account) {
            AuthService::logout();
            $this->redirect('/login');
            return;
        }

        $newPin     = trim((string) Request::post('new_pin', ''));
        $currentPin = trim((string) Request::post('current_pin', ''));
        $password   = (string) Request::post('password', '');

        if (!preg_match('/^\d{6}$/', $newPin)) {
            Flash::error('Mã PIN phải gồm đúng 6 chữ số.');
            $this->redirect('/account#security');
            return;
        }

        if (!empty($account['pin'])) {
            if (!AuthService::verifyPassword($currentPin, (string) $account['pin'])) {
                Flash::error('Mã PIN hiện tại không chính xác.');
                $this->redirect('/account#security');
                return;
            }
        } elseif (!AuthService::verifyPassword($password, (string) $account['password'])) {
            Flash::error('Mật khẩu tài khoản không chính xác.');
            $this->redirect('/account#security');
            return;
        }

        Account::updatePin($accountId, AuthService::hashPassword($newPin));
        Session::set('pin_verified', true);
        if ((int) ($account['is_admin'] ?? 0) === 1) {
            Session::set('admin_pin_verified', true);
            Account::updatePinUnlocked($accountId, 0);
        }

        Flash::success('Cập nhật mã PIN thành công.');
        $this->redirect('/account#security');
    }

    public function verifyPinSession(): void
    {
        $sessionUser = auth();
        $accountId   = (int) ($sessionUser['id'] ?? 0);
        $account     = Account::findById($accountId);

        if (!$account || empty($account['pin'])) {
            $this->redirect('/account#security');
            return;
        }

        $pin = trim((string) Request::post('pin', ''));
        if (!AuthService::verifyPassword($pin, (string) $account['pin'])) {
            Flash::error('Mã PIN không chính xác.');
            $this->redirect('/account#security');
            return;
        }

        Session::set('pin_verified', true);
        Flash::success('Đã xác thực mã PIN cho phiên làm việc hiện tại.');
        $this->redirect('/account#security');
    }

    public function togglePinLock(): void
    {
        $sessionUser = auth();
        $accountId   = (int) ($sessionUser['id'] ?? 0);
        $account     = Account::findById($accountId);

        if (!$account || empty($account['pin'])) {
            $this->redirect('/account#security');
            return;
        }

        if ((int) ($account['is_admin'] ?? 0) === 1) {
            Account::updatePinUnlocked($accountId, 0);
            Flash::error('Tài khoản Admin luôn khóa PIN mặc định trong game.');
            $this->redirect('/account#security');
            return;
        }

        $currentlyUnlocked = (int) ($account['pin_unlocked'] ?? 0) === 1;
        if (!$currentlyUnlocked) {
            $pin = trim((string) Request::post('pin', ''));
            if (!AuthService::verifyPassword($pin, (string) $account['pin'])) {
                Flash::error('Mã PIN không chính xác.');
                $this->redirect('/account#security');
                return;
            }
            Account::updatePinUnlocked($accountId, 1);
            Flash::success('Đã mở khóa PIN trong game.');
        } else {
            Account::updatePinUnlocked($accountId, 0);
            Flash::success('Đã khóa PIN trong game.');
        }

        $this->redirect('/account#security');
    }

    public function showAdminPin(): void
    {
        $sessionUser = auth();
        $account     = Account::findById((int) ($sessionUser['id'] ?? 0));
        if (!$account || (int) ($account['is_admin'] ?? 0) !== 1) {
            $this->redirect('/');
            return;
        }
        if (empty($account['pin'])) {
            Flash::error('Vui lòng cài đặt mã PIN trước.');
            $this->redirect('/account#security');
            return;
        }

        $this->view('auth/admin_pin', [
            'title'  => 'Xác thực mã PIN Admin',
            'styles' => ['css/pages/auth.css'],
        ]);
    }

    public function verifyAdminPin(): void
    {
        $sessionUser = auth();
        $account     = Account::findById((int) ($sessionUser['id'] ?? 0));
        if (!$account || (int) ($account['is_admin'] ?? 0) !== 1 || empty($account['pin'])) {
            $this->redirect('/');
            return;
        }

        $pin = trim((string) Request::post('pin', ''));
        if (!AuthService::verifyPassword($pin, (string) $account['pin'])) {
            Flash::error('Mã PIN Admin không chính xác.');
            $this->redirect('/admin/pin');
            return;
        }

        Session::set('admin_pin_verified', true);
        Session::set('pin_verified', true);
        $redirect = (string) Session::get('_admin_pin_redirect', '/admin');
        Session::remove('_admin_pin_redirect');
        if (!str_starts_with($redirect, '/') || str_starts_with($redirect, '//')) {
            $redirect = '/admin';
        }

        $this->redirect($redirect);
    }

    private function requirePinVerified(array $account): bool
    {
        if (empty($account['pin'])) {
            return true;
        }
        if (!empty(Session::get('pin_verified'))) {
            return true;
        }

        Flash::error('Tài khoản đang bảo vệ bằng mã PIN. Vui lòng xác thực mã PIN trước.');
        return false;
    }
}