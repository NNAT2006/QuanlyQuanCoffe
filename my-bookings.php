<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/models/Datban.php';
requireCustomerLogin();

$db = Database::getInstance()->mysqli();
$DB = new Datban($db);
$cus = currentCustomer();
$list = $DB->byUser($cus['id']);

$pageTitleFull = 'Lịch sử đặt bàn | Góc Phố Cà Phê';
require __DIR__ . '/includes/site_header.php';
?>
<main class="container">
  <div class="profile-layout">
    <aside class="profile-card">
      <div class="profile-top"><div class="avatar"><?php echo e(mb_substr($cus['hoten'], 0, 1)); ?></div><b><?php echo e($cus['hoten']); ?></b><p class="muted">Thành viên</p></div>
      <nav class="side-menu">
        <a href="profile.php">Thông tin cá nhân</a>
        <a href="orders.php">Đơn hàng</a>
        <a href="my-bookings.php" class="active">Lịch sử đặt bàn</a>
        <a href="menu.php">Xem thực đơn</a>
        <a href="logout.php" class="logout">Đăng xuất</a>
      </nav>
    </aside>
    <section class="panel">
      <h2>Lịch sử đặt bàn</h2>
      <?php if (empty($list)): ?>
        <p class="muted">Bạn chưa đặt bàn lần nào. <a href="booking.php">Đặt bàn ngay</a>.</p>
      <?php else: ?>
        <div class="table-wrap"><table>
          <thead><tr><th>Ngày giờ</th><th>Số khách</th><th>Khu vực</th><th>Bàn</th><th>Trạng thái</th></tr></thead>
          <tbody>
          <?php foreach ($list as $b): $info = Datban::TRANGTHAI[$b['trangthai']]; ?>
            <tr>
              <td><?php echo date('H:i d/m/Y', strtotime($b['ngay'] . ' ' . $b['gio'])); ?></td>
              <td><?php echo (int)$b['soluong_khach']; ?></td>
              <td><?php echo ['trongnha' => 'Trong nhà', 'sanvuon' => 'Sân vườn', 'phongnhom' => 'Phòng nhóm'][$b['khuvuc']]; ?></td>
              <td><?php echo $b['tenban'] ? e($b['tenban']) : '—'; ?></td>
              <td><span class="badge <?php echo $info[1]; ?>"><?php echo e($info[0]); ?></span></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table></div>
      <?php endif; ?>
    </section>
  </div>
</main>
<?php require __DIR__ . '/includes/site_footer.php'; ?>
