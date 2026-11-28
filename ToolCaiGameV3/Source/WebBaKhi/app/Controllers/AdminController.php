<?php

namespace App\Controllers;

use App\Config\Env;
use App\Middleware\AdminMiddleware;
use App\Repositories\AccountRepo;
use App\Repositories\ItemRepo;
use App\Repositories\PlayerRepo;

class AdminController
{
    private AccountRepo $accountRepo;
    private PlayerRepo $playerRepo;
    private ItemRepo $itemRepo;

    public function __construct()
    {
        AdminMiddleware::handle();
        $this->accountRepo = new AccountRepo();
        $this->playerRepo = new PlayerRepo();
        $this->itemRepo = new ItemRepo();
    }

    /**
     * Stream icon bảo mật dành riêng cho Admin (không public ra ngoài)
     */
    public function serveIcon(): void
    {
        // 1. Ép kiểu int để chống triệt để lỗ hổng Path Traversal (../)
        $iconId = isset($_GET['id']) ? (int)$_GET['id'] : -1;
        if ($iconId < 0) {
            http_response_code(400);
            exit("Icon ID không hợp lệ.");
        }

        // 2. Lấy đường dẫn thư mục icon gốc từ .env (nằm ngoài DocumentRoot public/)
        $iconDir = Env::get('GAME_ICON_PATH', dirname(__DIR__, 4) . '/NroBaKhi/data/icon/x4');
        $filePath = rtrim($iconDir, '/\\') . DIRECTORY_SEPARATOR . $iconId . '.png';

        // 3. Kiểm tra file tồn tại
        if (!file_exists($filePath)) {
            http_response_code(404);
            header('Content-Type: image/png');
            // Trả về 1 pixel PNG trong suốt nếu không tìm thấy icon
            echo base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=');
            exit();
        }

        // 4. Stream ảnh trực tiếp với cache riêng tư
        header('Content-Type: image/png');
        header('Content-Length: ' . filesize($filePath));
        header('Cache-Control: private, max-age=86400'); // Cache riêng trên trình duyệt Admin
        readfile($filePath);
        exit();
    }

    /**
     * Danh sách vật phẩm từ CSDL kèm icon bảo mật
     */
    public function items(): void
    {
        $search = trim($_GET['search'] ?? '');
        $page = max(1, (int)($_GET['page'] ?? 1));
        $limit = 30;
        $offset = ($page - 1) * $limit;

        $totalItems = $this->itemRepo->countAll($search);
        $totalPages = max(1, ceil($totalItems / $limit));
        $items = $this->itemRepo->getAll($limit, $offset, $search);

        $viewFile = dirname(__DIR__) . '/Views/admin/items.php';
        $layoutFile = dirname(__DIR__) . '/Views/layouts/main.php';

        ob_start();
        require $viewFile;
        $content = ob_get_clean();

        $pageTitle = "Quản Lý Vật Phẩm - Admin Panel";
        require $layoutFile;
    }

    public function dashboard(): void
    {
        $totalAccounts = $this->accountRepo->countAll();
        $totalPlayers = $this->playerRepo->countAll();
        $accounts = $this->accountRepo->getAll(30, 0);

        $viewFile = dirname(__DIR__) . '/Views/admin/dashboard.php';
        $layoutFile = dirname(__DIR__) . '/Views/layouts/main.php';

        ob_start();
        require $viewFile;
        $content = ob_get_clean();

        $pageTitle = "Quản Trị Hệ Thống - Admin Panel";
        require $layoutFile;
    }

    public function toggleBan(): void
    {
        $id = (int)($_POST['id'] ?? 0);
        $ban = (int)($_POST['ban'] ?? 0);
        if ($id > 0) {
            $this->accountRepo->setBan($id, $ban);
        }
        header('Location: /admin/dashboard');
        exit();
    }

    public function toggleAdmin(): void
    {
        $id = (int)($_POST['id'] ?? 0);
        $isAdmin = (int)($_POST['is_admin'] ?? 0);
        if ($id > 0) {
            $this->accountRepo->setAdmin($id, $isAdmin);
        }
        header('Location: /admin/dashboard');
        exit();
    }
}
