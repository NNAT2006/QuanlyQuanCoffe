<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/models/Ban.php';
requireLogin();
requirePost();
$db = Database::getInstance()->mysqli();
$B = new Ban($db);
$id = (int)($_POST['id'] ?? 0);
$tt = $_POST['trangthai'] ?? '';
$ban = $B->find($id);

if (!$ban || !in_array($tt, ['trong', 'cokhach'], true)) {
    setFlash('danger', 'Dữ liệu không hợp lệ.');
} elseif ($tt === 'trong' && $B->conDonDangXuLy($id)) {
    setFlash('warning', $ban['tenban'] . ' còn đơn hàng chưa hoàn thành. Hãy xử lý đơn trước.');
} else {
    $B->setTrangthai($id, $tt);
    setFlash('success', $ban['tenban'] . ' đã chuyển sang "' . ($tt === 'trong' ? 'Trống' : 'Có khách') . '".');
}
redirect('admin-tables.php');
