<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Flash;
use App\Core\Logger;
use App\Core\Paginator;
use App\Core\Request;
use App\Repositories\Admin\AdminMapRepository;
use App\Repositories\Admin\AdminNpcRepository;
use App\Services\Admin\AdminAuditService;
use App\Services\Admin\GameSyncQueue;

class AdminNpcController extends Controller
{
    public function index(): void
    {
        $page       = max(1, (int) Request::query('page', 1));
        $perPage    = max(1, min(100, (int) Request::query('per_page', 20)));
        $keyword    = trim((string) Request::query('q', ''));
        $scope      = trim((string) Request::query('scope', 'active'));
        $renderType = trim((string) Request::query('render_type', 'all'));

        if (!in_array($scope, ['active', 'event', 'personal', 'unused', 'all'], true)) {
            $scope = 'active';
        }
        if ($renderType !== 'all' && !isset(AdminNpcRepository::RENDER_TYPES[$renderType])) {
            $renderType = 'all';
        }

        $data        = AdminNpcRepository::paginate($page, $perPage, $keyword, $scope, $renderType);
        $paginator   = new Paginator($data['total'], $page, $perPage);
        $eventsMap   = [];
        foreach (AdminNpcRepository::listEvents() as $ev) {
            $eventsMap[$ev['name']] = $ev;
        }

        $this->view('admin/npcs/index', [
            'title'       => 'Quản lý NPC',
            'scripts'     => ['js/pages/admin-npcs-shops.js'],
            'npcs'        => $data['items'],
            'total'       => $data['total'],
            'paginator'   => $paginator,
            'perPage'     => $perPage,
            'keyword'     => $keyword,
            'scope'       => $scope,
            'renderType'  => $renderType,
            'scopeCounts' => AdminNpcRepository::countByScope(),
            'renderTypes' => AdminNpcRepository::RENDER_TYPES,
            'spawnScopes' => AdminNpcRepository::SPAWN_SCOPES,
            'eventsMap'   => $eventsMap,
        ], 'layouts/admin');
    }

    private function sanitizeReturnUrl(?string $raw): string
    {
        $raw = trim((string) $raw);
        if ($raw === '' || str_starts_with($raw, '//')) {
            return '/admin/npcs';
        }
        $parts = parse_url($raw);
        if (!is_array($parts) || isset($parts['scheme']) || isset($parts['host']) || ($parts['path'] ?? '') !== '/admin/npcs') {
            return '/admin/npcs';
        }
        return '/admin/npcs' . (isset($parts['query']) && $parts['query'] !== '' ? '?' . $parts['query'] : '');
    }

    private function appendReturnUrl(string $target, string $returnUrl): string
    {
        if ($returnUrl === '/admin/npcs') {
            return $target;
        }
        $sep = str_contains($target, '?') ? '&' : '?';
        return $target . $sep . 'return_url=' . rawurlencode($returnUrl);
    }

    public function create(): void
    {
        $returnUrl = $this->sanitizeReturnUrl((string) Request::query('return_url', '/admin/npcs'));
        $npc = [
            'id'          => AdminNpcRepository::nextId(),
            'name'        => '',
            'head'        => 0,
            'body'        => 1,
            'leg'         => 2,
            'avatar'      => 0,
            'layer_mode'    => 1,
            'render_type'   => 'character',
            'icon_ids_json' => null,
            'spawn_scope'   => 'global',
            'event_code'  => null,
            'note'        => null,
        ];
        $this->renderForm($npc, true, $returnUrl);
    }

    public function store(): void
    {
        $returnUrl = $this->sanitizeReturnUrl((string) Request::post('return_url', '/admin/npcs'));
        $idRaw = trim((string) Request::post('id', ''));
        if (!preg_match('/^\d+$/', $idRaw)) {
            Flash::error('ID NPC phải là số nguyên >= 0.');
            $this->redirect($this->appendReturnUrl('/admin/npcs/create', $returnUrl));
            return;
        }
        $id = (int) $idRaw;
        if (AdminNpcRepository::exists($id)) {
            Flash::error("NPC ID #{$id} đã tồn tại.");
            $this->redirect($this->appendReturnUrl('/admin/npcs/create', $returnUrl));
            return;
        }
        $parsed = $this->readNpcFromPost();
        if (isset($parsed['error'])) {
            Flash::error($parsed['error']);
            $this->redirect($this->appendReturnUrl('/admin/npcs/create', $returnUrl));
            return;
        }

        AdminNpcRepository::create(['id' => $id] + $parsed['data']);
        Logger::info('Admin tạo NPC mới', ['id' => $id, 'name' => $parsed['data']['name'], 'admin' => auth()['username'] ?? '']);
        $sync = GameSyncQueue::syncOrQueue('npcs', (string) (auth()['username'] ?? ''));
        Flash::success("Đã tạo NPC #{$id} ({$parsed['data']['name']}). (" . $sync['message'] . ')');
        $this->redirect($this->appendReturnUrl('/admin/npcs/' . $id . '/edit', $returnUrl));
    }

    public function edit(string $id): void
    {
        $returnUrl = $this->sanitizeReturnUrl((string) Request::query('return_url', '/admin/npcs'));
        if (!preg_match('/^\d+$/', $id)) {
            Flash::error('ID NPC không hợp lệ.');
            $this->redirect($returnUrl);
            return;
        }
        $npc = AdminNpcRepository::findById((int) $id);
        if ($npc === null) {
            Flash::error("Không tìm thấy NPC #{$id}.");
            $this->redirect($returnUrl);
            return;
        }
        $this->renderForm($npc, false, $returnUrl);
    }

    public function update(string $id): void
    {
        $returnUrl = $this->sanitizeReturnUrl((string) Request::post('return_url', '/admin/npcs'));
        if (!preg_match('/^\d+$/', $id)) {
            Flash::error('ID NPC không hợp lệ.');
            $this->redirect($returnUrl);
            return;
        }
        $npcId = (int) $id;
        if (!AdminNpcRepository::exists($npcId)) {
            Flash::error("Không tìm thấy NPC #{$npcId}.");
            $this->redirect($returnUrl);
            return;
        }
        $tab = trim((string) Request::post('_tab', 'info'));
        $parsed = $this->readNpcFromPost();
        if (isset($parsed['error'])) {
            Flash::error($parsed['error']);
            $this->redirect($this->appendReturnUrl('/admin/npcs/' . $npcId . '/edit?tab=' . urlencode($tab), $returnUrl));
            return;
        }

        AdminNpcRepository::update($npcId, $parsed['data']);
        Logger::info('Admin cập nhật NPC', ['id' => $npcId, 'name' => $parsed['data']['name'], 'admin' => auth()['username'] ?? '']);
        $sync = GameSyncQueue::syncOrQueue('npcs', (string) (auth()['username'] ?? ''));
        Flash::success("Đã cập nhật NPC #{$npcId} ({$parsed['data']['name']}). (" . $sync['message'] . ')');
        $this->redirect($this->appendReturnUrl('/admin/npcs/' . $npcId . '/edit?tab=' . urlencode($tab), $returnUrl));
    }

    public function delete(string $id): void
    {
        $returnUrl = $this->sanitizeReturnUrl((string) Request::post('return_url', '/admin/npcs'));
        if (!preg_match('/^\d+$/', $id)) {
            Flash::error('ID NPC không hợp lệ.');
            $this->redirect($returnUrl);
            return;
        }
        $npcId = (int) $id;
        if (!AdminNpcRepository::delete($npcId)) {
            Flash::error("Không tìm thấy NPC #{$npcId} để xóa.");
            $this->redirect($returnUrl);
            return;
        }
        Logger::info('Admin xóa NPC', ['id' => $npcId, 'admin' => auth()['username'] ?? '']);
        AdminAuditService::record('npc.delete', 'npc', $npcId);
        $sync = GameSyncQueue::syncOrQueue('npcs', (string) (auth()['username'] ?? ''));
        Flash::success("Đã xóa NPC #{$npcId}. (" . $sync['message'] . ')');
        $this->redirect($returnUrl);
    }

    public function toggleMapPlacement(string $id): void
    {
        $returnUrl = $this->sanitizeReturnUrl((string) Request::post('return_url', '/admin/npcs'));
        if (!preg_match('/^\d+$/', $id)) {
            Flash::error('ID vị trí NPC không hợp lệ.');
            $this->redirect($returnUrl);
            return;
        }
        $updated = AdminMapRepository::toggleMapNpcActive((int) $id);
        if ($updated === null) {
            Flash::error("Không tìm thấy vị trí NPC #{$id}.");
            $this->redirect($returnUrl);
            return;
        }
        $stateText = $updated['is_active'] === 1 ? 'bật' : 'ẩn';
        Logger::info('Admin đổi trạng thái vị trí NPC trên map', [
            'placement_id' => $updated['id'],
            'map_id'       => $updated['map_id'],
            'npc_id'       => $updated['npc_id'],
            'is_active'    => $updated['is_active'],
            'admin'        => auth()['username'] ?? '',
        ]);
        $sync = GameSyncQueue::syncOrQueue('npcs', (string) (auth()['username'] ?? ''));
        Flash::success("Đã {$stateText} NPC #{$updated['npc_id']} trên Map #{$updated['map_id']} trong map_npcs. (" . $sync['message'] . ')');
        $this->redirect($this->appendReturnUrl('/admin/npcs/' . $updated['npc_id'] . '/edit?tab=maps', $returnUrl));
    }

    /**
     * @param array<string, mixed> $npc
     */
    private function renderForm(array $npc, bool $isCreate, string $returnUrl): void
    {
        $tabRaw = (string) Request::query('tab', 'info');
        $activeTab = in_array($tabRaw, ['info', 'maps', 'shops'], true) ? $tabRaw : 'info';
        if ($isCreate && $activeTab !== 'info') {
            $activeTab = 'info';
        }
        $npcId = (int) $npc['id'];

        $this->view('admin/npcs/form', [
            'title'        => $isCreate ? 'Thêm NPC mới' : 'Sửa NPC: ' . $npc['name'],
            'scripts'      => ['js/pages/admin-npcs-shops.js'],
            'npc'          => $npc,
            'isCreate'     => $isCreate,
            'activeTab'    => $activeTab,
            'returnUrl'    => $returnUrl,
            'renderTypes'  => AdminNpcRepository::RENDER_TYPES,
            'spawnScopes'  => AdminNpcRepository::SPAWN_SCOPES,
            'events'       => AdminNpcRepository::listEvents(),
            'adjacentNpcs' => $isCreate ? ['prev' => null, 'next' => null] : AdminNpcRepository::getAdjacentNpcs($npcId),
            'relatedMaps'  => $isCreate ? [] : AdminNpcRepository::listRelatedMaps($npcId),
            'relatedShops' => $isCreate ? [] : AdminNpcRepository::listRelatedShops($npcId),
        ], 'layouts/admin');
    }

    /**
     * @return array{data?: array<string, mixed>, error?: string}
     */
    private function readNpcFromPost(): array
    {
        $name = trim((string) Request::post('name', ''));
        if ($name === '' || mb_strlen($name) > 50) {
            return ['error' => 'Tên NPC phải dài từ 1 đến 50 ký tự.'];
        }
        $renderType = trim((string) Request::post('render_type', 'character'));
        if (!isset(AdminNpcRepository::RENDER_TYPES[$renderType])) {
            $renderType = 'character';
        }
        $spawnScope = trim((string) Request::post('spawn_scope', 'global'));
        if (!isset(AdminNpcRepository::SPAWN_SCOPES[$spawnScope])) {
            $spawnScope = 'global';
        }
        $eventCodeRaw = trim((string) Request::post('event_code', ''));
        if (mb_strlen($eventCodeRaw) > 64) {
            return ['error' => 'Mã sự kiện tối đa 64 ký tự.'];
        }
        $noteRaw = trim((string) Request::post('note', ''));
        if (mb_strlen($noteRaw) > 255) {
            return ['error' => 'Ghi chú tối đa 255 ký tự.'];
        }

        $parsedIcons = $this->parseIconIdsJson((string) Request::post('icon_ids_json', ''));
        if (isset($parsedIcons['error'])) {
            return ['error' => $parsedIcons['error']];
        }

        return [
            'data' => [
                'name'          => $name,
                'head'          => (int) Request::post('head', -1),
                'body'          => (int) Request::post('body', -1),
                'leg'           => (int) Request::post('leg', -1),
                'avatar'        => max(0, (int) Request::post('avatar', 0)),
                'layer_mode'    => (int) Request::post('layer_mode', 1) === 0 ? 0 : 1,
                'render_type'   => $renderType,
                'icon_ids_json' => $parsedIcons['json'] ?? null,
                'spawn_scope'   => $spawnScope,
                'event_code'    => $eventCodeRaw !== '' ? $eventCodeRaw : null,
                'note'          => $noteRaw !== '' ? $noteRaw : null,
            ],
        ];
    }

    /**
     * Parse và validate danh sách icon_id tĩnh (nhận cả JSON mảng lẫn chuỗi phân tách dấu phẩy/khoảng trắng).
     *
     * @return array{json?: ?string, error?: string}
     */
    private function parseIconIdsJson(string $raw): array
    {
        $trimmed = trim($raw);
        if ($trimmed === '') {
            return ['json' => null];
        }

        $tokens = [];
        if (str_starts_with($trimmed, '[')) {
            $decoded = json_decode($trimmed, true);
            if (!is_array($decoded) || !array_is_list($decoded)) {
                return ['error' => 'icon_ids_json không đúng định dạng mảng JSON hợp lệ (ví dụ: [265] hoặc [4669,4670]).'];
            }
            $tokens = $decoded;
        } else {
            $parts = preg_split('/[\s,;]+/', $trimmed, -1, PREG_SPLIT_NO_EMPTY);
            $tokens = is_array($parts) ? $parts : [];
        }

        if ($tokens === []) {
            return ['json' => null];
        }

        if (count($tokens) > 50) {
            return ['error' => 'Danh sách ảnh tĩnh NPC (icon_ids_json) tối đa 50 phần tử.'];
        }

        $ids = [];
        foreach ($tokens as $tok) {
            if (is_int($tok)) {
                $val = $tok;
            } elseif (is_string($tok) && preg_match('/^\d+$/', trim($tok)) === 1) {
                $val = (int) trim($tok);
            } else {
                return ['error' => 'Danh sách ảnh tĩnh (icon_ids_json) chỉ được chứa các icon_id nguyên dương (1 đến 999999).'];
            }

            if ($val <= 0 || $val > 999999) {
                return ['error' => "Icon ID tĩnh ({$val}) phải nằm trong khoảng từ 1 đến 999999."];
            }
            $ids[] = $val;
        }

        return ['json' => (string) json_encode(array_values($ids))];
    }
}
