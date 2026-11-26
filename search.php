<?php
require_once __DIR__ . '/includes/db_config.php';
require_once __DIR__ . '/includes/Database.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/models/Douong.php';

$db = Database::getInstance()->mysqli();
$D = new Douong($db);
$keyword = trim($_GET['q'] ?? '');
$list = $keyword !== '' ? $D->all($keyword, 0, true) : [];
$iconLoai = ['Cà phê' => '☕', 'Trà trái cây' => '🍑', 'Trà sữa' => '🧋', 'Sinh tố & Nước ép' => '🥤', 'Đá xay' => '🧊'];

$pageTitleFull = 'Tìm kiếm | Góc Phố Cà Phê';
$activeNav = 'search';
require __DIR__ . '/includes/site_header.php';
?>
<section class="search-hero">
  <div class="container">
    <form class="search-bar" action="search.php" method="get">
      <input type="search" name="q" value="<?php echo e($keyword); ?>" placeholder="Tìm theo tên món: bạc xỉu, cà phê sữa, trà đào..." aria-label="Tìm theo tên món">
      <button class="btn btn-primary" type="submit">Tìm kiếm</button>
    </form>
  </div>
</section>
<main class="container">
  <?php if ($keyword === ''): ?>
    <p class="muted" style="margin:20px 0">Nhập từ khóa để tìm món trong thực đơn.</p>
  <?php else: ?>
    <p class="muted" style="margin:20px 0">Kết quả tìm kiếm: <b><?php echo count($list); ?> món</b> cho "<?php echo e($keyword); ?>"</p>
    <?php if (empty($list)): ?>
      <p class="muted">Không tìm thấy món phù hợp. Thử một từ khóa khác hoặc xem <a href="menu.php">toàn bộ thực đơn</a>.</p>
    <?php endif; ?>
    <?php foreach ($list as $d): ?>
      <article class="result-item">
        <?php if (!empty($d['hinh_anh']) && file_exists(__DIR__ . '/' . ltrim($d['hinh_anh'], '/'))): ?>
          <img class="thumb" src="<?php echo e(ltrim($d['hinh_anh'], '/')); ?>" alt="<?php echo e($d['ten']); ?>">
        <?php else: ?>
          <div class="thumb"><?php echo $iconLoai[$d['loai']] ?? '☕'; ?></div>
        <?php endif; ?>
        <div>
          <h3><?php echo e($d['ten']); ?></h3>
          <p class="muted"><?php echo e($d['loai'] ?? 'Chưa phân loại'); ?></p>
        </div>
        <div class="actions" style="flex-direction:column;align-items:flex-end">
          <span class="price"><?php echo formatTien($d['gia']); ?></span>
          <a href="detail.php?id=<?php echo (int)$d['id_douong']; ?>" class="btn btn-primary btn-sm">Xem chi tiết</a>
        </div>
      </article>
    <?php endforeach; ?>
  <?php endif; ?>
</main>
<?php require __DIR__ . '/includes/site_footer.php'; ?>
