<?php

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Flash;
use App\Core\Logger;
use App\Core\Paginator;
use App\Core\Request;
use App\Repositories\Admin\AdminGiftcodeRepository;
use App\Repositories\Admin\AdminItemRepository;
use App\Services\GameServerBridge;
use DateTimeImmutable;
use PDO;

class AdminGiftcodeController extends Controller
{
    public function index(): void
    {
        $page    = max(1, (int) Request::query('page', 1));
        $keyword = trim((string) Request::query('q', ''));
        $perPage = max(1, (int) config('pagination.admin_giftcodes_per_page', 15));

        $data      = AdminGiftcodeRepository::paginate($page, $perPage, $keyword);
        $paginator = new Paginator($data['total'], $page, $perPage);

        $itemMetaMap = $this->loadItemMetaMap($data['items']);

        $this->view('admin/giftcodes/index', [
            'title'           => 'Quản lý Giftcode',
            'giftcodes'       => $data['items'],
            'keyword'         => $keyword,
            'paginator'       => $paginator,
            'optionTemplates' => AdminItemRepository::getAllOptionTemplates(),
            'itemMetaMap'     => $itemMetaMap,
        ], 'layouts/admin');
    }

    public function store(): void
    {
        $code      = strtoupper(trim((string) Request::post('code', '')));
        $countLeft = (int) Request::post('count_left', -1);
        $expiredIn = trim((string) Request::post('expired', ''));
        $detail    = trim((string) Request::post('detail', ''));
        $isPublic  = (int) Request::post('is_public', 0) === 1 ? 1 : 0;

        if (!preg_match('/^[A-Za-z0-9_-]{3,50}$/', $code)) {
            Flash::error('Mã Giftcode phải dài 3–50 ký tự, chỉ gồm chữ, số, _ hoặc -.');
            $this->redirect('/admin/giftcodes');
            return;
        }
        if (AdminGiftcodeRepository::existsByCode($code)) {
            Flash::error('Mã Giftcode này đã tồn tại.');
            $this->redirect('/admin/giftcodes');
            return;
        }
        if ($countLeft < 0) {
            Flash::error('Số lượt sử dụng phải >= 0.');
            $this->redirect('/admin/giftcodes');
            return;
        }

        $expiredAt = $this->parseExpired($expiredIn);
        if ($expiredAt === null) {
            Flash::error('Thời gian hết hạn không hợp lệ.');
            $this->redirect('/admin/giftcodes');
            return;
        }

        if (!$this->isValidJson($detail)) {
            Flash::error('Nội dung phần thưởng (detail) phải là chuỗi JSON hợp lệ.');
            $this->redirect('/admin/giftcodes');
            return;
        }

        $newId = AdminGiftcodeRepository::create($code, $countLeft, $detail, $expiredAt, $isPublic);
        Logger::warning('Admin tạo giftcode mới', [
            'id'         => $newId,
            'code'       => $code,
            'count_left' => $countLeft,
            'expired'    => $expiredAt,
            'admin'      => auth()['username'] ?? '',
        ]);
        $sync = GameServerBridge::broadcastAllActiveServers('/api/admin/reload/giftcodes');
        Flash::success('Đã tạo Giftcode mới. (' . $sync['message'] . ')');
        $this->redirect('/admin/giftcodes');
    }

    public function update(string $id): void
    {
        $giftId    = ctype_digit($id) ? (int) $id : 0;
        $countLeft = (int) Request::post('count_left', -1);
        $expiredIn = trim((string) Request::post('expired', ''));
        $detail    = trim((string) Request::post('detail', ''));
        $isPublic  = (int) Request::post('is_public', 0) === 1 ? 1 : 0;

        if ($giftId <= 0 || $countLeft < 0) {
            Flash::error('Thông tin cập nhật Giftcode không hợp lệ.');
            $this->redirect('/admin/giftcodes');
            return;
        }

        $expiredAt = $this->parseExpired($expiredIn);
        if ($expiredAt === null) {
            Flash::error('Thời gian hết hạn không hợp lệ.');
            $this->redirect('/admin/giftcodes');
            return;
        }

        if (!$this->isValidJson($detail)) {
            Flash::error('Nội dung phần thưởng (detail) phải là chuỗi JSON hợp lệ.');
            $this->redirect('/admin/giftcodes');
            return;
        }

        AdminGiftcodeRepository::update($giftId, $countLeft, $detail, $expiredAt, $isPublic);
        Logger::warning('Admin cập nhật giftcode', [
            'id'         => $giftId,
            'count_left' => $countLeft,
            'expired'    => $expiredAt,
            'admin'      => auth()['username'] ?? '',
        ]);
        $sync = GameServerBridge::broadcastAllActiveServers('/api/admin/reload/giftcodes');
        Flash::success('Đã cập nhật Giftcode. (' . $sync['message'] . ')');
        $this->redirect('/admin/giftcodes');
    }

    public function delete(string $id): void
    {
        $giftId = ctype_digit($id) ? (int) $id : 0;
        if ($giftId <= 0 || !AdminGiftcodeRepository::delete($giftId)) {
            Flash::error('Không tìm thấy Giftcode để xóa.');
        } else {
            Logger::warning('Admin xóa giftcode', [
                'id'    => $giftId,
                'admin' => auth()['username'] ?? '',
            ]);
            $sync = GameServerBridge::broadcastAllActiveServers('/api/admin/reload/giftcodes');
            Flash::success('Đã xóa Giftcode. (' . $sync['message'] . ')');
        }

        $this->redirect('/admin/giftcodes');
    }

    public function togglePublic(string $id): void
    {
        $giftId = ctype_digit($id) ? (int) $id : 0;
        if ($giftId <= 0 || !AdminGiftcodeRepository::togglePublic($giftId)) {
            Flash::error('Không tìm thấy Giftcode.');
        } else {
            Logger::warning('Admin đổi trạng thái công khai giftcode', [
                'id'    => $giftId,
                'admin' => auth()['username'] ?? '',
            ]);
            $sync = GameServerBridge::broadcastAllActiveServers('/api/admin/reload/giftcodes');
            Flash::success('Đã cập nhật trạng thái hiển thị của Giftcode. (' . $sync['message'] . ')');
        }

        $this->redirect('/admin/giftcodes');
    }

    private function loadItemMetaMap(array $giftcodes): array
    {
        $ids = [];
        foreach ($giftcodes as $gc) {
            $decoded = json_decode((string) ($gc['detail'] ?? ''), true);
            if (!is_array($decoded)) {
                continue;
            }
            foreach ($decoded as $entry) {
                $iid = isset($entry['id']) ? (int) $entry['id'] : -1;
                if ($iid >= 0) {
                    $ids[$iid] = $iid;
                }
            }
        }

        if (empty($ids)) {
            return [];
        }

        $idList       = array_values($ids);
        $placeholders = implode(',', array_fill(0, count($idList), '?'));
        $pdo          = Database::getInstance();
        $stmt         = $pdo->prepare("SELECT id, name, icon_id, type FROM item_template WHERE id IN ({$placeholders})");
        foreach ($idList as $idx => $val) {
            $stmt->bindValue($idx + 1, $val, PDO::PARAM_INT);
        }
        $stmt->execute();

        $map = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $iid       = (int) $row['id'];
            $map[$iid] = [
                'id'      => $iid,
                'name'    => (string) $row['name'],
                'icon_id' => (int) $row['icon_id'],
                'type'    => (int) $row['type'],
            ];
        }
        return $map;
    }

    private function parseExpired(string $raw): ?string
    {
        $dt = DateTimeImmutable::createFromFormat('Y-m-d\TH:i', $raw);
        if ($dt === false) {
            $dt = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $raw);
        }
        return $dt !== false ? $dt->format('Y-m-d H:i:s') : null;
    }

    private function isValidJson(string $raw): bool
    {
        if ($raw === '') {
            return false;
        }
        $decoded = json_decode($raw, true);
        return json_last_error() === JSON_ERROR_NONE && is_array($decoded) && !empty($decoded);
    }
}