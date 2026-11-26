<?php
require_once __DIR__ . '/includes/db_config.php';
require_once __DIR__ . '/includes/Database.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/models/Douong.php';
require_once __DIR__ . '/includes/models/Loaidouong.php';

$db = Database::getInstance()->mysqli();
$D = new Douong($db);
$L = new Loaidouong($db);

$dsLoai = $L->all();
$noiBat = array_slice($D->all('', 0, true), 0, 8); // món đang bán, lấy 8 món đầu làm "bán chạy"
$bangMonHomNay = array_slice($noiBat, 0, 5);

// Icon minh họa theo tên loại (chỉ để hiển thị đẹp hơn, không ảnh hưởng dữ liệu)
$iconLoai = ['Cà phê' => '☕', 'Trà trái cây' => '🍑', 'Trà sữa' => '🧋', 'Sinh tố & Nước ép' => '🥤', 'Đá xay' => '🧊'];
$catImages = [
    'Cà phê' => 'assets/images/cat-ca-phe.png',
    'Trà trái cây' => 'assets/images/cat-tra-trai-cay.png',
    'Trà sữa' => 'assets/images/cat-tra-sua.png',
    'Sinh tố & Nước ép' => 'assets/images/cat-sinh-to-nuoc-ep.png',
    'Đá xay' => 'assets/images/cat-da-xay.png'
];
$thumbClass = ['t2', 't3', 't4', 't5', 't6'];

$pageTitleFull = 'Trang chủ | Góc Phố Cà Phê';
$activeNav = 'home';
require __DIR__ . '/includes/site_header.php';
?>
<main>
  <section class="hero">
    <div class="container">
      <div>
        <h1>Cà phê rang mới mỗi sáng, đặt trước để nhận nhanh</h1>
        <p>Chọn món và đặt giao tận nơi, hoặc ghé quán dùng tại chỗ. Quán chuẩn bị sẵn để bạn không phải chờ.</p>
        <form class="search-bar" action="search.php" method="get">
          <input type="search" name="q" placeholder="Tìm theo tên món: bạc xỉu, cà phê sữa, trà đào..." aria-label="Tìm theo tên món">
          <button class="btn btn-primary" type="submit">Tìm kiếm</button>
        </form>
      </div>
      <aside class="board">
        <h3>Bảng món hôm nay</h3>
        <ul>
          <?php foreach ($bangMonHomNay as $m): ?>
            <li><span><?php echo e($m['ten']); ?></span><b><?php echo formatTien($m['gia']); ?></b></li>
          <?php endforeach; ?>
        </ul>
      </aside>
    </div>
  </section>

  <section class="section">
    <div class="container">
      <div class="section-head"><h2>Danh mục</h2><a href="categories.php">Xem tất cả danh mục</a></div>
      <div class="cat-grid">
        <?php foreach ($dsLoai as $l): 
          $cImg = $catImages[$l['tenloai']] ?? '';
        ?>
          <a class="cat" href="menu.php?loai=<?php echo (int)$l['id_loai']; ?>">
            <?php if ($cImg && file_exists(__DIR__ . '/' . $cImg)): ?>
              <img src="<?php echo $cImg; ?>" alt="<?php echo e($l['tenloai']); ?>" class="cat-img">
            <?php else: ?>
              <i><?php echo $iconLoai[$l['tenloai']] ?? '☕'; ?></i>
            <?php endif; ?>
            <span><?php echo e($l['tenloai']); ?></span>
          </a>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <section class="section" style="padding-top:0">
    <div class="container">
      <div class="section-head"><h2>Món bán chạy</h2><a href="menu.php">Xem toàn bộ thực đơn</a></div>
      <div class="grid-4">
      <?php foreach ($noiBat as $i => $d): ?>
        <article class="card">
          <?php if (!empty($d['hinh_anh']) && file_exists(__DIR__ . '/' . ltrim($d['hinh_anh'], '/'))): ?>
            <img class="thumb" src="<?php echo e(ltrim($d['hinh_anh'], '/')); ?>" alt="<?php echo e($d['ten']); ?>">
          <?php else: ?>
            <div class="thumb <?php echo $thumbClass[$i % count($thumbClass)]; ?>"><?php echo $iconLoai[$d['loai']] ?? '☕'; ?></div>
          <?php endif; ?>
          <div class="card-body">
            <h3><?php echo e($d['ten']); ?></h3>
            <p class="muted"><?php echo e($d['loai'] ?? ''); ?></p>
            <p class="price"><?php echo formatTien($d['gia']); ?></p>
            <div class="card-actions">
              <a href="detail.php?id=<?php echo (int)$d['id_douong']; ?>" class="btn btn-outline btn-sm">Chi tiết</a>
              <a href="cart.php?action=add&id=<?php echo (int)$d['id_douong']; ?>" class="btn btn-primary btn-sm">+ Giỏ</a>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
      </div>
    </div>
  </section>

  <section class="section" style="padding-top:0">
    <div class="container intro">
      <img src="assets/images/intro-quan.png" alt="Không gian quán Góc Phố Cà Phê" class="intro-img">
      <div>
        <h2>Một góc nhỏ để làm việc và trò chuyện</h2>
        <p>Góc Phố mở cửa từ năm 2019 với hạt cà phê Robusta Đắk Lắk và Arabica Cầu Đất, rang tại quán mỗi ngày. Không gian có ổ điện, wifi mạnh và khu ngồi nhóm.</p>
        <p><a class="btn btn-outline" href="menu.php" style="margin-top:8px">Đặt món ngay</a></p>
      </div>
    </div>
  </section>

  <section class="container" style="margin-bottom:40px">
    <div class="promo-card">
      <img src="assets/images/banner-khuyen-mai.png" alt="Khuyến mãi Mua 2 tặng 1" class="promo-img">
      <div class="promo-content">
        <span class="badge done" style="font-size:.85rem;margin-bottom:6px">Ưu đãi trong tuần</span>
        <h3>Mua 2 tặng 1 mỗi thứ Tư</h3>
        <p>Áp dụng cho toàn bộ món cà phê, từ 14:00 đến 17:00 khi đặt món tại quán hoặc qua website.</p>
        <a href="menu.php" class="btn btn-primary">Đặt món nhận ưu đãi</a>
      </div>
    </div>
  </section>
</main>
<?php require __DIR__ . '/includes/site_footer.php'; ?>
