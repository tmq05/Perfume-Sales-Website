<?php
require 'config/db.php';
header('Content-Type: application/json; charset=utf-8');

$q = getStr('q');
if (mb_strlen($q) < 2) {
    echo '[]';
    exit;
}

$st = $pdo->prepare("SELECT id, ten, thuong_hieu, dung_tich, gia, hinh_anh
                     FROM products
                     WHERE ten LIKE ? OR thuong_hieu LIKE ? OR nhom_huong LIKE ?
                     ORDER BY (ton_kho > 0) DESC, id DESC
                     LIMIT 6");
$like = "%$q%";
$st->execute([$like, $like, $like]);
$out = [];
foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
    $out[] = [
        'id' => (int)$r['id'],
        'ten' => $r['ten'],
        'thuong_hieu' => $r['thuong_hieu'],
        'dung_tich' => (int)$r['dung_tich'],
        'gia_fmt' => money($r['gia']),
        'anh' => $r['hinh_anh'] ? urlAnh($r['hinh_anh']) : 'assets/lux/concierge_avatar.jpg',
    ];
}
echo json_encode($out, JSON_UNESCAPED_UNICODE);
