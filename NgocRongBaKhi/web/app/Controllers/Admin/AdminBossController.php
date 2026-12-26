<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Flash;
use App\Core\Logger;
use App\Core\Paginator;
use App\Core\Request;
use App\Repositories\Admin\AdminBossRepository;
use App\Services\Admin\AdminAuditService;
use App\Services\Admin\BossInputParser;
use App\Services\Admin\GameSyncQueue;

class AdminBossController extends Controller
{
    public function index(): void
    {
        $page    = max(1, (int) Request::query('page', 1));
        $perPage = max(1, min(100, (int) Request::query('per_page', 20)));
        $keyword = trim((string) Request::query('q', ''));
        $group   = strtoupper(trim((string) Request::query('group', 'all')));
        if ($group !== 'ALL' && !in_array($group, AdminBossRepository::BOSS_GROUPS, true)) {
            $group = 'all';
        } elseif ($group === 'ALL') {
            $group = 'all';
        }
        $statusRaw = (string) Request::query('status', 'all');
        $status    = in_array($statusRaw, ['active', 'inactive'], true) ? $statusRaw : 'all';

        $data      = AdminBossRepository::paginate($page, $perPage, $keyword, $group, $status);
        $paginator = new Paginator($data['total'], $page, $perPage);

        $this->view('admin/bosses/index', [
            'title'       => 'Quản lý Boss',
            'scripts'     => ['js/pages/admin-bosses.js'],
            'bosses'      => $data['items'],
            'total'       => $data['total'],
            'paginator'   => $paginator,
            'perPage'     => $perPage,
            'groups'      => AdminBossRepository::BOSS_GROUPS,
            'typeAppears' => AdminBossRepository::TYPE_APPEARS,
            'genders'     => AdminBossRepository::GENDERS,
            'keyword'     => $keyword,
            'group'       => $group,
            'status'      => $status,
        ], 'layouts/admin');
    }

    private function sanitizeReturnUrl(?string $raw): string
    {
        $raw = trim((string) $raw);
        if ($raw === '' || str_starts_with($raw, '//')) {
            return '/admin/bosses';
        }
        $parts = parse_url($raw);
        if (!is_array($parts) || isset($parts['scheme']) || isset($parts['host'])) {
            return '/admin/bosses';
        }
        $path = $parts['path'] ?? '';
        if ($path !== '/admin/bosses') {
            return '/admin/bosses';
        }
        return '/admin/bosses' . (isset($parts['query']) && $parts['query'] !== '' ? '?' . $parts['query'] : '');
    }

    private function appendReturnUrl(string $target, string $returnUrl): string
    {
        if ($returnUrl === '/admin/bosses') {
            return $target;
        }
        $sep = str_contains($target, '?') ? '&' : '?';
        return $target . $sep . 'return_url=' . rawurlencode($returnUrl);
    }

    public function create(): void
    {
        $returnUrl = $this->sanitizeReturnUrl((string) Request::query('return_url', '/admin/bosses'));
        $nextId = AdminBossRepository::nextId();
        $boss = [
            'id'                   => $nextId,
            'code'                 => '',
            'name'                 => '',
            'gender'               => 0,
            'outfit_json'          => '[0, 57, 58, -1, -1, -1]',
            'damage'               => 1000,
            'hp'                   => 1000000,
            'damage_taken_type'    => 0,
            'damage_cap_pct'       => '1.00',
            'defense'              => 0,
            'dodge_rate'           => 0,
            'damage_reduction_pct' => 0,
            'map_join_json'        => '[]',
            'zone_spawn_mode'      => 1,
            'skill_temp_json'      => '[[0, 7]]',
            'text_start_json'      => '[]',
            'text_mid_json'        => '[]',
            'text_end_json'        => '[]',
            'seconds_rest'         => 600,
            'max_alive'            => 1,
            'type_appear'          => 0,
            'appear_together_json' => null,
            'boss_group'           => 'WORLD',
            'is_active'            => 1,
        ];

        $this->renderForm($boss, true, [], $returnUrl);
    }

    public function store(): void
    {
        $returnUrl = $this->sanitizeReturnUrl((string) Request::post('return_url', '/admin/bosses'));
        $idRaw = trim((string) Request::post('id', ''));
        if (!preg_match('/^-?\d+$/', $idRaw)) {
            Flash::error('ID boss phải là số nguyên (khuyên dùng số âm như -152).');
            $this->redirect($this->appendReturnUrl('/admin/bosses/create', $returnUrl));
            return;
        }
        $id = (int) $idRaw;
        if (AdminBossRepository::exists($id)) {
            Flash::error("Boss ID #{$id} đã tồn tại.");
            $this->redirect($this->appendReturnUrl('/admin/bosses/create', $returnUrl));
            return;
        }

        $parsed = $this->readBossFromPost($id);
        if (isset($parsed['error'])) {
            Flash::error($parsed['error']);
            $this->redirect($this->appendReturnUrl('/admin/bosses/create', $returnUrl));
            return;
        }

        $data = ['id' => $id] + $parsed['data'];
        AdminBossRepository::create($data);
        Logger::info('Admin tạo boss mới', ['id' => $id, 'code' => $data['code'], 'admin' => auth()['username'] ?? '']);
        $sync = GameSyncQueue::syncOrQueue('bosses', (string) (auth()['username'] ?? ''));
        Flash::success("Đã tạo boss #{$id} ({$data['name']}). (" . $sync['message'] . ')');
        $this->redirect($this->appendReturnUrl('/admin/bosses/' . $id . '/edit', $returnUrl));
    }

    public function edit(string $id): void
    {
        $returnUrl = $this->sanitizeReturnUrl((string) Request::query('return_url', '/admin/bosses'));
        if (!preg_match('/^-?\d+$/', $id)) {
            Flash::error('ID boss không hợp lệ.');
            $this->redirect($returnUrl);
            return;
        }
        $bossId = (int) $id;
        $boss = AdminBossRepository::findById($bossId);
        if ($boss === null) {
            Flash::error("Không tìm thấy boss #{$bossId}.");
            $this->redirect($returnUrl);
            return;
        }
        $drops = AdminBossRepository::listDrops($bossId);
        $this->renderForm($boss, false, $drops, $returnUrl);
    }

    public function update(string $id): void
    {
        $returnUrl = $this->sanitizeReturnUrl((string) Request::post('return_url', '/admin/bosses'));
        if (!preg_match('/^-?\d+$/', $id)) {
            Flash::error('ID boss không hợp lệ.');
            $this->redirect($returnUrl);
            return;
        }
        $bossId = (int) $id;
        if (!AdminBossRepository::exists($bossId)) {
            Flash::error("Không tìm thấy boss #{$bossId}.");
            $this->redirect($returnUrl);
            return;
        }

        $tab = trim((string) Request::post('_tab', 'stats'));
        $parsed = $this->readBossFromPost($bossId, $bossId);
        if (isset($parsed['error'])) {
            Flash::error($parsed['error']);
            $this->redirect($this->appendReturnUrl('/admin/bosses/' . $bossId . '/edit?tab=' . urlencode($tab), $returnUrl));
            return;
        }

        AdminBossRepository::update($bossId, $parsed['data']);
        Logger::info('Admin cập nhật boss', ['id' => $bossId, 'code' => $parsed['data']['code'], 'admin' => auth()['username'] ?? '']);
        $sync = GameSyncQueue::syncOrQueue('bosses', (string) (auth()['username'] ?? ''));
        Flash::success("Đã cập nhật boss #{$bossId} ({$parsed['data']['name']}). (" . $sync['message'] . ')');
        $this->redirect($this->appendReturnUrl('/admin/bosses/' . $bossId . '/edit?tab=' . urlencode($tab), $returnUrl));
    }

    public function toggle(string $id): void
    {
        $returnUrl = $this->sanitizeReturnUrl((string) Request::post('return_url', '/admin/bosses'));
        if (!preg_match('/^-?\d+$/', $id)) {
            Flash::error('ID boss không hợp lệ.');
            $this->redirect($returnUrl);
            return;
        }
        $bossId = (int) $id;
        $next = AdminBossRepository::toggleActive($bossId);
        if ($next === null) {
            Flash::error("Không tìm thấy boss #{$bossId}.");
            $this->redirect($returnUrl);
            return;
        }
        $sync = GameSyncQueue::syncOrQueue('bosses', (string) (auth()['username'] ?? ''));
        Flash::success(($next === 1 ? 'Đã bật' : 'Đã tắt') . " boss #{$bossId}. (" . $sync['message'] . ')');
        $this->redirect($returnUrl);
    }

    public function delete(string $id): void
    {
        $returnUrl = $this->sanitizeReturnUrl((string) Request::post('return_url', '/admin/bosses'));
        if (!preg_match('/^-?\d+$/', $id)) {
            Flash::error('ID boss không hợp lệ.');
            $this->redirect($returnUrl);
            return;
        }
        $bossId = (int) $id;
        if (!AdminBossRepository::delete($bossId)) {
            Flash::error("Không tìm thấy boss #{$bossId} để xóa.");
            $this->redirect($returnUrl);
            return;
        }
        Logger::info('Admin xóa boss', ['id' => $bossId, 'admin' => auth()['username'] ?? '']);
        AdminAuditService::record('boss.delete', 'boss', $bossId);
        $sync = GameSyncQueue::syncOrQueue('bosses', (string) (auth()['username'] ?? ''));
        Flash::success("Đã xóa boss #{$bossId}. (" . $sync['message'] . ')');
        $this->redirect($returnUrl);
    }

    // ==================== TAB VẬT PHẨM RỚT (boss_drop_template) ====================

    public function storeDrop(string $bossId): void
    {
        $returnUrl = $this->sanitizeReturnUrl((string) Request::post('return_url', '/admin/bosses'));
        $bid = preg_match('/^-?\d+$/', $bossId) ? (int) $bossId : 0;
        if (!AdminBossRepository::exists($bid)) {
            Flash::error('Không tìm thấy boss.');
            $this->redirect($returnUrl);
            return;
        }
        $parsed = $this->readDropFromPost();
        if (isset($parsed['error'])) {
            Flash::error($parsed['error']);
            $this->redirect($this->appendReturnUrl('/admin/bosses/' . $bid . '/edit?tab=drops', $returnUrl));
            return;
        }
        $data = ['boss_id' => $bid] + $parsed['data'];
        AdminBossRepository::createDrop($data);
        $sync = GameSyncQueue::syncOrQueue('bosses', (string) (auth()['username'] ?? ''), [], ['boss_id' => $bid]);
        Flash::success('Đã thêm dòng vật phẩm rớt. (' . $sync['message'] . ')');
        $this->redirect($this->appendReturnUrl('/admin/bosses/' . $bid . '/edit?tab=drops', $returnUrl));
    }

    public function updateDrop(string $dropId): void
    {
        $returnUrl = $this->sanitizeReturnUrl((string) Request::post('return_url', '/admin/bosses'));
        $did = ctype_digit($dropId) ? (int) $dropId : 0;
        $existing = AdminBossRepository::findDropById($did);
        if ($existing === null) {
            Flash::error('Không tìm thấy dòng drop.');
            $this->redirect($returnUrl);
            return;
        }
        $bid = (int) $existing['boss_id'];
        $parsed = $this->readDropFromPost();
        if (isset($parsed['error'])) {
            Flash::error($parsed['error']);
            $this->redirect($this->appendReturnUrl('/admin/bosses/' . $bid . '/edit?tab=drops', $returnUrl));
            return;
        }
        AdminBossRepository::updateDrop($did, $parsed['data']);
        $sync = GameSyncQueue::syncOrQueue('bosses', (string) (auth()['username'] ?? ''), [], ['boss_id' => $bid]);
        Flash::success("Đã cập nhật dòng drop #{$did}. (" . $sync['message'] . ')');
        $this->redirect($this->appendReturnUrl('/admin/bosses/' . $bid . '/edit?tab=drops', $returnUrl));
    }

    public function toggleDrop(string $dropId): void
    {
        $returnUrl = $this->sanitizeReturnUrl((string) Request::post('return_url', '/admin/bosses'));
        $did = ctype_digit($dropId) ? (int) $dropId : 0;
        $existing = AdminBossRepository::findDropById($did);
        if ($existing === null) {
            Flash::error('Không tìm thấy dòng drop.');
            $this->redirect($returnUrl);
            return;
        }
        $bid = (int) $existing['boss_id'];
        $next = AdminBossRepository::toggleDropActive($did);
        $sync = GameSyncQueue::syncOrQueue('bosses', (string) (auth()['username'] ?? ''), [], ['boss_id' => $bid]);
        Flash::success(($next === 1 ? 'Đã bật' : 'Đã tắt') . " dòng drop #{$did}. (" . $sync['message'] . ')');
        $this->redirect($this->appendReturnUrl('/admin/bosses/' . $bid . '/edit?tab=drops', $returnUrl));
    }

    public function deleteDrop(string $dropId): void
    {
        $returnUrl = $this->sanitizeReturnUrl((string) Request::post('return_url', '/admin/bosses'));
        $did = ctype_digit($dropId) ? (int) $dropId : 0;
        $existing = AdminBossRepository::findDropById($did);
        if ($existing === null) {
            Flash::error('Không tìm thấy dòng drop.');
            $this->redirect($returnUrl);
            return;
        }
        $bid = (int) $existing['boss_id'];
        AdminBossRepository::deleteDrop($did);
        AdminAuditService::record('boss.delete', 'boss_drop', $did, ['boss_id' => $bid]);
        $sync = GameSyncQueue::syncOrQueue('bosses', (string) (auth()['username'] ?? ''), [], ['boss_id' => $bid]);
        Flash::success("Đã xóa dòng drop #{$did}. (" . $sync['message'] . ')');
        $this->redirect($this->appendReturnUrl('/admin/bosses/' . $bid . '/edit?tab=drops', $returnUrl));
    }

    public function storeThanLinhSet(string $bossId): void
    {
        $returnUrl = $this->sanitizeReturnUrl((string) Request::post('return_url', '/admin/bosses'));
        $bid = preg_match('/^-?\d+$/', $bossId) ? (int) $bossId : 0;
        if (!AdminBossRepository::exists($bid)) {
            Flash::error('Không tìm thấy boss.');
            $this->redirect($returnUrl);
            return;
        }
        $totalPct = max(0.13, min(100.0, (float) Request::post('total_pct', 2.0)));
        $groupCode = strtoupper(trim((string) Request::post('group_code', 'THAN_LINH')));
        if ($groupCode === '' || strlen($groupCode) > 32 || !preg_match('/^[A-Z0-9_]+$/', $groupCode)) {
            $groupCode = 'THAN_LINH';
        }
        $ownerOnly = (string) Request::post('owner_only', '1') === '0' ? 0 : 1;

        $count = AdminBossRepository::addThanLinhSet($bid, $totalPct, $groupCode, $ownerOnly);
        $sync = GameSyncQueue::syncOrQueue('bosses', (string) (auth()['username'] ?? ''));
        Flash::success("Đã thêm nhanh {$count} món Thần Linh vào nhóm {$groupCode} (tổng " . number_format($totalPct, 2) . '%). (' . $sync['message'] . ')');
        $this->redirect($this->appendReturnUrl('/admin/bosses/' . $bid . '/edit?tab=drops', $returnUrl));
    }

    public function searchItems(): void
    {
        $q = trim((string) Request::query('q', ''));
        $items = AdminBossRepository::searchItems($q);
        $this->json(['items' => $items]);
    }

    // ==================== HELPERS ====================

    /**
     * @param array<string, mixed> $boss
     * @param array<int, array<string, mixed>> $drops
     */
    private function renderForm(array $boss, bool $isCreate, array $drops, string $returnUrl): void
    {
        $tabRaw = (string) Request::query('tab', 'stats');
        $activeTab = in_array($tabRaw, ['stats', 'visual', 'drops'], true) ? $tabRaw : 'stats';
        if ($isCreate && $activeTab === 'drops') {
            $activeTab = 'stats';
        }

        $this->view('admin/bosses/form', [
            'title'            => $isCreate ? 'Thêm Boss mới' : 'Sửa Boss: ' . $boss['name'],
            'scripts'          => ['js/pages/admin-bosses.js'],
            'boss'             => $boss,
            'isCreate'         => $isCreate,
            'activeTab'        => $activeTab,
            'drops'            => $drops,
            'returnUrl'        => $returnUrl,
            'groups'           => AdminBossRepository::BOSS_GROUPS,
            'genders'          => AdminBossRepository::GENDERS,
            'damageTakenTypes' => AdminBossRepository::DAMAGE_TAKEN_TYPES,
            'zoneSpawnModes'   => AdminBossRepository::ZONE_SPAWN_MODES,
            'typeAppears'      => AdminBossRepository::TYPE_APPEARS,
            'allBosses'        => AdminBossRepository::listOptionsSummary(),
            'mapTemplates'     => AdminBossRepository::listMapTemplates(),
            'skillTemplates'   => AdminBossRepository::listSkillTemplates(),
            'optionTemplates'   => AdminBossRepository::listOptionTemplates(),
            'relatedQuestDrops' => $isCreate ? [] : AdminBossRepository::listRelatedQuestDrops((int) $boss['id']),
            'adjacentBosses'    => $isCreate ? ['prev' => null, 'next' => null] : AdminBossRepository::getAdjacentBosses((int) $boss['id']),
        ], 'layouts/admin');
    }


    /**
     * @return array{data?: array<string, mixed>, error?: string}
     */
    private function readBossFromPost(int $id, ?int $excludeCodeId = null): array
    {
        return BossInputParser::readBossFromPost($id, $excludeCodeId);
    }

    /**
     * @return array{data?: array<string, mixed>, error?: string}
     */
    private function readDropFromPost(): array
    {
        return BossInputParser::readDropFromPost();
    }
}
