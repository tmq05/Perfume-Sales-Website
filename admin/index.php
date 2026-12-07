<?php
require '../config/db.php';
$base = '../';
$title = 'Quản trị - Thống kê';
yeuCauAdmin();

// Thông báo thao tác nhanh
$adminMsg = $_SESSION['admin_msg'] ?? '';
unset($_SESSION['admin_msg']);

// Tác dụng 4: Xóa đánh giá
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'xoa_danh_gia') {
    $rid = (int)($_POST['id'] ?? 0);
    if ($rid > 0) {
        $pdo->prepare("DELETE FROM reviews WHERE id = ?")->execute([$rid]);
        $_SESSION['admin_msg'] = 'Đã xóa đánh giá sản phẩm!';
    }
    header('Location: index.php');
    exit;
}

// Thống kê tổng quan
$tongSP = (int)$pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
$tongDon = (int)$pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$tongUser = (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$doanhThu = (int)$pdo->query("SELECT COALESCE(SUM(tong_tien), 0) FROM orders WHERE trang_thai NOT IN ('Đã hủy', 'Đã trả hàng')")->fetchColumn();
$hetHang = (int)$pdo->query("SELECT COUNT(*) FROM products WHERE ton_kho <= 0")->fetchColumn();
$soDangSale = (int)$pdo->query("SELECT COUNT(*) FROM products WHERE gia_cu IS NOT NULL AND gia_cu > gia")->fetchColumn();
$soChoXuLy = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE trang_thai = 'Chờ xử lý'")->fetchColumn();

// ===== DỮ LIỆU BIỂU ĐỒ DOANH THU THEO NGÀY / THÁNG / NĂM =====
$homNay = $pdo->query("SELECT CURDATE()")->fetchColumn();
$namHienTai = (int)date('Y', strtotime($homNay));
$namChon = (int)(getStr('nam_chon') ?: $namHienTai);
if ($namChon < 2020 || $namChon > $namHienTai + 1) $namChon = $namHienTai;

$tuNgay = getStr('tu_ngay');
$denNgay = getStr('den_ngay');
$coKhoangNgay = (
    preg_match('/^\d{4}-\d{2}-\d{2}$/', $tuNgay) &&
    preg_match('/^\d{4}-\d{2}-\d{2}$/', $denNgay) &&
    $tuNgay <= $denNgay
);

$cheDoMacDinh = 'ngay_7';
if ($coKhoangNgay) $cheDoMacDinh = 'ngay_30';
elseif (getStr('nam_chon') !== '') $cheDoMacDinh = 'thang';

$rutGon = function ($v) {
    if ($v >= 1000000000) return round($v / 1000000000, 1) . 'tỷ';
    if ($v >= 1000000) return round($v / 1000000, 1) . 'tr';
    if ($v >= 1000) return round($v / 1000) . 'k';
    return (string)$v;
};

// Helper dựng mảng thống kê kỳ biểu đồ (gồm Doanh thu + Doanh số SP bán ra)
$buildChartData = function ($items, $tieuDe) use ($rutGon) {
    $tong = 0; $tongDonKy = 0; $tongSpKy = 0; $maxVal = 0;
    foreach ($items as $it) {
        $tong += $it['dt'];
        $tongDonKy += $it['so_don'];
        $tongSpKy += (int)($it['so_sp'] ?? 0);
        if ($it['dt'] > $maxVal) $maxVal = $it['dt'];
    }
    $maxScale = max(1, $maxVal);
    $tbDon = $tongDonKy > 0 ? (int)round($tong / $tongDonKy) : 0;
    foreach ($items as &$it) {
        $it['so_sp'] = (int)($it['so_sp'] ?? 0);
        $it['pct'] = $it['dt'] > 0 ? max(4, (int)round($it['dt'] / $maxScale * 100)) : 0;
        $it['short'] = $it['dt'] > 0 ? $rutGon($it['dt']) : '';
        $it['dt_fmt'] = money($it['dt']);
    }
    return [
        'tieu_de' => $tieuDe,
        'tong_fmt' => money($tong),
        'so_don' => $tongDonKy,
        'so_sp' => $tongSpKy,
        'tb_don_fmt' => money($tbDon),
        'max_fmt' => money($maxVal),
        'bars' => $items,
    ];
};

// 1. Theo 7 ngày gần nhất
$rows7 = $pdo->query("SELECT DATE(o.ngay_tao) AS k, COALESCE(SUM(o.tong_tien), 0) AS dt, COUNT(*) AS so_don,
        COALESCE(SUM((SELECT SUM(oi.so_luong) FROM order_items oi WHERE oi.order_id = o.id)), 0) AS so_sp
    FROM orders o WHERE o.trang_thai NOT IN ('Đã hủy', 'Đã trả hàng') AND DATE(o.ngay_tao) >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
    GROUP BY DATE(o.ngay_tao)")->fetchAll(PDO::FETCH_UNIQUE | PDO::FETCH_ASSOC);
$items7 = [];
for ($i = 6; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime($homNay . " -$i day"));
    $r = $rows7[$d] ?? ['dt' => 0, 'so_don' => 0, 'so_sp' => 0];
    $items7[] = ['label' => date('d/m', strtotime($d)), 'full_label' => date('d/m/Y', strtotime($d)), 'dt' => (int)$r['dt'], 'so_don' => (int)$r['so_don'], 'so_sp' => (int)$r['so_sp']];
}

// 2. Theo 30 ngày gần nhất (hoặc khoảng ngày tùy chọn)
$ngayBatDau = $coKhoangNgay ? $tuNgay : date('Y-m-d', strtotime($homNay . ' -29 day'));
$ngayKetThuc = $coKhoangNgay ? $denNgay : $homNay;
$st30 = $pdo->prepare("SELECT DATE(o.ngay_tao) AS k, COALESCE(SUM(o.tong_tien), 0) AS dt, COUNT(*) AS so_don,
        COALESCE(SUM((SELECT SUM(oi.so_luong) FROM order_items oi WHERE oi.order_id = o.id)), 0) AS so_sp
    FROM orders o WHERE o.trang_thai NOT IN ('Đã hủy', 'Đã trả hàng') AND DATE(o.ngay_tao) BETWEEN ? AND ?
    GROUP BY DATE(o.ngay_tao)");
$st30->execute([$ngayBatDau, $ngayKetThuc]);
$rows30 = $st30->fetchAll(PDO::FETCH_UNIQUE | PDO::FETCH_ASSOC);
$items30 = [];
$curTs = strtotime($ngayBatDau);
$endTs = strtotime($ngayKetThuc);
$demNgay = 0;
while ($curTs <= $endTs && $demNgay < 62) {
    $d = date('Y-m-d', $curTs);
    $r = $rows30[$d] ?? ['dt' => 0, 'so_don' => 0, 'so_sp' => 0];
    $items30[] = ['label' => date('d/m', $curTs), 'full_label' => date('d/m/Y', $curTs), 'dt' => (int)$r['dt'], 'so_don' => (int)$r['so_don'], 'so_sp' => (int)$r['so_sp']];
    $curTs = strtotime('+1 day', $curTs);
    $demNgay++;
}
$tieuDe30 = $coKhoangNgay
    ? ('Doanh thu & Doanh số từ ' . date('d/m/Y', strtotime($ngayBatDau)) . ' đến ' . date('d/m/Y', strtotime($ngayKetThuc)))
    : 'Doanh thu & Doanh số 30 ngày gần nhất';

// 3. Theo 4 quý của năm được chọn
$stQuy = $pdo->prepare("SELECT QUARTER(o.ngay_tao) AS k, COALESCE(SUM(o.tong_tien), 0) AS dt, COUNT(*) AS so_don,
        COALESCE(SUM((SELECT SUM(oi.so_luong) FROM order_items oi WHERE oi.order_id = o.id)), 0) AS so_sp
    FROM orders o WHERE o.trang_thai NOT IN ('Đã hủy', 'Đã trả hàng') AND YEAR(o.ngay_tao) = ?
    GROUP BY QUARTER(o.ngay_tao)");
$stQuy->execute([$namChon]);
$rowsQuy = $stQuy->fetchAll(PDO::FETCH_UNIQUE | PDO::FETCH_ASSOC);
$quyMonths = [1 => 'T1–T3', 2 => 'T4–T6', 3 => 'T7–T9', 4 => 'T10–T12'];
$itemsQuy = [];
for ($qIdx = 1; $qIdx <= 4; $qIdx++) {
    $r = $rowsQuy[$qIdx] ?? ['dt' => 0, 'so_don' => 0, 'so_sp' => 0];
    $itemsQuy[] = [
        'label' => 'Quý ' . $qIdx,
        'full_label' => "Quý {$qIdx}/{$namChon} ({$quyMonths[$qIdx]})",
        'dt' => (int)$r['dt'],
        'so_don' => (int)$r['so_don'],
        'so_sp' => (int)$r['so_sp'],
    ];
}

// Doanh thu hôm nay & doanh thu quý hiện tại
$rowHomNay = $pdo->query("SELECT COALESCE(SUM(tong_tien), 0) AS dt, COUNT(*) AS so_don
    FROM orders WHERE trang_thai NOT IN ('Đã hủy', 'Đã trả hàng') AND DATE(ngay_tao) = CURDATE()")->fetch(PDO::FETCH_ASSOC);
$doanhThuHomNay = (int)($rowHomNay['dt'] ?? 0);
$soDonHomNay = (int)($rowHomNay['so_don'] ?? 0);

$quyHienTai = (int)ceil((int)date('n', strtotime($homNay)) / 3);
$stQuyHT = $pdo->prepare("SELECT COALESCE(SUM(tong_tien), 0) AS dt, COUNT(*) AS so_don
    FROM orders WHERE trang_thai NOT IN ('Đã hủy', 'Đã trả hàng') AND YEAR(ngay_tao) = ? AND QUARTER(ngay_tao) = ?");
$stQuyHT->execute([$namHienTai, $quyHienTai]);
$rowQuyHT = $stQuyHT->fetch(PDO::FETCH_ASSOC);
$doanhThuQuyHT = (int)($rowQuyHT['dt'] ?? 0);
$soDonQuyHT = (int)($rowQuyHT['so_don'] ?? 0);

// 4. Theo 12 tháng của năm được chọn
$stThang = $pdo->prepare("SELECT MONTH(o.ngay_tao) AS k, COALESCE(SUM(o.tong_tien), 0) AS dt, COUNT(*) AS so_don,
        COALESCE(SUM((SELECT SUM(oi.so_luong) FROM order_items oi WHERE oi.order_id = o.id)), 0) AS so_sp
    FROM orders o WHERE o.trang_thai NOT IN ('Đã hủy', 'Đã trả hàng') AND YEAR(o.ngay_tao) = ?
    GROUP BY MONTH(o.ngay_tao)");
$stThang->execute([$namChon]);
$rowsThang = $stThang->fetchAll(PDO::FETCH_UNIQUE | PDO::FETCH_ASSOC);
$itemsThang = [];
for ($m = 1; $m <= 12; $m++) {
    $r = $rowsThang[$m] ?? ['dt' => 0, 'so_don' => 0, 'so_sp' => 0];
    $itemsThang[] = ['label' => 'T' . $m, 'full_label' => "Tháng {$m}/{$namChon}", 'dt' => (int)$r['dt'], 'so_don' => (int)$r['so_don'], 'so_sp' => (int)$r['so_sp']];
}

// 5. Theo các năm (5 năm gần nhất + các năm có dữ liệu)
$rowsNam = $pdo->query("SELECT YEAR(o.ngay_tao) AS k, COALESCE(SUM(o.tong_tien), 0) AS dt, COUNT(*) AS so_don,
        COALESCE(SUM((SELECT SUM(oi.so_luong) FROM order_items oi WHERE oi.order_id = o.id)), 0) AS so_sp
    FROM orders o WHERE o.trang_thai NOT IN ('Đã hủy', 'Đã trả hàng')
    GROUP BY YEAR(o.ngay_tao)")->fetchAll(PDO::FETCH_UNIQUE | PDO::FETCH_ASSOC);
$dsNamSelect = $pdo->query("SELECT DISTINCT YEAR(ngay_tao) FROM orders ORDER BY 1 DESC")->fetchAll(PDO::FETCH_COLUMN);
for ($y = $namHienTai - 4; $y <= $namHienTai; $y++) {
    if (!in_array($y, $dsNamSelect)) $dsNamSelect[] = $y;
}
rsort($dsNamSelect);

$itemsNam = [];
for ($y = $namHienTai - 4; $y <= $namHienTai; $y++) {
    $r = $rowsNam[$y] ?? ['dt' => 0, 'so_don' => 0, 'so_sp' => 0];
    $itemsNam[] = ['label' => (string)$y, 'full_label' => "Năm {$y}", 'dt' => (int)$r['dt'], 'so_don' => (int)$r['so_don'], 'so_sp' => (int)$r['so_sp']];
}

$chartPayload = [
    'ngay_7' => $buildChartData($items7, 'Doanh thu & Doanh số theo ngày (7 ngày gần nhất)'),
    'ngay_30' => $buildChartData($items30, $tieuDe30),
    'quy' => $buildChartData($itemsQuy, "Doanh thu & Doanh số theo quý năm {$namChon}"),
    'thang' => $buildChartData($itemsThang, "Doanh thu & Doanh số 12 tháng năm {$namChon}"),
    'nam' => $buildChartData($itemsNam, 'Doanh thu & Doanh số 5 năm gần nhất'),
];

// Sản phẩm sắp hết hàng, Thương hiệu & Dữ liệu Biểu đồ Phân tích mở rộng
$sapHet = $pdo->query("SELECT id, ten, ton_kho FROM products WHERE ton_kho <= 5 ORDER BY ton_kho ASC, id DESC LIMIT 12")->fetchAll(PDO::FETCH_ASSOC);
$dsThuongHieu = $pdo->query("SELECT DISTINCT thuong_hieu FROM products ORDER BY thuong_hieu")->fetchAll(PDO::FETCH_COLUMN);

$dsGhimHG = $pdo->query("SELECT id, ten, thuong_hieu, gia, gia_cu, hinh_anh, ton_kho FROM products WHERE uu_dai_hoang_gia = 1 ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
$dsAllSpSelect = $pdo->query("SELECT id, ten, thuong_hieu, gia, uu_dai_hoang_gia FROM products WHERE ton_kho > 0 ORDER BY uu_dai_hoang_gia DESC, thuong_hieu ASC, ten ASC")->fetchAll(PDO::FETCH_ASSOC);

$demGT = $pdo->query("SELECT gioi_tinh, COUNT(*) FROM products GROUP BY gioi_tinh")->fetchAll(PDO::FETCH_KEY_PAIR);
$topThuongHieuChart = $pdo->query("SELECT p.thuong_hieu, COUNT(DISTINCT p.id) AS so_sp,
        COALESCE(SUM(p.ton_kho), 0) AS tong_ton,
        COALESCE((SELECT SUM(oi.so_luong) FROM order_items oi JOIN orders o ON o.id = oi.order_id JOIN products p2 ON p2.id = oi.product_id WHERE o.trang_thai NOT IN ('Đã hủy', 'Đã trả hàng') AND p2.thuong_hieu = p.thuong_hieu), 0) AS da_ban,
        COALESCE((SELECT SUM(oi.so_luong * oi.gia) FROM order_items oi JOIN orders o ON o.id = oi.order_id JOIN products p2 ON p2.id = oi.product_id WHERE o.trang_thai NOT IN ('Đã hủy', 'Đã trả hàng') AND p2.thuong_hieu = p.thuong_hieu), 0) AS doanh_thu_th
    FROM products p
    GROUP BY p.thuong_hieu
    ORDER BY da_ban DESC, doanh_thu_th DESC, so_sp DESC
    LIMIT 6")->fetchAll(PDO::FETCH_ASSOC);
$maxBanTH = $topThuongHieuChart ? max(1, max(array_column($topThuongHieuChart, 'da_ban'))) : 1;

// Sản phẩm bán chạy
$banChay = $pdo->query("SELECT p.ten, SUM(oi.so_luong) AS da_ban
    FROM order_items oi
    JOIN products p ON p.id = oi.product_id
    JOIN orders o ON o.id = oi.order_id
    WHERE o.trang_thai NOT IN ('Đã hủy', 'Đã trả hàng')
    GROUP BY p.id, p.ten
    ORDER BY da_ban DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
$maxBan = $banChay ? max(array_column($banChay, 'da_ban')) : 1;

// Top 5 sản phẩm tồn kho nhiều nhất
$topTonKho = $pdo->query("SELECT id, ten, thuong_hieu, gia, ton_kho
    FROM products
    ORDER BY ton_kho DESC, id DESC
    LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
$maxTonKho = $topTonKho ? max(1, max(array_column($topTonKho, 'ton_kho'))) : 1;

// Biểu đồ Tròn 1: Top Nhóm hương bán chạy
$rawNhomHuong = $pdo->query("SELECT p.nhom_huong, COALESCE(SUM(oi.so_luong * oi.gia), 0) AS doanh_thu, COALESCE(SUM(oi.so_luong), 0) AS da_ban
    FROM order_items oi
    JOIN orders o ON o.id = oi.order_id
    JOIN products p ON p.id = oi.product_id
    WHERE o.trang_thai NOT IN ('Đã hủy', 'Đã trả hàng') AND TRIM(COALESCE(p.nhom_huong, '')) <> ''
    GROUP BY p.nhom_huong
    ORDER BY da_ban DESC, doanh_thu DESC
    LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
$nhomHuongSlices = [];
$tongDtNhom = 0;
$tongBanNhom = 0;
foreach ($rawNhomHuong as $nh) {
    $dt = (int)$nh['doanh_thu'];
    $ban = (int)$nh['da_ban'];
    $tongDtNhom += $dt;
    $tongBanNhom += $ban;
    $nhomHuongSlices[] = ['ten' => $nh['nhom_huong'], 'dt' => $dt, 'ban' => $ban];
}

// Thống kê trạng thái đơn & Top 5 Khách hàng VIP
$trangThai = ['Chờ xử lý', 'Đang giao', 'Hoàn thành', 'Đã hủy'];
$demTrangThai = $pdo->query("SELECT trang_thai, COUNT(*) FROM orders GROUP BY trang_thai")->fetchAll(PDO::FETCH_KEY_PAIR);
$demPhuongThuc = $pdo->query("SELECT phuong_thuc, COUNT(*) FROM orders GROUP BY phuong_thuc")->fetchAll(PDO::FETCH_KEY_PAIR);
$demThanhToan = $pdo->query("SELECT thanh_toan, COUNT(*) FROM orders GROUP BY thanh_toan")->fetchAll(PDO::FETCH_KEY_PAIR);

$khachVIP = $pdo->query("SELECT u.ten, u.email, COUNT(o.id) AS so_don, COALESCE(SUM(o.tong_tien), 0) AS tong_chi
    FROM orders o JOIN users u ON u.id = o.user_id
    WHERE o.trang_thai NOT IN ('Đã hủy', 'Đã trả hàng')
    GROUP BY u.id, u.ten, u.email
    ORDER BY tong_chi DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);

include '../includes/admin-header.php';
?>
<div class="panel-head" style="margin-bottom:16px">
  <h1 style="margin:0">📊 Thống kê &amp; điều hành cửa hàng</h1>
  <div class="report-actions">
    <a class="btn" href="don-hang.php">📦 Quản lý Đơn hàng<?= $soChoXuLy > 0 ? " ({$soChoXuLy} chờ)" : '' ?> &rarr;</a>
    <a class="btn btn-outline" href="xuat-bao-cao.php?loai=ton-kho">⬇ Báo cáo Tồn kho (Excel)</a>
    <a class="btn btn-outline" href="xuat-bao-cao.php?loai=doanh-thu">⬇ Báo cáo Doanh thu (Excel)</a>
    <a class="btn btn-outline" href="sao-luu.php">💾 Sao lưu SQL</a>
    <button type="button" class="btn btn-outline" onclick="window.print()">🖨 In báo cáo (PDF)</button>
  </div>
</div>

<?php if ($adminMsg): ?>
  <div class="alert alert-ok"><?= e($adminMsg) ?></div>
<?php endif; ?>

<div class="stats admin-kpi-grid">
  <div class="stat kpi-card kpi-rose">
    <div class="kpi-ico">🧴</div>
    <div class="kpi-info">
      <small>Tổng sản phẩm</small>
      <span><?= $tongSP ?></span>
      <em><?= $hetHang ?> hết hàng · <?= $soDangSale ?> đang sale</em>
    </div>
  </div>
  <div class="stat kpi-card kpi-amber">
    <div class="kpi-ico">📦</div>
    <div class="kpi-info">
      <small>Tổng đơn hàng</small>
      <span><?= $tongDon ?></span>
      <em><?= $soChoXuLy ?> đơn đang chờ xử lý</em>
    </div>
  </div>
  <div class="stat kpi-card kpi-blue">
    <div class="kpi-ico">👥</div>
    <div class="kpi-info">
      <small>Tài khoản thành viên</small>
      <span><?= $tongUser ?></span>
      <em>Khách hàng &amp; Quản trị viên</em>
    </div>
  </div>
  <div class="stat kpi-card kpi-gold">
    <div class="kpi-ico">💰</div>
    <div class="kpi-info">
      <small>Tổng doanh thu thực tế</small>
      <span><?= money($doanhThu) ?></span>
      <em>Không tính đơn đã hủy / trả hàng</em>
    </div>
  </div>
</div>

<!-- BIỂU ĐỒ DOANH THU THEO NGÀY / QUÝ / THÁNG / NĂM -->
<div class="admin-panel admin-chart-box">
  <div class="chart-header">
    <div>
      <h2 id="chartTitle" style="margin:0"><?= e($chartPayload[$cheDoMacDinh]['tieu_de']) ?></h2>
      <small class="chart-sub">Không tính các đơn đã hủy / trả hàng · Rê chuột lên cột/điểm để xem chi tiết</small>
    </div>
    <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
      <div class="chart-tabs" id="chartTypeTabs" style="background:#fff6eb;border:1px solid #ebd7be">
        <button type="button" class="chart-tab-btn active" data-type="bar">📊 Cột</button>
        <button type="button" class="chart-tab-btn" data-type="line">⛰️ Miền vùng</button>
        <button type="button" class="chart-tab-btn" data-type="combo">📉 Kết hợp</button>
      </div>
      <div class="chart-tabs" id="chartTabs">
        <button type="button" class="chart-tab-btn <?= $cheDoMacDinh === 'ngay_7' ? 'active' : '' ?>" data-mode="ngay_7">Theo ngày (7N)</button>
        <button type="button" class="chart-tab-btn <?= $cheDoMacDinh === 'ngay_30' ? 'active' : '' ?>" data-mode="ngay_30">30 ngày</button>
        <button type="button" class="chart-tab-btn <?= $cheDoMacDinh === 'quy' ? 'active' : '' ?>" data-mode="quy">Theo quý</button>
        <button type="button" class="chart-tab-btn <?= $cheDoMacDinh === 'thang' ? 'active' : '' ?>" data-mode="thang">Theo tháng</button>
        <button type="button" class="chart-tab-btn <?= $cheDoMacDinh === 'nam' ? 'active' : '' ?>" data-mode="nam">Theo năm</button>
      </div>
    </div>
  </div>

  <div class="chart-summary" style="margin-bottom:12px;grid-template-columns:repeat(2,minmax(0,1fr));background:#fffaf4;border:1px solid #f0dfc8">
    <div>
      <small>📅 Doanh thu hôm nay (<?= date('d/m/Y', strtotime($homNay)) ?>)</small>
      <strong style="color:var(--rose-deep)"><?= money($doanhThuHomNay) ?> <span style="font-size:12.5px;font-weight:500;color:var(--muted)">(<?= $soDonHomNay ?> đơn)</span></strong>
    </div>
    <div>
      <small>📊 Doanh thu Quý <?= $quyHienTai ?>/<?= $namHienTai ?> (<?= $quyMonths[$quyHienTai] ?>)</small>
      <strong style="color:#8a5210"><?= money($doanhThuQuyHT) ?> <span style="font-size:12.5px;font-weight:500;color:var(--muted)">(<?= $soDonQuyHT ?> đơn)</span></strong>
    </div>
  </div>

  <form method="get" class="chart-filter-row">
    <div class="cf-group">
      <label>Năm xem (Quý / Tháng):</label>
      <select name="nam_chon" onchange="this.form.submit()">
        <?php foreach ($dsNamSelect as $y): ?>
          <option value="<?= (int)$y ?>" <?= (int)$y === $namChon ? 'selected' : '' ?>>Năm <?= (int)$y ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="cf-group">
      <label>Hoặc chọn khoảng ngày:</label>
      <input type="date" name="tu_ngay" value="<?= e($tuNgay) ?>">
      <span>→</span>
      <input type="date" name="den_ngay" value="<?= e($denNgay) ?>">
      <button type="submit" class="btn">Lọc ngày</button>
      <?php if ($coKhoangNgay || getStr('nam_chon') !== ''): ?>
        <a href="index.php" class="btn btn-outline">Mặc định</a>
      <?php endif; ?>
    </div>
  </form>

  <div class="chart-summary" id="chartSummary" style="grid-template-columns:repeat(5,minmax(0,1fr))">
    <div><small>Tổng doanh thu kỳ này</small><strong id="sumRevenue">-</strong></div>
    <div><small>Doanh số (SP bán ra)</small><strong id="sumQty">-</strong></div>
    <div><small>Số đơn hợp lệ</small><strong id="sumOrders">-</strong></div>
    <div><small>Trung bình / đơn</small><strong id="sumAvg">-</strong></div>
    <div><small>Mốc cao nhất</small><strong id="sumMax">-</strong></div>
  </div>

  <div class="chart-bars-wrap" id="chartBarWrap">
    <div class="chart-coord-stage">
      <div class="chart-y-axis" id="chartYAxis"></div>
      <div class="chart-plot-box">
        <span class="chart-axis-unit-y">Doanh thu (VNĐ)</span>
        <span class="chart-axis-arrow-y">▲</span>
        <div class="chart-h-grid">
          <div class="chg-line" style="bottom:100%"></div>
          <div class="chg-line" style="bottom:75%"></div>
          <div class="chg-line" style="bottom:50%"></div>
          <div class="chg-line" style="bottom:25%"></div>
        </div>
        <div class="chart-bars" id="chartBars"></div>
        <span class="chart-axis-arrow-x">▶</span>
      </div>
    </div>
  </div>
  <div id="chartSvgWrap" style="display:none;position:relative;padding:10px 0 6px">
    <div id="chartSvgLegend" style="display:flex;gap:20px;justify-content:flex-end;font-size:14px;font-weight:600;color:#4a2a2e;margin-bottom:10px"></div>
    <svg id="chartSvg" viewBox="0 0 1420 380" style="width:100%;height:380px;display:block;overflow:visible"></svg>
    <div id="chartSvgTip" style="display:none;position:absolute;pointer-events:none;background:#2b1519;color:#fff;padding:9px 14px;border-radius:10px;font-size:13.5px;line-height:1.5;box-shadow:0 8px 22px rgba(0,0,0,0.26);z-index:20;white-space:nowrap"></div>
  </div>
</div>

<!-- HÀNG 1: BỘ 3 BIỂU ĐỒ TỶ TRỌNG ĐA DẠNG (HOA HỒNG NIGHTINGALE + ĐỒNG HỒ BÁN NGUYỆT + PHỄU 3D SVG) -->
<?php
// 1. Biểu đồ Hoa Hồng Nightingale (Polar Area Rose Chart) cho Top 5 Nhóm hương bán chạy
$nhColors = ['#6b2430', '#b97924', '#9e505c', '#4f7a65', '#4c6785'];
$nhGrads  = [
    ['#8f3242', '#4d1620'],
    ['#dfa048', '#965d14'],
    ['#bd6876', '#7a3843'],
    ['#689981', '#3b5c4c'],
    ['#6785a8', '#394f69'],
];
$tongBanSafe = max(1, $tongBanNhom);
$maxBanNhom = $nhomHuongSlices ? max(1, max(array_column($nhomHuongSlices, 'ban'))) : 1;
$soNhom = max(1, count($nhomHuongSlices));
$gocMoiNhom = 360 / $soNhom;
$roseCx = 120; $roseCy = 120; $roseMinR = 36; $roseMaxR = 112;
$roseSectors = [];
foreach ($nhomHuongSlices as $i => $sl) {
    $pct = round($sl['ban'] / $tongBanSafe * 100, 1);
    $ratioR = sqrt($sl['ban'] / $maxBanNhom);
    $rOuter = round($roseMinR + ($roseMaxR - $roseMinR) * max(0.32, $ratioR), 1);
    $startDeg = -90 + $i * $gocMoiNhom + 2.5;
    $endDeg   = -90 + ($i + 1) * $gocMoiNhom - 2.5;
    $a1 = deg2rad($startDeg);
    $a2 = deg2rad($endDeg);
    $x1 = round($roseCx + cos($a1) * $roseMinR, 2);
    $y1 = round($roseCy + sin($a1) * $roseMinR, 2);
    $x2 = round($roseCx + cos($a1) * $rOuter, 2);
    $y2 = round($roseCy + sin($a1) * $rOuter, 2);
    $x3 = round($roseCx + cos($a2) * $rOuter, 2);
    $y3 = round($roseCy + sin($a2) * $rOuter, 2);
    $x4 = round($roseCx + cos($a2) * $roseMinR, 2);
    $y4 = round($roseCy + sin($a2) * $roseMinR, 2);
    $largeArc = ($endDeg - $startDeg) > 180 ? 1 : 0;
    $pathD = "M {$x1} {$y1} L {$x2} {$y2} A {$rOuter} {$rOuter} 0 {$largeArc} 1 {$x3} {$y3} L {$x4} {$y4} A {$roseMinR} {$roseMinR} 0 {$largeArc} 0 {$x1} {$y1} Z";
    $midA = deg2rad(($startDeg + $endDeg) / 2);
    $lx = round($roseCx + cos($midA) * (($roseMinR + $rOuter) * 0.54), 1);
    $ly = round($roseCy + sin($midA) * (($roseMinR + $rOuter) * 0.54), 1);
    $roseSectors[] = array_merge($sl, [
        'pct' => $pct,
        'path' => $pathD,
        'lx' => $lx,
        'ly' => $ly,
        'color' => $nhColors[$i % count($nhColors)],
        'gradId' => 'roseGrad' . $i,
        'g0' => $nhGrads[$i % count($nhGrads)][0],
        'g1' => $nhGrads[$i % count($nhGrads)][1],
    ]);
}

// 2. Đồng hồ Bán nguyệt 180° (Speedometer Gauge) Giới tính & Thanh toán
$spNam = (int)($demGT['nam'] ?? 0);
$spNu = (int)($demGT['nu'] ?? 0);
$spUni = (int)($demGT['unisex'] ?? 0);
$tongGT = max(1, $spNam + $spNu + $spUni);
$pNam = round($spNam / $tongGT * 100, 1);
$pNu = round($spNu / $tongGT * 100, 1);
$pUni = max(0, round(100 - $pNam - $pNu, 1));

$donCod = (int)($demPhuongThuc['cod'] ?? 0);
$donCk = (int)($demPhuongThuc['ck'] ?? 0);
$tongPT = max(1, $donCod + $donCk);
$ptCod = round($donCod / $tongPT * 100);
$ptCk = 100 - $ptCod;

$arcLenTotal = 329.87; // pi * 105
$lenNam = round(($pNam / 100) * $arcLenTotal, 2);
$lenNu  = round(($pNu / 100) * $arcLenTotal, 2);
$lenUni = max(0, round($arcLenTotal - $lenNam - $lenNu, 2));
$offNam = 0;
$offNu  = -$lenNam;
$offUni = -($lenNam + $lenNu);

// Góc kim đồng hồ chỉ vào trung tâm nhóm chiếm tỷ trọng lớn nhất
$needleDeg = -90 + ($pNam * 0.9);
if ($spNu >= $spNam && $spNu >= $spUni) {
    $needleDeg = -90 + (($pNam + $pNu * 0.5) * 1.8);
} elseif ($spUni > $spNam && $spUni > $spNu) {
    $needleDeg = -90 + (($pNam + $pNu + $pUni * 0.5) * 1.8);
}

// 3. Phễu 3D Đa Tầng (SVG 3D Bezier Funnel) Trạng thái đơn hàng
$tongMau = max(1, $tongDon);
$funnelOrder = ['Hoàn thành', 'Đang giao', 'Chờ xử lý', 'Đã hủy'];
$funnelGrads = [
    ['id' => 'fnG0', 'c0' => '#22c55e', 'c1' => '#15803d', 'rim' => '#86efac', 'badge' => '#dcfce7', 'txt' => '#166534'],
    ['id' => 'fnG1', 'c0' => '#3b82f6', 'c1' => '#1d4ed8', 'rim' => '#93c5fd', 'badge' => '#dbeafe', 'txt' => '#1e40af'],
    ['id' => 'fnG2', 'c0' => '#f59e0b', 'c1' => '#b45309', 'rim' => '#fde68a', 'badge' => '#fef3c7', 'txt' => '#92400e'],
    ['id' => 'fnG3', 'c0' => '#ef4444', 'c1' => '#b91c1c', 'rim' => '#fca5a5', 'badge' => '#fee2e2', 'txt' => '#991b1b'],
];
$fnWidths = [344, 278, 214, 156, 108];
$fnCx = 180;
$fnTierH = 60;
$fnGap = 6;
?>
<div class="adm-donut-grid-3">
  <!-- Biểu đồ 1: Hoa Hồng Nightingale (Polar Rose Chart) Top Nhóm hương bán chạy -->
  <div class="admin-panel adm-lux-card" style="margin-bottom:0">
    <div class="panel-head">
      <div>
        <h2>🌸 Top Nhóm hương bán chạy</h2>
        <small>Biểu đồ Cánh Hoa Hồng Nightingale theo lượng bán</small>
      </div>
      <span class="badge">Top <?= count($nhomHuongSlices) ?></span>
    </div>
    <?php if (!$nhomHuongSlices): ?>
      <p style="color:var(--muted)">Chưa có dữ liệu nhóm hương bán chạy.</p>
    <?php else: ?>
      <div class="adm-donut-layout">
        <div style="width:100%;max-width:290px;height:265px;position:relative;margin:0 auto">
          <svg viewBox="0 0 240 240" style="width:100%;height:100%;overflow:visible">
            <defs>
              <filter id="roseDropShadow" x="-20%" y="-20%" width="140%" height="140%">
                <feDropShadow dx="0" dy="4" stdDeviation="4" flood-color="#3d141c" flood-opacity="0.22"/>
              </filter>
              <?php foreach ($roseSectors as $sec): ?>
                <radialGradient id="<?= $sec['gradId'] ?>" cx="50%" cy="50%" r="70%">
                  <stop offset="20%" stop-color="<?= $sec['g0'] ?>"/>
                  <stop offset="100%" stop-color="<?= $sec['g1'] ?>"/>
                </radialGradient>
              <?php endforeach; ?>
            </defs>
            <?php foreach ([52, 82, 110] as $rGrid): ?>
              <circle cx="<?= $roseCx ?>" cy="<?= $roseCy ?>" r="<?= $rGrid ?>" fill="none" stroke="#eee0d8" stroke-width="1" stroke-dasharray="3 3"/>
            <?php endforeach; ?>
            <?php foreach ($roseSectors as $i => $sec): ?>
              <g class="adm-rose-petal" data-tip-title="#<?= $i + 1 ?> <?= e($sec['ten']) ?>" data-tip-val="Đã bán: <?= (int)$sec['ban'] ?> chai (<?= $sec['pct'] ?>%)" data-tip-sub="Doanh thu: <?= e(money($sec['dt'])) ?>">
                <path d="<?= $sec['path'] ?>" fill="url(#<?= $sec['gradId'] ?>)" stroke="#fff" stroke-width="2.2" filter="url(#roseDropShadow)"/>
                <text x="<?= $sec['lx'] ?>" y="<?= $sec['ly'] + 4 ?>" text-anchor="middle" font-size="12" font-weight="800" fill="#fff8ee" style="pointer-events:none;text-shadow:0 1px 3px rgba(0,0,0,0.45)"><?= $sec['pct'] ?>%</text>
              </g>
            <?php endforeach; ?>
            <circle cx="<?= $roseCx ?>" cy="<?= $roseCy ?>" r="<?= $roseMinR - 1 ?>" fill="#fffdfb" stroke="#e6cfa8" stroke-width="2.5"/>
            <text x="<?= $roseCx ?>" y="<?= $roseCy - 2 ?>" text-anchor="middle" font-size="20" font-weight="800" fill="#35141b"><?= (int)$tongBanNhom ?></text>
            <text x="<?= $roseCx ?>" y="<?= $roseCy + 13 ?>" text-anchor="middle" font-size="9.5" font-weight="700" fill="#7a5a5e">SP ĐÃ BÁN</text>
          </svg>
        </div>
        <div class="adm-donut-legend">
          <?php foreach ($roseSectors as $i => $sec): ?>
            <div class="adl-row" data-tip-title="<?= e($sec['ten']) ?>" data-tip-val="Đã bán <?= (int)$sec['ban'] ?> sản phẩm (<?= $sec['pct'] ?>%)" data-tip-sub="Doanh thu mang lại: <?= e(money($sec['dt'])) ?>">
              <span class="adl-dot" style="background:linear-gradient(135deg, <?= $sec['g0'] ?>, <?= $sec['g1'] ?>)"></span>
              <span class="adl-lbl"><?= e($sec['ten']) ?></span>
              <b><?= (int)$sec['ban'] ?> SP <em><?= $sec['pct'] ?>%</em></b>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endif; ?>
  </div>

  <!-- Biểu đồ 2: Đồng hồ Bán nguyệt 180° (Speedometer Gauge + Kim chỉ vàng) -->
  <div class="admin-panel adm-lux-card" style="margin-bottom:0">
    <div class="panel-head">
      <div>
        <h2>🧴 Cơ cấu Danh mục &amp; TT</h2>
        <small>Đồng hồ bán nguyệt tỷ trọng Nam / Nữ / Unisex</small>
      </div>
      <span class="badge"><?= $tongSP ?> SP</span>
    </div>
    <div class="adm-donut-layout">
      <div style="width:100%;max-width:340px;height:215px;position:relative;margin:0 auto 4px">
        <svg viewBox="0 0 280 175" style="width:100%;height:100%;overflow:visible">
          <defs>
            <filter id="gaugeShadow" x="-15%" y="-15%" width="130%" height="130%">
              <feDropShadow dx="0" dy="3" stdDeviation="3" flood-color="#4a1820" flood-opacity="0.18"/>
            </filter>
          </defs>
          <!-- Vạch chia độ vòng ngoài -->
          <?php for ($tk = 0; $tk <= 10; $tk++):
            $aTk = deg2rad(180 + $tk * 18);
            $tx1 = round(140 + cos($aTk) * 126, 1);
            $ty1 = round(146 + sin($aTk) * 126, 1);
            $tx2 = round(140 + cos($aTk) * 134, 1);
            $ty2 = round(146 + sin($aTk) * 134, 1);
          ?>
            <line x1="<?= $tx1 ?>" y1="<?= $ty1 ?>" x2="<?= $tx2 ?>" y2="<?= $ty2 ?>" stroke="<?= $tk % 5 === 0 ? '#b97924' : '#dfd0c8' ?>" stroke-width="<?= $tk % 5 === 0 ? '2.4' : '1.4' ?>" stroke-linecap="round"/>
          <?php endfor; ?>
          <path d="M 35 146 A 105 105 0 0 1 245 146" fill="none" stroke="#f3e6e2" stroke-width="32" stroke-linecap="round"/>
          <path d="M 35 146 A 105 105 0 0 1 245 146" fill="none" stroke="#5c2d35" stroke-width="32" stroke-dasharray="<?= $lenNam ?> 500" stroke-dashoffset="<?= $offNam ?>" filter="url(#gaugeShadow)" data-tip-title="Nước hoa Nam" data-tip-val="<?= $spNam ?> sản phẩm (<?= $pNam ?>%)" data-tip-sub="Nhóm hương lịch lãm, mạnh mẽ"/>
          <path d="M 35 146 A 105 105 0 0 1 245 146" fill="none" stroke="#c96f7b" stroke-width="32" stroke-dasharray="<?= $lenNu ?> 500" stroke-dashoffset="<?= $offNu ?>" data-tip-title="Nước hoa Nữ" data-tip-val="<?= $spNu ?> sản phẩm (<?= $pNu ?>%)" data-tip-sub="Nhóm hương quyến rũ, tinh tế"/>
          <path d="M 35 146 A 105 105 0 0 1 245 146" fill="none" stroke="#d4a064" stroke-width="32" stroke-dasharray="<?= $lenUni ?> 500" stroke-dashoffset="<?= $offUni ?>" data-tip-title="Nước hoa Unisex" data-tip-val="<?= $spUni ?> sản phẩm (<?= $pUni ?>%)" data-tip-sub="Phù hợp cả Nam và Nữ"/>
          <!-- Kim đồng hồ vàng champagne -->
          <g transform="translate(140, 146) rotate(<?= round($needleDeg, 1) ?>)">
            <polygon points="-4.5,0 0,-78 4.5,0" fill="#b97924"/>
            <circle cx="0" cy="0" r="9" fill="#5c2d35" stroke="#f6dab0" stroke-width="3"/>
          </g>
          <text x="28" y="168" text-anchor="middle" font-size="12" font-weight="700" fill="#5c2d35">NAM</text>
          <text x="140" y="16" text-anchor="middle" font-size="12" font-weight="700" fill="#b45b67">NỮ</text>
          <text x="252" y="168" text-anchor="middle" font-size="12" font-weight="700" fill="#8a5210">UNISEX</text>
        </svg>
      </div>
      <div class="adm-donut-legend">
        <div class="adl-row" data-tip-title="Nước hoa Nam" data-tip-val="<?= $spNam ?> sản phẩm (<?= $pNam ?>%)">
          <span class="adl-dot" style="background:#5c2d35"></span>
          <span class="adl-lbl">Nước hoa Nam</span>
          <b><?= $spNam ?> SP <em><?= $pNam ?>%</em></b>
        </div>
        <div class="adl-row" data-tip-title="Nước hoa Nữ" data-tip-val="<?= $spNu ?> sản phẩm (<?= $pNu ?>%)">
          <span class="adl-dot" style="background:#c96f7b"></span>
          <span class="adl-lbl">Nước hoa Nữ</span>
          <b><?= $spNu ?> SP <em><?= $pNu ?>%</em></b>
        </div>
        <div class="adl-row" data-tip-title="Hương Unisex" data-tip-val="<?= $spUni ?> sản phẩm (<?= $pUni ?>%)">
          <span class="adl-dot" style="background:#d4a064"></span>
          <span class="adl-lbl">Hương Unisex</span>
          <b><?= $spUni ?> SP <em><?= $pUni ?>%</em></b>
        </div>
        <div class="adl-pay-split">
          <div class="adl-pay-head">
            <span>💵 COD: <b><?= $ptCod ?>% (<?= $donCod ?> đơn)</b></span>
            <span>🏦 VietQR: <b><?= $ptCk ?>% (<?= $donCk ?> đơn)</b></span>
          </div>
          <div class="adl-pay-bar" style="height:11px;padding:1.5px;background:#f0e1dc">
            <div style="width:<?= $ptCod ?>%;background:linear-gradient(90deg,#5c2d35,#8f4754);border-radius:99px 0 0 99px"></div>
            <div style="width:<?= $ptCk ?>%;background:linear-gradient(90deg,#c98a38,#ecc078);border-radius:0 99px 99px 0"></div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Biểu đồ 3: Phễu 3D Đa Tầng SVG (3D Curved Funnel Chart) Trạng thái đơn hàng -->
  <div class="admin-panel adm-lux-card" style="margin-bottom:0">
    <div class="panel-head">
      <div>
        <h2>📦 Biểu đồ Phễu 3D: Đơn hàng</h2>
        <small>Phân tầng chuyển đổi trạng thái &amp; thu tiền</small>
      </div>
      <span class="badge"><?= $tongDon ?> đơn</span>
    </div>
    <div style="display:flex;flex-direction:column;justify-content:space-between;flex:1;gap:12px">
      <div style="width:100%;padding:4px 0;flex:1;display:flex;align-items:center">
        <svg viewBox="0 0 360 272" style="width:100%;height:282px;display:block;overflow:visible">
          <defs>
            <filter id="fnShadow" x="-10%" y="-10%" width="120%" height="125%">
              <feDropShadow dx="0" dy="4" stdDeviation="3.5" flood-color="#2c1418" flood-opacity="0.16"/>
            </filter>
            <?php foreach ($funnelGrads as $fg): ?>
              <linearGradient id="<?= $fg['id'] ?>" x1="0" y1="0" x2="1" y2="0.4">
                <stop offset="0%" stop-color="<?= $fg['c0'] ?>"/>
                <stop offset="100%" stop-color="<?= $fg['c1'] ?>"/>
              </linearGradient>
            <?php endforeach; ?>
          </defs>
          <?php foreach ($funnelOrder as $fIdx => $tt):
            $slTT = (int)($demTrangThai[$tt] ?? 0);
            $ptTT = round($slTT / $tongMau * 100, 1);
            $fg = $funnelGrads[$fIdx];
            $wTop = $fnWidths[$fIdx];
            $wBot = $fnWidths[$fIdx + 1];
            $yTop = 6 + $fIdx * ($fnTierH + $fnGap);
            $yBot = $yTop + $fnTierH;
            $yMid = round(($yTop + $yBot) / 2, 1);
            $x1L = round($fnCx - $wTop / 2, 1);
            $x1R = round($fnCx + $wTop / 2, 1);
            $x2L = round($fnCx - $wBot / 2, 1);
            $x2R = round($fnCx + $wBot / 2, 1);
            $fnPath = "M {$x1L} {$yTop} L {$x1R} {$yTop} C {$x1R} {$yMid}, {$x2R} {$yMid}, {$x2R} {$yBot} L {$x2L} {$yBot} C {$x2L} {$yMid}, {$x1L} {$yMid}, {$x1L} {$yTop} Z";
          ?>
            <g class="adm-funnel-tier" data-tip-title="Trạng thái: <?= e($tt) ?>" data-tip-val="<?= $slTT ?> đơn hàng (<?= $ptTT ?>%)" data-tip-sub="Trên tổng số <?= $tongDon ?> đơn toàn hệ thống">
              <path d="<?= $fnPath ?>" fill="url(#<?= $fg['id'] ?>)" stroke="#ffffff" stroke-width="1.8" filter="url(#fnShadow)"/>
              <line x1="<?= $x1L + 8 ?>" y1="<?= $yTop + 3.5 ?>" x2="<?= $x1R - 8 ?>" y2="<?= $yTop + 3.5 ?>" stroke="<?= $fg['rim'] ?>" stroke-width="2.2" stroke-linecap="round" opacity="0.72"/>
              <text x="<?= $fnCx ?>" y="<?= $yMid - 3 ?>" text-anchor="middle" font-size="15" font-weight="800" fill="#ffffff" style="pointer-events:none"><?= e($tt) ?></text>
              <text x="<?= $fnCx ?>" y="<?= $yMid + 15 ?>" text-anchor="middle" font-size="12.5" font-weight="700" fill="rgba(255,255,255,0.94)" style="pointer-events:none"><?= $slTT ?> đơn · <?= $ptTT ?>%</text>
            </g>
          <?php endforeach; ?>
        </svg>
      </div>

      <div style="border-top:1px solid #f0e1dc;padding-top:12px">
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;font-size:13.5px">
          <div style="padding:10px 12px;border-radius:11px;background:linear-gradient(135deg,#f0fdf4,#dcfce7);border:1px solid #bbf7d0;display:flex;justify-content:space-between;align-items:center">
            <span style="color:#166534;font-weight:700">✓ Đã thu tiền</span>
            <b style="color:#15803d;font-size:15.5px;font-weight:800"><?= (int)($demThanhToan['da'] ?? 0) ?> đơn</b>
          </div>
          <div style="padding:10px 12px;border-radius:11px;background:linear-gradient(135deg,#fff7ed,#ffedd5);border:1px solid #fed7aa;display:flex;justify-content:space-between;align-items:center">
            <span style="color:#9a3412;font-weight:700">⏳ Chưa thu</span>
            <b style="color:#c2410c;font-size:15.5px;font-weight:800"><?= (int)($demThanhToan['chua'] ?? 0) ?> đơn</b>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- HÀNG 2: BIỂU ĐỒ THÁP CỘT 3D TOP 6 THƯƠNG HIỆU BÁN CHẠY + BẢNG XẾP HẠNG HOÀNG GIA TOP 5 KHÁCH HÀNG VIP -->
<div class="admin-grid-2">
  <div class="admin-panel adm-lux-card">
    <div class="panel-head">
      <div>
        <h2>🏛️ Biểu đồ Tháp Cột 3D: Top 6 Thương hiệu bán chạy</h2>
        <small>Xếp hạng theo tổng số chai đã bán &amp; doanh thu thực tế từng hãng</small>
      </div>
      <span class="badge">Top 6 / <?= count($dsThuongHieu) ?> hãng</span>
    </div>
    <?php
      $colGrads = [
          ['#8f3242', '#4a1820', '#f9d5dc'],
          ['#d4933b', '#8a5210', '#fbe6c2'],
          ['#b55d6a', '#682c36', '#f7dce0'],
          ['#c9935b', '#8c5a2b', '#f7e5d2'],
          ['#689981', '#3f6150', '#d8efe4'],
          ['#6785a8', '#3e526b', '#dce7f5'],
      ];
    ?>
    <div style="display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:10px;align-items:stretch;padding:18px 10px 14px;background:linear-gradient(180deg,rgba(253,248,246,0.35) 0%,rgba(248,237,232,0.7) 100%);border-radius:14px;border:1px solid #efe0da">
      <?php foreach ($topThuongHieuChart as $idx => $thRow): ?>
        <?php
          $tyLeCot = $maxBanTH > 0 ? ($thRow['da_ban'] / $maxBanTH) : 0;
          $pxCol = max(36, (int)round(36 + $tyLeCot * 96)); // Chiều cao cột tính bằng px (36px -> 132px) để không bao giờ ép chữ
          $cg = $colGrads[$idx % count($colGrads)];
        ?>
        <div class="adm-3d-col-wrap" style="display:flex;flex-direction:column;align-items:center;justify-content:space-between;text-align:center;min-width:0" data-tip-title="Hạng #<?= $idx + 1 ?>: <?= e($thRow['thuong_hieu']) ?>" data-tip-val="Đã bán: <?= (int)$thRow['da_ban'] ?> chai · Doanh thu: <?= e(money((int)$thRow['doanh_thu_th'])) ?>" data-tip-sub="<?= (int)$thRow['so_sp'] ?> dòng sản phẩm · Tồn kho: <?= (int)$thRow['tong_ton'] ?> chai">
          <!-- Vùng thân cột có chiều cao cố định 182px, căn đáy đồng nhất -->
          <div style="height:182px;width:100%;display:flex;flex-direction:column;align-items:center;justify-content:flex-end;padding-bottom:8px;border-bottom:2px solid #e2cac2">
            <strong style="font-size:13px;color:#35141b;line-height:1.25;font-weight:700;flex-shrink:0">Bán <?= (int)$thRow['da_ban'] ?></strong>
            <span style="font-size:11.5px;color:#8a5210;font-weight:700;background:#fff4df;border:1px solid #edd2a4;padding:1px 8px;border-radius:99px;margin:3px 0 6px;line-height:1.3;flex-shrink:0"><?= e($rutGon((int)$thRow['doanh_thu_th'])) ?></span>
            <div class="adm-3d-pillar" style="width:76%;max-width:56px;height:<?= $pxCol ?>px;flex-shrink:0;background:linear-gradient(180deg, <?= $cg[0] ?> 0%, <?= $cg[1] ?> 100%);border-radius:12px 12px 5px 5px;position:relative;display:flex;align-items:flex-end;justify-content:center;padding-bottom:7px;box-shadow:0 8px 18px rgba(74,24,32,0.18), inset 0 3px 0 <?= $cg[2] ?>">
              <span style="font-size:11.5px;font-weight:700;color:#fff8ee;background:rgba(0,0,0,0.28);padding:2px 8px;border-radius:99px;line-height:1.2">#<?= $idx + 1 ?></span>
            </div>
          </div>
          <!-- Vùng nhãn tên thương hiệu & số mẫu tồn kho bên dưới không bị cắt chữ -->
          <div style="width:100%;padding-top:9px;flex-shrink:0">
            <strong style="display:block;font-size:13px;font-weight:700;color:#2c1418;line-height:1.35;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;width:100%"><?= e($thRow['thuong_hieu']) ?></strong>
            <small style="display:block;font-size:12px;color:var(--muted);font-weight:500;line-height:1.35;margin-top:2px"><?= (int)$thRow['so_sp'] ?> mẫu · Kho <?= (int)$thRow['tong_ton'] ?></small>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- Bảng Xếp Hạng Hoàng Gia: Top 5 Khách hàng VIP -->
  <div class="admin-panel adm-lux-card">
    <div class="panel-head">
      <div>
        <h2>👑 Bảng Xếp Hạng: Top 5 Khách hàng VIP</h2>
        <small>Thẻ thành viên chi tiêu cao nhất &amp; tỷ trọng đóng góp</small>
      </div>
      <span class="badge">Khách thân thiết</span>
    </div>
    <?php if (!$khachVIP): ?>
      <p>Chưa có dữ liệu khách hàng mua hàng.</p>
    <?php else: ?>
      <?php
        $maxChiVip = max(1, (int)($khachVIP[0]['tong_chi'] ?? 1));
        $vipBadges = [
            ['ico' => '👑', 'bg' => 'linear-gradient(135deg,#f6d365,#d4933b)', 'col' => '#3d2200'],
            ['ico' => '🥈', 'bg' => 'linear-gradient(135deg,#e2e8f0,#94a3b8)', 'col' => '#1e293b'],
            ['ico' => '🥉', 'bg' => 'linear-gradient(135deg,#f3c69f,#b87333)', 'col' => '#3b1d06'],
            ['ico' => '#4', 'bg' => '#f5e8e4', 'col' => '#5c2d35'],
            ['ico' => '#5', 'bg' => '#f5e8e4', 'col' => '#5c2d35'],
        ];
      ?>
      <div style="display:flex;flex-direction:column;gap:10px">
        <?php foreach ($khachVIP as $i => $vip):
          $wVip = max(12, (int)round((int)$vip['tong_chi'] / $maxChiVip * 100));
          $vb = $vipBadges[$i] ?? $vipBadges[4];
          $chVip = mb_strtoupper(mb_substr(trim($vip['ten']), 0, 1, 'UTF-8'), 'UTF-8');
        ?>
          <div style="padding:10px 14px;border-radius:12px;background:<?= $i === 0 ? 'linear-gradient(135deg,#fffaf0,#fdf2df)' : '#fdf9f8' ?>;border:1px solid <?= $i === 0 ? '#e6c587' : '#efe0dc' ?>;display:flex;align-items:center;gap:12px" data-tip-title="VIP #<?= $i + 1 ?>: <?= e($vip['ten']) ?>" data-tip-val="Tổng chi tiêu: <?= e(money($vip['tong_chi'])) ?>" data-tip-sub="Email: <?= e($vip['email']) ?> · <?= (int)$vip['so_don'] ?> đơn thành công">
            <span style="width:34px;height:34px;border-radius:10px;background:<?= $vb['bg'] ?>;color:<?= $vb['col'] ?>;font-weight:800;font-size:14px;display:inline-flex;align-items:center;justify-content:center;flex-shrink:0;box-shadow:0 3px 8px rgba(0,0,0,0.08)">
              <?= $vb['ico'] ?>
            </span>
            <div style="flex:1;min-width:0">
              <div style="display:flex;justify-content:space-between;align-items:baseline;gap:8px;margin-bottom:4px">
                <div style="min-width:0">
                  <strong style="font-size:15px;color:#2c1418;display:inline-block;margin-right:6px"><?= e($vip['ten']) ?></strong>
                  <small style="color:var(--muted);font-size:12.5px"><?= e($vip['email']) ?></small>
                </div>
                <div style="text-align:right;white-space:nowrap">
                  <span class="badge" style="margin:0 6px 0 0;padding:2px 8px;font-size:11.5px"><?= (int)$vip['so_don'] ?> đơn</span>
                  <strong style="font-size:15.5px;color:var(--rose-deep);font-weight:800"><?= money($vip['tong_chi']) ?></strong>
                </div>
              </div>
              <div style="height:6px;background:#efe0dc;border-radius:99px;overflow:hidden">
                <div style="width:<?= $wVip ?>%;height:100%;background:<?= $i === 0 ? 'linear-gradient(90deg,#b97924,#e8b960)' : 'linear-gradient(90deg,#6b2430,#b86b77)' ?>;border-radius:99px"></div>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</div>

<!-- HÀNG 4: BIỂU ĐỒ KẸO MÚT PHA LÊ (LOLLIPOP) TOP 5 BÁN CHẠY + VÒNG CUNG ĐỒNG TÂM (RADIAL RINGS) TOP 5 TỒN KHO -->
<div class="admin-grid-2">
  <!-- Biểu đồ Kẹo mút Pha Lê (Crystal Lollipop Chart) -->
  <div class="admin-panel adm-lux-card">
    <div class="panel-head">
      <div>
        <h2>🍭 Biểu đồ Lollipop: Top 5 Sản phẩm bán chạy</h2>
        <small>Xếp hạng sản lượng chai tiêu thụ cao nhất toàn cửa hàng</small>
      </div>
      <span class="badge">Bán chạy nhất</span>
    </div>
    <?php if (!$banChay): ?>
      <p>Chưa có dữ liệu bán hàng.</p>
    <?php else: ?>
      <?php
        $medals = ['🥇', '🥈', '🥉', '#4', '#5'];
        $lolColors = [
            ['#7a2835', '#b85665'],
            ['#b97924', '#e5b25d'],
            ['#8e4955', '#c77d89'],
            ['#4d7863', '#74a88e'],
            ['#4c6785', '#7696b8'],
        ];
        $tongTop5Ban = max(1, array_sum(array_column($banChay, 'da_ban')));
      ?>
      <div style="display:flex;flex-direction:column;gap:14px;padding-top:4px">
        <?php foreach ($banChay as $idx => $b): ?>
          <?php
            $wLol = max(22, (int)round($b['da_ban'] / $maxBan * 100));
            $pctLol = round($b['da_ban'] / $tongTop5Ban * 100, 1);
            $cPair = $lolColors[$idx % count($lolColors)];
          ?>
          <div style="display:flex;flex-direction:column;gap:6px" data-tip-title="Hạng #<?= $idx + 1 ?>: <?= e($b['ten']) ?>" data-tip-val="Đã bán: <?= (int)$b['da_ban'] ?> chai" data-tip-sub="Chiếm <?= $pctLol ?>% trong nhóm Top 5 bán chạy">
            <div style="display:flex;justify-content:space-between;align-items:center;font-size:14.5px">
              <strong style="color:#2c1418;display:flex;align-items:center;gap:8px">
                <span style="font-size:16px"><?= $medals[$idx] ?? ('#' . ($idx + 1)) ?></span>
                <span><?= e($b['ten']) ?></span>
              </strong>
              <span style="font-size:13.5px;color:var(--muted);font-weight:600">
                Đã bán <b style="color:<?= $cPair[0] ?>;font-size:15px"><?= (int)$b['da_ban'] ?> chai</b>
                <em style="font-style:normal;font-size:11.5px;background:#f6e7e2;color:#6b2832;padding:2px 7px;border-radius:99px;margin-left:4px;font-weight:700"><?= $pctLol ?>%</em>
              </span>
            </div>
            <div style="display:flex;align-items:center;background:linear-gradient(90deg,#faf2ef,#fdf9f7);border:1px solid #efe0dc;border-radius:999px;padding:3px 7px;height:38px">
              <div style="width:calc(<?= $wLol ?>% - 34px);min-width:18px;height:7px;background:linear-gradient(90deg, rgba(107,36,48,0.15), <?= $cPair[1] ?>, <?= $cPair[0] ?>);border-radius:99px;box-shadow:0 2px 6px rgba(107,36,48,0.18)"></div>
              <div style="width:32px;height:32px;border-radius:50%;background:radial-gradient(circle at 32% 30%, <?= $cPair[1] ?>, <?= $cPair[0] ?>);color:#fff8ee;font-size:13px;font-weight:800;display:flex;align-items:center;justify-content:center;box-shadow:0 0 0 3px #fff, 0 4px 10px rgba(0,0,0,0.22);flex-shrink:0">
                <?= (int)$b['da_ban'] ?>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>

  <!-- Biểu đồ Vòng cung đồng tâm (Radial Concentric Rings) -->
  <div class="admin-panel adm-lux-card">
    <div class="panel-head">
      <div>
        <h2>🎯 Vòng cung đồng tâm: Top 5 Tồn kho</h2>
        <small>Tỷ lệ số lượng chai lưu kho &amp; giá trị vốn hàng tồn</small>
      </div>
      <a class="badge" href="san-pham.php" style="text-decoration:none">Xem kho &rarr;</a>
    </div>
    <?php if (!$topTonKho): ?>
      <p>Chưa có dữ liệu tồn kho.</p>
    <?php else: ?>
      <?php
        $ringRadii = [86, 70, 54, 38, 22];
        $ringColors = ['#6b2430', '#c48225', '#a34e5d', '#4f7a65', '#4c6785'];
        $tongTop5Ton = array_sum(array_column($topTonKho, 'ton_kho'));
      ?>
      <div style="display:flex;align-items:center;gap:18px;flex-wrap:wrap;padding-top:4px">
        <div style="width:196px;height:196px;flex-shrink:0;margin:0 auto;position:relative">
          <svg viewBox="0 0 204 204" style="width:100%;height:100%;overflow:visible">
            <defs>
              <filter id="ringGlow" x="-15%" y="-15%" width="130%" height="130%">
                <feDropShadow dx="0" dy="2" stdDeviation="2.5" flood-color="#35141b" flood-opacity="0.2"/>
              </filter>
            </defs>
            <?php foreach ($topTonKho as $idx => $tk):
              $rRing = $ringRadii[$idx] ?? 22;
              $cRing = $ringColors[$idx % count($ringColors)];
              $circ = 2 * M_PI * $rRing;
              $maxArc = $circ * 0.78;
              $ratioTk = $maxTonKho > 0 ? sqrt((int)$tk['ton_kho'] / $maxTonKho) : 0;
              $ratioTk = max(0.24, min(1.0, $ratioTk));
              $dashVal = round($maxArc * $ratioTk, 1);
              $vonTk = (int)$tk['ton_kho'] * (int)$tk['gia'];
            ?>
              <circle cx="102" cy="102" r="<?= $rRing ?>" fill="none" stroke="#f3e6e2" stroke-width="10.5" stroke-dasharray="<?= round($maxArc, 1) ?> <?= round($circ, 1) ?>" stroke-linecap="round" transform="rotate(-130 102 102)"/>
              <circle cx="102" cy="102" r="<?= $rRing ?>" fill="none" stroke="<?= $cRing ?>" stroke-width="10.5" stroke-dasharray="<?= $dashVal ?> <?= round($circ, 1) ?>" stroke-linecap="round" transform="rotate(-130 102 102)" filter="url(#ringGlow)" style="cursor:pointer" data-tip-title="Top #<?= $idx + 1 ?>: <?= e($tk['ten']) ?>" data-tip-val="Tồn kho: <?= number_format((int)$tk['ton_kho'], 0, ',', '.') ?> chai" data-tip-sub="Thương hiệu: <?= e($tk['thuong_hieu']) ?> · Giá trị vốn: <?= e(money($vonTk)) ?>"/>
            <?php endforeach; ?>
          </svg>
        </div>
        <div style="flex:1;min-width:230px;display:flex;flex-direction:column;gap:8px">
          <?php foreach ($topTonKho as $idx => $tk):
            $cRing = $ringColors[$idx % count($ringColors)];
            $vonTk = (int)$tk['ton_kho'] * (int)$tk['gia'];
          ?>
            <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;padding:8px 11px;border-radius:10px;background:#fdf8f6;border:1px solid #f0e1dc;border-left:4px solid <?= $cRing ?>" data-tip-title="<?= e($tk['ten']) ?>" data-tip-val="Tồn kho: <?= number_format((int)$tk['ton_kho'], 0, ',', '.') ?> chai" data-tip-sub="Giá bán: <?= e(money($tk['gia'])) ?> · Tổng vốn: <?= e(money($vonTk)) ?>">
              <div style="min-width:0;flex:1">
                <a href="san-pham.php?sua=<?= (int)$tk['id'] ?>#form" style="font-weight:700;font-size:14px;color:#2c1418;text-decoration:none;display:block;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">
                  #<?= $idx + 1 ?> <?= e($tk['ten']) ?>
                </a>
                <small style="color:var(--muted);font-size:12px;font-weight:600"><?= e($tk['thuong_hieu']) ?> · Vốn: <b style="color:#6e474c"><?= e($rutGon($vonTk)) ?></b></small>
              </div>
              <b style="font-size:14.5px;color:<?= $cRing ?>;white-space:nowrap;background:#fff;padding:3px 9px;border-radius:8px;border:1px solid #eee0dc"><?= number_format((int)$tk['ton_kho'], 0, ',', '.') ?> chai</b>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endif; ?>
  </div>
</div>

<script>
(function() {
  var CHART_DATA = <?= json_encode($chartPayload, JSON_UNESCAPED_UNICODE) ?>;
  var currentMode = <?= json_encode($cheDoMacDinh) ?>;
  var currentType = 'bar';

  var elTitle = document.getElementById('chartTitle');
  var elBars = document.getElementById('chartBars');
  var elBarWrap = document.getElementById('chartBarWrap');
  var elSvgWrap = document.getElementById('chartSvgWrap');
  var elSvg = document.getElementById('chartSvg');
  var elSvgTip = document.getElementById('chartSvgTip');
  var elSvgLegend = document.getElementById('chartSvgLegend');
  var elSumRev = document.getElementById('sumRevenue');
  var elSumQty = document.getElementById('sumQty');
  var elSumOrd = document.getElementById('sumOrders');
  var elSumAvg = document.getElementById('sumAvg');
  // Tooltip nổi cố định theo màn hình (position: fixed) không bao giờ bị cắt mất chữ bởi khung biểu đồ
  var floatTip = document.createElement('div');
  floatTip.className = 'adm-float-tip';
  document.body.appendChild(floatTip);

  function moveFloatTip(ev) {
    var tw = floatTip.offsetWidth || 220;
    var th = floatTip.offsetHeight || 78;
    var x = ev.clientX + 16;
    if (x + tw + 12 > window.innerWidth) {
      x = Math.max(10, ev.clientX - tw - 16);
    }
    var y = ev.clientY - th - 14;
    if (y < 12) {
      y = ev.clientY + 18;
    }
    floatTip.style.left = x + 'px';
    floatTip.style.top = y + 'px';
  }

  function showFloatTip(ev, title, val, sub) {
    floatTip.innerHTML = '<strong>' + title + '</strong>' + (val ? '<b>' + val + '</b>' : '') + (sub ? '<small>' + sub + '</small>' : '');
    floatTip.classList.add('show');
    moveFloatTip(ev);
  }

  function hideFloatTip() {
    floatTip.classList.remove('show');
  }

  function bindHoverTip(el, title, val, sub) {
    el.addEventListener('mouseenter', function(ev) { showFloatTip(ev, title, val, sub); });
    el.addEventListener('mousemove', moveFloatTip);
    el.addEventListener('mouseleave', hideFloatTip);
  }

  function fmtShort(v) {
    if (v >= 1000000000) return (v / 1000000000).toFixed(1).replace(/\.0$/, '') + 'tỷ';
    if (v >= 1000000) return (v / 1000000).toFixed(1).replace(/\.0$/, '') + 'tr';
    if (v >= 1000) return Math.round(v / 1000) + 'k';
    return String(v);
  }

  function buildSmoothPath(points) {
    if (!points.length) return '';
    var d = 'M ' + points[0].x.toFixed(1) + ' ' + points[0].y.toFixed(1);
    for (var i = 1; i < points.length; i++) {
      var prev = points[i - 1];
      var cur = points[i];
      var cx1 = (prev.x + (cur.x - prev.x) * 0.42).toFixed(1);
      var cx2 = (cur.x - (cur.x - prev.x) * 0.42).toFixed(1);
      d += ' C ' + cx1 + ' ' + prev.y.toFixed(1) + ', ' + cx2 + ' ' + cur.y.toFixed(1) + ', ' + cur.x.toFixed(1) + ' ' + cur.y.toFixed(1);
    }
    return d;
  }

  function renderSvgChart(d, type) {
    var bars = d.bars || [];
    var wrapW = elSvgWrap ? elSvgWrap.clientWidth : 0;
    var W = Math.max(920, wrapW > 200 ? wrapW : 1420);
    var isCombo = (type === 'combo');
    var H = 390, padL = 78, padR = isCombo ? 74 : 38, padT = 46, padB = 46;
    elSvg.setAttribute('viewBox', '0 0 ' + W + ' ' + H);
    var plotW = W - padL - padR, plotH = H - padT - padB;
    var baseY = padT + plotH;
    var maxDt = Math.max(1, Math.max.apply(null, bars.map(function(b){ return b.dt; })));
    var maxSp = Math.max(4, Math.max.apply(null, bars.map(function(b){ return b.so_sp || 0; })));
    // Làm tròn maxSp lên bội số của 4 để 5 vạch chia trục phải luôn là số nguyên đẹp
    maxSp = Math.ceil(maxSp / 4) * 4;
    var n = bars.length;
    var slotW = plotW / Math.max(1, n);

    var svgParts = [];
    svgParts.push('<defs>' +
      '<linearGradient id="revAreaGrad" x1="0" y1="0" x2="0" y2="1">' +
      '<stop offset="0%" stop-color="#8b3441" stop-opacity="0.52"/>' +
      '<stop offset="65%" stop-color="#d4a064" stop-opacity="0.20"/>' +
      '<stop offset="100%" stop-color="#d4a064" stop-opacity="0.03"/>' +
      '</linearGradient>' +
      '<linearGradient id="comboColGrad" x1="0" y1="0" x2="0" y2="1">' +
      '<stop offset="0%" stop-color="#a85c65"/>' +
      '<stop offset="100%" stop-color="#5c2830"/>' +
      '</linearGradient>' +
      '<linearGradient id="comboPeakGrad" x1="0" y1="0" x2="0" y2="1">' +
      '<stop offset="0%" stop-color="#dfb065"/>' +
      '<stop offset="100%" stop-color="#965c14"/>' +
      '</linearGradient>' +
      '</defs>');

    // Nhãn đơn vị Trục Tung Trái (Doanh thu VNĐ) đặt gọn bên trái không đè mũi tên ▲
    svgParts.push('<rect x="4" y="2" width="110" height="22" rx="6" fill="#fdf6f2" stroke="#ead4cb"/>');
    svgParts.push('<text x="59" y="16.5" text-anchor="middle" font-size="11.5" font-weight="800" fill="#6b2430">Doanh thu (VNĐ)</text>');

    if (isCombo) {
      svgParts.push('<rect x="' + (W - 106) + '" y="2" width="102" height="22" rx="6" fill="#fff8eb" stroke="#edd2a4"/>');
      svgParts.push('<text x="' + (W - 55) + '" y="16.5" text-anchor="middle" font-size="11.5" font-weight="800" fill="#b45309">Doanh số (SP)</text>');
    }

    // Lưới ngang + vạch chia Trục Tung Trái (OY) và Trục Tung Phải (OY2 cho chế độ Kết hợp)
    for (var g = 0; g <= 4; g++) {
      var gy = padT + (plotH * g / 4);
      var gv = Math.round(maxDt * (4 - g) / 4);
      if (g < 4) {
        svgParts.push('<line x1="' + padL + '" y1="' + gy + '" x2="' + (W - padR) + '" y2="' + gy + '" stroke="#e8d6ce" stroke-dasharray="5,5"/>');
      }
      svgParts.push('<line x1="' + (padL - 6) + '" y1="' + gy + '" x2="' + padL + '" y2="' + gy + '" stroke="#7a4a50" stroke-width="2"/>');
      svgParts.push('<text x="' + (padL - 10) + '" y="' + (gy + 4.5) + '" text-anchor="end" font-size="13" font-weight="700" fill="#4e2e32">' + (gv === 0 ? '0đ' : fmtShort(gv)) + '</text>');

      if (isCombo) {
        var gSp = Math.round(maxSp * (4 - g) / 4);
        svgParts.push('<line x1="' + (W - padR) + '" y1="' + gy + '" x2="' + (W - padR + 6) + '" y2="' + gy + '" stroke="#b45309" stroke-width="2"/>');
        svgParts.push('<text x="' + (W - padR + 10) + '" y="' + (gy + 4.5) + '" text-anchor="start" font-size="12.5" font-weight="700" fill="#b45309">' + gSp + ' SP</text>');
      }
    }

    var pts = [];
    var spPts = [];
    var labelEvery = n > 16 ? Math.ceil(n / 12) : 1;

    bars.forEach(function(item, i) {
      var cx = isCombo ? (padL + slotW * (i + 0.5)) : (n === 1 ? padL + plotW / 2 : padL + (plotW * 0.04) + ((plotW * 0.92) / Math.max(1, n - 1)) * i);
      var cy = padT + plotH - (item.dt / maxDt) * plotH;
      pts.push({x: cx, y: cy, item: item});

      var cySp = padT + plotH - ((item.so_sp || 0) / maxSp) * plotH;
      spPts.push({x: cx, y: cySp, item: item});

      if (isCombo) {
        var bw = Math.max(12, Math.min(48, slotW * 0.50));
        var bh = item.dt > 0 ? Math.max(4, (item.dt / maxDt) * plotH) : 0;
        var isPeakC = (item.dt > 0 && item.dt === maxDt);
        if (bh > 0) {
          svgParts.push('<rect x="' + (cx - bw / 2).toFixed(1) + '" y="' + (baseY - bh).toFixed(1) + '" width="' + bw.toFixed(1) + '" height="' + bh.toFixed(1) + '" rx="6" fill="' + (isPeakC ? 'url(#comboPeakGrad)' : 'url(#comboColGrad)') + '" opacity="0.90"/>');
        }
        if (item.dt > 0 && (n <= 15 || isPeakC)) {
          svgParts.push('<text x="' + cx.toFixed(1) + '" y="' + Math.max(18, baseY - bh - 9).toFixed(1) + '" text-anchor="middle" font-size="12" font-weight="800" fill="' + (isPeakC ? '#8a5210' : '#5c232c') + '">' + item.short + '</text>');
        }
      }

      if (i % labelEvery === 0 || i === n - 1) {
        svgParts.push('<line x1="' + cx.toFixed(1) + '" y1="' + baseY + '" x2="' + cx.toFixed(1) + '" y2="' + (baseY + 6) + '" stroke="#7a4a50" stroke-width="1.8"/>');
        svgParts.push('<text x="' + cx.toFixed(1) + '" y="' + (H - 14) + '" text-anchor="middle" font-size="13" font-weight="700" fill="#4e3438">' + item.label + '</text>');
      }
    });

    // Trục Tung Trái (OY), Trục Tung Phải (OY2 nếu Kết hợp) và Trục Hoành (OX) vẽ rõ nét trên nền
    svgParts.push('<line x1="' + padL + '" y1="' + (padT - 12) + '" x2="' + padL + '" y2="' + baseY + '" stroke="#7a4a50" stroke-width="2.2"/>');
    svgParts.push('<polygon points="' + padL + ',' + (padT - 19) + ' ' + (padL - 5) + ',' + (padT - 9) + ' ' + (padL + 5) + ',' + (padT - 9) + '" fill="#7a4a50"/>');

    if (isCombo) {
      svgParts.push('<line x1="' + (W - padR) + '" y1="' + (padT - 12) + '" x2="' + (W - padR) + '" y2="' + baseY + '" stroke="#b45309" stroke-width="2.2"/>');
      svgParts.push('<polygon points="' + (W - padR) + ',' + (padT - 19) + ' ' + (W - padR - 5) + ',' + (padT - 9) + ' ' + (W - padR + 5) + ',' + (padT - 9) + '" fill="#b45309"/>');
      svgParts.push('<line x1="' + padL + '" y1="' + baseY + '" x2="' + (W - padR) + '" y2="' + baseY + '" stroke="#7a4a50" stroke-width="2.2"/>');
    } else {
      svgParts.push('<line x1="' + padL + '" y1="' + baseY + '" x2="' + (W - padR + 14) + '" y2="' + baseY + '" stroke="#7a4a50" stroke-width="2.2"/>');
      svgParts.push('<polygon points="' + (W - padR + 21) + ',' + baseY + ' ' + (W - padR + 11) + ',' + (baseY - 5) + ' ' + (W - padR + 11) + ',' + (baseY + 5) + '" fill="#7a4a50"/>');
    }

    if (type === 'line' && pts.length > 0) {
      var smoothLineD = buildSmoothPath(pts);
      var baseYStr = baseY.toFixed(1);
      var smoothAreaD = smoothLineD + ' L ' + pts[pts.length - 1].x.toFixed(1) + ' ' + baseYStr + ' L ' + pts[0].x.toFixed(1) + ' ' + baseYStr + ' Z';
      svgParts.push('<path d="' + smoothAreaD + '" fill="url(#revAreaGrad)"/>');
      svgParts.push('<path d="' + smoothLineD + '" fill="none" stroke="#6b2430" stroke-width="3.6" stroke-linecap="round"/>');
      pts.forEach(function(p, i) {
        var isPeak = (p.item.dt > 0 && p.item.dt === maxDt);
        if (p.item.dt > 0) {
          svgParts.push('<line x1="' + p.x.toFixed(1) + '" y1="' + p.y.toFixed(1) + '" x2="' + p.x.toFixed(1) + '" y2="' + baseYStr + '" stroke="' + (isPeak ? '#d4a064' : '#e4cfc6') + '" stroke-width="1.4" stroke-dasharray="3,3"/>');
        }
        if (isPeak) {
          svgParts.push('<circle cx="' + p.x.toFixed(1) + '" cy="' + p.y.toFixed(1) + '" r="12" fill="none" stroke="#d4933b" stroke-width="2.2" class="adm-pulse-ring"/>');
        }
        svgParts.push('<circle cx="' + p.x.toFixed(1) + '" cy="' + p.y.toFixed(1) + '" r="' + (isPeak ? 7.5 : (n > 20 ? 4.5 : 6)) + '" fill="' + (isPeak ? '#d4933b' : '#fff') + '" stroke="#6b2430" stroke-width="2.8"/>');
        if (p.item.dt > 0 && (n <= 15 || isPeak)) {
          svgParts.push('<rect x="' + (p.x - 28).toFixed(1) + '" y="' + Math.max(4, p.y - 31).toFixed(1) + '" width="56" height="20" rx="6" fill="' + (isPeak ? '#8a5210' : '#fff8f5') + '" stroke="' + (isPeak ? '#8a5210' : '#dec4bc') + '"/>');
          svgParts.push('<text x="' + p.x.toFixed(1) + '" y="' + Math.max(18, p.y - 17).toFixed(1) + '" text-anchor="middle" font-size="12.5" font-weight="800" fill="' + (isPeak ? '#fff8ee' : '#5c232c') + '">' + p.item.short + '</text>');
        }
      });
      elSvgLegend.innerHTML = '<span><b style="color:#6b2430">●</b> Biểu đồ Miền Sóng Doanh thu (VNĐ)</span><span><b style="color:#d4933b">◉</b> Đỉnh doanh thu cao nhất kỳ</span>';
    } else if (isCombo && spPts.length > 0) {
      var spSmoothD = buildSmoothPath(spPts);
      // Viền trắng mảnh bên dưới dây vàng giúp đường cong nổi bật rõ nét khi đi qua cột đỏ sẫm
      svgParts.push('<path d="' + spSmoothD + '" fill="none" stroke="rgba(255,255,255,0.88)" stroke-width="6" stroke-linecap="round"/>');
      svgParts.push('<path d="' + spSmoothD + '" fill="none" stroke="#d97706" stroke-width="3.2" stroke-linecap="round"/>');
      var maxSpActual = Math.max.apply(null, bars.map(function(b){ return b.so_sp || 0; }));
      spPts.forEach(function(p, i) {
        var isSpPeak = ((p.item.so_sp || 0) > 0 && p.item.so_sp === maxSpActual);
        svgParts.push('<circle cx="' + p.x.toFixed(1) + '" cy="' + p.y.toFixed(1) + '" r="' + (isSpPeak ? 6.5 : (n > 20 ? 4.5 : 5.5)) + '" fill="' + (isSpPeak ? '#f59e0b' : '#ffffff') + '" stroke="#b45309" stroke-width="2.6"/>');
        if ((p.item.so_sp || 0) > 0 && (n <= 15 || isSpPeak)) {
          svgParts.push('<rect x="' + (p.x - 22).toFixed(1) + '" y="' + Math.max(2, p.y - 27).toFixed(1) + '" width="44" height="18" rx="5" fill="#fffbeb" stroke="#fcd34d"/>');
          svgParts.push('<text x="' + p.x.toFixed(1) + '" y="' + Math.max(14, p.y - 14).toFixed(1) + '" text-anchor="middle" font-size="11.5" font-weight="800" fill="#b45309">' + p.item.so_sp + ' SP</text>');
        }
      });
      elSvgLegend.innerHTML = '<span><b style="color:#6b2430">■</b> Cột Doanh thu (Trục trái · VNĐ)</span><span><b style="color:#d97706">●</b> Đường Doanh số (Trục phải · Số SP bán ra)</span>';
    }

    // Vùng bắt chuột toàn chiều cao từng ngày/cột giúp lia chuột tới đâu cũng hiện hộp số liệu chi tiết
    bars.forEach(function(item, i) {
      var hitX = isCombo ? (padL + slotW * i) : (pts[i].x - Math.max(12, slotW * 0.45));
      var hitW = isCombo ? slotW : Math.max(24, slotW * 0.9);
      svgParts.push('<rect class="svg-hover-pt" data-idx="' + i + '" x="' + hitX.toFixed(1) + '" y="' + padT + '" width="' + hitW.toFixed(1) + '" height="' + plotH + '" fill="transparent" style="cursor:pointer"/>');
    });

    elSvg.innerHTML = svgParts.join('');
    if (elSvgTip) elSvgTip.style.display = 'none';
    elSvg.querySelectorAll('.svg-hover-pt').forEach(function(node) {
      var idx = parseInt(node.getAttribute('data-idx'), 10);
      var it = bars[idx];
      if (!it) return;
      bindHoverTip(
        node,
        '📅 ' + it.full_label,
        'Doanh thu: ' + it.dt_fmt,
        it.so_don + ' đơn hợp lệ · ' + (it.so_sp || 0) + ' SP bán ra'
      );
    });
  }

  function renderChart(mode) {
    var d = CHART_DATA[mode];
    if (!d) return;
    currentMode = mode;

    elTitle.textContent = d.tieu_de;
    elSumRev.textContent = d.tong_fmt;
    if (elSumQty) elSumQty.textContent = (d.so_sp || 0) + ' SP';
    elSumOrd.textContent = d.so_don + ' đơn';
    elSumAvg.textContent = d.tb_don_fmt;
    if (document.getElementById('sumMax')) document.getElementById('sumMax').textContent = d.max_fmt;

    if (currentType === 'bar') {
      elBarWrap.style.display = '';
      elSvgWrap.style.display = 'none';
      elBars.innerHTML = '';
      elBars.className = 'chart-bars' + (d.bars.length > 15 ? ' dense' : '');

      var maxDtBar = Math.max(1, Math.max.apply(null, (d.bars || []).map(function(b){ return b.dt || 0; })));
      var elYAxis = document.getElementById('chartYAxis');
      if (elYAxis) {
        var yTicks = [1, 0.75, 0.5, 0.25, 0];
        elYAxis.innerHTML = yTicks.map(function(r) {
          var v = Math.round(maxDtBar * r);
          return '<div class="cya-tick" style="bottom:' + (r * 100) + '%"><span>' + (v === 0 ? '0đ' : fmtShort(v)) + '</span><i></i></div>';
        }).join('');
      }

      d.bars.forEach(function(item) {
        var col = document.createElement('div');
        col.className = 'chart-col';
        col.style.cursor = 'pointer';

        var track = document.createElement('div');
        track.className = 'chart-bar-track';

        var fill = document.createElement('div');
        var isPeakBar = (item.dt > 0 && item.dt === maxDtBar);
        fill.className = 'chart-bar-fill' + (item.dt > 0 ? ' has-val' : '') + (isPeakBar ? ' is-peak-bar' : '');
        fill.style.height = (item.dt > 0 ? Math.max(4, Math.round((item.dt / maxDtBar) * 100)) : 2) + '%';

        if (item.short) {
          var valTop = document.createElement('span');
          valTop.className = 'chart-val';
          valTop.textContent = item.short;
          fill.appendChild(valTop);
        }

        track.appendChild(fill);

        var lbl = document.createElement('span');
        lbl.className = 'chart-lbl';
        lbl.textContent = item.label;

        col.appendChild(track);
        col.appendChild(lbl);

        bindHoverTip(
          col,
          '📅 ' + item.full_label,
          'Doanh thu: ' + item.dt_fmt,
          item.so_don + ' đơn hợp lệ · ' + (item.so_sp || 0) + ' SP bán ra'
        );

        elBars.appendChild(col);
      });
    } else {
      elBarWrap.style.display = 'none';
      elSvgWrap.style.display = '';
      renderSvgChart(d, currentType);
    }
  }

  document.querySelectorAll('#chartTabs .chart-tab-btn').forEach(function(btn) {
    btn.addEventListener('click', function() {
      document.querySelectorAll('#chartTabs .chart-tab-btn').forEach(function(b) { b.classList.remove('active'); });
      btn.classList.add('active');
      renderChart(btn.getAttribute('data-mode'));
    });
  });

  document.querySelectorAll('#chartTypeTabs .chart-tab-btn').forEach(function(btn) {
    btn.addEventListener('click', function() {
      document.querySelectorAll('#chartTypeTabs .chart-tab-btn').forEach(function(b) { b.classList.remove('active'); });
      btn.classList.add('active');
      currentType = btn.getAttribute('data-type');
      renderChart(currentMode);
    });
  });

  renderChart(currentMode);

  var resizeTimer = null;
  window.addEventListener('resize', function() {
    if (currentType === 'bar') return;
    clearTimeout(resizeTimer);
    resizeTimer = setTimeout(function() { renderChart(currentMode); }, 120);
  });

  // Gắn tooltip nổi cho toàn bộ các biểu đồ phụ trên trang
  document.querySelectorAll('[data-tip-title]').forEach(function(el) {
    bindHoverTip(
      el,
      el.getAttribute('data-tip-title') || '',
      el.getAttribute('data-tip-val') || '',
      el.getAttribute('data-tip-sub') || ''
    );
  });
})();
</script>

<?php include '../includes/admin-footer.php'; ?>
