<?php
// Layout dùng chung cho các trang quản trị.
// Biến cần khai báo trước khi include: $pageTitleAdmin (tiêu đề <h1>), $activeAdmin (mã mục sidebar)
require_once __DIR__ . '/auth.php';
requireLogin();
$user = currentUser();
$flash = getFlash();
$activeAdmin = $activeAdmin ?? '';

// Danh sách mục menu: [đường dẫn, biểu tượng, tên, mã mục, chỉ admin?]
$menuAdmin = [
    ['admin-dashboard.php',  '📊', 'Tổng quan',           'dashboard', false],
    ['admin-orders.php',     '🧾', 'Quản lý đơn hàng',    'orders',    false],
    ['admin-order-add.php',  '➕', 'Tạo đơn tại quán',    'order_add', false],
    ['admin-tables.php',     '🪑', 'Quản lý bàn',         'tables',    false],
    ['admin-products.php',   '☕', 'Quản lý món',         'products',  false],
    ['admin-categories.php', '🏷️', 'Loại đồ uống',        'categories',true],
    ['admin-bookings.php',   '📅', 'Đặt bàn giữ chỗ',     'bookings',  false],
    ['admin-inventory.php',  '🧺', 'Kho nguyên liệu',     'inventory', false],
    ['admin-reports.php',    '📈', 'Báo cáo doanh thu',   'reports',   true],
    ['admin-users.php',      '👥', 'Quản lý người dùng',  'users',     true],
];
?><!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Admin - <?php echo htmlspecialchars($pageTitleAdmin ?? 'Quản trị', ENT_QUOTES, 'UTF-8'); ?> | Góc Phố Cà Phê</title>
  <link rel="icon" type="image/png" href="assets/images/favicon.png">
  <link rel="preconnect" href="https://fonts.googleapis.com"><link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
<div class="admin-shell">
  <aside class="sidebar">
    <a href="admin-dashboard.php" class="logo">
      <img src="assets/images/logo.png" alt="Logo Góc Phố Cà Phê" class="admin-logo-img">
      <span>Góc Phố <b>Admin</b></span>
    </a>
    <?php foreach ($menuAdmin as $m): if ($m[4] && !isAdmin()) continue; ?>
      <a href="<?php echo $m[0]; ?>" class="<?php echo $activeAdmin === $m[3] ? 'active' : ''; ?>"><?php echo $m[1] . ' ' . e($m[2]); ?></a>
    <?php endforeach; ?>
    <p class="group">Hệ thống</p>
    <a href="index.php" target="_blank">Xem website</a>
    <a href="admin-logout.php">Đăng xuất</a>
  </aside>
  <div class="admin-main">
    <header class="topbar">
      <form action="admin-products.php" method="get"><input type="search" name="q" placeholder="Tìm theo tên món..." aria-label="Tìm theo tên món" style="width:280px"></form>
      <div class="who">
        <div class="avatar"><?php echo e(mb_substr($user['hoten'], 0, 1)); ?></div>
        <span><?php echo e($user['hoten']); ?> · <?php echo $user['vaitro'] === 'admin' ? 'Quản trị viên' : 'Nhân viên'; ?></span>
      </div>
    </header>
    <main class="admin-content">
      <h1><?php echo e($pageTitleAdmin ?? ''); ?></h1>
      <?php if ($flash): $c = $flash['type'] === 'danger' ? 'var(--danger)' : ($flash['type'] === 'success' ? 'var(--ok)' : 'var(--amber)'); ?>
        <div class="notice" style="border-left:4px solid <?php echo $c; ?>"><?php echo e($flash['msg']); ?></div>
      <?php endif; ?>
