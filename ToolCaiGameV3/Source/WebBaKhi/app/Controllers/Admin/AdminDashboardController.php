<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Repositories\Admin\AdminStatsRepository;

class AdminDashboardController extends Controller
{
    public function index(): void
    {
        $stats = AdminStatsRepository::getSummary();

        $this->view('admin/dashboard', [
            'title' => 'Tổng quan hệ thống',
            'stats' => $stats,
        ], 'layouts/admin');
    }
}
