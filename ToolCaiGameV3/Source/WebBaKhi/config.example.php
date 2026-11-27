<?php
// ===== DATABASE CONFIG TEMPLATE =====
// Hướng dẫn: Đổi tên file này thành config.php và điền thông tin kết nối CSDL của bạn
define("DB_HOST", "localhost");
define("DB_USER", "root");
define("DB_PASS", "");
define("DB_NAME", "nrobakhi");

// ===== CONNECT (chỉ tạo 1 lần) =====
if (!isset($conn)) {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

    if ($conn->connect_error) {
        die("Kết nối database thất bại: " . $conn->connect_error);
    }

    $conn->set_charset("utf8mb4");
}
?>
