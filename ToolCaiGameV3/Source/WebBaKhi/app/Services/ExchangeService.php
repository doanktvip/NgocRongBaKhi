<?php

namespace App\Services;

use App\Core\Database;
use App\Core\Logger;
use App\Core\Session;
use PDO;

class ExchangeService
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    public function getExchangeRates(): array
    {
        return [
            ['vnd' => 10000,  'thoi_vang' => 10,   'bonus' => 0,   'label' => 'Gói Khởi Động'],
            ['vnd' => 20000,  'thoi_vang' => 22,   'bonus' => 10,  'label' => 'Gói Tập Luyện (+10%)'],
            ['vnd' => 50000,  'thoi_vang' => 60,   'bonus' => 20,  'label' => 'Gói Chiến Binh (+20%)'],
            ['vnd' => 100000, 'thoi_vang' => 130,  'bonus' => 30,  'label' => 'Gói Siêu Xayda (+30%)'],
            ['vnd' => 200000, 'thoi_vang' => 280,  'bonus' => 40,  'label' => 'Gói Bản Năng Vô Cực (+40%)'],
            ['vnd' => 500000, 'thoi_vang' => 750,  'bonus' => 50,  'label' => 'Gói Thần Hủy Diệt (+50%)'],
        ];
    }

    public function exchangeVndToThoiVang(int $accountId, int $vndAmount): array
    {
        if ($vndAmount <= 0) {
            return ['success' => false, 'message' => 'Số tiền quy đổi không hợp lệ.'];
        }

        // Tìm mốc quy đổi
        $rates = $this->getExchangeRates();
        $selectedTier = null;
        foreach ($rates as $r) {
            if ($r['vnd'] === $vndAmount) {
                $selectedTier = $r;
                break;
            }
        }

        if (!$selectedTier) {
            return ['success' => false, 'message' => 'Mốc quy đổi không tồn tại trong hệ thống.'];
        }

        $goldBarEarned = $selectedTier['thoi_vang'];

        try {
            $this->db->beginTransaction();

            // Khóa dòng tài khoản bằng SELECT ... FOR UPDATE chống Race Condition / Double-spend
            $stmt = $this->db->prepare("SELECT id, username, vnd, thoi_vang FROM account WHERE id = :id FOR UPDATE");
            $stmt->execute(['id' => $accountId]);
            $acc = $stmt->fetch();

            if (!$acc) {
                $this->db->rollBack();
                return ['success' => false, 'message' => 'Tài khoản không tồn tại.'];
            }

            if ((int)$acc['vnd'] < $vndAmount) {
                $this->db->rollBack();
                return ['success' => false, 'message' => 'Số dư VNĐ không đủ để thực hiện quy đổi gói này.'];
            }

            // Trừ VNĐ và cộng Thỏi Vàng nguyên tử
            $stmtUp = $this->db->prepare("UPDATE account SET vnd = vnd - :vnd, thoi_vang = thoi_vang + :gold_bar WHERE id = :id");
            $stmtUp->execute([
                'vnd' => $vndAmount,
                'gold_bar' => $goldBarEarned,
                'id' => $accountId
            ]);

            $this->db->commit();

            // Cập nhật session
            if (isset($_SESSION['user']) && $_SESSION['user']['id'] == $accountId) {
                $_SESSION['user']['vnd'] -= $vndAmount;
                $_SESSION['user']['thoi_vang'] += $goldBarEarned;
            }

            Logger::info("Exchanged VND to ThoiVang: {$acc['username']}", [
                'accountId' => $accountId,
                'vnd' => $vndAmount,
                'thoi_vang' => $goldBarEarned
            ]);

            return [
                'success' => true,
                'message' => "Quy đổi thành công {$vndAmount}đ sang {$goldBarEarned} Thỏi Vàng! Vui lòng vào game kiểm tra hành trang."
            ];
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            Logger::error("Exchange error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Lỗi xử lý giao dịch cơ sở dữ liệu.'];
        }
    }

    public function activateMember(int $accountId): array
    {
        $activationFee = 10000;

        try {
            $this->db->beginTransaction();

            $stmt = $this->db->prepare("SELECT id, username, vnd, active FROM account WHERE id = :id FOR UPDATE");
            $stmt->execute(['id' => $accountId]);
            $acc = $stmt->fetch();

            if (!$acc) {
                $this->db->rollBack();
                return ['success' => false, 'message' => 'Tài khoản không tồn tại.'];
            }

            if ((int)$acc['active'] === 1) {
                $this->db->rollBack();
                return ['success' => false, 'message' => 'Tài khoản của bạn đã được kích hoạt thành viên trước đó rồi.'];
            }

            if ((int)$acc['vnd'] < $activationFee) {
                $this->db->rollBack();
                return ['success' => false, 'message' => 'Số dư không đủ 10.000 VNĐ để mở thành viên. Vui lòng nạp thêm.'];
            }

            $stmtUp = $this->db->prepare("UPDATE account SET active = 1, vnd = vnd - :fee WHERE id = :id");
            $stmtUp->execute(['fee' => $activationFee, 'id' => $accountId]);

            $this->db->commit();

            if (isset($_SESSION['user']) && $_SESSION['user']['id'] == $accountId) {
                $_SESSION['user']['active'] = 1;
                $_SESSION['user']['vnd'] -= $activationFee;
            }

            Logger::info("Activated member: {$acc['username']}", ['accountId' => $accountId]);
            return [
                'success' => true,
                'message' => 'Mở thành viên thành công! Bạn hiện đã có quyền giao dịch và mở rương toàn quyền trong game.'
            ];
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            Logger::error("Activate error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Lỗi xử lý kích hoạt thành viên.'];
        }
    }
}
