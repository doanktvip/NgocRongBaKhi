<?php

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Flash;
use App\Core\Logger;
use App\Core\Paginator;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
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
        $itemIds   = array_map(static fn(array $row): int => (int) ($row['id'] ?? -1), $data['items']);
        $itemOptionsMap = AdminItemRepository::getOptionsForItems($itemIds);
        $paginator = new Paginator($data['total'], $page, $perPage);
        $iconDir   = GameIconService::baseDir();

        $this->view('admin/items/index', [
            'title'          => 'Quản lý Vật phẩm',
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
        $sync = GameServerBridge::broadcastAllActiveServers('/api/admin/reload/items', ['bump_vs_item' => true]);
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
        $sync = GameServerBridge::broadcastAllActiveServers('/api/admin/reload/items', ['bump_vs_item' => true]);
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

    public function imgByName(string $name): void
    {
        Session::close();
        $safe = preg_replace('/[^a-zA-Z0-9_\-]/', '', $name);
        if ($safe === '') {
            http_response_code(404);
            return;
        }
        $reqZoom = (string) ($_GET['zoom'] ?? 'x4');
        if (!in_array($reqZoom, ['x1', 'x2', 'x3', 'x4'], true)) {
            $reqZoom = 'x4';
        }
        $baseDir = dirname(__DIR__, 4) . DIRECTORY_SEPARATOR . 'NroBaKhi' . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'img_by_name' . DIRECTORY_SEPARATOR . $reqZoom;
        $candidates = [];
        $reqFile = preg_replace('/[^a-zA-Z0-9_\-]/', '', (string) Request::query('file', ''));
        if ($reqFile !== '') {
            $candidates[] = $reqFile . '.png';
        }
        $reqLayer = (string) Request::query('layer', '');
        if ($reqLayer === '0' || $reqLayer === '1') {
            $candidates[] = 'mount_' . $safe . '_' . $reqLayer . '.png';
        }
        $candidates = array_merge($candidates, [
            'mount_' . $safe . '_0.png',
            'mount_' . $safe . '_1.png',
            $safe . '.png',
            'mount_' . $safe . '.png',
        ]);
        foreach ($candidates as $fname) {
            $filePath = $baseDir . DIRECTORY_SEPARATOR . $fname;
            if (is_file($filePath)) {
                Response::file($filePath, [
                    'Content-Type' => 'image/png',
                    'Cache-Control' => 'public, max-age=86400',
                ]);
                return;
            }
        }
        http_response_code(404);
    }

    public function imgByNameMeta(string $name): void
    {
        Session::close();
        $safe = preg_replace('/[^a-zA-Z0-9_\-]/', '', $name);
        if ($safe === '') {
            $this->json(['ok' => false, 'n_frame' => 4, 'layers' => []]);
            return;
        }
        $reqZoom = (string) ($_GET['zoom'] ?? 'x4');
        if (!in_array($reqZoom, ['x1', 'x2', 'x3', 'x4'], true)) {
            $reqZoom = 'x4';
        }
        $baseDir = dirname(__DIR__, 4) . DIRECTORY_SEPARATOR . 'NroBaKhi' . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'img_by_name' . DIRECTORY_SEPARATOR . $reqZoom;

        $layerNames = [];
        foreach (['mount_' . $safe . '_0', 'mount_' . $safe . '_1'] as $lname) {
            if (is_file($baseDir . DIRECTORY_SEPARATOR . $lname . '.png')) {
                $layerNames[] = $lname;
            }
        }
        if (empty($layerNames)) {
            foreach ([$safe, 'mount_' . $safe] as $lname) {
                if (is_file($baseDir . DIRECTORY_SEPARATOR . $lname . '.png')) {
                    $layerNames[] = $lname;
                    break;
                }
            }
        }

        $pdo = \App\Core\Database::getInstance();
        $queryNames = !empty($layerNames) ? $layerNames : ['mount_' . $safe . '_0', 'mount_' . $safe . '_1', $safe];
        $placeholders = implode(',', array_fill(0, count($queryNames), '?'));
        $stmt = $pdo->prepare("SELECT name, n_frame FROM img_by_name WHERE name IN ({$placeholders})");
        $stmt->execute($queryNames);
        $frameMap = [];
        foreach ($stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [] as $row) {
            $frameMap[(string) $row['name']] = max(1, (int) $row['n_frame']);
        }

        $layers = [];
        foreach ($layerNames as $lname) {
            $fromDb = isset($frameMap[$lname]);
            $layers[] = [
                'file'    => $lname,
                'n_frame' => $fromDb ? max(1, (int) $frameMap[$lname]) : 1,
                'from_db' => $fromDb,
            ];
        }
        $nFrame = !empty($layers) ? (int) $layers[0]['n_frame'] : (!empty($frameMap) ? max(1, (int) reset($frameMap)) : 1);
        $this->json(['ok' => true, 'n_frame' => $nFrame, 'layers' => $layers]);
    }

    public function effectData(string $id): void
    {
        Session::close();
        $effectId = ctype_digit($id) ? (int) $id : -1;
        if ($effectId <= 0) {
            $this->json(['ok' => false, 'message' => 'Invalid effect id'], 404);
            return;
        }
        $filePath = dirname(__DIR__, 4) . DIRECTORY_SEPARATOR . 'NroBaKhi' . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'effdata' . DIRECTORY_SEPARATOR . 'DataEffect_' . $effectId;
        if (!is_file($filePath)) {
            $this->json(['ok' => false, 'message' => 'Not found'], 404);
            return;
        }
        $bin = file_get_contents($filePath);
        if ($bin === false || strlen($bin) < 3) {
            $this->json(['ok' => false, 'message' => 'Invalid binary'], 500);
            return;
        }

        $pos = 0;
        $len = strlen($bin);
        $readByte = static function () use ($bin, &$pos, $len): int {
            if ($pos >= $len) return 0;
            $v = ord($bin[$pos++]);
            return $v > 127 ? $v - 256 : $v;
        };
        $readUByte = static function () use ($bin, &$pos, $len): int {
            if ($pos >= $len) return 0;
            return ord($bin[$pos++]);
        };
        $readShort = static function () use ($bin, &$pos, $len): int {
            if ($pos + 1 >= $len) return 0;
            $v = (ord($bin[$pos]) << 8) | ord($bin[$pos + 1]);
            $pos += 2;
            return $v > 32767 ? $v - 65536 : $v;
        };

        $imgCount = $readUByte();
        $imgInfo = [];
        for ($i = 0; $i < $imgCount; $i++) {
            $imgId = $readByte();
            $imgInfo[$imgId] = [
                'id' => $imgId,
                'x0' => $readUByte(),
                'y0' => $readUByte(),
                'w'  => $readUByte(),
                'h'  => $readUByte(),
            ];
        }

        $frameCount = $readShort();
        $frames = [];
        for ($j = 0; $j < $frameCount; $j++) {
            $partCount = $readUByte();
            $parts = [];
            for ($k = 0; $k < $partCount; $k++) {
                $parts[] = [
                    'dx'    => $readShort(),
                    'dy'    => $readShort(),
                    'idImg' => $readByte(),
                ];
            }
            $frames[] = $parts;
        }

        $arrCount = $readShort();
        $rawArr = [];
        for ($i = 0; $i < $arrCount; $i++) {
            $rawArr[] = $readShort();
        }

        $arrFrame = [];
        if ($effectId >= 201 && !empty($rawArr)) {
            $animData = [];
            $curState = 0;
            foreach ($rawArr as $val) {
                if ($val < 0) {
                    $curState = abs($val + 500);
                    if (!isset($animData[$curState])) {
                        $animData[$curState] = [];
                    }
                } elseif ($val < $frameCount) {
                    $animData[$curState][] = $val;
                }
            }
            if (!empty($animData[0])) {
                $arrFrame = $animData[0];
            } elseif (!empty($animData[2])) {
                $arrFrame = $animData[2];
            } else {
                foreach ($rawArr as $val) {
                    if ($val >= 0 && $val < $frameCount) {
                        $arrFrame[] = $val;
                    }
                }
            }
        } else {
            foreach ($rawArr as $val) {
                if ($val >= 0 && $val < $frameCount) {
                    $arrFrame[] = $val;
                }
            }
        }

        $this->json([
            'ok'       => true,
            'imgInfo'  => $imgInfo,
            'frames'   => $frames,
            'arrFrame' => $arrFrame,
        ]);
    }

    public function effectImage(string $id): void
    {
        Session::close();
        $effectId = ctype_digit($id) ? (int) $id : -1;
        if ($effectId <= 0) {
            http_response_code(404);
            return;
        }
        $reqZoom = (string) ($_GET['zoom'] ?? 'x4');
        if (!in_array($reqZoom, ['x1', 'x2', 'x3', 'x4'], true)) {
            $reqZoom = 'x4';
        }
        $zoomOrder = array_values(array_unique([$reqZoom, 'x4', 'x3', 'x2', 'x1']));
        foreach ($zoomOrder as $z) {
            $filePath = dirname(__DIR__, 4) . DIRECTORY_SEPARATOR . 'NroBaKhi' . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'effect' . DIRECTORY_SEPARATOR . $z . DIRECTORY_SEPARATOR . 'ImgEffect_' . $effectId . '.png';
            if (is_file($filePath)) {
                Response::file($filePath, [
                    'Content-Type' => 'image/png',
                    'X-Actual-Zoom' => $z,
                    'Cache-Control' => 'public, max-age=86400',
                ]);
                return;
            }
        }
        Response::abort(404);
    }

    public function icon(string $zoom, string $id): void
    {
        Session::releaseLock();
        if (!GameIconService::isValidZoom($zoom) || !ctype_digit($id)) {
            Response::abort(404);
            return;
        }

        $file = GameIconService::resolveFile($zoom, (int) $id);
        if ($file === null && empty(Request::query('strict'))) {
            foreach (['x4', 'x3', 'x2', 'x1'] as $fallbackZoom) {
                if ($fallbackZoom === $zoom) {
                    continue;
                }
                $file = GameIconService::resolveFile($fallbackZoom, (int) $id);
                if ($file !== null) {
                    break;
                }
            }
        }
        if ($file === null) {
            Response::abort(404);
            return;
        }

        $mtime = (int) (@filemtime($file) ?: 0);
        $size  = (int) (@filesize($file) ?: 0);
        $etag  = '"' . md5($file . '|' . $mtime . '|' . $size) . '"';

        if (Request::header('If-None-Match') === $etag) {
            Response::notModified();
            return;
        }

        $maxAge = max(0, (int) config('cache.icon_http_max_age_sec', 86400));
        Response::file($file, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'private, max-age=' . $maxAge,
            'ETag' => $etag,
            'Content-Length' => (string) $size,
        ]);
    }

    public function iconMeta(string $id): void
    {
        Session::close();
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
        Session::close();
        $q = trim((string) Request::query('q', ''));
        $this->json(['items' => AdminItemRepository::searchQuick($q, 20)]);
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

    public function flagBag(string $id): void
    {
        Session::close();
        try {
            $bagId = (int) $id;
            $row = AdminItemRepository::findFlagBag($bagId);
            if (!$row) {
                $this->json(['error' => 'Not found'], 404);
                return;
            }

            $raw = (string) ($row['icon_data'] ?? '');
            $parts = preg_split('/[\s,]+/', trim($raw)) ?: [];
            $frames = [];
            foreach ($parts as $p) {
                if ($p !== '' && is_numeric($p)) {
                    $val = (int) $p;
                    if ($val >= 0) {
                        $frames[] = $val;
                    }
                }
            }
            if (empty($frames) && (int) ($row['icon_id'] ?? -1) >= 0) {
                $frames[] = (int) $row['icon_id'];
            }

            $this->json([
                'id'      => (int) $row['id'],
                'name'    => (string) $row['name'],
                'icon_id' => (int) $row['icon_id'],
                'frames'  => $frames,
            ]);
        } catch (\Throwable $e) {
            $this->json(['error' => $e->getMessage()], 500);
        }
    }

    public function partPreview(): void
    {
        Session::close();
        $type   = (int) Request::query('type', 5);
        $gender = (int) Request::query('gender', 3);
        $part   = (int) Request::query('part', -1);
        $head   = (int) Request::query('head', -1);
        $body   = (int) Request::query('body', -1);
        $leg    = (int) Request::query('leg', -1);

        if ($type === 0 && $part >= 0) {
            $body = $part;
        }
        if ($type === 1 && $part >= 0) {
            $leg = $part;
        }
        if ($head < 0) {
            $head = ($gender === 1) ? 9 : (($gender === 2) ? 6 : 0);
        }
        if ($type === 6 || $body < 0) {
            $body = ($gender === 1) ? 59 : 57;
        }
        if ($type === 6 || $leg < 0) {
            $leg = ($gender === 1) ? 60 : 58;
        }

        $parts = AdminItemRepository::getPartsByIds([$head, $body, $leg]);

        $zoomCache = [];
        $resolveZoom = static function (int $iconId) use (&$zoomCache): int {
            if (isset($zoomCache[$iconId])) {
                return $zoomCache[$iconId];
            }
            foreach (['x4', 'x3', 'x2', 'x1'] as $z) {
                if (GameIconService::resolveFile($z, $iconId) !== null) {
                    return $zoomCache[$iconId] = (int) substr($z, 1);
                }
            }
            return $zoomCache[$iconId] = 4;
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
            'head' => $extractAll($head),
            'leg'  => $extractAll($leg),
            'body' => $extractAll($body),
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