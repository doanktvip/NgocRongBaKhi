<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Flash;
use App\Core\Logger;
use App\Core\Request;
use App\Repositories\Admin\AdminKolTaskRepository;
use App\Services\Admin\AdminAuditService;
use App\Services\Admin\GameSyncQueue;
use App\Services\Admin\KolTaskInputParser;

class AdminKolTaskController extends Controller
{
    public function index(): void
    {
        $tasks = AdminKolTaskRepository::listAll();
        $badgeTask = AdminKolTaskRepository::getKolBadgeTask();
        $currentMonth = (int) date('n');
        $currentSeason = date('Y-m');

        $itemIds = [
            AdminKolTaskRepository::NORMAL_TICKET_ITEM_ID,
            AdminKolTaskRepository::VIP_TICKET_ITEM_ID,
            AdminKolTaskRepository::KOL_BADGE_ITEM_ID,
        ];
        foreach (AdminKolTaskRepository::MONTHLY_BOXES as $pair) {
            $itemIds[] = $pair['normal'];
            $itemIds[] = $pair['vip'];
        }
        foreach ($tasks as &$t) {
            $t['normal_rewards'] = $this->decodeRewards((string) ($t['normal_rewards_json'] ?? '[]'));
            $t['vip_rewards'] = $this->decodeRewards((string) ($t['vip_rewards_json'] ?? '[]'));
            foreach ([$t['normal_rewards'], $t['vip_rewards']] as $list) {
                foreach ($list as $rw) {
                    if (isset($rw['item_id'])) {
                        $itemIds[] = (int) $rw['item_id'];
                    }
                }
            }
        }
        unset($t);

        $itemsMap = AdminKolTaskRepository::listItemsByIds($itemIds);

        $this->view('admin/kol_tasks/index', [
            'title'          => 'Quản lý Nhiệm vụ KOL Theo Tháng',
            'tasks'          => $tasks,
            'badgeTask'      => $badgeTask,
            'itemsMap'       => $itemsMap,
            'objectiveTypes' => AdminKolTaskRepository::OBJECTIVE_TYPES,
            'rewardTokens'   => AdminKolTaskRepository::REWARD_TOKENS,
            'monthlyBoxes'   => AdminKolTaskRepository::MONTHLY_BOXES,
            'currentMonth'   => $currentMonth,
            'currentSeason'  => $currentSeason,
            'nextSortOrder'  => count($tasks) + 1,
            'scripts'        => ['js/pages/admin-kol-tasks.js'],
        ], 'layouts/admin');
    }

    public function store(): void
    {
        $post = Request::post();
        $parsed = KolTaskInputParser::parse(is_array($post) ? $post : []);
        if (isset($parsed['error'])) {
            Flash::error($parsed['error']);
            $this->redirect('/admin/kol-tasks');
            return;
        }

        $newId = AdminKolTaskRepository::create($parsed['data']);
        Logger::info('Admin tạo mốc nhiệm vụ KOL mới', ['id' => $newId, 'info' => $parsed['data']['info'], 'admin' => auth()['username'] ?? '']);
        AdminAuditService::record('kol_task.create', 'task_kol', $newId, ['info' => $parsed['data']['info']]);
        $sync = GameSyncQueue::syncOrQueue('tasks', (string) (auth()['username'] ?? ''));
        Flash::success("Đã thêm mốc nhiệm vụ KOL #{$newId}. (" . $sync['message'] . ')');
        $this->redirect('/admin/kol-tasks');
    }

    public function update(string $id): void
    {
        $tid = ctype_digit($id) ? (int) $id : 0;
        if ($tid <= 0 || AdminKolTaskRepository::findById($tid) === null) {
            Flash::error("Không tìm thấy mốc nhiệm vụ KOL #{$id}.");
            $this->redirect('/admin/kol-tasks');
            return;
        }

        $post = Request::post();
        $parsed = KolTaskInputParser::parse(is_array($post) ? $post : []);
        if (isset($parsed['error'])) {
            Flash::error($parsed['error']);
            $this->redirect('/admin/kol-tasks');
            return;
        }

        AdminKolTaskRepository::update($tid, $parsed['data']);
        Logger::info('Admin cập nhật mốc nhiệm vụ KOL', ['id' => $tid, 'admin' => auth()['username'] ?? '']);
        AdminAuditService::record('kol_task.update', 'task_kol', $tid, ['info' => $parsed['data']['info']]);
        $sync = GameSyncQueue::syncOrQueue('tasks', (string) (auth()['username'] ?? ''));
        Flash::success("Đã cập nhật mốc nhiệm vụ KOL #{$tid}. (" . $sync['message'] . ')');
        $this->redirect('/admin/kol-tasks');
    }

    public function toggle(string $id): void
    {
        $tid = ctype_digit($id) ? (int) $id : 0;
        $next = $tid > 0 ? AdminKolTaskRepository::toggleActive($tid) : null;
        if ($next === null) {
            Flash::error("Không tìm thấy mốc nhiệm vụ KOL #{$id}.");
            $this->redirect('/admin/kol-tasks');
            return;
        }

        AdminAuditService::record('kol_task.toggle', 'task_kol', $tid, ['is_active' => $next]);
        $sync = GameSyncQueue::syncOrQueue('tasks', (string) (auth()['username'] ?? ''));
        Flash::success(($next === 1 ? 'Đã bật' : 'Đã tắt') . " mốc nhiệm vụ KOL #{$tid}. (" . $sync['message'] . ')');
        $this->redirect('/admin/kol-tasks');
    }

    public function delete(string $id): void
    {
        $tid = ctype_digit($id) ? (int) $id : 0;
        if ($tid <= 0 || !AdminKolTaskRepository::delete($tid)) {
            Flash::error("Không tìm thấy mốc nhiệm vụ KOL #{$id} để xóa.");
            $this->redirect('/admin/kol-tasks');
            return;
        }

        Logger::info('Admin xóa mốc nhiệm vụ KOL', ['id' => $tid, 'admin' => auth()['username'] ?? '']);
        AdminAuditService::record('kol_task.delete', 'task_kol', $tid);
        $sync = GameSyncQueue::syncOrQueue('tasks', (string) (auth()['username'] ?? ''));
        Flash::success("Đã xóa mốc nhiệm vụ KOL #{$tid}. (" . $sync['message'] . ')');
        $this->redirect('/admin/kol-tasks');
    }

    public function updateBadge(): void
    {
        $name = trim((string) Request::post('badge_name', ''));
        $maxRaw = trim((string) Request::post('badge_max_count', ''));
        if ($name === '' || mb_strlen($name, 'UTF-8') > 255) {
            Flash::error('Tên yêu cầu danh hiệu KOL phải từ 1 đến 255 ký tự.');
            $this->redirect('/admin/kol-tasks');
            return;
        }
        if ($maxRaw === '' || !ctype_digit($maxRaw) || (int) $maxRaw < 1) {
            Flash::error('Số mốc yêu cầu danh hiệu KOL phải là số nguyên >= 1.');
            $this->redirect('/admin/kol-tasks');
            return;
        }
        $maxCount = (int) $maxRaw;
        AdminKolTaskRepository::updateKolBadgeTask($name, $maxCount);
        Logger::info('Admin cập nhật nhiệm vụ Danh hiệu KOL', ['name' => $name, 'maxCount' => $maxCount, 'admin' => auth()['username'] ?? '']);
        AdminAuditService::record('kol_badge.update', 'task_badge', AdminKolTaskRepository::KOL_BADGE_TASK_ID, ['name' => $name, 'maxCount' => $maxCount]);
        $sync = GameSyncQueue::syncOrQueue('tasks', (string) (auth()['username'] ?? ''));
        Flash::success("Đã cập nhật Nhiệm vụ Danh hiệu KOL ({$name}, mục tiêu {$maxCount}). (" . $sync['message'] . ')');
        $this->redirect('/admin/kol-tasks');
    }

    public function searchItems(): void
    {
        $q = trim((string) Request::query('q', ''));
        $this->json(['items' => AdminKolTaskRepository::searchItems($q)]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function decodeRewards(string $json): array
    {
        $decoded = json_decode($json, true);
        return is_array($decoded) ? $decoded : [];
    }
}
