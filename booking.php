<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/models/Datban.php';

$cus = currentCustomer();
$db = Database::getInstance()->mysqli();
$DB = new Datban($db);
$error = '';
$ketQua = null;
$form = [
    'hoten' => $cus['hoten'] ?? '', 'sdt' => $cus['sdt'] ?? '',
    'ngay' => date('Y-m-d'), 'gio' => '10:00', 'sl' => 2, 'khuvuc' => 'trongnha', 'ghichu' => ''
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form['hoten'] = trim($_POST['hoten'] ?? '');
    $form['sdt'] = trim($_POST['sdt'] ?? '');
    $form['ngay'] = $_POST['ngay'] ?? '';
    $form['gio'] = $_POST['gio'] ?? '';
    $form['sl'] = (int)($_POST['sl'] ?? 0);
    $form['khuvuc'] = in_array($_POST['khuvuc'] ?? '', ['trongnha', 'sanvuon', 'phongnhom'], true) ? $_POST['khuvuc'] : 'trongnha';
    $form['ghichu'] = trim($_POST['ghichu'] ?? '');

    $ngayHopLe = DateTime::createFromFormat('Y-m-d', $form['ngay']);
    if ($form['hoten'] === '' || !preg_match('/^0\d{9,10}$/', $form['sdt'])) {
        $error = 'Vui lòng nhập họ tên và số điện thoại hợp lệ (ví dụ: 0901234567).';
    } elseif (!$ngayHopLe || $form['ngay'] < date('Y-m-d')) {
        $error = 'Vui lòng chọn ngày đặt bàn hợp lệ (từ hôm nay trở đi).';
    } elseif (!preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', $form['gio'])) {
        $error = 'Vui lòng chọn giờ đến hợp lệ.';
    } elseif ($form['ngay'] === date('Y-m-d') && substr($form['gio'], 0, 5) <= date('H:i')) {
        $error = 'Giờ đến phải sau thời điểm hiện tại. Vui lòng chọn giờ khác.';
    } elseif ($form['sl'] < 1 || $form['sl'] > 50) {
        $error = 'Số người phải từ 1 đến 50.';
    } elseif ($DB->trungYeuCau($form['sdt'], $form['ngay'], substr($form['gio'], 0, 5) . ':00')) {
        $error = 'Số điện thoại này đã có yêu cầu đặt bàn vào đúng ngày giờ đó. Quán đang xử lý, vui lòng không gửi lại.';
    } else {
        $id = $DB->create($cus['id'] ?? null, $form['hoten'], $form['sdt'], $form['ngay'], $form['gio'] ?: '10:00', $form['sl'], $form['khuvuc'], $form['ghichu'] !== '' ? $form['ghichu'] : null);
        $ketQua = ['id' => $id];
    }
}

$pageTitleFull = 'Đặt bàn | Góc Phố Cà Phê';
$activeNav = 'booking';
require __DIR__ . '/includes/site_header.php';
?>
<main class="container">
<?php if ($ketQua): ?>
  <div class="page-title"><h1>Đặt bàn thành công 🎉</h1></div>
  <div class="panel" style="max-width:560px">
    <p>Yêu cầu đặt bàn <b>#<?php echo (int)$ketQua['id']; ?></b> đã được ghi nhận, đang chờ quán xác nhận.</p>
    <p class="muted" style="margin:10px 0 18px">Quán sẽ gọi lại theo số điện thoại bạn cung cấp để xác nhận bàn trong ít phút.</p>
    <a class="btn btn-primary btn-block" href="index.php">Về trang chủ</a>
  </div>
<?php else: ?>
  <div class="page-title"><h1>Đặt bàn</h1><p>Giữ chỗ trước để không phải chờ. Quán sẽ gọi xác nhận trong ít phút.</p></div>
  <?php if ($error): ?><div class="notice" style="border-left:4px solid var(--danger)"><?php echo e($error); ?></div><?php endif; ?>
  <form class="booking-layout" method="post">
    <section class="panel">
      <div class="form-block">
        <h3>Thông tin đặt bàn</h3>
        <div class="row-2">
          <div class="field"><label for="ngay">Ngày</label><input type="date" id="ngay" name="ngay" value="<?php echo e($form['ngay']); ?>" min="<?php echo date('Y-m-d'); ?>" required></div>
          <div class="field"><label for="gio">Giờ đến</label><input type="time" id="gio" name="gio" value="<?php echo e($form['gio']); ?>" required></div>
        </div>
        <div class="field"><label for="sl">Số người</label><input type="number" id="sl" name="sl" min="1" max="50" value="<?php echo (int)$form['sl']; ?>" required></div>
        <div class="field"><label style="margin-bottom:8px;display:block">Khu vực ngồi</label>
          <div class="zone-grid">
            <label class="zone-option <?php echo $form['khuvuc'] === 'trongnha' ? 'selected' : ''; ?>">
              <input type="radio" name="khuvuc" value="trongnha" <?php echo $form['khuvuc'] === 'trongnha' ? 'checked' : ''; ?> onchange="document.querySelectorAll('.zone-option').forEach(el=>el.classList.remove('selected'));this.closest('.zone-option').classList.add('selected')">
              <img src="assets/images/zone-trong-nha.png" alt="Trong nhà, máy lạnh">
              <div class="zone-info">
                <b>Trong nhà, máy lạnh</b>
                <span>Yên tĩnh, mát mẻ, có ổ điện cắm laptop</span>
              </div>
            </label>
            <label class="zone-option <?php echo $form['khuvuc'] === 'sanvuon' ? 'selected' : ''; ?>">
              <input type="radio" name="khuvuc" value="sanvuon" <?php echo $form['khuvuc'] === 'sanvuon' ? 'checked' : ''; ?> onchange="document.querySelectorAll('.zone-option').forEach(el=>el.classList.remove('selected'));this.closest('.zone-option').classList.add('selected')">
              <img src="assets/images/zone-san-vuon.png" alt="Sân vườn">
              <div class="zone-info">
                <b>Sân vườn</b>
                <span>Thoáng mát, râm mát bóng cây tự nhiên</span>
              </div>
            </label>
            <label class="zone-option <?php echo $form['khuvuc'] === 'phongnhom' ? 'selected' : ''; ?>">
              <input type="radio" name="khuvuc" value="phongnhom" <?php echo $form['khuvuc'] === 'phongnhom' ? 'checked' : ''; ?> onchange="document.querySelectorAll('.zone-option').forEach(el=>el.classList.remove('selected'));this.closest('.zone-option').classList.add('selected')">
              <img src="assets/images/zone-phong-nhom.png" alt="Phòng nhóm">
              <div class="zone-info">
                <b>Phòng nhóm</b>
                <span>Riêng tư (dành cho nhóm từ 6 người)</span>
              </div>
            </label>
          </div>
        </div>
      </div>
      <div class="form-block">
        <h3>Thông tin khách hàng</h3>
        <div class="row-2">
          <div class="field"><label for="hoten">Họ tên</label><input type="text" id="hoten" name="hoten" value="<?php echo e($form['hoten']); ?>" required></div>
          <div class="field"><label for="dt">Điện thoại</label><input type="tel" id="dt" name="sdt" value="<?php echo e($form['sdt']); ?>" placeholder="0901234567" required></div>
        </div>
        <div class="field"><label for="gc">Ghi chú</label><textarea id="gc" name="ghichu" rows="3" placeholder="Cần ổ điện, ghế trẻ em..."><?php echo e($form['ghichu']); ?></textarea></div>
      </div>
    </section>
    <aside class="panel summary">
      <h3>Tóm tắt</h3>
      <div class="sum-row"><span>Số người</span><span><?php echo (int)$form['sl']; ?> khách</span></div>
      <p class="muted">Không cần đặt cọc. Quán giữ bàn 15 phút kể từ giờ hẹn.</p>
      <button class="btn btn-primary btn-block" type="submit">Xác nhận đặt bàn</button>
    </aside>
  </form>
<?php endif; ?>
</main>
<?php require __DIR__ . '/includes/site_footer.php'; ?>
