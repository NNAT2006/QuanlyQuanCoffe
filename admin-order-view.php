<?php
require_once __DIR__ . '/includes/models/Donhang.php';
require_once __DIR__ . '/includes/models/Chitietdonhang.php';
require_once __DIR__ . '/includes/models/Douong.php';

$pageTitleAdmin = 'Chi tiết đơn hàng';
$activeAdmin = 'orders';
require __DIR__ . '/includes/admin_top.php';

$db = Database::getInstance()->mysqli();
$DH = new Donhang($db);
$CT = new Chitietdonhang($db);
$id = (int)($_GET['id'] ?? 0);
$don = $DH->find($id);
if (!$don) { setFlash('danger', 'Không tìm thấy đơn hàng.'); redirect('admin-orders.php'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['trangthai'])) {
    try {
        $DH->capNhatTrangThai($id, $_POST['trangthai'], currentUser()['id']);
        setFlash('success', 'Đã cập nhật đơn #' . $id . ' sang trạng thái "' . TRANGTHAI_DON[$_POST['trangthai']][0] . '".');
    } catch (RuntimeException $ex) {
        setFlash('danger', $ex->getMessage());
    }
    redirect('admin-order-view.php?id=' . $id);
}

$ct = $CT->getByDonhang($id);
$tiepTheo = CHUYEN_TRANGTHAI[$don['trangthai']] ?? [];
$choSua = in_array($don['trangthai'], ['cho', 'phache'], true);
$dsDouong = $choSua ? (new Douong($db))->all('', 0, true) : [];
$badgeClass = ['cho' => 'wait', 'phache' => '', 'hoanthanh' => 'done', 'dahuy' => 'cancel'];
?>
<p class="breadcrumb"><a href="admin-orders.php">Đơn hàng</a> / #<?php echo (int)$id; ?></p>
<div class="cart-layout">
  <aside class="panel">
    <h3>Thông tin đơn</h3>
    <dl class="info-list">
      <dt>Hình thức</dt><dd><?php echo e(HINHTHUC_DON[$don['hinhthuc']] ?? ''); ?><?php if ($don['tenban']) echo ' · ' . e($don['tenban']); ?></dd>
      <dt>Khách hàng</dt><dd><?php echo e($don['hoten_kh']); ?></dd>
      <?php if ($don['sdt']): ?><dt>Số điện thoại</dt><dd><?php echo e($don['sdt']); ?></dd><?php endif; ?>
      <?php if ($don['diachi']): ?><dt>Địa chỉ giao</dt><dd><?php echo e($don['diachi']); ?></dd><?php endif; ?>
      <?php if ($don['ghichu']): ?><dt>Ghi chú</dt><dd><?php echo e($don['ghichu']); ?></dd><?php endif; ?>
      <dt>Thời gian đặt</dt><dd><?php echo date('H:i d/m/Y', strtotime($don['ngaydat'])); ?></dd>
      <dt>Nhân viên xử lý</dt><dd><?php echo $don['ten_nhanvien'] ? e($don['ten_nhanvien']) : 'Chưa có'; ?></dd>
    </dl>
    <div class="sum-row total"><span>Tổng tiền</span><span><?php echo formatTien($don['tongtien']); ?></span></div>
    <p style="margin-top:14px"><span class="badge <?php echo $badgeClass[$don['trangthai']] ?? ''; ?>"><?php echo e(TRANGTHAI_DON[$don['trangthai']][0]); ?></span></p>
    <?php if (!empty($tiepTheo)): ?>
      <form method="post" style="margin-top:14px">
        <div class="field"><label>Chuyển sang trạng thái</label>
          <select name="trangthai">
            <?php foreach ($tiepTheo as $tt): ?><option value="<?php echo e($tt); ?>"><?php echo e(TRANGTHAI_DON[$tt][0]); ?></option><?php endforeach; ?>
          </select>
        </div>
        <button class="btn btn-primary btn-block" type="submit">Cập nhật trạng thái</button>
      </form>
    <?php else: ?>
      <p class="muted">Đơn đã ở trạng thái cuối.</p>
    <?php endif; ?>
  </aside>

  <div>
    <section class="table-wrap">
      <table>
        <thead><tr><th>Món</th><th class="num">Đơn giá</th><th class="num">SL</th><th class="num">Thành tiền</th><?php if ($choSua): ?><th>Thao tác</th><?php endif; ?></tr></thead>
        <tbody>
        <?php if (empty($ct)): ?>
          <tr><td colspan="5" class="muted" style="text-align:center;padding:20px">Chưa có món nào.</td></tr>
        <?php endif; ?>
        <?php foreach ($ct as $r): ?>
          <tr>
            <td><?php echo e($r['ten']); ?></td>
            <td class="num"><?php echo formatTien($r['dongia']); ?></td>
            <td class="num">
              <?php if ($choSua): ?>
                <form method="post" action="admin-order-item.php" style="display:flex;gap:4px;justify-content:flex-end">
                  <input type="hidden" name="action" value="update">
                  <input type="hidden" name="id_donhang" value="<?php echo (int)$id; ?>">
                  <input type="hidden" name="id_chitiet" value="<?php echo (int)$r['id_chitiet']; ?>">
                  <input type="number" name="soluong" min="1" max="99" value="<?php echo (int)$r['soluong']; ?>" style="width:60px">
                  <button class="btn btn-outline btn-sm">Lưu</button>
                </form>
              <?php else: ?>
                <?php echo (int)$r['soluong']; ?>
              <?php endif; ?>
            </td>
            <td class="num"><b><?php echo formatTien($r['thanhtien']); ?></b></td>
            <?php if ($choSua): ?>
              <td>
                <form method="post" action="admin-order-item.php" onsubmit="return confirm('Xóa món này khỏi đơn?');">
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="id_donhang" value="<?php echo (int)$id; ?>">
                  <input type="hidden" name="id_chitiet" value="<?php echo (int)$r['id_chitiet']; ?>">
                  <button class="btn btn-danger btn-sm">Xóa</button>
                </form>
              </td>
            <?php endif; ?>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </section>

    <?php if ($choSua): ?>
      <section class="panel edit-panel" style="margin-top:16px">
        <h3>Thêm món vào đơn</h3>
        <form method="post" action="admin-order-item.php" class="row-2">
          <input type="hidden" name="action" value="add">
          <input type="hidden" name="id_donhang" value="<?php echo (int)$id; ?>">
          <div class="field"><label>Đồ uống</label>
            <select name="id_douong" required>
              <option value="">-- Chọn đồ uống --</option>
              <?php foreach ($dsDouong as $d): ?><option value="<?php echo (int)$d['id_douong']; ?>"><?php echo e($d['ten']) . ' - ' . formatTien($d['gia']); ?></option><?php endforeach; ?>
            </select>
          </div>
          <div class="field"><label>Số lượng</label><input type="number" name="soluong" min="1" max="99" value="1" required></div>
          <div style="grid-column:1/-1"><button class="btn btn-primary" type="submit">+ Thêm món</button></div>
        </form>
      </section>
    <?php else: ?>
      <p class="muted" style="margin-top:14px">Đơn hàng đã kết thúc nên không thể thay đổi món.</p>
    <?php endif; ?>
  </div>
</div>
<?php require __DIR__ . '/includes/admin_bottom.php'; ?>
