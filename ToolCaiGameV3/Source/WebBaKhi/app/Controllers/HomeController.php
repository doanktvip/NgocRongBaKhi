<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Repositories\PostRepository;
use App\Repositories\RankingRepository;
use App\Repositories\PlayerRepository;

class HomeController extends Controller
{
    private PostRepository $postRepo;
    private RankingRepository $rankingRepo;
    private PlayerRepository $playerRepo;

    public function __construct()
    {
        $this->postRepo = new PostRepository();
        $this->rankingRepo = new RankingRepository();
        $this->playerRepo = new PlayerRepository();
    }

    public function index(): void
    {
        // 1. Bài viết ghim thông báo & bài mới nhất
        $pinnedPosts = $this->postRepo->getPinnedPosts(3);
        $recentPosts = $this->postRepo->getRecentPosts(6);

        // 2. Top sức mạnh xem trước (Top 5)
        $topPower = $this->rankingRepo->getTopPower(5);

        // 3. Thống kê nhanh
        $stats = [
            'total_players'  => $this->playerRepo->countAll(),
            'server_status'  => 'ONLINE',
            'server_version' => '2.3.0',
            'exp_rate'       => 'x5'
        ];

        $this->view('home/index', [
            'title'       => 'Trang Chủ - Ngọc Rồng Ba Khí',
            'pinnedPosts' => $pinnedPosts,
            'recentPosts' => $recentPosts,
            'topPower'    => $topPower,
            'stats'       => $stats
        ]);
    }

    public function guide(): void
    {
        $this->view('home/guide', [
            'title' => 'Hướng Dẫn Tân Thủ - Ngọc Rồng Ba Khí'
        ]);
    }
}
