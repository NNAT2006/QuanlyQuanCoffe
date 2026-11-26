<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/models/Donhang.php';
requireLogin();
requirePost();
$db = Database::getInstance()->mysqli();
$DH = new Donhang($db);
$idDonhang = (int)($_POST['id_donhang'] ?? 0);
$action = $_POST['action'] ?? '';

try {
    if ($action === 'add') {
        $tong = $DH->themMon($idDonhang, (int)($_POST['id_douong'] ?? 0), (int)($_POST['soluong'] ?? 0));
        setFlash('success', 'Đã thêm món. Tổng tiền mới: ' . formatTien($tong) . '.');
    } elseif ($action === 'update') {
        $tong = $DH->suaSoLuongMon($idDonhang, (int)($_POST['id_chitiet'] ?? 0), (int)($_POST['soluong'] ?? 0));
        setFlash('success', 'Đã cập nhật số lượng. Tổng tiền mới: ' . formatTien($tong) . '.');
    } elseif ($action === 'delete') {
        $tong = $DH->xoaMon($idDonhang, (int)($_POST['id_chitiet'] ?? 0));
        setFlash('success', 'Đã xóa món. Tổng tiền mới: ' . formatTien($tong) . '.');
    } else {
        setFlash('danger', 'Thao tác không hợp lệ.');
    }
} catch (RuntimeException $ex) {
    setFlash('danger', $ex->getMessage());
}
redirect('admin-order-view.php?id=' . $idDonhang);
