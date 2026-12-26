<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Flash;
use App\Core\Logger;
use App\Core\Paginator;
use App\Core\Request;
use App\Repositories\Admin\AdminNpcRepository;
use App\Repositories\Admin\AdminShopRepository;
use App\Services\Admin\AdminAuditService;
use App\Services\Admin\GameSyncQueue;

class AdminShopController extends Controller
{
    public function index(): void
    {
        $page    = max(1, (int) Request::query('page', 1));
        $perPage = max(1, min(100, (int) Request::query('per_page', 20)));
        $keyword = trim((string) Request::query('q', ''));
        $npcRaw  = trim((string) Request::query('npc_id', ''));
        $npcId   = preg_match('/^\d+$/', $npcRaw) ? (int) $npcRaw : null;
        $statusRaw = (string) Request::query('status', 'all');
        $status    = in_array($statusRaw, ['active', 'inactive'], true) ? $statusRaw : 'all';

        $data      = AdminShopRepository::paginateShops($page, $perPage, $keyword, $npcId, $status);
        $paginator = new Paginator($data['total'], $page, $perPage);

        $this->view('admin/shops/index', [
            'title'     => 'Quản lý Shop',
            'scripts'   => ['js/pages/admin-npcs-shops.js'],
            'shops'     => $data['items'],
            'total'     => $data['total'],
            'paginator' => $paginator,
            'perPage'   => $perPage,
            'keyword'   => $keyword,
            'npcId'     => $npcId,
            'status'    => $status,
            'npcs'      => AdminNpcRepository::listAllSummary(),
            'nextId'    => AdminShopRepository::nextShopId(),
        ], 'layouts/admin');
    }

    public function storeShop(): void
    {
        $id = max(1, (int) Request::post('id', AdminShopRepository::nextShopId()));
        if (AdminShopRepository::shopExists($id)) {
            Flash::error("Shop ID #{$id} đã tồn tại.");
            $this->redirect('/admin/shops');
            return;
        }
        $npcId = max(0, (int) Request::post('npc_id', 0));
        $tagName = strtoupper(trim((string) Request::post('tag_name', '')));
        if ($tagName === '') {
            Flash::error('Tag name shop không được để trống.');
            $this->redirect('/admin/shops');
            return;
        }
        AdminShopRepository::createShop([
            'id'        => $id,
            'npc_id'    => $npcId,
            'tag_name'  => mb_substr($tagName, 0, 50),
            'type_shop' => (int) Request::post('type_shop', 3),
            'is_active' => (string) Request::post('is_active', '1') === '0' ? 0 : 1,
        ]);
        Logger::info('Admin tạo shop mới', ['id' => $id, 'tag' => $tagName, 'admin' => auth()['username'] ?? '']);
        $sync = GameSyncQueue::syncOrQueue('shops', (string) (auth()['username'] ?? ''), [], ['shop_id' => $id]);
        Flash::success("Đã tạo shop #{$id} ({$tagName}). (" . $sync['message'] . ')');
        $this->redirect('/admin/shops/' . $id);
    }

    public function show(string $id): void
    {
        if (!preg_match('/^\d+$/', $id)) {
            Flash::error('Shop ID không hợp lệ.');
            $this->redirect('/admin/shops');
            return;
        }
        $shopId = (int) $id;
        $shop = AdminShopRepository::findShop($shopId);
        if ($shop === null) {
            Flash::error("Không tìm thấy shop #{$shopId}.");
            $this->redirect('/admin/shops');
            return;
        }
        $tabs = AdminShopRepository::listTabs($shopId);
        $activeTabId = (int) Request::query('tab_id', 0);
        $activeTab = null;
        foreach ($tabs as $t) {
            if ((int) $t['id'] === $activeTabId) {
                $activeTab = $t;
                break;
            }
        }
        if ($activeTab === null && !empty($tabs)) {
            $activeTab = $tabs[0];
        }
        $items = $activeTab ? AdminShopRepository::listItems((int) $activeTab['id']) : [];

        $this->view('admin/shops/show', [
            'title'           => 'Shop: ' . ($shop['tag_name'] ?? '#' . $shopId),
            'scripts'         => ['js/pages/admin-npcs-shops.js'],
            'shop'            => $shop,
            'tabs'            => $tabs,
            'activeTab'       => $activeTab,
            'items'           => $items,
            'npcs'            => AdminNpcRepository::listAllSummary(),
            'typeSells'       => AdminShopRepository::TYPE_SELLS,
            'optionTemplates' => AdminShopRepository::listOptionTemplates(),
        ], 'layouts/admin');
    }

    public function updateShop(string $id): void
    {
        $shopId = (int) $id;
        if (!AdminShopRepository::shopExists($shopId)) {
            Flash::error('Không tìm thấy shop.');
            $this->redirect('/admin/shops');
            return;
        }
        $tagName = strtoupper(trim((string) Request::post('tag_name', '')));
        if ($tagName === '') {
            Flash::error('Tag name không được để trống.');
            $this->redirect('/admin/shops/' . $shopId);
            return;
        }
        AdminShopRepository::updateShop($shopId, [
            'npc_id'    => max(0, (int) Request::post('npc_id', 0)),
            'tag_name'  => mb_substr($tagName, 0, 50),
            'type_shop' => (int) Request::post('type_shop', 3),
            'is_active' => (string) Request::post('is_active', '1') === '0' ? 0 : 1,
        ]);
        $sync = GameSyncQueue::syncOrQueue('shops', (string) (auth()['username'] ?? ''), [], ['shop_id' => $shopId]);
        Flash::success("Đã cập nhật shop #{$shopId}. (" . $sync['message'] . ')');
        $this->redirect('/admin/shops/' . $shopId);
    }

    public function toggleShop(string $id): void
    {
        $next = AdminShopRepository::toggleShopActive((int) $id);
        if ($next === null) {
            Flash::error('Không tìm thấy shop.');
        } else {
            $sync = GameSyncQueue::syncOrQueue('shops', (string) (auth()['username'] ?? ''), [], ['shop_id' => (int) $id]);
            Flash::success(($next === 1 ? 'Đã bật' : 'Đã tắt') . " shop #{$id}. (" . $sync['message'] . ')');
        }
        $this->redirect('/admin/shops');
    }

    public function deleteShop(string $id): void
    {
        if (AdminShopRepository::deleteShop((int) $id)) {
            AdminAuditService::record('shop.delete', 'shop', (int) $id);
            $sync = GameSyncQueue::syncOrQueue('shops', (string) (auth()['username'] ?? ''), [], ['shop_id' => (int) $id]);
            Flash::success("Đã xóa shop #{$id}. (" . $sync['message'] . ')');
        } else {
            Flash::error('Không tìm thấy shop để xóa.');
        }
        $this->redirect('/admin/shops');
    }

    // ==================== TAB CRUD ====================

    public function storeTab(string $shopId): void
    {
        $sid = (int) $shopId;
        if (!AdminShopRepository::shopExists($sid)) {
            Flash::error('Không tìm thấy shop.');
            $this->redirect('/admin/shops');
            return;
        }
        $name = trim((string) Request::post('name', ''));
        if ($name === '') {
            Flash::error('Tên tab không được để trống.');
            $this->redirect('/admin/shops/' . $sid);
            return;
        }
        $tid = AdminShopRepository::createTab($sid, mb_substr($name, 0, 50));
        $sync = GameSyncQueue::syncOrQueue('shops', (string) (auth()['username'] ?? ''), [], ['shop_id' => $sid]);
        Flash::success("Đã thêm tab '{$name}'. (" . $sync['message'] . ')');
        $this->redirect('/admin/shops/' . $sid . '?tab_id=' . $tid);
    }

    public function updateTab(string $tabId): void
    {
        $tab = AdminShopRepository::findTab((int) $tabId);
        if (!$tab) {
            Flash::error('Không tìm thấy tab.');
            $this->redirect('/admin/shops');
            return;
        }
        $name = trim((string) Request::post('name', ''));
        if ($name === '') {
            Flash::error('Tên tab không được để trống.');
            $this->redirect('/admin/shops/' . (int) $tab['shop_id'] . '?tab_id=' . (int) $tab['id']);
            return;
        }
        AdminShopRepository::updateTab(
            (int) $tab['id'],
            mb_substr($name, 0, 50),
            (int) Request::post('sort_order', (int) $tab['sort_order']),
            (string) Request::post('is_active', '1') === '0' ? 0 : 1
        );
        $sync = GameSyncQueue::syncOrQueue('shops', (string) (auth()['username'] ?? ''), [], ['tab_id' => (int) $tab['id']]);
        Flash::success("Đã cập nhật tab #{$tab['id']}. (" . $sync['message'] . ')');
        $this->redirect('/admin/shops/' . (int) $tab['shop_id'] . '?tab_id=' . (int) $tab['id']);
    }

    public function toggleTab(string $tabId): void
    {
        $tab = AdminShopRepository::findTab((int) $tabId);
        if (!$tab) {
            $this->redirect('/admin/shops');
            return;
        }
        $next = AdminShopRepository::toggleTabActive((int) $tab['id']);
        $sync = GameSyncQueue::syncOrQueue('shops', (string) (auth()['username'] ?? ''), [], ['tab_id' => (int) $tab['id']]);
        Flash::success(($next === 1 ? 'Đã hiện' : 'Đã ẩn') . " tab #{$tab['id']}. (" . $sync['message'] . ')');
        $this->redirect('/admin/shops/' . (int) $tab['shop_id'] . '?tab_id=' . (int) $tab['id']);
    }

    public function moveTab(string $tabId): void
    {
        $tab = AdminShopRepository::findTab((int) $tabId);
        if (!$tab) {
            $this->redirect('/admin/shops');
            return;
        }
        $dir = (string) Request::post('dir', 'up') === 'down' ? 'down' : 'up';
        AdminShopRepository::moveTab((int) $tab['id'], $dir);
        GameSyncQueue::syncOrQueue('shops', (string) (auth()['username'] ?? ''), [], ['tab_id' => (int) $tab['id']]);
        $this->redirect('/admin/shops/' . (int) $tab['shop_id'] . '?tab_id=' . (int) $tab['id']);
    }

    public function deleteTab(string $tabId): void
    {
        $tab = AdminShopRepository::findTab((int) $tabId);
        if (!$tab) {
            $this->redirect('/admin/shops');
            return;
        }
        $sid = (int) $tab['shop_id'];
        AdminShopRepository::deleteTab((int) $tab['id']);
        AdminAuditService::record('shop.delete', 'tab_shop', (int) $tab['id'], ['shop_id' => $sid]);
        $sync = GameSyncQueue::syncOrQueue('shops', (string) (auth()['username'] ?? ''), [], ['shop_id' => $sid]);
        Flash::success("Đã xóa tab #{$tab['id']}. (" . $sync['message'] . ')');
        $this->redirect('/admin/shops/' . $sid);
    }

    // ==================== ITEM SHOP CRUD ====================

    public function storeItem(string $tabId): void
    {
        $tab = AdminShopRepository::findTab((int) $tabId);
        if (!$tab) {
            Flash::error('Không tìm thấy tab.');
            $this->redirect('/admin/shops');
            return;
        }
        $parsed = $this->readItemFromPost();
        if (isset($parsed['error'])) {
            Flash::error($parsed['error']);
            $this->redirect('/admin/shops/' . (int) $tab['shop_id'] . '?tab_id=' . (int) $tab['id']);
            return;
        }
        AdminShopRepository::createItem(['tab_id' => (int) $tab['id']] + $parsed['data']);
        $sync = GameSyncQueue::syncOrQueue('shops', (string) (auth()['username'] ?? ''), [], ['tab_id' => (int) $tab['id']]);
        Flash::success('Đã thêm món vào shop. (' . $sync['message'] . ')');
        $this->redirect('/admin/shops/' . (int) $tab['shop_id'] . '?tab_id=' . (int) $tab['id']);
    }

    public function updateItem(string $itemId): void
    {
        $existing = AdminShopRepository::findItem((int) $itemId);
        if (!$existing) {
            Flash::error('Không tìm thấy dòng item_shop.');
            $this->redirect('/admin/shops');
            return;
        }
        $tab = AdminShopRepository::findTab((int) $existing['tab_id']);
        $parsed = $this->readItemFromPost();
        if (isset($parsed['error'])) {
            Flash::error($parsed['error']);
            $this->redirect('/admin/shops/' . (int) ($tab['shop_id'] ?? 0) . '?tab_id=' . (int) $existing['tab_id']);
            return;
        }
        AdminShopRepository::updateItem((int) $itemId, $parsed['data']);
        $sync = GameSyncQueue::syncOrQueue('shops', (string) (auth()['username'] ?? ''), [], ['item_shop_id' => (int) $itemId]);
        Flash::success("Đã cập nhật món #{$itemId}. (" . $sync['message'] . ')');
        $this->redirect('/admin/shops/' . (int) ($tab['shop_id'] ?? 0) . '?tab_id=' . (int) $existing['tab_id']);
    }

    public function toggleItemSell(string $itemId): void
    {
        $existing = AdminShopRepository::findItem((int) $itemId);
        if ($existing) {
            $tab = AdminShopRepository::findTab((int) $existing['tab_id']);
            AdminShopRepository::toggleItemFlag((int) $itemId, 'is_sell');
            GameSyncQueue::syncOrQueue('shops', (string) (auth()['username'] ?? ''), [], ['item_shop_id' => (int) $itemId]);
            $this->redirect('/admin/shops/' . (int) ($tab['shop_id'] ?? 0) . '?tab_id=' . (int) $existing['tab_id']);
            return;
        }
        $this->redirect('/admin/shops');
    }

    public function toggleItemNew(string $itemId): void
    {
        $existing = AdminShopRepository::findItem((int) $itemId);
        if ($existing) {
            $tab = AdminShopRepository::findTab((int) $existing['tab_id']);
            AdminShopRepository::toggleItemFlag((int) $itemId, 'is_new');
            GameSyncQueue::syncOrQueue('shops', (string) (auth()['username'] ?? ''), [], ['item_shop_id' => (int) $itemId]);
            $this->redirect('/admin/shops/' . (int) ($tab['shop_id'] ?? 0) . '?tab_id=' . (int) $existing['tab_id']);
            return;
        }
        $this->redirect('/admin/shops');
    }

    public function moveItem(string $itemId): void
    {
        $existing = AdminShopRepository::findItem((int) $itemId);
        if ($existing) {
            $tab = AdminShopRepository::findTab((int) $existing['tab_id']);
            $dir = (string) Request::post('dir', 'up') === 'down' ? 'down' : 'up';
            AdminShopRepository::moveItem((int) $itemId, $dir);
            GameSyncQueue::syncOrQueue('shops', (string) (auth()['username'] ?? ''), [], ['item_shop_id' => (int) $itemId]);
            $this->redirect('/admin/shops/' . (int) ($tab['shop_id'] ?? 0) . '?tab_id=' . (int) $existing['tab_id']);
            return;
        }
        $this->redirect('/admin/shops');
    }

    public function deleteItem(string $itemId): void
    {
        $existing = AdminShopRepository::findItem((int) $itemId);
        if ($existing) {
            $tab = AdminShopRepository::findTab((int) $existing['tab_id']);
            AdminShopRepository::deleteItem((int) $itemId);
            AdminAuditService::record('shop.delete', 'item_shop', (int) $itemId, ['tab_id' => (int) $existing['tab_id']]);
            $sync = GameSyncQueue::syncOrQueue('shops', (string) (auth()['username'] ?? ''), [], ['item_shop_id' => (int) $itemId]);
            Flash::success("Đã xóa món #{$itemId} khỏi shop. (" . $sync['message'] . ')');
            $this->redirect('/admin/shops/' . (int) ($tab['shop_id'] ?? 0) . '?tab_id=' . (int) $existing['tab_id']);
            return;
        }
        $this->redirect('/admin/shops');
    }

    public function searchItems(): void
    {
        $q = trim((string) Request::query('q', ''));
        $this->json(['items' => AdminShopRepository::searchItems($q)]);
    }

    public function baseOptions(string $tempId): void
    {
        $id = ctype_digit($tempId) ? (int) $tempId : -1;
        $this->json(['options' => $id >= 0 ? AdminShopRepository::listItemTemplateOptions($id) : []]);
    }

    /**
     * @return array{data?: array<string, mixed>, error?: string}
     */
    private function readItemFromPost(): array
    {
        $tempIdRaw = trim((string) Request::post('temp_id', ''));
        if (!preg_match('/^\d+$/', $tempIdRaw)) {
            return ['error' => 'Item ID (temp_id) phải là số nguyên >= 0.'];
        }
        $optIds   = Request::post('opt_id', []);
        $optMins  = Request::post('opt_min', []);
        $optMaxs  = Request::post('opt_max', []);
        $optRates = Request::post('opt_rate', []);
        $options  = [];
        if (is_array($optIds)) {
            for ($i = 0, $n = count($optIds); $i < $n; $i++) {
                $oidRaw = trim((string) ($optIds[$i] ?? ''));
                if ($oidRaw === '' || !preg_match('/^\d+$/', $oidRaw)) {
                    continue;
                }
                $omin = (int) ($optMins[$i] ?? 0);
                $omax = max($omin, (int) ($optMaxs[$i] ?? $omin));
                $rateRaw = trim((string) ($optRates[$i] ?? ''));
                $orate = ($rateRaw === '') ? 100.0 : max(0.01, min(100.0, (float) $rateRaw));
                $options[] = $orate < 100.0 ? [(int) $oidRaw, $omin, $omax, round($orate, 2)] : [(int) $oidRaw, $omin, $omax];
            }
        }
        return [
            'data' => [
                'temp_id'      => (int) $tempIdRaw,
                'quantity'     => max(1, (int) Request::post('quantity', 1)),
                'is_new'       => (string) Request::post('is_new', '0') === '1' ? 1 : 0,
                'is_sell'      => (string) Request::post('is_sell', '1') === '0' ? 0 : 1,
                'type_sell'    => max(0, min(10, (int) Request::post('type_sell', 1))),
                'cost'         => max(0, (int) Request::post('cost', 0)),
                'icon_spec'    => max(0, (int) Request::post('icon_spec', 0)),
                'options_json' => json_encode($options),
            ],
        ];
    }
}
