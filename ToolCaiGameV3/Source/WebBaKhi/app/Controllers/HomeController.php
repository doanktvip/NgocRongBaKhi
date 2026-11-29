<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;

class HomeController extends Controller
{
    public function index(): void
    {
        $this->view('home/index', [
            'title' => env('APP_NAME', 'Ngọc Rồng Ba Khí'),
        ]);
    }

    public function health(): void
    {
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