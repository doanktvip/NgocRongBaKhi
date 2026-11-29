<?php

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Flash;
use App\Core\Session;
use App\Repositories\AccountRepository;
use App\Repositories\PlayerRepository;
use App\Repositories\PaymentRepository;

class DashboardController extends Controller
{
    private AccountRepository $accountRepo;
    private PlayerRepository $playerRepo;
    private PaymentRepository $paymentRepo;

    public function __construct()
    {
        $this->accountRepo = new AccountRepository();
        $this->playerRepo = new PlayerRepository();
        $this->paymentRepo = new PaymentRepository();
    }

    public function index(): void
    {
        $search = trim(Request::input('search', ''));
        $page = (int) Request::input('page', 1);
        $perPage = 20;

        // KPI Thống kê
        $kpi = [
            'total_accounts' => $this->accountRepo->countAll(),
            'total_players'  => $this->playerRepo->countAll(),
            'online_players' => $this->playerRepo->countOnline(),
            'revenue_today'  => $this->paymentRepo->getRevenueToday(),
            'revenue_month'  => $this->paymentRepo->getRevenueThisMonth()
        ];

        // Danh sách tài khoản
        $paginator = $this->accountRepo->getPaginatedAccounts($search, $page, $perPage);

        // Danh sách các IP có nhiều hơn 3 tài khoản (nghi vấn Clone)
        $cloneIps = $this->accountRepo->getSuspectCloneIps(3);

        $this->view('admin/dashboard', [
            'title'     => 'Quản Trị Hệ Thống - Bảng Điều Khiển',
            'kpi'       => $kpi,
            'paginator' => $paginator,
            'search'    => $search,
            'cloneIps'  => $cloneIps
        ], 'layouts/admin');
    }

    public function ban(): void
    {
        $accountId = (int) Request::input('account_id', 0);
        $status    = (int) Request::input('status', 1); // 1 = ban, 0 = unban

        $res = $this->accountRepo->setBanStatus($accountId, $status);
        if ($res) {
            Flash::success($status === 1 ? 'Đã khóa tài khoản thành công.' : 'Đã mở khóa tài khoản thành công.');
        } else {
            Flash::error('Thao tác thất bại.');
        }

        $this->redirect(url('/admin'));
    }

    public function adjustBalance(): void
    {
        $accountId = (int) Request::input('account_id', 0);
        $vnd       = (int) Request::input('vnd', 0);
        $thoiVang  = (int) Request::input('thoi_vang', 0);

        $res = $this->accountRepo->adjustBalance($accountId, $vnd, $thoiVang);
        if ($res) {
            Flash::success("Đã cộng/trừ số dư thành công cho tài khoản ID {$accountId}.");
        } else {
            Flash::error('Không thể điều chỉnh số dư.');
        }

        $this->redirect(url('/admin'));
    }

    public function banClones(): void
    {
        $ip = trim(Request::input('ip', ''));
        if (empty($ip)) {
            Flash::error('Vui lòng chỉ định địa chỉ IP cần cấm.');
            $this->redirect(url('/admin'));
            return;
        }

        $count = $this->accountRepo->banAllByIp($ip);
        Flash::success("Đã cấm IP {$ip} và khóa {$count} tài khoản liên quan.");
        $this->redirect(url('/admin'));
    }
}
