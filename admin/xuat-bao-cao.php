<?php
// Xem trực tiếp & Xuất báo cáo Tồn kho hoặc Doanh thu (Excel .xls / CSV / In PDF)
require '../config/db.php';
yeuCauAdmin();

function csvSafe($s) {
    $s = (string)$s;
    return (isset($s[0]) && strpbrk($s[0], '=+-@') !== false) ? "'" . $s : $s;
}

$loai = getStr('loai') ?: 'ton-kho';
$dinhDang = getStr('format'); // '' = xem trực tiếp trên web, 'xls' = tải Excel, 'csv' = tải CSV
$ngayFile = date('Y-m-d');

if ($loai === 'doanh-thu') {
    $tieuDe = 'Báo cáo Doanh thu theo Tháng/Năm';
    $tenFileBase = 'bao-cao-doanh-thu-' . $ngayFile;
    $headers = ['Tháng/Năm', 'Số đơn hợp lệ', 'Đã thanh toán', 'Chưa thanh toán', 'Tổng giảm giá (đ)', 'Tổng doanh thu (đ)'];
    $raw = $pdo->query("
        SELECT DATE_FORMAT(ngay_tao, '%m/%Y') AS thang_nam,
               COUNT(*) AS so_don,
               SUM(CASE WHEN thanh_toan = 'da' THEN 1 ELSE 0 END) AS don_da_tt,
               SUM(CASE WHEN thanh_toan <> 'da' THEN 1 ELSE 0 END) AS don_chua_tt,
               COALESCE(SUM(giam_gia), 0) AS tong_giam,
               COALESCE(SUM(tong_tien), 0) AS doanh_thu
        FROM orders
        WHERE trang_thai NOT IN ('Đã hủy', 'Đã trả hàng')
        GROUP BY DATE_FORMAT(ngay_tao, '%Y-%m'), DATE_FORMAT(ngay_tao, '%m/%Y')
        ORDER BY DATE_FORMAT(ngay_tao, '%Y-%m') DESC
    ")->fetchAll(PDO::FETCH_ASSOC);

    $rows = [];
    $tongDon = 0; $tongDaTT = 0; $tongChuaTT = 0; $tongGiam = 0; $tongDT = 0;
    foreach ($raw as $r) {
        $sd = (int)$r['so_don'];
        $da = (int)$r['don_da_tt'];
        $chua = (int)$r['don_chua_tt'];
        $giam = (int)$r['tong_giam'];
        $dt = (int)$r['doanh_thu'];
        $tongDon += $sd; $tongDaTT += $da; $tongChuaTT += $chua; $tongGiam += $giam; $tongDT += $dt;
        $rows[] = [$r['thang_nam'], $sd, $da, $chua, $giam, $dt];
    }
    $footerRow = ['TỔNG CỘNG', $tongDon, $tongDaTT, $tongChuaTT, $tongGiam, $tongDT];
    $moneyCols = [4, 5];
} else {
    $loai = 'ton-kho';
    $tieuDe = 'Báo cáo Tồn kho Sản phẩm';
    $tenFileBase = 'bao-cao-ton-kho-' . $ngayFile;
    $headers = ['Mã SP', 'Tên sản phẩm', 'Thương hiệu', 'Giới tính', 'Dung tích (ml)', 'Nhóm hương', 'Giá gốc (đ)', 'Giá bán (đ)', 'Tồn kho', 'Giá trị tồn kho (đ)', 'Tình trạng'];
    $spList = $pdo->query("SELECT * FROM products ORDER BY ton_kho ASC, id DESC")->fetchAll(PDO::FETCH_ASSOC);

    $rows = [];
    $tongTon = 0; $tongGiaTri = 0;
    foreach ($spList as $p) {
        $ton = (int)$p['ton_kho'];
        $giaBan = (int)$p['gia'];
        $giaGoc = (int)($p['gia_cu'] ?: $p['gia']);
        $giaTri = $ton * $giaBan;
        $tongTon += $ton;
        $tongGiaTri += $giaTri;
        $tinhTrang = $ton <= 0 ? 'Hết hàng' : ($ton <= 5 ? 'Sắp hết hàng' : 'Còn hàng');
        $rows[] = [
            (int)$p['id'],
            $p['ten'],
            $p['thuong_hieu'],
            $p['gioi_tinh'],
            (int)$p['dung_tich'],
            $p['nhom_huong'],
            $giaGoc,
            $giaBan,
            $ton,
            $giaTri,
            $tinhTrang,
        ];
    }
    $footerRow = ['TỔNG', count($rows) . ' SP', '', '', '', '', '', '', $tongTon, $tongGiaTri, ''];
    $moneyCols = [6, 7, 9];
}

// 1) Tải file CSV chuẩn UTF-8 (gửi đầy đủ header TRƯỚC khi echo BOM)
if ($dinhDang === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $tenFileBase . '.csv"');
    echo "\xEF\xBB\xBF";
    $out = fopen('php://output', 'w');
    fputcsv($out, $headers, ',', '"', '\\');
    foreach ($rows as $row) {
        $safe = array_map(fn($v) => is_string($v) ? csvSafe($v) : $v, $row);
        fputcsv($out, $safe, ',', '"', '\\');
    }
    fputcsv($out, $footerRow, ',', '"', '\\');
    fclose($out);
    exit;
}

// 2) Tải file Excel (.xls) mở trực tiếp bằng Microsoft Excel / WPS / LibreOffice
if ($dinhDang === 'xls') {
    header('Content-Type: application/vnd.ms-excel; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $tenFileBase . '.xls"');
    echo "\xEF\xBB\xBF";
    ?>
    <html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">
    <head><meta charset="UTF-8"><style>
      table { border-collapse: collapse; font-family: Arial, sans-serif; font-size: 13px; }
      th { background: #5c2d35; color: #fff; padding: 8px 10px; border: 1px solid #ccc; }
      td { padding: 7px 10px; border: 1px solid #ddd; }
      .total td { background: #fdf6ee; font-weight: bold; }
      .num { text-align: right; mso-number-format:"\#\,\#\#0"; }
    </style></head>
    <body>
      <h3><?= e($tieuDe . ' — ' . TEN_SHOP . ' (' . date('d/m/Y H:i') . ')') ?></h3>
      <table>
        <tr><?php foreach ($headers as $h): ?><th><?= e($h) ?></th><?php endforeach; ?></tr>
        <?php foreach ($rows as $row): ?>
          <tr>
            <?php foreach ($row as $ci => $val): ?>
              <td class="<?= is_int($val) ? 'num' : '' ?>"><?= e((string)$val) ?></td>
            <?php endforeach; ?>
          </tr>
        <?php endforeach; ?>
        <tr class="total">
          <?php foreach ($footerRow as $ci => $val): ?>
            <td class="<?= is_int($val) ? 'num' : '' ?>"><?= e((string)$val) ?></td>
          <?php endforeach; ?>
        </tr>
      </table>
    </body></html>
    <?php
    exit;
}

// 3) Mặc định: Hiển thị bảng báo cáo đẹp ngay trên trình duyệt + nút tải Excel / CSV / In PDF
$base = '../';
$title = $tieuDe;
include '../includes/admin-header.php';
?>
<div class="panel-head" style="margin-bottom:16px">
  <div>
    <h1 style="margin:0">📊 <?= e($tieuDe) ?></h1>
    <small style="color:var(--muted)">Xuất lúc <?= date('d/m/Y H:i') ?> · Xem trực tiếp tại đây hoặc tải file Excel / CSV về thư mục <b>Downloads</b></small>
  </div>
  <div class="report-actions">
    <a class="btn" href="xuat-bao-cao.php?loai=<?= e($loai) ?>&amp;format=xls">📥 Tải file Excel (.xls)</a>
    <a class="btn btn-outline" href="xuat-bao-cao.php?loai=<?= e($loai) ?>&amp;format=csv">📄 Tải file CSV (.csv)</a>
    <button type="button" class="btn btn-outline" onclick="window.print()">🖨 In / Lưu PDF</button>
  </div>
</div>

<div class="table-wrap">
<table>
  <thead>
    <tr>
      <?php foreach ($headers as $h): ?><th><?= e($h) ?></th><?php endforeach; ?>
    </tr>
  </thead>
  <tbody>
    <?php foreach ($rows as $row): ?>
      <tr>
        <?php foreach ($row as $ci => $val): ?>
          <td style="<?= in_array($ci, $moneyCols, true) || is_int($val) ? 'text-align:right;white-space:nowrap' : '' ?>">
            <?php
              if (in_array($ci, $moneyCols, true) && is_int($val)) echo money($val);
              else echo e((string)$val);
            ?>
          </td>
        <?php endforeach; ?>
      </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?>
      <tr><td colspan="<?= count($headers) ?>">Chưa có dữ liệu báo cáo.</td></tr>
    <?php endif; ?>
  </tbody>
  <?php if ($rows): ?>
  <tfoot>
    <tr style="background:#fdf6ee;font-weight:700;border-top:2px solid #d9b08c">
      <?php foreach ($footerRow as $ci => $val): ?>
        <td style="<?= in_array($ci, $moneyCols, true) || is_int($val) ? 'text-align:right;white-space:nowrap;color:var(--rose-deep)' : '' ?>">
          <?php
            if (in_array($ci, $moneyCols, true) && is_int($val)) echo money($val);
            else echo e((string)$val);
          ?>
        </td>
      <?php endforeach; ?>
    </tr>
  </tfoot>
  <?php endif; ?>
</table>
</div>
<?php include '../includes/admin-footer.php'; ?>
