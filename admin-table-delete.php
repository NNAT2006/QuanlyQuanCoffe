<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/models/Ban.php';
requireAdmin();
requirePost();
$db = Database::getInstance()->mysqli();
$B = new Ban($db);
$id = (int)($_POST['id'] ?? 0);
$data = $B->find($id);

if (!$data) {
    setFlash('danger', 'Không tìm thấy bàn.');
} elseif ($B->countDonhang($id) > 0) {
    setFlash('warning', $data['tenban'] . ' đã có lịch sử đơn hàng nên không thể xóa.');
} else {
    $B->delete($id);
    setFlash('success', 'Đã xóa ' . $data['tenban'] . '.');
}
redirect('admin-tables.php');
