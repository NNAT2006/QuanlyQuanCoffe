<?php
// Phần đầu trang dùng chung cho khu vực khách hàng.
// Biến cần khai báo trước khi include (không bắt buộc):
//   $pageTitleFull : tiêu đề thẻ <title>
//   $activeNav     : mã mục nav đang chọn ('home'|'menu'|'booking'|'search'|'orders')
if (session_status() === PHP_SESSION_NONE) { session_start(); }
$activeNav = $activeNav ?? '';
$__customer = $_SESSION['customer'] ?? null;
$cartCount = isset($_SESSION['cart']) ? array_sum(array_column($_SESSION['cart'], 'soluong')) : 0;
?><!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?php echo htmlspecialchars($pageTitleFull ?? 'Góc Phố Cà Phê', ENT_QUOTES, 'UTF-8'); ?></title>
  <link rel="icon" type="image/png" href="assets/images/favicon.png">
  <link rel="preconnect" href="https://fonts.googleapis.com"><link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
<header class="site-header">
  <div class="container">
    <a href="index.php" class="logo">
      <img src="assets/images/logo.png" alt="Logo Góc Phố Cà Phê" class="logo-img">
      <span>Góc Phố <b>Cà Phê</b></span>
    </a>
    <nav class="main-nav">
      <a href="index.php" class="<?php echo $activeNav === 'home' ? 'active' : ''; ?>">Trang chủ</a>
      <a href="categories.php" class="<?php echo $activeNav === 'categories' ? 'active' : ''; ?>">Danh mục</a>
      <a href="menu.php" class="<?php echo $activeNav === 'menu' ? 'active' : ''; ?>">Thực đơn</a>
      <a href="booking.php" class="<?php echo $activeNav === 'booking' ? 'active' : ''; ?>">Đặt bàn</a>
      <a href="search.php" class="<?php echo $activeNav === 'search' ? 'active' : ''; ?>">Tìm kiếm</a>
      <a href="orders.php" class="<?php echo $activeNav === 'orders' ? 'active' : ''; ?>">Tra cứu đơn</a>
    </nav>
    <div class="header-actions">
      <a href="cart.php" class="<?php echo $activeNav === 'cart' ? 'active' : ''; ?>">Giỏ hàng (<b><?php echo $cartCount; ?></b>)</a>
      <?php if ($__customer): ?>
        <a href="profile.php">Xin chào, <?php echo htmlspecialchars($__customer['hoten'], ENT_QUOTES, 'UTF-8'); ?></a>
      <?php else: ?>
        <a href="profile.php">Tài khoản</a>
        <a href="login.php" class="btn btn-primary btn-sm">Đăng nhập</a>
      <?php endif; ?>
    </div>
  </div>
</header>
