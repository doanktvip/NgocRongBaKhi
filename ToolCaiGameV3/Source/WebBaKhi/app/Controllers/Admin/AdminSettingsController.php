<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Flash;
use App\Core\Logger;
use App\Core\Request;
use App\Core\Settings;
use App\Repositories\Admin\AdminSettingsRepository;

class AdminSettingsController extends Controller
{
    public function index(): void
    {
        $settings = AdminSettingsRepository::get();

        $this->view('admin/settings/index', [
            'title'          => 'Cấu hình Web',
            'settings'       => $settings,
            'hasSecretKey'   => !empty($settings['SecretKey']),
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

        $bankName     = trim((string) Request::post('bank_name', ''));
        $bankAccount  = trim((string) Request::post('bank_account', ''));
        $bankOwner    = trim((string) Request::post('bank_owner', ''));

        $siteKey      = trim((string) Request::post('SiteKey', ''));
        $secretKey    = trim((string) Request::post('SecretKey', ''));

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
            'bank_name'    => $bankName,
            'bank_account' => $bankAccount,
            'bank_owner'   => $bankOwner,
            'SiteKey'      => $siteKey,
            'SecretKey'    => $secretKey,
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
