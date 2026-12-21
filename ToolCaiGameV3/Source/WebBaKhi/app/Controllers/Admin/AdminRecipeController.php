<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Flash;
use App\Core\Logger;
use App\Core\Request;
use App\Repositories\Admin\AdminRecipeRepository;
use App\Services\GameServerBridge;

class AdminRecipeController extends Controller
{
    public function index(): void
    {
        $recipes = AdminRecipeRepository::all();
        $resultItemIds = [];
        foreach ($recipes as $r) {
            if (isset($r['result_item_id']) && $r['result_item_id'] !== null) {
                $resultItemIds[] = (int) $r['result_item_id'];
            }
        }

        $this->view('admin/recipes/index', [
            'title'      => 'Quản lý Công thức',
            'scripts'    => ['js/pages/admin-recipes.js'],
            'recipes'    => $recipes,
            'npcOptions' => AdminRecipeRepository::getNpcOptions(),
            'mapOptions' => AdminRecipeRepository::getMapOptions(),
            'itemNames'  => AdminRecipeRepository::getItemNamesByIds($resultItemIds),
        ], 'layouts/admin');
    }

    public function store(): void
    {
        $parsed = $this->readPayload();
        if (isset($parsed['error'])) {
            Flash::error($parsed['error']);
            $this->redirect('/admin/recipes');
            return;
        }

        if (AdminRecipeRepository::findByCode($parsed['data']['code']) !== null) {
            Flash::error('Mã công thức "' . $parsed['data']['code'] . '" đã tồn tại.');
            $this->redirect('/admin/recipes');
            return;
        }

        $id = AdminRecipeRepository::create($parsed['data']);
        $sync = GameServerBridge::broadcastAllActiveServers('/api/admin/reload/recipes');
        Logger::info('Admin tạo công thức mới', ['id' => $id, 'code' => $parsed['data']['code'], 'admin' => auth()['username'] ?? '']);
        Flash::success('Đã thêm công thức "' . $parsed['data']['name'] . '". (' . $sync['message'] . ')');
        $this->redirect('/admin/recipes');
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
            $this->redirect('/admin/recipes');
            return;
        }

        $existing = AdminRecipeRepository::findByCode($parsed['data']['code']);
        if ($existing !== null && (int) $existing['id'] !== $recipeId) {
            Flash::error('Mã công thức "' . $parsed['data']['code'] . '" đã được dùng bởi bản ghi khác.');
            $this->redirect('/admin/recipes');
            return;
        }

        AdminRecipeRepository::update($recipeId, $parsed['data']);
        $sync = GameServerBridge::broadcastAllActiveServers('/api/admin/reload/recipes');
        Logger::info('Admin cập nhật công thức', ['id' => $recipeId, 'code' => $parsed['data']['code'], 'admin' => auth()['username'] ?? '']);
        Flash::success('Đã cập nhật công thức "' . $parsed['data']['name'] . '". (' . $sync['message'] . ')');
        $this->redirect('/admin/recipes');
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

        $sync = GameServerBridge::broadcastAllActiveServers('/api/admin/reload/recipes');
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

        $sync = GameServerBridge::broadcastAllActiveServers('/api/admin/reload/recipes');
        Logger::warning('Admin xóa công thức', ['id' => $recipeId, 'admin' => auth()['username'] ?? '']);
        Flash::success("Đã xóa công thức #{$recipeId}. (" . $sync['message'] . ')');
        $this->redirect('/admin/recipes');
    }

    /**
     * @return array{data?: array<string, mixed>, error?: string}
     */
    private function readPayload(): array
    {
        $code        = strtolower(trim((string) Request::post('code', '')));
        $name        = trim((string) Request::post('name', ''));
        $goldCost    = max(0, (int) Request::post('gold_cost', 0));
        $gemCost     = max(0, (int) Request::post('gem_cost', 0));
        $rubyCost    = max(0, (int) Request::post('ruby_cost', 0));
        $successRate = max(0, min(100, (int) Request::post('success_rate', 100)));
        $matRaw      = trim((string) Request::post('materials_json', '[]'));
        $extraRaw    = trim((string) Request::post('extra_json', ''));
        $resRaw      = trim((string) Request::post('result_item_id', ''));
        $npcRaw      = trim((string) Request::post('npc_id', ''));
        $mapRaw      = trim((string) Request::post('map_id', ''));
        $isActive    = (int) Request::post('is_active', 1) === 1 ? 1 : 0;

        if (preg_match('/^[a-z0-9_]{2,64}$/', $code) !== 1) {
            return ['error' => 'Mã code phải dài 2–64 ký tự, chỉ gồm chữ thường (a-z), số (0-9) và dấu gạch dưới (_).'];
        }
        if ($name === '' || mb_strlen($name, 'UTF-8') > 120) {
            return ['error' => 'Tên công thức phải dài từ 1 đến 120 ký tự.'];
        }

        $mats = json_decode($matRaw, true);
        if (!is_array($mats)) {
            return ['error' => 'materials_json không đúng định dạng mảng JSON.'];
        }
        $cleanMats = [];
        foreach ($mats as $m) {
            if (!is_array($m) || !isset($m['item_id'])) {
                continue;
            }
            $cleanMats[] = [
                'item_id'  => (int) $m['item_id'],
                'qty'      => max(0, (int) ($m['qty'] ?? 0)),
                'fail_qty' => max(0, (int) ($m['fail_qty'] ?? 0)),
                'note'     => trim((string) ($m['note'] ?? '')),
            ];
        }

        $extraJson = null;
        if ($extraRaw !== '') {
            $extra = json_decode($extraRaw, true);
            if (!is_array($extra)) {
                return ['error' => 'extra_json không đúng định dạng JSON.'];
            }
            $extraJson = (string) json_encode($extra, JSON_UNESCAPED_UNICODE);
        }

        return [
            'data' => [
                'code'           => $code,
                'name'           => $name,
                'gold_cost'      => $goldCost,
                'gem_cost'       => $gemCost,
                'ruby_cost'      => $rubyCost,
                'success_rate'   => $successRate,
                'materials_json' => (string) json_encode($cleanMats, JSON_UNESCAPED_UNICODE),
                'result_item_id' => $resRaw === '' ? null : (int) $resRaw,
                'npc_id'         => $npcRaw === '' ? null : (int) $npcRaw,
                'map_id'         => $mapRaw === '' ? null : (int) $mapRaw,
                'extra_json'     => $extraJson,
                'is_active'      => $isActive,
            ],
        ];
    }
}
