<?php
require '../config/db.php';
$base = '../';
$title = 'Quản trị - Phiếu nhập kho';
yeuCauAdmin();

$loi = '';
$nkMsg = $_SESSION['nk_msg'] ?? '';
$lastPhieuId = (int)($_SESSION['nk_last_id'] ?? 0);
unset($_SESSION['nk_msg'], $_SESSION['nk_last_id']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // Nhập kho nhanh 1 sản phẩm
    if ($action === 'nhap_kho_nhanh') {
        $pid = (int)($_POST['product_id'] ?? 0);
        $sl = max(1, (int)($_POST['so_luong'] ?? 20));
        if ($pid > 0) {
            $pdo->prepare("UPDATE products SET ton_kho = ton_kho + ? WHERE id = ?")->execute([$sl, $pid]);
            $_SESSION['nk_msg'] = "Đã nhập thêm +{$sl} sản phẩm vào kho!";
        }
        header('Location: nhap-kho.php');
        exit;
    }

    // Nhập kho đồng loạt cho các sản phẩm sắp hết
    if ($action === 'nhap_kho_dong_loat') {
        $pdo->exec("UPDATE products SET ton_kho = ton_kho + 20 WHERE ton_kho <= 5");
        $_SESSION['nk_msg'] = 'Đã nhập thêm +20 sản phẩm cho tất cả mặt hàng sắp hết / hết hàng!';
        header('Location: nhap-kho.php');
        exit;
    }

    // Xả kho nhanh (giảm giá Flash Sale cho sản phẩm tồn lâu / bán chậm)
    if ($action === 'xa_kho_nhanh') {
        $pid = (int)($_POST['product_id'] ?? 0);
        $pt = max(5, min(50, (int)($_POST['phan_tram'] ?? 15)));
        if ($pid > 0) {
            $pdo->prepare("UPDATE products SET gia_cu = IF(gia_cu IS NULL OR gia_cu = 0, gia, gia_cu) WHERE id = ?")->execute([$pid]);
            $pdo->prepare("UPDATE products SET gia = GREATEST(10000, ROUND((gia_cu * (100 - ?)) / 100, -4)) WHERE id = ? AND gia_cu > 0")->execute([$pt, $pid]);
            $_SESSION['nk_msg'] = "Đã giảm {$pt}% để xả kho nhanh cho sản phẩm #{$pid}!";
        }
        header('Location: nhap-kho.php');
        exit;
    }

    if ($action === 'create') {
        $supplierId = (int)($_POST['supplier_id'] ?? 0);
        $productId = (int)($_POST['product_id'] ?? 0);
        $soLuong = (int)($_POST['so_luong'] ?? 0);
        $giaNhap = (int)($_POST['gia_nhap'] ?? 0);
        $trangThaiGiao = trim($_POST['trang_thai_giao'] ?? 'da_nhap');
        if (!in_array($trangThaiGiao, ['da_dat', 'dang_giao', 'da_nhap'], true)) {
            $trangThaiGiao = 'da_nhap';
        }
        $ngayDuKien = trim($_POST['ngay_du_kien'] ?? '');
        $phuongThucGiao = mb_substr(trim($_POST['phuong_thuc_giao'] ?? ''), 0, 100);
        $maVanDon = mb_substr(trim($_POST['ma_van_don'] ?? ''), 0, 60);
        $ghiChu = mb_substr(trim($_POST['ghi_chu'] ?? ''), 0, 255);

        if ($productId <= 0) {
            $loi = 'Vui lòng chọn sản phẩm cần nhập kho.';
        } elseif ($soLuong <= 0) {
            $loi = 'Số lượng nhập phải lớn hơn 0.';
        } elseif ($giaNhap < 0) {
            $loi = 'Đơn giá nhập không hợp lệ.';
        } else {
            try {
                $pdo->beginTransaction();
                $nextId = (int)$pdo->query("SELECT COALESCE(MAX(id), 0) + 1 FROM stock_imports")->fetchColumn();
                $maPhieu = 'PNK-' . date('Ymd') . '-' . str_pad((string)$nextId, 3, '0', STR_PAD_LEFT);
                $tongTien = $soLuong * $giaNhap;
                $nguoiNhap = $_SESSION['admin']['ten'] ?? 'Quản trị viên';

                // Nếu chưa chọn ngày dự kiến có hàng thì tự tính theo thời gian giao của Nhà cung cấp
                if ($ngayDuKien === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $ngayDuKien)) {
                    $tgNcc = 3;
                    if ($supplierId > 0) {
                        $stTg = $pdo->prepare("SELECT thoi_gian_giao, phuong_thuc_van_chuyen FROM suppliers WHERE id = ?");
                        $stTg->execute([$supplierId]);
                        $rNcc = $stTg->fetch(PDO::FETCH_ASSOC);
                        if ($rNcc) {
                            $tgNcc = max(1, (int)$rNcc['thoi_gian_giao']);
                            if ($phuongThucGiao === '' && !empty($rNcc['phuong_thuc_van_chuyen'])) {
                                $phuongThucGiao = $rNcc['phuong_thuc_van_chuyen'];
                            }
                        }
                    }
                    $ngayDuKien = ($trangThaiGiao === 'da_nhap') ? date('Y-m-d') : date('Y-m-d', strtotime("+{$tgNcc} days"));
                }

                $daCongKho = ($trangThaiGiao === 'da_nhap') ? 1 : 0;
                $ngayNhanThucTe = ($trangThaiGiao === 'da_nhap') ? date('Y-m-d H:i:s') : null;

                $pdo->prepare("INSERT INTO stock_imports (ma_phieu, supplier_id, product_id, so_luong, gia_nhap, tong_tien, nguoi_nhap, ghi_chu, trang_thai_giao, ngay_du_kien, ngay_nhan_thuc_te, phuong_thuc_giao, ma_van_don, da_cong_kho) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)")
                    ->execute([$maPhieu, $supplierId > 0 ? $supplierId : null, $productId, $soLuong, $giaNhap, $tongTien, $nguoiNhap, $ghiChu, $trangThaiGiao, $ngayDuKien, $ngayNhanThucTe, $phuongThucGiao ?: null, $maVanDon ?: null, $daCongKho]);
                $newPhieuId = (int)$pdo->lastInsertId();

                // Nếu hàng đã về kho ngay thì cộng tồn kho luôn; nếu đang đặt/vận chuyển thì chỉ gắn NCC và chờ xác nhận hàng về mới cộng kho
                if ($daCongKho === 1) {
                    if ($supplierId > 0) {
                        $pdo->prepare("UPDATE products SET ton_kho = ton_kho + ?, supplier_id = COALESCE(supplier_id, ?) WHERE id = ?")
                            ->execute([$soLuong, $supplierId, $productId]);
                    } else {
                        $pdo->prepare("UPDATE products SET ton_kho = ton_kho + ? WHERE id = ?")
                            ->execute([$soLuong, $productId]);
                    }
                    $_SESSION['nk_msg'] = "Đã lập phiếu nhập {$maPhieu} (+{$soLuong} chai) và cộng ngay vào tồn kho!";
                } else {
                    if ($supplierId > 0) {
                        $pdo->prepare("UPDATE products SET supplier_id = COALESCE(supplier_id, ?) WHERE id = ?")
                            ->execute([$supplierId, $productId]);
                    }
                    $ngayVeFmt = date('d/m/Y', strtotime($ngayDuKien));
                    $_SESSION['nk_msg'] = "Đã lập đơn đặt nhập {$maPhieu} ({$soLuong} chai) — Dự kiến có hàng ngày {$ngayVeFmt}. Khi hàng về hãy bấm 'Nhận hàng & Cộng kho'!";
                }

                $pdo->commit();
                $_SESSION['nk_last_id'] = $newPhieuId;
                header('Location: nhap-kho.php');
                exit;
            } catch (Exception $ex) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                $loi = 'Không thể lưu phiếu nhập kho: ' . $ex->getMessage();
            }
        }
    }

    // Xác nhận hàng từ Nhà cung cấp đã về tới kho -> tự động cộng tồn kho
    if ($action === 'xac_nhan_hang_ve') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            try {
                $pdo->beginTransaction();
                $st = $pdo->prepare("SELECT id, ma_phieu, product_id, so_luong, da_cong_kho FROM stock_imports WHERE id = ? FOR UPDATE");
                $st->execute([$id]);
                $row = $st->fetch(PDO::FETCH_ASSOC);
                if ($row) {
                    if ((int)$row['da_cong_kho'] === 0) {
                        $pdo->prepare("UPDATE products SET ton_kho = ton_kho + ? WHERE id = ?")
                            ->execute([(int)$row['so_luong'], (int)$row['product_id']]);
                    }
                    $pdo->prepare("UPDATE stock_imports SET trang_thai_giao = 'da_nhap', da_cong_kho = 1, ngay_nhan_thuc_te = NOW() WHERE id = ?")
                        ->execute([$id]);
                    $_SESSION['nk_msg'] = "✅ Lô hàng {$row['ma_phieu']} đã về kho! Hệ thống đã tự động cộng +{$row['so_luong']} chai vào tồn kho sản phẩm.";
                }
                $pdo->commit();
            } catch (Exception $ex) {
                if ($pdo->inTransaction()) $pdo->rollBack();
            }
        }
        header('Location: nhap-kho.php');
        exit;
    }

    // Cập nhật tiến độ giao hàng / đổi ngày dự kiến có hàng / mã vận đơn
    if ($action === 'cap_nhat_tien_do') {
        $id = (int)($_POST['id'] ?? 0);
        $ttMoi = trim($_POST['trang_thai_giao'] ?? 'dang_giao');
        $ngayDkMoi = trim($_POST['ngay_du_kien'] ?? '');
        $mvdMoi = mb_substr(trim($_POST['ma_van_don'] ?? ''), 0, 60);
        if ($id > 0 && in_array($ttMoi, ['da_dat', 'dang_giao'], true)) {
            $sqlUp = "UPDATE stock_imports SET trang_thai_giao = ?, ma_van_don = COALESCE(NULLIF(?, ''), ma_van_don)";
            $parUp = [$ttMoi, $mvdMoi];
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $ngayDkMoi)) {
                $sqlUp .= ", ngay_du_kien = ?";
                $parUp[] = $ngayDkMoi;
            }
            $sqlUp .= " WHERE id = ?";
            $parUp[] = $id;
            $pdo->prepare($sqlUp)->execute($parUp);
            $_SESSION['nk_msg'] = "🚚 Đã cập nhật tiến độ giao hàng & lịch có hàng cho phiếu nhập #{$id}!";
        }
        header('Location: nhap-kho.php');
        exit;
    }

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            try {
                $pdo->beginTransaction();
                $st = $pdo->prepare("SELECT product_id, so_luong, ma_phieu, da_cong_kho FROM stock_imports WHERE id = ? FOR UPDATE");
                $st->execute([$id]);
                $row = $st->fetch(PDO::FETCH_ASSOC);
                if ($row) {
                    if ((int)($row['da_cong_kho'] ?? 1) === 1) {
                        $pdo->prepare("UPDATE products SET ton_kho = GREATEST(ton_kho - ?, 0) WHERE id = ?")
                            ->execute([(int)$row['so_luong'], (int)$row['product_id']]);
                    }
                    $pdo->prepare("DELETE FROM stock_imports WHERE id = ?")->execute([$id]);
                    $_SESSION['nk_msg'] = "Đã xóa phiếu {$row['ma_phieu']}" . ((int)($row['da_cong_kho'] ?? 1) === 1 ? " và trừ lại {$row['so_luong']} tồn kho." : ".");
                }
                $pdo->commit();
            } catch (Exception $ex) {
                if ($pdo->inTransaction()) $pdo->rollBack();
            }
        }
        header('Location: nhap-kho.php');
        exit;
    }
}

$dsNCC = $pdo->query("SELECT id, ma_ncc, ten, COALESCE(thoi_gian_giao, 3) AS thoi_gian_giao, COALESCE(phuong_thuc_van_chuyen, 'Kho nội địa giao nhanh') AS phuong_thuc_van_chuyen, COALESCE(lich_co_hang, 'Hàng có sẵn mỗi ngày') AS lich_co_hang, COALESCE(dieu_khoan_tt, 'Công nợ 30 ngày') AS dieu_khoan_tt FROM suppliers ORDER BY ten ASC")->fetchAll(PDO::FETCH_ASSOC);
$dsSP = $pdo->query("SELECT id, ten, thuong_hieu, gia, ton_kho, supplier_id FROM products ORDER BY thuong_hieu ASC, ten ASC")->fetchAll(PDO::FETCH_ASSOC);
$sapHet = $pdo->query("SELECT id, ten, ton_kho FROM products WHERE ton_kho <= 5 ORDER BY ton_kho ASC, id DESC LIMIT 12")->fetchAll(PDO::FETCH_ASSOC);
$chonNccUrl = (int)getStr('chon_ncc');

// Hàng tồn lâu / bán chậm (tồn kho >= 10, sắp xếp theo số lượng đã bán ít nhất -> tồn nhiều nhất)
$tonCham = $pdo->query("SELECT p.id, p.ten, p.thuong_hieu, p.gia, p.gia_cu, p.ton_kho,
        COALESCE((SELECT SUM(oi.so_luong) FROM order_items oi JOIN orders o ON o.id = oi.order_id WHERE oi.product_id = p.id AND o.trang_thai <> 'Đã hủy'), 0) AS da_ban
    FROM products p
    WHERE p.ton_kho >= 10
    ORDER BY da_ban ASC, p.ton_kho DESC
    LIMIT 6")->fetchAll(PDO::FETCH_ASSOC);

$q = getStr('q');
$locNCC = (int)getStr('ncc');
$locTTGiao = getStr('tt_giao');
$where = ['1=1'];
$params = [];
if ($q !== '') {
    $where[] = "(si.ma_phieu LIKE ? OR p.ten LIKE ? OR COALESCE(s.ten, '') LIKE ? OR COALESCE(si.ghi_chu, '') LIKE ? OR COALESCE(si.ma_van_don, '') LIKE ?)";
    $params = array_merge($params, ["%$q%", "%$q%", "%$q%", "%$q%", "%$q%"]);
}
if ($locNCC > 0) {
    $where[] = "si.supplier_id = ?";
    $params[] = $locNCC;
}
if ($locTTGiao === 'dang_cho') {
    $where[] = "si.trang_thai_giao IN ('da_dat', 'dang_giao')";
} elseif ($locTTGiao === 'da_nhap') {
    $where[] = "si.trang_thai_giao = 'da_nhap'";
} elseif ($locTTGiao === 'sap_ve') {
    $where[] = "si.trang_thai_giao IN ('da_dat', 'dang_giao') AND si.ngay_du_kien <= DATE_ADD(CURDATE(), INTERVAL 1 DAY)";
}

$stList = $pdo->prepare("SELECT si.*, p.ten AS ten_sp, p.thuong_hieu, p.gia AS gia_ban_ht,
        s.ten AS ten_ncc, s.ma_ncc, s.thoi_gian_giao AS tg_giao_ncc, s.lich_co_hang AS lich_ncc
    FROM stock_imports si
    LEFT JOIN products p ON p.id = si.product_id
    LEFT JOIN suppliers s ON s.id = si.supplier_id
    WHERE " . implode(' AND ', $where) . "
    ORDER BY FIELD(si.trang_thai_giao, 'dang_giao', 'da_dat', 'da_nhap'), si.id DESC");
$stList->execute($params);
$imports = $stList->fetchAll(PDO::FETCH_ASSOC);

// Thống kê tổng quan nhập kho & tiến độ hàng về
$rowTk = $pdo->query("SELECT COUNT(*) AS so_phieu,
        COALESCE(SUM(CASE WHEN trang_thai_giao = 'da_nhap' THEN so_luong ELSE 0 END), 0) AS tong_sl_da_nhap,
        COALESCE(SUM(CASE WHEN trang_thai_giao IN ('da_dat', 'dang_giao') THEN 1 ELSE 0 END), 0) AS so_lo_dang_ve,
        COALESCE(SUM(CASE WHEN trang_thai_giao IN ('da_dat', 'dang_giao') THEN so_luong ELSE 0 END), 0) AS sl_dang_ve,
        COALESCE(SUM(tong_tien), 0) AS tong_chi
    FROM stock_imports")->fetch(PDO::FETCH_ASSOC);
$soPhieu = (int)($rowTk['so_phieu'] ?? 0);
$tongSLNhap = (int)($rowTk['tong_sl_da_nhap'] ?? 0);
$soLoDangVe = (int)($rowTk['so_lo_dang_ve'] ?? 0);
$slDangVe = (int)($rowTk['sl_dang_ve'] ?? 0);
$tongChiNhap = (int)($rowTk['tong_chi'] ?? 0);

// Ước tính lợi nhuận gộp từ các lô đã nhập (nếu bán hết theo giá bán hiện tại)
$loiNhuanUocTinh = (int)$pdo->query("SELECT COALESCE(SUM((COALESCE(p.gia, 0) - si.gia_nhap) * si.so_luong), 0)
    FROM stock_imports si LEFT JOIN products p ON p.id = si.product_id")->fetchColumn();

include '../includes/admin-header.php';
?>
<div class="panel-head" style="margin-bottom:16px">
  <h1 style="margin:0">📥 Quản lý Phiếu nhập kho (<?= $soPhieu ?>)</h1>
  <div class="report-actions">
    <a class="btn btn-outline" href="nha-cung-cap.php">🏭 Nhà cung cấp</a>
    <a class="btn btn-outline" href="san-pham.php">🧴 Sản phẩm &amp; tồn kho</a>
  </div>
</div>

<?php if ($nkMsg): ?>
  <div class="alert alert-ok" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px">
    <span><?= e($nkMsg) ?></span>
    <?php if ($lastPhieuId > 0): ?>
      <a class="btn" href="phieu-nhap.php?id=<?= $lastPhieuId ?>" target="_blank" style="padding:6px 14px;font-size:13px">🖨 Xem / In phiếu vừa lập &rarr;</a>
    <?php endif; ?>
  </div>
<?php endif; ?>
<?php if ($loi): ?><div class="alert alert-error"><?= e($loi) ?></div><?php endif; ?>

<div class="adm-mini-stats" style="grid-template-columns:repeat(5,1fr)">
  <a href="nhap-kho.php" class="ams-card <?= $locTTGiao === '' ? 'active' : '' ?>"><small>Tổng phiếu nhập</small><strong><?= $soPhieu ?> phiếu</strong></a>
  <a href="nhap-kho.php?tt_giao=dang_cho" class="ams-card ams-amber <?= $locTTGiao === 'dang_cho' ? 'active' : '' ?>"><small>🚚 Đang chờ hàng về</small><strong><?= $soLoDangVe ?> lô (+<?= $slDangVe ?> chai)</strong></a>
  <a href="nhap-kho.php?tt_giao=da_nhap" class="ams-card ams-green <?= $locTTGiao === 'da_nhap' ? 'active' : '' ?>"><small>✅ Đã về &amp; Cộng kho</small><strong>+<?= $tongSLNhap ?> chai</strong></a>
  <div class="ams-card"><small>Tổng chi phí nhập hàng</small><strong><?= money($tongChiNhap) ?></strong></div>
  <div class="ams-card ams-rose"><small>Lợi nhuận gộp ước tính</small><strong><?= money($loiNhuanUocTinh) ?></strong></div>
</div>

<!-- NHẬP KHO NHANH (SẮP HẾT HÀNG) + LẬP PHIẾU NHẬP KHO MỚI -->
<div class="admin-grid-2" style="margin-bottom:18px">
  <div class="admin-panel">
    <div class="panel-head">
      <h2>1. Nhập kho nhanh (Sắp hết hàng)</h2>
      <?php if ($sapHet): ?>
        <form method="post" onsubmit="return confirm('Nhập thêm +20 sản phẩm cho TẤT CẢ mặt hàng có tồn kho <= 5?');">
          <input type="hidden" name="action" value="nhap_kho_dong_loat">
          <button type="submit" class="btn" style="padding:6px 12px;font-size:13px">+ Nhập đồng loạt (+20)</button>
        </form>
      <?php endif; ?>
    </div>
    <?php if (!$sapHet): ?>
      <p style="color:#1e7e34;margin:8px 0">✓ Tất cả sản phẩm đều còn tồn kho dồi dào (trên 5 sản phẩm).</p>
    <?php else: ?>
      <div class="restock-list">
        <?php foreach ($sapHet as $s): ?>
          <div class="quick-restock-row">
            <div class="qr-name">
              <a href="san-pham.php?sua=<?= $s['id'] ?>#form"><?= e($s['ten']) ?></a>
              <small><?= (int)$s['ton_kho'] <= 0 ? '<b style="color:#c9605f">Hết hàng (0)</b>' : 'Còn <b>' . (int)$s['ton_kho'] . '</b>' ?></small>
            </div>
            <form method="post" class="qr-form">
              <input type="hidden" name="action" value="nhap_kho_nhanh">
              <input type="hidden" name="product_id" value="<?= $s['id'] ?>">
              <input type="number" name="so_luong" value="20" min="1" max="999">
              <button type="submit" class="btn btn-outline">+ Nhập</button>
            </form>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>

  <div class="admin-panel">
    <div class="panel-head">
      <h2>2. Lập phiếu nhập kho &amp; Theo dõi lịch hàng về</h2>
      <span class="badge">Theo Nhà cung cấp</span>
    </div>
    <form method="post" id="importForm">
      <input type="hidden" name="action" value="create">
      <div class="cf-grid-2">
        <div>
          <label>Nhà cung cấp</label>
          <select name="supplier_id" id="impSupplier">
            <option value="0" data-lead="2" data-method="Kho nội địa giao nhanh" data-schedule="Hàng có sẵn mỗi ngày" data-term="Thanh toán trực tiếp">-- Chọn nhà cung cấp --</option>
            <?php foreach ($dsNCC as $ncc): ?>
              <option value="<?= (int)$ncc['id'] ?>"
                      data-lead="<?= (int)$ncc['thoi_gian_giao'] ?>"
                      data-method="<?= e($ncc['phuong_thuc_van_chuyen']) ?>"
                      data-schedule="<?= e($ncc['lich_co_hang']) ?>"
                      data-term="<?= e($ncc['dieu_khoan_tt']) ?>"
                      <?= $chonNccUrl === (int)$ncc['id'] ? 'selected' : '' ?>>
                <?= e(($ncc['ma_ncc'] ? $ncc['ma_ncc'] . ' — ' : '') . $ncc['ten'] . ' (~' . (int)$ncc['thoi_gian_giao'] . ' ngày)') ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div>
          <label>Sản phẩm nhập kho *</label>
          <select name="product_id" id="impProduct" required>
            <option value="">-- Chọn sản phẩm cần nhập --</option>
            <?php foreach ($dsSP as $sp): ?>
              <option value="<?= (int)$sp['id'] ?>"
                      data-gia="<?= (int)$sp['gia'] ?>"
                      data-ncc="<?= (int)($sp['supplier_id'] ?? 0) ?>">
                <?= e($sp['thuong_hieu'] . ' — ' . $sp['ten']) ?> (Kho: <?= (int)$sp['ton_kho'] ?> · Bán: <?= money($sp['gia']) ?>)
              </option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <!-- Hộp hiển thị tự động Thời gian giao hàng & Lịch có hàng của Nhà cung cấp đang chọn -->
      <div id="impNccInfoBox" style="margin-top:10px;padding:11px 14px;background:#fff9ef;border:1.5px dashed #e2be84;border-radius:11px;font-size:13.5px;line-height:1.55;display:none">
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:6px">
          <strong style="color:#8a5210" id="impNccLeadTitle">🚚 Thời gian giao hàng của NCC: ~3 ngày</strong>
          <span class="badge" id="impNccEtaBadge" style="margin:0;background:#e8f6ec;color:#1e7e34">📦 Dự kiến có hàng: —</span>
        </div>
        <div style="color:#5c4246;margin-top:3px" id="impNccScheduleSub">📅 Lịch có hàng: — · 💳 Điều khoản: —</div>
      </div>

      <div class="cf-grid-2" style="margin-top:10px">
        <div>
          <label>Số lượng nhập (chai) *</label>
          <input type="number" name="so_luong" id="impQty" value="15" min="1" max="9999" required>
        </div>
        <div>
          <label>Đơn giá nhập (VNĐ / chai) *</label>
          <input type="number" name="gia_nhap" id="impPrice" value="0" min="0" step="10000" required>
        </div>
      </div>

      <div class="cf-grid-2" style="margin-top:10px">
        <div>
          <label>Tiến độ / Trạng thái giao hàng *</label>
          <select name="trang_thai_giao" id="impStatusGiao">
            <option value="da_nhap">✅ Hàng đã có sẵn / Đã về kho (Cộng tồn kho ngay)</option>
            <option value="dang_giao">🚚 NCC đang vận chuyển về kho (Chờ hàng về mới cộng kho)</option>
            <option value="da_dat">⏳ Mới đặt hàng NCC (Chờ NCC xuất kho theo lịch)</option>
          </select>
        </div>
        <div>
          <label>📅 Bao giờ có hàng (Ngày dự kiến về kho) *</label>
          <input type="date" name="ngay_du_kien" id="impExpectedDate" value="<?= date('Y-m-d') ?>" required>
          <div style="display:flex;gap:5px;flex-wrap:wrap;margin-top:5px">
            <button type="button" class="btn btn-outline imp-add-days" data-days="0" style="padding:2px 8px;font-size:11.5px">Hôm nay</button>
            <button type="button" class="btn btn-outline imp-add-days" data-days="2" style="padding:2px 8px;font-size:11.5px">+2 ngày</button>
            <button type="button" class="btn btn-outline imp-add-days" data-days="3" style="padding:2px 8px;font-size:11.5px">+3 ngày</button>
            <button type="button" class="btn btn-outline imp-add-days" data-days="5" style="padding:2px 8px;font-size:11.5px">+5 ngày</button>
            <button type="button" class="btn btn-outline imp-add-days" data-days="7" style="padding:2px 8px;font-size:11.5px">+7 ngày</button>
          </div>
        </div>
      </div>

      <div class="cf-grid-2" style="margin-top:10px">
        <div>
          <label>✈️ Phương thức vận chuyển lô hàng</label>
          <input type="text" name="phuong_thuc_giao" id="impShipMethod" placeholder="VD: Đường bay Air Cargo, Kho nội địa giao nhanh...">
        </div>
        <div>
          <label>🔖 Mã vận đơn / Mã lô vận chuyển (Tracking)</label>
          <input type="text" name="ma_van_don" placeholder="VD: AWB-2611-089 hoặc DHL-99281...">
        </div>
      </div>

      <div style="margin-top:10px">
        <label>Ghi chú lô hàng (số hóa đơn VAT, batch code, lịch hẹn giao...)</label>
        <input type="text" name="ghi_chu" placeholder="VD: Lô hàng nhập chính ngạch, giao buổi sáng tại kho chính...">
      </div>
      <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-top:14px;padding:12px 16px;background:#fdf6ee;border:1px solid #ecd8be;border-radius:12px">
        <div>
          <small style="color:var(--muted);display:block">Tổng giá trị phiếu nhập</small>
          <strong id="impTotalPreview" style="font-size:20px;color:var(--rose-deep)">0đ</strong>
        </div>
        <button type="submit" class="btn" id="impSubmitBtn">📥 Lưu phiếu &amp; Cộng tồn kho</button>
      </div>
    </form>
  </div>
</div>

<!-- HÀNG TỒN LÂU / BÁN CHẬM (GỢI Ý XẢ KHO FLASH SALE) -->
<?php if ($tonCham): ?>
<div class="admin-panel" style="margin-bottom:18px">
  <div class="panel-head" style="margin-bottom:10px">
    <div>
      <h2 style="margin:0">🐢 Hàng tồn kho cao / Bán chậm (Gợi ý xả kho Flash Sale)</h2>
      <small style="color:var(--muted)">Các sản phẩm còn nhiều hàng trong kho nhưng có lượng bán thấp nhất — bấm xả kho để giảm giá nhanh đẩy hàng tồn</small>
    </div>
    <span class="badge" style="background:#fff4e5;color:#b45309">Top <?= count($tonCham) ?> cần đẩy hàng</span>
  </div>
  <div class="table-wrap" style="margin:0">
    <table>
      <tr><th>Sản phẩm</th><th>Tồn kho</th><th>Đã bán</th><th>Giá bán hiện tại</th><th>Vốn đọng ước tính</th><th>Xả kho nhanh</th></tr>
      <?php foreach ($tonCham as $tc): ?>
        <?php $dangGiam = ((int)($tc['gia_cu'] ?? 0) > (int)$tc['gia']); ?>
        <tr>
          <td>
            <a href="san-pham.php?sua=<?= (int)$tc['id'] ?>#form" style="font-weight:700;text-decoration:none"><?= e($tc['ten']) ?></a><br>
            <small style="color:var(--muted)"><?= e($tc['thuong_hieu']) ?></small>
          </td>
          <td><b><?= (int)$tc['ton_kho'] ?> chai</b></td>
          <td>
            <?php if ((int)$tc['da_ban'] === 0): ?>
              <span class="badge" style="background:#fdecea;color:#b24f4e;margin:0">Chưa bán (0)</span>
            <?php else: ?>
              <span><?= (int)$tc['da_ban'] ?> chai</span>
            <?php endif; ?>
          </td>
          <td style="white-space:nowrap">
            <b><?= money($tc['gia']) ?></b>
            <?php if ($dangGiam): ?><br><small class="old-price" style="margin:0"><?= money($tc['gia_cu']) ?></small><?php endif; ?>
          </td>
          <td style="white-space:nowrap;color:var(--rose-deep)"><b><?= money((int)$tc['ton_kho'] * (int)$tc['gia']) ?></b></td>
          <td style="white-space:nowrap">
            <form method="post" style="display:flex;gap:6px;align-items:center;margin:0" onsubmit="return confirm('Áp dụng giảm giá xả kho cho sản phẩm này?');">
              <input type="hidden" name="action" value="xa_kho_nhanh">
              <input type="hidden" name="product_id" value="<?= (int)$tc['id'] ?>">
              <select name="phan_tram" style="width:auto;padding:5px 8px;font-size:12.5px">
                <option value="10">-10%</option>
                <option value="15" selected>-15%</option>
                <option value="20">-20%</option>
                <option value="30">-30%</option>
              </select>
              <button type="submit" class="btn btn-outline" style="padding:5px 10px;font-size:12.5px">⚡ Xả kho</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </table>
  </div>
</div>
<?php endif; ?>

<!-- LỌC LỊCH SỬ PHIẾU NHẬP & TIẾN ĐỘ HÀNG VỀ -->
<form method="get" class="admin-panel order-filter-bar" style="margin-bottom:16px;padding:14px 18px">
  <input type="text" name="q" placeholder="🔍 Tìm mã phiếu, mã vận đơn, tên sản phẩm, nhà cung cấp..." value="<?= e($q) ?>">
  <select name="ncc">
    <option value="0">Tất cả nhà cung cấp</option>
    <?php foreach ($dsNCC as $ncc): ?>
      <option value="<?= (int)$ncc['id'] ?>" <?= $locNCC === (int)$ncc['id'] ? 'selected' : '' ?>><?= e($ncc['ten']) ?> (~<?= (int)$ncc['thoi_gian_giao'] ?> ngày)</option>
    <?php endforeach; ?>
  </select>
  <select name="tt_giao">
    <option value="">Tất cả trạng thái giao</option>
    <option value="dang_cho" <?= $locTTGiao === 'dang_cho' ? 'selected' : '' ?>>🚚 Đang chờ hàng về kho</option>
    <option value="sap_ve" <?= $locTTGiao === 'sap_ve' ? 'selected' : '' ?>>🔔 Sắp về / Quá hạn giao</option>
    <option value="da_nhap" <?= $locTTGiao === 'da_nhap' ? 'selected' : '' ?>>✅ Đã nhận &amp; Cộng kho</option>
  </select>
  <button type="submit" class="btn">Lọc phiếu</button>
  <?php if ($q !== '' || $locNCC > 0 || $locTTGiao !== ''): ?><a href="nhap-kho.php" class="btn btn-outline">Bỏ lọc</a><?php endif; ?>
</form>

<div class="table-wrap">
<table>
  <tr>
    <th>Mã phiếu &amp; Vận đơn</th>
    <th>Nhà cung cấp</th>
    <th>Sản phẩm</th>
    <th>Số lượng</th>
    <th>Tổng tiền nhập</th>
    <th>⏱ Thời gian giao &amp; Bao giờ có hàng</th>
    <th>Trạng thái lô hàng</th>
    <th>Thao tác</th>
  </tr>
  <?php
    $tongSLHienThi = 0;
    $tongTienHienThi = 0;
    $homNayZero = strtotime(date('Y-m-d') . ' 00:00:00');
  ?>
  <?php foreach ($imports as $imp): ?>
    <?php
      $tongSLHienThi += (int)$imp['so_luong'];
      $tongTienHienThi += (int)$imp['tong_tien'];
      $ttGiao = $imp['trang_thai_giao'] ?? 'da_nhap';
      $daCong = (int)($imp['da_cong_kho'] ?? 1) === 1;
      $tsDat = strtotime($imp['ngay_nhap']) ?: time();
      $tsDuKien = !empty($imp['ngay_du_kien']) ? strtotime($imp['ngay_du_kien'] . ' 00:00:00') : null;
      $diffDays = $tsDuKien ? (int)floor(($tsDuKien - $homNayZero) / 86400) : 0;
      $soNgayGiaoThuc = null;
      if (!empty($imp['ngay_nhan_thuc_te'])) {
          $soNgayGiaoThuc = max(0, (int)round((strtotime($imp['ngay_nhan_thuc_te']) - $tsDat) / 86400));
      }
    ?>
    <tr style="<?= !$daCong ? 'background:#fffcf4' : '' ?>">
      <td style="white-space:nowrap">
        <a href="phieu-nhap.php?id=<?= (int)$imp['id'] ?>" target="_blank" style="text-decoration:none"><span class="adm-oid"><?= e($imp['ma_phieu']) ?></span></a>
        <?php if (!empty($imp['ma_van_don'])): ?>
          <br><small style="color:#8a5210;font-weight:700">🔖 <?= e($imp['ma_van_don']) ?></small>
        <?php endif; ?>
        <br><small style="color:var(--muted)">👤 <?= e($imp['nguoi_nhap'] ?: 'Admin') ?></small>
      </td>
      <td>
        <?php if (!empty($imp['ten_ncc'])): ?>
          <b><?= e($imp['ten_ncc']) ?></b>
          <?php if (!empty($imp['ma_ncc'])): ?><span class="badge" style="font-size:11px;padding:1px 6px;margin-left:4px"><?= e($imp['ma_ncc']) ?></span><?php endif; ?>
          <br><small style="color:#8a5210">⏱ Chuẩn giao: ~<?= (int)($imp['tg_giao_ncc'] ?: 3) ?> ngày</small>
          <?php if (!empty($imp['lich_ncc'])): ?><br><small style="color:var(--muted)">📅 <?= e($imp['lich_ncc']) ?></small><?php endif; ?>
        <?php else: ?>
          <small style="color:var(--muted)">Nhập lẻ / Tự túc</small>
        <?php endif; ?>
      </td>
      <td>
        <b><?= e($imp['ten_sp'] ?? 'SP đã xóa') ?></b>
        <?php if (!empty($imp['thuong_hieu'])): ?><br><small style="color:var(--muted)"><?= e($imp['thuong_hieu']) ?> · Giá nhập: <?= money($imp['gia_nhap']) ?></small><?php endif; ?>
        <?php if (!empty($imp['ghi_chu'])): ?><br><small style="color:var(--muted);font-style:italic">📝 <?= e($imp['ghi_chu']) ?></small><?php endif; ?>
      </td>
      <td style="white-space:nowrap">
        <span class="badge" style="background:<?= $daCong ? '#e8f6ec' : '#fff3d6' ?>;color:<?= $daCong ? '#1e7e34' : '#b45309' ?>;margin:0">
          +<?= (int)$imp['so_luong'] ?> chai
        </span>
        <br><small style="color:var(--muted)"><?= $daCong ? 'Đã cộng kho' : 'Chờ hàng về' ?></small>
      </td>
      <td style="white-space:nowrap"><strong class="adm-money"><?= money($imp['tong_tien']) ?></strong></td>
      <td style="min-width:230px">
        <small style="display:block;color:var(--muted)">📤 Ngày đặt: <b><?= date('d/m/Y H:i', $tsDat) ?></b></small>
        <small style="display:block;color:#2f171b">📅 Dự kiến có hàng: <b style="color:#8a5210"><?= $tsDuKien ? date('d/m/Y', $tsDuKien) : '—' ?></b></small>
        <?php if ($ttGiao === 'da_nhap'): ?>
          <small style="display:block;color:#1e7e34;font-weight:700">
            📥 Nhận thực tế: <?= !empty($imp['ngay_nhan_thuc_te']) ? date('d/m/Y H:i', strtotime($imp['ngay_nhan_thuc_te'])) : date('d/m/Y', $tsDat) ?>
            <?= $soNgayGiaoThuc !== null ? ' (' . ($soNgayGiaoThuc === 0 ? 'Trong ngày' : $soNgayGiaoThuc . ' ngày') . ')' : '' ?>
          </small>
        <?php else: ?>
          <?php if ($diffDays > 1): ?>
            <span class="badge" style="margin:3px 0 0;background:#e0f2fe;color:#0369a1">🕒 Còn <?= $diffDays ?> ngày có hàng</span>
          <?php elseif ($diffDays === 1): ?>
            <span class="badge" style="margin:3px 0 0;background:#fef3c7;color:#b45309">🚚 Ngày mai có hàng về!</span>
          <?php elseif ($diffDays === 0): ?>
            <span class="badge" style="margin:3px 0 0;background:#fde68a;color:#92400e">🔔 Hôm nay có hàng về kho!</span>
          <?php else: ?>
            <span class="badge" style="margin:3px 0 0;background:#fee2e2;color:#b91c1c">⚠ Trễ hẹn giao <?= abs($diffDays) ?> ngày</span>
          <?php endif; ?>
        <?php endif; ?>
        <?php if (!empty($imp['phuong_thuc_giao'])): ?>
          <small style="display:block;color:var(--muted);margin-top:2px">✈️ <?= e($imp['phuong_thuc_giao']) ?></small>
        <?php endif; ?>
      </td>
      <td style="white-space:nowrap">
        <?php if ($ttGiao === 'da_nhap'): ?>
          <span class="badge" style="background:#e8f6ec;color:#1e7e34;margin:0">✅ Đã nhận &amp; Nhập kho</span>
        <?php elseif ($ttGiao === 'dang_giao'): ?>
          <span class="badge" style="background:#e0f2fe;color:#0369a1;margin:0">🚚 Đang vận chuyển</span>
        <?php else: ?>
          <span class="badge" style="background:#fff3d6;color:#b45309;margin:0">⏳ Đã đặt NCC</span>
        <?php endif; ?>

        <?php if ($ttGiao !== 'da_nhap'): ?>
          <details style="margin-top:6px;font-size:12px">
            <summary style="cursor:pointer;color:var(--rose-deep);font-weight:700">✏ Hẹn lại ngày về / VĐ</summary>
            <form method="post" style="margin-top:6px;padding:8px;background:#fff;border:1px solid var(--line);border-radius:8px;display:flex;flex-direction:column;gap:5px;min-width:190px">
              <input type="hidden" name="action" value="cap_nhat_tien_do">
              <input type="hidden" name="id" value="<?= (int)$imp['id'] ?>">
              <select name="trang_thai_giao" style="padding:4px 6px;font-size:12px">
                <option value="da_dat" <?= $ttGiao === 'da_dat' ? 'selected' : '' ?>>⏳ Đã đặt NCC</option>
                <option value="dang_giao" <?= $ttGiao === 'dang_giao' ? 'selected' : '' ?>>🚚 Đang vận chuyển</option>
              </select>
              <input type="date" name="ngay_du_kien" value="<?= e($imp['ngay_du_kien'] ?: date('Y-m-d')) ?>" style="padding:4px 6px;font-size:12px">
              <input type="text" name="ma_van_don" value="<?= e($imp['ma_van_don'] ?? '') ?>" placeholder="Mã vận đơn..." style="padding:4px 6px;font-size:12px">
              <button type="submit" class="btn" style="padding:4px 8px;font-size:11.5px">Lưu lịch giao</button>
            </form>
          </details>
        <?php endif; ?>
      </td>
      <td style="white-space:nowrap">
        <?php if ($ttGiao !== 'da_nhap'): ?>
          <form method="post" style="display:inline" onsubmit="return confirm('Xác nhận lô hàng <?= e($imp['ma_phieu']) ?> đã về tới kho và cộng +<?= (int)$imp['so_luong'] ?> chai vào tồn kho?')">
            <input type="hidden" name="action" value="xac_nhan_hang_ve">
            <input type="hidden" name="id" value="<?= (int)$imp['id'] ?>">
            <button type="submit" class="btn" style="padding:5px 10px;font-size:12.5px;background:#1e7e34">📥 Hàng đã về (+<?= (int)$imp['so_luong'] ?>)</button>
          </form>
        <?php endif; ?>
        <a class="btn btn-outline" href="phieu-nhap.php?id=<?= (int)$imp['id'] ?>" target="_blank" style="padding:5px 10px;font-size:12.5px">👁 Phiếu</a>
        <form method="post" style="display:inline" onsubmit="return confirm('Xóa phiếu nhập này<?= $daCong ? ' và trừ lại ' . (int)$imp['so_luong'] . ' tồn kho của sản phẩm' : '' ?>?')">
          <input type="hidden" name="action" value="delete">
          <input type="hidden" name="id" value="<?= (int)$imp['id'] ?>">
          <button type="submit" class="btn btn-red" style="padding:5px 10px;font-size:12.5px">Xóa</button>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$imports): ?>
    <tr><td colspan="8">Chưa có phiếu nhập kho nào phù hợp.</td></tr>
  <?php else: ?>
    <tfoot>
      <tr style="background:#fdf6ee;border-top:2px solid #d9b08c;font-weight:700">
        <td colspan="3" style="padding:12px">TỔNG CỘNG (<?= count($imports) ?> phiếu hiển thị)</td>
        <td style="padding:12px;color:#1e7e34">+<?= $tongSLHienThi ?> chai</td>
        <td style="padding:12px;color:var(--rose-deep);font-size:16px"><?= money($tongTienHienThi) ?></td>
        <td colspan="3"></td>
      </tr>
    </tfoot>
  <?php endif; ?>
</table>
</div>

<script>
(function() {
  var selProd = document.getElementById('impProduct');
  var selSup = document.getElementById('impSupplier');
  var inpQty = document.getElementById('impQty');
  var inpPrice = document.getElementById('impPrice');
  var elTotal = document.getElementById('impTotalPreview');
  var selStatus = document.getElementById('impStatusGiao');
  var inpDate = document.getElementById('impExpectedDate');
  var inpShip = document.getElementById('impShipMethod');
  var boxInfo = document.getElementById('impNccInfoBox');
  var elLeadTitle = document.getElementById('impNccLeadTitle');
  var elEtaBadge = document.getElementById('impNccEtaBadge');
  var elScheduleSub = document.getElementById('impNccScheduleSub');
  var btnSubmit = document.getElementById('impSubmitBtn');

  function fmtMoney(n) {
    return (Math.max(0, Math.round(n))).toLocaleString('vi-VN') + 'đ';
  }
  function addDaysIso(days) {
    var d = new Date();
    d.setDate(d.getDate() + (parseInt(days, 10) || 0));
    var yyyy = d.getFullYear();
    var mm = String(d.getMonth() + 1).padStart(2, '0');
    var dd = String(d.getDate()).padStart(2, '0');
    return { iso: yyyy + '-' + mm + '-' + dd, vn: dd + '/' + mm + '/' + yyyy };
  }
  function updateTotal() {
    var q = parseInt(inpQty.value, 10) || 0;
    var p = parseInt(inpPrice.value, 10) || 0;
    elTotal.textContent = fmtMoney(q * p);
  }
  function syncSupplierDelivery(autoSetDate) {
    if (!selSup) return;
    var opt = selSup.options[selSup.selectedIndex];
    if (!opt || selSup.value === '0') {
      if (boxInfo) boxInfo.style.display = 'none';
      return;
    }
    var lead = parseInt(opt.getAttribute('data-lead'), 10) || 3;
    var method = opt.getAttribute('data-method') || 'Kho nội địa giao nhanh';
    var schedule = opt.getAttribute('data-schedule') || 'Hàng có sẵn mỗi ngày';
    var term = opt.getAttribute('data-term') || 'Công nợ 30 ngày';
    var eta = addDaysIso(lead);

    if (boxInfo) {
      boxInfo.style.display = 'block';
      elLeadTitle.textContent = '🚚 Thời gian giao hàng của NCC: ~' + lead + ' ngày (' + method + ')';
      elEtaBadge.textContent = '📦 Đặt hôm nay → Có hàng: ' + eta.vn;
      elScheduleSub.textContent = '📅 Lịch xuất kho / Có hàng: ' + schedule + ' · 💳 Điều khoản: ' + term;
    }
    if (inpShip && (!inpShip.value || autoSetDate)) {
      inpShip.value = method;
    }
    if (autoSetDate && inpDate) {
      if (selStatus && selStatus.value === 'da_nhap') {
        inpDate.value = addDaysIso(0).iso;
      } else {
        inpDate.value = eta.iso;
      }
    }
  }
  function syncStatusBtn() {
    if (!selStatus || !btnSubmit) return;
    if (selStatus.value === 'da_nhap') {
      btnSubmit.innerHTML = '📥 Lưu phiếu &amp; Cộng tồn kho ngay';
    } else {
      btnSubmit.innerHTML = '🚚 Lưu đơn đặt NCC &amp; Hẹn ngày hàng về';
      syncSupplierDelivery(true);
    }
  }

  if (selProd) {
    selProd.addEventListener('change', function() {
      var opt = selProd.options[selProd.selectedIndex];
      if (!opt) return;
      var giaBan = parseInt(opt.getAttribute('data-gia'), 10) || 0;
      var nccId = parseInt(opt.getAttribute('data-ncc'), 10) || 0;
      if (giaBan > 0) {
        inpPrice.value = Math.round((giaBan * 0.65) / 10000) * 10000;
      }
      if (nccId > 0 && selSup) {
        selSup.value = String(nccId);
        syncSupplierDelivery(true);
      }
      updateTotal();
    });
  }
  if (selSup) {
    selSup.addEventListener('change', function() {
      syncSupplierDelivery(true);
    });
  }
  if (selStatus) {
    selStatus.addEventListener('change', syncStatusBtn);
  }
  document.querySelectorAll('.imp-add-days').forEach(function(btn) {
    btn.addEventListener('click', function() {
      var d = parseInt(btn.getAttribute('data-days'), 10) || 0;
      if (inpDate) inpDate.value = addDaysIso(d).iso;
      if (d > 0 && selStatus && selStatus.value === 'da_nhap') {
        selStatus.value = 'dang_giao';
        syncStatusBtn();
      }
    });
  });
  if (inpQty) inpQty.addEventListener('input', updateTotal);
  if (inpPrice) inpPrice.addEventListener('input', updateTotal);
  syncSupplierDelivery(true);
  updateTotal();
})();
</script>
<?php include '../includes/admin-footer.php'; ?>
