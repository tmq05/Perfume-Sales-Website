<?php
require 'config/db.php';

if (!isset($_SESSION['user']) && !laAdminHopLe()) {
    header('Location: dang-nhap.php');
    exit;
}

$id = (int)($_GET['id'] ?? 0);
$st = $pdo->prepare("SELECT o.*, u.email FROM orders o JOIN users u ON u.id = o.user_id WHERE o.id = ?");
$st->execute([$id]);
$o = $st->fetch(PDO::FETCH_ASSOC);

// Chỉ chủ đơn hàng hoặc admin mới xem được
$laAdmin = laAdminHopLe();
$laChu = isset($_SESSION['user']) && $o && (int)$o['user_id'] === (int)$_SESSION['user']['id'];
if (!$o || (!$laChu && !$laAdmin)) {
    http_response_code(404);
    die('Không tìm thấy đơn hàng.');
}
$items = layChiTietDonHang($pdo, [$id])[$id] ?? [];
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Hóa đơn #<?= $o['id'] ?> - <?= e(TEN_SHOP) ?></title>
  <style>
    body { font-family: Arial, sans-serif; color: #333; max-width: 760px; margin: 24px auto; padding: 0 16px; }
    h1 { margin: 0; font-family: 'Times New Roman', serif; }
    .top { display: flex; justify-content: space-between; border-bottom: 2px solid #a66a70; padding-bottom: 12px; margin-bottom: 16px; gap: 16px; flex-wrap: wrap; }
    table { width: 100%; border-collapse: collapse; margin: 16px 0; }
    th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
    th { background: #f7eceb; }
    .right { text-align: right; }
    .total { font-size: 18px; font-weight: bold; }
    .actions { display: flex; gap: 10px; align-items: center; margin-bottom: 16px; }
    button, .btn-back-print { display: inline-flex; align-items: center; gap: 6px; padding: 9px 18px; background: #a66a70; color: #fff; border: 0; border-radius: 99px; cursor: pointer; font-size: 14px; font-weight: bold; text-decoration: none; }
    .btn-back-print { background: #fff; color: #7a4a50; border: 1.5px solid #a66a70; }
    .btn-back-print:hover { background: #f9e4e4; }
    @media print { .actions { display: none; } body { margin: 0; } }
  </style>
</head>
<body>
  <div class="actions">
    <a class="btn-back-print" href="index.php" onclick="if (history.length > 1) { history.back(); return false; }">&larr; Quay lại</a>
    <button type="button" onclick="window.print()">🖨 In hóa đơn</button>
  </div>
  <div class="top">
    <div>
      <h1><?= e(TEN_SHOP) ?></h1>
      <div><?= e(DIA_CHI) ?></div>
      <div>ĐT: <?= e(SDT) ?> - Email: <?= e(EMAIL) ?></div>
    </div>
    <div class="right">
      <h2 style="margin:0">HÓA ĐƠN #<?= $o['id'] ?></h2>
      <div>Ngày: <?= e($o['ngay_tao']) ?></div>
      <div>Trạng thái: <?= e($o['trang_thai']) ?></div>
    </div>
  </div>

  <p><b>Người nhận:</b> <?= e($o['ten_nguoi_nhan']) ?><br>
     <b>Số điện thoại:</b> <?= e($o['sdt']) ?><br>
     <b>Địa chỉ:</b> <?= e($o['dia_chi']) ?><br>
     <?php if (!empty($o['goi_qua'])): ?>
       <b>🎁 Gói quà tặng:</b> Có gói hộp quà miễn phí<?= !empty($o['loi_chuc']) ? (' — Lời chúc thiệp: <i>"' . e($o['loi_chuc']) . '"</i>') : '' ?><br>
     <?php endif; ?>
     <b>Thanh toán:</b> <?= e(tenPhuongThuc($o['phuong_thuc'] ?? 'cod')) ?> - <?= ($o['thanh_toan'] ?? 'chua') === 'da' ? 'Đã thanh toán' : 'Chưa thanh toán' ?></p>

  <table>
    <tr><th>#</th><th>Sản phẩm</th><th class="right">Đơn giá</th><th class="right">SL</th><th class="right">Thành tiền</th></tr>
    <?php $stt = 0; $tamTinh = 0; foreach ($items as $it): $stt++; $tt = $it['gia'] * $it['so_luong']; $tamTinh += $tt; ?>
      <tr>
        <td><?= $stt ?></td>
        <td><?= e($it['ten'] ?? 'Sản phẩm đã bị xóa') ?></td>
        <td class="right"><?= money($it['gia']) ?></td>
        <td class="right"><?= $it['so_luong'] ?></td>
        <td class="right"><?= money($tt) ?></td>
      </tr>
    <?php endforeach; ?>
    <tr><td colspan="4" class="right">Tạm tính</td><td class="right"><?= money($tamTinh) ?></td></tr>
    <?php if ((int)($o['giam_gia'] ?? 0) > 0): ?>
      <tr><td colspan="4" class="right">Giảm giá (<?= e($o['ma_giam_gia']) ?>)</td><td class="right">-<?= money($o['giam_gia']) ?></td></tr>
    <?php endif; ?>
    <tr><td colspan="4" class="right">Phí vận chuyển</td><td class="right"><?= (int)($o['phi_ship'] ?? 0) > 0 ? money($o['phi_ship']) : 'Miễn phí' ?></td></tr>
    <tr class="total"><td colspan="4" class="right">Tổng thanh toán</td><td class="right"><?= money($o['tong_tien']) ?></td></tr>
  </table>
  <?php if (($o['phuong_thuc'] ?? '') === 'ck' && ($o['thanh_toan'] ?? 'chua') !== 'da' && ($o['trang_thai'] ?? '') !== 'Đã hủy'): ?>
    <div style="display:flex;align-items:center;gap:18px;border:1px solid #ddd;border-radius:10px;padding:14px;margin:16px 0;background:#fcfaf9">
      <img src="<?= e(qrThanhToan($o['tong_tien'], 'DH' . $o['id'])) ?>" alt="VietQR" style="width:140px;height:140px;object-fit:contain;background:#fff;padding:4px;border:1px solid #eee;border-radius:8px">
      <div>
        <b>Quét mã VietQR để thanh toán đơn #<?= $o['id'] ?></b><br>
        Ngân hàng: <b><?= e(NGAN_HANG_TEN) ?></b> · STK: <b><?= e(SO_TAI_KHOAN) ?></b><br>
        Chủ tài khoản: <b><?= e(CHU_TAI_KHOAN) ?></b><br>
        Số tiền: <b><?= money($o['tong_tien']) ?></b> · Nội dung: <b>DH<?= $o['id'] ?></b>
      </div>
    </div>
  <?php endif; ?>
  <p style="text-align:center;color:#777"><i><?= e(SLOGAN) ?></i><br>Cảm ơn quý khách đã mua hàng!</p>
</body>
</html>
