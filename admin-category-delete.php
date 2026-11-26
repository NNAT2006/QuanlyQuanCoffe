<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/models/Loaidouong.php';
requireAdmin();
requirePost();
$db = Database::getInstance()->mysqli();
$L = new Loaidouong($db);
$id = (int)($_POST['id'] ?? 0);
$data = $L->find($id);

if (!$data) {
    setFlash('danger', 'Không tìm thấy loại đồ uống.');
} elseif ($L->countDouong($id) > 0) {
    setFlash('warning', 'Loại "' . $data['tenloai'] . '" đang có món, hãy chuyển các món sang loại khác trước khi xóa.');
} else {
    $L->delete($id);
    setFlash('success', 'Đã xóa loại "' . $data['tenloai'] . '".');
}
redirect('admin-categories.php');
