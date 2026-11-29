<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Flash;
use App\Core\Session;
use App\Services\AuthService;
use App\Services\ExchangeService;
use App\Repositories\AccountRepository;
use App\Repositories\PlayerRepository;
use App\Repositories\GiftcodeRepository;

class AccountController extends Controller
{
    private AccountRepository $accountRepo;
    private PlayerRepository $playerRepo;
    private AuthService $authService;
    private ExchangeService $exchangeService;
    private GiftcodeRepository $giftcodeRepo;

    public function __construct()
    {
        $this->accountRepo = new AccountRepository();
        $this->playerRepo = new PlayerRepository();
        $this->authService = new AuthService();
        $this->exchangeService = new ExchangeService();
        $this->giftcodeRepo = new GiftcodeRepository();
    }

    public function profile(): void
    {
        $userId = (int) Session::get('user_id');
        $account = $this->accountRepo->findById($userId);

        if (!$account) {
            Session::destroy();
            $this->redirect(url('/login'));
            return;
        }

        // Cập nhật lại session với số dư mới nhất
        Session::set('user', [
            'id'        => (int)$account['id'],
            'username'  => $account['username'],
            'email'     => $account['email'],
            'is_admin'  => (int)$account['is_admin'],
            'active'    => (int)$account['active'],
            'vnd'       => (int)$account['vnd'],
            'thoi_vang' => (int)$account['thoi_vang'],
            'tongnap'   => (int)$account['tongnap']
        ]);

        $characters = $this->playerRepo->getAllByAccountId($userId);

        $this->view('account/profile', [
            'title'      => 'Thông Tin Cá Nhân - Ngọc Rồng Ba Khí',
            'account'    => $account,
            'characters' => $characters
        ]);
    }

    public function showChangePassword(): void
    {
        $this->view('account/change-password', [
            'title' => 'Đổi Mật Khẩu - Ngọc Rồng Ba Khí'
        ]);
    }

    public function changePassword(): void
    {
        $userId          = (int) Session::get('user_id');
        $oldPassword     = trim(Request::input('old_password', ''));
        $newPassword     = trim(Request::input('new_password', ''));
        $confirmPassword = trim(Request::input('confirm_password', ''));

        if (empty($oldPassword) || empty($newPassword)) {
            Flash::error('Vui lòng nhập đầy đủ mật khẩu cũ và mới.');
            $this->redirect(url('/account/change-password'));
            return;
        }

        if (strlen($newPassword) < 6) {
            Flash::error('Mật khẩu mới phải có ít nhất 6 ký tự.');
            $this->redirect(url('/account/change-password'));
            return;
        }

        if ($newPassword !== $confirmPassword) {
            Flash::error('Mật khẩu xác nhận không khớp.');
            $this->redirect(url('/account/change-password'));
            return;
        }

        $res = $this->authService->changePassword($userId, $oldPassword, $newPassword);

        if ($res['success']) {
            Flash::success($res['message']);
            $this->redirect(url('/account/profile'));
        } else {
            Flash::error($res['message']);
            $this->redirect(url('/account/change-password'));
        }
    }

    public function showActive(): void
    {
        $userId = (int) Session::get('user_id');
        $account = $this->accountRepo->findById($userId);

        $this->view('account/active', [
            'title'   => 'Kích Hoạt Tài Khoản - Ngọc Rồng Ba Khí',
            'account' => $account
        ]);
    }

    public function activate(): void
    {
        $userId = (int) Session::get('user_id');
        $res = $this->exchangeService->activateAccount($userId);

        if ($res['success']) {
            Flash::success($res['message']);
        } else {
            Flash::error($res['message']);
        }

        $this->redirect(url('/account/active'));
    }

    public function showExchange(): void
    {
        $userId = (int) Session::get('user_id');
        $account = $this->accountRepo->findById($userId);
        $rates = $this->exchangeService->getExchangeRates();

        $this->view('account/exchange', [
            'title'   => 'Quy Đổi Thỏi Vàng - Ngọc Rồng Ba Khí',
            'account' => $account,
            'rates'   => $rates
        ]);
    }

    public function exchange(): void
    {
        $userId = (int) Session::get('user_id');
        $vndAmount = (int) Request::input('amount', 0);

        $res = $this->exchangeService->exchangeVndToThoiVang($userId, $vndAmount);

        if ($res['success']) {
            Flash::success($res['message']);
        } else {
            Flash::error($res['message']);
        }

        $this->redirect(url('/account/exchange'));
    }

    public function giftcode(): void
    {
        $publicCodes = $this->giftcodeRepo->getPublicGiftcodes();

        $this->view('account/giftcode', [
            'title'       => 'Mã Quà Tặng (Giftcode) - Ngọc Rồng Ba Khí',
            'publicCodes' => $publicCodes
        ]);
    }

    public function invite(): void
    {
        $userId = (int) Session::get('user_id');
        $user = Session::get('user');
        $referralCode = $user['username'] ?? '';
        $referralUrl = url("/register?ref=" . urlencode($referralCode));

        $referrals = $this->accountRepo->getReferralsByAccountId($userId);

        $this->view('account/invite', [
            'title'        => 'Giới Thiệu Bạn Bè - Ngọc Rồng Ba Khí',
            'referralCode' => $referralCode,
            'referralUrl'  => $referralUrl,
            'referrals'    => $referrals
        ]);
    }

    public function kick(): void
    {
        $userId = (int) Session::get('user_id');
        $res = $this->playerRepo->kickStuckCharacter($userId);

        if ($res['success']) {
            Flash::success($res['message']);
        } else {
            Flash::error($res['message']);
        }

        $this->redirect(url('/account/profile'));
    }
}
