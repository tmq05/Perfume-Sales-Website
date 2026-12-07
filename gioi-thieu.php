<?php
require 'config/db.php';
$title = 'Giới thiệu';
include 'includes/header.php';
?>
<section class="page-hero">
  <h1><?= e(TEN_SHOP) ?></h1>
  <p class="hero-slogan"><?= e(SLOGAN) ?></p>
</section>

<div class="about-text">
  <h2 class="section-title">Triết Lý Hương Thơm</h2>
  <p><b><?= e(TEN_SHOP) ?></b> tuyển chọn những tuyệt tác nước hoa Designer &amp; Niche chính hãng hàng đầu thế giới, đồng hành cùng bạn định hình dấu ấn phong cách cá nhân tinh tế nhất.</p>
  <ul class="story-list">
    <li><b>Nguồn gốc minh bạch:</b> Tuyển lọc khắt khe từng lô hàng chính hãng.</li>
    <li><b>Cá nhân hóa trải nghiệm:</b> Hỗ trợ ống chiết 10ml/20ml thử mùi &amp; trắc nghiệm hương chuyên sâu.</li>
    <li><b>Nghệ thuật trao tặng:</b> Miễn phí hộp quà nơ lụa &amp; thiệp viết tay cho mọi đơn quà tặng.</li>
  </ul>
</div>

<h2 class="section-title">Giá Trị Cốt Lõi</h2>
<div class="about-grid">
  <div class="about-card">
    <img src="assets/lux/svc_authentic.jpg" alt="Chính hãng" class="about-lux-img">
    <h3>100% Chính Hãng</h3>
    <p>Bảo chứng chất lượng và nguồn gốc xuất xứ rõ ràng trên từng chai nước hoa.</p>
  </div>
  <div class="about-card">
    <img src="assets/lux/svc_giftbox.jpg" alt="Quà tặng" class="about-lux-img">
    <h3>Chế Tác Quà Tặng</h3>
    <p>Đóng gói hộp quà sang trọng kèm thiệp viết tay chỉn chu hoàn toàn miễn phí.</p>
  </div>
  <div class="about-card">
    <img src="assets/lux/svc_return.jpg" alt="Hậu mãi" class="about-lux-img">
    <h3>Hậu Mãi Tận Tâm</h3>
    <p>Hỗ trợ đổi trả linh hoạt trong <?= (int)SO_NGAY_DOI_TRA ?> ngày và tư vấn bảo quản hương trọn đời.</p>
  </div>
</div>

<div class="about-text" style="text-align:center">
  <p class="quote">“<?= e(SLOGAN) ?>”</p>
  <div style="margin-top:18px;display:flex;gap:12px;justify-content:center;flex-wrap:wrap">
    <a class="btn btn-lg" href="chon-nuoc-hoa.php">Khám phá bộ sưu tập</a>
    <a class="btn btn-lg btn-outline" href="lien-he.php">Liên hệ tư vấn</a>
  </div>
</div>
<?php include 'includes/footer.php'; ?>
