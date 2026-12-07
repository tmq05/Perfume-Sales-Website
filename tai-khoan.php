<?php
require 'config/db.php';
$title = 'Tài khoản & Trung tâm Bảo mật';

if (!isset($_SESSION['user'])) {
    header('Location: dang-nhap.php');
    exit;
}

$uid = (int)$_SESSION['user']['id'];
$st = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$st->execute([$uid]);
$u = $st->fetch(PDO::FETCH_ASSOC);
if (!$u) {
    unset($_SESSION['user']);
    header('Location: dang-nhap.php');
    exit;
}

if (empty($u['ma_khoi_phuc'])) {
    $u['ma_khoi_phuc'] = taoMaKhoiPhucMoi();
    $pdo->prepare("UPDATE users SET ma_khoi_phuc = ? WHERE id = ?")->execute([$u['ma_khoi_phuc'], $uid]);
}

$dsCauHoi = dsCauHoiBaoMat();
$loiTT = '';
$loiMK = '';
$loiBM = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'thong_tin') {
        $ten = trim($_POST['ten'] ?? '');
        $sdt = trim($_POST['sdt'] ?? '');
        $diaChi = trim($_POST['dia_chi'] ?? '');
        if ($ten === '') {
            $loiTT = 'Vui lòng nhập họ tên.';
        } elseif ($sdt !== '' && !preg_match('/^[0-9 .+\-]{8,20}$/', $sdt)) {
            $loiTT = 'Số điện thoại không hợp lệ.';
        } else {
            $pdo->prepare("UPDATE users SET ten = ?, sdt = ?, dia_chi = ? WHERE id = ?")->execute([$ten, $sdt, $diaChi, $uid]);
            $_SESSION['user']['ten'] = $ten;
            ghiNhatKyBaoMat($pdo, 'Cập nhật hồ sơ cá nhân', 'ok', $uid, $u['email']);
            header('Location: tai-khoan.php?ok=tt');
            exit;
        }
        $u['ten'] = $ten; $u['sdt'] = $sdt; $u['dia_chi'] = $diaChi;
    } elseif ($action === 'doi_mat_khau') {
        $cu = $_POST['mat_khau_cu'] ?? '';
        $moi = $_POST['mat_khau_moi'] ?? '';
        $lai = $_POST['nhap_lai'] ?? '';
        if (!password_verify($cu, $u['mat_khau'])) {
            $loiMK = 'Mật khẩu hiện tại không đúng.';
            ghiNhatKyBaoMat($pdo, 'Đổi mật khẩu thất bại', 'fail', $uid, $u['email'], 'Nhập sai mật khẩu cũ');
        } elseif (strlen($moi) < 6) {
            $loiMK = 'Mật khẩu mới phải từ 6 ký tự.';
        } elseif ($moi !== $lai) {
            $loiMK = 'Hai mật khẩu mới không khớp.';
        } else {
            $pdo->prepare("UPDATE users SET mat_khau = ? WHERE id = ?")->execute([password_hash($moi, PASSWORD_DEFAULT), $uid]);
            session_regenerate_id(true);
            ghiNhatKyBaoMat($pdo, 'Đổi mật khẩu tài khoản', 'ok', $uid, $u['email']);
            header('Location: tai-khoan.php?ok=mk');
            exit;
        }
    } elseif ($action === 'tao_ma_kp') {
        $maMoi = taoMaKhoiPhucMoi();
        $pdo->prepare("UPDATE users SET ma_khoi_phuc = ? WHERE id = ?")->execute([$maMoi, $uid]);
        ghiNhatKyBaoMat($pdo, 'Tạo mới Mã Khôi Phục VIP-KEY', 'ok', $uid, $u['email'], $maMoi);
        header('Location: tai-khoan.php?ok=kp#bao-mat');
        exit;
    } elseif ($action === 'cau_hoi_bm') {
        $ch = trim($_POST['cau_hoi_bm'] ?? '');
        $tl = mb_strtolower(trim($_POST['tra_loi_bm'] ?? ''), 'UTF-8');
        if ($ch === '' || $tl === '') {
            $loiBM = 'Vui lòng chọn câu hỏi và nhập câu trả lời bảo mật.';
        } else {
            $pdo->prepare("UPDATE users SET cau_hoi_bm = ?, tra_loi_bm = ? WHERE id = ?")
                ->execute([$ch, password_hash($tl, PASSWORD_DEFAULT), $uid]);
            ghiNhatKyBaoMat($pdo, 'Cập nhật Câu hỏi bảo mật', 'ok', $uid, $u['email']);
            header('Location: tai-khoan.php?ok=bm#bao-mat');
            exit;
        }
    }
}

$stStat = $pdo->prepare("SELECT COUNT(*), COALESCE(SUM(tong_tien), 0) FROM orders WHERE user_id = ? AND trang_thai <> 'Đã hủy'");
$stStat->execute([$uid]);
[$soDonMua, $tongChiTieu] = $stStat->fetch(PDO::FETCH_NUM);
$tongChiTieu = (int)$tongChiTieu;
if ($tongChiTieu >= 20000000) {
    $hangTV = 'VIP Kim Cương';
    $phanTramVip = 100;
    $ghiChuVip = 'Bạn đã đạt hạng thành viên cao quý nhất của ' . TEN_SHOP . '!';
} elseif ($tongChiTieu >= 8000000) {
    $hangTV = 'Hạng Vàng';
    $phanTramVip = min(100, (int)round(($tongChiTieu / 20000000) * 100));
    $ghiChuVip = 'Chi tiêu thêm ' . money(20000000 - $tongChiTieu) . ' để thăng hạng VIP Kim Cương';
} elseif ($tongChiTieu >= 2000000) {
    $hangTV = 'Hạng Bạc';
    $phanTramVip = min(100, (int)round(($tongChiTieu / 8000000) * 100));
    $ghiChuVip = 'Chi tiêu thêm ' . money(8000000 - $tongChiTieu) . ' để thăng hạng Hạng Vàng';
} else {
    $hangTV = 'Thành viên mới';
    $phanTramVip = min(100, (int)round(($tongChiTieu / 2000000) * 100));
    $ghiChuVip = 'Chi tiêu thêm ' . money(2000000 - $tongChiTieu) . ' để thăng hạng Hạng Bạc';
}
$chuDau = mb_strtoupper(mb_substr($u['ten'], 0, 1, 'UTF-8'), 'UTF-8');

// Lấy lịch sử bảo mật gần đây của tài khoản này
$nhatKyUser = [];
try {
    $stLog = $pdo->prepare("SELECT * FROM security_logs WHERE user_id = ? OR email = ? ORDER BY id DESC LIMIT 6");
    $stLog->execute([$uid, $u['email']]);
    $nhatKyUser = $stLog->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

// Lấy lịch sử yêu cầu tư vấn & phản hồi từ chuyên viên cho tài khoản này
$tinTuVanUser = [];
$soTinDaPhanHoi = 0;
try {
    $condTv = ["user_id = ?"];
    $argTv = [$uid];
    if (!empty($u['email'])) {
        $condTv[] = "email = ?";
        $argTv[] = $u['email'];
    }
    if (!empty($u['sdt'])) {
        $condTv[] = "sdt = ?";
        $argTv[] = $u['sdt'];
    }
    $myIdsTv = array_values(array_unique(array_filter(array_map('intval', $_SESSION['my_contact_ids'] ?? []))));
    if ($myIdsTv) {
        $condTv[] = "id IN (" . implode(',', array_fill(0, count($myIdsTv), '?')) . ")";
        foreach ($myIdsTv as $midTv) $argTv[] = $midTv;
    }
    $stTv = $pdo->prepare("SELECT * FROM contact_messages WHERE " . implode(' OR ', $condTv) . " ORDER BY (phan_hoi_admin IS NOT NULL AND phan_hoi_admin <> '') DESC, id DESC LIMIT 12");
    $stTv->execute($argTv);
    $tinTuVanUser = $stTv->fetchAll(PDO::FETCH_ASSOC);
    foreach ($tinTuVanUser as $tvRow) {
        if (!empty($tvRow['phan_hoi_admin'])) $soTinDaPhanHoi++;
    }
    $stPhRv = $pdo->prepare("SELECT COUNT(*) FROM reviews WHERE user_id = ? AND phan_hoi_admin IS NOT NULL AND phan_hoi_admin <> ''");
    $stPhRv->execute([$uid]);
    $soTinDaPhanHoi += (int)$stPhRv->fetchColumn();
} catch (Exception $e) {}

include 'includes/header.php';
?>
<nav class="breadcrumb">
  <a href="index.php">Trang chủ</a> <span>›</span> <strong>Tài khoản &amp; Trung tâm Bảo mật</strong>
</nav>

<div class="vip-hero-card">
  <div class="vhc-left">
    <div class="vhc-avatar"><?= e($chuDau) ?></div>
    <div class="vhc-info">
      <h1><?= e($u['ten']) ?> <span class="vhc-tier-pill"><?= e($hangTV) ?></span></h1>
      <div class="vhc-meta">
        <?= e($u['email']) ?> &nbsp;&middot;&nbsp; Đã đặt <b><?= (int)$soDonMua ?> đơn</b> &nbsp;&middot;&nbsp; Tích lũy: <b><?= money($tongChiTieu) ?></b>
      </div>
      <div class="vhc-progress-wrap">
        <div class="vhc-progress-bar"><div class="vhc-progress-fill" style="width:<?= $phanTramVip ?>%"></div></div>
        <div class="vhc-progress-note"><?= e($ghiChuVip) ?></div>
      </div>
    </div>
  </div>
  <div class="vhc-actions">
    <a class="sat-pill sat-pill-home" href="don-hang.php">Đơn hàng của tôi</a>
    <a class="sat-pill" href="yeu-thich.php">Tủ hương yêu thích</a>
    <a class="sat-pill" href="hop-thu-tu-van.php">
      💬 Hộp thư tư vấn<?= $soTinDaPhanHoi > 0 ? " ({$soTinDaPhanHoi} phản hồi)" : (count($tinTuVanUser) > 0 ? ' (' . count($tinTuVanUser) . ')' : '') ?>
    </a>
  </div>
</div>

<?php if (($_GET['ok'] ?? '') === 'tt'): ?><div class="alert alert-ok">Đã cập nhật thông tin cá nhân thành công!</div><?php endif; ?>
<?php if (($_GET['ok'] ?? '') === 'mk'): ?><div class="alert alert-ok">Đã đổi mật khẩu thành công!</div><?php endif; ?>
<?php if (($_GET['ok'] ?? '') === 'kp'): ?><div class="alert alert-ok">Đã cấp mới Mã Khôi Phục VIP-KEY thành công!</div><?php endif; ?>
<?php if (($_GET['ok'] ?? '') === 'bm'): ?><div class="alert alert-ok">Đã lưu Câu hỏi &amp; Câu trả lời bảo mật thành công!</div><?php endif; ?>

<div class="account-grid">
  <form class="admin-panel auth-form" method="post" style="margin-bottom:0">
    <h2 style="margin-top:0">Thông tin cá nhân</h2>
    <?php if ($loiTT): ?><div class="alert alert-error"><?= e($loiTT) ?></div><?php endif; ?>
    <input type="hidden" name="action" value="thong_tin">

    <div class="af-field">
      <label>Email đăng nhập (không đổi được)</label>
      <div class="af-input-wrap">
        <span class="af-ico">@</span>
        <input type="text" value="<?= e($u['email']) ?>" disabled>
      </div>
    </div>

    <div class="af-field">
      <label>Họ và tên *</label>
      <div class="af-input-wrap">
        <span class="af-ico">ID</span>
        <input type="text" name="ten" value="<?= e($u['ten']) ?>" required>
      </div>
    </div>

    <div class="af-field">
      <label>Số điện thoại</label>
      <div class="af-input-wrap">
        <span class="af-ico">TEL</span>
        <input type="text" name="sdt" value="<?= e($u['sdt']) ?>" placeholder="0968 xxx xxx">
      </div>
    </div>

    <div class="af-field">
      <label>Địa chỉ nhận hàng mặc định</label>
      <div class="af-input-wrap">
        <span class="af-ico">LOC</span>
        <input type="text" name="dia_chi" value="<?= e($u['dia_chi']) ?>" placeholder="Số nhà, đường, quận/huyện, tỉnh/thành...">
      </div>
    </div>

    <button class="btn auth-submit-btn" type="submit">Lưu thông tin cá nhân</button>
  </form>

  <form class="admin-panel auth-form" method="post" style="margin-bottom:0">
    <h2 style="margin-top:0">Đổi mật khẩu bảo mật</h2>
    <?php if ($loiMK): ?><div class="alert alert-error"><?= e($loiMK) ?></div><?php endif; ?>
    <input type="hidden" name="action" value="doi_mat_khau">

    <div class="af-field">
      <label>Mật khẩu hiện tại *</label>
      <div class="af-input-wrap">
        <span class="af-ico">*</span>
        <input type="password" name="mat_khau_cu" required placeholder="Nhập mật khẩu đang dùng...">
        <button type="button" class="pw-toggle" title="Hiện / Ẩn mật khẩu">👁</button>
      </div>
    </div>

    <div class="af-field">
      <label>Mật khẩu mới (từ 6 ký tự) *</label>
      <div class="af-input-wrap">
        <span class="af-ico">*</span>
        <input type="password" name="mat_khau_moi" required placeholder="Nhập mật khẩu mới...">
        <button type="button" class="pw-toggle" title="Hiện / Ẩn mật khẩu">👁</button>
      </div>
    </div>

    <div class="af-field">
      <label>Nhập lại mật khẩu mới *</label>
      <div class="af-input-wrap">
        <span class="af-ico">*</span>
        <input type="password" name="nhap_lai" required placeholder="Xác nhận lại mật khẩu mới...">
        <button type="button" class="pw-toggle" title="Hiện / Ẩn mật khẩu">👁</button>
      </div>
    </div>

    <button class="btn auth-submit-btn" type="submit">Cập nhật mật khẩu</button>
    <p style="margin:14px 0 0;text-align:center"><small>Quên mật khẩu hiện tại? <a href="quen-mat-khau.php"><b>Khôi phục mật khẩu đa lớp tại đây</b></a>.</small></p>
  </form>
</div>

<!-- TRUNG TÂM BẢO MẬT: MÃ KHÔI PHỤC VIP-KEY, CÂU HỎI BẢO MẬT & NHẬT KÝ ĐĂNG NHẬP -->
<div class="account-grid" id="bao-mat" style="margin-top:22px">
  <div class="admin-panel" style="margin-bottom:0">
    <h2 style="margin-top:0">Khóa Khôi Phục &amp; Câu Hỏi Bảo Mật</h2>
    <p style="color:var(--muted);font-size:14px;margin-top:0">Lưu lại <b>Mã Khôi Phục VIP-KEY</b> hoặc thiết lập <b>Câu hỏi bảo mật</b> để lấy lại mật khẩu ngay lập tức khi quên.</p>

    <div class="sec-key-box">
      <div>
        <small>MÃ KHÔI PHỤC CÁ NHÂN (VIP-KEY)</small>
        <strong id="myVipKey"><?= e($u['ma_khoi_phuc']) ?></strong>
      </div>
      <div style="display:flex;gap:8px;flex-wrap:wrap">
        <button type="button" class="btn btn-outline" id="btnCopyVipKey" style="padding:7px 14px;font-size:13px">Sao chép mã</button>
        <form method="post" style="margin:0" onsubmit="return confirm('Tạo mã VIP-KEY mới? Mã cũ sẽ không còn hiệu lực.');">
          <input type="hidden" name="action" value="tao_ma_kp">
          <button type="submit" class="btn" style="padding:7px 14px;font-size:13px">Đổi mã mới</button>
        </form>
      </div>
    </div>

    <hr style="border:0;border-top:1px solid #efe0dc;margin:18px 0">

    <?php if ($loiBM): ?><div class="alert alert-error"><?= e($loiBM) ?></div><?php endif; ?>
    <form method="post" class="auth-form">
      <input type="hidden" name="action" value="cau_hoi_bm">
      <div class="af-field">
        <label>Câu hỏi bảo mật <?= !empty($u['tra_loi_bm']) ? '<span class="badge" style="background:#e8f6ec;color:#1e7e34">Đã kích hoạt</span>' : '<span class="badge">Chưa thiết lập</span>' ?></label>
        <select name="cau_hoi_bm">
          <?php foreach ($dsCauHoi as $ch): ?>
            <option value="<?= e($ch) ?>" <?= ($u['cau_hoi_bm'] ?? '') === $ch ? 'selected' : '' ?>><?= e($ch) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="af-field">
        <label>Câu trả lời bảo mật mới *</label>
        <div class="af-input-wrap">
          <span class="af-ico">?</span>
          <input type="text" name="tra_loi_bm" required placeholder="Nhập câu trả lời dễ nhớ với riêng bạn...">
        </div>
      </div>
      <button type="submit" class="btn">Lưu Câu hỏi bảo mật</button>
    </form>
  </div>

  <div class="admin-panel" style="margin-bottom:0">
    <h2 style="margin-top:0">Nhật Ký Hoạt Động &amp; Thiết Bị</h2>
    <p style="color:var(--muted);font-size:14px;margin-top:0">Theo dõi các lần đăng nhập và thay đổi bảo mật gần nhất trên tài khoản của bạn.</p>

    <div class="sec-log-list">
      <?php foreach ($nhatKyUser as $lg): ?>
        <?php $laOk = ($lg['trang_thai'] === 'ok'); ?>
        <div class="sec-log-item">
          <span class="sec-dot <?= $laOk ? 'ok' : 'fail' ?>"></span>
          <div style="flex:1;min-width:0">
            <div style="display:flex;justify-content:space-between;gap:8px;flex-wrap:wrap">
              <strong><?= e($lg['hanh_dong']) ?></strong>
              <small><?= e(date('d/m/Y H:i', strtotime($lg['ngay_tao']))) ?></small>
            </div>
            <small style="color:var(--muted);display:block;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">
              IP: <?= e($lg['ip']) ?><?= $lg['chi_tiet'] ? (' · ' . e($lg['chi_tiet'])) : '' ?>
            </small>
          </div>
        </div>
      <?php endforeach; ?>
      <?php if (!$nhatKyUser): ?>
        <p style="color:var(--muted);font-size:13.5px">Phiên đăng nhập hiện tại đang hoạt động an toàn (IP: <?= e($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1') ?>).</p>
      <?php endif; ?>
    </div>
  </div>
</div>

<script>
(function () {
  var btn = document.getElementById('btnCopyVipKey');
  var keyEl = document.getElementById('myVipKey');
  if (btn && keyEl) {
    btn.addEventListener('click', function () {
      var k = keyEl.textContent.trim();
      if (navigator.clipboard) navigator.clipboard.writeText(k);
      btn.textContent = 'Đã chép ' + k;
    });
  }
})();
</script>
<?php include 'includes/footer.php'; ?>
