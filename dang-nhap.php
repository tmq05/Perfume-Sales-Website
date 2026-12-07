<?php
require 'config/db.php';
$title = 'Đăng nhập Thành viên';
$loi = '';

if (isset($_SESSION['user'])) {
    header('Location: index.php');
    exit;
}

$khoaDen = (int)($_SESSION['user_login_lock'] ?? 0);
$conGiayKhoa = max(0, $khoaDen - time());

if ($conGiayKhoa > 0) {
    $loi = 'Tài khoản tạm khóa đăng nhập để bảo vệ an toàn sau 5 lần thử sai. Vui lòng chờ ' . $conGiayKhoa . ' giây.';
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $mk = $_POST['mat_khau'] ?? '';

    $st = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $st->execute([$email]);
    $u = $st->fetch(PDO::FETCH_ASSOC);

    if ($u && password_verify($mk, $u['mat_khau'])) {
        if (!empty($u['bi_khoa'])) {
            $loi = 'Tài khoản của bạn hiện đang bị tạm khóa. Vui lòng liên hệ hotline ' . SDT . ' để được hỗ trợ.';
            ghiNhatKyBaoMat($pdo, 'Đăng nhập bị từ chối (Tài khoản khóa)', 'warn', (int)$u['id'], $email);
        } else {
            session_regenerate_id(true);
            if (empty($u['ma_khoi_phuc'])) {
                $maMoi = taoMaKhoiPhucMoi();
                $pdo->prepare("UPDATE users SET ma_khoi_phuc = ? WHERE id = ?")->execute([$maMoi, $u['id']]);
            }
            $_SESSION['user'] = ['id' => $u['id'], 'ten' => $u['ten'], 'vai_tro' => $u['vai_tro']];
            unset($_SESSION['user_login_fail'], $_SESSION['user_login_lock']);
            ghiNhatKyBaoMat($pdo, 'Đăng nhập thành viên', 'ok', (int)$u['id'], $u['email'], 'Đăng nhập thành công');
            header('Location: ' . (($_GET['next'] ?? '') === 'thanh-toan' ? 'thanh-toan.php' : 'index.php'));
            exit;
        }
    } else {
        $_SESSION['user_login_fail'] = (int)($_SESSION['user_login_fail'] ?? 0) + 1;
        $lanSai = (int)$_SESSION['user_login_fail'];
        ghiNhatKyBaoMat($pdo, 'Đăng nhập thất bại', 'fail', $u['id'] ?? null, $email, 'Sai mật khẩu lần ' . $lanSai);
        if ($lanSai >= 5) {
            $_SESSION['user_login_lock'] = time() + 60;
            $_SESSION['user_login_fail'] = 0;
            $conGiayKhoa = 60;
            $loi = 'Bạn đã nhập sai 5 lần liên tiếp. Hệ thống tạm khóa đăng nhập trong 60 giây để bảo vệ tài khoản.';
        } else {
            $loi = 'Email hoặc mật khẩu không chính xác (Còn ' . (5 - $lanSai) . ' lần thử trước khi tạm khóa bảo vệ).';
        }
    }
}

include 'includes/auth-header.php';
?>
<div class="auth-showcase boutique-auth-card">
  <div class="auth-visual boutique-visual-luxe">
    <div class="bvl-min-crest">
      <svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M12 2L2 7l10 5 10-5-10-5z"/><path d="M2 17l10 5 10-5"/><path d="M2 12l10 5 10-5"/></svg>
    </div>
    <span class="av-badge av-badge-gold">BOUTIQUE PRIVÉE</span>
    <h2>Chào Mừng Trở Lại<br><em><?= e(TEN_SHOP) ?></em></h2>
    <div class="bvl-min-divider"></div>
    <p>Tuyệt tác hương thơm chính hãng &amp; đặc quyền thành viên.</p>
  </div>

  <div class="auth-panel">
    <div class="auth-tabs">
      <a href="dang-nhap.php" class="active">Đăng nhập</a>
      <a href="dang-ky.php">Đăng ký thành viên</a>
    </div>

    <div class="boutique-head-row">
      <div class="boutique-crest-ico">
        <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="#6e3b42" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
      </div>
      <div>
        <h1>Đăng nhập tài khoản</h1>
        <p>Nhập Email và mật khẩu thành viên của bạn</p>
      </div>
    </div>

    <?php if (($_GET['dk'] ?? '') === 'ok'): ?>
      <div class="alert alert-ok">Đăng ký thành viên thành công! Mời bạn đăng nhập (Mã Khôi Phục VIP-KEY đã được tạo trong mục Tài khoản của bạn).</div>
    <?php endif; ?>
    <?php if ($loi): ?>
      <div class="alert alert-error" id="loginLockAlert"><?= e($loi) ?></div>
    <?php endif; ?>

    <form method="post" class="auth-form" id="storeLoginForm">
      <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">

      <div class="af-field">
        <label>Địa chỉ Email</label>
        <div class="af-input-wrap">
          <span class="af-ico">@</span>
          <input type="email" name="email" id="loginEmailInp" value="<?= e($_POST['email'] ?? '') ?>" placeholder="nhapemail@gmail.com" required autofocus>
        </div>
      </div>

      <div class="af-field">
        <div class="af-label-row">
          <label>Mật khẩu</label>
          <a href="quen-mat-khau.php" class="af-forgot">Quên mật khẩu?</a>
        </div>
        <div class="af-input-wrap">
          <span class="af-ico">*</span>
          <input type="password" name="mat_khau" placeholder="Nhập mật khẩu của bạn..." required>
          <button type="button" class="pw-toggle" title="Hiện / Ẩn mật khẩu">👁</button>
        </div>
      </div>

      <div class="af-remember-row">
        <label class="af-check-label">
          <input type="checkbox" id="rememberEmailChk"> Ghi nhớ Email cho lần sau
        </label>
      </div>

      <button class="btn auth-submit-btn boutique-submit-btn" type="submit" id="loginSubmitBtn" <?= $conGiayKhoa > 0 ? 'disabled' : '' ?>>
        <?= $conGiayKhoa > 0 ? ('Tạm khóa bảo vệ (' . $conGiayKhoa . 's)') : 'Đăng nhập Khám phá ngay &rarr;' ?>
      </button>
    </form>

    <div class="auth-foot">
      Chưa có tài khoản thành viên? <a href="dang-ky.php">Tạo tài khoản miễn phí</a>
    </div>
  </div>
</div>

<?php if ($conGiayKhoa > 0): ?>
<script>
(function () {
  var sec = <?= (int)$conGiayKhoa ?>;
  var btn = document.getElementById('loginSubmitBtn');
  var al = document.getElementById('loginLockAlert');
  var iv = setInterval(function () {
    sec--;
    if (sec <= 0) {
      clearInterval(iv);
      if (btn) { btn.disabled = false; btn.innerHTML = 'Đăng nhập Khám phá ngay &rarr;'; }
      if (al) al.style.display = 'none';
    } else {
      if (btn) btn.textContent = 'Tạm khóa bảo vệ (' + sec + 's)';
    }
  }, 1000);
})();
</script>
<?php endif; ?>
<?php include 'includes/auth-footer.php'; ?>
