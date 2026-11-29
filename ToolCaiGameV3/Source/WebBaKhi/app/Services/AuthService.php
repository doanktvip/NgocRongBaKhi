<?php

namespace App\Services;

use App\Core\Database;
use App\Core\Logger;
use App\Core\Session;
use App\Repositories\AccountRepository;
use PDO;

class AuthService
{
    private AccountRepository $accountRepo;
    private PDO $db;

    public function __construct()
    {
        $this->accountRepo = new AccountRepository();
        $this->db = Database::getInstance();
    }

    public function login(string $username, string $password): array
    {
        $account = $this->accountRepo->findByUsername($username);

        if (!$account) {
            return ['success' => false, 'message' => 'Tài khoản không tồn tại trên hệ thống.'];
        }

        // Tương thích Java Server: so sánh password (plaintext hoặc hash)
        $isValid = ($account['password'] === $password) || password_verify($password, $account['password']);
        if (!$isValid) {
            return ['success' => false, 'message' => 'Mật khẩu đăng nhập không chính xác.'];
        }

        if (!empty($account['ban']) && (int)$account['ban'] === 1) {
            return ['success' => false, 'message' => 'Tài khoản này đang bị khóa bởi Ban Quản Trị.'];
        }

        // Kiểm tra IP có bị cấm không
        $clientIp = (new \App\Core\Request())->ip();
        if ($this->accountRepo->isIpBanned($clientIp)) {
            return ['success' => false, 'message' => 'Địa chỉ IP của bạn đã bị cấm truy cập.'];
        }

        // Cập nhật session an toàn
        Session::regenerate();
        $userData = [
            'id' => (int)$account['id'],
            'username' => $account['username'],
            'email' => $account['email'],
            'is_admin' => (int)$account['is_admin'],
            'active' => (int)$account['active'],
            'vnd' => (int)$account['vnd'],
            'thoi_vang' => (int)$account['thoi_vang'],
            'tongnap' => (int)$account['tongnap']
        ];
        Session::set('user', $userData);

        // Cập nhật last_time_login và IP
        $stmt = $this->db->prepare("UPDATE account SET last_time_login = NOW(), ip_address = :ip WHERE id = :id");
        $stmt->execute(['ip' => $clientIp, 'id' => $account['id']]);

        Logger::info("User login success: {$username}", ['id' => $account['id'], 'ip' => $clientIp]);
        return ['success' => true, 'message' => 'Đăng nhập thành công!'];
    }

    public function register(string $username, string $password, ?string $email = null, ?string $refCode = null, ?string $ip = null): array
    {
        $existing = $this->accountRepo->findByUsername($username);
        if ($existing) {
            return ['success' => false, 'message' => 'Tên tài khoản này đã có người sử dụng.'];
        }

        if (!empty($email)) {
            $existingEmail = $this->accountRepo->findByEmail($email);
            if ($existingEmail) {
                return ['success' => false, 'message' => 'Địa chỉ email này đã được đăng ký.'];
            }
        }

        try {
            $this->db->beginTransaction();

            $newId = $this->accountRepo->create($username, $password, $email, $ip);

            // Xử lý mã giới thiệu (Referral)
            if (!empty($refCode)) {
                $referrer = $this->accountRepo->findByUsername($refCode);
                if ($referrer && $referrer['id'] != $newId) {
                    $stmt = $this->db->prepare("INSERT IGNORE INTO referrals (referrer_id, referee_id, created_at) VALUES (:ref_id, :new_id, NOW())");
                    $stmt->execute(['ref_id' => $referrer['id'], 'new_id' => $newId]);
                }
            }

            $this->db->commit();
            Logger::info("New user registered: {$username}", ['id' => $newId, 'ip' => $ip]);
            return ['success' => true, 'message' => 'Đăng ký tài khoản thành công! Bạn có thể đăng nhập ngay.'];
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            Logger::error("Register error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Có lỗi xảy ra trong quá trình khởi tạo tài khoản.'];
        }
    }

    public function changePassword(int $accountId, string $oldPassword, string $newPassword): array
    {
        $account = $this->accountRepo->findById($accountId);
        if (!$account) {
            return ['success' => false, 'message' => 'Tài khoản không tồn tại.'];
        }

        $isValid = ($account['password'] === $oldPassword) || password_verify($oldPassword, $account['password']);
        if (!$isValid) {
            return ['success' => false, 'message' => 'Mật khẩu hiện tại không chính xác.'];
        }

        $ok = $this->accountRepo->updatePassword($accountId, $newPassword);
        return [
            'success' => $ok,
            'message' => $ok ? 'Đổi mật khẩu thành công! Vui lòng dùng mật khẩu mới khi vào game.' : 'Lỗi cập nhật CSDL.'
        ];
    }

    public function kickAccount(int $accountId): array
    {
        $account = $this->accountRepo->findById($accountId);
        if (!$account) {
            return ['success' => false, 'message' => 'Tài khoản không tồn tại.'];
        }

        $this->accountRepo->resetServerLogin($accountId);
        Logger::info("Account kick/reset requested: {$account['username']}", ['id' => $accountId]);

        return [
            'success' => true,
            'message' => 'Đã gửi lệnh đá tài khoản kẹt! Bạn vui lòng đợi 30 giây rồi thử đăng nhập lại game.'
        ];
    }
}
