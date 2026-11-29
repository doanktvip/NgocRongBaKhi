<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Paginator;
use App\Core\Request;
use App\Core\Response;

class HomeController extends Controller
{
    public function index(): void
    {
        $page = (int) Request::input('page', 1);
        $paginator = new Paginator(100, $page, 10); // Giả lập 100 dòng = 10 trang

        $this->view('home/index', [
            'title'     => env('APP_NAME', 'Ngọc Rồng Ba Khí'),
            'paginator' => $paginator,
        ]);
    }

    public function health(): void
    {
        $isDebug = filter_var(env('APP_DEBUG', false), FILTER_VALIDATE_BOOLEAN);
        $user = auth();
        $isAdmin = !empty($user) && isset($user['is_admin']) && (int)$user['is_admin'] === 1;

        if (!$isDebug && !$isAdmin) {
            Response::abort(403, 'Bạn không có quyền truy cập thông tin chẩn đoán hệ thống.');
            return;
        }

        $db = Database::getInstance();
        $accounts = (int) $db->query('SELECT COUNT(*) FROM account')->fetchColumn();
        $players  = (int) $db->query('SELECT COUNT(*) FROM player')->fetchColumn();

        $this->json([
            'status'   => 'ok',
            'database' => env('DB_NAME', 'nrobakhi'),
            'accounts' => $accounts,
            'players'  => $players,
        ]);
    }
}
