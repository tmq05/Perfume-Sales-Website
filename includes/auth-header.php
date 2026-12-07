<?php
$soLuongGio = array_sum($_SESSION['cart'] ?? []);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e(isset($title) ? $title . ' - ' . TEN_SHOP : TEN_SHOP) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;1,400;1,500;1,600&family=Playfair+Display:ital,wght@0,400;0,600;0,700;1,400;1,700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/style.css?v=<?= filemtime(__DIR__ . '/../assets/style.css') ?>">
</head>
<body class="store-auth-bg">
<?php include __DIR__ . '/auth-intro.php'; ?>
<header class="store-auth-topbar">
  <a class="sat-brand" href="index.php">
    <strong><?= e(TEN_SHOP) ?></strong>
    <small>Nước Hoa Chính Hãng &middot; Luxury Boutique</small>
  </a>
  <div class="sat-links">
    <a class="sat-pill sat-pill-home" href="index.php">&larr; Về trang chủ</a>
  </div>
</header>
<main class="store-auth-stage">
