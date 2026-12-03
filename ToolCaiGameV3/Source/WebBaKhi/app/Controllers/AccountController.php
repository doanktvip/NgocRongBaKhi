<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Flash;
use App\Core\Logger;
use App\Core\Request;
use App\Core\Session;
use App\Core\Validator;
use App\Core\View;
use App\Repositories\AccountRepository;
use App\Repositories\PlayerRepository;
use App\Services\AuthService;
use App\Services\MailService;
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

    public function updatePin(): void
    {
        $sessionUser = auth();
        $accountId   = (int) ($sessionUser['id'] ?? 0);
        $account     = AccountRepository::findById($accountId);

        if (!$account) {
            AuthService::logout();
            $this->redirect('/login');
            return;
        }

        $newPin        = trim((string) Request::post('new_pin', ''));
        $confirmPin    = trim((string) Request::post('new_pin_confirmation', ''));
        $currentPin    = trim((string) Request::post('current_pin', ''));
        $password      = (string) Request::post('password', '');
        $auditCtx      = ['account_id' => $accountId, 'username' => $account['username'], 'ip' => Request::ip()];

        if (!preg_match('/^\d{6}$/', $newPin)) {
            Flash::error('Mã PIN phải gồm đúng 6 chữ số.');
            $this->redirect('/account#security');
            return;
        }

        if ($newPin !== $confirmPin) {
            Flash::error('Xác nhận mã PIN mới không khớp.');
            $this->redirect('/account#security');
            return;
        }

        if (AuthService::isWeakPin($newPin)) {
            Flash::error('Mã PIN quá đơn giản (không dùng 6 số giống nhau, liên tiếp hoặc lặp).');
            $this->redirect('/account#security');
            return;
        }

        if (!empty($account['pin'])) {
            if (!AuthService::verifyPassword($currentPin, (string) $account['pin'])) {
                Logger::warning('Nhập sai mã PIN hiện tại khi đổi PIN', $auditCtx);
                Flash::error('Mã PIN hiện tại không chính xác.');
                $this->redirect('/account#security');
                return;
            }
            if ($currentPin === $newPin) {
                Flash::error('Mã PIN mới không được trùng với mã PIN hiện tại.');
                $this->redirect('/account#security');
                return;
            }
        } elseif (!AuthService::verifyPassword($password, (string) $account['password'])) {
            Flash::error('Mật khẩu tài khoản không chính xác.');
            $this->redirect('/account#security');
            return;
        }

        AccountRepository::updatePin($accountId, AuthService::hashPassword($newPin));
        if ((int) ($account['is_admin'] ?? 0) === 1) {
            AuthService::markAdminPinVerified();
            AccountRepository::updatePinUnlocked($accountId, 0);
        } else {
            AccountRepository::updatePinUnlocked($accountId, 1);
        }

        Logger::info(!empty($account['pin']) ? 'Đổi mã PIN thành công' : 'Cài đặt mã PIN mới thành công', $auditCtx);
        Flash::success('Cập nhật mã PIN thành công.');
        $this->redirect('/account#security');
    }

    public function verifyPinSession(): void
    {
        $sessionUser = auth();
        $accountId   = (int) ($sessionUser['id'] ?? 0);
        $account     = AccountRepository::findById($accountId);

        if (!$account || empty($account['pin'])) {
            $this->redirect('/account#security');
            return;
        }

        $auditCtx = ['account_id' => $accountId, 'username' => $account['username'], 'ip' => Request::ip()];
        $isAdmin  = (int) ($account['is_admin'] ?? 0) === 1;

        if (!$isAdmin && (int) ($account['server_login'] ?? -1) > 0) {
            Flash::error('Vui lòng thoát nhân vật khỏi game trước khi mở khóa mã PIN.');
            $this->redirect('/account#security');
            return;
        }

        $pin = trim((string) Request::post('pin', ''));
        if (!AuthService::verifyPassword($pin, (string) $account['pin'])) {
            Logger::warning('Nhập sai mã PIN khi mở khóa', $auditCtx);
            Flash::error('Mã PIN không chính xác.');
            $this->redirect('/account#security');
            return;
        }

        if ($isAdmin) {
            AuthService::markAdminPinVerified();
            AccountRepository::updatePinUnlocked($accountId, 0);
        } else {
            AccountRepository::updatePinUnlocked($accountId, 1);
        }

        Logger::info('Mở khóa mã PIN thành công', $auditCtx);
        Flash::success('Đã mở khóa mã PIN thành công.');
        $this->redirect('/account#security');
    }

    public function lockPin(): void
    {
        $sessionUser = auth();
        $accountId   = (int) ($sessionUser['id'] ?? 0);
        $account     = AccountRepository::findById($accountId);

        if (!$account) {
            $this->redirect('/login');
            return;
        }

        $auditCtx = ['account_id' => $accountId, 'username' => $account['username'], 'ip' => Request::ip()];
        $isAdmin  = (int) ($account['is_admin'] ?? 0) === 1;

        if ($isAdmin) {
            AuthService::clearPinSession();
            AccountRepository::updatePinUnlocked($accountId, 0);
            Logger::info('Khóa phiên PIN Admin', $auditCtx);
            Flash::success('Đã khóa phiên mã PIN.');
            $this->redirect('/account#security');
            return;
        }

        if ((int) ($account['server_login'] ?? -1) > 0) {
            Flash::error('Vui lòng thoát nhân vật khỏi game trước khi khóa mã PIN.');
            $this->redirect('/account#security');
            return;
        }

        AccountRepository::updatePinUnlocked($accountId, 0);
        Logger::info('Khóa mã PIN (Web & Game)', $auditCtx);
        Flash::success('Đã khóa mã PIN.');
        $this->redirect('/account#security');
    }

    public function showAdminPin(): void
    {
        $sessionUser = auth();
        $account     = AccountRepository::findById((int) ($sessionUser['id'] ?? 0));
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
        $accountId   = (int) ($sessionUser['id'] ?? 0);
        $account     = AccountRepository::findById($accountId);
        if (!$account || (int) ($account['is_admin'] ?? 0) !== 1 || empty($account['pin'])) {
            $this->redirect('/');
            return;
        }

        $auditCtx = ['account_id' => $accountId, 'username' => $account['username'], 'ip' => Request::ip()];
        $pin = trim((string) Request::post('pin', ''));
        if (!AuthService::verifyPassword($pin, (string) $account['pin'])) {
            Logger::warning('Nhập sai mã PIN Admin', $auditCtx);
            Flash::error('Mã PIN Admin không chính xác.');
            $this->redirect('/admin/pin');
            return;
        }

        AuthService::markAdminPinVerified();
        Logger::info('Xác thực mã PIN Admin thành công', $auditCtx);

        $redirect = (string) Session::get('_admin_pin_redirect', '/');
        Session::remove('_admin_pin_redirect');
        if (!str_starts_with($redirect, '/') || str_starts_with($redirect, '//')) {
            $redirect = '/';
        }

        $this->redirect($redirect);
    }

    public function requestPinReset(): void
    {
        $sessionUser = auth();
        $accountId   = (int) ($sessionUser['id'] ?? 0);
        $account     = AccountRepository::findById($accountId);

        if (!$account || empty($account['pin'])) {
            $this->redirect('/account#security');
            return;
        }

        $existing = (string) ($account['pin_reset_token'] ?? '');
        if ($existing !== '' && str_contains($existing, '|')) {
            [, $existingExp] = array_pad(explode('|', $existing, 3), 3, '0');
            if ((int) $existingExp > time()) {
                Flash::error('Tài khoản đã có yêu cầu đặt lại mã PIN đang chờ xử lý.');
                $this->redirect('/account#security');
                return;
            }
        }

        $email = trim((string) ($account['email'] ?? ''));
        if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            Flash::error('Tài khoản chưa có email hợp lệ. Vui lòng liên hệ Admin để được hỗ trợ.');
            $this->redirect('/account#security');
            return;
        }

        $ttlSec    = max(300, (int) config('auth.pin_reset_ttl_sec', 1800));
        $expiresAt = time() + $ttlSec;
        $rawToken  = bin2hex(random_bytes(32));
        $payload   = hash('sha256', $rawToken) . '|' . $expiresAt . '|0';

        AccountRepository::updatePinResetRequest($accountId, $payload);

        $baseUrl   = rtrim((string) env('APP_URL', 'http://localhost'), '/');
        $resetUrl  = $baseUrl . '/pin-reset/confirm?uid=' . $accountId . '&token=' . urlencode($rawToken);
        $cancelUrl = $baseUrl . '/pin-reset/cancel?uid=' . $accountId . '&token=' . urlencode($rawToken);
        $brand     = (string) setting('ServerName', config('brand.name', 'Ngọc Rồng Bá Khí'));
        $minutes   = (int) round($ttlSec / 60);

        ob_start();
        View::render('emails/reset_pin', [
            'brand'     => $brand,
            'username'  => $account['username'],
            'minutes'   => $minutes,
            'resetUrl'  => $resetUrl,
            'cancelUrl' => $cancelUrl,
        ], null);
        $body = (string) ob_get_clean();

        $sent = MailService::send($email, "Đặt lại mã PIN — {$brand}", $body);
        if (!$sent) {
            AccountRepository::clearPinReset($accountId);
            Flash::error('Không thể gửi email xác nhận lúc này. Vui lòng thử lại sau.');
            $this->redirect('/account#security');
            return;
        }

        Session::set('_pin_reset_watch', [
            'uid'   => $accountId,
            'token' => $rawToken,
            'email' => $email,
        ]);

        Logger::info('Tạo yêu cầu đặt lại mã PIN qua email', [
            'account_id' => $accountId,
            'username'   => $account['username'],
            'ip'         => Request::ip(),
        ]);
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
        $watch = Session::get('_pin_reset_watch');
        if (!is_array($watch) || empty($watch['uid']) || empty($watch['token'])) {
            $this->json(['confirmed' => false, 'expired' => false]);
            return;
        }

        $uid     = (int) $watch['uid'];
        $token   = (string) $watch['token'];
        $account = AccountRepository::findById($uid);
        $stored  = (string) ($account['pin_reset_token'] ?? '');

        if (!$account || !str_contains($stored, '|')) {
            $this->json(['confirmed' => false, 'expired' => true]);
            return;
        }

        [$expectedHash, $expiresAtStr, $confirmedFlag] = array_pad(explode('|', $stored, 3), 3, '0');
        if ((int) $expiresAtStr < time() || !hash_equals($expectedHash, hash('sha256', $token))) {
            $this->json(['confirmed' => false, 'expired' => true]);
            return;
        }

        if ($confirmedFlag === '1') {
            Session::remove('_pin_reset_watch');
            $this->json([
                'confirmed' => true,
                'redirect'  => url('/pin-reset') . '?uid=' . $uid . '&token=' . urlencode($token),
            ]);
            return;
        }

        $this->json(['confirmed' => false, 'expired' => false]);
    }

    public function confirmResetPin(): void
    {
        if (!headers_sent()) {
            header('Referrer-Policy: no-referrer');
        }

        $uid   = (string) Request::query('uid', '');
        $token = (string) Request::query('token', '');
        if (!ctype_digit($uid) || strlen($token) !== 64 || !ctype_xdigit($token)) {
            Flash::error('Liên kết đặt lại mã PIN không hợp lệ.');
            $this->redirect('/');
            return;
        }

        $account = AccountRepository::findById((int) $uid);
        $stored  = (string) ($account['pin_reset_token'] ?? '');
        if (!$account || (int) ($account['ban'] ?? 0) === 1 || !str_contains($stored, '|')) {
            Flash::error('Liên kết đặt lại mã PIN không hợp lệ hoặc đã hết hạn.');
            $this->redirect('/');
            return;
        }

        [$expectedHash, $expiresAtStr] = array_pad(explode('|', $stored, 3), 3, '0');
        if ((int) $expiresAtStr < time() || !hash_equals($expectedHash, hash('sha256', $token))) {
            Flash::error('Liên kết đặt lại mã PIN đã hết hạn hoặc không chính xác.');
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
            header('Referrer-Policy: no-referrer');
        }

        $uid   = (string) Request::post('uid', '');
        $token = (string) Request::post('token', '');
        if (!ctype_digit($uid) || strlen($token) !== 64 || !ctype_xdigit($token)) {
            Flash::error('Liên kết đặt lại mã PIN không hợp lệ.');
            $this->redirect('/');
            return;
        }

        $account = AccountRepository::findById((int) $uid);
        $stored  = (string) ($account['pin_reset_token'] ?? '');
        if (!$account || (int) ($account['ban'] ?? 0) === 1 || !str_contains($stored, '|')) {
            Flash::error('Liên kết đặt lại mã PIN không hợp lệ hoặc đã hết hạn.');
            $this->redirect('/');
            return;
        }

        [$expectedHash, $expiresAtStr] = array_pad(explode('|', $stored, 3), 3, '0');
        if ((int) $expiresAtStr < time() || !hash_equals($expectedHash, hash('sha256', $token))) {
            Flash::error('Liên kết đặt lại mã PIN đã hết hạn hoặc không chính xác.');
            $this->redirect('/');
            return;
        }

        AccountRepository::updatePinResetRequest((int) $uid, $expectedHash . '|' . $expiresAtStr . '|1');
        $directUrl = url('/pin-reset') . '?uid=' . (int) $uid . '&token=' . urlencode($token);

        $this->view('auth/reset_confirmed', [
            'title'     => 'Đã xác nhận yêu cầu',
            'directUrl' => $directUrl,
            'styles'    => ['css/pages/auth.css'],
        ]);
    }

    public function cancelPinReset(): void
    {
        $sessionUser = auth();
        $accountId   = (int) ($sessionUser['id'] ?? 0);
        $account     = AccountRepository::findById($accountId);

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

        AccountRepository::clearPinReset($accountId);
        Logger::info('Hủy yêu cầu gỡ mã PIN trên trang tài khoản', [
            'account_id' => $accountId,
            'username'   => $account['username'],
            'ip'         => Request::ip(),
        ]);
        Flash::success('Đã hủy yêu cầu gỡ mã PIN.');
        $this->redirect('/account#security');
    }

    public function showResetPin(): void
    {
        if (!headers_sent()) {
            header('Referrer-Policy: no-referrer');
        }

        $uid   = (string) Request::query('uid', '');
        $token = (string) Request::query('token', '');
        if (!ctype_digit($uid) || strlen($token) !== 64 || !ctype_xdigit($token)) {
            Flash::error('Liên kết đặt lại mã PIN không hợp lệ.');
            $this->redirect('/');
            return;
        }

        $account = AccountRepository::findById((int) $uid);
        $stored  = (string) ($account['pin_reset_token'] ?? '');
        if (!$account || (int) ($account['ban'] ?? 0) === 1 || !str_contains($stored, '|')) {
            Flash::error('Liên kết đặt lại mã PIN không hợp lệ hoặc đã hết hạn.');
            $this->redirect('/');
            return;
        }

        [$expectedHash, $expiresAtStr, $confirmedFlag] = array_pad(explode('|', $stored, 3), 3, '0');
        if ($confirmedFlag !== '1' || (int) $expiresAtStr < time() || !hash_equals($expectedHash, hash('sha256', $token))) {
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
            header('Referrer-Policy: no-referrer');
        }

        $uid        = (string) Request::post('uid', '');
        $token      = (string) Request::post('token', '');
        $newPin     = trim((string) Request::post('new_pin', ''));
        $confirmPin = trim((string) Request::post('new_pin_confirmation', ''));

        if (!ctype_digit($uid) || strlen($token) !== 64 || !ctype_xdigit($token)) {
            Flash::error('Liên kết đặt lại mã PIN không hợp lệ.');
            $this->redirect('/');
            return;
        }

        $accountId = (int) $uid;
        $account   = AccountRepository::findById($accountId);
        $stored    = (string) ($account['pin_reset_token'] ?? '');

        if (!$account || (int) ($account['ban'] ?? 0) === 1 || !str_contains($stored, '|')) {
            Flash::error('Liên kết đặt lại mã PIN không hợp lệ hoặc đã hết hạn.');
            $this->redirect('/');
            return;
        }

        [$expectedHash, $expiresAtStr, $confirmedFlag] = array_pad(explode('|', $stored, 3), 3, '0');
        if ($confirmedFlag !== '1' || (int) $expiresAtStr < time() || !hash_equals($expectedHash, hash('sha256', $token))) {
            Flash::error('Liên kết đặt lại mã PIN không hợp lệ hoặc chưa được xác nhận.');
            $this->redirect('/');
            return;
        }

        $backUrl = '/pin-reset?uid=' . $accountId . '&token=' . urlencode($token);

        if (!preg_match('/^\d{6}$/', $newPin)) {
            Flash::error('Mã PIN phải gồm đúng 6 chữ số.');
            $this->redirect($backUrl);
            return;
        }

        if ($newPin !== $confirmPin) {
            Flash::error('Xác nhận mã PIN mới không khớp.');
            $this->redirect($backUrl);
            return;
        }

        if (AuthService::isWeakPin($newPin)) {
            Flash::error('Mã PIN quá đơn giản (không dùng 6 số giống nhau, liên tiếp hoặc lặp).');
            $this->redirect($backUrl);
            return;
        }

        if ((int) ($account['server_login'] ?? -1) > 0) {
            Flash::error('Vui lòng thoát nhân vật khỏi game trước khi đặt lại mã PIN.');
            $this->redirect($backUrl);
            return;
        }

        AccountRepository::updatePin($accountId, AuthService::hashPassword($newPin));
        AccountRepository::updatePinUnlocked($accountId, 0);
        AccountRepository::clearPinReset($accountId);
        AuthService::clearPinSession();
        Session::remove('_pin_reset_watch');

        Logger::info('Đặt lại mã PIN qua email thành công', [
            'account_id' => $accountId,
            'username'   => $account['username'],
            'ip'         => Request::ip(),
        ]);

        Flash::success('Đặt lại mã PIN thành công! Vui lòng sử dụng mã PIN mới.');
        $this->redirect(auth() !== null ? '/account#security' : '/login');
    }

    public function showCancelPinResetEmail(): void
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

        $account = AccountRepository::findById((int) $uid);
        $stored  = (string) ($account['pin_reset_token'] ?? '');
        if (!$account || !str_contains($stored, '|')) {
            Flash::error('Yêu cầu đặt lại mã PIN không tồn tại hoặc đã hết hạn.');
            $this->redirect('/');
            return;
        }

        [$expectedHash, $expiresAtStr] = array_pad(explode('|', $stored, 3), 3, '0');
        if ((int) $expiresAtStr < time() || !hash_equals($expectedHash, hash('sha256', $token))) {
            Flash::error('Yêu cầu đặt lại mã PIN không tồn tại hoặc đã hết hạn.');
            $this->redirect('/');
            return;
        }

        $this->view('auth/reset_cancel_prompt', [
            'title'      => 'Hủy yêu cầu gỡ mã PIN',
            'heading'    => 'Hủy yêu cầu gỡ mã PIN',
            'sub'        => 'Nhấn nút bên dưới để hủy ngay yêu cầu gỡ mã PIN và giữ nguyên mã PIN hiện tại.',
            'actionUrl'  => url('/pin-reset/cancel'),
            'uid'        => (int) $uid,
            'token'      => $token,
            'styles'     => ['css/pages/auth.css'],
        ]);
    }

    public function processCancelPinResetEmail(): void
    {
        $uid   = (string) Request::post('uid', '');
        $token = (string) Request::post('token', '');
        if (!ctype_digit($uid) || strlen($token) !== 64 || !ctype_xdigit($token)) {
            Flash::error('Liên kết hủy yêu cầu không hợp lệ.');
            $this->redirect('/');
            return;
        }

        $account = AccountRepository::findById((int) $uid);
        $stored  = (string) ($account['pin_reset_token'] ?? '');
        if (!$account || !str_contains($stored, '|')) {
            Flash::error('Yêu cầu đặt lại mã PIN không tồn tại hoặc đã được xử lý.');
            $this->redirect('/');
            return;
        }

        [$expectedHash] = array_pad(explode('|', $stored, 3), 3, '0');
        if (!hash_equals($expectedHash, hash('sha256', $token))) {
            Flash::error('Yêu cầu đặt lại mã PIN không tồn tại hoặc đã được xử lý.');
            $this->redirect('/');
            return;
        }

        AccountRepository::clearPinReset((int) $uid);
        Session::remove('_pin_reset_watch');
        Logger::warning('Hủy yêu cầu gỡ mã PIN từ link email', [
            'account_id' => (int) $uid,
            'username'   => $account['username'],
            'ip'         => Request::ip(),
        ]);
        Flash::success('Đã hủy yêu cầu gỡ mã PIN thành công. Tài khoản của bạn vẫn được bảo vệ.');
        $this->redirect('/');
    }

    public function cancelPasswordReset(): void
    {
        $sessionUser = auth();
        $accountId   = (int) ($sessionUser['id'] ?? 0);
        $account     = AccountRepository::findById($accountId);

        if (!$account) {
            $this->redirect('/login');
            return;
        }

        if (!$this->requirePinVerified($account)) {
            $this->redirect('/account#security');
            return;
        }

        AccountRepository::updateResetToken($accountId, null);
        Logger::info('Hủy yêu cầu đặt lại mật khẩu trên trang tài khoản', [
            'account_id' => $accountId,
            'username'   => $account['username'],
            'ip'         => Request::ip(),
        ]);
        Flash::success('Đã hủy yêu cầu đặt lại mật khẩu.');
        $this->redirect('/account#security');
    }

    private function requirePinVerified(array $account): bool
    {
        if (empty($account['pin'])) {
            return true;
        }
        if ((int) ($account['is_admin'] ?? 0) === 1) {
            if (AuthService::isAdminPinVerified()) {
                return true;
            }
        } elseif ((int) ($account['pin_unlocked'] ?? 0) === 1) {
            return true;
        }

        Flash::error('Tài khoản đang bảo vệ bằng mã PIN. Vui lòng mở khóa mã PIN trước.');
        return false;
    }
}