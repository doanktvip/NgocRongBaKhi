<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Flash;
use App\Core\Logger;
use App\Core\Paginator;
use App\Core\Request;
use App\Repositories\Admin\AdminAccountDetailRepository;
use App\Repositories\Admin\AdminAccountRepository;
use App\Repositories\ServerRepository;
use App\Services\Admin\AdminAuditService;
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

        $serverPlayers = AdminAccountDetailRepository::getPlayersAcrossServers($accountId);
        $recentTransfers = AdminAccountDetailRepository::getRecentTransfers($accountId, 10);
        $recentExchanges = AdminAccountDetailRepository::getRecentExchanges($accountId, 10);
        $servers = ServerRepository::getActiveServers();

        $this->view('admin/accounts/show', [
            'title'           => 'Chi tiết tài khoản #' . $accountId,
            'account'         => $account,
            'serverPlayers'   => $serverPlayers,
            'recentTransfers' => $recentTransfers,
            'recentExchanges' => $recentExchanges,
            'servers'         => $servers,
            'scripts'         => ['js/pages/admin-account-gift.js'],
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
            AdminAuditService::record('account.ban', 'account', $accountId, [
                'username' => (string) ($acc['username'] ?? ''),
                'ban'      => (int) ($acc['ban'] ?? 0),
            ]);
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
            AdminAuditService::record('account.active', 'account', $accountId, [
                'username' => (string) ($acc['username'] ?? ''),
                'active'   => (int) ($acc['active'] ?? 0),
            ]);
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
            AdminAuditService::record('account.balance', 'account', $accountId, [
                'currency' => $currency,
                'delta'    => $delta,
                'mode'     => 'offline',
                'reason'   => $reason !== '' ? $reason : '(không ghi)',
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
                if ($sync['synced']) {
                    Logger::warning('Admin điều chỉnh số dư live', [
                        'target_id' => $accountId,
                        'currency'  => $currency,
                        'delta'     => $delta,
                        'reason'    => $reason !== '' ? $reason : '(không ghi)',
                        'admin'     => auth()['username'] ?? '',
                    ]);
                    AdminAuditService::record('account.balance', 'account', $accountId, [
                        'currency'  => $currency,
                        'delta'     => $delta,
                        'mode'      => 'live',
                        'server_id' => $sv,
                        'reason'    => $reason !== '' ? $reason : '(không ghi)',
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
            AdminAuditService::record('account.reset_pin', 'account', $accountId);
            Flash::success('Đã gỡ mã PIN của tài khoản.');
        }
        $this->redirect($accountId > 0 ? '/admin/accounts/' . $accountId : '/admin/accounts');
    }

    public function sendGift(string $id): void
    {
        $accountId = ctype_digit($id) ? (int) $id : 0;
        $account = $accountId > 0 ? AdminAccountRepository::findById($accountId) : null;
        if ($account === null) {
            Flash::error('Không tìm thấy tài khoản.');
            $this->redirect('/admin/accounts');
            return;
        }

        $serverId = (int) Request::post('server_id', 0);
        $gold     = max(0, min(200000000000, (int) Request::post('gold', 0)));
        $gem      = max(0, min(1000000000, (int) Request::post('gem', 0)));
        $ruby     = max(0, min(1000000000, (int) Request::post('ruby', 0)));
        $message  = mb_substr(trim((string) Request::post('message', '')), 0, 300, 'UTF-8');

        $rawItemId = trim((string) Request::post('item_id', ''));
        $itemId = ($rawItemId !== '' && ctype_digit($rawItemId)) ? (int) $rawItemId : -1;
        $itemQty = max(1, min(99999, (int) Request::post('item_qty', 1)));

        $items = [];
        if ($itemId >= 0) {
            $optIds = Request::post('opt_id', []);
            $optParams = Request::post('opt_param', []);
            $options = [];
            if (is_array($optIds)) {
                $optCount = min(15, count($optIds));
                for ($i = 0; $i < $optCount; $i++) {
                    $oidRaw = trim((string) ($optIds[$i] ?? ''));
                    if ($oidRaw === '' || !ctype_digit($oidRaw)) {
                        continue;
                    }
                    $param = is_array($optParams) ? (int) ($optParams[$i] ?? 0) : 0;
                    $options[] = ['id' => (int) $oidRaw, 'param' => $param];
                }
            }
            $items[] = [
                'item_id'  => $itemId,
                'quantity' => $itemQty,
                'options'  => $options,
            ];
        }

        if ($serverId <= 0) {
            Flash::error('Vui lòng chọn máy chủ nhận quà.');
            $this->redirect('/admin/accounts/' . $accountId);
            return;
        }

        if ($gold <= 0 && $gem <= 0 && $ruby <= 0 && $items === []) {
            Flash::error('Vui lòng nhập ít nhất một phần quà (vàng, ngọc, hồng ngọc hoặc vật phẩm).');
            $this->redirect('/admin/accounts/' . $accountId);
            return;
        }

        $payload = [
            'account_id' => $accountId,
            'gold'       => $gold,
            'gem'        => $gem,
            'ruby'       => $ruby,
            'items'      => $items,
            'message'    => $message,
        ];

        $res = GameServerBridge::callServer($serverId, '/api/admin/player/send-gift', $payload);
        AdminAuditService::record('player.send_gift', 'account', $accountId, [
            'server_id' => $serverId,
            'gold'      => $gold,
            'gem'       => $gem,
            'ruby'      => $ruby,
            'item_id'   => $itemId >= 0 ? $itemId : null,
            'item_qty'  => $itemId >= 0 ? $itemQty : null,
            'synced'    => $res['synced'] ? 1 : 0,
            'message'   => $message !== '' ? $message : '(mặc định)',
        ]);

        if ($res['synced']) {
            $data = $res['data'];
            $modeLabel = !empty($data['online']) ? 'trực tiếp (Online)' : 'vào Rương phụ Thượng Đế (Offline)';
            $pName = (string) ($data['player_name'] ?? ('#' . $accountId));
            Flash::success("Đã gửi quà cho nhân vật {$pName} trên Server #{$serverId} {$modeLabel}.");
        } else {
            Flash::error('Gửi quà thất bại: ' . $res['message']);
        }

        $this->redirect('/admin/accounts/' . $accountId);
    }
}
