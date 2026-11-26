<?php
require_once __DIR__ . '/includes/models/Donhang.php';
require_once __DIR__ . '/includes/models/Douong.php';
require_once __DIR__ . '/includes/models/Ban.php';

$pageTitleAdmin = 'Tạo đơn tại quán';
$activeAdmin = 'order_add';
require __DIR__ . '/includes/admin_top.php';

$db = Database::getInstance()->mysqli();
$DH = new Donhang($db);
$Dd = new Douong($db);
$B = new Ban($db);

$banTrong = $B->listTrong();
$dsDouong = $Dd->all('', 0, true);
$error = '';
$idBanChon = (int)($_GET['ban'] ?? 0);
$ghichu = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $idBanChon = (int)($_POST['id_ban'] ?? 0);
    $ghichu = trim($_POST['ghichu'] ?? '');
    $qty = $_POST['qty'] ?? [];
    $items = [];
    foreach ($qty as $idDrink => $sl) {
        $sl = (int)$sl;
        if ($sl > 0) $items[] = ['id' => (int)$idDrink, 'quantity' => $sl];
    }
    if ($idBanChon <= 0) {
        $error = 'Vui lòng chọn bàn.';
    } elseif (empty($items)) {
        $error = 'Vui lòng chọn ít nhất một món.';
    } else {
        try {
            $kq = $DH->taoDonHang('Khách tại quán', null, null, 'taiquan', $idBanChon, $ghichu !== '' ? $ghichu : null, currentUser()['id'], $items);
            setFlash('success', 'Đã tạo đơn #' . $kq['id'] . ' - tổng tiền ' . formatTien($kq['total']) . '.');
            redirect('admin-order-view.php?id=' . $kq['id']);
        } catch (RuntimeException $ex) {
            $error = $ex->getMessage();
        }
    }
}

$nhom = [];
foreach ($dsDouong as $d) { $nhom[$d['loai'] ?? 'Khác'][] = $d; }
?>
<?php if ($error): ?><div class="notice" style="border-left:4px solid var(--danger)"><?php echo e($error); ?></div><?php endif; ?>
<?php if (empty($banTrong)): ?><div class="notice">Hiện không còn bàn trống.</div><?php endif; ?>
<form method="post" id="posForm">
  <div class="crud-layout">
    <section>
      <?php foreach ($nhom as $tenLoai => $mon): ?>
        <div class="panel" style="margin-bottom:16px">
          <h3><?php echo e($tenLoai); ?></h3>
          <div class="row-2">
            <?php foreach ($mon as $d): ?>
              <div style="display:flex;align-items:center;gap:10px;padding:8px 0;border-bottom:1px solid var(--line)">
                <div class="mini-thumb">☕</div>
                <div style="flex:1">
                  <b><?php echo e($d['ten']); ?></b><br><span class="muted"><?php echo formatTien($d['gia']); ?></span>
                </div>
                <div class="qty" style="width:110px">
                  <button type="button" onclick="doiSL(<?php echo (int)$d['id_douong']; ?>,-1)">-</button>
                  <input type="number" min="0" max="99" class="qty-input" id="qty-<?php echo (int)$d['id_douong']; ?>"
                         name="qty[<?php echo (int)$d['id_douong']; ?>]" value="0" data-price="<?php echo (float)$d['gia']; ?>" oninput="tinhTong()">
                  <button type="button" onclick="doiSL(<?php echo (int)$d['id_douong']; ?>,1)">+</button>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </section>
    <aside class="panel summary">
      <h3>Thông tin đơn</h3>
      <div class="field"><label>Bàn (chỉ hiện bàn trống)</label>
        <select name="id_ban" required>
          <option value="">-- Chọn bàn --</option>
          <?php foreach ($banTrong as $b): ?>
            <option value="<?php echo (int)$b['id_ban']; ?>" <?php echo $idBanChon == $b['id_ban'] ? 'selected' : ''; ?>><?php echo e($b['tenban']); ?> (<?php echo (int)$b['succhua']; ?> chỗ)</option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field"><label>Ghi chú</label><input name="ghichu" value="<?php echo e($ghichu); ?>" placeholder="Ít đường, không đá..."></div>
      <div class="sum-row"><span>Số ly</span><b id="tongLy">0</b></div>
      <div class="sum-row total"><span>Tổng tiền</span><b id="tongTien">0đ</b></div>
      <button class="btn btn-primary btn-block" type="submit" <?php echo empty($banTrong) ? 'disabled' : ''; ?>>Tạo đơn</button>
    </aside>
  </div>
</form>
<script>
function doiSL(id, delta) {
  var input = document.getElementById('qty-' + id);
  input.value = Math.min(99, Math.max(0, (parseInt(input.value) || 0) + delta));
  tinhTong();
}
function tinhTong() {
  var ly = 0, tien = 0;
  document.querySelectorAll('.qty-input').forEach(function (el) {
    var sl = parseInt(el.value) || 0;
    ly += sl;
    tien += sl * parseFloat(el.dataset.price);
  });
  document.getElementById('tongLy').textContent = ly;
  document.getElementById('tongTien').textContent = Math.round(tien).toLocaleString('vi-VN') + 'đ';
}
tinhTong();
</script>
<?php require __DIR__ . '/includes/admin_bottom.php'; ?>
