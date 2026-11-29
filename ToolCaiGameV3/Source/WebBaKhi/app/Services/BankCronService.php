<?php

namespace App\Services;

use App\Core\Database;
use App\Core\Logger;
use PDO;
use Exception;

class BankCronService
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Xử lý giao dịch ngân hàng tự động (MBBank, ACB, v.v.)
     * Cú pháp nạp chuẩn: BAKHI <username> hoặc NRO <username> hoặc NAP <username>
     */
    public function processTransaction(string $bankName, string $tranId, int $amount, string $description): array
    {
        if (empty($tranId) || $amount <= 0) {
            return ['success' => false, 'message' => 'Dữ liệu giao dịch không hợp lệ.'];
        }

        try {
            $this->db->beginTransaction();

            // 1. Kiểm tra xem giao dịch đã xử lý chưa
            $checkStmt = $this->db->prepare("SELECT id FROM bank_transfers WHERE tran_id = :tran_id FOR UPDATE");
            $checkStmt->execute([':tran_id' => $tranId]);
            if ($checkStmt->fetch()) {
                $this->db->rollBack();
                return ['success' => false, 'message' => 'Giao dịch đã được xử lý trước đó.'];
            }

            // 2. Tìm username từ nội dung chuyển khoản
            // Hỗ trợ cú pháp: BAKHI username, NRO username, NAP username, hoặc tên đăng nhập trực tiếp
            $username = $this->extractUsername($description);
            if (!$username) {
                // Lưu giao dịch chưa xác định người nhận để admin tra cứu thủ công
                $insertUnk = $this->db->prepare("
                    INSERT INTO bank_transfers (bank_name, tran_id, amount, description, status, created_at)
                    VALUES (:bank, :tran_id, :amount, :desc, 'UNMATCHED', NOW())
                ");
                $insertUnk->execute([
                    ':bank'    => $bankName,
                    ':tran_id' => $tranId,
                    ':amount'  => $amount,
                    ':desc'    => $description
                ]);
                $this->db->commit();
                Logger::warning("Bank Cron: Không nhận diện được username từ nội dung '{$description}' (Mã: {$tranId})");
                return ['success' => false, 'message' => 'Không tìm thấy username hợp lệ trong nội dung.'];
            }

            // 3. Tìm tài khoản người chơi
            $accStmt = $this->db->prepare("SELECT id, username, vnd, tongnap FROM account WHERE username = :user FOR UPDATE");
            $accStmt->execute([':user' => $username]);
            $account = $accStmt->fetch(PDO::FETCH_ASSOC);

            if (!$account) {
                $insertNoUser = $this->db->prepare("
                    INSERT INTO bank_transfers (bank_name, tran_id, amount, description, status, created_at)
                    VALUES (:bank, :tran_id, :amount, :desc, 'USER_NOT_FOUND', NOW())
                ");
                $insertNoUser->execute([
                    ':bank'    => $bankName,
                    ':tran_id' => $tranId,
                    ':amount'  => $amount,
                    ':desc'    => $description
                ]);
                $this->db->commit();
                Logger::warning("Bank Cron: Username '{$username}' không tồn tại trên hệ thống (Mã: {$tranId})");
                return ['success' => false, 'message' => "Tài khoản {$username} không tồn tại."];
            }

            $accountId = (int) $account['id'];

            // 4. Cộng tiền VND và tổng nạp vào tài khoản
            $updateAcc = $this->db->prepare("
                UPDATE account 
                SET vnd = vnd + :amount,
                    tongnap = tongnap + :amount
                WHERE id = :id
            ");
            $updateAcc->execute([
                ':amount' => $amount,
                ':id'     => $accountId
            ]);

            // 5. Lưu bản ghi bank_transfers thành công
            $insertLog = $this->db->prepare("
                INSERT INTO bank_transfers (account_id, bank_name, tran_id, amount, description, status, created_at)
                VALUES (:acc_id, :bank, :tran_id, :amount, :desc, 'SUCCESS', NOW())
            ");
            $insertLog->execute([
                ':acc_id'  => $accountId,
                ':bank'    => $bankName,
                ':tran_id' => $tranId,
                ':amount'  => $amount,
                ':desc'    => $description
            ]);

            $this->db->commit();

            Logger::info("Bank Cron Success: Nạp +{$amount}đ cho tài khoản {$username} qua {$bankName} (Mã: {$tranId})");
            return [
                'success' => true,
                'message' => "Cộng thành công {$amount}đ cho tài khoản {$username}.",
                'username' => $username,
                'amount' => $amount
            ];

        } catch (Exception $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            Logger::error("Bank Cron Error [{$tranId}]: " . $e->getMessage());
            return ['success' => false, 'message' => 'Lỗi xử lý giao dịch: ' . $e->getMessage()];
        }
    }

    /**
     * Tách username từ nội dung chuyển khoản bằng Regex
     */
    public function extractUsername(string $description): ?string
    {
        $desc = strtoupper(trim($description));

        // Mẫu 1: BAKHI <username> hoặc NRO <username> hoặc NAP <username>
        if (preg_match('/(?:BAKHI|NRO|NAP|NROBAKHI)\s*([a-zA-Z0-9_]{3,20})/i', $desc, $matches)) {
            return strtolower($matches[1]);
        }

        // Mẫu 2: Chuỗi liền không dấu cách như BAKHIusername
        if (preg_match('/(?:BAKHI|NRO|NAP)([a-zA-Z0-9_]{3,20})/i', $desc, $matches)) {
            return strtolower($matches[1]);
        }

        return null;
    }
}
