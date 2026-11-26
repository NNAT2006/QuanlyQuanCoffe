<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/models/Douong.php';
requireAdmin();
requirePost();
$db = Database::getInstance()->mysqli();
$D = new Douong($db);
$id = (int)($_POST['id'] ?? 0);
$data = $D->find($id);

if (!$data) {
    setFlash('danger', 'Không tìm thấy món.');
} elseif ($D->daCoTrongDonHang($id)) {
    setFlash('warning', 'Món "' . $data['ten'] . '" đã có trong đơn hàng nên không thể xóa. Hãy chuyển sang "Ngừng bán".');
} else {
    $D->delete($id);
    xoaAnh($data['hinh_anh']);
    setFlash('success', 'Đã xóa món "' . $data['ten'] . '".');
}
redirect('admin-products.php');
