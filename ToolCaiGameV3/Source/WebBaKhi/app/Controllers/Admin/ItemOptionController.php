<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Flash;
use App\Core\Logger;
use App\Core\Paginator;
use App\Core\Request;
use App\Repositories\Admin\AdminItemRepository;
use App\Services\Admin\AdminAuditService;
use App\Services\Admin\GameSyncQueue;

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
        $sync = GameSyncQueue::syncOrQueue('item_options', (string) (auth()['username'] ?? ''));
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
        $sync = GameSyncQueue::syncOrQueue('item_options', (string) (auth()['username'] ?? ''));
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
            AdminAuditService::record('item_option.delete', 'item_template_option', $rowId, ['item_id' => $itemId]);
            $sync = GameSyncQueue::syncOrQueue('item_options', (string) (auth()['username'] ?? ''));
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
        $sort    = (string) Request::query('sort', 'id_asc');
        if (!in_array($sort, ['id_asc', 'id_desc', 'popular_desc', 'unused_first'], true)) {
            $sort = 'id_asc';
        }

        $perPage   = max(1, (int) config('pagination.admin_item_options_per_page', 30));
        $data      = AdminItemRepository::paginateOptionTemplates($page, $perPage, $keyword, $type, $sort);
        $paginator = new Paginator($data['total'], $page, $perPage);

        $this->view('admin/items/options', [
            'title'     => 'Danh sách Chỉ số (Option Template)',
            'styles'    => ['css/pages/admin-items.css'],
            'scripts'   => ['js/pages/admin-item-option-templates.js'],
            'options'   => $data['items'],
            'total'     => $data['total'],
            'typeList'  => AdminItemRepository::getOptionTemplateTypes(),
            'nextId'    => AdminItemRepository::nextOptionTemplateId(),
            'keyword'   => $keyword,
            'type'      => $type,
            'sort'      => $sort,
            'paginator' => $paginator,
        ], 'layouts/admin');
    }

    private function sanitizeOptionReturnUrl(?string $raw): string
    {
        $raw = trim((string) $raw);
        if ($raw === '' || str_contains($raw, "\r") || str_contains($raw, "\n")) {
            return '/admin/item-options';
        }
        if ($raw === '/admin/item-options' || str_starts_with($raw, '/admin/item-options?')) {
            return $raw;
        }

        return '/admin/item-options';
    }

    public function storeTemplate(): void
    {
        $returnUrl = $this->sanitizeOptionReturnUrl((string) Request::post('return_url', ''));
        $idRaw = trim((string) Request::post('id', ''));
        $id    = ctype_digit($idRaw) ? (int) $idRaw : -1;
        $name  = trim((string) Request::post('name', ''));
        $type  = (int) Request::post('type', 0);

        if ($id < 0) {
            Flash::error('ID chỉ số phải là số nguyên >= 0.');
            $this->redirect($returnUrl);
            return;
        }
        if ($name === '' || mb_strlen($name) > 150) {
            Flash::error('Tên hiển thị chỉ số phải dài từ 1 đến 150 ký tự.');
            $this->redirect($returnUrl);
            return;
        }
        if ($type < 0) {
            Flash::error('Loại (type) phải >= 0.');
            $this->redirect($returnUrl);
            return;
        }
        if (AdminItemRepository::optionTemplateExists($id)) {
            Flash::error("Option ID #{$id} đã tồn tại.");
            $this->redirect($returnUrl);
            return;
        }

        AdminItemRepository::createOptionTemplate($id, $name, $type);
        Logger::info('Admin tạo option template mới', [
            'id'    => $id,
            'name'  => $name,
            'type'  => $type,
            'admin' => auth()['username'] ?? '',
        ]);
        $sync = GameSyncQueue::syncOrQueue('item_options', (string) (auth()['username'] ?? ''));
        Flash::success("Đã thêm chỉ số #{$id}. (" . $sync['message'] . ')');
        $this->redirect($returnUrl);
    }

    public function updateTemplate(string $id): void
    {
        $returnUrl = $this->sanitizeOptionReturnUrl((string) Request::post('return_url', ''));
        $optId = ctype_digit($id) ? (int) $id : -1;
        $name  = trim((string) Request::post('name', ''));
        $type  = (int) Request::post('type', 0);

        if ($optId < 0 || !AdminItemRepository::optionTemplateExists($optId)) {
            Flash::error('Không tìm thấy chỉ số cần cập nhật.');
            $this->redirect($returnUrl);
            return;
        }
        if ($name === '' || mb_strlen($name) > 150) {
            Flash::error('Tên hiển thị chỉ số phải dài từ 1 đến 150 ký tự.');
            $this->redirect($returnUrl);
            return;
        }
        if ($type < 0) {
            Flash::error('Loại (type) phải >= 0.');
            $this->redirect($returnUrl);
            return;
        }

        AdminItemRepository::updateOptionTemplate($optId, $name, $type);
        Logger::info('Admin cập nhật option template', [
            'id'    => $optId,
            'name'  => $name,
            'type'  => $type,
            'admin' => auth()['username'] ?? '',
        ]);
        $sync = GameSyncQueue::syncOrQueue('item_options', (string) (auth()['username'] ?? ''));
        Flash::success("Đã cập nhật chỉ số #{$optId}. (" . $sync['message'] . ')');
        $this->redirect($returnUrl);
    }

    public function deleteTemplate(string $id): void
    {
        $returnUrl = $this->sanitizeOptionReturnUrl((string) Request::post('return_url', ''));
        $optId = ctype_digit($id) ? (int) $id : -1;
        if ($optId < 0) {
            Flash::error('ID chỉ số không hợp lệ.');
            $this->redirect($returnUrl);
            return;
        }

        $res = AdminItemRepository::deleteOptionTemplate($optId);
        if ($res === 'in_use') {
            Flash::error("Không thể xóa #{$optId} vì đang có vật phẩm sử dụng chỉ số này.");
        } elseif ($res === 'not_found') {
            Flash::error('Không tìm thấy chỉ số cần xóa.');
        } else {
            Logger::warning('Admin xóa option template', [
                'id'    => $optId,
                'admin' => auth()['username'] ?? '',
            ]);
            AdminAuditService::record('item_option.delete', 'item_option_template', $optId);
            $sync = GameSyncQueue::syncOrQueue('item_options', (string) (auth()['username'] ?? ''));
            Flash::success("Đã xóa chỉ số #{$optId}. (" . $sync['message'] . ')');
        }

        $this->redirect($returnUrl);
    }

    public function itemsUsingTemplate(string $id): void
    {
        $optId = ctype_digit($id) ? (int) $id : -1;
        $opt   = $optId >= 0 ? AdminItemRepository::findOptionTemplateById($optId) : null;
        if (!$opt) {
            $this->json(['ok' => false, 'message' => 'Không tìm thấy chỉ số.'], 404);
            return;
        }

        $items = AdminItemRepository::getItemsUsingOption($optId, 80);
        $this->json([
            'ok'     => true,
            'option' => $opt,
            'items'  => $items,
        ]);
    }
}
