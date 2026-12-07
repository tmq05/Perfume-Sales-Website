<?php
require '../config/db.php';
$base = '../';
$title = 'Quản trị - Nhà cung cấp';
yeuCauAdmin();

$cols = ['ma_ncc', 'ten', 'nguoi_lien_he', 'sdt', 'email', 'dia_chi', 'quoc_gia', 'thuong_hieu_cung_cap', 'thoi_gian_giao', 'phuong_thuc_van_chuyen', 'lich_co_hang', 'dieu_khoan_tt', 'ghi_chu', 'trang_thai'];
$f = array_fill_keys($cols, '');
$f['thoi_gian_giao'] = 3;
$f['phuong_thuc_van_chuyen'] = 'Kho nội địa giao nhanh';
$f['lich_co_hang'] = 'Hàng có sẵn — Xuất kho Thứ 2 đến Thứ 7';
$f['dieu_khoan_tt'] = 'Công nợ 30 ngày';
$f['trang_thai'] = 'hoat_dong';
$f['id'] = 0;
$loi = '';

if (isset($_GET['sua'])) {
    $st = $pdo->prepare("SELECT * FROM suppliers WHERE id = ?");
    $st->execute([(int)$_GET['sua']]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    if ($row) $f = $row;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'toggle_status') {
        $sid = (int)($_POST['id'] ?? 0);
        if ($sid > 0) {
            $pdo->prepare("UPDATE suppliers SET trang_thai = IF(trang_thai = 'hoat_dong', 'tam_ngung', 'hoat_dong') WHERE id = ?")->execute([$sid]);
            $_SESSION['ncc_msg'] = "Đã cập nhật trạng thái nhà cung cấp #{$sid}!";
        }
        header('Location: nha-cung-cap.php');
        exit;
    }

    if ($action === 'delete') {
        $sid = (int)($_POST['id'] ?? 0);
        if ($sid > 0) {
            $pdo->prepare("UPDATE products SET supplier_id = NULL WHERE supplier_id = ?")->execute([$sid]);
            $pdo->prepare("DELETE FROM suppliers WHERE id = ?")->execute([$sid]);
            $_SESSION['ncc_msg'] = "Đã xóa nhà cung cấp #{$sid}!";
        }
        header('Location: nha-cung-cap.php');
        exit;
    }

    if ($action === 'assign_product') {
        $sid = (int)($_POST['supplier_id'] ?? 0);
        $pid = (int)($_POST['product_id'] ?? 0);
        if ($sid > 0 && $pid > 0) {
            $pdo->prepare("UPDATE products SET supplier_id = ? WHERE id = ?")->execute([$sid, $pid]);
            $_SESSION['ncc_msg'] = "Đã gán sản phẩm #{$pid} cho nhà cung cấp #{$sid}!";
        }
        header('Location: nha-cung-cap.php?chi_tiet=' . $sid . '#chi-tiet-ncc');
        exit;
    }

    if ($action === 'unassign_product') {
        $sid = (int)($_POST['supplier_id'] ?? 0);
        $pid = (int)($_POST['product_id'] ?? 0);
        if ($pid > 0) {
            $pdo->prepare("UPDATE products SET supplier_id = NULL WHERE id = ?")->execute([$pid]);
            $_SESSION['ncc_msg'] = "Đã gỡ sản phẩm #{$pid} khỏi nhà cung cấp!";
        }
        header('Location: nha-cung-cap.php?chi_tiet=' . $sid . '#chi-tiet-ncc');
        exit;
    }

    if ($action === 'save') {
        foreach ($cols as $c) $f[$c] = trim($_POST[$c] ?? '');
        $f['id'] = (int)($_POST['id'] ?? 0);
        $f['thoi_gian_giao'] = max(1, min(90, (int)($f['thoi_gian_giao'] ?: 3)));
        if ($f['phuong_thuc_van_chuyen'] === '') $f['phuong_thuc_van_chuyen'] = 'Kho nội địa giao nhanh';
        if ($f['lich_co_hang'] === '') $f['lich_co_hang'] = 'Hàng có sẵn — Xuất kho hàng ngày';
        if (!in_array($f['trang_thai'], ['hoat_dong', 'tam_ngung'], true)) {
            $f['trang_thai'] = 'hoat_dong';
        }

        if ($f['ten'] === '') {
            $loi = 'Vui lòng nhập tên nhà cung cấp.';
        } elseif ($f['email'] !== '' && !filter_var($f['email'], FILTER_VALIDATE_EMAIL)) {
            $loi = 'Địa chỉ email không hợp lệ.';
        } else {
            if ($f['ma_ncc'] === '') {
                $nextNum = (int)$pdo->query("SELECT COALESCE(MAX(id), 0) + 1 FROM suppliers")->fetchColumn();
                $f['ma_ncc'] = 'NCC-' . str_pad((string)$nextNum, 3, '0', STR_PAD_LEFT);
            }
            $data = [
                $f['ma_ncc'], $f['ten'], $f['nguoi_lien_he'], $f['sdt'], $f['email'],
                $f['dia_chi'], $f['quoc_gia'], $f['thuong_hieu_cung_cap'],
                (int)$f['thoi_gian_giao'], $f['phuong_thuc_van_chuyen'], $f['lich_co_hang'], $f['dieu_khoan_tt'],
                $f['ghi_chu'], $f['trang_thai']
            ];
            if ($f['id'] > 0) {
                $data[] = $f['id'];
                $pdo->prepare("UPDATE suppliers SET ma_ncc=?, ten=?, nguoi_lien_he=?, sdt=?, email=?, dia_chi=?, quoc_gia=?, thuong_hieu_cung_cap=?, thoi_gian_giao=?, phuong_thuc_van_chuyen=?, lich_co_hang=?, dieu_khoan_tt=?, ghi_chu=?, trang_thai=? WHERE id=?")->execute($data);
                $_SESSION['ncc_msg'] = 'Đã cập nhật thông tin & lịch giao hàng của nhà cung cấp #' . $f['id'] . '!';
            } else {
                $pdo->prepare("INSERT INTO suppliers (ma_ncc, ten, nguoi_lien_he, sdt, email, dia_chi, quoc_gia, thuong_hieu_cung_cap, thoi_gian_giao, phuong_thuc_van_chuyen, lich_co_hang, dieu_khoan_tt, ghi_chu, trang_thai) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)")->execute($data);
                $_SESSION['ncc_msg'] = 'Đã thêm nhà cung cấp mới kèm thời gian giao hàng thành công!';
            }
            header('Location: nha-cung-cap.php');
            exit;
        }
    }
}

$nccMsg = $_SESSION['ncc_msg'] ?? '';
unset($_SESSION['ncc_msg']);

$q = getStr('q');
$locTT = getStr('trang_thai');
$where = ['1=1'];
$params = [];
if ($q !== '') {
    $where[] = "(s.ma_ncc LIKE ? OR s.ten LIKE ? OR COALESCE(s.nguoi_lien_he,'') LIKE ? OR COALESCE(s.sdt,'') LIKE ? OR COALESCE(s.thuong_hieu_cung_cap,'') LIKE ?)";
    $params = array_merge($params, ["%$q%", "%$q%", "%$q%", "%$q%", "%$q%"]);
}
if (in_array($locTT, ['hoat_dong', 'tam_ngung'], true)) {
    $where[] = "s.trang_thai = ?";
    $params[] = $locTT;
}

$st = $pdo->prepare("SELECT s.*,
    (SELECT COUNT(*) FROM products p WHERE p.supplier_id = s.id) AS so_sp,
    (SELECT COALESCE(SUM(p.ton_kho), 0) FROM products p WHERE p.supplier_id = s.id) AS tong_ton,
    (SELECT COUNT(*) FROM stock_imports si WHERE si.supplier_id = s.id) AS so_lo_nhap,
    (SELECT COUNT(*) FROM stock_imports si WHERE si.supplier_id = s.id AND si.trang_thai_giao IN ('da_dat', 'dang_giao')) AS so_lo_dang_ve,
    (SELECT MIN(si.ngay_du_kien) FROM stock_imports si WHERE si.supplier_id = s.id AND si.trang_thai_giao IN ('da_dat', 'dang_giao')) AS ngay_ve_gan_nhat
    FROM suppliers s
    WHERE " . implode(' AND ', $where) . "
    ORDER BY s.id DESC");
$st->execute($params);
$suppliers = $st->fetchAll(PDO::FETCH_ASSOC);

// Xem chi tiết 1 nhà cung cấp nếu có ?chi_tiet=ID
$xemChiTiet = null;
$spCuaNcc = [];
$loNhapCuaNcc = [];
if (isset($_GET['chi_tiet'])) {
    $cid = (int)$_GET['chi_tiet'];
    $stCt = $pdo->prepare("SELECT * FROM suppliers WHERE id = ?");
    $stCt->execute([$cid]);
    $xemChiTiet = $stCt->fetch(PDO::FETCH_ASSOC) ?: null;
    if ($xemChiTiet) {
        $stSpNcc = $pdo->prepare("SELECT id, ten, thuong_hieu, gia, ton_kho, dung_tich FROM products WHERE supplier_id = ? ORDER BY id DESC");
        $stSpNcc->execute([$cid]);
        $spCuaNcc = $stSpNcc->fetchAll(PDO::FETCH_ASSOC);

        $stLoNcc = $pdo->prepare("SELECT si.*, p.ten AS ten_sp, p.thuong_hieu
            FROM stock_imports si
            LEFT JOIN products p ON p.id = si.product_id
            WHERE si.supplier_id = ?
            ORDER BY si.id DESC LIMIT 10");
        $stLoNcc->execute([$cid]);
        $loNhapCuaNcc = $stLoNcc->fetchAll(PDO::FETCH_ASSOC);
    }
}

$tongNCC = (int)$pdo->query("SELECT COUNT(*) FROM suppliers")->fetchColumn();
$nccHoatDong = (int)$pdo->query("SELECT COUNT(*) FROM suppliers WHERE trang_thai = 'hoat_dong'")->fetchColumn();
$nccTamNgung = (int)$pdo->query("SELECT COUNT(*) FROM suppliers WHERE trang_thai = 'tam_ngung'")->fetchColumn();
$spDaLienKet = (int)$pdo->query("SELECT COUNT(*) FROM products WHERE supplier_id IS NOT NULL")->fetchColumn();
$tgGiaoTB = round((float)$pdo->query("SELECT COALESCE(AVG(thoi_gian_giao), 3) FROM suppliers WHERE trang_thai = 'hoat_dong'")->fetchColumn(), 1);
$soLoDangChoVe = (int)$pdo->query("SELECT COUNT(*) FROM stock_imports WHERE trang_thai_giao IN ('da_dat', 'dang_giao')")->fetchColumn();

include '../includes/admin-header.php';
?>
<div class="panel-head" style="margin-bottom:16px">
  <h1 style="margin:0">🏭 Quản lý Nhà cung cấp (<?= $tongNCC ?>)</h1>
  <div class="report-actions">
    <a class="btn" href="#form">+ Thêm nhà cung cấp</a>
  </div>
</div>

<?php if ($nccMsg): ?><div class="alert alert-ok"><?= e($nccMsg) ?></div><?php endif; ?>

<div class="adm-mini-stats" style="grid-template-columns:repeat(5,1fr)">
  <a href="nha-cung-cap.php" class="ams-card <?= $locTT === '' ? 'active' : '' ?>">
    <small>Tổng nhà cung cấp</small><strong><?= $tongNCC ?></strong>
  </a>
  <a href="nha-cung-cap.php?trang_thai=hoat_dong" class="ams-card ams-green <?= $locTT === 'hoat_dong' ? 'active' : '' ?>">
    <small>Đang hợp tác</small><strong><?= $nccHoatDong ?></strong>
  </a>
  <div class="ams-card ams-amber">
    <small>Thời gian giao TB</small><strong>~<?= $tgGiaoTB ?> ngày</strong>
  </div>
  <a href="nhap-kho.php?tt_giao=dang_cho" class="ams-card <?= $soLoDangChoVe > 0 ? 'ams-rose' : '' ?>">
    <small>Lô hàng đang về kho</small><strong><?= $soLoDangChoVe ?> lô</strong>
  </a>
  <div class="ams-card ams-gold">
    <small>Sản phẩm đã gắn NCC</small><strong><?= $spDaLienKet ?></strong>
  </div>
</div>

<?php if ($xemChiTiet): ?>
  <?php
    $tgCt = max(1, (int)($xemChiTiet['thoi_gian_giao'] ?? 3));
    $ngayDuKienNeuDat = date('d/m/Y', strtotime("+{$tgCt} days"));
  ?>
  <div class="admin-panel" id="chi-tiet-ncc" style="margin-bottom:18px;border:1.5px solid #d9b08c;background:#fffcf8">
    <div class="panel-head" style="margin-bottom:12px">
      <div>
        <span class="badge" style="background:#f3e8ff;color:#6b21a8;margin:0 6px 0 0"><?= e($xemChiTiet['ma_ncc'] ?: ('NCC-' . $xemChiTiet['id'])) ?></span>
        <strong style="font-size:19px"><?= e($xemChiTiet['ten']) ?></strong>
      </div>
      <div style="display:flex;gap:8px;flex-wrap:wrap">
        <a class="btn" href="nhap-kho.php?chon_ncc=<?= (int)$xemChiTiet['id'] ?>#importForm">📥 Đặt nhập hàng từ NCC này</a>
        <a class="btn btn-outline" href="nha-cung-cap.php?sua=<?= (int)$xemChiTiet['id'] ?>#form">✏ Sửa NCC</a>
        <a class="btn btn-outline" href="nha-cung-cap.php">✕ Đóng chi tiết</a>
      </div>
    </div>
    <div class="cf-grid-2" style="gap:14px;font-size:14px">
      <div style="background:#fff;padding:12px 15px;border-radius:12px;border:1px solid #eee0d8">
        <strong style="display:block;color:var(--rose-deep);margin-bottom:6px">🏢 Thông tin Liên hệ &amp; Xuất xứ</strong>
        <p style="margin:4px 0"><b>Người liên hệ:</b> <?= e($xemChiTiet['nguoi_lien_he'] ?: '—') ?></p>
        <p style="margin:4px 0"><b>Điện thoại:</b> <?= e($xemChiTiet['sdt'] ?: '—') ?></p>
        <p style="margin:4px 0"><b>Email:</b> <?= e($xemChiTiet['email'] ?: '—') ?></p>
        <p style="margin:4px 0"><b>Quốc gia / Xuất xứ:</b> <?= e($xemChiTiet['quoc_gia'] ?: '—') ?></p>
        <p style="margin:4px 0"><b>Địa chỉ kho / trụ sở:</b> <?= e($xemChiTiet['dia_chi'] ?: '—') ?></p>
        <p style="margin:4px 0"><b>Thương hiệu cung cấp:</b> <?= e($xemChiTiet['thuong_hieu_cung_cap'] ?: '—') ?></p>
      </div>
      <div style="background:#fdf6ee;padding:12px 15px;border-radius:12px;border:1px solid #ead4b8">
        <strong style="display:block;color:#8a5210;margin-bottom:6px">🚚 Tiến độ Cung ứng &amp; Thời gian Giao hàng</strong>
        <p style="margin:4px 0"><b>Thời gian giao hàng cam kết:</b> <span class="badge" style="background:#fff3d6;color:#8a5210;margin:0">⏱ ~<?= $tgCt ?> ngày</span></p>
        <p style="margin:4px 0"><b>Dự kiến có hàng (nếu đặt hôm nay):</b> <b style="color:#1e7e34">📦 Ngày <?= $ngayDuKienNeuDat ?></b></p>
        <p style="margin:4px 0"><b>Phương thức vận chuyển:</b> <?= e($xemChiTiet['phuong_thuc_van_chuyen'] ?: 'Kho nội địa giao nhanh') ?></p>
        <p style="margin:4px 0"><b>Lịch xuất kho / Có hàng:</b> <?= e($xemChiTiet['lich_co_hang'] ?: 'Hàng có sẵn — Xuất kho hàng ngày') ?></p>
        <p style="margin:4px 0"><b>Điều khoản thanh toán:</b> <?= e($xemChiTiet['dieu_khoan_tt'] ?: 'Công nợ 30 ngày') ?></p>
        <p style="margin:4px 0"><b>Trạng thái:</b> <?= $xemChiTiet['trang_thai'] === 'hoat_dong' ? '<span style="color:#1e7e34;font-weight:700">✓ Đang hợp tác</span>' : '<span style="color:#b24f4e;font-weight:700">⏸ Tạm ngưng</span>' ?></p>
      </div>
    </div>

    <?php if ($loNhapCuaNcc): ?>
      <hr style="border:none;border-top:1px solid var(--line);margin:14px 0">
      <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px">
        <h3 style="margin:0;font-size:15.5px">🚚 Lịch sử &amp; Tiến độ các lô nhập hàng từ NCC này (<?= count($loNhapCuaNcc) ?> lô gần nhất)</h3>
        <a href="nhap-kho.php?ncc=<?= (int)$xemChiTiet['id'] ?>" style="font-size:13px;font-weight:700;color:var(--rose-deep);text-decoration:none">Xem tất cả tại Nhập kho &rarr;</a>
      </div>
      <div class="table-wrap" style="margin:0 0 14px">
        <table>
          <tr>
            <th>Mã phiếu</th>
            <th>Sản phẩm</th>
            <th>SL</th>
            <th>Ngày đặt hàng</th>
            <th>Bao giờ có hàng (Dự kiến)</th>
            <th>Nhận thực tế &amp; Vận chuyển</th>
            <th>Trạng thái lô hàng</th>
          </tr>
          <?php foreach ($loNhapCuaNcc as $lo): ?>
            <?php
              $ttG = $lo['trang_thai_giao'] ?? 'da_nhap';
              $ngayDkStr = !empty($lo['ngay_du_kien']) ? date('d/m/Y', strtotime($lo['ngay_du_kien'])) : '—';
              $diffDays = !empty($lo['ngay_du_kien']) ? (int)floor((strtotime($lo['ngay_du_kien'] . ' 00:00:00') - strtotime(date('Y-m-d') . ' 00:00:00')) / 86400) : 0;
            ?>
            <tr>
              <td><a href="phieu-nhap.php?id=<?= (int)$lo['id'] ?>" target="_blank" style="text-decoration:none"><span class="adm-oid"><?= e($lo['ma_phieu']) ?></span></a></td>
              <td><b><?= e($lo['ten_sp'] ?: 'SP đã xóa') ?></b></td>
              <td><b>+<?= (int)$lo['so_luong'] ?></b></td>
              <td><small><?= date('d/m/Y H:i', strtotime($lo['ngay_nhap'])) ?></small></td>
              <td>
                <b>📅 <?= $ngayDkStr ?></b>
                <?php if (in_array($ttG, ['da_dat', 'dang_giao'], true)): ?>
                  <br>
                  <?php if ($diffDays > 0): ?>
                    <small style="color:#0369a1;font-weight:700">🕒 Còn <?= $diffDays ?> ngày có hàng</small>
                  <?php elseif ($diffDays === 0): ?>
                    <small style="color:#b45309;font-weight:700">🔔 Dự kiến hôm nay hàng về!</small>
                  <?php else: ?>
                    <small style="color:#b91c1c;font-weight:700">⚠ Trễ hẹn <?= abs($diffDays) ?> ngày</small>
                  <?php endif; ?>
                <?php endif; ?>
              </td>
              <td>
                <?php if (!empty($lo['ngay_nhan_thuc_te']) && $ttG === 'da_nhap'): ?>
                  <small style="color:#1e7e34;font-weight:700">✓ Đã nhận: <?= date('d/m/Y H:i', strtotime($lo['ngay_nhan_thuc_te'])) ?></small><br>
                <?php endif; ?>
                <small style="color:var(--muted)"><?= e($lo['phuong_thuc_giao'] ?: ($xemChiTiet['phuong_thuc_van_chuyen'] ?: 'Vận chuyển tiêu chuẩn')) ?><?= !empty($lo['ma_van_don']) ? ' · VĐ: ' . e($lo['ma_van_don']) : '' ?></small>
              </td>
              <td>
                <?php if ($ttG === 'da_nhap'): ?>
                  <span class="badge" style="background:#e8f6ec;color:#1e7e34;margin:0">✅ Đã về kho</span>
                <?php elseif ($ttG === 'dang_giao'): ?>
                  <span class="badge" style="background:#e0f2fe;color:#0369a1;margin:0">🚚 Đang vận chuyển</span>
                <?php else: ?>
                  <span class="badge" style="background:#fff3d6;color:#b45309;margin:0">⏳ Đã đặt NCC</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </table>
      </div>
    <?php endif; ?>
    <hr style="border:none;border-top:1px solid var(--line);margin:14px 0">
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:10px">
      <h3 style="margin:0;font-size:15px">🧴 Sản phẩm đang liên kết từ nhà cung cấp này (<?= count($spCuaNcc) ?>)</h3>
      <?php
        $spKhacNcc = $pdo->prepare("SELECT id, ten, thuong_hieu FROM products WHERE supplier_id IS NULL OR supplier_id <> ? ORDER BY thuong_hieu ASC, ten ASC");
        $spKhacNcc->execute([(int)$xemChiTiet['id']]);
        $dsSpThem = $spKhacNcc->fetchAll(PDO::FETCH_ASSOC);
      ?>
      <?php if ($dsSpThem): ?>
        <form method="post" style="display:flex;gap:6px;align-items:center;margin:0">
          <input type="hidden" name="action" value="assign_product">
          <input type="hidden" name="supplier_id" value="<?= (int)$xemChiTiet['id'] ?>">
          <select name="product_id" required style="width:auto;max-width:300px;padding:6px 10px;font-size:13px">
            <option value="">-- Chọn SP để gán vào NCC này --</option>
            <?php foreach ($dsSpThem as $spOpt): ?>
              <option value="<?= (int)$spOpt['id'] ?>"><?= e($spOpt['thuong_hieu'] . ' — ' . $spOpt['ten']) ?></option>
            <?php endforeach; ?>
          </select>
          <button type="submit" class="btn" style="padding:6px 12px;font-size:12.5px">+ Gán SP</button>
        </form>
      <?php endif; ?>
    </div>
    <?php if (!$spCuaNcc): ?>
      <p style="margin:0;color:var(--muted);font-size:13.5px">Chưa có sản phẩm nào gắn với nhà cung cấp này. Bạn có thể chọn nhanh ở ô bên trên hoặc chỉnh sửa tại trang <a href="san-pham.php">Quản lý sản phẩm</a>.</p>
    <?php else: ?>
      <div class="table-wrap" style="margin:0">
        <table>
          <tr><th>ID</th><th>Tên sản phẩm</th><th>Thương hiệu</th><th>Dung tích</th><th>Giá bán</th><th>Tồn kho</th><th>Thao tác</th></tr>
          <?php foreach ($spCuaNcc as $sp): ?>
            <tr>
              <td>#<?= (int)$sp['id'] ?></td>
              <td><a href="san-pham.php?sua=<?= (int)$sp['id'] ?>#form" style="font-weight:600;text-decoration:none"><?= e($sp['ten']) ?></a></td>
              <td><?= e($sp['thuong_hieu']) ?></td>
              <td><?= (int)$sp['dung_tich'] ?>ml</td>
              <td><b><?= money($sp['gia']) ?></b></td>
              <td><?= (int)$sp['ton_kho'] ?></td>
              <td>
                <form method="post" style="margin:0" onsubmit="return confirm('Gỡ sản phẩm này khỏi nhà cung cấp?')">
                  <input type="hidden" name="action" value="unassign_product">
                  <input type="hidden" name="supplier_id" value="<?= (int)$xemChiTiet['id'] ?>">
                  <input type="hidden" name="product_id" value="<?= (int)$sp['id'] ?>">
                  <button type="submit" class="btn btn-outline" style="padding:4px 8px;font-size:12px">Gỡ</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </table>
      </div>
    <?php endif; ?>
  </div>
<?php endif; ?>

<form method="get" class="admin-panel order-filter-bar" style="margin-bottom:16px;padding:14px 18px">
  <input type="text" name="q" placeholder="🔍 Tìm mã NCC, tên công ty, người liên hệ, SĐT, thương hiệu..." value="<?= e($q) ?>">
  <select name="trang_thai">
    <option value="">Tất cả trạng thái</option>
    <option value="hoat_dong" <?= $locTT === 'hoat_dong' ? 'selected' : '' ?>>Đang hợp tác</option>
    <option value="tam_ngung" <?= $locTT === 'tam_ngung' ? 'selected' : '' ?>>Tạm ngưng</option>
  </select>
  <button type="submit" class="btn">Tìm kiếm</button>
  <?php if ($q !== '' || $locTT !== ''): ?><a href="nha-cung-cap.php" class="btn btn-outline">Bỏ lọc</a><?php endif; ?>
</form>

<div class="table-wrap">
<table>
  <tr>
    <th>Mã NCC</th>
    <th>Nhà cung cấp &amp; Liên hệ</th>
    <th>Thương hiệu cung cấp</th>
    <th>⏱ Thời gian giao &amp; Lịch có hàng</th>
    <th>Sản phẩm &amp; Tiến độ lô nhập</th>
    <th>Trạng thái</th>
    <th>Thao tác</th>
  </tr>
  <?php foreach ($suppliers as $s): ?>
    <?php
      $hd = ($s['trang_thai'] ?? 'hoat_dong') === 'hoat_dong';
      $tgGiao = max(1, (int)($s['thoi_gian_giao'] ?? 3));
      $ngayCoHangDuKien = date('d/m/Y', strtotime("+{$tgGiao} days"));
    ?>
    <tr style="<?= !$hd ? 'opacity:0.7;background:#fff8f8' : '' ?>">
      <td style="white-space:nowrap"><span class="adm-oid"><?= e($s['ma_ncc'] ?: ('NCC-' . $s['id'])) ?></span></td>
      <td>
        <b><?= e($s['ten']) ?></b>
        <?php if (!empty($s['quoc_gia'])): ?><span class="badge" style="margin-left:4px;font-size:11px;padding:2px 7px"><?= e($s['quoc_gia']) ?></span><?php endif; ?>
        <?php if (!empty($s['nguoi_lien_he']) || !empty($s['sdt'])): ?>
          <br><small>👤 <?= e($s['nguoi_lien_he'] ?: '—') ?><?= !empty($s['sdt']) ? ' · 📞 ' . e($s['sdt']) : '' ?></small>
        <?php endif; ?>
        <?php if (!empty($s['dia_chi'])): ?><br><small style="color:var(--muted)">📍 <?= e(mb_strimwidth($s['dia_chi'], 0, 48, '...')) ?></small><?php endif; ?>
      </td>
      <td style="max-width:210px">
        <small style="font-weight:600;color:#4a2028"><?= e($s['thuong_hieu_cung_cap'] ?: '—') ?></small>
        <?php if (!empty($s['dieu_khoan_tt'])): ?><br><small style="color:#8a5210">💳 <?= e($s['dieu_khoan_tt']) ?></small><?php endif; ?>
      </td>
      <td style="min-width:235px">
        <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;margin-bottom:4px">
          <span class="badge" style="margin:0;background:#fff3d6;color:#8a5210;border:1px solid #ebd29c">⏱ Giao ~<?= $tgGiao ?> ngày</span>
          <small style="font-weight:700;color:#1e7e34">📦 Đặt hôm nay &rarr; <?= $ngayCoHangDuKien ?></small>
        </div>
        <small style="display:block;color:#3d2428">🚚 <?= e($s['phuong_thuc_van_chuyen'] ?: 'Kho nội địa giao nhanh') ?></small>
        <small style="display:block;color:var(--muted)">📅 Lịch có hàng: <b><?= e($s['lich_co_hang'] ?: 'Hàng có sẵn mỗi ngày') ?></b></small>
      </td>
      <td style="white-space:nowrap">
        <b><?= (int)$s['so_sp'] ?> SP</b> · <small style="color:var(--muted)">Kho: <?= (int)$s['tong_ton'] ?> chai</small><br>
        <small style="color:var(--muted)">Đã lập: <b><?= (int)$s['so_lo_nhap'] ?> phiếu nhập</b></small>
        <?php if ((int)$s['so_lo_dang_ve'] > 0): ?>
          <br>
          <a href="nhap-kho.php?ncc=<?= (int)$s['id'] ?>&tt_giao=dang_cho" style="text-decoration:none;display:inline-block;margin-top:3px">
            <span class="badge" style="margin:0;background:#e0f2fe;color:#0369a1;border:1px solid #bae6fd">
              🚚 <?= (int)$s['so_lo_dang_ve'] ?> lô đang về<?= !empty($s['ngay_ve_gan_nhat']) ? ' (' . date('d/m', strtotime($s['ngay_ve_gan_nhat'])) . ')' : '' ?>
            </span>
          </a>
        <?php endif; ?>
      </td>
      <td style="white-space:nowrap">
        <form method="post" style="margin:0">
          <input type="hidden" name="action" value="toggle_status">
          <input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
          <button type="submit" class="badge" style="border:0;cursor:pointer;margin:0;padding:5px 10px;background:<?= $hd ? '#e8f6ec' : '#fdecea' ?>;color:<?= $hd ? '#1e7e34' : '#b24f4e' ?>">
            <?= $hd ? '✓ Đang hợp tác' : '⏸ Tạm ngưng' ?>
          </button>
        </form>
      </td>
      <td style="white-space:nowrap">
        <a class="btn" style="padding:5px 10px;font-size:12.5px;background:#8a5210" href="nhap-kho.php?chon_ncc=<?= (int)$s['id'] ?>#importForm" title="Đặt nhập hàng từ nhà cung cấp này">📥 Đặt nhập</a>
        <a class="btn btn-outline" style="padding:5px 10px;font-size:12.5px" href="nha-cung-cap.php?chi_tiet=<?= (int)$s['id'] ?>#chi-tiet-ncc">👁 Chi tiết</a>
        <a class="btn btn-outline" style="padding:5px 10px;font-size:12.5px" href="nha-cung-cap.php?sua=<?= (int)$s['id'] ?>#form">Sửa</a>
        <form method="post" style="display:inline" onsubmit="return confirm('Xóa nhà cung cấp này? Các sản phẩm liên kết sẽ giữ nguyên nhưng bỏ gắn nhà cung cấp.')">
          <input type="hidden" name="action" value="delete">
          <input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
          <button type="submit" class="btn btn-red" style="padding:5px 10px;font-size:12.5px">Xóa</button>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$suppliers): ?>
    <tr><td colspan="7">Không tìm thấy nhà cung cấp nào.</td></tr>
  <?php endif; ?>
</table>
</div>

<h2 id="form" style="margin-top:26px"><?= $f['id'] > 0 ? '✏ Sửa nhà cung cấp #' . (int)$f['id'] : '➕ Thêm nhà cung cấp mới' ?></h2>
<?php if ($loi): ?><div class="alert alert-error"><?= e($loi) ?></div><?php endif; ?>

<form class="form" method="post" style="max-width:860px">
  <input type="hidden" name="action" value="save">
  <input type="hidden" name="id" value="<?= (int)$f['id'] ?>">
  <div class="cf-grid-2">
    <div>
      <label>Mã nhà cung cấp (để trống sẽ tự tạo)</label>
      <input type="text" name="ma_ncc" value="<?= e($f['ma_ncc']) ?>" placeholder="VD: NCC-005">
    </div>
    <div>
      <label>Tên nhà cung cấp *</label>
      <input type="text" name="ten" value="<?= e($f['ten']) ?>" required placeholder="VD: LVMH Fragrance Brands Vietnam">
    </div>
  </div>
  <div class="cf-grid-2">
    <div>
      <label>Người liên hệ</label>
      <input type="text" name="nguoi_lien_he" value="<?= e($f['nguoi_lien_he']) ?>" placeholder="Họ tên đầu mối phụ trách">
    </div>
    <div>
      <label>Số điện thoại</label>
      <input type="text" name="sdt" value="<?= e($f['sdt']) ?>" placeholder="VD: 0909 123 456">
    </div>
  </div>
  <div class="cf-grid-2">
    <div>
      <label>Email đặt hàng</label>
      <input type="email" name="email" value="<?= e($f['email']) ?>" placeholder="sales@company.com">
    </div>
    <div>
      <label>Quốc gia / Xuất xứ nguồn hàng</label>
      <input type="text" name="quoc_gia" value="<?= e($f['quoc_gia']) ?>" placeholder="VD: Pháp, Ý, Anh, Việt Nam...">
    </div>
  </div>
  <div class="cf-grid-2">
    <div>
      <label>Địa chỉ kho / trụ sở</label>
      <input type="text" name="dia_chi" value="<?= e($f['dia_chi']) ?>" placeholder="Địa chỉ trụ sở hoặc kho xuất hàng">
    </div>
    <div>
      <label>Trạng thái hợp tác</label>
      <select name="trang_thai">
        <option value="hoat_dong" <?= ($f['trang_thai'] ?? 'hoat_dong') === 'hoat_dong' ? 'selected' : '' ?>>Đang hợp tác</option>
        <option value="tam_ngung" <?= ($f['trang_thai'] ?? '') === 'tam_ngung' ? 'selected' : '' ?>>Tạm ngưng</option>
      </select>
    </div>
  </div>

  <div style="margin:12px 0;padding:16px 18px;background:#fdf7ef;border:1.5px solid #e6cfa8;border-radius:14px">
    <strong style="display:block;color:#8a5210;font-size:15px;margin-bottom:10px">🚚 Thiết lập Thời gian Giao hàng &amp; Lịch có hàng (Tự động tính ngày hàng về khi Nhập kho)</strong>
    <div class="cf-grid-2">
      <div>
        <label>⏱ Thời gian giao hàng dự kiến (Số ngày từ lúc đặt đến lúc hàng về kho) *</label>
        <input type="number" name="thoi_gian_giao" min="1" max="90" value="<?= (int)($f['thoi_gian_giao'] ?: 3) ?>" required>
      </div>
      <div>
        <label>✈️ Phương thức vận chuyển chính</label>
        <input type="text" name="phuong_thuc_van_chuyen" list="shipMethodList" value="<?= e($f['phuong_thuc_van_chuyen']) ?>" placeholder="VD: Đường bay Air Cargo Quốc tế...">
        <datalist id="shipMethodList">
          <option value="Kho nội địa giao nhanh (Xe lạnh bảo quản)">
          <option value="Vận chuyển nội địa & Kho ngoại quan">
          <option value="Đường bay Air Cargo Quốc tế (Paris → TP.HCM)">
          <option value="Chuyển phát nhanh Quốc tế DHL / FedEx">
          <option value="Đường biển Container chính ngạch">
        </datalist>
      </div>
    </div>
    <div class="cf-grid-2" style="margin-top:10px">
      <div>
        <label>📅 Bao giờ có hàng / Lịch xuất kho của Nhà cung cấp</label>
        <input type="text" name="lich_co_hang" list="supplyScheduleList" value="<?= e($f['lich_co_hang']) ?>" placeholder="VD: Thứ 2, Thứ 4 & Thứ 6 hàng tuần">
        <datalist id="supplyScheduleList">
          <option value="Hàng có sẵn — Xuất kho Thứ 2 đến Thứ 7">
          <option value="Thứ 2, Thứ 4 & Thứ 6 hàng tuần">
          <option value="Chuyến bay hàng về Thứ 3 & Thứ 7 hàng tuần">
          <option value="Đầu tuần (Thứ 2) & Giữa tuần (Thứ 5)">
          <option value="Đặt trước (Pre-order) — Chốt chuyến mỗi tuần">
        </datalist>
      </div>
      <div>
        <label>💳 Điều khoản thanh toán &amp; Chiết khấu</label>
        <input type="text" name="dieu_khoan_tt" value="<?= e($f['dieu_khoan_tt']) ?>" placeholder="VD: Công nợ 30 ngày · Chiết khấu 35%">
      </div>
    </div>
  </div>

  <label>Thương hiệu cung cấp</label>
  <input type="text" name="thuong_hieu_cung_cap" value="<?= e($f['thuong_hieu_cung_cap']) ?>" placeholder="VD: Dior, Chanel, Creed, YSL...">
  <label>Ghi chú thêm (quy cách đóng gói, bảo hiểm hàng hóa, đầu mối kho...)</label>
  <textarea name="ghi_chu" rows="3"><?= e($f['ghi_chu']) ?></textarea>
  <button class="btn" type="submit"><?= $f['id'] > 0 ? '💾 Lưu thay đổi' : '➕ Thêm nhà cung cấp' ?></button>
  <?php if ($f['id'] > 0): ?><a class="btn btn-red" href="nha-cung-cap.php">Hủy sửa</a><?php endif; ?>
</form>

<?php include '../includes/admin-footer.php'; ?>
