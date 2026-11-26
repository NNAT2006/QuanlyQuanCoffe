<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/models/User.php';
requireCustomerLogin();

$db = Database::getInstance()->mysqli();
$U = new User($db);
$cus = currentCustomer();
$data = $U->find($cus['id']);
$error = ''; $ok = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['save_info'])) {
        $hoten = trim($_POST['hoten'] ?? '');
        $sdt = trim($_POST['sdt'] ?? '');
        if ($hoten === '') {
            $error = 'Vui lòng nhập họ tên.';
        } else {
            $U->updateProfile($cus['id'], $hoten, $sdt !== '' ? $sdt : null);
            $_SESSION['customer']['hoten'] = $hoten;
            $_SESSION['customer']['sdt'] = $sdt;
            $data = $U->find($cus['id']);
            $ok = 'Đã lưu thông tin cá nhân.';
        }
    } elseif (isset($_POST['change_pw'])) {
        $cur = $_POST['cur_pw'] ?? '';
        $new1 = $_POST['new_pw1'] ?? '';
        $new2 = $_POST['new_pw2'] ?? '';
        if (!password_verify($cur, $data['password'])) {
            $error = 'Mật khẩu hiện tại không đúng.';
        } elseif (strlen($new1) < 6) {
            $error = 'Mật khẩu mới phải có ít nhất 6 ký tự.';
        } elseif ($new1 !== $new2) {
            $error = 'Mật khẩu nhập lại không khớp.';
        } else {
            $U->updatePassword($cus['id'], $new1);
            $ok = 'Đã đổi mật khẩu thành công.';
        }
    }
}

$pageTitleFull = 'Tài khoản | Góc Phố Cà Phê';
$activeNav = '';
require __DIR__ . '/includes/site_header.php';
?>
<main class="container">
  <div class="profile-layout">
    <aside class="profile-card">
      <div class="profile-top"><div class="avatar"><?php echo e(mb_substr($data['hoten'], 0, 1)); ?></div><b><?php echo e($data['hoten']); ?></b><p class="muted">Thành viên</p></div>
      <nav class="side-menu">
        <a href="profile.php" class="active">Thông tin cá nhân</a>
        <a href="orders.php">Đơn hàng</a>
        <a href="my-bookings.php">Lịch sử đặt bàn</a>
        <a href="menu.php">Xem thực đơn</a>
        <a href="logout.php" class="logout">Đăng xuất</a>
      </nav>
    </aside>
    <section class="panel">
      <h2>Thông tin cá nhân</h2>
      <?php if ($error): ?><div class="notice" style="border-left:4px solid var(--danger)"><?php echo e($error); ?></div><?php endif; ?>
      <?php if ($ok): ?><div class="notice" style="border-left:4px solid var(--ok)"><?php echo e($ok); ?></div><?php endif; ?>
      <form method="post">
        <div class="row-2">
          <div class="field"><label for="hoten">Họ tên</label><input type="text" id="hoten" name="hoten" value="<?php echo e($data['hoten']); ?>" required></div>
          <div class="field"><label for="sdt">Số điện thoại</label><input type="tel" id="sdt" name="sdt" value="<?php echo e($data['sdt']); ?>"></div>
        </div>
        <div class="field"><label>Email</label><input type="email" value="<?php echo e($data['email']); ?>" disabled></div>
        <button class="btn btn-primary" type="submit" name="save_info" value="1">Lưu thay đổi</button>
      </form>

      <h2 style="margin-top:28px">Đổi mật khẩu</h2>
      <form method="post">
        <div class="field"><label for="cur_pw">Mật khẩu hiện tại</label><input type="password" id="cur_pw" name="cur_pw" required></div>
        <div class="row-2">
          <div class="field"><label for="new_pw1">Mật khẩu mới</label><input type="password" id="new_pw1" name="new_pw1" minlength="6" required></div>
          <div class="field"><label for="new_pw2">Nhập lại mật khẩu mới</label><input type="password" id="new_pw2" name="new_pw2" minlength="6" required></div>
        </div>
        <button class="btn btn-outline" type="submit" name="change_pw" value="1">Đổi mật khẩu</button>
      </form>
    </section>
  </div>
</main>
<?php require __DIR__ . '/includes/site_footer.php'; ?>
