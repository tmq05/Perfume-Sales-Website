<?php
require '../config/db.php';
$base = '../';
$title = 'Quản trị - Đơn hàng';
yeuCauAdmin();

$adminMsg = $_SESSION['dh_msg'] ?? '';
unset($_SESSION['dh_msg']);

$trangThai = ['Chờ xử lý', 'Đang giao', 'Hoàn thành', 'Đã trả hàng', 'Đã hủy'];

// Giữ lại query string bộ lọc khi POST
$backQs = $_POST['back_qs'] ?? '';
$redirectUrl = 'don-hang.php' . ($backQs !== '' ? '?' . ltrim($backQs, '?') : '');

// Duyệt hoặc từ chối yêu cầu Đổi / Trả hàng từ khách
if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array(($_POST['action'] ?? ''), ['duyet_tra_hang', 'tu_choi_tra_hang'], true)) {
    $id = (int)($_POST['id'] ?? 0);
    $actTra = $_POST['action'];
    if ($id > 0) {
        if ($actTra === 'tu_choi_tra_hang') {
            $pdo->prepare("UPDATE orders SET yeu_cau_tra = 'tu_choi' WHERE id = ?")->execute([$id]);
            $_SESSION['dh_msg'] = "Đã từ chối yêu cầu trả hàng của đơn #{$id}.";
        } else {
            try {
                $pdo->beginTransaction();
                $st = $pdo->prepare("SELECT trang_thai FROM orders WHERE id = ? FOR UPDATE");
                $st->execute([$id]);
                $cu = $st->fetchColumn();
                if ($cu !== false) {
                    if ($cu !== 'Đã hủy' && $cu !== 'Đã trả hàng') {
                        $it = $pdo->prepare("SELECT product_id, so_luong FROM order_items WHERE order_id = ?");
                        $it->execute([$id]);
                        $cap = $pdo->prepare("UPDATE products SET ton_kho = ton_kho + ? WHERE id = ?");
                        foreach ($it->fetchAll(PDO::FETCH_ASSOC) as $r) {
                            $cap->execute([(int)$r['so_luong'], $r['product_id']]);
                        }
                    }
                    $pdo->prepare("UPDATE orders SET yeu_cau_tra = 'da_duyet', trang_thai = 'Đã trả hàng' WHERE id = ?")->execute([$id]);
                    $_SESSION['dh_msg'] = "Đã duyệt trả hàng cho đơn #{$id} và tự động hoàn lại sản phẩm vào tồn kho!";
                }
                $pdo->commit();
            } catch (Exception $ex) {
                if ($pdo->inTransaction()) $pdo->rollBack();
            }
        }
    }
    header('Location: ' . $redirectUrl);
    exit;
}

// Xác nhận / bỏ xác nhận đã thanh toán
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'thanh_toan') {
    $id = (int)($_POST['id'] ?? 0);
    if ($id > 0) {
        $pdo->prepare("UPDATE orders SET thanh_toan = IF(thanh_toan = 'da', 'chua', 'da') WHERE id = ?")->execute([$id]);
        $_SESSION['dh_msg'] = "Đã cập nhật trạng thái thanh toán đơn #{$id}!";
    }
    header('Location: ' . $redirectUrl);
    exit;
}

// Cập nhật ngày dự kiến giao hàng, đơn vị vận chuyển & mã vận đơn cho đơn đang giao
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'cap_nhat_lich_giao') {
    $id = (int)($_POST['id'] ?? 0);
    $ngayDK = trim($_POST['ngay_giao_du_kien'] ?? '');
    $donViVC = mb_substr(trim($_POST['don_vi_vc'] ?? ''), 0, 80);
    $maVD = mb_substr(trim($_POST['ma_van_don'] ?? ''), 0, 50);
    if ($id > 0 && ($ngayDK === '' || preg_match('/^\d{4}-\d{2}-\d{2}$/', $ngayDK))) {
        $pdo->prepare("UPDATE orders SET ngay_giao_du_kien = ?, don_vi_vc = ?, ma_van_don = ?, ngay_bat_dau_giao = COALESCE(ngay_bat_dau_giao, NOW()) WHERE id = ?")
            ->execute([$ngayDK !== '' ? $ngayDK : null, $donViVC !== '' ? $donViVC : null, $maVD !== '' ? $maVD : null, $id]);
        $_SESSION['dh_msg'] = "Đã cập nhật thời gian giao dự kiến & vận đơn cho đơn #{$id}!";
    }
    header('Location: ' . $redirectUrl);
    exit;
}

// Đổi trạng thái đơn hàng (hủy đơn thì cộng lại tồn kho, mở lại đơn thì trừ tồn kho)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'status') {
    $id = (int)($_POST['id'] ?? 0);
    $moi = $_POST['trang_thai'] ?? '';
    if (in_array($moi, $trangThai, true)) {
        try {
            $pdo->beginTransaction();
            $st = $pdo->prepare("SELECT trang_thai, tinh_thanh, dia_chi, ngay_giao_du_kien, don_vi_vc, ma_van_don FROM orders WHERE id = ? FOR UPDATE");
            $st->execute([$id]);
            $rowCu = $st->fetch(PDO::FETCH_ASSOC);
            $cu = $rowCu ? $rowCu['trang_thai'] : false;
            if ($cu !== false && $cu !== $moi) {
                $dau = 0;
                $nhomHoanKho = ['Đã hủy', 'Đã trả hàng'];
                if (in_array($moi, $nhomHoanKho, true) && !in_array($cu, $nhomHoanKho, true)) $dau = 1;
                elseif (in_array($cu, $nhomHoanKho, true) && !in_array($moi, $nhomHoanKho, true)) $dau = -1;
                if ($dau !== 0) {
                    $it = $pdo->prepare("SELECT product_id, so_luong FROM order_items WHERE order_id = ?");
                    $it->execute([$id]);
                    $cap = $pdo->prepare("UPDATE products SET ton_kho = GREATEST(ton_kho + ?, 0) WHERE id = ?");
                    foreach ($it->fetchAll(PDO::FETCH_ASSOC) as $r) {
                        $cap->execute([$dau * (int)$r['so_luong'], $r['product_id']]);
                    }
                }
                $pdo->prepare("UPDATE orders SET trang_thai = ? WHERE id = ?")->execute([$moi, $id]);
                if ($moi === 'Đang giao') {
                    $vcAuto = thongTinVanChuyenDon(['id' => $id, 'tinh_thanh' => $rowCu['tinh_thanh'], 'dia_chi' => $rowCu['dia_chi'], 'ngay_tao' => date('Y-m-d H:i:s')]);
                    $dkAuto = !empty($rowCu['ngay_giao_du_kien']) ? $rowCu['ngay_giao_du_kien'] : date('Y-m-d', strtotime('+' . $vcAuto['max_ngay'] . ' days'));
                    $dvAuto = !empty($rowCu['don_vi_vc']) ? $rowCu['don_vi_vc'] : $vcAuto['don_vi'];
                    $vdAuto = !empty($rowCu['ma_van_don']) ? $rowCu['ma_van_don'] : $vcAuto['ma_vd'];
                    $pdo->prepare("UPDATE orders SET ngay_bat_dau_giao = COALESCE(ngay_bat_dau_giao, NOW()), ngay_giao_du_kien = ?, don_vi_vc = ?, ma_van_don = ? WHERE id = ?")
                        ->execute([$dkAuto, $dvAuto, $vdAuto, $id]);
                }
                if ($moi === 'Hoàn thành') {
                    $pdo->prepare("UPDATE orders SET thanh_toan = 'da' WHERE id = ? AND phuong_thuc = 'cod'")->execute([$id]);
                }
                $_SESSION['dh_msg'] = "Đã chuyển đơn #{$id} sang trạng thái \"{$moi}\"!";
            }
            $pdo->commit();
        } catch (Exception $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
        }
    }
    header('Location: ' . $redirectUrl);
    exit;
}

// Duyệt nhanh tất cả đơn Chờ xử lý -> Đang giao
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'duyet_hang_loat') {
    $soCapNhat = $pdo->exec("UPDATE orders SET trang_thai = 'Đang giao', ngay_bat_dau_giao = COALESCE(ngay_bat_dau_giao, NOW()), ngay_giao_du_kien = COALESCE(ngay_giao_du_kien, DATE_ADD(CURDATE(), INTERVAL 3 DAY)) WHERE trang_thai = 'Chờ xử lý'");
    $_SESSION['dh_msg'] = $soCapNhat > 0
        ? "Đã duyệt {$soCapNhat} đơn hàng sang trạng thái Đang giao!"
        : 'Không có đơn hàng nào đang Chờ xử lý.';
    header('Location: ' . $redirectUrl);
    exit;
}

// Thống kê nhanh theo trạng thái đơn
$demTT = $pdo->query("SELECT trang_thai, COUNT(*) FROM orders GROUP BY trang_thai")->fetchAll(PDO::FETCH_KEY_PAIR);
$tongDonAll = array_sum(array_map('intval', $demTT));
$soChoXuLy = (int)($demTT['Chờ xử lý'] ?? 0);
$soDangGiao = (int)($demTT['Đang giao'] ?? 0);
$soHoanThanh = (int)($demTT['Hoàn thành'] ?? 0);
$soDaHuy = (int)($demTT['Đã hủy'] ?? 0) + (int)($demTT['Đã trả hàng'] ?? 0);
$soChuaTT = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE trang_thai NOT IN ('Đã hủy','Đã trả hàng') AND thanh_toan <> 'da'")->fetchColumn();
$soYeuCauTra = 0;
try {
    $soYeuCauTra = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE yeu_cau_tra = 'cho_duyet'")->fetchColumn();
} catch (Exception $e) {}

// Lọc & tìm kiếm đơn hàng + rà soát theo khoảng ngày
$qDon = getStr('q_don');
$locTT = getStr('loc_tt');
$locPT = getStr('loc_pt');
$locThanhToan = getStr('loc_thanhtoan');
$locTra = getStr('loc_tra');
$tuNgay = getStr('tu_ngay');
$denNgay = getStr('den_ngay');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tuNgay)) $tuNgay = '';
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $denNgay)) $denNgay = '';
if ($tuNgay !== '' && $denNgay !== '' && $tuNgay > $denNgay) {
    [$tuNgay, $denNgay] = [$denNgay, $tuNgay];
}

$whereDon = ['1=1'];
$paramsDon = [];
if ($qDon !== '') {
    $qClean = ltrim($qDon, '#');
    $whereDon[] = "(CAST(o.id AS CHAR) = ? OR o.ten_nguoi_nhan LIKE ? OR o.sdt LIKE ? OR u.email LIKE ?)";
    $paramsDon[] = $qClean;
    $paramsDon[] = "%$qDon%";
    $paramsDon[] = "%$qDon%";
    $paramsDon[] = "%$qDon%";
}
if (in_array($locTT, $trangThai, true)) {
    $whereDon[] = "o.trang_thai = ?";
    $paramsDon[] = $locTT;
}
if (in_array($locPT, ['cod', 'ck'], true)) {
    $whereDon[] = "o.phuong_thuc = ?";
    $paramsDon[] = $locPT;
}
if (in_array($locThanhToan, ['da', 'chua'], true)) {
    $whereDon[] = "o.thanh_toan = ?";
    $paramsDon[] = $locThanhToan;
}
if ($locTra === 'cho_duyet') {
    $whereDon[] = "o.yeu_cau_tra = 'cho_duyet'";
}
if ($tuNgay !== '') {
    $whereDon[] = "DATE(o.ngay_tao) >= ?";
    $paramsDon[] = $tuNgay;
}
if ($denNgay !== '') {
    $whereDon[] = "DATE(o.ngay_tao) <= ?";
    $paramsDon[] = $denNgay;
}

$sqlDon = "SELECT o.*, u.email FROM orders o JOIN users u ON u.id = o.user_id WHERE " . implode(' AND ', $whereDon) . " ORDER BY o.id DESC";
$stDon = $pdo->prepare($sqlDon);
$stDon->execute($paramsDon);
$orders = $stDon->fetchAll(PDO::FETCH_ASSOC);
$chiTiet = layChiTietDonHang($pdo, array_column($orders, 'id'));

$curQs = http_build_query(array_filter([
    'q_don' => $qDon,
    'loc_tt' => $locTT,
    'loc_pt' => $locPT,
    'loc_thanhtoan' => $locThanhToan,
    'loc_tra' => $locTra,
    'tu_ngay' => $tuNgay,
    'den_ngay' => $denNgay,
]));

$dangCoLoc = ($qDon !== '' || $locTT !== '' || $locPT !== '' || $locThanhToan !== '' || $locTra !== '' || $tuNgay !== '' || $denNgay !== '');
$ngayHomNay = date('Y-m-d');
$ngay7Qua = date('Y-m-d', strtotime('-6 days'));
$ngay30Qua = date('Y-m-d', strtotime('-29 days'));
$dauThangNay = date('Y-m-01');

include '../includes/admin-header.php';
?>
<div class="panel-head" style="margin-bottom:16px">
  <h1 style="margin:0">📦 Quản lý Đơn hàng (<?= count($orders) ?> đơn hiển thị)</h1>
  <div class="order-bulk-actions">
    <?php if ($soChoXuLy > 0): ?>
      <form method="post" onsubmit="return confirm('Chuyển tất cả <?= $soChoXuLy ?> đơn Chờ xử lý sang Đang giao?');">
        <input type="hidden" name="action" value="duyet_hang_loat">
        <input type="hidden" name="back_qs" value="<?= e($curQs) ?>">
        <button type="submit" class="btn">✓ Duyệt nhanh <?= $soChoXuLy ?> đơn Chờ xử lý</button>
      </form>
    <?php endif; ?>
    <a class="btn btn-outline" href="xuat-don-hang.php<?= $curQs !== '' ? ('?' . e($curQs)) : '' ?>">⬇ Xuất Excel/CSV</a>
  </div>
</div>

<?php if ($adminMsg): ?>
  <div class="alert alert-ok"><?= e($adminMsg) ?></div>
<?php endif; ?>

<!-- Thẻ lọc nhanh theo trạng thái đơn hàng -->
<div class="adm-mini-stats" style="grid-template-columns:repeat(6,minmax(0,1fr));margin-bottom:16px">
  <a href="don-hang.php" class="ams-card <?= ($locTT === '' && $locThanhToan === '' && $locTra === '') ? 'active' : '' ?>">
    <small>Tất cả đơn</small><strong><?= $tongDonAll ?></strong>
  </a>
  <a href="don-hang.php?loc_tt=<?= urlencode('Chờ xử lý') ?>" class="ams-card ams-amber <?= $locTT === 'Chờ xử lý' ? 'active' : '' ?>">
    <small>⏳ Chờ xử lý</small><strong><?= $soChoXuLy ?></strong>
  </a>
  <a href="don-hang.php?loc_tt=<?= urlencode('Đang giao') ?>" class="ams-card <?= $locTT === 'Đang giao' ? 'active' : '' ?>">
    <small>🚚 Đang giao</small><strong><?= $soDangGiao ?></strong>
  </a>
  <a href="don-hang.php?loc_tt=<?= urlencode('Hoàn thành') ?>" class="ams-card ams-green <?= $locTT === 'Hoàn thành' ? 'active' : '' ?>">
    <small>✓ Hoàn thành</small><strong><?= $soHoanThanh ?></strong>
  </a>
  <a href="don-hang.php?loc_tra=cho_duyet" class="ams-card ams-red <?= $locTra === 'cho_duyet' ? 'active' : '' ?>">
    <small>🔄 Chờ duyệt trả hàng</small><strong><?= $soYeuCauTra ?></strong>
  </a>
  <a href="don-hang.php?loc_thanhtoan=chua" class="ams-card ams-rose <?= $locThanhToan === 'chua' ? 'active' : '' ?>">
    <small>💳 Chưa thu tiền</small><strong><?= $soChuaTT ?></strong>
  </a>
</div>

<div class="admin-panel" style="margin-bottom:16px;padding:14px 18px">
  <form method="get" action="don-hang.php" id="admOrderFilterForm">
    <?php if ($locTra !== ''): ?><input type="hidden" name="loc_tra" value="<?= e($locTra) ?>"><?php endif; ?>
    <div class="order-filter-bar">
      <input type="text" name="q_don" placeholder="🔍 Tìm mã #đơn, tên khách, SĐT, email..." value="<?= e($qDon) ?>">
      <select name="loc_tt">
        <option value="">Tất cả trạng thái</option>
        <?php foreach ($trangThai as $t): ?>
          <option value="<?= e($t) ?>" <?= $t === $locTT ? 'selected' : '' ?>><?= e($t) ?></option>
        <?php endforeach; ?>
      </select>
      <select name="loc_pt">
        <option value="">Tất cả PTTT</option>
        <option value="cod" <?= $locPT === 'cod' ? 'selected' : '' ?>>COD (Tiền mặt)</option>
        <option value="ck" <?= $locPT === 'ck' ? 'selected' : '' ?>>Chuyển khoản QR</option>
      </select>
      <select name="loc_thanhtoan">
        <option value="">Tình trạng thanh toán</option>
        <option value="da" <?= $locThanhToan === 'da' ? 'selected' : '' ?>>Đã thanh toán</option>
        <option value="chua" <?= $locThanhToan === 'chua' ? 'selected' : '' ?>>Chưa thanh toán</option>
      </select>
      <button type="submit" class="btn">Lọc đơn</button>
      <?php if ($dangCoLoc): ?>
        <a href="don-hang.php" class="btn btn-outline">✕ Bỏ lọc</a>
      <?php endif; ?>
    </div>

    <!-- Thanh rà soát đơn hàng theo khoảng ngày đặt (Từ ngày -> Đến ngày) -->
    <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-top:12px;padding-top:12px;border-top:1px dashed #ead8d3">
      <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap">
        <strong style="font-size:13px;color:var(--rose-deep)">📅 Rà soát từ ngày:</strong>
        <input type="date" name="tu_ngay" id="inpTuNgay" value="<?= e($tuNgay) ?>" style="width:auto;padding:6px 10px;margin:0">
        <span style="color:var(--muted);font-weight:700">&rarr;</span>
        <strong style="font-size:13px;color:var(--rose-deep)">Đến ngày:</strong>
        <input type="date" name="den_ngay" id="inpDenNgay" value="<?= e($denNgay) ?>" style="width:auto;padding:6px 10px;margin:0">
        <button type="submit" class="btn" style="padding:6px 13px;font-size:12.5px">Áp dụng ngày</button>
      </div>
      <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap">
        <small style="color:var(--muted);font-weight:600">Chọn nhanh:</small>
        <button type="button" class="adm-pay-toggle-btn" onclick="chonNhanhNgay('<?= $ngayHomNay ?>','<?= $ngayHomNay ?>')">Hôm nay</button>
        <button type="button" class="adm-pay-toggle-btn" onclick="chonNhanhNgay('<?= $ngay7Qua ?>','<?= $ngayHomNay ?>')">7 ngày qua</button>
        <button type="button" class="adm-pay-toggle-btn" onclick="chonNhanhNgay('<?= $ngay30Qua ?>','<?= $ngayHomNay ?>')">30 ngày qua</button>
        <button type="button" class="adm-pay-toggle-btn" onclick="chonNhanhNgay('<?= $dauThangNay ?>','<?= $ngayHomNay ?>')">Tháng này</button>
      </div>
    </div>
  </form>
  <?php if ($tuNgay !== '' || $denNgay !== ''): ?>
    <div style="margin-top:10px;padding:8px 12px;border-radius:9px;background:#fdf6ee;border:1px solid #ead2b0;font-size:13px;color:#6b4415;display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap">
      <span>
        🔎 Đang rà soát đơn hàng
        <?= $tuNgay !== '' ? ('từ ngày <b>' . date('d/m/Y', strtotime($tuNgay)) . '</b> ') : '' ?>
        <?= $denNgay !== '' ? ('đến ngày <b>' . date('d/m/Y', strtotime($denNgay)) . '</b>') : '' ?>
        — Tìm thấy <b><?= count($orders) ?> đơn</b>.
      </span>
      <a href="xuat-don-hang.php?<?= e($curQs) ?>" style="font-weight:700;color:var(--rose-deep);text-decoration:none">⬇ Tải danh sách kỳ này (.csv) &rarr;</a>
    </div>
  <?php endif; ?>
</div>
<script>
function chonNhanhNgay(tu, den) {
  var f = document.getElementById('admOrderFilterForm');
  document.getElementById('inpTuNgay').value = tu;
  document.getElementById('inpDenNgay').value = den;
  if (f) f.submit();
}
</script>

<div class="table-wrap">
<table class="adm-orders-table">
  <tr><th>Mã đơn</th><th>Khách hàng</th><th>Sản phẩm đặt mua</th><th>Thông tin giao nhận</th><th>Tổng thanh toán</th><th>Thanh toán</th><th>Thời gian</th><th>Trạng thái đơn</th></tr>
  <?php
    $mapStatusClass = [
        'Chờ xử lý' => 'status-cho',
        'Đang giao' => 'status-giao',
        'Hoàn thành' => 'status-xong',
        'Đã trả hàng' => 'status-huy',
        'Đã hủy' => 'status-huy',
    ];
  ?>
  <?php foreach ($orders as $o): ?>
    <?php
      $chDau = mb_strtoupper(mb_substr($o['ten_nguoi_nhan'], 0, 1, 'UTF-8'), 'UTF-8');
      $stCls = $mapStatusClass[$o['trang_thai']] ?? 'status-cho';
    ?>
    <tr>
      <td style="white-space:nowrap">
        <span class="adm-oid">#<?= $o['id'] ?></span><br>
        <a class="adm-print-link" href="../hoa-don.php?id=<?= $o['id'] ?>" target="_blank">🖨 Hóa đơn</a>
      </td>
      <td>
        <div class="adm-user-cell">
          <span class="adm-avatar"><?= e($chDau) ?></span>
          <div>
            <b><?= e($o['ten_nguoi_nhan']) ?></b><br>
            <small style="color:var(--muted)"><?= e($o['email']) ?></small>
          </div>
        </div>
      </td>
      <td>
        <div class="adm-items-stack">
          <?php foreach ($chiTiet[$o['id']] ?? [] as $it): ?>
            <span class="adm-item-chip"><?= e($it['ten'] ?? 'SP đã xóa') ?> <b>×<?= $it['so_luong'] ?></b></span>
          <?php endforeach; ?>
        </div>
      </td>
      <td style="max-width:250px">
        <b>📞 <?= e($o['sdt']) ?></b><br>
        <small style="color:var(--muted)"><?= e($o['dia_chi']) ?></small>
        <?php if (!empty($o['ghi_chu'])): ?>
          <br><small style="color:#8a6200">📝 <?= e($o['ghi_chu']) ?></small>
        <?php endif; ?>
        <?php if (!empty($o['goi_qua'])): ?>
          <br><span class="badge" style="background:#fdf2f8;color:#9d174d;margin:4px 0 0;display:inline-block">🎁 Có gói quà<?= !empty($o['loi_chuc']) ? (': "' . e($o['loi_chuc']) . '"') : '' ?></span>
        <?php endif; ?>
        <?php if ($o['trang_thai'] === 'Đang giao'): ?>
          <?php $vcAdm = thongTinVanChuyenDon($o); ?>
          <div style="margin-top:7px;padding:8px 10px;border-radius:9px;background:#f0f7ff;border:1px solid #bfdbfe;font-size:12px;line-height:1.45">
            <div style="display:flex;align-items:center;justify-content:space-between;gap:6px;flex-wrap:wrap">
              <b style="color:#1d4ed8">🚚 Giao <?= e($vcAdm['khung_ngay']) ?></b>
              <span style="padding:1px 7px;border-radius:99px;font-weight:700;background:<?= $vcAdm['bg'] ?>;color:<?= $vcAdm['fg'] ?>;border:1px solid <?= $vcAdm['bd'] ?>"><?= e($vcAdm['nhan_con_lai']) ?></span>
            </div>
            <div style="color:#334155;margin-top:3px">
              Dự kiến nhận: <b><?= e($vcAdm['ngay_nhan_fmt']) ?></b><br>
              <?= e($vcAdm['don_vi']) ?> · Mã VĐ: <b>#<?= e($vcAdm['ma_vd']) ?></b>
            </div>
            <button type="button" onclick="var el=document.getElementById('etaBox<?= $o['id'] ?>');el.style.display=(el.style.display==='none'?'block':'none')" style="margin-top:5px;padding:2px 8px;border-radius:6px;border:1px solid #93c5fd;background:#fff;color:#1d4ed8;font-size:11.5px !important;font-weight:700;cursor:pointer">
              ⏱ Hẹn ngày giao / VĐ
            </button>
            <form method="post" id="etaBox<?= $o['id'] ?>" style="display:none;margin:6px 0 0;padding-top:6px;border-top:1px dashed #bfdbfe">
              <input type="hidden" name="action" value="cap_nhat_lich_giao">
              <input type="hidden" name="id" value="<?= $o['id'] ?>">
              <input type="hidden" name="back_qs" value="<?= e($curQs) ?>">
              <label style="display:block;font-size:11.5px;font-weight:700;color:#1e3a8a;margin-bottom:2px">Ngày dự kiến giao tới:</label>
              <input type="date" name="ngay_giao_du_kien" value="<?= e($vcAdm['ngay_du_kien_raw']) ?>" style="padding:4px 7px;font-size:12px !important;margin-bottom:5px">
              <input type="text" name="don_vi_vc" value="<?= e($vcAdm['don_vi']) ?>" placeholder="Đơn vị vận chuyển..." style="padding:4px 7px;font-size:12px !important;margin-bottom:5px">
              <input type="text" name="ma_van_don" value="<?= e($vcAdm['ma_vd']) ?>" placeholder="Mã vận đơn..." style="padding:4px 7px;font-size:12px !important;margin-bottom:6px">
              <button type="submit" class="btn" style="padding:4px 10px;font-size:12px !important;width:100%">Lưu lịch giao</button>
            </form>
          </div>
        <?php endif; ?>
        <?php if (!empty($o['yeu_cau_tra'])): ?>
          <div style="margin-top:6px;padding:7px 10px;border-radius:8px;background:<?= $o['yeu_cau_tra'] === 'cho_duyet' ? '#fff4e5;border:1px solid #f5c882' : ($o['yeu_cau_tra'] === 'da_duyet' ? '#e8f6ec' : '#fdecea') ?>;font-size:12px">
            <b style="color:<?= $o['yeu_cau_tra'] === 'cho_duyet' ? '#b45309' : ($o['yeu_cau_tra'] === 'da_duyet' ? '#1e7e34' : '#b24f4e') ?>">
              <?= $o['yeu_cau_tra'] === 'cho_duyet' ? '🔄 Yêu cầu trả hàng:' : ($o['yeu_cau_tra'] === 'da_duyet' ? '✓ Đã duyệt trả hàng:' : '✕ Đã từ chối trả:') ?>
            </b>
            <div>"<?= e($o['ly_do_tra'] ?? '') ?>"</div>
            <?php if ($o['yeu_cau_tra'] === 'cho_duyet'): ?>
              <div style="display:flex;gap:6px;margin-top:5px">
                <form method="post" style="margin:0" onsubmit="return confirm('Duyệt trả hàng cho đơn #<?= $o['id'] ?> và cộng hoàn lại sản phẩm vào kho?')">
                  <input type="hidden" name="action" value="duyet_tra_hang">
                  <input type="hidden" name="id" value="<?= $o['id'] ?>">
                  <input type="hidden" name="back_qs" value="<?= e($curQs) ?>">
                  <button type="submit" class="btn" style="padding:3px 8px;font-size:11.5px">✓ Duyệt &amp; Hoàn kho</button>
                </form>
                <form method="post" style="margin:0" onsubmit="return confirm('Từ chối yêu cầu trả hàng này?')">
                  <input type="hidden" name="action" value="tu_choi_tra_hang">
                  <input type="hidden" name="id" value="<?= $o['id'] ?>">
                  <input type="hidden" name="back_qs" value="<?= e($curQs) ?>">
                  <button type="submit" class="btn btn-outline" style="padding:3px 8px;font-size:11.5px;color:#b24f4e">✕ Từ chối</button>
                </form>
              </div>
            <?php endif; ?>
          </div>
        <?php endif; ?>
      </td>
      <td style="white-space:nowrap">
        <strong class="adm-money"><?= money($o['tong_tien']) ?></strong>
        <?php if ((int)($o['giam_gia'] ?? 0) > 0): ?>
          <br><span class="adm-disc-tag">-<?= money($o['giam_gia']) ?> (<?= e($o['ma_giam_gia']) ?>)</span>
        <?php endif; ?>
      </td>
      <td style="white-space:nowrap">
        <div class="adm-pay-stack">
          <span class="adm-pt-tag"><?= ($o['phuong_thuc'] ?? 'cod') === 'ck' ? '🏦 Chuyển khoản' : '💵 COD' ?></span>
          <?php if (($o['thanh_toan'] ?? 'chua') === 'da'): ?>
            <span class="badge" style="background:#e8f6ec;color:#1e7e34;margin:0">✓ Đã thanh toán</span>
          <?php else: ?>
            <span class="badge" style="background:#fff4e5;color:#b45309;margin:0">⏳ Chưa thu tiền</span>
          <?php endif; ?>
          <?php if ((int)($o['phi_ship'] ?? 0) > 0): ?><small style="color:var(--muted)">Ship: <?= money($o['phi_ship']) ?></small><?php endif; ?>
          <form method="post" style="margin:0;width:100%">
            <input type="hidden" name="action" value="thanh_toan">
            <input type="hidden" name="id" value="<?= $o['id'] ?>">
            <input type="hidden" name="back_qs" value="<?= e($curQs) ?>">
            <button class="adm-pay-toggle-btn <?= ($o['thanh_toan'] ?? 'chua') === 'da' ? 'is-paid' : '' ?>" type="submit">
              <?= ($o['thanh_toan'] ?? 'chua') === 'da' ? '↺ Hoàn tác TT' : '✓ Xác nhận TT' ?>
            </button>
          </form>
        </div>
      </td>
      <td style="white-space:nowrap"><small style="color:var(--muted)"><?= date('d/m/Y', strtotime($o['ngay_tao'])) ?><br><?= date('H:i', strtotime($o['ngay_tao'])) ?></small></td>
      <td class="adm-status-cell">
        <div class="adm-status-stack">
          <form method="post" style="margin:0">
            <input type="hidden" name="action" value="status">
            <input type="hidden" name="id" value="<?= $o['id'] ?>">
            <input type="hidden" name="back_qs" value="<?= e($curQs) ?>">
            <select name="trang_thai" class="status-sel <?= $stCls ?>" onchange="this.form.submit()">
              <?php foreach ($trangThai as $t): ?>
                <option <?= $t === $o['trang_thai'] ? 'selected' : '' ?>><?= $t ?></option>
              <?php endforeach; ?>
            </select>
          </form>
          <?php if ($o['trang_thai'] === 'Chờ xử lý'): ?>
            <form method="post" style="margin:0">
              <input type="hidden" name="action" value="status">
              <input type="hidden" name="id" value="<?= $o['id'] ?>">
              <input type="hidden" name="trang_thai" value="Đang giao">
              <input type="hidden" name="back_qs" value="<?= e($curQs) ?>">
              <button type="submit" class="adm-step-btn adm-step-ship">🚚 Duyệt &amp; Giao &rarr;</button>
            </form>
          <?php elseif ($o['trang_thai'] === 'Đang giao'): ?>
            <form method="post" style="margin:0">
              <input type="hidden" name="action" value="status">
              <input type="hidden" name="id" value="<?= $o['id'] ?>">
              <input type="hidden" name="trang_thai" value="Hoàn thành">
              <input type="hidden" name="back_qs" value="<?= e($curQs) ?>">
              <button type="submit" class="adm-step-btn adm-step-done">✓ Hoàn tất đơn &rarr;</button>
            </form>
          <?php endif; ?>
        </div>
      </td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$orders): ?><tr><td colspan="8">Không tìm thấy đơn hàng nào phù hợp.</td></tr><?php endif; ?>
  <?php if ($orders): ?>
    <?php
      $tongDoanhThuBang = 0;
      $tongDaThuBang = 0;
      $tongChuaThuBang = 0;
      $soDonHopLeBang = 0;
      $soDonHuyBang = 0;
      foreach ($orders as $ordSum) {
          if (in_array($ordSum['trang_thai'], ['Đã hủy', 'Đã trả hàng'], true)) {
              $soDonHuyBang++;
              continue;
          }
          $soDonHopLeBang++;
          $tienOrd = (int)$ordSum['tong_tien'];
          $tongDoanhThuBang += $tienOrd;
          if (($ordSum['thanh_toan'] ?? 'chua') === 'da') {
              $tongDaThuBang += $tienOrd;
          } else {
              $tongChuaThuBang += $tienOrd;
          }
      }
    ?>
    <tfoot>
      <tr style="background:#fdf6ee;border-top:2px solid #d9b08c">
        <td colspan="4" style="padding:14px 12px;font-size:14.5px">
          <b>💰 TỔNG DOANH THU CÁC ĐƠN HÀNG HIỂN THỊ</b>
          <span style="color:var(--muted);font-size:13px;margin-left:6px">
            (<?= $soDonHopLeBang ?> đơn hợp lệ<?= $soDonHuyBang > 0 ? " · bỏ qua {$soDonHuyBang} đơn đã hủy" : '' ?>)
          </span>
        </td>
        <td style="padding:14px 12px;white-space:nowrap">
          <strong style="font-size:18px;color:var(--rose-deep)"><?= money($tongDoanhThuBang) ?></strong>
        </td>
        <td colspan="3" style="padding:14px 12px;font-size:13px;line-height:1.6">
          <span style="color:#1e7e34;font-weight:700">✓ Đã thu: <?= money($tongDaThuBang) ?></span>
          &nbsp;|&nbsp;
          <span style="color:#b45309;font-weight:700">⏳ Chưa thu: <?= money($tongChuaThuBang) ?></span>
        </td>
      </tr>
    </tfoot>
  <?php endif; ?>
</table>
</div>
<?php include '../includes/admin-footer.php'; ?>
