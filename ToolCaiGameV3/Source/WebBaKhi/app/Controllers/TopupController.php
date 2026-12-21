<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Flash;
use App\Core\Logger;
use App\Core\Paginator;
use App\Core\Request;
use App\Core\Settings;
use App\Repositories\AccountRepository;
use App\Repositories\TopupRepository;
use App\Services\AuthService;
use App\Services\TopupService;

class TopupController extends Controller
{
    public function index(): void
    {
        $authUser  = auth();
        $accountId = is_array($authUser) ? (int) ($authUser['id'] ?? 0) : 0;
        $account   = $accountId > 0 ? AccountRepository::findById($accountId) : null;
        if ($accountId > 0 && $account === null) {
            AuthService::logout();
            $accountId = 0;
        }
        $isGuest = $account === null;

        $tabQuery  = Request::query('tab');
        $activeTab = is_string($tabQuery) && in_array($tabQuery, ['bank', 'exchange'], true)
            ? $tabQuery
            : ($isGuest ? 'exchange' : 'bank');

        $tPage = max(1, (int) Request::query('tpage', 1));
        $ePage = max(1, (int) Request::query('epage', 1));

        $transfersData = $isGuest
            ? ['items' => [], 'total' => 0]
            : TopupRepository::paginateTransfersByAccount($accountId, $tPage, 10);
        $exchangesData = $isGuest
            ? ['items' => [], 'total' => 0]
            : TopupRepository::paginateExchangesByAccount($accountId, $ePage, 10);
        $packages = TopupRepository::getActivePackages();

        $bankName     = trim((string) Settings::get('bank_name', ''));
        $bankAccount  = trim((string) Settings::get('bank_account', ''));
        $bankOwner    = trim((string) Settings::get('bank_owner', ''));
        $prefix       = TopupService::normalizePrefix((string) Settings::get('topup_prefix', 'NROBK'));
        $minAmount    = max(1000, (int) Settings::get('topup_min_amount', 10000));
        $promoPercent = max(0, (int) Settings::get('topup_promo_percent', 0));
        $qrTemplate   = (string) Settings::get('vietqr_template', 'compact2');
        if (!in_array($qrTemplate, ['compact2', 'compact', 'qr_only', 'print'], true)) {
            $qrTemplate = 'compact2';
        }

        $transferCode  = $isGuest ? '' : TopupService::buildTransferCode($accountId, $prefix);
        $defaultAmount = $minAmount;
        if (!empty($packages)) {
            $firstCost = (int) ($packages[0]['vnd_cost'] ?? $minAmount);
            $defaultAmount = max($minAmount, $firstCost);
        }

        $vietQrUrl = $isGuest
            ? ''
            : TopupService::buildVietQrUrl(
                $bankName,
                $bankAccount,
                $bankOwner,
                $defaultAmount,
                $transferCode,
                $qrTemplate
            );

        $this->view('topup/index', [
            'title'              => 'Nạp tiền và Quy đổi Hồng Ngọc',
            'styles'             => ['css/pages/topup.css'],
            'scripts'            => ['js/pages/topup.js'],
            'isGuest'            => $isGuest,
            'account'            => $account ?? [],
            'activeTab'          => $activeTab,
            'packages'           => $packages,
            'transfers'          => $transfersData['items'],
            'transfersPaginator' => new Paginator($transfersData['total'], $tPage, 10),
            'exchanges'          => $exchangesData['items'],
            'exchangesPaginator' => new Paginator($exchangesData['total'], $ePage, 10),
            'bankName'           => $bankName,
            'bankAccount'        => $bankAccount,
            'bankOwner'          => $bankOwner,
            'bankCode'           => TopupService::resolveVietQrBankCode($bankName),
            'transferCode'       => $transferCode,
            'minAmount'          => $minAmount,
            'defaultAmount'      => $defaultAmount,
            'promoPercent'       => $promoPercent,
            'qrTemplate'         => $qrTemplate,
            'vietQrUrl'          => $vietQrUrl,
        ]);
    }

    public function exchange(): void
    {
        $accountId = (int) (auth()['id'] ?? 0);
        $packageId = (int) Request::post('package_id', 0);

        if ($packageId <= 0) {
            Flash::error('Gói quy đổi không hợp lệ.');
            $this->redirect('/topup?tab=exchange');
            return;
        }

        $promoPercent = max(0, (int) Settings::get('topup_promo_percent', 0));
        $result = TopupRepository::exchangeVndToHongNgoc($accountId, $packageId, $promoPercent);

        switch ($result['status']) {
            case 'ok':
                Logger::info('Quy đổi VNĐ sang Hồng Ngọc thành công', [
                    'account_id' => $accountId,
                    'package_id' => $packageId,
                    'vnd_spent'  => (int) ($result['vnd_spent'] ?? 0),
                    'hong_ngoc'  => (int) ($result['hong_ngoc_received'] ?? 0),
                    'ip'         => Request::ip(),
                ]);
                Flash::success(
                    'Đổi thành công ' . ($result['package_name'] ?? '')
                    . ': -' . number_format((int) ($result['vnd_spent'] ?? 0), 0, ',', '.') . ' đ'
                    . ', +' . number_format((int) ($result['hong_ngoc_received'] ?? 0), 0, ',', '.') . ' Hồng Ngọc!'
                );
                break;

            case 'online':
                Flash::error('Tài khoản đang online trong game. Vui lòng thoát game trước khi quy đổi để tránh xung đột số dư.');
                break;

            case 'insufficient':
                Flash::error(
                    'Số dư VNĐ không đủ. Bạn có '
                    . number_format((int) ($result['vnd'] ?? 0), 0, ',', '.') . ' đ, cần '
                    . number_format((int) ($result['required'] ?? 0), 0, ',', '.') . ' đ.'
                );
                break;

            case 'package_not_found':
                Flash::error('Gói quy đổi không tồn tại hoặc đã tạm ngưng.');
                break;

            default:
                Flash::error('Không thể thực hiện quy đổi lúc này. Vui lòng thử lại sau.');
                break;
        }

        $this->redirect('/topup?tab=exchange');
    }

    public function status(): void
    {
        $accountId = (int) (auth()['id'] ?? 0);
        $account   = AccountRepository::findById($accountId);
        if ($account === null) {
            $this->json(['ok' => false, 'message' => 'Unauthorized'], 401);
            return;
        }

        $transfersData = TopupRepository::paginateTransfersByAccount($accountId, 1, 10);

        $this->json([
            'ok'           => true,
            'vnd'          => (int) ($account['vnd'] ?? 0),
            'hong_ngoc'    => (int) ($account['hong_ngoc'] ?? 0),
            'tongnap'      => (int) ($account['tongnap'] ?? 0),
            'server_login' => (int) ($account['server_login'] ?? -1),
            'transfers'    => $transfersData['items'],
        ]);
    }
}
