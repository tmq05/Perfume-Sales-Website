<?php
require 'config/db.php';
$title = 'So sánh sản phẩm';
if (!isset($_SESSION['so_sanh'])) $_SESSION['so_sanh'] = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);

    // Chỉ cho quay lại đường dẫn nội bộ dạng ten-trang.php?...
    $back = $_POST['back'] ?? '';
    if (!preg_match('/^[A-Za-z0-9_\-]+\.php(\?[^\s#]*)?$/D', $back)) $back = 'so-sanh.php';

    if ($action === 'add' && $id > 0) {
        $st = $pdo->prepare("SELECT id FROM products WHERE id = ?");
        $st->execute([$id]);
        if ($st->fetch() && !in_array($id, $_SESSION['so_sanh'], true)) {
            if (count($_SESSION['so_sanh']) >= 3) {
                $_SESSION['thong_bao_ss'] = 'Chỉ so sánh được tối đa 3 sản phẩm. Hãy bỏ bớt một sản phẩm rồi thêm lại.';
                header('Location: so-sanh.php');
                exit;
            }
            $_SESSION['so_sanh'][] = $id;
        }
        header('Location: ' . $back);
        exit;
    }
    if ($action === 'remove') {
        $_SESSION['so_sanh'] = array_values(array_diff($_SESSION['so_sanh'], [$id]));
    } elseif ($action === 'clear') {
        $_SESSION['so_sanh'] = [];
    }
    header('Location: so-sanh.php');
    exit;
}

$thongBao = $_SESSION['thong_bao_ss'] ?? '';
unset($_SESSION['thong_bao_ss']);

$ds = [];
if ($_SESSION['so_sanh']) {
    $ids = $_SESSION['so_sanh'];
    $in = implode(',', array_fill(0, count($ids), '?'));
    $st = $pdo->prepare("SELECT p.*,
          (SELECT ROUND(AVG(so_sao), 1) FROM reviews r WHERE r.product_id = p.id) AS diem,
          (SELECT COUNT(*) FROM reviews r WHERE r.product_id = p.id) AS so_dg
        FROM products p WHERE p.id IN ($in)");
    $st->execute($ids);
    $tam = [];
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) $tam[(int)$r['id']] = $r;
    foreach ($ids as $x) {
        if (isset($tam[(int)$x])) $ds[] = $tam[(int)$x];
    }
}

include 'includes/header.php';
?>
<p><a class="btn-back" href="index.php">&larr; Quay lại trang sản phẩm</a></p>
<h1>So sánh sản phẩm</h1>
<?php if ($thongBao): ?><div class="alert alert-error"><?= e($thongBao) ?></div><?php endif; ?>

<?php if (!$ds): ?>
  <p>Chưa có sản phẩm nào để so sánh. Bấm nút <b>⇄ So sánh</b> trên sản phẩm (tối đa 3 sản phẩm).</p>
  <p><a class="btn" href="index.php">Xem sản phẩm ngay</a></p>
<?php else: ?>
  <div class="table-wrap">
    <table class="cmp-table">
      <tr>
        <th></th>
        <?php foreach ($ds as $x): ?>
          <td>
            <a href="chi-tiet.php?id=<?= $x['id'] ?>">
              <?php if ($x['hinh_anh']): ?><img src="<?= e(urlAnh($x['hinh_anh'])) ?>" alt=""><?php else: ?><div class="no-img" style="height:120px">🧴</div><?php endif; ?>
            </a>
            <h3><a href="chi-tiet.php?id=<?= $x['id'] ?>"><?= e($x['ten']) ?></a></h3>
          </td>
        <?php endforeach; ?>
      </tr>
      <tr><th>Thương hiệu</th><?php foreach ($ds as $x): ?><td><?= e($x['thuong_hieu']) ?></td><?php endforeach; ?></tr>
      <tr><th>Giá</th><?php foreach ($ds as $x): ?><td class="price"><?= money($x['gia']) ?></td><?php endforeach; ?></tr>
      <tr><th>Dung tích</th><?php foreach ($ds as $x): ?><td><?= $x['dung_tich'] ?>ml</td><?php endforeach; ?></tr>
      <tr><th>Nhóm hương</th><?php foreach ($ds as $x): ?><td><?= e($x['nhom_huong']) ?></td><?php endforeach; ?></tr>
      <tr><th>Hương đầu</th><?php foreach ($ds as $x): ?><td><?= e($x['huong_dau']) ?></td><?php endforeach; ?></tr>
      <tr><th>Hương giữa</th><?php foreach ($ds as $x): ?><td><?= e($x['huong_giua']) ?></td><?php endforeach; ?></tr>
      <tr><th>Hương cuối</th><?php foreach ($ds as $x): ?><td><?= e($x['huong_cuoi']) ?></td><?php endforeach; ?></tr>
      <tr><th>Đánh giá</th>
        <?php foreach ($ds as $x): ?>
          <td><?= $x['so_dg'] > 0 ? sao($x['diem']) . ' <small>(' . $x['so_dg'] . ')</small>' : '<small>Chưa có</small>' ?></td>
        <?php endforeach; ?>
      </tr>
      <tr><th>Tình trạng</th>
        <?php foreach ($ds as $x): ?>
          <td><?= (int)$x['ton_kho'] > 0 ? '<span style="color:#1e7e34">Còn hàng</span>' : '<span style="color:#c9605f">Hết hàng</span>' ?></td>
        <?php endforeach; ?>
      </tr>
      <tr><th></th>
        <?php foreach ($ds as $x): ?>
          <td>
            <?php if ((int)$x['ton_kho'] > 0): ?>
              <form method="post" action="gio-hang.php" style="margin-bottom:6px">
                <input type="hidden" name="action" value="add">
                <input type="hidden" name="id" value="<?= $x['id'] ?>">
                <button class="btn" type="submit">Thêm vào giỏ</button>
              </form>
            <?php endif; ?>
            <form method="post">
              <input type="hidden" name="action" value="remove">
              <input type="hidden" name="id" value="<?= $x['id'] ?>">
              <button class="btn btn-red" type="submit">Bỏ</button>
            </form>
          </td>
        <?php endforeach; ?>
      </tr>
    </table>
  </div>
  <form method="post">
    <input type="hidden" name="action" value="clear">
    <button class="btn btn-outline" type="submit">Xóa tất cả</button>
  </form>
<?php endif; ?>
<?php include 'includes/footer.php'; ?>
