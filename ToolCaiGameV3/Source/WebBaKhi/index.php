<?php
/**
 * Tự động chuyển hướng vào thư mục public/
 * Giúp người dùng khi truy cập http://localhost/ hoặc http://localhost/webbakhi/
 * sẽ vào thẳng website thay vì bị hiện trang "Index of /" của Apache
 */
header("Location: public/");
exit();
