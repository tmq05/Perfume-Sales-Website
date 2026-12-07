<?php
require 'config/db.php';
$title = 'Chọn nước hoa';

$dsHuong = $pdo->query("SELECT DISTINCT nhom_huong FROM products ORDER BY nhom_huong")->fetchAll(PDO::FETCH_COLUMN);
$dsThuongHieu = $pdo->query("SELECT DISTINCT thuong_hieu FROM products ORDER BY thuong_hieu")->fetchAll(PDO::FETCH_COLUMN);

$nganSach = $_GET['ngansach'] ?? '';
$huong = $_GET['huong'] ?? '';
$dungTich = $_GET['dungtich'] ?? '';
$thuongHieu = $_GET['thuonghieu'] ?? '';
$daTim = isset($_GET['tim']);

$products = [];
if ($daTim) {
    $where = ['1=1'];
    $params = [];
    if ($nganSach === 'duoi2') $where[] = 'gia < 2000000';
    elseif ($nganSach === '2den4') $where[] = 'gia BETWEEN 2000000 AND 4000000';
    elseif ($nganSach === 'tren4') $where[] = 'gia > 4000000';

    if ($dungTich === 'mini') $where[] = 'dung_tich < 50';
    elseif ($dungTich === 'chuan') $where[] = 'dung_tich >= 50';

    if ($huong !== '') { $where[] = 'nhom_huong = ?'; $params[] = $huong; }
    if ($thuongHieu !== '') { $where[] = 'thuong_hieu = ?'; $params[] = $thuongHieu; }

    $sql = "SELECT products.*,
              (SELECT ROUND(AVG(so_sao), 1) FROM reviews r WHERE r.product_id = products.id) AS diem,
              (SELECT COUNT(*) FROM reviews r WHERE r.product_id = products.id) AS so_dg
            FROM products WHERE " . implode(' AND ', $where) . " ORDER BY gia ASC";
    $st = $pdo->prepare($sql);
    $st->execute($params);
    $products = $st->fetchAll(PDO::FETCH_ASSOC);
}

include 'includes/header.php';
?>
<section class="page-hero">
  <h1>Chọn nước hoa cho bạn</h1>
  <p>Trả lời vài câu hỏi nhanh, chúng tôi gợi ý những mùi hương phù hợp.</p>
</section>

<form class="choose-form" method="get">
  <input type="hidden" name="tim" value="1">
  <div>
    <label>1. Ngân sách của bạn?</label>
    <select name="ngansach">
      <option value="">Không giới hạn</option>
      <option value="duoi2" <?= $nganSach === 'duoi2' ? 'selected' : '' ?>>Dưới 2 triệu</option>
      <option value="2den4" <?= $nganSach === '2den4' ? 'selected' : '' ?>>Từ 2 đến 4 triệu</option>
      <option value="tren4" <?= $nganSach === 'tren4' ? 'selected' : '' ?>>Trên 4 triệu</option>
    </select>
  </div>
  <div>
    <label>2. Bạn thích nhóm hương nào?</label>
    <select name="huong">
      <option value="">Chưa biết, gợi ý giúp tôi</option>
      <?php foreach ($dsHuong as $h): ?>
        <option value="<?= e($h) ?>" <?= $h === $huong ? 'selected' : '' ?>><?= e($h) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div>
    <label>3. Bạn muốn loại chai nào?</label>
    <select name="dungtich">
      <option value="">Loại nào cũng được</option>
      <option value="mini" <?= $dungTich === 'mini' ? 'selected' : '' ?>>Chai mini / chiết (dưới 50ml)</option>
      <option value="chuan" <?= $dungTich === 'chuan' ? 'selected' : '' ?>>Chai đầy đủ (từ 50ml)</option>
    </select>
  </div>
  <div>
    <label>4. Thương hiệu yêu thích?</label>
    <select name="thuonghieu">
      <option value="">Tất cả thương hiệu</option>
      <?php foreach ($dsThuongHieu as $th): ?>
        <option value="<?= e($th) ?>" <?= $th === $thuongHieu ? 'selected' : '' ?>><?= e($th) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="choose-btn">
    <button class="btn btn-lg" type="submit">Gợi ý cho tôi</button>
  </div>
</form>

<?php if ($daTim): ?>
  <h2 class="section-title">Gợi ý dành cho bạn</h2>
  <?php if (!$products): ?>
    <p style="text-align:center">Chưa có sản phẩm phù hợp. Bạn thử nới lỏng bớt điều kiện nhé.</p>
  <?php else: ?>
    <p style="text-align:center">Có <b><?= count($products) ?></b> sản phẩm phù hợp (sắp xếp từ giá thấp đến cao).</p>
    <div class="grid">
      <?php foreach ($products as $p): ?>
        <?php include 'includes/product-card.php'; ?>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
<?php endif; ?>
<?php include 'includes/footer.php'; ?>
