<?php
// Xuất toàn bộ cơ sở dữ liệu hiện tại ra file .sql để sao lưu / nộp bài
require '../config/db.php';
yeuCauAdmin();

$tables = ['users', 'suppliers', 'stock_imports', 'products', 'orders', 'order_items', 'reviews', 'coupons', 'wishlist', 'articles', 'contact_messages', 'security_logs', 'settings'];

header('Content-Type: application/sql; charset=utf-8');
header('Content-Disposition: attachment; filename="nuochoa-backup-' . date('Y-m-d') . '.sql"');

echo "-- Bản sao lưu cơ sở dữ liệu " . TEN_SHOP . " (" . date('d/m/Y H:i:s') . ")\n";
echo "CREATE DATABASE IF NOT EXISTS nuochoa CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;\n";
echo "USE nuochoa;\n";
echo "SET FOREIGN_KEY_CHECKS = 0;\n\n";

foreach ($tables as $tb) {
    if (!bangTonTai($pdo, $tb)) continue;
    $rowCreate = $pdo->query("SHOW CREATE TABLE `$tb`")->fetch(PDO::FETCH_ASSOC);
    if (!$rowCreate) continue;
    echo "DROP TABLE IF EXISTS `$tb`;\n";
    echo $rowCreate['Create Table'] . ";\n\n";

    $rows = $pdo->query("SELECT * FROM `$tb`")->fetchAll(PDO::FETCH_ASSOC);
    if ($rows) {
        $cols = array_map(function ($c) { return "`$c`"; }, array_keys($rows[0]));
        $colList = implode(', ', $cols);
        foreach ($rows as $r) {
            $vals = [];
            foreach ($r as $v) {
                $vals[] = ($v === null) ? 'NULL' : $pdo->quote((string)$v);
            }
            echo "INSERT INTO `$tb` ($colList) VALUES (" . implode(', ', $vals) . ");\n";
        }
        echo "\n";
    }
}

echo "SET FOREIGN_KEY_CHECKS = 1;\n";
