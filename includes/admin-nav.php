<?php
$trangHienTai = basename($_SERVER['SCRIPT_NAME']);
$soDonCho = 0;
$soTinMoi = 0;
$soDgChuaTraLoi = 0;
if (isset($pdo)) {
    try {
        $soDonCho = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE trang_thai = 'Chờ xử lý' OR yeu_cau_tra = 'cho_duyet'")->fetchColumn();
        $soTinMoi = (int)$pdo->query("SELECT COUNT(*) FROM contact_messages WHERE trang_thai = 'moi'")->fetchColumn();
        $soDgChuaTraLoi = (int)$pdo->query("SELECT COUNT(*) FROM reviews WHERE phan_hoi_admin IS NULL OR phan_hoi_admin = ''")->fetchColumn();
    } catch (Exception $e) {}
}
?>
<div class="admin-nav">
  <a href="index.php" class="<?= $trangHienTai === 'index.php' ? 'active' : '' ?>">📊 Thống kê</a>
  <a href="don-hang.php" class="<?= $trangHienTai === 'don-hang.php' ? 'active' : '' ?>">
    📦 Đơn hàng
    <?php if ($soDonCho > 0): ?><span class="nav-badge"><?= $soDonCho ?></span><?php endif; ?>
  </a>
  <a href="san-pham.php" class="<?= $trangHienTai === 'san-pham.php' ? 'active' : '' ?>">🧴 Sản phẩm</a>
  <a href="nha-cung-cap.php" class="<?= $trangHienTai === 'nha-cung-cap.php' ? 'active' : '' ?>">🏭 Nhà cung cấp</a>
  <a href="nhap-kho.php" class="<?= $trangHienTai === 'nhap-kho.php' ? 'active' : '' ?>">📥 Nhập kho</a>
  <a href="khuyen-mai.php" class="<?= $trangHienTai === 'khuyen-mai.php' ? 'active' : '' ?>">⚡ Khuyến mãi</a>
  <a href="ma-giam-gia.php" class="<?= $trangHienTai === 'ma-giam-gia.php' ? 'active' : '' ?>">🎟 Mã giảm giá</a>
  <a href="danh-gia.php" class="<?= $trangHienTai === 'danh-gia.php' ? 'active' : '' ?>">
    ⭐ Đánh giá
    <?php if ($soDgChuaTraLoi > 0): ?><span class="nav-badge"><?= $soDgChuaTraLoi ?></span><?php endif; ?>
  </a>
  <a href="bai-viet.php" class="<?= $trangHienTai === 'bai-viet.php' ? 'active' : '' ?>">📝 Bài viết</a>
  <a href="tin-nhan.php" class="<?= $trangHienTai === 'tin-nhan.php' ? 'active' : '' ?>">
    💌 Tin nhắn tư vấn
    <?php if ($soTinMoi > 0): ?><span class="nav-badge"><?= $soTinMoi ?></span><?php endif; ?>
  </a>
  <a href="nguoi-dung.php" class="<?= $trangHienTai === 'nguoi-dung.php' ? 'active' : '' ?>">👥 Người dùng</a>
  <a href="bao-mat.php" class="<?= $trangHienTai === 'bao-mat.php' ? 'active' : '' ?>">🛡️ Bảo mật</a>
  <a href="cau-hinh.php" class="<?= $trangHienTai === 'cau-hinh.php' ? 'active' : '' ?>">⚙ Cấu hình Shop</a>
  <a href="showcase-3d.php" class="<?= $trangHienTai === 'showcase-3d.php' ? 'active' : '' ?>">✨ Showcase 3D</a>
  <a href="doi-mat-khau.php" class="<?= $trangHienTai === 'doi-mat-khau.php' ? 'active' : '' ?>">🔐 Đổi mật khẩu</a>
</div>
<?php if ($trangHienTai !== 'index.php'): ?>
  <p style="margin:0 0 14px"><a class="btn-back" href="index.php">&larr; Quay lại Thống kê</a></p>
<?php endif; ?>
