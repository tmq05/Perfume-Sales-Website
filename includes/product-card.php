<?php
$giaCu = (int)($p['gia_cu'] ?? 0);
$giamPT = ($giaCu > (int)$p['gia']) ? (int)round(($giaCu - $p['gia']) / $giaCu * 100) : 0;
$ton = (int)($p['ton_kho'] ?? 1);
$yt = in_array((int)$p['id'], $yeuThich ?? [], true);
$backUrl = basename($_SERVER['SCRIPT_NAME']) . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '');
$anhSp = $p['hinh_anh'] ? urlAnh($p['hinh_anh']) : 'assets/lux/concierge_avatar.jpg';
?>
<div class="card card-3d" data-tilt-card="1">
  <div class="thumb thumb-3d">
    <span class="thumb-glare"></span>
    <a href="chi-tiet.php?id=<?= $p['id'] ?>" class="thumb-link-3d">
      <img src="<?= e($anhSp) ?>" alt="<?= e($p['ten']) ?>" loading="lazy">
    </a>
    <?php if ($giamPT > 0): ?><span class="sale-badge">-<?= $giamPT ?>%</span><?php endif; ?>
    <?php if ($ton <= 0): ?><span class="soldout-badge">Hết hàng</span><?php endif; ?>
    <form method="post" action="yeu-thich.php" class="heart-form">
      <input type="hidden" name="id" value="<?= $p['id'] ?>">
      <input type="hidden" name="back" value="<?= e($backUrl) ?>">
      <button class="heart <?= $yt ? 'on' : '' ?>" type="submit" aria-label="Yêu thích">
        <svg viewBox="0 0 24 24" width="16" height="16" fill="<?= $yt ? 'currentColor' : 'none' ?>" stroke="currentColor" stroke-width="2"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
      </button>
    </form>
    <button type="button" class="qv-trigger"
      title="Xem nhanh"
      data-id="<?= (int)$p['id'] ?>"
      data-ten="<?= e($p['ten']) ?>"
      data-th="<?= e($p['thuong_hieu']) ?>"
      data-gia="<?= e(money($p['gia'])) ?>"
      data-dt="<?= (int)$p['dung_tich'] ?>"
      data-huong="<?= e($p['nhom_huong'] ?? '') ?>"
      data-dau="<?= e($p['huong_dau'] ?? '') ?>"
      data-giua="<?= e($p['huong_giua'] ?? '') ?>"
      data-cuoi="<?= e($p['huong_cuoi'] ?? '') ?>"
      data-mota="<?= e(mb_substr($p['mo_ta'] ?? '', 0, 180)) ?>"
      data-anh="<?= e($anhSp) ?>"
      data-ton="<?= $ton ?>">Xem nhanh</button>
  </div>
  <div class="card-body">
    <div class="card-meta-top">
      <span class="card-brand"><?= e($p['thuong_hieu']) ?></span>
      <span class="card-vol"><?= (int)$p['dung_tich'] ?>ml</span>
    </div>
    <h3><a href="chi-tiet.php?id=<?= $p['id'] ?>"><?= e($p['ten']) ?></a></h3>
    <p class="card-scent"><?= e($p['nhom_huong']) ?></p>
    <div class="card-rating-slot">
      <?php if (!empty($p['so_dg'])): ?>
        <p class="stars"><?= sao($p['diem']) ?> <small>(<?= $p['so_dg'] ?>)</small></p>
      <?php endif; ?>
    </div>
    <div class="card-bottom">
      <p class="price">
        <?= money($p['gia']) ?>
        <?php if ($giamPT > 0): ?><span class="old-price"><?= money($giaCu) ?></span><?php endif; ?>
      </p>
      <?php if ($ton > 0 && $ton <= 5): ?><small class="low">Còn <?= $ton ?></small><?php endif; ?>
      <div class="card-actions">
        <form method="post" action="gio-hang.php" class="ca-grow">
          <input type="hidden" name="action" value="add">
          <input type="hidden" name="id" value="<?= $p['id'] ?>">
          <?php if ($ton > 0): ?>
            <button class="btn" type="submit">Thêm vào giỏ</button>
          <?php else: ?>
            <button class="btn" type="button" disabled>Hết hàng</button>
          <?php endif; ?>
        </form>
      </div>
    </div>
  </div>
</div>
