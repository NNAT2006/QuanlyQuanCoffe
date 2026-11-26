<?php
require_once __DIR__ . '/includes/models/Donhang.php';

$pageTitleAdmin = 'Quản lý đơn hàng';
$activeAdmin = 'orders';
require __DIR__ . '/includes/admin_top.php';

$db = Database::getInstance()->mysqli();
$DH = new Donhang($db);

$filters = [
    'trangthai' => $_GET['trangthai'] ?? '',
    'q' => trim($_GET['q'] ?? ''),
    'tu' => $_GET['tu'] ?? '',
    'den' => $_GET['den'] ?? '',
];
$perPage = 10;
$total = $DH->count($filters);
$totalPages = max(1, (int)ceil($total / $perPage));
$page = min(max(1, (int)($_GET['page'] ?? 1)), $totalPages);
$list = $DH->all($filters, $perPage, ($page - 1) * $perPage);
$dem = $DH->countByTrangthai();
$tongTatCa = array_sum($dem);
$badgeClass = ['cho' => 'wait', 'phache' => '', 'hoanthanh' => 'done', 'dahuy' => 'cancel'];

function ordUrl(array $extra) {
    $q = array_merge($_GET, $extra);
    $q = array_filter($q, fn($v) => $v !== '' && $v !== null);
    return 'admin-orders.php' . ($q ? '?' . http_build_query($q) : '');
}
?>
<div class="tabs">
  <a href="<?php echo e(ordUrl(['trangthai' => '', 'page' => ''])); ?>" class="<?php echo $filters['trangthai'] === '' ? 'active' : ''; ?>">Tất cả (<?php echo $tongTatCa; ?>)</a>
  <?php foreach (TRANGTHAI_DON as $ma => $info): ?>
    <a href="<?php echo e(ordUrl(['trangthai' => $ma, 'page' => ''])); ?>" class="<?php echo $filters['trangthai'] === $ma ? 'active' : ''; ?>"><?php echo e($info[0]); ?> (<?php echo $dem[$ma]; ?>)</a>
  <?php endforeach; ?>
</div>
<form method="get" class="filter-bar">
  <input type="hidden" name="trangthai" value="<?php echo e($filters['trangthai']); ?>">
  <div class="field"><label>Tìm</label><input type="text" name="q" value="<?php echo e($filters['q']); ?>" placeholder="Mã đơn, tên khách, SĐT"></div>
  <div class="field"><label>Từ ngày</label><input type="date" name="tu" value="<?php echo e($filters['tu']); ?>"></div>
  <div class="field"><label>Đến ngày</label><input type="date" name="den" value="<?php echo e($filters['den']); ?>"></div>
  <button class="btn btn-primary" type="submit">Lọc</button>
  <a class="btn btn-outline" href="admin-orders.php">Bỏ lọc</a>
</form>
<div class="table-wrap"><table>
  <thead><tr><th>#</th><th>Hình thức</th><th>Khách hàng / Bàn</th><th>Thời gian</th><th class="num">Tổng tiền</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
  <tbody>
  <?php if (empty($list)): ?>
    <tr><td colspan="7" class="muted" style="text-align:center;padding:20px">Không có đơn hàng nào.</td></tr>
  <?php endif; ?>
  <?php foreach ($list as $d): ?>
    <tr>
      <td><b>#<?php echo (int)$d['id_donhang']; ?></b></td>
      <td><?php echo e(HINHTHUC_DON[$d['hinhthuc']] ?? $d['hinhthuc']); ?></td>
      <td>
        <?php if ($d['hinhthuc'] === 'taiquan'): ?>
          <?php echo e($d['tenban']); ?>
        <?php else: ?>
          <?php echo e($d['hoten_kh']); ?><br><span class="muted"><?php echo e($d['sdt']); ?></span>
        <?php endif; ?>
      </td>
      <td><?php echo date('H:i d/m/Y', strtotime($d['ngaydat'])); ?></td>
      <td class="num"><?php echo formatTien($d['tongtien']); ?></td>
      <td><span class="badge <?php echo $badgeClass[$d['trangthai']] ?? ''; ?>"><?php echo e(TRANGTHAI_DON[$d['trangthai']][0]); ?></span></td>
      <td>
        <div class="actions">
          <a class="btn btn-outline btn-sm" href="admin-order-view.php?id=<?php echo (int)$d['id_donhang']; ?>">Chi tiết</a>
          <?php if (isAdmin()): ?>
            <form method="post" action="admin-order-delete.php" onsubmit="return confirm('Xác nhận xóa đơn hàng này?');">
              <input type="hidden" name="id" value="<?php echo (int)$d['id_donhang']; ?>">
              <button class="btn btn-danger btn-sm">Xóa</button>
            </form>
          <?php endif; ?>
        </div>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
<?php if ($totalPages > 1): ?>
  <nav class="pagination" aria-label="Phân trang">
    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
      <a href="<?php echo e(ordUrl(['page' => $i])); ?>" class="<?php echo $i === $page ? 'active' : ''; ?>"><?php echo $i; ?></a>
    <?php endfor; ?>
  </nav>
<?php endif; ?>
<?php require __DIR__ . '/includes/admin_bottom.php'; ?>
