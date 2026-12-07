<?php
require 'config/db.php';

$id = (int)($_GET['id'] ?? 0);

if ($id > 0) {
    $st = $pdo->prepare("SELECT * FROM articles WHERE id = ?");
    $st->execute([$id]);
    $a = $st->fetch(PDO::FETCH_ASSOC);
    if (!$a) {
        http_response_code(404);
        die('Không tìm thấy bài viết.');
    }
    $khac = $pdo->prepare("SELECT id, tieu_de FROM articles WHERE id <> ? ORDER BY id DESC LIMIT 5");
    $khac->execute([$id]);
    $baiKhac = $khac->fetchAll(PDO::FETCH_ASSOC);
    $title = $a['tieu_de'];
    include 'includes/header.php';
    ?>
    <p><a class="btn-back" href="bai-viet.php">&larr; Quay lại tất cả bài viết</a></p>
    <article class="article-detail">
      <h1><?= e($a['tieu_de']) ?></h1>
      <p><small><?= e($a['ngay_tao']) ?></small></p>
      <?php if ($a['hinh_anh']): ?><img src="<?= e(urlAnh($a['hinh_anh'])) ?>" alt=""><?php endif; ?>
      <div class="body"><?= nl2br(e($a['noi_dung'])) ?></div>
    </article>
    <?php if ($baiKhac): ?>
      <h3 style="text-align:center;margin-top:28px">Bài viết khác</h3>
      <ul class="other-articles">
        <?php foreach ($baiKhac as $k): ?>
          <li><a href="bai-viet.php?id=<?= $k['id'] ?>"><?= e($k['tieu_de']) ?></a></li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
    <?php
    include 'includes/footer.php';
    exit;
}

$baiViet = $pdo->query("SELECT * FROM articles ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
$title = 'Góc tư vấn';
include 'includes/header.php';
?>
<section class="page-hero">
  <h1>Góc tư vấn</h1>
  <p>Kiến thức hữu ích để chọn và dùng nước hoa đúng cách.</p>
</section>

<?php if (!$baiViet): ?><p>Chưa có bài viết nào.</p><?php endif; ?>
<div class="article-grid">
  <?php foreach ($baiViet as $a): ?>
    <div class="article-card">
      <a href="bai-viet.php?id=<?= $a['id'] ?>">
        <?php if ($a['hinh_anh']): ?>
          <img src="<?= e(urlAnh($a['hinh_anh'])) ?>" alt="<?= e($a['tieu_de']) ?>">
        <?php else: ?>
          <div class="a-img">📖</div>
        <?php endif; ?>
      </a>
      <div class="a-body">
        <h3><a href="bai-viet.php?id=<?= $a['id'] ?>"><?= e($a['tieu_de']) ?></a></h3>
        <p><?= e($a['tom_tat']) ?></p>
        <a class="btn btn-outline" style="padding:6px 14px;font-size:13px" href="bai-viet.php?id=<?= $a['id'] ?>">Đọc tiếp &rarr;</a>
      </div>
    </div>
  <?php endforeach; ?>
</div>
<?php include 'includes/footer.php'; ?>
