<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/models/Loaidouong.php';
requireAdmin();

$pageTitleAdmin = 'Loại đồ uống';
$activeAdmin = 'categories';
require __DIR__ . '/includes/admin_top.php';

$db = Database::getInstance()->mysqli();
$L = new Loaidouong($db);
$error = '';
$editId = (int)($_GET['edit'] ?? 0);
$editData = $editId ? $L->find($editId) : null;
$form = ['tenloai' => $editData['tenloai'] ?? ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0);
    $ten = trim($_POST['tenloai'] ?? '');
    $form['tenloai'] = $ten;
    if ($ten === '') {
        $error = 'Vui lòng nhập tên loại đồ uống.';
    } elseif ($L->tenExists($ten, $id)) {
        $error = 'Loại đồ uống này đã tồn tại.';
    } elseif ($id > 0) {
        $L->update($id, $ten);
        setFlash('success', 'Đã đổi tên loại thành "' . $ten . '".');
        redirect('admin-categories.php');
    } else {
        $L->create($ten);
        setFlash('success', 'Đã thêm loại "' . $ten . '".');
        redirect('admin-categories.php');
    }
}

$keyword = trim($_GET['q'] ?? '');
$list = $L->all($keyword);
?>
<?php if ($error): ?><div class="notice" style="border-left:4px solid var(--danger)"><?php echo e($error); ?></div><?php endif; ?>
<div class="crud-layout">
  <section>
    <form method="get" class="crud-toolbar">
      <div class="left">
        <input type="search" name="q" value="<?php echo e($keyword); ?>" placeholder="Tìm theo tên loại">
        <button class="btn btn-outline" type="submit">Tìm</button>
        <?php if ($keyword !== ''): ?><a class="btn btn-outline" href="admin-categories.php">Bỏ lọc</a><?php endif; ?>
      </div>
    </form>
    <div class="table-wrap"><table>
      <thead><tr><th>#</th><th>Tên loại</th><th class="num">Số món</th><th>Thao tác</th></tr></thead>
      <tbody>
      <?php if (empty($list)): ?>
        <tr><td colspan="4" class="muted" style="text-align:center;padding:20px"><?php echo $keyword !== '' ? 'Không tìm thấy loại nào phù hợp.' : 'Chưa có loại đồ uống nào.'; ?></td></tr>
      <?php endif; ?>
      <?php foreach ($list as $r): ?>
        <tr>
          <td><?php echo (int)$r['id_loai']; ?></td>
          <td><b><?php echo e($r['tenloai']); ?></b></td>
          <td class="num"><?php echo (int)$r['so_douong']; ?></td>
          <td>
            <div class="actions">
              <a class="btn btn-outline btn-sm" href="admin-categories.php?edit=<?php echo (int)$r['id_loai']; ?>">Sửa</a>
              <form method="post" action="admin-category-delete.php" onsubmit="return confirm('Xác nhận xóa loại này?');">
                <input type="hidden" name="id" value="<?php echo (int)$r['id_loai']; ?>">
                <button class="btn btn-danger btn-sm">Xóa</button>
              </form>
            </div>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
  </section>
  <aside class="panel <?php echo $editId ? 'edit-panel' : ''; ?>">
    <h3><?php echo $editId ? 'Sửa loại #' . $editId : 'Thêm loại mới'; ?></h3>
    <form method="post">
      <input type="hidden" name="id" value="<?php echo $editId; ?>">
      <div class="field"><label>Tên loại</label><input name="tenloai" value="<?php echo e($form['tenloai']); ?>" placeholder="Ví dụ: Trà sữa" required></div>
      <button class="btn btn-primary btn-block" type="submit"><?php echo $editId ? 'Lưu thay đổi' : 'Thêm loại'; ?></button>
      <?php if ($editId): ?><a class="btn btn-outline btn-block" style="margin-top:8px" href="admin-categories.php">Hủy sửa</a><?php endif; ?>
    </form>
  </aside>
</div>
<?php require __DIR__ . '/includes/admin_bottom.php'; ?>
