<?php
require 'config/db.php';
header('Content-Type: application/json; charset=utf-8');

$msg = trim((string)($_POST['msg'] ?? $_GET['msg'] ?? ''));
$contextPid = (int)($_POST['context_pid'] ?? $_GET['context_pid'] ?? 0);

if (isset($_POST['reset']) && $_POST['reset'] === '1') {
    unset($_SESSION['cb_ctx']);
    echo json_encode(['ok' => true], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($msg === '') {
    echo json_encode([
        'reply' => 'Xin chào! Mình là **Chuyên gia Mùi hương AI** của **' . TEN_SHOP . '**. Bạn có thể thử **Tư vấn 3 bước**, hỏi về chai đang xem, săn voucher hoặc để lại SĐT nhé!',
        'products' => [],
        'suggestions' => ['🎯 Tư vấn nhanh 3 bước', 'Top bán chạy nhất', 'Ưu đãi Đêm Hoàng Gia', 'Lấy mã giảm giá']
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

function botBoDau($str) {
    $str = mb_strtolower($str, 'UTF-8');
    $map = [
        'à'=>'a','á'=>'a','ạ'=>'a','ả'=>'a','ã'=>'a','â'=>'a','ầ'=>'a','ấ'=>'a','ậ'=>'a','ẩ'=>'a','ẫ'=>'a','ă'=>'a','ằ'=>'a','ắ'=>'a','ặ'=>'a','ẳ'=>'a','ẵ'=>'a',
        'è'=>'e','é'=>'e','ẹ'=>'e','ẻ'=>'e','ẽ'=>'e','ê'=>'e','ề'=>'e','ế'=>'e','ệ'=>'e','ể'=>'e','ễ'=>'e',
        'ì'=>'i','í'=>'i','ị'=>'i','ỉ'=>'i','ĩ'=>'i',
        'ò'=>'o','ó'=>'o','ọ'=>'o','ỏ'=>'o','õ'=>'o','ô'=>'o','ồ'=>'o','ố'=>'o','ộ'=>'o','ổ'=>'o','ỗ'=>'o','ơ'=>'o','ờ'=>'o','ớ'=>'o','ợ'=>'o','ở'=>'o','ỡ'=>'o',
        'ù'=>'u','ú'=>'u','ụ'=>'u','ủ'=>'u','ũ'=>'u','ư'=>'u','ừ'=>'u','ứ'=>'u','ự'=>'u','ử'=>'u','ữ'=>'u',
        'ỳ'=>'y','ý'=>'y','ỵ'=>'y','ỷ'=>'y','ỹ'=>'y','đ'=>'d',
    ];
    return strtr($str, $map);
}

function formatBotProduct($p, $matchPct = 0) {
    $gia = (int)$p['gia'];
    $giaCu = (int)($p['gia_cu'] ?? 0);
    $giamPT = ($giaCu > $gia) ? (int)round(($giaCu - $gia) / $giaCu * 100) : 0;
    $dt = (int)$p['dung_tich'];
    $giaChiet10 = ($dt >= 30) ? max(150000, (int)(round(($gia * 0.15) / 10000) * 10000)) : 0;
    return [
        'id' => (int)$p['id'],
        'ten' => $p['ten'],
        'thuong_hieu' => $p['thuong_hieu'],
        'dung_tich' => $dt . 'ml',
        'nhom_huong' => $p['nhom_huong'],
        'gia_fmt' => money($gia),
        'gia_cu_fmt' => $giamPT > 0 ? money($giaCu) : '',
        'giam_pt' => $giamPT,
        'gia_chiet_10' => $giaChiet10 > 0 ? money($giaChiet10) : '',
        'diem' => isset($p['diem']) && $p['diem'] !== null ? (float)$p['diem'] : 0,
        'so_dg' => (int)($p['so_dg'] ?? 0),
        'hop_gu' => $matchPct > 0 ? (int)$matchPct : 0,
        'anh' => !empty($p['hinh_anh']) ? urlAnh($p['hinh_anh']) : '',
        'url' => 'chi-tiet.php?id=' . (int)$p['id'],
    ];
}

function respondBot($reply, $products = [], $suggestions = []) {
    echo json_encode([
        'reply' => $reply,
        'products' => $products,
        'suggestions' => array_values(array_slice(array_unique($suggestions), 0, 4)),
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$qNorm = botBoDau($msg);
$ctx = $_SESSION['cb_ctx'] ?? ['gioi_tinh' => '', 'max_gia' => null, 'min_gia' => null, 'shown_ids' => [], 'mood' => ''];
$diemSub = "(SELECT ROUND(AVG(so_sao), 1) FROM reviews r WHERE r.product_id = p.id) AS diem,
            (SELECT COUNT(*) FROM reviews r WHERE r.product_id = p.id) AS so_dg";

// ===== 0. NHẬN DIỆN KHÁCH ĐỂ LẠI SĐT YÊU CẦU GỌI LẠI TƯ VẤN (LƯU VÀO CONTACT_MESSAGES) =====
if (preg_match('/(0[35789][0-9 .\-]{7,11})/', $msg, $mPhone) && !preg_match('/(don #|dh\d+)/', $qNorm)) {
    $sdtKhach = preg_replace('/[^0-9]/', '', $mPhone[1]);
    if (strlen($sdtKhach) >= 9 && strlen($sdtKhach) <= 11) {
        $tenKhach = $_SESSION['user']['ten'] ?? 'Khách từ Chatbot AI';
        $emailKhach = $_SESSION['user']['email'] ?? null;
        try {
            $stLead = $pdo->prepare("INSERT INTO contact_messages (ho_ten, sdt, email, chu_de, noi_dung, trang_thai) VALUES (?, ?, ?, ?, ?, 'moi')");
            $stLead->execute([$tenKhach, $sdtKhach, $emailKhach, 'Yêu cầu gọi lại từ Chatbot AI', 'Khách để lại tin nhắn qua Chatbot: ' . $msg]);
        } catch (Exception $e) {}
        respondBot(
            "✅ **Đã ghi nhận số điện thoại `{$sdtKhach}` của bạn!**\nChuyên gia mùi hương của **" . TEN_SHOP . "** đã nhận được thông báo trong mục **Tin nhắn tư vấn** và sẽ liên hệ hỗ trợ bạn sớm nhất (hoặc gọi trực tiếp Hotline **" . SDT . "**).",
            [],
            ['Top bán chạy nhất', 'Ưu đãi Đêm Hoàng Gia', 'Lấy mã giảm giá']
        );
    }
}

if (preg_match('/(goi lai|de lai sdt|nhan vien tu van|can nguoi tu van|lien he voi toi)/', $qNorm)) {
    respondBot(
        "📞 Bạn hãy **nhập trực tiếp Số điện thoại** của bạn vào ô chat (VD: *0987654321 - tư vấn nước hoa nữ*) — hệ thống sẽ tự động chuyển yêu cầu vào mục **Tin nhắn tư vấn** của quản trị viên để gọi hỗ trợ bạn ngay!",
        [],
        ['Địa chỉ & Hotline shop', '🎯 Tư vấn nhanh 3 bước', 'Top bán chạy nhất']
    );
}

// ===== 0.5. HỎI VỀ CHAI NƯỚC HOA ĐANG XEM TRÊN MÀN HÌNH (CONTEXT_PID) =====
if ($contextPid > 0 && preg_match('/(chai nay|san pham nay|mau nay|lo nay|mui nay|dang xem)/', $qNorm)) {
    $stCur = $pdo->prepare("SELECT p.*, $diemSub FROM products p WHERE p.id = ?");
    $stCur->execute([$contextPid]);
    $curP = $stCur->fetch(PDO::FETCH_ASSOC);
    if ($curP) {
        $fp = formatBotProduct($curP, 98);
        $gtTxt = ['nam' => 'Nam giới', 'nu' => 'Nữ giới', 'unisex' => 'Unisex (Cả Nam & Nữ)'][$curP['gioi_tinh'] ?? 'unisex'] ?? 'Unisex';
        $chiet20 = ((int)$curP['dung_tich'] >= 30) ? money(max(280000, (int)(round(((int)$curP['gia'] * 0.28) / 10000) * 10000))) : '';
        $reply = "💎 **Phân tích chai bạn đang xem — {$curP['ten']}:**\n"
               . "• Thương hiệu: **{$curP['thuong_hieu']}** · Giới tính: **{$gtTxt}**\n"
               . "• Nhóm hương: **{$curP['nhom_huong']}**\n"
               . "• Tầng hương: *" . ($curP['huong_dau'] ?: 'Cam Bergamot') . "* → *" . ($curP['huong_giua'] ?: $curP['nhom_huong']) . "* → *" . ($curP['huong_cuoi'] ?: 'Gỗ & Xạ hương') . "*\n"
               . "• Giá Fullbox {$curP['dung_tich']}ml: **{$fp['gia_fmt']}**"
               . ($fp['gia_chiet_10'] ? " · Chiết 10ml: **{$fp['gia_chiet_10']}** · Chiết 20ml: **{$chiet20}**" : "")
               . "\n• Tồn kho: **" . ((int)$curP['ton_kho'] > 0 ? "Còn {$curP['ton_kho']} chai" : "Tạm hết hàng") . "**";
        $_SESSION['cb_ctx']['shown_ids'] = [(int)$curP['id']];
        respondBot($reply, [$fp], ['Lấy mã giảm giá', 'Cách xịt thơm lâu', 'Top bán chạy nhất']);
    }
}

// ===== 0.8. NHẬN DIỆN CÂU HỎI NGOÀI LUỒNG / NGOÀI CHỦ ĐỀ NƯỚC HOA & CỬA HÀNG =====
$coTuKhoaNgoaiLuong = (bool)preg_match('/\b(vay|chan vay|dam|quan ao|ao khoac|ao thun|ao so mi|quan jean|quan tay|giay|dep|sneaker|guoc|tui xach|balo|vi da|kinh mat|dong ho|trang suc|nhan cuoi|vong tay|day chuyen|son moi|phan nuoc|kem chong nang|sua rua mat|my pham|dien thoai|iphone|samsung|laptop|tai nghe|banh keo|tra sua|do an|xe may|o to|tu lanh|may giat|noi com)\b|\b(mua|tim|ban|chon|xem)\s+(ao|quan)\b/', $qNorm);
$coCauHoiChungNgoaiChuDe = (bool)preg_match('/\b(thoi tiet|troi mua|troi nang|nhiet do|du bao|may gio|hom nay ngay|thu may|tin tuc|thoi su|gia vang|chung khoan|bitcoin|bong da|ty so|world cup|xo so|viet code|lap trinh|python|javascript|toan hoc|phuong trinh|lich su|dia ly|thu do|an gi|nau an|cong thuc|du lich|khach san|ve may bay|ke chuyen|chuyen cuoi|tho tinh)\b/', $qNorm);
$coTuKhoaNuocHoa = (bool)preg_match('/(nuoc hoa|mui huong|mui nao|huong nao|hop mui|phoi mui|thom|xit|fullbox|chiet|tester|edp|edt|parfum|extrait|cologne)/', $qNorm);

if (($coTuKhoaNgoaiLuong || $coCauHoiChungNgoaiChuDe) && !$coTuKhoaNuocHoa) {
    $cleanMsgOff = str_replace(['`', '*'], '', mb_substr($msg, 0, 60));
    if ($coTuKhoaNgoaiLuong) {
        respondBot(
            "🛍️ Dạ rất tiếc, **" . TEN_SHOP . "** hiện **chỉ chuyên kinh doanh nước hoa chính hãng** (Fullbox & Chiết 10ml/20ml) — shop **không bán** các mặt hàng ngoài nước hoa như váy, giày dép, quần áo, túi xách hay đồ dùng khác cho yêu cầu *“{$cleanMsgOff}”* ạ.\n\n"
            . "💡 *Tuy nhiên, nếu bạn muốn tìm **mùi hương nước hoa phù hợp để phối cùng trang phục** đi làm, hẹn hò hay dự tiệc, bạn cứ nhắn mình tư vấn ngay nhé!*",
            [],
            ['🎯 Tư vấn nhanh 3 bước', 'Top bán chạy nhất', 'Nước hoa đi tiệc sang trọng', 'Lấy mã giảm giá']
        );
    }
    respondBot(
        "✨ Mình là **Chuyên gia Mùi hương AI** của **" . TEN_SHOP . "**, chỉ hỗ trợ các chủ đề liên quan đến **tư vấn nước hoa, mùi hương, sản phẩm, đơn hàng và ưu đãi của shop** nên chưa trả lời được câu hỏi *“{$cleanMsgOff}”* ạ.\n\n"
        . "💡 *Nếu bạn muốn tìm mùi hương hợp thời tiết nắng/mưa hay theo dịp đi làm, đi tiệc, bạn cứ nhắn rõ tên hoặc hoàn cảnh dùng nước hoa để mình gợi ý chuẩn nhất nhé!*",
        [],
        ['🎯 Tư vấn nhanh 3 bước', 'Top bán chạy nhất', 'Lấy mã giảm giá', 'Kiểm tra đơn hàng']
    );
}

// ===== 1. TRẮC NGHIỆM TƯ VẤN NHANH 3 BƯỚC NGAY TRONG KHUNG CHAT =====
if (preg_match('/(tu van nhanh 3 buoc|tu van 3 buoc|bat dau tu van|chua biet chon|chon giup minh)/', $qNorm)) {
    $_SESSION['cb_ctx']['quiz_gt'] = '';
    $_SESSION['cb_ctx']['quiz_mood'] = '';
    respondBot(
        "🎯 **Tư vấn chọn nước hoa 3 bước cá nhân hóa**\n**Bước 1/3:** Bạn đang tìm mùi hương dành cho ai?",
        [],
        ['[Bước 1] Chọn cho Nam', '[Bước 1] Chọn cho Nữ', '[Bước 1] Hương Unisex']
    );
}

if (strpos($qNorm, '[buoc 1]') !== false) {
    $gt = 'unisex';
    if (strpos($qNorm, 'nam') !== false) $gt = 'nam';
    elseif (strpos($qNorm, 'nu') !== false) $gt = 'nu';
    $_SESSION['cb_ctx']['quiz_gt'] = $gt;
    $_SESSION['cb_ctx']['gioi_tinh'] = $gt;
    $tenGT = ['nam' => 'Nam giới', 'nu' => 'Nữ giới', 'unisex' => 'Unisex (Cả Nam & Nữ)'][$gt];
    respondBot(
        "✨ Đã chọn: **{$tenGT}**.\n**Bước 2/3:** Bạn muốn dùng mùi hương này cho dịp nào hoặc thích phong cách nào nhất?",
        [],
        ['[Bước 2] Đi làm thanh lịch', '[Bước 2] Hẹn hò ngọt ngào', '[Bước 2] Tiệc tối gỗ trầm', '[Bước 2] Mùa hè tươi mát']
    );
}

if (strpos($qNorm, '[buoc 2]') !== false) {
    $mood = 'mat';
    if (strpos($qNorm, 'ngot') !== false || strpos($qNorm, 'hen ho') !== false) $mood = 'ngot';
    elseif (strpos($qNorm, 'go') !== false || strpos($qNorm, 'tiec') !== false) $mood = 'go';
    elseif (strpos($qNorm, 'di lam') !== false) $mood = 'dilam';
    $_SESSION['cb_ctx']['quiz_mood'] = $mood;
    respondBot(
        "🌸 Tuyệt vời! **Bước 3/3 (Cuối cùng):** Mức ngân sách dự kiến của bạn cho chai nước hoa này là bao nhiêu?",
        [],
        ['[Bước 3] Dưới 2.5 triệu', '[Bước 3] Từ 2.5 - 4 triệu', '[Bước 3] Cao cấp trên 4 triệu', '[Bước 3] Mọi tầm giá']
    );
}

if (strpos($qNorm, '[buoc 3]') !== false) {
    $gt = $_SESSION['cb_ctx']['quiz_gt'] ?? 'unisex';
    $mood = $_SESSION['cb_ctx']['quiz_mood'] ?? 'mat';
    $w = ["p.ton_kho > 0"];
    $pms = [];
    if ($gt === 'nam') $w[] = "p.gioi_tinh IN ('nam','unisex')";
    elseif ($gt === 'nu') $w[] = "p.gioi_tinh IN ('nu','unisex')";
    else $w[] = "p.gioi_tinh = 'unisex'";

    if (strpos($qNorm, 'duoi 2.5') !== false) { $w[] = "p.gia <= 2500000"; }
    elseif (strpos($qNorm, '2.5 - 4') !== false) { $w[] = "p.gia BETWEEN 2200000 AND 4500000"; }
    elseif (strpos($qNorm, 'tren 4') !== false) { $w[] = "p.gia >= 3800000"; }

    $stQ = $pdo->prepare("SELECT p.*, $diemSub FROM products p WHERE " . implode(' AND ', $w) . " ORDER BY p.id DESC");
    $stQ->execute($pms);
    $cands = $stQ->fetchAll(PDO::FETCH_ASSOC);
    if (!$cands) {
        $cands = $pdo->query("SELECT p.*, $diemSub FROM products p WHERE p.ton_kho > 0 ORDER BY p.id DESC LIMIT 6")->fetchAll(PDO::FETCH_ASSOC);
    }

    $moodWords = [
        'ngot' => ['vani', 'ngọt', 'hổ phách', 'tonka', 'hoa', 'quyến rũ'],
        'go' => ['gỗ', 'cay', 'trầm', 'da thuộc', 'khói', 'parfum', 'extrait'],
        'dilam' => ['thơm', 'thanh lịch', 'cam', 'bergamot', 'hoa cỏ', 'nhẹ'],
        'mat' => ['biển', 'tươi mát', 'cam', 'chanh', 'trà', 'lê'],
    ][$mood] ?? ['thơm'];

    $scoredQ = [];
    foreach ($cands as $c) {
        $sc = 88;
        $hay = botBoDau($c['nhom_huong'] . ' ' . $c['huong_dau'] . ' ' . $c['huong_giua'] . ' ' . $c['huong_cuoi'] . ' ' . $c['mo_ta']);
        foreach ($moodWords as $mw) {
            if (strpos($hay, botBoDau($mw)) !== false) $sc += 3;
        }
        $scoredQ[] = ['score' => min(99, $sc), 'p' => $c];
    }
    usort($scoredQ, fn($a, $b) => $b['score'] <=> $a['score']);
    $topQ = array_slice($scoredQ, 0, 3);
    $outQ = [];
    foreach ($topQ as $idx => $itQ) {
        $outQ[] = formatBotProduct($itQ['p'], max(92, $itQ['score'] - $idx * 2));
    }
    $_SESSION['cb_ctx']['shown_ids'] = array_column($outQ, 'id');
    respondBot(
        "🎉 **Kết quả phân tích mùi hương dành riêng cho bạn:**\nDưới đây là **" . count($outQ) . " tuyệt tác có độ tương thích cao nhất** (bấm **+ Chiết 10ml** để thử mùi hoặc **+ Fullbox** ngay trên thẻ):",
        $outQ,
        ['Xem thêm mẫu khác', 'Lấy mã giảm giá', '🎯 Tư vấn nhanh 3 bước']
    );
}

// ===== 2. SO SÁNH 2 CHAI NƯỚC HOA NGAY TRONG KHUNG CHAT =====
if (preg_match('/(so sanh|doi chieu|khac nhau gi|chon chai nao giua)/', $qNorm)) {
    $pair = [];
    if (preg_match('/(2 mau tren|hai mau tren|2 chai tren|2 mau vua xem)/', $qNorm) && !empty($ctx['shown_ids']) && count($ctx['shown_ids']) >= 2) {
        $id1 = (int)$ctx['shown_ids'][0];
        $id2 = (int)$ctx['shown_ids'][1];
        $stPair = $pdo->prepare("SELECT p.*, $diemSub FROM products p WHERE p.id IN (?, ?)");
        $stPair->execute([$id1, $id2]);
        $pair = $stPair->fetchAll(PDO::FETCH_ASSOC);
    } else {
        $allP = $pdo->query("SELECT p.*, $diemSub FROM products p WHERE p.ton_kho > 0")->fetchAll(PDO::FETCH_ASSOC);
        $matchedP = [];
        $cmpStop = ['sanh', 'giua', 'nuoc', 'chai', 'khac', 'nhau', 'chon', 'chieu', 'hieu', 'hang'];
        foreach ($allP as $ap) {
            $tenN = botBoDau($ap['ten']);
            $thN = botBoDau($ap['thuong_hieu']);
            $s = 0;
            foreach (preg_split('/\s+/', $qNorm) as $w) {
                if (strlen($w) >= 4 && !in_array($w, $cmpStop, true)) {
                    if (preg_match('/\b' . preg_quote($w, '/') . '\b/', $tenN)) $s += 10;
                    elseif (preg_match('/\b' . preg_quote($w, '/') . '\b/', $thN)) $s += 5;
                }
            }
            if ($s > 0) $matchedP[] = ['s' => $s, 'p' => $ap];
        }
        usort($matchedP, fn($a, $b) => $b['s'] <=> $a['s']);
        if (count($matchedP) >= 2) {
            $pair = [$matchedP[0]['p'], $matchedP[1]['p']];
        }
    }

    if (count($pair) < 2) {
        $topCmp = $pdo->query("SELECT ten FROM products WHERE ton_kho > 0 ORDER BY da_ban DESC, id DESC LIMIT 4")->fetchAll(PDO::FETCH_COLUMN);
        $cmpSugs = [];
        if (!empty($ctx['shown_ids']) && count($ctx['shown_ids']) >= 2) {
            $cmpSugs[] = '⚖️ So sánh 2 mẫu vừa xem';
        }
        if (count($topCmp) >= 2) $cmpSugs[] = "So sánh {$topCmp[0]} và {$topCmp[1]}";
        if (count($topCmp) >= 4) $cmpSugs[] = "So sánh {$topCmp[2]} và {$topCmp[3]}";
        $cmpSugs[] = 'Top bán chạy nhất';
        respondBot(
            "⚖️ **Bạn muốn so sánh 2 chai nước hoa nào?**\n"
            . "Hãy nhập tên 2 chai theo mẫu: **“So sánh [Tên chai 1] và [Tên chai 2]”** (hoặc bấm chọn nhanh một cặp gợi ý từ kho bên dưới để xem đối chiếu chi tiết):",
            [],
            $cmpSugs
        );
    }

    if (count($pair) >= 2) {
        $a = $pair[0];
        $b = $pair[1];
        $pa = formatBotProduct($a, 97);
        $pb = formatBotProduct($b, 95);
        $reply = "⚖️ **ĐỐI CHIẾU NHANH 2 TUYỆT TÁC:**\n"
               . "1️⃣ **{$a['ten']}** ({$a['thuong_hieu']})\n"
               . "• Giá: **{$pa['gia_fmt']}** (" . ($pa['gia_chiet_10'] ? "Chiết 10ml: **{$pa['gia_chiet_10']}**" : $pa['dung_tich']) . ")\n"
               . "• Nhóm hương: *{$a['nhom_huong']}*\n"
               . "• Nốt hương: " . ($a['huong_dau'] ?: 'Cam Bergamot') . " → " . ($a['huong_cuoi'] ?: 'Gỗ & Xạ hương') . "\n\n"
               . "2️⃣ **{$b['ten']}** ({$b['thuong_hieu']})\n"
               . "• Giá: **{$pb['gia_fmt']}** (" . ($pb['gia_chiet_10'] ? "Chiết 10ml: **{$pb['gia_chiet_10']}**" : $pb['dung_tich']) . ")\n"
               . "• Nhóm hương: *{$b['nhom_huong']}*\n"
               . "• Nốt hương: " . ($b['huong_dau'] ?: 'Hoa trắng') . " → " . ($b['huong_cuoi'] ?: 'Hổ phách & Vani') . "\n\n"
               . "💡 **Lời khuyên:** Bạn có thể bấm **+ Chiết 10ml** của cả 2 chai để trải nghiệm trực tiếp trên da trước khi chọn Fullbox!";
        respondBot($reply, [$pa, $pb], ['Lấy mã giảm giá', '🎯 Tư vấn nhanh 3 bước', 'Top bán chạy nhất']);
    }
}

// ===== 3. KIỂM TRA GIỎ HÀNG HIỆN TẠI =====
if (preg_match('/(gio hang|trong gio|gio cua toi|xem gio)/', $qNorm)) {
    [$cartItems, $tongGio] = layGioHang($pdo);
    if (!$cartItems) {
        respondBot(
            "🛍️ Giỏ hàng của bạn hiện đang trống. Bạn muốn thử **Tư vấn nhanh 3 bước** hay xem **Top bán chạy**?",
            [],
            ['🎯 Tư vấn nhanh 3 bước', 'Top bán chạy nhất', 'Ưu đãi Đêm Hoàng Gia']
        );
    }
    $lines = ["🛍️ **Giỏ hàng hiện tại của bạn (" . array_sum(array_column($cartItems, 'so_luong')) . " sản phẩm):**"];
    foreach (array_slice($cartItems, 0, 4) as $ci) {
        $lines[] = "• **{$ci['ten']}** ×{$ci['so_luong']} — " . money($ci['thanh_tien']);
    }
    $lines[] = "• Tạm tính: **" . money($tongGio) . "**";
    if (MIEN_PHI_SHIP_TU > 0 && $tongGio < MIEN_PHI_SHIP_TU) {
        $lines[] = "🚚 Mua thêm **" . money(MIEN_PHI_SHIP_TU - $tongGio) . "** để được **Miễn phí vận chuyển** nhé!";
    } else {
        $lines[] = "✅ Đơn hàng của bạn đã đủ điều kiện **Freeship toàn quốc**!";
    }
    if ((int)QUA_TANG_TU > 0) {
        if ($tongGio >= (int)QUA_TANG_TU) {
            $lines[] = "🎁 Đơn hàng đã đạt đặc quyền **Tặng Hộp quà lụa & Thiệp viết tay miễn phí**!";
        } else {
            $lines[] = "🎁 Mua thêm **" . money((int)QUA_TANG_TU - $tongGio) . "** để nhận **Hộp quà lụa & Thiệp viết tay miễn phí** (từ " . money(QUA_TANG_TU) . ").";
        }
    }
    respondBot(implode("\n", $lines), [], ['Lấy mã giảm giá', 'Hướng dẫn thanh toán', 'Chính sách vận chuyển']);
}

// ===== 4. MÃ GIẢM GIÁ / VOUCHER & ÁP DỤNG NHANH TRONG CHAT =====
if (preg_match('/^\[ap dung ma ([a-z0-9]+)\]$/i', $qNorm, $mApply)) {
    $maAp = strtoupper(trim($mApply[1]));
    [$cartItemsAp, $tongAp] = layGioHang($pdo);
    $tongCheck = $tongAp > 0 ? $tongAp : 2000000;
    [$gTmp, $errTmp, $cpRow] = kiemTraMaGiamGia($pdo, $maAp, $tongCheck);
    if ($errTmp && $tongAp > 0) {
        respondBot("⚠️ Không thể áp dụng mã `{$maAp}`: {$errTmp}", [], ['Lấy mã giảm giá', 'Xem giỏ hàng', 'Top bán chạy nhất']);
    }
    $_SESSION['coupon'] = $maAp;
    $msgAp = $tongAp > 0
        ? "✅ **Đã áp dụng thành công mã `{$maAp}` vào giỏ hàng của bạn!**\n• Giảm ngay: **" . money($gTmp) . "**\n• Còn thanh toán: **" . money(max(0, $tongAp - $gTmp)) . "** (chưa gồm ship)."
        : "✅ **Đã lưu sẵn mã `{$maAp}` cho giỏ hàng của bạn!** Khi bạn thêm sản phẩm và vào Thanh toán, hệ thống sẽ tự động áp dụng ưu đãi này.";
    respondBot($msgAp, [], ['Xem giỏ hàng', 'Hướng dẫn thanh toán', 'Top bán chạy nhất']);
}

if (preg_match('/(ma giam|voucher|coupon|code giam|khuyen mai|uu dai gi)/', $qNorm) && !preg_match('/hoang gia/', $qNorm)) {
    $cps = $pdo->query("SELECT * FROM coupons WHERE hoat_dong = 1 AND con_lai > 0 AND (ngay_bat_dau IS NULL OR ngay_bat_dau <= CURDATE()) AND (han_dung IS NULL OR han_dung >= CURDATE()) ORDER BY gia_tri DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
    if (!$cps) {
        respondBot(
            "Hiện tại các mã giảm giá vừa hết lượt, bạn có thể săn các chai đang **Flash Sale** trực tiếp trên trang chủ nhé!",
            [],
            ['Ưu đãi Đêm Hoàng Gia', 'Sản phẩm đang giảm giá', 'Top bán chạy nhất']
        );
    }
    $lines = ["🎟 **Các mã giảm giá đang mở tại " . TEN_SHOP . ":**"];
    $applySugs = [];
    foreach ($cps as $c) {
        $muc = ($c['loai'] === 'phantram') ? ("giảm **" . (int)$c['gia_tri'] . "%**") : ("giảm **" . money($c['gia_tri']) . "**");
        $dk = ((int)$c['don_toi_thieu'] > 0) ? ("đơn từ " . money($c['don_toi_thieu'])) : "mọi đơn hàng";
        $lines[] = "• Mã `{$c['ma']}`: {$muc} ({$dk})";
        if (count($applySugs) < 2) $applySugs[] = "[Áp dụng mã {$c['ma']}]";
    }
    $lines[] = "Bấm trực tiếp vào mã để sao chép hoặc bấm nút **Áp dụng mã** bên dưới để gắn thẳng vào giỏ hàng!";
    respondBot(implode("\n", $lines), [], array_merge($applySugs, ['Xem giỏ hàng', 'Ưu đãi Đêm Hoàng Gia']));
}

// ===== 5. TRA CỨU ĐƠN HÀNG (KÈM LỘ TRÌNH & THỜI GIAN GIAO DỰ KIẾN) =====
if (preg_match('/(don hang|kiem tra don|ma don|don #|don so|\bdh\d+|tra cuu don|bao gio giao|khi nao nhan)/', $qNorm)) {
    if (preg_match('/(?:#|dh|so\s*)(\d+)/', $qNorm, $m)) {
        $oid = (int)$m[1];
        $st = $pdo->prepare("SELECT * FROM orders WHERE id = ?");
        $st->execute([$oid]);
        $o = $st->fetch(PDO::FETCH_ASSOC);
        if ($o) {
            $ttThanhToan = (($o['thanh_toan'] ?? 'chua') === 'da') ? 'Đã thanh toán' : 'Chưa thanh toán';
            $etaLine = '';
            if ($o['trang_thai'] === 'Đang giao') {
                $vcB = thongTinVanChuyenDon($o);
                $etaLine = "\n• 🚚 Vận chuyển: **{$vcB['khung_ngay']}** · Dự kiến nhận: **{$vcB['ngay_nhan_fmt']}** (*{$vcB['nhan_con_lai']}*)\n• Mã vận đơn: `{$vcB['ma_vd']}` ({$vcB['don_vi']})";
            } elseif ($o['trang_thai'] === 'Chờ xử lý') {
                $vcB = thongTinVanChuyenDon($o);
                $etaLine = "\n• ⏱ Thời gian giao dự kiến sau khi duyệt: **{$vcB['khung_ngay']}**";
            }
            $reply = "📦 **Thông tin Đơn hàng #{$oid}:**\n"
                   . "• Trạng thái: **{$o['trang_thai']}**\n"
                   . "• Tổng thanh toán: **" . money($o['tong_tien']) . "** ({$ttThanhToan})\n"
                   . "• Ngày đặt: " . date('d/m/Y H:i', strtotime($o['ngay_tao']))
                   . $etaLine
                   . "\nCần hỗ trợ nhanh về đơn này, gọi Hotline **" . SDT . "** nhé!";
        } else {
            $reply = "Mình chưa tìm thấy đơn hàng **#{$oid}**. Bạn kiểm tra lại mã số đơn (VD: `đơn #14`) giúp mình nhé!";
        }
    } elseif (isset($_SESSION['user']['id'])) {
        $st = $pdo->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY id DESC LIMIT 3");
        $st->execute([$_SESSION['user']['id']]);
        $dsO = $st->fetchAll(PDO::FETCH_ASSOC);
        if ($dsO) {
            $lines = ["📦 **Đơn hàng gần nhất của bạn:**"];
            foreach ($dsO as $o) {
                $extraEta = '';
                if ($o['trang_thai'] === 'Đang giao') {
                    $vcB = thongTinVanChuyenDon($o);
                    $extraEta = " — 🚚 Nhận dự kiến **{$vcB['ngay_nhan_fmt']}** ({$vcB['nhan_con_lai']})";
                }
                $lines[] = "• **Đơn #{$o['id']}**: **{$o['trang_thai']}** — " . money($o['tong_tien']) . " (" . date('d/m/Y', strtotime($o['ngay_tao'])) . ")" . $extraEta;
            }
            $lines[] = "Khi đơn chuyển sang **Hoàn thành**, bạn có thể bấm **Đánh giá ngay** trong mục **Đơn hàng** nhé!";
            $reply = implode("\n", $lines);
        } else {
            $reply = "Tài khoản của bạn hiện chưa có đơn hàng nào. Để mình gợi ý vài tuyệt tác bán chạy nhất nhé!";
        }
    } else {
        $reply = "Để kiểm tra nhanh, bạn nhắn theo cú pháp `đơn #MãSố` (VD: `đơn #14`) hoặc đăng nhập tài khoản để xem lịch sử đơn nhé!";
    }
    respondBot($reply, [], ['Chính sách vận chuyển', 'Hướng dẫn thanh toán', 'Top bán chạy nhất']);
}

// ===== 6. THANH TOÁN / CHUYỂN KHOẢN / VIETQR / GÓI QUÀ / TÀI KHOẢN / GIỜ MỞ CỬA =====
if (preg_match('/(thanh toan|chuyen khoan|vietqr|ma qr|so tai khoan|ngan hang|cod|tra tien)/', $qNorm)) {
    $reply = "💳 **Phương thức thanh toán tại " . TEN_SHOP . ":**\n"
           . "1️⃣ **Thanh toán khi nhận hàng (COD):** Kiểm tra hàng nguyên vẹn trước khi thanh toán.\n"
           . "2️⃣ **Chuyển khoản qua mã VietQR tự động:**\n"
           . "• Ngân hàng: **" . NGAN_HANG_TEN . "**\n"
           . "• Số tài khoản: `" . SO_TAI_KHOAN . "`\n"
           . "• Chủ tài khoản: **" . CHU_TAI_KHOAN . "**\n"
           . "Khi đặt hàng chọn Chuyển khoản, hệ thống sẽ tự tạo mã QR điền sẵn số tiền và nội dung đơn hàng cho bạn!";
    respondBot($reply, [], ['Chính sách vận chuyển', 'Xem giỏ hàng', 'Lấy mã giảm giá']);
}

if (preg_match('/(goi qua|hop qua|viet thiep|loi chuc|no lua)/', $qNorm) && !preg_match('/(tim|goi y|mua chai)/', $qNorm)) {
    $dkQua = ((int)QUA_TANG_TU > 0) ? ("dành tặng miễn phí cho các đơn hàng từ **" . money(QUA_TANG_TU) . "** trở lên") : "hoàn toàn miễn phí cho mọi đơn hàng";
    $reply = "🎁 **Dịch vụ Hộp quà Lụa & Thiệp viết tay:**\n"
           . "• Đặc quyền {$dkQua} tại **" . TEN_SHOP . "**.\n"
           . "• Khi đơn đạt hạn mức, tại bước **Thanh toán** bạn chỉ cần tích chọn *“Gói hộp quà lụa & thiệp viết tay”* và nhập lời chúc, shop sẽ chuẩn bị chỉn chu nhất!";
    respondBot($reply, [], ['Tặng bạn gái ngọt ngào', 'Tặng bạn trai lịch lãm', 'Top bán chạy nhất']);
}

if (preg_match('/(quen mat khau|mat mat khau|vip key|ma khoi phuc|hang thanh vien|hang vip|kim cuong)/', $qNorm)) {
    $reply = "🔐 **Bảo mật Tài khoản & Hạng thành viên:**\n"
           . "• **Khôi phục mật khẩu tức thì:** Mỗi tài khoản đều được cấp **Mã Khôi Phục `VIP-XXXX-XXXX`** (xem trong mục Tài khoản) và Câu hỏi bảo mật để đặt lại mật khẩu tại trang *Quên mật khẩu*.\n"
           . "• **4 Hạng thành viên:** Thành viên mới → **Hạng Bạc** (từ 2tr) → **Hạng Vàng** (từ 8tr) → **VIP Kim Cương** (từ 20tr).";
    respondBot($reply, [], ['Lấy mã giảm giá', 'Top bán chạy nhất', 'Kiểm tra đơn hàng']);
}

if (preg_match('/(gio mo cua|may gio mo|lam viec|lich lam viec|mo cua)/', $qNorm)) {
    $reply = "🕘 **Giờ mở cửa Boutique " . TEN_SHOP . ":**\n"
           . "• Mở cửa: **08:30 – 22:00** tất cả các ngày trong tuần (kể cả Thứ 7, Chủ nhật & Ngày lễ).\n"
           . "• Đặt hàng trên Website & Trợ lý AI hoạt động **24/7**.\n"
           . "• Địa chỉ: **" . DIA_CHI . "** (Hotline: **" . SDT . "**).";
    respondBot($reply, [], ['Địa chỉ cửa hàng', 'Top bán chạy nhất', '🎯 Tư vấn nhanh 3 bước']);
}

// ===== 6.5. HỎI VỀ THỐNG KÊ CỬA HÀNG / CÓ BAO NHIÊU SẢN PHẨM / HÃNG NÀO / ĐẮT NHẤT / RẺ NHẤT / MỚI NHẤT =====
if (preg_match('/(bao nhieu san pham|bao nhieu chai|nhung hang nao|cac thuong hieu|shop ban hang gi)/', $qNorm)) {
    $tongSpCon = (int)$pdo->query("SELECT COUNT(*) FROM products WHERE ton_kho > 0")->fetchColumn();
    $dsTh = $pdo->query("SELECT DISTINCT thuong_hieu FROM products WHERE ton_kho > 0 ORDER BY thuong_hieu LIMIT 12")->fetchAll(PDO::FETCH_COLUMN);
    $reply = "🧴 **" . TEN_SHOP . "** hiện có sẵn **{$tongSpCon} tuyệt tác nước hoa chính hãng** từ các nhà hương hàng đầu thế giới như: **" . implode(', ', $dsTh) . "...**\n"
           . "Tất cả đều hỗ trợ chai **Fullbox nguyên seal** và bản **Chiết 10ml / 20ml** dùng thử!";
    respondBot($reply, [], ['🎯 Tư vấn nhanh 3 bước', 'Top bán chạy nhất', 'Cao cấp đắt giá nhất', 'Giá mềm tiết kiệm']);
}

if (preg_match('/(dat nhat|cao cap nhat|xin nhat|luxury nhat)/', $qNorm)) {
    $rows = $pdo->query("SELECT p.*, $diemSub FROM products p WHERE p.ton_kho > 0 ORDER BY p.gia DESC LIMIT 3")->fetchAll(PDO::FETCH_ASSOC);
    $prods = array_map(fn($r) => formatBotProduct($r, 98), $rows);
    $_SESSION['cb_ctx']['shown_ids'] = array_column($prods, 'id');
    respondBot("👑 **Top 3 tuyệt tác Niche thượng hạng đắt giá nhất tại " . TEN_SHOP . ":**", $prods, ['Top bán chạy nhất', 'Lấy mã giảm giá']);
}

if (preg_match('/(re nhat|mem nhat|binh dan nhat|gia thap nhat)/', $qNorm)) {
    $rows = $pdo->query("SELECT p.*, $diemSub FROM products p WHERE p.ton_kho > 0 ORDER BY p.gia ASC LIMIT 3")->fetchAll(PDO::FETCH_ASSOC);
    $prods = array_map(fn($r) => formatBotProduct($r, 95), $rows);
    $_SESSION['cb_ctx']['shown_ids'] = array_column($prods, 'id');
    respondBot("🌱 **Top 3 mẫu nước hoa chính hãng có mức giá dễ tiếp cận nhất tại shop:**", $prods, ['Top bán chạy nhất', 'Lấy mã giảm giá']);
}

if (preg_match('/(moi nhat|hang moi ve|san pham moi|vua ve)/', $qNorm)) {
    $rows = $pdo->query("SELECT p.*, $diemSub FROM products p WHERE p.ton_kho > 0 ORDER BY p.id DESC LIMIT 3")->fetchAll(PDO::FETCH_ASSOC);
    $prods = array_map(fn($r) => formatBotProduct($r, 96), $rows);
    $_SESSION['cb_ctx']['shown_ids'] = array_column($prods, 'id');
    respondBot("✨ **Top 3 siêu phẩm nước hoa mới cập bến tại " . TEN_SHOP . ":**", $prods, ['Top bán chạy nhất', 'Ưu đãi Đêm Hoàng Gia']);
}

// ===== 7. KIẾN THỨC NƯỚC HOA =====
if (preg_match('/(phan biet|edt|edp|parfum|extrait|nong do|luu huong bao lau)/', $qNorm) && !preg_match('/(tim|mua|goi y|tu van chai|gia)/', $qNorm)) {
    $reply = "✨ **Phân biệt nhanh các nồng độ nước hoa:**\n"
           . "• **EDT (10–15% tinh dầu):** Tươi mát, nhẹ nhàng, lưu hương **5–7 giờ** — hợp đi làm, ngày nóng.\n"
           . "• **EDP (18–22% tinh dầu):** Cân bằng, đa dụng nhất, lưu hương **7–10 giờ**.\n"
           . "• **Parfum / Extrait (25–35% tinh dầu):** Đậm sâu, sang trọng, lưu hương **10–12+ giờ** — tuyệt vời cho tiệc tối & hẹn hò.";
    respondBot($reply, [], ['Cách xịt nước hoa thơm lâu', '🎯 Tư vấn nhanh 3 bước', 'Nước hoa chiết 10ml']);
}

if (preg_match('/(cach xit|xit o dau|thom lau|bao quan|giu mui)/', $qNorm)) {
    $reply = "💡 **Bí quyết xịt nước hoa thơm bền suốt 12 giờ:**\n"
           . "• Dưỡng ẩm da (lotion không mùi) trước khi xịt giúp giữ phân tử hương gấp đôi.\n"
           . "• Xịt vào điểm mạch đập: **sau tai, gáy, hõm ngực, cổ tay** (cách da 15cm).\n"
           . "• **Tuyệt đối không chà xát cổ tay** để tránh vỡ tầng hương đầu.\n"
           . "• Bảo quản nơi thoáng mát, tránh ánh nắng trực tiếp và phòng tắm ẩm.";
    respondBot($reply, [], ['Phân biệt EDT, EDP, Parfum', 'Top bán chạy nhất', '🎯 Tư vấn nhanh 3 bước']);
}

if (preg_match('/(chiet la gi|chiet co chinh hang|gia chiet|tai sao nen mua chiet)/', $qNorm)) {
    $reply = "🧪 **Nước hoa Chiết 10ml / 20ml tại " . TEN_SHOP . ":**\n"
           . "• Được chiết trực tiếp 100% từ chai **Fullbox chính hãng** sang ống thủy tinh xịt phun sương cao cấp.\n"
           . "• **Bản Chiết 10ml** (~150 lần xịt, dùng 1–2 tháng): giá chỉ bằng **~15% chai Fullbox** (từ 150.000đ).\n"
           . "• **Bản Chiết 20ml** (~300 lần xịt): giá chỉ bằng **~28% chai Fullbox** (từ 280.000đ).\n"
           . "• Bạn có thể bấm nút **+ Chiết 10ml** ngay trên bất kỳ thẻ sản phẩm nào trong khung chat này!";
    respondBot($reply, [], ['Top bán chạy nhất', '🎯 Tư vấn nhanh 3 bước', 'Lấy mã giảm giá']);
}

// ===== 8. VẬN CHUYỂN / ĐỔI TRẢ / LIÊN HỆ / TRẮC NGHIỆM =====
if (preg_match('/(phi ship|van chuyen|giao hang|freeship|mien phi ship|bao lau nhan)/', $qNorm)) {
    $freeTxt = MIEN_PHI_SHIP_TU > 0 ? ("• **MIỄN PHÍ VẬN CHUYỂN** toàn quốc cho đơn từ **" . money(MIEN_PHI_SHIP_TU) . "**.\n") : "";
    $quaTxt = (int)QUA_TANG_TU > 0 ? ("• **TẶNG HỘP QUÀ LỤA & THIỆP VIẾT TAY** miễn phí cho đơn từ **" . money(QUA_TANG_TU) . "**.") : "• Tặng **hộp quà lụa & thiệp viết tay miễn phí**.";
    $reply = "🚚 **Chính sách giao hàng tại " . TEN_SHOP . ":**\n"
           . "• Trong bán kính **Hà Nội**: **Miễn phí vận chuyển hoàn toàn (0đ)** (1–2 ngày)\n"
           . "• Ngoại tỉnh (TP.HCM / Thành phố lớn / Tỉnh khác): **" . money(PHI_SHIP_TINH_KHAC) . "** (2–5 ngày)\n"
           . $freeTxt
           . "• Hỗ trợ **COD kiểm tra hàng**, **VietQR**\n"
           . $quaTxt;
    respondBot($reply, [], ['Lấy mã giảm giá', 'Kiểm tra đơn hàng', 'Địa chỉ cửa hàng']);
}

if (preg_match('/(doi tra|tra hang|hoan tien|bao hanh|chinh hang|hang gia|auth|fake|uy tin)/', $qNorm)) {
    $reply = "🛡️ **Chính sách Đổi / Trả hàng & Cam kết Chính hãng:**\n"
           . "• **100% chính hãng**, đầy đủ nguồn gốc & mã batch code.\n"
           . "• Hỗ trợ đổi trả trong **" . SO_NGAY_DOI_TRA . " ngày** nếu sản phẩm lỗi vòi xịt, rò rỉ hoặc hư hại khi vận chuyển.\n"
           . "• **Cách gửi yêu cầu trả hàng trên Web:** Bạn vào mục **Đơn hàng của tôi**, ở đơn đã **Hoàn thành** bấm nút **🔄 Yêu cầu Đổi / Trả hàng** và nhập lý do — Admin sẽ duyệt và hoàn kho/hoàn tiền trực tiếp!";
    respondBot($reply, [], ['Kiểm tra đơn hàng', 'Chính sách vận chuyển', 'Top bán chạy nhất']);
}

if (preg_match('/(dia chi|cua hang o dau|shop o dau|hotline|so dien thoai|zalo|lien he)/', $qNorm)) {
    $reply = "📍 **Thông tin liên hệ " . TEN_SHOP . ":**\n"
           . "• Địa chỉ: **" . DIA_CHI . "**\n"
           . "• Hotline: **" . SDT . "**\n"
           . "• Zalo tư vấn: **" . implode(' · ', ZALO) . "**\n"
           . "• Email: " . EMAIL . "\n"
           . "💡 *Bạn cũng có thể nhắn trực tiếp SĐT của bạn vào khung chat này để chuyên viên gọi lại ngay!*";
    respondBot($reply, [], ['Gọi lại tư vấn cho tôi', 'Giờ mở cửa shop', 'Lấy mã giảm giá']);
}

// ===== 9. TOP BÁN CHẠY / ƯU ĐÃI ĐÊM HOÀNG GIA =====
if (preg_match('/(ban chay|hot nhat|pho bien|duoc mua nhieu|top |noi bat)/', $qNorm)) {
    $rows = $pdo->query("SELECT p.*, b.da_ban, $diemSub FROM products p
        JOIN (SELECT oi.product_id, SUM(oi.so_luong) AS da_ban
              FROM order_items oi JOIN orders o ON o.id = oi.order_id
              WHERE o.trang_thai <> 'Đã hủy'
              GROUP BY oi.product_id) b ON b.product_id = p.id
        WHERE p.ton_kho > 0
        ORDER BY b.da_ban DESC LIMIT 3")->fetchAll(PDO::FETCH_ASSOC);
    if (!$rows) {
        $rows = $pdo->query("SELECT p.*, 0 AS da_ban, $diemSub FROM products p WHERE p.ton_kho > 0 ORDER BY p.id DESC LIMIT 3")->fetchAll(PDO::FETCH_ASSOC);
    }
    $prods = [];
    $banLines = [];
    foreach ($rows as $idx => $r) {
        $prods[] = formatBotProduct($r, 98 - $idx * 2);
        $banLines[] = ($idx + 1) . ". **{$r['ten']}** (Đã bán **" . (int)($r['da_ban'] ?? 0) . "** chai)";
    }
    $_SESSION['cb_ctx']['shown_ids'] = array_column($prods, 'id');
    respondBot(
        "🔥 **Top 3 tuyệt tác nước hoa bán chạy nhất tại " . TEN_SHOP . ":**\n" . implode("\n", $banLines) . "\nBạn có thể bấm **+ Chiết 10ml** để thêm bản dùng thử hoặc **+ Fullbox** trực tiếp vào giỏ hàng!",
        $prods,
        ['Ưu đãi Đêm Hoàng Gia', '🎯 Tư vấn nhanh 3 bước', 'Lấy mã giảm giá']
    );
}

if (preg_match('/(hoang gia|flash sale|dang sale|giam gia sau)/', $qNorm)) {
    $rows = $pdo->query("SELECT p.*, $diemSub FROM products p
        WHERE p.ton_kho > 0 AND (p.uu_dai_hoang_gia = 1 OR (p.gia_cu IS NOT NULL AND p.gia_cu > p.gia))
        ORDER BY p.uu_dai_hoang_gia DESC, ((COALESCE(p.gia_cu, p.gia) - p.gia) / GREATEST(COALESCE(p.gia_cu, p.gia), 1)) DESC
        LIMIT 3")->fetchAll(PDO::FETCH_ASSOC);
    $prods = [];
    foreach ($rows as $idx => $r) $prods[] = formatBotProduct($r, 97 - $idx * 2);
    $_SESSION['cb_ctx']['shown_ids'] = array_column($prods, 'id');
    respondBot(
        "👑 **Các siêu phẩm trong Ưu Đãi Đêm Hoàng Gia & Flash Sale hôm nay:**\nBạn có thể áp thêm mã giảm giá ở giỏ hàng để tối ưu giá tốt nhất!",
        $prods,
        ['Lấy mã giảm giá', 'Top bán chạy nhất', 'Xem giỏ hàng']
    );
}

// ===== 10. CHÀO HỎI & HỎI DANH TÍNH BOT =====
if (preg_match('/(ban la ai|ten la gi|bot la gi|ai tao ra|chuc nang gi|lam duoc gi)/', $qNorm)) {
    respondBot(
        "🤖 Mình là **Chuyên gia Mùi hương AI (Concierge Bot)** của **" . TEN_SHOP . "**!\nMình có thể giúp bạn:\n"
        . "• **🎯 Tư vấn chọn nước hoa 3 bước** chấm điểm `% hợp gu`\n"
        . "• Phân tích 3 tầng hương, báo giá **Fullbox & Chiết 10ml/20ml**\n"
        . "• Săn **Mã giảm giá**, kiểm tra **Giỏ hàng & Đơn hàng**, hoặc ghi nhận **SĐT** để chuyên viên gọi tư vấn!",
        [],
        ['🎯 Tư vấn nhanh 3 bước', 'Top bán chạy nhất', 'Lấy mã giảm giá', 'Kiểm tra đơn hàng']
    );
}

if (preg_match('/^(hi|hello|xin chao|chao|alo|shop oi|ad oi|tu van|cam on|thanks|thank you|ok|oke|vang|da)$/', $qNorm)) {
    if (preg_match('/(cam on|thanks|thank you|ok|oke|vang|da)/', $qNorm)) {
        respondBot(
            "Dạ rất vui được đồng hành chọn mùi hương cùng bạn! 🌸 Khi nào cần tư vấn thêm, kiểm tra đơn hoặc săn mã giảm giá cứ nhắn mình nhé!",
            [],
            ['🎯 Tư vấn nhanh 3 bước', 'Top bán chạy nhất', 'Xem giỏ hàng']
        );
    }
    $tenKhach = !empty($_SESSION['user']['ten']) ? (' **' . $_SESSION['user']['ten'] . '**') : '';
    respondBot(
        "Xin chào{$tenKhach}! ✨ Mình là **Chuyên gia Mùi hương AI** của **" . TEN_SHOP . "**.\nBạn có thể bấm **🎯 Tư vấn nhanh 3 bước**, nhắn tự nhiên (*“tặng bạn gái dưới 3 triệu”*, *“nước hoa nam đi làm”*) hoặc để lại SĐT để chuyên viên gọi hỗ trợ nhé!",
        [],
        ['🎯 Tư vấn nhanh 3 bước', 'Top bán chạy nhất', 'Tặng bạn gái ngọt ngào', 'Lấy mã giảm giá']
    );
}

// ===== 10.5. NHẬN DIỆN HỎI MUA MẶT HÀNG NGOÀI NƯỚC HOA =====
if (preg_match('/\b(dien thoai|iphone|samsung|ipad|laptop|may tinh|tai nghe|ban phim|chuot|tivi|tu lanh|may giat|quan ao|ao thun|ao so mi|ao khoac|quan jean|vay|dam|giay|dep|tui xach|balo|vi da|that lung|dong ho|kinh mat|mu|non|nhan|day chuyen|vong tay|bong tai|son|son moi|phan|mascara|ke mat|kem chong nang|sua rua mat|tay trang|serum|toner|kem duong|dau goi|sua tam|do an|tra sua|banh|banh dau xanh|keo|bia|ruou|nuoc ngot|xe may|o to|xe dap|sach|vo|but|gau bong|do choi|thuoc)\b/', $qNorm)
    && !preg_match('/(mui|huong|not|nuoc hoa)/', $qNorm)) {
    respondBot(
        "🌸 **" . TEN_SHOP . "** là Boutique chuyên biệt 100% về **Nước hoa Chính hãng (Fullbox & Chiết 10ml/20ml)**, hiện shop không kinh doanh mặt hàng bạn vừa hỏi ạ!\n\nTuy nhiên, một mùi hương cuốn hút sẽ là mảnh ghép hoàn hảo cho phong cách của bạn — bạn có muốn thử **Tư vấn chọn nước hoa 3 bước** không?",
        [],
        ['🎯 Tư vấn nhanh 3 bước', 'Top bán chạy nhất', 'Ưu đãi Đêm Hoàng Gia', 'Lấy mã giảm giá']
    );
}

// ===== 11. TƯ VẤN & TÌM KIẾM SẢN PHẨM THÔNG MINH (NHỚ NGỮ CẢNH) =====
$isFollowUpMore = (bool)preg_match('/(xem them|mau khac|chai khac|goi y khac|tiep di|con chai nao)/', $qNorm);
$isFollowUpCheaper = (bool)preg_match('/(re hon|thap hon|bot tien|tiet kiem hon)/', $qNorm);
$isGift = (bool)preg_match('/(qua tang|tang ban|tang vo|tang chong|tang nguoi yeu|tang me|tang sep|sinh nhat|valentine|20\/10|8\/3)/', $qNorm);

$where = ["p.ton_kho > 0"];
$params = [];
$moTaTieuChi = [];

$gioiTinhNow = '';
if (preg_match('/\b(unisex|ca nam va nu|phi gioi tinh)\b/', $qNorm)) {
    $gioiTinhNow = 'unisex';
} elseif (preg_match('/\b(nu|ban gai|vo|me|chi|co giao|quy co|nu tinh)\b/', $qNorm) && !preg_match('/\bnam\b/', $qNorm)) {
    $gioiTinhNow = 'nu';
} elseif (preg_match('/\b(nam|ban trai|chong|bo|sep nam|quy ong|lich lam|nam tinh)\b/', $qNorm)) {
    $gioiTinhNow = 'nam';
} elseif (($isFollowUpMore || $isFollowUpCheaper) && !empty($ctx['gioi_tinh'])) {
    $gioiTinhNow = $ctx['gioi_tinh'];
}

if ($gioiTinhNow === 'unisex') {
    $where[] = "p.gioi_tinh = 'unisex'";
    $moTaTieuChi[] = "Unisex";
} elseif ($gioiTinhNow === 'nu') {
    $where[] = "p.gioi_tinh IN ('nu', 'unisex')";
    $moTaTieuChi[] = "dành cho Nữ";
} elseif ($gioiTinhNow === 'nam') {
    $where[] = "p.gioi_tinh IN ('nam', 'unisex')";
    $moTaTieuChi[] = "dành cho Nam";
}

$maxGiaNow = null;
$minGiaNow = null;
if (preg_match('/tu\s*(\d+(?:[.,]\d+)?)\s*(?:tr|trieu)?\s*(?:den|toi|-)\s*(\d+(?:[.,]\d+)?)\s*(tr|trieu)/', $qNorm, $mGia)) {
    $minGiaNow = (int)(floatval(str_replace(',', '.', $mGia[1])) * 1000000);
    $maxGiaNow = (int)(floatval(str_replace(',', '.', $mGia[2])) * 1000000);
    if ($minGiaNow > $maxGiaNow) [$minGiaNow, $maxGiaNow] = [$maxGiaNow, $minGiaNow];
    $moTaTieuChi[] = "từ " . money($minGiaNow) . " đến " . money($maxGiaNow);
} elseif (preg_match('/(?:tam|khoang|tu|muc|gia)?\s*(\d+(?:[.,]\d+)?)\s*(tr|trieu)\s*(?:do xuong|tro xuong|tro lai|quay dau)/', $qNorm, $mGia)) {
    $maxGiaNow = (int)(floatval(str_replace(',', '.', $mGia[1])) * 1000000);
    $moTaTieuChi[] = "từ " . money($maxGiaNow) . " đổ xuống";
} elseif (preg_match('/(?:duoi|toi da|khong qua|nho hon|<=)\s*(\d+(?:[.,]\d+)?)\s*(tr|trieu)/', $qNorm, $mGia)) {
    $maxGiaNow = (int)(floatval(str_replace(',', '.', $mGia[1])) * 1000000);
    $moTaTieuChi[] = "dưới " . money($maxGiaNow);
} elseif (preg_match('/(?:tam|khoang|tu|muc|gia)?\s*(\d+(?:[.,]\d+)?)\s*(tr|trieu)\s*(?:do len|tro len)/', $qNorm, $mGia)) {
    $minGiaNow = (int)(floatval(str_replace(',', '.', $mGia[1])) * 1000000);
    $moTaTieuChi[] = "từ " . money($minGiaNow) . " trở lên";
} elseif (preg_match('/(?:tren|toi thieu|>=)\s*(\d+(?:[.,]\d+)?)\s*(tr|trieu)/', $qNorm, $mGia)) {
    $minGiaNow = (int)(floatval(str_replace(',', '.', $mGia[1])) * 1000000);
    $moTaTieuChi[] = "trên " . money($minGiaNow);
} elseif (preg_match('/(tam|khoang)\s*(\d+(?:[.,]\d+)?)\s*(tr|trieu)/', $qNorm, $mGia)) {
    $muc = (int)(floatval(str_replace(',', '.', $mGia[2])) * 1000000);
    $minGiaNow = max(0, $muc - 800000);
    $maxGiaNow = $muc + 800000;
    $moTaTieuChi[] = "tầm " . money($muc);
} elseif (preg_match('/(gia re|sinh vien|tiet kiem)/', $qNorm) || $isFollowUpCheaper) {
    $maxGiaNow = ($isFollowUpCheaper && !empty($ctx['max_gia'])) ? max(1200000, (int)($ctx['max_gia'] * 0.7)) : 2200000;
    $moTaTieuChi[] = "dưới " . money($maxGiaNow);
} elseif ($isFollowUpMore && !empty($ctx['max_gia'])) {
    $maxGiaNow = (int)$ctx['max_gia'];
}

if ($minGiaNow !== null) {
    $where[] = "p.gia >= ?";
    $params[] = $minGiaNow;
}
if ($maxGiaNow !== null) {
    $where[] = "p.gia <= ?";
    $params[] = $maxGiaNow;
}

$hoiChiet = (bool)preg_match('/(chiet|10ml|20ml|dung thu|mini)/', $qNorm);
if ($hoiChiet) {
    $moTaTieuChi[] = "có bản chiết 10ml / 20ml";
}

if ($isFollowUpMore && !empty($ctx['shown_ids'])) {
    $exIds = array_map('intval', $ctx['shown_ids']);
    $where[] = "p.id NOT IN (" . implode(',', $exIds) . ")";
}

// Lấy danh sách thương hiệu thực tế từ CSDL + các từ khóa dòng nổi tiếng để nhận diện chính xác
$dbBrandsRaw = $pdo->query("SELECT DISTINCT thuong_hieu FROM products WHERE ton_kho > 0 AND thuong_hieu <> ''")->fetchAll(PDO::FETCH_COLUMN);
$dsTuKhoa = [
    'dior', 'sauvage', 'chanel', 'bleu', 'coco', 'ysl', 'libre', 'black opium', 'mon paris', 'tom ford', 'oud',
    'le labo', 'santal', 'another 13', 'creed', 'aventus', 'versace', 'eros', 'gucci', 'jo malone',
    'roja', 'kilian', 'narciso', 'lancome', 'burberry', 'hermes', 'armani', 'baccarat', 'mfk',
    'parfums de marly', 'layton', 'delina', 'byredo', 'diptyque', 'replica', 'mancera', 'montale',
    'chloe', 'givenchy', 'good girl', 'amouage', 'initio', 'guerlain', 'valentino', 'prada',
    'calvin klein', 'armaf', 'xerjoff', 'nishane', 'penhaligon', 'frederic malle', 'bvlgari',
];
foreach ($dbBrandsRaw as $br) {
    $brNorm = botBoDau($br);
    if (strlen($brNorm) >= 2 && !in_array($brNorm, $dsTuKhoa, true)) {
        $dsTuKhoa[] = $brNorm;
    }
}
$tuTimThay = [];
foreach ($dsTuKhoa as $tk) {
    if (preg_match('/\b' . preg_quote($tk, '/') . '\b/', $qNorm)) {
        $tuTimThay[] = $tk;
    }
}
// Bắt thêm trường hợp khách hỏi đích danh "hãng X" / "thương hiệu X" dù X không có trong danh sách sẵn
if (empty($tuTimThay) && preg_match('/\b(?:hang|thuong hieu)\s+([a-z0-9&.\-\s]{2,28}?)(?:\s+(?:gia|duoi|tren|tam|khoang|co|khong|nao|gi|nhe|nha|a|dep|ban)\b|$)/', $qNorm, $mBrand)) {
    $candBrand = trim($mBrand[1]);
    if ($candBrand !== '' && !in_array($candBrand, ['nao', 'gi', 'nay', 'kia', 'nuoc hoa'], true)) {
        $tuTimThay[] = $candBrand;
    }
}

$coNguCanhMuaNuocHoa = $coTuKhoaNuocHoa || (bool)preg_match('/\b(mua|tim|chon|goi y|tu van|tang|qua|chai|fullbox|chiet|gia|duoi|tren|tam|nam|nu|unisex)\b/', $qNorm);

$nhomTuHuong = [];
if (preg_match('/\b(mat|tuoi mat|mua he|bien|cam|chanh|thanh lich)\b/', $qNorm) || ($coNguCanhMuaNuocHoa && preg_match('/\b(di lam|van phong|cong so|hang ngay|sach)\b/', $qNorm))) {
    $nhomTuHuong = array_merge($nhomTuHuong, ['biển', 'tươi mát', 'cam', 'chanh', 'trà', 'thơm', 'lê', 'bergamot']);
    $moTaTieuChi[] = "tươi mát, thanh lịch";
}
if (preg_match('/\b(ngot|vani|ca phe|quyen ru|mua dong|am ap)\b/', $qNorm) || ($coNguCanhMuaNuocHoa && preg_match('/\b(hen ho|di choi|buoi toi)\b/', $qNorm))) {
    $nhomTuHuong = array_merge($nhomTuHuong, ['vani', 'ngọt', 'cà phê', 'phương đông', 'tonka', 'hổ phách', 'mật ong']);
    $moTaTieuChi[] = "ngọt ấm, quyến rũ";
}
if (preg_match('/\b(go|huong go|tram|da thuoc|thuoc la|manh me|ca tinh|sang trong|niche|luu huong lau)\b/', $qNorm) || ($coNguCanhMuaNuocHoa && preg_match('/\b(cay|tiec)\b/', $qNorm))) {
    $nhomTuHuong = array_merge($nhomTuHuong, ['gỗ', 'cay', 'da thuộc', 'thuốc lá', 'trầm', 'đàn hương', 'tuyết tùng', 'extrait', 'parfum']);
    $moTaTieuChi[] = "hương gỗ & bám tỏa lâu";
}
if (preg_match('/\b(huong hoa|mui hoa|hoa co|hoa hong|hoa nhai|diu dang|nhe nhang|lang man|mau don)\b/', $qNorm)) {
    $nhomTuHuong = array_merge($nhomTuHuong, ['hoa cỏ', 'hoa hồng', 'hoa nhài', 'mẫu đơn', 'trái cây']);
    $moTaTieuChi[] = "hương hoa dịu dàng";
}

$sqlProd = "SELECT p.id, p.ten, p.thuong_hieu, p.gia, p.gia_cu, p.dung_tich, p.gioi_tinh, p.nhom_huong,
                   p.huong_dau, p.huong_giua, p.huong_cuoi, p.mo_ta, p.hinh_anh, p.ton_kho, $diemSub
            FROM products p WHERE " . implode(' AND ', $where) . " ORDER BY p.id DESC";
$stProd = $pdo->prepare($sqlProd);
$stProd->execute($params);
$candidates = $stProd->fetchAll(PDO::FETCH_ASSOC);

$scored = [];
$stopWords = ['cho', 'cua', 'voi', 'mui', 'huong', 'nuoc', 'hoa', 'chai', 'tim', 'mua', 'can', 'tuvan', 'tu', 'van', 'toi', 'minh', 'gia', 'bao', 'nhieu', 'xem', 'them', 'mau', 'khac', 're', 'hon', 'shop', 'ban', 'khong', 'co', 'hang', 'thuong', 'hieu', 'tam', 'khoang', 'duoi', 'tren', 'xuong', 'len', 'tro', 'lai', 'muc', 'loai', 'dong', 'nay', 'kia', 'nhe', 'nha', 'giup', 'nua'];
foreach ($candidates as $p) {
    $score = 1;
    $matchedKw = false;
    $tenLow = botBoDau($p['ten'] . ' ' . $p['thuong_hieu']);
    $noteStack = botBoDau($p['nhom_huong'] . ' ' . $p['huong_dau'] . ' ' . $p['huong_giua'] . ' ' . $p['huong_cuoi']);
    $haystack = $tenLow . ' ' . $noteStack . ' ' . botBoDau($p['mo_ta']);
    foreach ($tuTimThay as $tk) {
        if (strpos($tenLow, $tk) !== false) {
            $score += 24;
            $matchedKw = true;
        } elseif (strpos($haystack, $tk) !== false) {
            $score += 14;
            $matchedKw = true;
        }
    }
    foreach ($nhomTuHuong as $nh) {
        if (strpos($haystack, botBoDau($nh)) !== false) $score += 4;
    }
    foreach (preg_split('/\s+/', $qNorm) as $w) {
        if (strlen($w) >= 4 && !in_array($w, $stopWords, true)) {
            if (preg_match('/\b' . preg_quote($w, '/') . '\b/', $tenLow)) $score += 8;
            elseif (preg_match('/\b' . preg_quote($w, '/') . '\b/', $noteStack)) $score += 5;
        }
    }
    if ((float)($p['diem'] ?? 0) >= 4.5 && $score > 1) $score += 2;
    $scored[] = ['score' => $score, 'matched_kw' => $matchedKw, 'p' => $p];
}

usort($scored, fn($a, $b) => $b['score'] <=> $a['score']);

$coKhopTuKhoa = false;
foreach ($scored as $it) {
    if (!empty($it['matched_kw'])) {
        $coKhopTuKhoa = true;
        break;
    }
}

$maxScoreFound = $scored ? (int)$scored[0]['score'] : 0;
$coTieuChiNuocHoa = (
    $gioiTinhNow !== '' ||
    $maxGiaNow !== null ||
    $minGiaNow !== null ||
    $hoiChiet ||
    !empty($tuTimThay) ||
    !empty($nhomTuHuong) ||
    $isFollowUpMore ||
    $isFollowUpCheaper ||
    $isGift ||
    (bool)preg_match('/(nuoc hoa|mui huong|thom|xit|fullbox|tester)/', $qNorm)
);

if ($maxScoreFound < 7 && !$coTieuChiNuocHoa) {
    $cleanMsg = str_replace(['`', '*'], '', mb_substr($msg, 0, 60));
    respondBot(
        "✨ Mình là **Chuyên gia Mùi hương AI** chuyên tư vấn nước hoa tại **" . TEN_SHOP . "** (chỉ hỗ trợ chủ đề **nước hoa, mùi hương, đơn hàng và ưu đãi của shop**).\n\nCâu hỏi **“{$cleanMsg}”** nằm ngoài phạm vi tư vấn nước hoa hoặc chưa đủ thông tin mùi hương — bạn đang muốn **tìm nước hoa theo sở thích/ngân sách**, **tra cứu đơn hàng**, hay **nhận mã giảm giá** ạ?",
        [],
        ['🎯 Tư vấn nhanh 3 bước', 'Top bán chạy nhất', 'Lấy mã giảm giá', 'Kiểm tra đơn hàng']
    );
}

// Nếu khách hỏi đúng tên hãng/dòng sản phẩm cụ thể nhưng trong bộ lọc giá/tồn kho không có mẫu nào khớp
if (!empty($tuTimThay) && !$coKhopTuKhoa) {
    $allInStock = $pdo->query("SELECT * FROM products WHERE ton_kho > 0 ORDER BY da_ban DESC")->fetchAll(PDO::FETCH_ASSOC);
    $matchedNoFilter = [];
    foreach ($allInStock as $p) {
        $hayAll = botBoDau($p['ten'] . ' ' . $p['thuong_hieu'] . ' ' . $p['nhom_huong'] . ' ' . $p['mo_ta']);
        foreach ($tuTimThay as $tk) {
            if (strpos($hayAll, $tk) !== false) {
                $matchedNoFilter[] = $p;
                break;
            }
        }
    }

    $kwLabel = implode(', ', array_map('ucfirst', $tuTimThay));
    if (!empty($matchedNoFilter)) {
        $outAlt = [];
        foreach (array_slice($matchedNoFilter, 0, 3) as $idx => $mp) {
            $outAlt[] = formatBotProduct($mp, 96 - $idx * 2);
        }
        $tieuChiMiss = $moTaTieuChi ? (' trong mức **' . implode(', ', array_unique($moTaTieuChi)) . '**') : '';
        respondBot(
            "🔍 Shop hiện có **{$kwLabel}**, tuy nhiên bản **Fullbox** đang có giá cao hơn tiêu chí{$tieuChiMiss} (hoặc khác bộ lọc bạn chọn).\n\n💡 Bạn có thể chọn **bản Chiết 10ml/20ml** của chính mẫu này ngay bên dưới để trải nghiệm với chi phí tiết kiệm hơn rất nhiều:",
            $outAlt,
            ['Top bán chạy nhất', '🎯 Tư vấn nhanh 3 bước', 'Lấy mã giảm giá']
        );
    }

    $dsThHienCo = $pdo->query("SELECT DISTINCT thuong_hieu FROM products WHERE ton_kho > 0 AND thuong_hieu <> '' ORDER BY thuong_hieu LIMIT 10")->fetchAll(PDO::FETCH_COLUMN);
    $thListTxt = $dsThHienCo ? ("\n\n🧴 Các thương hiệu hiện có sẵn trong kho của shop: **" . implode(', ', $dsThHienCo) . "**.") : "";
    respondBot(
        "😔 Hiện tại trong dữ liệu kho của **" . TEN_SHOP . "** **chưa có sẵn** nước hoa thuộc dòng/hãng **{$kwLabel}** (hoặc đang tạm hết hàng).{$thListTxt}\n\nBạn có thể chọn một thương hiệu có sẵn ở trên, bấm **Top bán chạy nhất** hoặc **🎯 Tư vấn nhanh 3 bước** nhé!",
        [],
        ['🎯 Tư vấn nhanh 3 bước', 'Top bán chạy nhất', 'Shop bán những hãng nào', 'Lấy mã giảm giá']
    );
}

$top = array_slice($scored, 0, 3);
$prodOut = [];
foreach ($top as $idx => $it) {
    $prodOut[] = formatBotProduct($it['p'], min(99, 97 - $idx * 2));
}

$_SESSION['cb_ctx'] = [
    'gioi_tinh' => $gioiTinhNow ?: ($ctx['gioi_tinh'] ?? ''),
    'max_gia' => $maxGiaNow ?? ($ctx['max_gia'] ?? null),
    'shown_ids' => array_merge($isFollowUpMore ? ($ctx['shown_ids'] ?? []) : [], array_column($prodOut, 'id')),
];

if ($prodOut) {
    $top0 = $top[0]['p'];
    if ($tuTimThay && !empty($top[0]['matched_kw']) && $top[0]['score'] >= 24) {
        $p0 = $prodOut[0];
        $chietLine = $p0['gia_chiet_10'] ? ("\n• Bản **Chiết 10ml** dùng thử chỉ từ **" . $p0['gia_chiet_10'] . "**") : "";
        $reply = "💎 **{$top0['ten']}** ({$top0['thuong_hieu']} · {$top0['dung_tich']}ml) hiện có giá **{$p0['gia_fmt']}** (còn {$top0['ton_kho']} chai):\n"
               . "• Nhóm hương: **{$top0['nhom_huong']}**\n"
               . (!empty($top0['huong_dau']) ? "• Tầng hương: *{$top0['huong_dau']}* → *{$top0['huong_giua']}* → *{$top0['huong_cuoi']}*" : "")
               . $chietLine
               . "\nBạn có thể thêm nhanh bản **Chiết 10ml** hoặc **Fullbox** ngay bên dưới:";
        respondBot($reply, $prodOut, ['Xem thêm mẫu khác', 'Lấy mã giảm giá', 'Cách xịt thơm lâu']);
    }

    $tieuChiTxt = $moTaTieuChi ? (' theo tiêu chí **' . implode(', ', array_unique($moTaTieuChi)) . '**') : '';
    $giftNote = $isGift ? "\n🎁 *Shop tặng kèm **hộp quà nơ lụa & thiệp viết tay miễn phí** cho mọi đơn quà tặng nhé!*" : "";
    $reply = "🌸 Dựa trên yêu cầu của bạn, mình tuyển chọn **" . count($prodOut) . " tuyệt tác nước hoa**" . $tieuChiTxt . " có độ tương thích cao nhất:" . $giftNote;
    $nextSugs = ['Xem thêm mẫu khác', 'Rẻ hơn chút', 'Lấy mã giảm giá'];
    respondBot($reply, $prodOut, $nextSugs);
} else {
    respondBot(
        "Mình chưa tìm thấy mẫu khớp hoàn toàn với mức lọc này. Bạn thử bắt đầu lại với **Tư vấn nhanh 3 bước** nhé!",
        [],
        ['🎯 Tư vấn nhanh 3 bước', 'Top bán chạy nhất', 'Ưu đãi Đêm Hoàng Gia', 'Lấy mã giảm giá']
    );
}
