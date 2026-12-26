<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Logger;
use App\Core\Request;
use App\Core\Session;
use App\Core\View;
use App\Repositories\AccountRepository;

class PinService
{
    /** @param array<string, mixed> $account */
    public static function isUnlocked(array $account): bool
    {
        if (empty($account['pin'])) {
            return true;
        }
        if ((int) ($account['is_admin'] ?? 0) === 1) {
            return AuthService::isAdminPinVerified();
        }
        return (int) ($account['pin_unlocked'] ?? 0) === 1;
    }

    /**
     * @param array<string, mixed> $account
     * @return array{ok: bool, error?: string}
     */
    public static function updatePin(
        array $account,
        string $newPin,
        string $confirmPin,
        string $currentPin,
        string $password
    ): array {
        $accountId = (int) $account['id'];
        $isAdmin   = (int) ($account['is_admin'] ?? 0) === 1;
        $auditCtx  = ['account_id' => $accountId, 'username' => $account['username'], 'ip' => Request::ip()];

        if (!$isAdmin && (int) ($account['server_login'] ?? -1) > 0) {
            return ['ok' => false, 'error' => 'Vui lòng thoát nhân vật khỏi game trước khi cài đặt hoặc đổi mã PIN.'];
        }
        if (!preg_match('/^\d{6}$/', $newPin)) {
            return ['ok' => false, 'error' => 'Mã PIN phải gồm đúng 6 chữ số.'];
        }
        if ($newPin !== $confirmPin) {
            return ['ok' => false, 'error' => 'Xác nhận mã PIN mới không khớp.'];
        }
        if (AuthService::isWeakPin($newPin)) {
            return ['ok' => false, 'error' => 'Mã PIN quá đơn giản (không dùng 6 số giống nhau, liên tiếp hoặc lặp).'];
        }

        if (!empty($account['pin'])) {
            if (!AuthService::verifyPassword($currentPin, (string) $account['pin'])) {
                Logger::warning('Nhập sai mã PIN hiện tại khi đổi PIN', $auditCtx);
                return ['ok' => false, 'error' => 'Mã PIN hiện tại không chính xác.'];
            }
            if ($currentPin === $newPin) {
                return ['ok' => false, 'error' => 'Mã PIN mới không được trùng với mã PIN hiện tại.'];
            }
        } elseif (!AuthService::verifyPassword($password, (string) $account['password'])) {
            return ['ok' => false, 'error' => 'Mật khẩu tài khoản không chính xác.'];
        }

        AccountRepository::updatePin($accountId, AuthService::hashPassword($newPin));
        if ($isAdmin) {
            AuthService::markAdminPinVerified();
            AccountRepository::updatePinUnlocked($accountId, 0);
        } else {
            AccountRepository::updatePinUnlocked($accountId, 1);
        }

        Logger::info(!empty($account['pin']) ? 'Đổi mã PIN thành công' : 'Cài đặt mã PIN mới thành công', $auditCtx);
        return ['ok' => true];
    }

    /**
     * @param array<string, mixed> $account
     * @return array{ok: bool, error?: string}
     */
    public static function unlock(array $account, string $pin): array
    {
        $accountId = (int) $account['id'];
        $isAdmin   = (int) ($account['is_admin'] ?? 0) === 1;
        $auditCtx  = ['account_id' => $accountId, 'username' => $account['username'], 'ip' => Request::ip()];

        if (!$isAdmin && (int) ($account['server_login'] ?? -1) > 0) {
            return ['ok' => false, 'error' => 'Vui lòng thoát nhân vật khỏi game trước khi mở khóa mã PIN.'];
        }
        if (!AuthService::verifyPassword($pin, (string) $account['pin'])) {
            Logger::warning('Nhập sai mã PIN khi mở khóa', $auditCtx);
            return ['ok' => false, 'error' => 'Mã PIN không chính xác.'];
        }

        if ($isAdmin) {
            AuthService::markAdminPinVerified();
            AccountRepository::updatePinUnlocked($accountId, 0);
        } else {
            AccountRepository::updatePinUnlocked($accountId, 1);
        }

        Logger::info('Mở khóa mã PIN thành công', $auditCtx);
        return ['ok' => true];
    }

    /**
     * @param array<string, mixed> $account
     * @return array{ok: bool, error?: string}
     */
    public static function lock(array $account): array
    {
        $accountId = (int) $account['id'];
        $isAdmin   = (int) ($account['is_admin'] ?? 0) === 1;
        $auditCtx  = ['account_id' => $accountId, 'username' => $account['username'], 'ip' => Request::ip()];

        if ($isAdmin) {
            AuthService::clearPinSession();
            AccountRepository::updatePinUnlocked($accountId, 0);
            Logger::info('Khóa phiên PIN Admin', $auditCtx);
            return ['ok' => true];
        }

        if ((int) ($account['server_login'] ?? -1) > 0) {
            return ['ok' => false, 'error' => 'Vui lòng thoát nhân vật khỏi game trước khi khóa mã PIN.'];
        }

        AccountRepository::updatePinUnlocked($accountId, 0);
        Logger::info('Khóa mã PIN (Web & Game)', $auditCtx);
        return ['ok' => true];
    }

    /**
     * @param array<string, mixed> $account
     * @return array{ok: bool, error?: string}
     */
    public static function requestReset(array $account): array
    {
        $accountId = (int) $account['id'];
        if (ResetTokenService::isPending($account['pin_reset_token'] ?? null)) {
            return ['ok' => false, 'error' => 'Tài khoản đã có yêu cầu đặt lại mã PIN đang chờ xử lý.'];
        }

        $email = trim((string) ($account['email'] ?? ''));
        if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return ['ok' => false, 'error' => 'Tài khoản chưa có email hợp lệ. Vui lòng liên hệ Admin để được hỗ trợ.'];
        }

        $ttlSec = max(300, (int) config('auth.pin_reset_ttl_sec', 1800));
        $gen = ResetTokenService::generate($ttlSec);
        AccountRepository::updatePinResetRequest($accountId, $gen['payload']);

        $baseUrl   = rtrim((string) env('APP_URL', 'http://localhost'), '/');
        $resetUrl  = $baseUrl . '/pin-reset/confirm?uid=' . $accountId . '&token=' . urlencode($gen['raw']);
        $cancelUrl = $baseUrl . '/pin-reset/cancel?uid=' . $accountId . '&token=' . urlencode($gen['raw']);
        $brand     = (string) setting('ServerName', config('brand.name', 'Ngọc Rồng Bá Khí'));

        ob_start();
        View::render('emails/reset_pin', [
            'brand'     => $brand,
            'username'  => $account['username'],
            'minutes'   => (int) round($ttlSec / 60),
            'resetUrl'  => $resetUrl,
            'cancelUrl' => $cancelUrl,
        ], null);
        $body = (string) ob_get_clean();

        if (!MailService::send($email, "Đặt lại mã PIN — {$brand}", $body)) {
            AccountRepository::clearPinReset($accountId);
            return ['ok' => false, 'error' => 'Không thể gửi email xác nhận lúc này. Vui lòng thử lại sau.'];
        }

        Session::set('_pin_reset_watch', [
            'uid'   => $accountId,
            'token' => $gen['raw'],
            'email' => $email,
        ]);

        Logger::info('Tạo yêu cầu đặt lại mã PIN qua email', [
            'account_id' => $accountId,
            'username'   => $account['username'],
            'ip'         => Request::ip(),
        ]);

        return ['ok' => true];
    }

    /**
     * @return array{confirmed: bool, expired: bool, redirect?: string}
     */
    public static function getResetStatus(): array
    {
        $watch = Session::get('_pin_reset_watch');
        if (!is_array($watch) || empty($watch['uid']) || empty($watch['token'])) {
            return ['confirmed' => false, 'expired' => false];
        }

        $uid     = (int) $watch['uid'];
        $token   = (string) $watch['token'];
        $account = AccountRepository::findById($uid);
        $parsed  = $account ? ResetTokenService::verify($account['pin_reset_token'] ?? null, $token) : null;

        if ($parsed === null) {
            return ['confirmed' => false, 'expired' => true];
        }

        if ($parsed['confirmed']) {
            Session::remove('_pin_reset_watch');
            return [
                'confirmed' => true,
                'expired'   => false,
                'redirect'  => url('/pin-reset') . '?uid=' . $uid . '&token=' . urlencode($token),
            ];
        }

        return ['confirmed' => false, 'expired' => false];
    }

    /**
     * @return array{ok: bool, error?: string, directUrl?: string}
     */
    public static function confirmReset(string $uid, string $token): array
    {
        if (!ResetTokenService::isValidFormat($uid, $token)) {
            return ['ok' => false, 'error' => 'Liên kết đặt lại mã PIN không hợp lệ.'];
        }

        $account = AccountRepository::findById((int) $uid);
        if (!$account || (int) ($account['ban'] ?? 0) === 1 || ResetTokenService::verify($account['pin_reset_token'] ?? null, $token) === null) {
            return ['ok' => false, 'error' => 'Liên kết đặt lại mã PIN không hợp lệ hoặc đã hết hạn.'];
        }

        $confirmedPayload = ResetTokenService::markConfirmed((string) $account['pin_reset_token']);
        if ($confirmedPayload !== null) {
            AccountRepository::updatePinResetRequest((int) $uid, $confirmedPayload);
        }

        return [
            'ok'        => true,
            'directUrl' => url('/pin-reset') . '?uid=' . (int) $uid . '&token=' . urlencode($token),
        ];
    }

    /**
     * @return array{ok: bool, error?: string, fatal?: bool}
     */
    public static function completeReset(string $uid, string $token, string $newPin, string $confirmPin): array
    {
        if (!ResetTokenService::isValidFormat($uid, $token)) {
            return ['ok' => false, 'fatal' => true, 'error' => 'Liên kết đặt lại mã PIN không hợp lệ.'];
        }

        $accountId = (int) $uid;
        $account   = AccountRepository::findById($accountId);
        if (!$account || (int) ($account['ban'] ?? 0) === 1 || ResetTokenService::verify($account['pin_reset_token'] ?? null, $token, true) === null) {
            return ['ok' => false, 'fatal' => true, 'error' => 'Liên kết đặt lại mã PIN không hợp lệ hoặc chưa được xác nhận.'];
        }

        if (!preg_match('/^\d{6}$/', $newPin)) {
            return ['ok' => false, 'fatal' => false, 'error' => 'Mã PIN phải gồm đúng 6 chữ số.'];
        }
        if ($newPin !== $confirmPin) {
            return ['ok' => false, 'fatal' => false, 'error' => 'Xác nhận mã PIN mới không khớp.'];
        }
        if (AuthService::isWeakPin($newPin)) {
            return ['ok' => false, 'fatal' => false, 'error' => 'Mã PIN quá đơn giản (không dùng 6 số giống nhau, liên tiếp hoặc lặp).'];
        }
        if ((int) ($account['server_login'] ?? -1) > 0) {
            return ['ok' => false, 'fatal' => false, 'error' => 'Vui lòng thoát nhân vật khỏi game trước khi đặt lại mã PIN.'];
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

        return ['ok' => true];
    }

    /**
     * @param array<string, mixed> $account
     * @return array{ok: bool, error?: string}
     */
    public static function cancelResetByPin(array $account, string $pin): array
    {
        $accountId = (int) $account['id'];
        if (!AuthService::verifyPassword($pin, (string) $account['pin'])) {
            return ['ok' => false, 'error' => 'Mã PIN không chính xác.'];
        }

        AccountRepository::clearPinReset($accountId);
        Session::remove('_pin_reset_watch');
        Logger::info('Hủy yêu cầu đặt lại mã PIN trên trang tài khoản', [
            'account_id' => $accountId,
            'username'   => $account['username'],
            'ip'         => Request::ip(),
        ]);

        return ['ok' => true];
    }

    /**
     * @return array{ok: bool, error?: string}
     */
    public static function cancelResetByEmail(string $uid, string $token): array
    {
        if (!ResetTokenService::isValidFormat($uid, $token)) {
            return ['ok' => false, 'error' => 'Liên kết hủy yêu cầu không hợp lệ.'];
        }

        $account = AccountRepository::findById((int) $uid);
        if (!$account || ResetTokenService::verify($account['pin_reset_token'] ?? null, $token) === null) {
            return ['ok' => false, 'error' => 'Yêu cầu đặt lại mã PIN không tồn tại hoặc đã hết hạn.'];
        }

        AccountRepository::clearPinReset((int) $uid);
        Session::remove('_pin_reset_watch');
        Logger::warning('Hủy yêu cầu đặt lại mã PIN từ link email', [
            'account_id' => (int) $uid,
            'username'   => $account['username'],
            'ip'         => Request::ip(),
        ]);

        return ['ok' => true];
    }
}
