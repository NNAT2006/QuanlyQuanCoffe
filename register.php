<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/models/User.php';

if (isset($_SESSION['customer'])) { header('Location: profile.php'); exit; }

$db = Database::getInstance()->mysqli();
$U = new User($db);
$error = '';
$form = ['hoten' => '', 'email' => '', 'sdt' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form['hoten'] = trim($_POST['name'] ?? '');
    $form['email'] = trim($_POST['mail'] ?? '');
    $form['sdt'] = trim($_POST['tel'] ?? '');
    $pw1 = $_POST['pw1'] ?? '';
    $pw2 = $_POST['pw2'] ?? '';

    if ($form['hoten'] === '') {
        $error = 'Vui lòng nhập họ và tên.';
    } elseif (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
        $error = 'Email không hợp lệ.';
    } elseif (strlen($pw1) < 6) {
        $error = 'Mật khẩu phải có ít nhất 6 ký tự.';
    } elseif ($pw1 !== $pw2) {
        $error = 'Mật khẩu nhập lại không khớp.';
    } elseif (empty($_POST['agree'])) {
        $error = 'Vui lòng đồng ý với điều khoản sử dụng.';
    } elseif ($U->emailExists($form['email'])) {
        $error = 'Email này đã được đăng ký.';
    } else {
        $id = $U->create($form['hoten'], $form['email'], $form['sdt'] !== '' ? $form['sdt'] : null, $pw1);
        session_regenerate_id(true);
        $_SESSION['customer'] = ['id' => (int)$id, 'hoten' => $form['hoten'], 'email' => $form['email'], 'sdt' => $form['sdt']];
        header('Location: profile.php'); exit;
    }
}
$pageTitleFull = 'Đăng ký | Góc Phố Cà Phê';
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
    <h1>Tạo tài khoản thành viên</h1>
    <p>Lưu thông tin để đặt món và đặt bàn nhanh hơn ở những lần sau.</p>
  </section>
  <section class="auth-card">
    <h2>Đăng ký</h2>
    <p>Chỉ mất một phút.</p>
    <?php if ($error): ?><div class="notice" style="border-left:4px solid var(--danger)"><?php echo e($error); ?></div><?php endif; ?>
    <form method="post">
      <div class="field"><label for="name">Họ và tên</label><input type="text" id="name" name="name" value="<?php echo e($form['hoten']); ?>" required></div>
      <div class="field"><label for="mail">Email</label><input type="email" id="mail" name="mail" value="<?php echo e($form['email']); ?>" required></div>
      <div class="field"><label for="tel">Số điện thoại</label><input type="tel" id="tel" name="tel" value="<?php echo e($form['sdt']); ?>"></div>
      <div class="row-2">
        <div class="field"><label for="pw1">Mật khẩu</label><input type="password" id="pw1" name="pw1" minlength="6" required></div>
        <div class="field"><label for="pw2">Nhập lại mật khẩu</label><input type="password" id="pw2" name="pw2" minlength="6" required></div>
      </div>
      <label class="check"><input type="checkbox" name="agree" value="1"> Tôi đồng ý với điều khoản sử dụng</label>
      <button class="btn btn-primary btn-block" type="submit" style="margin-top:14px">Tạo tài khoản</button>
    </form>
    <p class="auth-alt">Đã có tài khoản? <a href="login.php">Đăng nhập</a></p>
  </section>
</main>
</body>
</html>
