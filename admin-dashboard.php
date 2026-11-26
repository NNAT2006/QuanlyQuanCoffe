<?php
require_once __DIR__ . '/includes/models/Donhang.php';
require_once __DIR__ . '/includes/models/Baocao.php';

$pageTitleAdmin = 'Tổng quan hôm nay (' . date('d/m/Y') . ')';
$activeAdmin = 'dashboard';
require __DIR__ . '/includes/admin_top.php';

$db = Database::getInstance()->mysqli();
$DH = new Donhang($db);
$BC = new Baocao($db);

$tq = $BC->tongQuan();
$demTrangThai = $DH->countByTrangthai();
$donMoi = $DH->all([], 6, 0);

$homNay = date('Y-m-d');
$bayNgayTruoc = date('Y-m-d', strtotime('-6 days'));
$doanhThu7Ngay = isAdmin() ? $BC->doanhThuTheoNgay($bayNgayTruoc, $homNay) : [];
$maxDT = 0;
foreach ($doanhThu7Ngay as $r) { $maxDT = max($maxDT, (float)$r['doanh_thu']); }
$topDrinks = isAdmin() ? $BC->topDouong($bayNgayTruoc, $homNay, 4) : [];

$badgeClass = ['cho' => 'wait', 'phache' => '', 'hoanthanh' => 'done', 'dahuy' => 'cancel'];
?>
<section class="stats">
  <?php if (isAdmin()): ?>
  <div class="stat"><p class="label">Doanh thu hôm nay</p><p class="value"><?php echo formatTien($tq['doanhthu_homnay']); ?></p><p class="delta"><?php echo $tq['sodon_hoanthanh_homnay']; ?> đơn hoàn thành</p></div>
  <div class="stat"><p class="label">Doanh thu tháng này</p><p class="value"><?php echo formatTien($tq['doanhthu_thang']); ?></p></div>
  <?php endif; ?>
  <div class="stat"><p class="label">Đơn tạo hôm nay</p><p class="value"><?php echo $tq['sodon_tao_homnay']; ?></p></div>
  <div class="stat"><p class="label">Bàn đang có khách</p><p class="value"><?php echo $tq['ban_cokhach']; ?> / <?php echo $tq['so_ban']; ?></p><p class="delta"><?php echo $tq['so_douong']; ?> đồ uống đang bán</p></div>
</section>

<section>
  <div class="section-head"><h2>Đơn hàng theo trạng thái</h2></div>
  <div class="stats" style="margin-bottom:24px">
    <?php foreach (TRANGTHAI_DON as $ma => $info): ?>
      <a class="stat" style="display:block" href="admin-orders.php?trangthai=<?php echo e($ma); ?>">
        <p class="label"><?php echo e($info[0]); ?></p><p class="value"><?php echo $demTrangThai[$ma]; ?></p>
      </a>
    <?php endforeach; ?>
  </div>
</section>

<div class="dash-grid">
  <?php if (isAdmin()): ?>
  <div class="panel">
    <h3>Doanh thu 7 ngày gần nhất</h3>
    <?php if (empty($doanhThu7Ngay)): ?>
      <p class="muted">Chưa có dữ liệu doanh thu.</p>
    <?php else: ?>
      <div class="bars">
        <?php foreach ($doanhThu7Ngay as $r): $pt = $maxDT > 0 ? max(4, round($r['doanh_thu'] / $maxDT * 100)) : 4; ?>
          <div style="height:<?php echo $pt; ?>%" title="<?php echo formatTien($r['doanh_thu']); ?>"><span><?php echo date('d/m', strtotime($r['ngay'])); ?></span></div>
        <?php endforeach; ?>
      </div>
      <div class="bar-space"></div>
      <a href="admin-reports.php" class="muted">Xem báo cáo chi tiết →</a>
    <?php endif; ?>
  </div>
  <div class="panel">
    <h3>Món bán chạy (7 ngày)</h3>
    <?php if (empty($topDrinks)): ?>
      <p class="muted">Chưa có dữ liệu.</p>
    <?php else: ?>
      <ul class="rank">
        <?php foreach ($topDrinks as $r): ?>
          <li><span><?php echo e($r['ten']); ?></span><b><?php echo (int)$r['so_luong']; ?> ly</b></li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </div>
  <?php endif; ?>
</div>

<section>
  <div class="section-head"><h2>Đơn hàng gần đây</h2><a href="admin-orders.php">Xem tất cả</a></div>
  <div class="table-wrap"><table>
    <thead><tr><th>Mã đơn</th><th>Khách hàng / Bàn</th><th>Thời gian</th><th class="num">Tổng tiền</th><th>Trạng thái</th></tr></thead>
    <tbody>
      <?php if (empty($donMoi)): ?>
        <tr><td colspan="5" class="muted" style="text-align:center;padding:20px">Chưa có đơn hàng nào.</td></tr>
      <?php endif; ?>
      <?php foreach ($donMoi as $d): ?>
        <tr>
          <td><a href="admin-order-view.php?id=<?php echo (int)$d['id_donhang']; ?>">#<?php echo (int)$d['id_donhang']; ?></a></td>
          <td><?php echo $d['hinhthuc'] === 'taiquan' ? e($d['tenban']) : e($d['hoten_kh']); ?></td>
          <td><?php echo date('H:i d/m', strtotime($d['ngaydat'])); ?></td>
          <td class="num"><?php echo formatTien($d['tongtien']); ?></td>
          <td><span class="badge <?php echo $badgeClass[$d['trangthai']] ?? ''; ?>"><?php echo e(TRANGTHAI_DON[$d['trangthai']][0]); ?></span></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table></div>
</section>
<?php require __DIR__ . '/includes/admin_bottom.php'; ?>
