<?php
require_once __DIR__ . '/includes/db_config.php';
require_once __DIR__ . '/includes/Database.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/models/Loaidouong.php';
require_once __DIR__ . '/includes/models/Douong.php';

$db = Database::getInstance()->mysqli();
$L = new Loaidouong($db);
$D = new Douong($db);

$dsLoai = $L->all();

// Icon và mô tả chi tiết cho từng loại đồ uống
$iconLoai = [
    'Cà phê' => '☕',
    'Trà trái cây' => '🍑',
    'Trà sữa' => '🧋',
    'Sinh tố & Nước ép' => '🥤',
    'Đá xay' => '🧊'
];

$catImages = [
    'Cà phê' => 'assets/images/cat-ca-phe.png',
    'Trà trái cây' => 'assets/images/cat-tra-trai-cay.png',
    'Trà sữa' => 'assets/images/cat-tra-sua.png',
    'Sinh tố & Nước ép' => 'assets/images/cat-sinh-to-nuoc-ep.png',
    'Đá xay' => 'assets/images/cat-da-xay.png'
];

$moTaLoai = [
    'Cà phê' => 'Hạt Robusta Đắk Lắk & Arabica Cầu Đất rang xay mộc mỗi sáng, đậm vị và thơm nồng nàn.',
    'Trà trái cây' => 'Trà pha mới kết hợp trái cây tươi giòn ngọt, vị chua thanh sảng khoái giải nhiệt tuyệt vời.',
    'Trà sữa' => 'Hương vị trà đen/matcha đậm đà quyện cùng sữa béo thơm và trân châu dẻo dai hấp dẫn.',
    'Sinh tố & Nước ép' => 'Nguyên liệu từ 100% trái cây tươi sạch mỗi ngày, không chất bảo quản, bổ sung nhiều vitamin.',
    'Đá xay' => 'Mát lạnh sảng khoái với đá xay nhuyễn hòa quyện lớp kem béo ngậy và hương vị đậm đà.'
];

$pageTitleFull = 'Danh mục đồ uống | Góc Phố Cà Phê';
$activeNav = 'categories';
require __DIR__ . '/includes/site_header.php';
?>
<main class="container">
  <div class="page-title">
    <h1>Danh mục đồ uống</h1>
    <p>Khám phá các nhóm đồ uống đặc sắc được chọn lọc và pha chế từ nguyên liệu tươi mới mỗi ngày.</p>
  </div>

  <div class="cat-card-grid">
    <?php foreach ($dsLoai as $l): ?>
      <?php 
        $tenLoai = $l['tenloai'];
        $icon = $iconLoai[$tenLoai] ?? '☕';
        $mota = $moTaLoai[$tenLoai] ?? 'Các món đồ uống thơm ngon, chất lượng được yêu thích tại Góc Phố Cà Phê.';
        $soMon = (int)$l['so_douong'];
      ?>
      <article class="cat-card">
        <div class="cat-card-header">
          <?php $cImg = $catImages[$tenLoai] ?? ''; ?>
          <?php if ($cImg && file_exists(__DIR__ . '/' . $cImg)): ?>
            <img src="<?php echo $cImg; ?>" alt="<?php echo e($tenLoai); ?>" class="cat-card-thumb">
          <?php else: ?>
            <span class="cat-card-icon"><?php echo $icon; ?></span>
          <?php endif; ?>
          <span class="badge done" style="position:absolute;top:14px;right:14px;box-shadow:0 2px 6px rgba(0,0,0,0.2)"><?php echo $soMon; ?> món</span>
        </div>
        <div class="cat-card-body">
          <h3><?php echo e($tenLoai); ?></h3>
          <p><?php echo e($mota); ?></p>
          <div class="cat-card-footer">
            <span class="muted"><i style="font-style:normal">📋</i> Phục vụ tại quán & giao đi</span>
            <a href="menu.php?loai=<?php echo (int)$l['id_loai']; ?>" class="btn btn-primary btn-sm">Xem sản phẩm →</a>
          </div>
        </div>
      </article>
    <?php endforeach; ?>
  </div>

  <section class="section" style="margin-top:32px">
    <div class="section-head">
      <h2>Gợi ý hôm nay</h2>
      <a href="menu.php">Xem tất cả thực đơn</a>
    </div>
    <div class="grid-4">
      <?php 
        $goiY = array_slice($D->all('', 0, true), 0, 4);
        $thumbClass = ['t2', 't3', 't4', 't5'];
        foreach ($goiY as $i => $d): 
      ?>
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
  </section>
</main>
<?php require __DIR__ . '/includes/site_footer.php'; ?>
