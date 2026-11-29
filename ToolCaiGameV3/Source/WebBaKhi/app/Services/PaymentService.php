<?php

namespace App\Services;

use App\Core\Database;
use App\Core\Logger;
use App\Repositories\AccountRepository;
use App\Repositories\PaymentRepository;
use PDO;

class PaymentService
{
    private PaymentRepository $paymentRepo;
    private AccountRepository $accountRepo;
    private PDO $db;

    public function __construct()
    {
        $this->paymentRepo = new PaymentRepository();
        $this->accountRepo = new AccountRepository();
        $this->db = Database::getInstance();
    }

    public function submitCard(int $accountId, string $username, string $server, string $telco, int $declaredAmount, string $serial, string $pin): array
    {
        $requestId = 'CARD_' . date('YmdHis') . '_' . bin2hex(random_bytes(4));

        $this->paymentRepo->createCard([
            'account_id' => $accountId,
            'username' => $username,
            'server_id' => $server,
            'telco' => $telco,
            'declared_amount' => $declaredAmount,
            'serial' => $serial,
            'pin' => $pin,
            'request_id' => $requestId
        ]);

        $apiUrl = env('CARD_API_URL');
        $partnerId = env('CARD_PARTNER_ID');
        $partnerKey = env('CARD_PARTNER_KEY');

        // Gửi tới API gạch thẻ cào nếu đã cấu hình
        if (!empty($apiUrl) && !empty($partnerId) && !empty($partnerKey)) {
            $sign = md5($partnerKey . $pin . $serial);
            $postData = [
                'telco' => strtoupper($telco),
                'code' => $pin,
                'serial' => $serial,
                'amount' => $declaredAmount,
                'request_id' => $requestId,
                'partner_id' => $partnerId,
                'sign' => $sign,
                'command' => 'charging'
            ];

            $ch = curl_init($apiUrl);
            curl_setopt($ch, CURLOPT_POST, 1);
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postData));
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 15);
            $res = curl_exec($ch);
            curl_close($ch);

            Logger::info("Sent card charging API: {$requestId}", ['res' => $res]);
        }

        return [
            'success' => true,
            'request_id' => $requestId,
            'message' => 'Thẻ cào đã được gửi lên hệ thống kiểm duyệt tự động. Vui lòng chờ 30s - 2 phút!'
        ];
    }

    public function processCardCallback(array $params): array
    {
        $requestId = $params['request_id'] ?? '';
        $status = (int)($params['status'] ?? 0);
        $realAmount = (int)($params['amount'] ?? 0);
        $message = $params['message'] ?? '';
        $transCode = $params['trans_id'] ?? null;

        if (empty($requestId)) {
            return ['status' => 'error', 'message' => 'Missing request_id'];
        }

        $card = $this->paymentRepo->findCardByRequestId($requestId);
        if (!$card) {
            return ['status' => 'error', 'message' => 'Card transaction not found'];
        }

        if ((int)$card['status'] !== 0) {
            return ['status' => 'error', 'message' => 'Card already processed'];
        }

        try {
            $this->db->beginTransaction();

            $newStatus = ($status === 1) ? 1 : 2;
            $this->paymentRepo->updateCardStatus($requestId, $newStatus, $realAmount, $message, $transCode);

            // Nếu thẻ đúng -> cộng tiền VND và TongNap vào tài khoản
            if ($newStatus === 1 && $realAmount > 0) {
                $stmt = $this->db->prepare("UPDATE account SET vnd = vnd + :amount, tongnap = tongnap + :amount WHERE id = :id");
                $stmt->execute(['amount' => $realAmount, 'id' => $card['account_id']]);
                Logger::info("Card recharged successfully: {$card['username']}", ['amount' => $realAmount, 'requestId' => $requestId]);
            }

            $this->db->commit();
            return ['status' => 'success', 'message' => 'Callback processed successfully'];
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            Logger::error("Card callback error: " . $e->getMessage());
            return ['status' => 'error', 'message' => $e->getMessage()];
        }
    }

    public function processSepayWebhook(array $payload, ?string $token): array
    {
        $expectedToken = env('SEPAY_WEBHOOK_TOKEN');
        if (!empty($expectedToken) && !hash_equals($expectedToken, (string)$token)) {
            Logger::warning("SePay Webhook invalid token attempt", ['token' => $token]);
            return ['status' => 'error', 'message' => 'Unauthorized'];
        }

        $transId = (string)($payload['id'] ?? $payload['transaction_id'] ?? '');
        $amount = (int)($payload['transferAmount'] ?? $payload['amount'] ?? 0);
        $content = (string)($payload['content'] ?? $payload['description'] ?? '');

        if (empty($transId) || $amount <= 0) {
            return ['status' => 'error', 'message' => 'Invalid transaction data'];
        }

        if ($this->paymentRepo->isBankTransactionExists($transId)) {
            return ['status' => 'success', 'message' => 'Transaction already processed'];
        }

        // Bóc tách username từ nội dung chuyển khoản: cú pháp "bakhi username" hoặc "nrobakhi username"
        preg_match('/(?:bakhi|nrobakhi)\s+([a-zA-Z0-9_]+)/i', $content, $matches);
        $username = $matches[1] ?? null;

        if (!$username) {
            // Thử tìm theo username đơn lẻ nếu người dùng chỉ ghi mỗi username
            $words = preg_split('/\s+/', trim($content));
            foreach ($words as $w) {
                $w = trim($w);
                if (strlen($w) >= 3 && $this->accountRepo->findByUsername($w)) {
                    $username = $w;
                    break;
                }
            }
        }

        if (!$username) {
            Logger::warning("SePay transfer unmatched content: {$content}", ['transId' => $transId, 'amount' => $amount]);
            return ['status' => 'ignored', 'message' => 'No matching username in description'];
        }

        $account = $this->accountRepo->findByUsername($username);
        if (!$account) {
            return ['status' => 'ignored', 'message' => 'Account not found'];
        }

        try {
            $this->db->beginTransaction();

            $this->paymentRepo->createBankTransfer([
                'transaction_id' => $transId,
                'account_id' => $account['id'],
                'username' => $account['username'],
                'amount' => $amount,
                'thoi_vang_nhan' => 0,
                'description' => $content,
                'bank_name' => $payload['gateway'] ?? 'MBBank'
            ]);

            // Cộng tiền vào tài khoản
            $stmt = $this->db->prepare("UPDATE account SET vnd = vnd + :amount, tongnap = tongnap + :amount WHERE id = :id");
            $stmt->execute(['amount' => $amount, 'id' => $account['id']]);

            $this->db->commit();

            Logger::info("SePay Webhook credited successfully: {$username}", ['amount' => $amount, 'transId' => $transId]);
            return ['status' => 'success', 'message' => 'Credited successfully'];
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            Logger::error("SePay Webhook error: " . $e->getMessage());
            return ['status' => 'error', 'message' => $e->getMessage()];
        }
    }
}
