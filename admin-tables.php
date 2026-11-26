<?php
require_once __DIR__ . '/includes/models/Ban.php';

$pageTitleAdmin = 'Quản lý bàn';
$activeAdmin = 'tables';
require __DIR__ . '/includes/admin_top.php';

$db = Database::getInstance()->mysqli();
$B = new Ban($db);
$error = '';
$editId = (int)($_GET['edit'] ?? 0);
$editData = $editId ? $B->find($editId) : null;
$form = $editData ? ['tenban' => $editData['tenban'], 'succhua' => $editData['succhua']] : ['tenban' => '', 'succhua' => 4];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tenban'])) {
    requireAdmin();
    $ten = trim($_POST['tenban'] ?? '');
    $sc = (int)($_POST['succhua'] ?? 0);
    $id = (int)($_POST['id'] ?? 0);
    $form = ['tenban' => $ten, 'succhua' => $sc];
    if ($ten === '') {
        $error = 'Vui lòng nhập tên bàn.';
    } elseif ($sc < 1 || $sc > 50) {
        $error = 'Sức chứa phải từ 1 đến 50 người.';
    } elseif ($B->tenExists($ten, $id)) {
        $error = 'Tên bàn này đã tồn tại.';
    } elseif ($id > 0) {
        $B->update($id, $ten, $sc);
        setFlash('success', 'Đã cập nhật "' . $ten . '".');
        redirect('admin-tables.php');
    } else {
        $B->create($ten, $sc);
        setFlash('success', 'Đã thêm "' . $ten . '".');
        redirect('admin-tables.php');
    }
}

$list = $B->all();
$soTrong = 0; $soCoKhach = 0;
foreach ($list as $b) { if ($b['trangthai'] === 'trong') $soTrong++; else $soCoKhach++; }
?>
<?php if ($error): ?><div class="notice" style="border-left:4px solid var(--danger)"><?php echo e($error); ?></div><?php endif; ?>
<div class="legend"><span><i class="dot free"></i>Trống (<?php echo $soTrong; ?>)</span><span><i class="dot busy"></i>Có khách (<?php echo $soCoKhach; ?>)</span></div>
<div class="crud-layout">
  <section>
    <div class="table-map">
      <?php foreach ($list as $b): $coKhach = $b['trangthai'] === 'cokhach'; ?>
        <article class="table-tile <?php echo $coKhach ? 'busy' : 'free'; ?>">
          <b><?php echo e($b['tenban']); ?></b>
          <span><?php echo (int)$b['succhua']; ?> chỗ</span>
          <span class="badge <?php echo $coKhach ? '' : 'done'; ?>"><?php echo $coKhach ? 'Có khách' : 'Trống'; ?></span>
          <?php if ($coKhach && $b['id_donhang_hientai']): ?>
            <small><a href="admin-order-view.php?id=<?php echo (int)$b['id_donhang_hientai']; ?>">Đơn #<?php echo (int)$b['id_donhang_hientai']; ?></a></small>
          <?php endif; ?>
          <div class="actions" style="margin-top:6px;flex-wrap:wrap">
            <form method="post" action="admin-table-status.php">
              <input type="hidden" name="id" value="<?php echo (int)$b['id_ban']; ?>">
              <input type="hidden" name="trangthai" value="<?php echo $coKhach ? 'trong' : 'cokhach'; ?>">
              <button class="btn btn-outline btn-sm" type="submit"><?php echo $coKhach ? 'Đánh dấu trống' : 'Đánh dấu có khách'; ?></button>
            </form>
            <?php if (isAdmin()): ?>
              <a class="btn btn-outline btn-sm" href="admin-tables.php?edit=<?php echo (int)$b['id_ban']; ?>">Sửa</a>
              <form method="post" action="admin-table-delete.php" onsubmit="return confirm('Xác nhận xóa bàn này?');">
                <input type="hidden" name="id" value="<?php echo (int)$b['id_ban']; ?>">
                <button class="btn btn-danger btn-sm">Xóa</button>
              </form>
            <?php endif; ?>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </section>
  <?php if (isAdmin()): ?>
  <aside class="panel <?php echo $editId ? 'edit-panel' : ''; ?>">
    <h3><?php echo $editId ? 'Sửa bàn #' . $editId : 'Thêm bàn mới'; ?></h3>
    <form method="post">
      <input type="hidden" name="id" value="<?php echo $editId; ?>">
      <div class="field"><label>Tên bàn</label><input name="tenban" value="<?php echo e($form['tenban']); ?>" placeholder="Ví dụ: Bàn 9" required></div>
      <div class="field"><label>Sức chứa</label><input type="number" name="succhua" min="1" max="50" value="<?php echo (int)$form['succhua']; ?>" required></div>
      <button class="btn btn-primary btn-block" type="submit"><?php echo $editId ? 'Lưu thay đổi' : 'Thêm bàn'; ?></button>
      <?php if ($editId): ?><a class="btn btn-outline btn-block" style="margin-top:8px" href="admin-tables.php">Hủy sửa</a><?php endif; ?>
    </form>
  </aside>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/includes/admin_bottom.php'; ?>
