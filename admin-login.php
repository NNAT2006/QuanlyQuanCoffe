<?php
require_once __DIR__ . '/includes/auth.php';

// Nếu đã đăng nhập rồi thì vào thẳng trang quản trị
if (isset($_SESSION['user'])) { header('Location: admin-dashboard.php'); exit; }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $u = trim($_POST['username'] ?? '');
    $p = $_POST['password'] ?? '';
    if (loginStaff($u, $p)) {
        header('Location: admin-dashboard.php'); exit;
    } else {
        $error = 'Tên đăng nhập hoặc mật khẩu không đúng, hoặc tài khoản đã bị khóa.';
    }
}
$pageTitleFull = 'Đăng nhập nhân viên | Góc Phố Cà Phê';
?><!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?php echo htmlspecialchars($pageTitleFull, ENT_QUOTES, 'UTF-8'); ?></title>
  <link rel="icon" type="image/png" href="assets/images/favicon.png">
  <link rel="preconnect" href="https://fonts.googleapis.com"><link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
<main class="auth-wrap">
  <section class="auth-side">
    <h1>Chào mừng quay lại</h1>
    <p>Đăng nhập để quản lý đơn hàng, bàn, thực đơn và xem báo cáo doanh thu của quán.</p>
  </section>
  <section class="auth-card">
    <div style="display:flex;align-items:center;gap:12px;margin-bottom:18px;">
      <img src="assets/images/logo.png" alt="Logo Góc Phố Cà Phê" style="width:42px;height:42px;object-fit:contain;border-radius:8px;background:#fff;padding:2px;box-shadow:0 2px 6px rgba(0,0,0,0.1);">
      <span style="font-size:1.25rem;font-weight:800;color:var(--green)">Góc Phố <b style="color:var(--amber)">Admin</b></span>
    </div>
    <h2>Đăng nhập nhân viên</h2>
    <p>Dành cho nhân viên và quản trị viên quán. Khách hàng không cần đăng nhập để đặt món — dùng mục <a href="orders.php">Tra cứu đơn</a> để theo dõi đơn hàng.</p>
    <?php if ($error): ?><div class="notice" style="border-left:4px solid var(--danger)"><?php echo e($error); ?></div><?php endif; ?>
    <form method="post" autocomplete="off">
      <div class="field"><label for="username">Tên đăng nhập</label><input type="text" id="username" name="username" value="<?php echo e($_POST['username'] ?? ''); ?>" required></div>
      <div class="field"><label for="password">Mật khẩu</label><input type="password" id="password" name="password" required></div>
      <button class="btn btn-primary btn-block" type="submit">Đăng nhập</button>
    </form>
    <p class="auth-alt muted">Tài khoản mẫu: <b>admin</b> / <b>123456</b> (quản trị viên), <b>nhanvien1</b> / <b>123456</b> (nhân viên)</p>
    <p class="auth-alt"><a href="index.php">← Quay lại trang chủ</a></p>
  </section>
</main>
</body>
</html>
