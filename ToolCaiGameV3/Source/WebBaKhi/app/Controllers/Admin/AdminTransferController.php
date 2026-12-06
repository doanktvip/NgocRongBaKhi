<?php

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Flash;
use App\Core\Logger;
use App\Core\Paginator;
use App\Core\Request;
use App\Repositories\Admin\AdminTransferRepository;
use App\Services\GameServerBridge;

class AdminTransferController extends Controller
{
    public function index(): void
    {
        $page     = max(1, (int) Request::query('page', 1));
        $keyword  = trim((string) Request::query('q', ''));
        $status   = (string) Request::query('status', 'all');
        $credited = (string) Request::query('credited', 'all');
        $perPage  = max(1, (int) config('pagination.admin_transfers_per_page', 20));

        if (!in_array($status, ['all', '1', '0', '-1'], true)) {
            $status = 'all';
        }
        if (!in_array($credited, ['all', '1', '0'], true)) {
            $credited = 'all';
        }

        $data      = AdminTransferRepository::paginate($page, $perPage, $keyword, $status, $credited);
        $paginator = new Paginator($data['total'], $page, $perPage);

        $this->view('admin/transfers/index', [
            'title'       => 'Quản lý Giao dịch nạp',
            'transfers'   => $data['items'],
            'totalAmount' => $data['total_amount'],
            'totalCount'  => $data['total'],
            'keyword'     => $keyword,
            'status'      => $status,
            'credited'    => $credited,
            'paginator'   => $paginator,
        ], 'layouts/admin');
    }

    public function approve(string $id): void
    {
        $txId = ctype_digit($id) ? (int) $id : 0;
        if ($txId <= 0) {
            Flash::error('Mã giao dịch không hợp lệ.');
            $this->redirect('/admin/transfers');
            return;
        }

        $result = AdminTransferRepository::approve($txId);
        if ($result === 'ok') {
            Logger::warning('Admin duyệt cộng tiền giao dịch nạp', [
                'transfer_id' => $txId,
                'admin'       => auth()['username'] ?? '',
            ]);
            Flash::success('Đã duyệt và cộng tiền thành công cho giao dịch.');
        } elseif ($result === 'online') {
            Flash::error('Người chơi đang online trong game. Vui lòng dùng GameServerBridge hoặc yêu cầu thoát game trước khi duyệt cộng tiền.');
        } elseif ($result === 'already_processed') {
            Flash::error('Giao dịch này đã được xử lý trước đó.');
        } elseif ($result === 'account_not_found') {
            Flash::error('Không tìm thấy tài khoản nhận tiền.');
        } else {
            Flash::error('Không tìm thấy giao dịch.');
        }

        $this->redirect('/admin/transfers');
    }

    public function reject(string $id): void
    {
        $txId = ctype_digit($id) ? (int) $id : 0;
        if ($txId <= 0 || !AdminTransferRepository::reject($txId)) {
            Flash::error('Không thể từ chối giao dịch này (có thể đã được xử lý).');
        } else {
            Logger::warning('Admin từ chối giao dịch nạp', [
                'transfer_id' => $txId,
                'admin'       => auth()['username'] ?? '',
            ]);
            Flash::success('Đã từ chối giao dịch.');
        }

        $this->redirect('/admin/transfers');
    }
}
