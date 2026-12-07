<?php
require '../config/db.php';
$base = '../';
$title = 'Quản trị - Tin nhắn tư vấn';
yeuCauAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    if ($act === 'reply' && $id > 0) {
        $phanHoi = mb_substr(trim($_POST['phan_hoi_admin'] ?? ''), 0, 1000);
        if ($phanHoi !== '') {
            $pdo->prepare("UPDATE contact_messages SET phan_hoi_admin = ?, ngay_phan_hoi = NOW(), trang_thai = 'da_xem' WHERE id = ?")
                ->execute([$phanHoi, $id]);
            $_SESSION['tn_msg'] = "Đã gửi phản hồi tư vấn cho tin nhắn #{$id}!";
        } else {
            $pdo->prepare("UPDATE contact_messages SET phan_hoi_admin = NULL, ngay_phan_hoi = NULL WHERE id = ?")->execute([$id]);
            $_SESSION['tn_msg'] = "Đã xóa nội dung phản hồi của tin nhắn #{$id}.";
        }
    } elseif ($act === 'trang_thai' && $id > 0) {
        $pdo->prepare("UPDATE contact_messages SET trang_thai = IF(trang_thai = 'moi', 'da_xem', 'moi') WHERE id = ?")->execute([$id]);
        $_SESSION['tn_msg'] = "Đã cập nhật trạng thái tin nhắn #{$id}.";
    } elseif ($act === 'xoa' && $id > 0) {
        $pdo->prepare("DELETE FROM contact_messages WHERE id = ?")->execute([$id]);
        $_SESSION['tn_msg'] = "Đã xóa tin nhắn #{$id}.";
    } elseif ($act === 'da_xem_tat_ca') {
        $pdo->exec("UPDATE contact_messages SET trang_thai = 'da_xem' WHERE trang_thai = 'moi'");
        $_SESSION['tn_msg'] = 'Đã đánh dấu tất cả tin nhắn là đã xử lý.';
    }
    $backLoc = getStr('loc');
    header('Location: tin-nhan.php' . ($backLoc !== '' ? '?loc=' . urlencode($backLoc) : ''));
    exit;
}

$tnMsg = $_SESSION['tn_msg'] ?? '';
unset($_SESSION['tn_msg']);

$loc = getStr('loc');
$whereTn = '1=1';
if ($loc === 'moi') $whereTn = "trang_thai = 'moi'";
elseif ($loc === 'da_xem') $whereTn = "trang_thai <> 'moi'";

$dsTin = $pdo->query("SELECT * FROM contact_messages WHERE {$whereTn} ORDER BY (trang_thai = 'moi') DESC, id DESC")->fetchAll(PDO::FETCH_ASSOC);
$tongTinAll = (int)$pdo->query("SELECT COUNT(*) FROM contact_messages")->fetchColumn();
$soTinMoiAll = (int)$pdo->query("SELECT COUNT(*) FROM contact_messages WHERE trang_thai = 'moi'")->fetchColumn();
$soTinDaTL = max(0, $tongTinAll - $soTinMoiAll);

include '../includes/admin-header.php';
?>
<style>
.tn-tpl-bar { display: flex; flex-wrap: wrap; align-items: center; gap: 6px; margin-bottom: 6px; }
.tn-tpl-btn {
  border: 1px solid #e4cfc7; background: #fdf7f4; color: #5c2830;
  border-radius: 999px; padding: 3px 10px; font-size: 12px !important;
  font-weight: 600; cursor: pointer; transition: all 0.16s ease;
}
.tn-tpl-btn:hover, .tn-tpl-btn.active {
  background: #6b292b; color: #fff8ee; border-color: #6b292b;
}
</style>

<div class="panel-head" style="margin-bottom:16px">
  <h1 style="margin:0">💌 Hộp thư &amp; Phản hồi Tư vấn (<?= count($dsTin) ?>)</h1>
  <?php if ($soTinMoiAll > 0): ?>
    <form method="post">
      <input type="hidden" name="action" value="da_xem_tat_ca">
      <button type="submit" class="btn btn-outline">✓ Đánh dấu tất cả đã xử lý</button>
    </form>
  <?php endif; ?>
</div>

<?php if ($tnMsg): ?><div class="alert alert-ok"><?= e($tnMsg) ?></div><?php endif; ?>

<div class="adm-mini-stats" style="grid-template-columns:repeat(3,minmax(0,1fr));margin-bottom:16px">
  <a href="tin-nhan.php" class="ams-card <?= $loc === '' ? 'active' : '' ?>">
    <small>Tất cả tin nhắn</small><strong><?= $tongTinAll ?></strong>
  </a>
  <a href="tin-nhan.php?loc=moi" class="ams-card ams-amber <?= $loc === 'moi' ? 'active' : '' ?>">
    <small>🔔 Chờ tư vấn / Chưa xử lý</small><strong><?= $soTinMoiAll ?></strong>
  </a>
  <a href="tin-nhan.php?loc=da_xem" class="ams-card ams-green <?= $loc === 'da_xem' ? 'active' : '' ?>">
    <small>✓ Đã tư vấn &amp; Phản hồi</small><strong><?= $soTinDaTL ?></strong>
  </a>
</div>

<div class="table-wrap">
<table>
  <tr><th>#</th><th>Khách hàng</th><th>Chủ đề &amp; Nội dung</th><th>Phản hồi từ cửa hàng</th><th>Trạng thái</th><th>Thao tác</th></tr>
  <?php foreach ($dsTin as $m): ?>
    <?php
      $laMoi = ($m['trang_thai'] === 'moi');
      $sdtLienHe = preg_replace('/\D/', '', $m['sdt']);
      $chuCai = mb_strtoupper(mb_substr(trim((string)($m['ho_ten'] ?? 'K')), 0, 1));
      $tenKh = trim((string)($m['ho_ten'] ?? 'Quý khách'));
      $chuDeKh = trim((string)($m['chu_de'] ?? 'tư vấn nước hoa'));
      $shopNm = TEN_SHOP;
      $tpl1 = "Chào {$tenKh}, cảm ơn bạn đã liên hệ {$shopNm}! Với nhu cầu \"{$chuDeKh}\", chuyên viên khuyên bạn có thể trải nghiệm dòng EDP lưu hương 8–10 giờ. Bạn cho shop biết thêm tông mùi bạn thích (gỗ trầm, hoa cỏ, hay tươi mát) để gửi gợi ý chuẩn nhất nhé!";
      $tpl2 = "Chào {$tenKh}, {$shopNm} đã nhận được lời nhắn của bạn. Hiện tại các mẫu bạn quan tâm đều đang có sẵn cả bản Fullbox nguyên seal và bản Chiết 10ml/20ml dùng thử, kèm hộp quà lụa miễn phí cho đơn đạt hạn mức. Bạn kiểm tra tin nhắn Zalo hoặc gọi Hotline " . SDT . " để được hỗ trợ ngay nhé!";
      $tpl3 = "Chào {$tenKh}, cảm ơn bạn đã phản hồi cho {$shopNm}. Bộ phận CSKH đã kiểm tra thông tin và sẽ ưu tiên xử lý yêu cầu của bạn trong ngày hôm nay. Chúc bạn một ngày nhiều niềm vui!";
    ?>
    <tr style="<?= $laMoi ? 'background:#fffaf8' : '' ?>">
      <td><span class="adm-oid">#<?= $m['id'] ?></span></td>
      <td>
        <div class="adm-user-cell">
          <span class="adm-avatar"><?= e($chuCai) ?></span>
          <div>
            <b><?= e($m['ho_ten']) ?></b><br>
            <small>📞 <a href="tel:<?= e($sdtLienHe) ?>"><?= e($m['sdt']) ?></a> · <a href="https://zalo.me/<?= e($sdtLienHe) ?>" target="_blank" rel="noopener">💬 Zalo</a></small>
            <?php if ($m['email']): ?><br><small>✉️ <a href="mailto:<?= e($m['email']) ?>?subject=<?= rawurlencode('[' . TEN_SHOP . '] Phản hồi: ' . $m['chu_de']) ?>"><?= e($m['email']) ?></a></small><?php endif; ?>
            <br><small style="color:var(--muted)"><?= e(date('d/m/Y H:i', strtotime($m['ngay_tao']))) ?></small>
          </div>
        </div>
      </td>
      <td style="max-width:290px">
        <span class="adm-item-chip" style="margin:0 0 6px;font-weight:700"><?= e($m['chu_de']) ?></span><br>
        <div style="font-size:13.5px;line-height:1.5"><?= nl2br(e($m['noi_dung'])) ?></div>
      </td>
      <td style="min-width:350px;vertical-align:middle">
        <form method="post" style="display:flex;gap:8px;align-items:center;margin:0">
          <input type="hidden" name="action" value="reply">
          <input type="hidden" name="id" value="<?= $m['id'] ?>">
          <div style="flex:1;min-width:0">
            <div class="tn-tpl-bar">
              <button type="button" class="tn-tpl-btn" data-tpl="<?= e($tpl1) ?>">🌸 Tư vấn mùi</button>
              <button type="button" class="tn-tpl-btn" data-tpl="<?= e($tpl2) ?>">🎁 Báo giá &amp; Chiết</button>
              <button type="button" class="tn-tpl-btn" data-tpl="<?= e($tpl3) ?>">📦 Hỗ trợ đơn</button>
            </div>
            <textarea name="phan_hoi_admin" rows="2" placeholder="Nhập nội dung hồi đáp cho khách hàng..." style="margin:0;width:100%;min-height:58px;font-size:13.5px"><?= e($m['phan_hoi_admin'] ?? '') ?></textarea>
            <?php if (!empty($m['ngay_phan_hoi'])): ?>
              <small style="color:#15803d;display:block;margin-top:3px">✓ Đã gửi lúc <?= e(date('d/m/Y H:i', strtotime($m['ngay_phan_hoi']))) ?></small>
            <?php endif; ?>
          </div>
          <button type="submit" class="btn" style="height:36px;min-width:74px;padding:0 14px;border-radius:10px;display:inline-flex;align-items:center;justify-content:center;font-size:13px;font-weight:600;white-space:nowrap;flex-shrink:0">Gửi</button>
        </form>
      </td>
      <td style="white-space:nowrap">
        <?php if ($laMoi): ?>
          <span class="badge" style="background:#fdecea;color:#b24f4e;margin:0">Chưa xử lý</span>
        <?php else: ?>
          <span class="badge" style="background:#e8f6ec;color:#1e7e34;margin:0">✓ Đã tư vấn</span>
        <?php endif; ?>
      </td>
      <td style="white-space:nowrap">
        <div style="display:flex;flex-direction:column;gap:6px;align-items:stretch">
          <form method="post" style="margin:0">
            <input type="hidden" name="action" value="trang_thai">
            <input type="hidden" name="id" value="<?= $m['id'] ?>">
            <button type="submit" class="btn btn-outline" style="width:100%;padding:5px 10px;font-size:12px"><?= $laMoi ? '✓ Đã tư vấn' : 'Đánh dấu mới' ?></button>
          </form>
          <form method="post" style="margin:0" onsubmit="return confirm('Xóa lời nhắn này?');">
            <input type="hidden" name="action" value="xoa">
            <input type="hidden" name="id" value="<?= $m['id'] ?>">
            <button type="submit" class="btn btn-red" style="width:100%;padding:5px 10px;font-size:12px">Xóa</button>
          </form>
        </div>
      </td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$dsTin): ?>
    <tr><td colspan="6">Chưa có tin nhắn hoặc yêu cầu tư vấn nào.</td></tr>
  <?php endif; ?>
</table>
</div>
<script>
document.querySelectorAll('.tn-tpl-btn').forEach(function(btn) {
  btn.addEventListener('click', function() {
    var form = btn.closest('form');
    if (!form) return;
    var ta = form.querySelector('textarea[name="phan_hoi_admin"]');
    if (!ta) return;
    ta.value = btn.getAttribute('data-tpl') || '';
    form.querySelectorAll('.tn-tpl-btn').forEach(function(b) { b.classList.remove('active'); });
    btn.classList.add('active');
    ta.focus();
  });
});
</script>
<?php include '../includes/admin-footer.php'; ?>
