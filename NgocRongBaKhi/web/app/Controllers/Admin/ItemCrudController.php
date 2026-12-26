<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Flash;
use App\Core\Logger;
use App\Core\Paginator;
use App\Core\Request;
use App\Core\Session;
use App\Repositories\Admin\AdminItemRepository;
use App\Services\Admin\GameSyncQueue;
use App\Services\GameIconService;

class ItemCrudController extends Controller
{
    public function index(): void
    {
        $page    = max(1, (int) Request::query('page', 1));
        $keyword = trim((string) Request::query('q', ''));
        $typeRaw = trim((string) Request::query('type', ''));
        $genRaw  = trim((string) Request::query('gender', ''));
        $lvlRaw  = trim((string) Request::query('level', ''));
        $zoom    = (string) Request::query('zoom', 'x4');
        if (!GameIconService::isValidZoom($zoom)) {
            $zoom = 'x4';
        }

        $type   = ($typeRaw !== '' && ctype_digit($typeRaw)) ? (int) $typeRaw : null;
        $gender = ($genRaw !== '' && ctype_digit($genRaw)) ? (int) $genRaw : null;
        $level  = ($lvlRaw !== '' && ctype_digit($lvlRaw)) ? (int) $lvlRaw : null;

        $perPage   = max(1, (int) config('pagination.admin_items_per_page', 25));
        $data      = AdminItemRepository::paginate($page, $perPage, $keyword, $type, $gender, $level);
        $itemIds   = array_map(static fn (array $row): int => (int) ($row['id'] ?? -1), $data['items']);
        $itemOptionsMap = AdminItemRepository::getOptionsForItems($itemIds);
        $paginator = new Paginator($data['total'], $page, $perPage);
        $iconDir   = GameIconService::baseDir();

        $this->view('admin/items/index', [
            'title'          => 'Quản lý Vật phẩm',
            'styles'         => ['css/pages/admin-items.css'],
            'scripts'        => ['js/pages/admin-item-options.js', 'js/pages/admin-items-preview.js', 'js/pages/admin-items.js'],
            'items'          => $data['items'],
            'itemOptionsMap' => $itemOptionsMap,
            'total'          => $data['total'],
            'keyword'        => $keyword,
            'type'           => $type,
            'gender'         => $gender,
            'level'          => $level,
            'zoom'           => $zoom,
            'iconConfigured'  => $iconDir !== '' && is_dir($iconDir),
            'optionTemplates' => AdminItemRepository::getAllOptionTemplates(),
            'paginator'       => $paginator,
        ], 'layouts/admin');
    }

    private function sanitizeReturnUrl(?string $raw): string
    {
        $raw = trim((string) $raw);
        if ($raw === '' || str_contains($raw, "\r") || str_contains($raw, "\n")) {
            return '/admin/items';
        }
        $parts = parse_url($raw);
        if ($parts === false || isset($parts['scheme']) || isset($parts['host'])) {
            return '/admin/items';
        }
        if (($parts['path'] ?? '') !== '/admin/items') {
            return '/admin/items';
        }
        return '/admin/items' . (isset($parts['query']) && $parts['query'] !== '' ? '?' . $parts['query'] : '');
    }

    private function appendReturnUrl(string $target, string $returnUrl): string
    {
        if ($returnUrl === '/admin/items') {
            return $target;
        }
        $sep = str_contains($target, '?') ? '&' : '?';
        return $target . $sep . 'return_url=' . rawurlencode($returnUrl);
    }

    public function create(): void
    {
        $returnUrl   = $this->sanitizeReturnUrl((string) Request::query('return_url', '/admin/items'));
        $suggestedId = AdminItemRepository::nextSuggestedId();
        $item = [
            'id'           => $suggestedId,
            'type'         => 0,
            'gender'       => 3,
            'name'         => '',
            'description'  => '',
            'level'        => 0,
            'icon_id'      => 0,
            'part'         => -1,
            'is_up_to_up'  => 0,
            'head'         => -1,
            'body'         => -1,
            'leg'          => -1,
        ];

        $this->view('admin/items/form', [
            'title'           => 'Thêm vật phẩm mới',
            'styles'          => ['css/pages/admin-items.css'],
            'scripts'         => ['js/pages/admin-item-form.js'],
            'isEdit'          => false,
            'item'            => $item,
            'iconZooms'       => GameIconService::inspectAllZooms(0),
            'options'         => [],
            'optionTemplates' => [],
            'returnUrl'       => $returnUrl,
        ], 'layouts/admin');
    }

    public function store(): void
    {
        $returnUrl = $this->sanitizeReturnUrl((string) Request::post('return_url', '/admin/items'));
        $data = $this->readPayload(true);
        $err  = $this->validatePayload($data, true);
        if ($err !== null) {
            Flash::error($err);
            $this->redirect($this->appendReturnUrl('/admin/items/create', $returnUrl));
            return;
        }

        try {
            AdminItemRepository::create($data);
        } catch (\PDOException $e) {
            if ((string) $e->getCode() === '23000') {
                Flash::error('ID vật phẩm #' . $data['id'] . ' đã tồn tại.');
                $this->redirect($this->appendReturnUrl('/admin/items/create', $returnUrl));
                return;
            }
            throw $e;
        }
        Logger::warning('Admin tạo vật phẩm mới', [
            'item_id' => $data['id'],
            'name'    => $data['name'],
            'admin'   => auth()['username'] ?? '',
        ]);
        $sync = GameSyncQueue::syncOrQueue('items', (string) (auth()['username'] ?? ''), ['bump_vs_item' => true], ['item_id' => $data['id']]);
        Flash::success('Đã tạo vật phẩm #' . $data['id'] . ' thành công. (' . $sync['message'] . ')');
        $this->redirect($this->appendReturnUrl('/admin/items/' . $data['id'] . '/edit', $returnUrl));
    }

    public function edit(string $id): void
    {
        $returnUrl = $this->sanitizeReturnUrl((string) Request::query('return_url', '/admin/items'));
        $itemId = ctype_digit($id) ? (int) $id : -1;
        $item   = $itemId >= 0 ? AdminItemRepository::findById($itemId) : null;
        if (!$item) {
            Flash::error('Không tìm thấy vật phẩm.');
            $this->redirect($returnUrl);
            return;
        }

        $this->view('admin/items/form', [
            'title'           => 'Sửa vật phẩm #' . $itemId,
            'styles'          => ['css/pages/admin-items.css'],
            'scripts'         => ['js/pages/admin-item-form.js'],
            'isEdit'          => true,
            'item'            => $item,
            'iconZooms'       => GameIconService::inspectAllZooms((int) $item['icon_id']),
            'options'         => AdminItemRepository::getOptionsForItem($itemId),
            'optionTemplates' => AdminItemRepository::getAllOptionTemplates(),
            'returnUrl'       => $returnUrl,
        ], 'layouts/admin');
    }

    public function update(string $id): void
    {
        $returnUrl = $this->sanitizeReturnUrl((string) Request::post('return_url', '/admin/items'));
        $itemId = ctype_digit($id) ? (int) $id : -1;
        if ($itemId < 0 || !AdminItemRepository::existsById($itemId)) {
            Flash::error('Không tìm thấy vật phẩm.');
            $this->redirect($returnUrl);
            return;
        }

        $data = $this->readPayload(false);
        $err  = $this->validatePayload($data, false);
        if ($err !== null) {
            Flash::error($err);
            $this->redirect($this->appendReturnUrl('/admin/items/' . $itemId . '/edit', $returnUrl));
            return;
        }

        AdminItemRepository::update($itemId, $data);
        Logger::warning('Admin cập nhật vật phẩm', [
            'item_id' => $itemId,
            'name'    => $data['name'],
            'admin'   => auth()['username'] ?? '',
        ]);
        $sync = GameSyncQueue::syncOrQueue('items', (string) (auth()['username'] ?? ''), ['bump_vs_item' => true], ['item_id' => $itemId]);
        Flash::success('Đã cập nhật vật phẩm #' . $itemId . '. (' . $sync['message'] . ')');
        $this->redirect($this->appendReturnUrl('/admin/items/' . $itemId . '/edit', $returnUrl));
    }

    public function quickUpdate(string $id): void
    {
        $itemId    = ctype_digit($id) ? (int) $id : -1;
        $type      = (int) Request::post('type', -1);
        $level     = (int) Request::post('level', -1);
        $partRaw   = Request::post('part', null);
        $part      = ($partRaw !== null && $partRaw !== '') ? (int) $partRaw : null;
        $nameRaw   = Request::post('name', null);
        $name      = ($nameRaw !== null && trim((string) $nameRaw) !== '') ? trim((string) $nameRaw) : null;
        $iconRaw   = Request::post('icon_id', null);
        $iconId    = ($iconRaw !== null && $iconRaw !== '') ? (int) $iconRaw : null;
        $descRaw   = Request::post('description', null);
        $description = $descRaw !== null ? trim((string) $descRaw) : null;
        $upRaw     = Request::post('is_up_to_up', null);
        $isUpToUp  = ($upRaw !== null && $upRaw !== '') ? ((int) $upRaw ? 1 : 0) : null;
        $returnUrl = $this->sanitizeReturnUrl((string) Request::post('return_url', '/admin/items'));

        if ($itemId < 0 || !AdminItemRepository::existsById($itemId)) {
            Flash::error('Không tìm thấy vật phẩm.');
            $this->redirect($returnUrl);
            return;
        }

        if (!AdminItemRepository::isValidType($type) || $level < 0) {
            Flash::error('Loại hoặc Level không hợp lệ.');
            $this->redirect($returnUrl);
            return;
        }

        AdminItemRepository::quickUpdate($itemId, $type, $level, $part, $name, $iconId, $description, $isUpToUp);
        Logger::warning('Admin cập nhật nhanh vật phẩm', [
            'item_id' => $itemId,
            'type'    => $type,
            'level'   => $level,
            'admin'   => auth()['username'] ?? '',
        ]);
        $sync = GameSyncQueue::syncOrQueue('items', (string) (auth()['username'] ?? ''), ['bump_vs_item' => true], ['item_id' => $itemId]);
        Flash::success('Đã lưu nhanh vật phẩm #' . $itemId . '. (' . $sync['message'] . ')');
        $this->redirect($returnUrl);
    }


    public function search(): void
    {
        Session::close();
        $q = trim((string) Request::query('q', ''));
        $this->json(['items' => AdminItemRepository::searchQuick($q, 120)]);
    }

    public function detailJson(string $id): void
    {
        Session::close();
        $itemId = ctype_digit($id) ? (int) $id : -1;
        $item   = $itemId >= 0 ? AdminItemRepository::findById($itemId) : null;
        if (!$item) {
            $this->json(['error' => 'Not found'], 404);
            return;
        }
        $this->json([
            'item'    => $item,
            'options' => AdminItemRepository::getOptionsForItem($itemId),
        ]);
    }


    /** @return array<string, mixed> */
    private function readPayload(bool $withId): array
    {
        $data = [
            'type'         => (int) Request::post('type', 0),
            'gender'       => (int) Request::post('gender', 3),
            'name'         => trim((string) Request::post('name', '')),
            'description'  => trim((string) Request::post('description', '')),
            'level'        => (int) Request::post('level', 0),
            'icon_id'      => (int) Request::post('icon_id', 0),
            'part'         => (int) Request::post('part', -1),
            'is_up_to_up'  => (int) Request::post('is_up_to_up', 0) === 1 ? 1 : 0,
            'head'         => (int) Request::post('head', -1),
            'body'         => (int) Request::post('body', -1),
            'leg'          => (int) Request::post('leg', -1),
        ];
        if ($withId) {
            $data['id'] = (int) Request::post('id', -1);
        }
        return $data;
    }

    /** @param array<string, mixed> $data */
    private function validatePayload(array $data, bool $isCreate): ?string
    {
        if ($isCreate) {
            if (($data['id'] ?? -1) < 0) {
                return 'ID vật phẩm phải >= 0.';
            }
            if (AdminItemRepository::existsById((int) $data['id'])) {
                return 'ID vật phẩm #' . $data['id'] . ' đã tồn tại.';
            }
        }

        if ($data['name'] === '' || mb_strlen($data['name'], 'UTF-8') > 255) {
            return 'Tên vật phẩm không được để trống và tối đa 255 ký tự.';
        }
        if (!AdminItemRepository::isValidType((int) $data['type'])) {
            return 'Loại vật phẩm (type) không hợp lệ.';
        }
        if ($data['gender'] < 0 || $data['gender'] > 3) {
            return 'Hành tinh (gender) phải từ 0 đến 3.';
        }
        if ($data['level'] < 0 || $data['icon_id'] < 0) {
            return 'Level và icon_id phải >= 0.';
        }

        return null;
    }
}
