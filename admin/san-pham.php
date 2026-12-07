<?php
require '../config/db.php';
$base = '../';
$title = 'Quản trị - Sản phẩm';
yeuCauAdmin();

$cols = ['ten', 'thuong_hieu', 'gia', 'dung_tich', 'nhom_huong', 'huong_dau', 'huong_giua', 'huong_cuoi', 'mo_ta', 'hinh_anh', 'gia_cu', 'ton_kho', 'gioi_tinh', 'uu_dai_hoang_gia', 'supplier_id'];
$f = array_fill_keys($cols, '');
$f['ton_kho'] = 50;
$f['gioi_tinh'] = 'unisex';
$f['uu_dai_hoang_gia'] = 0;
$f['supplier_id'] = '';
$f['id'] = 0;
$loi = '';
$tenGT = ['nam' => 'Nam', 'nu' => 'Nữ', 'unisex' => 'Unisex'];
$dsNCC = $pdo->query("SELECT id, ma_ncc, ten FROM suppliers ORDER BY ten ASC")->fetchAll(PDO::FETCH_ASSOC);
$mapNCC = [];
foreach ($dsNCC as $nccRow) $mapNCC[(int)$nccRow['id']] = $nccRow['ten'];

if (isset($_GET['sua'])) {
    $st = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $st->execute([(int)$_GET['sua']]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    if ($row) $f = $row;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $backQs = $_POST['back_qs'] ?? '';
    $redirectUrl = 'san-pham.php' . ($backQs !== '' ? '?' . ltrim($backQs, '?') : '');

    if ($action === 'quick_edit') {
        $pid = (int)($_POST['id'] ?? 0);
        $giaMoi = max(0, (int)($_POST['gia'] ?? 0));
        $tonMoi = max(0, (int)($_POST['ton_kho'] ?? 0));
        $gtMoi = $_POST['gioi_tinh'] ?? 'unisex';
        if ($pid > 0 && isset($tenGT[$gtMoi])) {
            $pdo->prepare("UPDATE products SET gia = ?, ton_kho = ?, gioi_tinh = ? WHERE id = ?")
                ->execute([$giaMoi, $tonMoi, $gtMoi, $pid]);
            $_SESSION['sp_msg'] = "Đã cập nhật nhanh sản phẩm #{$pid}!";
        }
        header('Location: ' . $redirectUrl);
        exit;
    }

    if ($action === 'toggle_hoang_gia') {
        $pid = (int)($_POST['id'] ?? 0);
        if ($pid > 0) {
            $pdo->prepare("UPDATE products SET uu_dai_hoang_gia = 1 - COALESCE(uu_dai_hoang_gia, 0) WHERE id = ?")->execute([$pid]);
            $_SESSION['sp_msg'] = "Đã cập nhật trạng thái Ưu Đãi Đêm Hoàng Gia cho sản phẩm #{$pid}!";
        }
        header('Location: ' . $redirectUrl);
        exit;
    }

    if ($action === 'bulk') {
        $ids = array_values(array_filter(array_map('intval', $_POST['ids'] ?? [])));
        $bulkType = $_POST['bulk_type'] ?? '';
        if ($ids) {
            $in = implode(',', array_fill(0, count($ids), '?'));
            if ($bulkType === 'nhap_20') {
                $pdo->prepare("UPDATE products SET ton_kho = ton_kho + 20 WHERE id IN ($in)")->execute($ids);
                $_SESSION['sp_msg'] = 'Đã cộng thêm +20 tồn kho cho ' . count($ids) . ' sản phẩm đã chọn!';
            } elseif ($bulkType === 'ghim_hg') {
                $pdo->prepare("UPDATE products SET uu_dai_hoang_gia = 1 WHERE id IN ($in)")->execute($ids);
                $_SESSION['sp_msg'] = 'Đã ghim ' . count($ids) . ' sản phẩm lên mục Ưu Đãi Đêm Hoàng Gia!';
            } elseif ($bulkType === 'bo_ghim_hg') {
                $pdo->prepare("UPDATE products SET uu_dai_hoang_gia = 0 WHERE id IN ($in)")->execute($ids);
                $_SESSION['sp_msg'] = 'Đã gỡ ' . count($ids) . ' sản phẩm khỏi mục Ưu Đãi Đêm Hoàng Gia!';
            } elseif ($bulkType === 'xoa') {
                $pdo->prepare("DELETE FROM products WHERE id IN ($in)")->execute($ids);
                $_SESSION['sp_msg'] = 'Đã xóa ' . count($ids) . ' sản phẩm đã chọn!';
            }
        }
        header('Location: ' . $redirectUrl);
        exit;
    }

    if ($action === 'delete') {
        $pdo->prepare("DELETE FROM products WHERE id = ?")->execute([(int)$_POST['id']]);
        $_SESSION['sp_msg'] = 'Đã xóa sản phẩm!';
        header('Location: ' . $redirectUrl);
        exit;
    }

    if ($action === 'save') {
        foreach ($cols as $c) $f[$c] = trim($_POST[$c] ?? '');
        $f['id'] = (int)($_POST['id'] ?? 0);
        $giaCu = ($f['gia_cu'] === '') ? null : (int)$f['gia_cu'];

        if ($f['ten'] === '' || $f['thuong_hieu'] === '' || $f['nhom_huong'] === '') {
            $loi = 'Vui lòng nhập tên, thương hiệu và nhóm hương.';
        } elseif ((int)$f['gia'] < 0 || (int)$f['dung_tich'] <= 0) {
            $loi = 'Giá phải từ 0 trở lên và dung tích phải lớn hơn 0.';
        } elseif ($f['ton_kho'] === '' || (int)$f['ton_kho'] < 0) {
            $loi = 'Tồn kho phải từ 0 trở lên.';
        } elseif ($giaCu !== null && $giaCu <= (int)$f['gia']) {
            $loi = 'Giá cũ phải lớn hơn giá bán (hoặc để trống nếu không giảm giá).';
        } elseif (!isset($tenGT[$f['gioi_tinh']])) {
            $loi = 'Giới tính không hợp lệ.';
        } else {
            [$anhMoi, $loiAnh] = uploadAnh($_FILES['anh'] ?? null);
            if ($loiAnh) {
                $loi = $loiAnh;
            } else {
                $hinh = $anhMoi ?? $f['hinh_anh'];
                $uuDaiHG = !empty($_POST['uu_dai_hoang_gia']) ? 1 : 0;
                $supplierId = (int)($f['supplier_id'] ?? 0);
                $supplierId = $supplierId > 0 ? $supplierId : null;
                $data = [$f['ten'], $f['thuong_hieu'], (int)$f['gia'], (int)$f['dung_tich'], $f['nhom_huong'],
                         $f['huong_dau'], $f['huong_giua'], $f['huong_cuoi'], $f['mo_ta'], $hinh, $giaCu, (int)$f['ton_kho'], $f['gioi_tinh'], $uuDaiHG, $supplierId];
                if ($f['id'] > 0) {
                    $data[] = $f['id'];
                    $pdo->prepare("UPDATE products SET ten=?, thuong_hieu=?, gia=?, dung_tich=?, nhom_huong=?, huong_dau=?, huong_giua=?, huong_cuoi=?, mo_ta=?, hinh_anh=?, gia_cu=?, ton_kho=?, gioi_tinh=?, uu_dai_hoang_gia=?, supplier_id=? WHERE id=?")->execute($data);
                    $_SESSION['sp_msg'] = 'Đã lưu thay đổi sản phẩm #' . $f['id'] . '!';
                } else {
                    $pdo->prepare("INSERT INTO products (ten, thuong_hieu, gia, dung_tich, nhom_huong, huong_dau, huong_giua, huong_cuoi, mo_ta, hinh_anh, gia_cu, ton_kho, gioi_tinh, uu_dai_hoang_gia, supplier_id) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)")->execute($data);
                    $_SESSION['sp_msg'] = 'Đã thêm sản phẩm mới thành công!';
                }
                header('Location: san-pham.php');
                exit;
            }
        }
    }
}

$spMsg = $_SESSION['sp_msg'] ?? '';
unset($_SESSION['sp_msg']);

// Bộ lọc & phân trang sản phẩm
$q = getStr('q');
$locTH = getStr('thuonghieu');
$locGT = getStr('gioitinh');
$locKho = getStr('kho');
$perPage = 15;

$where = ['1=1'];
$params = [];
if ($q !== '') {
    $qId = ltrim($q, '#');
    $where[] = "(CAST(id AS CHAR) = ? OR ten LIKE ? OR thuong_hieu LIKE ? OR nhom_huong LIKE ?)";
    $params = array_merge($params, [$qId, "%$q%", "%$q%", "%$q%"]);
}
if ($locTH !== '') {
    $where[] = "thuong_hieu = ?";
    $params[] = $locTH;
}
if (isset($tenGT[$locGT])) {
    $where[] = "gioi_tinh = ?";
    $params[] = $locGT;
}
if ($locKho === 'het') $where[] = "ton_kho <= 0";
elseif ($locKho === 'sap_het') $where[] = "ton_kho BETWEEN 1 AND 5";
elseif ($locKho === 'con') $where[] = "ton_kho > 5";
elseif ($locKho === 'sale') $where[] = "gia_cu IS NOT NULL AND gia_cu > gia";
elseif ($locKho === 'hoang_gia') $where[] = "uu_dai_hoang_gia = 1";

$whereSql = implode(' AND ', $where);
$stCnt = $pdo->prepare("SELECT COUNT(*) FROM products WHERE $whereSql");
$stCnt->execute($params);
$tongSP = (int)$stCnt->fetchColumn();
$soTrang = max(1, (int)ceil($tongSP / $perPage));
$trang = min(max(1, (int)(getStr('trang') ?: 1)), $soTrang);
$offset = ($trang - 1) * $perPage;

$stList = $pdo->prepare("SELECT * FROM products WHERE $whereSql ORDER BY id DESC LIMIT $perPage OFFSET $offset");
$stList->execute($params);
$products = $stList->fetchAll(PDO::FETCH_ASSOC);

$dsTH = $pdo->query("SELECT DISTINCT thuong_hieu FROM products ORDER BY thuong_hieu")->fetchAll(PDO::FETCH_COLUMN);
$curQs = http_build_query(array_filter(['q' => $q, 'thuonghieu' => $locTH, 'gioitinh' => $locGT, 'kho' => $locKho, 'trang' => $trang]));

$tkAll = (int)$pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
$tkCon = (int)$pdo->query("SELECT COUNT(*) FROM products WHERE ton_kho > 5")->fetchColumn();
$tkSapHet = (int)$pdo->query("SELECT COUNT(*) FROM products WHERE ton_kho BETWEEN 1 AND 5")->fetchColumn();
$tkHet = (int)$pdo->query("SELECT COUNT(*) FROM products WHERE ton_kho <= 0")->fetchColumn();
$tkSale = (int)$pdo->query("SELECT COUNT(*) FROM products WHERE gia_cu IS NOT NULL AND gia_cu > gia")->fetchColumn();
$tkHoangGia = (int)$pdo->query("SELECT COUNT(*) FROM products WHERE uu_dai_hoang_gia = 1")->fetchColumn();

include '../includes/admin-header.php';
?>
<div class="panel-head" style="margin-bottom:16px">
  <h1 style="margin:0">🧴 Quản lý sản phẩm (<?= $tongSP ?>)</h1>
  <div class="report-actions">
    <a class="btn" href="#form">+ Thêm sản phẩm mới</a>
    <a class="btn btn-outline" href="xuat-bao-cao.php?loai=ton-kho">⬇ Xuất Excel Tồn kho</a>
  </div>
</div>

<!-- Thanh thẻ lọc nhanh theo tình trạng kho & Ưu đãi Hoàng Gia -->
<div class="adm-mini-stats" style="grid-template-columns:repeat(6,minmax(0,1fr))">
  <a href="san-pham.php" class="ams-card <?= $locKho === '' ? 'active' : '' ?>">
    <small>Tất cả sản phẩm</small><strong><?= $tkAll ?></strong>
  </a>
  <a href="san-pham.php?kho=con" class="ams-card ams-green <?= $locKho === 'con' ? 'active' : '' ?>">
    <small>Còn dồi dào (&gt;5)</small><strong><?= $tkCon ?></strong>
  </a>
  <a href="san-pham.php?kho=sap_het" class="ams-card ams-amber <?= $locKho === 'sap_het' ? 'active' : '' ?>">
    <small>Sắp hết (1 – 5)</small><strong><?= $tkSapHet ?></strong>
  </a>
  <a href="san-pham.php?kho=het" class="ams-card ams-red <?= $locKho === 'het' ? 'active' : '' ?>">
    <small>Hết hàng (0)</small><strong><?= $tkHet ?></strong>
  </a>
  <a href="san-pham.php?kho=sale" class="ams-card ams-rose <?= $locKho === 'sale' ? 'active' : '' ?>">
    <small>Đang giảm giá</small><strong><?= $tkSale ?></strong>
  </a>
  <a href="san-pham.php?kho=hoang_gia" class="ams-card ams-gold <?= $locKho === 'hoang_gia' ? 'active' : '' ?>">
    <small>👑 Ưu đãi Hoàng Gia</small><strong><?= $tkHoangGia ?></strong>
  </a>
</div>

<?php if ($spMsg): ?><div class="alert alert-ok"><?= e($spMsg) ?></div><?php endif; ?>

<!-- Thanh tìm kiếm & lọc sản phẩm -->
<form method="get" class="admin-panel order-filter-bar" style="margin-bottom:16px;padding:14px 18px">
  <input type="text" name="q" placeholder="Tìm tên nước hoa, #ID, nhóm hương..." value="<?= e($q) ?>">
  <select name="thuonghieu">
    <option value="">Tất cả thương hiệu</option>
    <?php foreach ($dsTH as $th): ?>
      <option value="<?= e($th) ?>" <?= $th === $locTH ? 'selected' : '' ?>><?= e($th) ?></option>
    <?php endforeach; ?>
  </select>
  <select name="gioitinh">
    <option value="">Tất cả giới tính</option>
    <?php foreach ($tenGT as $k => $ten): ?>
      <option value="<?= $k ?>" <?= $k === $locGT ? 'selected' : '' ?>><?= e($ten) ?></option>
    <?php endforeach; ?>
  </select>
  <select name="kho">
    <option value="">Tất cả tình trạng</option>
    <option value="con" <?= $locKho === 'con' ? 'selected' : '' ?>>Còn hàng (&gt; 5)</option>
    <option value="sap_het" <?= $locKho === 'sap_het' ? 'selected' : '' ?>>Sắp hết (1 - 5)</option>
    <option value="het" <?= $locKho === 'het' ? 'selected' : '' ?>>Hết hàng (0)</option>
    <option value="sale" <?= $locKho === 'sale' ? 'selected' : '' ?>>Đang giảm giá</option>
    <option value="hoang_gia" <?= $locKho === 'hoang_gia' ? 'selected' : '' ?>>👑 Đang ghim Ưu đãi Hoàng Gia</option>
  </select>
  <button type="submit" class="btn">Lọc</button>
  <?php if ($q !== '' || $locTH !== '' || $locGT !== '' || $locKho !== ''): ?>
    <a href="san-pham.php" class="btn btn-outline">Bỏ lọc</a>
  <?php endif; ?>
</form>

<!-- Thanh thao tác hàng loạt -->
<form id="bulkForm" method="post" style="margin-bottom:10px;display:flex;gap:8px;align-items:center;flex-wrap:wrap">
  <input type="hidden" name="action" value="bulk">
  <input type="hidden" name="back_qs" value="<?= e($curQs) ?>">
  <select name="bulk_type" required style="width:auto">
    <option value="">-- Thao tác với mục đã chọn --</option>
    <option value="ghim_hg">👑 Ghim lên Ưu Đãi Đêm Hoàng Gia</option>
    <option value="bo_ghim_hg">Bỏ ghim Ưu Đãi Đêm Hoàng Gia</option>
    <option value="nhap_20">+ Cộng thêm 20 tồn kho</option>
    <option value="xoa">🗑 Xóa các sản phẩm đã chọn</option>
  </select>
  <button type="submit" class="btn btn-outline" onclick="return confirm('Thực hiện thao tác hàng loạt với các sản phẩm đã chọn?');">Áp dụng</button>
</form>

<div class="table-wrap">
<table>
  <tr>
    <th style="width:36px"><input type="checkbox" id="chkAll" title="Chọn tất cả"></th>
    <th>ID</th>
    <th>Ảnh</th>
    <th>Tên &amp; Nhóm hương</th>
    <th>Thương hiệu</th>
    <th>Dung tích</th>
    <th>Sửa nhanh (Giới tính · Giá bán · Tồn kho)</th>
    <th>Thao tác</th>
  </tr>
  <?php foreach ($products as $p): ?>
    <tr>
      <td><input type="checkbox" name="ids[]" value="<?= $p['id'] ?>" form="bulkForm" class="row-chk"></td>
      <td>#<?= $p['id'] ?></td>
      <td>
        <?php if ($p['hinh_anh']): ?>
          <img src="<?= e(urlAnh($p['hinh_anh'], $base)) ?>" alt="" style="width:52px;height:52px;object-fit:contain;background:#fff;border:1px solid var(--line);border-radius:8px;padding:2px">
        <?php else: ?>🧴<?php endif; ?>
      </td>
      <td>
        <a href="../chi-tiet.php?id=<?= $p['id'] ?>" target="_blank" style="font-weight:700;text-decoration:none"><?= e($p['ten']) ?></a><br>
        <small style="color:var(--muted)"><?= e($p['nhom_huong']) ?></small>
        <?php if ((int)$p['gia_cu'] > (int)$p['gia']): ?>
          <br><small class="old-price" style="margin:0">Giá gốc: <?= money($p['gia_cu']) ?></small>
        <?php endif; ?>
      </td>
      <td>
        <?= e($p['thuong_hieu']) ?>
        <?php if (!empty($p['supplier_id']) && isset($mapNCC[(int)$p['supplier_id']])): ?>
          <br><small style="color:var(--muted)">🏭 <?= e($mapNCC[(int)$p['supplier_id']]) ?></small>
        <?php endif; ?>
      </td>
      <td><?= $p['dung_tich'] ?>ml</td>
      <td>
        <form method="post" class="inline-edit-sp">
          <input type="hidden" name="action" value="quick_edit">
          <input type="hidden" name="id" value="<?= $p['id'] ?>">
          <input type="hidden" name="back_qs" value="<?= e($curQs) ?>">
          <select name="gioi_tinh" title="Giới tính">
            <?php foreach ($tenGT as $k => $ten): ?>
              <option value="<?= $k ?>" <?= ($p['gioi_tinh'] ?? 'unisex') === $k ? 'selected' : '' ?>><?= e($ten) ?></option>
            <?php endforeach; ?>
          </select>
          <input type="number" name="gia" value="<?= (int)$p['gia'] ?>" min="0" step="10000" style="width:125px" title="Giá bán (VNĐ)">
          <input type="number" name="ton_kho" value="<?= (int)$p['ton_kho'] ?>" min="0" style="width:74px" title="Tồn kho">
          <button type="submit" class="btn btn-outline" style="padding:6px 10px;font-size:12.5px">Lưu</button>
        </form>
      </td>
      <td style="white-space:nowrap">
        <?php $dangGhim = !empty($p['uu_dai_hoang_gia']); ?>
        <form method="post" style="display:inline">
          <input type="hidden" name="action" value="toggle_hoang_gia">
          <input type="hidden" name="id" value="<?= $p['id'] ?>">
          <input type="hidden" name="back_qs" value="<?= e($curQs) ?>">
          <button type="submit" class="btn <?= $dangGhim ? 'btn-royal-pin' : 'btn-outline' ?>" style="padding:6px 10px;font-size:12.5px" title="Ghim / Bỏ ghim mục Ưu Đãi Đêm Hoàng Gia">
            <?= $dangGhim ? '👑 Đang ghim' : '+ Hoàng Gia' ?>
          </button>
        </form>
        <a class="btn" style="padding:6px 12px;font-size:13px" href="san-pham.php?sua=<?= $p['id'] ?>#form">Sửa</a>
        <form method="post" onsubmit="return confirm('Xóa sản phẩm này?')">
          <input type="hidden" name="action" value="delete">
          <input type="hidden" name="id" value="<?= $p['id'] ?>">
          <input type="hidden" name="back_qs" value="<?= e($curQs) ?>">
          <button class="btn btn-red" style="padding:6px 10px;font-size:13px" type="submit">Xóa</button>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$products): ?>
    <tr><td colspan="8">Không tìm thấy sản phẩm nào phù hợp.</td></tr>
  <?php endif; ?>
</table>
</div>

<?php if ($soTrang > 1): ?>
  <div class="pagination" style="margin-bottom:30px">
    <?php for ($i = 1; $i <= $soTrang; $i++): ?>
      <?php $pQs = http_build_query(array_filter(['q' => $q, 'thuonghieu' => $locTH, 'gioitinh' => $locGT, 'kho' => $locKho, 'trang' => $i])); ?>
      <a class="<?= $i === $trang ? 'active' : '' ?>" href="san-pham.php?<?= e($pQs) ?>"><?= $i ?></a>
    <?php endfor; ?>
  </div>
<?php endif; ?>

<h2 id="form"><?= $f['id'] > 0 ? '✏ Sửa sản phẩm #' . $f['id'] : '➕ Thêm sản phẩm mới' ?></h2>
<?php if ($loi): ?><div class="alert alert-error"><?= e($loi) ?></div><?php endif; ?>

<form class="form" method="post" enctype="multipart/form-data" style="max-width:720px">
  <input type="hidden" name="action" value="save">
  <input type="hidden" name="id" value="<?= (int)$f['id'] ?>">
  <div class="cf-grid-2">
    <div>
      <label>Tên sản phẩm *</label>
      <input type="text" name="ten" value="<?= e($f['ten']) ?>" required>
    </div>
    <div>
      <label>Thương hiệu *</label>
      <input type="text" name="thuong_hieu" value="<?= e($f['thuong_hieu']) ?>" list="brandSuggestions" required>
      <datalist id="brandSuggestions">
        <?php foreach ($dsTH as $th): ?><option value="<?= e($th) ?>"><?php endforeach; ?>
      </datalist>
    </div>
  </div>
  <div class="cf-grid-2">
    <div>
      <label>Giới tính (dành cho)</label>
      <select name="gioi_tinh">
        <?php foreach ($tenGT as $k => $ten): ?>
          <option value="<?= $k ?>" <?= ($f['gioi_tinh'] ?? 'unisex') === $k ? 'selected' : '' ?>><?= e($ten) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div>
      <label>Nhóm hương *</label>
      <input type="text" name="nhom_huong" value="<?= e($f['nhom_huong']) ?>" required>
    </div>
  </div>
  <div class="cf-grid-2">
    <div>
      <label>Giá bán (VNĐ) *</label>
      <input type="number" name="gia" min="0" value="<?= e($f['gia']) ?>" required>
    </div>
    <div>
      <label>Giá cũ gạch ngang (VNĐ, để trống nếu không giảm)</label>
      <input type="number" name="gia_cu" min="0" value="<?= e($f['gia_cu']) ?>">
    </div>
  </div>
  <div class="cf-grid-2">
    <div>
      <label>Dung tích (ml) *</label>
      <input type="number" name="dung_tich" min="1" value="<?= e($f['dung_tich']) ?>" required>
    </div>
    <div>
      <label>Số lượng tồn kho *</label>
      <input type="number" name="ton_kho" min="0" value="<?= e($f['ton_kho']) ?>" required>
    </div>
  </div>
  <div>
    <label>Nhà cung cấp</label>
    <select name="supplier_id">
      <option value="">-- Chưa chọn nhà cung cấp --</option>
      <?php foreach ($dsNCC as $ncc): ?>
        <option value="<?= (int)$ncc['id'] ?>" <?= (int)($f['supplier_id'] ?? 0) === (int)$ncc['id'] ? 'selected' : '' ?>>
          <?= e(($ncc['ma_ncc'] ? $ncc['ma_ncc'] . ' — ' : '') . $ncc['ten']) ?>
        </option>
      <?php endforeach; ?>
    </select>
  </div>
  <label>Hương đầu (Top Notes)</label><input type="text" name="huong_dau" value="<?= e($f['huong_dau']) ?>">
  <label>Hương giữa (Heart Notes)</label><input type="text" name="huong_giua" value="<?= e($f['huong_giua']) ?>">
  <label>Hương cuối (Base Notes)</label><input type="text" name="huong_cuoi" value="<?= e($f['huong_cuoi']) ?>">
  <label>Mô tả chi tiết</label><textarea name="mo_ta" rows="3"><?= e($f['mo_ta']) ?></textarea>
  <div class="cf-grid-2">
    <div>
      <label>Tải ảnh lên từ máy (jpg, png, webp - tối đa 2MB)</label>
      <input type="file" name="anh" accept="image/*">
    </div>
    <div>
      <label>Hoặc dán đường dẫn ảnh</label>
      <input type="text" name="hinh_anh" value="<?= e($f['hinh_anh']) ?>">
    </div>
  </div>
  <?php if ($f['hinh_anh']): ?>
    <p><small>Ảnh hiện tại:</small><br><img src="<?= e(urlAnh($f['hinh_anh'], $base)) ?>" alt="" style="width:100px;border-radius:8px;border:1px solid var(--line)"></p>
  <?php endif; ?>
  <div style="margin:14px 0;padding:12px 16px;border-radius:12px;background:#fff8eb;border:1.5px solid #e7c98f">
    <label style="display:flex;align-items:center;gap:10px;margin:0;cursor:pointer;font-weight:700;color:#6e4309">
      <input type="checkbox" name="uu_dai_hoang_gia" value="1" <?= !empty($f['uu_dai_hoang_gia']) ? 'checked' : '' ?> style="width:18px;height:18px;accent-color:#8a5210">
      <span>👑 Ghim sản phẩm này lên khu vực "Ưu Đãi Đêm Hoàng Gia" trên Trang chủ</span>
    </label>
  </div>
  <button class="btn" type="submit"><?= $f['id'] > 0 ? '💾 Lưu thay đổi' : '➕ Thêm sản phẩm' ?></button>
  <?php if ($f['id'] > 0): ?><a class="btn btn-red" href="san-pham.php">Hủy sửa</a><?php endif; ?>
</form>

<script>
(function(){
  var chkAll = document.getElementById('chkAll');
  if (!chkAll) return;
  chkAll.addEventListener('change', function(){
    document.querySelectorAll('.row-chk').forEach(function(c){ c.checked = chkAll.checked; });
  });
})();
</script>
<?php include '../includes/admin-footer.php'; ?>
