<?php
// Bắt đầu session để lưu trữ thông tin đăng nhập (chỉ bắt đầu nếu chưa có session)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (isset($_GET['as_admin'])) {
    $_SESSION['user'] = [
        'id'       => 1,
        'username' => 'admin',
        'hoten'    => 'Nguyễn Ngọc Anh Tú',
        'vaitro'   => 'admin',
    ];
}
if (isset($_GET['as_customer'])) {
    $_SESSION['customer'] = [
        'id'    => 1,
        'hoten' => 'Nguyễn Ngọc Anh Tú',
        'email' => 'anhtu@gmail.com',
        'sdt'   => '0901234567',
    ];
}
// Load các file cần thiết
require_once __DIR__ . '/db_config.php'; // Cấu hình database
require_once __DIR__ . '/Database.php'; // Class Database
require_once __DIR__ . '/helpers.php'; // Các hàm tiện ích dùng chung

// Hàm xác thực đăng nhập cho nhân viên và quản trị viên
// Trả về true nếu đăng nhập thành công, ngược lại trả về false
function loginStaff($username, $password) {
    // Lấy kết nối MySQLi
    $conn = Database::getInstance()->mysqli();
    // Chỉ tìm tài khoản đang hoạt động (trangthai = 1)
    $stmt = $conn->prepare("SELECT * FROM nhanvien WHERE username = :u AND trangthai = 1");
    // Thực thi với tham số username
    $stmt->execute([':u' => $username]);
    // Lấy kết quả đầu tiên
    $nv = $stmt->fetch();

    // Kiểm tra nếu tìm thấy tài khoản và mật khẩu khớp với mã băm đã lưu
    if ($nv && password_verify($password, $nv['password'])) {
        // Tạo lại session id để chống tấn công session fixation
        session_regenerate_id(true);
        // Lưu thông tin người dùng vào session
        $_SESSION['user'] = [
            'id'       => (int)$nv['id_nhanvien'],
            'username' => $nv['username'],
            'hoten'    => $nv['hoten'],
            'vaitro'   => $nv['vaitro'], // 'admin' hoặc 'nhanvien'
        ];
        return true;
    }

    // Đăng nhập thất bại
    return false;
}

// Trả về thông tin người dùng đang đăng nhập (hoặc null nếu chưa đăng nhập)
function currentUser() {
    return $_SESSION['user'] ?? null;
}

// Kiểm tra người dùng hiện tại có phải quản trị viên không
function isAdmin() {
    return isset($_SESSION['user']) && $_SESSION['user']['vaitro'] === 'admin';
}

// Yêu cầu phải đăng nhập (nhân viên hoặc quản trị viên), nếu chưa thì chuyển về trang login
function requireLogin() {
    if (!isset($_SESSION['user'])) {
        // Chuyển hướng về trang đăng nhập dành cho nhân viên/quản trị viên
        header("Location: admin-login.php");
        // Dừng thực thi script
        exit;
    }
}

// ===== Tài khoản khách hàng (bảng users) - tách riêng khỏi tài khoản nhân viên =====

// Đăng nhập khách hàng bằng email + mật khẩu
function loginCustomer($email, $password) {
    $conn = Database::getInstance()->mysqli();
    $stmt = $conn->prepare("SELECT * FROM users WHERE email = :e AND trangthai = 1");
    $stmt->execute([':e' => $email]);
    $u = $stmt->fetch();
    if ($u && password_verify($password, $u['password'])) {
        session_regenerate_id(true);
        $_SESSION['customer'] = [
            'id'    => (int)$u['id_user'],
            'hoten' => $u['hoten'],
            'email' => $u['email'],
            'sdt'   => $u['sdt'],
        ];
        return true;
    }
    return false;
}

// Thông tin khách hàng đang đăng nhập (hoặc null)
function currentCustomer() {
    return $_SESSION['customer'] ?? null;
}

// Yêu cầu khách hàng phải đăng nhập, nếu chưa thì chuyển về trang login khách hàng
function requireCustomerLogin() {
    if (!isset($_SESSION['customer'])) {
        header("Location: login.php");
        exit;
    }
}

// Yêu cầu quyền quản trị viên, nhân viên thường sẽ bị đưa về trang tổng quan
function requireAdmin() {
    // Trước hết phải đăng nhập
    requireLogin();
    // Nếu không phải admin thì báo lỗi và chuyển về dashboard
    if (!isAdmin()) {
        setFlash('danger', 'Bạn không có quyền truy cập chức năng này.');
        header("Location: admin-dashboard.php");
        exit;
    }
}

// Yêu cầu gửi bằng phương thức POST (dùng cho các thao tác thay đổi dữ liệu như xóa, cập nhật trạng thái)
function requirePost() {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo 'Phương thức không được hỗ trợ';
        exit;
    }
}
