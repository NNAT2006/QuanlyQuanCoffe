<?php
require_once __DIR__ . '/includes/models/Nguyenlieu.php';
require_once __DIR__ . '/includes/models/Khophieu.php';
require_once __DIR__ . '/includes/models/Nhacungcap.php';

$pageTitleAdmin = 'Quản lý kho nguyên liệu';
$activeAdmin = 'inventory';
require __DIR__ . '/includes/admin_top.php';

$db = Database::getInstance()->mysqli();
$NL = new Nguyenlieu($db);
$KP = new Khophieu($db);
$NCC = new Nhacungcap($db);
$tab = $_GET['tab'] ?? 'tonkho';
$error = '';

// Thêm/sửa nguyên liệu (chỉ quản trị viên)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['form_type']) && $_POST['form_type'] === 'nguyenlieu') {
    requireAdmin();
    $id = (int)($_POST['id'] ?? 0);
    $ten = trim($_POST['ten'] ?? '');
    $donvi = trim($_POST['donvi'] ?? 'kg');
    $id_ncc = (int)($_POST['id_ncc'] ?? 0) ?: null;
    $ton = (float)($_POST['ton'] ?? 0);
    $canhbao = (float)($_POST['canhbao'] ?? 0);
    if ($ten === '') {
        $error = 'Vui lòng nhập tên nguyên liệu.';
    } elseif ($NL->tenExists($ten, $id)) {
        $error = 'Nguyên liệu này đã tồn tại.';
    } elseif ($id > 0) {
        $NL->update($id, $ten, $donvi, $canhbao, $id_ncc);
        setFlash('success', 'Đã cập nhật "' . $ten . '".');
        redirect('admin-inventory.php?tab=tonkho');
    } else {
        $NL->create($ten, $donvi, $ton, $canhbao, $id_ncc);
        setFlash('success', 'Đã thêm nguyên liệu "' . $ten . '".');
        redirect('admin-inventory.php?tab=tonkho');
    }
}

// Lập phiếu nhập/xuất kho (mọi nhân viên đều được ghi nhận)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['form_type']) && $_POST['form_type'] === 'phieu') {
    try {
        $KP->taoPhieu(
            $_POST['loai'] === 'xuat' ? 'xuat' : 'nhap',
            (int)($_POST['id_nl'] ?? 0),
            (float)($_POST['soluong'] ?? 0),
            (float)($_POST['dongia'] ?? 0),
            (int)($_POST['id_ncc'] ?? 0) ?: null,
            trim($_POST['ghichu'] ?? '') ?: null,
            currentUser()['id']
        );
        setFlash('success', 'Đã ghi nhận phiếu ' . ($_POST['loai'] === 'xuat' ? 'xuất' : 'nhập') . ' kho.');
    } catch (RuntimeException $ex) {
        setFlash('danger', $ex->getMessage());
    }
    redirect('admin-inventory.php?tab=' . ($_POST['loai'] === 'xuat' ? 'xuat' : 'nhap'));
}

// Thêm/sửa nhà cung cấp (chỉ quản trị viên)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['form_type']) && $_POST['form_type'] === 'ncc') {
    requireAdmin();
    $id = (int)($_POST['id'] ?? 0);
    $ten = trim($_POST['ten'] ?? '');
    $dt = trim($_POST['dienthoai'] ?? '');
    $dc = trim($_POST['diachi'] ?? '');
    if ($ten === '') {
        $error = 'Vui lòng nhập tên nhà cung cấp.';
    } elseif ($id > 0) {
        $NCC->update($id, $ten, $dt ?: null, $dc ?: null);
        setFlash('success', 'Đã cập nhật nhà cung cấp "' . $ten . '".');
        redirect('admin-inventory.php?tab=ncc');
    } else {
        $NCC->create($ten, $dt ?: null, $dc ?: null);
        setFlash('success', 'Đã thêm nhà cung cấp "' . $ten . '".');
        redirect('admin-inventory.php?tab=ncc');
    }
}

$dsNguyenlieu = $NL->all();
$dsNCC = $NCC->all();
$soSapHet = $NL->demSapHet();
$nhapThangNay = $KP->tongNhapThang();
$editId = (int)($_GET['edit'] ?? 0);
$editData = $editId ? $NL->find($editId) : null;
$editNcc = (int)($_GET['edit_ncc'] ?? 0);
$editNccData = $editNcc ? $NCC->find($editNcc) : null;
?>
<section class="stats">
  <div class="stat"><p class="label">Loại nguyên liệu</p><p class="value"><?php echo count($dsNguyenlieu); ?></p></div>
  <div class="stat"><p class="label">Sắp hết hàng</p><p class="value" style="color:var(--danger)"><?php echo $soSapHet; ?></p><p class="delta down">Cần nhập thêm</p></div>
  <div class="stat"><p class="label">Nhập kho tháng này</p><p class="value"><?php echo formatTien($nhapThangNay); ?></p></div>
</section>

<div class="tabs">
  <a href="admin-inventory.php?tab=tonkho" class="<?php echo $tab === 'tonkho' ? 'active' : ''; ?>">Tồn kho</a>
  <a href="admin-inventory.php?tab=nhap" class="<?php echo $tab === 'nhap' ? 'active' : ''; ?>">Phiếu nhập</a>
  <a href="admin-inventory.php?tab=xuat" class="<?php echo $tab === 'xuat' ? 'active' : ''; ?>">Phiếu xuất</a>
  <a href="admin-inventory.php?tab=ncc" class="<?php echo $tab === 'ncc' ? 'active' : ''; ?>">Nhà cung cấp</a>
</div>
<?php if ($error): ?><div class="notice" style="border-left:4px solid var(--danger)"><?php echo e($error); ?></div><?php endif; ?>

<?php if ($tab === 'tonkho'): ?>
  <div class="crud-layout">
    <section>
      <div class="table-wrap"><table>
        <thead><tr><th>Tên nguyên liệu</th><th>Đơn vị</th><th>Nhà cung cấp chính</th><th class="num">Tồn kho</th><th>Trạng thái</th><?php if (isAdmin()): ?><th>Thao tác</th><?php endif; ?></tr></thead>
        <tbody>
        <?php if (empty($dsNguyenlieu)): ?>
          <tr><td colspan="6" class="muted" style="text-align:center;padding:20px">Chưa có nguyên liệu nào.</td></tr>
        <?php endif; ?>
        <?php foreach ($dsNguyenlieu as $n): $sapHet = (float)$n['soluong_ton'] <= (float)$n['muc_canhbao']; ?>
          <tr>
            <td><b><?php echo e($n['ten']); ?></b></td>
            <td><?php echo e($n['donvi']); ?></td>
            <td>
              <?php if (!empty($n['ten_ncc'])): ?>
                <b><?php echo e($n['ten_ncc']); ?></b>
                <?php if (!empty($n['sdt_ncc'])): ?>
                  <br><small class="muted"><a href="tel:<?php echo e($n['sdt_ncc']); ?>" style="text-decoration:none;color:var(--text-muted)">📞 <?php echo e($n['sdt_ncc']); ?></a></small>
                <?php endif; ?>
              <?php else: ?>
                <span class="muted">Chưa gán</span>
              <?php endif; ?>
            </td>
            <td class="num"><?php echo rtrim(rtrim(number_format($n['soluong_ton'], 2, '.', ','), '0'), '.'); ?></td>
            <td><span class="badge <?php echo $sapHet ? 'cancel' : 'done'; ?>"><?php echo $sapHet ? 'Sắp hết' : 'Còn hàng'; ?></span></td>
            <?php if (isAdmin()): ?>
              <td>
                <div class="actions">
                  <a class="btn btn-outline btn-sm" href="admin-inventory.php?tab=tonkho&edit=<?php echo (int)$n['id_nl']; ?>">Sửa</a>
                  <form method="post" action="admin-inventory-delete.php" onsubmit="return confirm('Xác nhận xóa nguyên liệu này?');">
                    <input type="hidden" name="id" value="<?php echo (int)$n['id_nl']; ?>">
                    <button class="btn btn-danger btn-sm">Xóa</button>
                  </form>
                </div>
              </td>
            <?php endif; ?>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>
    </section>
    <?php if (isAdmin()): ?>
    <aside class="panel <?php echo $editId ? 'edit-panel' : ''; ?>">
      <h3><?php echo $editId ? 'Sửa nguyên liệu' : 'Thêm nguyên liệu'; ?></h3>
      <form method="post">
        <input type="hidden" name="form_type" value="nguyenlieu">
        <input type="hidden" name="id" value="<?php echo $editId; ?>">
        <div class="field"><label>Tên nguyên liệu</label><input name="ten" value="<?php echo e($editData['ten'] ?? ''); ?>" required></div>
        <div class="field"><label>Nhà cung cấp chính</label>
          <select name="id_ncc">
            <option value="">-- Chọn nhà cung cấp --</option>
            <?php foreach ($dsNCC as $c): ?>
              <option value="<?php echo (int)$c['id_ncc']; ?>" <?php echo ((int)($editData['id_ncc'] ?? 0) === (int)$c['id_ncc']) ? 'selected' : ''; ?>>
                <?php echo e($c['ten']) . ($c['dienthoai'] ? ' (' . e($c['dienthoai']) . ')' : ''); ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="row-2">
          <div class="field"><label>Đơn vị</label><input name="donvi" value="<?php echo e($editData['donvi'] ?? 'kg'); ?>" placeholder="kg, lít, gói..."></div>
          <?php if (!$editId): ?>
            <div class="field"><label>Tồn kho ban đầu</label><input type="number" step="0.01" name="ton" value="0"></div>
          <?php endif; ?>
        </div>
        <div class="field"><label>Mức cảnh báo (sắp hết khi tồn ≤ mức này)</label><input type="number" step="0.01" name="canhbao" value="<?php echo e($editData['muc_canhbao'] ?? 0); ?>"></div>
        <button class="btn btn-primary btn-block" type="submit"><?php echo $editId ? 'Lưu thay đổi' : 'Thêm nguyên liệu'; ?></button>
        <?php if ($editId): ?><a class="btn btn-outline btn-block" style="margin-top:8px" href="admin-inventory.php">Hủy sửa</a><?php endif; ?>
      </form>
    </aside>
    <?php endif; ?>
  </div>

<?php elseif ($tab === 'nhap' || $tab === 'xuat'): ?>
  <div class="crud-layout">
    <section>
      <div class="table-wrap"><table>
        <thead><tr><th>Ngày</th><th>Nguyên liệu</th><th class="num">Số lượng</th><th class="num">Đơn giá</th><?php if ($tab === 'nhap'): ?><th>Nhà cung cấp</th><?php endif; ?><th>Nhân viên</th></tr></thead>
        <tbody>
        <?php $phieu = $KP->byLoai($tab); if (empty($phieu)): ?>
          <tr><td colspan="6" class="muted" style="text-align:center;padding:20px">Chưa có phiếu nào.</td></tr>
        <?php endif; ?>
        <?php foreach ($phieu as $p): ?>
          <tr>
            <td><?php echo date('H:i d/m/Y', strtotime($p['ngay'])); ?></td>
            <td><?php echo e($p['ten_nl']); ?></td>
            <td class="num"><?php echo rtrim(rtrim(number_format($p['soluong'], 2, '.', ','), '0'), '.') . ' ' . e($p['donvi']); ?></td>
            <td class="num"><?php echo formatTien($p['dongia']); ?></td>
            <?php if ($tab === 'nhap'): ?><td><?php echo $p['ten_ncc'] ? e($p['ten_ncc']) : '—'; ?></td><?php endif; ?>
            <td><?php echo $p['ten_nv'] ? e($p['ten_nv']) : '—'; ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>
    </section>
    <aside class="panel">
      <h3>Lập phiếu <?php echo $tab === 'nhap' ? 'nhập' : 'xuất'; ?> kho</h3>
      <form method="post">
        <input type="hidden" name="form_type" value="phieu">
        <input type="hidden" name="loai" value="<?php echo $tab; ?>">
        <div class="field"><label>Nguyên liệu</label>
          <select name="id_nl" id="selectNguyenLieu" required onchange="autoSelectNcc(this)">
            <option value="">-- Chọn nguyên liệu --</option>
            <?php foreach ($dsNguyenlieu as $n): ?>
              <option value="<?php echo (int)$n['id_nl']; ?>" data-ncc="<?php echo (int)($n['id_ncc'] ?? 0); ?>">
                <?php echo e($n['ten']) . ' (còn ' . rtrim(rtrim(number_format($n['soluong_ton'], 2), '0'), '.') . ' ' . e($n['donvi']) . ')'; ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="row-2">
          <div class="field"><label>Số lượng</label><input type="number" step="0.01" min="0.01" name="soluong" required></div>
          <div class="field"><label>Đơn giá (đ)</label><input type="number" step="1000" min="0" name="dongia" value="0"></div>
        </div>
        <?php if ($tab === 'nhap'): ?>
          <div class="field"><label>Nhà cung cấp</label>
            <select name="id_ncc" id="selectNcc">
              <option value="">-- Không chọn --</option>
              <?php foreach ($dsNCC as $c): ?><option value="<?php echo (int)$c['id_ncc']; ?>"><?php echo e($c['ten']); ?></option><?php endforeach; ?>
            </select>
          </div>
          <script>
            function autoSelectNcc(selectEl) {
              var selectedOpt = selectEl.options[selectEl.selectedIndex];
              var nccId = selectedOpt.getAttribute('data-ncc');
              var nccSelect = document.getElementById('selectNcc');
              if (nccSelect && nccId && nccId !== '0') {
                nccSelect.value = nccId;
              }
            }
          </script>
        <?php endif; ?>
        <div class="field"><label>Ghi chú</label><input name="ghichu"></div>
        <button class="btn btn-primary btn-block" type="submit">Lưu phiếu</button>
      </form>
    </aside>
  </div>

<?php else: /* ncc */ ?>
  <div class="crud-layout">
    <section>
      <div class="table-wrap"><table>
        <thead><tr><th>Tên nhà cung cấp</th><th>Điện thoại</th><th>Địa chỉ</th><th>Nguyên liệu cung cấp</th><?php if (isAdmin()): ?><th>Thao tác</th><?php endif; ?></tr></thead>
        <tbody>
        <?php if (empty($dsNCC)): ?>
          <tr><td colspan="5" class="muted" style="text-align:center;padding:20px">Chưa có nhà cung cấp nào.</td></tr>
        <?php endif; ?>
        <?php foreach ($dsNCC as $c): 
          $cCount = $NL->countBySupplier($c['id_ncc']);
        ?>
          <tr>
            <td><b><?php echo e($c['ten']); ?></b></td>
            <td><?php echo e($c['dienthoai']); ?></td>
            <td><?php echo e($c['diachi']); ?></td>
            <td>
              <?php if ($cCount > 0): ?>
                <span class="badge done"><?php echo $cCount; ?> nguyên liệu</span>
              <?php else: ?>
                <span class="muted">Chưa gán món</span>
              <?php endif; ?>
            </td>
            <?php if (isAdmin()): ?>
              <td>
                <div class="actions">
                  <a class="btn btn-outline btn-sm" href="admin-inventory.php?tab=ncc&edit_ncc=<?php echo (int)$c['id_ncc']; ?>">Sửa</a>
                  <form method="post" action="admin-supplier-delete.php" onsubmit="return confirm('Xác nhận xóa nhà cung cấp này?');">
                    <input type="hidden" name="id" value="<?php echo (int)$c['id_ncc']; ?>">
                    <button class="btn btn-danger btn-sm">Xóa</button>
                  </form>
                </div>
              </td>
            <?php endif; ?>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>
    </section>
    <?php if (isAdmin()): ?>
    <aside class="panel <?php echo $editNcc ? 'edit-panel' : ''; ?>">
      <h3><?php echo $editNcc ? 'Sửa nhà cung cấp' : 'Thêm nhà cung cấp'; ?></h3>
      <form method="post">
        <input type="hidden" name="form_type" value="ncc">
        <input type="hidden" name="id" value="<?php echo $editNcc; ?>">
        <div class="field"><label>Tên nhà cung cấp</label><input name="ten" value="<?php echo e($editNccData['ten'] ?? ''); ?>" required></div>
        <div class="field"><label>Điện thoại</label><input name="dienthoai" value="<?php echo e($editNccData['dienthoai'] ?? ''); ?>"></div>
        <div class="field"><label>Địa chỉ</label><input name="diachi" value="<?php echo e($editNccData['diachi'] ?? ''); ?>"></div>
        <button class="btn btn-primary btn-block" type="submit"><?php echo $editNcc ? 'Lưu thay đổi' : 'Thêm'; ?></button>
        <?php if ($editNcc): ?><a class="btn btn-outline btn-block" style="margin-top:8px" href="admin-inventory.php?tab=ncc">Hủy sửa</a><?php endif; ?>
      </form>
    </aside>
    <?php endif; ?>
  </div>
<?php endif; ?>
<?php require __DIR__ . '/includes/admin_bottom.php'; ?>
