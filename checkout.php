<?php
require_once __DIR__ . '/includes/db_config.php';
require_once __DIR__ . '/includes/Database.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/models/Donhang.php';

if (session_status() === PHP_SESSION_NONE) { session_start(); }

$cus = currentCustomer();
$cart = $_SESSION['cart'] ?? [];
$error = '';
$ketQua = null;
$hoten = $cus['hoten'] ?? ''; 
$sdt = $cus['sdt'] ?? ''; 
$diachi = ''; 
$ghichu = '';

// Tính tổng tiền từ $_SESSION['cart']
$tongSoLuong = 0;
$tongTien = 0;
foreach ($cart as $it) {
    $tongSoLuong += (int)$it['soluong'];
    $tongTien += (float)$it['gia'] * (int)$it['soluong'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $hoten = trim($_POST['hoten'] ?? '');
    $sdt = trim($_POST['sdt'] ?? '');
    $diachi = trim($_POST['diachi'] ?? '');
    $ghichu = trim($_POST['ghichu'] ?? '');

    $items = [];
    foreach ($cart as $id => $r) {
        if (!empty($id) && !empty($r['soluong'])) {
            $items[] = ['id' => (int)$id, 'quantity' => (int)$r['soluong']];
        }
    }

    if ($hoten === '' || $sdt === '' || $diachi === '') {
        $error = 'Vui lòng nhập đầy đủ họ tên, số điện thoại và địa chỉ giao hàng.';
    } elseif (!preg_match('/^0\d{9,10}$/', $sdt)) {
        $error = 'Số điện thoại không hợp lệ (ví dụ: 0901234567).';
    } elseif (empty($items)) {
        $error = 'Giỏ hàng đang trống. Vui lòng chọn món trước khi đặt hàng.';
    } else {
        try {
            $db = Database::getInstance()->mysqli();
            $DH = new Donhang($db);
            $kq = $DH->taoDonHang(
                mb_substr($hoten, 0, 255),
                $sdt,
                mb_substr($diachi, 0, 255),
                'giaohang',
                null,
                $ghichu !== '' ? mb_substr($ghichu, 0, 255) : null,
                null,
                $items,
                $cus['id'] ?? null
            );
            $ketQua = ['id' => $kq['id'], 'total' => $kq['total'], 'sdt' => $sdt];
            // Xóa sạch giỏ hàng trong Session sau khi tạo đơn hàng thành công
            unset($_SESSION['cart']);
        } catch (RuntimeException $ex) {
            $error = $ex->getMessage();
        } catch (Throwable $ex) {
            $error = 'Không thể tạo đơn hàng. Vui lòng thử lại sau.';
        }
    }
}

$pageTitleFull = 'Đặt hàng giao tận nơi | Góc Phố Cà Phê';
$activeNav = '';
require __DIR__ . '/includes/site_header.php';
?>
<main class="container">
<?php if ($ketQua): ?>
  <div class="page-title"><h1>Đặt hàng thành công 🎉</h1></div>
  <div class="panel" style="max-width:560px;margin:0 auto;text-align:center">
    <img src="assets/images/order-success.png" alt="Đặt hàng thành công" style="width:140px;height:140px;object-fit:contain;margin:0 auto 16px;display:block">
    <h2 style="margin-bottom:8px">Đã tiếp nhận đơn hàng #<?php echo (int)$ketQua['id']; ?></h2>
    <p style="font-size:1.15rem;margin:12px 0">Tổng thanh toán: <b style="color:var(--green);font-size:1.35rem"><?php echo formatTien($ketQua['total']); ?></b></p>
    <p class="muted" style="margin:10px 0 20px">Quán đang tiến hành pha chế và giao tới bạn trong ít phút theo số điện thoại <b><?php echo e($ketQua['sdt']); ?></b>.</p>
    <a class="btn btn-primary btn-block" href="order-edit.php?id=<?php echo (int)$ketQua['id']; ?>&sdt=<?php echo urlencode($ketQua['sdt']); ?>">Xem chi tiết & Theo dõi đơn hàng</a>
    <a class="btn btn-outline btn-block" href="menu.php" style="margin-top:10px">Tiếp tục mua sắm</a>
  </div>
<?php else: ?>
  <div class="page-title"><h1>Đặt hàng</h1><p>Đơn giao tận nơi — quán chuẩn bị theo giỏ hàng hiện tại của bạn.</p></div>
  <?php if ($error): ?><div class="notice" style="border-left:4px solid var(--danger)"><?php echo e($error); ?></div><?php endif; ?>

  <?php if (empty($cart)): ?>
    <div class="notice">Giỏ hàng đang trống. <a href="menu.php"><b>Chọn món ngay</b></a> trước khi đặt hàng.</div>
  <?php else: ?>
    <form class="booking-layout" method="post" id="bookingForm">
      <section class="panel">
        <div class="form-block">
          <h3>Món đã chọn</h3>
          <div id="bookingItems">
            <?php foreach ($cart as $it): ?>
              <div class="sum-row" style="border-bottom:1px dashed var(--line);padding:8px 0">
                <span><?php echo e($it['ten']); ?> × <b><?php echo (int)$it['soluong']; ?></b></span>
                <span><?php echo formatTien($it['gia'] * $it['soluong']); ?></span>
              </div>
            <?php endforeach; ?>
          </div>
        </div>

        <div class="form-block">
          <h3>Thông tin giao hàng</h3>
          <div class="row-2">
            <div class="field">
              <label for="hoten">Họ tên</label>
              <input type="text" id="hoten" name="hoten" value="<?php echo e($hoten); ?>" required>
            </div>
            <div class="field">
              <label for="dt">Điện thoại</label>
              <input type="tel" id="dt" name="sdt" value="<?php echo e($sdt); ?>" placeholder="0901234567" required>
            </div>
          </div>
          <div class="field">
            <label for="dc">Địa chỉ giao</label>
            <input type="text" id="dc" name="diachi" value="<?php echo e($diachi); ?>" required>
          </div>
          <div class="field">
            <label for="gc">Ghi chú</label>
            <textarea id="gc" name="ghichu" rows="3" placeholder="Ít đường, giao trước 10h..."><?php echo e($ghichu); ?></textarea>
          </div>
        </div>
      </section>

      <aside class="panel summary">
        <h3>Tóm tắt đơn hàng</h3>
        <div class="sum-row">
          <span>Số lượng</span>
          <span><b><?php echo $tongSoLuong; ?></b> món</span>
        </div>
        <div class="sum-row total">
          <span>Tổng tiền</span>
          <span style="color:var(--green)"><?php echo formatTien($tongTien); ?></span>
        </div>
        <button class="btn btn-primary btn-block" type="submit" id="submitBtn">Xác nhận đặt hàng</button>
        <a href="cart.php" class="btn btn-outline btn-block" style="margin-top:8px">← Quay lại giỏ hàng</a>
      </aside>
    </form>
  <?php endif; ?>
<?php endif; ?>
</main>
<?php require __DIR__ . '/includes/site_footer.php'; ?>
