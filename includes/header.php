<?php
$base = $base ?? '';
$soLuong = array_sum($_SESSION['cart'] ?? []);

// Dữ liệu cho menu xổ xuống (giữ mảng phẳng cho bộ lọc index.php + kèm số lượng cho Mega-Menu)
$menuThuongHieuCount = $pdo->query("SELECT thuong_hieu, COUNT(*) AS sl FROM products GROUP BY thuong_hieu ORDER BY thuong_hieu")->fetchAll(PDO::FETCH_KEY_PAIR);
$menuNhomHuongCount = $pdo->query("SELECT nhom_huong, COUNT(*) AS sl FROM products GROUP BY nhom_huong ORDER BY nhom_huong")->fetchAll(PDO::FETCH_KEY_PAIR);
$menuThuongHieu = array_keys($menuThuongHieuCount);
$menuNhomHuong = array_keys($menuNhomHuongCount);
$hangNoiBat = array_values(array_filter(
    ['Chanel', 'Dior', 'Yves Saint Laurent', 'Tom Ford', 'Creed', 'Le Labo', 'Roja Parfums', 'Parfums de Marly'],
    function ($h) use ($menuThuongHieuCount) { return isset($menuThuongHieuCount[$h]); }
));

// Danh sách sản phẩm yêu thích & số phản hồi tư vấn của người dùng đang đăng nhập
$yeuThich = [];
$soPhanHoiTv = 0;
if (isset($_SESSION['user'])) {
    $stYt = $pdo->prepare("SELECT product_id FROM wishlist WHERE user_id = ?");
    $stYt->execute([$_SESSION['user']['id']]);
    $yeuThich = array_map('intval', $stYt->fetchAll(PDO::FETCH_COLUMN));
    try {
        $stPh = $pdo->prepare("SELECT COUNT(*) FROM contact_messages WHERE (user_id = ? OR email = ?) AND phan_hoi_admin IS NOT NULL AND phan_hoi_admin <> ''");
        $stPh->execute([(int)$_SESSION['user']['id'], (string)($_SESSION['user']['email'] ?? '')]);
        $soPhanHoiTv = (int)$stPh->fetchColumn();
        $stPhRv = $pdo->prepare("SELECT COUNT(*) FROM reviews WHERE user_id = ? AND phan_hoi_admin IS NOT NULL AND phan_hoi_admin <> ''");
        $stPhRv->execute([(int)$_SESSION['user']['id']]);
        $soPhanHoiTv += (int)$stPhRv->fetchColumn();
    } catch (Exception $e) {}
}

// Đánh dấu mục menu đang mở
$tenTrang = basename($_SERVER['SCRIPT_NAME']);
$dangLoc = isset($_GET['thuonghieu']) || isset($_GET['huong']) || isset($_GET['q']) || isset($_GET['gioitinh']) || isset($_GET['dungtich']);
$actHome = ($base === '' && $tenTrang === 'index.php' && !$dangLoc) ? 'active' : '';
$actChon = ($tenTrang === 'chon-nuoc-hoa.php') ? 'active' : '';
$actTracNghiem = ($tenTrang === 'trac-nghiem.php') ? 'active' : '';
$actGioiThieu = ($tenTrang === 'gioi-thieu.php') ? 'active' : '';
$actLienHe = ($tenTrang === 'lien-he.php') ? 'active' : '';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e(isset($title) ? $title . ' - ' . TEN_SHOP : TEN_SHOP) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&family=Playfair+Display:ital,wght@0,400;0,600;0,700;1,400;1,700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= $base ?>assets/style.css?v=<?= filemtime(__DIR__ . '/../assets/style.css') ?>">
</head>
<body>
<div class="lux-announce-bar">
  <div class="container lux-announce-inner" id="luxAnnounceRotator">
    <span class="la-slide active"><?= (int)QUA_TANG_TU > 0 ? ('TẶNG HỘP QUÀ LỤA &amp; THIỆP VIẾT TAY CHO ĐƠN TỪ ' . e(money(QUA_TANG_TU))) : 'MIỄN PHÍ HỘP QUÀ LỤA &amp; THIỆP VIẾT TAY THEO YÊU CẦU' ?></span>
    <span class="la-slide">ƯU ĐÃI TÂN THÀNH VIÊN GIẢM 10% &mdash; NHẬP MÃ: <b>CHAOBAN10</b></span>
    <span class="la-slide">MIỄN PHÍ VẬN CHUYỂN TOÀN QUỐC ĐƠN TỪ <?= e(money(MIEN_PHI_SHIP_TU)) ?></span>
  </div>
</div>

<div class="utilbar">
  <div class="utilbar-inner">
    <div class="util-left">
      <svg class="util-phone-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
      Hotline: <a href="tel:<?= e(preg_replace('/\D/', '', SDT)) ?>"><?= e(SDT) ?></a>
    </div>
    <div class="user-links">
      <a class="u-btn cart-link" href="<?= $base ?>gio-hang.php" data-open-drawer="1">
        <svg class="u-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>
        Giỏ hàng <b class="u-count cart-count"><?= $soLuong ?></b>
      </a>
      <?php if (isset($_SESSION['user'])): ?>
        <a class="u-btn u-wish" href="<?= $base ?>yeu-thich.php">
          <svg class="u-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
          Yêu thích <b class="u-count"><?= count($yeuThich) ?></b>
        </a>
        <a class="u-btn u-order" href="<?= $base ?>don-hang.php">
          <svg class="u-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/></svg>
          Đơn hàng
        </a>
        <a class="u-btn" href="<?= $base ?>hop-thu-tu-van.php" title="Xem câu trả lời tư vấn từ cửa hàng">
          <svg class="u-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
          Tư vấn<?php if ($soPhanHoiTv > 0): ?> <b class="u-count" style="background:#15803d;color:#fff"><?= $soPhanHoiTv ?></b><?php endif; ?>
        </a>
        <a class="u-btn user-name" href="<?= $base ?>tai-khoan.php">
          <svg class="u-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
          <?= e($_SESSION['user']['ten']) ?>
        </a>
        <a class="u-btn logout" href="<?= $base ?>dang-xuat.php">
          <svg class="u-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
          Thoát
        </a>
      <?php else: ?>
        <a class="u-btn u-login" href="<?= $base ?>dang-nhap.php">
          <svg class="u-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><polyline points="10 17 15 12 10 7"/><line x1="15" y1="12" x2="3" y2="12"/></svg>
          Đăng nhập
        </a>
        <a class="u-btn reg" href="<?= $base ?>dang-ky.php">
          <svg class="u-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="8.5" cy="7" r="4"/><line x1="20" y1="8" x2="20" y2="14"/><line x1="23" y1="11" x2="17" y2="11"/></svg>
          Đăng ký
        </a>
      <?php endif; ?>
    </div>
  </div>
</div>

<header class="topbar">
  <div class="container topbar-inner">
    <a class="logo" href="<?= $base ?>index.php"><?= e(TEN_SHOP) ?></a>
    <div class="logo-sub"><span></span><?= e(SLOGAN) ?><span></span></div>
  </div>
</header>

<nav class="mainmenu">
  <button class="menu-toggle" type="button">Danh mục</button>
  <div class="container mainmenu-row">
    <ul class="menu">
      <li class="<?= $actHome ?>"><a href="<?= $base ?>index.php">Trang chủ</a></li>

      <li class="has-dropdown has-mega">
        <a href="<?= $base ?>index.php#san-pham">Thương hiệu ▾</a>
        <div class="dropdown dropdown-brands-mega">
          <div class="dbm-header">
            <div>
              <span class="dbm-eyebrow">MAISONS DE PARFUM</span>
              <strong>Thương hiệu tinh tuyển (<?= count($menuThuongHieu) ?>)</strong>
            </div>
            <input type="text" class="dbm-filter-input" id="brandMegaFilter" placeholder="Lọc nhanh tên hãng..." autocomplete="off">
          </div>
          <?php if ($hangNoiBat): ?>
            <div class="dbm-featured">
              <span class="dbm-feat-lbl">Nổi bật:</span>
              <?php foreach ($hangNoiBat as $hb): ?>
                <a class="dbm-feat-pill" href="<?= $base ?>index.php?thuonghieu=<?= urlencode($hb) ?>#san-pham"><?= e($hb) ?></a>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
          <ul class="dbm-grid" id="brandMegaGrid">
            <?php foreach ($menuThuongHieu as $th): ?>
              <?php $chuDauTh = mb_strtoupper(mb_substr(trim($th), 0, 1, 'UTF-8'), 'UTF-8'); ?>
              <li data-brand-name="<?= e(mb_strtolower($th, 'UTF-8')) ?>">
                <a href="<?= $base ?>index.php?thuonghieu=<?= urlencode($th) ?>#san-pham">
                  <span class="dbm-mono"><?= e($chuDauTh) ?></span>
                  <span class="dbm-name"><?= e($th) ?></span>
                  <span class="dbm-cnt"><?= (int)($menuThuongHieuCount[$th] ?? 0) ?></span>
                </a>
              </li>
            <?php endforeach; ?>
          </ul>
          <div class="dbm-foot">
            <a href="<?= $base ?>index.php#san-pham">Khám phá toàn bộ bộ sưu tập nước hoa &rarr;</a>
          </div>
        </div>
      </li>

      <li class="has-dropdown has-mega">
        <a href="<?= $base ?>index.php#san-pham">Nhóm hương ▾</a>
        <div class="dropdown dropdown-brands-mega dropdown-scents-mega">
          <div class="dbm-header">
            <div>
              <span class="dbm-eyebrow">FAMILLES OLFACTIVES</span>
              <strong>Thế giới Nhóm hương (<?= count($menuNhomHuong) ?>)</strong>
            </div>
            <input type="text" class="dbm-filter-input" id="scentMegaFilter" placeholder="Lọc nhanh nhóm hương..." autocomplete="off">
          </div>
          <div class="dbm-featured">
            <span class="dbm-feat-lbl">Chọn nhanh:</span>
            <a class="dbm-feat-pill" href="<?= $base ?>index.php?gioitinh=nam#san-pham">Nước hoa Nam</a>
            <a class="dbm-feat-pill" href="<?= $base ?>index.php?gioitinh=nu#san-pham">Nước hoa Nữ</a>
            <a class="dbm-feat-pill" href="<?= $base ?>index.php?gioitinh=unisex#san-pham">Hương Unisex</a>
            <a class="dbm-feat-pill" href="<?= $base ?>index.php?dungtich=10#san-pham">Chiết 10ml thử mùi</a>
            <a class="dbm-feat-pill" href="<?= $base ?>index.php#san-pham">Tất cả (<?= (int)array_sum($menuNhomHuongCount) ?>)</a>
          </div>
          <ul class="dbm-grid dsm-grid" id="scentMegaGrid">
            <?php foreach ($menuNhomHuong as $h): ?>
              <?php
                $hl = mb_strtolower($h, 'UTF-8');
                if (preg_match('/gỗ|trầm|da thuộc|cay|thảo mộc|khói/u', $hl)) $anhNhom = 'assets/lux/note_wood.jpg';
                elseif (preg_match('/hoa|hồng|nhài|cỏ|phấn/u', $hl)) $anhNhom = 'assets/lux/note_floral.jpg';
                elseif (preg_match('/vani|ngọt|hổ phách|phương đông|kẹo|gourmand/u', $hl)) $anhNhom = 'assets/lux/note_vanilla.jpg';
                elseif (preg_match('/biển|nước|mát|khoáng|xanh/u', $hl)) $anhNhom = 'assets/lux/note_ocean.jpg';
                elseif (preg_match('/cam|chanh|bưởi|trái cây|quả|tươi/u', $hl)) $anhNhom = 'assets/lux/note_citrus.jpg';
                else $anhNhom = 'assets/lux/note_decant.jpg';
              ?>
              <li data-scent-name="<?= e($hl) ?>">
                <a href="<?= $base ?>index.php?huong=<?= urlencode($h) ?>#san-pham">
                  <img class="dsm-thumb" src="<?= $base . $anhNhom ?>" alt="<?= e($h) ?>">
                  <span class="dbm-name"><?= e($h) ?></span>
                  <span class="dbm-cnt"><?= (int)($menuNhomHuongCount[$h] ?? 0) ?></span>
                </a>
              </li>
            <?php endforeach; ?>
          </ul>
          <div class="dbm-foot dsm-foot">
            <a href="<?= $base ?>trac-nghiem.php">Chưa biết hợp mùi nào? Làm Trắc nghiệm 6 bộ câu hỏi &rarr;</a>
            <a href="<?= $base ?>index.php#san-pham">Xem tất cả nước hoa &rarr;</a>
          </div>
        </div>
      </li>

      <li class="<?= $actChon ?>"><a href="<?= $base ?>chon-nuoc-hoa.php">Chọn nước hoa</a></li>
      <li class="<?= $actGioiThieu ?>"><a href="<?= $base ?>gioi-thieu.php">Giới thiệu</a></li>
      <li class="<?= $actLienHe ?>"><a href="<?= $base ?>lien-he.php">Liên hệ</a></li>
    </ul>

    <form class="nav-quick-search" action="<?= $base ?>index.php#san-pham" method="get">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
      <input type="text" name="q" autocomplete="off" placeholder="Tìm nhanh nước hoa..." data-live-search="1">
    </form>
  </div>
</nav>
<main class="container">
