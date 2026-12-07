<?php
function taoPhanHoiDanhGiaTuDong($tenKhach, $tenSp, $soSao, $noiDung = '') {
    $khach = trim((string)$tenKhach) !== '' ? trim((string)$tenKhach) : 'bạn';
    $sp = trim((string)$tenSp) !== '' ? trim((string)$tenSp) : 'sản phẩm';
    $shop = defined('TEN_SHOP') ? TEN_SHOP : 'Cửa hàng';
    $sao = (int)$soSao;
    $ndLow = mb_strtolower((string)$noiDung, 'UTF-8');

    // Nếu đánh giá <= 3 sao -> chọn lời xin lỗi & hỗ trợ phù hợp
    if ($sao <= 3) {
        if (preg_match('/(giao|ship|đóng gói|hộp|vỡ|móp|chậm|trễ|vận chuyển)/u', $ndLow)) {
            return "{$shop} rất xin lỗi {$khach} về sự bất tiện trong quá trình đóng gói hoặc giao nhận {$sp}. Shop đã ghi nhận để khắc phục ngay và mong bạn nhắn Hotline/Zalo để đội ngũ hỗ trợ xử lý kịp thời cho bạn nhé!";
        }
        if ($sao <= 2) {
            return "Chân thành xin lỗi {$khach} vì trải nghiệm chưa hài lòng đối với {$sp}. {$shop} luôn đặt uy tín lên hàng đầu — mời bạn liên hệ Hotline/Zalo của shop để được hỗ trợ kiểm tra, đổi trả hoặc gửi ưu đãi bù đắp xứng đáng ạ.";
        }
        return "{$shop} thành thật xin lỗi {$khach} vì trải nghiệm với {$sp} chưa được trọn vẹn như kỳ vọng của bạn. Shop xin ghi nhận góp ý chân thành này và rất mong được hỗ trợ bạn tìm giải pháp phù hợp nhất ạ.";
    }

    // Nếu khách hỏi hoặc nhắc về độ bám tỏa / cách xịt -> chọn mẫu hỗ trợ lưu hương
    if (preg_match('/(bám|tỏa|lưu hương|bay mùi|cách xịt|hướng dẫn)/u', $ndLow)) {
        return "Cảm ơn {$khach} đã phản hồi về {$sp}. Để mùi hương bám tỏa lâu hơn (trên 6–8 tiếng), bạn có thể xịt ở điểm mạch ẩm hoặc cổ áo; nếu cần tư vấn chi tiết hơn theo cơ địa da, bạn nhắn Zalo/Hotline {$shop} hỗ trợ ngay nhé!";
    }

    // Đánh giá 4–5 sao -> tự động cảm ơn cá nhân hóa
    $mauCamOn = [
        "Cảm ơn {$khach} đã tin tưởng lựa chọn {$sp} tại {$shop}! Rất vui vì mùi hương này đã mang lại trải nghiệm ưng ý cho bạn. Chúc bạn luôn tự tin, cuốn hút và hẹn gặp lại bạn ở những mùi hương tiếp theo nhé!",
        "Chân thành cảm ơn lời nhận xét quý báu của {$khach} dành cho {$sp}! Sự yêu mến của bạn là động lực lớn nhất của {$shop}. Shop rất mong tiếp tục được đồng hành cùng bạn với nhiều ưu đãi tri ân trong các đơn hàng tới!",
        "Cảm ơn {$khach} đã yêu thích {$sp} tại {$shop}! Hy vọng hương thơm này sẽ luôn đồng hành cùng bạn trong mọi khoảnh khắc đáng nhớ. Nếu cần gợi ý thêm mùi mới cùng gu, cứ nhắn shop bất cứ lúc nào nhé!",
    ];
    $idx = abs(crc32($khach . '|' . $sp)) % count($mauCamOn);
    return $mauCamOn[$idx];
}
