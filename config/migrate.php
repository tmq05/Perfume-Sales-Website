<?php
// Tự động nâng cấp database (thêm cột / bảng mới nếu còn thiếu). Chạy an toàn nhiều lần.

function themCot($pdo, $bang, $cot, $dinhNghia) {
    $st = $pdo->query("SHOW COLUMNS FROM `$bang` LIKE " . $pdo->quote($cot));
    if (!$st->fetch()) {
        $pdo->exec("ALTER TABLE `$bang` ADD COLUMN `$cot` $dinhNghia");
    }
}

function bangTonTai($pdo, $bang) {
    $st = $pdo->query("SHOW TABLES LIKE " . $pdo->quote($bang));
    return (bool)$st->fetch();
}

function nangCapDatabase($pdo) {
    // Cột mới
    themCot($pdo, 'products', 'gia_cu', 'INT NULL');
    themCot($pdo, 'products', 'ton_kho', 'INT NOT NULL DEFAULT 50');
    themCot($pdo, 'products', 'gioi_tinh', "VARCHAR(10) NOT NULL DEFAULT 'unisex'");
    themCot($pdo, 'products', 'uu_dai_hoang_gia', 'TINYINT(1) NOT NULL DEFAULT 0');
    themCot($pdo, 'users', 'sdt', 'VARCHAR(20) NULL');
    themCot($pdo, 'users', 'dia_chi', 'VARCHAR(255) NULL');
    themCot($pdo, 'orders', 'giam_gia', 'INT NOT NULL DEFAULT 0');
    themCot($pdo, 'orders', 'ma_giam_gia', 'VARCHAR(30) NULL');
    themCot($pdo, 'orders', 'phuong_thuc', "VARCHAR(20) NOT NULL DEFAULT 'cod'");
    themCot($pdo, 'orders', 'thanh_toan', "VARCHAR(20) NOT NULL DEFAULT 'chua'");
    themCot($pdo, 'orders', 'phi_ship', 'INT NOT NULL DEFAULT 0');
    themCot($pdo, 'orders', 'tinh_thanh', 'VARCHAR(60) NULL');
    themCot($pdo, 'orders', 'ghi_chu', 'VARCHAR(255) NULL');
    themCot($pdo, 'orders', 'goi_qua', 'TINYINT(1) NOT NULL DEFAULT 0');
    themCot($pdo, 'orders', 'loi_chuc', 'VARCHAR(255) NULL');
    themCot($pdo, 'orders', 'yeu_cau_tra', 'VARCHAR(30) NULL');
    themCot($pdo, 'orders', 'ly_do_tra', 'VARCHAR(255) NULL');
    themCot($pdo, 'orders', 'ngay_bat_dau_giao', 'DATETIME NULL');
    themCot($pdo, 'orders', 'ngay_giao_du_kien', 'DATE NULL');
    themCot($pdo, 'orders', 'don_vi_vc', 'VARCHAR(80) NULL');
    themCot($pdo, 'orders', 'ma_van_don', 'VARCHAR(50) NULL');
    themCot($pdo, 'contact_messages', 'user_id', 'INT NULL');
    themCot($pdo, 'contact_messages', 'phan_hoi_admin', 'TEXT NULL');
    themCot($pdo, 'contact_messages', 'ngay_phan_hoi', 'DATETIME NULL');
    themCot($pdo, 'users', 'bi_khoa', 'TINYINT(1) NOT NULL DEFAULT 0');
    themCot($pdo, 'users', 'ma_khoi_phuc', 'VARCHAR(32) NULL');
    themCot($pdo, 'users', 'cau_hoi_bm', 'VARCHAR(160) NULL');
    themCot($pdo, 'users', 'tra_loi_bm', 'VARCHAR(255) NULL');
    themCot($pdo, 'users', 'ngay_tao', 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP');
    themCot($pdo, 'products', 'supplier_id', 'INT NULL');

    // Bảng Nhà cung cấp
    if (!bangTonTai($pdo, 'suppliers')) {
        $pdo->exec("CREATE TABLE suppliers (
            id INT AUTO_INCREMENT PRIMARY KEY,
            ma_ncc VARCHAR(30) NULL,
            ten VARCHAR(150) NOT NULL,
            nguoi_lien_he VARCHAR(100) NULL,
            sdt VARCHAR(25) NULL,
            email VARCHAR(150) NULL,
            dia_chi VARCHAR(255) NULL,
            quoc_gia VARCHAR(80) NULL,
            thuong_hieu_cung_cap VARCHAR(255) NULL,
            ghi_chu TEXT NULL,
            trang_thai VARCHAR(20) NOT NULL DEFAULT 'hoat_dong',
            ngay_tao TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");
        $stSup = $pdo->prepare("INSERT INTO suppliers (ma_ncc, ten, nguoi_lien_he, sdt, email, dia_chi, quoc_gia, thuong_hieu_cung_cap, ghi_chu, trang_thai) VALUES (?,?,?,?,?,?,?,?,?,?)");
        $stSup->execute(['NCC-001', 'LVMH Fragrance Brands Vietnam', 'Nguyễn Hải Đăng', '028 3824 6868', 'wholesale@lvmh-vn.com', '72 Lê Thánh Tôn, Quận 1, TP. Hồ Chí Minh', 'Pháp / Việt Nam', 'Dior, Guerlain, Givenchy, Maison Francis Kurkdjian', 'Nhà phân phối chính hãng các dòng nước hoa cao cấp thuộc tập đoàn LVMH. Chiết khấu theo quý.', 'hoat_dong']);
        $stSup->execute(['NCC-002', "L'Oréal Luxe Distribution", 'Trần Thảo My', '024 3936 5588', 'orders@lorealluxe.vn', '29 Liễu Giai, Ba Đình, Hà Nội', 'Pháp / Việt Nam', 'Yves Saint Laurent, Valentino, Giorgio Armani, Lancôme, Prada', 'Cung cấp đầy đủ hóa đơn VAT, tem phụ nhập khẩu chính ngạch.', 'hoat_dong']);
        $stSup->execute(['NCC-003', 'Niche Parfum Paris Import', 'Lê Minh Khôi', '0909 882 345', 'import@nicheparis.eu', '14 Rue Saint-Honoré, Paris / Kho Quận 3, TP.HCM', 'Pháp', 'Creed, Parfums de Marly, Kilian, Roja Parfums, Penhaligon\'s', 'Chuyên nhập khẩu dòng Niche cao cấp, giao hàng đường bay 5-7 ngày.', 'hoat_dong']);
        $stSup->execute(['NCC-004', 'EuroScent Luxury Trading', 'Phạm Quốc Hưng', '0918 456 789', 'sales@euroscent.vn', '185 Nguyễn Văn Cừ, Long Biên, Hà Nội', 'Ý / Anh', 'Xerjoff, Nishane, Versace, Dolce & Gabbana, Armaf, Calvin Klein', 'Nguồn hàng đa dạng từ Designer đến Niche Ý & Thổ Nhĩ Kỳ.', 'hoat_dong']);
    }

    // Nâng cấp bảng suppliers: Thời gian giao hàng (Lead time), Phương thức vận chuyển, Lịch có hàng, Điều khoản thanh toán
    themCot($pdo, 'suppliers', 'thoi_gian_giao', 'INT NOT NULL DEFAULT 3');
    themCot($pdo, 'suppliers', 'phuong_thuc_van_chuyen', 'VARCHAR(100) NULL');
    themCot($pdo, 'suppliers', 'lich_co_hang', 'VARCHAR(140) NULL');
    themCot($pdo, 'suppliers', 'dieu_khoan_tt', 'VARCHAR(140) NULL');

    // Điền dữ liệu mẫu thời gian giao & lịch có hàng cho các NCC hiện có nếu đang trống
    $nccChuaCoLich = $pdo->query("SELECT id, ma_ncc FROM suppliers WHERE phuong_thuc_van_chuyen IS NULL OR phuong_thuc_van_chuyen = ''")->fetchAll(PDO::FETCH_ASSOC);
    if ($nccChuaCoLich) {
        $mauGiaoNcc = [
            0 => [2, 'Kho nội địa giao nhanh (Xe lạnh bảo quản)', 'Hàng có sẵn — Xuất kho Thứ 2 đến Thứ 7', 'Công nợ 30 ngày · Chiết khấu đại lý 35%'],
            1 => [3, 'Vận chuyển nội địa & Kho ngoại quan', 'Thứ 2, Thứ 4 & Thứ 6 hàng tuần', 'Công nợ 15 ngày · Đầy đủ VAT & Tem phụ'],
            2 => [6, 'Đường bay Air Cargo Quốc tế (Paris → TP.HCM)', 'Chuyến bay hàng về Thứ 3 & Thứ 7 hàng tuần', 'Đặt cọc 50% · Tất toán khi nhận hàng'],
            3 => [4, 'Chuyển phát nhanh Quốc tế DHL / FedEx', 'Đầu tuần (Thứ 2) & Giữa tuần (Thứ 5)', 'Thanh toán khi nhận hàng · Chiết khấu theo lô'],
        ];
        $stUpNcc = $pdo->prepare("UPDATE suppliers SET thoi_gian_giao = ?, phuong_thuc_van_chuyen = ?, lich_co_hang = ?, dieu_khoan_tt = ? WHERE id = ?");
        foreach ($nccChuaCoLich as $iNcc => $rNcc) {
            $cfgG = $mauGiaoNcc[$iNcc % count($mauGiaoNcc)];
            $stUpNcc->execute([$cfgG[0], $cfgG[1], $cfgG[2], $cfgG[3], (int)$rNcc['id']]);
        }
    }

    // Tự động liên kết các sản phẩm chưa có nhà cung cấp (supplier_id IS NULL) theo thương hiệu
    $conChuaGan = (int)$pdo->query("SELECT COUNT(*) FROM products WHERE supplier_id IS NULL")->fetchColumn();
    if ($conChuaGan > 0) {
        $dsNccAuto = $pdo->query("SELECT id, thuong_hieu_cung_cap FROM suppliers ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);
        if ($dsNccAuto) {
            $dsSpChuaGan = $pdo->query("SELECT id, thuong_hieu FROM products WHERE supplier_id IS NULL")->fetchAll(PDO::FETCH_ASSOC);
            $stGan = $pdo->prepare("UPDATE products SET supplier_id = ? WHERE id = ?");
            $fallbackIds = array_column($dsNccAuto, 'id');
            foreach ($dsSpChuaGan as $idxSp => $spRow) {
                $thSp = mb_strtolower(trim((string)$spRow['thuong_hieu']), 'UTF-8');
                $matchedId = null;
                foreach ($dsNccAuto as $nccRow) {
                    $dsThNcc = array_filter(array_map('trim', explode(',', (string)$nccRow['thuong_hieu_cung_cap'])));
                    foreach ($dsThNcc as $thNcc) {
                        $thNccLow = mb_strtolower($thNcc, 'UTF-8');
                        if ($thSp !== '' && $thNccLow !== '' && (mb_strpos($thSp, $thNccLow) !== false || mb_strpos($thNccLow, $thSp) !== false)) {
                            $matchedId = (int)$nccRow['id'];
                            break 2;
                        }
                    }
                }
                // Nếu thương hiệu chưa nằm trong danh sách mẫu thì phân bổ đều vào các NCC đang có
                if ($matchedId === null) {
                    $matchedId = (int)$fallbackIds[$idxSp % count($fallbackIds)];
                }
                $stGan->execute([$matchedId, (int)$spRow['id']]);
            }
        }
    }

    // Tạo 25 người dùng ảo (chạy 1 lần, không trùng lặp) để làm phong phú biểu đồ tăng trưởng người dùng
    $daCoUserAo = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE email = 'khach.demo01@gmail.com'")->fetchColumn();
    if ($daCoUserAo === 0) {
        $dsTenAo = [
            ['Nguyễn Minh Khang', '0912345601', '12 Trần Duy Hưng, Cầu Giấy, Hà Nội'],
            ['Trần Ngọc Anh', '0912345602', '45 Lê Lợi, Quận 1, TP. Hồ Chí Minh'],
            ['Lê Hoàng Phúc', '0912345603', '88 Nguyễn Văn Linh, Hải Châu, TP. Đà Nẵng'],
            ['Phạm Thảo Vy', '0912345604', '21 Lạch Tray, Ngô Quyền, TP. Hải Phòng'],
            ['Hoàng Gia Bảo', '0912345605', '105 Đại lộ Hòa Bình, Ninh Kiều, TP. Cần Thơ'],
            ['Vũ Khánh Linh', '0912345606', '34 Hùng Vương, TP. Huế'],
            ['Đặng Quốc Huy', '0912345607', '67 Phan Đình Phùng, Ba Đình, Hà Nội'],
            ['Bùi Thanh Trúc', '0912345608', '190 Võ Văn Tần, Quận 3, TP. Hồ Chí Minh'],
            ['Đỗ Tuấn Kiệt', '0912345609', '52 Nguyễn Trãi, Thanh Xuân, Hà Nội'],
            ['Ngô Phương Nhi', '0912345610', '77 Cách Mạng Tháng 8, Quận 10, TP. Hồ Chí Minh'],
            ['Dương Anh Tuấn', '0912345611', '14 Quang Trung, Hoàn Kiếm, Hà Nội'],
            ['Lý Bảo Trâm', '0912345612', '209 Điện Biên Phủ, Bình Thạnh, TP. Hồ Chí Minh'],
            ['Trịnh Đức Mạnh', '0912345613', '39 Lê Duẩn, Hải Châu, TP. Đà Nẵng'],
            ['Mai Hồng Nhung', '0912345614', '81 Nguyễn Huệ, Quận 1, TP. Hồ Chí Minh'],
            ['Phan Nhật Minh', '0912345615', '118 Giảng Võ, Đống Đa, Hà Nội'],
            ['Tạ Quỳnh Chi', '0912345616', '26 Trần Phú, Nha Trang, Khánh Hòa'],
            ['Hồ Văn Sơn', '0912345617', '63 Phan Châu Trinh, TP. Đà Nẵng'],
            ['Chu Mỹ Duyên', '0912345618', '154 Nguyễn Thị Minh Khai, Quận 3, TP. Hồ Chí Minh'],
            ['Lâm Thế Vinh', '0912345619', '92 Phố Huế, Hai Bà Trưng, Hà Nội'],
            ['Đinh Hải Yến', '0912345620', '44 Bạch Đằng, Hải Châu, TP. Đà Nẵng'],
            ['Cao Tiến Đạt', '0912345621', '173 Xã Đàn, Đống Đa, Hà Nội'],
            ['Tô Minh Thư', '0912345622', '58 Pasteur, Quận 1, TP. Hồ Chí Minh'],
            ['Vương Thành Long', '0912345623', '31 Nguyễn Văn Cừ, Long Biên, Hà Nội'],
            ['Kiều Diễm Quỳnh', '0912345624', '99 Hai Bà Trưng, Quận 1, TP. Hồ Chí Minh'],
            ['Hà Quang Vinh', '0912345625', '120 Cầu Giấy, Cầu Giấy, Hà Nội'],
        ];
        // Phân bổ ngày đăng ký trải đều trong 30 ngày gần nhất và các tháng trước trong năm
        $offsetsNgay = [0, 0, 1, 2, 3, 4, 5, 6, 8, 10, 12, 15, 18, 21, 24, 27, 40, 65, 95, 125, 160, 195, 230, 265, 300];
        $mkHash = password_hash('123456', PASSWORD_DEFAULT);
        $stInsUser = $pdo->prepare("INSERT INTO users (ten, email, mat_khau, vai_tro, sdt, dia_chi, ma_khoi_phuc, ngay_tao) VALUES (?, ?, ?, 'khach', ?, ?, ?, ?)");
        foreach ($dsTenAo as $idx => $uInfo) {
            $emailAo = 'khach.demo' . str_pad((string)($idx + 1), 2, '0', STR_PAD_LEFT) . '@gmail.com';
            $maKpAo = 'VIP-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4)) . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
            $ngayDk = date('Y-m-d H:i:s', strtotime('-' . $offsetsNgay[$idx] . ' days -' . (($idx * 37) % 12) . ' hours'));
            $stInsUser->execute([$uInfo[0], $emailAo, $mkHash, $uInfo[1], $uInfo[2], $maKpAo, $ngayDk]);
        }
    }

    // Tạo dữ liệu doanh số & đơn hàng mẫu cho 30 ngày, 4 quý và 5 năm gần nhất (chỉ chạy 1 lần)
    $daCoDonMau = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE ghi_chu = 'Đơn hàng mẫu thống kê'")->fetchColumn();
    if ($daCoDonMau === 0) {
        $demoUsers = $pdo->query("SELECT id, ten, sdt, dia_chi FROM users WHERE vai_tro = 'khach' ORDER BY id DESC LIMIT 25")->fetchAll(PDO::FETCH_ASSOC);
        $demoProds = $pdo->query("SELECT id, gia FROM products WHERE gia > 0 ORDER BY id ASC LIMIT 20")->fetchAll(PDO::FETCH_ASSOC);
        if ($demoUsers && $demoProds) {
            $stInsOrd = $pdo->prepare("INSERT INTO orders (user_id, ten_nguoi_nhan, sdt, dia_chi, tong_tien, trang_thai, phuong_thuc, thanh_toan, ghi_chu, ngay_tao) VALUES (?,?,?,?,?,'Hoàn thành',?,'da','Đơn hàng mẫu thống kê',?)");
            $stInsItem = $pdo->prepare("INSERT INTO order_items (order_id, product_id, so_luong, gia) VALUES (?,?,?,?)");
            $homNayTs = time();
            $namNay = (int)date('Y', $homNayTs);
            $thangNay = (int)date('n', $homNayTs);

            $taoDonMau = function ($ngayStr, $seed) use ($pdo, $demoUsers, $demoProds, $stInsOrd, $stInsItem) {
                $u = $demoUsers[$seed % count($demoUsers)];
                $soMatHang = ($seed % 3 === 0) ? 2 : 1;
                $tongTien = 0;
                $itemsToAdd = [];
                for ($k = 0; $k < $soMatHang; $k++) {
                    $pr = $demoProds[($seed * 3 + $k * 5) % count($demoProds)];
                    $sl = (($seed + $k) % 4 === 0) ? 2 : 1;
                    $gia = (int)$pr['gia'];
                    $tongTien += $gia * $sl;
                    $itemsToAdd[] = [(int)$pr['id'], $sl, $gia];
                }
                $pt = ($seed % 2 === 0) ? 'ck' : 'cod';
                $sdt = !empty($u['sdt']) ? $u['sdt'] : '0912345678';
                $diaChi = !empty($u['dia_chi']) ? $u['dia_chi'] : 'Hà Nội';
                $stInsOrd->execute([(int)$u['id'], $u['ten'], $sdt, $diaChi, $tongTien, $pt, $ngayStr]);
                $oid = (int)$pdo->lastInsertId();
                foreach ($itemsToAdd as $it) {
                    $stInsItem->execute([$oid, $it[0], $it[1], $it[2]]);
                }
            };

            $seedIdx = 1;
            // 1) Doanh số 30 ngày gần nhất (phủ đều hôm nay, 7 ngày và 30 ngày)
            $ngayTrong30 = [0, 0, 1, 2, 3, 4, 5, 6, 8, 9, 11, 13, 14, 16, 18, 20, 22, 24, 26, 28, 29];
            foreach ($ngayTrong30 as $dOff) {
                $ngay = date('Y-m-d', strtotime("-{$dOff} days")) . ' ' . str_pad((string)(9 + ($seedIdx % 11)), 2, '0', STR_PAD_LEFT) . ':15:00';
                $taoDonMau($ngay, $seedIdx++);
            }

            // 2) Doanh số đủ 4 quý (12 tháng) của năm hiện tại
            for ($m = 1; $m <= 12; $m++) {
                $soDonThang = ($m <= $thangNay) ? 3 : 2;
                for ($c = 0; $c < $soDonThang; $c++) {
                    $ngayTrongThang = min(25, 5 + $c * 8);
                    // Tránh ngày tương lai xa nếu đang ở tháng hiện tại
                    if ($m === $thangNay) {
                        $ngayTrongThang = max(1, min((int)date('j'), $ngayTrongThang));
                    }
                    if ($m > $thangNay) continue;
                    $ngay = sprintf('%04d-%02d-%02d %02d:30:00', $namNay, $m, $ngayTrongThang, 10 + ($seedIdx % 9));
                    $taoDonMau($ngay, $seedIdx++);
                }
            }

            // 3) Doanh số 4 năm trước (để biểu đồ 5 năm gần nhất có đường tăng trưởng đẹp)
            for ($y = $namNay - 4; $y <= $namNay - 1; $y++) {
                $soDonNam = 5 + ($y - ($namNay - 4)) * 2; // tăng dần qua các năm
                for ($c = 0; $c < $soDonNam; $c++) {
                    $m = ($c % 12) + 1;
                    $ngay = sprintf('%04d-%02d-%02d 14:20:00', $y, $m, 10 + ($c % 15));
                    $taoDonMau($ngay, $seedIdx++);
                }
            }
        }
    }

    // Bảng Phiếu nhập kho gắn với Nhà cung cấp
    if (!bangTonTai($pdo, 'stock_imports')) {
        $pdo->exec("CREATE TABLE stock_imports (
            id INT AUTO_INCREMENT PRIMARY KEY,
            ma_phieu VARCHAR(30) NOT NULL,
            supplier_id INT NULL,
            product_id INT NOT NULL,
            so_luong INT NOT NULL,
            gia_nhap INT NOT NULL,
            tong_tien INT NOT NULL,
            nguoi_nhap VARCHAR(100) NULL,
            ghi_chu VARCHAR(255) NULL,
            ngay_nhap TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");
        $supIds = $pdo->query("SELECT id FROM suppliers ORDER BY id ASC")->fetchAll(PDO::FETCH_COLUMN);
        $spMau = $pdo->query("SELECT id, gia, supplier_id FROM products WHERE gia > 0 ORDER BY id ASC LIMIT 6")->fetchAll(PDO::FETCH_ASSOC);
        if ($spMau) {
            $stImp = $pdo->prepare("INSERT INTO stock_imports (ma_phieu, supplier_id, product_id, so_luong, gia_nhap, tong_tien, nguoi_nhap, ghi_chu, ngay_nhap) VALUES (?,?,?,?,?,?,?,?,?)");
            foreach ($spMau as $idx => $sp) {
                $sl = 15 + ($idx * 5);
                $giaNhap = (int)(round(((int)$sp['gia'] * 0.65) / 10000) * 10000);
                $sid = !empty($sp['supplier_id']) ? (int)$sp['supplier_id'] : ($supIds ? (int)$supIds[$idx % count($supIds)] : null);
                $ngayImp = date('Y-m-d H:i:s', strtotime('-' . (25 - $idx * 4) . ' days'));
                $maPhieu = 'PNK-' . date('Ymd', strtotime($ngayImp)) . '-' . str_pad((string)($idx + 1), 3, '0', STR_PAD_LEFT);
                $stImp->execute([$maPhieu, $sid, (int)$sp['id'], $sl, $giaNhap, $sl * $giaNhap, 'Quản trị viên', 'Nhập lô chính hãng có hóa đơn VAT', $ngayImp]);
            }
        }
    }

    // Nâng cấp bảng stock_imports: Theo dõi tiến độ giao hàng, bao giờ có hàng, thời gian nhận thực tế, phương thức giao & mã vận đơn
    themCot($pdo, 'stock_imports', 'trang_thai_giao', "VARCHAR(30) NOT NULL DEFAULT 'da_nhap'");
    themCot($pdo, 'stock_imports', 'ngay_du_kien', 'DATE NULL');
    themCot($pdo, 'stock_imports', 'ngay_nhan_thuc_te', 'DATETIME NULL');
    themCot($pdo, 'stock_imports', 'phuong_thuc_giao', 'VARCHAR(100) NULL');
    themCot($pdo, 'stock_imports', 'ma_van_don', 'VARCHAR(60) NULL');
    themCot($pdo, 'stock_imports', 'da_cong_kho', 'TINYINT(1) NOT NULL DEFAULT 1');

    // Cập nhật thông tin giao hàng cho các phiếu nhập cũ chưa có ngày dự kiến & tạo 2 lô hàng mẫu đang trên đường về kho
    $impChuaCoNgay = $pdo->query("SELECT si.id, si.ngay_nhap, COALESCE(s.thoi_gian_giao, 3) AS tg, COALESCE(s.phuong_thuc_van_chuyen, 'Kho nội địa giao nhanh') AS pt
        FROM stock_imports si LEFT JOIN suppliers s ON s.id = si.supplier_id
        WHERE si.ngay_du_kien IS NULL")->fetchAll(PDO::FETCH_ASSOC);
    if ($impChuaCoNgay) {
        $stUpImp = $pdo->prepare("UPDATE stock_imports SET ngay_du_kien = ?, ngay_nhan_thuc_te = ?, phuong_thuc_giao = ?, ma_van_don = ? WHERE id = ?");
        foreach ($impChuaCoNgay as $rImp) {
            $tsNhap = strtotime($rImp['ngay_nhap']) ?: time();
            $tg = max(1, (int)$rImp['tg']);
            $ngayDk = date('Y-m-d', strtotime("+{$tg} days", $tsNhap));
            $ngayNhan = date('Y-m-d H:i:s', strtotime("+{$tg} days +2 hours", $tsNhap));
            $mvd = 'AWB-' . date('ym', $tsNhap) . '-' . str_pad((string)$rImp['id'], 4, '0', STR_PAD_LEFT);
            $stUpImp->execute([$ngayDk, $ngayNhan, $rImp['pt'], $mvd, (int)$rImp['id']]);
        }
    }

    $soLoDangVe = (int)$pdo->query("SELECT COUNT(*) FROM stock_imports WHERE trang_thai_giao IN ('da_dat', 'dang_giao')")->fetchColumn();
    $daTaoLoMau = (int)$pdo->query("SELECT COUNT(*) FROM stock_imports WHERE ma_van_don LIKE 'AIR-PARIS-%' OR ma_van_don LIKE 'DHL-EU-%'")->fetchColumn();
    if ($soLoDangVe === 0 && $daTaoLoMau === 0) {
        $spMauWait = $pdo->query("SELECT p.id, p.gia, p.supplier_id, COALESCE(s.thoi_gian_giao, 4) AS tg, COALESCE(s.phuong_thuc_van_chuyen, 'Đường bay Air Cargo Quốc tế') AS pt
            FROM products p LEFT JOIN suppliers s ON s.id = p.supplier_id
            WHERE p.gia > 0 ORDER BY p.ton_kho ASC, p.id DESC LIMIT 2")->fetchAll(PDO::FETCH_ASSOC);
        if ($spMauWait) {
            $stWait = $pdo->prepare("INSERT INTO stock_imports (ma_phieu, supplier_id, product_id, so_luong, gia_nhap, tong_tien, nguoi_nhap, ghi_chu, ngay_nhap, trang_thai_giao, ngay_du_kien, ngay_nhan_thuc_te, phuong_thuc_giao, ma_van_don, da_cong_kho) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,0)");
            foreach ($spMauWait as $idxW => $spW) {
                $slW = 20 + $idxW * 10;
                $giaW = (int)(round(((int)$spW['gia'] * 0.65) / 10000) * 10000);
                $ngayDatW = date('Y-m-d H:i:s', strtotime('-' . (2 - $idxW) . ' days'));
                $ngayVeDk = date('Y-m-d', strtotime('+' . ($idxW === 0 ? 1 : 3) . ' days'));
                $ttGiao = ($idxW === 0) ? 'dang_giao' : 'da_dat';
                $mvdW = ($idxW === 0) ? ('AIR-PARIS-' . date('md') . '01') : ('DHL-EU-' . date('md') . '02');
                $ghiChuW = ($idxW === 0) ? 'Lô hàng đang bay về kho TP.HCM, dự kiến mai cập bến' : 'Đã lên đơn đặt hàng nhà cung cấp, chờ xuất kho';
                $maPhieuW = 'PNK-' . date('Ymd') . '-W0' . ($idxW + 1);
                $stWait->execute([$maPhieuW, $spW['supplier_id'] ?: 1, (int)$spW['id'], $slW, $giaW, $slW * $giaW, 'Quản trị viên', $ghiChuW, $ngayDatW, $ttGiao, $ngayVeDk, null, $spW['pt'], $mvdW]);
            }
        }
    }

    // Tự động cấp Mã Khôi Phục Cá Nhân (VIP-XXXX-XXXX) cho tài khoản chưa có
    $dsChuaCoMa = $pdo->query("SELECT id FROM users WHERE ma_khoi_phuc IS NULL OR ma_khoi_phuc = ''")->fetchAll(PDO::FETCH_COLUMN);
    if ($dsChuaCoMa) {
        $stUpMa = $pdo->prepare("UPDATE users SET ma_khoi_phuc = ? WHERE id = ?");
        foreach ($dsChuaCoMa as $uidMa) {
            $maKp = 'VIP-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4)) . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
            $stUpMa->execute([$maKp, (int)$uidMa]);
        }
    }

    // Bảng nhật ký bảo mật & lịch sử đăng nhập
    if (!bangTonTai($pdo, 'security_logs')) {
        $pdo->exec("CREATE TABLE security_logs (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NULL,
            email VARCHAR(150) NULL,
            hanh_dong VARCHAR(60) NOT NULL,
            trang_thai VARCHAR(20) NOT NULL DEFAULT 'ok',
            ip VARCHAR(45) NULL,
            thiet_bi VARCHAR(255) NULL,
            chi_tiet VARCHAR(255) NULL,
            ngay_tao TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");
    }

    // Bảng cấu hình cửa hàng
    if (!bangTonTai($pdo, 'settings')) {
        $pdo->exec("CREATE TABLE settings (
            khoa VARCHAR(60) PRIMARY KEY,
            gia_tri TEXT
        )");
    }

    // Bảng đánh giá (phòng khi chưa import update.sql)
    if (!bangTonTai($pdo, 'reviews')) {
        $pdo->exec("CREATE TABLE reviews (
            id INT AUTO_INCREMENT PRIMARY KEY,
            product_id INT NOT NULL,
            user_id INT NOT NULL,
            so_sao TINYINT NOT NULL,
            noi_dung VARCHAR(500),
            ngay_tao TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY mot_danh_gia (product_id, user_id),
            FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        )");
    }

    // Mã giảm giá
    if (!bangTonTai($pdo, 'coupons')) {
        $pdo->exec("CREATE TABLE coupons (
            id INT AUTO_INCREMENT PRIMARY KEY,
            ma VARCHAR(30) NOT NULL UNIQUE,
            loai VARCHAR(10) NOT NULL,
            gia_tri INT NOT NULL,
            don_toi_thieu INT NOT NULL DEFAULT 0,
            con_lai INT NOT NULL DEFAULT 100,
            hoat_dong TINYINT(1) NOT NULL DEFAULT 1
        )");
        $st = $pdo->prepare("INSERT INTO coupons (ma, loai, gia_tri, don_toi_thieu, con_lai) VALUES (?,?,?,?,?)");
        $st->execute(['CHAOBAN10', 'phantram', 10, 0, 100]);
        $st->execute(['GIAM100K', 'sotien', 100000, 1000000, 100]);
    }

    // Bổ sung cột mới cho reviews và coupons
    themCot($pdo, 'reviews', 'phan_hoi_admin', 'VARCHAR(500) NULL');
    themCot($pdo, 'reviews', 'ngay_phan_hoi', 'DATETIME NULL');
    themCot($pdo, 'coupons', 'ngay_bat_dau', 'DATE NULL');
    themCot($pdo, 'coupons', 'han_dung', 'DATE NULL');
    themCot($pdo, 'coupons', 'gioi_han_user', 'INT NOT NULL DEFAULT 1');

    // Gán thời hạn mặc định cho các mã giảm giá chưa có ngày bắt đầu / hạn dùng
    $pdo->exec("UPDATE coupons SET ngay_bat_dau = CURDATE() WHERE ngay_bat_dau IS NULL");
    $pdo->exec("UPDATE coupons SET han_dung = DATE_ADD(CURDATE(), INTERVAL 30 DAY) WHERE han_dung IS NULL");

    // Bổ sung thêm các mã voucher mẫu nếu chưa có
    $stCheckCp = $pdo->prepare("INSERT IGNORE INTO coupons (ma, loai, gia_tri, don_toi_thieu, con_lai, hoat_dong) VALUES (?,?,?,?,?,1)");
    $stCheckCp->execute(['CHAOBAN10', 'phantram', 10, 0, 100]);
    $stCheckCp->execute(['GIAM100K', 'sotien', 100000, 1000000, 100]);
    $stCheckCp->execute(['HE2026', 'sotien', 50000, 500000, 100]);
    $stCheckCp->execute(['VIP200K', 'sotien', 200000, 2500000, 50]);

    // Bảng tin nhắn liên hệ & yêu cầu tư vấn mùi hương
    if (!bangTonTai($pdo, 'contact_messages')) {
        $pdo->exec("CREATE TABLE contact_messages (
            id INT AUTO_INCREMENT PRIMARY KEY,
            ho_ten VARCHAR(100) NOT NULL,
            sdt VARCHAR(25) NOT NULL,
            email VARCHAR(150) NULL,
            chu_de VARCHAR(120) NULL,
            noi_dung TEXT NOT NULL,
            trang_thai VARCHAR(20) NOT NULL DEFAULT 'moi',
            ngay_tao TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");
    }

    // Chuẩn hóa dữ liệu sản phẩm test & bổ sung ảnh bài viết, đánh giá mẫu, tin nhắn mẫu
    $pdo->exec("UPDATE products SET
        ten = 'Penhaligon''s The Tragedy of Lord George EDP',
        thuong_hieu = 'Penhaligon''s',
        gia = 6450000,
        gia_cu = 6950000,
        dung_tich = 75,
        gioi_tinh = 'nam',
        nhom_huong = 'Hương gỗ phương Đông',
        huong_dau = 'Rượu Brandy, Hương gỗ',
        huong_giua = 'Xà phòng cạo râu truyền thống',
        huong_cuoi = 'Đậu Tonka, Hổ phách',
        mo_ta = 'Biểu tượng quý tộc Anh Quốc sang trọng, lịch lãm với hương rượu Brandy và đậu Tonka ấm áp.',
        hinh_anh = 'assets/uploads/sp_6ace83fd65a0a.jpg'
        WHERE id = 24 AND ten = 'BanhDauXanh'");
    $pdo->exec("UPDATE products SET gia = 2250000 WHERE id = 25 AND gia > 10000000");
    $pdo->exec("UPDATE products SET nhom_huong = 'Hương hổ phách phương Đông', gia = 2490000 WHERE id = 38 AND nhom_huong = 'bạch xà'");

    $pdo->exec("UPDATE articles SET hinh_anh = 'assets/uploads/banner_ysl.jpg' WHERE id = 1 AND (hinh_anh IS NULL OR hinh_anh = '')");
    $pdo->exec("UPDATE articles SET hinh_anh = 'assets/uploads/banner_birkholz.jpg' WHERE id = 2 AND (hinh_anh IS NULL OR hinh_anh = '')");
    $pdo->exec("UPDATE articles SET hinh_anh = 'assets/uploads/sp_6ace7b50b2328.jpg' WHERE id = 3 AND (hinh_anh IS NULL OR hinh_anh = '')");

    $soBai = (int)$pdo->query("SELECT COUNT(*) FROM articles")->fetchColumn();
    if ($soBai < 6) {
        $stArt = $pdo->prepare("INSERT INTO articles (tieu_de, tom_tat, noi_dung, hinh_anh) VALUES (?, ?, ?, ?)");
        $stArt->execute([
            'Top 5 chai nước hoa Niche đáng thử nhất năm 2026',
            'Khám phá những tuyệt tác mùi hương độc bản từ Le Labo, Creed, Maison Francis Kurkdjian và Parfums de Marly.',
            "Nước hoa Niche là dòng nước hoa nghệ thuật được điều chế từ nguồn nguyên liệu quý hiếm, mang dấu ấn cá nhân rõ nét.\n\n1. Le Labo Santal 33 & Another 13\nHai biểu tượng đương đại với nốt gỗ đàn hương, da thuộc và xạ hương sạch sẽ, biến chuyển độc đáo theo từng làn da.\n\n2. Creed Aventus\nHương dứa nướng quyện khói gỗ bạch dương và long diên hương – biểu tượng của sự thành đạt và quyền lực.\n\n3. MFK Baccarat Rouge 540\nSự giao thoa lấp lánh giữa nghệ tây, hoa nhài và nhựa gỗ hổ phách, lưu hương bền bỉ suốt ngày dài.\n\n4. Parfums de Marly Layton & Delina\nBộ đôi vương giả nước Pháp cho cả nam và nữ, kết hợp nét cổ điển quý tộc với tinh thần hiện đại.",
            'assets/uploads/sp_6ace939f3b1f3.jpg'
        ]);
        $stArt->execute([
            'Bí quyết xịt nước hoa đúng điểm mạch để thơm suốt 12 giờ',
            'Vị trí xịt, độ ẩm làn da và thời điểm sử dụng quyết định tới 50% độ bám tỏa của chai nước hoa bạn dùng.',
            "1. Dưỡng ẩm da trước khi xịt\nLàn da đủ ẩm giữ phân tử hương tốt gấp đôi làn da khô. Hãy thoa một lớp kem dưỡng không mùi hoặc vaseline mỏng trước khi xịt.\n\n2. Xịt vào các điểm mạch đập\nSau tai, gáy, hõm ngực, cổ tay và mặt trong khuỷu tay là những vùng tỏa nhiệt nhẹ giúp hương thơm khuếch tán tự nhiên.\n\n3. Tuyệt đối không chà xát cổ tay\nThói quen xịt rồi chà hai cổ tay vào nhau làm vỡ liên kết tầng hương đầu và hương giữa, khiến mùi hương nhanh bay hơn.\n\n4. Xịt ngay sau khi tắm\nKhi lỗ chân lông còn thoáng sạch và da còn ẩm mịn là thời điểm vàng để nước hoa bám lâu nhất.",
            'assets/uploads/sp_6ace95894c679.jpg'
        ]);
        $stArt->execute([
            'Nên mua nước hoa Chiết 10ml hay chai Fullbox?',
            'Giải đáp ưu nhược điểm của nước hoa chiết thử mùi và chai nguyên bản để bạn tối ưu ngân sách.',
            "1. Khi nào nên chọn bản Chiết 10ml / 20ml?\n- Khi bạn muốn trải nghiệm thử mùi hương mới trên da vài ngày trước khi đầu tư chai lớn.\n- Khi bạn thường xuyên đi du lịch, công tác hoặc muốn bỏ túi xách mang theo dặm lại trong ngày.\n- Khi bạn thích thay đổi nhiều mùi hương theo trang phục và thời tiết.\n\n2. Khi nào nên chọn chai Fullbox 100ml?\n- Khi bạn đã tìm được mùi hương 'chân ái' dùng hằng ngày.\n- Khi mua làm quà tặng sang trọng, chỉn chu hoặc trưng bày bộ sưu tập cá nhân.",
            'assets/uploads/sp_6ace941aaf228.jpg'
        ]);
    }

    $soTin = (int)$pdo->query("SELECT COUNT(*) FROM contact_messages")->fetchColumn();
    if ($soTin === 0) {
        $stMsg = $pdo->prepare("INSERT INTO contact_messages (ho_ten, sdt, email, chu_de, noi_dung, trang_thai) VALUES (?, ?, ?, ?, ?, ?)");
        $stMsg->execute(['Nguyễn Minh Anh', '0987 654 321', 'minhanh@gmail.com', 'Tư vấn chọn mùi hương phù hợp', 'Mình muốn tìm nước hoa nữ đi làm văn phòng máy lạnh, thích tông hoa cỏ hoặc trà trắng nhẹ nhàng, ngân sách khoảng 3 triệu.', 'moi']);
        $stMsg->execute(['Trần Quốc Bảo', '0912 345 678', 'quocbao@gmail.com', 'Tư vấn chọn nước hoa làm quà tặng', 'Shop tư vấn giúp mình 1 chai nước hoa tặng sinh nhật bạn gái 24 tuổi, phong cách ngọt ngào quyến rũ kèm gói quà nhé.', 'moi']);
        $stMsg->execute(['Lê Hoàng Nam', '0905 112 233', 'hoangnam@gmail.com', 'Hỏi về đơn hàng & vận chuyển', 'Mình ở Cầu Giấy, Hà Nội đặt chai Dior Sauvage EDP hôm nay thì khi nào nhận được hàng vậy shop?', 'da_xem']);
    }

    $soRev = (int)$pdo->query("SELECT COUNT(*) FROM reviews")->fetchColumn();
    if ($soRev < 10) {
        $userIds = $pdo->query("SELECT id FROM users ORDER BY id")->fetchAll(PDO::FETCH_COLUMN);
        $prodIds = $pdo->query("SELECT id FROM products ORDER BY id LIMIT 20")->fetchAll(PDO::FETCH_COLUMN);
        $mauNhanXet = [
            [5, 'Mùi hương sang trọng, lưu hương trên da mình được hơn 8 tiếng. Đóng gói rất cẩn thận!'],
            [5, 'Hàng chuẩn chính hãng, check batch code đầy đủ. Tầng hương cuối gỗ và vani cực kỳ cuốn.'],
            [5, 'Mình mua bản chiết 10ml thử trước mà ưng quá phải quay lại chốt luôn chai Fullbox 100ml.'],
            [4, 'Mùi hương thanh lịch, đi làm văn phòng ai cũng khen thơm dịu nhẹ dễ chịu.'],
            [5, 'Giao hàng nhanh, tư vấn nhiệt tình, hộp quà gói rất đẹp để tặng sinh nhật.'],
            [5, 'Độ tỏa hương vừa phải, tinh tế, xịt từ sáng đi làm đến tối về vẫn còn thoang thoảng.'],
        ];
        if ($userIds && $prodIds) {
            $stRev = $pdo->prepare("INSERT IGNORE INTO reviews (product_id, user_id, so_sao, noi_dung) VALUES (?, ?, ?, ?)");
            foreach ($prodIds as $idx => $pid) {
                $uid = $userIds[$idx % count($userIds)];
                $nx = $mauNhanXet[$idx % count($mauNhanXet)];
                $stRev->execute([$pid, $uid, $nx[0], $nx[1]]);
            }
        }
    }

    // Yêu thích
    if (!bangTonTai($pdo, 'wishlist')) {
        $pdo->exec("CREATE TABLE wishlist (
            user_id INT NOT NULL,
            product_id INT NOT NULL,
            PRIMARY KEY (user_id, product_id),
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
        )");
    }

    // Bài viết tư vấn
    if (!bangTonTai($pdo, 'articles')) {
        $pdo->exec("CREATE TABLE articles (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tieu_de VARCHAR(200) NOT NULL,
            tom_tat VARCHAR(300),
            noi_dung TEXT NOT NULL,
            hinh_anh VARCHAR(255),
            ngay_tao TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");
        $st = $pdo->prepare("INSERT INTO articles (tieu_de, tom_tat, noi_dung) VALUES (?,?,?)");
        $st->execute([
            'Cách chọn nước hoa phù hợp với bạn',
            'Vài bước đơn giản giúp bạn chọn được mùi hương hợp với phong cách, dịp sử dụng và thời tiết.',
            "1. Xác định dịp sử dụng\nNước hoa đi làm nên nhẹ nhàng, tươi mát. Nước hoa đi hẹn hò hoặc dự tiệc có thể ngọt, ấm và nổi bật hơn.\n\n2. Chọn nhóm hương bạn thích\nNhóm tươi mát (cam chanh, hương biển) hợp ngày nóng. Nhóm hoa cỏ dịu dàng, nữ tính. Nhóm gỗ và cay nam tính, lịch lãm. Nhóm ngọt (vani, hổ phách) ấm áp, quyến rũ.\n\n3. Thử trên da và chờ đủ lâu\nHương đầu bay hơi nhanh, hương giữa và hương cuối mới là mùi đọng lại trên da. Hãy xịt thử lên cổ tay và chờ khoảng 20 đến 30 phút để cảm nhận trọn vẹn.\n\n4. Đừng thử quá nhiều mùi một lúc\nMũi sẽ nhanh mệt, bạn nên thử tối đa 3 mùi mỗi lần.\n\n5. Cân nhắc thời tiết và ngân sách\nMùa hè nên chọn mùi nhẹ, tươi. Mùa lạnh hợp mùi ấm, ngọt, đậm. Hãy chọn mức giá phù hợp, bạn có thể bắt đầu với chai nhỏ hoặc chai chiết để dùng thử."
        ]);
        $st->execute([
            'Phân biệt EDT, EDP và Parfum',
            'Sự khác nhau giữa các loại nồng độ nước hoa và cách chọn loại phù hợp.',
            "Nồng độ tinh dầu quyết định độ lưu hương và độ tỏa hương của nước hoa. Con số dưới đây mang tính tham khảo, mỗi hãng có thể khác nhau đôi chút.\n\nEau de Toilette (EDT)\nChứa khoảng 5 đến 15 phần trăm tinh dầu. Mùi nhẹ, tươi, dễ chịu, hợp đi làm và thời tiết nóng, nhưng lưu hương ngắn hơn.\n\nEau de Parfum (EDP)\nChứa khoảng 15 đến 20 phần trăm tinh dầu. Lưu hương lâu hơn EDT, dùng được nhiều dịp nên rất phổ biến.\n\nParfum (Extrait de Parfum)\nChứa khoảng 20 đến 30 phần trăm tinh dầu. Mùi đậm, lưu hương rất lâu, thường dành cho buổi tối hoặc dịp đặc biệt. Giá thường cao hơn.\n\nNồng độ cao hơn không có nghĩa là tốt hơn cho mọi hoàn cảnh. Hãy chọn theo dịp sử dụng và sở thích của bạn."
        ]);
        $st->execute([
            'Cách bảo quản nước hoa để giữ mùi lâu',
            'Những lưu ý đơn giản để chai nước hoa luôn giữ được chất lượng.',
            "1. Tránh ánh nắng và nhiệt độ cao\nÁnh sáng và nhiệt làm tinh dầu biến đổi, mùi hương nhanh xuống cấp. Không để nước hoa trong xe hơi hoặc cạnh cửa sổ có nắng.\n\n2. Tránh nơi ẩm\nPhòng tắm có độ ẩm và nhiệt độ thay đổi liên tục, không phải nơi lý tưởng để cất nước hoa.\n\n3. Đậy nắp kín và giữ hộp\nHộp giúp chắn sáng. Luôn đậy nắp sau khi dùng để hạn chế bay hơi và oxy hóa.\n\n4. Xịt đúng cách\nXịt cách da khoảng 15 đến 20 cm vào các điểm mạch như cổ tay, cổ, sau tai. Không chà xát hai cổ tay vì có thể làm mùi thay đổi nhanh hơn.\n\n5. Chú ý thay đổi mùi\nNếu mùi trở nên chua, gắt hoặc màu sậm bất thường, có thể nước hoa đã xuống cấp."
        ]);
    }

    // Khởi tạo dữ liệu thời gian vận chuyển & ngày dự kiến giao cho các đơn "Đang giao" hiện có nếu đang trống
    $dsDonDangGiao = $pdo->query("SELECT id, tinh_thanh, dia_chi, ngay_tao FROM orders WHERE trang_thai = 'Đang giao' AND ngay_giao_du_kien IS NULL")->fetchAll(PDO::FETCH_ASSOC);
    if ($dsDonDangGiao) {
        $stUpShip = $pdo->prepare("UPDATE orders SET ngay_bat_dau_giao = ?, ngay_giao_du_kien = ?, don_vi_vc = ?, ma_van_don = ? WHERE id = ?");
        foreach ($dsDonDangGiao as $idxDg => $rDg) {
            $tinhDg = trim((string)($rDg['tinh_thanh'] ?? ''));
            $isHN = ($tinhDg === 'Hà Nội' || mb_stripos((string)$rDg['dia_chi'], 'Hà Nội') !== false);
            $soNgayCong = $isHN ? 2 : (($idxDg % 2 === 0) ? 3 : 4);
            $donViM = $isHN ? 'Giao nhanh Nội đô' : (($idxDg % 2 === 0) ? 'GHN Express' : 'Viettel Post');
            $tsTao = strtotime($rDg['ngay_tao']);
            // Nếu đơn mẫu tạo quá lâu trong quá khứ thì đặt mốc xuất kho gần đây để hiển thị tiến trình đang giao hợp lý
            $tsBatDau = ($tsTao < strtotime('-3 days')) ? strtotime('-1 day 09:30:00') : $tsTao;
            $ngayBD = date('Y-m-d H:i:s', $tsBatDau);
            $ngayDK = date('Y-m-d', strtotime("+{$soNgayCong} days", $tsBatDau));
            $maVD = 'VN' . date('ym', $tsBatDau) . str_pad((string)$rDg['id'], 4, '0', STR_PAD_LEFT);
            $stUpShip->execute([$ngayBD, $ngayDK, $donViM, $maVD, (int)$rDg['id']]);
        }
    }
}
