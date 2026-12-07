<?php
require 'config/db.php';
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    if ($act === 'qty' && $id > 0) {
        $delta = (int)($_POST['delta'] ?? 0);
        $cur = (int)($_SESSION['cart'][$id] ?? 0);
        $next = $cur + $delta;
        if ($next <= 0) {
            unset($_SESSION['cart'][$id], $_SESSION['cart_size'][$id]);
        } else {
            $st = $pdo->prepare("SELECT ton_kho FROM products WHERE id = ?");
            $st->execute([$id]);
            $ton = (int)$st->fetchColumn();
            $_SESSION['cart'][$id] = min($next, max(1, $ton));
        }
    } elseif ($act === 'remove' && $id > 0) {
        unset($_SESSION['cart'][$id], $_SESSION['cart_size'][$id]);
    }
}

[$items, $tong] = layGioHang($pdo);
$ma = $_SESSION['coupon'] ?? '';
$giam = 0;
if ($ma !== '' && $items) {
    [$giam, $loiMa] = kiemTraMaGiamGia($pdo, $ma, $tong);
    if ($loiMa) $giam = 0;
}
$phaiTra = max(0, $tong - $giam);

$freeTu = (int)MIEN_PHI_SHIP_TU;
$freePct = ($freeTu > 0) ? min(100, (int)round(($phaiTra / $freeTu) * 100)) : 100;
$freeConThieu = ($freeTu > 0 && $phaiTra < $freeTu) ? money($freeTu - $phaiTra) : '';

$outItems = [];
foreach ($items as $it) {
    $outItems[] = [
        'id' => (int)$it['id'],
        'ten' => $it['ten'],
        'dung_tich' => (int)$it['dung_tich'],
        'gia_fmt' => money($it['gia']),
        'so_luong' => (int)$it['so_luong'],
        'thanh_tien_fmt' => money($it['thanh_tien']),
        'anh' => !empty($it['hinh_anh']) ? urlAnh($it['hinh_anh']) : 'assets/lux/concierge_avatar.jpg',
    ];
}

echo json_encode([
    'ok' => true,
    'count' => (int)array_sum($_SESSION['cart']),
    'items' => $outItems,
    'tong_fmt' => money($tong),
    'giam_fmt' => $giam > 0 ? ('-' . money($giam)) : '',
    'phai_tra_fmt' => money($phaiTra),
    'free_pct' => $freePct,
    'free_missing' => $freeConThieu,
], JSON_UNESCAPED_UNICODE);
