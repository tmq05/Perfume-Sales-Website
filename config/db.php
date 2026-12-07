<?php
// Kết nối database + các hàm dùng chung
if (session_status() === PHP_SESSION_NONE) {
    @ini_set('session.cookie_httponly', '1');
    @ini_set('session.use_only_cookies', '1');
    @ini_set('session.cookie_samesite', 'Lax');
    session_start();
}
if (!headers_sent()) {
    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
}
require_once __DIR__ . '/site.php';
require_once __DIR__ . '/migrate.php';

try {
    $pdo = new PDO("mysql:host=localhost;dbname=nuochoa;charset=utf8mb4", "root", ""); // XAMPP mặc định: root, không mật khẩu
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Không kết nối được database. Hãy bật MySQL trong XAMPP và import file database.sql.");
}

// Tự thêm cột / bảng mới nếu còn thiếu (chỉ chạy 1 lần mỗi phiên)
if (empty($_SESSION['db_nang_cap_v19'])) {
    try {
        nangCapDatabase($pdo);
        // Nếu có cấu hình trong bảng settings mà chưa có file settings.json thì đồng bộ ra file
        if (!is_file(__DIR__ . '/settings.json') && bangTonTai($pdo, 'settings')) {
            $rowsCfg = $pdo->query("SELECT khoa, gia_tri FROM settings")->fetchAll(PDO::FETCH_KEY_PAIR);
            if ($rowsCfg) {
                file_put_contents(__DIR__ . '/settings.json', json_encode($rowsCfg, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
            }
        }
        $_SESSION['db_nang_cap_v19'] = 1;
    } catch (Exception $ex) {
        die('Không nâng cấp được database: ' . htmlspecialchars($ex->getMessage()));
    }
}

// Ghi nhật ký bảo mật (đăng nhập, quên mật khẩu, đổi mật khẩu, khóa tài khoản...)
function ghiNhatKyBaoMat($pdo, $hanhDong, $trangThai = 'ok', $userId = null, $email = null, $chiTiet = '') {
    try {
        $ip = $_SERVER['HTTP_CF_CONNECTING_IP'] ?? $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $ip = mb_substr(trim(explode(',', (string)$ip)[0]), 0, 45);
        $ua = mb_substr((string)($_SERVER['HTTP_USER_AGENT'] ?? 'Trình duyệt Web'), 0, 250);
        $st = $pdo->prepare("INSERT INTO security_logs (user_id, email, hanh_dong, trang_thai, ip, thiet_bi, chi_tiet) VALUES (?,?,?,?,?,?,?)");
        $st->execute([$userId, $email, $hanhDong, $trangThai, $ip, $ua, mb_substr((string)$chiTiet, 0, 250)]);
    } catch (Exception $e) {}
}

// Tạo mã Khôi Phục Cá Nhân định dạng VIP-XXXX-XXXX
function taoMaKhoiPhucMoi() {
    return 'VIP-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4)) . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
}

// Danh sách câu hỏi bảo mật chuẩn
function dsCauHoiBaoMat() {
    return [
        'Mùi hương hoặc thương hiệu nước hoa đầu tiên bạn yêu thích là gì?',
        'Tên thành phố hoặc nơi kỷ niệm đáng nhớ nhất của bạn?',
        'Biệt danh hồi nhỏ hoặc tên thú cưng của bạn là gì?',
        '4 số cuối điện thoại của người thân bạn tin tưởng nhất?',
    ];
}

// Lấy chuỗi từ $_GET (bỏ qua nếu truyền sai kiểu, ví dụ ?q[]=...)
function getStr($key) { $v = $_GET[$key] ?? ''; return is_string($v) ? trim($v) : ''; }

// Chống XSS khi in dữ liệu ra HTML
function e($s) { return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8'); }

// Định dạng tiền: 3200000 -> 3.200.000đ
function money($n) { return number_format($n, 0, ',', '.') . 'đ'; }

// Hiển thị số sao: 4 -> ★★★★☆
function sao($n) { $n = (int)round($n); return str_repeat('★', $n) . str_repeat('☆', 5 - $n); }

// Đường dẫn ảnh: link http giữ nguyên, ảnh upload thì thêm $base (../ nếu ở thư mục admin)
function urlAnh($path, $base = '') {
    if (!$path) return '';
    if (preg_match('#^https?://#i', $path)) return $path;
    return $base . $path;
}

// Upload ảnh. Trả về [đường dẫn hoặc null, thông báo lỗi hoặc null]
function uploadAnh($file) {
    if (!$file || $file['error'] === UPLOAD_ERR_NO_FILE) return [null, null];
    if ($file['error'] !== UPLOAD_ERR_OK) return [null, 'Lỗi khi tải ảnh lên.'];
    if ($file['size'] > 2 * 1024 * 1024) return [null, 'Ảnh tối đa 2MB.'];

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true)) return [null, 'Chỉ nhận ảnh jpg, png, gif, webp.'];
    if (@getimagesize($file['tmp_name']) === false) return [null, 'File tải lên không phải ảnh hợp lệ.'];

    $dir = __DIR__ . '/../assets/uploads/';
    if (!is_dir($dir)) mkdir($dir, 0777, true);
    $name = uniqid('sp_') . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], $dir . $name)) return [null, 'Không lưu được ảnh.'];
    return ['assets/uploads/' . $name, null];
}

// Kiểm tra phiên quản trị còn hợp lệ (tài khoản vẫn tồn tại và vẫn có quyền admin)
function laAdminHopLe() {
    global $pdo;
    if (empty($_SESSION['admin']['id'])) return false;
    $st = $pdo->prepare("SELECT vai_tro FROM users WHERE id = ?");
    $st->execute([$_SESSION['admin']['id']]);
    if ($st->fetchColumn() !== 'admin') {
        unset($_SESSION['admin']);
        return false;
    }
    return true;
}

// Trang quản trị: chưa đăng nhập admin thì chuyển tới trang đăng nhập quản trị riêng
function yeuCauAdmin() {
    if (!laAdminHopLe()) {
        header('Location: dang-nhap.php');
        exit;
    }
}

// ---- Chống tấn công CSRF: mọi form POST phải kèm token (footer tự chèn token vào form) ----
function csrfToken() {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return $_SESSION['csrf'];
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals((string)($_SESSION['csrf'] ?? ''), (string)($_POST['csrf'] ?? ''))) {
        http_response_code(419);
        die('Phiên làm việc không hợp lệ hoặc đã hết hạn. Hãy quay lại, tải lại trang rồi thử lại.');
    }
}

// Lấy giỏ hàng từ session (tự chỉnh theo tồn kho), trả về [danh sách sản phẩm, tổng tiền]
function layGioHang($pdo) {
    $items = []; $tong = 0;
    $cart = $_SESSION['cart'] ?? [];
    if (!$cart) return [$items, $tong];

    $ids = array_keys($cart);
    $in = implode(',', array_fill(0, count($ids), '?'));
    $st = $pdo->prepare("SELECT * FROM products WHERE id IN ($in)");
    $st->execute($ids);

    $timThay = [];
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $p) {
        $id = (int)$p['id'];
        $timThay[$id] = true;
        $sl = (int)$cart[$id];
        $ton = (int)$p['ton_kho'];
        if ($sl > $ton) {
            $sl = $ton;
            $_SESSION['thong_bao_gio'] = 'Một số sản phẩm đã được điều chỉnh số lượng theo tồn kho.';
        }
        if ($sl <= 0) {
            unset($_SESSION['cart'][$id]);
            continue;
        }
        $_SESSION['cart'][$id] = $sl;
        $dtGoc = (int)$p['dung_tich'];
        $dtChon = (int)($_SESSION['cart_size'][$id] ?? $dtGoc);
        if ($dtGoc >= 30 && ($dtChon === 10 || $dtChon === 20) && $dtChon !== $dtGoc) {
            if ($dtChon === 10) {
                $p['gia'] = max(150000, (int)(round(($p['gia'] * 0.15) / 10000) * 10000));
                $p['dung_tich'] = 10;
                $p['ten'] .= ' (Chiết 10ml)';
            } elseif ($dtChon === 20) {
                $p['gia'] = max(280000, (int)(round(($p['gia'] * 0.28) / 10000) * 10000));
                $p['dung_tich'] = 20;
                $p['ten'] .= ' (Chiết 20ml)';
            }
        }
        $p['so_luong'] = $sl;
        $p['thanh_tien'] = $p['gia'] * $sl;
        $tong += $p['thanh_tien'];
        $items[] = $p;
    }
    // bỏ khỏi giỏ các sản phẩm không còn tồn tại
    foreach ($ids as $id) {
        if (!isset($timThay[(int)$id])) unset($_SESSION['cart'][$id]);
    }
    return [$items, $tong];
}

// Kiểm tra mã giảm giá (có giới hạn số lần dùng cho mỗi tài khoản). Trả về [số tiền giảm, thông báo lỗi hoặc null, dòng mã giảm giá hoặc null]
function kiemTraMaGiamGia($pdo, $ma, $tong, $userId = null) {
    $ma = strtoupper(trim($ma));
    if ($ma === '') return [0, 'Vui lòng nhập mã giảm giá.', null];
    $st = $pdo->prepare("SELECT * FROM coupons WHERE ma = ?");
    $st->execute([$ma]);
    $c = $st->fetch(PDO::FETCH_ASSOC);
    if (!$c || !$c['hoat_dong']) return [0, 'Mã giảm giá không tồn tại hoặc đã bị tắt.', null];
    if (!empty($c['ngay_bat_dau']) && $c['ngay_bat_dau'] > date('Y-m-d')) {
        return [0, 'Mã giảm giá này chỉ bắt đầu có hiệu lực từ ngày ' . date('d/m/Y', strtotime($c['ngay_bat_dau'])) . '.', null];
    }
    if (!empty($c['han_dung']) && $c['han_dung'] < date('Y-m-d')) {
        return [0, 'Mã giảm giá này đã hết hạn sử dụng (' . date('d/m/Y', strtotime($c['han_dung'])) . ').', null];
    }
    if ((int)$c['con_lai'] <= 0) return [0, 'Mã giảm giá đã hết lượt sử dụng.', null];

    // Kiểm tra giới hạn số lần dùng trên mỗi tài khoản (mặc định tối đa 1 lần / tài khoản)
    $uidCheck = $userId !== null ? (int)$userId : (int)($_SESSION['user']['id'] ?? 0);
    $gioiHanUser = max(1, (int)($c['gioi_han_user'] ?? 1));
    if ($uidCheck > 0) {
        $stUsed = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE user_id = ? AND ma_giam_gia = ? AND trang_thai <> 'Đã hủy'");
        $stUsed->execute([$uidCheck, $c['ma']]);
        $daDung = (int)$stUsed->fetchColumn();
        if ($daDung >= $gioiHanUser) {
            return [0, 'Tài khoản của bạn đã dùng hết lượt cho mã ' . $c['ma'] . ' (tối đa ' . $gioiHanUser . ' lần/tài khoản).', null];
        }
    }

    if ($tong < (int)$c['don_toi_thieu']) {
        return [0, 'Đơn hàng cần tối thiểu ' . money($c['don_toi_thieu']) . ' để dùng mã này.', $c];
    }
    $giam = ($c['loai'] === 'phantram') ? (int)floor($tong * $c['gia_tri'] / 100) : (int)$c['gia_tri'];
    $giam = min($giam, $tong);
    return [$giam, null, $c];
}

// Lấy bản đồ số lần đã dùng từng mã giảm giá của người dùng hiện tại
function laySoLanDungMaCuaUser($pdo, $userId) {
    if ((int)$userId <= 0) return [];
    $st = $pdo->prepare("SELECT ma_giam_gia, COUNT(*) FROM orders WHERE user_id = ? AND ma_giam_gia IS NOT NULL AND ma_giam_gia <> '' AND trang_thai <> 'Đã hủy' GROUP BY ma_giam_gia");
    $st->execute([(int)$userId]);
    return $st->fetchAll(PDO::FETCH_KEY_PAIR);
}

// Lấy các sản phẩm trong nhiều đơn hàng: trả về mảng [order_id => [dòng sản phẩm...]]
function layChiTietDonHang($pdo, $orderIds) {
    $map = [];
    if (!$orderIds) return $map;
    $in = implode(',', array_fill(0, count($orderIds), '?'));
    $st = $pdo->prepare("SELECT oi.*, p.ten FROM order_items oi LEFT JOIN products p ON p.id = oi.product_id WHERE oi.order_id IN ($in)");
    $st->execute(array_values($orderIds));
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $map[$r['order_id']][] = $r;
    }
    return $map;
}


// ---- Thanh toán, vận chuyển ----

// 34 tỉnh, thành phố trực thuộc trung ương (từ 01/7/2025)
function danhSachTinhThanh() {
    return [
        'Hà Nội', 'TP. Hồ Chí Minh', 'TP. Hải Phòng', 'TP. Đà Nẵng', 'TP. Cần Thơ', 'TP. Huế',
        'An Giang', 'Bắc Ninh', 'Cà Mau', 'Cao Bằng', 'Đắk Lắk', 'Điện Biên', 'Đồng Nai', 'Đồng Tháp',
        'Gia Lai', 'Hà Tĩnh', 'Hưng Yên', 'Khánh Hòa', 'Lai Châu', 'Lâm Đồng', 'Lạng Sơn', 'Lào Cai',
        'Nghệ An', 'Ninh Bình', 'Phú Thọ', 'Quảng Ngãi', 'Quảng Ninh', 'Quảng Trị', 'Sơn La', 'Tây Ninh',
        'Thái Nguyên', 'Thanh Hóa', 'Tuyên Quang', 'Vĩnh Long',
    ];
}

// Phí vận chuyển theo tỉnh và giá trị hàng (sau giảm giá)
function tinhPhiShip($tinh, $tongSauGiam) {
    if ($tinh === 'Hà Nội') return 0;
    if (MIEN_PHI_SHIP_TU > 0 && $tongSauGiam >= MIEN_PHI_SHIP_TU) return 0;
    return PHI_SHIP_TINH_KHAC;
}

function tenPhuongThuc($pt) {
    return $pt === 'ck' ? 'Chuyển khoản ngân hàng' : 'Thanh toán khi nhận hàng (COD)';
}

// Tính toán chi tiết thời gian vận chuyển, ngày dự kiến nhận hàng & đếm ngược cho từng đơn hàng
function thongTinVanChuyenDon($o) {
    $tinh = trim((string)($o['tinh_thanh'] ?? ''));
    $diaChi = (string)($o['dia_chi'] ?? '');
    $tpLon = ['TP. Hồ Chí Minh', 'TP. Đà Nẵng', 'TP. Hải Phòng', 'TP. Huế', 'TP. Cần Thơ', 'Bắc Ninh', 'Hưng Yên', 'Quảng Ninh', 'Ninh Bình'];

    if ($tinh === 'Hà Nội' || ($tinh === '' && mb_stripos($diaChi, 'Hà Nội') !== false)) {
        $minNgay = 1; $maxNgay = 2; $donViMacDinh = 'Giao nhanh Nội đô';
    } elseif (in_array($tinh, $tpLon, true)) {
        $minNgay = 2; $maxNgay = 3; $donViMacDinh = 'GHN Express';
    } else {
        $minNgay = 3; $maxNgay = 5; $donViMacDinh = 'Viettel Post';
    }

    $donVi = !empty($o['don_vi_vc']) ? trim((string)$o['don_vi_vc']) : $donViMacDinh;
    $tsTao = !empty($o['ngay_tao']) ? strtotime($o['ngay_tao']) : time();
    $tsBatDau = !empty($o['ngay_bat_dau_giao']) ? strtotime($o['ngay_bat_dau_giao']) : $tsTao;
    $maVD = !empty($o['ma_van_don']) ? trim((string)$o['ma_van_don']) : ('VN' . date('ym', $tsBatDau) . str_pad((string)($o['id'] ?? 0), 4, '0', STR_PAD_LEFT));

    $ngayBatDauDay = strtotime(date('Y-m-d', $tsBatDau));
    $homNayDay = strtotime(date('Y-m-d'));

    if (!empty($o['ngay_giao_du_kien']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $o['ngay_giao_du_kien'])) {
        $targetDay = strtotime($o['ngay_giao_du_kien']);
        $tongNgay = max(1, (int)round(($targetDay - $ngayBatDauDay) / 86400));
        $khungNgay = "Khoảng {$tongNgay} ngày";
        $ngayNhanFmt = date('d/m/Y', $targetDay);
        $ngayDuKienRaw = $o['ngay_giao_du_kien'];
    } else {
        $minDay = strtotime("+{$minNgay} days", $ngayBatDauDay);
        $targetDay = strtotime("+{$maxNgay} days", $ngayBatDauDay);
        $khungNgay = "{$minNgay} – {$maxNgay} ngày";
        $ngayNhanFmt = date('d/m/Y', $minDay) . ' – ' . date('d/m/Y', $targetDay);
        $ngayDuKienRaw = date('Y-m-d', $targetDay);
    }

    $soNgayCon = (int)round(($targetDay - $homNayDay) / 86400);
    $daDiNgay = max(0, (int)round(($homNayDay - $ngayBatDauDay) / 86400));

    if ($soNgayCon > 1) {
        $nhanConLai = "🕒 Dự kiến còn {$soNgayCon} ngày nhận hàng";
        $fg = '#1d4ed8'; $bg = '#eff6ff'; $bd = '#bfdbfe';
    } elseif ($soNgayCon === 1) {
        $nhanConLai = "🚚 Ngày mai giao tới bạn";
        $fg = '#0369a1'; $bg = '#e0f2fe'; $bd = '#7dd3fc';
    } elseif ($soNgayCon === 0) {
        $nhanConLai = "🔔 Dự kiến giao trong hôm nay!";
        $fg = '#15803d'; $bg = '#dcfce7'; $bd = '#86efac';
    } else {
        $tre = abs($soNgayCon);
        $nhanConLai = "⚡ Đang ưu tiên phát hàng (chậm {$tre} ngày)";
        $fg = '#b45309'; $bg = '#fef3c7'; $bd = '#fcd34d';
    }

    $nhanDaDi = ($daDiNgay === 0)
        ? ('Xuất kho hôm nay lúc ' . date('H:i', $tsBatDau))
        : ("Đã vận chuyển {$daDiNgay} ngày (xuất kho " . date('d/m/Y', $tsBatDau) . ")");

    return [
        'min_ngay' => $minNgay,
        'max_ngay' => $maxNgay,
        'khung_ngay' => $khungNgay,
        'ngay_nhan_fmt' => $ngayNhanFmt,
        'ngay_du_kien_raw' => $ngayDuKienRaw,
        'so_ngay_con' => $soNgayCon,
        'da_di_ngay' => $daDiNgay,
        'nhan_con_lai' => $nhanConLai,
        'nhan_da_di' => $nhanDaDi,
        'don_vi' => $donVi,
        'ma_vd' => $maVD,
        'fg' => $fg,
        'bg' => $bg,
        'bd' => $bd,
    ];
}

// Link ảnh QR chuyển khoản: ưu tiên ảnh QR riêng của shop, nếu không có thì tạo bằng dịch vụ VietQR
function qrThanhToan($soTien, $noiDung) {
    $qrFile = __DIR__ . '/../assets/qr-thanh-toan.png';
    if (is_file($qrFile)) return 'assets/qr-thanh-toan.png?v=' . filemtime($qrFile);
    return 'https://img.vietqr.io/image/' . rawurlencode(NGAN_HANG_MA) . '-' . rawurlencode(SO_TAI_KHOAN)
        . '-compact2.png?amount=' . (int)$soTien . '&addInfo=' . rawurlencode($noiDung)
        . '&accountName=' . rawurlencode(CHU_TAI_KHOAN);
}
