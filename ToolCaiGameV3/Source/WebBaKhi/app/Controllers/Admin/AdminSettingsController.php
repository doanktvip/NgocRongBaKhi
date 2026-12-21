<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Flash;
use App\Core\Logger;
use App\Core\Request;
use App\Core\Settings;
use App\Repositories\Admin\AdminSettingsRepository;
use App\Services\TopupService;

class AdminSettingsController extends Controller
{
    public function index(): void
    {
        $settings = AdminSettingsRepository::get();

        $this->view('admin/settings/index', [
            'title'          => 'Cấu hình Web',
            'settings'       => $settings,
            'hasSecretKey'   => !empty($settings['SecretKey']),
            'banks'          => TopupService::supportedBanks(),
        ], 'layouts/admin');
    }

    public function update(): void
    {
        $serverName   = trim((string) Request::post('ServerName', ''));
        $title        = trim((string) Request::post('Title', ''));
        $description  = trim((string) Request::post('Description', ''));
        $keywords     = trim((string) Request::post('Keywords', ''));
        $status       = (int) Request::post('status', 1) === 1 ? 1 : 0;

        $fanpage      = trim((string) Request::post('Fanpage', ''));
        $group        = trim((string) Request::post('Group', ''));
        $zalo         = trim((string) Request::post('Zalo', ''));
        $emailSupport = trim((string) Request::post('EmailSupport', ''));

        $bankName          = trim((string) Request::post('bank_name', ''));
        $bankAccount       = trim((string) Request::post('bank_account', ''));
        $bankOwner         = trim((string) Request::post('bank_owner', ''));
        $topupPrefix       = strtoupper(trim((string) Request::post('topup_prefix', 'NROBK')));
        $topupMinAmount    = (int) Request::post('topup_min_amount', 10000);
        $topupPromoPercent = (int) Request::post('topup_promo_percent', 0);
        $vietqrTemplate    = trim((string) Request::post('vietqr_template', 'compact2'));

        $siteKey      = trim((string) Request::post('SiteKey', ''));
        $secretKey    = trim((string) Request::post('SecretKey', ''));

        if ($topupPrefix === '') {
            $topupPrefix = 'NROBK';
        }
        if (preg_match('/^[A-Z0-9]{2,20}$/', $topupPrefix) !== 1) {
            Flash::error('Tiền tố nội dung chuyển khoản phải dài 2–20 ký tự, chỉ gồm chữ in hoa (A-Z) và số (0-9).');
            $this->redirect('/admin/settings');
            return;
        }
        if ($topupMinAmount < 1000 || $topupMinAmount > 100000000) {
            Flash::error('Số tiền nạp tối thiểu phải nằm trong khoảng 1.000 đến 100.000.000 VNĐ.');
            $this->redirect('/admin/settings');
            return;
        }
        if ($topupPromoPercent < 0 || $topupPromoPercent > 200) {
            Flash::error('Khuyến mãi quy đổi Hồng Ngọc phải nằm trong khoảng 0% đến 200%.');
            $this->redirect('/admin/settings');
            return;
        }
        if (!in_array($vietqrTemplate, ['compact2', 'compact', 'qr_only', 'print'], true)) {
            $vietqrTemplate = 'compact2';
        }

        foreach (['Fanpage' => $fanpage, 'Group' => $group, 'Zalo' => $zalo] as $label => $link) {
            if ($link !== '' && !$this->isValidHttpUrl($link)) {
                Flash::error("Liên kết {$label} phải bắt đầu bằng http:// hoặc https://.");
                $this->redirect('/admin/settings');
                return;
            }
        }

        if ($emailSupport !== '' && !filter_var($emailSupport, FILTER_VALIDATE_EMAIL)) {
            Flash::error('Email hỗ trợ không đúng định dạng.');
            $this->redirect('/admin/settings');
            return;
        }

        AdminSettingsRepository::update([
            'ServerName'   => $serverName,
            'Title'        => $title,
            'Description'  => $description,
            'Keywords'     => $keywords,
            'status'       => $status,
            'Fanpage'      => $fanpage,
            'Group'        => $group,
            'Zalo'         => $zalo,
            'EmailSupport' => $emailSupport,
            'bank_name'           => $bankName,
            'bank_account'        => $bankAccount,
            'bank_owner'          => $bankOwner,
            'topup_prefix'        => $topupPrefix,
            'topup_min_amount'    => $topupMinAmount,
            'topup_promo_percent' => $topupPromoPercent,
            'vietqr_template'     => $vietqrTemplate,
            'SiteKey'             => $siteKey,
            'SecretKey'           => $secretKey,
        ]);

        Settings::clearCache();
        Logger::warning('Admin cập nhật cấu hình web', ['admin' => auth()['username'] ?? '']);
        Flash::success('Đã lưu cấu hình web thành công.');
        $this->redirect('/admin/settings');
    }

    private function isValidHttpUrl(string $url): bool
    {
        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            return false;
        }
        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        return in_array($scheme, ['http', 'https'], true);
    }
}
