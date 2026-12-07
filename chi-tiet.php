<?php
require 'config/db.php';

$id = (int)($_GET['id'] ?? 0);
$st = $pdo->prepare("SELECT * FROM products WHERE id = ?");
$st->execute([$id]);
$p = $st->fetch(PDO::FETCH_ASSOC);

if (!$p) {
    http_response_code(404);
    die('Không tìm thấy sản phẩm.');
}

// Kiểm tra người dùng hiện tại đã mua và hoàn thành đơn hàng chứa sản phẩm này chưa & đã từng đánh giá chưa
$daMuaXong = false;
$daDanhGiaRow = null;
if (isset($_SESSION['user']['id'])) {
    $uidCur = (int)$_SESSION['user']['id'];
    $stCheckMua = $pdo->prepare("SELECT 1 FROM orders o
        JOIN order_items oi ON oi.order_id = o.id
        WHERE o.user_id = ? AND oi.product_id = ? AND o.trang_thai = 'Hoàn thành'
        LIMIT 1");
    $stCheckMua->execute([$uidCur, $id]);
    $daMuaXong = (bool)$stCheckMua->fetchColumn();

    $stCheckDg = $pdo->prepare("SELECT id, so_sao, noi_dung, ngay_tao FROM reviews WHERE product_id = ? AND user_id = ? LIMIT 1");
    $stCheckDg->execute([$id, $uidCur]);
    $daDanhGiaRow = $stCheckDg->fetch(PDO::FETCH_ASSOC) ?: null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'review') {
    if (!isset($_SESSION['user'])) {
        header('Location: dang-nhap.php');
        exit;
    }
    if (!$daMuaXong) {
        $_SESSION['review_err'] = 'Chỉ khách hàng đã mua và hoàn thành đơn hàng chứa sản phẩm này mới được viết đánh giá.';
        header('Location: chi-tiet.php?id=' . $id . '#danh-gia');
        exit;
    }
    if ($daDanhGiaRow) {
        $_SESSION['review_err'] = 'Bạn đã đánh giá sản phẩm này rồi. Mỗi khách hàng chỉ được gửi đánh giá 1 lần duy nhất!';
        header('Location: chi-tiet.php?id=' . $id . '#danh-gia');
        exit;
    }
    $soSao = min(5, max(1, (int)($_POST['so_sao'] ?? 5)));
    $noiDung = mb_substr(trim($_POST['noi_dung'] ?? ''), 0, 500);
    $autoReply = null;
    $autoReplyAt = null;
    if (!defined('TU_DONG_TRA_LOI_DG') || TU_DONG_TRA_LOI_DG) {
        require_once __DIR__ . '/includes/review-auto.php';
        $autoReply = mb_substr(taoPhanHoiDanhGiaTuDong($_SESSION['user']['ten'] ?? 'bạn', $sp['ten'] ?? 'sản phẩm', $soSao, $noiDung), 0, 500);
        $autoReplyAt = date('Y-m-d H:i:s');
    }
    $pdo->prepare("INSERT INTO reviews (product_id, user_id, so_sao, noi_dung, phan_hoi_admin, ngay_phan_hoi) VALUES (?,?,?,?,?,?)")
        ->execute([$id, $_SESSION['user']['id'], $soSao, $noiDung, $autoReply, $autoReplyAt]);
    $_SESSION['review_ok'] = 'Cảm ơn bạn đã gửi đánh giá cho sản phẩm!';
    header('Location: chi-tiet.php?id=' . $id . '#danh-gia');
    exit;
}

$reviewOk = $_SESSION['review_ok'] ?? '';
$reviewErr = $_SESSION['review_err'] ?? '';
unset($_SESSION['review_ok'], $_SESSION['review_err']);

$diemSql = "(SELECT ROUND(AVG(so_sao), 1) FROM reviews r WHERE r.product_id = p.id) AS diem,
            (SELECT COUNT(*) FROM reviews r WHERE r.product_id = p.id) AS so_dg";

$st = $pdo->prepare("SELECT r.*, u.ten,
      EXISTS(SELECT 1 FROM orders o JOIN order_items oi ON oi.order_id = o.id
             WHERE o.user_id = r.user_id AND oi.product_id = r.product_id AND o.trang_thai = 'Hoàn thành') AS da_mua
    FROM reviews r JOIN users u ON u.id = r.user_id WHERE r.product_id = ? ORDER BY r.ngay_tao DESC");
$st->execute([$id]);
$reviews = $st->fetchAll(PDO::FETCH_ASSOC);
$diemTB = $reviews ? array_sum(array_column($reviews, 'so_sao')) / count($reviews) : 0;

$daXem = array_values(array_filter($_SESSION['da_xem'] ?? [], function ($x) use ($id) { return (int)$x !== $id; }));
$daXemHienThi = array_slice($daXem, 0, 4);
array_unshift($daXem, $id);
$_SESSION['da_xem'] = array_slice($daXem, 0, 8);

$spDaXem = [];
if ($daXemHienThi) {
    $in = implode(',', array_fill(0, count($daXemHienThi), '?'));
    $st = $pdo->prepare("SELECT p.*, $diemSql FROM products p WHERE p.id IN ($in)");
    $st->execute($daXemHienThi);
    $tam = [];
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) $tam[(int)$r['id']] = $r;
    foreach ($daXemHienThi as $x) {
        if (isset($tam[(int)$x])) $spDaXem[] = $tam[(int)$x];
    }
}

$st = $pdo->prepare("SELECT p.*, $diemSql FROM products p
    WHERE p.id <> ? AND (p.thuong_hieu = ? OR p.nhom_huong = ?)
    ORDER BY (p.thuong_hieu = ?) DESC, p.id DESC LIMIT 4");
$st->execute([$id, $p['thuong_hieu'], $p['nhom_huong'], $p['thuong_hieu']]);
$lienQuan = $st->fetchAll(PDO::FETCH_ASSOC);

$title = $p['ten'];
include 'includes/header.php';

$giaCu = (int)($p['gia_cu'] ?? 0);
$giamPT = ($giaCu > (int)$p['gia']) ? (int)round(($giaCu - $p['gia']) / $giaCu * 100) : 0;
$ton = (int)$p['ton_kho'];
$yt = in_array((int)$p['id'], $yeuThich, true);
$spChinh = $p;
$tenSpUpper = strtoupper($spChinh['ten']);
if (strpos($tenSpUpper, 'EXTRAIT') !== false || strpos($tenSpUpper, 'ELIXIR') !== false) {
    $nongDo = 'Extrait · 25–35% tinh dầu';
    $doLuuHuong = '10 – 12+ giờ';
    $doToaHuong = 'Tỏa xa (~2m)';
    $pctLuu = 96;
} elseif (strpos($tenSpUpper, 'PARFUM') !== false && strpos($tenSpUpper, 'EDP') === false) {
    $nongDo = 'Parfum · 20–30% tinh dầu';
    $doLuuHuong = '8 – 12 giờ';
    $doToaHuong = 'Tỏa rộng (~1.5m)';
    $pctLuu = 88;
} elseif (strpos($tenSpUpper, 'EDT') !== false || strpos($tenSpUpper, 'COLOGNE') !== false) {
    $nongDo = 'EDT · 10–15% tinh dầu';
    $doLuuHuong = '5 – 7 giờ';
    $doToaHuong = 'Thoang thoảng lịch thiệp';
    $pctLuu = 68;
} else {
    $nongDo = 'Eau de Parfum · 18–22%';
    $doLuuHuong = '7 – 10 giờ';
    $doToaHuong = 'Trong vòng 1 cánh tay';
    $pctLuu = 82;
}
$anhChinh = $spChinh['hinh_anh'] ? urlAnh($spChinh['hinh_anh']) : 'assets/lux/concierge_avatar.jpg';
?>
<nav class="breadcrumb">
  <a href="index.php">Trang chủ</a> <span>›</span>
  <a href="index.php?thuonghieu=<?= urlencode($spChinh['thuong_hieu']) ?>#san-pham"><?= e($spChinh['thuong_hieu']) ?></a> <span>›</span>
  <strong><?= e($spChinh['ten']) ?></strong>
</nav>
<p><a class="btn-back" href="index.php">&larr; Bộ sưu tập</a></p>

<div class="detail detail-luxury">
  <!-- Bệ trưng bày 3D tương tác theo chuột (Không viền khung vuông, phóng đại chai nổi bật) -->
  <div class="detail-3d-stage" id="detail3DStage">
    <div class="d3d-rig" id="detail3DRig">
      <div class="d3d-ring"></div>
      <img src="<?= e($anhChinh) ?>" alt="<?= e($spChinh['ten']) ?>" class="d3d-bottle">
      <div class="d3d-floor-shadow"></div>
    </div>
    <?php if ($giamPT > 0): ?><span class="sale-badge">-<?= $giamPT ?>%</span><?php endif; ?>
    <small class="d3d-hint">Di chuột để xoay góc nhìn 3D</small>
  </div>

  <div>
    <div class="dt-brand-pill"><?= e($spChinh['thuong_hieu']) ?></div>
    <h1 style="margin:6px 0 8px"><?= e($spChinh['ten']) ?></h1>

    <div class="dt-quick-tags">
      <span><?= (int)$spChinh['dung_tich'] ?>ml</span>
      <span><?= e($spChinh['nhom_huong']) ?></span>
      <span><?= e(['nam' => 'Nam', 'nu' => 'Nữ'][$spChinh['gioi_tinh'] ?? ''] ?? 'Unisex') ?></span>
      <?php if ($reviews): ?>
        <a href="#danh-gia" class="dt-rev-jump"><?= sao($diemTB) ?> <?= round($diemTB, 1) ?> (<?= count($reviews) ?> review)</a>
      <?php endif; ?>
    </div>

    <?php
      $dtGoc = (int)$spChinh['dung_tich'];
      $giaGocBan = (int)$spChinh['gia'];
      $giaChiet10 = max(150000, (int)(round(($giaGocBan * 0.15) / 10000) * 10000));
      $giaChiet20 = max(280000, (int)(round(($giaGocBan * 0.28) / 10000) * 10000));
    ?>
    <p class="price" style="font-size:28px;margin:14px 0 10px">
      <span id="detailPriceDisplay"><?= money($spChinh['gia']) ?></span>
      <?php if ($giamPT > 0): ?><span class="old-price" id="detailOldPrice"><?= money($giaCu) ?></span><?php endif; ?>
    </p>

    <?php if (!empty($spChinh['mo_ta'])): ?>
      <p class="dt-concise-desc"><?= nl2br(e($spChinh['mo_ta'])) ?></p>
    <?php endif; ?>

    <!-- BẢN ĐỒ BÓC TÁCH TẦNG HƯƠNG & KIẾN TRÚC NỒNG ĐỘ -->
    <div class="dt-anatomy-box">
      <div class="dta-title">BẢN ĐỒ BÓC TÁCH MÙI HƯƠNG &amp; THIẾT KẾ</div>
      <div class="dta-grid">
        <div class="dta-card">
          <img src="assets/lux/note_citrus.jpg" alt="Hương đầu">
          <div>
            <small>01 · Tầng đầu</small>
            <strong><?= e($spChinh['huong_dau'] ?: 'Cam Bergamot, Tinh dầu tươi') ?></strong>
          </div>
        </div>
        <div class="dta-card">
          <img src="assets/lux/note_floral.jpg" alt="Hương giữa">
          <div>
            <small>02 · Tầng giữa</small>
            <strong><?= e($spChinh['huong_giua'] ?: $spChinh['nhom_huong']) ?></strong>
          </div>
        </div>
        <div class="dta-card">
          <img src="assets/lux/note_wood.jpg" alt="Hương cuối">
          <div>
            <small>03 · Tầng cuối</small>
            <strong><?= e($spChinh['huong_cuoi'] ?: 'Gỗ trầm ấm, Xạ hương') ?></strong>
          </div>
        </div>
        <div class="dta-card">
          <img src="assets/lux/svc_authentic.jpg" alt="Kiến trúc">
          <div>
            <small>04 · Cấu trúc &amp; Độ bám</small>
            <strong><?= e($nongDo) ?> · <?= e($doLuuHuong) ?></strong>
          </div>
        </div>
      </div>
      <div class="dta-meter">
        <span>Hiệu suất lưu &amp; tỏa hương (<?= e($doToaHuong) ?>)</span>
        <div class="dta-bar"><div style="width:<?= $pctLuu ?>%"></div></div>
      </div>
    </div>

    <?php if ($ton > 0): ?>
    <form method="post" action="gio-hang.php" id="detailCartForm">
      <input type="hidden" name="action" value="add">
      <input type="hidden" name="id" value="<?= $spChinh['id'] ?>">
      <input type="hidden" name="dung_tich_chon" id="dungTichChonInput" value="<?= $dtGoc ?>">
      <input type="hidden" name="mua_ngay" id="muaNgayInput" value="0">

      <?php if ($dtGoc >= 30): ?>
        <div class="size-picker-wrap">
          <label class="size-picker-label">Phiên bản dung tích:</label>
          <div class="size-picker-options" id="sizePickerOptions">
            <button type="button" class="size-opt-btn active" data-size="<?= $dtGoc ?>" data-price="<?= e(money($giaGocBan)) ?>" data-old="1">
              <strong>Fullbox <?= $dtGoc ?>ml</strong>
              <small><?= money($giaGocBan) ?></small>
            </button>
            <button type="button" class="size-opt-btn" data-size="20" data-price="<?= e(money($giaChiet20)) ?>" data-old="0">
              <strong>Chiết 20ml</strong>
              <small><?= money($giaChiet20) ?></small>
            </button>
            <button type="button" class="size-opt-btn" data-size="10" data-price="<?= e(money($giaChiet10)) ?>" data-old="0">
              <strong>Chiết 10ml</strong>
              <small><?= money($giaChiet10) ?></small>
            </button>
          </div>
        </div>
      <?php endif; ?>

      <div style="display:flex;align-items:flex-end;gap:10px;flex-wrap:wrap;margin-top:10px">
        <div>
          <label style="display:block;font-weight:bold;font-size:13px;margin-bottom:4px">Số lượng</label>
          <input type="number" name="so_luong" value="1" min="1" max="<?= $ton ?>" style="width:78px">
        </div>
        <button class="btn btn-lg" type="submit" onclick="document.getElementById('muaNgayInput').value='0'">Thêm vào giỏ</button>
        <button class="btn btn-lg btn-buy-now" type="submit" onclick="document.getElementById('muaNgayInput').value='1'">Mua ngay</button>
      </div>
    </form>
    <?php else: ?>
      <p><b style="color:#c9605f">Tạm hết hàng</b></p>
    <?php endif; ?>

    <div class="card-actions" style="margin-top:12px">
      <form method="post" action="yeu-thich.php">
        <input type="hidden" name="id" value="<?= $spChinh['id'] ?>">
        <input type="hidden" name="back" value="chi-tiet.php?id=<?= $spChinh['id'] ?>">
        <button class="btn btn-outline" type="submit"><?= $yt ? 'Đã lưu yêu thích' : 'Lưu vào tủ hương' ?></button>
      </form>
    </div>
  </div>
</div>

<!-- KHU VỰC ĐỌC & GỬI ĐÁNH GIÁ CHI TIẾT -->
<section class="detail-reviews-wrap" id="danh-gia">
  <div class="drv-header">
    <div>
      <h2 style="margin:0;color:#fbe3c2">Đánh Giá Thực Tế (<?= count($reviews) ?>)</h2>
      <?php if ($reviews): ?>
        <div style="color:#efd5b3;margin-top:4px"><span class="stars"><?= sao($diemTB) ?></span> <b><?= round($diemTB, 1) ?>/5</b> điểm hài lòng trung bình</div>
      <?php endif; ?>
    </div>
    <?php if ($reviews): ?>
      <div class="drv-filters" id="drvFilterBtns">
        <button type="button" class="active" data-star="0">Tất cả</button>
        <button type="button" data-star="5">5 Sao</button>
        <button type="button" data-star="4">4 Sao</button>
      </div>
    <?php endif; ?>
  </div>

  <?php if ($reviewOk): ?>
    <div class="alert alert-ok" style="margin-bottom:16px"><?= e($reviewOk) ?></div>
  <?php endif; ?>
  <?php if ($reviewErr): ?>
    <div class="alert alert-error" style="margin-bottom:16px"><?= e($reviewErr) ?></div>
  <?php endif; ?>

  <?php if (isset($_SESSION['user'])): ?>
    <?php if ($daDanhGiaRow): ?>
      <div class="alert" style="margin-bottom:20px;background:rgba(21,128,61,0.16);border:1px solid rgba(134,239,172,0.45);color:#dcfce7;border-radius:12px;padding:14px 18px">
        ✓ <b>Bạn đã gửi đánh giá cho sản phẩm này (<?= (int)$daDanhGiaRow['so_sao'] ?>★ · <?= e(date('d/m/Y', strtotime($daDanhGiaRow['ngay_tao']))) ?>).</b><br>
        <small style="opacity:0.9">Để đảm bảo tính khách quan và chống spam, mỗi khách hàng chỉ được đánh giá <b>1 lần duy nhất</b> cho mỗi sản phẩm.</small>
      </div>
    <?php elseif ($daMuaXong): ?>
      <form class="form" method="post" style="max-width:620px;margin-bottom:20px">
        <input type="hidden" name="action" value="review">
        <p style="margin:0 0 10px;font-size:13.5px;color:#1e7e34"><b>✓ Đã xác nhận mua hàng:</b> Bạn đã hoàn thành đơn mua sản phẩm này và có thể gửi đánh giá.</p>
        <div class="cf-grid-2">
          <div>
            <label>Mức đánh giá</label>
            <select name="so_sao">
              <option value="5">★★★★★ — Xuất sắc</option>
              <option value="4">★★★★☆ — Rất tốt</option>
              <option value="3">★★★☆☆ — Khá</option>
              <option value="2">★★☆☆☆ — Chưa hợp</option>
              <option value="1">★☆☆☆☆ — Kém</option>
            </select>
          </div>
          <div style="display:flex;align-items:flex-end">
            <button class="btn" type="submit" style="width:100%">Gửi cảm nhận</button>
          </div>
        </div>
        <label>Cảm nhận mùi hương &amp; độ bám tỏa</label>
        <textarea name="noi_dung" rows="2" maxlength="500" placeholder="Chia sẻ trải nghiệm thực tế của bạn trên da..."></textarea>
      </form>
    <?php else: ?>
      <div class="alert" style="margin-bottom:20px;background:rgba(255,248,235,0.12);border:1px solid rgba(251,227,194,0.35);color:#fbe3c2;border-radius:12px;padding:14px 18px">
        🔒 <b>Chỉ khách hàng đã mua và hoàn thành đơn hàng chứa sản phẩm này mới được đánh giá.</b><br>
        <small style="opacity:0.88">Khi đơn hàng của bạn chuyển sang trạng thái <b>Hoàn thành</b>, khung đánh giá sẽ tự động mở tại đây. <a href="don-hang.php" style="color:#ffd89b;text-decoration:underline">Xem đơn hàng của bạn &rarr;</a></small>
      </div>
    <?php endif; ?>
  <?php else: ?>
    <p style="color:#efd5b3"><a class="btn btn-outline" href="dang-nhap.php">Đăng nhập để viết đánh giá</a> <small style="margin-left:8px;opacity:0.85">(Áp dụng cho khách hàng đã mua hoàn thành sản phẩm)</small></p>
  <?php endif; ?>

  <?php if (!$reviews): ?>
    <p>Hãy là người đầu tiên chia sẻ cảm nhận về tuyệt tác mùi hương này.</p>
  <?php endif; ?>

  <div id="drvList">
    <?php foreach ($reviews as $r): ?>
      <div class="review" data-rv-star="<?= (int)$r['so_sao'] ?>">
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px">
          <div>
            <b><?= e($r['ten']) ?></b>
            <?php if ($r['da_mua']): ?><span class="badge-bought">Đã mua chính hãng</span><?php endif; ?>
            <span class="stars" style="margin-left:6px"><?= sao($r['so_sao']) ?></span>
          </div>
          <small style="color:var(--muted)"><?= e(date('d/m/Y', strtotime($r['ngay_tao']))) ?></small>
        </div>
        <?php if ($r['noi_dung']): ?><p><?= nl2br(e($r['noi_dung'])) ?></p><?php endif; ?>
        <?php if (!empty($r['phan_hoi_admin'])): ?>
          <div class="shop-reply">
            <strong>Phản hồi từ <?= e(TEN_SHOP) ?>:</strong>
            <p><?= nl2br(e($r['phan_hoi_admin'])) ?></p>
          </div>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
  </div>
</section>

<?php if ($lienQuan): ?>
  <h2 class="section-title" style="margin-top:44px">Tuyệt Tác Đồng Điệu</h2>
  <div class="grid grid-4">
    <?php foreach ($lienQuan as $p): ?>
      <?php include 'includes/product-card.php'; ?>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php if ($spDaXem): ?>
  <h2 class="section-title" style="margin-top:44px">Đã Xem Gần Đây</h2>
  <div class="grid grid-4">
    <?php foreach ($spDaXem as $p): ?>
      <?php include 'includes/product-card.php'; ?>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<script>
// Chọn dung tích Chiết / Fullbox
(function(){
  var wrap = document.getElementById('sizePickerOptions');
  if (wrap) {
    var inp = document.getElementById('dungTichChonInput');
    var pr = document.getElementById('detailPriceDisplay');
    var oldPr = document.getElementById('detailOldPrice');
    wrap.querySelectorAll('.size-opt-btn').forEach(function(btn){
      btn.addEventListener('click', function(){
        wrap.querySelectorAll('.size-opt-btn').forEach(function(b){ b.classList.remove('active'); });
        btn.classList.add('active');
        inp.value = btn.getAttribute('data-size');
        if (pr) pr.textContent = btn.getAttribute('data-price');
        if (oldPr) oldPr.style.display = btn.getAttribute('data-old') === '1' ? 'inline' : 'none';
      });
    });
  }

  // Tương tác xoay 3D chai nước hoa trên trang chi tiết
  var stg = document.getElementById('detail3DStage');
  var rig = document.getElementById('detail3DRig');
  var glr = document.getElementById('detail3DGlare');
  if (stg && rig) {
    stg.addEventListener('mousemove', function(e){
      var r = stg.getBoundingClientRect();
      var x = (e.clientX - r.left) / r.width;
      var y = (e.clientY - r.top) / r.height;
      rig.style.transform = 'rotateY(' + ((x - 0.5) * 24).toFixed(1) + 'deg) rotateX(' + ((0.5 - y) * 16).toFixed(1) + 'deg)';
      if (glr) {
        glr.style.opacity = '1';
        glr.style.background = 'radial-gradient(circle at ' + (x * 100).toFixed(0) + '% ' + (y * 100).toFixed(0) + '%, rgba(251,227,194,0.45), transparent 62%)';
      }
    });
    stg.addEventListener('mouseleave', function(){
      rig.style.transform = '';
      if (glr) glr.style.opacity = '0';
    });
  }

  // Lọc nhanh đánh giá theo mức sao
  var fBtns = document.querySelectorAll('#drvFilterBtns button');
  fBtns.forEach(function(b){
    b.addEventListener('click', function(){
      fBtns.forEach(function(x){ x.classList.remove('active'); });
      b.classList.add('active');
      var star = parseInt(b.getAttribute('data-star'), 10) || 0;
      document.querySelectorAll('#drvList .review').forEach(function(rv){
        var s = parseInt(rv.getAttribute('data-rv-star'), 10) || 5;
        rv.style.display = (star === 0 || s === star) ? '' : 'none';
      });
    });
  });
})();
</script>
<?php include 'includes/footer.php'; ?>
