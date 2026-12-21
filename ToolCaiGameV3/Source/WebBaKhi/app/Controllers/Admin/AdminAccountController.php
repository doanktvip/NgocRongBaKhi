<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Flash;
use App\Core\Logger;
use App\Core\Paginator;
use App\Core\Request;
use App\Repositories\Admin\AdminAccountRepository;
use App\Services\GameServerBridge;

class AdminAccountController extends Controller
{
    public function index(): void
    {
        $page    = max(1, (int) Request::query('page', 1));
        $perPage = max(1, (int) config('pagination.admin_accounts_per_page', 20));
        $keyword = trim((string) Request::query('q', ''));
        $filter  = (string) Request::query('filter', 'all');
        if (!in_array($filter, ['all', 'banned', 'online', 'admin'], true)) {
            $filter = 'all';
        }

        $result    = AdminAccountRepository::paginate($page, $perPage, $keyword, $filter);
        $paginator = new Paginator($result['total'], $page, $perPage);

        $query = [];
        if ($keyword !== '') {
            $query['q'] = $keyword;
        }
        if ($filter !== 'all') {
            $query['filter'] = $filter;
        }
        $baseUrl = '/admin/accounts' . ($query !== [] ? '?' . http_build_query($query) : '');

        $this->view('admin/accounts/index', [
            'title'     => 'Quản lý tài khoản',
            'accounts'  => $result['items'],
            'paginator' => $paginator,
            'baseUrl'   => $baseUrl,
            'keyword'   => $keyword,
            'filter'    => $filter,
        ], 'layouts/admin');
    }

    public function show(string $id): void
    {
        $accountId = ctype_digit($id) ? (int) $id : 0;
        $account   = $accountId > 0 ? AdminAccountRepository::findById($accountId) : null;
        if ($account === null) {
            Flash::error('Không tìm thấy tài khoản.');
            $this->redirect('/admin/accounts');
            return;
        }

        $this->view('admin/accounts/show', [
            'title'   => 'Chi tiết tài khoản #' . $accountId,
            'account' => $account,
        ], 'layouts/admin');
    }

    public function toggleBan(string $id): void
    {
        $accountId = ctype_digit($id) ? (int) $id : 0;
        if ($accountId <= 0 || !AdminAccountRepository::toggleBan($accountId)) {
            Flash::error('Không thể cập nhật trạng thái khóa (không áp dụng cho Admin).');
        } else {
            Logger::warning('Admin đổi trạng thái ban tài khoản', ['target_id' => $accountId, 'admin' => auth()['username'] ?? '']);
            $acc = AdminAccountRepository::findById($accountId);
            $sv  = (int) ($acc['server_login'] ?? -1);
            if ($acc && (int) ($acc['ban'] ?? 0) === 1 && $sv > 0) {
                $sync = GameServerBridge::callServer($sv, '/api/admin/player/kick', ['account_id' => $accountId]);
                Flash::success('Đã khóa tài khoản. (' . $sync['message'] . ')');
            } else {
                Flash::success('Đã cập nhật trạng thái khóa tài khoản.');
            }
        }
        $this->redirect($accountId > 0 ? '/admin/accounts/' . $accountId : '/admin/accounts');
    }

    public function toggleActive(string $id): void
    {
        $accountId = ctype_digit($id) ? (int) $id : 0;
        if ($accountId <= 0 || !AdminAccountRepository::toggleActive($accountId)) {
            Flash::error('Không thể cập nhật trạng thái thành viên.');
        } else {
            Logger::info('Admin đổi trạng thái active tài khoản', ['target_id' => $accountId, 'admin' => auth()['username'] ?? '']);
            $acc = AdminAccountRepository::findById($accountId);
            $sv  = (int) ($acc['server_login'] ?? -1);
            if ($acc && $sv > 0) {
                $sync = GameServerBridge::callServer($sv, '/api/admin/player/sync-account', [
                    'account_id' => $accountId,
                    'active'     => (int) ($acc['active'] ?? 0),
                ]);
                Flash::success('Đã cập nhật trạng thái thành viên. (' . $sync['message'] . ')');
            } else {
                Flash::success('Đã cập nhật trạng thái thành viên.');
            }
        }
        $this->redirect($accountId > 0 ? '/admin/accounts/' . $accountId : '/admin/accounts');
    }

    public function adjustBalance(string $id): void
    {
        $accountId = ctype_digit($id) ? (int) $id : 0;
        $currency  = (string) Request::post('currency', 'vnd');
        $delta     = (int) Request::post('delta', 0);
        $reason    = mb_substr(trim((string) Request::post('reason', '')), 0, 255, 'UTF-8');

        if ($accountId <= 0 || $delta === 0 || !in_array($currency, ['vnd', 'hong_ngoc'], true)) {
            Flash::error('Thông tin điều chỉnh số dư không hợp lệ.');
            $this->redirect($accountId > 0 ? '/admin/accounts/' . $accountId : '/admin/accounts');
            return;
        }

        $status = AdminAccountRepository::adjustBalance($accountId, $currency, $delta);
        if ($status === 'ok') {
            Logger::warning('Admin điều chỉnh số dư', [
                'target_id' => $accountId,
                'currency'  => $currency,
                'delta'     => $delta,
                'reason'    => $reason !== '' ? $reason : '(không ghi)',
                'admin'     => auth()['username'] ?? '',
            ]);
            Flash::success('Đã điều chỉnh số dư thành công.');
        } elseif ($status === 'online') {
            $acc = AdminAccountRepository::findById($accountId);
            $sv  = (int) ($acc['server_login'] ?? -1);
            if ($currency === 'vnd' && $sv > 0) {
                $sync = GameServerBridge::callServer($sv, '/api/admin/player/sync-account', [
                    'account_id' => $accountId,
                    'vnd_delta'  => $delta,
                ]);
                if (!empty($sync['synced'])) {
                    Logger::warning('Admin điều chỉnh số dư live', [
                        'target_id' => $accountId,
                        'currency'  => $currency,
                        'delta'     => $delta,
                        'reason'    => $reason !== '' ? $reason : '(không ghi)',
                        'admin'     => auth()['username'] ?? '',
                    ]);
                    Flash::success('Đã đồng bộ số dư live cho tài khoản đang online.');
                    $this->redirect('/admin/accounts/' . $accountId);
                    return;
                }
            }
            Flash::error('Không thể điều chỉnh số dư khi tài khoản đang online trong game.');
        } elseif ($status === 'insufficient') {
            Flash::error('Số dư hiện tại không đủ để trừ.');
        } else {
            Flash::error('Không thể điều chỉnh số dư.');
        }

        $this->redirect('/admin/accounts/' . $accountId);
    }

    public function resetPin(string $id): void
    {
        $accountId = ctype_digit($id) ? (int) $id : 0;
        if ($accountId <= 0 || !AdminAccountRepository::resetPin($accountId)) {
            Flash::error('Không thể gỡ mã PIN.');
        } else {
            Logger::warning('Admin gỡ mã PIN tài khoản', ['target_id' => $accountId, 'admin' => auth()['username'] ?? '']);
            Flash::success('Đã gỡ mã PIN của tài khoản.');
        }
        $this->redirect($accountId > 0 ? '/admin/accounts/' . $accountId : '/admin/accounts');
    }
}
