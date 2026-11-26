<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/models/Nhanvien.php';
require_once __DIR__ . '/includes/models/User.php';
requireAdmin();

$pageTitleAdmin = 'Quản lý người dùng';
$activeAdmin = 'users';
require __DIR__ . '/includes/admin_top.php';

$db = Database::getInstance()->mysqli();
$NV = new Nhanvien($db);
$U = new User($db);
$tab = $_GET['tab'] ?? 'staff';
$error = '';

// ----- Xử lý form nhân viên (thêm/sửa) -----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['form_type']) && $_POST['form_type'] === 'staff') {
    $id = (int)($_POST['id'] ?? 0);
    $hoten = trim($_POST['hoten'] ?? '');
    $sdt = trim($_POST['sdt'] ?? '');
    $vaitro = ($_POST['vaitro'] ?? '') === 'admin' ? 'admin' : 'nhanvien';
    $trangthai = isset($_POST['trangthai']) ? 1 : 0;
    $password = $_POST['password'] ?? '';
    $username = trim($_POST['username'] ?? '');
    $laChinhMinh = ($id === currentUser()['id']);
    if ($laChinhMinh) { $vaitro = 'admin'; $trangthai = 1; }

    if ($id === 0 && !preg_match('/^[a-zA-Z0-9_]{4,30}$/', $username)) {
        $error = 'Tên đăng nhập gồm 4-30 ký tự chữ, số hoặc dấu gạch dưới.';
    } elseif ($hoten === '') {
        $error = 'Vui lòng nhập họ tên.';
    } elseif ($id === 0 && strlen($password) < 6) {
        $error = 'Mật khẩu phải có ít nhất 6 ký tự.';
    } elseif ($password !== '' && strlen($password) < 6) {
        $error = 'Mật khẩu mới phải có ít nhất 6 ký tự.';
    } elseif ($sdt !== '' && !preg_match('/^0\d{9,10}$/', $sdt)) {
        $error = 'Số điện thoại không hợp lệ.';
    } elseif ($id === 0 && $NV->usernameExists($username)) {
        $error = 'Tên đăng nhập này đã được sử dụng.';
    } elseif ($id > 0) {
        $NV->update($id, $hoten, $sdt !== '' ? $sdt : null, $vaitro, $trangthai, $password);
        setFlash('success', 'Đã cập nhật tài khoản.');
        redirect('admin-users.php?tab=staff');
    } else {
        $NV->create($username, $password, $hoten, $sdt !== '' ? $sdt : null, $vaitro);
        setFlash('success', 'Đã tạo tài khoản "' . $username . '".');
        redirect('admin-users.php?tab=staff');
    }
}

// ----- Xử lý khóa/mở khóa khách hàng -----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_customer'])) {
    $id = (int)($_POST['id'] ?? 0);
    $u = $U->find($id);
    if ($u) {
        $U->setTrangthai($id, $u['trangthai'] ? 0 : 1);
        setFlash('success', ($u['trangthai'] ? 'Đã khóa' : 'Đã mở khóa') . ' tài khoản "' . $u['hoten'] . '".');
    }
    redirect('admin-users.php?tab=customers');
}

$editId = (int)($_GET['edit'] ?? 0);
$editData = $editId ? $NV->find($editId) : null;
$formStaff = $editData
    ? ['username' => $editData['username'], 'hoten' => $editData['hoten'], 'sdt' => $editData['sdt'], 'vaitro' => $editData['vaitro'], 'trangthai' => $editData['trangthai']]
    : ['username' => '', 'hoten' => '', 'sdt' => '', 'vaitro' => 'nhanvien', 'trangthai' => 1];
$laChinhMinh = $editId && $editId === currentUser()['id'];

$dsNhanvien = $NV->all();
$dsKhachhang = $U->all();
?>
<div class="tabs">
  <a href="admin-users.php?tab=staff" class="<?php echo $tab === 'staff' ? 'active' : ''; ?>">Nhân viên (<?php echo count($dsNhanvien); ?>)</a>
  <a href="admin-users.php?tab=customers" class="<?php echo $tab === 'customers' ? 'active' : ''; ?>">Khách hàng (<?php echo count($dsKhachhang); ?>)</a>
</div>
<?php if ($error): ?><div class="notice" style="border-left:4px solid var(--danger)"><?php echo e($error); ?></div><?php endif; ?>

<?php if ($tab === 'customers'): ?>
  <div class="table-wrap"><table>
    <thead><tr><th>Họ tên</th><th>Email</th><th>SĐT</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
    <tbody>
    <?php if (empty($dsKhachhang)): ?>
      <tr><td colspan="5" class="muted" style="text-align:center;padding:20px">Chưa có khách hàng đăng ký.</td></tr>
    <?php endif; ?>
    <?php foreach ($dsKhachhang as $u): ?>
      <tr>
        <td><b><?php echo e($u['hoten']); ?></b></td>
        <td><?php echo e($u['email']); ?></td>
        <td><?php echo e($u['sdt']); ?></td>
        <td><span class="badge <?php echo $u['trangthai'] ? 'done' : 'cancel'; ?>"><?php echo $u['trangthai'] ? 'Hoạt động' : 'Đã khóa'; ?></span></td>
        <td>
          <form method="post">
            <input type="hidden" name="id" value="<?php echo (int)$u['id_user']; ?>">
            <input type="hidden" name="toggle_customer" value="1">
            <button class="btn <?php echo $u['trangthai'] ? 'btn-danger' : 'btn-outline'; ?> btn-sm"><?php echo $u['trangthai'] ? 'Khóa' : 'Mở khóa'; ?></button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>

<?php else: ?>
  <div class="crud-layout">
    <section>
      <div class="table-wrap"><table>
        <thead><tr><th>#</th><th>Tên đăng nhập</th><th>Họ tên</th><th>SĐT</th><th>Vai trò</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
        <tbody>
        <?php foreach ($dsNhanvien as $r): ?>
          <tr>
            <td><?php echo (int)$r['id_nhanvien']; ?></td>
            <td><b><?php echo e($r['username']); ?></b></td>
            <td><?php echo e($r['hoten']); ?></td>
            <td><?php echo e($r['sdt']); ?></td>
            <td><span class="badge <?php echo $r['vaitro'] === 'admin' ? '' : 'done'; ?>"><?php echo $r['vaitro'] === 'admin' ? 'Quản trị viên' : 'Nhân viên'; ?></span></td>
            <td><span class="badge <?php echo $r['trangthai'] ? 'done' : 'cancel'; ?>"><?php echo $r['trangthai'] ? 'Hoạt động' : 'Đã khóa'; ?></span></td>
            <td><a class="btn btn-outline btn-sm" href="admin-users.php?edit=<?php echo (int)$r['id_nhanvien']; ?>">Sửa</a></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>
    </section>
    <aside class="panel <?php echo $editId ? 'edit-panel' : ''; ?>">
      <h3><?php echo $editId ? 'Sửa tài khoản: ' . e($formStaff['username']) : 'Thêm nhân viên'; ?></h3>
      <form method="post" autocomplete="off">
        <input type="hidden" name="form_type" value="staff">
        <input type="hidden" name="id" value="<?php echo $editId; ?>">
        <?php if (!$editId): ?>
          <div class="field"><label>Tên đăng nhập</label><input name="username" value="<?php echo e($formStaff['username']); ?>" required></div>
        <?php endif; ?>
        <div class="field"><label><?php echo $editId ? 'Đặt lại mật khẩu (bỏ trống nếu giữ nguyên)' : 'Mật khẩu'; ?></label><input type="password" name="password" minlength="6" <?php echo $editId ? '' : 'required'; ?>></div>
        <div class="field"><label>Họ tên</label><input name="hoten" value="<?php echo e($formStaff['hoten']); ?>" required></div>
        <div class="field"><label>Số điện thoại</label><input name="sdt" value="<?php echo e($formStaff['sdt']); ?>"></div>
        <div class="row-2">
          <div class="field"><label>Vai trò</label>
            <select name="vaitro" <?php echo $laChinhMinh ? 'disabled' : ''; ?>>
              <option value="nhanvien" <?php echo $formStaff['vaitro'] === 'nhanvien' ? 'selected' : ''; ?>>Nhân viên</option>
              <option value="admin" <?php echo $formStaff['vaitro'] === 'admin' ? 'selected' : ''; ?>>Quản trị viên</option>
            </select>
          </div>
          <div class="field"><label>&nbsp;</label><label class="check"><input type="checkbox" name="trangthai" <?php echo $formStaff['trangthai'] ? 'checked' : ''; ?> <?php echo $laChinhMinh ? 'disabled' : ''; ?>> Đang hoạt động</label></div>
        </div>
        <?php if ($laChinhMinh): ?><p class="muted">Bạn không thể tự đổi vai trò hoặc khóa chính tài khoản đang đăng nhập.</p><?php endif; ?>
        <button class="btn btn-primary btn-block" type="submit"><?php echo $editId ? 'Lưu thay đổi' : 'Tạo tài khoản'; ?></button>
        <?php if ($editId): ?><a class="btn btn-outline btn-block" style="margin-top:8px" href="admin-users.php">Hủy sửa</a><?php endif; ?>
      </form>
    </aside>
  </div>
<?php endif; ?>
<?php require __DIR__ . '/includes/admin_bottom.php'; ?>
