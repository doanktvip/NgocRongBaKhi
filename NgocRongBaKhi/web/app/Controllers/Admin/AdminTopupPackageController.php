<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Flash;
use App\Core\Logger;
use App\Core\Request;
use App\Core\Settings;
use App\Repositories\Admin\AdminTopupPackageRepository;
use App\Services\Admin\AdminAuditService;

class AdminTopupPackageController extends Controller
{
    public function index(): void
    {
        $this->view('admin/packages/index', [
            'title'        => 'Quản lý Gói quy đổi Hồng Ngọc',
            'packages'     => AdminTopupPackageRepository::all(),
            'promoPercent' => max(0, (int) Settings::get('topup_promo_percent', 0)),
        ], 'layouts/admin');
    }

    public function store(): void
    {
        $parsed = $this->readAndValidatePayload();
        if (isset($parsed['error'])) {
            Flash::error($parsed['error']);
            $this->redirect('/admin/packages');
            return;
        }

        $id = AdminTopupPackageRepository::create($parsed['data']);
        Logger::info('Admin tạo gói quy đổi Hồng Ngọc mới', [
            'package_id' => $id,
            'name'       => $parsed['data']['name'],
            'admin'      => auth()['username'] ?? '',
        ]);
        Flash::success('Đã thêm gói quy đổi "' . $parsed['data']['name'] . '".');
        $this->redirect('/admin/packages');
    }

    public function update(string $id): void
    {
        $pkgId = ctype_digit($id) ? (int) $id : 0;
        if ($pkgId <= 0 || AdminTopupPackageRepository::findById($pkgId) === null) {
            Flash::error('Không tìm thấy gói quy đổi.');
            $this->redirect('/admin/packages');
            return;
        }

        $parsed = $this->readAndValidatePayload();
        if (isset($parsed['error'])) {
            Flash::error($parsed['error']);
            $this->redirect('/admin/packages');
            return;
        }

        AdminTopupPackageRepository::update($pkgId, $parsed['data']);
        Logger::info('Admin cập nhật gói quy đổi Hồng Ngọc', [
            'package_id' => $pkgId,
            'name'       => $parsed['data']['name'],
            'admin'      => auth()['username'] ?? '',
        ]);
        Flash::success('Đã cập nhật gói "' . $parsed['data']['name'] . '".');
        $this->redirect('/admin/packages');
    }

    public function toggle(string $id): void
    {
        $pkgId = ctype_digit($id) ? (int) $id : 0;
        $next  = $pkgId > 0 ? AdminTopupPackageRepository::toggleActive($pkgId) : null;
        if ($next === null) {
            Flash::error('Không tìm thấy gói quy đổi.');
            $this->redirect('/admin/packages');
            return;
        }

        Flash::success($next === 1 ? 'Đã bật hiển thị gói quy đổi.' : 'Đã tạm ẩn gói quy đổi.');
        $this->redirect('/admin/packages');
    }

    public function delete(string $id): void
    {
        $pkgId = ctype_digit($id) ? (int) $id : 0;
        if ($pkgId <= 0 || !AdminTopupPackageRepository::delete($pkgId)) {
            Flash::error('Không tìm thấy gói quy đổi để xóa.');
            $this->redirect('/admin/packages');
            return;
        }

        Logger::warning('Admin xóa gói quy đổi Hồng Ngọc', [
            'package_id' => $pkgId,
            'admin'      => auth()['username'] ?? '',
        ]);
        AdminAuditService::record('package.delete', 'hong_ngoc_package', $pkgId);
        Flash::success("Đã xóa gói quy đổi #{$pkgId}.");
        $this->redirect('/admin/packages');
    }

    /**
     * @return array{data?: array{name: string, vnd_cost: int, hong_ngoc: int, badge: ?string, sort_order: int, is_active: int}, error?: string}
     */
    private function readAndValidatePayload(): array
    {
        $name      = trim((string) Request::post('name', ''));
        $vndCost   = (int) Request::post('vnd_cost', 0);
        $hongNgoc  = (int) Request::post('hong_ngoc', 0);
        $badgeRaw  = trim((string) Request::post('badge', ''));
        $sortOrder = (int) Request::post('sort_order', 0);
        $isActive  = (int) Request::post('is_active', 1) === 1 ? 1 : 0;

        if ($name === '' || mb_strlen($name, 'UTF-8') > 100) {
            return ['error' => 'Tên gói phải dài từ 1 đến 100 ký tự.'];
        }
        if ($vndCost < 1000 || $vndCost > 1000000000) {
            return ['error' => 'Giá VNĐ phải nằm trong khoảng 1.000 đến 1.000.000.000.'];
        }
        if ($hongNgoc < 1 || $hongNgoc > 100000000) {
            return ['error' => 'Số Hồng Ngọc nhận phải >= 1.'];
        }
        if ($badgeRaw !== '' && mb_strlen($badgeRaw, 'UTF-8') > 30) {
            return ['error' => 'Nhãn nổi bật tối đa 30 ký tự.'];
        }

        return [
            'data' => [
                'name'       => $name,
                'vnd_cost'   => $vndCost,
                'hong_ngoc'  => $hongNgoc,
                'badge'      => $badgeRaw === '' ? null : $badgeRaw,
                'sort_order' => $sortOrder,
                'is_active'  => $isActive,
            ],
        ];
    }
}
