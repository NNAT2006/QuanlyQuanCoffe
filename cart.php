<?php
require_once __DIR__ . '/includes/db_config.php';
require_once __DIR__ . '/includes/Database.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/models/Douong.php';

if (session_status() === PHP_SESSION_NONE) { session_start(); }

$db = Database::getInstance()->mysqli();
$D = new Douong($db);

// Khởi tạo mảng giỏ hàng trong Session nếu chưa có
if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$action = $_GET['action'] ?? $_POST['action'] ?? '';

// 1. Thao tác THÊM món vào giỏ hàng (hỗ trợ cả GET và POST)
if ($action === 'add') {
    $id = (int)($_POST['id'] ?? $_GET['id'] ?? 0);
    $qty = max(1, (int)($_POST['qty'] ?? $_GET['qty'] ?? 1));
    $mon = $D->find($id);
    if ($mon && (int)$mon['trangthai'] === 1) {
        if (isset($_SESSION['cart'][$id])) {
            $_SESSION['cart'][$id]['soluong'] = min(99, $_SESSION['cart'][$id]['soluong'] + $qty);
        } else {
            $_SESSION['cart'][$id] = [
                'id'       => (int)$mon['id_douong'],
                'ten'      => $mon['ten'],
                'gia'      => (float)$mon['gia'],
                'hinh_anh' => $mon['hinh_anh'],
                'loai'     => $mon['loai'] ?? '',
                'soluong'  => min(99, $qty)
            ];
        }
        $_SESSION['flash_msg'] = 'Đã thêm "' . $mon['ten'] . '" vào giỏ hàng thành công!';
    }
    header('Location: cart.php');
    exit;
}

// 2. Thao tác CẬP NHẬT số lượng món trong giỏ hàng
if ($action === 'update' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0);
    $qty = (int)($_POST['qty'] ?? 0);
    if ($qty <= 0) {
        unset($_SESSION['cart'][$id]);
        $_SESSION['flash_msg'] = 'Đã xóa món khỏi giỏ hàng.';
    } else {
        if (isset($_SESSION['cart'][$id])) {
            $_SESSION['cart'][$id]['soluong'] = min(99, $qty);
            $_SESSION['flash_msg'] = 'Đã cập nhật số lượng thành công!';
        }
    }
    header('Location: cart.php');
    exit;
}

// 3. Thao tác XÓA một món khỏi giỏ hàng
if ($action === 'delete') {
    $id = (int)($_GET['id'] ?? 0);
    if (isset($_SESSION['cart'][$id])) {
        $ten = $_SESSION['cart'][$id]['ten'] ?? 'món';
        unset($_SESSION['cart'][$id]);
        $_SESSION['flash_msg'] = 'Đã xóa "' . $ten . '" khỏi giỏ hàng.';
    }
    header('Location: cart.php');
    exit;
}

// 4. Thao tác LÀM RỖNG toàn bộ giỏ hàng
if ($action === 'clear') {
    unset($_SESSION['cart']);
    $_SESSION['flash_msg'] = 'Đã xóa toàn bộ giỏ hàng.';
    header('Location: cart.php');
    exit;
}

// 5. Nạp dữ liệu mẫu demo nếu được yêu cầu
if (isset($_GET['demo'])) {
    $_SESSION['cart'] = [];
    $samples = $D->all('', 0, true);
    foreach (array_slice($samples, 0, 3) as $idx => $s) {
        $sid = (int)$s['id_douong'];
        $_SESSION['cart'][$sid] = [
            'id'       => $sid,
            'ten'      => $s['ten'],
            'gia'      => (float)$s['gia'],
            'hinh_anh' => $s['hinh_anh'],
            'loai'     => $s['loai'] ?? '',
            'soluong'  => $idx === 0 ? 2 : 1
        ];
    }
    header('Location: cart.php');
    exit;
}

// Tính tổng số lượng và tổng thành tiền từ $_SESSION['cart']
$cart = $_SESSION['cart'] ?? [];
$tongSoLuong = 0;
$tongTien = 0;
foreach ($cart as $item) {
    $tongSoLuong += (int)$item['soluong'];
    $tongTien += (float)$item['gia'] * (int)$item['soluong'];
}

$flashMsg = $_SESSION['flash_msg'] ?? '';
unset($_SESSION['flash_msg']);

$pageTitleFull = 'Giỏ hàng | Góc Phố Cà Phê';
$activeNav = 'cart';
require __DIR__ . '/includes/site_header.php';
?>
<main class="container">
  <?php if (!empty($flashMsg)): ?>
    <div class="notice" style="border-left:4px solid var(--accent);margin:16px 0;background:#f0fdf4;color:#166534;font-weight:600">
      ✓ <?php echo e($flashMsg); ?>
    </div>
  <?php endif; ?>
  <div class="page-title">
    <h1>Giỏ hàng</h1>
    <p id="cartSubtitle"><?php echo $tongSoLuong; ?> món trong giỏ</p>
  </div>

  <?php if (empty($cart)): ?>
    <div id="cartEmpty" class="panel" style="text-align:center;padding:48px 24px">
      <img src="assets/images/cart-empty.png" alt="Giỏ hàng trống" style="width:180px;height:180px;object-fit:contain;margin-bottom:16px;display:inline-block">
      <h3 style="margin-bottom:8px">Giỏ hàng của bạn đang trống</h3>
      <p class="muted" style="margin-bottom:20px;font-size:1.05rem">Hãy chọn những món đồ uống thơm ngon để thưởng thức nhé!</p>
      <a href="menu.php" class="btn btn-primary">Xem thực đơn ngay</a>
    </div>
  <?php else: ?>
    <div id="cartLayout" class="cart-layout">
      <div>
        <section class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>Sản phẩm</th>
                <th class="num">Đơn giá</th>
                <th class="num" style="text-align:center">Số lượng</th>
                <th class="num">Thành tiền</th>
                <th style="text-align:center">Thao tác</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($cart as $id => $it): 
                $thanhTien = (float)$it['gia'] * (int)$it['soluong'];
                $img = !empty($it['hinh_anh']) && file_exists(__DIR__ . '/' . ltrim($it['hinh_anh'], '/')) 
                     ? ltrim($it['hinh_anh'], '/') : '';
              ?>
                <tr>
                  <td>
                    <div class="cart-product">
                      <?php if ($img): ?>
                        <img src="<?php echo e($img); ?>" alt="<?php echo e($it['ten']); ?>" style="width:64px;height:64px;object-fit:cover;border-radius:8px">
                      <?php else: ?>
                        <div class="thumb" style="width:64px;height:64px;font-size:1.8rem;border-radius:8px">☕</div>
                      <?php endif; ?>
                      <div>
                        <b><?php echo e($it['ten']); ?></b>
                        <?php if (!empty($it['loai'])): ?>
                          <div class="muted" style="font-size:.85rem"><?php echo e($it['loai']); ?></div>
                        <?php endif; ?>
                      </div>
                    </div>
                  </td>
                  <td class="num"><?php echo formatTien($it['gia']); ?></td>
                  <td class="num" style="text-align:center">
                    <form method="post" action="cart.php?action=update" class="qty" style="display:inline-flex">
                      <input type="hidden" name="id" value="<?php echo (int)$id; ?>">
                      <button type="button" onclick="var i=this.nextElementSibling;i.value=Math.max(1,parseInt(i.value)-1);this.form.submit()">−</button>
                      <input type="number" name="qty" value="<?php echo (int)$it['soluong']; ?>" min="1" max="99" onchange="this.form.submit()">
                      <button type="button" onclick="var i=this.previousElementSibling;i.value=Math.min(99,parseInt(i.value)+1);this.form.submit()">+</button>
                    </form>
                  </td>
                  <td class="num"><b><?php echo formatTien($thanhTien); ?></b></td>
                  <td style="text-align:center">
                    <a href="cart.php?action=delete&id=<?php echo (int)$id; ?>" 
                       class="btn btn-danger btn-sm"
                       onclick="return confirm('Bạn có chắc muốn xóa món này khỏi giỏ hàng?')">Xóa</a>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </section>
        
        <div style="display:flex;justify-content:space-between;align-items:center;margin-top:16px">
          <a href="menu.php" class="btn btn-outline">+ Thêm món khác</a>
          <a href="cart.php?action=clear" 
             class="btn btn-outline btn-sm" 
             style="color:var(--danger);border-color:var(--danger)"
             onclick="return confirm('Bạn có chắc chắn muốn xóa toàn bộ giỏ hàng?')">Xóa sạch giỏ hàng</a>
        </div>
      </div>

      <aside class="panel summary">
        <h3>Tổng đơn hàng</h3>
        <div class="sum-row">
          <span>Tổng số lượng</span>
          <span id="sumCount"><b><?php echo $tongSoLuong; ?></b> món</span>
        </div>
        <div class="sum-row total">
          <span>Tổng tiền thanh toán</span>
          <span id="sumTotal" style="color:var(--green)"><?php echo formatTien($tongTien); ?></span>
        </div>
        <a href="checkout.php" class="btn btn-primary btn-block" style="margin-top:16px">Tiến hành đặt hàng giao tận nơi →</a>
        <a href="menu.php" class="btn btn-outline btn-block" style="margin-top:8px">Tiếp tục chọn món</a>
      </aside>
    </div>
  <?php endif; ?>
</main>
<?php require __DIR__ . '/includes/site_footer.php'; ?>
