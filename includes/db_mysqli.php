<?php
// includes/db_mysqli.php
// File kết nối cơ sở dữ liệu MySQL bằng thư viện MySQLi theo chuẩn bài Lab môn Lập trình Web

$DB_HOST = "127.0.0.1";
$DB_NAME = "cafe_db";
$DB_USER = "root";
$DB_PASS = "";

// 1. Khởi tạo kết nối bằng mysqli_connect (hoặc new mysqli)
$conn = mysqli_connect($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);

// Kiểm tra lỗi kết nối
if (!$conn) {
    die("Kết nối CSDL thất bại: " . mysqli_connect_error());
}

// Cấu hình bảng mã utf8mb4 để hiển thị tiếng Việt có dấu
mysqli_set_charset($conn, "utf8mb4");

// Hàm lấy đối tượng kết nối mysqli dùng chung
if (!function_exists('getDBConnection')) {
    function getDBConnection() {
        global $conn;
        return $conn;
    }
}
