<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/models/Nhacungcap.php';
require_once __DIR__ . '/includes/models/Nguyenlieu.php';
requireAdmin();
requirePost();
$db = Database::getInstance()->mysqli();
$NCC = new Nhacungcap($db);
$NL = new Nguyenlieu($db);

$id = (int)($_POST['id'] ?? 0);
$data = $NCC->find($id);
if (!$data) {
    setFlash('danger', 'Không tìm thấy nhà cung cấp.');
} else {
    // Kiểm tra ràng buộc khóa ngoại trước khi xóa
    $countNL = $NL->countBySupplier($id);
    if ($countNL > 0) {
        setFlash('warning', '"' . $data['ten'] . '" đang là nhà cung cấp của ' . $countNL . ' nguyên liệu trong kho nên không thể xóa.');
    } else {
        try {
            $NCC->delete($id);
            setFlash('success', 'Đã xóa nhà cung cấp "' . $data['ten'] . '".');
        } catch (Throwable $e) {
            setFlash('warning', '"' . $data['ten'] . '" đã có phiếu nhập kho nên không thể xóa.');
        }
    }
}
redirect('admin-inventory.php?tab=ncc');
