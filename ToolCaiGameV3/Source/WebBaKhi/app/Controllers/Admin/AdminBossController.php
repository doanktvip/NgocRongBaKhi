<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Flash;
use App\Core\Logger;
use App\Core\Paginator;
use App\Core\Request;
use App\Repositories\Admin\AdminBossRepository;
use App\Services\GameServerBridge;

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
        $sync = GameServerBridge::broadcastAllActiveServers('/api/admin/reload/bosses');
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
        $sync = GameServerBridge::broadcastAllActiveServers('/api/admin/reload/bosses');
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
        $sync = GameServerBridge::broadcastAllActiveServers('/api/admin/reload/bosses');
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
        $sync = GameServerBridge::broadcastAllActiveServers('/api/admin/reload/bosses');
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
        GameServerBridge::broadcastAllActiveServers('/api/admin/reload/bosses');
        Flash::success('Đã thêm dòng vật phẩm rớt.');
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
        GameServerBridge::broadcastAllActiveServers('/api/admin/reload/bosses');
        Flash::success("Đã cập nhật dòng drop #{$did}.");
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
        GameServerBridge::broadcastAllActiveServers('/api/admin/reload/bosses');
        Flash::success(($next === 1 ? 'Đã bật' : 'Đã tắt') . " dòng drop #{$did}.");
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
        GameServerBridge::broadcastAllActiveServers('/api/admin/reload/bosses');
        Flash::success("Đã xóa dòng drop #{$did}.");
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
        $sync = GameServerBridge::broadcastAllActiveServers('/api/admin/reload/bosses');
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
        $code = strtoupper(trim((string) Request::post('code', '')));
        $name = trim((string) Request::post('name', ''));

        if ($code === '' || strlen($code) > 64 || !preg_match('/^[A-Z0-9_]+$/', $code)) {
            return ['error' => 'Mã code phải dài 1–64 ký tự và chỉ gồm chữ in hoa, số, dấu gạch dưới (_).'];
        }
        if ($name === '' || mb_strlen($name) > 100) {
            return ['error' => 'Tên boss phải dài từ 1 đến 100 ký tự.'];
        }
        if (AdminBossRepository::codeExists($code, $excludeCodeId)) {
            return ['error' => "Mã boss {$code} đã được dùng bởi boss khác."];
        }

        $gender = max(0, min(2, (int) Request::post('gender', 0)));
        $group  = strtoupper(trim((string) Request::post('boss_group', 'WORLD')));
        if (!in_array($group, AdminBossRepository::BOSS_GROUPS, true)) {
            $group = 'WORLD';
        }

        $outfit = [
            (int) Request::post('outfit_head', -1),
            (int) Request::post('outfit_body', -1),
            (int) Request::post('outfit_leg', -1),
            (int) Request::post('outfit_flag', -1),
            (int) Request::post('outfit_aura', -1),
            (int) Request::post('outfit_eff', -1),
        ];

        $mapJoinRaw = trim((string) Request::post('map_join_csv', ''));
        $mapJoin = [];
        if ($mapJoinRaw !== '') {
            foreach (preg_split('/[\s,;]+/', $mapJoinRaw) ?: [] as $tok) {
                if (preg_match('/^\d+$/', $tok)) {
                    $mapJoin[] = (int) $tok;
                }
            }
        }
        $mapJoin = array_values(array_unique($mapJoin));

        $skillIds  = Request::post('skill_id', []);
        $skillLvls = Request::post('skill_level', []);
        $skillCds  = Request::post('skill_cd', []);
        $skills = [];
        if (is_array($skillIds)) {
            for ($i = 0, $n = count($skillIds); $i < $n; $i++) {
                $sidRaw = trim((string) ($skillIds[$i] ?? ''));
                if ($sidRaw === '' || !preg_match('/^\d+$/', $sidRaw)) {
                    continue;
                }
                $lvl = max(1, (int) ($skillLvls[$i] ?? 1));
                $cdRaw = trim((string) ($skillCds[$i] ?? ''));
                if ($cdRaw !== '' && preg_match('/^\d+$/', $cdRaw) && (int) $cdRaw > 0) {
                    $skills[] = [(int) $sidRaw, $lvl, (int) $cdRaw];
                } else {
                    $skills[] = [(int) $sidRaw, $lvl];
                }
            }
        }

        $textToJson = static function (string $raw): ?string {
            $lines = [];
            foreach (preg_split("/\r\n|\r|\n/", $raw) ?: [] as $line) {
                $t = trim($line);
                if ($t !== '') {
                    $lines[] = $t;
                }
            }
            return empty($lines) ? null : json_encode($lines, JSON_UNESCAPED_UNICODE);
        };

        $togetherRaw = Request::post('appear_together', []);
        $together = [];
        if (is_array($togetherRaw)) {
            foreach ($togetherRaw as $tid) {
                if (preg_match('/^-?\d+$/', (string) $tid)) {
                    $together[] = (int) $tid;
                }
            }
        }
        $together = array_values(array_unique($together));

        return [
            'data' => [
                'code'                 => $code,
                'name'                 => $name,
                'gender'               => $gender,
                'outfit_json'          => json_encode($outfit),
                'damage'               => max(0, (int) Request::post('damage', 0)),
                'hp'                   => max(1, (int) Request::post('hp', 1)),
                'damage_taken_type'    => max(0, min(2, (int) Request::post('damage_taken_type', 0))),
                'damage_cap_pct'       => number_format(max(0.0, min(100.0, (float) Request::post('damage_cap_pct', 1.0))), 2, '.', ''),
                'defense'              => max(0, (int) Request::post('defense', 0)),
                'dodge_rate'           => max(0, min(100, (int) Request::post('dodge_rate', 0))),
                'damage_reduction_pct' => max(0, min(100, (int) Request::post('damage_reduction_pct', 0))),
                'map_join_json'        => json_encode($mapJoin),
                'zone_spawn_mode'      => max(0, min(2, (int) Request::post('zone_spawn_mode', 1))),
                'skill_temp_json'      => json_encode($skills),
                'text_start_json'      => $textToJson((string) Request::post('text_start_lines', '')),
                'text_mid_json'        => $textToJson((string) Request::post('text_mid_lines', '')),
                'text_end_json'        => $textToJson((string) Request::post('text_end_lines', '')),
                'seconds_rest'         => max(0, (int) Request::post('seconds_rest', 0)),
                'max_alive'            => max(1, min(255, (int) Request::post('max_alive', 1))),
                'type_appear'          => max(0, min(3, (int) Request::post('type_appear', 0))),
                'appear_together_json' => empty($together) ? null : json_encode($together),
                'boss_group'           => $group,
                'is_active'            => (string) Request::post('is_active', '1') === '0' ? 0 : 1,
            ],
        ];
    }

    /**
     * @return array{data?: array<string, mixed>, error?: string}
     */
    private function readDropFromPost(): array
    {
        $groupCode = strtoupper(trim((string) Request::post('group_code', 'FREE')));
        if ($groupCode === '' || strlen($groupCode) > 32 || !preg_match('/^[A-Z0-9_]+$/', $groupCode)) {
            return ['error' => 'Nhóm rớt (group_code) chỉ gồm chữ in hoa, số, gạch dưới (_).'];
        }
        $itemIdRaw = trim((string) Request::post('item_id', ''));
        if (!preg_match('/^\d+$/', $itemIdRaw)) {
            return ['error' => 'Item ID phải là số nguyên >= 0.'];
        }
        $qMin = max(1, (int) Request::post('quantity_min', 1));
        $qMax = max($qMin, (int) Request::post('quantity_max', $qMin));
        $count = max(1, min(255, (int) Request::post('drop_count', 1)));
        $rate = max(0.01, min(100.0, (float) Request::post('rate_pct', 100.0)));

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
                $omax = (int) ($optMaxs[$i] ?? $omin);
                if ($omax < $omin) {
                    $omax = $omin;
                }
                $rateRaw = trim((string) ($optRates[$i] ?? ''));
                $orate = ($rateRaw === '') ? 100.0 : max(0.01, min(100.0, (float) $rateRaw));
                if ($orate < 100.0) {
                    $options[] = [(int) $oidRaw, $omin, $omax, round($orate, 2)];
                } else {
                    $options[] = [(int) $oidRaw, $omin, $omax];
                }
            }
        }

        return [
            'data' => [
                'group_code'   => $groupCode,
                'item_id'      => (int) $itemIdRaw,
                'quantity_min' => $qMin,
                'quantity_max' => $qMax,
                'drop_count'   => $count,
                'rate_pct'     => number_format($rate, 2, '.', ''),
                'options_json' => empty($options) ? null : json_encode($options),
                'owner_only'   => (string) Request::post('owner_only', '1') === '0' ? 0 : 1,
                'note'         => mb_substr(trim((string) Request::post('note', '')), 0, 120) ?: null,
                'is_active'    => (string) Request::post('is_active', '1') === '0' ? 0 : 1,
            ],
        ];
    }
}