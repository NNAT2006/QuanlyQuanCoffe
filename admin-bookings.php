<?php
require_once __DIR__ . '/includes/models/Datban.php';
require_once __DIR__ . '/includes/models/Ban.php';

$pageTitleAdmin = 'Đặt bàn giữ chỗ';
$activeAdmin = 'bookings';
require __DIR__ . '/includes/admin_top.php';

$db = Database::getInstance()->mysqli();
$DB = new Datban($db);
$B = new Ban($db);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0);
    $act = $_POST['act'] ?? '';
    $dat = $DB->find($id);
    if (!$dat) {
        setFlash('danger', 'Không tìm thấy yêu cầu đặt bàn.');
    } elseif ($act === 'confirm') {
        $idBan = (int)($_POST['id_ban'] ?? 0);
        $DB->setTrangthai($id, 'xacnhan', $idBan ?: null);
        setFlash('success', 'Đã xác nhận đặt bàn #' . $id . '.');
    } elseif ($act === 'done') {
        $DB->setTrangthai($id, 'hoanthanh');
        setFlash('success', 'Đã đánh dấu khách #' . $id . ' đã nhận bàn.');
    } elseif ($act === 'cancel') {
        $DB->setTrangthai($id, 'dahuy');
        setFlash('success', 'Đã hủy đặt bàn #' . $id . '.');
    }
    redirect('admin-bookings.php');
}

$filter = $_GET['trangthai'] ?? '';
$list = $DB->all($filter !== '' ? ['trangthai' => $filter] : []);
$banTrong = $B->listTrong();
?>
<div class="tabs">
  <a href="admin-bookings.php" class="<?php echo $filter === '' ? 'active' : ''; ?>">Tất cả</a>
  <?php foreach (Datban::TRANGTHAI as $ma => $info): ?>
    <a href="admin-bookings.php?trangthai=<?php echo e($ma); ?>" class="<?php echo $filter === $ma ? 'active' : ''; ?>"><?php echo e($info[0]); ?></a>
  <?php endforeach; ?>
</div>
<div class="table-wrap"><table>
  <thead><tr><th>Ngày giờ</th><th>Khách hàng</th><th class="num">Số người</th><th>Khu vực</th><th>Bàn</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
  <tbody>
  <?php if (empty($list)): ?>
    <tr><td colspan="7" class="muted" style="text-align:center;padding:20px">Không có yêu cầu đặt bàn nào.</td></tr>
  <?php endif; ?>
  <?php foreach ($list as $b): $info = Datban::TRANGTHAI[$b['trangthai']]; ?>
    <tr>
      <td><?php echo date('H:i d/m/Y', strtotime($b['ngay'] . ' ' . $b['gio'])); ?></td>
      <td><?php echo e($b['hoten']); ?><br><span class="muted"><?php echo e($b['sdt']); ?></span></td>
      <td class="num"><?php echo (int)$b['soluong_khach']; ?></td>
      <td><?php echo ['trongnha' => 'Trong nhà', 'sanvuon' => 'Sân vườn', 'phongnhom' => 'Phòng nhóm'][$b['khuvuc']]; ?></td>
      <td><?php echo $b['tenban'] ? e($b['tenban']) : '—'; ?></td>
      <td><span class="badge <?php echo $info[1]; ?>"><?php echo e($info[0]); ?></span></td>
      <td>
        <?php if ($b['trangthai'] === 'cho'): ?>
          <form method="post" class="actions" style="flex-wrap:wrap">
            <input type="hidden" name="id" value="<?php echo (int)$b['id_dat']; ?>">
            <input type="hidden" name="act" value="confirm">
            <select name="id_ban" style="width:auto">
              <option value="">Chưa gán bàn</option>
              <?php foreach ($banTrong as $bb): ?><option value="<?php echo (int)$bb['id_ban']; ?>"><?php echo e($bb['tenban']); ?></option><?php endforeach; ?>
            </select>
            <button class="btn btn-outline btn-sm">Xác nhận</button>
          </form>
          <form method="post" onsubmit="return confirm('Hủy yêu cầu đặt bàn này?');">
            <input type="hidden" name="id" value="<?php echo (int)$b['id_dat']; ?>">
            <input type="hidden" name="act" value="cancel">
            <button class="btn btn-danger btn-sm">Hủy</button>
          </form>
        <?php elseif ($b['trangthai'] === 'xacnhan'): ?>
          <div class="actions">
            <form method="post"><input type="hidden" name="id" value="<?php echo (int)$b['id_dat']; ?>"><input type="hidden" name="act" value="done"><button class="btn btn-outline btn-sm">Khách đã đến</button></form>
            <form method="post" onsubmit="return confirm('Hủy đặt bàn này?');"><input type="hidden" name="id" value="<?php echo (int)$b['id_dat']; ?>"><input type="hidden" name="act" value="cancel"><button class="btn btn-danger btn-sm">Hủy</button></form>
          </div>
        <?php else: ?>
          <span class="muted">—</span>
        <?php endif; ?>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
<?php require __DIR__ . '/includes/admin_bottom.php'; ?>
