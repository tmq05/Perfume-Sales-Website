<?php
require 'config/db.php';
$title = 'Đăng ký Thành viên';
$loi = '';
$dsCauHoi = dsCauHoiBaoMat();

if (isset($_SESSION['user'])) {
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ten = trim($_POST['ten'] ?? '');
    $sdt = trim($_POST['sdt'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $mk = $_POST['mat_khau'] ?? '';
    $nhapLai = $_POST['nhap_lai'] ?? $mk;
    $cauHoi = trim($_POST['cau_hoi_bm'] ?? '');
    $traLoi = mb_strtolower(trim($_POST['tra_loi_bm'] ?? ''), 'UTF-8');

    if ($ten === '' || $email === '' || $mk === '') {
        $loi = 'Vui lòng nhập đầy đủ Họ tên, Email và Mật khẩu.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $loi = 'Địa chỉ Email không hợp lệ.';
    } elseif ($sdt !== '' && !preg_match('/^[0-9 .+\-]{8,20}$/', $sdt)) {
        $loi = 'Số điện thoại không hợp lệ.';
    } elseif (strlen($mk) < 6) {
        $loi = 'Mật khẩu phải có ít nhất 6 ký tự.';
    } elseif ($mk !== $nhapLai) {
        $loi = 'Mật khẩu xác nhận không khớp.';
    } else {
        $st = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $st->execute([$email]);
        if ($st->fetch()) {
            $loi = 'Email này đã được sử dụng. Vui lòng đăng nhập hoặc dùng email khác.';
        } else {
            $maKp = taoMaKhoiPhucMoi();
            $hashTraLoi = ($cauHoi !== '' && $traLoi !== '') ? password_hash($traLoi, PASSWORD_DEFAULT) : null;
            $pdo->prepare("INSERT INTO users (ten, email, sdt, mat_khau, ma_khoi_phuc, cau_hoi_bm, tra_loi_bm) VALUES (?,?,?,?,?,?,?)")
                ->execute([
                    $ten,
                    $email,
                    $sdt !== '' ? $sdt : null,
                    password_hash($mk, PASSWORD_DEFAULT),
                    $maKp,
                    $hashTraLoi ? $cauHoi : null,
                    $hashTraLoi
                ]);
            $newUid = (int)$pdo->lastInsertId();
            ghiNhatKyBaoMat($pdo, 'Đăng ký tài khoản mới', 'ok', $newUid, $email, 'Cấp mã khôi phục ' . $maKp);
            header('Location: dang-nhap.php?dk=ok');
            exit;
        }
    }
}

include 'includes/auth-header.php';
?>
<div class="auth-showcase boutique-auth-card">
  <div class="auth-visual boutique-visual-luxe">
    <div class="bvl-min-crest">
      <svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
    </div>
    <span class="av-badge av-badge-gold">VIP MEMBER CLUB</span>
    <h2>Tạo Tài Khoản<br><em><?= e(TEN_SHOP) ?></em></h2>
    <div class="bvl-min-divider"></div>
    <p>Gia nhập câu lạc bộ mùi hương &amp; nhận ưu đãi thành viên mới.</p>
  </div>

  <div class="auth-panel">
    <div class="auth-tabs">
      <a href="dang-nhap.php">Đăng nhập</a>
      <a href="dang-ky.php" class="active">Đăng ký thành viên</a>
    </div>

    <div class="boutique-head-row">
      <div class="boutique-crest-ico">
        <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="#6e3b42" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
      </div>
      <div>
        <h1>Đăng ký thành viên mới</h1>
        <p>Điền thông tin &amp; thiết lập bảo mật tài khoản tại <?= e(TEN_SHOP) ?></p>
      </div>
    </div>

    <?php if ($loi): ?>
      <div class="alert alert-error"><?= e($loi) ?></div>
    <?php endif; ?>

    <form method="post" class="auth-form">
      <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">

      <div class="cf-grid-2">
        <div class="af-field">
          <label>Họ và tên *</label>
          <div class="af-input-wrap">
            <span class="af-ico">ID</span>
            <input type="text" name="ten" value="<?= e($_POST['ten'] ?? '') ?>" placeholder="Nguyễn Văn A" required autofocus>
          </div>
        </div>
        <div class="af-field">
          <label>Số điện thoại</label>
          <div class="af-input-wrap">
            <span class="af-ico">TEL</span>
            <input type="text" name="sdt" value="<?= e($_POST['sdt'] ?? '') ?>" placeholder="0968 xxx xxx">
          </div>
        </div>
      </div>

      <div class="af-field">
        <label>Địa chỉ Email *</label>
        <div class="af-input-wrap">
          <span class="af-ico">@</span>
          <input type="email" name="email" value="<?= e($_POST['email'] ?? '') ?>" placeholder="nhapemail@gmail.com" required>
        </div>
      </div>

      <div class="cf-grid-2">
        <div class="af-field">
          <label>Mật khẩu (từ 6 ký tự) *</label>
          <div class="af-input-wrap">
            <span class="af-ico">*</span>
            <input type="password" name="mat_khau" data-pw-meter placeholder="••••••••" required>
            <button type="button" class="pw-toggle" title="Hiện / Ẩn mật khẩu">👁</button>
          </div>
          <div class="pw-meter-wrap">
            <div class="pw-meter-bar"><div class="pw-meter-fill" id="pwMeterFill"></div></div>
            <small class="pw-meter-text" id="pwMeterText">Nhập tối thiểu 6 ký tự</small>
          </div>
        </div>
        <div class="af-field">
          <label>Nhập lại mật khẩu *</label>
          <div class="af-input-wrap">
            <span class="af-ico">*</span>
            <input type="password" name="nhap_lai" data-pw-confirm placeholder="••••••••" required>
            <button type="button" class="pw-toggle" title="Hiện / Ẩn mật khẩu">👁</button>
          </div>
          <small class="pw-meter-text" id="pwMatchText" style="margin-top:12px"></small>
        </div>
      </div>

      <div class="cf-grid-2">
        <div class="af-field">
          <label>Câu hỏi bảo mật (khôi phục MK)</label>
          <select name="cau_hoi_bm" style="padding:11px 12px;border-radius:12px;border:1.5px solid #e6d4d2;background:#fdfbfa;font-size:13.5px">
            <?php foreach ($dsCauHoi as $ch): ?>
              <option value="<?= e($ch) ?>"><?= e($ch) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="af-field">
          <label>Câu trả lời bảo mật (tùy chọn)</label>
          <div class="af-input-wrap">
            <span class="af-ico">?</span>
            <input type="text" name="tra_loi_bm" value="<?= e($_POST['tra_loi_bm'] ?? '') ?>" placeholder="Ví dụ: Dior Sauvage...">
          </div>
        </div>
      </div>

      <button class="btn auth-submit-btn boutique-submit-btn" type="submit">Hoàn tất Đăng ký Thành viên &rarr;</button>
    </form>

    <div class="auth-foot">
      Bạn đã có tài khoản rồi? <a href="dang-nhap.php">Đăng nhập ngay tại đây</a>
    </div>
  </div>
</div>
<?php include 'includes/auth-footer.php'; ?>
