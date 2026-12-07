<?php
require '../config/db.php';
$base = '../';
$title = 'Quản trị - Bài viết';
yeuCauAdmin();

$f = ['id' => 0, 'tieu_de' => '', 'tom_tat' => '', 'noi_dung' => '', 'hinh_anh' => ''];
$loi = '';

if (isset($_GET['sua'])) {
    $st = $pdo->prepare("SELECT * FROM articles WHERE id = ?");
    $st->execute([(int)$_GET['sua']]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    if ($row) $f = $row;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'delete') {
        $pdo->prepare("DELETE FROM articles WHERE id = ?")->execute([(int)$_POST['id']]);
        header('Location: bai-viet.php?ok=xoa');
        exit;
    }

    if ($action === 'save') {
        foreach (['tieu_de', 'tom_tat', 'noi_dung', 'hinh_anh'] as $c) $f[$c] = trim($_POST[$c] ?? '');
        $f['id'] = (int)($_POST['id'] ?? 0);

        if ($f['tieu_de'] === '' || $f['noi_dung'] === '') {
            $loi = 'Vui lòng nhập tiêu đề và nội dung bài viết.';
        } else {
            [$anhMoi, $loiAnh] = uploadAnh($_FILES['anh'] ?? null);
            if ($loiAnh) {
                $loi = $loiAnh;
            } else {
                $hinh = $anhMoi ?? $f['hinh_anh'];
                if ($f['id'] > 0) {
                    $pdo->prepare("UPDATE articles SET tieu_de=?, tom_tat=?, noi_dung=?, hinh_anh=? WHERE id=?")
                        ->execute([$f['tieu_de'], $f['tom_tat'], $f['noi_dung'], $hinh, $f['id']]);
                } else {
                    $pdo->prepare("INSERT INTO articles (tieu_de, tom_tat, noi_dung, hinh_anh) VALUES (?,?,?,?)")
                        ->execute([$f['tieu_de'], $f['tom_tat'], $f['noi_dung'], $hinh]);
                }
                header('Location: bai-viet.php?ok=luu');
                exit;
            }
        }
    }
}

$articles = $pdo->query("SELECT * FROM articles ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);

include '../includes/admin-header.php';
?>
<div class="panel-head" style="margin-bottom:16px">
  <h1 style="margin:0">📝 Quản lý Bài viết Góc tư vấn (<?= count($articles) ?>)</h1>
  <a class="btn" href="#form">+ Đăng bài tư vấn mới</a>
</div>

<?php if (($_GET['ok'] ?? '') === 'luu'): ?><div class="alert alert-ok">✓ Đã lưu bài viết thành công!</div><?php endif; ?>
<?php if (($_GET['ok'] ?? '') === 'xoa'): ?><div class="alert alert-ok">✓ Đã xóa bài viết!</div><?php endif; ?>

<div class="table-wrap">
<table>
  <tr><th>ID</th><th>Ảnh bìa</th><th>Tiêu đề &amp; Tóm tắt</th><th>Ngày đăng</th><th>Thao tác</th></tr>
  <?php foreach ($articles as $a): ?>
    <tr>
      <td><span class="adm-oid">#<?= $a['id'] ?></span></td>
      <td>
        <?php if ($a['hinh_anh']): ?>
          <img src="<?= e(urlAnh($a['hinh_anh'], $base)) ?>" alt="" style="width:76px;height:52px;object-fit:cover;border-radius:8px;border:1px solid var(--line)">
        <?php else: ?>
          <div style="width:76px;height:52px;border-radius:8px;background:var(--blush);display:flex;align-items:center;justify-content:center;font-size:22px">📖</div>
        <?php endif; ?>
      </td>
      <td style="max-width:520px">
        <a href="../bai-viet.php?id=<?= $a['id'] ?>" target="_blank" style="font-weight:700;font-size:15.5px;text-decoration:none"><?= e($a['tieu_de']) ?></a>
        <?php if (!empty($a['tom_tat'])): ?>
          <br><small style="color:var(--muted)"><?= e($a['tom_tat']) ?></small>
        <?php endif; ?>
      </td>
      <td style="white-space:nowrap"><small style="color:var(--muted)"><?= e($a['ngay_tao']) ?></small></td>
      <td style="white-space:nowrap">
        <a class="btn btn-outline" style="padding:6px 12px;font-size:13px" href="../bai-viet.php?id=<?= $a['id'] ?>" target="_blank">Xem</a>
        <a class="btn" style="padding:6px 12px;font-size:13px" href="bai-viet.php?sua=<?= $a['id'] ?>#form">Sửa</a>
        <form method="post" onsubmit="return confirm('Xóa bài viết này?')">
          <input type="hidden" name="action" value="delete">
          <input type="hidden" name="id" value="<?= $a['id'] ?>">
          <button class="btn btn-red" style="padding:6px 12px;font-size:13px" type="submit">Xóa</button>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$articles): ?><tr><td colspan="5">Chưa có bài viết nào.</td></tr><?php endif; ?>
</table>
</div>

<div class="admin-panel" id="form" style="max-width:860px">
  <h2><?= $f['id'] > 0 ? '✏ Chỉnh sửa bài viết #' . $f['id'] : '➕ Soạn bài viết tư vấn mới' ?></h2>
  <?php if ($loi): ?><div class="alert alert-error"><?= e($loi) ?></div><?php endif; ?>

  <form method="post" enctype="multipart/form-data" class="auth-form">
    <input type="hidden" name="action" value="save">
    <input type="hidden" name="id" value="<?= (int)$f['id'] ?>">

    <div class="af-field">
      <label>Tiêu đề bài viết *</label>
      <input type="text" name="tieu_de" value="<?= e($f['tieu_de']) ?>" placeholder="Nhập tiêu đề bài viết..." required>
    </div>

    <div class="af-field">
      <label>Tóm tắt ngắn (hiển thị ngoài danh sách, tối đa 300 ký tự)</label>
      <input type="text" name="tom_tat" maxlength="300" value="<?= e($f['tom_tat']) ?>" placeholder="Mô tả ngắn 1 - 2 câu thu hút người đọc...">
    </div>

    <div class="cf-grid-2">
      <div class="af-field">
        <label>Tải ảnh bìa từ máy tính</label>
        <input type="file" name="anh" accept="image/*">
      </div>
      <div class="af-field">
        <label>Hoặc dán đường dẫn URL ảnh bìa</label>
        <input type="text" name="hinh_anh" value="<?= e($f['hinh_anh']) ?>" placeholder="assets/uploads/...">
      </div>
    </div>

    <?php if ($f['hinh_anh']): ?>
      <p style="margin:0 0 14px"><small>Ảnh bìa hiện tại:</small><br><img src="<?= e(urlAnh($f['hinh_anh'], $base)) ?>" alt="" style="height:90px;border-radius:10px;border:1px solid var(--line)"></p>
    <?php endif; ?>

    <div class="af-field">
      <label>Nội dung bài viết chi tiết (xuống dòng để tách đoạn) *</label>
      <textarea name="noi_dung" rows="10" required placeholder="Nhập nội dung kiến thức / tư vấn nước hoa..."><?= e($f['noi_dung']) ?></textarea>
    </div>

    <div style="display:flex;gap:10px">
      <button class="btn btn-lg" type="submit"><?= $f['id'] > 0 ? '💾 Lưu bài viết' : '🚀 Xuất bản bài viết' ?></button>
      <?php if ($f['id'] > 0): ?><a class="btn btn-lg btn-red" href="bai-viet.php">Hủy sửa</a><?php endif; ?>
    </div>
  </form>
</div>
<?php include '../includes/admin-footer.php'; ?>
