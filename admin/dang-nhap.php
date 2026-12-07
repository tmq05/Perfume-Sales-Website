<?php
require '../config/db.php';

if (laAdminHopLe()) {
    header('Location: index.php');
    exit;
}

$loi = '';
$khoa = (int)($_SESSION['admin_khoa'] ?? 0);
$conGiayKhoa = max(0, $khoa - time());

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($conGiayKhoa > 0) {
        $loi = 'Bạn đã nhập sai quá nhiều lần. Vui lòng thử lại sau ' . $conGiayKhoa . ' giây.';
    } else {
        $email = trim($_POST['email'] ?? '');
        $mk = $_POST['mat_khau'] ?? '';

        $st = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $st->execute([$email]);
        $u = $st->fetch(PDO::FETCH_ASSOC);

        if ($u && $u['vai_tro'] === 'admin' && password_verify($mk, $u['mat_khau'])) {
            if (!empty($u['bi_khoa'])) {
                $loi = 'Tài khoản quản trị này hiện đang bị khóa.';
                ghiNhatKyBaoMat($pdo, 'Đăng nhập Quản trị bị khóa', 'warn', (int)$u['id'], $email);
            } else {
                session_regenerate_id(true);
                $_SESSION['admin'] = ['id' => $u['id'], 'ten' => $u['ten'], 'email' => $u['email']];
                unset($_SESSION['admin_sai'], $_SESSION['admin_khoa']);
                ghiNhatKyBaoMat($pdo, 'Đăng nhập Quản trị viên', 'ok', (int)$u['id'], $u['email'], 'Truy cập Admin Portal');
                header('Location: index.php');
                exit;
            }
        } else {
            $_SESSION['admin_sai'] = (int)($_SESSION['admin_sai'] ?? 0) + 1;
            $lanSai = (int)$_SESSION['admin_sai'];
            ghiNhatKyBaoMat($pdo, 'Đăng nhập Quản trị thất bại', 'fail', $u['id'] ?? null, $email, 'Sai lần ' . $lanSai);
            if ($lanSai >= 5) {
                $_SESSION['admin_khoa'] = time() + 60;
                $_SESSION['admin_sai'] = 0;
                $conGiayKhoa = 60;
                $loi = 'Nhập sai 5 lần liên tiếp. Hệ thống tạm khóa đăng nhập trong 60 giây.';
            } else {
                $loi = 'Email/mật khẩu không đúng hoặc tài khoản không có quyền quản trị (còn ' . (5 - $lanSai) . ' lần thử).';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Đăng nhập Quản trị - <?= e(TEN_SHOP) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&family=Cormorant+Garamond:ital,wght@0,600;1,600&display=swap" rel="stylesheet">
  <style>
    * { box-sizing: border-box; }
    body {
      margin: 0;
      min-height: 100vh;
      font-family: 'Be Vietnam Pro', system-ui, -apple-system, 'Segoe UI', sans-serif;
      font-variant-numeric: lining-nums tabular-nums;
      background:
        radial-gradient(ellipse 65% 55% at 15% 20%, rgba(166, 78, 94, 0.28), transparent 62%),
        radial-gradient(ellipse 55% 55% at 85% 82%, rgba(212, 160, 100, 0.18), transparent 62%),
        linear-gradient(145deg, #12080b 0%, #1d0e13 48%, #0b0507 100%);
      color: #2b1d20;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      padding: 28px 16px;
      -webkit-font-smoothing: antialiased;
    }

    .adm-top-brand {
      text-align: center;
      margin-bottom: 22px;
      text-decoration: none;
    }
    .adm-top-brand strong {
      display: block;
      font-family: 'Cormorant Garamond', Georgia, serif;
      font-size: 30px;
      font-weight: 600;
      letter-spacing: 0.04em;
      color: #fbe6c6;
      line-height: 1.1;
    }
    .adm-top-brand small {
      display: block;
      margin-top: 5px;
      font-size: 11px;
      letter-spacing: 0.28em;
      text-transform: uppercase;
      color: rgba(238, 206, 164, 0.72);
    }

    .adm-portal-card {
      width: 100%;
      max-width: 820px;
      display: grid;
      grid-template-columns: 0.85fr 1.15fr;
      background: #ffffff;
      border-radius: 24px;
      overflow: hidden;
      border: 1px solid rgba(242, 206, 152, 0.28);
      box-shadow: 0 28px 70px rgba(0, 0, 0, 0.55), 0 0 0 1px rgba(255, 255, 255, 0.04);
    }

    .adm-side-visual {
      position: relative;
      padding: 40px 32px;
      background:
        radial-gradient(circle at 50% 25%, rgba(235, 190, 124, 0.2), transparent 60%),
        linear-gradient(160deg, #3b1921 0%, #210d12 58%, #14070a 100%);
      color: #f9eee4;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      text-align: center;
      gap: 14px;
      overflow: hidden;
    }
    .adm-side-visual::after {
      content: "";
      position: absolute;
      inset: 18px;
      border-radius: 16px;
      border: 1px solid rgba(242, 206, 152, 0.14);
      pointer-events: none;
    }
    .adm-crest-ring {
      width: 56px;
      height: 56px;
      border-radius: 50%;
      background: rgba(242, 206, 152, 0.1);
      border: 1px solid rgba(242, 206, 152, 0.34);
      color: #f4d29a;
      display: flex;
      align-items: center;
      justify-content: center;
      margin-bottom: 4px;
      box-shadow: 0 8px 24px rgba(0, 0, 0, 0.28);
    }
    .adm-pill {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      padding: 4px 12px;
      border-radius: 999px;
      background: rgba(242, 206, 152, 0.1);
      border: 1px solid rgba(242, 206, 152, 0.26);
      color: #f4d29a;
      font-size: 10.5px;
      font-weight: 700;
      letter-spacing: 0.18em;
      text-transform: uppercase;
    }
    .adm-side-visual h2 {
      margin: 4px 0 0;
      font-size: 24px;
      font-weight: 800;
      line-height: 1.3;
      letter-spacing: -0.02em;
      color: #fff8ee;
    }
    .adm-side-visual h2 em {
      display: block;
      margin-top: 4px;
      font-family: 'Cormorant Garamond', Georgia, serif;
      font-style: italic;
      font-weight: 600;
      font-size: 29px;
      color: #f2cf94;
    }
    .adm-divider {
      width: 44px;
      height: 1px;
      background: linear-gradient(90deg, transparent, rgba(242, 206, 152, 0.65), transparent);
      margin: 4px 0;
    }
    .adm-side-visual p {
      margin: 0;
      font-size: 13px;
      line-height: 1.6;
      color: rgba(249, 234, 224, 0.72);
      max-width: 230px;
    }

    .adm-form-panel {
      padding: 44px 44px;
      display: flex;
      flex-direction: column;
      justify-content: center;
      background: #ffffff;
    }

    .adm-head {
      display: flex;
      align-items: center;
      gap: 14px;
      margin-bottom: 24px;
    }
    .adm-head-ico {
      width: 46px;
      height: 46px;
      border-radius: 14px;
      background: linear-gradient(135deg, #fdf3e4, #f2dec0);
      border: 1px solid #e6c89a;
      color: #6e353e;
      display: flex;
      align-items: center;
      justify-content: center;
      flex-shrink: 0;
    }
    .adm-head h1 {
      margin: 0 0 4px;
      font-size: 22px;
      font-weight: 800;
      color: #2f181c;
      letter-spacing: -0.02em;
    }
    .adm-head p {
      margin: 0;
      font-size: 13.5px;
      color: #7d676a;
    }

    .adm-alert {
      padding: 11px 14px;
      border-radius: 12px;
      font-size: 13px;
      line-height: 1.5;
      margin-bottom: 16px;
      font-weight: 500;
      background: #fef2f2;
      border: 1px solid #fecaca;
      color: #b91c1c;
    }

    .adm-field {
      margin-bottom: 16px;
    }
    .adm-field label {
      display: block;
      font-size: 12.5px;
      font-weight: 700;
      color: #4a2e33;
      margin-bottom: 6px;
    }
    .adm-input-wrap {
      position: relative;
      display: flex;
      align-items: center;
    }
    .adm-input-ico {
      position: absolute;
      left: 13px;
      color: #9b7e82;
      display: flex;
      pointer-events: none;
    }
    .adm-input-wrap input {
      width: 100%;
      padding: 12px 40px 12px 40px;
      border-radius: 12px;
      border: 1.5px solid #e6d8d6;
      background: #fcfaf9;
      font-family: inherit;
      font-size: 14px;
      color: #2b1d20;
      transition: border-color 0.18s, box-shadow 0.18s, background 0.18s;
    }
    .adm-input-wrap input:focus {
      outline: none;
      border-color: #7a323c;
      background: #ffffff;
      box-shadow: 0 0 0 3.5px rgba(122, 50, 60, 0.12);
    }
    .adm-pw-toggle {
      position: absolute;
      right: 10px;
      border: 0;
      background: transparent;
      color: #8c6f73;
      cursor: pointer;
      padding: 4px 6px;
      font-size: 15px;
      border-radius: 6px;
    }
    .adm-pw-toggle:hover { color: #5c2d35; }

    .adm-row-meta {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin: 4px 0 20px;
      font-size: 12.5px;
      color: #7d676a;
    }
    .adm-check {
      display: inline-flex;
      align-items: center;
      gap: 7px;
      cursor: pointer;
      font-weight: 500;
    }
    .adm-check input {
      width: 15px;
      height: 15px;
      accent-color: #5c2d35;
    }

    .adm-submit {
      width: 100%;
      padding: 13.5px 18px;
      border: 0;
      border-radius: 12px;
      background: linear-gradient(135deg, #6e2d38 0%, #4b1d25 100%);
      color: #fff8ee;
      font-family: inherit;
      font-size: 14.5px;
      font-weight: 700;
      letter-spacing: 0.01em;
      cursor: pointer;
      transition: transform 0.15s, box-shadow 0.2s, opacity 0.2s;
      box-shadow: 0 8px 20px rgba(92, 45, 53, 0.28);
    }
    .adm-submit:hover:not(:disabled) {
      transform: translateY(-1px);
      box-shadow: 0 12px 26px rgba(92, 45, 53, 0.36);
    }
    .adm-submit:disabled {
      opacity: 0.6;
      cursor: not-allowed;
    }

    .adm-foot {
      margin-top: 24px;
      padding-top: 16px;
      border-top: 1px solid #f0e6e4;
      display: flex;
      justify-content: space-between;
      align-items: center;
      flex-wrap: wrap;
      gap: 10px;
      font-size: 13px;
    }
    .adm-foot a {
      color: #6b333c;
      text-decoration: none;
      font-weight: 600;
    }
    .adm-foot a:hover { text-decoration: underline; }

    @media (max-width: 820px) {
      .adm-portal-card { grid-template-columns: 1fr; max-width: 460px; }
      .adm-side-visual { padding: 28px 24px; }
      .adm-form-panel { padding: 28px 24px; }
    }
  </style>
</head>
<body>
  <a href="../index.php" class="adm-top-brand">
    <strong><?= e(TEN_SHOP) ?></strong>
    <small>✦ Admin Portal · Trung Tâm Điều Hành ✦</small>
  </a>

  <div class="adm-portal-card">
    <div class="adm-side-visual">
      <div class="adm-crest-ring">
        <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
      </div>
      <span class="adm-pill">ADMIN PORTAL</span>
      <h2>Hệ Thống Quản Trị<em><?= e(TEN_SHOP) ?></em></h2>
      <div class="adm-divider"></div>
      <p>Trung tâm điều hành &amp; quản lý cửa hàng</p>
    </div>

    <div class="adm-form-panel">
      <div class="adm-head">
        <div class="adm-head-ico">
          <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
        </div>
        <div>
          <h1>Đăng nhập Quản trị viên</h1>
          <p>Khu vực dành riêng cho Ban quản lý cửa hàng</p>
        </div>
      </div>

      <?php if ($loi): ?>
        <div class="adm-alert" id="admLockAlert">⚠ <?= e($loi) ?></div>
      <?php endif; ?>

      <form method="post" id="admLoginForm">
        <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">

        <div class="adm-field">
          <label>Email Quản trị</label>
          <div class="adm-input-wrap">
            <span class="adm-input-ico">
              <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
            </span>
            <input type="email" name="email" id="admEmailInp" value="<?= e($_POST['email'] ?? '') ?>" placeholder="Admin@gmail.com" required autofocus>
          </div>
        </div>

        <div class="adm-field">
          <label>Mật khẩu bảo mật</label>
          <div class="adm-input-wrap">
            <span class="adm-input-ico">
              <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
            </span>
            <input type="password" name="mat_khau" placeholder="Nhập mật khẩu quản trị..." required>
            <button type="button" class="adm-pw-toggle" title="Hiện / Ẩn mật khẩu">👁</button>
          </div>
        </div>

        <div class="adm-row-meta">
          <label class="adm-check">
            <input type="checkbox" id="admRemEmail"> Ghi nhớ Email quản trị
          </label>
        </div>

        <button class="adm-submit" type="submit" id="admLoginBtn" <?= $conGiayKhoa > 0 ? 'disabled' : '' ?>>
          <?= $conGiayKhoa > 0 ? ('Tạm khóa bảo vệ (' . $conGiayKhoa . 's)') : 'Truy cập Bảng điều khiển &rarr;' ?>
        </button>
      </form>

      <div class="adm-foot">
        <a href="../index.php">&larr; Về trang web bán hàng</a>
        <a href="../dang-nhap.php">Cổng đăng nhập Khách hàng &rarr;</a>
      </div>
    </div>
  </div>

<script>
(function () {
  document.querySelectorAll('.adm-pw-toggle').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var inp = btn.parentNode.querySelector('input');
      if (!inp) return;
      inp.type = (inp.type === 'password') ? 'text' : 'password';
      btn.textContent = (inp.type === 'password') ? '👁' : '🙈';
    });
  });

  var form = document.getElementById('admLoginForm');
  var emailInp = document.getElementById('admEmailInp');
  var remChk = document.getElementById('admRemEmail');
  if (form && emailInp && remChk) {
    try {
      var saved = localStorage.getItem('nh_admin_email');
      if (saved && !emailInp.value) { emailInp.value = saved; remChk.checked = true; }
      form.addEventListener('submit', function () {
        if (remChk.checked && emailInp.value.trim()) localStorage.setItem('nh_admin_email', emailInp.value.trim());
        else localStorage.removeItem('nh_admin_email');
      });
    } catch (e) {}
  }

  <?php if ($conGiayKhoa > 0): ?>
  var sec = <?= (int)$conGiayKhoa ?>;
  var loginBtn = document.getElementById('admLoginBtn');
  var lockAl = document.getElementById('admLockAlert');
  var iv = setInterval(function () {
    sec--;
    if (sec <= 0) {
      clearInterval(iv);
      if (loginBtn) { loginBtn.disabled = false; loginBtn.innerHTML = 'Truy cập Bảng điều khiển &rarr;'; }
      if (lockAl) lockAl.style.display = 'none';
    } else if (loginBtn) {
      loginBtn.textContent = 'Tạm khóa bảo vệ (' + sec + 's)';
    }
  }, 1000);
  <?php endif; ?>
})();
</script>
</body>
</html>
