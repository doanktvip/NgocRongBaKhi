<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\FileCache;
use App\Core\Logger;
use App\Core\Paginator;
use App\Core\Request;
use App\Core\Settings;
use App\Repositories\PostRepository;
use Throwable;

class HomeController extends Controller
{
    public function index(): void
    {
        $page = max(1, (int) Request::query('page', 1));
        $perPage = max(1, (int) config('pagination.home_per_page', 6));

        $postsResult = ['items' => [], 'total' => 0];
        $events = [];
        $notifies = [];

        try {
            $postsResult = PostRepository::paginatePublished($page, $perPage);
            $pdo = Database::getInstance();
            $events = (new FileCache())->remember('home:events', 300, static function () use ($pdo): array {
                return $pdo->query('SELECT name, title FROM event WHERE is_active = 1 ORDER BY id ASC')->fetchAll() ?: [];
            });
            $notifies = (new FileCache())->remember('home:notifies', 300, static function () use ($pdo): array {
                return $pdo->query('SELECT id, name, text FROM notify ORDER BY id DESC LIMIT 5')->fetchAll() ?: [];
            });
        } catch (Throwable $e) {
            Logger::warning('Lỗi nạp dữ liệu trang chủ: ' . $e->getMessage());
        }

        $paginator = new Paginator(
            $postsResult['items'],
            $postsResult['total'],
            $page,
            $perPage
        );

        $this->view('home/index', [
            'title'     => setting('Title', env('APP_NAME', config('brand.name', 'Ngọc Rồng Bá Khí'))),
            'paginator' => $paginator,
            'events'    => $events,
            'notifies'  => $notifies,
            'settings'  => Settings::all(),
            'styles'    => ['css/pages/home.css'],
        ]);
    }
}
