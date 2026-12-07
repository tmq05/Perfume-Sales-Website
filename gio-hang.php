<?php
require 'config/db.php';
if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];

// Xử lý thêm / cập nhật / xóa / mã giảm giá
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    $sl = (int)($_POST['so_luong'] ?? 1);
    $laAjax = (($_POST['ajax'] ?? '') === '1');

    if ($action === 'add' && $id > 0) {
        $st = $pdo->prepare("SELECT ten, ton_kho FROM products WHERE id = ?");
        $st->execute([$id]);
        $sp = $st->fetch(PDO::FETCH_ASSOC);

        $kq = ['ok' => false, 'loai' => 'err', 'msg' => 'Không tìm thấy sản phẩm.'];
        if ($sp) {
            $ton = (int)$sp['ton_kho'];
            $muon = ($_SESSION['cart'][$id] ?? 0) + max(1, $sl);
            if ($ton <= 0) {
                $kq = ['ok' => false, 'loai' => 'err', 'msg' => 'Sản phẩm này đã hết hàng.'];
            } else {
                $kq = ['ok' => true, 'loai' => 'ok', 'msg' => 'Đã thêm "' . $sp['ten'] . '" vào giỏ hàng.'];
                if ($muon > $ton) {
                    $muon = $ton;
                    $kq = ['ok' => true, 'loai' => 'warn', 'msg' => 'Chỉ còn ' . $ton . ' sản phẩm trong kho, số lượng trong giỏ đã được điều chỉnh.'];
                }
                $_SESSION['cart'][$id] = $muon;
                if (!empty($_POST['dung_tich_chon'])) {
                    $_SESSION['cart_size'][$id] = (int)$_POST['dung_tich_chon'];
                }
            }
        }

        if ($laAjax) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode($kq + ['count' => array_sum($_SESSION['cart'])], JSON_UNESCAPED_UNICODE);
            exit;
        }
        if ($kq['loai'] !== 'ok') $_SESSION['thong_bao_gio'] = $kq['msg'];
        if ($kq['ok'] && (($_POST['mua_ngay'] ?? '') === '1')) {
            header('Location: thanh-toan.php');
            exit;
        }
    } elseif ($action === 'update') {
        if ($sl <= 0) { unset($_SESSION['cart'][$id]); unset($_SESSION['cart_size'][$id]); }
        else $_SESSION['cart'][$id] = $sl; // layGioHang sẽ tự chỉnh theo tồn kho
    } elseif ($action === 'remove') {
        unset($_SESSION['cart'][$id]);
        unset($_SESSION['cart_size'][$id]);
    } elseif ($action === 'coupon') {
        $_SESSION['coupon'] = strtoupper(trim($_POST['ma'] ?? ''));
    } elseif ($action === 'remove_coupon') {
        unset($_SESSION['coupon']);
    }
    header('Location: gio-hang.php');
    exit;
}

[$items, $tong] = layGioHang($pdo);

// Mã giảm giá
$maDangDung = $_SESSION['coupon'] ?? '';
$giam = 0; $loiMa = '';
if ($maDangDung !== '' && $items) {
    [$giam, $loiMa, $coupon] = kiemTraMaGiamGia($pdo, $maDangDung, $tong);
    if ($loiMa) $giam = 0;
}
$phaiTra = $tong - $giam;

$thongBao = $_SESSION['thong_bao_gio'] ?? '';
unset($_SESSION['thong_bao_gio']);

$title = 'Giỏ hàng';
include 'includes/header.php';
?>
<nav class="breadcrumb">
  <a href="index.php">Trang chủ</a> <span>›</span> <strong>Giỏ hàng của bạn</strong>
</nav>
<div class="steps"><span class="current">1. Giỏ hàng</span><span>2. Thanh toán</span><span>3. Hoàn tất</span></div>
<h1>Giỏ hàng</h1>

<?php if ($thongBao): ?><div class="alert alert-error"><?= e($thongBao) ?></div><?php endif; ?>

<?php if (!$items): ?>
  <p>Giỏ hàng của bạn đang trống.</p>
  <p><a class="btn-back" href="index.php">&larr; Quay lại tiếp tục mua sắm</a></p>
<?php else: ?>
  <p><a class="btn-back" href="index.php">&larr; Tiếp tục mua thêm sản phẩm</a></p>
  <div class="table-wrap">
  <table>
    <tr><th>Sản phẩm</th><th>Giá</th><th>Số lượng</th><th>Thành tiền</th><th></th></tr>
    <?php foreach ($items as $it): ?>
      <tr>
        <td><?= e($it['ten']) ?> (<?= $it['dung_tich'] ?>ml)</td>
        <td><?= money($it['gia']) ?></td>
        <td>
          <form method="post">
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="id" value="<?= $it['id'] ?>">
            <input type="number" name="so_luong" value="<?= $it['so_luong'] ?>" min="0" max="<?= (int)$it['ton_kho'] ?>">
            <button class="btn" type="submit">Cập nhật</button>
          </form>
        </td>
        <td><?= money($it['thanh_tien']) ?></td>
        <td>
          <form method="post">
            <input type="hidden" name="action" value="remove">
            <input type="hidden" name="id" value="<?= $it['id'] ?>">
            <button class="btn btn-red" type="submit">Xóa</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
  </table>
  </div>

  <h3>Mã giảm giá</h3>
  <?php
    $dsMaKhaDung = $pdo->query("SELECT * FROM coupons WHERE hoat_dong = 1 AND con_lai > 0 AND (han_dung IS NULL OR han_dung >= CURDATE()) ORDER BY don_toi_thieu ASC")->fetchAll(PDO::FETCH_ASSOC);
    $daDungMaCart = isset($_SESSION['user']) ? laySoLanDungMaCuaUser($pdo, $_SESSION['user']['id']) : [];
  ?>
  <?php if ($dsMaKhaDung): ?>
    <div class="voucher-strip" style="margin-bottom:12px">
      <?php foreach ($dsMaKhaDung as $cp): ?>
        <?php
          $ghUser = max(1, (int)($cp['gioi_han_user'] ?? 1));
          $soLanDaDung = (int)($daDungMaCart[$cp['ma']] ?? 0);
          $hetLuotUser = ($soLanDaDung >= $ghUser);
        ?>
        <div class="voucher-mini" style="<?= $hetLuotUser ? 'opacity:0.6' : '' ?>">
          <div>
            <strong>🎟 <?= e($cp['ma']) ?></strong>
            <small>
              Giảm <?= $cp['loai'] === 'phantram' ? ((int)$cp['gia_tri'] . '%') : money($cp['gia_tri']) ?>
              <?= (int)$cp['don_toi_thieu'] > 0 ? (' · Đơn từ ' . money($cp['don_toi_thieu'])) : ' · Mọi đơn hàng' ?>
              · Tối đa <?= $ghUser ?> lần/TK
            </small>
          </div>
          <?php if ($hetLuotUser): ?>
            <button type="button" class="btn btn-outline" disabled style="padding:5px 12px;font-size:12.5px;opacity:0.65;cursor:not-allowed">Đã hết lượt</button>
          <?php else: ?>
            <form method="post" style="margin:0">
              <input type="hidden" name="action" value="coupon">
              <input type="hidden" name="ma" value="<?= e($cp['ma']) ?>">
              <button type="submit" class="btn btn-outline" style="padding:5px 12px;font-size:12.5px">Dùng ngay</button>
            </form>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
  <form method="post" class="coupon-form">
    <input type="hidden" name="action" value="coupon">
    <input type="text" name="ma" placeholder="Nhập mã giảm giá" value="<?= e($maDangDung) ?>">
    <button class="btn" type="submit">Áp dụng</button>
  </form>
  <?php if ($maDangDung !== ''): ?>
    <form method="post" style="margin-bottom:8px">
      <input type="hidden" name="action" value="remove_coupon">
      <button class="btn btn-outline" type="submit">Bỏ mã <?= e($maDangDung) ?></button>
    </form>
  <?php endif; ?>
  <?php if ($loiMa): ?><div class="alert alert-error"><?= e($loiMa) ?></div><?php endif; ?>
  <?php if ($giam > 0): ?><div class="alert alert-ok">Đã áp dụng mã <?= e($maDangDung) ?>.</div><?php endif; ?>

  <table class="sum-table">
    <tr><td>Tạm tính</td><td><?= money($tong) ?></td></tr>
    <?php if ($giam > 0): ?>
      <tr><td>Giảm giá (<?= e($maDangDung) ?>)</td><td>-<?= money($giam) ?></td></tr>
    <?php endif; ?>
    <tr class="sum-total"><td>Thành tiền (chưa gồm phí vận chuyển)</td><td><?= money($phaiTra) ?></td></tr>
  </table>

  <?php if (MIEN_PHI_SHIP_TU > 0): ?>
    <?php if ($phaiTra >= MIEN_PHI_SHIP_TU): ?>
      <div class="alert alert-ok">🚚 Đơn hàng của bạn được <b>miễn phí vận chuyển</b>.</div>
    <?php else: ?>
      <div class="alert free-ship">🚚 Mua thêm <b><?= money(MIEN_PHI_SHIP_TU - $phaiTra) ?></b> để được <b>miễn phí vận chuyển</b>.</div>
    <?php endif; ?>
  <?php endif; ?>

  <?php if ((int)QUA_TANG_TU > 0): ?>
    <?php if ($phaiTra >= (int)QUA_TANG_TU): ?>
      <div class="alert alert-ok">🎁 Đơn hàng đủ điều kiện tặng <b>Hộp quà lụa &amp; thiệp viết tay miễn phí</b> (bạn có thể ghi lời chúc ở bước Thanh toán).</div>
    <?php else: ?>
      <div class="alert free-ship">🎁 Mua thêm <b><?= money((int)QUA_TANG_TU - $phaiTra) ?></b> để nhận đặc quyền <b>Hộp quà lụa &amp; thiệp viết tay miễn phí</b> (đơn từ <?= money(QUA_TANG_TU) ?>).</div>
    <?php endif; ?>
  <?php endif; ?>

  <a class="btn btn-lg" href="thanh-toan.php">Tiến hành thanh toán</a>
<?php endif; ?>
<?php include 'includes/footer.php'; ?>
