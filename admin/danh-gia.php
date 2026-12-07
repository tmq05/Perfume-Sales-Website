<?php
require '../config/db.php';
$base = '../';
$title = 'Quản trị - Đánh giá sản phẩm';
yeuCauAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    if ($act === 'reply' && $id > 0) {
        $phanHoi = mb_substr(trim($_POST['phan_hoi_admin'] ?? ''), 0, 500);
        $pdo->prepare("UPDATE reviews SET phan_hoi_admin = ?, ngay_phan_hoi = NOW() WHERE id = ?")
            ->execute([$phanHoi !== '' ? $phanHoi : null, $id]);
        $_SESSION['dg_msg'] = 'Đã lưu phản hồi của cửa hàng!';
    } elseif ($act === 'delete' && $id > 0) {
        $pdo->prepare("DELETE FROM reviews WHERE id = ?")->execute([$id]);
        $_SESSION['dg_msg'] = 'Đã xóa đánh giá!';
    } elseif ($act === 'toggle_auto_reply') {
        $newVal = !empty($_POST['tu_dong_tra_loi_dg']) ? 1 : 0;
        $cfgPath = __DIR__ . '/../config/settings.json';
        $cfgCur = file_exists($cfgPath) ? (json_decode((string)file_get_contents($cfgPath), true) ?: []) : [];
        $cfgCur['tu_dong_tra_loi_dg'] = $newVal;
        file_put_contents($cfgPath, json_encode($cfgCur, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
        $_SESSION['dg_msg'] = $newVal ? 'Đã BẬT chế độ tự động trả lời khi có đánh giá mới!' : 'Đã TẮT chế độ tự động trả lời đánh giá.';
    } elseif ($act === 'auto_reply_all') {
        require_once __DIR__ . '/../includes/review-auto.php';
        $pending = $pdo->query("SELECT r.id, r.so_sao, r.noi_dung, p.ten AS ten_sp, u.ten AS ten_user
                                FROM reviews r
                                JOIN products p ON p.id = r.product_id
                                JOIN users u ON u.id = r.user_id
                                WHERE r.phan_hoi_admin IS NULL OR r.phan_hoi_admin = ''")->fetchAll(PDO::FETCH_ASSOC);
        $stUpd = $pdo->prepare("UPDATE reviews SET phan_hoi_admin = ?, ngay_phan_hoi = NOW() WHERE id = ?");
        $cntAuto = 0;
        foreach ($pending as $pr) {
            $txtAuto = mb_substr(taoPhanHoiDanhGiaTuDong($pr['ten_user'], $pr['ten_sp'], $pr['so_sao'], $pr['noi_dung']), 0, 500);
            $stUpd->execute([$txtAuto, (int)$pr['id']]);
            $cntAuto++;
        }
        $_SESSION['dg_msg'] = $cntAuto > 0
            ? "Đã tự động trả lời {$cntAuto} đánh giá chưa phản hồi (tự chọn Cảm ơn cho 4–5★ và Xin lỗi/Hỗ trợ cho 1–3★)!"
            : 'Tất cả đánh giá hiện tại đều đã có phản hồi!';
    }
    header('Location: danh-gia.php');
    exit;
}

$dgMsg = $_SESSION['dg_msg'] ?? '';
unset($_SESSION['dg_msg']);

$locSao = (int)getStr('sao');
$locTL = getStr('traloi');
$where = ['1=1'];
$params = [];
if ($locSao >= 1 && $locSao <= 5) {
    $where[] = 'r.so_sao = ?';
    $params[] = $locSao;
}
if ($locTL === 'chua') {
    $where[] = "(r.phan_hoi_admin IS NULL OR r.phan_hoi_admin = '')";
} elseif ($locTL === 'da') {
    $where[] = "(r.phan_hoi_admin IS NOT NULL AND r.phan_hoi_admin <> '')";
}

$sql = "SELECT r.*, p.ten AS ten_sp, u.ten AS ten_user, u.email
        FROM reviews r
        JOIN products p ON p.id = r.product_id
        JOIN users u ON u.id = r.user_id
        WHERE " . implode(' AND ', $where) . "
        ORDER BY (r.phan_hoi_admin IS NULL OR r.phan_hoi_admin = '') DESC, r.id DESC";
$st = $pdo->prepare($sql);
$st->execute($params);
$dsDG = $st->fetchAll(PDO::FETCH_ASSOC);

// Thống kê phân bố đánh giá toàn shop (5★ -> 1★) & tỷ lệ phản hồi
$tkSaoRaw = $pdo->query("SELECT so_sao, COUNT(*) FROM reviews GROUP BY so_sao")->fetchAll(PDO::FETCH_KEY_PAIR);
$tongDGAll = array_sum(array_map('intval', $tkSaoRaw));
$tongDiemAll = 0;
for ($s = 1; $s <= 5; $s++) $tongDiemAll += $s * (int)($tkSaoRaw[$s] ?? 0);
$diemTBAll = $tongDGAll > 0 ? round($tongDiemAll / $tongDGAll, 1) : 0;
$daTraLoiAll = (int)$pdo->query("SELECT COUNT(*) FROM reviews WHERE phan_hoi_admin IS NOT NULL AND phan_hoi_admin <> ''")->fetchColumn();
$chuaTraLoiAll = max(0, $tongDGAll - $daTraLoiAll);
$tyLeTraLoi = $tongDGAll > 0 ? round($daTraLoiAll / $tongDGAll * 100) : 0;

$soTichCuc = (int)($tkSaoRaw[5] ?? 0) + (int)($tkSaoRaw[4] ?? 0);
$soTrungLap = (int)($tkSaoRaw[3] ?? 0);
$soTieuCuc = (int)($tkSaoRaw[2] ?? 0) + (int)($tkSaoRaw[1] ?? 0);
$tyLeHaiLong = $tongDGAll > 0 ? round($soTichCuc / $tongDGAll * 100, 1) : 0;
$diemPct = min(100, max(0, round($diemTBAll / 5 * 100, 1)));
$xepHangChatLuong = $diemTBAll >= 4.5 ? 'Xuất sắc · Đạt chuẩn Boutique' : ($diemTBAll >= 4.0 ? 'Rất tốt · Khách hài lòng cao' : ($diemTBAll >= 3.0 ? 'Khá · Cần cải thiện thêm' : 'Cần chú ý chất lượng'));

include '../includes/admin-header.php';
?>
<style>
/* Chuẩn hóa đồng bộ font chữ Be Vietnam Pro & thang kích cỡ chữ (4 cấp độ rõ ràng) */
.dg-overview-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 20px;
  margin-bottom: 18px;
  align-items: stretch;
}
@media (max-width: 1024px) {
  .dg-overview-grid { grid-template-columns: 1fr; }
}
.dg-overview-grid .admin-panel {
  margin-bottom: 0;
  display: flex;
  flex-direction: column;
  justify-content: space-between;
}
.dg-score-body {
  display: grid;
  grid-template-columns: 180px 1fr;
  gap: 18px;
  align-items: stretch;
  flex: 1;
}
@media (max-width: 640px) {
  .dg-score-body { grid-template-columns: 1fr; }
}
.dg-ring-box {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  background: linear-gradient(180deg, #fffcf9 0%, #f9efe5 100%);
  border: 1px solid #ead8c8;
  border-radius: 16px;
  padding: 16px 12px;
  text-align: center;
}
.dg-ring-rank {
  margin-top: 10px;
  font-size: 12.5px;
  font-weight: 600;
  color: #6b292b;
  background: #f6e7e3;
  padding: 4px 12px;
  border-radius: 999px;
  border: 1px solid #e5cbc5;
  line-height: 1.3;
}
.dg-kpi-grid {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 12px;
}
.dg-kpi-item {
  background: #ffffff;
  border: 1px solid #ecddd5;
  border-radius: 14px;
  padding: 13px 15px;
  display: flex;
  flex-direction: column;
  justify-content: space-between;
  transition: transform 0.18s ease, border-color 0.18s ease;
  text-decoration: none;
  color: inherit;
}
a.dg-kpi-item:hover {
  transform: translateY(-2px);
  border-color: #c9923b;
  box-shadow: 0 6px 16px rgba(107, 41, 43, 0.06);
}
.dg-kpi-label {
  font-size: 13px;
  font-weight: 600;
  color: #6e5255;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 6px;
}
.dg-kpi-tag {
  font-size: 12px;
  font-weight: 600;
  color: #8c6c68;
}
.dg-kpi-val {
  font-size: 20px;
  font-weight: 700;
  color: #35141b;
  margin: 6px 0 4px;
  line-height: 1.25;
}
.dg-kpi-sub {
  font-size: 12.5px;
  font-weight: 500;
  color: #7a5c60;
}
.dg-kpi-sub b {
  font-weight: 700;
  color: #35141b;
}
.dg-mini-bar {
  height: 6px;
  background: #f2e5de;
  border-radius: 999px;
  overflow: hidden;
  margin-top: 8px;
}
.dg-mini-fill {
  height: 100%;
  border-radius: 999px;
}

/* Bảng phải: Phân bố mức sao đồng bộ cỡ chữ 13.5px */
.dg-star-list {
  display: flex;
  flex-direction: column;
  gap: 9px;
  flex: 1;
  justify-content: center;
}
.dg-star-row {
  display: grid;
  grid-template-columns: 126px 1fr 118px;
  align-items: center;
  gap: 12px;
  padding: 8px 12px;
  border-radius: 12px;
  background: #ffffff;
  border: 1px solid #efe2da;
  text-decoration: none;
  color: inherit;
  transition: background 0.18s ease, border-color 0.18s ease;
}
.dg-star-row:hover, .dg-star-row.is-active {
  background: #fdf6ee;
  border-color: #d6a354;
}
.dg-star-label {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 13.5px;
  font-weight: 600;
  color: #35141b;
}
.dg-star-num {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 44px;
  height: 25px;
  border-radius: 7px;
  font-size: 13px;
  font-weight: 700;
  flex-shrink: 0;
}
.dg-star-icons {
  color: #d4962a;
  font-size: 13px;
  letter-spacing: 0.5px;
  line-height: 1;
}
.dg-bar-track {
  height: 12px;
  background: #f4e8e1;
  border-radius: 999px;
  overflow: hidden;
}
.dg-bar-fill {
  height: 100%;
  border-radius: 999px;
  transition: width 0.4s ease;
}
.dg-star-stat {
  display: flex;
  align-items: center;
  justify-content: flex-end;
  gap: 6px;
  font-size: 13.5px;
  white-space: nowrap;
}
.dg-stat-count {
  font-weight: 700;
  color: #35141b;
}
.dg-stat-pct {
  display: inline-block;
  min-width: 50px;
  text-align: right;
  font-weight: 600;
  color: #7a5c60;
  font-size: 13px;
}
.dg-sentiment-footer {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 8px;
  margin-top: 14px;
  padding-top: 12px;
  border-top: 1px dashed #ead8cf;
}
.dg-sent-chip {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 5px;
  font-size: 13px;
  font-weight: 600;
  padding: 6px 10px;
  border-radius: 10px;
  text-align: center;
  white-space: nowrap;
}
.dg-sent-chip b {
  font-weight: 700;
}
.dg-tpl-bar {
  display: flex;
  flex-direction: column;
  gap: 5px;
  margin-bottom: 6px;
}
.dg-tpl-cats {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 5px;
}
.dg-tpl-lbl {
  font-size: 12px;
  font-weight: 600;
  color: #7a5c60;
  margin-right: 2px;
}
.dg-tpl-cat {
  border: 1px solid #e0c8be;
  background: #ffffff;
  color: #5c2830;
  border-radius: 8px;
  padding: 4px 11px;
  font-size: 12.5px !important;
  font-weight: 700;
  cursor: pointer;
  transition: all 0.16s ease;
  line-height: 1.4;
}
.dg-tpl-cat:hover {
  border-color: #c98f3a;
  background: #fdf6ee;
}
.dg-tpl-cat.active {
  background: #35141b;
  color: #f6dcb1;
  border-color: #35141b;
}
.dg-tpl-subs {
  display: none;
  flex-wrap: wrap;
  align-items: center;
  gap: 6px;
}
.dg-tpl-subs.is-open {
  display: flex;
}
.dg-tpl-btn {
  border: 1px solid #e4cfc7;
  background: #fdf7f4;
  color: #5c2830;
  border-radius: 999px;
  padding: 4px 12px;
  font-size: 12.5px !important;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.16s ease;
  line-height: 1.35;
}
.dg-tpl-btn:hover,
.dg-tpl-btn.active {
  background: #6b292b;
  color: #fff8ee;
  border-color: #6b292b;
}
.dg-tpl-guide {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 12px;
  margin-bottom: 16px;
}
@media (max-width: 960px) {
  .dg-tpl-guide { grid-template-columns: 1fr; }
}
.dg-tpl-card {
  background: #fffdfb;
  border: 1px solid #ead8cf;
  border-radius: 14px;
  padding: 12px 15px;
}
.dg-tpl-card-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
  margin-bottom: 8px;
  padding-bottom: 6px;
  border-bottom: 1px dashed #ead8cf;
}
.dg-tpl-card-head strong {
  font-size: 13.5px;
  font-weight: 700;
  color: #35141b;
}
.dg-tpl-badge {
  font-size: 11px;
  font-weight: 700;
  padding: 2px 8px;
  border-radius: 999px;
  background: #f6ebe6;
  color: #6b292b;
}
.dg-tpl-list {
  margin: 0;
  padding-left: 16px;
  display: grid;
  gap: 6px;
}
.dg-tpl-list li {
  font-size: 12px;
  color: #6e5255;
  line-height: 1.45;
}
.dg-tpl-list li b {
  color: #35141b;
}
</style>

<div class="panel-head" style="margin-bottom:16px">
  <h1 style="margin:0">⭐ Quản lý &amp; Phản hồi Đánh giá (<?= count($dsDG) ?>)</h1>
</div>

<?php if ($dgMsg): ?><div class="alert alert-ok"><?= e($dgMsg) ?></div><?php endif; ?>

<?php $autoDgOn = !defined('TU_DONG_TRA_LOI_DG') || TU_DONG_TRA_LOI_DG; ?>
<div class="admin-panel" style="margin-bottom:16px;padding:14px 18px;display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap;background:#fdf8f5;border:1px solid #ead8cf">
  <form method="post" style="margin:0;display:flex;align-items:center;gap:12px;flex-wrap:wrap">
    <input type="hidden" name="action" value="toggle_auto_reply">
    <label style="display:inline-flex;align-items:center;gap:8px;font-weight:700;font-size:14.5px;color:#35141b;cursor:pointer;margin:0">
      <input type="checkbox" name="tu_dong_tra_loi_dg" value="1" <?= $autoDgOn ? 'checked' : '' ?> onchange="this.form.submit()" style="width:18px;height:18px;margin:0">
      <span>🤖 Tự động trả lời ngay khi khách gửi đánh giá mới</span>
    </label>
    <span class="badge" style="margin:0;background:<?= $autoDgOn ? '#e8f6ec' : '#f3eae7' ?>;color:<?= $autoDgOn ? '#15803d' : '#7a5c60' ?>;font-weight:700">
      <?= $autoDgOn ? 'Đang BẬT (4–5★: Cảm ơn · 1–3★: Xin lỗi/Hỗ trợ)' : 'Đang TẮT' ?>
    </span>
  </form>
  <?php if ($chuaTraLoiAll > 0): ?>
    <form method="post" style="margin:0" onsubmit="return confirm('Tự động tạo và gửi phản hồi cho toàn bộ <?= $chuaTraLoiAll ?> đánh giá chưa trả lời?');">
      <input type="hidden" name="action" value="auto_reply_all">
      <button type="submit" class="btn" style="padding:8px 16px;font-size:13.5px;font-weight:700">⚡ Tự động trả lời <?= $chuaTraLoiAll ?> đánh giá chưa phản hồi</button>
    </form>
  <?php endif; ?>
</div>

<!-- BIỂU ĐỒ CHỈ SỐ HÀI LÒNG & THÁP PHÂN BỐ MỨC SAO -->
<div class="dg-overview-grid">
  <!-- BẢNG 1: CHỈ SỐ HÀI LÒNG & TƯƠNG TÁC PHẢN HỒI -->
  <div class="admin-panel adm-lux-card">
    <div class="panel-head">
      <div>
        <h2>🌟 Chỉ số Hài lòng &amp; Phản hồi Khách hàng</h2>
        <small>Đo lường chất lượng sản phẩm và tốc độ chăm sóc khách hàng</small>
      </div>
      <span class="badge">CSAT <?= $tyLeHaiLong ?>%</span>
    </div>

    <div class="dg-score-body">
      <!-- Vòng cung Điểm trung bình SVG -->
      <?php
        $rRing = 52;
        $cRing = round(2 * M_PI * $rRing, 2);
        $dashRing = round($cRing * ($diemPct / 100), 2);
      ?>
      <div class="dg-ring-box">
        <svg viewBox="0 0 130 130" width="128" height="128" style="overflow:visible">
          <defs>
            <linearGradient id="dgGoldRing" x1="0%" y1="0%" x2="100%" y2="100%">
              <stop offset="0%" stop-color="#f3cf7a"/>
              <stop offset="50%" stop-color="#c98b2e"/>
              <stop offset="100%" stop-color="#6b292b"/>
            </linearGradient>
          </defs>
          <circle cx="65" cy="65" r="<?= $rRing ?>" fill="none" stroke="#ead8c8" stroke-width="11" />
          <circle cx="65" cy="65" r="<?= $rRing ?>" fill="none" stroke="url(#dgGoldRing)" stroke-width="11"
                  stroke-linecap="round"
                  stroke-dasharray="<?= $dashRing ?> <?= $cRing ?>"
                  transform="rotate(-90 65 65)" />
          <text x="65" y="56" text-anchor="middle" font-size="28" font-weight="800" fill="#35141b"><?= number_format($diemTBAll, 1) ?></text>
          <text x="65" y="73" text-anchor="middle" font-size="12" font-weight="600" fill="#7a5c60">trên 5.0 ★</text>
          <text x="65" y="91" text-anchor="middle" font-size="13" fill="#d4962a" letter-spacing="1">★★★★★</text>
        </svg>
        <span class="dg-ring-rank"><?= e($xepHangChatLuong) ?></span>
      </div>

      <!-- Lưới 4 thẻ KPI chi tiết đồng bộ cỡ chữ -->
      <div class="dg-kpi-grid">
        <a href="danh-gia.php" class="dg-kpi-item">
          <div class="dg-kpi-label"><span>📝 Tổng đánh giá</span><span class="dg-kpi-tag">Tất cả</span></div>
          <div class="dg-kpi-val"><?= $tongDGAll ?> lượt</div>
          <div class="dg-kpi-sub">Từ khách mua hàng thực tế</div>
          <div class="dg-mini-bar"><div class="dg-mini-fill" style="width:100%;background:linear-gradient(90deg,#6b292b,#b86b67)"></div></div>
        </a>

        <a href="danh-gia.php?sao=5" class="dg-kpi-item">
          <div class="dg-kpi-label"><span>💛 Tỷ lệ tích cực</span><span class="dg-kpi-tag">4★–5★</span></div>
          <div class="dg-kpi-val" style="color:#b57214"><?= $tyLeHaiLong ?>%</div>
          <div class="dg-kpi-sub"><b><?= $soTichCuc ?> / <?= $tongDGAll ?></b> lượt khen ngợi</div>
          <div class="dg-mini-bar"><div class="dg-mini-fill" style="width:<?= $tyLeHaiLong ?>%;background:linear-gradient(90deg,#b57214,#e7bc6b)"></div></div>
        </a>

        <a href="danh-gia.php?traloi=da" class="dg-kpi-item">
          <div class="dg-kpi-label"><span>💬 Shop đã phản hồi</span><span class="dg-kpi-tag">Đã trả lời</span></div>
          <div class="dg-kpi-val" style="color:#1e7e34"><?= $tyLeTraLoi ?>%</div>
          <div class="dg-kpi-sub">Đã trả lời <b><?= $daTraLoiAll ?> / <?= $tongDGAll ?></b> lượt</div>
          <div class="dg-mini-bar"><div class="dg-mini-fill" style="width:<?= $tyLeTraLoi ?>%;background:linear-gradient(90deg,#1e7e34,#52b768)"></div></div>
        </a>

        <a href="danh-gia.php?traloi=chua" class="dg-kpi-item" style="<?= $chuaTraLoiAll > 0 ? 'background:#fff9f5;border-color:#e9c3b8' : '' ?>">
          <div class="dg-kpi-label"><span>🔔 Chờ phản hồi</span><span class="dg-kpi-tag"><?= $chuaTraLoiAll > 0 ? 'Cần xử lý' : 'Hoàn tất' ?></span></div>
          <div class="dg-kpi-val" style="color:<?= $chuaTraLoiAll > 0 ? '#b9382c' : '#1e7e34' ?>"><?= $chuaTraLoiAll ?> lượt</div>
          <div class="dg-kpi-sub"><?= $chuaTraLoiAll > 0 ? 'Nhấn để lọc chưa trả lời →' : 'Đã phản hồi đầy đủ ✓' ?></div>
          <div class="dg-mini-bar"><div class="dg-mini-fill" style="width:<?= $tongDGAll > 0 ? round($chuaTraLoiAll / $tongDGAll * 100) : 0 ?>%;background:linear-gradient(90deg,#b9382c,#e37569)"></div></div>
        </a>
      </div>
    </div>
  </div>

  <!-- BẢNG 2: THÁP PHÂN BỐ MỨC SAO (5★ -> 1★) -->
  <div class="admin-panel adm-lux-card">
    <div class="panel-head">
      <div>
        <h2>📊 Phân bố Mức sao (5★ → 1★)</h2>
        <small>Nhấn vào từng dòng mức sao bên dưới để lọc nhanh danh sách</small>
      </div>
      <?php if ($locSao > 0): ?>
        <a href="danh-gia.php" class="badge" style="text-decoration:none;background:#6b292b;color:#fff;border-color:#6b292b">Đang lọc <?= $locSao ?>★ ✕</a>
      <?php else: ?>
        <span class="badge"><?= $tongDGAll ?> lượt</span>
      <?php endif; ?>
    </div>

    <?php
      $starMeta = [
        5 => ['grad' => 'linear-gradient(90deg, #9a6012 0%, #d4962a 55%, #f2cb76 100%)', 'bg' => '#fdf3de', 'fg' => '#8a5210'],
        4 => ['grad' => 'linear-gradient(90deg, #6b292b 0%, #a24b4d 60%, #cf7b78 100%)', 'bg' => '#faecea', 'fg' => '#6b292b'],
        3 => ['grad' => 'linear-gradient(90deg, #8c6239 0%, #c4925e 100%)',                'bg' => '#f7efe6', 'fg' => '#7a5229'],
        2 => ['grad' => 'linear-gradient(90deg, #b85635 0%, #e08262 100%)',                'bg' => '#fceee9', 'fg' => '#a84727'],
        1 => ['grad' => 'linear-gradient(90deg, #992626 0%, #cf4e4e 100%)',                'bg' => '#fdeaea', 'fg' => '#992626'],
      ];
    ?>
    <div class="dg-star-list">
      <?php for ($s = 5; $s >= 1; $s--): ?>
        <?php
          $slS = (int)($tkSaoRaw[$s] ?? 0);
          $ptS = $tongDGAll > 0 ? round($slS / $tongDGAll * 100, 1) : 0;
          $mt = $starMeta[$s];
          $isActive = ($locSao === $s);
        ?>
        <a href="danh-gia.php?sao=<?= $isActive ? '' : $s ?>" class="dg-star-row <?= $isActive ? 'is-active' : '' ?>">
          <div class="dg-star-label">
            <span class="dg-star-num" style="background:<?= $mt['bg'] ?>;color:<?= $mt['fg'] ?>"><?= $s ?> ★</span>
            <span class="dg-star-icons"><?= str_repeat('★', $s) ?><span style="color:#e2d2c8"><?= str_repeat('★', 5 - $s) ?></span></span>
          </div>
          <div class="dg-bar-track">
            <div class="dg-bar-fill" style="width:<?= $slS > 0 ? max(5, round($ptS, 1)) : 0 ?>%;background:<?= $mt['grad'] ?>"></div>
          </div>
          <div class="dg-star-stat">
            <span class="dg-stat-count"><?= $slS ?> lượt</span>
            <span class="dg-stat-pct">(<?= $ptS ?>%)</span>
          </div>
        </a>
      <?php endfor; ?>
    </div>

    <div class="dg-sentiment-footer">
      <span class="dg-sent-chip" style="background:#edf8f0;color:#1e7e34;border:1px solid #c3e6cb">
        😊 Tích cực: <b><?= $soTichCuc ?></b> (<?= $tyLeHaiLong ?>%)
      </span>
      <span class="dg-sent-chip" style="background:#fdf5e8;color:#8a5812;border:1px solid #ead1a7">
        😐 Trung lập: <b><?= $soTrungLap ?></b> (<?= $tongDGAll > 0 ? round($soTrungLap / $tongDGAll * 100, 1) : 0 ?>%)
      </span>
      <span class="dg-sent-chip" style="background:#fdf0ef;color:#a93226;border:1px solid #eebfb9">
        😟 Cần lưu ý: <b><?= $soTieuCuc ?></b> (<?= $tongDGAll > 0 ? round($soTieuCuc / $tongDGAll * 100, 1) : 0 ?>%)
      </span>
    </div>
  </div>
</div>

<form method="get" class="admin-panel order-filter-bar" style="margin-bottom:16px;padding:14px 18px">
  <select name="sao">
    <option value="">Tất cả mức sao</option>
    <?php for ($s = 5; $s >= 1; $s--): ?>
      <option value="<?= $s ?>" <?= $locSao === $s ? 'selected' : '' ?>><?= $s ?> sao (<?= sao($s) ?>)</option>
    <?php endfor; ?>
  </select>
  <select name="traloi">
    <option value="">Tất cả trạng thái phản hồi</option>
    <option value="chua" <?= $locTL === 'chua' ? 'selected' : '' ?>>Chưa phản hồi</option>
    <option value="da" <?= $locTL === 'da' ? 'selected' : '' ?>>Đã phản hồi</option>
  </select>
  <button type="submit" class="btn">Lọc đánh giá</button>
  <?php if ($locSao > 0 || $locTL !== ''): ?><a href="danh-gia.php" class="btn btn-outline">Bỏ lọc</a><?php endif; ?>
</form>

<!-- BỘ MẪU PHẢN HỒI 3 NHÓM (CẢM ƠN - XIN LỖI - HỖ TRỢ) DÀNH CHO QUẢN TRỊ VIÊN -->
<div class="dg-tpl-guide">
  <div class="dg-tpl-card">
    <div class="dg-tpl-card-head">
      <strong>💐 1. Cảm ơn khách hàng</strong>
      <span class="dg-tpl-badge">3 mẫu</span>
    </div>
    <ol class="dg-tpl-list">
      <li><b>Tri ân 5★:</b> Cảm ơn đã tin chọn nước hoa, chúc bạn luôn tự tin &amp; cuốn hút.</li>
      <li><b>Khách thân thiết:</b> Trân trọng đánh giá quý báu, hẹn đồng hành cùng ưu đãi đơn tới.</li>
      <li><b>Hài lòng mùi hương:</b> Rất vui vì mùi hương hợp gu, mong được tiếp tục phục vụ bạn.</li>
    </ol>
  </div>
  <div class="dg-tpl-card">
    <div class="dg-tpl-card-head">
      <strong>🙏 2. Xin lỗi khách hàng</strong>
      <span class="dg-tpl-badge">3 mẫu</span>
    </div>
    <ol class="dg-tpl-list">
      <li><b>Trải nghiệm chưa ưng:</b> Thành thật xin lỗi vì mùi hương/trải nghiệm chưa như kỳ vọng.</li>
      <li><b>Đóng gói / Giao hàng:</b> Rất xin lỗi nếu quá trình vận chuyển gây bất tiện cho bạn.</li>
      <li><b>Xin lỗi &amp; Bù đắp:</b> Tiếp nhận phản hồi nghiêm túc và gửi chính sách hỗ trợ/bù đắp.</li>
    </ol>
  </div>
  <div class="dg-tpl-card">
    <div class="dg-tpl-card-head">
      <strong>🤝 3. Hỗ trợ khách hàng</strong>
      <span class="dg-tpl-badge">2 mẫu</span>
    </div>
    <ol class="dg-tpl-list">
      <li><b>Tư vấn lưu hương:</b> Hướng dẫn mẹo xịt &amp; bảo quản giúp nước hoa bám tỏa tốt nhất.</li>
      <li><b>Hỗ trợ đổi / đơn hàng:</b> Mời liên hệ Hotline/Zalo kèm mã đơn để xử lý nhanh trong ngày.</li>
    </ol>
  </div>
</div>

<div class="table-wrap">
<table>
  <tr><th>Sản phẩm</th><th>Khách hàng</th><th>Đánh giá</th><th>Phản hồi từ cửa hàng</th><th>Thao tác</th></tr>
  <?php foreach ($dsDG as $r): ?>
    <?php
      $chuCai = mb_strtoupper(mb_substr(trim((string)($r['ten_user'] ?? 'K')), 0, 1));
      $tenKhachMau = trim((string)($r['ten_user'] ?? 'bạn'));
      $tenSpMau = trim((string)($r['ten_sp'] ?? 'sản phẩm'));
      $tenShopMau = TEN_SHOP;
      $defaultCat = ((int)($r['so_sao'] ?? 5) <= 3) ? 'xinloi' : 'camon';

      // Nhóm 1: Cảm ơn (3 mẫu)
      $co1 = "Cảm ơn {$tenKhachMau} đã tin tưởng lựa chọn {$tenSpMau} tại {$tenShopMau}! Rất vui vì mùi hương này đã mang lại trải nghiệm ưng ý cho bạn. Chúc bạn luôn tự tin, cuốn hút và hẹn gặp lại bạn ở những mùi hương tiếp theo nhé!";
      $co2 = "Chân thành cảm ơn lời nhận xét quý báu của {$tenKhachMau} dành cho {$tenSpMau}! Sự yêu mến của bạn là động lực lớn nhất của {$tenShopMau}. Shop rất mong tiếp tục được đồng hành cùng bạn với nhiều ưu đãi tri ân trong các đơn hàng tới!";
      $co3 = "Cảm ơn {$tenKhachMau} đã yêu thích {$tenSpMau} tại {$tenShopMau}! Hy vọng hương thơm này sẽ luôn đồng hành cùng bạn trong mọi khoảnh khắc đáng nhớ. Nếu cần gợi ý thêm mùi mới cùng gu, cứ nhắn shop bất cứ lúc nào nhé!";

      // Nhóm 2: Xin lỗi (3 mẫu)
      $xl1 = "{$tenShopMau} thành thật xin lỗi {$tenKhachMau} vì trải nghiệm với {$tenSpMau} chưa được trọn vẹn như kỳ vọng của bạn. Shop xin ghi nhận góp ý chân thành này và rất mong được hỗ trợ bạn tìm giải pháp phù hợp nhất ạ.";
      $xl2 = "{$tenShopMau} rất xin lỗi {$tenKhachMau} về sự bất tiện trong quá trình đóng gói hoặc giao nhận {$tenSpMau}. Shop đã kiểm tra lại quy trình và mong bạn nhắn Hotline/Zalo để đội ngũ hỗ trợ xử lý kịp thời cho bạn nhé!";
      $xl3 = "Chân thành xin lỗi {$tenKhachMau} vì trải nghiệm chưa hài lòng đối với {$tenSpMau}. {$tenShopMau} luôn đặt uy tín lên hàng đầu — mời bạn liên hệ Hotline/Zalo của shop để được hỗ trợ kiểm tra, đổi trả hoặc gửi ưu đãi bù đắp xứng đáng ạ.";

      // Nhóm 3: Hỗ trợ (2 mẫu)
      $ht1 = "Cảm ơn {$tenKhachMau} đã phản hồi về {$tenSpMau}. Để mùi hương bám tỏa lâu hơn (trên 6–8 tiếng), bạn có thể xịt ở điểm mạch ẩm hoặc cổ áo; nếu cần tư vấn chi tiết hơn theo cơ địa da, bạn nhắn Zalo/Hotline {$tenShopMau} hỗ trợ ngay nhé!";
      $ht2 = "Cảm ơn {$tenKhachMau} đã chia sẻ về {$tenSpMau}. Để được kiểm tra tình trạng đơn hàng, hướng dẫn bảo quản hoặc hỗ trợ đổi trả nhanh chóng, bạn vui lòng nhắn Hotline/Zalo của {$tenShopMau} kèm mã đơn để chuyên viên xử lý ngay cho bạn ạ!";
    ?>
    <tr>
      <td style="max-width:190px">
        <a href="../chi-tiet.php?id=<?= $r['product_id'] ?>#danh-gia" target="_blank" style="font-weight:700;text-decoration:none;color:var(--rose-deep)"><?= e($r['ten_sp']) ?> ↗</a>
      </td>
      <td>
        <div class="adm-user-cell">
          <span class="adm-avatar"><?= e($chuCai) ?></span>
          <div>
            <b><?= e($r['ten_user']) ?></b><br>
            <small style="color:var(--muted)"><?= e(date('d/m/Y H:i', strtotime($r['ngay_tao']))) ?></small>
          </div>
        </div>
      </td>
      <td style="max-width:230px">
        <span class="stars"><?= sao($r['so_sao']) ?></span><br>
        <?= $r['noi_dung'] ? nl2br(e($r['noi_dung'])) : '<i style="color:var(--muted)">(Không ghi nhận xét)</i>' ?>
      </td>
      <td style="min-width:460px;vertical-align:middle">
        <form method="post" style="display:flex;gap:10px;align-items:center;margin:0">
          <input type="hidden" name="action" value="reply">
          <input type="hidden" name="id" value="<?= $r['id'] ?>">
          <div style="flex:1;min-width:0">
            <div class="dg-tpl-bar">
              <div class="dg-tpl-cats">
                <span class="dg-tpl-lbl">Loại:</span>
                <button type="button" class="dg-tpl-cat <?= $defaultCat === 'camon' ? 'active' : '' ?>" data-cat="camon">💐 Cảm ơn (3)</button>
                <button type="button" class="dg-tpl-cat <?= $defaultCat === 'xinloi' ? 'active' : '' ?>" data-cat="xinloi">🙏 Xin lỗi (3)</button>
                <button type="button" class="dg-tpl-cat <?= $defaultCat === 'hotro' ? 'active' : '' ?>" data-cat="hotro">🤝 Hỗ trợ (2)</button>
              </div>
              <div class="dg-tpl-subs <?= $defaultCat === 'camon' ? 'is-open' : '' ?>" data-cat-panel="camon">
                <button type="button" class="dg-tpl-btn" data-tpl="<?= e($co1) ?>" title="<?= e($co1) ?>">1. Tri ân 5★</button>
                <button type="button" class="dg-tpl-btn" data-tpl="<?= e($co2) ?>" title="<?= e($co2) ?>">2. Thân thiết</button>
                <button type="button" class="dg-tpl-btn" data-tpl="<?= e($co3) ?>" title="<?= e($co3) ?>">3. Hợp gu mùi</button>
              </div>
              <div class="dg-tpl-subs <?= $defaultCat === 'xinloi' ? 'is-open' : '' ?>" data-cat-panel="xinloi">
                <button type="button" class="dg-tpl-btn" data-tpl="<?= e($xl1) ?>" title="<?= e($xl1) ?>">1. Chưa ưng ý</button>
                <button type="button" class="dg-tpl-btn" data-tpl="<?= e($xl2) ?>" title="<?= e($xl2) ?>">2. Đóng gói/Giao</button>
                <button type="button" class="dg-tpl-btn" data-tpl="<?= e($xl3) ?>" title="<?= e($xl3) ?>">3. Xin lỗi &amp; Bù đắp</button>
              </div>
              <div class="dg-tpl-subs <?= $defaultCat === 'hotro' ? 'is-open' : '' ?>" data-cat-panel="hotro">
                <button type="button" class="dg-tpl-btn" data-tpl="<?= e($ht1) ?>" title="<?= e($ht1) ?>">1. Tư vấn lưu hương</button>
                <button type="button" class="dg-tpl-btn" data-tpl="<?= e($ht2) ?>" title="<?= e($ht2) ?>">2. Hỗ trợ đổi/đơn</button>
              </div>
            </div>
            <textarea name="phan_hoi_admin" rows="4" placeholder="Chọn loại & mẫu phản hồi phía trên hoặc tự nhập nội dung..." style="margin:0;width:100%;min-height:112px;padding:10px 12px;font-size:14px;line-height:1.55;resize:vertical"><?= e($r['phan_hoi_admin'] ?? '') ?></textarea>
          </div>
          <button type="submit" class="btn" style="height:36px;min-width:64px;padding:0 14px;border-radius:10px;display:inline-flex;align-items:center;justify-content:center;font-size:13px;font-weight:600;white-space:nowrap;flex-shrink:0">Gửi</button>
        </form>
      </td>
      <td style="vertical-align:middle;text-align:center;width:90px">
        <form method="post" onsubmit="return confirm('Xóa đánh giá này?')" style="margin:0;display:flex;align-items:center;justify-content:center">
          <input type="hidden" name="action" value="delete">
          <input type="hidden" name="id" value="<?= $r['id'] ?>">
          <button type="submit" class="btn btn-red" style="height:36px;min-width:64px;padding:0 14px;border-radius:10px;display:inline-flex;align-items:center;justify-content:center;font-size:13px;font-weight:600;white-space:nowrap">Xóa</button>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$dsDG): ?><tr><td colspan="5">Không có đánh giá nào phù hợp.</td></tr><?php endif; ?>
</table>
</div>
<script>
document.querySelectorAll('.dg-tpl-cat').forEach(function(catBtn) {
  catBtn.addEventListener('click', function() {
    var bar = catBtn.closest('.dg-tpl-bar');
    if (!bar) return;
    var cat = catBtn.getAttribute('data-cat');
    bar.querySelectorAll('.dg-tpl-cat').forEach(function(b) { b.classList.remove('active'); });
    catBtn.classList.add('active');
    bar.querySelectorAll('.dg-tpl-subs').forEach(function(p) {
      p.classList.toggle('is-open', p.getAttribute('data-cat-panel') === cat);
    });
  });
});

function autoResizeReplyTa(ta) {
  if (!ta) return;
  ta.style.height = 'auto';
  ta.style.height = Math.max(112, ta.scrollHeight + 4) + 'px';
}

document.querySelectorAll('textarea[name="phan_hoi_admin"]').forEach(function(ta) {
  autoResizeReplyTa(ta);
  ta.addEventListener('input', function() { autoResizeReplyTa(ta); });
});

document.querySelectorAll('.dg-tpl-btn').forEach(function(btn) {
  btn.addEventListener('click', function() {
    var form = btn.closest('form');
    if (!form) return;
    var ta = form.querySelector('textarea[name="phan_hoi_admin"]');
    if (!ta) return;
    ta.value = btn.getAttribute('data-tpl') || '';
    autoResizeReplyTa(ta);
    form.querySelectorAll('.dg-tpl-btn').forEach(function(b) { b.classList.remove('active'); });
    btn.classList.add('active');
    ta.focus();
  });
});
</script>
<?php include '../includes/admin-footer.php'; ?>
