<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Flash;
use App\Core\Logger;
use App\Core\Request;
use App\Repositories\Admin\AdminTaskRepository;
use App\Services\Admin\AdminAuditService;
use App\Services\Admin\GameSyncQueue;

class AdminTaskController extends Controller
{
    public function index(): void
    {
        $keyword = trim((string) Request::query('q', ''));
        $statusRaw = (string) Request::query('status', 'all');
        $status = in_array($statusRaw, ['active', 'inactive'], true) ? $statusRaw : 'all';
        $tasks = AdminTaskRepository::listMainWithSubs($keyword, $status);

        $this->view('admin/tasks/index', [
            'title'          => 'Quản lý Nhiệm vụ',
            'styles'         => ['css/pages/admin-tasks.css'],
            'scripts'        => ['js/pages/admin-tasks.js'],
            'tasks'          => $tasks,
            'nextId'         => AdminTaskRepository::nextMainId(),
            'rewardTypes'    => AdminTaskRepository::REWARD_TYPES,
            'objectiveTypes' => AdminTaskRepository::OBJECTIVE_TYPES,
            'planetTerms'    => AdminTaskRepository::getPlanetTermsGrouped(),
            'keyword'        => $keyword,
            'status'         => $status,
        ], 'layouts/admin');
    }

    public function storeMain(): void
    {
        $idRaw    = trim((string) Request::post('id', ''));
        $id       = ctype_digit($idRaw) ? (int) $idRaw : -1;
        $code     = strtoupper(trim((string) Request::post('code', '')));
        $name     = trim((string) Request::post('name', ''));
        $detail   = str_replace(["\r\n", "\r"], "\n", trim((string) Request::post('detail', '')));
        $isActive = (string) Request::post('is_active', '1') === '0' ? 0 : 1;
        $rewards  = $this->readRewardsFromPost();

        if ($id < 0) {
            Flash::error('ID nhiệm vụ phải là số nguyên >= 0.');
            $this->redirect('/admin/tasks');
            return;
        }
        if ($code === '' || strlen($code) > 64 || !preg_match('/^[A-Z0-9_]+$/', $code)) {
            Flash::error('Mã code phải dài 1–64 ký tự và chỉ gồm chữ in hoa, số, dấu gạch dưới (_).');
            $this->redirect('/admin/tasks');
            return;
        }
        if ($name === '' || mb_strlen($name) > 255) {
            Flash::error('Tên nhiệm vụ phải dài từ 1 đến 255 ký tự.');
            $this->redirect('/admin/tasks');
            return;
        }
        if (AdminTaskRepository::mainExists($id)) {
            Flash::error("Nhiệm vụ ID #{$id} đã tồn tại.");
            $this->redirect('/admin/tasks');
            return;
        }
        if (AdminTaskRepository::codeExists($code)) {
            Flash::error("Mã nhiệm vụ {$code} đã tồn tại.");
            $this->redirect('/admin/tasks');
            return;
        }

        AdminTaskRepository::createMain($id, $code, $name, $detail, $isActive, $rewards);
        Logger::info('Admin tạo nhiệm vụ chính mới', ['id' => $id, 'code' => $code, 'name' => $name, 'admin' => auth()['username'] ?? '']);
        $sync = GameSyncQueue::syncOrQueue('tasks', (string) (auth()['username'] ?? ''));
        Flash::success("Đã tạo nhiệm vụ #{$id} ({$code}). (" . $sync['message'] . ')');
        $this->redirect('/admin/tasks#task-' . $id);
    }

    public function updateMain(string $id): void
    {
        $mainId   = ctype_digit($id) ? (int) $id : -1;
        $code     = strtoupper(trim((string) Request::post('code', '')));
        $name     = trim((string) Request::post('name', ''));
        $detail   = str_replace(["\r\n", "\r"], "\n", trim((string) Request::post('detail', '')));
        $isActive = (string) Request::post('is_active', '1') === '0' ? 0 : 1;
        $rewards  = $this->readRewardsFromPost();

        if ($mainId < 0 || !AdminTaskRepository::mainExists($mainId)) {
            Flash::error('Không tìm thấy nhiệm vụ cần sửa.');
            $this->redirect('/admin/tasks');
            return;
        }
        if ($code === '' || strlen($code) > 64 || !preg_match('/^[A-Z0-9_]+$/', $code)) {
            Flash::error('Mã code phải dài 1–64 ký tự và chỉ gồm chữ in hoa, số, dấu gạch dưới (_).');
            $this->redirect('/admin/tasks#task-' . $mainId);
            return;
        }
        if ($name === '' || mb_strlen($name) > 255) {
            Flash::error('Tên nhiệm vụ phải dài từ 1 đến 255 ký tự.');
            $this->redirect('/admin/tasks#task-' . $mainId);
            return;
        }
        if (AdminTaskRepository::codeExists($code, $mainId)) {
            Flash::error("Mã nhiệm vụ {$code} đã được dùng bởi nhiệm vụ khác.");
            $this->redirect('/admin/tasks#task-' . $mainId);
            return;
        }

        AdminTaskRepository::updateMain($mainId, $code, $name, $detail, $isActive, $rewards);
        Logger::info('Admin cập nhật nhiệm vụ chính', ['id' => $mainId, 'code' => $code, 'is_active' => $isActive, 'admin' => auth()['username'] ?? '']);
        $sync = GameSyncQueue::syncOrQueue('tasks', (string) (auth()['username'] ?? ''));
        Flash::success("Đã cập nhật nhiệm vụ #{$mainId} ({$code}). (" . $sync['message'] . ')');
        $this->redirect('/admin/tasks#task-' . $mainId);
    }

    public function deleteMain(string $id): void
    {
        $mainId = ctype_digit($id) ? (int) $id : -1;
        if ($mainId < 0 || !AdminTaskRepository::deleteMain($mainId)) {
            Flash::error('Không tìm thấy nhiệm vụ để xóa.');
        } else {
            Logger::warning('Admin xóa nhiệm vụ chính', ['id' => $mainId, 'admin' => auth()['username'] ?? '']);
            AdminAuditService::record('task.delete', 'task_main', $mainId);
            $sync = GameSyncQueue::syncOrQueue('tasks', (string) (auth()['username'] ?? ''));
            Flash::success("Đã xóa nhiệm vụ #{$mainId} cùng toàn bộ bước con và phần thưởng. (" . $sync['message'] . ')');
        }
        $this->redirect('/admin/tasks');
    }

    public function storeSub(string $id): void
    {
        $mainId        = ctype_digit($id) ? (int) $id : -1;
        $name          = trim((string) Request::post('name', ''));
        $notify        = mb_substr(trim((string) Request::post('notify', '')), 0, 500);
        $objectiveType = strtoupper(trim((string) Request::post('objective_type', '')));
        $maxCount      = max(1, (int) Request::post('max_count', 1));
        $stepRaw       = trim((string) Request::post('step', ''));
        $byPlanetRaw   = trim((string) Request::post('by_planet', ''));

        if ($mainId < 0 || !AdminTaskRepository::mainExists($mainId)) {
            Flash::error('Không tìm thấy nhiệm vụ lớn.');
            $this->redirect('/admin/tasks');
            return;
        }
        if ($name === '' || mb_strlen($name) > 255) {
            Flash::error('Tên bước nhiệm vụ phải dài từ 1 đến 255 ký tự.');
            $this->redirect('/admin/tasks#task-' . $mainId);
            return;
        }
        if ($objectiveType === '' || strlen($objectiveType) > 32 || !preg_match('/^[A-Z0-9_]+$/', $objectiveType)) {
            Flash::error('Loại mục tiêu (objective_type) không hợp lệ.');
            $this->redirect('/admin/tasks#task-' . $mainId);
            return;
        }

        $byPlanet = $this->normalizeByPlanetJson($byPlanetRaw, $error);
        if ($error !== null) {
            Flash::error($error);
            $this->redirect('/admin/tasks#task-' . $mainId);
            return;
        }

        $step = ($stepRaw !== '' && ctype_digit($stepRaw))
            ? (int) $stepRaw
            : AdminTaskRepository::nextSubStep($mainId);

        if (AdminTaskRepository::subStepExists($mainId, $step)) {
            Flash::error("Bước #{$step} đã tồn tại trong nhiệm vụ #{$mainId}.");
            $this->redirect('/admin/tasks#task-' . $mainId);
            return;
        }

        AdminTaskRepository::createSub($mainId, $step, $name, $notify, $objectiveType, $maxCount, $byPlanet);
        Logger::info('Admin thêm bước nhiệm vụ', ['main_id' => $mainId, 'step' => $step, 'objective_type' => $objectiveType, 'admin' => auth()['username'] ?? '']);
        $sync = GameSyncQueue::syncOrQueue('tasks', (string) (auth()['username'] ?? ''));
        Flash::success("Đã thêm bước mới cho nhiệm vụ #{$mainId}. (" . $sync['message'] . ')');
        $this->redirect('/admin/tasks#task-' . $mainId);
    }

    public function updateSub(string $id): void
    {
        $subId    = ctype_digit($id) ? (int) $id : 0;
        $existing = $subId > 0 ? AdminTaskRepository::findSubById($subId) : null;
        if (!$existing) {
            Flash::error('Không tìm thấy bước nhiệm vụ.');
            $this->redirect('/admin/tasks');
            return;
        }

        $mainId        = (int) $existing['task_main_id'];
        $step          = max(0, (int) Request::post('step', (int) $existing['step']));
        $name          = trim((string) Request::post('name', ''));
        $notify        = mb_substr(trim((string) Request::post('notify', '')), 0, 500);
        $objectiveType = strtoupper(trim((string) Request::post('objective_type', (string) $existing['objective_type'])));
        $maxCount      = max(1, (int) Request::post('max_count', (int) $existing['max_count']));
        $byPlanetRaw   = trim((string) Request::post('by_planet', ''));

        if ($name === '' || mb_strlen($name) > 255) {
            Flash::error('Tên bước nhiệm vụ không hợp lệ.');
            $this->redirect('/admin/tasks#task-' . $mainId);
            return;
        }
        if ($objectiveType === '' || strlen($objectiveType) > 32 || !preg_match('/^[A-Z0-9_]+$/', $objectiveType)) {
            Flash::error('Loại mục tiêu (objective_type) không hợp lệ.');
            $this->redirect('/admin/tasks#task-' . $mainId);
            return;
        }
        if (AdminTaskRepository::subStepExists($mainId, $step, $subId)) {
            Flash::error("Bước #{$step} đã tồn tại trong nhiệm vụ #{$mainId}.");
            $this->redirect('/admin/tasks#task-' . $mainId);
            return;
        }

        $byPlanet = $this->normalizeByPlanetJson($byPlanetRaw, $error);
        if ($error !== null) {
            Flash::error($error);
            $this->redirect('/admin/tasks#task-' . $mainId);
            return;
        }

        AdminTaskRepository::updateSub($subId, $step, $name, $notify, $objectiveType, $maxCount, $byPlanet);
        Logger::info('Admin cập nhật bước nhiệm vụ', ['sub_id' => $subId, 'main_id' => $mainId, 'objective_type' => $objectiveType, 'admin' => auth()['username'] ?? '']);
        $sync = GameSyncQueue::syncOrQueue('tasks', (string) (auth()['username'] ?? ''));
        Flash::success("Đã cập nhật bước #{$subId}. (" . $sync['message'] . ')');
        $this->redirect('/admin/tasks#task-' . $mainId);
    }

    public function deleteSub(string $id): void
    {
        $subId    = ctype_digit($id) ? (int) $id : 0;
        $existing = $subId > 0 ? AdminTaskRepository::findSubById($subId) : null;
        if (!$existing) {
            Flash::error('Không tìm thấy bước nhiệm vụ.');
            $this->redirect('/admin/tasks');
            return;
        }

        $mainId = (int) $existing['task_main_id'];
        AdminTaskRepository::deleteSub($subId);
        Logger::warning('Admin xóa bước nhiệm vụ', ['sub_id' => $subId, 'main_id' => $mainId, 'admin' => auth()['username'] ?? '']);
        AdminAuditService::record('task.delete', 'task_sub', $subId, ['task_main_id' => $mainId]);
        $sync = GameSyncQueue::syncOrQueue('tasks', (string) (auth()['username'] ?? ''));
        Flash::success("Đã xóa bước #{$subId}. (" . $sync['message'] . ')');
        $this->redirect('/admin/tasks#task-' . $mainId);
    }

    public function moveSub(string $id): void
    {
        $subId    = ctype_digit($id) ? (int) $id : 0;
        $existing = $subId > 0 ? AdminTaskRepository::findSubById($subId) : null;
        if (!$existing) {
            Flash::error('Không tìm thấy bước nhiệm vụ.');
            $this->redirect('/admin/tasks');
            return;
        }

        $dir    = (string) Request::post('dir', 'up');
        $mainId = (int) $existing['task_main_id'];
        if (AdminTaskRepository::moveSub($subId, $dir === 'down' ? 'down' : 'up')) {
            $sync = GameSyncQueue::syncOrQueue('tasks', (string) (auth()['username'] ?? ''));
            Flash::success('Đã đổi thứ tự bước. (' . $sync['message'] . ')');
        }
        $this->redirect('/admin/tasks#task-' . $mainId);
    }

    /**
     * @return array<string, int>
     */
    private function readRewardsFromPost(): array
    {
        $rewards = [];
        foreach (AdminTaskRepository::REWARD_TYPES as $type) {
            $raw = trim((string) Request::post('reward_' . $type, '0'));
            $rewards[$type] = ctype_digit($raw) ? (int) $raw : max(0, (int) $raw);
        }
        return $rewards;
    }

    private function normalizeByPlanetJson(string $raw, ?string &$error): ?string
    {
        $error = null;
        if ($raw === '') {
            return null;
        }
        $decoded = json_decode($raw, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            $error = 'JSON by_planet không hợp lệ: ' . json_last_error_msg();
            return null;
        }
        $encoded = json_encode($decoded, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($encoded === false) {
            $error = 'Không thể mã hóa JSON by_planet.';
            return null;
        }
        return $encoded;
    }
}
