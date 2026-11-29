<?php

namespace App\Repositories;

use App\Core\Database;
use PDO;

class PaymentRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    public function createCard(array $data): int
    {
        $sql = "INSERT INTO card_transactions (account_id, username, server_id, telco, amount, declared_amount, serial, pin, request_id, status, created_at, updated_at) 
                VALUES (:acc_id, :username, :server, :telco, :amount, :declared, :serial, :pin, :req_id, 0, NOW(), NOW())";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'acc_id' => $data['account_id'],
            'username' => $data['username'],
            'server' => $data['server_id'] ?? 's1',
            'telco' => strtoupper($data['telco']),
            'amount' => 0,
            'declared' => $data['declared_amount'],
            'serial' => $data['serial'],
            'pin' => $data['pin'],
            'req_id' => $data['request_id']
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function findCardByRequestId(string $requestId): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM card_transactions WHERE request_id = :req_id LIMIT 1");
        $stmt->execute(['req_id' => $requestId]);
        return $stmt->fetch() ?: null;
    }

    public function updateCardStatus(string $requestId, int $status, int $realAmount, ?string $message = null, ?string $transCode = null): bool
    {
        $stmt = $this->db->prepare("UPDATE card_transactions SET status = :status, amount = :amount, message = :msg, transaction_code = :code, updated_at = NOW() WHERE request_id = :req_id");
        return $stmt->execute([
            'status' => $status,
            'amount' => $realAmount,
            'msg' => $message,
            'code' => $transCode,
            'req_id' => $requestId
        ]);
    }

    public function getCardHistory(int $accountId, int $limit = 20): array
    {
        $stmt = $this->db->prepare("SELECT * FROM card_transactions WHERE account_id = :acc_id ORDER BY id DESC LIMIT :limit");
        $stmt->bindValue(':acc_id', $accountId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function createBankTransfer(array $data): int
    {
        $sql = "INSERT INTO bank_transfers (transaction_id, account_id, username, amount, thoi_vang_nhan, description, bank_name, status, is_credited, created_at)
                VALUES (:trans_id, :acc_id, :username, :amount, :thoi_vang, :desc, :bank, 1, 1, NOW())";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'trans_id' => $data['transaction_id'],
            'acc_id' => $data['account_id'],
            'username' => $data['username'],
            'amount' => $data['amount'],
            'thoi_vang' => $data['thoi_vang_nhan'] ?? 0,
            'desc' => $data['description'] ?? '',
            'bank' => $data['bank_name'] ?? 'VietQR'
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function isBankTransactionExists(string $transactionId): bool
    {
        $stmt = $this->db->prepare("SELECT id FROM bank_transfers WHERE transaction_id = :tid LIMIT 1");
        $stmt->execute(['tid' => $transactionId]);
        return (bool)$stmt->fetch();
    }

    public function getBankHistory(int $accountId, int $limit = 20): array
    {
        $stmt = $this->db->prepare("SELECT * FROM bank_transfers WHERE account_id = :acc_id ORDER BY id DESC LIMIT :limit");
        $stmt->bindValue(':acc_id', $accountId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getRecentTransactions(int $limit = 30): array
    {
        $stmt = $this->db->prepare("SELECT id, transaction_id, username, amount, description, bank_name, created_at, 'bank' as type FROM bank_transfers 
                                    ORDER BY id DESC LIMIT :limit");
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getTodayRevenue(): int
    {
        $bankToday = (int)$this->db->query("SELECT COALESCE(SUM(amount), 0) FROM bank_transfers WHERE DATE(created_at) = CURDATE() AND is_credited = 1")->fetchColumn();
        $cardToday = 0;
        try {
            $cardToday = (int)$this->db->query("SELECT COALESCE(SUM(amount), 0) FROM card_transactions WHERE DATE(created_at) = CURDATE() AND status = 1")->fetchColumn();
        } catch (\Throwable $e) {}
        return $bankToday + $cardToday;
    }

    public function getTotalRevenue(): int
    {
        $bankTotal = (int)$this->db->query("SELECT COALESCE(SUM(amount), 0) FROM bank_transfers WHERE is_credited = 1")->fetchColumn();
        $cardTotal = 0;
        try {
            $cardTotal = (int)$this->db->query("SELECT COALESCE(SUM(amount), 0) FROM card_transactions WHERE status = 1")->fetchColumn();
        } catch (\Throwable $e) {}
        return $bankTotal + $cardTotal;
    }
}
