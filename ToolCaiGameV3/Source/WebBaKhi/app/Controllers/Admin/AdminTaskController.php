<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Flash;
use App\Core\Logger;
use App\Core\Request;
use App\Repositories\Admin\AdminTaskRepository;
use App\Services\GameServerBridge;

class AdminTaskController extends Controller
{
    public function index(): void
    {
        $keyword = trim((string) Request::query('q', ''));
        $sort    = Request::query('sort', 'flow') === 'id' ? 'id' : 'flow';
        $tasks   = AdminTaskRepository::listMainWithSubs($keyword, $sort);

        $this->view('admin/tasks/index', [
            'title'    => 'Quản lý Nhiệm vụ',
            'scripts'  => ['js/pages/admin-tasks.js'],
            'tasks'    => $tasks,
            'allMains' => AdminTaskRepository::getAllMainSummaries(),
            'nextId'   => AdminTaskRepository::nextMainId(),
            'npcNames' => AdminTaskRepository::getNpcMapNames(),
            'mapNames' => AdminTaskRepository::getMapNames(),
            'keyword'  => $keyword,
            'sort'     => $sort,
        ], 'layouts/admin');
    }

    public function storeMain(): void
    {
        $idRaw   = trim((string) Request::post('id', ''));
        $id      = ctype_digit($idRaw) ? (int) $idRaw : -1;
        $name    = trim((string) Request::post('name', ''));
        $detail  = str_replace(["\r\n", "\r"], "\n", trim((string) Request::post('detail', '')));
        $nextRaw = trim((string) Request::post('next_task_id', ''));
        $nextId  = null;
        if ($nextRaw === '-1') {
            $nextId = -1;
        } elseif ($nextRaw !== '' && ctype_digit($nextRaw)) {
            $nextId = (int) $nextRaw;
        }

        if ($id < 0) {
            Flash::error('ID nhiệm vụ phải là số nguyên >= 0.');
            $this->redirect('/admin/tasks');
            return;
        }
        if ($name === '' || mb_strlen($name) > 255) {
            Flash::error('Tên nhiệm vụ phải dài từ 1 đến 255 ký tự.');
            $this->redirect('/admin/tasks');
            return;
        }
        if (mb_strlen($detail) > 500) {
            Flash::error('Mô tả chi tiết tối đa 500 ký tự.');
            $this->redirect('/admin/tasks');
            return;
        }
        if (AdminTaskRepository::mainExists($id)) {
            Flash::error("Nhiệm vụ ID #{$id} đã tồn tại.");
            $this->redirect('/admin/tasks');
            return;
        }
        if ($nextId !== null && $nextId !== -1 && ($nextId === $id || !AdminTaskRepository::mainExists($nextId))) {
            Flash::error('Nhiệm vụ kế tiếp không hợp lệ.');
            $this->redirect('/admin/tasks');
            return;
        }

        AdminTaskRepository::createMain($id, $name, $detail, $nextId);
        Logger::info('Admin tạo nhiệm vụ chính mới', ['id' => $id, 'name' => $name, 'admin' => auth()['username'] ?? '']);
        $sync = GameServerBridge::broadcastAllActiveServers('/api/admin/reload/tasks');
        Flash::success("Đã tạo nhiệm vụ #{$id}. (" . $sync['message'] . ')');
        $this->redirect('/admin/tasks#task-' . $id);
    }

    public function updateMain(string $id): void
    {
        $mainId  = ctype_digit($id) ? (int) $id : -1;
        $name    = trim((string) Request::post('name', ''));
        $detail  = str_replace(["\r\n", "\r"], "\n", trim((string) Request::post('detail', '')));
        $nextRaw = trim((string) Request::post('next_task_id', ''));
        $nextId  = null;
        if ($nextRaw === '-1') {
            $nextId = -1;
        } elseif ($nextRaw !== '' && ctype_digit($nextRaw)) {
            $nextId = (int) $nextRaw;
        }

        if ($mainId < 0 || !AdminTaskRepository::mainExists($mainId)) {
            Flash::error('Không tìm thấy nhiệm vụ cần sửa.');
            $this->redirect('/admin/tasks');
            return;
        }
        if ($name === '' || mb_strlen($name) > 255) {
            Flash::error('Tên nhiệm vụ phải dài từ 1 đến 255 ký tự.');
            $this->redirect('/admin/tasks');
            return;
        }
        if (mb_strlen($detail) > 500) {
            Flash::error('Mô tả chi tiết tối đa 500 ký tự.');
            $this->redirect('/admin/tasks');
            return;
        }
        if ($nextId !== null && $nextId !== -1 && ($nextId === $mainId || !AdminTaskRepository::mainExists($nextId))) {
            Flash::error('Nhiệm vụ kế tiếp không hợp lệ.');
            $this->redirect('/admin/tasks');
            return;
        }

        AdminTaskRepository::updateMain($mainId, $name, $detail, $nextId);
        Logger::info('Admin cập nhật nhiệm vụ chính', ['id' => $mainId, 'next_task_id' => $nextId, 'admin' => auth()['username'] ?? '']);
        $sync = GameServerBridge::broadcastAllActiveServers('/api/admin/reload/tasks');
        Flash::success("Đã cập nhật nhiệm vụ #{$mainId}. (" . $sync['message'] . ')');
        $this->redirect('/admin/tasks#task-' . $mainId);
    }

    public function deleteMain(string $id): void
    {
        $mainId = ctype_digit($id) ? (int) $id : -1;
        if ($mainId < 0 || !AdminTaskRepository::deleteMain($mainId)) {
            Flash::error('Không tìm thấy nhiệm vụ để xóa.');
        } else {
            Logger::warning('Admin xóa nhiệm vụ chính', ['id' => $mainId, 'admin' => auth()['username'] ?? '']);
            $sync = GameServerBridge::broadcastAllActiveServers('/api/admin/reload/tasks');
            Flash::success("Đã xóa nhiệm vụ #{$mainId} và các bước con. (" . $sync['message'] . ')');
        }
        $this->redirect('/admin/tasks');
    }

    public function storeSub(string $id): void
    {
        $mainId   = ctype_digit($id) ? (int) $id : -1;
        $name     = trim((string) Request::post('name', ''));
        $maxCount = (int) Request::post('max_count', -1);
        $notify   = trim((string) Request::post('notify', ''));
        $npcId    = (int) Request::post('npc_id', -1);
        $mapId    = (int) Request::post('map', -1);
        $stepRaw  = trim((string) Request::post('step', ''));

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

        $step = ($stepRaw !== '' && ctype_digit($stepRaw))
            ? (int) $stepRaw
            : AdminTaskRepository::nextSubStep($mainId);

        AdminTaskRepository::createSub($mainId, $step, $name, max(-1, $maxCount), mb_substr($notify, 0, 255), max(-128, $npcId), max(-128, $mapId));
        Logger::info('Admin thêm bước nhiệm vụ', ['main_id' => $mainId, 'step' => $step, 'name' => $name, 'admin' => auth()['username'] ?? '']);
        $sync = GameServerBridge::broadcastAllActiveServers('/api/admin/reload/tasks');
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

        $mainId   = (int) $existing['task_main_id'];
        $step     = max(0, (int) Request::post('step', (int) $existing['step']));
        $name     = trim((string) Request::post('name', ''));
        $maxCount = max(-1, (int) Request::post('max_count', -1));
        $notify   = mb_substr(trim((string) Request::post('notify', '')), 0, 255);
        $npcId    = max(-128, (int) Request::post('npc_id', -1));
        $mapId    = max(-128, (int) Request::post('map', -1));

        if ($name === '' || mb_strlen($name) > 255) {
            Flash::error('Tên bước nhiệm vụ không hợp lệ.');
            $this->redirect('/admin/tasks#task-' . $mainId);
            return;
        }

        AdminTaskRepository::updateSub($subId, $step, $name, $maxCount, $notify, $npcId, $mapId);
        Logger::info('Admin cập nhật bước nhiệm vụ', ['sub_id' => $subId, 'main_id' => $mainId, 'admin' => auth()['username'] ?? '']);
        $sync = GameServerBridge::broadcastAllActiveServers('/api/admin/reload/tasks');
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
        $sync = GameServerBridge::broadcastAllActiveServers('/api/admin/reload/tasks');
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
            $sync = GameServerBridge::broadcastAllActiveServers('/api/admin/reload/tasks');
            Flash::success('Đã đổi thứ tự bước. (' . $sync['message'] . ')');
        }
        $this->redirect('/admin/tasks#task-' . $mainId);
    }
}
