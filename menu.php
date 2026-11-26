<?php
require_once __DIR__ . '/includes/db_config.php';
require_once __DIR__ . '/includes/Database.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/models/Douong.php';
require_once __DIR__ . '/includes/models/Loaidouong.php';

$db = Database::getInstance()->mysqli();
$D = new Douong($db);
$L = new Loaidouong($db);

$idLoai = (int)($_GET['loai'] ?? 0);
$keyword = trim($_GET['q'] ?? '');
$gia = $_GET['gia'] ?? '';
$sort = $_GET['sort'] ?? '';

$list = $D->all($keyword, $idLoai, true);

// Lọc theo khoảng giá (thực hiện ở PHP vì model chỉ hỗ trợ lọc theo từ khóa/loại)
if ($gia === 'lt30') {
    $list = array_values(array_filter($list, fn($d) => (float)$d['gia'] < 30000));
} elseif ($gia === '30-45') {
    $list = array_values(array_filter($list, fn($d) => (float)$d['gia'] >= 30000 && (float)$d['gia'] <= 45000));
} elseif ($gia === 'gt45') {
    $list = array_values(array_filter($list, fn($d) => (float)$d['gia'] > 45000));
}
// Sắp xếp
if ($sort === 'gia_asc') usort($list, fn($a, $b) => $a['gia'] <=> $b['gia']);
elseif ($sort === 'gia_desc') usort($list, fn($a, $b) => $b['gia'] <=> $a['gia']);

// Phân trang danh sách món đồ uống
$totalItems = count($list);
$perPage = 6; // 6 món mỗi trang (2 hàng x 3 cột chuẩn giao diện)
$totalPages = max(1, (int)ceil($totalItems / $perPage));
$page = max(1, (int)($_GET['page'] ?? 1));
if ($page > $totalPages) $page = $totalPages;
$offset = ($page - 1) * $perPage;
$pagedList = array_slice($list, $offset, $perPage);

$dsLoai = $L->all();
$iconLoai = ['Cà phê' => '☕', 'Trà trái cây' => '🍑', 'Trà sữa' => '🧋', 'Sinh tố & Nước ép' => '🥤', 'Đá xay' => '🧊'];
$thumbClass = ['t2', 't3', 't4', 't5', 't6'];

$tenLoaiHienTai = '';
if ($idLoai > 0) {
    foreach ($dsLoai as $l) {
        if ((int)$l['id_loai'] === $idLoai) {
            $tenLoaiHienTai = $l['tenloai'];
            break;
        }
    }
}

function menuUrl(array $extra) {
    $q = array_merge($_GET, $extra);
    $q = array_filter($q, fn($v) => $v !== '' && $v !== null);
    return 'menu.php' . ($q ? '?' . http_build_query($q) : '');
}

$pageTitleFull = ($tenLoaiHienTai ? $tenLoaiHienTai . ' | ' : '') . 'Thực đơn | Góc Phố Cà Phê';
$activeNav = 'menu';
require __DIR__ . '/includes/site_header.php';
?>
<main class="container">
  <?php if ($tenLoaiHienTai): ?>
    <p class="breadcrumb"><a href="index.php">Trang chủ</a> / <a href="categories.php">Danh mục</a> / <?php echo e($tenLoaiHienTai); ?></p>
    <div class="page-title">
      <h1>Danh mục: <?php echo e($tenLoaiHienTai); ?></h1>
      <p><?php echo $totalItems; ?> món thuộc nhóm này<?php if ($totalPages > 1): ?> • Trang <?php echo $page; ?>/<?php echo $totalPages; ?><?php endif; ?> • <a href="menu.php" style="color:var(--danger);font-weight:600">✕ Bỏ lọc danh mục</a></p>
    </div>
  <?php else: ?>
    <div class="page-title">
      <h1>Thực đơn</h1>
      <p><?php echo $totalItems; ?> món đang phục vụ<?php if ($totalPages > 1): ?> • Trang <?php echo $page; ?>/<?php echo $totalPages; ?> (Hiển thị món <?php echo ($totalItems > 0 ? $offset + 1 : 0); ?> - <?php echo min($totalItems, $offset + $perPage); ?>)<?php endif; ?></p>
    </div>
  <?php endif; ?>
  <div class="with-sidebar">
    <aside class="filters">
      <form method="get">
        <?php if ($keyword !== ''): ?><input type="hidden" name="q" value="<?php echo e($keyword); ?>"><?php endif; ?>
        <?php if ($sort !== ''): ?><input type="hidden" name="sort" value="<?php echo e($sort); ?>"><?php endif; ?>
        <div class="filter-group">
          <h3>Danh mục</h3>
          <label class="check"><input type="radio" name="loai" value="0" onchange="this.form.submit()" <?php echo $idLoai === 0 ? 'checked' : ''; ?>> Tất cả danh mục</label>
          <?php foreach ($dsLoai as $l): ?>
            <label class="check"><input type="radio" name="loai" value="<?php echo (int)$l['id_loai']; ?>" onchange="this.form.submit()" <?php echo $idLoai === (int)$l['id_loai'] ? 'checked' : ''; ?>> <?php echo e($l['tenloai']); ?></label>
          <?php endforeach; ?>
        </div>
        <div class="filter-group">
          <h3>Mức giá</h3>
          <label class="check"><input type="radio" name="gia" value="" onchange="this.form.submit()" <?php echo $gia === '' ? 'checked' : ''; ?>> Tất cả</label>
          <label class="check"><input type="radio" name="gia" value="lt30" onchange="this.form.submit()" <?php echo $gia === 'lt30' ? 'checked' : ''; ?>> Dưới 30.000đ</label>
          <label class="check"><input type="radio" name="gia" value="30-45" onchange="this.form.submit()" <?php echo $gia === '30-45' ? 'checked' : ''; ?>> 30.000đ - 45.000đ</label>
          <label class="check"><input type="radio" name="gia" value="gt45" onchange="this.form.submit()" <?php echo $gia === 'gt45' ? 'checked' : ''; ?>> Trên 45.000đ</label>
        </div>
        <button class="btn btn-primary btn-block" type="submit">Áp dụng</button>
      </form>
    </aside>
    <section>
      <form method="get" class="toolbar">
        <input type="hidden" name="loai" value="<?php echo $idLoai; ?>">
        <input type="hidden" name="gia" value="<?php echo e($gia); ?>">
        <input type="text" name="q" value="<?php echo e($keyword); ?>" placeholder="Tìm theo tên món" style="max-width:240px">
        <select name="sort" aria-label="Sắp xếp" onchange="this.form.submit()">
          <option value="" <?php echo $sort === '' ? 'selected' : ''; ?>>Mặc định</option>
          <option value="gia_asc" <?php echo $sort === 'gia_asc' ? 'selected' : ''; ?>>Giá thấp đến cao</option>
          <option value="gia_desc" <?php echo $sort === 'gia_desc' ? 'selected' : ''; ?>>Giá cao đến thấp</option>
        </select>
        <button class="btn btn-outline btn-sm" type="submit">Lọc</button>
      </form>
      <?php if (empty($list)): ?>
        <div class="panel" style="text-align:center;padding:48px 20px;margin-top:20px">
          <div style="font-size:3rem;margin-bottom:12px">🔍</div>
          <h3>Không tìm thấy món nào phù hợp</h3>
          <p class="muted" style="margin-top:6px">Hãy thử tìm với từ khóa khác hoặc điều chỉnh lại bộ lọc mức giá và danh mục.</p>
          <a href="menu.php" class="btn btn-outline" style="margin-top:16px">✕ Bỏ toàn bộ bộ lọc</a>
        </div>
      <?php else: ?>
      <div class="grid-3">
      <?php foreach ($pagedList as $i => $d): ?>
        <article class="card">
          <?php if (!empty($d['hinh_anh']) && file_exists(__DIR__ . '/' . ltrim($d['hinh_anh'], '/'))): ?>
            <img class="thumb" src="<?php echo e(ltrim($d['hinh_anh'], '/')); ?>" alt="<?php echo e($d['ten']); ?>">
          <?php else: ?>
            <div class="thumb <?php echo $thumbClass[$i % count($thumbClass)]; ?>"><?php echo $iconLoai[$d['loai']] ?? '☕'; ?></div>
          <?php endif; ?>
          <div class="card-body">
            <h3><?php echo e($d['ten']); ?></h3>
            <p class="muted"><?php echo e($d['loai'] ?? 'Chưa phân loại'); ?></p>
            <p class="price"><?php echo formatTien($d['gia']); ?></p>
            <div class="card-actions">
              <a href="detail.php?id=<?php echo (int)$d['id_douong']; ?>" class="btn btn-outline btn-sm">Chi tiết</a>
              <a href="cart.php?action=add&id=<?php echo (int)$d['id_douong']; ?>" class="btn btn-primary btn-sm">+ Giỏ</a>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
      </div>

      <?php if ($totalPages > 1): ?>
        <nav class="pagination" aria-label="Phân trang thực đơn">
          <?php if ($page > 1): ?>
            <a href="<?php echo e(menuUrl(['page' => $page - 1])); ?>">« Trước</a>
          <?php else: ?>
            <span class="disabled">« Trước</span>
          <?php endif; ?>

          <?php for ($p = 1; $p <= $totalPages; $p++): ?>
            <?php if ($p === $page): ?>
              <span class="active"><?php echo $p; ?></span>
            <?php else: ?>
              <a href="<?php echo e(menuUrl(['page' => $p])); ?>"><?php echo $p; ?></a>
            <?php endif; ?>
          <?php endfor; ?>

          <?php if ($page < $totalPages): ?>
            <a href="<?php echo e(menuUrl(['page' => $page + 1])); ?>">Sau »</a>
          <?php else: ?>
            <span class="disabled">Sau »</span>
          <?php endif; ?>
        </nav>
      <?php endif; ?>

      <?php endif; ?>
    </section>
  </div>
</main>
<?php require __DIR__ . '/includes/site_footer.php'; ?>
