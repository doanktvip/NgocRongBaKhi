<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Flash;
use App\Core\Logger;
use App\Core\Paginator;
use App\Core\Request;
use App\Repositories\Admin\AdminBoxDropRepository;
use App\Services\Admin\AdminAuditService;
use App\Services\Admin\BoxDropInputParser;

class AdminBoxDropController extends Controller
{
    public function index(): void
    {
        $search = trim((string) Request::query('q', ''));
        $statusRaw = trim((string) Request::query('status', 'all'));
        $filterStatus = in_array($statusRaw, ['all', 'configured', 'unconfigured'], true) ? $statusRaw : 'all';
        $page = max(1, (int) Request::query('page', 1));
        $perPage = 30;

        $result = AdminBoxDropRepository::listBoxes($search, $filterStatus, $page, $perPage);
        $paginator = new Paginator($result['total'], $result['page'], $perPage);

        $this->view('admin/box_drops/index', [
            'title'        => 'Quản lý Drop Hộp Quà',
            'boxes'        => $result['items'],
            'total'        => $result['total'],
            'paginator'    => $paginator,
            'search'       => $search,
            'filterStatus' => $filterStatus,
            'genders'      => AdminBoxDropRepository::GENDERS,
        ], 'layouts/admin');
    }

    public function edit(string $boxId): void
    {
        $bid = ctype_digit($boxId) ? (int) $boxId : 0;
        $box = $bid > 0 ? AdminBoxDropRepository::findBoxById($bid) : null;
        if ($box === null) {
            Flash::error("Không tìm thấy hộp quà #{$boxId} (type = 18).");
            $this->redirect('/admin/box-drops');
            return;
        }

        $drops = AdminBoxDropRepository::listDrops($bid);
        $groupedDrops = [];
        $rateSummary = [];

        foreach ($drops as $d) {
            $groupCode = (string) $d['group_code'];
            $groupedDrops[$groupCode][] = $d;

            if ((int) $d['is_active'] !== 1 || $groupCode === 'FREE') {
                continue;
            }
            $gender = (int) $d['gender'];
            $key = $groupCode . '|' . $gender;
            if (!isset($rateSummary[$key])) {
                $rateSummary[$key] = [
                    'group_code' => $groupCode,
                    'gender'     => $gender,
                    'total_pct'  => 0.0,
                    'row_count'  => 0,
                ];
            }
            $rateSummary[$key]['total_pct'] += (float) $d['rate_pct'];
            $rateSummary[$key]['row_count']++;
        }

        foreach ($rateSummary as &$summary) {
            $rounded = round($summary['total_pct'], 3);
            $summary['total_pct'] = $rounded;
            if (abs($rounded - 100.0) < 0.0005) {
                $summary['status'] = 'ok';
            } elseif ($rounded < 100.0) {
                $summary['status'] = 'under';
            } else {
                $summary['status'] = 'over';
            }
        }
        unset($summary);

        $configuredBoxes = array_values(array_filter(
            AdminBoxDropRepository::listConfiguredBoxesSummary(),
            static fn (array $b): bool => $b['id'] !== $bid
        ));

        $optionTemplates = AdminBoxDropRepository::listOptionTemplates();

        $this->view('admin/box_drops/edit', [
            'title'           => 'Drop Hộp Quà: #' . $bid . ' ' . (string) $box['name'],
            'box'             => $box,
            'drops'           => $drops,
            'groupedDrops'    => $groupedDrops,
            'rateSummary'     => array_values($rateSummary),
            'configuredBoxes' => $configuredBoxes,
            'optionTemplates' => $optionTemplates,
            'rewardTypes'     => AdminBoxDropRepository::REWARD_TYPES,
            'genders'         => AdminBoxDropRepository::GENDERS,
            'scripts'         => ['js/pages/admin-box-drops.js'],
        ], 'layouts/admin');
    }

    public function storeDrop(string $boxId): void
    {
        $bid = ctype_digit($boxId) ? (int) $boxId : 0;
        if ($bid <= 0 || AdminBoxDropRepository::findBoxById($bid) === null) {
            Flash::error("Không tìm thấy hộp quà #{$boxId}.");
            $this->redirect('/admin/box-drops');
            return;
        }

        $postData = Request::post();
        $parsed = BoxDropInputParser::parse(is_array($postData) ? $postData : []);
        if (isset($parsed['error'])) {
            Flash::error($parsed['error']);
            $this->redirect("/admin/box-drops/{$bid}/edit");
            return;
        }

        $data = ['box_item_id' => $bid] + $parsed['data'];
        $newId = AdminBoxDropRepository::createDrop($data);
        Logger::info('Admin thêm dòng drop hộp quà', ['box_item_id' => $bid, 'drop_id' => $newId, 'admin' => auth()['username'] ?? '']);
        AdminAuditService::record('box_drop.create', 'item_box_drop', $newId, ['box_item_id' => $bid]);
        Flash::success("Đã thêm dòng drop #{$newId} cho hộp quà #{$bid}.");
        $this->redirect("/admin/box-drops/{$bid}/edit");
    }

    public function updateDrop(string $dropId): void
    {
        $did = ctype_digit($dropId) ? (int) $dropId : 0;
        $existing = $did > 0 ? AdminBoxDropRepository::findDropById($did) : null;
        if ($existing === null) {
            Flash::error("Không tìm thấy dòng drop #{$dropId}.");
            $this->redirect('/admin/box-drops');
            return;
        }

        $bid = (int) $existing['box_item_id'];
        $postData = Request::post();
        $parsed = BoxDropInputParser::parse(is_array($postData) ? $postData : []);
        if (isset($parsed['error'])) {
            Flash::error($parsed['error']);
            $this->redirect("/admin/box-drops/{$bid}/edit");
            return;
        }

        AdminBoxDropRepository::updateDrop($did, $parsed['data']);
        Logger::info('Admin cập nhật dòng drop hộp quà', ['box_item_id' => $bid, 'drop_id' => $did, 'admin' => auth()['username'] ?? '']);
        AdminAuditService::record('box_drop.update', 'item_box_drop', $did, ['box_item_id' => $bid]);
        Flash::success("Đã cập nhật dòng drop #{$did}.");
        $this->redirect("/admin/box-drops/{$bid}/edit");
    }

    public function toggleDrop(string $dropId): void
    {
        $did = ctype_digit($dropId) ? (int) $dropId : 0;
        $existing = $did > 0 ? AdminBoxDropRepository::findDropById($did) : null;
        if ($existing === null) {
            Flash::error("Không tìm thấy dòng drop #{$dropId}.");
            $this->redirect('/admin/box-drops');
            return;
        }

        $bid = (int) $existing['box_item_id'];
        AdminBoxDropRepository::toggleDrop($did);
        $nextLabel = (int) $existing['is_active'] === 1 ? 'tắt' : 'bật';
        Flash::success("Đã {$nextLabel} dòng drop #{$did}.");
        $this->redirect("/admin/box-drops/{$bid}/edit");
    }

    public function deleteDrop(string $dropId): void
    {
        $did = ctype_digit($dropId) ? (int) $dropId : 0;
        $existing = $did > 0 ? AdminBoxDropRepository::findDropById($did) : null;
        if ($existing === null) {
            Flash::error("Không tìm thấy dòng drop #{$dropId}.");
            $this->redirect('/admin/box-drops');
            return;
        }

        $bid = (int) $existing['box_item_id'];
        AdminBoxDropRepository::deleteDrop($did);
        Logger::info('Admin xóa dòng drop hộp quà', ['box_item_id' => $bid, 'drop_id' => $did, 'admin' => auth()['username'] ?? '']);
        AdminAuditService::record('box_drop.delete', 'item_box_drop', $did, ['box_item_id' => $bid]);
        Flash::success("Đã xóa dòng drop #{$did}.");
        $this->redirect("/admin/box-drops/{$bid}/edit");
    }

    public function cloneDrops(string $boxId): void
    {
        $targetBoxId = ctype_digit($boxId) ? (int) $boxId : 0;
        if ($targetBoxId <= 0 || AdminBoxDropRepository::findBoxById($targetBoxId) === null) {
            Flash::error("Không tìm thấy hộp quà đích #{$boxId}.");
            $this->redirect('/admin/box-drops');
            return;
        }

        $sourceRaw = trim((string) Request::post('source_box_id', '0'));
        $sourceBoxId = ctype_digit($sourceRaw) ? (int) $sourceRaw : 0;
        if ($sourceBoxId <= 0 || $sourceBoxId === $targetBoxId || AdminBoxDropRepository::findBoxById($sourceBoxId) === null) {
            Flash::error('Vui lòng chọn hộp quà nguồn hợp lệ khác hộp hiện tại.');
            $this->redirect("/admin/box-drops/{$targetBoxId}/edit");
            return;
        }

        $replaceExisting = (string) Request::post('replace_existing', '0') === '1';
        $copied = AdminBoxDropRepository::cloneDrops($sourceBoxId, $targetBoxId, $replaceExisting);
        if ($copied <= 0) {
            Flash::error("Hộp quà nguồn #{$sourceBoxId} chưa có dòng drop nào để sao chép.");
            $this->redirect("/admin/box-drops/{$targetBoxId}/edit");
            return;
        }

        Logger::info('Admin sao chép drop hộp quà', [
            'source_box_id' => $sourceBoxId,
            'target_box_id' => $targetBoxId,
            'replace'       => $replaceExisting,
            'copied'        => $copied,
            'admin'         => auth()['username'] ?? '',
        ]);
        AdminAuditService::record('box_drop.clone', 'item_box_drop', $targetBoxId, [
            'source_box_id' => $sourceBoxId,
            'replace'       => $replaceExisting,
            'copied'        => $copied,
        ]);
        $modeLabel = $replaceExisting ? 'ghi đè' : 'nối thêm';
        Flash::success("Đã sao chép ({$modeLabel}) {$copied} dòng drop từ hộp #{$sourceBoxId} sang hộp #{$targetBoxId}.");
        $this->redirect("/admin/box-drops/{$targetBoxId}/edit");
    }

    public function searchItems(): void
    {
        $q = trim((string) Request::query('q', ''));
        $items = AdminBoxDropRepository::searchItems($q);
        $this->json(['items' => $items]);
    }

    public function baseOptions(string $tempId): void
    {
        $id = ctype_digit($tempId) ? (int) $tempId : -1;
        $this->json([
            'options' => $id >= 0 ? AdminBoxDropRepository::listItemTemplateOptions($id) : [],
        ]);
    }
}
