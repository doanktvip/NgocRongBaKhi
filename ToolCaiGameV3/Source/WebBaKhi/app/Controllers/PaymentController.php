<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Flash;
use App\Core\Session;
use App\Services\PaymentService;
use App\Repositories\PaymentRepository;

class PaymentController extends Controller
{
    private PaymentService $paymentService;
    private PaymentRepository $paymentRepo;

    public function __construct()
    {
        $this->paymentService = new PaymentService();
        $this->paymentRepo = new PaymentRepository();
    }

    public function index(): void
    {
        $userId = (int) Session::get('user_id');
        $user = Session::get('user');
        $username = $user['username'] ?? '';

        // Nội dung chuyển khoản chuẩn
        $transferContent = "BAKHI " . strtoupper($username);

        // Lịch sử nạp thẻ & chuyển khoản
        $cardHistory = $this->paymentRepo->getCardHistoryByAccountId($userId, 10);
        $bankHistory = $this->paymentRepo->getBankHistoryByAccountId($userId, 10);

        $this->view('payment/index', [
            'title'           => 'Nạp Tiền Vào Game - Ngọc Rồng Ba Khí',
            'username'        => $username,
            'transferContent' => $transferContent,
            'cardHistory'     => $cardHistory,
            'bankHistory'     => $bankHistory
        ]);
    }

    public function card(): void
    {
        $userId   = (int) Session::get('user_id');
        $telco    = strtoupper(trim(Request::input('telco', '')));
        $amount   = (int) Request::input('amount', 0);
        $serial   = trim(Request::input('serial', ''));
        $pin      = trim(Request::input('pin', ''));

        if (empty($telco) || $amount <= 0 || empty($serial) || empty($pin)) {
            Flash::error('Vui lòng điền đầy đủ loại thẻ, mệnh giá, số serial và mã thẻ.');
            $this->redirect(url('/payment'));
            return;
        }

        $res = $this->paymentService->submitCardCharge($userId, $telco, $amount, $serial, $pin);

        if ($res['success']) {
            Flash::success($res['message']);
        } else {
            Flash::error($res['message']);
        }

        $this->redirect(url('/payment'));
    }
}
