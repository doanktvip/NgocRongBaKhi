<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Core\Logger;
use App\Services\PaymentService;
use App\Services\BankCronService;
use App\Repositories\PlayerRepository;
use App\Repositories\AccountRepository;

class ApiController extends Controller
{
    private PaymentService $paymentService;
    private BankCronService $bankCronService;
    private PlayerRepository $playerRepo;
    private AccountRepository $accountRepo;

    public function __construct()
    {
        $this->paymentService = new PaymentService();
        $this->bankCronService = new BankCronService();
        $this->playerRepo = new PlayerRepository();
        $this->accountRepo = new AccountRepository();
    }

    /**
     * Webhook nhận kết quả gạch thẻ cào từ cổng thanh toán
     */
    public function cardCallback(): void
    {
        $data = Request::all();
        Logger::info("Card Callback received: " . json_encode($data));

        $requestId = $data['request_id'] ?? $data['requestId'] ?? null;
        $status    = $data['status'] ?? null;
        $amount    = (int)($data['declared_value'] ?? $data['amount'] ?? 0);

        if (!$requestId) {
            $this->json(['status' => 'error', 'message' => 'Missing request_id'], 400);
            return;
        }

        $res = $this->paymentService->handleCallback($requestId, (int)$status, $amount);
        $this->json($res);
    }

    /**
     * Webhook nhận thông báo biến động số dư VietQR SePay
     */
    public function sepayWebhook(): void
    {
        $data = Request::all();
        Logger::info("SePay Webhook received: " . json_encode($data));

        // Format webhook chuẩn từ SePay:
        // id, gateway, transactionDate, accountNumber, transferType, transferAmount, content, referenceCode
        $tranId      = (string)($data['id'] ?? $data['referenceCode'] ?? '');
        $gateway     = (string)($data['gateway'] ?? 'SePay');
        $amount      = (int)($data['transferAmount'] ?? 0);
        $description = (string)($data['content'] ?? '');

        if (empty($tranId) || $amount <= 0) {
            $this->json(['success' => false, 'message' => 'Invalid webhook data'], 400);
            return;
        }

        $res = $this->bankCronService->processTransaction($gateway, $tranId, $amount, $description);
        $this->json($res);
    }

    /**
     * API thống kê tổng quan máy chủ cho client / widget
     */
    public function infoGame(): void
    {
        $totalAccounts = $this->accountRepo->countAll();
        $totalPlayers  = $this->playerRepo->countAll();
        $totalOnline   = $this->playerRepo->countOnline();

        $this->json([
            'status'         => 'success',
            'server_name'    => 'Ngọc Rồng Ba Khí',
            'server_status'  => 'ONLINE',
            'online_count'   => $totalOnline,
            'player_count'   => $totalPlayers,
            'account_count'  => $totalAccounts,
            'version'        => '2.3.0',
            'timestamp'      => time()
        ]);
    }
}
