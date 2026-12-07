<?php
// Xuất danh sách đơn hàng ra file CSV (mở được bằng Excel)
require '../config/db.php';
yeuCauAdmin();

$trangThai = ['Chờ xử lý', 'Đang giao', 'Hoàn thành', 'Đã trả hàng', 'Đã hủy'];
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
if (in_array($locTT, $trangThai, true)) { $whereDon[] = "o.trang_thai = ?"; $paramsDon[] = $locTT; }
if (in_array($locPT, ['cod', 'ck'], true)) { $whereDon[] = "o.phuong_thuc = ?"; $paramsDon[] = $locPT; }
if (in_array($locThanhToan, ['da', 'chua'], true)) { $whereDon[] = "o.thanh_toan = ?"; $paramsDon[] = $locThanhToan; }
if ($locTra === 'cho_duyet') { $whereDon[] = "o.yeu_cau_tra = 'cho_duyet'"; }
if ($tuNgay !== '') { $whereDon[] = "DATE(o.ngay_tao) >= ?"; $paramsDon[] = $tuNgay; }
if ($denNgay !== '') { $whereDon[] = "DATE(o.ngay_tao) <= ?"; $paramsDon[] = $denNgay; }

$stEx = $pdo->prepare("SELECT o.*, u.email FROM orders o JOIN users u ON u.id = o.user_id WHERE " . implode(' AND ', $whereDon) . " ORDER BY o.id DESC");
$stEx->execute($paramsDon);
$orders = $stEx->fetchAll(PDO::FETCH_ASSOC);
$chiTiet = layChiTietDonHang($pdo, array_column($orders, 'id'));

// Tránh công thức độc hại khi mở bằng Excel: ô bắt đầu bằng = + - @ thì thêm dấu '
function csvAnToan($s) {
    $s = (string)$s;
    return (isset($s[0]) && strpbrk($s[0], '=+-@') !== false) ? "'" . $s : $s;
}

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="don-hang-' . date('Y-m-d') . '.csv"');
echo "\xEF\xBB\xBF"; // BOM để Excel hiển thị đúng tiếng Việt

$out = fopen('php://output', 'w');
fputcsv($out, ['Mã đơn', 'Ngày', 'Khách', 'Email', 'SĐT', 'Địa chỉ', 'Sản phẩm', 'Giảm giá', 'Mã giảm giá', 'Tổng tiền', 'Phí ship', 'Phương thức thanh toán', 'Tình trạng thanh toán', 'Trạng thái'], ',', '"', '\\');
foreach ($orders as $o) {
    $sp = [];
    foreach ($chiTiet[$o['id']] ?? [] as $it) {
        $sp[] = ($it['ten'] ?? 'SP đã xóa') . ' x' . $it['so_luong'];
    }
    fputcsv($out, [
        $o['id'], $o['ngay_tao'], csvAnToan($o['ten_nguoi_nhan']), csvAnToan($o['email']), csvAnToan($o['sdt']),
        csvAnToan($o['dia_chi']), csvAnToan(implode('; ', $sp)), (int)$o['giam_gia'], csvAnToan($o['ma_giam_gia']),
        (int)$o['tong_tien'], (int)($o['phi_ship'] ?? 0), tenPhuongThuc($o['phuong_thuc'] ?? 'cod'), (($o['thanh_toan'] ?? 'chua') === 'da' ? 'Đã thanh toán' : 'Chưa thanh toán'), $o['trang_thai'],
    ], ',', '"', '\\');
}
fclose($out);
