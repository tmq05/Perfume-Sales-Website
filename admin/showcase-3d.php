<?php
require '../config/db.php';
yeuCauAdmin();
require_once __DIR__ . '/../includes/showcase3d-data.php';

$title = 'Quản trị - Điều hành Showcase 3D';
$cfgPath = __DIR__ . '/../config/showcase3d.json';
$settingsPath = __DIR__ . '/../config/settings.json';
$themes = getShowcase3DThemes();
$defaults = getDefaultShowcase3DSlides();
$okMsg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['action'] ?? 'save';
    if ($act === 'reset') {
        if (file_exists($cfgPath)) @unlink($cfgPath);
        $okMsg = 'Đã khôi phục toàn bộ 6 tuyệt tác Showcase 3D về mặc định ban đầu!';
    } else {
        $enabled = !empty($_POST['enabled']) ? 1 : 0;
        $tocDoSlider = max(0, min(20000, (int)($_POST['toc_do_slider'] ?? TOC_DO_SLIDER)));
        $cfgSet = file_exists($settingsPath) ? (json_decode((string)file_get_contents($settingsPath), true) ?: []) : [];
        $cfgSet['toc_do_slider'] = $tocDoSlider;
        file_put_contents($settingsPath, json_encode($cfgSet, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));

        $inSlides = $_POST['slides'] ?? [];
        $saveSlides = [];
        foreach ($defaults as $idx => $def) {
            $row = is_array($inSlides[$idx] ?? null) ? $inSlides[$idx] : [];
            $titleVal = trim((string)($row['title'] ?? $def['title']));
            $shortVal = trim((string)($row['short'] ?? $def['short']));
            $thVal = trim((string)($row['theme'] ?? $def['theme']));
            if (!isset($themes[$thVal])) $thVal = $def['theme'];
            $bottleVal = trim((string)($row['bottle'] ?? $def['bottle']));
            if ($bottleVal === '') $bottleVal = $def['bottle'];

            $saveSlides[] = [
                'code' => $def['code'],
                'active' => !empty($row['active']) ? 1 : 0,
                'product_id' => max(0, (int)($row['product_id'] ?? 0)),
                'tag' => trim((string)($row['tag'] ?? $def['tag'])) ?: $def['tag'],
                'short' => $shortVal !== '' ? $shortVal : $def['short'],
                'title' => $titleVal !== '' ? $titleVal : $def['title'],
                'wm' => mb_strtoupper($titleVal !== '' ? $titleVal : $def['wm'], 'UTF-8'),
                'slogan' => trim((string)($row['slogan'] ?? $def['slogan'])),
                'desc' => trim((string)($row['desc'] ?? $def['desc'])),
                'triad' => trim((string)($row['triad'] ?? $def['triad'])),
                'top' => trim((string)($row['top'] ?? $def['top'])),
                'heart' => trim((string)($row['heart'] ?? $def['heart'])),
                'base' => trim((string)($row['base'] ?? $def['base'])),
                'bottle' => $bottleVal,
                'theme' => $thVal,
            ];
        }
        file_put_contents($cfgPath, json_encode(['enabled' => $enabled, 'slides' => $saveSlides], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
        $okMsg = 'Đã lưu cấu hình Showcase 3D thành công! Trang chủ đã được cập nhật ngay.';
    }
}

$scCfg = getShowcase3DConfig();
$curSliderMs = file_exists($settingsPath) ? (int)((json_decode((string)file_get_contents($settingsPath), true) ?: [])['toc_do_slider'] ?? TOC_DO_SLIDER) : (int)TOC_DO_SLIDER;
$dsSP = $pdo->query("SELECT id, ten, thuong_hieu, gia, dung_tich, hinh_anh FROM products WHERE ton_kho > 0 ORDER BY thuong_hieu ASC, ten ASC")->fetchAll(PDO::FETCH_ASSOC);
$dsCutouts = [
    'assets/lux/cut_tomford.png' => 'Mẫu chai 01 — Golden Oud (cut_tomford.png)',
    'assets/lux/cut_delina.png' => 'Mẫu chai 02 — Velvet Rose (cut_delina.png)',
    'assets/lux/cut_eros.png' => 'Mẫu chai 03 — Ocean Blue (cut_eros.png)',
    'assets/lux/cut_kilian.png' => 'Mẫu chai 04 — Cognac Silk (cut_kilian.png)',
    'assets/lux/cut_unisex.png' => 'Mẫu chai 05 — Wild Forest (cut_unisex.png)',
    'assets/lux/cut_roja.png' => 'Mẫu chai 06 — Midnight (cut_roja.png)',
];

include '../includes/admin-header.php';
?>
<div class="panel-head" style="margin-bottom:14px">
  <div>
    <h1 style="margin:0">✨ Điều hành Sân Khấu Nước Hoa 3D (Trang chủ)</h1>
    <small style="color:var(--muted)">Bật/tắt, chỉnh tốc độ chuyển cảnh, thay đổi nội dung mô tả, nốt hương và liên kết trực tiếp chai nước hoa trong kho cho từng slide 01–06.</small>
  </div>
  <div class="report-actions">
    <a class="btn btn-outline" href="../index.php" target="_blank">👁 Xem Trang chủ ↗</a>
    <a class="btn btn-outline" href="cau-hinh.php">⚙ Cấu hình Shop</a>
  </div>
</div>

<?php if ($okMsg): ?><div class="alert alert-ok">✓ <?= e($okMsg) ?></div><?php endif; ?>

<form method="post">
  <input type="hidden" name="action" value="save">
  <div class="admin-panel" style="margin-bottom:18px;display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap">
    <label style="display:inline-flex;align-items:center;gap:10px;font-weight:700;font-size:15px;cursor:pointer;margin:0">
      <input type="checkbox" name="enabled" value="1" <?= $scCfg['enabled'] ? 'checked' : '' ?> style="width:18px;height:18px;margin:0">
      <span>Hiển thị Sân Khấu 3D ở đầu Trang chủ</span>
    </label>
    <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap">
      <label style="margin:0;font-weight:600;font-size:13.5px">🎞️ Tốc độ tự chuyển slide:</label>
      <select name="toc_do_slider" style="margin:0;width:auto;min-width:230px">
        <?php
          $optsMs = [
            0 => '⏸ Tắt tự động chuyển',
            9000 => '🌿 Chậm (9 giây / slide)',
            6000 => '✨ Vừa phải — Mặc định (6 giây)',
            3500 => '⚡ Nhanh (3.5 giây / slide)',
          ];
          if (!isset($optsMs[$curSliderMs])) $optsMs[$curSliderMs] = "Mức hiện tại ({$curSliderMs}ms)";
          foreach ($optsMs as $msVal => $msLbl):
        ?>
          <option value="<?= $msVal ?>" <?= $curSliderMs === (int)$msVal ? 'selected' : '' ?>><?= e($msLbl) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
  </div>

  <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(460px,1fr));gap:16px">
    <?php foreach ($scCfg['slides'] as $idx => $sl): ?>
      <div class="admin-panel" style="margin:0;border-top:4px solid <?= e($sl['accent']) ?>">
        <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:12px;padding-bottom:10px;border-bottom:1px dashed #ead8cf">
          <div style="display:flex;align-items:center;gap:10px">
            <img src="../<?= e($sl['bottle']) ?>" alt="" style="width:42px;height:42px;object-fit:contain;background:#201116;border-radius:10px;padding:4px">
            <div>
              <strong style="font-size:16px;color:var(--rose-deep)">Slide <?= e($sl['code']) ?> — <?= e($sl['title']) ?></strong>
              <div style="font-size:12px;color:var(--muted)"><?= e($sl['tag']) ?></div>
            </div>
          </div>
          <label style="display:inline-flex;align-items:center;gap:6px;font-weight:700;font-size:13px;cursor:pointer;margin:0;padding:4px 10px;border-radius:99px;background:#fdf6f4;border:1px solid #e6cfc9">
            <input type="checkbox" name="slides[<?= $idx ?>][active]" value="1" <?= !empty($sl['active']) ? 'checked' : '' ?> style="width:16px;height:16px;margin:0">
            <span>Hiển thị</span>
          </label>
        </div>

        <label>🧴 Sản phẩm liên kết trong kho (giá, dung tích &amp; nút Thêm vào giỏ)</label>
        <select name="slides[<?= $idx ?>][product_id]">
          <option value="0">-- Tự động ghép theo mặc định (<?= e($sl['brand_q'] . ' · ' . $sl['kw']) ?>) --</option>
          <?php foreach ($dsSP as $sp): ?>
            <option value="<?= (int)$sp['id'] ?>" <?= (int)$sl['product_id'] === (int)$sp['id'] ? 'selected' : '' ?>>
              <?= e($sp['thuong_hieu'] . ' — ' . $sp['ten'] . ' (' . $sp['dung_tich'] . 'ml · ' . money($sp['gia']) . ')') ?>
            </option>
          <?php endforeach; ?>
        </select>

        <div class="cf-grid-2" style="margin-top:10px">
          <div>
            <label>Tiêu đề lớn</label>
            <input type="text" name="slides[<?= $idx ?>][title]" value="<?= e($sl['title']) ?>" required>
          </div>
          <div>
            <label>Tên nút chọn bên phải</label>
            <input type="text" name="slides[<?= $idx ?>][short]" value="<?= e($sl['short']) ?>" required>
          </div>
        </div>

        <div class="cf-grid-2" style="margin-top:10px">
          <div>
            <label>Tag nhỏ phía trên</label>
            <input type="text" name="slides[<?= $idx ?>][tag]" value="<?= e($sl['tag']) ?>">
          </div>
          <div>
            <label>Chủ đề màu nền 3D</label>
            <select name="slides[<?= $idx ?>][theme]">
              <?php foreach ($themes as $thKey => $thInfo): ?>
                <option value="<?= e($thKey) ?>" <?= ($sl['theme'] ?? '') === $thKey ? 'selected' : '' ?>><?= e($thInfo['label']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <label style="margin-top:10px;display:block">Ảnh chai 3D (chọn mẫu tách nền)</label>
        <select name="slides[<?= $idx ?>][bottle]">
          <?php
            $curBottle = $sl['bottle'] ?? '';
            $allBottleOpts = $dsCutouts;
            if ($curBottle !== '' && !isset($allBottleOpts[$curBottle])) {
                $allBottleOpts[$curBottle] = 'Ảnh hiện tại (' . $curBottle . ')';
            }
            foreach ($allBottleOpts as $bPath => $bLabel):
          ?>
            <option value="<?= e($bPath) ?>" <?= $curBottle === $bPath ? 'selected' : '' ?>><?= e($bLabel) ?></option>
          <?php endforeach; ?>
        </select>

        <label style="margin-top:10px;display:block">Slogan nghiêng</label>
        <input type="text" name="slides[<?= $idx ?>][slogan]" value="<?= e($sl['slogan']) ?>">

        <label style="margin-top:10px;display:block">Mô tả ngắn</label>
        <textarea name="slides[<?= $idx ?>][desc]" rows="2" style="font-size:13.5px;line-height:1.45"><?= e($sl['desc']) ?></textarea>

        <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:8px;margin-top:10px">
          <div>
            <label>Hương đầu (TOP)</label>
            <input type="text" name="slides[<?= $idx ?>][top]" value="<?= e($sl['top']) ?>">
          </div>
          <div>
            <label>Hương giữa (HEART)</label>
            <input type="text" name="slides[<?= $idx ?>][heart]" value="<?= e($sl['heart']) ?>">
          </div>
          <div>
            <label>Hương cuối (BASE)</label>
            <input type="text" name="slides[<?= $idx ?>][base]" value="<?= e($sl['base']) ?>">
          </div>
        </div>
        <input type="hidden" name="slides[<?= $idx ?>][triad]" value="<?= e($sl['triad']) ?>">
      </div>
    <?php endforeach; ?>
  </div>

  <div class="admin-panel" style="margin-top:18px;display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap;background:#fdf8f5;border:1.5px solid #e6d2c8">
    <div>
      <strong style="font-size:15.5px;color:var(--rose-deep);display:block">Lưu thay đổi Showcase 3D</strong>
      <small style="color:var(--muted)">Mọi thay đổi về sản phẩm liên kết, chữ hiển thị và tốc độ chuyển slide sẽ áp dụng ngay trên Trang chủ.</small>
    </div>
    <div style="display:flex;gap:10px;flex-wrap:wrap">
      <button type="submit" class="btn btn-lg" style="min-width:250px;padding:13px 28px;font-size:15.5px;font-weight:700;border-radius:12px">💾 Lưu cấu hình Showcase 3D</button>
    </div>
  </div>
</form>

<form method="post" onsubmit="return confirm('Khôi phục toàn bộ 6 slide 3D về mặc định ban đầu?');" style="margin-top:12px;text-align:right">
  <input type="hidden" name="action" value="reset">
  <button type="submit" class="btn btn-outline" style="font-size:13px">↺ Khôi phục mặc định 6 slide 3D</button>
</form>
<?php include '../includes/admin-footer.php'; ?>
