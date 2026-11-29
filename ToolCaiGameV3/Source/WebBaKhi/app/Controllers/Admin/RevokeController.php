<?php

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Flash;
use App\Core\Session;
use App\Services\ItemRevokeService;
use App\Repositories\ItemTemplateRepository;

class RevokeController extends Controller
{
    private ItemRevokeService $revokeService;
    private ItemTemplateRepository $itemRepo;

    public function __construct()
    {
        $this->revokeService = new ItemRevokeService();
        $this->itemRepo = new ItemTemplateRepository();
    }

    public function index(): void
    {
        $templateId = (int) Request::input('item_id', 0);
        $holders = [];
        $itemInfo = null;

        if ($templateId > 0) {
            $holders = $this->revokeService->scanHolders($templateId);
            $itemInfo = $this->itemRepo->findById($templateId);
        }

        $this->view('admin/revoke', [
            'title'      => 'Quét & Thu Hồi Vật Phẩm Gian Lận',
            'templateId' => $templateId,
            'holders'    => $holders,
            'itemInfo'   => $itemInfo
        ], 'layouts/admin');
    }

    public function revokePlayer(): void
    {
        $playerId   = (int) Request::input('player_id', 0);
        $templateId = (int) Request::input('item_id', 0);
        $adminId    = (int) Session::get('user_id');

        $res = $this->revokeService->revokeFromPlayer($playerId, $templateId, $adminId);

        if ($res['success']) {
            Flash::success($res['message']);
        } else {
            Flash::error($res['message']);
        }

        $this->redirect(url("/admin/revoke?item_id={$templateId}"));
    }

    public function revokeServer(): void
    {
        $templateId = (int) Request::input('item_id', 0);
        $adminId    = (int) Session::get('user_id');

        if ($templateId <= 0) {
            Flash::error('Vui lòng nhập Item ID hợp lệ.');
            $this->redirect(url('/admin/revoke'));
            return;
        }

        $res = $this->revokeService->revokeServerWide($templateId, $adminId);
        Flash::success($res['message']);
        $this->redirect(url("/admin/revoke?item_id={$templateId}"));
    }
}
