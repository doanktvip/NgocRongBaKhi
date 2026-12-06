<?php

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Flash;
use App\Core\Logger;
use App\Core\Paginator;
use App\Core\Request;
use App\Repositories\Admin\AdminItemRepository;
use App\Services\GameIconService;
use App\Services\GameServerBridge;

class AdminItemController extends Controller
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
        $paginator = new Paginator($data['total'], $page, $perPage);
        $iconDir   = GameIconService::baseDir();

        $this->view('admin/items/index', [
            'title'          => 'Quản lý Vật phẩm',
            'items'          => $data['items'],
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

    public function create(): void
    {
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
            'isEdit'          => false,
            'item'            => $item,
            'iconZooms'       => GameIconService::inspectAllZooms(0),
            'options'         => [],
            'optionTemplates' => [],
        ], 'layouts/admin');
    }

    public function store(): void
    {
        $data = $this->readPayload(true);
        $err  = $this->validatePayload($data, true);
        if ($err !== null) {
            Flash::error($err);
            $this->redirect('/admin/items/create');
            return;
        }

        try {
            AdminItemRepository::create($data);
        } catch (\PDOException $e) {
            if ((string) $e->getCode() === '23000') {
                Flash::error('ID vật phẩm #' . $data['id'] . ' đã tồn tại.');
                $this->redirect('/admin/items/create');
                return;
            }
            throw $e;
        }
        Logger::warning('Admin tạo vật phẩm mới', [
            'item_id' => $data['id'],
            'name'    => $data['name'],
            'admin'   => auth()['username'] ?? '',
        ]);
        $sync = GameServerBridge::broadcastAllActiveServers('/api/admin/reload/items', ['bump_vs_item' => true]);
        Flash::success('Đã tạo vật phẩm #' . $data['id'] . ' thành công. (' . $sync['message'] . ')');
        $this->redirect('/admin/items/' . $data['id'] . '/edit');
    }

    public function edit(string $id): void
    {
        $itemId = ctype_digit($id) ? (int) $id : -1;
        $item   = $itemId >= 0 ? AdminItemRepository::findById($itemId) : null;
        if (!$item) {
            Flash::error('Không tìm thấy vật phẩm.');
            $this->redirect('/admin/items');
            return;
        }

        $this->view('admin/items/form', [
            'title'           => 'Sửa vật phẩm #' . $itemId,
            'isEdit'          => true,
            'item'            => $item,
            'iconZooms'       => GameIconService::inspectAllZooms((int) $item['icon_id']),
            'options'         => AdminItemRepository::getOptionsForItem($itemId),
            'optionTemplates' => AdminItemRepository::getAllOptionTemplates(),
        ], 'layouts/admin');
    }

    public function update(string $id): void
    {
        $itemId = ctype_digit($id) ? (int) $id : -1;
        if ($itemId < 0 || !AdminItemRepository::existsById($itemId)) {
            Flash::error('Không tìm thấy vật phẩm.');
            $this->redirect('/admin/items');
            return;
        }

        $data = $this->readPayload(false);
        $err  = $this->validatePayload($data, false);
        if ($err !== null) {
            Flash::error($err);
            $this->redirect('/admin/items/' . $itemId . '/edit');
            return;
        }

        AdminItemRepository::update($itemId, $data);
        Logger::warning('Admin cập nhật vật phẩm', [
            'item_id' => $itemId,
            'name'    => $data['name'],
            'admin'   => auth()['username'] ?? '',
        ]);
        $sync = GameServerBridge::broadcastAllActiveServers('/api/admin/reload/items', ['bump_vs_item' => true]);
        Flash::success('Đã cập nhật vật phẩm #' . $itemId . '. (' . $sync['message'] . ')');
        $this->redirect('/admin/items/' . $itemId . '/edit');
    }

    public function quickUpdate(string $id): void
    {
        $itemId    = ctype_digit($id) ? (int) $id : -1;
        $type      = (int) Request::post('type', -1);
        $level     = (int) Request::post('level', -1);
        $returnUrl = (string) Request::post('return_url', '/admin/items');
        if (!str_starts_with($returnUrl, '/admin/items')) {
            $returnUrl = '/admin/items';
        }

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

        AdminItemRepository::quickUpdate($itemId, $type, $level);
        Logger::warning('Admin cập nhật nhanh vật phẩm', [
            'item_id' => $itemId,
            'type'    => $type,
            'level'   => $level,
            'admin'   => auth()['username'] ?? '',
        ]);
        $sync = GameServerBridge::broadcastAllActiveServers('/api/admin/reload/items', ['bump_vs_item' => true]);
        Flash::success('Đã lưu nhanh vật phẩm #' . $itemId . '. (' . $sync['message'] . ')');
        $this->redirect($returnUrl);
    }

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

    public function icon(string $zoom, string $id): void
    {
        if (!GameIconService::isValidZoom($zoom) || !ctype_digit($id)) {
            http_response_code(404);
            exit();
        }

        $file = GameIconService::resolveFile($zoom, (int) $id);
        if ($file === null) {
            http_response_code(404);
            exit();
        }

        $mtime = (int) (@filemtime($file) ?: 0);
        $size  = (int) (@filesize($file) ?: 0);
        $etag  = '"' . md5($file . '|' . $mtime . '|' . $size) . '"';

        if (Request::header('If-None-Match') === $etag) {
            http_response_code(304);
            exit();
        }

        $maxAge = max(0, (int) config('cache.icon_http_max_age_sec', 86400));
        header('Content-Type: image/png');
        header('Cache-Control: private, max-age=' . $maxAge);
        header('ETag: ' . $etag);
        header('Content-Length: ' . $size);
        readfile($file);
        exit();
    }

    public function iconMeta(string $id): void
    {
        if (!ctype_digit($id)) {
            $this->json(['error' => 'Invalid icon id'], 400);
            return;
        }

        $iconId = (int) $id;
        $this->json([
            'icon_id'    => $iconId,
            'configured' => GameIconService::baseDir() !== '',
            'zooms'      => GameIconService::inspectAllZooms($iconId),
        ]);
    }

    public function search(): void
    {
        $q = trim((string) Request::query('q', ''));
        $this->json(['items' => AdminItemRepository::searchQuick($q, 20)]);
    }

    public function detailJson(string $id): void
    {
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

    public function partPreview(): void
    {
        $type   = (int) Request::query('type', 5);
        $gender = (int) Request::query('gender', 3);
        $head   = (int) Request::query('head', -1);
        $body   = (int) Request::query('body', -1);
        $leg    = (int) Request::query('leg', -1);

        $bodyFallback = ($type === 6 || $body < 0);
        if ($bodyFallback) {
            $body = ($gender === 1) ? 59 : 57;
        }
        $legFallback = ($type === 6 || $leg < 0);
        if ($legFallback) {
            $leg = ($gender === 1) ? 60 : 58;
        }

        $parts = AdminItemRepository::getPartsByIds([$head, $body, $leg]);

        $resolveZoom = static function (int $iconId): int {
            foreach (['x4', 'x3', 'x2', 'x1'] as $z) {
                if (GameIconService::resolveFile($z, $iconId) !== null) {
                    return (int) substr($z, 1);
                }
            }
            return 4;
        };

        $extractAll = static function (int $partId) use ($parts, $resolveZoom): array {
            if ($partId < 0 || !isset($parts[$partId])) {
                return [];
            }
            $decoded = json_decode((string) ($parts[$partId]['data'] ?? '[]'), true);
            if (!is_array($decoded)) {
                return [];
            }
            $list = [];
            foreach ($decoded as $pi) {
                if (!is_array($pi)) {
                    $list[] = null;
                    continue;
                }
                $iconId = (int) ($pi[0] ?? -1);
                if ($iconId < 0) {
                    $list[] = null;
                    continue;
                }
                $zoom = $resolveZoom($iconId);
                $list[] = [
                    'icon_id' => $iconId,
                    'dx'      => (int) ($pi[1] ?? 0),
                    'dy'      => (int) ($pi[2] ?? 0),
                    'zoom'    => $zoom,
                    'url'     => url("/admin/items/icon/x{$zoom}/{$iconId}"),
                ];
            }
            return $list;
        };

        $this->json([
            'head'     => $extractAll($head),
            'leg'      => $extractAll($leg),
            'body'     => $extractAll($body),
            'part_ids' => ['head' => $head, 'body' => $body, 'leg' => $leg],
            'editable' => [
                'head' => $head >= 0,
                'body' => $body >= 0 && !$bodyFallback,
                'leg'  => $leg >= 0 && !$legFallback,
            ],
        ]);
    }

    public function updatePartCoords(string $id): void
    {
        $partId = ctype_digit($id) ? (int) $id : -1;
        if ($partId < 0) {
            $this->json(['ok' => false, 'message' => 'Part ID không hợp lệ.'], 422);
            return;
        }

        $coords = Request::post('coords');
        if (is_string($coords)) {
            $coords = json_decode($coords, true);
        }
        if (!is_array($coords)) {
            $raw = json_decode((string) file_get_contents('php://input'), true);
            $coords = is_array($raw['coords'] ?? null) ? $raw['coords'] : [];
        }
        if (empty($coords)) {
            $this->json(['ok' => false, 'message' => 'Danh sách tọa độ trống.'], 422);
            return;
        }

        if (!AdminItemRepository::updatePartCoords($partId, $coords)) {
            $this->json(['ok' => false, 'message' => 'Không thể cập nhật Part #' . $partId . '.'], 404);
            return;
        }

        Logger::info('Admin cập nhật tọa độ part', [
            'part_id' => $partId,
            'count'   => count($coords),
            'admin'   => auth()['username'] ?? '',
        ]);
        $sync = GameServerBridge::broadcastAllActiveServers('/api/admin/reload/parts', ['bump_vs_data' => true]);
        $this->json([
            'ok'      => true,
            'part_id' => $partId,
            'sync'    => $sync,
            'message' => 'Đã lưu tọa độ Part #' . $partId . '. (' . $sync['message'] . ')',
        ]);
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
