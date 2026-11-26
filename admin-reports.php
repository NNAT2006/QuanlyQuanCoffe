<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/models/Baocao.php';
requireAdmin();

$pageTitleAdmin = 'Báo cáo doanh thu';
$activeAdmin = 'reports';
require __DIR__ . '/includes/admin_top.php';

$db = Database::getInstance()->mysqli();
$BC = new Baocao($db);

function ngayHopLe($s) {
    $d = DateTime::createFromFormat('Y-m-d', (string)$s);
    return $d && $d->format('Y-m-d') === $s;
}
$homNay = date('Y-m-d');
$tu = ngayHopLe($_GET['tu'] ?? '') ? $_GET['tu'] : date('Y-m-d', strtotime('-6 days'));
$den = ngayHopLe($_GET['den'] ?? '') ? $_GET['den'] : $homNay;
if ($tu > $den) { $tmp = $tu; $tu = $den; $den = $tmp; }

$tong = $BC->tongHop($tu, $den);
$theoNgay = $BC->doanhThuTheoNgay($tu, $den);
$topDrinks = $BC->topDouong($tu, $den, 5);
$theoLoai = $BC->theoLoai($tu, $den);
$theoHT = $BC->theoHinhThuc($tu, $den);
$maxNgay = 0; foreach ($theoNgay as $r) { $maxNgay = max($maxNgay, (float)$r['doanh_thu']); }
$maxLoai = 0; foreach ($theoLoai as $r) { $maxLoai = max($maxLoai, (float)$r['doanh_thu']); }
?>
<form method="get" class="filter-bar">
  <div class="field"><label>Từ ngày</label><input type="date" name="tu" value="<?php echo e($tu); ?>"></div>
  <div class="field"><label>Đến ngày</label><input type="date" name="den" value="<?php echo e($den); ?>"></div>
  <button class="btn btn-primary" type="submit">Xem báo cáo</button>
  <a class="btn btn-outline btn-sm" href="?tu=<?php echo $homNay; ?>&den=<?php echo $homNay; ?>">Hôm nay</a>
  <a class="btn btn-outline btn-sm" href="?tu=<?php echo date('Y-m-d', strtotime('-6 days')); ?>&den=<?php echo $homNay; ?>">7 ngày</a>
  <a class="btn btn-outline btn-sm" href="?tu=<?php echo date('Y-m-d', strtotime('-29 days')); ?>&den=<?php echo $homNay; ?>">30 ngày</a>
  <a class="btn btn-outline btn-sm" href="?tu=<?php echo date('Y-m-01'); ?>&den=<?php echo $homNay; ?>">Tháng này</a>
</form>

<section class="stats">
  <div class="stat"><p class="label">Tổng doanh thu</p><p class="value"><?php echo formatTien($tong['doanh_thu']); ?></p></div>
  <div class="stat"><p class="label">Số đơn hoàn thành</p><p class="value"><?php echo $tong['so_don']; ?></p></div>
  <div class="stat"><p class="label">Giá trị TB mỗi đơn</p><p class="value"><?php echo formatTien($tong['tb_don']); ?></p></div>
</section>

<div class="dash-grid">
  <div class="panel">
    <h3>Doanh thu theo ngày</h3>
    <?php if (empty($theoNgay)): ?>
      <p class="muted">Không có dữ liệu trong khoảng ngày đã chọn.</p>
    <?php else: ?>
      <div class="table-wrap"><table>
        <thead><tr><th>Ngày</th><th class="num">Số đơn</th><th style="width:38%">Biểu đồ</th><th class="num">Doanh thu</th></tr></thead>
        <tbody>
        <?php foreach ($theoNgay as $r): $pt = $maxNgay > 0 ? round($r['doanh_thu'] / $maxNgay * 100) : 0; ?>
          <tr>
            <td><?php echo date('d/m/Y', strtotime($r['ngay'])); ?></td>
            <td class="num"><?php echo (int)$r['so_don']; ?></td>
            <td><div class="stock"><div class="stock-fill" style="width:<?php echo $pt; ?>%"></div></div></td>
            <td class="num"><b><?php echo formatTien($r['doanh_thu']); ?></b></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>
    <?php endif; ?>
  </div>
  <div>
    <div class="panel" style="margin-bottom:16px">
      <h3>Top 5 món bán chạy</h3>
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
    <div class="panel">
      <h3>Theo hình thức đặt hàng</h3>
      <?php if (empty($theoHT)): ?>
        <p class="muted">Chưa có dữ liệu.</p>
      <?php else: ?>
        <ul class="rank">
          <?php foreach ($theoHT as $r): ?>
            <li><span><?php echo e(HINHTHUC_DON[$r['hinhthuc']] ?? $r['hinhthuc']); ?> (<?php echo (int)$r['so_don']; ?>)</span><b><?php echo formatTien($r['doanh_thu']); ?></b></li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </div>
  </div>
</div>

<section>
  <h2 style="margin-bottom:12px">Doanh thu theo loại đồ uống</h2>
  <?php if (empty($theoLoai)): ?>
    <p class="muted">Chưa có dữ liệu.</p>
  <?php else: ?>
    <div class="table-wrap"><table>
      <thead><tr><th>Loại</th><th class="num">Số lượng</th><th style="width:30%">Tỉ trọng</th><th class="num">Doanh thu</th></tr></thead>
      <tbody>
      <?php foreach ($theoLoai as $r): $pt = $maxLoai > 0 ? round($r['doanh_thu'] / $maxLoai * 100) : 0; ?>
        <tr>
          <td><?php echo e($r['tenloai']); ?></td>
          <td class="num"><?php echo (int)$r['so_luong']; ?></td>
          <td><div class="stock"><div class="stock-fill" style="width:<?php echo $pt; ?>%"></div></div></td>
          <td class="num"><b><?php echo formatTien($r['doanh_thu']); ?></b></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
  <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/admin_bottom.php'; ?>
