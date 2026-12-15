<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Flash;
use App\Core\Logger;
use App\Core\Paginator;
use App\Core\Request;
use App\Repositories\Admin\AdminItemRepository;
use App\Services\GameServerBridge;

class ItemOptionController extends Controller
{
    public function addOption(string $id): void
    {
        $itemId   = ctype_digit($id) ? (int) $id : -1;
        $optionId = (int) Request::post('option_id', -1);
        $param    = (int) Request::post('param', 0);

        if ($itemId < 0 || !AdminItemRepository::existsById($itemId)) {
            if (Request::wantsJson()) {
                $this->json(['ok' => false, 'message' => 'Không tìm thấy vật phẩm.'], 404);
                return;
            }
            Flash::error('Không tìm thấy vật phẩm.');
            $this->redirect('/admin/items');
            return;
        }

        if ($optionId < 0 || !AdminItemRepository::optionTemplateExists($optionId)) {
            if (Request::wantsJson()) {
                $this->json(['ok' => false, 'message' => 'Chỉ số (option_id) không tồn tại.'], 422);
                return;
            }
            Flash::error('Chỉ số (option_id) không tồn tại.');
            $this->redirect('/admin/items/' . $itemId . '/edit#options');
            return;
        }

        AdminItemRepository::addItemOption($itemId, $optionId, $param);
        Logger::info('Admin thêm option cho vật phẩm', [
            'item_id'   => $itemId,
            'option_id' => $optionId,
            'param'     => $param,
            'admin'     => auth()['username'] ?? '',
        ]);
        $sync = GameServerBridge::broadcastAllActiveServers('/api/admin/reload/item-options');
        if (Request::wantsJson()) {
            $this->json([
                'ok'      => true,
                'message' => 'Đã thêm chỉ số mặc định. (' . $sync['message'] . ')',
                'options' => AdminItemRepository::getOptionsForItem($itemId),
            ]);
            return;
        }
        Flash::success('Đã thêm chỉ số mặc định. (' . $sync['message'] . ')');
        $this->redirect('/admin/items/' . $itemId . '/edit#options');
    }

    public function updateOption(string $id, string $optId): void
    {
        $itemId   = ctype_digit($id) ? (int) $id : -1;
        $rowId    = ctype_digit($optId) ? (int) $optId : 0;
        $optionId = (int) Request::post('option_id', -1);
        $param    = (int) Request::post('param', 0);

        if ($itemId < 0 || $rowId <= 0 || !AdminItemRepository::existsById($itemId)) {
            $this->json(['ok' => false, 'message' => 'Thông tin không hợp lệ.'], 404);
            return;
        }
        if ($optionId < 0) {
            $this->json(['ok' => false, 'message' => 'Option ID không hợp lệ.'], 422);
            return;
        }

        AdminItemRepository::updateItemOption($itemId, $rowId, $optionId, $param);
        Logger::info('Admin cập nhật option vật phẩm', [
            'item_id'   => $itemId,
            'row_id'    => $rowId,
            'option_id' => $optionId,
            'param'     => $param,
            'admin'     => auth()['username'] ?? '',
        ]);
        $sync = GameServerBridge::broadcastAllActiveServers('/api/admin/reload/item-options');
        $this->json([
            'ok'      => true,
            'message' => 'Đã cập nhật chỉ số. (' . $sync['message'] . ')',
            'options' => AdminItemRepository::getOptionsForItem($itemId),
        ]);
    }

    public function deleteOption(string $id, string $optId): void
    {
        $itemId = ctype_digit($id) ? (int) $id : -1;
        $rowId  = ctype_digit($optId) ? (int) $optId : 0;

        if ($itemId < 0 || $rowId <= 0 || !AdminItemRepository::deleteItemOption($itemId, $rowId)) {
            if (Request::wantsJson()) {
                $this->json(['ok' => false, 'message' => 'Không tìm thấy chỉ số để xóa.'], 404);
                return;
            }
            Flash::error('Không tìm thấy chỉ số để xóa.');
        } else {
            Logger::info('Admin xóa option của vật phẩm', [
                'item_id' => $itemId,
                'row_id'  => $rowId,
                'admin'   => auth()['username'] ?? '',
            ]);
            $sync = GameServerBridge::broadcastAllActiveServers('/api/admin/reload/item-options');
            if (Request::wantsJson()) {
                $this->json([
                    'ok'      => true,
                    'message' => 'Đã xóa chỉ số mặc định. (' . $sync['message'] . ')',
                    'options' => AdminItemRepository::getOptionsForItem($itemId),
                ]);
                return;
            }
            Flash::success('Đã xóa chỉ số mặc định. (' . $sync['message'] . ')');
        }

        $this->redirect('/admin/items/' . $itemId . '/edit#options');
    }

    public function optionTemplates(): void
    {
        $page    = max(1, (int) Request::query('page', 1));
        $keyword = trim((string) Request::query('q', ''));
        $typeRaw = trim((string) Request::query('type', ''));
        $type    = ($typeRaw !== '' && ctype_digit($typeRaw)) ? (int) $typeRaw : null;

        $perPage   = max(1, (int) config('pagination.admin_item_options_per_page', 30));
        $data      = AdminItemRepository::paginateOptionTemplates($page, $perPage, $keyword, $type);
        $paginator = new Paginator($data['total'], $page, $perPage);

        $this->view('admin/items/options', [
            'title'     => 'Danh sách Chỉ số (Option Template)',
            'options'   => $data['items'],
            'total'     => $data['total'],
            'keyword'   => $keyword,
            'type'      => $type,
            'paginator' => $paginator,
        ], 'layouts/admin');
    }
}
