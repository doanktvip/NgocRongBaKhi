<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Flash;
use App\Core\Logger;
use App\Core\Request;
use App\Core\Settings;
use App\Repositories\Admin\AdminSettingsRepository;
use App\Services\Admin\AdminAuditService;
use App\Services\TopupService;

class AdminSettingsController extends Controller
{
    public function index(): void
    {
        $settings = AdminSettingsRepository::get();
        $downloads = AdminSettingsRepository::getDownloads();

        $this->view('admin/settings/index', [
            'title'          => 'Cấu hình Web',
            'settings'       => $settings,
            'downloads'      => $downloads,
            'hasSecretKey'   => !empty($settings['SecretKey']),
            'banks'          => TopupService::supportedBanks(),
            'scripts'        => ['js/pages/admin-settings.js'],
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

        $parsedDownloads = $this->parseDownloadsFromPost();
        if (isset($parsedDownloads['error'])) {
            Flash::error($parsedDownloads['error']);
            $this->redirect('/admin/settings');
            return;
        }
        $downloadItems = $parsedDownloads['items'];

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

        $downloadsSaved = AdminSettingsRepository::updateDownloads($downloadItems);

        Settings::clearCache();
        Logger::warning('Admin cập nhật cấu hình web', [
            'admin'           => auth()['username'] ?? '',
            'downloads_count' => count($downloadItems),
        ]);
        AdminAuditService::record('settings.update', 'settings', 1, [
            'status'          => $status,
            'downloads_count' => count($downloadItems),
            'downloads_saved' => $downloadsSaved ? 1 : 0,
        ]);

        if (!$downloadsSaved) {
            Flash::success('Đã lưu cấu hình web (riêng danh sách link tải cần chạy migration bổ sung cột settings.downloads_json).');
        } else {
            Flash::success('Đã lưu cấu hình web và danh sách link tải thành công.');
        }
        $this->redirect('/admin/settings');
    }

    /**
     * @return array{items: array<int, array<string, string>>, error?: string}
     */
    private function parseDownloadsFromPost(): array
    {
        $platforms  = Request::post('dl_platform', []);
        $names      = Request::post('dl_name', []);
        $icons      = Request::post('dl_icon', []);
        $versions   = Request::post('dl_version', []);
        $sizes      = Request::post('dl_size', []);
        $urls       = Request::post('dl_url', []);
        $mirrors    = Request::post('dl_mirror_url', []);
        $notes      = Request::post('dl_note', []);
        $updatedAts = Request::post('dl_updated_at', []);

        if (!is_array($names)) {
            return ['items' => []];
        }

        $items = [];
        $count = min(20, count($names));
        $allowedPlatforms = ['pc', 'android', 'ios', 'java', 'other'];

        for ($i = 0; $i < $count; $i++) {
            $name = mb_substr(trim((string) ($names[$i] ?? '')), 0, 120, 'UTF-8');
            $url = mb_substr(trim((string) (is_array($urls) ? ($urls[$i] ?? '') : '')), 0, 500, 'UTF-8');
            $mirror = mb_substr(trim((string) (is_array($mirrors) ? ($mirrors[$i] ?? '') : '')), 0, 500, 'UTF-8');

            if ($name === '' && $url === '' && $mirror === '') {
                continue;
            }

            if ($url !== '' && !$this->isValidDownloadUrl($url)) {
                return ['items' => [], 'error' => "Link tải chính của mục \"{$name}\" phải là đường dẫn nội bộ (/downloads/...) hoặc URL http(s):// hợp lệ."];
            }
            if ($mirror !== '' && !$this->isValidDownloadUrl($mirror)) {
                return ['items' => [], 'error' => "Link mirror của mục \"{$name}\" phải là đường dẫn nội bộ (/downloads/...) hoặc URL http(s):// hợp lệ."];
            }

            $platform = strtolower(trim((string) (is_array($platforms) ? ($platforms[$i] ?? 'other') : 'other')));
            if (!in_array($platform, $allowedPlatforms, true)) {
                $platform = 'other';
            }

            $icon = mb_substr(trim((string) (is_array($icons) ? ($icons[$i] ?? '') : '')), 0, 120, 'UTF-8');
            if ($icon === '') {
                $icon = match ($platform) {
                    'pc'      => 'img/pc.svg',
                    'android' => 'img/android.svg',
                    'ios'     => 'img/ios.svg',
                    default   => '',
                };
            }

            $items[] = [
                'platform'   => $platform,
                'name'       => $name !== '' ? $name : 'Phiên bản tải',
                'icon'       => $icon,
                'version'    => mb_substr(trim((string) (is_array($versions) ? ($versions[$i] ?? '') : '')), 0, 40, 'UTF-8'),
                'size'       => mb_substr(trim((string) (is_array($sizes) ? ($sizes[$i] ?? '') : '')), 0, 40, 'UTF-8'),
                'url'        => $url,
                'mirror_url' => $mirror,
                'note'       => mb_substr(trim((string) (is_array($notes) ? ($notes[$i] ?? '') : '')), 0, 250, 'UTF-8'),
                'updated_at' => mb_substr(trim((string) (is_array($updatedAts) ? ($updatedAts[$i] ?? '') : '')), 0, 40, 'UTF-8'),
            ];
        }

        return ['items' => $items];
    }

    private function isValidDownloadUrl(string $url): bool
    {
        if (preg_match('/[\x00-\x1F\x7F]/', $url)) {
            return false;
        }
        if (str_starts_with($url, '/') && !str_starts_with($url, '//')) {
            return !str_contains($url, '..');
        }
        return $this->isValidHttpUrl($url);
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
