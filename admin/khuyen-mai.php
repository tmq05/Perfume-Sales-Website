<?php
require '../config/db.php';
$base = '../';
$title = 'Quản trị - Khuyến mãi & Flash Sale';
yeuCauAdmin();

$kmMsg = $_SESSION['km_msg'] ?? '';
unset($_SESSION['km_msg']);

// Áp dụng Flash Sale hàng loạt theo thương hiệu hoặc toàn cửa hàng
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'flash_sale') {
    $th = trim($_POST['thuong_hieu'] ?? '');
    $pt = max(5, min(50, (int)($_POST['phan_tram'] ?? 10)));
    if ($th !== '') {
        $pdo->prepare("UPDATE products SET gia_cu = gia WHERE (gia_cu IS NULL OR gia_cu = 0) AND thuong_hieu = ?")->execute([$th]);
        $pdo->prepare("UPDATE products SET gia = GREATEST(10000, ROUND((gia_cu * (100 - ?)) / 100, -4)) WHERE thuong_hieu = ? AND gia_cu > 0")->execute([$pt, $th]);
        $_SESSION['km_msg'] = "Đã áp dụng Flash Sale giảm {$pt}% cho thương hiệu {$th}!";
    } else {
        $pdo->exec("UPDATE products SET gia_cu = gia WHERE gia_cu IS NULL OR gia_cu = 0");
        $pdo->prepare("UPDATE products SET gia = GREATEST(10000, ROUND((gia_cu * (100 - ?)) / 100, -4)) WHERE gia_cu > 0")->execute([$pt]);
        $_SESSION['km_msg'] = "Đã áp dụng Flash Sale giảm {$pt}% cho toàn bộ sản phẩm!";
    }
    header('Location: khuyen-mai.php');
    exit;
}

// Khôi phục giá gốc
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'huy_flash_sale') {
    $th = trim($_POST['thuong_hieu'] ?? '');
    if ($th !== '') {
        $pdo->prepare("UPDATE products SET gia = gia_cu, gia_cu = NULL WHERE gia_cu IS NOT NULL AND gia_cu > 0 AND thuong_hieu = ?")->execute([$th]);
        $_SESSION['km_msg'] = "Đã khôi phục giá gốc cho thương hiệu {$th}!";
    } else {
        $pdo->exec("UPDATE products SET gia = gia_cu, gia_cu = NULL WHERE gia_cu IS NOT NULL AND gia_cu > 0");
        $_SESSION['km_msg'] = 'Đã khôi phục giá gốc cho tất cả sản phẩm!';
    }
    header('Location: khuyen-mai.php');
    exit;
}

// Ghim sản phẩm vào mục "Ưu Đãi Đêm Hoàng Gia"
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'ghim_hoang_gia') {
    $pid = (int)($_POST['product_id'] ?? 0);
    $pt = max(0, min(50, (int)($_POST['phan_tram'] ?? 0)));
    if ($pid > 0) {
        if ($pt > 0) {
            $pdo->prepare("UPDATE products SET gia_cu = IF(gia_cu IS NULL OR gia_cu = 0, gia, gia_cu) WHERE id = ?")->execute([$pid]);
            $pdo->prepare("UPDATE products SET gia = GREATEST(10000, ROUND((gia_cu * (100 - ?)) / 100, -4)), uu_dai_hoang_gia = 1 WHERE id = ?")->execute([$pt, $pid]);
            $_SESSION['km_msg'] = "Đã ghim sản phẩm #{$pid} lên Ưu Đãi Đêm Hoàng Gia (giảm {$pt}%)!";
        } else {
            $pdo->prepare("UPDATE products SET uu_dai_hoang_gia = 1 WHERE id = ?")->execute([$pid]);
            $_SESSION['km_msg'] = "Đã ghim sản phẩm #{$pid} lên Ưu Đãi Đêm Hoàng Gia!";
        }
    }
    header('Location: khuyen-mai.php#uu-dai-hoang-gia');
    exit;
}

// Gỡ sản phẩm khỏi mục "Ưu Đãi Đêm Hoàng Gia"
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'bo_ghim_hoang_gia') {
    $pid = (int)($_POST['product_id'] ?? 0);
    if ($pid > 0) {
        $pdo->prepare("UPDATE products SET uu_dai_hoang_gia = 0 WHERE id = ?")->execute([$pid]);
        $_SESSION['km_msg'] = "Đã gỡ sản phẩm #{$pid} khỏi mục Ưu Đãi Đêm Hoàng Gia!";
    }
    header('Location: khuyen-mai.php#uu-dai-hoang-gia');
    exit;
}

// Lưu thời gian kết thúc đồng hồ đếm ngược Ưu Đãi Đêm Hoàng Gia
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'luu_thoi_gian_hoang_gia') {
    $hanRaw = trim($_POST['han_hoang_gia'] ?? '');
    $presetGiờ = (int)($_POST['preset_hours'] ?? 0);
    if ($presetGiờ === -1) {
        $hanSave = '';
    } elseif ($presetGiờ > 0) {
        $hanSave = date('Y-m-d\TH:i', time() + $presetGiờ * 3600);
    } elseif ($hanRaw !== '' && strtotime($hanRaw) !== false) {
        $hanSave = date('Y-m-d\TH:i', strtotime($hanRaw));
    } else {
        $hanSave = '';
    }

    $cfgPath = __DIR__ . '/../config/settings.json';
    $cfgCur = file_exists($cfgPath) ? (json_decode((string)file_get_contents($cfgPath), true) ?: []) : [];
    $cfgCur['han_hoang_gia'] = $hanSave;
    file_put_contents($cfgPath, json_encode($cfgCur, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    $_SESSION['km_msg'] = $hanSave !== ''
        ? ('Đã cập nhật thời gian kết thúc Ưu Đãi Đêm Hoàng Gia đến ' . date('d/m/Y H:i', strtotime($hanSave)) . '!')
        : 'Đã đặt lại đồng hồ Ưu Đãi Đêm Hoàng Gia về mặc định (đếm tới 23:59:59 mỗi ngày)!';
    header('Location: khuyen-mai.php#uu-dai-hoang-gia');
    exit;
}

$tongSP = (int)$pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
$soDangSale = (int)$pdo->query("SELECT COUNT(*) FROM products WHERE gia_cu IS NOT NULL AND gia_cu > gia")->fetchColumn();
$dsThuongHieu = $pdo->query("SELECT DISTINCT thuong_hieu FROM products ORDER BY thuong_hieu")->fetchAll(PDO::FETCH_COLUMN);
$dsGhimHG = $pdo->query("SELECT id, ten, thuong_hieu, gia, gia_cu, hinh_anh, ton_kho FROM products WHERE uu_dai_hoang_gia = 1 ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
$dsAllSpSelect = $pdo->query("SELECT id, ten, thuong_hieu, gia, uu_dai_hoang_gia FROM products WHERE ton_kho > 0 ORDER BY uu_dai_hoang_gia DESC, thuong_hieu ASC, ten ASC")->fetchAll(PDO::FETCH_ASSOC);

include '../includes/admin-header.php';
?>
<div class="panel-head" style="margin-bottom:16px">
  <h1 style="margin:0">⚡ Quản lý Khuyến mãi &amp; Ưu Đãi Đêm Hoàng Gia</h1>
  <div class="report-actions">
    <a class="btn btn-outline" href="ma-giam-gia.php">🎟 Mã giảm giá</a>
    <a class="btn btn-outline" href="san-pham.php?kho=sale">🧴 Xem SP đang giảm giá</a>
  </div>
</div>

<?php if ($kmMsg): ?>
  <div class="alert alert-ok"><?= e($kmMsg) ?></div>
<?php endif; ?>

<div class="adm-mini-stats" style="grid-template-columns:repeat(4,1fr);margin-bottom:16px">
  <div class="ams-card active"><small>👑 Đang ghim Hoàng Gia</small><strong><?= count($dsGhimHG) ?> SP</strong></div>
  <div class="ams-card ams-rose"><small>⚡ Đang giảm giá</small><strong><?= $soDangSale ?> SP</strong></div>
  <div class="ams-card ams-green"><small>🧴 Tổng sản phẩm</small><strong><?= $tongSP ?> SP</strong></div>
  <div class="ams-card ams-amber"><small>🏷 Thương hiệu</small><strong><?= count($dsThuongHieu) ?></strong></div>
</div>

<!-- KHUNG 1: QUẢN LÝ SẢN PHẨM "ƯU ĐÃI ĐÊM HOÀNG GIA" (TRANG CHỦ) -->
<div class="admin-panel royal-admin-panel" id="uu-dai-hoang-gia" style="margin-bottom:18px">
  <div class="panel-head">
    <div>
      <h2 style="margin:0">👑 Quản lý Sản phẩm "Ưu Đãi Đêm Hoàng Gia"</h2>
      <small style="color:var(--muted)">Chọn trực tiếp các chai nước hoa muốn trưng bày nổi bật trong khung đếm ngược Trang chủ (khuyên chọn 4 hoặc 8 sản phẩm).</small>
    </div>
    <span class="badge" style="background:#fff3d6;color:#8a5210;font-weight:700"><?= count($dsGhimHG) ?> SP đang ghim</span>
  </div>

  <?php $hanHGVal = (defined('HAN_HOANG_GIA') && HAN_HOANG_GIA !== '') ? date('Y-m-d\TH:i', strtotime(HAN_HOANG_GIA)) : ''; ?>
  <form method="post" style="margin:12px 0 14px;padding:12px 14px;border-radius:12px;background:#fffaf3;border:1px solid #f0dec2;display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap">
    <input type="hidden" name="action" value="luu_thoi_gian_hoang_gia">
    <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap">
      <strong style="font-size:13.5px;color:#6b3e0b">⏱ Thời gian kết thúc ưu đãi:</strong>
      <input type="datetime-local" name="han_hoang_gia" value="<?= e($hanHGVal) ?>" style="margin:0;width:auto;min-width:210px;padding:6px 10px;font-size:13px">
      <button type="submit" class="btn" style="padding:7px 14px;font-size:13px">Lưu thời gian</button>
    </div>
    <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap">
      <span style="font-size:12px;color:var(--muted)">Chọn nhanh:</span>
      <button type="submit" name="preset_hours" value="2" class="btn btn-outline" style="padding:5px 10px;font-size:12px">+2 giờ</button>
      <button type="submit" name="preset_hours" value="6" class="btn btn-outline" style="padding:5px 10px;font-size:12px">+6 giờ</button>
      <button type="submit" name="preset_hours" value="24" class="btn btn-outline" style="padding:5px 10px;font-size:12px">+24 giờ</button>
      <button type="submit" name="preset_hours" value="72" class="btn btn-outline" style="padding:5px 10px;font-size:12px">+3 ngày</button>
      <button type="submit" name="preset_hours" value="-1" class="btn btn-outline" style="padding:5px 10px;font-size:12px">Mặc định (23:59 hôm nay)</button>
    </div>
  </form>

  <form method="post" class="royal-pin-form">
    <input type="hidden" name="action" value="ghim_hoang_gia">
    <select name="product_id" required>
      <option value="">-- Chọn sản phẩm để ghim lên Ưu Đãi Đêm Hoàng Gia --</option>
      <?php foreach ($dsAllSpSelect as $spOpt): ?>
        <option value="<?= (int)$spOpt['id'] ?>">
          <?= !empty($spOpt['uu_dai_hoang_gia']) ? '[Đang ghim] ' : '' ?><?= e($spOpt['thuong_hieu']) ?> — <?= e($spOpt['ten']) ?> (<?= money($spOpt['gia']) ?>)
        </option>
      <?php endforeach; ?>
    </select>
    <select name="phan_tram" style="width:auto;min-width:170px">
      <option value="0">Giữ nguyên giá hiện tại</option>
      <option value="10">Giảm thêm 10%</option>
      <option value="15">Giảm thêm 15%</option>
      <option value="20">Giảm thêm 20%</option>
      <option value="25">Giảm thêm 25%</option>
      <option value="30">Giảm thêm 30%</option>
    </select>
    <button type="submit" class="btn btn-royal-pin">👑 Ghim lên Ưu đãi</button>
  </form>

  <?php if ($dsGhimHG): ?>
    <div class="royal-pinned-grid">
      <?php foreach ($dsGhimHG as $gp): ?>
        <div class="rpg-card">
          <img src="<?= e($gp['hinh_anh'] ? urlAnh($gp['hinh_anh'], $base) : '../assets/lux/concierge_avatar.jpg') ?>" alt="">
          <div class="rpg-info">
            <small><?= e($gp['thuong_hieu']) ?></small>
            <strong><?= e($gp['ten']) ?></strong>
            <div class="rpg-price">
              <b><?= money($gp['gia']) ?></b>
              <?php if ((int)$gp['gia_cu'] > (int)$gp['gia']): ?><span class="old-price"><?= money($gp['gia_cu']) ?></span><?php endif; ?>
            </div>
          </div>
          <form method="post" style="margin:0">
            <input type="hidden" name="action" value="bo_ghim_hoang_gia">
            <input type="hidden" name="product_id" value="<?= (int)$gp['id'] ?>">
            <button type="submit" class="rpg-unpin" title="Gỡ khỏi Ưu Đãi Đêm Hoàng Gia">&times;</button>
          </form>
        </div>
      <?php endforeach; ?>
    </div>
  <?php else: ?>
    <p style="margin:12px 0 0;font-size:13.5px;color:var(--muted)">Chưa ghim thủ công sản phẩm nào — Trang chủ hiện đang tự động lấy 4 sản phẩm giảm giá `%` sâu nhất.</p>
  <?php endif; ?>
</div>

<!-- KHUNG 2: FLASH SALE & KHUYẾN MÃI NHANH HÀNG LOẠT -->
<div class="admin-panel" style="margin-bottom:16px">
  <div class="panel-head">
    <h2>⚡ Flash Sale &amp; Khuyến mãi nhanh</h2>
    <span class="badge"><?= $soDangSale ?> SP đang giảm giá</span>
  </div>
  <p class="panel-desc">Áp dụng giảm giá hàng loạt theo thương hiệu hoặc toàn cửa hàng (tự động lưu giá cũ làm giá gạch ngang).</p>
  <form method="post" class="flash-sale-form">
    <input type="hidden" name="action" value="flash_sale">
    <div class="fs-row">
      <div>
        <label>Thương hiệu áp dụng</label>
        <select name="thuong_hieu">
          <option value="">-- Tất cả thương hiệu --</option>
          <?php foreach ($dsThuongHieu as $th): ?>
            <option value="<?= e($th) ?>"><?= e($th) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <label>Mức giảm (%)</label>
        <select name="phan_tram">
          <option value="5">Giảm 5%</option>
          <option value="10" selected>Giảm 10%</option>
          <option value="15">Giảm 15%</option>
          <option value="20">Giảm 20%</option>
          <option value="25">Giảm 25%</option>
          <option value="30">Giảm 30%</option>
          <option value="40">Giảm 40%</option>
        </select>
      </div>
    </div>
    <div class="fs-actions">
      <button type="submit" class="btn">⚡ Áp dụng Flash Sale</button>
    </div>
  </form>

  <form method="post" class="flash-sale-reset" onsubmit="return confirm('Khôi phục lại giá gốc cho các sản phẩm đang khuyến mãi?');">
    <input type="hidden" name="action" value="huy_flash_sale">
    <select name="thuong_hieu">
      <option value="">Khôi phục tất cả SP đang giảm giá</option>
      <?php foreach ($dsThuongHieu as $th): ?>
        <option value="<?= e($th) ?>">Chỉ khôi phục: <?= e($th) ?></option>
      <?php endforeach; ?>
    </select>
    <button type="submit" class="btn btn-outline">↺ Khôi phục giá gốc</button>
  </form>
</div>

<?php include '../includes/admin-footer.php'; ?>
