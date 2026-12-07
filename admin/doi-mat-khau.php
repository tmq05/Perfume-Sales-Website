<?php
require '../config/db.php';
$base = '../';
$title = 'Quản trị - Đổi mật khẩu';
yeuCauAdmin();

$loi = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $cu = $_POST['mat_khau_cu'] ?? '';
    $moi = $_POST['mat_khau_moi'] ?? '';
    $lai = $_POST['nhap_lai'] ?? '';

    $st = $pdo->prepare("SELECT mat_khau FROM users WHERE id = ?");
    $st->execute([$_SESSION['admin']['id']]);
    $hash = $st->fetchColumn();

    if (!$hash || !password_verify($cu, $hash)) {
        $loi = 'Mật khẩu hiện tại không đúng.';
        ghiNhatKyBaoMat($pdo, 'Admin đổi mật khẩu thất bại', 'fail', (int)$_SESSION['admin']['id'], $_SESSION['admin']['email']);
    } elseif (strlen($moi) < 6) {
        $loi = 'Mật khẩu mới phải từ 6 ký tự trở lên.';
    } elseif ($moi !== $lai) {
        $loi = 'Hai mật khẩu mới không khớp.';
    } else {
        $pdo->prepare("UPDATE users SET mat_khau = ? WHERE id = ?")
            ->execute([password_hash($moi, PASSWORD_DEFAULT), $_SESSION['admin']['id']]);
        session_regenerate_id(true);
        ghiNhatKyBaoMat($pdo, 'Admin cập nhật mật khẩu', 'ok', (int)$_SESSION['admin']['id'], $_SESSION['admin']['email']);
        header('Location: doi-mat-khau.php?ok=1');
        exit;
    }
}

include '../includes/admin-header.php';
?>
<div class="auth-showcase" style="max-width:860px;margin-top:10px">
  <div class="auth-visual admin-visual-dark">
    <div class="av-top">
      <span class="av-badge av-badge-gold">🔐 BẢO MẬT QUẢN TRỊ</span>
      <h2>Đổi Mật Khẩu<br><em>Quản Trị Viên</em></h2>
      <p>Đang đăng nhập với tài khoản: <b><?= e($_SESSION['admin']['email']) ?></b></p>
    </div>
    <ul class="av-perks">
      <li><span>✓</span> Sử dụng tối thiểu 6 ký tự trở lên</li>
      <li><span>✓</span> Nên kết hợp chữ hoa, chữ thường và chữ số</li>
      <li><span>✓</span> Phiên làm việc được làm mới an toàn sau khi đổi</li>
    </ul>
  </div>

  <div class="auth-panel">
    <div class="auth-head">
      <h1>Cập nhật mật khẩu</h1>
      <p>Nhập mật khẩu hiện tại và mật khẩu mới bên dưới</p>
    </div>

    <?php if (isset($_GET['ok'])): ?><div class="alert alert-ok">✓ Đã cập nhật mật khẩu quản trị thành công!</div><?php endif; ?>
    <?php if ($loi): ?><div class="alert alert-error"><?= e($loi) ?></div><?php endif; ?>

    <form method="post" class="auth-form">
      <div class="af-field">
        <label>Mật khẩu hiện tại *</label>
        <div class="af-input-wrap">
          <span class="af-ico">🔑</span>
          <input type="password" name="mat_khau_cu" required placeholder="Nhập mật khẩu đang dùng...">
          <button type="button" class="pw-toggle" title="Hiện / Ẩn mật khẩu">👁</button>
        </div>
      </div>

      <div class="af-field">
        <label>Mật khẩu mới (từ 6 ký tự) *</label>
        <div class="af-input-wrap">
          <span class="af-ico">🔒</span>
          <input type="password" name="mat_khau_moi" required placeholder="Nhập mật khẩu mới...">
          <button type="button" class="pw-toggle" title="Hiện / Ẩn mật khẩu">👁</button>
        </div>
      </div>

      <div class="af-field">
        <label>Nhập lại mật khẩu mới *</label>
        <div class="af-input-wrap">
          <span class="af-ico">🛡️</span>
          <input type="password" name="nhap_lai" required placeholder="Xác nhận lại mật khẩu mới...">
          <button type="button" class="pw-toggle" title="Hiện / Ẩn mật khẩu">👁</button>
        </div>
      </div>

      <button class="btn auth-submit-btn admin-submit-btn" type="submit">💾 Lưu mật khẩu mới</button>
    </form>
  </div>
</div>
<?php include '../includes/admin-footer.php'; ?>
