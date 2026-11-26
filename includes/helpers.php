<?php
// File chứa các hàm tiện ích dùng chung cho toàn bộ hệ thống

// Hàm escape HTML để chống tấn công XSS khi in dữ liệu ra trang
function e($s) {
    // Ép về chuỗi rồi mã hóa các ký tự đặc biệt (nháy đơn, nháy kép, <, >, &)
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

// Hàm định dạng số tiền theo kiểu Việt Nam: 45000 -> "45.000 đ"
function formatTien($v) {
    return number_format((float)$v, 0, ',', '.') . ' đ';
}

// Danh sách trạng thái đơn hàng: mã trạng thái => [tên hiển thị, màu badge Bootstrap]
const TRANGTHAI_DON = [
    'cho'       => ['Chờ xử lý',    'warning'],   // Đơn mới tạo, chưa ai tiếp nhận
    'phache'    => ['Đang pha chế', 'info'],      // Nhân viên đã tiếp nhận và đang làm
    'hoanthanh' => ['Hoàn thành',   'success'],   // Đã phục vụ/giao và thanh toán xong
    'dahuy'     => ['Đã hủy',       'secondary'], // Đơn bị hủy
];

// Luồng chuyển trạng thái hợp lệ: trạng thái hiện tại => các trạng thái được phép chuyển tới
const CHUYEN_TRANGTHAI = [
    'cho'       => ['phache', 'dahuy'],
    'phache'    => ['hoanthanh', 'dahuy'],
    'hoanthanh' => [], // Trạng thái cuối, không đổi được nữa
    'dahuy'     => [], // Trạng thái cuối, không đổi được nữa
];

// Hình thức đặt hàng: mã => tên hiển thị
const HINHTHUC_DON = [
    'taiquan' => 'Tại quán',
    'giaohang' => 'Giao hàng',
];

// Trả về HTML badge (nhãn màu) của một trạng thái đơn hàng
function badgeTrangThai($tt) {
    // Nếu mã trạng thái không có trong danh sách thì dùng nhãn mặc định
    $info = TRANGTHAI_DON[$tt] ?? [$tt, 'dark'];
    return '<span class="badge text-bg-' . e($info[1]) . '">' . e($info[0]) . '</span>';
}

// Lưu thông báo (flash message) vào session để hiển thị ở lần tải trang kế tiếp
function setFlash($type, $msg) {
    $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
}

// Lấy thông báo flash ra (và xóa khỏi session để chỉ hiển thị một lần)
function getFlash() {
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $f;
    }
    return null;
}

// Chuyển hướng sang trang khác rồi dừng script
function redirect($url) {
    header('Location: ' . $url);
    exit;
}

// Xử lý upload ảnh đồ uống: kiểm tra định dạng, dung lượng rồi lưu vào thư mục uploads/
// Trả về mảng: ['ok'=>true,'path'=>'uploads/xxx.jpg'] hoặc ['ok'=>false,'error'=>'...']
function luuAnhUpload($file) {
    // Nếu không có file nào được chọn thì coi như không có ảnh mới (không phải lỗi)
    if (empty($file['name'])) {
        return ['ok' => true, 'path' => null];
    }
    // Kiểm tra lỗi upload của PHP
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'Tải ảnh lên thất bại, vui lòng thử lại.'];
    }
    // Giới hạn dung lượng tối đa 2MB
    if ($file['size'] > 2 * 1024 * 1024) {
        return ['ok' => false, 'error' => 'Ảnh vượt quá dung lượng cho phép (tối đa 2MB).'];
    }
    // Xác định định dạng thật của file dựa vào nội dung (không tin vào tên file người dùng gửi)
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    // Chỉ chấp nhận các định dạng ảnh phổ biến
    $allow = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
    if (!isset($allow[$mime])) {
        return ['ok' => false, 'error' => 'Chỉ chấp nhận ảnh JPG, PNG, WEBP hoặc GIF.'];
    }
    // Thư mục lưu ảnh (tạo mới nếu chưa tồn tại)
    $dest = __DIR__ . '/../uploads/';
    if (!is_dir($dest)) mkdir($dest, 0755, true);
    // Đặt tên file ngẫu nhiên để tránh trùng tên và tránh tên file nguy hiểm
    $fn = 'dr_' . bin2hex(random_bytes(8)) . '.' . $allow[$mime];
    // Di chuyển file từ thư mục tạm sang thư mục uploads
    if (!move_uploaded_file($file['tmp_name'], $dest . $fn)) {
        return ['ok' => false, 'error' => 'Không thể lưu ảnh lên máy chủ.'];
    }
    return ['ok' => true, 'path' => 'uploads/' . $fn];
}

// Xóa file ảnh cũ trong thư mục uploads/ (chỉ xóa file do người dùng tải lên, không đụng ảnh mẫu)
function xoaAnh($path) {
    if ($path && strpos($path, 'uploads/') === 0) {
        $full = __DIR__ . '/../' . $path;
        if (is_file($full)) @unlink($full);
    }
}
