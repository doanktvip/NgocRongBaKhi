<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Flash;
use App\Core\Logger;
use App\Core\Request;
use App\Repositories\Admin\AdminDailyTaskRepository;
use App\Services\Admin\AdminAuditService;
use App\Services\Admin\DailyTaskInputParser;
use App\Services\Admin\GameSyncQueue;

class AdminDailyTaskController extends Controller
{
    public function index(): void
    {
        $tabRaw = strtolower(trim((string) Request::query('tab', 'side')));
        $activeTab = in_array($tabRaw, ['side', 'clan', 'rewards'], true) ? $tabRaw : 'side';

        $filterKindRaw = strtoupper(trim((string) Request::query('reward_kind', 'all')));
        $filterKind = array_key_exists($filterKindRaw, AdminDailyTaskRepository::TASK_KINDS) ? $filterKindRaw : 'all';

        $filterDiffRaw = trim((string) Request::query('reward_diff', 'all'));
        $filterDiff = ctype_digit($filterDiffRaw) && array_key_exists((int) $filterDiffRaw, AdminDailyTaskRepository::DIFFICULTY_LEVELS)
            ? (int) $filterDiffRaw
            : 0;

        $sideTasks = AdminDailyTaskRepository::listTemplates('side');
        $clanTasks = AdminDailyTaskRepository::listTemplates('clan');
        $rewards = AdminDailyTaskRepository::listRewards(
            $filterKind === 'all' ? null : $filterKind,
            $filterDiff === 0 ? null : $filterDiff
        );

        $groupedRewards = [
            'SIDE' => [],
            'CLAN' => [],
        ];
        foreach ($rewards as $rw) {
            $k = (string) $rw['task_kind'];
            $lv = (int) $rw['difficulty_level'];
            $groupedRewards[$k][$lv][] = $rw;
        }

        $this->view('admin/daily_tasks/index', [
            'title'            => 'Quản lý Nhiệm vụ Hằng ngày và Bang hội',
            'activeTab'        => $activeTab,
            'sideTasks'        => $sideTasks,
            'clanTasks'        => $clanTasks,
            'rewards'          => $rewards,
            'groupedRewards'   => $groupedRewards,
            'filterKind'       => $filterKind,
            'filterDiff'       => $filterDiff,
            'objectiveTypes'   => AdminDailyTaskRepository::OBJECTIVE_TYPES,
            'taskKinds'        => AdminDailyTaskRepository::TASK_KINDS,
            'difficultyLevels' => AdminDailyTaskRepository::DIFFICULTY_LEVELS,
            'rewardTypes'      => AdminDailyTaskRepository::REWARD_TYPES,
            'scripts'          => ['js/pages/admin-daily-tasks.js'],
        ], 'layouts/admin');
    }

    public function storeTemplate(string $kind): void
    {
        $normKind = $this->normalizeKind($kind);
        if ($normKind === null) {
            Flash::error('Loại nhiệm vụ không hợp lệ.');
            $this->redirect('/admin/daily-tasks');
            return;
        }

        $post = Request::post();
        $parsed = DailyTaskInputParser::parseTemplate(is_array($post) ? $post : []);
        if (isset($parsed['error'])) {
            Flash::error($parsed['error']);
            $this->redirect("/admin/daily-tasks?tab={$normKind}");
            return;
        }

        $newId = AdminDailyTaskRepository::createTemplate($normKind, $parsed['data']);
        Logger::info('Admin tạo nhiệm vụ hằng ngày/bang', ['kind' => $normKind, 'id' => $newId, 'admin' => auth()['username'] ?? '']);
        AdminAuditService::record("daily_task_{$normKind}.create", "{$normKind}_task_template", $newId, ['after' => $parsed['data']]);
        $sync = GameSyncQueue::syncOrQueue('tasks', (string) (auth()['username'] ?? ''));
        Flash::success("Đã thêm nhiệm vụ #{$newId}. (" . $sync['message'] . ')');
        $this->redirect("/admin/daily-tasks?tab={$normKind}");
    }

    public function updateTemplate(string $kind, string $id): void
    {
        $normKind = $this->normalizeKind($kind);
        $tid = ctype_digit($id) ? (int) $id : -1;
        if ($normKind === null || $tid < 0) {
            Flash::error('Tham số nhiệm vụ không hợp lệ.');
            $this->redirect('/admin/daily-tasks');
            return;
        }

        $before = AdminDailyTaskRepository::findTemplateById($normKind, $tid);
        if ($before === null) {
            Flash::error("Không tìm thấy nhiệm vụ #{$tid}.");
            $this->redirect("/admin/daily-tasks?tab={$normKind}");
            return;
        }

        $post = Request::post();
        $parsed = DailyTaskInputParser::parseTemplate(is_array($post) ? $post : []);
        if (isset($parsed['error'])) {
            Flash::error($parsed['error']);
            $this->redirect("/admin/daily-tasks?tab={$normKind}");
            return;
        }

        AdminDailyTaskRepository::updateTemplate($normKind, $tid, $parsed['data']);
        Logger::info('Admin cập nhật nhiệm vụ hằng ngày/bang', ['kind' => $normKind, 'id' => $tid, 'admin' => auth()['username'] ?? '']);
        AdminAuditService::record("daily_task_{$normKind}.update", "{$normKind}_task_template", $tid, [
            'before' => $before,
            'after'  => $parsed['data'],
        ]);
        $sync = GameSyncQueue::syncOrQueue('tasks', (string) (auth()['username'] ?? ''));
        Flash::success("Đã cập nhật nhiệm vụ #{$tid}. (" . $sync['message'] . ')');
        $this->redirect("/admin/daily-tasks?tab={$normKind}");
    }

    public function toggleTemplate(string $kind, string $id): void
    {
        $normKind = $this->normalizeKind($kind);
        $tid = ctype_digit($id) ? (int) $id : -1;
        if ($normKind === null || $tid < 0) {
            Flash::error('Tham số nhiệm vụ không hợp lệ.');
            $this->redirect('/admin/daily-tasks');
            return;
        }

        $next = AdminDailyTaskRepository::toggleTemplateActive($normKind, $tid);
        if ($next === null) {
            Flash::error("Không tìm thấy nhiệm vụ #{$tid}.");
            $this->redirect("/admin/daily-tasks?tab={$normKind}");
            return;
        }

        AdminAuditService::record("daily_task_{$normKind}.toggle", "{$normKind}_task_template", $tid, ['is_active' => $next]);
        $sync = GameSyncQueue::syncOrQueue('tasks', (string) (auth()['username'] ?? ''));
        Flash::success(($next === 1 ? 'Đã bật' : 'Đã tắt') . " nhiệm vụ #{$tid}. (" . $sync['message'] . ')');
        $this->redirect("/admin/daily-tasks?tab={$normKind}");
    }

    public function deleteTemplate(string $kind, string $id): void
    {
        $normKind = $this->normalizeKind($kind);
        $tid = ctype_digit($id) ? (int) $id : -1;
        if ($normKind === null || $tid < 0) {
            Flash::error('Tham số nhiệm vụ không hợp lệ.');
            $this->redirect('/admin/daily-tasks');
            return;
        }

        $before = AdminDailyTaskRepository::findTemplateById($normKind, $tid);
        if ($before === null || !AdminDailyTaskRepository::deleteTemplate($normKind, $tid)) {
            Flash::error("Không tìm thấy nhiệm vụ #{$tid} để xóa.");
            $this->redirect("/admin/daily-tasks?tab={$normKind}");
            return;
        }

        Logger::info('Admin xóa nhiệm vụ hằng ngày/bang', ['kind' => $normKind, 'id' => $tid, 'admin' => auth()['username'] ?? '']);
        AdminAuditService::record("daily_task_{$normKind}.delete", "{$normKind}_task_template", $tid, ['before' => $before]);
        $sync = GameSyncQueue::syncOrQueue('tasks', (string) (auth()['username'] ?? ''));
        Flash::success("Đã xóa nhiệm vụ #{$tid}. (" . $sync['message'] . ')');
        $this->redirect("/admin/daily-tasks?tab={$normKind}");
    }

    public function storeReward(): void
    {
        $post = Request::post();
        $parsed = DailyTaskInputParser::parseReward(is_array($post) ? $post : []);
        if (isset($parsed['error'])) {
            Flash::error($parsed['error']);
            $this->redirect('/admin/daily-tasks?tab=rewards');
            return;
        }

        $newId = AdminDailyTaskRepository::createReward($parsed['data']);
        Logger::info('Admin thêm phần thưởng nhiệm vụ hằng ngày', ['id' => $newId, 'admin' => auth()['username'] ?? '']);
        AdminAuditService::record('daily_task_reward.create', 'daily_task_reward', $newId, ['after' => $parsed['data']]);
        $sync = GameSyncQueue::syncOrQueue('tasks', (string) (auth()['username'] ?? ''));
        Flash::success("Đã thêm phần thưởng #{$newId}. (" . $sync['message'] . ')');
        $this->redirect('/admin/daily-tasks?tab=rewards');
    }

    public function updateReward(string $id): void
    {
        $rid = ctype_digit($id) ? (int) $id : 0;
        $before = $rid > 0 ? AdminDailyTaskRepository::findRewardById($rid) : null;
        if ($before === null) {
            Flash::error("Không tìm thấy phần thưởng #{$id}.");
            $this->redirect('/admin/daily-tasks?tab=rewards');
            return;
        }

        $post = Request::post();
        $parsed = DailyTaskInputParser::parseReward(is_array($post) ? $post : []);
        if (isset($parsed['error'])) {
            Flash::error($parsed['error']);
            $this->redirect('/admin/daily-tasks?tab=rewards');
            return;
        }

        AdminDailyTaskRepository::updateReward($rid, $parsed['data']);
        Logger::info('Admin cập nhật phần thưởng nhiệm vụ hằng ngày', ['id' => $rid, 'admin' => auth()['username'] ?? '']);
        AdminAuditService::record('daily_task_reward.update', 'daily_task_reward', $rid, [
            'before' => $before,
            'after'  => $parsed['data'],
        ]);
        $sync = GameSyncQueue::syncOrQueue('tasks', (string) (auth()['username'] ?? ''));
        Flash::success("Đã cập nhật phần thưởng #{$rid}. (" . $sync['message'] . ')');
        $this->redirect('/admin/daily-tasks?tab=rewards');
    }

    public function deleteReward(string $id): void
    {
        $rid = ctype_digit($id) ? (int) $id : 0;
        $before = $rid > 0 ? AdminDailyTaskRepository::findRewardById($rid) : null;
        if ($before === null || !AdminDailyTaskRepository::deleteReward($rid)) {
            Flash::error("Không tìm thấy phần thưởng #{$id} để xóa.");
            $this->redirect('/admin/daily-tasks?tab=rewards');
            return;
        }

        Logger::info('Admin xóa phần thưởng nhiệm vụ hằng ngày', ['id' => $rid, 'admin' => auth()['username'] ?? '']);
        AdminAuditService::record('daily_task_reward.delete', 'daily_task_reward', $rid, ['before' => $before]);
        $sync = GameSyncQueue::syncOrQueue('tasks', (string) (auth()['username'] ?? ''));
        Flash::success("Đã xóa phần thưởng #{$rid}. (" . $sync['message'] . ')');
        $this->redirect('/admin/daily-tasks?tab=rewards');
    }

    public function searchItems(): void
    {
        $q = trim((string) Request::query('q', ''));
        $this->json(['items' => AdminDailyTaskRepository::searchItems($q)]);
    }

    private function normalizeKind(string $kind): ?string
    {
        $k = strtolower(trim($kind));
        return in_array($k, ['side', 'clan'], true) ? $k : null;
    }
}
