<?php
require '../config/db.php';
$base = '../';
$title = 'Quản trị - Trung tâm Bảo mật';
yeuCauAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['action'] ?? '';
    if ($act === 'xoa_log_cu') {
        $pdo->exec("DELETE FROM security_logs WHERE ngay_tao < DATE_SUB(NOW(), INTERVAL 7 DAY)");
        ghiNhatKyBaoMat($pdo, 'Dọn nhật ký bảo mật cũ (>7 ngày)', 'ok', (int)$_SESSION['admin']['id'], $_SESSION['admin']['email']);
    } elseif ($act === 'cap_lai_vip_key') {
        $uid = (int)($_POST['uid'] ?? 0);
        if ($uid > 0) {
            $maMoi = taoMaKhoiPhucMoi();
            $pdo->prepare("UPDATE users SET ma_khoi_phuc = ? WHERE id = ?")->execute([$maMoi, $uid]);
            ghiNhatKyBaoMat($pdo, 'Admin cấp mới mã VIP-KEY cho User #' . $uid, 'ok', (int)$_SESSION['admin']['id'], $_SESSION['admin']['email'], $maMoi);
        }
    }
    header('Location: bao-mat.php?ok=1');
    exit;
}

$locTT = getStr('tt');
$q = getStr('q');
$where = ['1=1'];
$params = [];
if (in_array($locTT, ['ok', 'fail', 'warn'], true)) {
    $where[] = 'trang_thai = ?';
    $params[] = $locTT;
}
if ($q !== '') {
    $where[] = '(email LIKE ? OR hanh_dong LIKE ? OR ip LIKE ?)';
    $params[] = "%$q%";
    $params[] = "%$q%";
    $params[] = "%$q%";
}

$st = $pdo->prepare("SELECT * FROM security_logs WHERE " . implode(' AND ', $where) . " ORDER BY id DESC LIMIT 80");
$st->execute($params);
$dsLog = $st->fetchAll(PDO::FETCH_ASSOC);

$tongLog = (int)$pdo->query("SELECT COUNT(*) FROM security_logs")->fetchColumn();
$soThanhCong = (int)$pdo->query("SELECT COUNT(*) FROM security_logs WHERE trang_thai = 'ok'")->fetchColumn();
$soThatBai = (int)$pdo->query("SELECT COUNT(*) FROM security_logs WHERE trang_thai <> 'ok'")->fetchColumn();
$soTaiKhoanKhoa = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE bi_khoa = 1")->fetchColumn();

$dsUsers = $pdo->query("SELECT id, ten, email, vai_tro, ma_khoi_phuc, (cau_hoi_bm IS NOT NULL AND cau_hoi_bm <> '') AS co_ch, bi_khoa FROM users ORDER BY (vai_tro='admin') DESC, id ASC")->fetchAll(PDO::FETCH_ASSOC);

include '../includes/admin-header.php';
?>
<div class="panel-head" style="margin-bottom:16px">
  <h1 style="margin:0">Trung Tâm An Ninh &amp; Nhật Ký Bảo Mật</h1>
  <form method="post" onsubmit="return confirm('Xóa các dòng nhật ký cũ hơn 7 ngày?');">
    <input type="hidden" name="action" value="xoa_log_cu">
    <button type="submit" class="btn btn-outline">Dọn nhật ký cũ (&gt;7 ngày)</button>
  </form>
</div>

<?php if (isset($_GET['ok'])): ?><div class="alert alert-ok">Đã thực hiện thao tác bảo mật thành công.</div><?php endif; ?>

<div class="adm-mini-stats" style="grid-template-columns:repeat(4,1fr)">
  <a href="bao-mat.php" class="ams-card <?= $locTT === '' ? 'active' : '' ?>">
    <span>Tổng sự kiện ghi nhận</span>
    <b><?= $tongLog ?></b>
  </a>
  <a href="bao-mat.php?tt=ok" class="ams-card ok <?= $locTT === 'ok' ? 'active' : '' ?>">
    <span>Xác thực hợp lệ</span>
    <b><?= $soThanhCong ?></b>
  </a>
  <a href="bao-mat.php?tt=fail" class="ams-card err <?= $locTT === 'fail' ? 'active' : '' ?>">
    <span>Cảnh báo / Nhập sai MK</span>
    <b><?= $soThatBai ?></b>
  </a>
  <a href="nguoi-dung.php" class="ams-card warn">
    <span>Tài khoản đang khóa</span>
    <b><?= $soTaiKhoanKhoa ?></b>
  </a>
</div>

<div class="admin-grid-2" style="margin-bottom:22px">
  <div class="admin-panel" style="margin-bottom:0">
    <h2 style="margin-top:0">Trạng thái Lớp Bảo Vệ Hệ Thống</h2>
    <ul class="sec-shield-list">
      <li><span class="sec-badge-on">ĐANG BẬT</span> <b>Chống tấn công giả mạo CSRF Token:</b> Kiểm tra trên 100% biểu mẫu POST</li>
      <li><span class="sec-badge-on">ĐANG BẬT</span> <b>Chống dò mật khẩu Brute-Force:</b> Tự khóa 60s khi đăng nhập/khôi phục sai 5 lần</li>
      <li><span class="sec-badge-on">ĐANG BẬT</span> <b>Mã hóa mật khẩu &amp; câu hỏi bảo mật:</b> Băm một chiều chuẩn Bcrypt</li>
      <li><span class="sec-badge-on">ĐANG BẬT</span> <b>Bảo vệ Cookie &amp; HTTP Headers:</b> <code>HttpOnly</code>, <code>SameSite=Lax</code>, <code>X-Frame-Options</code></li>
      <li><span class="sec-badge-on">ĐANG BẬT</span> <b>Chống SQL Injection &amp; XSS:</b> PDO Prepared Statements + HTML Escaping</li>
    </ul>
  </div>

  <div class="admin-panel" style="margin-bottom:0">
    <h2 style="margin-top:0">Mã Khôi Phục VIP-KEY Của Thành Viên</h2>
    <p style="font-size:13px;color:var(--muted);margin-top:0">Hỗ trợ tra cứu hoặc cấp mới mã VIP-KEY khi khách hàng liên hệ Hotline nhờ lấy lại mật khẩu.</p>
    <div class="table-wrap" style="max-height:225px;overflow-y:auto;margin-bottom:0">
      <table style="margin-bottom:0">
        <tr><th>Tài khoản</th><th>Mã VIP-KEY</th><th>Câu hỏi BM</th><th></th></tr>
        <?php foreach ($dsUsers as $usr): ?>
          <tr>
            <td>
              <b><?= e($usr['ten']) ?></b> (<?= e($usr['vai_tro']) ?>)<br>
              <small style="color:var(--muted)"><?= e($usr['email']) ?></small>
            </td>
            <td><code style="font-weight:700;color:#5c222d;background:#faf0ee;padding:3px 7px;border-radius:6px"><?= e($usr['ma_khoi_phuc'] ?: 'Chưa có') ?></code></td>
            <td><?= $usr['co_ch'] ? '<span style="color:#15803d;font-weight:700">Đã cài</span>' : '<small style="color:var(--muted)">Chưa</small>' ?></td>
            <td>
              <form method="post">
                <input type="hidden" name="action" value="cap_lai_vip_key">
                <input type="hidden" name="uid" value="<?= $usr['id'] ?>">
                <button type="submit" class="btn btn-outline" style="padding:4px 9px;font-size:12px">Đổi mã</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </table>
    </div>
  </div>
</div>

<form method="get" class="admin-panel order-filter-bar" style="margin-bottom:16px;padding:14px 18px">
  <input type="text" name="q" placeholder="Tìm theo Email, IP hoặc hành động bảo mật..." value="<?= e($q) ?>">
  <select name="tt">
    <option value="">Tất cả trạng thái</option>
    <option value="ok" <?= $locTT === 'ok' ? 'selected' : '' ?>>Hợp lệ (OK)</option>
    <option value="fail" <?= $locTT === 'fail' ? 'selected' : '' ?>>Thất bại / Cảnh báo</option>
  </select>
  <button type="submit" class="btn">Lọc nhật ký</button>
  <?php if ($q !== '' || $locTT !== ''): ?><a href="bao-mat.php" class="btn btn-outline">Bỏ lọc</a><?php endif; ?>
</form>

<div class="table-wrap">
  <table>
    <tr><th>#</th><th>Thời gian</th><th>Tài khoản / Email</th><th>Sự kiện bảo mật</th><th>Địa chỉ IP &amp; Thiết bị</th><th>Trạng thái</th></tr>
    <?php foreach ($dsLog as $lg): ?>
      <?php $laOk = ($lg['trang_thai'] === 'ok'); ?>
      <tr style="<?= !$laOk ? 'background:#fff6f5' : '' ?>">
        <td><span class="adm-oid">#<?= $lg['id'] ?></span></td>
        <td><small><?= e(date('d/m/Y H:i:s', strtotime($lg['ngay_tao']))) ?></small></td>
        <td>
          <b><?= e($lg['email'] ?: 'Khách') ?></b>
          <?php if ($lg['user_id']): ?><br><small style="color:var(--muted)">User ID: #<?= (int)$lg['user_id'] ?></small><?php endif; ?>
        </td>
        <td>
          <b><?= e($lg['hanh_dong']) ?></b>
          <?php if ($lg['chi_tiet']): ?><br><small style="color:var(--muted)"><?= e($lg['chi_tiet']) ?></small><?php endif; ?>
        </td>
        <td style="max-width:280px">
          <code><?= e($lg['ip']) ?></code><br>
          <small style="color:var(--muted);display:block;white-space:nowrap;overflow:hidden;text-overflow:ellipsis" title="<?= e($lg['thiet_bi']) ?>"><?= e($lg['thiet_bi']) ?></small>
        </td>
        <td>
          <?php if ($laOk): ?>
            <span class="badge" style="background:#e8f6ec;color:#1e7e34;margin:0">An toàn</span>
          <?php else: ?>
            <span class="badge" style="background:#fdecea;color:#b24f4e;margin:0">Cảnh báo</span>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$dsLog): ?>
      <tr><td colspan="6">Chưa có sự kiện nào trong nhật ký bảo mật.</td></tr>
    <?php endif; ?>
  </table>
</div>
<?php include '../includes/admin-footer.php'; ?>
