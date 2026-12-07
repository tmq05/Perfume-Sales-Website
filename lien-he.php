<?php
require 'config/db.php';
$title = 'Liên hệ & Tư vấn mùi hương';
$sdtSo = preg_replace('/\D/', '', SDT);

$loi = '';
$thanhCong = (($_GET['ok'] ?? '') === '1');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $hoTen = trim($_POST['ho_ten'] ?? '');
    $sdt = trim($_POST['sdt'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $chuDe = trim($_POST['chu_de'] ?? 'Tư vấn chọn nước hoa');
    $noiDung = trim($_POST['noi_dung'] ?? '');

    if ($hoTen === '' || $sdt === '' || $noiDung === '') {
        $loi = 'Vui lòng nhập đầy đủ Họ tên, Số điện thoại và Nội dung cần tư vấn.';
    } elseif (!preg_match('/^[0-9 .+\-]{8,20}$/', $sdt)) {
        $loi = 'Số điện thoại không hợp lệ.';
    } else {
        $uidGui = isset($_SESSION['user']['id']) ? (int)$_SESSION['user']['id'] : null;
        $st = $pdo->prepare("INSERT INTO contact_messages (user_id, ho_ten, sdt, email, chu_de, noi_dung) VALUES (?,?,?,?,?,?)");
        $st->execute([$uidGui, $hoTen, $sdt, $email, $chuDe, $noiDung]);
        $newMsgId = (int)$pdo->lastInsertId();
        if ($newMsgId > 0) {
            $_SESSION['my_contact_ids'][] = $newMsgId;
        }
        header('Location: lien-he.php?ok=1#form-tu-van');
        exit;
    }
}

$uInfo = $_SESSION['user'] ?? null;

// Lấy các yêu cầu tư vấn & phản hồi từ shop của khách hàng hiện tại
$lichSuTuVan = [];
try {
    $conds = [];
    $pArgs = [];
    if ($uInfo) {
        $conds[] = "user_id = ?";
        $pArgs[] = (int)$uInfo['id'];
        if (!empty($uInfo['email'])) {
            $conds[] = "email = ?";
            $pArgs[] = $uInfo['email'];
        }
    }
    $myIds = array_values(array_unique(array_filter(array_map('intval', $_SESSION['my_contact_ids'] ?? []))));
    if ($myIds) {
        $conds[] = "id IN (" . implode(',', array_fill(0, count($myIds), '?')) . ")";
        foreach ($myIds as $mid) $pArgs[] = $mid;
    }
    if ($conds) {
        $stLs = $pdo->prepare("SELECT * FROM contact_messages WHERE " . implode(' OR ', $conds) . " ORDER BY id DESC LIMIT 10");
        $stLs->execute($pArgs);
        $lichSuTuVan = $stLs->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (Exception $e) {}

include 'includes/header.php';
?>
<section class="page-hero">
  <h1>Liên Hệ &amp; Tư Vấn Mùi Hương</h1>
  <p>Đội ngũ chuyên viên sẵn sàng đồng hành chọn mùi hương riêng cho bạn.</p>
</section>

<div class="contact-grid">
  <div class="contact-card">
    <img src="assets/lux/concierge_avatar.jpg" alt="Hotline" class="about-lux-img">
    <h3>Hotline Tư Vấn</h3>
    <a href="tel:<?= e($sdtSo) ?>"><?= e(SDT) ?></a>
  </div>
  <div class="contact-card">
    <img src="assets/lux/svc_giftbox.jpg" alt="Zalo" class="about-lux-img">
    <h3>Zalo Trực Tuyến</h3>
    <?php foreach (ZALO as $z): ?>
      <a href="https://zalo.me/<?= e(preg_replace('/\D/', '', $z)) ?>" target="_blank" rel="noopener"><?= e($z) ?></a><br>
    <?php endforeach; ?>
  </div>
  <div class="contact-card">
    <img src="assets/lux/svc_authentic.jpg" alt="Email" class="about-lux-img">
    <h3>Hộp Thư Điện Tử</h3>
    <a href="mailto:<?= e(EMAIL) ?>"><?= e(EMAIL) ?></a>
  </div>
  <div class="contact-card">
    <img src="assets/lux/svc_shipping.jpg" alt="Showroom" class="about-lux-img">
    <h3>Showroom Boutique</h3>
    <p><?= e(DIA_CHI) ?></p>
  </div>
</div>

<div class="contact-form-wrap" id="form-tu-van">
  <h2 class="section-title" style="margin-top:42px">Gửi Yêu Cầu Tư Vấn Cá Nhân</h2>
  <form method="post" class="form contact-box-form">
    <?php if ($thanhCong): ?>
      <div class="alert alert-ok">✓ Đã gửi yêu cầu thành công! Chuyên viên của <?= e(TEN_SHOP) ?> sẽ liên hệ tư vấn cho bạn sớm nhất.</div>
    <?php endif; ?>
    <?php if ($loi): ?>
      <div class="alert alert-error"><?= e($loi) ?></div>
    <?php endif; ?>

    <div class="cf-grid-2">
      <div>
        <label>Họ và tên của bạn *</label>
        <input type="text" name="ho_ten" value="<?= e($_POST['ho_ten'] ?? $uInfo['ten'] ?? '') ?>" required placeholder="Nhập họ tên...">
      </div>
      <div>
        <label>Số điện thoại / Zalo *</label>
        <input type="text" name="sdt" value="<?= e($_POST['sdt'] ?? '') ?>" required placeholder="Ví dụ: 0968 xxx xxx">
      </div>
    </div>

    <div class="cf-grid-2">
      <div>
        <label>Email (không bắt buộc)</label>
        <input type="email" name="email" value="<?= e($_POST['email'] ?? '') ?>" placeholder="email@example.com">
      </div>
      <div>
        <label>Chủ đề cần hỗ trợ</label>
        <select name="chu_de">
          <option value="Tư vấn chọn mùi hương phù hợp">Tư vấn chọn mùi hương phù hợp</option>
          <option value="Tư vấn chọn nước hoa làm quà tặng">Tư vấn chọn nước hoa làm quà tặng</option>
          <option value="Hỏi về đơn hàng & vận chuyển">Hỏi về đơn hàng &amp; vận chuyển</option>
          <option value="Hợp tác / Góp ý dịch vụ">Hợp tác / Góp ý dịch vụ</option>
        </select>
      </div>
    </div>

    <label>Nội dung lời nhắn / Sở thích mùi hương của bạn *</label>
    <textarea name="noi_dung" rows="4" required placeholder="Ví dụ: Mình muốn tìm nước hoa nữ đi làm văn phòng, mùi nhẹ nhàng, ngân sách khoảng 2-3 triệu..."><?= e($_POST['noi_dung'] ?? '') ?></textarea>
    <br><br>
    <button type="submit" class="btn btn-lg">Gửi yêu cầu tư vấn</button>
  </form>
</div>

<?php if ($lichSuTuVan): ?>
  <div class="contact-form-wrap" id="lich-su-tu-van" style="margin-top:36px">
    <h2 class="section-title">💬 Yêu Cầu Tư Vấn &amp; Phản Hồi Từ Chuyên Viên</h2>
    <div style="display:flex;flex-direction:column;gap:14px;max-width:820px;margin:0 auto">
      <?php foreach ($lichSuTuVan as $tv): ?>
        <div class="order-box" style="margin:0;padding:18px 20px">
          <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:8px">
            <div>
              <b style="color:var(--rose-deep)"><?= e($tv['chu_de']) ?></b>
              <small style="color:var(--muted);margin-left:8px"><?= e(date('d/m/Y H:i', strtotime($tv['ngay_tao']))) ?></small>
            </div>
            <?php if (!empty($tv['phan_hoi_admin'])): ?>
              <span class="badge" style="background:#e8f6ec;color:#15803d;margin:0">✓ Chuyên viên đã phản hồi</span>
            <?php else: ?>
              <span class="badge" style="background:#fff4e5;color:#b45309;margin:0">⏳ Đang chờ chuyên viên tư vấn</span>
            <?php endif; ?>
          </div>
          <div style="font-size:14.5px;line-height:1.6;color:#3d2428">
            <?= nl2br(e($tv['noi_dung'])) ?>
          </div>
          <?php if (!empty($tv['phan_hoi_admin'])): ?>
            <div style="margin-top:12px;padding:12px 15px;border-radius:12px;background:#f4fbf6;border:1px solid #bbf7d0;color:#14532d;font-size:14px;line-height:1.6">
              <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:4px">
                <b>✨ Phản hồi từ <?= e(TEN_SHOP) ?></b>
                <?php if (!empty($tv['ngay_phan_hoi'])): ?>
                  <small style="color:#15803d"><?= e(date('d/m/Y H:i', strtotime($tv['ngay_phan_hoi']))) ?></small>
                <?php endif; ?>
              </div>
              <?= nl2br(e($tv['phan_hoi_admin'])) ?>
            </div>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
<?php endif; ?>
<?php include 'includes/footer.php'; ?>
