<?php
require '../config/db.php';
$base = '../';
$title = 'Quản trị - Mã giảm giá';
yeuCauAdmin();

$homNay = date('Y-m-d');
$loi = '';
$f = [
    'id' => 0,
    'ma' => '',
    'loai' => 'phantram',
    'gia_tri' => '',
    'don_toi_thieu' => '0',
    'con_lai' => '100',
    'gioi_han_user' => '1',
    'ngay_bat_dau' => $homNay,
    'han_dung' => date('Y-m-d', strtotime('+30 days')),
];

if (isset($_GET['sua'])) {
    $st = $pdo->prepare("SELECT * FROM coupons WHERE id = ?");
    $st->execute([(int)$_GET['sua']]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    if ($row) {
        $f = $row;
        if (empty($f['ngay_bat_dau'])) $f['ngay_bat_dau'] = $homNay;
        if (empty($f['han_dung'])) $f['han_dung'] = date('Y-m-d', strtotime('+30 days'));
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);

    if ($action === 'toggle') {
        $pdo->prepare("UPDATE coupons SET hoat_dong = 1 - hoat_dong WHERE id = ?")->execute([$id]);
        header('Location: ma-giam-gia.php');
        exit;
    }
    if ($action === 'delete') {
        $pdo->prepare("DELETE FROM coupons WHERE id = ?")->execute([$id]);
        header('Location: ma-giam-gia.php?ok=xoa');
        exit;
    }
    if ($action === 'save') {
        $f['id'] = $id;
        foreach (['ma', 'loai', 'gia_tri', 'don_toi_thieu', 'con_lai', 'gioi_han_user', 'ngay_bat_dau', 'han_dung'] as $k) {
            $f[$k] = trim($_POST[$k] ?? '');
        }
        $f['ma'] = strtoupper($f['ma']);
        $giaTri = (int)$f['gia_tri'];
        $gioiHanUser = max(1, min(10, (int)($f['gioi_han_user'] ?: 1)));
        $ngayBD = preg_match('/^\d{4}-\d{2}-\d{2}$/', $f['ngay_bat_dau']) ? $f['ngay_bat_dau'] : $homNay;
        $hanDung = preg_match('/^\d{4}-\d{2}-\d{2}$/', $f['han_dung']) ? $f['han_dung'] : '';

        if (!preg_match('/^[A-Z0-9]{3,30}$/', $f['ma'])) {
            $loi = 'Mã chỉ gồm chữ cái và số (không dấu, không khoảng trắng), dài 3 đến 30 ký tự.';
        } elseif (!in_array($f['loai'], ['phantram', 'sotien'], true)) {
            $loi = 'Loại giảm giá không hợp lệ.';
        } elseif ($giaTri <= 0 || ($f['loai'] === 'phantram' && $giaTri > 100)) {
            $loi = 'Giá trị giảm không hợp lệ (phần trăm phải từ 1 đến 100).';
        } elseif ((int)$f['don_toi_thieu'] < 0 || (int)$f['con_lai'] < 0) {
            $loi = 'Đơn tối thiểu và số lượt dùng phải từ 0 trở lên.';
        } elseif ($hanDung === '') {
            $loi = 'Vui lòng chọn ngày hết hạn cho mã giảm giá.';
        } elseif ($hanDung < $ngayBD) {
            $loi = 'Ngày hết hạn phải lớn hơn hoặc bằng ngày bắt đầu hiệu lực.';
        } else {
            try {
                if ($f['id'] > 0) {
                    $pdo->prepare("UPDATE coupons SET ma=?, loai=?, gia_tri=?, don_toi_thieu=?, con_lai=?, gioi_han_user=?, ngay_bat_dau=?, han_dung=? WHERE id=?")
                        ->execute([$f['ma'], $f['loai'], $giaTri, (int)$f['don_toi_thieu'], (int)$f['con_lai'], $gioiHanUser, $ngayBD, $hanDung, $f['id']]);
                } else {
                    $pdo->prepare("INSERT INTO coupons (ma, loai, gia_tri, don_toi_thieu, con_lai, gioi_han_user, ngay_bat_dau, han_dung) VALUES (?,?,?,?,?,?,?,?)")
                        ->execute([$f['ma'], $f['loai'], $giaTri, (int)$f['don_toi_thieu'], (int)$f['con_lai'], $gioiHanUser, $ngayBD, $hanDung]);
                }
                header('Location: ma-giam-gia.php?ok=luu');
                exit;
            } catch (PDOException $ex) {
                $loi = 'Mã giảm giá này đã tồn tại.';
            }
        }
    }
}

$coupons = $pdo->query("SELECT * FROM coupons ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);

// Thống kê hiệu quả Mã giảm giá từ bảng orders
$voucherStats = $pdo->query("SELECT UPPER(ma_giam_gia) AS ma,
        COUNT(*) AS so_lan,
        COALESCE(SUM(giam_gia), 0) AS tong_giam,
        COALESCE(SUM(tong_tien), 0) AS doanh_thu_tu_ma
    FROM orders
    WHERE trang_thai <> 'Đã hủy' AND ma_giam_gia IS NOT NULL AND ma_giam_gia <> ''
    GROUP BY UPPER(ma_giam_gia)
    ORDER BY so_lan DESC, tong_giam DESC")->fetchAll(PDO::FETCH_ASSOC);
$tongLuotDungMa = array_sum(array_column($voucherStats, 'so_lan'));
$tongTienGiamAll = array_sum(array_column($voucherStats, 'tong_giam'));
$tongDtTuMaAll = array_sum(array_column($voucherStats, 'doanh_thu_tu_ma'));
$soMaHoatDong = count(array_filter($coupons, fn($c) =>
    !empty($c['hoat_dong']) &&
    (int)$c['con_lai'] > 0 &&
    (empty($c['ngay_bat_dau']) || $c['ngay_bat_dau'] <= $homNay) &&
    (empty($c['han_dung']) || $c['han_dung'] >= $homNay)
));
$maxLanMa = $voucherStats ? max(1, max(array_column($voucherStats, 'so_lan'))) : 1;

include '../includes/admin-header.php';
?>
<div class="panel-head" style="margin-bottom:16px">
  <h1 style="margin:0">🎟 Quản lý Mã giảm giá (<?= count($coupons) ?>)</h1>
  <a class="btn" href="#form">+ Tạo mã mới</a>
</div>

<?php if (($_GET['ok'] ?? '') === 'luu'): ?><div class="alert alert-ok">✓ Đã lưu thông tin và thời hạn mã giảm giá.</div><?php endif; ?>
<?php if (($_GET['ok'] ?? '') === 'xoa'): ?><div class="alert alert-ok">✓ Đã xóa mã giảm giá.</div><?php endif; ?>

<div class="adm-mini-stats" style="grid-template-columns:repeat(4,1fr);margin-bottom:16px">
  <div class="ams-card active"><small>Mã đang trong hạn</small><strong><?= $soMaHoatDong ?> / <?= count($coupons) ?></strong></div>
  <div class="ams-card ams-green"><small>Tổng lượt đã áp dụng</small><strong><?= $tongLuotDungMa ?> đơn</strong></div>
  <div class="ams-card ams-amber"><small>Tổng tiền đã giảm</small><strong><?= money($tongTienGiamAll) ?></strong></div>
  <div class="ams-card ams-rose"><small>Doanh thu từ đơn có mã</small><strong><?= money($tongDtTuMaAll) ?></strong></div>
</div>

<?php if ($voucherStats): ?>
  <div class="admin-panel" style="margin-bottom:16px">
    <div class="panel-head">
      <h2 style="margin:0">📊 Hiệu quả sử dụng Mã giảm giá</h2>
      <span class="badge"><?= count($voucherStats) ?> mã đã phát sinh đơn</span>
    </div>
    <div class="adm-brand-bars" style="margin-top:8px">
      <?php foreach ($voucherStats as $idx => $vs): ?>
        <?php $wVs = max(10, (int)round((int)$vs['so_lan'] / $maxLanMa * 100)); ?>
        <div class="abb-row">
          <div class="abb-top">
            <strong><span class="abb-rank">#<?= $idx + 1 ?></span> 🎟 <?= e($vs['ma']) ?></strong>
            <small><b><?= (int)$vs['so_lan'] ?> lượt</b> · Đã giảm: <b style="color:#b45309">-<?= money($vs['tong_giam']) ?></b> · Doanh thu đơn: <b style="color:var(--rose-deep)"><?= money($vs['doanh_thu_tu_ma']) ?></b></small>
          </div>
          <div class="abb-track">
            <div class="abb-fill" style="width:<?= $wVs ?>%;background:linear-gradient(90deg,#5c2d35,#d4a064)"></div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
<?php endif; ?>

<div class="table-wrap">
<table>
  <tr><th>Mã voucher</th><th>Mức giảm</th><th>Đơn tối thiểu</th><th>Lượt còn</th><th>Giới hạn / TK</th><th>Thời gian hiệu lực</th><th>Trạng thái</th><th>Thao tác</th></tr>
  <?php foreach ($coupons as $c): ?>
    <?php
      $chuaMo = (!empty($c['ngay_bat_dau']) && $c['ngay_bat_dau'] > $homNay);
      $quaHan = (!empty($c['han_dung']) && $c['han_dung'] < $homNay);
      $soNgayCon = !empty($c['han_dung']) ? (int)floor((strtotime($c['han_dung'] . ' 23:59:59') - time()) / 86400) : null;
    ?>
    <tr>
      <td><span class="adm-oid" style="font-size:13.5px;letter-spacing:0.6px;padding:5px 12px">🎟 <?= e($c['ma']) ?></span></td>
      <td><b style="color:var(--rose-deep);font-size:15px"><?= $c['loai'] === 'phantram' ? 'Giảm ' . $c['gia_tri'] . '%' : '-' . money($c['gia_tri']) ?></b></td>
      <td><?= (int)$c['don_toi_thieu'] > 0 ? money($c['don_toi_thieu']) : 'Không giới hạn' ?></td>
      <td><?= (int)$c['con_lai'] ?></td>
      <td><b><?= max(1, (int)($c['gioi_han_user'] ?? 1)) ?> lần / TK</b></td>
      <td style="white-space:nowrap">
        <?php if (!empty($c['ngay_bat_dau'])): ?>
          <small style="color:var(--muted)">Từ: <?= date('d/m/Y', strtotime($c['ngay_bat_dau'])) ?></small><br>
        <?php endif; ?>
        <?php if (!empty($c['han_dung'])): ?>
          <b>Đến: <?= date('d/m/Y', strtotime($c['han_dung'])) ?></b><br>
          <?php if ($quaHan): ?>
            <small style="color:#b91c1c;font-weight:700">✕ Đã hết hạn</small>
          <?php elseif ($chuaMo): ?>
            <small style="color:#b45309;font-weight:700">⏳ Chưa tới ngày mở</small>
          <?php elseif ($soNgayCon === 0): ?>
            <small style="color:#b45309;font-weight:700">⚠ Hết hạn hôm nay</small>
          <?php else: ?>
            <small style="color:#15803d;font-weight:700">⏳ Còn <?= $soNgayCon ?> ngày</small>
          <?php endif; ?>
        <?php else: ?>
          <small style="color:var(--muted)">Chưa đặt hạn</small>
        <?php endif; ?>
      </td>
      <td>
        <?php if (!$c['hoat_dong']): ?>
          <span class="badge" style="background:#fdecea;color:#b24f4e;margin:0">Đã tắt</span>
        <?php elseif ($quaHan || (int)$c['con_lai'] <= 0): ?>
          <span class="badge" style="background:#fff6e0;color:#8a6200;margin:0">Hết hiệu lực</span>
        <?php elseif ($chuaMo): ?>
          <span class="badge" style="background:#eef6ff;color:#1d4ed8;margin:0">Sắp mở</span>
        <?php else: ?>
          <span class="badge" style="background:#e8f6ec;color:#1e7e34;margin:0">Đang hoạt động</span>
        <?php endif; ?>
      </td>
      <td style="white-space:nowrap">
        <a class="btn" style="padding:6px 12px;font-size:13px" href="ma-giam-gia.php?sua=<?= $c['id'] ?>#form">Sửa</a>
        <form method="post">
          <input type="hidden" name="action" value="toggle">
          <input type="hidden" name="id" value="<?= $c['id'] ?>">
          <button class="btn btn-outline" style="padding:6px 12px;font-size:13px" type="submit"><?= $c['hoat_dong'] ? 'Tắt' : 'Bật' ?></button>
        </form>
        <form method="post" onsubmit="return confirm('Xóa mã giảm giá này?')">
          <input type="hidden" name="action" value="delete">
          <input type="hidden" name="id" value="<?= $c['id'] ?>">
          <button class="btn btn-red" style="padding:6px 12px;font-size:13px" type="submit">Xóa</button>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$coupons): ?><tr><td colspan="8">Chưa có mã giảm giá.</td></tr><?php endif; ?>
</table>
</div>

<div class="admin-panel" id="form" style="max-width:660px;margin-top:24px">
  <div class="panel-head">
    <h2><?= (int)$f['id'] > 0 ? '✏ Sửa mã giảm giá: ' . e($f['ma']) : '➕ Tạo mã giảm giá mới (Có giới hạn thời gian)' ?></h2>
    <?php if ((int)$f['id'] > 0): ?><a class="btn btn-outline" style="padding:6px 12px;font-size:12.5px" href="ma-giam-gia.php">+ Chuyển sang tạo mới</a><?php endif; ?>
  </div>
  <?php if ($loi): ?><div class="alert alert-error"><?= e($loi) ?></div><?php endif; ?>
  <form class="form" method="post" style="box-shadow:none;border:0;padding:0;max-width:none;background:transparent">
  <input type="hidden" name="action" value="save">
  <input type="hidden" name="id" value="<?= (int)$f['id'] ?>">
  <label>Mã giảm giá *</label>
  <div style="display:flex;gap:8px">
    <input type="text" name="ma" id="couponCodeInput" value="<?= e($f['ma']) ?>" required placeholder="Ví dụ: SALE20">
    <button type="button" class="btn btn-outline" id="btnGenCode" style="white-space:nowrap">🎲 Tạo ngẫu nhiên</button>
  </div>
  <div class="cf-grid-2">
    <div>
      <label>Loại giảm giá</label>
      <select name="loai">
        <option value="phantram" <?= $f['loai'] === 'phantram' ? 'selected' : '' ?>>Phần trăm (%)</option>
        <option value="sotien" <?= $f['loai'] === 'sotien' ? 'selected' : '' ?>>Số tiền cố định (VNĐ)</option>
      </select>
    </div>
    <div>
      <label>Giá trị giảm *</label>
      <input type="number" name="gia_tri" min="1" value="<?= e($f['gia_tri']) ?>" required>
    </div>
  </div>
  <div class="cf-grid-2">
    <div>
      <label>Đơn tối thiểu (VNĐ)</label>
      <input type="number" name="don_toi_thieu" min="0" step="50000" value="<?= e($f['don_toi_thieu']) ?>">
    </div>
    <div>
      <label>Số lượt sử dụng *</label>
      <input type="number" name="con_lai" min="0" value="<?= e($f['con_lai']) ?>" required>
    </div>
  </div>
  <div class="cf-grid-2">
    <div>
      <label>Ngày bắt đầu hiệu lực *</label>
      <input type="date" name="ngay_bat_dau" id="cpStartDate" value="<?= e($f['ngay_bat_dau'] ?? $homNay) ?>" required>
    </div>
    <div>
      <label>Ngày hết hạn (Hạn sử dụng) *</label>
      <input type="date" name="han_dung" id="cpEndDate" value="<?= e($f['han_dung'] ?? '') ?>" required>
    </div>
  </div>
  <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;margin-top:8px">
    <small style="color:var(--muted);font-weight:600">Chọn nhanh thời hạn:</small>
    <button type="button" class="btn btn-outline cp-preset-days" data-days="7" style="padding:4px 10px;font-size:12px">+7 ngày</button>
    <button type="button" class="btn btn-outline cp-preset-days" data-days="15" style="padding:4px 10px;font-size:12px">+15 ngày</button>
    <button type="button" class="btn btn-outline cp-preset-days" data-days="30" style="padding:4px 10px;font-size:12px">+30 ngày</button>
    <button type="button" class="btn btn-outline cp-preset-days" data-days="90" style="padding:4px 10px;font-size:12px">+90 ngày</button>
  </div>
  <div>
    <label>Giới hạn dùng / mỗi tài khoản *</label>
    <input type="number" name="gioi_han_user" min="1" max="10" value="<?= e($f['gioi_han_user'] ?? '1') ?>" required>
  </div>
  <br>
  <button class="btn" type="submit"><?= (int)$f['id'] > 0 ? '💾 Lưu thay đổi' : '➕ Tạo mã giảm giá' ?></button>
  <?php if ((int)$f['id'] > 0): ?><a class="btn btn-red" href="ma-giam-gia.php">Hủy sửa</a><?php endif; ?>
  </form>
</div>

<script>
document.getElementById('btnGenCode').addEventListener('click', function(){
  var chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
  var out = 'PERFUME';
  for (var i = 0; i < 4; i++) out += chars.charAt(Math.floor(Math.random() * chars.length));
  document.getElementById('couponCodeInput').value = out;
});

document.querySelectorAll('.cp-preset-days').forEach(function(btn) {
  btn.addEventListener('click', function() {
    var days = parseInt(btn.getAttribute('data-days'), 10) || 30;
    var startEl = document.getElementById('cpStartDate');
    var endEl = document.getElementById('cpEndDate');
    var baseDate = (startEl && startEl.value) ? new Date(startEl.value + 'T00:00:00') : new Date();
    baseDate.setDate(baseDate.getDate() + days);
    var yyyy = baseDate.getFullYear();
    var mm = String(baseDate.getMonth() + 1).padStart(2, '0');
    var dd = String(baseDate.getDate()).padStart(2, '0');
    if (endEl) endEl.value = yyyy + '-' + mm + '-' + dd;
  });
});
</script>
<?php include '../includes/admin-footer.php'; ?>
