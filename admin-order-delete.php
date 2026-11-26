<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/models/Donhang.php';
requireAdmin();
requirePost();
$db = Database::getInstance()->mysqli();
$DH = new Donhang($db);
$id = (int)($_POST['id'] ?? 0);
$DH->delete($id);
setFlash('success', 'Đã xóa đơn hàng #' . $id . '.');
redirect('admin-orders.php');
