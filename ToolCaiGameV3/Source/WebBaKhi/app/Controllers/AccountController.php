<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Flash;
use App\Core\Logger;
use App\Core\Request;
use App\Core\Session;
use App\Core\Validator;
use App\Repositories\AccountRepository;
use App\Repositories\PlayerRepository;
use App\Services\AuthService;
use App\Services\PinService;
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

    /**
     * @param array<string, mixed> $account
     */
    private function requirePinVerified(array $account): bool
    {
        if (PinService::isUnlocked($account)) {
            return true;
        }
        Flash::error('Tài khoản đang bảo vệ bằng mã PIN. Vui lòng mở khóa mã PIN trước.');
        return false;
    }
}
