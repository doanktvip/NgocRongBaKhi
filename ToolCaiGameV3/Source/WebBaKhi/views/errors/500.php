<?php
$status  = $status ?? 500;
$message = $message ?? 'Hệ thống đang gặp sự cố, vui lòng thử lại sau ít phút.';
require __DIR__ . '/http.php';