<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Flash;
use App\Core\Logger;
use App\Core\Paginator;
use App\Core\Request;
use App\Repositories\Admin\AdminTransferRepository;
use App\Services\Admin\AdminAuditService;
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

        if (!in_array($status, ['all', '2', '1', '0', '-1'], true)) {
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
            AdminAuditService::record('transfer.approve', 'bank_transfer', $txId, ['mode' => 'offline']);
            Flash::success('Đã duyệt và cộng tiền thành công cho giao dịch.');
        } elseif ($result === 'online' || $result === 'syncing') {
            $tx = AdminTransferRepository::findPendingWithAccount($txId);
            $sv = (int) ($tx['server_login'] ?? -1);
            $accountId = (int) ($tx['account_id'] ?? 0);
            $amount = max(0, (int) ($tx['amount'] ?? 0));

            if ($tx && $sv > 0 && $accountId > 0) {
                if ($result === 'online' && !AdminTransferRepository::claimForOnlineSync($txId)) {
                    Flash::error('Giao dịch này đang được đồng bộ hoặc đã được xử lý bởi luồng khác.');
                    $this->redirect('/admin/transfers');
                    return;
                }

                $synced = true;
                $uncertain = false;
                $syncMsg = '';
                if ($amount > 0) {
                    $sync = GameServerBridge::callServer($sv, '/api/admin/player/sync-account', [
                        'account_id'      => $accountId,
                        'vnd_delta'       => $amount,
                        'idempotency_key' => AdminTransferRepository::buildSyncIdempotencyKey($txId),
                    ]);
                    $synced = $sync['synced'];
                    $uncertain = !empty($sync['uncertain']);
                    $syncMsg = $sync['message'];
                }

                if ($synced) {
                    $mark = AdminTransferRepository::markApprovedAfterOnlineVndSync($txId);
                    if ($mark === 'ok') {
                        Logger::warning('Admin duyệt cộng tiền giao dịch nạp (live online)', [
                            'transfer_id' => $txId,
                            'account_id'  => $accountId,
                            'amount'      => $amount,
                            'admin'       => auth()['username'] ?? '',
                        ]);
                        AdminAuditService::record('transfer.approve', 'bank_transfer', $txId, [
                            'mode'       => 'live',
                            'account_id' => $accountId,
                            'amount'     => $amount,
                            'server_id'  => $sv,
                        ]);
                        Flash::success('Đã duyệt và đồng bộ cộng tiền live cho tài khoản đang online.');
                    } else {
                        Flash::error('Giao dịch đã được xử lý trước đó.');
                    }
                    $this->redirect('/admin/transfers');
                    return;
                }

                if ($uncertain) {
                    Flash::error('Đồng bộ gặp timeout hoặc lỗi không xác định (' . $syncMsg . '). Giao dịch được giữ ở trạng thái Đang đồng bộ — hãy bấm "Thử đồng bộ lại" để đối soát an toàn không cộng đúp.');
                } else {
                    AdminTransferRepository::releaseOnlineSyncClaim($txId);
                    Flash::error('Không kết nối được tới Game Server để cộng tiền live: ' . $syncMsg);
                }
                $this->redirect('/admin/transfers');
                return;
            }

            if ($result === 'syncing') {
                Flash::error('Giao dịch đang ở trạng thái Đang đồng bộ nhưng tài khoản không còn online — hãy kiểm tra số dư thực tế trước khi xử lý.');
            } else {
                Flash::error('Người chơi đang online trong game. Vui lòng yêu cầu thoát game trước khi duyệt cộng tiền.');
            }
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
            AdminAuditService::record('transfer.reject', 'bank_transfer', $txId);
            Flash::success('Đã từ chối giao dịch.');
        }

        $this->redirect('/admin/transfers');
    }
}
