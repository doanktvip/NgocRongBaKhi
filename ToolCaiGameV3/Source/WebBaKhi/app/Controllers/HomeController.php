<?php

namespace App\Controllers;

use App\Repositories\TopRankingRepo;

class HomeController
{
    private TopRankingRepo $topRepo;

    public function __construct()
    {
        $this->topRepo = new TopRankingRepo();
    }

    public function index(): void
    {
        $topPower = $this->topRepo->getTopPower(10);
        $topGold = $this->topRepo->getTopGold(10);

        $viewFile = dirname(__DIR__) . '/Views/home/index.php';
        $layoutFile = dirname(__DIR__) . '/Views/layouts/main.php';

        ob_start();
        require $viewFile;
        $content = ob_get_clean();

        $pageTitle = "Trang Chủ - Ngọc Rồng Ba Khi";
        require $layoutFile;
    }
}
