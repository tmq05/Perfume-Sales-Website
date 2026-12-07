<?php
require 'config/db.php';
$title = 'Hộp thư Tư vấn & Phản hồi';

if (!isset($_SESSION['user'])) {
    header('Location: dang-nhap.php');
    exit;
}

$uid = (int)$_SESSION['user']['id'];
$stU = $pdo->prepare("SELECT id, ten, email, sdt FROM users WHERE id = ?");
$stU->execute([$uid]);
$u = $stU->fetch(PDO::FETCH_ASSOC);
if (!$u) {
    unset($_SESSION['user']);
    header('Location: dang-nhap.php');
    exit;
}

$loc = getStr('loc');
if (!in_array($loc, ['', 'da', 'cho', 'danhgia'], true)) $loc = '';

$tinTuVan = [];
$phanHoiDanhGia = [];
$tongAll = 0;
$soDaTL = 0;
$soChoTL = 0;
$soDanhGiaCoPhanHoi = 0;

try {
    $stRv = $pdo->prepare("SELECT r.*, p.ten AS ten_sp, p.hinh_anh FROM reviews r JOIN products p ON p.id = r.product_id WHERE r.user_id = ? AND r.phan_hoi_admin IS NOT NULL AND r.phan_hoi_admin <> '' ORDER BY r.id DESC");
    $stRv->execute([$uid]);
    $phanHoiDanhGia = $stRv->fetchAll(PDO::FETCH_ASSOC);
    $soDanhGiaCoPhanHoi = count($phanHoiDanhGia);
} catch (Exception $e) {}

try {
    $conds = ["user_id = ?"];
    $args = [$uid];
    if (!empty($u['email'])) {
        $conds[] = "email = ?";
        $args[] = $u['email'];
    }
    if (!empty($u['sdt'])) {
        $conds[] = "sdt = ?";
        $args[] = $u['sdt'];
    }
    $myIds = array_values(array_unique(array_filter(array_map('intval', $_SESSION['my_contact_ids'] ?? []))));
    if ($myIds) {
        $conds[] = "id IN (" . implode(',', array_fill(0, count($myIds), '?')) . ")";
        foreach ($myIds as $mid) $args[] = $mid;
    }

    $stAll = $pdo->prepare("SELECT * FROM contact_messages WHERE " . implode(' OR ', $conds) . " ORDER BY (phan_hoi_admin IS NOT NULL AND phan_hoi_admin <> '') DESC, id DESC");
    $stAll->execute($args);
    $allRows = $stAll->fetchAll(PDO::FETCH_ASSOC);
    $tongAll = count($allRows);

    foreach ($allRows as $row) {
        $daTL = !empty($row['phan_hoi_admin']);
        if ($daTL) $soDaTL++;
        else $soChoTL++;

        if ($loc === 'da' && !$daTL) continue;
        if ($loc === 'cho' && $daTL) continue;
        if ($loc === 'danhgia') continue;
        $tinTuVan[] = $row;
    }
} catch (Exception $e) {}

include 'includes/header.php';
?>
<nav class="breadcrumb">
  <a href="index.php">Trang chủ</a> <span>›</span>
  <a href="tai-khoan.php">Tài khoản</a> <span>›</span>
  <strong>Hộp thư tư vấn</strong>
</nav>
<p><a class="btn-back" href="index.php">&larr; Quay lại trang chủ</a></p>

<div class="panel-head" style="margin-bottom:16px;display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap">
  <h1 style="margin:0">💬 Hộp Thư Tư Vấn &amp; Phản Hồi Từ Cửa Hàng</h1>
  <a class="btn" href="lien-he.php#form-tu-van">+ Gửi câu hỏi tư vấn mới</a>
</div>

<div class="tabs" style="justify-content:flex-start;margin-bottom:20px">
  <a class="<?= $loc === '' ? 'active' : '' ?>" href="hop-thu-tu-van.php">Tất cả (<?= $tongAll + $soDanhGiaCoPhanHoi ?>)</a>
  <a class="<?= $loc === 'danhgia' ? 'active' : '' ?>" href="hop-thu-tu-van.php?loc=danhgia">⭐ Phản hồi đánh giá (<?= $soDanhGiaCoPhanHoi ?>)</a>
  <a class="<?= $loc === 'da' ? 'active' : '' ?>" href="hop-thu-tu-van.php?loc=da">✓ Tư vấn đã trả lời (<?= $soDaTL ?>)</a>
  <a class="<?= $loc === 'cho' ? 'active' : '' ?>" href="hop-thu-tu-van.php?loc=cho">⏳ Đang chờ chuyên viên (<?= $soChoTL ?>)</a>
</div>

<?php if (($loc === '' || $loc === 'danhgia') && $phanHoiDanhGia): ?>
  <h2 style="font-size:18px;margin:0 0 12px;color:var(--rose-deep)">⭐ Phản Hồi Của Cửa Hàng Về Đánh Giá Sản Phẩm (<?= $soDanhGiaCoPhanHoi ?>)</h2>
  <div style="display:flex;flex-direction:column;gap:14px;margin-bottom:24px">
    <?php foreach ($phanHoiDanhGia as $rv): ?>
      <div class="order-box" style="margin:0;padding:18px 22px;border-left:4px solid #c98f3a">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:10px">
          <div>
            <a href="chi-tiet.php?id=<?= (int)$rv['product_id'] ?>#danh-gia" style="font-weight:700;font-size:16px;color:var(--rose-deep);text-decoration:none">
              <?= e($rv['ten_sp']) ?> ↗
            </a>
            <span class="stars" style="margin-left:8px"><?= sao($rv['so_sao']) ?></span>
            <small style="color:var(--muted);margin-left:8px"><?= e(date('d/m/Y H:i', strtotime($rv['ngay_tao']))) ?></small>
          </div>
          <span class="badge" style="background:#fdf3e4;color:#8a5600;margin:0">✓ Cửa hàng đã phản hồi đánh giá</span>
        </div>

        <div style="font-size:14px;color:#3d2428;line-height:1.6;padding:10px 14px;border-radius:10px;background:#fdf9f8;border:1px solid #f0e2df">
          <small style="display:block;color:var(--muted);font-weight:700;margin-bottom:3px">ĐÁNH GIÁ CỦA BẠN:</small>
          <?= $rv['noi_dung'] ? nl2br(e($rv['noi_dung'])) : '<i style="color:var(--muted)">(Đánh giá ' . (int)$rv['so_sao'] . '★ không kèm nhận xét)</i>' ?>
        </div>

        <div style="margin-top:12px;padding:14px 16px;border-radius:12px;background:#f4fbf6;border:1px solid #bbf7d0;color:#14532d;font-size:14.5px;line-height:1.65">
          <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:5px;flex-wrap:wrap">
            <b>✨ Lời phản hồi / xin lỗi / hỗ trợ từ <?= e(TEN_SHOP) ?></b>
            <a href="chi-tiet.php?id=<?= (int)$rv['product_id'] ?>#danh-gia" style="font-size:12.5px;font-weight:700;color:#15803d;text-decoration:underline">Xem tại trang sản phẩm ↗</a>
          </div>
          <?= nl2br(e($rv['phan_hoi_admin'])) ?>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php if ($loc === 'danhgia' && !$phanHoiDanhGia): ?>
  <div class="order-box" style="text-align:center;padding:34px 20px">
    <p style="margin:0;color:var(--muted);font-size:15px">Chưa có đánh giá sản phẩm nào của bạn nhận được phản hồi từ cửa hàng.</p>
  </div>
<?php elseif ($loc !== 'danhgia' && !$tinTuVan && !($loc === '' && $phanHoiDanhGia)): ?>
  <div class="order-box" style="text-align:center;padding:34px 20px">
    <p style="margin:0 0 14px;color:var(--muted);font-size:15px">
      <?= $loc === 'da' ? 'Chưa có yêu cầu tư vấn nào được chuyên viên phản hồi.' : ($loc === 'cho' ? 'Không có yêu cầu nào đang chờ phản hồi.' : 'Bạn chưa gửi yêu cầu tư vấn nào cho cửa hàng.') ?>
    </p>
    <a class="btn" href="lien-he.php#form-tu-van">💬 Nhắn cho chuyên viên mùi hương ngay</a>
  </div>
<?php elseif ($loc !== 'danhgia' && $tinTuVan): ?>
  <?php if ($loc === '' && $phanHoiDanhGia): ?>
    <h2 style="font-size:18px;margin:0 0 12px;color:var(--rose-deep)">💬 Tin Nhắn Tư Vấn Đã Gửi (<?= $tongAll ?>)</h2>
  <?php endif; ?>
  <div style="display:flex;flex-direction:column;gap:16px">
    <?php foreach ($tinTuVan as $tv): ?>
      <?php $daTL = !empty($tv['phan_hoi_admin']); ?>
      <div class="order-box" style="margin:0;padding:20px 22px;border-left:4px solid <?= $daTL ? '#15803d' : '#d97706' ?>">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:10px">
          <div>
            <span class="badge" style="margin:0 8px 0 0">#<?= (int)$tv['id'] ?></span>
            <b style="color:var(--rose-deep);font-size:16px"><?= e($tv['chu_de']) ?></b>
            <small style="color:var(--muted);margin-left:8px"><?= e(date('d/m/Y H:i', strtotime($tv['ngay_tao']))) ?></small>
          </div>
          <?php if ($daTL): ?>
            <span class="badge" style="background:#e8f6ec;color:#15803d;margin:0">✓ Chuyên viên đã trả lời</span>
          <?php else: ?>
            <span class="badge" style="background:#fff4e5;color:#b45309;margin:0">⏳ Đang chờ chuyên viên tư vấn</span>
          <?php endif; ?>
        </div>

        <div style="font-size:14.5px;color:#3d2428;line-height:1.65;padding:10px 14px;border-radius:10px;background:#fdf9f8;border:1px solid #f0e2df">
          <small style="display:block;color:var(--muted);font-weight:700;margin-bottom:3px">NỘI DUNG BẠN ĐÃ GỬI:</small>
          <?= nl2br(e($tv['noi_dung'])) ?>
        </div>

        <?php if ($daTL): ?>
          <div style="margin-top:12px;padding:14px 16px;border-radius:12px;background:#f4fbf6;border:1px solid #bbf7d0;color:#14532d;font-size:14.5px;line-height:1.65">
            <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:5px;flex-wrap:wrap">
              <b>✨ Phản hồi từ <?= e(TEN_SHOP) ?></b>
              <?php if (!empty($tv['ngay_phan_hoi'])): ?>
                <small style="color:#15803d;font-weight:600">Đã gửi lúc <?= e(date('d/m/Y H:i', strtotime($tv['ngay_phan_hoi']))) ?></small>
              <?php endif; ?>
            </div>
            <?= nl2br(e($tv['phan_hoi_admin'])) ?>
          </div>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
