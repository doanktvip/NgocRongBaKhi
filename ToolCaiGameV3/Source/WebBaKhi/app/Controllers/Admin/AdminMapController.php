<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Flash;
use App\Core\Paginator;
use App\Core\Request;
use App\Core\Response;
use App\Repositories\Admin\AdminItemRepository;
use App\Repositories\Admin\AdminMapDropRepository;
use App\Repositories\Admin\AdminMapRepository;
use App\Repositories\Admin\AdminNpcRepository;
use App\Services\Admin\AdminAuditService;
use App\Services\Admin\GameSyncQueue;
use App\Services\Admin\MapInputParser;
use App\Services\Admin\MapTileService;

class AdminMapController extends Controller
{
    public function index(): void
    {
        $page = max(1, (int) Request::query('page', 1));
        $perPage = max(1, min(100, (int) Request::query('per_page', 25)));
        $keyword = trim((string) Request::query('q', ''));
        $planet = (string) Request::query('planet', 'all');
        $type = (string) Request::query('type', 'all');

        $result = AdminMapRepository::paginate($page, $perPage, $keyword, $planet, $type);
        $paginator = new Paginator($result['total'], $result['page'], $perPage);

        $this->view('admin/maps/index', [
            'title' => 'Quản lý Map',
            'maps' => $result['items'],
            'total' => $result['total'],
            'paginator' => $paginator,
            'perPage' => $perPage,
            'filters' => [
                'q' => $keyword,
                'planet' => $planet,
                'type' => $type,
            ],
            'planets' => AdminMapRepository::PLANETS,
            'mapTypes' => AdminMapRepository::MAP_TYPES,
            'scripts' => ['js/pages/admin-maps.js'],
        ], 'layouts/admin');
    }

    public function create(): void
    {
        $blank = [
            'id' => AdminMapRepository::nextId(),
            'NAME' => '',
            'zones' => 10,
            'max_player' => 15,
            'type' => 0,
            'planet_id' => 0,
            'bg_type' => 0,
            'tile_id' => 1,
            'bg_id' => 0,
            'genderType' => 3,
            'is_active' => 1,
            'event_code' => null,
        ];
        $this->renderForm($blank, true, []);
    }

    public function store(): void
    {
        $id = max(0, (int) Request::post('id', AdminMapRepository::nextId()));
        if (AdminMapRepository::exists($id)) {
            Flash::set('error', "Map ID #{$id} đã tồn tại.");
            $this->redirect('/admin/maps/create');
            return;
        }
        $parsed = MapInputParser::readMapFromPost($id, true);
        if (isset($parsed['error'])) {
            Flash::set('error', $parsed['error']);
            $this->redirect('/admin/maps/create');
            return;
        }
        AdminMapRepository::create(
            $parsed['data'],
            $parsed['map_npcs'] ?? null,
            $parsed['map_mobs'] ?? null,
            $parsed['map_waypoints'] ?? null
        );
        $adminUser = (string) (auth()['username'] ?? '');
        GameSyncQueue::syncOrQueue('npcs', $adminUser, [], ['map_id' => $id]);
        $sync = GameSyncQueue::syncOrQueue('mob_drops', $adminUser, [], ['map_id' => $id]);
        Flash::set('success', "Đã tạo map #{$id}. (" . $sync['message'] . ')');
        $this->redirect('/admin/maps/' . $id . '/edit');
    }

    public function edit(string $id): void
    {
        $mapId = (int) $id;
        $map = AdminMapRepository::findById($mapId);
        if (!$map) {
            Flash::set('error', "Không tìm thấy map #{$mapId}.");
            $this->redirect('/admin/maps');
            return;
        }
        $mobRows = AdminMapRepository::listMapMobs($mapId);
        $mobIdsInMap = [];
        foreach ($mobRows as $mb) {
            $mobIdsInMap[(int) $mb['mob_id']] = true;
        }
        $drops = AdminMapDropRepository::listForMap($mapId, array_keys($mobIdsInMap));
        $this->renderForm($map, false, $drops);
    }

    public function update(string $id): void
    {
        $mapId = (int) $id;
        if (!AdminMapRepository::exists($mapId)) {
            Flash::set('error', "Không tìm thấy map #{$mapId}.");
            $this->redirect('/admin/maps');
            return;
        }
        $parsed = MapInputParser::readMapFromPost($mapId, false);
        if (isset($parsed['error'])) {
            Flash::set('error', $parsed['error']);
            $this->redirect('/admin/maps/' . $mapId . '/edit?tab=' . urlencode((string) Request::post('active_tab', 'info')));
            return;
        }
        AdminMapRepository::update(
            $mapId,
            $parsed['data'],
            $parsed['map_npcs'] ?? null,
            $parsed['map_mobs'] ?? null,
            $parsed['map_waypoints'] ?? null
        );
        $adminUser = (string) (auth()['username'] ?? '');
        GameSyncQueue::syncOrQueue('npcs', $adminUser, [], ['map_id' => $mapId]);
        $sync = GameSyncQueue::syncOrQueue('mob_drops', $adminUser, [], ['map_id' => $mapId]);
        Flash::set('success', "Đã cập nhật map #{$mapId}. (" . $sync['message'] . ')');
        $tab = (string) Request::post('active_tab', 'info');
        $this->redirect('/admin/maps/' . $mapId . '/edit?tab=' . urlencode($tab));
    }

    public function delete(string $id): void
    {
        $mapId = (int) $id;
        if (AdminMapRepository::delete($mapId)) {
            $adminUser = (string) (auth()['username'] ?? '');
            AdminAuditService::record('map.delete', 'map', $mapId);
            GameSyncQueue::syncOrQueue('npcs', $adminUser, [], ['map_id' => $mapId]);
            $sync = GameSyncQueue::syncOrQueue('mob_drops', $adminUser, [], ['map_id' => $mapId]);
            Flash::set('success', "Đã xóa map #{$mapId}. (" . $sync['message'] . ')');
        } else {
            Flash::set('error', "Không thể xóa map #{$mapId}.");
        }
        $this->redirect('/admin/maps');
    }

    public function storeDrop(string $mapId): void
    {
        $mid = (int) $mapId;
        if (!AdminMapRepository::exists($mid)) {
            Flash::set('error', "Không tìm thấy map #{$mid}.");
            $this->redirect('/admin/maps');
            return;
        }
        $parsed = MapInputParser::readDropFromPost($mid);
        if (isset($parsed['error'])) {
            Flash::set('error', $parsed['error']);
            $this->redirect('/admin/maps/' . $mid . '/edit?tab=drops');
            return;
        }
        AdminMapDropRepository::create($parsed['data']);
        $sync = GameSyncQueue::syncOrQueue('mob_drops', (string) (auth()['username'] ?? ''), [], ['map_id' => $mid]);
        Flash::set('success', 'Đã thêm vật phẩm rớt của quái. (' . $sync['message'] . ')');
        $this->redirect('/admin/maps/' . $mid . '/edit?tab=drops');
    }

    public function updateDrop(string $dropId): void
    {
        $did = (int) $dropId;
        $row = AdminMapDropRepository::findById($did);
        $returnMapId = (int) Request::post('return_map_id', (int) ($row['map_id'] ?? 0));
        if (!$row) {
            Flash::set('error', 'Không tìm thấy dòng drop.');
            $this->redirect('/admin/maps/' . $returnMapId . '/edit?tab=drops');
            return;
        }
        if ($row['map_id'] === null) {
            Flash::set('error', 'Dòng drop chung (Mọi map) phải chỉnh ở trang Quản lý Mob.');
            $this->redirect('/admin/maps/' . $returnMapId . '/edit?tab=drops');
            return;
        }
        $targetMapId = (int) $row['map_id'];
        $parsed = MapInputParser::readDropFromPost($targetMapId);
        if (isset($parsed['error'])) {
            Flash::set('error', $parsed['error']);
            $this->redirect('/admin/maps/' . $returnMapId . '/edit?tab=drops');
            return;
        }
        AdminMapDropRepository::update($did, $parsed['data']);
        $sync = GameSyncQueue::syncOrQueue('mob_drops', (string) (auth()['username'] ?? ''), [], ['map_id' => $targetMapId]);
        Flash::set('success', 'Đã cập nhật dòng drop. (' . $sync['message'] . ')');
        $this->redirect('/admin/maps/' . $returnMapId . '/edit?tab=drops');
    }

    public function toggleDrop(string $dropId): void
    {
        $did = (int) $dropId;
        $returnMapId = (int) Request::post('return_map_id', 0);
        $row = AdminMapDropRepository::findById($did);
        if (!$row || $row['map_id'] === null) {
            Flash::set('error', 'Dòng drop chung (Mọi map) phải chỉnh ở trang Quản lý Mob.');
            $this->redirect('/admin/maps/' . $returnMapId . '/edit?tab=drops');
            return;
        }
        AdminMapDropRepository::toggleActive($did);
        $sync = GameSyncQueue::syncOrQueue('mob_drops', (string) (auth()['username'] ?? ''), [], ['map_id' => (int) $row['map_id']]);
        Flash::set('success', 'Đã đổi trạng thái dòng drop. (' . $sync['message'] . ')');
        $this->redirect('/admin/maps/' . $returnMapId . '/edit?tab=drops');
    }

    public function deleteDrop(string $dropId): void
    {
        $did = (int) $dropId;
        $returnMapId = (int) Request::post('return_map_id', 0);
        $row = AdminMapDropRepository::findById($did);
        if (!$row || $row['map_id'] === null) {
            Flash::set('error', 'Dòng drop chung (Mọi map) phải xóa ở trang Quản lý Mob.');
            $this->redirect('/admin/maps/' . $returnMapId . '/edit?tab=drops');
            return;
        }
        AdminMapDropRepository::delete($did);
        AdminAuditService::record('map.delete', 'mob_drop', $did, ['map_id' => (int) $row['map_id']]);
        $sync = GameSyncQueue::syncOrQueue('mob_drops', (string) (auth()['username'] ?? ''), [], ['map_id' => (int) $row['map_id']]);
        Flash::set('success', 'Đã xóa dòng drop. (' . $sync['message'] . ')');
        $this->redirect('/admin/maps/' . $returnMapId . '/edit?tab=drops');
    }

    public function searchItems(): void
    {
        $this->json(['items' => AdminMapDropRepository::searchItems((string) Request::query('q', ''))]);
    }

    public function tileData(string $id): void
    {
        $mapId = (int) $id;
        $map = AdminMapRepository::findById($mapId);
        $tileSetId = $map ? (int) ($map['tile_id'] ?? 0) : 0;
        $this->json(MapTileService::readTileMap($mapId, $tileSetId));
    }

    public function tilesetImage(string $tileSetId): void
    {
        $frameTid = max(0, (int) Request::query('frame', 0));
        $file = MapTileService::resolveTileSetImage((int) $tileSetId, $frameTid);
        if ($file === null) {
            Response::empty(404);
            return;
        }
        Response::file($file, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'private, max-age=604800, immutable',
            'X-Robots-Tag' => 'noindex, noimageindex',
        ]);
    }

    public function saveTiles(string $id): void
    {
        $mapId = (int) $id;
        if (!AdminMapRepository::exists($mapId)) {
            $this->json(['ok' => false, 'error' => "Không tìm thấy map #{$mapId}."], 404);
            return;
        }
        $payload = Request::json();
        if (!is_array($payload)) {
            $this->json(['ok' => false, 'error' => 'Payload JSON không hợp lệ.'], 400);
            return;
        }
        $width = (int) ($payload['width'] ?? 0);
        $height = (int) ($payload['height'] ?? 0);
        $tiles = $payload['tiles'] ?? null;
        if (!is_array($tiles)) {
            $this->json(['ok' => false, 'error' => 'Thiếu dữ liệu tiles.'], 400);
            return;
        }

        $res = MapTileService::saveTileMap($mapId, $width, $height, $tiles);
        $this->json($res, !empty($res['ok']) ? 200 : 400);
    }

    /**
     * @param array<string, mixed> $map
     * @param array<int, array<string, mixed>> $drops
     */
    private function renderForm(array $map, bool $isCreate, array $drops): void
    {
        $mapId = (int) $map['id'];
        $tab = (string) Request::query('tab', 'info');
        if (!in_array($tab, ['info', 'waypoints', 'mobs', 'npcs', 'drops'], true)) {
            $tab = 'info';
        }
        $adj = $isCreate ? ['prev' => null, 'next' => null] : AdminMapRepository::getAdjacentMaps($mapId);

        $this->view('admin/maps/form', [
            'title' => $isCreate ? 'Thêm Map mới' : "Sửa Map #{$mapId}: " . $map['NAME'],
            'map' => $map,
            'isCreate' => $isCreate,
            'activeTab' => $tab,
            'drops' => $drops,
            'prevMap' => $adj['prev'],
            'nextMap' => $adj['next'],
            'mapList' => AdminMapRepository::listSummary(),
            'mobTemplates' => AdminMapRepository::listMobTemplates(),
            'npcList' => AdminNpcRepository::listAllSummary(),
            'npcAvatars' => $isCreate ? [] : AdminNpcRepository::getAvatarMap(),
            'mapNpcs' => $isCreate ? [] : AdminMapRepository::listMapNpcs($mapId),
            'mapMobs' => $isCreate ? [] : AdminMapRepository::listMapMobs($mapId),
            'mapWaypoints' => $isCreate ? [] : AdminMapRepository::listMapWaypoints($mapId),
            'incomingWaypoints' => $isCreate ? [] : AdminMapRepository::listIncomingWaypoints($mapId),
            'mobDamageModes' => AdminMapRepository::MOB_DAMAGE_MODES,
            'events' => AdminNpcRepository::listEvents(),
            'optionTemplates' => AdminItemRepository::getAllOptionTemplates(),
            'planets' => AdminMapRepository::PLANETS,
            'mapTypes' => AdminMapRepository::MAP_TYPES,
            'genderTypes' => AdminMapRepository::GENDER_TYPES,
            'scripts' => $isCreate
                ? ['js/pages/admin-maps.js']
                : ['js/pages/admin-maps.js', 'js/pages/admin-map-renderer.js', 'js/pages/admin-map-canvas.js'],
        ], 'layouts/admin');
    }
}
