<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Repositories\RankingRepository;

class RankingController extends Controller
{
    private RankingRepository $rankingRepo;

    public function __construct()
    {
        $this->rankingRepo = new RankingRepository();
    }

    public function index(): void
    {
        $tab = Request::input('tab', 'power');
        if (!in_array($tab, ['power', 'recharge', 'task'])) {
            $tab = 'power';
        }

        $topPower = [];
        $topRecharge = [];
        $topTask = [];

        if ($tab === 'power') {
            $topPower = $this->rankingRepo->getTopPower(20);
        } elseif ($tab === 'recharge') {
            $topRecharge = $this->rankingRepo->getTopRecharge(20);
        } elseif ($tab === 'task') {
            $topTask = $this->rankingRepo->getTopTask(20);
        }

        $this->view('ranking/index', [
            'title'       => 'Bảng Xếp Hạng Cao Thủ - Ngọc Rồng Ba Khí',
            'currentTab'  => $tab,
            'topPower'    => $topPower,
            'topRecharge' => $topRecharge,
            'topTask'     => $topTask
        ]);
    }
}
