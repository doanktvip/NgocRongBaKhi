<?php

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Request;
use App\Repositories\PaymentRepository;

class TransactionController extends Controller
{
    private PaymentRepository $paymentRepo;

    public function __construct()
    {
        $this->paymentRepo = new PaymentRepository();
    }

    public function index(): void
    {
        $type = Request::input('type', 'card');
        $search = trim(Request::input('search', ''));
        $page = (int) Request::input('page', 1);

        $transactions = [];
        if ($type === 'bank') {
            $transactions = $this->paymentRepo->getBankTransactions($search, $page, 25);
        } else {
            $transactions = $this->paymentRepo->getCardTransactions($search, $page, 25);
        }

        $this->view('admin/transactions', [
            'title'        => 'Lịch Sử Giao Dịch & Biến Động Số Dư',
            'type'         => $type,
            'search'       => $search,
            'transactions' => $transactions
        ], 'layouts/admin');
    }
}
