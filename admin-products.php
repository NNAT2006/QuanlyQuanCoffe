<?php
require_once __DIR__ . '/includes/models/Douong.php';
require_once __DIR__ . '/includes/models/Loaidouong.php';

$pageTitleAdmin = 'Quản lý món';
$activeAdmin = 'products';
require __DIR__ . '/includes/admin_top.php';

$db = Database::getInstance()->mysqli();
$D = new Douong($db);
$L = new Loaidouong($db);
$dsLoai = $L->all();
$error = '';

$editId = (int)($_GET['edit'] ?? 0);
$editData = $editId ? $D->find($editId) : null;
$form = $editData ? ['ten' => $editData['ten'], 'gia' => $editData['gia'], 'id_loai' => $editData['id_loai'], 'trangthai' => $editData['trangthai']]
                   : ['ten' => '', 'gia' => '', 'id_loai' => 0, 'trangthai' => 1];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ten'])) {
    requireAdmin();
    $id = (int)($_POST['id'] ?? 0);
    $form['ten'] = trim($_POST['ten'] ?? '');
    $form['gia'] = trim($_POST['gia'] ?? '');
    $form['id_loai'] = (int)($_POST['id_loai'] ?? 0);
    $form['trangthai'] = isset($_POST['trangthai']) ? 1 : 0;

    if ($form['ten'] === '') {
        $error = 'Vui lòng nhập tên món.';
    } elseif (!is_numeric($form['gia']) || $form['gia'] < 0) {
        $error = 'Giá không hợp lệ.';
    } elseif ($form['id_loai'] <= 0 || !$L->find($form['id_loai'])) {
        $error = 'Vui lòng chọn danh mục.';
    } else {
        $up = luuAnhUpload($_FILES['hinh'] ?? []);
        if (!$up['ok']) {
            $error = $up['error'];
        } elseif ($id > 0) {
            $old = $D->find($id);
            $D->update($id, $form['ten'], $form['gia'], $form['id_loai'], $form['trangthai'], $up['path']);
            if ($up['path'] && $old) xoaAnh($old['hinh_anh']);
            setFlash('success', 'Đã cập nhật "' . $form['ten'] . '".');
            redirect('admin-products.php');
        } else {
            $D->create($form['ten'], $form['gia'], $form['id_loai'], $up['path'], $form['trangthai']);
            setFlash('success', 'Đã thêm "' . $form['ten'] . '" vào thực đơn.');
            redirect('admin-products.php');
        }
    }
}

$keyword = trim($_GET['q'] ?? '');
$idLoaiLoc = (int)($_GET['loai'] ?? 0);
$list = $D->all($keyword, $idLoaiLoc);
?>
<?php if ($error): ?><div class="notice" style="border-left:4px solid var(--danger)"><?php echo e($error); ?></div><?php endif; ?>
<div class="crud-layout">
  <section>
    <form method="get" class="crud-toolbar">
      <div class="left">
        <input type="search" name="q" value="<?php echo e($keyword); ?>" placeholder="Tìm theo tên món">
        <select name="loai">
          <option value="0">Tất cả danh mục</option>
          <?php foreach ($dsLoai as $l): ?><option value="<?php echo (int)$l['id_loai']; ?>" <?php echo $idLoaiLoc == $l['id_loai'] ? 'selected' : ''; ?>><?php echo e($l['tenloai']); ?></option><?php endforeach; ?>
        </select>
        <button class="btn btn-outline" type="submit">Lọc</button>
      </div>
      <a class="btn btn-primary" href="admin-products.php">+ Thêm món mới</a>
    </form>
    <div class="table-wrap"><table>
      <thead><tr><th>Ảnh</th><th>Tên món</th><th>Danh mục</th><th class="num">Giá</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
      <tbody>
      <?php if (empty($list)): ?>
        <tr><td colspan="6" class="muted" style="text-align:center;padding:20px">Không có món nào phù hợp.</td></tr>
      <?php endif; ?>
      <?php foreach ($list as $r): ?>
        <tr>
          <td><?php if ($r['hinh_anh']): ?><img class="mini-thumb" style="object-fit:cover" src="<?php echo e(ltrim($r['hinh_anh'], '/')); ?>" alt=""><?php else: ?><div class="mini-thumb">☕</div><?php endif; ?></td>
          <td><b><?php echo e($r['ten']); ?></b></td>
          <td><?php echo e($r['loai'] ?? 'Chưa phân loại'); ?></td>
          <td class="num"><?php echo formatTien($r['gia']); ?></td>
          <td><span class="badge <?php echo $r['trangthai'] ? 'done' : 'cancel'; ?>"><?php echo $r['trangthai'] ? 'Đang bán' : 'Ngừng bán'; ?></span></td>
          <td>
            <div class="actions">
              <a class="btn btn-outline btn-sm" href="admin-products.php?edit=<?php echo (int)$r['id_douong']; ?>">Sửa</a>
              <form method="post" action="admin-product-delete.php" onsubmit="return confirm('Xác nhận xóa món này?');">
                <input type="hidden" name="id" value="<?php echo (int)$r['id_douong']; ?>">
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
    <h3><?php echo $editId ? 'Sửa món #' . $editId : 'Thêm món mới'; ?></h3>
    <form method="post" enctype="multipart/form-data">
      <input type="hidden" name="id" value="<?php echo $editId; ?>">
      <div class="field"><label>Tên món</label><input name="ten" value="<?php echo e($form['ten']); ?>" required></div>
      <div class="field"><label>Danh mục</label>
        <select name="id_loai" required>
          <option value="">-- Chọn danh mục --</option>
          <?php foreach ($dsLoai as $l): ?><option value="<?php echo (int)$l['id_loai']; ?>" <?php echo $form['id_loai'] == $l['id_loai'] ? 'selected' : ''; ?>><?php echo e($l['tenloai']); ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="row-2">
        <div class="field"><label>Giá (đ)</label><input type="number" name="gia" min="0" step="1000" value="<?php echo e($form['gia']); ?>" required></div>
        <div class="field"><label>&nbsp;</label><label class="check"><input type="checkbox" name="trangthai" <?php echo $form['trangthai'] ? 'checked' : ''; ?>> Đang bán</label></div>
      </div>
      <?php if ($editData && $editData['hinh_anh']): ?>
        <div class="field"><label>Hình hiện tại</label><img src="<?php echo e(ltrim($editData['hinh_anh'], '/')); ?>" style="width:100px;border-radius:8px"></div>
      <?php endif; ?>
      <div class="field"><label>Hình ảnh <?php echo $editId ? '(bỏ trống nếu giữ nguyên)' : ''; ?></label><input type="file" name="hinh" accept="image/*"></div>
      <button class="btn btn-primary btn-block" type="submit"><?php echo $editId ? 'Lưu thay đổi' : 'Lưu món'; ?></button>
      <?php if ($editId): ?><a class="btn btn-outline btn-block" style="margin-top:8px" href="admin-products.php">Hủy sửa</a><?php endif; ?>
    </form>
  </aside>
</div>
<?php require __DIR__ . '/includes/admin_bottom.php'; ?>
