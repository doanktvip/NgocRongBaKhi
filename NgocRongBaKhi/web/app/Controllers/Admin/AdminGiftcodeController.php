<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Flash;
use App\Core\Logger;
use App\Core\Paginator;
use App\Core\Request;
use App\Core\Session;
use App\Repositories\Admin\AdminGiftcodeRepository;
use App\Repositories\Admin\AdminItemRepository;
use App\Services\Admin\AdminAuditService;
use App\Services\Admin\GameSyncQueue;
use DateTimeImmutable;

class AdminGiftcodeController extends Controller
{
    public function index(): void
    {
        $page       = max(1, (int) Request::query('page', 1));
        $keyword    = trim((string) Request::query('q', ''));
        $visibility = (string) Request::query('visibility', 'all');
        if (!in_array($visibility, ['all', 'public', 'private', 'active'], true)) {
            $visibility = 'all';
        }
        $perPage = max(1, (int) config('pagination.admin_giftcodes_per_page', 15));

        $data      = AdminGiftcodeRepository::paginate($page, $perPage, $keyword, $visibility);
        $paginator = new Paginator($data['total'], $page, $perPage);

        $batchCodes = Session::get('_batch_giftcodes', []);
        if (!empty($batchCodes)) {
            Session::remove('_batch_giftcodes');
        }

        $itemMetaMap = $this->loadItemMetaMap($data['items']);

        $this->view('admin/giftcodes/index', [
            'title'           => 'Quản lý Giftcode',
            'styles'          => ['css/pages/admin-giftcodes.css'],
            'scripts'         => ['js/pages/admin-giftcodes.js'],
            'giftcodes'       => $data['items'],
            'keyword'         => $keyword,
            'visibility'      => $visibility,
            'batchCodes'      => is_array($batchCodes) ? $batchCodes : [],
            'paginator'       => $paginator,
            'optionTemplates' => AdminItemRepository::getAllOptionTemplates(),
            'itemMetaMap'     => $itemMetaMap,
        ], 'layouts/admin');
    }

    public function store(): void
    {
        $code      = strtolower(trim((string) Request::post('code', '')));
        $countLeft = (int) Request::post('count_left', -1);
        $expiredIn = trim((string) Request::post('expired', ''));
        $detail    = trim((string) Request::post('detail', ''));
        $isPublic  = (int) Request::post('is_public', 0) === 1 ? 1 : 0;

        if (!preg_match('/^[a-z0-9]{3,50}$/', $code)) {
            Flash::error('Mã Giftcode phải dài 3–50 ký tự, chỉ gồm chữ thường (a-z) và số (0-9), không dấu, không ký tự đặc biệt.');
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
        $sync = GameSyncQueue::syncOrQueue('giftcodes', (string) (auth()['username'] ?? ''));
        Flash::success('Đã tạo Giftcode mới. (' . $sync['message'] . ')');
        $this->redirect('/admin/giftcodes');
    }

    public function storeBatch(): void
    {
        $prefix     = strtolower(trim((string) Request::post('prefix', '')));
        $quantity   = (int) Request::post('quantity', 0);
        $randomLen  = (int) Request::post('random_length', 8);
        $expiredIn  = trim((string) Request::post('expired', ''));
        $detail     = trim((string) Request::post('detail', ''));

        if ($prefix !== '' && !preg_match('/^[a-z0-9]{1,20}$/', $prefix)) {
            Flash::error('Tiền tố tối đa 20 ký tự, chỉ gồm chữ thường (a-z) và số (0-9), không dấu, không ký tự đặc biệt.');
            $this->redirect('/admin/giftcodes');
            return;
        }
        if ($quantity < 1 || $quantity > 200) {
            Flash::error('Số lượng mã tạo mỗi đợt phải từ 1 đến 200.');
            $this->redirect('/admin/giftcodes');
            return;
        }
        $randomLen = max(6, min(16, $randomLen));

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

        $codes = $this->generateUniqueCodes($prefix, $quantity, $randomLen);
        if (count($codes) < $quantity) {
            Flash::error('Không thể sinh đủ số mã không trùng. Vui lòng thử lại hoặc tăng độ dài mã.');
            $this->redirect('/admin/giftcodes');
            return;
        }

        $created = AdminGiftcodeRepository::createBatch($codes, $detail, $expiredAt);
        Logger::warning('Admin tạo lô giftcode riêng 1 lần', [
            'prefix'   => $prefix,
            'quantity' => $created,
            'expired'  => $expiredAt,
            'admin'    => auth()['username'] ?? '',
        ]);

        Session::set('_batch_giftcodes', $codes);
        $sync = GameSyncQueue::syncOrQueue('giftcodes', (string) (auth()['username'] ?? ''));
        Flash::success('Đã tạo ' . $created . ' giftcode riêng dùng 1 lần. (' . $sync['message'] . ')');
        $this->redirect('/admin/giftcodes?visibility=private');
    }

    /**
     * @return string[]
     */
    private function generateUniqueCodes(string $prefix, int $quantity, int $randomLen): array
    {
        $alphabet = 'abcdefghjkmnpqrstuvwxyz23456789';
        $maxIdx   = strlen($alphabet) - 1;
        $result   = [];
        $attempts = 0;

        while (count($result) < $quantity && $attempts < 10) {
            $attempts++;
            $need = ($quantity - count($result)) + 10;
            $candidates = [];
            for ($i = 0; $i < $need; $i++) {
                $rand = '';
                for ($j = 0; $j < $randomLen; $j++) {
                    $rand .= $alphabet[random_int(0, $maxIdx)];
                }
                $code = $prefix . $rand;
                $key  = strtolower($code);
                if (!isset($result[$key])) {
                    $candidates[$key] = $code;
                }
            }

            if (empty($candidates)) {
                continue;
            }

            $existingRows = AdminGiftcodeRepository::getExistingCodes(array_values($candidates));
            $existingMap  = array_flip(array_map('strtolower', $existingRows));

            foreach ($candidates as $key => $code) {
                if (!isset($existingMap[$key])) {
                    $result[$key] = $code;
                    if (count($result) >= $quantity) {
                        break;
                    }
                }
            }
        }

        return array_values($result);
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
        $sync = GameSyncQueue::syncOrQueue('giftcodes', (string) (auth()['username'] ?? ''));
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
            AdminAuditService::record('giftcode.delete', 'giftcode', $giftId);
            $sync = GameSyncQueue::syncOrQueue('giftcodes', (string) (auth()['username'] ?? ''));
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
            $sync = GameSyncQueue::syncOrQueue('giftcodes', (string) (auth()['username'] ?? ''));
            Flash::success('Đã cập nhật trạng thái hiển thị của Giftcode. (' . $sync['message'] . ')');
        }

        $this->redirect('/admin/giftcodes');
    }

    /**
     * @param array<int, array<string, mixed>> $giftcodes
     * @return array<int, array<string, mixed>>
     */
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

        return \App\Repositories\Admin\AdminItemRepository::getItemSummariesByIds($ids);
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
