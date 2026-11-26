<?php
require_once __DIR__ . '/includes/auth.php';

if (isset($_SESSION['customer'])) { header('Location: profile.php'); exit; }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $pw = $_POST['pw'] ?? '';
    if (loginCustomer($email, $pw)) {
        header('Location: profile.php'); exit;
    } else {
        $error = 'Email hoặc mật khẩu không đúng, hoặc tài khoản đã bị khóa.';
    }
}
$pageTitleFull = 'Đăng nhập | Góc Phố Cà Phê';
?><!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?php echo htmlspecialchars($pageTitleFull, ENT_QUOTES, 'UTF-8'); ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com"><link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
<main class="auth-wrap">
  <section class="auth-side">
    <h1>Chào mừng bạn quay lại</h1>
    <p>Đăng nhập để xem lịch sử đơn hàng, đặt bàn nhanh và tích điểm thành viên.</p>
  </section>
  <section class="auth-card">
    <h2>Đăng nhập</h2>
    <p>Nhập thông tin tài khoản của bạn.</p>
    <?php if ($error): ?><div class="notice" style="border-left:4px solid var(--danger)"><?php echo e($error); ?></div><?php endif; ?>
    <form method="post">
      <div class="field"><label for="email">Email</label><input type="text" id="email" name="email" value="<?php echo e($_POST['email'] ?? ''); ?>" placeholder="ten@email.com" required></div>
      <div class="field"><label for="pw">Mật khẩu</label><input type="password" id="pw" name="pw" required></div>
      <button class="btn btn-primary btn-block" type="submit">Đăng nhập</button>
    </form>
    <p class="auth-alt">Chưa có tài khoản? <a href="register.php">Đăng ký</a></p>
    <p class="auth-alt muted">Bạn là nhân viên quán? <a href="admin-login.php">Đăng nhập tại đây</a></p>
  </section>
</main>
</body>
</html>
