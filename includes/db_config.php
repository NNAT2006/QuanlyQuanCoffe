<?php
// Cấu hình kết nối database MySQLi - sửa lại theo môi trường khi triển khai
$DB_HOST = "127.0.0.1";
$DB_NAME = "cafe_db";
$DB_USER = "root";
$DB_PASS = "";
$DB_OPTIONS = [];

// Hàm định dạng tiền dùng chung (giữ tương thích với database/db.php cũ)
if (!function_exists('money')) {
    function money($n) { return number_format((float)$n, 0, ',', '.') . 'đ'; }
}
