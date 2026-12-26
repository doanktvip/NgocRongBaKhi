<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Flash;
use App\Core\Logger;
use App\Core\Request;
use App\Repositories\Admin\AdminRecipeRepository;
use App\Services\Admin\AdminAuditService;
use App\Services\Admin\GameSyncQueue;

class AdminRecipeController extends Controller
{
    public function index(): void
    {
        $group = trim((string) Request::query('group', ''));
        $type  = trim((string) Request::query('type', ''));
        $this->view('admin/recipes/index', [
            'title'       => 'Quản lý Công thức',
            'recipes'     => AdminRecipeRepository::all($group !== '' ? $group : null, $type !== '' ? $type : null),
            'groups'      => AdminRecipeRepository::getGroups(),
            'activeGroup' => $group,
            'activeType'  => $type,
        ], 'layouts/admin');
    }

    public function create(): void
    {
        $this->view('admin/recipes/form', [
            'title'           => 'Thêm công thức mới',
            'scripts'         => ['js/pages/admin-recipes.js'],
            'isCreate'        => true,
            'recipe'          => [
                'id'                => 0,
                'code'              => '',
                'group_code'        => 'bong_tai',
                'recipe_type'       => 'single',
                'name'              => '',
                'description'       => '',
                'npc_ids_json'      => '[21]',
                'map_ids_json'      => '[5]',
                'planet_filter'     => -1,
                'requirements_json' => '',
                'is_active'         => 1,
                'sort_order'        => 0,
                'tiers'             => [[
                    'tier'              => 1,
                    'label'             => 'Mặc định',
                    'gold_cost'         => 0,
                    'gem_cost'          => 0,
                    'ruby_cost'         => 0,
                    'success_rate'      => '100.00',
                    'materials_json'    => '[]',
                    'results_json'      => '[]',
                    'fail_penalty_json' => '',
                    'extra_json'        => '',
                ]],
            ],
            'npcOptions'      => AdminRecipeRepository::getNpcOptions(),
            'mapOptions'      => AdminRecipeRepository::getMapOptions(),
            'optionTemplates' => AdminRecipeRepository::getOptionTemplates(),
            'itemNames'       => [],
        ], 'layouts/admin');
    }

    public function edit(string $id): void
    {
        $recipeId = ctype_digit($id) ? (int) $id : 0;
        $recipe = $recipeId > 0 ? AdminRecipeRepository::findByIdWithTiers($recipeId) : null;
        if ($recipe === null) {
            Flash::error('Không tìm thấy công thức.');
            $this->redirect('/admin/recipes');
            return;
        }

        $itemIds = [];
        foreach ($recipe['tiers'] as $t) {
            foreach (['materials_json', 'results_json'] as $col) {
                $arr = json_decode((string) ($t[$col] ?? '[]'), true);
                if (is_array($arr)) {
                    foreach ($arr as $entry) {
                        if (is_array($entry) && isset($entry['item_id'])) {
                            $itemIds[] = (int) $entry['item_id'];
                        }
                    }
                }
            }
        }

        $this->view('admin/recipes/form', [
            'title'           => 'Sửa công thức: ' . (string) $recipe['code'],
            'scripts'         => ['js/pages/admin-recipes.js'],
            'isCreate'        => false,
            'recipe'          => $recipe,
            'npcOptions'      => AdminRecipeRepository::getNpcOptions(),
            'mapOptions'      => AdminRecipeRepository::getMapOptions(),
            'optionTemplates' => AdminRecipeRepository::getOptionTemplates(),
            'itemNames'       => AdminRecipeRepository::getItemNamesByIds($itemIds),
        ], 'layouts/admin');
    }

    public function store(): void
    {
        $parsed = $this->readPayload();
        if (isset($parsed['error'])) {
            Flash::error($parsed['error']);
            $this->redirect('/admin/recipes/create');
            return;
        }

        if (AdminRecipeRepository::findByCode($parsed['recipe']['code']) !== null) {
            Flash::error('Mã công thức "' . $parsed['recipe']['code'] . '" đã tồn tại.');
            $this->redirect('/admin/recipes/create');
            return;
        }

        $id = AdminRecipeRepository::createWithTiers($parsed['recipe'], $parsed['tiers']);
        $sync = GameSyncQueue::syncOrQueue('recipes', (string) (auth()['username'] ?? ''));
        Logger::info('Admin tạo công thức v2', ['id' => $id, 'code' => $parsed['recipe']['code'], 'admin' => auth()['username'] ?? '']);
        Flash::success('Đã thêm công thức "' . $parsed['recipe']['name'] . '". (' . $sync['message'] . ')');
        $this->redirect('/admin/recipes/' . $id . '/edit');
    }

    public function update(string $id): void
    {
        $recipeId = ctype_digit($id) ? (int) $id : 0;
        if ($recipeId <= 0 || AdminRecipeRepository::findById($recipeId) === null) {
            Flash::error('Không tìm thấy công thức.');
            $this->redirect('/admin/recipes');
            return;
        }

        $parsed = $this->readPayload();
        if (isset($parsed['error'])) {
            Flash::error($parsed['error']);
            $this->redirect('/admin/recipes/' . $recipeId . '/edit');
            return;
        }

        $existing = AdminRecipeRepository::findByCode($parsed['recipe']['code']);
        if ($existing !== null && (int) $existing['id'] !== $recipeId) {
            Flash::error('Mã công thức "' . $parsed['recipe']['code'] . '" đã được dùng bởi bản ghi khác.');
            $this->redirect('/admin/recipes/' . $recipeId . '/edit');
            return;
        }

        AdminRecipeRepository::updateWithTiers($recipeId, $parsed['recipe'], $parsed['tiers']);
        $sync = GameSyncQueue::syncOrQueue('recipes', (string) (auth()['username'] ?? ''));
        Logger::info('Admin cập nhật công thức v2', ['id' => $recipeId, 'code' => $parsed['recipe']['code'], 'admin' => auth()['username'] ?? '']);
        Flash::success('Đã cập nhật công thức "' . $parsed['recipe']['name'] . '". (' . $sync['message'] . ')');
        $this->redirect('/admin/recipes/' . $recipeId . '/edit');
    }

    public function toggle(string $id): void
    {
        $recipeId = ctype_digit($id) ? (int) $id : 0;
        $next = $recipeId > 0 ? AdminRecipeRepository::toggleActive($recipeId) : null;
        if ($next === null) {
            Flash::error('Không tìm thấy công thức.');
            $this->redirect('/admin/recipes');
            return;
        }

        $sync = GameSyncQueue::syncOrQueue('recipes', (string) (auth()['username'] ?? ''));
        Flash::success(($next === 1 ? 'Đã bật công thức.' : 'Đã tắt công thức.') . ' (' . $sync['message'] . ')');
        $this->redirect('/admin/recipes');
    }

    public function delete(string $id): void
    {
        $recipeId = ctype_digit($id) ? (int) $id : 0;
        if ($recipeId <= 0 || !AdminRecipeRepository::delete($recipeId)) {
            Flash::error('Không tìm thấy công thức để xóa.');
            $this->redirect('/admin/recipes');
            return;
        }

        $sync = GameSyncQueue::syncOrQueue('recipes', (string) (auth()['username'] ?? ''));
        Logger::warning('Admin xóa công thức', ['id' => $recipeId, 'admin' => auth()['username'] ?? '']);
        AdminAuditService::record('recipe.delete', 'combine_recipe', $recipeId);
        Flash::success("Đã xóa công thức #{$recipeId}. (" . $sync['message'] . ')');
        $this->redirect('/admin/recipes');
    }

    /**
     * @return array{recipe?: array<string, mixed>, tiers?: array<int, array<string, mixed>>, error?: string}
     */
    private function readPayload(): array
    {
        $code         = strtolower(trim((string) Request::post('code', '')));
        $groupCode    = strtolower(trim((string) Request::post('group_code', 'general')));
        $recipeType   = trim((string) Request::post('recipe_type', 'single'));
        $name         = trim((string) Request::post('name', ''));
        $description  = trim((string) Request::post('description', ''));
        $planetFilter = (int) Request::post('planet_filter', -1);
        $isActive     = (int) Request::post('is_active', 1) === 1 ? 1 : 0;
        $sortOrder    = (int) Request::post('sort_order', 0);

        if (preg_match('/^[a-z0-9_]{2,64}$/', $code) !== 1) {
            return ['error' => 'Mã code phải dài 2–64 ký tự, chỉ gồm chữ thường (a-z), số (0-9) và dấu gạch dưới (_).'];
        }
        if (preg_match('/^[a-z0-9_]{1,40}$/', $groupCode) !== 1) {
            $groupCode = 'general';
        }
        if (!in_array($recipeType, AdminRecipeRepository::RECIPE_TYPES, true)) {
            $recipeType = 'single';
        }
        if ($name === '' || mb_strlen($name, 'UTF-8') > 120) {
            return ['error' => 'Tên công thức phải dài từ 1 đến 120 ký tự.'];
        }
        if (!in_array($planetFilter, [-1, 0, 1, 2], true)) {
            $planetFilter = -1;
        }

        $npcIds = $this->parsePostedIdList(Request::post('npc_ids', []));
        $mapIds = $this->parsePostedIdList(Request::post('map_ids', []));

        $reqRaw = trim((string) Request::post('requirements_json', ''));
        $reqJson = null;
        if ($reqRaw !== '') {
            $decodedReq = json_decode($reqRaw, true);
            if (!is_array($decodedReq)) {
                return ['error' => 'requirements_json không đúng định dạng JSON.'];
            }
            $reqJson = (string) json_encode($decodedReq, JSON_UNESCAPED_UNICODE);
        }

        $tiersRaw = json_decode((string) Request::post('tiers_json', '[]'), true);
        if (!is_array($tiersRaw) || empty($tiersRaw)) {
            return ['error' => 'Công thức phải có ít nhất 1 bậc (tier).'];
        }

        $cleanTiers = [];
        $usedTierNums = [];
        foreach ($tiersRaw as $idx => $tr) {
            if (!is_array($tr)) {
                continue;
            }
            $tierNum = max(1, (int) ($tr['tier'] ?? ($idx + 1)));
            while (isset($usedTierNums[$tierNum])) {
                $tierNum++;
            }
            $usedTierNums[$tierNum] = true;

            $label = trim((string) ($tr['label'] ?? ('Bậc ' . $tierNum)));
            $gold  = max(0, (int) ($tr['gold_cost'] ?? 0));
            $gem   = max(0, (int) ($tr['gem_cost'] ?? 0));
            $ruby  = max(0, (int) ($tr['ruby_cost'] ?? 0));
            $rate  = max(0.0, min(100.0, (float) ($tr['success_rate'] ?? 100)));

            $cleanMats = [];
            foreach ((is_array($tr['materials'] ?? null) ? $tr['materials'] : []) as $m) {
                if (!is_array($m)) {
                    continue;
                }
                $group = trim((string) ($m['group'] ?? ''));
                $matLabel = trim((string) ($m['label'] ?? ''));
                if ($group !== '') {
                    if ($matLabel === '') {
                        return ['error' => "Bậc {$tierNum}: nguyên liệu nhóm \"{$group}\" bắt buộc phải có nhãn (label)."];
                    }
                    $cleanMats[] = [
                        'group'    => $group,
                        'label'    => $matLabel,
                        'qty'      => max(0, (int) ($m['qty'] ?? 1)),
                        'fail_qty' => max(0, (int) ($m['fail_qty'] ?? 0)),
                        'note'     => trim((string) ($m['note'] ?? '')),
                    ];
                    continue;
                }
                if (!isset($m['item_id']) || (int) $m['item_id'] < 0) {
                    continue;
                }
                $cleanMats[] = [
                    'item_id'  => (int) $m['item_id'],
                    'qty'      => max(0, (int) ($m['qty'] ?? 0)),
                    'fail_qty' => max(0, (int) ($m['fail_qty'] ?? 0)),
                    'note'     => trim((string) ($m['note'] ?? '')),
                ];
            }

            $cleanResults = [];
            foreach ((is_array($tr['results'] ?? null) ? $tr['results'] : []) as $res) {
                if (!is_array($res) || !isset($res['item_id']) || (int) $res['item_id'] < 0) {
                    continue;
                }
                $resItem = [
                    'item_id' => (int) $res['item_id'],
                    'qty'     => max(1, (int) ($res['qty'] ?? 1)),
                    'rate'    => max(0.0, min(100.0, (float) ($res['rate'] ?? 100))),
                    'label'   => trim((string) ($res['label'] ?? '')),
                ];

                if (isset($res['weight']) && is_numeric($res['weight'])) {
                    $resItem['weight'] = max(1, (int) $res['weight']);
                }

                if (isset($res['source_item_id']) && is_numeric($res['source_item_id']) && (int) $res['source_item_id'] >= 0) {
                    $resItem['source_item_id'] = (int) $res['source_item_id'];
                    $resItem['source_qty']     = max(1, (int) ($res['source_qty'] ?? 1));
                }

                $cleanFixed = [];
                foreach ((is_array($res['options'] ?? null) ? $res['options'] : []) as $op) {
                    if (!is_array($op) || !isset($op['id'])) {
                        continue;
                    }
                    $mode = (string) ($op['mode'] ?? 'fixed');
                    if ($mode === 'fixed_range') {
                        $min = (int) ($op['min'] ?? 0);
                        $max = max($min, (int) ($op['max'] ?? $min));
                        $cleanFixed[] = [
                            'id'   => (int) $op['id'],
                            'min'  => $min,
                            'max'  => $max,
                            'mode' => 'fixed_range',
                        ];
                    } else {
                        $cleanFixed[] = [
                            'id'    => (int) $op['id'],
                            'value' => (int) ($op['value'] ?? $op['min'] ?? 0),
                            'mode'  => 'fixed',
                        ];
                    }
                }
                if (!empty($cleanFixed)) {
                    $resItem['options'] = $cleanFixed;
                }

                if (is_array($res['random_options'] ?? null)) {
                    $cleanPool = [];
                    foreach ((is_array($res['random_options']['pool'] ?? null) ? $res['random_options']['pool'] : []) as $op) {
                        if (!is_array($op) || !isset($op['id'])) {
                            continue;
                        }
                        $min = (int) ($op['min'] ?? 0);
                        $max = max($min, (int) ($op['max'] ?? $min));
                        $cleanPool[] = [
                            'id'     => (int) $op['id'],
                            'min'    => $min,
                            'max'    => $max,
                            'weight' => max(1, (int) ($op['weight'] ?? 1)),
                        ];
                    }
                    if (!empty($cleanPool)) {
                        $resItem['random_options'] = [
                            'roll_count' => max(1, (int) ($res['random_options']['roll_count'] ?? 1)),
                            'pool'       => $cleanPool,
                        ];
                    }
                }

                $cleanResults[] = $resItem;
            }

            $failPenaltyJson = null;
            if (is_array($tr['fail_penalty'] ?? null)) {
                $fpNote = trim((string) ($tr['fail_penalty']['note'] ?? ''));
                $downgrade = ($tr['fail_penalty']['downgrade_to'] ?? '') === '' || $tr['fail_penalty']['downgrade_to'] === null
                    ? null
                    : (int) $tr['fail_penalty']['downgrade_to'];
                $keepBase = !empty($tr['fail_penalty']['keep_base_item']);
                if ($fpNote !== '' || $downgrade !== null || !$keepBase) {
                    $failPenaltyJson = (string) json_encode([
                        'keep_base_item' => $keepBase,
                        'downgrade_to'   => $downgrade,
                        'note'           => $fpNote,
                    ], JSON_UNESCAPED_UNICODE);
                }
            }

            $extraRaw = trim((string) ($tr['extra_raw'] ?? ''));
            $extraJson = null;
            if ($extraRaw !== '') {
                $decodedExtra = json_decode($extraRaw, true);
                if (!is_array($decodedExtra)) {
                    return ['error' => "Bậc {$tierNum}: extra_json không đúng định dạng JSON."];
                }
                $extraJson = (string) json_encode($decodedExtra, JSON_UNESCAPED_UNICODE);
            }

            $cleanTiers[] = [
                'tier'              => $tierNum,
                'label'             => mb_substr($label, 0, 60),
                'gold_cost'         => $gold,
                'gem_cost'          => $gem,
                'ruby_cost'         => $ruby,
                'success_rate'      => number_format($rate, 2, '.', ''),
                'materials_json'    => (string) json_encode($cleanMats, JSON_UNESCAPED_UNICODE),
                'results_json'      => (string) json_encode($cleanResults, JSON_UNESCAPED_UNICODE),
                'fail_penalty_json' => $failPenaltyJson,
                'extra_json'        => $extraJson,
            ];
        }

        if (empty($cleanTiers)) {
            return ['error' => 'Công thức phải có ít nhất 1 bậc hợp lệ.'];
        }

        return [
            'recipe' => [
                'code'              => $code,
                'group_code'        => $groupCode,
                'recipe_type'       => $recipeType,
                'name'              => $name,
                'description'       => mb_substr($description, 0, 300),
                'npc_ids_json'      => (string) json_encode($npcIds),
                'map_ids_json'      => (string) json_encode($mapIds),
                'planet_filter'     => $planetFilter,
                'requirements_json' => $reqJson,
                'is_active'         => $isActive,
                'sort_order'        => $sortOrder,
            ],
            'tiers' => $cleanTiers,
        ];
    }

    /** @return array<int, int> */
    private function parsePostedIdList(mixed $raw): array
    {
        if (!is_array($raw)) {
            return [];
        }
        $out = [];
        foreach ($raw as $v) {
            if (is_numeric($v)) {
                $out[] = (int) $v;
            }
        }

        return array_values(array_unique($out));
    }
}
