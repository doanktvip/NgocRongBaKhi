<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Logger;
use App\Core\Paginator;
use App\Core\Request;
use App\Core\Session;
use App\Core\Settings;
use App\Repositories\ContentRepository;
use App\Repositories\PostRepository;
use App\Services\ServerHealthService;
use Throwable;

class HomeController extends Controller
{
    public function index(): void
    {
        Session::releaseLockIfReadOnly();
        $page = max(1, (int) Request::query('page', 1));
        $perPage = max(1, (int) config('pagination.home_per_page', 6));

        $postsResult = ['items' => [], 'total' => 0];
        $events = [];
        $notifies = [];
        $serversHealth = [];

        try {
            // Cache danh sách bài viết trang chủ (đặc biệt trang 1–3) để giảm tải MySQL khi nhiều người F5
            $postsResult = $page <= 3
                ? PostRepository::paginatePublishedCached($page, $perPage, 30)
                : PostRepository::paginatePublished($page, $perPage);
            $events = ContentRepository::getActiveEvents();
            $notifies = ContentRepository::getLatestNotifies(5);
            $serversHealth = ServerHealthService::getAllActiveServersHealth();
        } catch (Throwable $e) {
            Logger::warning('Lỗi nạp dữ liệu trang chủ: ' . $e->getMessage());
        }

        $serverSummary = ServerHealthService::summarize($serversHealth);

        $paginator = new Paginator(
            $postsResult['items'],
            $postsResult['total'],
            $page,
            $perPage
        );

        $this->view('home/index', [
            'title'         => setting('Title', env('APP_NAME', config('brand.name', 'Ngọc Rồng Bá Khí'))),
            'paginator'     => $paginator,
            'events'        => $events,
            'notifies'      => $notifies,
            'settings'      => Settings::all(),
            'serversHealth' => $serversHealth,
            'serverSummary' => $serverSummary,
            'styles'        => ['css/pages/home.css'],
        ]);
    }
}
