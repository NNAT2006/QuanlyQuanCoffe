<?php
require_once __DIR__ . '/includes/auth.php';
$cus = currentCustomer();
$list = [];
if ($cus) {
    require_once __DIR__ . '/includes/models/Donhang.php';
    $DH = new Donhang(Database::getInstance()->mysqli());
    $list = $DH->byUser($cus['id']);
    $badgeClass = ['cho' => 'wait', 'phache' => '', 'hoanthanh' => 'done', 'dahuy' => 'cancel'];
}

$pageTitleFull = 'Đơn hàng | Góc Phố Cà Phê';
$activeNav = 'orders';
require __DIR__ . '/includes/site_header.php';
?>
<main class="container">
<?php if ($cus): ?>
  <div class="profile-layout">
    <aside class="profile-card">
      <div class="profile-top"><div class="avatar"><?php echo e(mb_substr($cus['hoten'], 0, 1)); ?></div><b><?php echo e($cus['hoten']); ?></b><p class="muted">Thành viên</p></div>
      <nav class="side-menu">
        <a href="profile.php">Thông tin cá nhân</a>
        <a href="orders.php" class="active">Đơn hàng</a>
        <a href="my-bookings.php">Lịch sử đặt bàn</a>
        <a href="menu.php">Xem thực đơn</a>
        <a href="logout.php" class="logout">Đăng xuất</a>
      </nav>
    </aside>
    <section class="panel">
      <h2>Đơn hàng của bạn</h2>
      <?php if (empty($list)): ?>
        <p class="muted">Bạn chưa có đơn hàng nào. <a href="menu.php">Đặt món ngay</a>.</p>
      <?php else: ?>
        <div class="table-wrap"><table>
          <thead><tr><th>Mã đơn</th><th>Thời gian</th><th class="num">Tổng tiền</th><th>Trạng thái</th><th></th></tr></thead>
          <tbody>
          <?php foreach ($list as $d): ?>
            <tr>
              <td><b>#<?php echo (int)$d['id_donhang']; ?></b></td>
              <td><?php echo date('H:i d/m/Y', strtotime($d['ngaydat'])); ?></td>
              <td class="num"><?php echo formatTien($d['tongtien']); ?></td>
              <td><span class="badge <?php echo $badgeClass[$d['trangthai']] ?? ''; ?>"><?php echo e(TRANGTHAI_DON[$d['trangthai']][0]); ?></span></td>
              <td><a class="btn btn-outline btn-sm" href="order-edit.php?id=<?php echo (int)$d['id_donhang']; ?>&sdt=<?php echo urlencode($d['sdt']); ?>">Xem</a></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table></div>
      <?php endif; ?>
    </section>
  </div>
<?php else: ?>
  <div class="page-title"><h1>Tra cứu đơn hàng</h1><p>Nhập mã đơn và số điện thoại đã dùng khi đặt hàng để xem tiến độ. <a href="login.php">Đăng nhập</a> để xem toàn bộ lịch sử tự động.</p></div>
  <form class="panel" style="max-width:480px" action="order-edit.php" method="get">
    <div class="field"><label for="id">Mã đơn hàng</label><input type="number" id="id" name="id" placeholder="Ví dụ: 38" required></div>
    <div class="field"><label for="sdt">Số điện thoại</label><input type="tel" id="sdt" name="sdt" placeholder="0901234567" required></div>
    <button class="btn btn-primary btn-block" type="submit">Tra cứu</button>
  </form>
<?php endif; ?>
</main>
<?php require __DIR__ . '/includes/site_footer.php'; ?>
