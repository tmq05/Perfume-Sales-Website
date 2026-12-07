<?php
require '../config/db.php';
$base = '../';
$title = 'Quản trị - Cấu hình cửa hàng';
yeuCauAdmin();

$loi = '';
$ok = (($_GET['ok'] ?? '') === '1');

$dsNganHang = [
    'MB' => 'MB Bank (Quân Đội)',
    'VCB' => 'Vietcombank',
    'TCB' => 'Techcombank',
    'ACB' => 'ACB (Á Châu)',
    'BIDV' => 'BIDV',
    'CTG' => 'VietinBank',
    'VPB' => 'VPBank',
    'TPB' => 'TPBank',
    'MSB' => 'MSB (Hàng Hải)',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'ten_shop' => trim($_POST['ten_shop'] ?? TEN_SHOP),
        'tieu_de_phu' => trim($_POST['tieu_de_phu'] ?? TIEU_DE_PHU),
        'slogan' => trim($_POST['slogan'] ?? SLOGAN),
        'sdt' => trim($_POST['sdt'] ?? SDT),
        'zalo' => trim($_POST['zalo'] ?? implode(', ', ZALO)),
        'email' => trim($_POST['email'] ?? EMAIL),
        'dia_chi' => trim($_POST['dia_chi'] ?? DIA_CHI),
        'so_ngay_doi_tra' => max(1, (int)($_POST['so_ngay_doi_tra'] ?? SO_NGAY_DOI_TRA)),
        'phi_ship_ha_noi' => max(0, (int)($_POST['phi_ship_ha_noi'] ?? PHI_SHIP_HA_NOI)),
        'phi_ship_tinh_khac' => max(0, (int)($_POST['phi_ship_tinh_khac'] ?? PHI_SHIP_TINH_KHAC)),
        'mien_phi_ship_tu' => max(0, (int)($_POST['mien_phi_ship_tu'] ?? MIEN_PHI_SHIP_TU)),
        'qua_tang_tu' => max(0, (int)($_POST['qua_tang_tu'] ?? QUA_TANG_TU)),
        'phi_goi_qua' => max(0, (int)($_POST['phi_goi_qua'] ?? PHI_GOI_QUA)),
        'toc_do_thuong_hieu' => max(5, min(120, (int)($_POST['toc_do_thuong_hieu'] ?? TOC_DO_THUONG_HIEU))),
        'toc_do_slider' => max(0, min(20000, (int)($_POST['toc_do_slider'] ?? TOC_DO_SLIDER))),
        'bat_chatbot' => isset($_POST['bat_chatbot']) ? (int)$_POST['bat_chatbot'] : BAT_CHATBOT,
        'toc_do_intro_auth' => isset($_POST['toc_do_intro_auth']) ? max(0, min(200, (int)$_POST['toc_do_intro_auth'])) : TOC_DO_INTRO_AUTH,
        'chu_intro_dang_nhap' => trim($_POST['chu_intro_dang_nhap'] ?? '') !== '' ? trim($_POST['chu_intro_dang_nhap']) : CHU_INTRO_DANG_NHAP,
        'chu_intro_dang_ky' => trim($_POST['chu_intro_dang_ky'] ?? '') !== '' ? trim($_POST['chu_intro_dang_ky']) : CHU_INTRO_DANG_KY,
        'ngan_hang_ma' => strtoupper(trim($_POST['ngan_hang_ma'] ?? NGAN_HANG_MA)),
        'ngan_hang_ten' => trim($_POST['ngan_hang_ten'] ?? NGAN_HANG_TEN),
        'so_tai_khoan' => trim($_POST['so_tai_khoan'] ?? SO_TAI_KHOAN),
        'chu_tai_khoan' => trim($_POST['chu_tai_khoan'] ?? CHU_TAI_KHOAN),
    ];

    if ($data['ten_shop'] === '' || $data['sdt'] === '') {
        $loi = 'Tên cửa hàng và Số điện thoại Hotline không được để trống.';
    } else {
        // Lưu vào bảng settings trong CSDL
        $stUp = $pdo->prepare("INSERT INTO settings (khoa, gia_tri) VALUES (?, ?) ON DUPLICATE KEY UPDATE gia_tri = VALUES(gia_tri)");
        foreach ($data as $k => $v) {
            $stUp->execute([$k, (string)$v]);
        }
        // Đồng bộ ra config/settings.json để toàn website nhận ngay
        file_put_contents(__DIR__ . '/../config/settings.json', json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
        header('Location: cau-hinh.php?ok=1');
        exit;
    }
}

include '../includes/admin-header.php';
?>
<div class="panel-head" style="margin-bottom:16px">
  <h1 style="margin:0">⚙ Cấu hình cửa hàng &amp; Sao lưu CSDL</h1>
  <div class="report-actions">
    <a class="btn" href="sao-luu.php">💾 Tải bản sao lưu Database (.sql)</a>
  </div>
</div>

<?php if ($ok): ?><div class="alert alert-ok">✓ Đã lưu cấu hình thành công! Mọi trang trên website đã được cập nhật ngay lập tức.</div><?php endif; ?>
<?php if ($loi): ?><div class="alert alert-error"><?= e($loi) ?></div><?php endif; ?>

<form method="post" class="admin-grid-2" style="align-items:start">
  <div>
    <div class="admin-panel">
      <h2>1. Thông tin thương hiệu &amp; Liên hệ</h2>
    <label>Tên cửa hàng *</label>
    <input type="text" name="ten_shop" value="<?= e(TEN_SHOP) ?>" required>

    <label style="margin-top:10px;display:block">Tiêu đề phụ</label>
    <input type="text" name="tieu_de_phu" value="<?= e(TIEU_DE_PHU) ?>">

    <label style="margin-top:10px;display:block">Slogan cửa hàng</label>
    <input type="text" name="slogan" value="<?= e(SLOGAN) ?>">

    <div class="cf-grid-2" style="margin-top:10px">
      <div>
        <label>Số điện thoại Hotline *</label>
        <input type="text" name="sdt" value="<?= e(SDT) ?>" required>
      </div>
      <div>
        <label>Số Zalo (cách nhau dấu phẩy)</label>
        <input type="text" name="zalo" value="<?= e(implode(', ', ZALO)) ?>">
      </div>
    </div>

    <label style="margin-top:10px;display:block">Email liên hệ</label>
    <input type="email" name="email" value="<?= e(EMAIL) ?>">

      <label style="margin-top:10px;display:block">Địa chỉ cửa hàng</label>
      <input type="text" name="dia_chi" value="<?= e(DIA_CHI) ?>">
    </div>

    <div class="admin-panel">
      <h2>5. Giao diện &amp; Hiệu ứng trang chủ</h2>
      <label>✨ Tốc độ chạy dải “Thương hiệu tinh tuyển”</label>
      <select name="toc_do_thuong_hieu">
        <?php
          $dsTocDoTH = [
            80 => '🐢 Rất chậm (80 giây / vòng)',
            60 => '🌿 Chậm nhẹ nhàng (60 giây / vòng)',
            42 => '✨ Vừa phải — Mặc định (42 giây / vòng)',
            24 => '⚡ Nhanh (24 giây / vòng)',
            14 => '🚀 Rất nhanh (14 giây / vòng)',
          ];
          $curTD = (int)TOC_DO_THUONG_HIEU;
          if (!isset($dsTocDoTH[$curTD])) $dsTocDoTH[$curTD] = "Mức hiện tại ({$curTD} giây / vòng)";
          foreach ($dsTocDoTH as $val => $lbl):
        ?>
          <option value="<?= $val ?>" <?= $curTD === (int)$val ? 'selected' : '' ?>><?= e($lbl) ?></option>
        <?php endforeach; ?>
      </select>

      <div class="cf-grid-2" style="margin-top:12px">
        <div>
          <label>🎞️ Tốc độ chuyển Banner 3D</label>
          <select name="toc_do_slider">
            <?php
              $dsTocDoSlide = [
                0 => '⏸ Tắt tự động chuyển',
                9000 => '🌿 Chậm (9 giây / slide)',
                6000 => '✨ Vừa phải — Mặc định (6 giây)',
                3500 => '⚡ Nhanh (3.5 giây / slide)',
              ];
              $curSlide = (int)TOC_DO_SLIDER;
              if (!isset($dsTocDoSlide[$curSlide])) $dsTocDoSlide[$curSlide] = "Mức hiện tại ({$curSlide}ms)";
              foreach ($dsTocDoSlide as $val => $lbl):
            ?>
              <option value="<?= $val ?>" <?= $curSlide === (int)$val ? 'selected' : '' ?>><?= e($lbl) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div>
          <label>💬 Trợ lý Mùi hương AI (Chatbot)</label>
          <select name="bat_chatbot">
            <option value="1" <?= (int)BAT_CHATBOT === 1 ? 'selected' : '' ?>>✅ Bật hiển thị trên web</option>
            <option value="0" <?= (int)BAT_CHATBOT === 0 ? 'selected' : '' ?>>🚫 Tạm ẩn Chatbot</option>
          </select>
        </div>
      </div>
      <div style="margin-top:12px;padding-top:12px;border-top:1px dashed #ead8cf;display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap">
        <small style="color:var(--muted)">Chỉnh sửa nội dung 6 chai, nốt hương, ảnh 3D và sản phẩm liên kết:</small>
        <a href="showcase-3d.php" class="btn btn-outline" style="font-size:13px;padding:6px 14px">✨ Điều hành Showcase 3D &rarr;</a>
      </div>
    </div>

    <div class="admin-panel">
      <h2>6. Hiệu ứng &amp; Câu chữ Đăng nhập / Đăng ký</h2>
      <label>⚡ Tốc độ chạy hiệu ứng &amp; hiện chữ mở màn</label>
      <select name="toc_do_intro_auth">
        <?php
          $dsTocDoIntro = [
            0 => '🚫 Tắt hiệu ứng mở màn (Vào thẳng form)',
            140 => '🌿 Chậm rãi, sâu lắng (~10 giây)',
            100 => '✨ Vừa phải — Mặc định (~7.4 giây)',
            60 => '⚡ Nhanh (~4.4 giây)',
            40 => '🚀 Rất nhanh (~3.0 giây)',
            25 => '💨 Siêu nhanh (~1.8 giây)',
          ];
          $curIntro = (int)TOC_DO_INTRO_AUTH;
          if (!isset($dsTocDoIntro[$curIntro])) $dsTocDoIntro[$curIntro] = "Mức hiện tại ({$curIntro}%)";
          foreach ($dsTocDoIntro as $val => $lbl):
        ?>
          <option value="<?= $val ?>" <?= $curIntro === (int)$val ? 'selected' : '' ?>><?= e($lbl) ?></option>
        <?php endforeach; ?>
      </select>

      <label style="margin-top:12px;display:block">✍️ Câu chữ màn hình Đăng nhập</label>
      <textarea name="chu_intro_dang_nhap" rows="2" style="font-size:13.5px;line-height:1.5"><?= e(CHU_INTRO_DANG_NHAP) ?></textarea>

      <label style="margin-top:10px;display:block">✍️ Câu chữ màn hình Đăng ký</label>
      <textarea name="chu_intro_dang_ky" rows="2" style="font-size:13.5px;line-height:1.5"><?= e(CHU_INTRO_DANG_KY) ?></textarea>
    </div>
  </div>

  <div>
    <div class="admin-panel">
      <h2>2. Chính sách Vận chuyển &amp; Đổi trả</h2>
      <div class="cf-grid-2">
        <div>
          <label>Phí ship Hà Nội (đ)</label>
          <input type="number" name="phi_ship_ha_noi" min="0" step="1000" value="<?= (int)PHI_SHIP_HA_NOI ?>">
          <small style="display:block;margin-top:4px;color:var(--muted)">Mặc định <b>0đ</b> (miễn phí ship hoàn toàn trong Hà Nội).</small>
        </div>
        <div>
          <label>Phí ship Tỉnh khác (đ)</label>
          <input type="number" name="phi_ship_tinh_khac" min="0" step="1000" value="<?= (int)PHI_SHIP_TINH_KHAC ?>">
        </div>
      </div>
      <div class="cf-grid-2" style="margin-top:10px">
        <div>
          <label>Miễn phí vận chuyển từ (đ)</label>
          <input type="number" name="mien_phi_ship_tu" min="0" step="50000" value="<?= (int)MIEN_PHI_SHIP_TU ?>">
        </div>
        <div>
          <label>Số ngày hỗ trợ đổi trả</label>
          <input type="number" name="so_ngay_doi_tra" min="1" max="90" value="<?= (int)SO_NGAY_DOI_TRA ?>">
        </div>
      </div>
    </div>

    <div class="admin-panel">
      <h2>3. Chính sách Quà tặng (Hộp quà lụa &amp; Thiệp viết tay)</h2>
      <div class="cf-grid-2">
        <div>
          <label>🎁 Hạn mức tặng miễn phí từ (đ)</label>
          <input type="number" name="qua_tang_tu" min="0" step="100000" value="<?= (int)QUA_TANG_TU ?>">
          <small style="display:block;margin-top:5px;color:var(--muted)">Đơn đạt từ mức này được tặng miễn phí hộp quà &amp; thiệp (nhập <b>0</b> để tặng mọi đơn).</small>
        </div>
        <div>
          <label>🎀 Giá mua thêm hộp quà &amp; thiệp (đ)</label>
          <input type="number" name="phi_goi_qua" min="0" step="1000" value="<?= (int)PHI_GOI_QUA ?>">
          <small style="display:block;margin-top:5px;color:var(--muted)">Áp dụng khi đơn chưa đạt hạn mức miễn phí nhưng khách chọn mua thêm (mặc định 88.000đ).</small>
        </div>
      </div>
    </div>

    <div class="admin-panel">
      <h2>4. Tài khoản Ngân hàng nhận chuyển khoản (VietQR)</h2>
      <div class="cf-grid-2">
        <div>
          <label>Mã ngân hàng (VietQR)</label>
          <select name="ngan_hang_ma">
            <?php foreach ($dsNganHang as $ma => $tenNH): ?>
              <option value="<?= e($ma) ?>" <?= $ma === NGAN_HANG_MA ? 'selected' : '' ?>><?= e($ma . ' - ' . $tenNH) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div>
          <label>Tên ngân hàng hiển thị</label>
          <input type="text" name="ngan_hang_ten" value="<?= e(NGAN_HANG_TEN) ?>">
        </div>
      </div>
      <div class="cf-grid-2" style="margin-top:10px">
        <div>
          <label>Số tài khoản</label>
          <input type="text" name="so_tai_khoan" value="<?= e(SO_TAI_KHOAN) ?>">
        </div>
        <div>
          <label>Tên chủ tài khoản</label>
          <input type="text" name="chu_tai_khoan" value="<?= e(CHU_TAI_KHOAN) ?>">
        </div>
      </div>
    </div>

    <div class="admin-panel" style="display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap;background:#fdf8f5;border:1.5px solid #e6d2c8">
      <div>
        <strong style="font-size:15.5px;color:var(--rose-deep);display:block">Hoàn tất &amp; Áp dụng thay đổi</strong>
        <small style="color:var(--muted);font-size:13px">Lưu toàn bộ thông tin cửa hàng, vận chuyển, quà tặng và tài khoản ngân hàng.</small>
      </div>
      <button type="submit" class="btn btn-lg" style="min-width:290px;padding:15px 34px;font-size:16.5px;font-weight:700;border-radius:14px;display:inline-flex;align-items:center;justify-content:center;gap:8px;box-shadow:0 8px 20px rgba(107,41,43,0.22)">💾 Lưu toàn bộ cấu hình</button>
    </div>
  </div>
</form>
<?php include '../includes/admin-footer.php'; ?>
