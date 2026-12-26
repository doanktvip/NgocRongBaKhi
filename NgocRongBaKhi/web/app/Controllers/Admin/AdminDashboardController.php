<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Repositories\Admin\AdminStatsRepository;
use App\Services\ServerHealthService;

class AdminDashboardController extends Controller
{
    public function index(): void
    {
        $stats = AdminStatsRepository::getSummary();
        $serversHealth = ServerHealthService::getAllActiveServersHealth();
        $serverSummary = ServerHealthService::summarize($serversHealth);
        $series7 = AdminStatsRepository::getDailySeries(7);
        $series30 = AdminStatsRepository::getDailySeries(30);

        $this->view('admin/dashboard', [
            'title'         => 'Tổng quan hệ thống',
            'stats'         => $stats,
            'serversHealth' => $serversHealth,
            'serverSummary' => $serverSummary,
            'chartPayload'  => [
                '7'  => $series7,
                '30' => $series30,
            ],
            'scripts'       => ['js/pages/admin-dashboard.js'],
        ], 'layouts/admin');
    }
}
