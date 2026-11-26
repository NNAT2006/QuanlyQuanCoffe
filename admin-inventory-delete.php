<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/models/Nguyenlieu.php';
requireAdmin();
requirePost();
$db = Database::getInstance()->mysqli();
$NL = new Nguyenlieu($db);
$id = (int)($_POST['id'] ?? 0);
$data = $NL->find($id);
if (!$data) {
    setFlash('danger', 'Không tìm thấy nguyên liệu.');
} else {
    $stmCheck = $db->prepare('SELECT COUNT(*) FROM kho_phieu WHERE id_nl = :id');
    $stmCheck->execute([':id' => $id]);
    if ((int)$stmCheck->fetchColumn() > 0) {
        setFlash('warning', '"' . $data['ten'] . '" đã có phiếu nhập/xuất nên không thể xóa (sẽ mất lịch sử kho).');
    } else {
        $NL->delete($id);
        setFlash('success', 'Đã xóa "' . $data['ten'] . '".');
    }
}
redirect('admin-inventory.php?tab=tonkho');
