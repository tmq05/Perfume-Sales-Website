<?php
$base = '../';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e(($title ?? 'Quản trị') . ' - ' . TEN_SHOP) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&family=Cormorant+Garamond:ital,wght@0,600;1,600;1,700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../assets/style.css?v=<?= filemtime(__DIR__ . '/../assets/style.css') ?>">
</head>
<body class="admin-body">
<header class="admin-top">
  <div class="container admin-top-inner">
    <a class="admin-brand" href="index.php">
      <span class="admin-brand-ico" aria-hidden="true">
        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2L2 7l10 5 10-5-10-5z"/><path d="M2 17l10 5 10-5"/><path d="M2 12l10 5 10-5"/></svg>
      </span>
      <span class="admin-brand-text">
        <small>Hệ thống quản trị &amp; điều hành Boutique · Admin Portal</small>
        <strong><?= e(TEN_SHOP) ?> <em class="admin-brand-sub">· Haute Parfumerie</em></strong>
      </span>
    </a>
    <?php
      $tenAdm = (string)($_SESSION['admin']['ten'] ?? 'Admin');
      $chuDauAdm = mb_strtoupper(mb_substr(trim($tenAdm), 0, 1, 'UTF-8'), 'UTF-8');
    ?>
    <div class="admin-user">
      <div class="admin-hello-chip">
        <span class="admin-hello-av"><?= e($chuDauAdm) ?><i class="admin-online-dot"></i></span>
        <span class="admin-hello-meta">
          <small>Quản trị viên</small>
          <b><?= e($tenAdm) ?></b>
        </span>
      </div>
      <a class="admin-top-btn admin-top-site" href="../index.php" target="_blank">
        <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>
        <span>Xem website</span>
      </a>
      <a class="admin-top-btn logout" href="dang-xuat.php">
        <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
        <span>Đăng xuất</span>
      </a>
    </div>
  </div>
</header>
<main class="container">
<?php include __DIR__ . '/admin-nav.php'; ?>
