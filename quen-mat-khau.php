<?php
require 'config/db.php';
$title = 'Khôi phục Mật khẩu Đa Lớp';
$loi = '';
$thanhCong = false;
$maMoiCap = '';

// Endpoint AJAX tra cứu câu hỏi bảo mật của tài khoản theo Email
if (isset($_GET['check_email'])) {
    header('Content-Type: application/json; charset=utf-8');
    $em = trim($_GET['check_email']);
    $st = $pdo->prepare("SELECT cau_hoi_bm, (ma_khoi_phuc IS NOT NULL AND ma_khoi_phuc <> '') AS co_ma FROM users WHERE email = ?");
    $st->execute([$em]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    echo json_encode([
        'found' => (bool)$row,
        'cau_hoi' => $row['cau_hoi_bm'] ?? '',
        'co_ma' => !empty($row['co_ma']),
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$khoaResetDen = (int)($_SESSION['reset_pw_lock'] ?? 0);
$conGiayKhoa = max(0, $khoaResetDen - time());

if ($conGiayKhoa > 0) {
    $loi = 'Bạn đã nhập sai thông tin xác minh quá 5 lần. Hệ thống tạm khóa khôi phục trong ' . $conGiayKhoa . ' giây.';
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $phuongThuc = $_POST['phuong_thuc_kp'] ?? 'vip_key';
    $xacMinh = trim($_POST['xac_minh'] ?? '');
    $moi = $_POST['mat_khau_moi'] ?? '';
    $lai = $_POST['nhap_lai'] ?? '';

    if ($email === '' || $xacMinh === '' || $moi === '') {
        $loi = 'Vui lòng nhập đầy đủ Email, Thông tin xác minh và Mật khẩu mới.';
    } elseif (strlen($moi) < 6) {
        $loi = 'Mật khẩu mới phải từ 6 ký tự trở lên.';
    } elseif ($moi !== $lai) {
        $loi = 'Hai mật khẩu mới không khớp.';
    } else {
        $st = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $st->execute([$email]);
        $u = $st->fetch(PDO::FETCH_ASSOC);

        $hopLe = false;
        $kieuUsed = '';

        if ($u) {
            if ($phuongThuc === 'vip_key') {
                // Cách 1: Xác minh bằng Mã Khôi Phục Cá Nhân (VIP-XXXX-XXXX)
                $maUser = strtoupper(trim((string)($u['ma_khoi_phuc'] ?? '')));
                $maNhap = strtoupper(trim($xacMinh));
                if ($maUser !== '' && hash_equals($maUser, $maNhap)) {
                    $hopLe = true;
                    $kieuUsed = 'Mã Khôi Phục VIP-KEY';
                }
            } elseif ($phuongThuc === 'cau_hoi') {
                // Cách 2: Xác minh bằng Câu hỏi bảo mật
                $tlNhap = mb_strtolower($xacMinh, 'UTF-8');
                if (!empty($u['tra_loi_bm']) && password_verify($tlNhap, $u['tra_loi_bm'])) {
                    $hopLe = true;
                    $kieuUsed = 'Câu hỏi bảo mật';
                }
            } else {
                // Cách 3: Xác minh bằng Họ tên hoặc Số điện thoại đã đăng ký
                $tenHopLe = mb_strtolower(trim($u['ten']), 'UTF-8') === mb_strtolower($xacMinh, 'UTF-8');
                $sdtUser = preg_replace('/\D/', '', $u['sdt'] ?? '');
                $sdtNhap = preg_replace('/\D/', '', $xacMinh);
                $sdtHopLe = ($sdtUser !== '' && $sdtUser === $sdtNhap);
                if ($tenHopLe || $sdtHopLe) {
                    $hopLe = true;
                    $kieuUsed = 'Họ tên / Số điện thoại';
                }
            }
        }

        if (!$hopLe) {
            $_SESSION['reset_pw_fail'] = (int)($_SESSION['reset_pw_fail'] ?? 0) + 1;
            $lanSai = (int)$_SESSION['reset_pw_fail'];
            ghiNhatKyBaoMat($pdo, 'Khôi phục mật khẩu thất bại', 'fail', $u['id'] ?? null, $email, 'Sai xác minh (' . $phuongThuc . ') lần ' . $lanSai);
            if ($lanSai >= 5) {
                $_SESSION['reset_pw_lock'] = time() + 60;
                $_SESSION['reset_pw_fail'] = 0;
                $loi = 'Bạn đã xác minh sai 5 lần liên tiếp. Vui lòng thử lại sau 60 giây.';
            } else {
                $loi = 'Thông tin xác minh không chính xác (Còn ' . (5 - $lanSai) . ' lần thử).';
            }
        } else {
            // Đổi mật khẩu và tự động xoay vòng (rotate) Mã Khôi Phục VIP-KEY mới nếu vừa dùng VIP-KEY
            $maMoiCap = ($phuongThuc === 'vip_key' || empty($u['ma_khoi_phuc'])) ? taoMaKhoiPhucMoi() : $u['ma_khoi_phuc'];
            $pdo->prepare("UPDATE users SET mat_khau = ?, ma_khoi_phuc = ? WHERE id = ?")
                ->execute([password_hash($moi, PASSWORD_DEFAULT), $maMoiCap, $u['id']]);
            unset($_SESSION['reset_pw_fail'], $_SESSION['reset_pw_lock']);
            ghiNhatKyBaoMat($pdo, 'Khôi phục mật khẩu thành công', 'ok', (int)$u['id'], $u['email'], 'Qua ' . $kieuUsed);
            $thanhCong = true;
        }
    }
}

$ptDangChon = $_POST['phuong_thuc_kp'] ?? 'ho_so';
include 'includes/auth-header.php';
?>
<div class="auth-showcase boutique-auth-card">
  <div class="auth-visual boutique-visual-luxe">
    <div class="bvl-min-crest">
      <svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M21 2l-2 2m-7.61 7.61a5.5 5.5 0 1 1-7.778 7.778 5.5 5.5 0 0 1 7.777-7.777zm0 0L15.5 7.5m0 0l3 3L22 7l-3-3m-3.5 3.5L19 4"/></svg>
    </div>
    <span class="av-badge av-badge-gold">ACCOUNT RECOVERY</span>
    <h2>Khôi Phục<br><em>Quyền Truy Cập</em></h2>
    <div class="bvl-min-divider"></div>
    <p>Xác minh nhanh chóng và đặt lại mật khẩu an toàn.</p>
  </div>

  <div class="auth-panel">
    <div class="boutique-head-row">
      <div class="boutique-crest-ico">
        <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="#6e3b42" stroke-width="2"><path d="M21 2l-2 2m-7.61 7.61a5.5 5.5 0 1 1-7.778 7.778 5.5 5.5 0 0 1 7.777-7.777zm0 0L15.5 7.5m0 0l3 3L22 7l-3-3m-3.5 3.5L19 4"/></svg>
      </div>
      <div>
        <h1>Đặt lại mật khẩu mới</h1>
        <p>Chọn 1 trong 3 phương thức xác minh bảo mật bên dưới</p>
      </div>
    </div>

    <?php if ($thanhCong): ?>
      <div class="alert alert-ok" style="padding:18px;line-height:1.65">
        <b>Khôi phục mật khẩu thành công!</b><br>
        Mật khẩu mới của bạn đã được kích hoạt an toàn.<br>
        <?php if ($maMoiCap): ?>
          Mã Khôi Phục VIP-KEY hiện tại của bạn: <code style="font-size:15px;font-weight:700;color:#4a2229;background:#fff;padding:2px 8px;border-radius:6px"><?= e($maMoiCap) ?></code>
        <?php endif; ?>
      </div>
      <a class="btn auth-submit-btn boutique-submit-btn" style="text-align:center;display:block;margin-top:16px" href="dang-nhap.php">Đăng nhập ngay &rarr;</a>
    <?php else: ?>
      <?php if ($loi): ?><div class="alert alert-error"><?= e($loi) ?></div><?php endif; ?>

      <form method="post" class="auth-form" id="recoverForm">
        <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
        <input type="hidden" name="phuong_thuc_kp" id="ptKpInput" value="<?= e($ptDangChon) ?>">

        <div class="af-field">
          <label>1. Email tài khoản cần khôi phục *</label>
          <div class="af-input-wrap">
            <span class="af-ico">@</span>
            <input type="email" name="email" id="recEmailInp" value="<?= e($_POST['email'] ?? '') ?>" required placeholder="nhapemail@gmail.com" autofocus>
          </div>
        </div>

        <div class="af-field">
          <label>2. Chọn phương thức xác minh *</label>
          <div class="rec-method-tabs" id="recMethodTabs">
            <button type="button" class="<?= $ptDangChon === 'ho_so' ? 'active' : '' ?>" data-pt="ho_so">Họ tên / SĐT</button>
            <button type="button" class="<?= $ptDangChon === 'vip_key' ? 'active' : '' ?>" data-pt="vip_key">Mã VIP-KEY</button>
            <button type="button" class="<?= $ptDangChon === 'cau_hoi' ? 'active' : '' ?>" data-pt="cau_hoi">Câu hỏi bảo mật</button>
          </div>
        </div>

        <div class="af-field">
          <label id="recVerifyLabel">Nhập Họ tên hoặc Số điện thoại đã đăng ký *</label>
          <div id="recQuestionHint" style="display:none;margin-bottom:8px;padding:9px 12px;border-radius:10px;background:#faf2f0;border:1px solid #ead6d2;font-size:13px;color:#5c3238;font-weight:600"></div>
          <div class="af-input-wrap">
            <span class="af-ico" id="recVerifyIco">ID</span>
            <input type="text" name="xac_minh" id="recVerifyInp" value="<?= e($_POST['xac_minh'] ?? '') ?>" required placeholder="Nhập chính xác Họ tên hoặc SĐT...">
          </div>
        </div>

        <div class="cf-grid-2">
          <div class="af-field">
            <label>Mật khẩu mới *</label>
            <div class="af-input-wrap">
              <span class="af-ico">*</span>
              <input type="password" name="mat_khau_moi" data-pw-meter required placeholder="Từ 6 ký tự...">
              <button type="button" class="pw-toggle" title="Hiện / Ẩn mật khẩu">👁</button>
            </div>
            <div class="pw-meter-wrap">
              <div class="pw-meter-bar"><div class="pw-meter-fill" id="pwMeterFill"></div></div>
              <small class="pw-meter-text" id="pwMeterText">Tối thiểu 6 ký tự</small>
            </div>
          </div>
          <div class="af-field">
            <label>Nhập lại mật khẩu *</label>
            <div class="af-input-wrap">
              <span class="af-ico">*</span>
              <input type="password" name="nhap_lai" data-pw-confirm required placeholder="Nhập lại...">
              <button type="button" class="pw-toggle" title="Hiện / Ẩn mật khẩu">👁</button>
            </div>
            <small class="pw-meter-text" id="pwMatchText" style="margin-top:12px"></small>
          </div>
        </div>

        <button class="btn auth-submit-btn boutique-submit-btn" type="submit" <?= $conGiayKhoa > 0 ? 'disabled' : '' ?>>
          Xác nhận Đặt lại Mật khẩu &rarr;
        </button>
      </form>

      <div class="auth-foot">
        <a class="btn-back" href="dang-nhap.php">&larr; Quay lại trang Đăng nhập</a>
      </div>
    <?php endif; ?>
  </div>
</div>

<script>
(function () {
  var tabs = document.querySelectorAll('#recMethodTabs button');
  var ptInp = document.getElementById('ptKpInput');
  var lbl = document.getElementById('recVerifyLabel');
  var ico = document.getElementById('recVerifyIco');
  var inp = document.getElementById('recVerifyInp');
  var hint = document.getElementById('recQuestionHint');
  var emailInp = document.getElementById('recEmailInp');
  if (!tabs.length || !ptInp) return;

  var fetchedQuestion = '';

  function lookupEmailQuestion() {
    if (!emailInp || !emailInp.value.trim()) return;
    fetch('quen-mat-khau.php?check_email=' + encodeURIComponent(emailInp.value.trim()))
      .then(function (r) { return r.json(); })
      .then(function (d) {
        fetchedQuestion = d.cau_hoi || '';
        updateQuestionBox();
      })
      .catch(function () {});
  }

  function updateQuestionBox() {
    if (ptInp.value === 'cau_hoi') {
      hint.style.display = 'block';
      hint.textContent = fetchedQuestion
        ? ('Câu hỏi của bạn: "' + fetchedQuestion + '"')
        : 'Nhập Email phía trên để hệ thống hiển thị Câu hỏi bảo mật bạn đã cài đặt.';
    } else {
      hint.style.display = 'none';
    }
  }

  function applyMethod(pt) {
    ptInp.value = pt;
    tabs.forEach(function (b) { b.classList.toggle('active', b.getAttribute('data-pt') === pt); });
    if (pt === 'vip_key') {
      lbl.textContent = 'Nhập Mã Khôi Phục Cá Nhân (VIP-KEY) *';
      ico.textContent = 'KEY';
      inp.placeholder = 'Ví dụ: VIP-A8F2-9C1D (Xem trong mục Tài khoản)';
    } else if (pt === 'cau_hoi') {
      lbl.textContent = 'Nhập câu trả lời bảo mật của bạn *';
      ico.textContent = '?';
      inp.placeholder = 'Nhập câu trả lời bảo mật...';
      lookupEmailQuestion();
    } else {
      lbl.textContent = 'Nhập Họ tên hoặc Số điện thoại đã đăng ký *';
      ico.textContent = 'ID';
      inp.placeholder = 'Nhập chính xác Họ tên hoặc SĐT...';
    }
    updateQuestionBox();
  }

  tabs.forEach(function (btn) {
    btn.addEventListener('click', function () {
      applyMethod(btn.getAttribute('data-pt'));
    });
  });

  if (emailInp) {
    emailInp.addEventListener('blur', lookupEmailQuestion);
  }
  applyMethod(ptInp.value);
})();
</script>
<?php include 'includes/auth-footer.php'; ?>
