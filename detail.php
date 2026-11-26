<?php
require_once __DIR__ . '/includes/db_config.php';
require_once __DIR__ . '/includes/Database.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/models/Douong.php';

$db = Database::getInstance()->mysqli();
$D = new Douong($db);
$id = (int)($_GET['id'] ?? 0);
$mon = $D->find($id);
if (!$mon || (int)$mon['trangthai'] !== 1) {
    $pageTitleFull = 'Món không tồn tại | Góc Phố Cà Phê';
    $activeNav = 'menu';
    require __DIR__ . '/includes/site_header.php';
    echo '<main class="container" style="padding:60px 20px;text-align:center"><div class="panel" style="max-width:520px;margin:0 auto;padding:40px 24px"><div style="font-size:3rem;margin-bottom:12px">☕</div><h2>Món không tồn tại</h2><p class="muted" style="margin-top:8px">Món đồ uống này hiện không tồn tại hoặc đã tạm ngừng phục vụ tại quán.</p><a href="menu.php" class="btn btn-primary" style="margin-top:20px">Quay lại thực đơn</a></div></main>';
    require __DIR__ . '/includes/site_footer.php';
    exit;
}
$lienQuan = array_slice(array_filter($D->all('', (int)$mon['id_loai'], true), fn($d) => (int)$d['id_douong'] !== $id), 0, 3);

$iconLoai = ['Cà phê' => '☕', 'Trà trái cây' => '🍑', 'Trà sữa' => '🧋', 'Sinh tố & Nước ép' => '🥤', 'Đá xay' => '🧊'];
$imgWeb = $mon['hinh_anh'] ? ltrim($mon['hinh_anh'], '/') : '';

$pageTitleFull = e($mon['ten']) . ' | Góc Phố Cà Phê';
$activeNav = 'menu';
require __DIR__ . '/includes/site_header.php';
?>
<main class="container">
  <p class="breadcrumb"><a href="menu.php">Thực đơn</a> / <?php echo e($mon['ten']); ?></p>
  <div class="detail">
    <div>
      <?php if ($imgWeb): ?>
        <img class="thumb" src="<?php echo e($imgWeb); ?>" alt="<?php echo e($mon['ten']); ?>" style="object-fit:cover">
      <?php else: ?>
        <div class="thumb"><?php echo $iconLoai[$mon['loai']] ?? '☕'; ?></div>
      <?php endif; ?>
    </div>
    <div class="detail-info">
      <p class="muted"><?php echo e($mon['loai'] ?? 'Chưa phân loại'); ?></p>
      <h1><?php echo e($mon['ten']); ?></h1>
      <p class="price"><?php echo formatTien($mon['gia']); ?></p>
      <div style="background:#fefce8;border:1px solid #fef08a;border-radius:8px;padding:12px 14px;margin:14px 0;font-size:0.9rem;color:#713f12">
        <b style="display:flex;align-items:center;gap:6px">🌿 Cam kết chất lượng & Nguồn gốc nguyên liệu:</b>
        <span style="display:block;margin-top:4px">
          Sử dụng 100% nguyên liệu sạch từ đối tác cung cấp uy tín của quán (Cầu Đất Farm Đà Lạt, Vinamilk, Trà Bảo Lộc Hương Việt).
        </span>
      </div>
      <p class="muted">Pha chế tươi theo từng đơn, có thể yêu cầu ít đường/ít đá khi ghi chú lúc đặt hàng.</p>
      <form method="post" action="cart.php" class="buy-row">
        <input type="hidden" name="action" value="add">
        <input type="hidden" name="id" value="<?php echo (int)$mon['id_douong']; ?>">
        <div class="qty">
          <button type="button" onclick="var i=document.getElementById('qtyInput');i.value=Math.max(1,(parseInt(i.value)||1)-1)">-</button>
          <input type="number" id="qtyInput" name="qty" value="1" min="1" max="99">
          <button type="button" onclick="var i=document.getElementById('qtyInput');i.value=Math.min(99,(parseInt(i.value)||1)+1)">+</button>
        </div>
        <button type="submit" class="btn btn-primary">Thêm vào giỏ</button>
        <a href="cart.php" class="btn btn-outline">Xem giỏ hàng</a>
      </form>
    </div>
  </div>

  <?php if (!empty($lienQuan)): ?>
  <section class="section" style="padding-top:0">
    <div class="section-head"><h2>Món cùng loại</h2></div>
    <div class="grid-3">
      <?php foreach ($lienQuan as $d): ?>
        <article class="card">
          <?php if (!empty($d['hinh_anh']) && file_exists(__DIR__ . '/' . ltrim($d['hinh_anh'], '/'))): ?>
            <img class="thumb" src="<?php echo e(ltrim($d['hinh_anh'], '/')); ?>" alt="<?php echo e($d['ten']); ?>">
          <?php else: ?>
            <div class="thumb t2"><?php echo $iconLoai[$d['loai']] ?? '☕'; ?></div>
          <?php endif; ?>
          <div class="card-body">
            <h3><?php echo e($d['ten']); ?></h3>
            <p class="price"><?php echo formatTien($d['gia']); ?></p>
            <div class="card-actions">
              <a href="detail.php?id=<?php echo (int)$d['id_douong']; ?>" class="btn btn-outline btn-sm">Chi tiết</a>
              <a href="cart.php?action=add&id=<?php echo (int)$d['id_douong']; ?>" class="btn btn-primary btn-sm">+ Giỏ</a>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </section>
  <?php endif; ?>
</main>
<?php require __DIR__ . '/includes/site_footer.php'; ?>
