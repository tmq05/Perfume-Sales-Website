<?php
require 'config/db.php';
$title = 'Đơn hàng của tôi';

if (!isset($_SESSION['user'])) {
    header('Location: dang-nhap.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['action'] ?? '';
    $oid = (int)($_POST['id'] ?? 0);

    // Mua lại đơn hàng cũ: thêm các sản phẩm còn tồn kho vào giỏ hàng
    if ($act === 'mua_lai' && $oid > 0) {
        $stCheck = $pdo->prepare("SELECT id FROM orders WHERE id = ? AND user_id = ?");
        $stCheck->execute([$oid, $_SESSION['user']['id']]);
        if ($stCheck->fetch()) {
            $stIt = $pdo->prepare("SELECT oi.product_id, oi.so_luong, p.ton_kho
                                  FROM order_items oi JOIN products p ON p.id = oi.product_id
                                  WHERE oi.order_id = ? AND p.ton_kho > 0");
            $stIt->execute([$oid]);
            foreach ($stIt->fetchAll(PDO::FETCH_ASSOC) as $r) {
                $pid = (int)$r['product_id'];
                $_SESSION['cart'][$pid] = min((int)$r['ton_kho'], ($_SESSION['cart'][$pid] ?? 0) + (int)$r['so_luong']);
            }
            header('Location: gio-hang.php');
            exit;
        }
    }

    // Khách tự hủy đơn khi đơn còn ở trạng thái "Chờ xử lý" (hàng được trả về kho)
    if ($act === 'huy' && $oid > 0) {
        $daHuy = false;
        try {
            $pdo->beginTransaction();
            $st = $pdo->prepare("SELECT trang_thai FROM orders WHERE id = ? AND user_id = ? FOR UPDATE");
            $st->execute([$oid, $_SESSION['user']['id']]);
            $tt = $st->fetchColumn();
            if ($tt === 'Chờ xử lý') {
                $it = $pdo->prepare("SELECT product_id, so_luong FROM order_items WHERE order_id = ?");
                $it->execute([$oid]);
                $cap = $pdo->prepare("UPDATE products SET ton_kho = ton_kho + ? WHERE id = ?");
                foreach ($it->fetchAll(PDO::FETCH_ASSOC) as $r) {
                    $cap->execute([(int)$r['so_luong'], $r['product_id']]);
                }
                $pdo->prepare("UPDATE orders SET trang_thai = 'Đã hủy' WHERE id = ?")->execute([$oid]);
                $daHuy = true;
            }
            $pdo->commit();
        } catch (Exception $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
        }
        header('Location: don-hang.php?ok=' . ($daHuy ? 'huy' : 'khong'));
        exit;
    }

    // Khách xác nhận đã chuyển khoản VietQR ngay từ danh sách đơn hàng
    if ($act === 'xac_nhan_ck' && $oid > 0) {
        $pdo->prepare("UPDATE orders SET thanh_toan = 'da' WHERE id = ? AND user_id = ? AND trang_thai <> 'Đã hủy'")
            ->execute([$oid, $_SESSION['user']['id']]);
        header('Location: don-hang.php?ok=da_ck');
        exit;
    }

    // Khách xác nhận "Tôi đã nhận được hàng" khi đơn đang ở trạng thái "Đang giao" -> chuyển sang "Hoàn thành" & "Đã thanh toán"
    if ($act === 'da_nhan_hang' && $oid > 0) {
        $pdo->prepare("UPDATE orders SET trang_thai = 'Hoàn thành', thanh_toan = 'da' WHERE id = ? AND user_id = ? AND trang_thai = 'Đang giao'")
            ->execute([$oid, $_SESSION['user']['id']]);
        header('Location: don-hang.php?ok=nhan_hang');
        exit;
    }

    // Khách gửi yêu cầu Đổi / Trả hàng cho đơn đã Hoàn thành
    if ($act === 'tra_hang' && $oid > 0) {
        $lyDo = mb_substr(trim($_POST['ly_do_tra'] ?? ''), 0, 250);
        if ($lyDo !== '') {
            $stTra = $pdo->prepare("UPDATE orders SET yeu_cau_tra = 'cho_duyet', ly_do_tra = ? WHERE id = ? AND user_id = ? AND trang_thai = 'Hoàn thành' AND (yeu_cau_tra IS NULL OR yeu_cau_tra = '')");
            $stTra->execute([$lyDo, $oid, $_SESSION['user']['id']]);
            header('Location: don-hang.php?ok=tra_hang');
            exit;
        }
    }
}

$dsTab = ['' => 'Tất cả', 'Chờ xử lý' => 'Chờ xử lý', 'Đang giao' => 'Đang giao', 'Hoàn thành' => 'Hoàn thành', 'Đã trả hàng' => 'Đã trả hàng', 'Đã hủy' => 'Đã hủy'];
$locTT = getStr('tt');
if (!isset($dsTab[$locTT])) $locTT = '';

$tuNgay = getStr('tu_ngay');
$denNgay = getStr('den_ngay');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tuNgay)) $tuNgay = '';
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $denNgay)) $denNgay = '';
if ($tuNgay !== '' && $denNgay !== '' && $tuNgay > $denNgay) {
    [$tuNgay, $denNgay] = [$denNgay, $tuNgay];
}

$whereMy = ["user_id = ?"];
$paramsMy = [$_SESSION['user']['id']];
if ($locTT !== '') {
    $whereMy[] = "trang_thai = ?";
    $paramsMy[] = $locTT;
}
if ($tuNgay !== '') {
    $whereMy[] = "DATE(ngay_tao) >= ?";
    $paramsMy[] = $tuNgay;
}
if ($denNgay !== '') {
    $whereMy[] = "DATE(ngay_tao) <= ?";
    $paramsMy[] = $denNgay;
}

$sql = "SELECT * FROM orders WHERE " . implode(' AND ', $whereMy) . " ORDER BY id DESC";
$st = $pdo->prepare($sql);
$st->execute($paramsMy);
$orders = $st->fetchAll(PDO::FETCH_ASSOC);
$chiTiet = layChiTietDonHang($pdo, array_column($orders, 'id'));
$buocTrangThai = ['Chờ xử lý' => 1, 'Đang giao' => 2, 'Hoàn thành' => 3];

// Lấy danh sách product_id mà khách đã đánh giá để hiển thị trạng thái nút "Đánh giá ngay"
$stRevUser = $pdo->prepare("SELECT product_id FROM reviews WHERE user_id = ?");
$stRevUser->execute([$_SESSION['user']['id']]);
$daDanhGiaIds = array_map('intval', $stRevUser->fetchAll(PDO::FETCH_COLUMN));

include 'includes/header.php';
?>
<nav class="breadcrumb">
  <a href="index.php">Trang chủ</a> <span>›</span> <strong>Đơn hàng của tôi</strong>
</nav>
<p><a class="btn-back" href="index.php">&larr; Quay lại trang chủ</a></p>
<h1>Đơn hàng của tôi</h1>

<div class="tabs" style="justify-content:flex-start;margin-bottom:14px">
  <?php foreach ($dsTab as $k => $nhan): ?>
    <?php
      $qsTab = array_filter(['tt' => $k, 'tu_ngay' => $tuNgay, 'den_ngay' => $denNgay]);
    ?>
    <a class="<?= $k === $locTT ? 'active' : '' ?>" href="don-hang.php<?= $qsTab ? ('?' . http_build_query($qsTab)) : '' ?>"><?= e($nhan) ?></a>
  <?php endforeach; ?>
</div>

<form method="get" action="don-hang.php" class="order-box" style="padding:12px 16px;margin-bottom:18px;display:flex;align-items:center;gap:10px;flex-wrap:wrap">
  <?php if ($locTT !== ''): ?><input type="hidden" name="tt" value="<?= e($locTT) ?>"><?php endif; ?>
  <span style="font-weight:700;font-size:13.5px;color:var(--rose-deep)">📅 Lọc đơn theo ngày đặt:</span>
  <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap">
    <input type="date" name="tu_ngay" value="<?= e($tuNgay) ?>" style="width:auto;padding:7px 11px;margin:0">
    <span style="color:var(--muted)">&rarr;</span>
    <input type="date" name="den_ngay" value="<?= e($denNgay) ?>" style="width:auto;padding:7px 11px;margin:0">
  </div>
  <button type="submit" class="btn" style="padding:8px 16px">Lọc đơn</button>
  <?php if ($tuNgay !== '' || $denNgay !== ''): ?>
    <a href="don-hang.php<?= $locTT !== '' ? '?tt=' . urlencode($locTT) : '' ?>" class="btn btn-outline" style="padding:7px 14px">✕ Bỏ lọc ngày</a>
  <?php endif; ?>
  <small style="margin-left:auto;color:var(--muted);font-weight:600">Hiển thị: <b><?= count($orders) ?></b> đơn hàng</small>
</form>

<?php if (($_GET['ok'] ?? '') === 'huy'): ?><div class="alert alert-ok">Đã hủy đơn hàng và hoàn lại tồn kho.</div><?php endif; ?>
<?php if (($_GET['ok'] ?? '') === 'khong'): ?><div class="alert alert-error">Chỉ hủy được đơn đang ở trạng thái "Chờ xử lý".</div><?php endif; ?>
<?php if (($_GET['ok'] ?? '') === 'da_ck'): ?><div class="alert alert-ok">✅ Đã xác nhận chuyển khoản! Trạng thái đơn hàng đã cập nhật sang "Đã thanh toán".</div><?php endif; ?>
<?php if (($_GET['ok'] ?? '') === 'nhan_hang'): ?><div class="alert alert-ok">🎉 Xác nhận nhận hàng thành công! Đơn hàng đã chuyển sang trạng thái "Hoàn thành" — bạn có thể đánh giá sản phẩm ngay bên dưới.</div><?php endif; ?>
<?php if (($_GET['ok'] ?? '') === 'tra_hang'): ?><div class="alert alert-ok">✓ Đã gửi yêu cầu Đổi / Trả hàng! Quản trị viên sẽ kiểm tra và phản hồi sớm nhất.</div><?php endif; ?>

<?php if (!$orders): ?>
  <p>Không có đơn hàng nào trong mục này.</p>
  <p><a class="btn" href="index.php">🛒 Mua sắm ngay</a></p>
<?php endif; ?>

<?php foreach ($orders as $o): ?>
  <?php
    $tamTinh = 0;
    foreach ($chiTiet[$o['id']] ?? [] as $it) $tamTinh += $it['gia'] * $it['so_luong'];
    $b = $buocTrangThai[$o['trang_thai']] ?? 0;
    $laCK = (($o['phuong_thuc'] ?? 'cod') === 'ck');
    $daTT = (($o['thanh_toan'] ?? 'chua') === 'da');
  ?>
  <div class="order-box">
    <p>
      <b>Đơn #<?= $o['id'] ?></b> - <?= e($o['ngay_tao']) ?>
      <span class="badge"><?= e($o['trang_thai']) ?></span>
      <span class="badge" style="<?= $daTT ? 'background:#e8f6ec;color:#1e7e34' : '' ?>"><?= $daTT ? 'Đã thanh toán' : 'Chưa thanh toán' ?></span>
      <?php if (!empty($o['goi_qua'])): ?><span class="badge" style="background:#fdf2f8;color:#9d174d">🎁 Gói quà tặng</span><?php endif; ?>
    </p>
    <?php if ($b): ?>
      <div class="track" style="display:grid;grid-template-columns:repeat(3,1fr);gap:8px;margin:12px 0 14px">
        <span class="<?= $b >= 1 ? 'on' : '' ?>" style="text-align:center;padding:8px 10px;border-radius:10px;font-weight:600">
          <?= $b >= 1 ? '✓' : '1.' ?> 📝 Chờ xử lý
        </span>
        <span class="<?= $b >= 2 ? 'on' : '' ?>" style="text-align:center;padding:8px 10px;border-radius:10px;font-weight:600">
          <?= $b >= 2 ? '✓' : '2.' ?> 🚚 Đang giao hàng
        </span>
        <span class="<?= $b >= 3 ? 'on' : '' ?>" style="text-align:center;padding:8px 10px;border-radius:10px;font-weight:600">
          <?= $b >= 3 ? '✓' : '3.' ?> 🎉 Hoàn thành
        </span>
      </div>
      <?php $vcInfo = thongTinVanChuyenDon($o); ?>
      <?php if ($o['trang_thai'] === 'Đang giao'): ?>
        <div style="margin:0 0 14px;padding:13px 16px;border-radius:12px;background:linear-gradient(135deg,#f0f7ff,#fafdff);border:1.5px solid #bfdbfe;color:#1e3a5f">
          <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;margin-bottom:8px">
            <strong style="font-size:14px;color:#1d4ed8">🚚 Lộ trình &amp; Thời gian giao hàng dự kiến</strong>
            <span style="padding:4px 11px;border-radius:99px;font-size:12.5px;font-weight:700;background:<?= $vcInfo['bg'] ?>;color:<?= $vcInfo['fg'] ?>;border:1px solid <?= $vcInfo['bd'] ?>">
              <?= e($vcInfo['nhan_con_lai']) ?>
            </span>
          </div>
          <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(185px,1fr));gap:10px;font-size:13px">
            <div style="background:#fff;padding:8px 11px;border-radius:9px;border:1px solid #dbeafe">
              <small style="display:block;color:#64748b">Thời gian vận chuyển</small>
              <b style="color:#0f172a"><?= e($vcInfo['khung_ngay']) ?></b>
            </div>
            <div style="background:#fff;padding:8px 11px;border-radius:9px;border:1px solid #dbeafe">
              <small style="display:block;color:#64748b">Ngày dự kiến nhận hàng</small>
              <b style="color:#1d4ed8"><?= e($vcInfo['ngay_nhan_fmt']) ?></b>
            </div>
            <div style="background:#fff;padding:8px 11px;border-radius:9px;border:1px solid #dbeafe">
              <small style="display:block;color:#64748b">Đơn vị &amp; Mã vận đơn</small>
              <b style="color:#0f172a"><?= e($vcInfo['don_vi']) ?> · <span style="color:#1d4ed8">#<?= e($vcInfo['ma_vd']) ?></span></b>
            </div>
            <div style="background:#fff;padding:8px 11px;border-radius:9px;border:1px solid #dbeafe">
              <small style="display:block;color:#64748b">Tiến độ kiện hàng</small>
              <b style="color:#0f172a"><?= e($vcInfo['nhan_da_di']) ?></b>
            </div>
          </div>
        </div>
      <?php elseif ($o['trang_thai'] === 'Chờ xử lý'): ?>
        <div style="margin:0 0 12px;padding:9px 13px;border-radius:10px;background:#fffbf2;border:1px dashed #ebd09b;font-size:13px;color:#784f12">
          ⏱ Thời gian giao hàng dự kiến sau khi cửa hàng duyệt xuất kho: <b><?= e($vcInfo['khung_ngay']) ?></b> (Đơn vị: <?= e($vcInfo['don_vi']) ?>).
        </div>
      <?php endif; ?>
    <?php elseif ($o['trang_thai'] === 'Đã hủy'): ?>
      <div style="margin:10px 0 12px;padding:8px 12px;border-radius:10px;background:#fdecea;color:#b24f4e;font-size:13.5px;font-weight:600">
        ✕ Đơn hàng này đã bị hủy
      </div>
    <?php endif; ?>
    <p>
      <small>Giao tới: <?= e($o['ten_nguoi_nhan']) ?> - <?= e($o['sdt']) ?> - <?= e($o['dia_chi']) ?></small><br>
      <small>Thanh toán: <?= e(tenPhuongThuc($o['phuong_thuc'] ?? 'cod')) ?></small>
      <?php if (!empty($o['goi_qua']) && !empty($o['loi_chuc'])): ?>
        <br><small>💌 Lời chúc thiệp: <i>"<?= e($o['loi_chuc']) ?>"</i></small>
      <?php endif; ?>
    </p>
    <div class="table-wrap">
    <table>
      <tr><th>Sản phẩm</th><th>Giá</th><th>Số lượng</th><th>Thành tiền</th><th>Đánh giá</th></tr>
      <?php foreach ($chiTiet[$o['id']] ?? [] as $it): ?>
        <?php
          $pidIt = (int)($it['product_id'] ?? 0);
          $daDG = in_array($pidIt, $daDanhGiaIds, true);
        ?>
        <tr>
          <td>
            <?php if ($pidIt > 0 && !empty($it['ten'])): ?>
              <a href="chi-tiet.php?id=<?= $pidIt ?>" style="font-weight:600;text-decoration:none;color:var(--rose-deep)"><?= e($it['ten']) ?></a>
            <?php else: ?>
              <?= e($it['ten'] ?? 'Sản phẩm đã bị xóa') ?>
            <?php endif; ?>
          </td>
          <td><?= money($it['gia']) ?></td>
          <td><?= $it['so_luong'] ?></td>
          <td><b><?= money($it['gia'] * $it['so_luong']) ?></b></td>
          <td style="white-space:nowrap">
            <?php if ($o['trang_thai'] === 'Hoàn thành' && $pidIt > 0 && !empty($it['ten'])): ?>
              <?php if ($daDG): ?>
                <a class="btn btn-outline" href="chi-tiet.php?id=<?= $pidIt ?>#danh-gia" style="padding:5px 10px;font-size:12px;color:#1e7e34;border-color:#b7dfc2">✓ Đã đánh giá</a>
              <?php else: ?>
                <a class="btn" href="chi-tiet.php?id=<?= $pidIt ?>#danh-gia" style="padding:5px 12px;font-size:12px">⭐ Đánh giá ngay</a>
              <?php endif; ?>
            <?php elseif ($o['trang_thai'] === 'Đã hủy'): ?>
              <small style="color:var(--muted)">—</small>
            <?php else: ?>
              <small style="color:var(--muted)">Chờ hoàn thành</small>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
    </table>
    </div>
    <p>Tạm tính: <?= money($tamTinh) ?>
      <?php if ((int)($o['giam_gia'] ?? 0) > 0): ?> &nbsp;|&nbsp; Giảm giá (<?= e($o['ma_giam_gia']) ?>): <b>-<?= money($o['giam_gia']) ?></b><?php endif; ?>
      &nbsp;|&nbsp; Phí vận chuyển: <?= (int)($o['phi_ship'] ?? 0) > 0 ? money($o['phi_ship']) : 'Miễn phí' ?></p>
    <p>Tổng thanh toán: <span class="price"><?= money($o['tong_tien']) ?></span></p>
    <div class="card-actions">
      <?php if ($laCK && !$daTT && $o['trang_thai'] !== 'Đã hủy'): ?>
        <a class="btn" href="thanh-toan.php?ok=<?= $o['id'] ?>">💳 Quét QR chuyển khoản</a>
        <form method="post" onsubmit="return confirm('Xác nhận bạn đã chuyển khoản thanh toán cho đơn #<?= $o['id'] ?>?')">
          <input type="hidden" name="action" value="xac_nhan_ck">
          <input type="hidden" name="id" value="<?= $o['id'] ?>">
          <button class="btn" type="submit" style="background:#15803d;border-color:#15803d">✅ Tôi đã chuyển khoản</button>
        </form>
      <?php endif; ?>
      <?php if ($o['trang_thai'] === 'Đang giao'): ?>
        <form method="post" onsubmit="return confirm('Xác nhận bạn đã nhận đủ sản phẩm của đơn hàng #<?= $o['id'] ?>?')">
          <input type="hidden" name="action" value="da_nhan_hang">
          <input type="hidden" name="id" value="<?= $o['id'] ?>">
          <button class="btn" type="submit" style="background:#15803d;border-color:#15803d">📦 Tôi đã nhận được hàng</button>
        </form>
      <?php endif; ?>
      <a class="btn btn-outline" href="thanh-toan.php?ok=<?= $o['id'] ?>">👁 Chi tiết &amp; Tiến trình</a>
      <a class="btn btn-outline" href="hoa-don.php?id=<?= $o['id'] ?>" target="_blank">🖨 In hóa đơn</a>
      <form method="post">
        <input type="hidden" name="action" value="mua_lai">
        <input type="hidden" name="id" value="<?= $o['id'] ?>">
        <button class="btn btn-outline" type="submit">🔄 Mua lại đơn này</button>
      </form>
      <?php if ($o['trang_thai'] === 'Chờ xử lý'): ?>
        <form method="post" onsubmit="return confirm('Bạn chắc chắn muốn hủy đơn này?')">
          <input type="hidden" name="action" value="huy">
          <input type="hidden" name="id" value="<?= $o['id'] ?>">
          <button class="btn btn-red" type="submit">Hủy đơn</button>
        </form>
      <?php endif; ?>
      <?php if ($o['trang_thai'] === 'Hoàn thành' && empty($o['yeu_cau_tra'])): ?>
        <button class="btn btn-outline" type="button" onclick="var f=document.getElementById('retForm<?= $o['id'] ?>');f.style.display=(f.style.display==='none'?'block':'none')" style="color:#b45309;border-color:#e6c89c">🔄 Yêu cầu Đổi / Trả hàng</button>
      <?php endif; ?>
    </div>

    <?php if (!empty($o['yeu_cau_tra'])): ?>
      <div style="margin-top:12px;padding:10px 14px;border-radius:10px;font-size:13.5px;background:<?= $o['yeu_cau_tra'] === 'da_duyet' ? '#e8f6ec;color:#1e7e34' : ($o['yeu_cau_tra'] === 'tu_choi' ? '#fdecea;color:#b24f4e' : '#fff8eb;color:#92400e') ?>">
        <?php if ($o['yeu_cau_tra'] === 'cho_duyet'): ?>
          <b>⏳ Đang chờ Cửa hàng duyệt yêu cầu Đổi / Trả hàng</b>
        <?php elseif ($o['yeu_cau_tra'] === 'da_duyet'): ?>
          <b>✓ Cửa hàng đã chấp nhận Đổi / Trả hàng &amp; Hoàn tiền / Hoàn kho</b>
        <?php else: ?>
          <b>✕ Yêu cầu Đổi / Trả hàng không được duyệt</b> (Liên hệ Hotline <?= e(SDT) ?> nếu cần hỗ trợ thêm)
        <?php endif; ?>
        <?php if (!empty($o['ly_do_tra'])): ?><br><small>Lý do gửi: "<?= e($o['ly_do_tra']) ?>"</small><?php endif; ?>
      </div>
    <?php endif; ?>

    <?php if ($o['trang_thai'] === 'Hoàn thành' && empty($o['yeu_cau_tra'])): ?>
      <form method="post" id="retForm<?= $o['id'] ?>" style="display:none;margin-top:12px;padding:14px 16px;border-radius:12px;background:rgba(255,248,235,0.12);border:1px solid rgba(242,206,152,0.35)">
        <input type="hidden" name="action" value="tra_hang">
        <input type="hidden" name="id" value="<?= $o['id'] ?>">
        <label style="display:block;font-weight:700;font-size:13.5px;margin-bottom:6px;color:#fbe3c2">🔄 Gửi yêu cầu Đổi / Trả hàng (Đổi trả trong <?= (int)SO_NGAY_DOI_TRA ?> ngày)</label>
        <div style="display:flex;gap:8px;flex-wrap:wrap">
          <input type="text" name="ly_do_tra" required maxlength="240" placeholder="Nhập lý do (VD: Vòi xịt bị kẹt, chai rò rỉ khi vận chuyển, giao nhầm dung tích...)" style="flex:1;min-width:240px">
          <button type="submit" class="btn">Gửi yêu cầu đổi/trả</button>
        </div>
      </form>
    <?php endif; ?>
  </div>
<?php endforeach; ?>
<?php include 'includes/footer.php'; ?>
