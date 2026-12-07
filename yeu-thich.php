<?php
require 'config/db.php';
$title = 'Sản phẩm yêu thích';

// Bấm tim: thêm / bỏ yêu thích
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_SESSION['user'])) {
        header('Location: dang-nhap.php');
        exit;
    }
    $pid = (int)($_POST['id'] ?? 0);
    $uid = (int)$_SESSION['user']['id'];

    $st = $pdo->prepare("SELECT id FROM products WHERE id = ?");
    $st->execute([$pid]);
    if ($st->fetch()) {
        $st = $pdo->prepare("SELECT 1 FROM wishlist WHERE user_id = ? AND product_id = ?");
        $st->execute([$uid, $pid]);
        if ($st->fetch()) {
            $pdo->prepare("DELETE FROM wishlist WHERE user_id = ? AND product_id = ?")->execute([$uid, $pid]);
        } else {
            $pdo->prepare("INSERT INTO wishlist (user_id, product_id) VALUES (?, ?)")->execute([$uid, $pid]);
        }
    }

    // Quay lại trang trước (chỉ cho phép đường dẫn nội bộ dạng ten-trang.php?...)
    $back = $_POST['back'] ?? '';
    if (!preg_match('/^[A-Za-z0-9_\-]+\.php(\?[^\s#]*)?$/D', $back)) $back = 'yeu-thich.php';
    header('Location: ' . $back);
    exit;
}

if (!isset($_SESSION['user'])) {
    header('Location: dang-nhap.php');
    exit;
}

$st = $pdo->prepare("SELECT p.*,
      (SELECT ROUND(AVG(so_sao), 1) FROM reviews r WHERE r.product_id = p.id) AS diem,
      (SELECT COUNT(*) FROM reviews r WHERE r.product_id = p.id) AS so_dg
    FROM wishlist w JOIN products p ON p.id = w.product_id
    WHERE w.user_id = ? ORDER BY p.id DESC");
$st->execute([$_SESSION['user']['id']]);
$products = $st->fetchAll(PDO::FETCH_ASSOC);

include 'includes/header.php';
?>
<p><a class="btn-back" href="index.php">&larr; Quay lại trang sản phẩm</a></p>
<h1>Sản phẩm yêu thích</h1>
<?php if (!$products): ?>
  <p>Bạn chưa có sản phẩm yêu thích nào. Bấm biểu tượng ♡ trên sản phẩm để lưu lại.</p>
  <p><a class="btn" href="index.php">Xem sản phẩm ngay</a></p>
<?php endif; ?>
<div class="grid">
  <?php foreach ($products as $p): ?>
    <?php include 'includes/product-card.php'; ?>
  <?php endforeach; ?>
</div>
<?php include 'includes/footer.php'; ?>
