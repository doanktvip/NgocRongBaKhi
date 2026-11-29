<?php

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Database;
use App\Repositories\ItemTemplateRepository;
use PDO;

class CheckDataController extends Controller
{
    private PDO $db;
    private ItemTemplateRepository $itemRepo;

    public function __construct()
    {
        $this->db = Database::getInstance();
        $this->itemRepo = new ItemTemplateRepository();
    }

    public function index(): void
    {
        // 1. Thống kê bảng CSDL
        $tables = ['account', 'player', 'clan', 'item_template', 'giftcode', 'card_transactions', 'bank_transfers'];
        $tableStats = [];

        foreach ($tables as $t) {
            try {
                $stmt = $this->db->query("SELECT COUNT(*) as cnt FROM `{$t}`");
                $cnt = $stmt ? (int)$stmt->fetchColumn() : 0;
                $tableStats[$t] = $cnt;
            } catch (\Exception $e) {
                $tableStats[$t] = 'N/A';
            }
        }

        // 2. Thống kê kinh tế Server
        $stmtVnd = $this->db->query("SELECT SUM(vnd) as total_vnd, SUM(thoi_vang) as total_tv, SUM(tongnap) as total_nap FROM account");
        $economy = $stmtVnd->fetch(PDO::FETCH_ASSOC) ?: [
            'total_vnd' => 0,
            'total_tv'  => 0,
            'total_nap' => 0
        ];

        // 3. Tra cứu nhanh Item Template
        $searchItem = trim(\App\Core\Request::input('search_item', ''));
        $foundItems = [];
        if (!empty($searchItem)) {
            $foundItems = $this->itemRepo->searchByNameOrId($searchItem, 15);
        }

        $this->view('admin/checkdata', [
            'title'      => 'Kiểm Tra Dữ Liệu & Thống Kê Kinh Tế',
            'tableStats' => $tableStats,
            'economy'    => $economy,
            'searchItem' => $searchItem,
            'foundItems' => $foundItems
        ], 'layouts/admin');
    }
}
