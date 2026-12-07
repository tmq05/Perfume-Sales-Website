<?php
require '../config/db.php';
yeuCauAdmin();

$id = (int)($_GET['id'] ?? 0);
$st = $pdo->prepare("SELECT si.*,
        p.ten AS ten_sp, p.thuong_hieu, p.dung_tich, p.gia AS gia_ban_ht, p.ton_kho AS ton_hien_tai,
        s.ma_ncc, s.ten AS ten_ncc, s.nguoi_lien_he, s.sdt AS sdt_ncc, s.email AS email_ncc, s.dia_chi AS dia_chi_ncc,
        s.thoi_gian_giao AS tg_giao_ncc, s.phuong_thuc_van_chuyen AS pt_ncc, s.lich_co_hang, s.dieu_khoan_tt
    FROM stock_imports si
    LEFT JOIN products p ON p.id = si.product_id
    LEFT JOIN suppliers s ON s.id = si.supplier_id
    WHERE si.id = ?");
$st->execute([$id]);
$p = $st->fetch(PDO::FETCH_ASSOC);

if (!$p) {
    http_response_code(404);
    die('Không tìm thấy phiếu nhập kho.');
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Phiếu nhập kho <?= e($p['ma_phieu']) ?> - <?= e(TEN_SHOP) ?></title>
  <style>
    * { box-sizing: border-box; }
    body {
      margin: 0;
      padding: 28px 16px;
      background: #f5f0ec;
      font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
      color: #2c1e20;
      font-variant-numeric: lining-nums tabular-nums;
    }
    .toolbar {
      max-width: 820px;
      margin: 0 auto 16px;
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 10px;
    }
    .btn {
      display: inline-block;
      padding: 9px 18px;
      border-radius: 10px;
      border: 1.5px solid #5c2d35;
      background: #5c2d35;
      color: #fff;
      font-weight: 600;
      font-size: 14px;
      text-decoration: none;
      cursor: pointer;
    }
    .btn-outline {
      background: #fff;
      color: #5c2d35;
    }
    .sheet {
      max-width: 820px;
      margin: 0 auto;
      background: #fff;
      border: 1px solid #e4d5d2;
      border-radius: 16px;
      padding: 36px 40px;
      box-shadow: 0 12px 32px rgba(92, 45, 53, 0.08);
    }
    .sheet-head {
      display: flex;
      justify-content: space-between;
      align-items: flex-start;
      border-bottom: 2px solid #5c2d35;
      padding-bottom: 18px;
      margin-bottom: 22px;
      gap: 20px;
    }
    .shop-title {
      font-size: 22px;
      font-weight: 800;
      color: #5c2d35;
      margin: 0 0 4px;
    }
    .muted { color: #7a6668; font-size: 13.5px; line-height: 1.5; }
    .voucher-title {
      text-align: right;
    }
    .voucher-title h1 {
      margin: 0 0 6px;
      font-size: 22px;
      letter-spacing: 0.04em;
      color: #5c2d35;
    }
    .voucher-code {
      display: inline-block;
      background: #fdf4ea;
      border: 1px solid #e4c8a4;
      color: #8a5210;
      padding: 4px 12px;
      border-radius: 8px;
      font-weight: 700;
      font-size: 14px;
    }
    .info-grid {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 18px;
      margin-bottom: 22px;
    }
    .info-box {
      background: #fcf9f7;
      border: 1px solid #eee2de;
      border-radius: 12px;
      padding: 14px 16px;
      font-size: 14px;
      line-height: 1.6;
    }
    .info-box h3 {
      margin: 0 0 8px;
      font-size: 13px;
      text-transform: uppercase;
      letter-spacing: 0.05em;
      color: #8a5210;
    }
    table {
      width: 100%;
      border-collapse: collapse;
      margin-bottom: 18px;
      font-size: 14px;
    }
    th {
      background: #f8ecea;
      color: #5c2d35;
      text-align: left;
      padding: 11px 12px;
      border: 1px solid #e6d4d2;
      font-weight: 700;
    }
    td {
      padding: 11px 12px;
      border: 1px solid #e6d4d2;
      vertical-align: middle;
    }
    .num { text-align: right; white-space: nowrap; }
    .total-row td {
      background: #fdf6ee;
      font-weight: 800;
      font-size: 15.5px;
      color: #5c2d35;
    }
    .note-box {
      background: #fffcf8;
      border-left: 4px solid #d4a064;
      padding: 10px 14px;
      margin-bottom: 28px;
      font-size: 14px;
    }
    .signs {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 20px;
      text-align: center;
      margin-top: 30px;
      font-size: 14px;
    }
    .signs small { display: block; color: #7a6668; margin-top: 3px; }
    .sign-space { height: 74px; }
    @media print {
      body { background: #fff; padding: 0; }
      .toolbar { display: none; }
      .sheet { box-shadow: none; border: none; padding: 12px; max-width: 100%; }
    }
  </style>
</head>
<body>
  <div class="toolbar">
    <a class="btn btn-outline" href="nhap-kho.php">&larr; Quay lại Nhập kho</a>
    <button type="button" class="btn" onclick="window.print()">🖨 In phiếu nhập (PDF)</button>
  </div>

  <div class="sheet">
    <div class="sheet-head">
      <div>
        <div class="shop-title"><?= e(TEN_SHOP) ?></div>
        <div class="muted">
          Địa chỉ: <?= e(DIA_CHI) ?><br>
          Hotline: <?= e(SDT) ?> · Email: <?= e(EMAIL) ?>
        </div>
      </div>
      <div class="voucher-title">
        <h1>PHIẾU NHẬP KHO</h1>
        <div class="voucher-code"><?= e($p['ma_phieu']) ?></div>
        <div class="muted" style="margin-top:6px">Ngày lập: <?= date('d/m/Y H:i', strtotime($p['ngay_nhap'])) ?></div>
      </div>
    </div>

    <div class="info-grid">
      <div class="info-box">
        <h3>Thông tin Nhà cung cấp &amp; Lịch cung ứng</h3>
        <?php if (!empty($p['ten_ncc'])): ?>
          <b><?= e($p['ten_ncc']) ?></b> <?= !empty($p['ma_ncc']) ? '(' . e($p['ma_ncc']) . ')' : '' ?><br>
          <?php if (!empty($p['nguoi_lien_he'])): ?>Đầu mối: <?= e($p['nguoi_lien_he']) ?><?= !empty($p['sdt_ncc']) ? ' · SĐT: ' . e($p['sdt_ncc']) : '' ?><br><?php endif; ?>
          <?php if (!empty($p['dia_chi_ncc'])): ?>Địa chỉ: <?= e($p['dia_chi_ncc']) ?><br><?php endif; ?>
          Thời gian giao cam kết: <b>~<?= (int)($p['tg_giao_ncc'] ?: 3) ?> ngày</b><br>
          <?php if (!empty($p['lich_co_hang'])): ?>Lịch xuất kho / Có hàng: <b><?= e($p['lich_co_hang']) ?></b><br><?php endif; ?>
          <?php if (!empty($p['dieu_khoan_tt'])): ?>Điều khoản TT: <b><?= e($p['dieu_khoan_tt']) ?></b><?php endif; ?>
        <?php else: ?>
          <i>Nhập lẻ / Nguồn tự túc</i>
        <?php endif; ?>
      </div>
      <div class="info-box">
        <h3>Tiến độ Giao hàng &amp; Nhập kho</h3>
        <?php $ttG = $p['trang_thai_giao'] ?? 'da_nhap'; ?>
        Trạng thái lô hàng:
        <?php if ($ttG === 'da_nhap'): ?>
          <b style="color:#1e7e34">✅ Đã nhận hàng &amp; Nhập kho</b>
        <?php elseif ($ttG === 'dang_giao'): ?>
          <b style="color:#0369a1">🚚 Đang vận chuyển về kho</b>
        <?php else: ?>
          <b style="color:#b45309">⏳ Đã đặt hàng NCC (Chờ xuất kho)</b>
        <?php endif; ?>
        <br>
        Ngày đặt hàng: <b><?= date('d/m/Y H:i', strtotime($p['ngay_nhap'])) ?></b><br>
        Ngày dự kiến có hàng: <b style="color:#8a5210"><?= !empty($p['ngay_du_kien']) ? date('d/m/Y', strtotime($p['ngay_du_kien'])) : date('d/m/Y', strtotime($p['ngay_nhap'])) ?></b><br>
        <?php if (!empty($p['ngay_nhan_thuc_te']) && $ttG === 'da_nhap'): ?>
          Ngày nhận thực tế: <b style="color:#1e7e34"><?= date('d/m/Y H:i', strtotime($p['ngay_nhan_thuc_te'])) ?></b><br>
        <?php endif; ?>
        Phương thức giao: <b><?= e($p['phuong_thuc_giao'] ?: ($p['pt_ncc'] ?? 'Kho nội địa giao nhanh')) ?></b>
        <?php if (!empty($p['ma_van_don'])): ?><br>Mã vận đơn (Tracking): <b><?= e($p['ma_van_don']) ?></b><?php endif; ?>
      </div>
    </div>

    <table>
      <thead>
        <tr>
          <th style="width:48px">STT</th>
          <th>Sản phẩm</th>
          <th>Thương hiệu</th>
          <th class="num">Dung tích</th>
          <th class="num">Số lượng</th>
          <th class="num">Đơn giá nhập</th>
          <th class="num">Thành tiền</th>
        </tr>
      </thead>
      <tbody>
        <tr>
          <td>1</td>
          <td><b><?= e($p['ten_sp'] ?? ('Sản phẩm #' . $p['product_id'])) ?></b></td>
          <td><?= e($p['thuong_hieu'] ?? '—') ?></td>
          <td class="num"><?= !empty($p['dung_tich']) ? ((int)$p['dung_tich'] . 'ml') : '—' ?></td>
          <td class="num"><b>+<?= (int)$p['so_luong'] ?></b></td>
          <td class="num"><?= money($p['gia_nhap']) ?></td>
          <td class="num"><b><?= money($p['tong_tien']) ?></b></td>
        </tr>
      </tbody>
      <tfoot>
        <tr class="total-row">
          <td colspan="4">TỔNG CỘNG PHIẾU NHẬP</td>
          <td class="num">+<?= (int)$p['so_luong'] ?> chai</td>
          <td></td>
          <td class="num"><?= money($p['tong_tien']) ?></td>
        </tr>
      </tfoot>
    </table>

    <div class="note-box">
      <b>Ghi chú lô hàng:</b> <?= e($p['ghi_chu'] ?: 'Không có ghi chú thêm.') ?>
    </div>

    <div class="signs">
      <div>
        <b>Người lập phiếu</b>
        <small>(Ký, ghi rõ họ tên)</small>
        <div class="sign-space"></div>
        <b><?= e($p['nguoi_nhap'] ?: 'Quản trị viên') ?></b>
      </div>
      <div>
        <b>Thủ kho xác nhận</b>
        <small>(Ký, ghi rõ họ tên)</small>
        <div class="sign-space"></div>
        <span>........................</span>
      </div>
      <div>
        <b>Đại diện Nhà cung cấp</b>
        <small>(Ký, đóng dấu)</small>
        <div class="sign-space"></div>
        <span><?= e($p['nguoi_lien_he'] ?: '........................') ?></span>
      </div>
    </div>
  </div>
</body>
</html>
