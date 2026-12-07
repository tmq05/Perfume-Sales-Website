<?php
require '../config/db.php';
$base = '../';
$title = 'Quản trị - Người dùng';
yeuCauAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'vai_tro';
    $id = (int)($_POST['id'] ?? 0);

    if ($id !== (int)$_SESSION['admin']['id']) {
        if ($action === 'vai_tro') {
            $vaiTro = $_POST['vai_tro'] ?? '';
            if (in_array($vaiTro, ['khach', 'admin'], true)) {
                $pdo->prepare("UPDATE users SET vai_tro = ? WHERE id = ?")->execute([$vaiTro, $id]);
            }
        } elseif ($action === 'khoa') {
            $pdo->prepare("UPDATE users SET bi_khoa = 1 - COALESCE(bi_khoa, 0) WHERE id = ?")->execute([$id]);
        } elseif ($action === 'reset') {
            $st = $pdo->prepare("SELECT email FROM users WHERE id = ?");
            $st->execute([$id]);
            $email = $st->fetchColumn();
            if ($email !== false) {
                $kyTu = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';
                $mk = '';
                for ($i = 0; $i < 8; $i++) $mk .= $kyTu[random_int(0, strlen($kyTu) - 1)];
                $pdo->prepare("UPDATE users SET mat_khau = ? WHERE id = ?")->execute([password_hash($mk, PASSWORD_DEFAULT), $id]);
                $_SESSION['flash_reset'] = ['email' => $email, 'mk' => $mk];
            }
        }
    }
    header('Location: nguoi-dung.php');
    exit;
}

$flash = $_SESSION['flash_reset'] ?? null;
unset($_SESSION['flash_reset']);

// ===== DỮ LIỆU BIỂU ĐỒ & BẢNG TĂNG TRƯỞNG NGƯỜI DÙNG =====
$homNay = $pdo->query("SELECT CURDATE()")->fetchColumn();
$namHienTai = (int)date('Y', strtotime($homNay));
$namChon = (int)(getStr('nam_user') ?: $namHienTai);
if ($namChon < 2020 || $namChon > $namHienTai + 1) $namChon = $namHienTai;

$dsNamUser = $pdo->query("SELECT DISTINCT YEAR(ngay_tao) FROM users WHERE ngay_tao IS NOT NULL ORDER BY 1 DESC")->fetchAll(PDO::FETCH_COLUMN);
for ($y = $namHienTai - 3; $y <= $namHienTai; $y++) {
    if (!in_array($y, $dsNamUser)) $dsNamUser[] = $y;
}
rsort($dsNamUser);

$buildUserChart = function ($items, $tieuDe, $tongTruocKy) {
    $tongMoi = 0;
    $maxVal = 0;
    $tichLuy = (int)$tongTruocKy;
    foreach ($items as &$it) {
        $tongMoi += $it['moi'];
        if ($it['moi'] > $maxVal) $maxVal = $it['moi'];
        $tichLuy += $it['moi'];
        $it['tich_luy'] = $tichLuy;
    }
    unset($it);
    $maxScale = max(1, $maxVal);
    foreach ($items as &$it) {
        $it['pct'] = $it['moi'] > 0 ? max(6, (int)round($it['moi'] / $maxScale * 100)) : 0;
    }
    unset($it);
    return [
        'tieu_de' => $tieuDe,
        'tong_moi' => $tongMoi,
        'max_val' => $maxVal,
        'cuoi_ky' => $tichLuy,
        'bars' => $items,
    ];
};

// 1. 7 ngày gần nhất
$ngay7BD = date('Y-m-d', strtotime($homNay . ' -6 day'));
$stTruoc7 = $pdo->prepare("SELECT COUNT(*) FROM users WHERE DATE(ngay_tao) < ?");
$stTruoc7->execute([$ngay7BD]);
$truoc7 = (int)$stTruoc7->fetchColumn();

$rowsU7 = $pdo->query("SELECT DATE(ngay_tao) AS k, COUNT(*) AS moi
    FROM users WHERE DATE(ngay_tao) >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
    GROUP BY DATE(ngay_tao)")->fetchAll(PDO::FETCH_KEY_PAIR);
$itemsU7 = [];
for ($i = 6; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime($homNay . " -$i day"));
    $itemsU7[] = [
        'label' => date('d/m', strtotime($d)),
        'full_label' => date('d/m/Y', strtotime($d)),
        'moi' => (int)($rowsU7[$d] ?? 0),
    ];
}

// 2. 30 ngày gần nhất
$ngay30BD = date('Y-m-d', strtotime($homNay . ' -29 day'));
$stTruoc30 = $pdo->prepare("SELECT COUNT(*) FROM users WHERE DATE(ngay_tao) < ?");
$stTruoc30->execute([$ngay30BD]);
$truoc30 = (int)$stTruoc30->fetchColumn();

$rowsU30 = $pdo->query("SELECT DATE(ngay_tao) AS k, COUNT(*) AS moi
    FROM users WHERE DATE(ngay_tao) >= DATE_SUB(CURDATE(), INTERVAL 29 DAY)
    GROUP BY DATE(ngay_tao)")->fetchAll(PDO::FETCH_KEY_PAIR);
$itemsU30 = [];
for ($i = 29; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime($homNay . " -$i day"));
    $itemsU30[] = [
        'label' => date('d/m', strtotime($d)),
        'full_label' => date('d/m/Y', strtotime($d)),
        'moi' => (int)($rowsU30[$d] ?? 0),
    ];
}

// 3. 12 tháng của năm được chọn
$stTruocNam = $pdo->prepare("SELECT COUNT(*) FROM users WHERE YEAR(ngay_tao) < ?");
$stTruocNam->execute([$namChon]);
$truocNam = (int)$stTruocNam->fetchColumn();

$stUThang = $pdo->prepare("SELECT MONTH(ngay_tao) AS k, COUNT(*) AS moi
    FROM users WHERE YEAR(ngay_tao) = ?
    GROUP BY MONTH(ngay_tao)");
$stUThang->execute([$namChon]);
$rowsUThang = $stUThang->fetchAll(PDO::FETCH_KEY_PAIR);
$itemsUThang = [];
for ($m = 1; $m <= 12; $m++) {
    $itemsUThang[] = [
        'label' => 'T' . $m,
        'full_label' => "Tháng {$m}/{$namChon}",
        'moi' => (int)($rowsUThang[$m] ?? 0),
    ];
}

$cheDoUser = getStr('nam_user') !== '' ? 'thang' : 'ngay_7';
$userChartPayload = [
    'ngay_7' => $buildUserChart($itemsU7, 'Tăng trưởng người dùng 7 ngày gần nhất', $truoc7),
    'ngay_30' => $buildUserChart($itemsU30, 'Tăng trưởng người dùng 30 ngày gần nhất', $truoc30),
    'thang' => $buildUserChart($itemsUThang, "Tăng trưởng người dùng 12 tháng năm {$namChon}", $truocNam),
];

$userMoiHomNay = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE DATE(ngay_tao) = CURDATE()")->fetchColumn();
$userMoiThangNay = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE YEAR(ngay_tao) = YEAR(CURDATE()) AND MONTH(ngay_tao) = MONTH(CURDATE())")->fetchColumn();

// Danh sách người dùng
$q = getStr('q');
$where = '1=1';
$params = [];
if ($q !== '') {
    $where = "(u.ten LIKE ? OR u.email LIKE ? OR COALESCE(u.sdt, '') LIKE ?)";
    $params = ["%$q%", "%$q%", "%$q%"];
}

$sql = "SELECT u.*,
        (SELECT COUNT(*) FROM orders o WHERE o.user_id = u.id AND o.trang_thai <> 'Đã hủy') AS so_don,
        (SELECT COALESCE(SUM(tong_tien), 0) FROM orders o WHERE o.user_id = u.id AND o.trang_thai <> 'Đã hủy') AS tong_chi
        FROM users u
        WHERE $where
        ORDER BY tong_chi DESC, u.id ASC";
$st = $pdo->prepare($sql);
$st->execute($params);
$users = $st->fetchAll(PDO::FETCH_ASSOC);

function hangThanhVien($chi) {
    if ($chi >= 20000000) return ['💎 VIP Kim Cương', '#f3e8ff', '#6b21a8'];
    if ($chi >= 8000000) return ['🥇 Hạng Vàng', '#fef3c7', '#92400e'];
    if ($chi >= 2000000) return ['🥈 Hạng Bạc', '#f1f5f9', '#334155'];
    return ['🌱 Thành viên mới', '#f8fafc', '#64748b'];
}

$tongKhach = count($users);
$soVip = count(array_filter($users, fn($x) => (int)$x['tong_chi'] >= 2000000));
$soKhoa = count(array_filter($users, fn($x) => !empty($x['bi_khoa'])));
$soAdmin = count(array_filter($users, fn($x) => ($x['vai_tro'] ?? '') === 'admin'));

// Phân bổ hạng thành viên & tỷ lệ đã mua hàng (tính trên toàn bộ users)
$hangCounts = ['kc' => 0, 'vang' => 0, 'bac' => 0, 'moi' => 0];
$soDaMua = 0;
foreach ($users as $uRow) {
    $chi = (int)$uRow['tong_chi'];
    if ($chi >= 20000000) $hangCounts['kc']++;
    elseif ($chi >= 8000000) $hangCounts['vang']++;
    elseif ($chi >= 2000000) $hangCounts['bac']++;
    else $hangCounts['moi']++;
    if ((int)$uRow['so_don'] > 0) $soDaMua++;
}
$tongUSafe = max(1, $tongKhach);
$pKc = round($hangCounts['kc'] / $tongUSafe * 100, 1);
$pVang = round($hangCounts['vang'] / $tongUSafe * 100, 1);
$pBac = round($hangCounts['bac'] / $tongUSafe * 100, 1);
$pMoi = max(0, round(100 - $pKc - $pVang - $pBac, 1));
$uDeg1 = $pKc * 3.6;
$uDeg2 = ($pKc + $pVang) * 3.6;
$uDeg3 = ($pKc + $pVang + $pBac) * 3.6;
$pDaMua = round($soDaMua / $tongUSafe * 100, 1);
$pChuaMua = max(0, round(100 - $pDaMua, 1));

include '../includes/admin-header.php';
?>
<div class="panel-head" style="margin-bottom:16px">
  <h1 style="margin:0">👥 Quản lý Người dùng &amp; Hạng thành viên (<?= $tongKhach ?>)</h1>
</div>

<?php if ($flash): ?>
  <div class="alert alert-ok">
    Mật khẩu mới của <b><?= e($flash['email']) ?></b> là: <code style="font-size:18px"><?= e($flash['mk']) ?></code><br>
    <small>Chỉ hiển thị một lần. Hãy gửi cho người dùng và nhắc họ đổi lại trong mục Tài khoản.</small>
  </div>
<?php endif; ?>

<div class="adm-mini-stats" style="grid-template-columns:repeat(4,1fr)">
  <div class="ams-card active"><span>👥 Tổng tài khoản</span><b><?= $tongKhach ?></b></div>
  <div class="ams-card ok"><span>🏅 Hạng Bạc trở lên</span><b><?= $soVip ?></b></div>
  <div class="ams-card warn"><span>🛡️ Quản trị viên</span><b><?= $soAdmin ?></b></div>
  <div class="ams-card err"><span>🔒 Đang bị khóa</span><b><?= $soKhoa ?></b></div>
</div>

<!-- BIỂU ĐỒ & BẢNG TĂNG TRƯỞNG NGƯỜI DÙNG -->
<div class="admin-panel admin-chart-box" style="margin-bottom:18px">
  <div class="chart-header">
    <div>
      <h2 id="uChartTitle" style="margin:0"><?= e($userChartPayload[$cheDoUser]['tieu_de']) ?></h2>
      <small class="chart-sub">Theo dõi số lượng tài khoản đăng ký mới và tổng tích lũy theo thời gian</small>
    </div>
    <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap">
      <form method="get" style="margin:0;display:flex;gap:6px;align-items:center">
        <?php if ($q !== ''): ?><input type="hidden" name="q" value="<?= e($q) ?>"><?php endif; ?>
        <select name="nam_user" onchange="this.form.submit()" style="width:auto;padding:6px 10px;font-size:13px">
          <?php foreach ($dsNamUser as $y): ?>
            <option value="<?= (int)$y ?>" <?= (int)$y === $namChon ? 'selected' : '' ?>>Năm <?= (int)$y ?></option>
          <?php endforeach; ?>
        </select>
      </form>
      <div class="chart-tabs" id="uChartTypeTabs" style="background:#fff6eb;border:1px solid #ebd7be">
        <button type="button" class="chart-tab-btn active" data-type="bar">📊 Cột mới</button>
        <button type="button" class="chart-tab-btn" data-type="line">📈 Đường tích lũy</button>
      </div>
      <div class="chart-tabs" id="uChartTabs">
        <button type="button" class="chart-tab-btn <?= $cheDoUser === 'ngay_7' ? 'active' : '' ?>" data-mode="ngay_7">7 ngày</button>
        <button type="button" class="chart-tab-btn <?= $cheDoUser === 'ngay_30' ? 'active' : '' ?>" data-mode="ngay_30">30 ngày</button>
        <button type="button" class="chart-tab-btn <?= $cheDoUser === 'thang' ? 'active' : '' ?>" data-mode="thang">12 tháng</button>
      </div>
    </div>
  </div>

  <div class="chart-summary">
    <div><small>Đăng ký hôm nay</small><strong>+<?= $userMoiHomNay ?></strong></div>
    <div><small>Đăng ký tháng này</small><strong>+<?= $userMoiThangNay ?></strong></div>
    <div><small>Tài khoản mới kỳ xem</small><strong id="uSumNew">-</strong></div>
    <div><small>Tổng tích lũy cuối kỳ</small><strong id="uSumTotal">-</strong></div>
  </div>

  <div class="chart-bars-wrap" id="uBarWrap">
    <div class="chart-bars" id="uChartBars"></div>
  </div>
  <div id="uSvgWrap" style="display:none;position:relative;padding:8px 0 4px">
    <svg id="uChartSvg" viewBox="0 0 820 240" style="width:100%;height:240px;display:block;overflow:visible"></svg>
    <div id="uSvgTip" style="display:none;position:absolute;pointer-events:none;background:#2b1519;color:#fff;padding:7px 11px;border-radius:8px;font-size:12.5px;line-height:1.45;box-shadow:0 6px 18px rgba(0,0,0,0.22);z-index:20;white-space:nowrap"></div>
  </div>

  <div style="margin-top:16px">
    <h3 style="margin:0 0 8px;font-size:14.5px;color:var(--rose-deep)">📋 Bảng số liệu tăng trưởng chi tiết</h3>
    <div class="table-wrap" style="max-height:240px;overflow-y:auto;margin:0">
      <table style="font-size:13.5px">
        <thead>
          <tr>
            <th>Thời gian</th>
            <th>Người dùng mới</th>
            <th>Tổng tích lũy</th>
            <th>Tỷ trọng mới trong kỳ</th>
          </tr>
        </thead>
        <tbody id="uGrowthTableBody"></tbody>
      </table>
    </div>
  </div>
</div>

<!-- BIỂU ĐỒ DONUT HẠNG THÀNH VIÊN & CHUYỂN ĐỔI KHÁCH MUA HÀNG -->
<div class="admin-grid-2" style="margin-bottom:18px">
  <div class="admin-panel">
    <div class="panel-head">
      <h2>🏅 Cơ cấu Hạng thành viên</h2>
      <span class="badge"><?= $tongKhach ?> tài khoản</span>
    </div>
    <div class="adm-donut-layout">
      <div class="adm-donut-ring" style="background:conic-gradient(#7c3aed 0deg <?= round($uDeg1, 1) ?>deg, #d97706 <?= round($uDeg1, 1) ?>deg <?= round($uDeg2, 1) ?>deg, #64748b <?= round($uDeg2, 1) ?>deg <?= round($uDeg3, 1) ?>deg, #cbd5e1 <?= round($uDeg3, 1) ?>deg 360deg)">
        <div class="adm-donut-hole">
          <strong><?= $tongKhach ?></strong>
          <small>Thành viên</small>
        </div>
      </div>
      <div class="adm-donut-legend">
        <div class="adl-row">
          <span class="adl-dot" style="background:#7c3aed"></span>
          <span class="adl-lbl">💎 VIP Kim Cương (&ge;20tr)</span>
          <b><?= $hangCounts['kc'] ?> (<?= $pKc ?>%)</b>
        </div>
        <div class="adl-row">
          <span class="adl-dot" style="background:#d97706"></span>
          <span class="adl-lbl">🥇 Hạng Vàng (8tr – 20tr)</span>
          <b><?= $hangCounts['vang'] ?> (<?= $pVang ?>%)</b>
        </div>
        <div class="adl-row">
          <span class="adl-dot" style="background:#64748b"></span>
          <span class="adl-lbl">🥈 Hạng Bạc (2tr – 8tr)</span>
          <b><?= $hangCounts['bac'] ?> (<?= $pBac ?>%)</b>
        </div>
        <div class="adl-row">
          <span class="adl-dot" style="background:#cbd5e1"></span>
          <span class="adl-lbl">🌱 Thành viên mới (&lt;2tr)</span>
          <b><?= $hangCounts['moi'] ?> (<?= $pMoi ?>%)</b>
        </div>
      </div>
    </div>
  </div>

  <div class="admin-panel">
    <div class="panel-head">
      <h2>🛒 Tỷ lệ chuyển đổi Khách mua hàng</h2>
      <span class="badge" style="background:#e8f6ec;color:#1e7e34"><?= $pDaMua ?>% đã mua</span>
    </div>
    <div class="adm-brand-bars" style="margin-top:8px">
      <div class="abb-row">
        <div class="abb-top">
          <strong>🛍️ Đã phát sinh đơn hàng</strong>
          <small><b><?= $soDaMua ?> tài khoản</b> (<?= $pDaMua ?>%)</small>
        </div>
        <div class="abb-track"><div class="abb-fill" style="width:<?= max(4, round($pDaMua)) ?>%;background:linear-gradient(90deg,#1e7e34,#48bb78)"></div></div>
      </div>
      <div class="abb-row">
        <div class="abb-top">
          <strong>👀 Chưa phát sinh đơn hàng</strong>
          <small><b><?= $tongKhach - $soDaMua ?> tài khoản</b> (<?= $pChuaMua ?>%)</small>
        </div>
        <div class="abb-track"><div class="abb-fill" style="width:<?= max(4, round($pChuaMua)) ?>%;background:linear-gradient(90deg,#8b7375,#cbb8b9)"></div></div>
      </div>
      <div class="abb-row">
        <div class="abb-top">
          <strong>✅ Tài khoản đang hoạt động</strong>
          <small><b><?= $tongKhach - $soKhoa ?> tài khoản</b> (<?= round(($tongKhach - $soKhoa) / $tongUSafe * 100, 1) ?>%)</small>
        </div>
        <div class="abb-track"><div class="abb-fill" style="width:<?= max(4, round(($tongKhach - $soKhoa) / $tongUSafe * 100)) ?>%;background:linear-gradient(90deg,#5c2d35,#b86b77)"></div></div>
      </div>
    </div>
  </div>
</div>

<form method="get" class="admin-panel order-filter-bar" style="margin-bottom:16px;padding:14px 18px">
  <input type="text" name="q" placeholder="🔍 Tìm khách hàng theo tên, email hoặc số điện thoại..." value="<?= e($q) ?>">
  <button type="submit" class="btn">Tìm kiếm</button>
  <?php if ($q !== ''): ?><a href="nguoi-dung.php" class="btn btn-outline">Bỏ lọc</a><?php endif; ?>
</form>

<div class="table-wrap">
<table>
  <tr><th>ID</th><th>Khách hàng</th><th>Liên hệ</th><th>Ngày tham gia</th><th>Đơn hợp lệ</th><th>Tổng chi tiêu &amp; Hạng</th><th>Quyền</th><th>Trạng thái</th><th>Thao tác</th></tr>
  <?php foreach ($users as $u): ?>
    <?php
      [$tenHang, $bgHang, $clHang] = hangThanhVien((int)$u['tong_chi']);
      $biKhoa = !empty($u['bi_khoa']);
      $chuCai = mb_strtoupper(mb_substr(trim((string)($u['ten'] ?? 'K')), 0, 1));
    ?>
    <tr style="<?= $biKhoa ? 'opacity:0.65;background:#fff5f5' : '' ?>">
      <td><span class="adm-oid">#<?= $u['id'] ?></span></td>
      <td>
        <div class="adm-user-cell">
          <span class="adm-avatar"><?= e($chuCai) ?></span>
          <div>
            <b><?= e($u['ten']) ?></b>
            <?php if (!empty($u['dia_chi'])): ?><br><small style="color:var(--muted)">📍 <?= e(mb_strimwidth($u['dia_chi'], 0, 38, '...')) ?></small><?php endif; ?>
          </div>
        </div>
      </td>
      <td>
        <?= e($u['email']) ?>
        <?php if (!empty($u['sdt'])): ?><br><small>📞 <?= e($u['sdt']) ?></small><?php endif; ?>
      </td>
      <td style="white-space:nowrap">
        <small style="color:var(--muted)"><?= !empty($u['ngay_tao']) ? date('d/m/Y', strtotime($u['ngay_tao'])) : '—' ?></small>
      </td>
      <td>
        <b><?= (int)$u['so_don'] ?> đơn</b>
        <?php if ((int)$u['so_don'] > 0): ?>
          <br><a href="don-hang.php?q_don=<?= urlencode($u['email']) ?>" style="font-size:12.5px">Xem đơn &rarr;</a>
        <?php endif; ?>
      </td>
      <td>
        <b style="color:var(--rose-deep)"><?= money($u['tong_chi']) ?></b><br>
        <span class="badge" style="background:<?= $bgHang ?>;color:<?= $clHang ?>;margin:3px 0 0;display:inline-block"><?= $tenHang ?></span>
      </td>
      <?php if ((int)$u['id'] === (int)$_SESSION['admin']['id']): ?>
        <td><b>admin</b> <small>(bạn)</small></td>
        <td><span class="badge" style="background:#e8f6ec;color:#1e7e34;margin:0">Hoạt động</span></td>
        <td>-</td>
      <?php else: ?>
        <td>
          <form method="post">
            <input type="hidden" name="action" value="vai_tro">
            <input type="hidden" name="id" value="<?= $u['id'] ?>">
            <select name="vai_tro" onchange="this.form.submit()">
              <option value="khach" <?= $u['vai_tro'] === 'khach' ? 'selected' : '' ?>>khach</option>
              <option value="admin" <?= $u['vai_tro'] === 'admin' ? 'selected' : '' ?>>admin</option>
            </select>
          </form>
        </td>
        <td>
          <?php if ($biKhoa): ?>
            <span class="badge" style="background:#fdecea;color:#b24f4e;margin:0">🔒 Đã khóa</span>
          <?php else: ?>
            <span class="badge" style="background:#e8f6ec;color:#1e7e34;margin:0">Hoạt động</span>
          <?php endif; ?>
        </td>
        <td style="white-space:nowrap">
          <form method="post" onsubmit="return confirm('<?= $biKhoa ? 'Mở khóa tài khoản này?' : 'Khóa tài khoản này? Người dùng sẽ không thể đăng nhập.' ?>')">
            <input type="hidden" name="action" value="khoa">
            <input type="hidden" name="id" value="<?= $u['id'] ?>">
            <button class="btn <?= $biKhoa ? '' : 'btn-red' ?>" style="padding:5px 10px;font-size:12.5px" type="submit"><?= $biKhoa ? '🔓 Mở khóa' : '🔒 Khóa' ?></button>
          </form>
          <form method="post" onsubmit="return confirm('Cấp lại mật khẩu mới cho tài khoản này?')">
            <input type="hidden" name="action" value="reset">
            <input type="hidden" name="id" value="<?= $u['id'] ?>">
            <button class="btn btn-outline" style="padding:5px 10px;font-size:12.5px" type="submit">🔑 Cấp lại MK</button>
          </form>
        </td>
      <?php endif; ?>
    </tr>
  <?php endforeach; ?>
  <?php if (!$users): ?><tr><td colspan="9">Không tìm thấy người dùng nào.</td></tr><?php endif; ?>
</table>
</div>

<script>
(function() {
  var DATA = <?= json_encode($userChartPayload, JSON_UNESCAPED_UNICODE) ?>;
  var mode = <?= json_encode($cheDoUser) ?>;
  var chartType = 'bar';
  var elTitle = document.getElementById('uChartTitle');
  var elBars = document.getElementById('uChartBars');
  var elBarWrap = document.getElementById('uBarWrap');
  var elSvgWrap = document.getElementById('uSvgWrap');
  var elSvg = document.getElementById('uChartSvg');
  var elSvgTip = document.getElementById('uSvgTip');
  var elSumNew = document.getElementById('uSumNew');
  var elSumTotal = document.getElementById('uSumTotal');
  var elTbody = document.getElementById('uGrowthTableBody');

  function renderLine(d) {
    var bars = d.bars || [];
    var W = 820, H = 240, padL = 44, padR = 22, padT = 20, padB = 32;
    var plotW = W - padL - padR, plotH = H - padT - padB;
    var maxTL = Math.max(1, Math.max.apply(null, bars.map(function(b){ return b.tich_luy; })));
    var minTL = Math.min.apply(null, bars.map(function(b){ return b.tich_luy; }));
    var baseMin = Math.max(0, minTL - Math.max(1, Math.round((maxTL - minTL) * 0.2)));
    var span = Math.max(1, maxTL - baseMin);
    var n = bars.length;
    var step = n > 1 ? plotW / (n - 1) : plotW;
    var labelEvery = n > 16 ? Math.ceil(n / 10) : 1;

    var parts = [];
    parts.push('<defs><linearGradient id="uAreaGrad" x1="0" y1="0" x2="0" y2="1">' +
      '<stop offset="0%" stop-color="#8a5210" stop-opacity="0.32"/>' +
      '<stop offset="100%" stop-color="#8a5210" stop-opacity="0.02"/>' +
      '</linearGradient></defs>');

    for (var g = 0; g <= 4; g++) {
      var gy = padT + plotH * g / 4;
      var gv = Math.round(baseMin + span * (4 - g) / 4);
      parts.push('<line x1="' + padL + '" y1="' + gy + '" x2="' + (W - padR) + '" y2="' + gy + '" stroke="#efe3d6" stroke-dasharray="3,3"/>');
      parts.push('<text x="' + (padL - 8) + '" y="' + (gy + 4) + '" text-anchor="end" font-size="11" fill="#8b7375">' + gv + '</text>');
    }

    var pts = bars.map(function(item, i) {
      var x = n === 1 ? padL + plotW / 2 : padL + step * i;
      var y = padT + plotH - ((item.tich_luy - baseMin) / span) * plotH;
      if (i % labelEvery === 0 || i === n - 1) {
        parts.push('<text x="' + x.toFixed(1) + '" y="' + (H - 8) + '" text-anchor="middle" font-size="11" fill="#6f585a">' + item.label + '</text>');
      }
      return {x: x, y: y, item: item};
    });

    if (pts.length > 0) {
      var lineStr = pts.map(function(p){ return p.x.toFixed(1) + ',' + p.y.toFixed(1); }).join(' ');
      var areaStr = pts[0].x.toFixed(1) + ',' + (padT + plotH) + ' ' + lineStr + ' ' + pts[pts.length - 1].x.toFixed(1) + ',' + (padT + plotH);
      parts.push('<polygon points="' + areaStr + '" fill="url(#uAreaGrad)"/>');
      parts.push('<polyline fill="none" stroke="#8a5210" stroke-width="2.8" stroke-linejoin="round" stroke-linecap="round" points="' + lineStr + '"/>');
      pts.forEach(function(p, i) {
        parts.push('<circle class="u-svg-pt" data-idx="' + i + '" cx="' + p.x.toFixed(1) + '" cy="' + p.y.toFixed(1) + '" r="' + (n > 20 ? 3.5 : 5) + '" fill="#fff" stroke="#8a5210" stroke-width="2.4" style="cursor:pointer"/>');
      });
    }

    elSvg.innerHTML = parts.join('');
    elSvg.querySelectorAll('.u-svg-pt').forEach(function(node) {
      node.addEventListener('mouseenter', function(ev) {
        var idx = parseInt(node.getAttribute('data-idx'), 10);
        var it = bars[idx];
        if (!it) return;
        elSvgTip.innerHTML = '<strong>' + it.full_label + '</strong><br>Tổng tích lũy: <b>' + it.tich_luy + ' tài khoản</b><br><small>Đăng ký mới: +' + it.moi + '</small>';
        elSvgTip.style.display = 'block';
        var r = elSvgWrap.getBoundingClientRect();
        elSvgTip.style.left = Math.min(r.width - 180, Math.max(8, ev.clientX - r.left + 12)) + 'px';
        elSvgTip.style.top = Math.max(4, ev.clientY - r.top - 56) + 'px';
      });
      node.addEventListener('mouseleave', function() { elSvgTip.style.display = 'none'; });
    });
  }

  function render(m) {
    var d = DATA[m];
    if (!d) return;
    mode = m;
    elTitle.textContent = d.tieu_de;
    elSumNew.textContent = '+' + d.tong_moi + ' tài khoản';
    elSumTotal.textContent = d.cuoi_ky + ' tài khoản';

    if (chartType === 'bar') {
      elBarWrap.style.display = '';
      elSvgWrap.style.display = 'none';
      elBars.innerHTML = '';
      elBars.className = 'chart-bars' + (d.bars.length > 15 ? ' dense' : '');

      d.bars.forEach(function(item) {
        var col = document.createElement('div');
        col.className = 'chart-col';

        var valTop = document.createElement('span');
        valTop.className = 'chart-val';
        valTop.textContent = item.moi > 0 ? ('+' + item.moi) : '';

        var track = document.createElement('div');
        track.className = 'chart-bar-track';

        var fill = document.createElement('div');
        fill.className = 'chart-bar-fill' + (item.moi > 0 ? ' has-val' : '');
        fill.style.height = (item.moi > 0 ? item.pct : 2) + '%';

        var tooltip = document.createElement('div');
        tooltip.className = 'chart-tooltip';
        tooltip.innerHTML = '<strong>' + item.full_label + '</strong><br>Mới: +' + item.moi + ' người dùng<br><small>Tích lũy: ' + item.tich_luy + ' tài khoản</small>';
        fill.appendChild(tooltip);
        track.appendChild(fill);

        var lbl = document.createElement('span');
        lbl.className = 'chart-lbl';
        lbl.textContent = item.label;

        col.appendChild(valTop);
        col.appendChild(track);
        col.appendChild(lbl);
        elBars.appendChild(col);
      });
    } else {
      elBarWrap.style.display = 'none';
      elSvgWrap.style.display = '';
      renderLine(d);
    }

    elTbody.innerHTML = '';
    var revBars = d.bars.slice().reverse();
    revBars.forEach(function(item) {
      var tr = document.createElement('tr');
      var pctKy = d.tong_moi > 0 ? Math.round(item.moi / d.tong_moi * 100) : 0;
      tr.innerHTML =
        '<td><b>' + item.full_label + '</b></td>' +
        '<td>' + (item.moi > 0 ? '<span style="color:#1e7e34;font-weight:700">+' + item.moi + '</span>' : '<span style="color:var(--muted)">0</span>') + '</td>' +
        '<td><b>' + item.tich_luy + '</b> tài khoản</td>' +
        '<td>' + pctKy + '%</td>';
      elTbody.appendChild(tr);
    });
  }

  document.querySelectorAll('#uChartTabs .chart-tab-btn').forEach(function(btn) {
    btn.addEventListener('click', function() {
      document.querySelectorAll('#uChartTabs .chart-tab-btn').forEach(function(b) { b.classList.remove('active'); });
      btn.classList.add('active');
      render(btn.getAttribute('data-mode'));
    });
  });

  document.querySelectorAll('#uChartTypeTabs .chart-tab-btn').forEach(function(btn) {
    btn.addEventListener('click', function() {
      document.querySelectorAll('#uChartTypeTabs .chart-tab-btn').forEach(function(b) { b.classList.remove('active'); });
      btn.classList.add('active');
      chartType = btn.getAttribute('data-type');
      render(mode);
    });
  });

  render(mode);
})();
</script>
<?php include '../includes/admin-footer.php'; ?>
