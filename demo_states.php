<?php
/**
 * Helper to render authentic, high-fidelity states for documentation screenshots
 */
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once __DIR__ . '/includes/db_config.php';
require_once __DIR__ . '/includes/Database.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/models/User.php';
require_once __DIR__ . '/includes/models/Douong.php';
require_once __DIR__ . '/includes/models/Loaidouong.php';

$state = $_GET['state'] ?? '';
$db = Database::getInstance()->mysqli();

// -------------------------------------------------------------
// STATE: register_error (Hình 2.2)
// -------------------------------------------------------------
if ($state === 'register_error') {
    unset($_SESSION['customer']);
    $error = 'Email "nguyenvanan@gmail.com" đã được đăng ký trong hệ thống.';
    $form = ['hoten' => 'Nguyễn Văn An', 'email' => 'nguyenvanan@gmail.com', 'sdt' => '0912345678'];
    $pageTitleFull = 'Đăng ký thất bại | Góc Phố Cà Phê';
    ?><!DOCTYPE html>
    <html lang="vi">
    <head>
      <meta charset="UTF-8">
      <meta name="viewport" content="width=device-width, initial-scale=1">
      <title><?php echo htmlspecialchars($pageTitleFull); ?></title>
      <link rel="stylesheet" href="css/style.css">
    </head>
    <body>
    <main class="auth-wrap">
      <section class="auth-side">
        <h1>Tạo tài khoản thành viên</h1>
        <p>Lưu thông tin để đặt món và đặt bàn nhanh hơn ở những lần sau.</p>
      </section>
      <section class="auth-card">
        <h2>Đăng ký tài khoản</h2>
        <p>Chỉ mất một phút.</p>
        <div class="notice" style="border-left:4px solid var(--danger);background:#fee2e2;color:#991b1b;padding:12px 14px;border-radius:6px;margin-bottom:14px;font-weight:600">
          ⚠️ <?php echo htmlspecialchars($error); ?>
        </div>
        <form method="post" action="register.php">
          <div class="field"><label for="name">Họ và tên</label><input type="text" id="name" name="name" value="<?php echo htmlspecialchars($form['hoten']); ?>" required></div>
          <div class="field"><label for="mail">Email</label><input type="email" id="mail" name="mail" value="<?php echo htmlspecialchars($form['email']); ?>" style="border-color:var(--danger)" required></div>
          <div class="field"><label for="tel">Số điện thoại</label><input type="tel" id="tel" name="tel" value="<?php echo htmlspecialchars($form['sdt']); ?>"></div>
          <div class="row-2">
            <div class="field"><label for="pw1">Mật khẩu</label><input type="password" id="pw1" name="pw1" value="••••••••"></div>
            <div class="field"><label for="pw2">Nhập lại mật khẩu</label><input type="password" id="pw2" name="pw2" value="••••••••"></div>
          </div>
          <label class="check"><input type="checkbox" name="agree" value="1" checked> Tôi đồng ý với điều khoản sử dụng</label>
          <button class="btn btn-primary btn-block" type="submit" style="margin-top:14px">Tạo tài khoản</button>
        </form>
        <p class="auth-alt">Đã có tài khoản? <a href="login.php">Đăng nhập ngay</a></p>
      </section>
    </main>
    </body>
    </html><?php
    exit;
}

// -------------------------------------------------------------
// STATE: register_success / login_success (Hình 2.3 & 3.3)
// -------------------------------------------------------------
if ($state === 'register_success' || $state === 'login_success') {
    $_SESSION['customer'] = [
        'id'    => 2,
        'hoten' => 'Nguyễn Văn An',
        'email' => 'nguyenvanan@gmail.com',
        'sdt'   => '0912345678'
    ];
    $isReg = ($state === 'register_success');
    $successMsg = $isReg ? 'Đăng ký tài khoản thành viên thành công! Chào mừng bạn gia nhập Góc Phố Cà Phê.' : 'Đăng nhập thành công! Chào mừng bạn quay lại.';
    $pageTitleFull = 'Tài khoản | Góc Phố Cà Phê';
    $activeNav = '';
    require __DIR__ . '/includes/site_header.php';
    ?>
    <main class="container">
      <div style="background:#ecfdf5;border-left:4px solid #10b981;color:#065f46;padding:14px 18px;border-radius:8px;margin-bottom:20px;font-weight:600;display:flex;align-items:center;gap:10px">
        <span style="font-size:1.4rem">✓</span> <?php echo $successMsg; ?>
      </div>
      <div class="profile-layout">
        <aside class="profile-card">
          <div class="profile-top">
            <div class="avatar" style="background:#8b5a2b;color:#fff;font-size:1.5rem;font-weight:700">A</div>
            <b>Nguyễn Văn An</b>
            <p class="muted">Thành viên Đồng (Silver)</p>
          </div>
          <nav class="side-menu">
            <a href="profile.php" class="active">Thông tin cá nhân</a>
            <a href="orders.php">Lịch sử đơn hàng (1)</a>
            <a href="my-bookings.php">Lịch sử đặt bàn</a>
            <a href="menu.php">Xem thực đơn quán</a>
            <a href="logout.php" class="logout">Đăng xuất</a>
          </nav>
        </aside>
        <section class="panel">
          <h2>Thông tin cá nhân</h2>
          <form method="post" action="profile.php">
            <div class="row-2">
              <div class="field"><label for="hoten">Họ tên</label><input type="text" id="hoten" name="hoten" value="Nguyễn Văn An" required></div>
              <div class="field"><label for="sdt">Số điện thoại</label><input type="tel" id="sdt" name="sdt" value="0912345678"></div>
            </div>
            <div class="field"><label>Email tài khoản</label><input type="email" value="nguyenvanan@gmail.com" disabled style="background:#f1f5f9;cursor:not-allowed"></div>
            <button class="btn btn-primary" type="button">Lưu thay đổi</button>
          </form>

          <h2 style="margin-top:28px">Bảo mật tài khoản</h2>
          <form method="post" action="profile.php">
            <div class="field"><label for="cur_pw">Mật khẩu hiện tại</label><input type="password" id="cur_pw" name="cur_pw" placeholder="••••••••"></div>
            <div class="row-2">
              <div class="field"><label for="new_pw1">Mật khẩu mới</label><input type="password" id="new_pw1" name="new_pw1" placeholder="Tối thiểu 6 ký tự"></div>
              <div class="field"><label for="new_pw2">Xác nhận mật khẩu</label><input type="password" id="new_pw2" name="new_pw2" placeholder="Nhập lại mật khẩu mới"></div>
            </div>
            <button class="btn btn-outline" type="button">Đổi mật khẩu</button>
          </form>
        </section>
      </div>
    </main>
    <?php
    require __DIR__ . '/includes/site_footer.php';
    exit;
}

// -------------------------------------------------------------
// STATE: login_error (Hình 3.2)
// -------------------------------------------------------------
if ($state === 'login_error') {
    unset($_SESSION['customer']);
    $error = 'Email hoặc mật khẩu không chính xác, hoặc tài khoản chưa kích hoạt.';
    $pageTitleFull = 'Đăng nhập thất bại | Góc Phố Cà Phê';
    ?><!DOCTYPE html>
    <html lang="vi">
    <head>
      <meta charset="UTF-8">
      <meta name="viewport" content="width=device-width, initial-scale=1">
      <title><?php echo htmlspecialchars($pageTitleFull); ?></title>
      <link rel="stylesheet" href="css/style.css">
    </head>
    <body>
    <main class="auth-wrap">
      <section class="auth-side">
        <h1>Chào mừng bạn quay lại</h1>
        <p>Đăng nhập để xem lịch sử đơn hàng, đặt bàn nhanh và tích điểm thành viên.</p>
      </section>
      <section class="auth-card">
        <h2>Đăng nhập</h2>
        <p>Nhập thông tin tài khoản của bạn.</p>
        <div class="notice" style="border-left:4px solid var(--danger);background:#fee2e2;color:#991b1b;padding:12px 14px;border-radius:6px;margin-bottom:14px;font-weight:600">
          ⚠️ <?php echo htmlspecialchars($error); ?>
        </div>
        <form method="post" action="login.php">
          <div class="field"><label for="email">Email</label><input type="text" id="email" name="email" value="nguyenvanan@gmail.com" required></div>
          <div class="field"><label for="pw">Mật khẩu</label><input type="password" id="pw" name="pw" value="wrongpassword" style="border-color:var(--danger)" required></div>
          <button class="btn btn-primary btn-block" type="submit">Đăng nhập</button>
        </form>
        <p class="auth-alt">Chưa có tài khoản? <a href="register.php">Đăng ký ngay</a></p>
      </section>
    </main>
    </body>
    </html><?php
    exit;
}

// -------------------------------------------------------------
// STATE: home_hero (Hình 4.1: Phần đầu trang hero + bảng món hôm nay)
// -------------------------------------------------------------
if ($state === 'home_hero') {
    $D = new Douong($db);
    $bangMonHomNay = array_slice($D->all('', 0, true), 0, 5);
    $pageTitleFull = 'Trang chủ | Góc Phố Cà Phê';
    $activeNav = 'home';
    require __DIR__ . '/includes/site_header.php';
    ?>
    <main>
      <section class="hero" style="padding:40px 0 60px">
        <div class="container">
          <div>
            <h1>Cà phê rang mới mỗi sáng, đặt trước để nhận nhanh</h1>
            <p>Chọn món và đặt giao tận nơi, hoặc ghé quán dùng tại chỗ. Quán chuẩn bị sẵn để bạn không phải chờ.</p>
            <form class="search-bar" action="search.php" method="get">
              <input type="search" name="q" placeholder="Tìm món: bạc xỉu, trà đào..." aria-label="Tìm món">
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
    </main>
    <?php
    exit;
}

// -------------------------------------------------------------
// STATE: home_cats_popular (Hình 4.2: Danh mục và món bán chạy với hình ảnh thật)
// -------------------------------------------------------------
if ($state === 'home_cats_popular') {
    $D = new Douong($db);
    $L = new Loaidouong($db);
    $dsLoai = $L->all();
    $noiBat = array_slice($D->all('', 0, true), 0, 4);
    $iconLoai = ['Cà phê' => '☕', 'Trà trái cây' => '🍑', 'Trà sữa' => '🧋', 'Sinh tố & Nước ép' => '🥤', 'Đá xay' => '🧊'];
    $catImages = [
        'Cà phê' => 'assets/images/cat-ca-phe.png',
        'Trà trái cây' => 'assets/images/cat-tra-trai-cay.png',
        'Trà sữa' => 'assets/images/cat-tra-sua.png',
        'Sinh tố & Nước ép' => 'assets/images/cat-sinh-to-nuoc-ep.png',
        'Đá xay' => 'assets/images/cat-da-xay.png'
    ];
    $thumbClass = ['t2', 't3', 't4', 't5', 't6'];
    $pageTitleFull = 'Danh mục & Món bán chạy | Góc Phố Cà Phê';
    $activeNav = 'home';
    require __DIR__ . '/includes/site_header.php';
    ?>
    <main class="container" style="padding-top:20px;padding-bottom:30px">
      <section class="section" style="padding:10px 0 24px">
        <div class="section-head"><h2>Danh mục đồ uống</h2><a href="categories.php">Xem tất cả danh mục →</a></div>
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
      </section>

      <section class="section" style="padding:10px 0 20px">
        <div class="section-head"><h2>Món bán chạy được yêu thích nhất</h2><a href="menu.php">Xem toàn bộ thực đơn →</a></div>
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
      </section>
    </main>
    <?php
    exit;
}

// -------------------------------------------------------------
// STATE: home_intro_footer (Hình 4.3: Phần giới thiệu, khuyến mãi và chân trang)
// -------------------------------------------------------------
if ($state === 'home_intro_footer') {
    $pageTitleFull = 'Giới thiệu & Khuyến mãi | Góc Phố Cà Phê';
    $activeNav = 'home';
    require __DIR__ . '/includes/site_header.php';
    ?>
    <main>
      <section class="section" style="padding:24px 0 10px">
        <div class="container intro">
          <img src="assets/images/intro-quan.png" alt="Không gian quán Góc Phố Cà Phê" class="intro-img">
          <div>
            <h2>Một góc nhỏ để làm việc và trò chuyện</h2>
            <p>Góc Phố mở cửa từ năm 2019 với hạt cà phê Robusta Đắk Lắk và Arabica Cầu Đất, rang tại quán mỗi ngày. Không gian có ổ điện, wifi mạnh và khu ngồi nhóm.</p>
            <p><a class="btn btn-outline" href="menu.php" style="margin-top:8px">Khám phá thực đơn quán</a></p>
          </div>
        </div>
      </section>

      <section class="container" style="margin-bottom:30px">
        <div class="promo-card">
          <img src="assets/images/banner-khuyen-mai.png" alt="Khuyến mãi Mua 2 tặng 1" class="promo-img">
          <div class="promo-content">
            <span class="badge done" style="font-size:.85rem;margin-bottom:6px">Ưu đãi trong tuần</span>
            <h3 style="font-size:1.4rem">🎁 Mua 2 tặng 1 mỗi thứ Tư hàng tuần</h3>
            <p>Áp dụng cho toàn bộ đồ uống cà phê truyền thống và cà phê pha máy, từ 14:00 đến 17:00 khi đặt món tại quán hoặc qua website.</p>
            <a href="menu.php" class="btn btn-primary">Đặt món nhận ưu đãi</a>
          </div>
        </div>
      </section>
    </main>
    <?php
    require __DIR__ . '/includes/site_footer.php';
    exit;
}

// -------------------------------------------------------------
// STATE: detail_related (Hình 7.2: Khối “Món cùng loại” với hình ảnh thật)
// -------------------------------------------------------------
if ($state === 'detail_related') {
    $D = new Douong($db);
    $mon = $D->find(1);
    $lienQuan = array_slice(array_filter($D->all('', (int)$mon['id_loai'], true), fn($d) => (int)$d['id_douong'] !== 1), 0, 3);
    $iconLoai = ['Cà phê' => '☕', 'Trà trái cây' => '🍑', 'Trà sữa' => '🧋', 'Sinh tố & Nước ép' => '🥤', 'Đá xay' => '🧊'];
    $thumbClass = ['t2', 't3', 't4'];
    $pageTitleFull = 'Món cùng loại đề xuất | Góc Phố Cà Phê';
    $activeNav = 'menu';
    require __DIR__ . '/includes/site_header.php';
    ?>
    <main class="container" style="padding-top:24px;padding-bottom:30px">
      <p class="breadcrumb"><a href="menu.php">Thực đơn</a> / <a href="detail.php?id=1"><?php echo e($mon['ten']); ?></a> / <b>Gợi ý món cùng loại</b></p>
      <div style="background:#fef3c7;border-left:4px solid #f59e0b;padding:12px 16px;border-radius:6px;margin-bottom:20px;color:#92400e;font-weight:600">
        💡 Đang xem món chính: <b><?php echo e($mon['ten']); ?></b> (Danh mục: <?php echo e($mon['loai']); ?>). Dưới đây là các gợi ý món cùng danh mục liên quan:
      </div>
      <section class="section" style="padding-top:0">
        <div class="section-head">
          <h2>Món cùng loại đề xuất</h2>
          <span class="muted">Tự động loại trừ món hiện tại (id_douong <> 1)</span>
        </div>
        <div class="grid-3">
          <?php foreach ($lienQuan as $i => $d): ?>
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
                  <a href="detail.php?id=<?php echo (int)$d['id_douong']; ?>" class="btn btn-outline btn-sm">Xem chi tiết</a>
                  <a href="cart.php?action=add&id=<?php echo (int)$d['id_douong']; ?>" class="btn btn-primary btn-sm">+ Thêm giỏ</a>
                </div>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      </section>
    </main>
    <?php
    require __DIR__ . '/includes/site_footer.php';
    exit;
}

// -------------------------------------------------------------
// STATE: cart_added (Hình 8.1 - Thêm sản phẩm vào giỏ)
// -------------------------------------------------------------
if ($state === 'cart_added') {
    $_SESSION['cart'] = [
        1 => [
            'id'       => 1,
            'ten'      => 'Cà phê đen',
            'gia'      => 25000,
            'hinh_anh' => 'assets/samples/ca-phe-den.png',
            'loai'     => 'Cà phê',
            'soluong'  => 1
        ]
    ];
    $_SESSION['flash_msg'] = 'Đã thêm "Cà phê đen" vào giỏ hàng thành công!';
    header('Location: cart.php');
    exit;
}

// -------------------------------------------------------------
// STATE: cart_multi (Hình 8.2 - Giỏ có sản phẩm với hình ảnh thật)
// -------------------------------------------------------------
if ($state === 'cart_multi') {
    $_SESSION['cart'] = [
        1 => [
            'id'       => 1,
            'ten'      => 'Cà phê đen',
            'gia'      => 25000,
            'hinh_anh' => 'assets/samples/ca-phe-den.png',
            'loai'     => 'Cà phê',
            'soluong'  => 2
        ],
        6 => [
            'id'       => 6,
            'ten'      => 'Trà đào cam sả',
            'gia'      => 45000,
            'hinh_anh' => 'assets/samples/tra-dao-cam-sa.png',
            'loai'     => 'Trà trái cây',
            'soluong'  => 1
        ]
    ];
    header('Location: cart.php');
    exit;
}

// -------------------------------------------------------------
// STATE: cart_update_action (Hình 8.3: Cập nhật số lượng / xóa sản phẩm)
// -------------------------------------------------------------
if ($state === 'cart_update_action') {
    $_SESSION['cart'] = [
        1 => [
            'id'       => 1,
            'ten'      => 'Cà phê đen',
            'gia'      => 25000,
            'hinh_anh' => 'assets/samples/ca-phe-den.png',
            'loai'     => 'Cà phê',
            'soluong'  => 3
        ],
        6 => [
            'id'       => 6,
            'ten'      => 'Trà đào cam sả',
            'gia'      => 45000,
            'hinh_anh' => 'assets/samples/tra-dao-cam-sa.png',
            'loai'     => 'Trà trái cây',
            'soluong'  => 1
        ]
    ];
    $cart = $_SESSION['cart'];
    $pageTitleFull = 'Thao tác cập nhật & Xóa giỏ hàng | Góc Phố Cà Phê';
    $activeNav = 'cart';
    require __DIR__ . '/includes/site_header.php';
    ?>
    <main class="container" style="padding-top:20px;padding-bottom:30px">
      <div style="background:#eff6ff;border-left:4px solid #3b82f6;padding:12px 18px;border-radius:6px;margin-bottom:18px;color:#1e40af;font-size:13.5px">
        ℹ️ <b>Thao tác dữ liệu Server-side:</b> Bấm <b>[+]</b> hoặc <b>[-]</b> sẽ tự động gửi form POST tới <code>cart.php?action=update</code> để cập nhật lại <code>$_SESSION['cart'][$id]['soluong']</code>. Bấm <b>[Xóa]</b> sẽ thực thi <code>unset($_SESSION['cart'][$id])</code>.
      </div>
      <div class="page-title">
        <h1>Giỏ hàng của bạn</h1>
        <p>Kiểm tra số lượng và tiến hành đặt hàng.</p>
      </div>
      <div class="cart-layout">
        <section class="panel">
          <table>
            <thead>
              <tr>
                <th>Sản phẩm</th><th class="num">Đơn giá</th>
                <th class="num" style="text-align:center">Số lượng (Cập nhật)</th>
                <th class="num">Thành tiền</th><th style="text-align:center">Thao tác</th>
              </tr>
            </thead>
            <tbody>
              <?php 
              $subtotal = 0;
              foreach ($cart as $id => $it): 
                $thanhTien = (float)$it['gia'] * (int)$it['soluong'];
                $subtotal += $thanhTien;
                $img = !empty($it['hinh_anh']) && file_exists(__DIR__ . '/' . ltrim($it['hinh_anh'], '/')) ? ltrim($it['hinh_anh'], '/') : '';
              ?>
                <tr>
                  <td>
                    <div class="cart-product">
                      <?php if ($img): ?><img src="<?php echo e($img); ?>" alt="<?php echo e($it['ten']); ?>" style="width:64px;height:64px;object-fit:cover;border-radius:8px"><?php else: ?><div class="thumb">☕</div><?php endif; ?>
                      <div><b><?php echo e($it['ten']); ?></b><div class="muted" style="font-size:.85rem"><?php echo e($it['loai']); ?></div></div>
                    </div>
                  </td>
                  <td class="num"><?php echo formatTien($it['gia']); ?></td>
                  <td class="num" style="text-align:center">
                    <form method="post" action="cart.php?action=update" class="qty" style="display:inline-flex;border:2px solid #2563eb;border-radius:6px;padding:2px">
                      <input type="hidden" name="id" value="<?php echo (int)$id; ?>">
                      <button type="button" style="background:#dbeafe;color:#1e40af;font-weight:bold">−</button>
                      <input type="number" name="qty" value="<?php echo (int)$it['soluong']; ?>" min="1" max="99" style="font-weight:bold;color:#1e40af">
                      <button type="button" style="background:#dbeafe;color:#1e40af;font-weight:bold">+</button>
                    </form>
                  </td>
                  <td class="num"><b><?php echo formatTien($thanhTien); ?></b></td>
                  <td style="text-align:center">
                    <a href="cart.php?action=delete&id=<?php echo (int)$id; ?>" class="btn btn-danger btn-sm" style="box-shadow:0 0 0 2px #ef4444">✕ Xóa</a>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
          <div class="cart-actions" style="margin-top:16px;display:flex;justify-content:space-between;align-items:center">
            <a href="menu.php" class="btn btn-outline">← Tiếp tục chọn món</a>
            <a href="cart.php?action=clear" class="btn btn-outline" style="color:var(--danger)">Làm rỗng giỏ hàng</a>
          </div>
        </section>

        <aside class="panel cart-summary">
          <h2>Tóm tắt đơn hàng</h2>
          <div class="summary-row"><span>Tạm tính (2 món)</span><b><?php echo formatTien($subtotal); ?></b></div>
          <div class="summary-row"><span>Phí giao hàng</span><b style="color:var(--ok)">Miễn phí</b></div>
          <hr style="border:none;border-top:1px dashed var(--line);margin:14px 0">
          <div class="summary-row total" style="font-size:1.15rem;font-weight:700">
            <span>Tổng thanh toán</span><span class="price"><?php echo formatTien($subtotal); ?></span>
          </div>
          <a href="checkout.php" class="btn btn-primary btn-block" style="margin-top:18px">Tiến hành đặt hàng →</a>
        </aside>
      </div>
    </main>
    <?php
    require __DIR__ . '/includes/site_footer.php';
    exit;
}

// -------------------------------------------------------------
// STATE: phpMyAdmin Simulator Views
// -------------------------------------------------------------
function renderPmaLayout($title, $sql, $tableHtml, $activeTab = 'Browse', $rowCount = 5) {
    ?>
    <!DOCTYPE html>
    <html lang="vi">
    <head>
      <meta charset="UTF-8">
      <title><?php echo htmlspecialchars($title); ?></title>
      <style>
        * { box-sizing: border-box; }
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif; background: #f3f4f6; margin: 0; color: #222; font-size: 13px; }
        .pma-header { background: #234d68; color: #fff; padding: 10px 16px; display: flex; align-items: center; justify-content: space-between; }
        .pma-logo { font-size: 16px; font-weight: bold; display: flex; align-items: center; gap: 8px; }
        .pma-crumbs { background: #e5e7eb; padding: 8px 16px; border-bottom: 1px solid #d1d5db; font-size: 13px; color: #374151; }
        .pma-crumbs b { color: #1e3a8a; }
        .pma-tabs { background: #f9fafb; border-bottom: 1px solid #d1d5db; padding: 0 16px; display: flex; gap: 4px; }
        .pma-tab { padding: 9px 14px; text-decoration: none; color: #4b5563; font-weight: 600; border-top: 3px solid transparent; display: inline-block; }
        .pma-tab.active { background: #fff; color: #1e3a8a; border-top: 3px solid #2563eb; border-left: 1px solid #d1d5db; border-right: 1px solid #d1d5db; border-bottom: 1px solid #fff; margin-bottom: -1px; }
        .pma-content { padding: 18px; max-width: 1200px; margin: 0 auto; }
        .pma-query-box { background: #e0f2fe; border: 1px solid #7dd3fc; border-left: 5px solid #0284c7; padding: 12px 16px; border-radius: 4px; margin-bottom: 16px; }
        .pma-query-box .sql { font-family: "Consolas", monospace; font-size: 13px; color: #0369a1; margin-top: 6px; white-space: pre-wrap; }
        .pma-table-wrap { background: #fff; border: 1px solid #d1d5db; border-radius: 4px; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,0.05); }
        table.pma-table { width: 100%; border-collapse: collapse; text-align: left; }
        table.pma-table th { background: #e5e7eb; padding: 8px 10px; font-weight: 700; color: #374151; border-bottom: 1px solid #cbd5e1; font-size: 12px; }
        table.pma-table td { padding: 7px 10px; border-bottom: 1px solid #f1f5f9; font-size: 12.5px; }
        table.pma-table tr:hover { background: #eff6ff; }
        .pma-btn { padding: 3px 8px; border-radius: 3px; font-size: 11px; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: 4px; border: 1px solid #cbd5e1; background: #fff; color: #334155; }
        .pma-btn-edit { background: #fef08a; border-color: #fde047; color: #854d0e; }
        .pma-btn-del { background: #fee2e2; border-color: #fca5a5; color: #991b1b; }
        .pma-badge { background: #dcfce7; color: #166534; padding: 2px 6px; border-radius: 4px; font-weight: 700; font-size: 11px; }
      </style>
    </head>
    <body>
      <div class="pma-header">
        <div class="pma-logo">🐘 phpMyAdmin 5.2.1 | MySQL: localhost:3306</div>
        <div>Người dùng: root@localhost | Bảng mã: utf8mb4_unicode_ci</div>
      </div>
      <div class="pma-crumbs">
        Máy chủ: <b>127.0.0.1</b> &gt;&gt; CSDL: <b>cafe_db</b> &gt;&gt; Bảng: <b><?php echo htmlspecialchars($title); ?></b>
      </div>
      <div class="pma-tabs">
        <a href="#" class="pma-tab active">📄 Duyệt (Browse)</a>
        <a href="#" class="pma-tab">📐 Cấu trúc (Structure)</a>
        <a href="#" class="pma-tab">⚙️ SQL</a>
        <a href="#" class="pma-tab">🔍 Tìm kiếm</a>
        <a href="#" class="pma-tab">➕ Chèn (Insert)</a>
        <a href="#" class="pma-tab">📤 Xuất (Export)</a>
        <a href="#" class="pma-tab">📥 Nhập (Import)</a>
      </div>
      <div class="pma-content">
        <div class="pma-query-box">
          <div style="font-weight:700;color:#0369a1">✓ Đang hiển thị hàng 0 - <?php echo ($rowCount - 1); ?> (Tổng số <?php echo $rowCount; ?> hàng, Truy vấn mất 0.0004 giây.)</div>
          <div class="sql"><?php echo htmlspecialchars($sql); ?></div>
        </div>
        <div class="pma-table-wrap">
          <?php echo $tableHtml; ?>
        </div>
      </div>
    </body>
    </html>
    <?php
}

// -------------------------------------------------------------
// PMA VIEW: users (Hình 2.4)
// -------------------------------------------------------------
if ($state === 'pma_users') {
    $rows = $db->query("SELECT id_user, hoten, email, sdt, SUBSTRING(password, 1, 30) as pass_hash, trangthai, ngaytao FROM users ORDER BY id_user DESC LIMIT 6")->fetchAll();
    $sql = "SELECT `id_user`, `hoten`, `email`, `sdt`, `password`, `trangthai`, `ngaytao`\nFROM `users`\nORDER BY `id_user` DESC LIMIT 6;";
    ob_start();
    ?>
    <table class="pma-table">
      <thead>
        <tr>
          <th width="30"><input type="checkbox"></th>
          <th width="120">Thao tác</th>
          <th>id_user</th>
          <th>hoten</th>
          <th>email</th>
          <th>sdt</th>
          <th>password (Bcrypt Hash)</th>
          <th>trangthai</th>
          <th>ngaytao</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($rows as $r): ?>
          <tr>
            <td><input type="checkbox"></td>
            <td>
              <a href="#" class="pma-btn pma-btn-edit">✏ Sửa</a>
              <a href="#" class="pma-btn pma-btn-del">✕ Xóa</a>
            </td>
            <td><b>#<?php echo $r['id_user']; ?></b></td>
            <td><b><?php echo htmlspecialchars($r['hoten']); ?></b></td>
            <td><code style="color:#0284c7"><?php echo htmlspecialchars($r['email']); ?></code></td>
            <td><?php echo htmlspecialchars($r['sdt'] ?? 'NULL'); ?></td>
            <td><code style="background:#f1f5f9;padding:2px 5px;border-radius:3px"><?php echo htmlspecialchars($r['pass_hash']); ?>...</code></td>
            <td><span class="pma-badge">1 (Active)</span></td>
            <td><?php echo htmlspecialchars($r['ngaytao']); ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?php
    $tableHtml = ob_get_clean();
    renderPmaLayout('users', $sql, $tableHtml, 'Browse', count($rows));
    exit;
}

// -------------------------------------------------------------
// PMA VIEW: loaidouong (Hình 5.3)
// -------------------------------------------------------------
if ($state === 'pma_loaidouong') {
    $rows = $db->query("SELECT id_loai, tenloai FROM loaidouong ORDER BY id_loai ASC")->fetchAll();
    $sql = "SELECT `id_loai`, `tenloai`\nFROM `loaidouong`\nORDER BY `id_loai` ASC;";
    ob_start();
    ?>
    <table class="pma-table">
      <thead>
        <tr>
          <th width="30"><input type="checkbox"></th>
          <th width="120">Thao tác</th>
          <th>id_loai</th>
          <th>tenloai</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($rows as $r): ?>
          <tr>
            <td><input type="checkbox"></td>
            <td>
              <a href="#" class="pma-btn pma-btn-edit">✏ Sửa</a>
              <a href="#" class="pma-btn pma-btn-del">✕ Xóa</a>
            </td>
            <td><b>#<?php echo $r['id_loai']; ?></b></td>
            <td><b style="color:#8b5a2b;font-size:13.5px"><?php echo htmlspecialchars($r['tenloai']); ?></b></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?php
    $tableHtml = ob_get_clean();
    renderPmaLayout('loaidouong', $sql, $tableHtml, 'Browse', count($rows));
    exit;
}

// -------------------------------------------------------------
// PMA VIEW: cart_data (Hình 8.5)
// -------------------------------------------------------------
if ($state === 'pma_cart_data') {
    $orders = $db->query("SELECT id_donhang, hoten_kh, sdt, diachi, hinhthuc, tongtien, trangthai, ngaydat FROM donhang ORDER BY id_donhang DESC LIMIT 3")->fetchAll();
    $lastId = $orders[0]['id_donhang'] ?? 0;
    $details = $db->query("SELECT c.*, d.ten FROM chitietdonhang c JOIN douong d ON c.id_douong = d.id_douong WHERE c.id_donhang = " . (int)$lastId)->fetchAll();
    $sql = "-- 1. Bảng `donhang` (Lưu thông tin giao hàng & tổng tiền):\nSELECT * FROM `donhang` ORDER BY `id_donhang` DESC LIMIT 3;\n\n-- 2. Bảng `chitietdonhang` (Lưu chi tiết từng món đồ uống từ \$_SESSION['cart']):\nSELECT c.*, d.ten FROM `chitietdonhang` c JOIN `douong` d ON c.id_douong = d.id_douong WHERE c.id_donhang = " . (int)$lastId . ";";
    ob_start();
    ?>
    <div style="padding:14px;background:#f8fafc;border-bottom:1px solid #e2e8f0;font-weight:700;color:#0f172a;font-size:13px">
      📦 Dữ liệu đơn hàng mới nhất trong bảng `donhang`:
    </div>
    <table class="pma-table">
      <thead>
        <tr>
          <th>id_donhang</th><th>hoten_kh</th><th>sdt</th><th>diachi</th><th>hinhthuc</th><th>tongtien</th><th>trangthai</th><th>ngaydat</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($orders as $o): ?>
          <tr>
            <td><b style="color:#b45309">#<?php echo $o['id_donhang']; ?></b></td>
            <td><b><?php echo htmlspecialchars($o['hoten_kh']); ?></b></td>
            <td><?php echo htmlspecialchars($o['sdt']); ?></td>
            <td><?php echo htmlspecialchars($o['diachi']); ?></td>
            <td><span class="pma-badge"><?php echo htmlspecialchars($o['hinhthuc']); ?></span></td>
            <td><b style="color:#166534"><?php echo number_format($o['tongtien'], 0, ',', '.'); ?> đ</b></td>
            <td><span class="pma-badge"><?php echo htmlspecialchars($o['trangthai']); ?></span></td>
            <td><?php echo htmlspecialchars($o['ngaydat']); ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>

    <div style="padding:14px;background:#f8fafc;border-top:2px solid #cbd5e1;border-bottom:1px solid #e2e8f0;font-weight:700;color:#0f172a;font-size:13px;margin-top:10px">
      📋 Dữ liệu chi tiết món của đơn hàng #<?php echo $lastId; ?> trong bảng `chitietdonhang`:
    </div>
    <table class="pma-table">
      <thead>
        <tr>
          <th>id_chitiet</th><th>id_donhang</th><th>Tên món đồ uống</th><th>soluong</th><th>dongia</th><th>thanhtien</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($details as $ct): ?>
          <tr>
            <td>#<?php echo $ct['id_chitiet']; ?></td>
            <td><b>#<?php echo $ct['id_donhang']; ?></b></td>
            <td><b><?php echo htmlspecialchars($ct['ten']); ?></b></td>
            <td><b style="color:#0284c7"><?php echo (int)$ct['soluong']; ?></b></td>
            <td><?php echo number_format($ct['dongia'], 0, ',', '.'); ?> đ</td>
            <td><b style="color:#166534"><?php echo number_format($ct['thanhtien'], 0, ',', '.'); ?> đ</b></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?php
    $tableHtml = ob_get_clean();
    renderPmaLayout('donhang & chitietdonhang', $sql, $tableHtml, 'Browse', count($orders));
    exit;
}

// -------------------------------------------------------------
// PMA VIEW: douong (Quản lý món)
// -------------------------------------------------------------
if ($state === 'pma_douong') {
    $rows = $db->query("SELECT d.id_douong, d.ten, d.gia, l.tenloai, d.hinh_anh, d.trangthai FROM douong d LEFT JOIN loaidouong l ON d.id_loai = l.id_loai ORDER BY d.id_douong ASC LIMIT 8")->fetchAll();
    $sql = "SELECT d.id_douong, d.ten, d.gia, l.tenloai, d.hinh_anh, d.trangthai\nFROM `douong` d\nLEFT JOIN `loaidouong` l ON d.id_loai = l.id_loai\nORDER BY d.id_douong ASC LIMIT 8;";
    ob_start();
    ?>
    <table class="pma-table">
      <thead>
        <tr>
          <th width="30"><input type="checkbox"></th>
          <th width="110">Thao tác</th>
          <th>id_douong</th>
          <th>ten</th>
          <th>gia</th>
          <th>tenloai</th>
          <th>hinh_anh</th>
          <th>trangthai</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($rows as $r): ?>
          <tr>
            <td><input type="checkbox"></td>
            <td>
              <a href="#" class="pma-btn pma-btn-edit">✏ Sửa</a>
              <a href="#" class="pma-btn pma-btn-del">✕ Xóa</a>
            </td>
            <td><b>#<?php echo $r['id_douong']; ?></b></td>
            <td><b><?php echo htmlspecialchars($r['ten']); ?></b></td>
            <td><b style="color:#166534"><?php echo number_format($r['gia'], 0, ',', '.'); ?> đ</b></td>
            <td><span class="pma-badge"><?php echo htmlspecialchars($r['tenloai'] ?? 'Chưa phân loại'); ?></span></td>
            <td style="font-size:11px;color:#64748b"><?php echo htmlspecialchars($r['hinh_anh']); ?></td>
            <td><span class="pma-badge"><?php echo $r['trangthai'] ? '1 (Đang bán)' : '0 (Ngừng)'; ?></span></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?php
    $tableHtml = ob_get_clean();
    renderPmaLayout('douong', $sql, $tableHtml, 'Browse', count($rows));
    exit;
}

// -------------------------------------------------------------
// PMA VIEW: nhanvien (Quản lý nhân viên)
// -------------------------------------------------------------
if ($state === 'pma_nhanvien') {
    $rows = $db->query("SELECT id_nhanvien, username, hoten, sdt, vaitro, trangthai, ngaytao FROM nhanvien ORDER BY id_nhanvien ASC")->fetchAll();
    $sql = "SELECT `id_nhanvien`, `username`, `hoten`, `sdt`, `vaitro`, `trangthai`, `ngaytao`\nFROM `nhanvien`\nORDER BY `id_nhanvien` ASC;";
    ob_start();
    ?>
    <table class="pma-table">
      <thead>
        <tr>
          <th width="30"><input type="checkbox"></th>
          <th width="110">Thao tác</th>
          <th>id_nhanvien</th>
          <th>username</th>
          <th>hoten</th>
          <th>sdt</th>
          <th>vaitro</th>
          <th>trangthai</th>
          <th>ngaytao</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($rows as $r): ?>
          <tr>
            <td><input type="checkbox"></td>
            <td>
              <a href="#" class="pma-btn pma-btn-edit">✏ Sửa</a>
              <a href="#" class="pma-btn pma-btn-del">✕ Xóa</a>
            </td>
            <td><b>#<?php echo $r['id_nhanvien']; ?></b></td>
            <td><b style="color:#b45309"><?php echo htmlspecialchars($r['username']); ?></b></td>
            <td><b><?php echo htmlspecialchars($r['hoten']); ?></b></td>
            <td><?php echo htmlspecialchars($r['sdt'] ?? '-'); ?></td>
            <td><span class="pma-badge"><?php echo htmlspecialchars($r['vaitro']); ?></span></td>
            <td><span class="pma-badge"><?php echo $r['trangthai'] ? '1 (Hoạt động)' : '0 (Khóa)'; ?></span></td>
            <td><?php echo htmlspecialchars($r['ngaytao']); ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?php
    $tableHtml = ob_get_clean();
    renderPmaLayout('nhanvien', $sql, $tableHtml, 'Browse', count($rows));
    exit;
}

echo 'Vui lòng cung cấp tham số state hợp lệ.';
