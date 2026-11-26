<?php
require_once __DIR__ . '/includes/db_config.php';
require_once __DIR__ . '/includes/Database.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/models/Donhang.php';
require_once __DIR__ . '/includes/models/Chitietdonhang.php';

$id = (int)($_GET['id'] ?? 0);
$sdt = trim($_GET['sdt'] ?? '');
$don = null; $ct = []; $loi = '';

if ($id > 0 && $sdt !== '') {
    $db = Database::getInstance()->mysqli();
    $DH = new Donhang($db);
    $found = $DH->find($id);
    // Chỉ trả kết quả khi số điện thoại khớp, để người khác không xem được đơn của người khác
    if (!$found || $found['hinhthuc'] !== 'giaohang' || $found['sdt'] !== $sdt) {
        $loi = 'Không tìm thấy đơn hàng phù hợp với mã đơn và số điện thoại đã nhập.';
    } else {
        $don = $found;
        $ct = (new Chitietdonhang($db))->getByDonhang($id);
    }
} else {
    $loi = 'Vui lòng nhập mã đơn hàng và số điện thoại.';
}

$badgeClass = ['cho' => 'wait', 'phache' => '', 'hoanthanh' => 'done', 'dahuy' => 'cancel'];

$pageTitleFull = 'Chi tiết đơn hàng | Góc Phố Cà Phê';
$activeNav = 'orders';
require __DIR__ . '/includes/site_header.php';
?>
<main class="container">
  <p class="breadcrumb"><a href="orders.php">Tra cứu đơn</a> / <?php echo $don ? 'Đơn #' . (int)$don['id_donhang'] : 'Kết quả'; ?></p>

  <?php if ($loi): ?>
    <div class="page-title"><h1>Không tìm thấy đơn hàng</h1></div>
    <div class="notice" style="border-left:4px solid var(--danger)"><?php echo e($loi); ?></div>
    <p><a class="btn btn-outline" href="orders.php">← Tra cứu lại</a></p>
  <?php else: ?>
    <div class="page-title"><h1>Đơn hàng #<?php echo (int)$don['id_donhang']; ?></h1>
      <p><span class="badge <?php echo $badgeClass[$don['trangthai']] ?? ''; ?>"><?php echo e(TRANGTHAI_DON[$don['trangthai']][0]); ?></span>
      · Đặt lúc <?php echo date('H:i d/m/Y', strtotime($don['ngaydat'])); ?></p>
    </div>
    <div class="cart-layout">
      <div>
        <section class="table-wrap">
          <table>
            <thead><tr><th>Sản phẩm</th><th class="num">Đơn giá</th><th class="num">Số lượng</th><th class="num">Thành tiền</th></tr></thead>
            <tbody>
            <?php foreach ($ct as $r): ?>
              <tr>
                <td><div class="cart-product"><div class="thumb" style="width:64px">☕</div><div><b><?php echo e($r['ten']); ?></b></div></div></td>
                <td class="num"><?php echo formatTien($r['dongia']); ?></td>
                <td class="num"><?php echo (int)$r['soluong']; ?></td>
                <td class="num"><b><?php echo formatTien($r['thanhtien']); ?></b></td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </section>
        <?php if (in_array($don['trangthai'], ['cho', 'phache'], true)): ?>
          <p class="notice" style="margin-top:16px">Đơn của bạn đang được xử lý. Vui lòng gọi hotline 0909 123 456 nếu cần thêm hoặc bớt món.</p>
        <?php endif; ?>
      </div>
      <aside class="panel summary">
        <h3>Thông tin giao hàng</h3>
        <dl class="info-list">
          <dt>Khách hàng</dt><dd><?php echo e($don['hoten_kh']); ?></dd>
          <dt>Điện thoại</dt><dd><?php echo e($don['sdt']); ?></dd>
          <dt>Địa chỉ</dt><dd><?php echo e($don['diachi']); ?></dd>
          <?php if ($don['ghichu']): ?><dt>Ghi chú</dt><dd><?php echo e($don['ghichu']); ?></dd><?php endif; ?>
        </dl>
        <div class="sum-row total"><span>Tổng tiền</span><span><?php echo formatTien($don['tongtien']); ?></span></div>
        <a href="orders.php" class="btn btn-outline btn-block" style="margin-top:12px">Tra cứu đơn khác</a>
      </aside>
    </div>
  <?php endif; ?>
</main>
<?php require __DIR__ . '/includes/site_footer.php'; ?>
