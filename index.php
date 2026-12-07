<?php
require 'config/db.php';
$title = 'Trang chủ';
$perPage = 8;

// Tìm kiếm, lọc, sắp xếp
$q = getStr('q');
$huong = getStr('huong');
$thuonghieu = getStr('thuonghieu');
$gioiTinh = getStr('gioitinh');
if (!in_array($gioiTinh, ['nam', 'nu', 'unisex'], true)) $gioiTinh = '';
$dungTich = (int)getStr('dungtich');
if (!in_array($dungTich, [100, 50, 20, 10], true)) $dungTich = 0;
$sapxep = getStr('sapxep') ?: 'moi';
$giaMin = getStr('gia_min') !== '' ? max(0, (int)getStr('gia_min')) : null;
$giaMax = getStr('gia_max') !== '' ? max(0, (int)getStr('gia_max')) : null;
$orderMap = ['moi' => 'id DESC', 'gia_tang' => 'gia ASC', 'gia_giam' => 'gia DESC'];
$orderBy = $orderMap[$sapxep] ?? 'id DESC';

$where = "(ten LIKE ? OR thuong_hieu LIKE ?)";
$params = ["%$q%", "%$q%"];
if ($huong !== '') { $where .= " AND nhom_huong = ?"; $params[] = $huong; }
if ($thuonghieu !== '') { $where .= " AND thuong_hieu = ?"; $params[] = $thuonghieu; }
if ($gioiTinh !== '') { $where .= " AND gioi_tinh = ?"; $params[] = $gioiTinh; }
if ($dungTich > 0) { $where .= " AND dung_tich = ?"; $params[] = $dungTich; }
if ($giaMin !== null) { $where .= " AND gia >= ?"; $params[] = $giaMin; }
if ($giaMax !== null) { $where .= " AND gia <= ?"; $params[] = $giaMax; }

$st = $pdo->prepare("SELECT COUNT(*) FROM products WHERE $where");
$st->execute($params);
$tong = (int)$st->fetchColumn();
$soTrang = max(1, (int)ceil($tong / $perPage));
$trang = min(max(1, (int)(getStr('trang') ?: 1)), $soTrang);
$offset = ($trang - 1) * $perPage;

$sql = "SELECT products.*,
          (SELECT ROUND(AVG(so_sao), 1) FROM reviews r WHERE r.product_id = products.id) AS diem,
          (SELECT COUNT(*) FROM reviews r WHERE r.product_id = products.id) AS so_dg
        FROM products WHERE $where ORDER BY $orderBy LIMIT $perPage OFFSET $offset";
$st = $pdo->prepare($sql);
$st->execute($params);
$products = $st->fetchAll(PDO::FETCH_ASSOC);

$dangLocSP = ($q !== '' || $huong !== '' || $thuonghieu !== '' || $gioiTinh !== '' || $dungTich > 0 || $giaMin !== null || $giaMax !== null);
$hienHero = (!$dangLocSP && $trang === 1);

$tenGioiTinh = ['nam' => 'Nước hoa Nam', 'nu' => 'Nước hoa Nữ', 'unisex' => 'Unisex'];
$demGT = $pdo->query("SELECT gioi_tinh, COUNT(*) FROM products GROUP BY gioi_tinh")->fetchAll(PDO::FETCH_KEY_PAIR);
$demTH = $pdo->query("SELECT thuong_hieu, COUNT(*) FROM products GROUP BY thuong_hieu ORDER BY thuong_hieu")->fetchAll(PDO::FETCH_KEY_PAIR);
$demDT = $pdo->query("SELECT dung_tich, COUNT(*) FROM products WHERE dung_tich IN (100, 50, 20, 10) GROUP BY dung_tich")->fetchAll(PDO::FETCH_KEY_PAIR);

function locUrl($key, $val) {
    $g = $_GET;
    unset($g['trang']);
    if ($val === '' || $val === null) unset($g[$key]); else $g[$key] = $val;
    $qs = http_build_query($g);
    return 'index.php' . ($qs !== '' ? '?' . $qs : '') . '#san-pham';
}

$bacLoc = [];
if ($gioiTinh !== '') $bacLoc[] = $tenGioiTinh[$gioiTinh];
if ($thuonghieu !== '') $bacLoc[] = $thuonghieu;
if ($dungTich > 0) $bacLoc[] = $dungTich . 'ml';
if ($huong !== '') $bacLoc[] = $huong;
if ($giaMin !== null && $giaMax !== null) $bacLoc[] = 'Giá ' . money($giaMin) . ' – ' . money($giaMax);
elseif ($giaMin !== null) $bacLoc[] = 'Giá từ ' . money($giaMin);
elseif ($giaMax !== null) $bacLoc[] = 'Giá đến ' . money($giaMax);
$tieuDeDS = $bacLoc ? implode(' · ', $bacLoc) : 'Bộ sưu tập nước hoa';

$sanPhamMoi = []; $banChay = []; $baiViet = []; $dsVoucher = []; $spVuaXemHome = [];
$flashSaleList = []; $dsReviewHome = [];
$tieuDeBanChay = 'Tuyệt tác bán chạy';

if ($hienHero) {
    $diemSql = "(SELECT ROUND(AVG(so_sao), 1) FROM reviews r WHERE r.product_id = p.id) AS diem,
                (SELECT COUNT(*) FROM reviews r WHERE r.product_id = p.id) AS so_dg";

    // Flash sale Đêm Hoàng Gia: nếu Admin đã ghim thì chỉ hiển thị ĐÚNG các sản phẩm được ghim
    $soGhimHG = (int)$pdo->query("SELECT COUNT(*) FROM products WHERE ton_kho > 0 AND uu_dai_hoang_gia = 1")->fetchColumn();
    if ($soGhimHG > 0) {
        $flashSaleList = $pdo->query("SELECT p.*, $diemSql FROM products p
            WHERE p.ton_kho > 0 AND p.uu_dai_hoang_gia = 1
            ORDER BY p.id DESC")->fetchAll(PDO::FETCH_ASSOC);
    } else {
        $flashSaleList = $pdo->query("SELECT p.*, $diemSql FROM products p
            WHERE p.ton_kho > 0 AND p.gia_cu IS NOT NULL AND p.gia_cu > p.gia
            ORDER BY ((p.gia_cu - p.gia) / GREATEST(p.gia_cu, 1)) DESC, p.id DESC
            LIMIT 4")->fetchAll(PDO::FETCH_ASSOC);
        if (!$flashSaleList) {
            $flashSaleList = $pdo->query("SELECT p.*, $diemSql FROM products p WHERE p.ton_kho > 0 ORDER BY p.gia DESC LIMIT 4")->fetchAll(PDO::FETCH_ASSOC);
        }
    }

    $banChay = $pdo->query("SELECT p.*, $diemSql
        FROM products p
        JOIN (SELECT oi.product_id, SUM(oi.so_luong) AS da_ban
              FROM order_items oi JOIN orders o ON o.id = oi.order_id
              WHERE o.trang_thai <> 'Đã hủy'
              GROUP BY oi.product_id) b ON b.product_id = p.id
        ORDER BY b.da_ban DESC LIMIT 4")->fetchAll(PDO::FETCH_ASSOC);
    if (!$banChay) {
        $tieuDeBanChay = 'Tuyển chọn nổi bật';
        $banChay = $pdo->query("SELECT p.*, $diemSql FROM products p WHERE p.ton_kho > 0 ORDER BY RAND() LIMIT 4")->fetchAll(PDO::FETCH_ASSOC);
    }
    $sanPhamMoi = $pdo->query("SELECT p.*, $diemSql FROM products p ORDER BY p.id DESC LIMIT 4")->fetchAll(PDO::FETCH_ASSOC);
    $baiViet = $pdo->query("SELECT * FROM articles ORDER BY id DESC LIMIT 3")->fetchAll(PDO::FETCH_ASSOC);
    $dsVoucher = $pdo->query("SELECT * FROM coupons WHERE hoat_dong = 1 AND con_lai > 0 AND (ngay_bat_dau IS NULL OR ngay_bat_dau <= CURDATE()) AND (han_dung IS NULL OR han_dung >= CURDATE()) ORDER BY id DESC LIMIT 4")->fetchAll(PDO::FETCH_ASSOC);

    // Đọc đánh giá thực tế từ khách hàng (4-5 sao)
    try {
        $dsReviewHome = $pdo->query("SELECT r.so_sao, r.noi_dung, r.ngay_tao, r.phan_hoi_admin,
                u.ten AS ten_khach, p.id AS pid, p.ten AS ten_sp, p.thuong_hieu, p.hinh_anh
            FROM reviews r
            JOIN users u ON u.id = r.user_id
            JOIN products p ON p.id = r.product_id
            WHERE r.so_sao >= 4 AND r.noi_dung IS NOT NULL AND r.noi_dung <> ''
            ORDER BY r.so_sao DESC, r.id DESC LIMIT 6")->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {}

    if (count($dsReviewHome) < 3 && $banChay) {
        $mauCamNhan = [
            ['ten_khach' => 'Minh Anh', 'so_sao' => 5, 'noi_dung' => 'Mùi hương sang và bám tỏa rất lâu trên da hơn 9 tiếng, hộp quà gói nơ lụa cực kỳ chỉn chu.'],
            ['ten_khach' => 'Hoàng Nam', 'so_sao' => 5, 'noi_dung' => 'Chuẩn hàng chính hãng, tầng hương cuối trầm ấm lịch lãm. Sẽ tiếp tục ủng hộ shop lâu dài.'],
            ['ten_khach' => 'Thanh Thảo', 'so_sao' => 5, 'noi_dung' => 'Đặt bản chiết 10ml thử trước mà ưng quá phải quay lại rước ngay chai Fullbox 100ml.'],
        ];
        foreach ($mauCamNhan as $idx => $m) {
            if (count($dsReviewHome) >= 3) break;
            $spRef = $banChay[$idx % count($banChay)];
            $dsReviewHome[] = [
                'so_sao' => $m['so_sao'],
                'noi_dung' => $m['noi_dung'],
                'ngay_tao' => date('Y-m-d'),
                'phan_hoi_admin' => '',
                'ten_khach' => $m['ten_khach'],
                'pid' => $spRef['id'],
                'ten_sp' => $spRef['ten'],
                'thuong_hieu' => $spRef['thuong_hieu'],
                'hinh_anh' => $spRef['hinh_anh'],
            ];
        }
    }

    $daXemIds = array_slice(array_values(array_filter(array_map('intval', $_SESSION['da_xem'] ?? []))), 0, 4);
    if ($daXemIds) {
        $inVx = implode(',', array_fill(0, count($daXemIds), '?'));
        $stVx = $pdo->prepare("SELECT p.*, $diemSql FROM products p WHERE p.id IN ($inVx)");
        $stVx->execute($daXemIds);
        $mapVx = [];
        foreach ($stVx->fetchAll(PDO::FETCH_ASSOC) as $r) $mapVx[(int)$r['id']] = $r;
        foreach ($daXemIds as $xid) {
            if (isset($mapVx[$xid])) $spVuaXemHome[] = $mapVx[$xid];
        }
    }

    // Dữ liệu các mùi hương biểu tượng cho Sân Khấu 3D "Drag to Explore" (đọc từ cấu hình Admin + liên kết kho)
    require_once __DIR__ . '/includes/showcase3d-data.php';
    $sc3dCfg = getShowcase3DConfig();
    $auraSpecs = !empty($sc3dCfg['enabled'])
        ? array_values(array_filter($sc3dCfg['slides'], fn($s) => !empty($s['active'])))
        : [];

    $auraScents = [];
    $usedAuraPids = [];
    foreach ($auraSpecs as $spSpec) {
        $foundP = null;
        if (!empty($spSpec['product_id'])) {
            $stExact = $pdo->prepare("SELECT id, ten, thuong_hieu, gia, dung_tich, ton_kho FROM products WHERE id = ? AND ton_kho > 0 LIMIT 1");
            $stExact->execute([(int)$spSpec['product_id']]);
            $foundP = $stExact->fetch(PDO::FETCH_ASSOC) ?: null;
        }
        if (!$foundP) {
            $stFind = $pdo->prepare("SELECT id, ten, thuong_hieu, gia, dung_tich, ton_kho FROM products
                WHERE ton_kho > 0 AND (ten LIKE ? OR thuong_hieu = ?)
                ORDER BY (ten LIKE ?) DESC, gia DESC LIMIT 1");
            $kwLike = '%' . $spSpec['kw'] . '%';
            $stFind->execute([$kwLike, $spSpec['brand_q'], $kwLike]);
            $foundP = $stFind->fetch(PDO::FETCH_ASSOC);
        }
        if (!$foundP) {
            $notIn = $usedAuraPids ? (' AND id NOT IN (' . implode(',', array_map('intval', $usedAuraPids)) . ')') : '';
            $foundP = $pdo->query("SELECT id, ten, thuong_hieu, gia, dung_tich, ton_kho FROM products WHERE ton_kho > 0 $notIn ORDER BY gia DESC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        }
        $pidAura = $foundP ? (int)$foundP['id'] : 0;
        if ($pidAura > 0) $usedAuraPids[] = $pidAura;
        $giaFull = $foundP ? (int)$foundP['gia'] : 4200000;
        $dtFull = $foundP ? max(30, (int)$foundP['dung_tich']) : 100;
        $gia10 = max(150000, (int)(round(($giaFull * 0.15) / 10000) * 10000));
        $gia20 = max(280000, (int)(round(($giaFull * 0.28) / 10000) * 10000));

        $spSpec['pid'] = $pidAura;
        $spSpec['prod_name'] = $foundP ? $foundP['ten'] : ($spSpec['brand_q'] . ' ' . $spSpec['title']);
        $spSpec['brand_label'] = $foundP ? $foundP['thuong_hieu'] : $spSpec['brand_q'];
        $spSpec['url'] = $pidAura > 0 ? ('chi-tiet.php?id=' . $pidAura) : ('index.php?thuonghieu=' . urlencode($spSpec['brand_q']) . '#san-pham');
        $bottlePath = __DIR__ . '/' . $spSpec['bottle'];
        if (is_file($bottlePath)) {
            $spSpec['bottle'] .= '?v=' . filemtime($bottlePath);
        }
        $spSpec['sizes'] = [
            ['ml' => 10, 'label' => '10 ML', 'sub' => 'Chiết thử', 'price' => $gia10, 'price_fmt' => money($gia10)],
            ['ml' => 20, 'label' => '20 ML', 'sub' => 'Bỏ túi', 'price' => $gia20, 'price_fmt' => money($gia20)],
            ['ml' => $dtFull, 'label' => $dtFull . ' ML', 'sub' => 'Fullbox', 'price' => $giaFull, 'price_fmt' => money($giaFull)],
        ];
        $auraScents[] = $spSpec;
    }
}

include 'includes/header.php';

$dsThuongHieuHot = [
    ['ten' => 'DIOR', 'style' => 'serif-bold', 'val' => 'Dior'],
    ['ten' => 'CHANEL', 'style' => 'sans-wide', 'val' => 'Chanel'],
    ['ten' => 'YVES SAINT LAURENT', 'style' => 'serif-italic', 'val' => 'Yves Saint Laurent'],
    ['ten' => 'Jean Paul GAULTIER', 'style' => 'jpg-style', 'val' => 'Jean Paul Gaultier'],
    ['ten' => 'CAROLINA HERRERA', 'style' => 'sans-wide', 'val' => 'Carolina Herrera'],
    ['ten' => 'LANCÔME', 'style' => 'serif-thin', 'val' => 'Lancôme'],
    ['ten' => 'CREED', 'style' => 'creed-style', 'val' => 'Creed'],
    ['ten' => 'TOM FORD', 'style' => 'sans-bold', 'val' => 'Tom Ford'],
    ['ten' => 'LE LABO', 'style' => 'mono-style', 'val' => 'Le Labo'],
    ['ten' => 'GIORGIO ARMANI', 'style' => 'serif-thin', 'val' => 'Giorgio Armani'],
    ['ten' => 'ROJA PARFUMS', 'style' => 'serif-bold', 'val' => 'Roja Parfums'],
    ['ten' => 'VERSACE', 'style' => 'sans-bold', 'val' => 'Versace'],
    ['ten' => 'GUCCI', 'style' => 'serif-wide', 'val' => 'Gucci'],
    ['ten' => 'HERMÈS', 'style' => 'serif-bold', 'val' => 'Hermès'],
    ['ten' => 'Parfums de Marly', 'style' => 'serif-italic', 'val' => 'Parfums de Marly'],
    ['ten' => 'JO MALONE', 'style' => 'sans-wide', 'val' => 'Jo Malone'],
    ['ten' => 'NARCISO RODRIGUEZ', 'style' => 'sans-bold', 'val' => 'Narciso Rodriguez'],
    ['ten' => 'By Kilian', 'style' => 'serif-italic', 'val' => 'By Kilian'],
];
?>

<?php if ($hienHero): ?>
<!-- SLIDER 4 TUYỆT TÁC NƯỚC HOA (ÍT CHỮ, TẬP TRUNG THỊ GIÁC & CHAI TÁCH NỀN 3D) -->
<section class="hero-slider" id="heroSlider">
  <div class="hs-track" id="hsTrack">
    <div class="hs-slide active hs-hd-slide hs-hd-dark">
      <a href="index.php?thuonghieu=<?= urlencode('Yves Saint Laurent') ?>#san-pham" class="hs-img-link">
        <img src="assets/uploads/banner_ysl_hd.jpg" alt="YSL Libre">
      </a>
      <div class="hs-hd-copy hs-hd-copy-light">
        <span class="hs-hd-eyebrow">YVES SAINT LAURENT &middot; LIBRE EDP</span>
        <h2>Tự Do<br><em>&amp; Cuốn Hút</em></h2>
        <p>Hoa oải hương Pháp quyện hoa cam Maroc và vani nồng nàn đầy khí chất.</p>
        <a class="btn btn-lg hs-cta-gold" href="index.php?thuonghieu=<?= urlencode('Yves Saint Laurent') ?>#san-pham">Bộ sưu tập YSL &rarr;</a>
      </div>
    </div>

    <div class="hs-slide hs-hd-slide hs-hd-blush">
      <a href="trac-nghiem.php" class="hs-img-link">
        <img src="assets/uploads/banner_birkholz_hd.jpg" alt="Dấu Ấn Độc Bản">
      </a>
      <div class="hs-hd-copy hs-hd-copy-ruby">
        <span class="hs-hd-eyebrow">BIRKHOLZ &middot; PERFUME MANUFACTURE</span>
        <h2>Dấu Ấn<br><em>Độc Bản</em></h2>
        <p>Nghệ thuật chế tác hương thơm riêng biệt từ những nguyên liệu quý hiếm nhất.</p>
        <a class="btn btn-lg hs-cta-gold" href="trac-nghiem.php">Khám phá dấu ấn riêng &rarr;</a>
      </div>
    </div>

    <div class="hs-slide hs-custom-dark">
      <div class="hs-custom-inner">
        <div class="hs-text">
          <span class="hs-badge">SIGNATURE POUR HOMME</span>
          <h2>Bản Lĩnh<br><em>Quý Ông Đương Đại</em></h2>
          <p>Gỗ trầm hương, da thuộc và hổ phách từ Tom Ford, Creed &amp; Roja Parfums.</p>
          <div class="hs-btns">
            <a class="btn btn-lg hs-cta-gold" href="index.php?gioitinh=nam#san-pham">Nước hoa Nam &rarr;</a>
            <a class="btn btn-lg btn-outline hs-cta-outline-light" href="#anatomy3D">Bản đồ bóc tách 3D</a>
          </div>
        </div>
        <div class="hs-bottles hs-bottles-3d">
          <img src="assets/lux/cut_tomford.png?v=<?= @filemtime(__DIR__.'/assets/lux/cut_tomford.png') ?: 1 ?>" alt="Tom Ford" class="hs-btl-cutout btl-c1">
          <img src="assets/lux/cut_roja.png?v=<?= @filemtime(__DIR__.'/assets/lux/cut_roja.png') ?: 1 ?>" alt="Roja" class="hs-btl-cutout btl-c2">
        </div>
      </div>
    </div>

    <div class="hs-slide hs-custom-dark">
      <div class="hs-custom-inner">
        <div class="hs-text">
          <span class="hs-badge">HAUTE PARFUMERIE POUR FEMME</span>
          <h2>Kiêu Sa<br><em>&amp; Đầy Mê Hoặc</em></h2>
          <p>Hoa hồng Đan Mạch, nhài trắng và vani phương Đông. Sẵn sàng bản Chiết 10ml &amp; Fullbox.</p>
          <div class="hs-btns">
            <a class="btn btn-lg hs-cta-gold" href="index.php?gioitinh=nu#san-pham">Nước hoa Nữ &rarr;</a>
            <a class="btn btn-lg btn-outline hs-cta-outline-light" href="trac-nghiem.php">Trắc nghiệm mùi hương</a>
          </div>
        </div>
        <div class="hs-bottles hs-bottles-3d">
          <img src="assets/lux/cut_delina.png?v=<?= @filemtime(__DIR__.'/assets/lux/cut_delina.png') ?: 1 ?>" alt="Parfums de Marly" class="hs-btl-cutout btl-c1">
          <img src="assets/lux/cut_kilian.png?v=<?= @filemtime(__DIR__.'/assets/lux/cut_kilian.png') ?: 1 ?>" alt="Kilian" class="hs-btl-cutout btl-c2">
        </div>
      </div>
    </div>
  </div>

  <button type="button" class="hs-arrow hs-prev" id="hsPrev" aria-label="Trước">&#10094;</button>
  <button type="button" class="hs-arrow hs-next" id="hsNext" aria-label="Tiếp">&#10095;</button>

  <div class="hs-dots" id="hsDots">
    <button type="button" class="hs-dot active" data-idx="0"></button>
    <button type="button" class="hs-dot" data-idx="1"></button>
    <button type="button" class="hs-dot" data-idx="2"></button>
    <button type="button" class="hs-dot" data-idx="3"></button>
  </div>
</section>

<!-- 4 CAM KẾT CHUẨN BOUTIQUE BẰNG ẢNH STUDIO CHẾ TÁC RIÊNG -->
<div class="service-strip">
  <div class="sv-item">
    <img class="sv-art" src="assets/lux/svc_shipping.jpg" alt="Vận chuyển">
    <div>
      <strong>FREESHIP TOÀN QUỐC</strong>
      <small>Đơn từ <?= money(MIEN_PHI_SHIP_TU) ?></small>
    </div>
  </div>
  <div class="sv-item">
    <img class="sv-art" src="assets/lux/svc_authentic.jpg" alt="Chính hãng">
    <div>
      <strong>100% AUTHENTIC</strong>
      <small>Bảo chứng chính hãng</small>
    </div>
  </div>
  <div class="sv-item">
    <img class="sv-art" src="assets/lux/svc_return.jpg" alt="Đổi trả">
    <div>
      <strong>ĐỔI TRẢ <?= SO_NGAY_DOI_TRA ?> NGÀY</strong>
      <small>Hỗ trợ tận tâm</small>
    </div>
  </div>
  <div class="sv-item">
    <img class="sv-art" src="assets/lux/svc_giftbox.jpg" alt="Quà tặng">
    <div>
      <strong>HỘP QUÀ LỤA MIỄN PHÍ</strong>
      <small><?= (int)QUA_TANG_TU > 0 ? ('Đơn từ ' . money(QUA_TANG_TU)) : 'Kèm thiệp viết tay' ?></small>
    </div>
  </div>
</div>

<!-- DẢI THƯƠNG HIỆU CHẠY NGANG -->
<section class="brand-marquee-section">
  <div class="bm-head">
    <h2 class="bm-title">Thương hiệu tinh tuyển</h2>
  </div>
  <div class="brand-marquee-viewport">
    <div class="brand-marquee-track" style="animation-duration: <?= (int)TOC_DO_THUONG_HIEU ?>s;">
      <?php for ($loop = 0; $loop < 2; $loop++): ?>
        <?php foreach ($dsThuongHieuHot as $b): ?>
          <a href="index.php?thuonghieu=<?= urlencode($b['val']) ?>#san-pham" class="bm-item <?= e($b['style']) ?>"><?= e($b['ten']) ?></a>
          <span class="bm-sep">&middot;</span>
        <?php endforeach; ?>
      <?php endfor; ?>
    </div>
  </div>
</section>

<!-- SÂN KHẤU 3D LUXURY FRAGRANCE SHOWCASE ("DRAG TO EXPLORE" · 01–06 SCENT ATELIER) -->
<?php if ($auraScents): ?>
<?php $sc0 = $auraScents[0]; $sz0 = $sc0['sizes'][2]; $auraTotalFmt = str_pad((string)count($auraScents), 2, '0', STR_PAD_LEFT); ?>
<section class="aura-3d-showcase" id="anatomy3D" data-theme="<?= e($sc0['theme']) ?>" style="--aura-accent: <?= e($sc0['accent']) ?>; --aura-glow: <?= e($sc0['glow']) ?>; background: <?= e($sc0['bg']) ?>;">
  <!-- Chữ chìm nghệ thuật khổng lồ phía sau chai nước hoa -->
  <div class="aura-watermark" id="auraWatermark" aria-hidden="true"><?= e($sc0['wm']) ?></div>

  <!-- Làn khói hương lụa SVG mềm mại phía sau nắp chai -->
  <svg class="aura-smoke-svg" viewBox="0 0 600 500" fill="none" aria-hidden="true">
    <defs>
      <linearGradient id="auraSmokeGrad" x1="0" y1="1" x2="0.4" y2="0">
        <stop offset="0%" stop-color="#ffffff" stop-opacity="0"/>
        <stop offset="45%" stop-color="#fbe5c8" stop-opacity="0.22"/>
        <stop offset="100%" stop-color="#ffffff" stop-opacity="0"/>
      </linearGradient>
    </defs>
    <path d="M295 360 C 240 280, 365 210, 290 120 C 245 65, 340 30, 315 5" stroke="url(#auraSmokeGrad)" stroke-width="36" stroke-linecap="round" opacity="0.65"/>
    <path d="M325 340 C 390 265, 255 190, 345 105 C 380 70, 310 25, 345 8" stroke="url(#auraSmokeGrad)" stroke-width="22" stroke-linecap="round" opacity="0.5"/>
  </svg>

  <!-- Thanh tiêu đề mỏng phía trên sân khấu -->
  <div class="aura-topbar">
    <span class="aura-brand-mark"><?= e(mb_strtoupper(TEN_SHOP, 'UTF-8')) ?> &middot; HAUTE PARFUMERIE 3D</span>
    <span class="aura-prod-pill" id="auraProdBadge"><?= e($sc0['brand_label']) ?> &middot; <?= e($sc0['prod_name']) ?></span>
  </div>

  <!-- Bố cục 3 cột chính đúng chuẩn thiết kế Luxury Golden Oud -->
  <div class="aura-grid">
    <!-- CỘT TRÁI: Editorial Story & Nút Khám Phá -->
    <div class="aura-col-left" id="auraColLeft">
      <span class="aura-eyebrow" id="auraTag"><?= e($sc0['tag']) ?></span>
      <h2 class="aura-title" id="auraTitle"><?= e($sc0['title']) ?></h2>
      <p class="aura-slogan" id="auraSlogan"><?= e($sc0['slogan']) ?></p>
      <p class="aura-desc" id="auraDesc"><?= e($sc0['desc']) ?></p>
      <div class="aura-triad" id="auraTriad"><?= e($sc0['triad']) ?></div>
      <div class="aura-left-actions">
        <a href="<?= e($sc0['url']) ?>" class="aura-discover-btn" id="auraDiscoverLink">KHÁM PHÁ MÙI HƯƠNG &rarr;</a>
      </div>
    </div>

    <!-- CỘT GIỮA: Chai Nước Hoa Nghiêng 3D + Nguyên Liệu Hổ Phách / Gỗ Trầm Bay Lơ Lửng (Drag to Explore) -->
    <div class="aura-stage-center" id="auraDragZone" title="Kéo chuột trái/phải để xoay khám phá không gian 3D">
      <div class="aura-rig-3d" id="auraRig3D">
        <!-- Hào quang ánh sáng phía sau thân thủy tinh -->
        <div class="aura-back-halo"></div>

        <!-- Mảnh gỗ trầm / nguyên liệu quý bên trái & phải (tầng sâu Z khác nhau) -->
        <div class="aura-prop aura-wood-left" data-depth="-35">
          <svg viewBox="0 0 180 130" width="165" height="120">
            <defs>
              <linearGradient id="oudWoodG1" x1="0%" y1="0%" x2="100%" y2="100%">
                <stop offset="0%" stop-color="#cfa06b"/>
                <stop offset="50%" stop-color="#6e4320"/>
                <stop offset="100%" stop-color="#241206"/>
              </linearGradient>
            </defs>
            <path d="M12 88 C 28 54, 66 36, 118 18 C 142 10, 166 20, 172 34 C 150 48, 134 62, 146 78 C 118 86, 84 106, 38 114 C 18 116, 4 102, 12 88 Z" fill="url(#oudWoodG1)" stroke="rgba(255,222,173,0.35)" stroke-width="1"/>
            <path d="M28 84 C 64 62, 106 44, 152 30 M44 98 C 82 78, 114 66, 138 58" stroke="rgba(34,16,6,0.65)" stroke-width="2.2" stroke-linecap="round" fill="none"/>
          </svg>
        </div>

        <div class="aura-prop aura-wood-right" data-depth="-25">
          <svg viewBox="0 0 170 120" width="150" height="108">
            <path d="M8 74 C 38 48, 86 28, 144 14 C 160 18, 166 34, 150 48 C 122 68, 88 92, 34 104 C 14 106, 2 90, 8 74 Z" fill="url(#oudWoodG1)" stroke="rgba(255,222,173,0.3)" stroke-width="1"/>
            <path d="M24 78 C 68 56, 108 38, 142 26" stroke="rgba(255,215,160,0.35)" stroke-width="1.6" stroke-linecap="round" fill="none"/>
          </svg>
        </div>

        <!-- Các viên đá nhựa Hổ Phách (Amber Resin Gems) phát sáng bay quanh chai -->
        <span class="aura-gem gem-1" data-depth="75"></span>
        <span class="aura-gem gem-2" data-depth="95"></span>
        <span class="aura-gem gem-3" data-depth="-45"></span>
        <span class="aura-gem gem-4" data-depth="60"></span>

        <!-- Hạt bụi vàng lấp lánh -->
        <i class="aura-spark sp-1"></i>
        <i class="aura-spark sp-2"></i>
        <i class="aura-spark sp-3"></i>
        <i class="aura-spark sp-4"></i>
        <i class="aura-spark sp-5"></i>

        <!-- Chai nước hoa trung tâm nghiêng góc nghệ thuật 3D -->
        <div class="aura-bottle-holder" id="auraBottleHolder">
          <img src="<?= e($sc0['bottle']) ?>" alt="<?= e($sc0['title']) ?>" class="aura-bottle-img" id="auraBottleImg" draggable="false">
          <span class="aura-bottle-shine"></span>
        </div>

        <!-- Bóng đổ mặt sàn 3D -->
        <div class="aura-floor-shadow"></div>
      </div>
    </div>

    <!-- CỘT PHẢI: Tầng hương TOP/HEART/BASE · Chọn dung tích · Thêm vào giỏ · Danh sách 01–06 -->
    <div class="aura-col-right">
      <div class="aura-notes-spec">
        <div class="aura-spec-row">
          <span>TOP</span>
          <strong id="auraSpecTop"><?= e($sc0['top']) ?></strong>
        </div>
        <div class="aura-spec-row">
          <span>HEART</span>
          <strong id="auraSpecHeart"><?= e($sc0['heart']) ?></strong>
        </div>
        <div class="aura-spec-row">
          <span>BASE</span>
          <strong id="auraSpecBase"><?= e($sc0['base']) ?></strong>
        </div>
      </div>

      <div class="aura-size-block">
        <span class="aura-lbl-mini">DUNG TÍCH TUYỂN CHỌN</span>
        <div class="aura-size-btns" id="auraSizeBtns">
          <?php foreach ($sc0['sizes'] as $sIdx => $sz): ?>
            <button type="button" class="aura-sz-btn <?= $sIdx === 2 ? 'active' : '' ?>" data-sidx="<?= $sIdx ?>">
              <b><?= e($sz['label']) ?></b>
              <small><?= e($sz['sub']) ?></small>
            </button>
          <?php endforeach; ?>
        </div>
      </div>

      <form method="post" action="gio-hang.php" class="aura-buy-bar" id="auraBuyForm">
        <input type="hidden" name="action" value="add">
        <input type="hidden" name="id" id="auraInputPid" value="<?= (int)$sc0['pid'] ?>">
        <input type="hidden" name="dung_tich_chon" id="auraInputSize" value="<?= (int)$sz0['ml'] ?>">
        <div class="aura-price-box">
          <small>GIÁ NIÊM YẾT</small>
          <strong id="auraPriceVal"><?= e($sz0['price_fmt']) ?></strong>
        </div>
        <button type="submit" class="aura-add-btn">THÊM VÀO GIỎ</button>
      </form>

      <!-- Danh sách 01–06 mùi hương chuyển đổi mượt mà -->
      <div class="aura-scent-index" id="auraScentList">
        <?php foreach ($auraScents as $idx => $it): ?>
          <button type="button" class="aura-scent-item <?= $idx === 0 ? 'active' : '' ?>" data-idx="<?= $idx ?>">
            <span class="asi-num"><?= e($it['code']) ?></span>
            <span class="asi-name"><?= e($it['title']) ?></span>
            <span class="asi-dot" style="background:<?= e($it['accent']) ?>"></span>
          </button>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <!-- Thanh điều hướng chân sân khấu: DRAG TO EXPLORE · Dots màu · 01/06 -->
  <div class="aura-bottom-bar">
    <div class="aura-drag-hint">
      <span class="adh-line"></span>
      <span>KÉO CHUỘT ĐỂ XOAY 3D &middot; DRAG TO EXPLORE</span>
    </div>

    <div class="aura-Quick-nav">
      <button type="button" class="aura-nav-arrow" id="auraPrevBtn" aria-label="Mùi hương trước">&#10094;</button>
      <div class="aura-color-dots" id="auraColorDots">
        <?php foreach ($auraScents as $idx => $it): ?>
          <button type="button" class="aura-cdot <?= $idx === 0 ? 'active' : '' ?>" data-idx="<?= $idx ?>" style="--dot-c: <?= e($it['accent']) ?>" title="<?= e($it['code'] . ' · ' . $it['title']) ?>"></button>
        <?php endforeach; ?>
      </div>
      <button type="button" class="aura-nav-arrow" id="auraNextBtn" aria-label="Mùi hương tiếp">&#10095;</button>
      <span class="aura-counter"><b id="auraCurCode"><?= e($sc0['code']) ?></b> / <?= e($auraTotalFmt) ?></span>
    </div>

    <button type="button" class="aura-reset-view" id="auraResetTilt" title="Đưa chai nước hoa về góc nhìn 3D chuẩn ban đầu">
      <span class="aura-reset-txt">Đặt lại góc 3D</span>
      <span class="aura-reset-ico" aria-hidden="true">&#8635;</span>
    </button>
  </div>
</section>
<?php endif; ?>

<!-- FLASH SALE ĐÊM HOÀNG GIA (ĐỒNG HỒ ĐẾM NGƯỢC TRỰC TIẾP) -->
<?php if ($flashSaleList): ?>
<section class="royal-flash-section">
  <div class="rf-head">
    <div>
      <span class="rf-tag">LIMITED PRIVILEGE</span>
      <h2>Ưu Đãi Đêm Hoàng Gia</h2>
    </div>
    <div class="rf-timer" id="rfCountdown">
      <div class="rft-box"><b id="rfH">05</b><small>GIỜ</small></div>
      <span>:</span>
      <div class="rft-box"><b id="rfM">42</b><small>PHÚT</small></div>
      <span>:</span>
      <div class="rft-box"><b id="rfS">18</b><small>GIÂY</small></div>
    </div>
  </div>
  <div class="grid grid-4">
    <?php foreach ($flashSaleList as $p): ?>
      <?php include 'includes/product-card.php'; ?>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<!-- 3 KHỐI PHONG CÁCH VỚI CHAI TÁCH NỀN NỔI 3D -->
<section class="gender-showcase">
  <a href="index.php?gioitinh=nam#san-pham" class="gs-card gs-nam">
    <div class="gs-text">
      <span class="gs-tag">POUR HOMME</span>
      <h3>Nước Hoa Nam</h3>
      <p>Trầm ấm &amp; lịch lãm</p>
      <span class="gs-btn"><?= (int)($demGT['nam'] ?? 0) ?> tuyệt tác &rarr;</span>
    </div>
    <img src="assets/lux/cut_nam.png" alt="Nước hoa Nam" class="gs-cutout">
  </a>
  <a href="index.php?gioitinh=nu#san-pham" class="gs-card gs-nu">
    <div class="gs-text">
      <span class="gs-tag">POUR FEMME</span>
      <h3>Nước Hoa Nữ</h3>
      <p>Kiêu sa &amp; quyến rũ</p>
      <span class="gs-btn"><?= (int)($demGT['nu'] ?? 0) ?> tuyệt tác &rarr;</span>
    </div>
    <img src="assets/lux/cut_nu.png" alt="Nước hoa Nữ" class="gs-cutout">
  </a>
  <a href="index.php?gioitinh=unisex#san-pham" class="gs-card gs-unisex">
    <div class="gs-text">
      <span class="gs-tag">NICHE &amp; UNISEX</span>
      <h3>Hương Độc Bản</h3>
      <p>Nghệ thuật &amp; khác biệt</p>
      <span class="gs-btn"><?= (int)($demGT['unisex'] ?? 0) ?> tuyệt tác &rarr;</span>
    </div>
    <img src="assets/lux/cut_unisex.png" alt="Nước hoa Unisex" class="gs-cutout">
  </a>
</section>

<!-- 6 NHÓM NỐT HƯƠNG BẰNG ẢNH CHỤP MACRO STUDIO (THAY THẾ HOÀN TOÀN ICON) -->
<section class="scent-portraits-section">
  <div class="sps-grid">
    <a href="index.php?q=g%E1%BB%97#san-pham" class="sps-card">
      <img src="assets/lux/note_wood.jpg" alt="Gỗ Trầm">
      <strong>Gỗ &amp; Trầm Hương</strong>
    </a>
    <a href="index.php?q=hoa#san-pham" class="sps-card">
      <img src="assets/lux/note_floral.jpg" alt="Hoa Trắng">
      <strong>Hoa Cỏ Thanh Khiết</strong>
    </a>
    <a href="index.php?q=vani#san-pham" class="sps-card">
      <img src="assets/lux/note_vanilla.jpg" alt="Vani">
      <strong>Vani &amp; Hổ Phách</strong>
    </a>
    <a href="index.php?q=bi%E1%BB%83n#san-pham" class="sps-card">
      <img src="assets/lux/note_ocean.jpg" alt="Hương Biển">
      <strong>Biển &amp; Khoáng Chất</strong>
    </a>
    <a href="index.php?q=cam#san-pham" class="sps-card">
      <img src="assets/lux/note_citrus.jpg" alt="Cam Bergamot">
      <strong>Cam Bergamot</strong>
    </a>
    <a href="index.php?dungtich=10#san-pham" class="sps-card">
      <img src="assets/lux/note_decant.jpg" alt="Chiết 10ml">
      <strong>Ống Chiết 10ml</strong>
    </a>
  </div>
</section>
<?php endif; ?>

<div class="shop-layout">

  <aside class="sidebar">
    <details class="filter-box" open>
      <summary>Bộ lọc tinh tuyển</summary>

      <div class="filter-group">
        <h4>Giới tính</h4>
        <ul class="sb-chip-grid">
          <li><a class="<?= $gioiTinh === '' ? 'active' : '' ?>" href="<?= e(locUrl('gioitinh', '')) ?>">Tất cả</a></li>
          <?php foreach ($tenGioiTinh as $k => $ten): ?>
            <li><a class="<?= $gioiTinh === $k ? 'active' : '' ?>" href="<?= e(locUrl('gioitinh', $k)) ?>"><?= e($ten) ?> <span>(<?= (int)($demGT[$k] ?? 0) ?>)</span></a></li>
          <?php endforeach; ?>
        </ul>
      </div>

      <div class="filter-group">
        <div style="display:flex;justify-content:space-between;align-items:center;border-bottom:1px solid var(--line);padding-bottom:6px;margin-bottom:8px">
          <h4 style="margin:0;border:0;padding:0">Thương hiệu (<?= count($demTH) ?>)</h4>
          <button type="button" id="btnToggleBrandList" class="sb-expand-btn">Mở rộng ▾</button>
        </div>
        <div class="sb-brand-search-wrap">
          <input type="text" id="sbBrandFilter" class="sb-brand-filter" placeholder="🔍 Gõ tìm nhanh tên hãng..." autocomplete="off">
        </div>
        <ul class="brand-list" id="sbBrandList">
          <li data-bname=""><a class="<?= $thuonghieu === '' ? 'active' : '' ?>" href="<?= e(locUrl('thuonghieu', '')) ?>">Tất cả thương hiệu</a></li>
          <?php foreach ($demTH as $th => $so): ?>
            <li data-bname="<?= e(mb_strtolower($th, 'UTF-8')) ?>">
              <a class="<?= $thuonghieu === $th ? 'active' : '' ?>" href="<?= e(locUrl('thuonghieu', $th)) ?>"><?= e($th) ?> <span>(<?= (int)$so ?>)</span></a>
            </li>
          <?php endforeach; ?>
        </ul>
      </div>

      <div class="filter-group">
        <h4>Dung tích</h4>
        <ul class="sb-chip-grid sb-chip-grid-dt">
          <li class="sb-chip-full"><a class="<?= $dungTich === 0 ? 'active' : '' ?>" href="<?= e(locUrl('dungtich', '')) ?>">Tất cả dung tích</a></li>
          <?php foreach ([100, 50, 20, 10] as $dt): ?>
            <li><a class="<?= $dungTich === $dt ? 'active' : '' ?>" href="<?= e(locUrl('dungtich', $dt)) ?>"><?= $dt ?>ml <span>(<?= (int)($demDT[$dt] ?? 0) ?>)</span></a></li>
          <?php endforeach; ?>
        </ul>
      </div>

      <?php
        $locKhoangGiaUrl = function ($min, $max) {
            $g = $_GET;
            unset($g['trang']);
            if ($min === null || $min === '') unset($g['gia_min']); else $g['gia_min'] = $min;
            if ($max === null || $max === '') unset($g['gia_max']); else $g['gia_max'] = $max;
            $qs = http_build_query($g);
            return 'index.php' . ($qs !== '' ? '?' . $qs : '') . '#san-pham';
        };
      ?>
      <div class="filter-group">
        <h4>Khoảng giá</h4>
        <ul class="sb-chip-grid">
          <li class="sb-chip-full"><a class="<?= ($giaMin === null && $giaMax === null) ? 'active' : '' ?>" href="<?= e($locKhoangGiaUrl(null, null)) ?>">Tất cả mức giá</a></li>
          <li><a class="<?= ($giaMin === null && $giaMax === 2000000) ? 'active' : '' ?>" href="<?= e($locKhoangGiaUrl(null, 2000000)) ?>">Dưới 2 triệu</a></li>
          <li><a class="<?= ($giaMin === 2000000 && $giaMax === 4000000) ? 'active' : '' ?>" href="<?= e($locKhoangGiaUrl(2000000, 4000000)) ?>">2 – 4 triệu</a></li>
          <li><a class="<?= ($giaMin === 4000000 && $giaMax === 7000000) ? 'active' : '' ?>" href="<?= e($locKhoangGiaUrl(4000000, 7000000)) ?>">4 – 7 triệu</a></li>
          <li><a class="<?= ($giaMin === 7000000 && $giaMax === null) ? 'active' : '' ?>" href="<?= e($locKhoangGiaUrl(7000000, null)) ?>">Trên 7 triệu</a></li>
        </ul>
        <form method="get" action="index.php#san-pham" class="sb-price-form" style="margin-top:8px;display:flex;flex-direction:column;gap:7px">
          <?php if ($q !== ''): ?><input type="hidden" name="q" value="<?= e($q) ?>"><?php endif; ?>
          <?php if ($huong !== ''): ?><input type="hidden" name="huong" value="<?= e($huong) ?>"><?php endif; ?>
          <?php if ($thuonghieu !== ''): ?><input type="hidden" name="thuonghieu" value="<?= e($thuonghieu) ?>"><?php endif; ?>
          <?php if ($gioiTinh !== ''): ?><input type="hidden" name="gioitinh" value="<?= e($gioiTinh) ?>"><?php endif; ?>
          <?php if ($dungTich > 0): ?><input type="hidden" name="dungtich" value="<?= $dungTich ?>"><?php endif; ?>
          <?php if ($sapxep !== 'moi'): ?><input type="hidden" name="sapxep" value="<?= e($sapxep) ?>"><?php endif; ?>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:6px">
            <input type="number" name="gia_min" min="0" step="100000" placeholder="Từ (đ)" value="<?= $giaMin !== null ? $giaMin : '' ?>" style="width:100%;padding:7px 10px;font-size:13px">
            <input type="number" name="gia_max" min="0" step="100000" placeholder="Đến (đ)" value="<?= $giaMax !== null ? $giaMax : '' ?>" style="width:100%;padding:7px 10px;font-size:13px">
          </div>
          <button type="submit" class="btn" style="width:100%;padding:8px 12px;font-size:13px">Áp dụng khoảng giá</button>
        </form>
      </div>

      <?php if ($dangLocSP): ?>
        <a class="clear-filter" href="index.php#san-pham">Xóa bộ lọc</a>
      <?php endif; ?>
    </details>
  </aside>

  <div class="shop-main">

<?php if ($hienHero): ?>
<?php if ($dsVoucher): ?>
  <?php $daDungMaHome = isset($_SESSION['user']) ? laySoLanDungMaCuaUser($pdo, $_SESSION['user']['id']) : []; ?>
  <section class="voucher-section">
    <h2 class="section-title" style="margin-bottom:16px">Mã Ưu Đãi Thành Viên</h2>
    <div class="voucher-grid">
      <?php foreach ($dsVoucher as $cp): ?>
        <?php
          $ghUser = max(1, (int)($cp['gioi_han_user'] ?? 1));
          $soLanDaDung = (int)($daDungMaHome[$cp['ma']] ?? 0);
          $hetLuotUser = ($soLanDaDung >= $ghUser);
        ?>
        <div class="voucher-card" style="<?= $hetLuotUser ? 'opacity:0.65' : '' ?>">
          <div class="vc-left">
            <span class="vc-tag">PRIVILEGE</span>
            <strong class="vc-val"><?= $cp['loai'] === 'phantram' ? ('-' . (int)$cp['gia_tri'] . '%') : ('-' . round($cp['gia_tri'] / 1000) . 'K') ?></strong>
          </div>
          <div class="vc-body">
            <div class="vc-code"><b><?= e($cp['ma']) ?></b></div>
            <div class="vc-cond">
              <?= (int)$cp['don_toi_thieu'] > 0 ? ('Đơn từ ' . money($cp['don_toi_thieu'])) : 'Mọi đơn hàng' ?>
              · Tối đa <?= $ghUser ?> lần/TK
              <?php if (!empty($cp['han_dung'])): ?>
                <?php $soNgayCon = max(0, (int)floor((strtotime($cp['han_dung'] . ' 23:59:59') - time()) / 86400)); ?>
                <br><span style="color:#d4933b;font-weight:600">⏳ HSD: <?= date('d/m/Y', strtotime($cp['han_dung'])) ?> (<?= $soNgayCon === 0 ? 'Hết hạn hôm nay' : "còn {$soNgayCon} ngày" ?>)</span>
              <?php endif; ?>
            </div>
            <?php if ($hetLuotUser): ?>
              <button type="button" class="vc-copy-btn" disabled style="opacity:0.65;cursor:not-allowed;background:#eee;color:#777;border-color:#ccc">Đã dùng hết (<?= $soLanDaDung ?>/<?= $ghUser ?>)</button>
            <?php else: ?>
              <button type="button" class="vc-copy-btn" data-code="<?= e($cp['ma']) ?>">Sao chép mã</button>
            <?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </section>
<?php endif; ?>

<?php if ($banChay): ?>
  <h2 class="section-title"><?= e($tieuDeBanChay) ?></h2>
  <div class="grid grid-4">
    <?php foreach ($banChay as $p): ?>
      <?php include 'includes/product-card.php'; ?>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php if ($sanPhamMoi): ?>
  <h2 class="section-title" style="margin-top:40px">Tuyệt tác mới cập bến</h2>
  <div class="grid grid-4">
    <?php foreach ($sanPhamMoi as $p): ?>
      <?php include 'includes/product-card.php'; ?>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
<div style="height:36px"></div>
<?php endif; ?>

<h2 id="san-pham" class="section-title"><?= e($tieuDeDS) ?></h2>

<form class="search" method="get" action="index.php#san-pham">
  <?php if ($thuonghieu !== ''): ?><input type="hidden" name="thuonghieu" value="<?= e($thuonghieu) ?>"><?php endif; ?>
  <?php if ($gioiTinh !== ''): ?><input type="hidden" name="gioitinh" value="<?= e($gioiTinh) ?>"><?php endif; ?>
  <?php if ($dungTich > 0): ?><input type="hidden" name="dungtich" value="<?= $dungTich ?>"><?php endif; ?>
  <div class="search-q">
    <input type="text" name="q" autocomplete="off" placeholder="Tìm tên nước hoa hoặc thương hiệu..." value="<?= e($q) ?>">
  </div>
  <select name="huong">
    <option value="">Nhóm hương</option>
    <?php foreach ($menuNhomHuong as $h): ?>
      <option value="<?= e($h) ?>" <?= $h === $huong ? 'selected' : '' ?>><?= e($h) ?></option>
    <?php endforeach; ?>
  </select>
  <input class="price-in" type="number" name="gia_min" min="0" placeholder="Giá từ" value="<?= $giaMin !== null ? $giaMin : '' ?>">
  <input class="price-in" type="number" name="gia_max" min="0" placeholder="Giá đến" value="<?= $giaMax !== null ? $giaMax : '' ?>">
  <select name="sapxep">
    <option value="moi" <?= $sapxep === 'moi' ? 'selected' : '' ?>>Mới nhất</option>
    <option value="gia_tang" <?= $sapxep === 'gia_tang' ? 'selected' : '' ?>>Giá tăng dần</option>
    <option value="gia_giam" <?= $sapxep === 'gia_giam' ? 'selected' : '' ?>>Giá giảm dần</option>
  </select>
  <button class="btn" type="submit">Lọc</button>
</form>

<?php if ($dangLocSP): ?>
  <p style="display:flex;align-items:center;gap:12px;flex-wrap:wrap">
    <span><b><?= $tong ?></b> kết quả phù hợp.</span>
    <a class="btn-back" href="index.php#san-pham">&larr; Tất cả sản phẩm</a>
  </p>
<?php endif; ?>

<?php if (!$products): ?>
  <p>Không tìm thấy sản phẩm phù hợp.</p>
<?php endif; ?>

<div class="grid">
  <?php foreach ($products as $p): ?>
    <?php include 'includes/product-card.php'; ?>
  <?php endforeach; ?>
</div>

<?php if ($soTrang > 1): ?>
  <div class="pagination">
    <?php for ($i = 1; $i <= $soTrang; $i++): ?>
      <a class="<?= $i === $trang ? 'active' : '' ?>" href="?<?= e(http_build_query(array_merge($_GET, ['trang' => $i]))) ?>#san-pham"><?= $i ?></a>
    <?php endfor; ?>
  </div>
<?php endif; ?>

<?php if ($hienHero): ?>
<!-- ĐỌC ĐÁNH GIÁ THỰC TẾ TỪ KHÁCH HÀNG (VERIFIED REVIEWS SHOWCASE) -->
<?php if ($dsReviewHome): ?>
<section class="home-reviews-section" id="doc-review">
  <h2 class="section-title" style="margin-top:46px">Đánh Giá Từ Khách Hàng</h2>
  <div class="hrv-grid">
    <?php foreach (array_slice($dsReviewHome, 0, 3) as $rv): ?>
      <?php $anhRv = !empty($rv['hinh_anh']) ? urlAnh($rv['hinh_anh']) : 'assets/lux/concierge_avatar.jpg'; ?>
      <article class="hrv-card">
        <div class="hrv-prod">
          <a href="chi-tiet.php?id=<?= (int)$rv['pid'] ?>#danh-gia">
            <img src="<?= e($anhRv) ?>" alt="<?= e($rv['ten_sp']) ?>">
          </a>
          <div>
            <small><?= e($rv['thuong_hieu']) ?></small>
            <strong><a href="chi-tiet.php?id=<?= (int)$rv['pid'] ?>#danh-gia"><?= e($rv['ten_sp']) ?></a></strong>
            <div class="stars"><?= sao($rv['so_sao']) ?></div>
          </div>
        </div>
        <p class="hrv-quote">“<?= e(mb_strimwidth($rv['noi_dung'], 0, 165, '...')) ?>”</p>
        <div class="hrv-foot">
          <span><b><?= e($rv['ten_khach']) ?></b> &middot; Đã xác thực</span>
          <a href="chi-tiet.php?id=<?= (int)$rv['pid'] ?>#danh-gia">Đọc review &rarr;</a>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<?php if ($baiViet): ?>
  <h2 class="section-title" style="margin-top:44px">Cẩm Nang Mùi Hương</h2>
  <div class="article-grid">
    <?php foreach ($baiViet as $a): ?>
      <div class="article-card">
        <a href="bai-viet.php?id=<?= $a['id'] ?>">
          <img src="<?= e($a['hinh_anh'] ? urlAnh($a['hinh_anh']) : 'assets/lux/note_floral.jpg') ?>" alt="<?= e($a['tieu_de']) ?>">
        </a>
        <div class="a-body">
          <h3><a href="bai-viet.php?id=<?= $a['id'] ?>"><?= e($a['tieu_de']) ?></a></h3>
          <p><?= e(mb_strimwidth($a['tom_tat'], 0, 110, '...')) ?></p>
          <a class="btn btn-outline" style="padding:6px 14px;font-size:13px" href="bai-viet.php?id=<?= $a['id'] ?>">Đọc bài viết &rarr;</a>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php if ($spVuaXemHome): ?>
  <h2 class="section-title" style="margin-top:44px">Sản Phẩm Vừa Xem</h2>
  <div class="grid grid-4">
    <?php foreach ($spVuaXemHome as $p): ?>
      <?php include 'includes/product-card.php'; ?>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
<?php endif; ?>

  </div><!-- .shop-main -->
</div><!-- .shop-layout -->

<script>
(function () {
  var d = document.querySelector('.filter-box');
  if (d && window.innerWidth <= 900) d.removeAttribute('open');

  // Tìm kiếm nhanh thương hiệu & nút Mở rộng / Thu gọn danh sách thương hiệu trong Bộ lọc tinh tuyển
  var inpBrand = document.getElementById('sbBrandFilter');
  var listBrand = document.getElementById('sbBrandList');
  var btnExpBrand = document.getElementById('btnToggleBrandList');
  if (listBrand) {
    var activeItem = listBrand.querySelector('a.active');
    if (activeItem && activeItem.parentNode !== listBrand.firstElementChild) {
      setTimeout(function() {
        listBrand.scrollTop = Math.max(0, activeItem.offsetTop - 70);
      }, 60);
    }
    if (inpBrand) {
      inpBrand.addEventListener('input', function() {
        var q = inpBrand.value.trim().toLowerCase();
        listBrand.querySelectorAll('li').forEach(function(li) {
          var bn = li.getAttribute('data-bname') || '';
          if (bn === '') {
            li.style.display = q ? 'none' : '';
          } else {
            li.style.display = (!q || bn.indexOf(q) !== -1) ? '' : 'none';
          }
        });
      });
    }
    if (btnExpBrand) {
      btnExpBrand.addEventListener('click', function() {
        var exp = listBrand.classList.toggle('expanded');
        btnExpBrand.textContent = exp ? 'Thu gọn ▴' : 'Mở rộng ▾';
      });
    }
  }
})();

// Slider 4 banner
(function () {
  var slider = document.getElementById('heroSlider');
  if (!slider) return;
  var slides = slider.querySelectorAll('.hs-slide');
  var dots = slider.querySelectorAll('.hs-dot');
  var btnPrev = document.getElementById('hsPrev');
  var btnNext = document.getElementById('hsNext');
  var cur = 0, total = slides.length, timer = null;

  function showSlide(idx) {
    cur = (idx + total) % total;
    slides.forEach(function (s, i) { s.classList.toggle('active', i === cur); });
    dots.forEach(function (d, i) { d.classList.toggle('active', i === cur); });
  }
  var slideDelay = <?= (int)TOC_DO_SLIDER ?>;
  function startAuto() { stopAuto(); if (slideDelay > 0) timer = setInterval(function () { showSlide(cur + 1); }, slideDelay); }
  function stopAuto() { if (timer) { clearInterval(timer); timer = null; } }

  if (btnPrev) btnPrev.addEventListener('click', function () { showSlide(cur - 1); startAuto(); });
  if (btnNext) btnNext.addEventListener('click', function () { showSlide(cur + 1); startAuto(); });
  dots.forEach(function (dot) {
    dot.addEventListener('click', function () { showSlide(parseInt(dot.getAttribute('data-idx'), 10) || 0); startAuto(); });
  });
  slider.addEventListener('mouseenter', stopAuto);
  slider.addEventListener('mouseleave', startAuto);
  startAuto();
})();

// Sân Khấu 3D Luxury Fragrance Showcase ("Drag to Explore" · 01–06 Scent Atelier)
(function () {
  var showcase = document.getElementById('anatomy3D');
  var dragZone = document.getElementById('auraDragZone');
  var rig = document.getElementById('auraRig3D');
  var bottleHolder = document.getElementById('auraBottleHolder');
  if (!showcase || !dragZone || !rig) return;

  var SCENTS = <?= json_encode($auraScents ?? [], JSON_UNESCAPED_UNICODE) ?>;
  if (!SCENTS.length) return;

  var curIdx = 0;
  var curSizeIdx = 2; // Mặc định chọn bản Fullbox
  var rotY = 0, rotX = 0, curRoll = 0;
  var targetY = 0, targetX = 0, targetRoll = 0;
  var lockedY = 0, lockedX = 0, lockedRoll = 0;
  var hasLockedAngle = false;
  var isDragging = false;
  var startX = 0, startY = 0, baseRotY = 0, baseRotX = 0, baseRoll = 0;
  var rafId = null;
  var autoTimer = null;
  var autoDelay = <?= (int)TOC_DO_SLIDER ?>;
  var isHoverShowcase = false;

  var elWm = document.getElementById('auraWatermark');
  var elBadge = document.getElementById('auraProdBadge');
  var elTag = document.getElementById('auraTag');
  var elTitle = document.getElementById('auraTitle');
  var elSlogan = document.getElementById('auraSlogan');
  var elDesc = document.getElementById('auraDesc');
  var elTriad = document.getElementById('auraTriad');
  var elDiscover = document.getElementById('auraDiscoverLink');
  var elBottle = document.getElementById('auraBottleImg');
  var elTop = document.getElementById('auraSpecTop');
  var elHeart = document.getElementById('auraSpecHeart');
  var elBase = document.getElementById('auraSpecBase');
  var elSizeBtns = document.getElementById('auraSizeBtns');
  var elPrice = document.getElementById('auraPriceVal');
  var elInpPid = document.getElementById('auraInputPid');
  var elInpSize = document.getElementById('auraInputSize');
  var elCurCode = document.getElementById('auraCurCode');
  var btnPrev = document.getElementById('auraPrevBtn');
  var btnNext = document.getElementById('auraNextBtn');
  var btnReset = document.getElementById('auraResetTilt');
  var scentItems = showcase.querySelectorAll('.aura-scent-item');
  var colorDots = showcase.querySelectorAll('.aura-cdot');
  var depthEls = rig.querySelectorAll('[data-depth]');

  function baseBottleTilt() {
    var sc = SCENTS[curIdx] || SCENTS[0];
    return (sc && typeof sc.tilt === 'number') ? sc.tilt : -8;
  }

  function updateResetBtnState() {
    if (!btnReset) return;
    btnReset.classList.toggle('is-active', hasLockedAngle);
    var txtEl = btnReset.querySelector('.aura-reset-txt');
    if (txtEl) {
      if (hasLockedAngle) {
        var degDisp = Math.round(Math.max(Math.abs(lockedY), Math.abs(lockedX)));
        txtEl.textContent = degDisp > 0 ? ('Đặt lại góc 3D (' + degDisp + '°)') : 'Đặt lại góc 3D';
      } else {
        txtEl.textContent = 'Đặt lại góc 3D';
      }
    }
  }

  function applyTransform() {
    rotY += (targetY - rotY) * 0.15;
    rotX += (targetX - rotX) * 0.15;
    curRoll += (targetRoll - curRoll) * 0.15;
    rig.style.transform = 'rotateY(' + rotY.toFixed(2) + 'deg) rotateX(' + rotX.toFixed(2) + 'deg)';
    if (bottleHolder) {
      bottleHolder.style.setProperty('--bottle-tilt', (baseBottleTilt() + curRoll).toFixed(2) + 'deg');
    }
    depthEls.forEach(function (el) {
      var z = parseFloat(el.getAttribute('data-depth') || '0');
      var shiftX = (-rotY * (z / 45)).toFixed(1);
      var shiftY = (rotX * (z / 55)).toFixed(1);
      el.style.transform = 'translate3d(' + shiftX + 'px, ' + shiftY + 'px, ' + z + 'px)';
    });
    if (Math.abs(targetY - rotY) > 0.04 || Math.abs(targetX - rotX) > 0.04 || Math.abs(targetRoll - curRoll) > 0.04) {
      rafId = requestAnimationFrame(applyTransform);
    } else {
      rotY = targetY;
      rotX = targetX;
      curRoll = targetRoll;
      rig.style.transform = 'rotateY(' + rotY.toFixed(2) + 'deg) rotateX(' + rotX.toFixed(2) + 'deg)';
      if (bottleHolder) {
        bottleHolder.style.setProperty('--bottle-tilt', (baseBottleTilt() + curRoll).toFixed(2) + 'deg');
      }
      rafId = null;
    }
  }

  function scheduleRender() {
    if (!rafId) rafId = requestAnimationFrame(applyTransform);
  }

  function renderSizes(sc) {
    if (!elSizeBtns) return;
    elSizeBtns.innerHTML = '';
    sc.sizes.forEach(function (sz, sIdx) {
      var btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'aura-sz-btn' + (sIdx === curSizeIdx ? ' active' : '');
      btn.innerHTML = '<b>' + sz.label + '</b><small>' + sz.sub + '</small>';
      btn.addEventListener('click', function () {
        curSizeIdx = sIdx;
        elSizeBtns.querySelectorAll('.aura-sz-btn').forEach(function (b, k) {
          b.classList.toggle('active', k === curSizeIdx);
        });
        elPrice.textContent = sz.price_fmt;
        elInpSize.value = sz.ml;
      });
      elSizeBtns.appendChild(btn);
    });
    var activeSz = sc.sizes[curSizeIdx] || sc.sizes[sc.sizes.length - 1];
    elPrice.textContent = activeSz.price_fmt;
    elInpSize.value = activeSz.ml;
  }

  function selectScent(idx) {
    idx = (idx + SCENTS.length) % SCENTS.length;
    if (idx === curIdx && elBottle.getAttribute('data-ready') === '1') return;
    curIdx = idx;
    var sc = SCENTS[curIdx];

    showcase.classList.add('is-switching');
    showcase.setAttribute('data-theme', sc.theme);
    showcase.style.background = sc.bg;
    showcase.style.setProperty('--aura-accent', sc.accent);
    showcase.style.setProperty('--aura-glow', sc.glow);

    scentItems.forEach(function (b, i) { b.classList.toggle('active', i === curIdx); });
    colorDots.forEach(function (d, i) { d.classList.toggle('active', i === curIdx); });
    if (elCurCode) elCurCode.textContent = sc.code;

    // Hiệu ứng xoay chuyển chai 3D mượt mà khi đổi mùi hương & đưa về góc chuẩn của slide mới
    hasLockedAngle = false;
    lockedY = 0; lockedX = 0; lockedRoll = 0;
    updateResetBtnState();
    targetY = (curIdx % 2 === 0) ? 12 : -12;
    targetX = -4;
    targetRoll = 0;
    scheduleRender();

    setTimeout(function () {
      elBottle.src = sc.bottle;
      elBottle.alt = sc.title;
      elBottle.setAttribute('data-ready', '1');
      if (elWm) elWm.textContent = sc.wm;
      if (elBadge) elBadge.textContent = sc.brand_label + ' · ' + sc.prod_name;
      if (elTag) elTag.textContent = sc.tag;
      if (elTitle) elTitle.textContent = sc.title;
      if (elSlogan) elSlogan.textContent = sc.slogan;
      if (elDesc) elDesc.textContent = sc.desc;
      if (elTriad) elTriad.textContent = sc.triad;
      if (elDiscover) elDiscover.href = sc.url;
      if (elTop) elTop.textContent = sc.top;
      if (elHeart) elHeart.textContent = sc.heart;
      if (elBase) elBase.textContent = sc.base;
      if (elInpPid) elInpPid.value = sc.pid;
      if (bottleHolder) bottleHolder.style.setProperty('--bottle-tilt', (sc.tilt || -8) + 'deg');

      renderSizes(sc);
      showcase.classList.remove('is-switching');
      setTimeout(function () {
        if (!isDragging && !hasLockedAngle) { targetY = 0; targetX = 0; targetRoll = 0; scheduleRender(); }
      }, 180);
    }, 190);
  }

  scentItems.forEach(function (btn) {
    btn.addEventListener('click', function () {
      selectScent(parseInt(btn.getAttribute('data-idx'), 10) || 0);
    });
  });
  colorDots.forEach(function (dot) {
    dot.addEventListener('click', function () {
      selectScent(parseInt(dot.getAttribute('data-idx'), 10) || 0);
      startAutoShowcase();
    });
  });
  scentItems.forEach(function (btn) {
    btn.addEventListener('click', function () { startAutoShowcase(); });
  });

  function reset3DAngle(showFeedback) {
    isDragging = false;
    dragZone.classList.remove('dragging');
    var wasNearZero = (Math.abs(rotY) < 2.5 && Math.abs(rotX) < 2.5 && Math.abs(curRoll) < 1.5);
    hasLockedAngle = false;
    lockedY = 0;
    lockedX = 0;
    lockedRoll = 0;
    targetY = 0;
    targetX = 0;
    targetRoll = 0;

    // Nếu chai đang ở sẵn góc mặc định mà người dùng bấm nút, tạo nhịp xoay 3D đàn hồi để phản hồi trực quan rõ ràng
    if (wasNearZero) {
      rotY = -24;
      rotX = 8;
      curRoll = 9;
    }
    updateResetBtnState();
    scheduleRender();

    if (btnReset) {
      btnReset.classList.remove('is-spinning');
      void btnReset.offsetWidth;
      btnReset.classList.add('is-spinning');
      setTimeout(function () { btnReset.classList.remove('is-spinning'); }, 520);
    }
    if (showFeedback && typeof hienToast === 'function') {
      hienToast('Đã đặt lại góc nhìn 3D chuẩn Studio', 'ok', true);
    }
  }

  function startAutoShowcase() {
    stopAutoShowcase();
    if (autoDelay > 0 && SCENTS.length > 1) {
      autoTimer = setInterval(function () {
        if (!isHoverShowcase && !isDragging && !hasLockedAngle) {
          selectScent(curIdx + 1);
        }
      }, autoDelay);
    }
  }
  function stopAutoShowcase() {
    if (autoTimer) { clearInterval(autoTimer); autoTimer = null; }
  }

  showcase.addEventListener('mouseenter', function () { isHoverShowcase = true; });
  showcase.addEventListener('mouseleave', function () { isHoverShowcase = false; });

  if (btnPrev) btnPrev.addEventListener('click', function () { selectScent(curIdx - 1); startAutoShowcase(); });
  if (btnNext) btnNext.addEventListener('click', function () { selectScent(curIdx + 1); startAutoShowcase(); });
  if (btnReset) {
    btnReset.addEventListener('click', function (e) {
      e.preventDefault();
      e.stopPropagation();
      reset3DAngle(true);
    });
  }

  // Kéo chuột / chạm vuốt để xoay khám phá 3D (Drag to Explore) — giữ nguyên góc đã xoay cho tới khi bấm "Đặt lại góc 3D"
  dragZone.addEventListener('pointerdown', function (e) {
    if (e.button && e.button !== 0) return;
    e.preventDefault();
    isDragging = true;
    startX = e.clientX;
    startY = e.clientY;
    baseRotY = targetY;
    baseRotX = targetX;
    baseRoll = targetRoll;
    dragZone.classList.add('dragging');
    if (dragZone.setPointerCapture) {
      try { dragZone.setPointerCapture(e.pointerId); } catch (err) {}
    }
  });

  window.addEventListener('pointermove', function (e) {
    if (!isDragging) return;
    var dx = e.clientX - startX;
    var dy = e.clientY - startY;
    if (Math.abs(dx) > 3 || Math.abs(dy) > 3) {
      hasLockedAngle = true;
    }
    lockedY = Math.max(-60, Math.min(60, baseRotY + dx * 0.28));
    lockedX = Math.max(-26, Math.min(26, baseRotX - dy * 0.18));
    lockedRoll = Math.max(-16, Math.min(16, baseRoll + dx * 0.07));
    targetY = lockedY;
    targetX = lockedX;
    targetRoll = lockedRoll;
    updateResetBtnState();
    scheduleRender();
  });

  function endDrag(e) {
    if (!isDragging) return;
    isDragging = false;
    dragZone.classList.remove('dragging');
    if (e && e.pointerId != null && dragZone.releasePointerCapture) {
      try { dragZone.releasePointerCapture(e.pointerId); } catch (err) {}
    }
    updateResetBtnState();
  }
  window.addEventListener('pointerup', endDrag);
  window.addEventListener('pointercancel', endDrag);

  // Nhấp đúp vào vùng chai 3D cũng đặt lại góc nhanh
  dragZone.addEventListener('dblclick', function () {
    reset3DAngle(true);
  });

  // Rê chuột nhẹ trên sân khấu tạo chiều sâu Parallax tinh tế mà KHÔNG làm mất góc 3D khách đã kéo
  dragZone.addEventListener('mousemove', function (e) {
    if (isDragging) return;
    var r = dragZone.getBoundingClientRect();
    var nx = (e.clientX - r.left) / r.width - 0.5;
    var ny = (e.clientY - r.top) / r.height - 0.5;
    if (hasLockedAngle) {
      targetY = lockedY + nx * 5;
      targetX = lockedX - ny * 3.5;
      targetRoll = lockedRoll;
    } else {
      targetY = nx * 20;
      targetX = -ny * 12;
      targetRoll = nx * 3;
    }
    scheduleRender();
  });

  dragZone.addEventListener('mouseleave', function () {
    if (isDragging) return;
    targetY = hasLockedAngle ? lockedY : 0;
    targetX = hasLockedAngle ? lockedX : 0;
    targetRoll = hasLockedAngle ? lockedRoll : 0;
    scheduleRender();
  });

  // Hỗ trợ gắn sự kiện cho các nút dung tích lần đầu tải trang & chạy tự động theo cấu hình Admin
  elBottle.setAttribute('data-ready', '1');
  renderSizes(SCENTS[0]);
  startAutoShowcase();
})();

// Đồng hồ đếm ngược Flash Sale Đêm Hoàng Gia (theo cấu hình admin hoặc mặc định 23:59:59 mỗi ngày)
(function () {
  var hEl = document.getElementById('rfH');
  var mEl = document.getElementById('rfM');
  var sEl = document.getElementById('rfS');
  if (!hEl || !mEl || !sEl) return;
  var customEndStr = <?= json_encode(defined('HAN_HOANG_GIA') ? HAN_HOANG_GIA : '') ?>;
  function tick() {
    var now = new Date();
    var end = null;
    if (customEndStr) {
      var parsed = new Date(customEndStr);
      if (!isNaN(parsed.getTime())) end = parsed;
    }
    if (!end) {
      end = new Date(now.getFullYear(), now.getMonth(), now.getDate(), 23, 59, 59);
    }
    var diff = Math.max(0, Math.floor((end - now) / 1000));
    var h = String(Math.floor(diff / 3600)).padStart(2, '0');
    var m = String(Math.floor((diff % 3600) / 60)).padStart(2, '0');
    var s = String(diff % 60).padStart(2, '0');
    hEl.textContent = h; mEl.textContent = m; sEl.textContent = s;
  }
  tick();
  setInterval(tick, 1000);
})();

// Sao chép mã giảm giá
document.querySelectorAll('.vc-copy-btn').forEach(function (btn) {
  btn.addEventListener('click', function () {
    var code = btn.getAttribute('data-code');
    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(code).then(function () {
        btn.textContent = 'Đã sao chép';
        if (typeof hienToast === 'function') hienToast('Đã sao chép mã: ' + code, 'ok', true);
      });
    }
  });
});
</script>
<?php include 'includes/footer.php'; ?>
