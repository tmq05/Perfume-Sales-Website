<?php
require 'config/db.php';
$title = 'Khám phá mùi hương';

// Lấy toàn bộ sản phẩm từ database để chấm điểm gợi ý
$st = $pdo->query("
    SELECT p.*, COALESCE(AVG(r.so_sao), 0) AS diem, COUNT(r.id) AS so_dg
    FROM products p
    LEFT JOIN reviews r ON r.product_id = p.id
    GROUP BY p.id
    ORDER BY p.id DESC
");
$dsSanPham = $st->fetchAll(PDO::FETCH_ASSOC);

// Chuẩn bị dữ liệu sản phẩm cho JavaScript chấm điểm & hiển thị kết quả
$spJs = [];
foreach ($dsSanPham as $p) {
    $gia = (int)$p['gia'];
    $giaChiet = (int)(round(($gia * 0.15) / 10000) * 10000);
    if ($giaChiet < 150000) $giaChiet = 150000;
    $spJs[] = [
        'id' => (int)$p['id'],
        'ten' => $p['ten'],
        'thuong_hieu' => $p['thuong_hieu'],
        'gia' => $gia,
        'gia_fmt' => money($gia),
        'gia_chiet_fmt' => money($giaChiet),
        'dung_tich' => (int)$p['dung_tich'],
        'gioi_tinh' => strtolower($p['gioi_tinh'] ?? 'unisex'),
        'nhom_huong' => $p['nhom_huong'] ?? '',
        'huong_dau' => $p['huong_dau'] ?? '',
        'huong_giua' => $p['huong_giua'] ?? '',
        'huong_cuoi' => $p['huong_cuoi'] ?? '',
        'mo_ta' => $p['mo_ta'] ?? '',
        'hinh_anh' => $p['hinh_anh'] ? urlAnh($p['hinh_anh']) : '',
        'ton_kho' => (int)($p['ton_kho'] ?? 1),
    ];
}

// 6 BỘ CÂU HỎI CHUYÊN BIỆT (Mỗi bộ gồm 6 câu hỏi chuẩn theo từng mục đích khám phá)
$boCauHoi = [
    'tri_ky' => [
        'ten' => 'Bộ 1: Khám Phá Mùi Hương Tri Kỷ',
        'mo_ta_ngan' => 'Tìm kiếm mùi hương đại diện cho cá tính, phong cách và khí chất riêng của bạn.',
        'icon' => '✨',
        'cau_hoi' => [
            [
                'tieu_de' => 'Bạn muốn tìm nước hoa dành cho ai?',
                'loai' => 'doi_tuong',
                'lua_chon' => [
                    ['ma' => 'nam', 'ten' => 'Dành cho Nam', 'mo_ta' => 'Lịch lãm, mạnh mẽ, nam tính', 'tags' => ['nam', 'go', 'cay', 'thom']],
                    ['ma' => 'nu', 'ten' => 'Dành cho Nữ', 'mo_ta' => 'Dịu dàng, quyến rũ, nữ tính', 'tags' => ['nu', 'hoa', 'ngot', 'trai_cay']],
                    ['ma' => 'unisex', 'ten' => 'Mùi hương Unisex', 'mo_ta' => 'Hiện đại, tự do, cả nam và nữ đều dùng được', 'tags' => ['unisex', 'go', 'thom', 'tuoi_mat']],
                    ['ma' => 'qua_tang', 'ten' => 'Làm quà tặng', 'mo_ta' => 'Tôi muốn tìm quà tặng ý nghĩa cho người khác', 'tags' => ['unisex', 'nam', 'nu', 'sang_trong']],
                ]
            ],
            [
                'tieu_de' => '{ChuNgu} bị thu hút bởi hương vị tự nhiên nào nhất?',
                'loai' => 'huong_tu_nhien',
                'lua_chon' => [
                    ['ma' => 'bien_traicay', 'ten' => 'Gió biển mát lạnh & Trái cây mọng nước', 'mo_ta' => 'Cảm giác sảng khoái, sạch sẽ và ngập tràn năng lượng của đại dương.', 'tags' => ['tuoi_mat', 'trai_cay', 'bien', 'chanh', 'cam', 'le', 'dua', 'tao']],
                    ['ma' => 'rung_go', 'ten' => 'Rừng thông sương mù & Gỗ ấm sau mưa', 'mo_ta' => 'Mộc mạc, trầm tĩnh, mang lại sự vững chãi và vĩnh cửu.', 'tags' => ['go', 'dan_huong', 'tuyet_tung', 'hoac_huong', 'reu_soi', 'ho_phach']],
                    ['ma' => 'vani_caphe', 'ten' => 'Bánh ngọt Vani & Khói cà phê ấm áp', 'mo_ta' => 'Ngọt ngào, quyến rũ, tạo cảm giác ấm cúng và nịnh mũi.', 'tags' => ['ngot', 'vani', 'ca_phe', 'tonka']],
                    ['ma' => 'hoa_co', 'ten' => 'Khu vườn ngập tràn hoa cỏ sương sớm', 'mo_ta' => 'Mềm mại, thanh tao, lãng mạn và dịu mát.', 'tags' => ['hoa', 'nhai', 'hong', 'lan', 'oai_huong', 'hoa_cam']],
                    ['ma' => 'thuocla_da', 'ten' => 'Lá thuốc lá khô & Da thuộc gai góc', 'mo_ta' => 'Mạnh mẽ, ấm nóng, bí ẩn và đầy cá tính.', 'tags' => ['cay', 'go', 'tieu', 'gung', 'ambroxan', 'bach_duong']],
                    ['ma' => 'tra_thaomoc', 'ten' => 'Hương trà xanh & Thảo mộc thanh khiết', 'mo_ta' => 'Thanh tao, tĩnh lặng, thư thái nhẹ nhàng đầu óc.', 'tags' => ['thom', 'bac_ha', 'oai_huong', 'xa_huong', 'bergamot', 'tuoi_mat']],
                ]
            ],
            [
                'tieu_de' => 'Phong cách nào miêu tả đúng nhất khí chất của {chu_ngu}?',
                'loai' => 'phong_cach',
                'lua_chon' => [
                    ['ma' => 'thanh_lich', 'ten' => 'Thanh lịch, tinh tế & sang trọng', 'mo_ta' => 'Chỉn chu trong từng chi tiết, tạo thiện cảm tự nhiên và đẳng cấp.', 'tags' => ['thom', 'go', 'hoa', 'sang_trong']],
                    ['ma' => 'tre_trung', 'ten' => 'Trẻ trung, năng động & phóng khoáng', 'mo_ta' => 'Luôn tràn đầy sức sống, yêu tự do và sự thoải mái.', 'tags' => ['tuoi_mat', 'trai_cay', 'bien']],
                    ['ma' => 'quyen_ru', 'ten' => 'Quyến rũ, ngọt ngào & cuốn hút', 'mo_ta' => 'Để lại ấn tượng sâu đậm, khiến người đối diện muốn tiến lại gần.', 'tags' => ['ngot', 'vani', 'ca_phe', 'hoa']],
                    ['ma' => 'bi_an', 'ten' => 'Lạnh lùng, tối giản & có chiều sâu', 'mo_ta' => 'Không ồn ào phô trương nhưng có sức hút bí ẩn khó đoán.', 'tags' => ['go', 'cay', 'xa_huong', 'ambroxan']],
                ]
            ],
            [
                'tieu_de' => '{ChuNgu} thường sử dụng nước hoa vào dịp nào nhiều nhất?',
                'loai' => 'dip_dung',
                'lua_chon' => [
                    ['ma' => 'di_lam', 'ten' => 'Đi làm công sở & gặp gỡ đối tác', 'mo_ta' => 'Cần sự lịch sự, tinh tế, chuyên nghiệp trong không gian kín.', 'tags' => ['thom', 'tuoi_mat', 'hoa', 'go']],
                    ['ma' => 'hen_ho', 'ten' => 'Hẹn hò lãng mạn & đi chơi tối', 'mo_ta' => 'Cần sự ấm áp, gợi cảm, tạo dấu ấn khó quên bên người thương.', 'tags' => ['ngot', 'vani', 'ca_phe', 'cay', 'go']],
                    ['ma' => 'hang_ngay', 'ten' => 'Dạo phố, cà phê & sinh hoạt hằng ngày', 'mo_ta' => 'Nhẹ nhàng, sảng khoái, dễ chịu trong mọi thời tiết.', 'tags' => ['tuoi_mat', 'trai_cay', 'bien', 'hoa']],
                    ['ma' => 'su_kien', 'ten' => 'Tiệc tùng & sự kiện quan trọng', 'mo_ta' => 'Sang trọng, nổi bật và khẳng định đẳng cấp riêng.', 'tags' => ['go', 'cay', 'ngot', 'sang_trong']],
                ]
            ],
            [
                'tieu_de' => '{ChuNgu} yêu thích độ tỏa hương và lưu hương như thế nào?',
                'loai' => 'do_luu_huong',
                'lua_chon' => [
                    ['ma' => 'nhe_nhang', 'ten' => 'Thoang thoảng, ôm sát làn da (Skin Scent)', 'mo_ta' => 'Tinh tế, nhẹ nhàng, chỉ khi tiến lại gần mới cảm nhận rõ.', 'tags' => ['tuoi_mat', 'hoa', 'trai_cay']],
                    ['ma' => 'vua_phai', 'ten' => 'Vừa phải, lưu hương ổn định 6 – 8 tiếng', 'mo_ta' => 'Cân bằng hoàn hảo giữa độ lịch sự và khả năng gây thương nhớ.', 'tags' => ['thom', 'hoa', 'go']],
                    ['ma' => 'manh_me', 'ten' => 'Tỏa hương xa & bám tỏa cực lâu trên 8 tiếng', 'mo_ta' => 'Mạnh mẽ, sắc nét, để lại vệt hương lôi cuốn mỗi khi bước qua.', 'tags' => ['go', 'cay', 'ngot', 'ca_phe', 'vani']],
                ]
            ],
            [
                'tieu_de' => 'Mức ngân sách dự kiến cho chai nước hoa này là bao nhiêu?',
                'loai' => 'ngan_sach',
                'lua_chon' => [
                    ['ma' => 'duoi_2tr5', 'ten' => 'Dưới 2.500.000đ', 'mo_ta' => 'Các dòng nước hoa trẻ trung, dễ dùng và tối ưu chi phí.', 'tags' => ['gia_thap']],
                    ['ma' => 'tu_2tr5_4tr', 'ten' => 'Từ 2.500.000đ – 4.000.000đ', 'mo_ta' => 'Phân khúc cao cấp phổ biến từ Dior, Chanel, YSL, Jo Malone...', 'tags' => ['gia_trung']],
                    ['ma' => 'tren_4tr', 'ten' => 'Trên 4.000.000đ (Niche & Luxury)', 'mo_ta' => 'Những tuyệt tác mùi hương xa xỉ, độc đáo và đẳng cấp.', 'tags' => ['gia_cao', 'sang_trong']],
                    ['ma' => 'inh_hoat', 'ten' => 'Linh hoạt theo độ phù hợp', 'mo_ta' => 'Ưu tiên mùi hương hợp gu nhất, có thể thử từ chiết 10ml đến fullbox.', 'tags' => ['gia_linh_hoat']],
                ]
            ],
        ]
    ],

    'qua_tang' => [
        'ten' => 'Bộ 2: Chọn Nước Hoa Làm Quà Tặng',
        'mo_ta_ngan' => '6 câu hỏi giúp bạn chọn món quà tinh tế, đúng ý người thương, bạn bè hoặc sếp.',
        'icon' => '🎁',
        'cau_hoi' => [
            [
                'tieu_de' => 'Bạn muốn tặng nước hoa cho ai?',
                'loai' => 'doi_tuong',
                'lua_chon' => [
                    ['ma' => 'nam', 'ten' => 'Bạn trai / Chồng / Đồng nghiệp Nam', 'mo_ta' => 'Tìm mùi hương nam tính, lịch lãm và cuốn hút', 'tags' => ['nam', 'go', 'cay', 'thom']],
                    ['ma' => 'nu', 'ten' => 'Bạn gái / Vợ / Người thân Nữ', 'mo_ta' => 'Tìm mùi hương nữ tính, ngọt ngào và thanh lịch', 'tags' => ['nu', 'hoa', 'ngot', 'trai_cay']],
                    ['ma' => 'unisex', 'ten' => 'Bạn bè / Đối tác (Ưu tiên Unisex an toàn)', 'mo_ta' => 'Mùi hương tinh tế, hiện đại, ai dùng cũng yêu thích', 'tags' => ['unisex', 'thom', 'tuoi_mat', 'go']],
                ]
            ],
            [
                'tieu_de' => 'Người nhận quà ở độ tuổi và phong thái nào?',
                'loai' => 'phong_cach',
                'lua_chon' => [
                    ['ma' => 'tre_trung', 'ten' => 'Dưới 25 tuổi – Năng động, hiện đại', 'mo_ta' => 'Thích sự tươi mới, trẻ trung, bắt kịp xu hướng.', 'tags' => ['tuoi_mat', 'trai_cay', 'ngot']],
                    ['ma' => 'thanh_lich', 'ten' => '25 – 35 tuổi – Thanh lịch, trưởng thành', 'mo_ta' => 'Chú trọng hình ảnh cá nhân, vừa quyến rũ vừa tinh tế.', 'tags' => ['hoa', 'thom', 'go', 'vani']],
                    ['ma' => 'bi_an', 'ten' => 'Trên 35 tuổi – Đĩnh đạc, sang trọng', 'mo_ta' => 'Yêu thích chiều sâu, sự từng trải và đẳng cấp thương hiệu.', 'tags' => ['go', 'cay', 'sang_trong']],
                ]
            ],
            [
                'tieu_de' => 'Người ấy bị thu hút bởi hương vị tự nhiên nào nhất?',
                'loai' => 'huong_tu_nhien',
                'lua_chon' => [
                    ['ma' => 'bien_traicay', 'ten' => 'Gió biển mát lạnh & Trái cây mọng nước', 'mo_ta' => 'Cảm giác sảng khoái, sạch sẽ và ngập tràn năng lượng.', 'tags' => ['tuoi_mat', 'trai_cay', 'bien', 'chanh', 'le']],
                    ['ma' => 'hoa_co', 'ten' => 'Khu vườn ngập tràn hoa cỏ sương sớm', 'mo_ta' => 'Mềm mại, thanh tao, lãng mạn và dịu mát.', 'tags' => ['hoa', 'nhai', 'hong', 'lan']],
                    ['ma' => 'vani_caphe', 'ten' => 'Bánh ngọt Vani & Khói cà phê ấm áp', 'mo_ta' => 'Ngọt ngào, quyến rũ, tạo cảm giác ấm cúng và nịnh mũi.', 'tags' => ['ngot', 'vani', 'ca_phe']],
                    ['ma' => 'rung_go', 'ten' => 'Rừng thông sương mù & Gỗ ấm sau mưa', 'mo_ta' => 'Mộc mạc, trầm tĩnh, mang lại sự vững chãi và vĩnh cửu.', 'tags' => ['go', 'dan_huong', 'tuyet_tung', 'cay']],
                ]
            ],
            [
                'tieu_de' => 'Dịp tặng quà đặc biệt của bạn là gì?',
                'loai' => 'dip_dung',
                'lua_chon' => [
                    ['ma' => 'hen_ho', 'ten' => 'Kỷ niệm tình yêu / Valentine / Sinh nhật người thương', 'mo_ta' => 'Món quà lãng mạn, gắn kết cảm xúc đôi lứa.', 'tags' => ['ngot', 'hoa', 'vani', 'cay']],
                    ['ma' => 'di_lam', 'ten' => 'Tri ân Sếp / Đối tác / Đồng nghiệp', 'mo_ta' => 'Món quà chỉn chu, lịch thiệp từ thương hiệu danh tiếng.', 'tags' => ['thom', 'go', 'sang_trong']],
                    ['ma' => 'hang_ngay', 'ten' => 'Quà tặng bất ngờ không nhân dịp gì', 'mo_ta' => 'Dễ dùng hằng ngày để người ấy luôn nhớ tới bạn.', 'tags' => ['tuoi_mat', 'trai_cay', 'hoa']],
                ]
            ],
            [
                'tieu_de' => 'Bạn muốn món quà mang lại ấn tượng gì khi mở hộp?',
                'loai' => 'do_luu_huong',
                'lua_chon' => [
                    ['ma' => 'vua_phai', 'ten' => 'Thương hiệu nổi tiếng ai cũng biết (Chanel, Dior, YSL...)', 'mo_ta' => 'Độ nhận diện cao, sang trọng và dễ làm hài lòng người nhận.', 'tags' => ['thom', 'hoa', 'go']],
                    ['ma' => 'nhe_nhang', 'ten' => 'Mùi hương tinh khôi, an toàn, không kén mũi', 'mo_ta' => 'Dù người nhận chưa dùng nước hoa nhiều vẫn thích ngay.', 'tags' => ['tuoi_mat', 'trai_cay', 'hoa']],
                    ['ma' => 'manh_me', 'ten' => 'Mùi hương độc đáo, sang trọng & lưu hương thật lâu', 'mo_ta' => 'Thể hiện sự đầu tư và gu thẩm mỹ tinh tường của người tặng.', 'tags' => ['go', 'cay', 'sang_trong', 'ngot']],
                ]
            ],
            [
                'tieu_de' => 'Ngân sách quà tặng bạn dự kiến là bao nhiêu?',
                'loai' => 'ngan_sach',
                'lua_chon' => [
                    ['ma' => 'duoi_2tr5', 'ten' => 'Dưới 2.500.000đ', 'mo_ta' => 'Thiết thực, trẻ trung và tinh tế.', 'tags' => ['gia_thap']],
                    ['ma' => 'tu_2tr5_4tr', 'ten' => 'Từ 2.500.000đ – 4.000.000đ', 'mo_ta' => 'Mức ngân sách lý tưởng cho các dòng Designer cao cấp.', 'tags' => ['gia_trung']],
                    ['ma' => 'tren_4tr', 'ten' => 'Trên 4.000.000đ', 'mo_ta' => 'Quà tặng thượng hạng, đẳng cấp.', 'tags' => ['gia_cao', 'sang_trong']],
                ]
            ],
        ]
    ],

    'hen_ho' => [
        'ten' => 'Bộ 3: Nước Hoa Hẹn Hò & Quyến Rũ',
        'mo_ta_ngan' => '6 câu hỏi tìm "vũ khí bí mật" giúp bạn thu hút mọi ánh nhìn trong buổi hẹn tối.',
        'icon' => '🌹',
        'cau_hoi' => [
            [
                'tieu_de' => 'Bạn tìm mùi hương hẹn hò cho phong cách giới tính nào?',
                'loai' => 'doi_tuong',
                'lua_chon' => [
                    ['ma' => 'nam', 'ten' => 'Nam tính & Lôi cuốn', 'mo_ta' => 'Ấm áp, mạnh mẽ, tạo cảm giác che chở vững chãi', 'tags' => ['nam', 'go', 'cay', 'thom']],
                    ['ma' => 'nu', 'ten' => 'Nữ tính & Gợi cảm', 'mo_ta' => 'Ngọt ngào, mềm mại, khiến đối phương vấn vương', 'tags' => ['nu', 'ngot', 'hoa', 'vani']],
                    ['ma' => 'unisex', 'ten' => 'Unisex Bí ẩn & Hiện đại', 'mo_ta' => 'Cuốn hút theo cách riêng biệt, khó đoán', 'tags' => ['unisex', 'go', 'thom']],
                ]
            ],
            [
                'tieu_de' => 'Không gian buổi hẹn hò lý tưởng của bạn là ở đâu?',
                'loai' => 'dip_dung',
                'lua_chon' => [
                    ['ma' => 'hen_ho', 'ten' => 'Nhà hàng ánh nến lãng mạn / Rooftop Bar', 'mo_ta' => 'Không gian ấm cúng, sang trọng về đêm.', 'tags' => ['ngot', 'vani', 'ca_phe', 'cay', 'go']],
                    ['ma' => 'hang_ngay', 'ten' => 'Dạo phố, xem phim & cà phê gần gũi', 'mo_ta' => 'Tự nhiên, thoải mái nhưng vẫn thật thơm khi ngồi cạnh nhau.', 'tags' => ['hoa', 'trai_cay', 'thom']],
                    ['ma' => 'su_kien', 'ten' => 'Bữa tiệc sôi động & Lounge sang trọng', 'mo_ta' => 'Cần mùi hương nổi bật, bốc tỏa mạnh mẽ giữa đám đông.', 'tags' => ['cay', 'ngot', 'vani', 'ambroxan']],
                ]
            ],
            [
                'tieu_de' => 'Nốt hương quyến rũ nào làm bạn rung động nhất?',
                'loai' => 'huong_tu_nhien',
                'lua_chon' => [
                    ['ma' => 'vani_caphe', 'ten' => 'Vani ngọt ấm, Cà phê & Đậu Tonka', 'mo_ta' => 'Ngọt ngào gây nghiện, cực kỳ nịnh mũi trong tiết trời se lạnh.', 'tags' => ['ngot', 'vani', 'ca_phe', 'tonka']],
                    ['ma' => 'hoa_co', 'ten' => 'Hoa nhài trắng, Hoa cam & Xạ hương', 'mo_ta' => 'Vừa thanh khiết vừa gợi cảm một cách tinh tế.', 'tags' => ['hoa', 'nhai', 'hoa_cam', 'xa_huong']],
                    ['ma' => 'thuocla_da', 'ten' => 'Hổ phách, Tiêu cay & Gỗ trầm ấm', 'mo_ta' => 'Nam tính, từng trải và đầy sức hút giới tính.', 'tags' => ['cay', 'go', 'ho_phach', 'ambroxan']],
                ]
            ],
            [
                'tieu_de' => 'Bạn muốn để lại ấn tượng gì trong tâm trí người ấy?',
                'loai' => 'phong_cach',
                'lua_chon' => [
                    ['ma' => 'quyen_ru', 'ten' => 'Ngọt ngào, nồng nàn & muốn ôm thật lâu', 'mo_ta' => 'Tạo cảm giác gần gũi, ấm áp ngay từ khoảnh khắc đầu tiên.', 'tags' => ['ngot', 'vani', 'hoa']],
                    ['ma' => 'thanh_lich', 'ten' => 'Tinh tế, lịch thiệp & sang trọng', 'mo_ta' => 'Ghi điểm tuyệt đối bởi sự chỉn chu và gu thẩm mỹ cao.', 'tags' => ['thom', 'go', 'hoa']],
                    ['ma' => 'bi_an', 'ten' => 'Bí ẩn, cá tính & khiến người ấy tò mò', 'mo_ta' => 'Một mùi hương khác biệt không trộn lẫn với bất kỳ ai.', 'tags' => ['cay', 'go', 'ambroxan']],
                ]
            ],
            [
                'tieu_de' => 'Khoảng cách tỏa hương bạn mong muốn trong buổi hẹn?',
                'loai' => 'do_luu_huong',
                'lua_chon' => [
                    ['ma' => 'nhe_nhang', 'ten' => 'Thầm thì ở khoảng cách gần (Dưới 1 cánh tay)', 'mo_ta' => 'Đủ để người ấy bất ngờ khi nghiêng đầu lại gần bạn.', 'tags' => ['hoa', 'tuoi_mat', 'xa_huong']],
                    ['ma' => 'manh_me', 'ten' => 'Lan tỏa nổi bật ngay từ khi bước vào', 'mo_ta' => 'Lưu hương suốt cả buổi tối đến tận ngày hôm sau.', 'tags' => ['ngot', 'cay', 'go', 'vani']],
                ]
            ],
            [
                'tieu_de' => 'Ngân sách bạn dành cho chai nước hoa hẹn hò này?',
                'loai' => 'ngan_sach',
                'lua_chon' => [
                    ['ma' => 'duoi_2tr5', 'ten' => 'Dưới 2.500.000đ', 'mo_ta' => 'Các dòng nước hoa đi chơi tối trẻ trung, cực hút.', 'tags' => ['gia_thap']],
                    ['ma' => 'tu_2tr5_4tr', 'ten' => 'Từ 2.500.000đ – 4.000.000đ', 'mo_ta' => 'Những biểu tượng quyến rũ từ YSL, Dior, Chanel.', 'tags' => ['gia_trung']],
                    ['ma' => 'inh_hoat', 'ten' => 'Tất cả phân khúc (Ưu tiên độ hợp gu)', 'mo_ta' => 'Hiển thị các lựa chọn xuất sắc nhất.', 'tags' => ['gia_linh_hoat']],
                ]
            ],
        ]
    ],

    'cong_so' => [
        'ten' => 'Bộ 4: Nước Hoa Công Sở & Hằng Ngày',
        'mo_ta_ngan' => '6 câu hỏi chọn mùi hương thanh lịch, sạch sẽ, tạo thiện cảm nơi văn phòng.',
        'icon' => '💼',
        'cau_hoi' => [
            [
                'tieu_de' => 'Bạn tìm nước hoa đi làm dành cho ai?',
                'loai' => 'doi_tuong',
                'lua_chon' => [
                    ['ma' => 'nam', 'ten' => 'Nam giới công sở', 'mo_ta' => 'Lịch lãm, đĩnh đạc, đáng tin cậy', 'tags' => ['nam', 'go', 'thom', 'tuoi_mat']],
                    ['ma' => 'nu', 'ten' => 'Nữ giới công sở', 'mo_ta' => 'Thanh lịch, trang nhã, tươi tắn', 'tags' => ['nu', 'hoa', 'trai_cay', 'thom']],
                    ['ma' => 'unisex', 'ten' => 'Phong cách Unisex tối giản', 'mo_ta' => 'Sạch sẽ, hiện đại, phù hợp mọi môi trường', 'tags' => ['unisex', 'tuoi_mat', 'thom']],
                ]
            ],
            [
                'tieu_de' => 'Môi trường làm việc hằng ngày của bạn như thế nào?',
                'loai' => 'dip_dung',
                'lua_chon' => [
                    ['ma' => 'di_lam', 'ten' => 'Văn phòng máy lạnh kín suốt 8 tiếng', 'mo_ta' => 'Ưu tiên hương thơm dịu mát, lịch sự, không gây ngợp.', 'tags' => ['tuoi_mat', 'hoa', 'trai_cay', 'thom']],
                    ['ma' => 'su_kien', 'ten' => 'Thường xuyên họp hành, ký kết với đối tác', 'mo_ta' => 'Cần mùi hương khẳng định phong thái chuyên nghiệp, uy tín.', 'tags' => ['go', 'thom', 'sang_trong']],
                    ['ma' => 'hang_ngay', 'ten' => 'Di chuyển ngoài trời & sáng tạo tự do', 'mo_ta' => 'Cần hương thơm giàu năng lượng, bám tỏa tốt.', 'tags' => ['tuoi_mat', 'bien', 'cay', 'go']],
                ]
            ],
            [
                'tieu_de' => 'Tông mùi nào giúp bạn có tinh thần làm việc tốt nhất?',
                'loai' => 'huong_tu_nhien',
                'lua_chon' => [
                    ['ma' => 'bien_traicay', 'ten' => 'Cam Bergamot, Chanh tươi & Gió biển', 'mo_ta' => 'Đánh thức sự tỉnh táo, sảng khoái ngay từ sáng sớm.', 'tags' => ['tuoi_mat', 'bien', 'chanh', 'cam']],
                    ['ma' => 'hoa_co', 'ten' => 'Trà trắng, Hoa lan Nam Phi & Quả lê', 'mo_ta' => 'Nhẹ nhàng, thư thái, giảm căng thẳng hiệu quả.', 'tags' => ['hoa', 'trai_cay', 'le', 'lan']],
                    ['ma' => 'rung_go', 'ten' => 'Gỗ Tuyết tùng, Đàn hương & Thảo mộc', 'mo_ta' => 'Điềm tĩnh, tập trung và chững chạc.', 'tags' => ['go', 'thom', 'tuyet_tung', 'dan_huong']],
                ]
            ],
            [
                'tieu_de' => 'Trang phục đi làm thường ngày của bạn là gì?',
                'loai' => 'phong_cach',
                'lua_chon' => [
                    ['ma' => 'thanh_lich', 'ten' => 'Suit, Sơ mi hoặc Đầm công sở thanh lịch', 'mo_ta' => 'Chuẩn mực, chỉn chu và sang trọng.', 'tags' => ['thom', 'go', 'hoa']],
                    ['ma' => 'tre_trung', 'ten' => 'Smart-casual trẻ trung, năng động', 'mo_ta' => 'Thoải mái, hiện đại và thân thiện.', 'tags' => ['tuoi_mat', 'trai_cay', 'bien']],
                ]
            ],
            [
                'tieu_de' => 'Độ lưu hương bạn mong muốn cho một ngày làm việc?',
                'loai' => 'do_luu_huong',
                'lua_chon' => [
                    ['ma' => 'nhe_nhang', 'ten' => 'Nhẹ nhàng 4 – 6 tiếng (Có thể xịt dặm buổi trưa)', 'mo_ta' => 'Luôn giữ cảm giác tươi mới như vừa tắm xong.', 'tags' => ['tuoi_mat', 'bien', 'trai_cay']],
                    ['ma' => 'vua_phai', 'ten' => 'Bền bỉ từ sáng đến lúc tan ca (6 – 8 tiếng)', 'mo_ta' => 'Xịt một lần buổi sáng, thơm dịu đến cuối ngày.', 'tags' => ['thom', 'go', 'hoa']],
                ]
            ],
            [
                'tieu_de' => 'Mức ngân sách cho chai nước hoa đi làm hằng ngày?',
                'loai' => 'ngan_sach',
                'lua_chon' => [
                    ['ma' => 'duoi_2tr5', 'ten' => 'Dưới 2.500.000đ', 'mo_ta' => 'Kinh tế, thoải mái sử dụng mỗi ngày.', 'tags' => ['gia_thap']],
                    ['ma' => 'tu_2tr5_4tr', 'ten' => 'Từ 2.500.000đ – 4.000.000đ', 'mo_ta' => 'Đầu tư xứng đáng cho hình ảnh chuyên nghiệp.', 'tags' => ['gia_trung']],
                    ['ma' => 'inh_hoat', 'ten' => 'Linh hoạt mọi mức giá', 'mo_ta' => 'Gợi ý tất cả các chai hợp môi trường công sở nhất.', 'tags' => ['gia_linh_hoat']],
                ]
            ],
        ]
    ],

    'theo_mua' => [
        'ten' => 'Bộ 5: Nước Hoa Theo Mùa & Thời Tiết',
        'mo_ta_ngan' => '6 câu hỏi giúp chọn mùi hương hài hòa tuyệt đối với nhiệt độ và thời tiết.',
        'icon' => '🌤️',
        'cau_hoi' => [
            [
                'tieu_de' => 'Bạn muốn chọn nước hoa theo mùa dành cho ai?',
                'loai' => 'doi_tuong',
                'lua_chon' => [
                    ['ma' => 'nam', 'ten' => 'Dành cho Nam', 'mo_ta' => 'Phong độ trong mọi điều kiện thời tiết', 'tags' => ['nam', 'go', 'thom']],
                    ['ma' => 'nu', 'ten' => 'Dành cho Nữ', 'mo_ta' => 'Tỏa sáng dịu dàng suốt 4 mùa', 'tags' => ['nu', 'hoa', 'ngot', 'trai_cay']],
                    ['ma' => 'unisex', 'ten' => 'Mùi hương Unisex', 'mo_ta' => 'Linh hoạt, dễ phối đồ theo mùa', 'tags' => ['unisex', 'tuoi_mat', 'go']],
                ]
            ],
            [
                'tieu_de' => 'Bạn đang tìm nước hoa cho mùa / thời tiết nào?',
                'loai' => 'huong_tu_nhien',
                'lua_chon' => [
                    ['ma' => 'bien_traicay', 'ten' => 'Mùa Hè nắng nóng – Cần sự mát lạnh tức thì', 'mo_ta' => 'Hương biển, cam chanh, bạc hà xua tan cái nóng.', 'tags' => ['tuoi_mat', 'bien', 'chanh', 'bac_ha']],
                    ['ma' => 'hoa_co', 'ten' => 'Mùa Xuân / Thu mát mẻ – Dịu dàng, lãng mạn', 'mo_ta' => 'Hương hoa cỏ, trái cây chín mọng và gỗ nhẹ.', 'tags' => ['hoa', 'trai_cay', 'le', 'thom']],
                    ['ma' => 'vani_caphe', 'ten' => 'Mùa Đông giá lạnh / Mưa se lạnh – Cần sự ấm áp', 'mo_ta' => 'Hương vani, cà phê, hổ phách và gỗ cay nồng.', 'tags' => ['ngot', 'vani', 'ca_phe', 'cay', 'go']],
                ]
            ],
            [
                'tieu_de' => 'Thời điểm bạn thường ra ngoài trong ngày là khi nào?',
                'loai' => 'dip_dung',
                'lua_chon' => [
                    ['ma' => 'hang_ngay', 'ten' => 'Ban ngày dưới ánh nắng', 'mo_ta' => 'Ưu tiên các nốt hương trong trẻo, sảng khoái.', 'tags' => ['tuoi_mat', 'trai_cay', 'hoa']],
                    ['ma' => 'hen_ho', 'ten' => 'Buổi chiều tối khi trời dịu mát', 'mo_ta' => 'Phù hợp với những tầng hương sâu lắng, ngọt ấm.', 'tags' => ['ngot', 'go', 'cay', 'vani']],
                ]
            ],
            [
                'tieu_de' => 'Cảm giác trên làn da mà bạn yêu thích nhất là gì?',
                'loai' => 'phong_cach',
                'lua_chon' => [
                    ['ma' => 'tre_trung', 'ten' => 'Mát rượi, trong vắt như giọt sương mai', 'mo_ta' => 'Sạch sẽ, nhẹ nhõm suốt cả ngày dài.', 'tags' => ['tuoi_mat', 'bien', 'trai_cay']],
                    ['ma' => 'quyen_ru', 'ten' => 'Ấm áp như chiếc khăn choàng len mềm mại', 'mo_ta' => 'Ngọt dịu, vỗ về khứu giác.', 'tags' => ['ngot', 'vani', 'go', 'hoa']],
                ]
            ],
            [
                'tieu_de' => 'Nồng độ tinh dầu bạn ưu tiên là gì?',
                'loai' => 'do_luu_huong',
                'lua_chon' => [
                    ['ma' => 'nhe_nhang', 'ten' => 'EDT / Cologne thoáng mát, dễ chịu', 'mo_ta' => 'Tỏa hương tươi mới, không gây bí bách ngày nắng.', 'tags' => ['tuoi_mat', 'bien', 'trai_cay']],
                    ['ma' => 'manh_me', 'ten' => 'EDP / Parfum đậm đà, lưu hương bền bỉ', 'mo_ta' => 'Giữ mùi cực tốt ngay cả trong gió lạnh.', 'tags' => ['go', 'cay', 'ngot', 'thom']],
                ]
            ],
            [
                'tieu_de' => 'Ngân sách của bạn cho chai nước hoa theo mùa này?',
                'loai' => 'ngan_sach',
                'lua_chon' => [
                    ['ma' => 'duoi_2tr5', 'ten' => 'Dưới 2.500.000đ', 'mo_ta' => 'Dễ dàng sưu tầm theo từng mùa.', 'tags' => ['gia_thap']],
                    ['ma' => 'tu_2tr5_4tr', 'ten' => 'Từ 2.500.000đ – 4.000.000đ', 'mo_ta' => 'Chất lượng hương tinh tế, độ hoàn thiện cao.', 'tags' => ['gia_trung']],
                    ['ma' => 'inh_hoat', 'ten' => 'Xem tất cả gợi ý phù hợp', 'mo_ta' => 'Không giới hạn ngân sách.', 'tags' => ['gia_linh_hoat']],
                ]
            ],
        ]
    ],

    'niche_ca_tinh' => [
        'ten' => 'Bộ 6: Gu Hương Niche & Độc Bản',
        'mo_ta_ngan' => '6 câu hỏi dành cho người tìm kiếm dấu ấn nghệ thuật, khác biệt và không đụng hàng.',
        'icon' => '👑',
        'cau_hoi' => [
            [
                'tieu_de' => 'Định hướng mùi hương độc bản bạn muốn khám phá?',
                'loai' => 'doi_tuong',
                'lua_chon' => [
                    ['ma' => 'nam', 'ten' => 'Nam tính vương giả & Quyền lực', 'mo_ta' => 'Mạnh mẽ, sang trọng, mang khí chất người dẫn đầu', 'tags' => ['nam', 'go', 'cay', 'sang_trong']],
                    ['ma' => 'nu', 'ten' => 'Nữ quyền, Kiêu kỳ & Tự do', 'mo_ta' => 'Phá cách, quyến rũ và độc lập', 'tags' => ['nu', 'hoa', 'ngot', 'thom']],
                    ['ma' => 'unisex', 'ten' => 'Phi giới tính (Unisex Nghệ thuật)', 'mo_ta' => 'Vượt qua mọi khuôn mẫu thông thường', 'tags' => ['unisex', 'go', 'cay', 'thom']],
                ]
            ],
            [
                'tieu_de' => 'Tổ hợp nốt hương nghệ thuật nào kích thích sự tò mò của bạn?',
                'loai' => 'huong_tu_nhien',
                'lua_chon' => [
                    ['ma' => 'thuocla_da', 'ten' => 'Khói Bạch dương, Rêu sồi & Long diên hương', 'mo_ta' => 'Vương giả, sâu lắng và cực kỳ đẳng cấp.', 'tags' => ['go', 'cay', 'trai_cay', 'bach_duong', 'reu_soi', 'sang_trong']],
                    ['ma' => 'rung_go', 'ten' => 'Ambroxan, Xạ hương & Gỗ đàn hương', 'mo_ta' => 'Biến ảo theo nhiệt độ cơ thể, tạo mùi hương độc nhất trên da bạn.', 'tags' => ['go', 'cay', 'xa_huong', 'ambroxan', 'dan_huong']],
                    ['ma' => 'vani_caphe', 'ten' => 'Cà phê rang, Vani đen & Hoắc hương', 'mo_ta' => 'Đối lập đầy mê hoặc giữa vị đắng và vị ngọt.', 'tags' => ['ngot', 'ca_phe', 'vani', 'hoac_huong']],
                ]
            ],
            [
                'tieu_de' => 'Khi dùng nước hoa, điều bạn quan tâm nhất là gì?',
                'loai' => 'phong_cach',
                'lua_chon' => [
                    ['ma' => 'bi_an', 'ten' => 'Sự độc đáo – Không muốn trùng mùi với đám đông', 'mo_ta' => 'Mùi hương như chữ ký cá nhân riêng biệt.', 'tags' => ['go', 'cay', 'sang_trong']],
                    ['ma' => 'thanh_lich', 'ten' => 'Sự chuyển tầng hương tinh xảo theo thời gian', 'mo_ta' => 'Mỗi giờ trôi qua lại mở ra một sắc thái cảm xúc mới.', 'tags' => ['thom', 'hoa', 'go']],
                ]
            ],
            [
                'tieu_de' => 'Bạn sẽ diện tuyệt tác mùi hương này trong hoàn cảnh nào?',
                'loai' => 'dip_dung',
                'lua_chon' => [
                    ['ma' => 'su_kien', 'ten' => 'Những dịp trọng đại, gặp gỡ giới tinh hoa', 'mo_ta' => 'Khẳng định vị thế và gu thưởng thức thượng lưu.', 'tags' => ['sang_trong', 'go', 'cay']],
                    ['ma' => 'hen_ho', 'ten' => 'Thưởng thức cho riêng mình & những buổi tối đặc biệt', 'mo_ta' => 'Nuôi dưỡng cảm hứng và sự tự tin từ bên trong.', 'tags' => ['ngot', 'go', 'hoa']],
                ]
            ],
            [
                'tieu_de' => 'Yêu cầu của bạn về độ bám tỏa của dòng cao cấp?',
                'loai' => 'do_luu_huong',
                'lua_chon' => [
                    ['ma' => 'manh_me', 'ten' => 'Bám tỏa mạnh mẽ, lưu hương cả ngày dài', 'mo_ta' => 'Chỉ cần 2 – 3 nhát xịt là đủ tỏa sáng.', 'tags' => ['go', 'cay', 'sang_trong', 'ngot']],
                    ['ma' => 'vua_phai', 'ten' => 'Tỏa hương tinh tế, có chiều sâu khi lại gần', 'mo_ta' => 'Sang trọng một cách kín đáo (Quiet Luxury).', 'tags' => ['thom', 'hoa', 'go']],
                ]
            ],
            [
                'tieu_de' => 'Ngân sách đầu tư cho trải nghiệm mùi hương này?',
                'loai' => 'ngan_sach',
                'lua_chon' => [
                    ['ma' => 'tren_4tr', 'ten' => 'Trên 4.000.000đ (Ưu tiên dòng Niche / Luxury)', 'mo_ta' => 'Sẵn sàng đầu tư cho chất lượng nguyên liệu thượng hạng.', 'tags' => ['gia_cao', 'sang_trong']],
                    ['ma' => 'tu_2tr5_4tr', 'ten' => 'Từ 2.500.000đ – 4.000.000đ', 'mo_ta' => 'Các dòng Designer cao cấp có nét hương độc đáo.', 'tags' => ['gia_trung']],
                    ['ma' => 'inh_hoat', 'ten' => 'Xem tất cả các tuyệt tác phù hợp nhất', 'mo_ta' => 'Có thể trải nghiệm từ bản chiết 10ml đến chai Fullbox.', 'tags' => ['gia_linh_hoat']],
                ]
            ],
        ]
    ],
];

include 'includes/header.php';
?>

<div class="quiz-page-bg">
  <!-- Thanh tiến độ phía trên thẻ (Chỉ hiện khi đang làm câu hỏi) -->
  <div class="quiz-progress-wrap" id="quizProgressWrap" style="display:none;">
    <div class="quiz-progress-bar">
      <div class="quiz-progress-fill" id="quizProgressFill" style="width: 16.6%;"></div>
    </div>
    <div class="quiz-progress-text" id="quizProgressText">Câu 1 / 6</div>
  </div>

  <!-- Khung thẻ trắng trung tâm -->
  <div class="quiz-card" id="quizCard">

    <!-- MÀN HÌNH 1: GIỚI THIỆU & CHỌN 1 TRONG 6 BỘ CÂU HỎI -->
    <div id="quizIntroScreen" class="quiz-intro">
      <h1 class="quiz-intro-title">Khám Phá Mùi Hương Tri Kỷ<br>Của Bạn</h1>
      <p class="quiz-intro-desc">
        Hành trình tìm kiếm hương thơm cá nhân có thể mất vài phút, nhưng <?= e(TEN_SHOP) ?> tin rằng đó sẽ là trải nghiệm thú vị.
        Mùi hương đúng điệu không chỉ giúp bạn tự tin mà còn giúp bạn thực sự "phù hợp" và tỏa sáng bất cứ nơi nào bạn đặt chân đến.
      </p>

      <div class="quiz-start-wrap">
        <button type="button" class="quiz-btn-start" id="btnStartQuiz">Bắt đầu khám phá</button>
      </div>

      <div class="quiz-sets-section">
        <div class="quiz-sets-label">Hoặc chọn nhanh 1 trong <b>6 bộ câu hỏi</b> theo nhu cầu của bạn:</div>
        <div class="quiz-sets-grid" id="quizSetsGrid">
          <?php $firstKey = true; foreach ($boCauHoi as $maBo => $bo): ?>
            <button type="button" class="quiz-set-item <?= $firstKey ? 'active' : '' ?>" data-set="<?= e($maBo) ?>">
              <span class="quiz-set-ico"><?= $bo['icon'] ?></span>
              <span class="quiz-set-info">
                <strong><?= e($bo['ten']) ?></strong>
                <small><?= e($bo['mo_ta_ngan']) ?></small>
              </span>
            </button>
          <?php $firstKey = false; endforeach; ?>
        </div>
      </div>
    </div>

    <!-- MÀN HÌNH 2: CÂU HỎI TRẮC NGHIỆM TỪNG BƯỚC (CÂU 1 -> CÂU 6) -->
    <div id="quizQuestionScreen" class="quiz-question-screen" style="display:none;">
      <div class="quiz-set-badge" id="quizCurrentSetBadge"></div>
      <h2 class="quiz-q-title" id="quizQuestionTitle"></h2>
      <div class="quiz-options" id="quizOptionsList"></div>

      <div class="quiz-nav-footer">
        <button type="button" class="quiz-btn-back" id="btnPrevStep">Quay lại</button>
        <button type="button" class="quiz-btn-next" id="btnNextStep" disabled>Tiếp tục</button>
      </div>
    </div>

    <!-- MÀN HÌNH 3: KẾT QUẢ & LỜI KHUYÊN CHUYÊN GIA -->
    <div id="quizResultScreen" class="quiz-result-screen" style="display:none;">
      <div class="quiz-saved-banner">
        <p>Đây là kết quả được lưu lại của bạn.</p>
        <div class="quiz-saved-actions">
          <button type="button" class="quiz-btn-copy" id="btnCopyResultLink">Copy Link Kết Quả</button>
          <button type="button" class="quiz-btn-retry" id="btnRestartQuiz">Làm lại bộ khác</button>
        </div>
      </div>

      <h2 class="quiz-result-heading">Hương Thơm Phù Hợp Với Bạn</h2>

      <div class="quiz-expert-box">
        <div class="quiz-expert-title">💬 Lời khuyên chuyên gia:</div>
        <p id="quizExpertAdvice"></p>
      </div>

      <div class="quiz-rec-list" id="quizRecList"></div>
    </div>

  </div>
</div>

<script>
(function() {
  var BO_CAU_HOI = <?= json_encode($boCauHoi, JSON_UNESCAPED_UNICODE) ?>;
  var SAN_PHAM = <?= json_encode($spJs, JSON_UNESCAPED_UNICODE) ?>;
  var CSRF_TOKEN = <?= json_encode(csrfToken()) ?>;

  var currentSetKey = 'tri_ky';
  var currentStep = 0;
  var answers = []; // lưu chỉ số lựa chọn của từng câu

  var elProgressWrap = document.getElementById('quizProgressWrap');
  var elProgressFill = document.getElementById('quizProgressFill');
  var elProgressText = document.getElementById('quizProgressText');
  var elIntro = document.getElementById('quizIntroScreen');
  var elQuestion = document.getElementById('quizQuestionScreen');
  var elResult = document.getElementById('quizResultScreen');
  var elSetBadge = document.getElementById('quizCurrentSetBadge');
  var elQTitle = document.getElementById('quizQuestionTitle');
  var elOptions = document.getElementById('quizOptionsList');
  var btnPrev = document.getElementById('btnPrevStep');
  var btnNext = document.getElementById('btnNextStep');

  // Chọn bộ câu hỏi ở màn hình giới thiệu
  document.querySelectorAll('.quiz-set-item').forEach(function(btn) {
    btn.addEventListener('click', function() {
      document.querySelectorAll('.quiz-set-item').forEach(function(b) { b.classList.remove('active'); });
      btn.classList.add('active');
      currentSetKey = btn.getAttribute('data-set');
      batDauLamBai();
    });
  });

  document.getElementById('btnStartQuiz').addEventListener('click', function() {
    batDauLamBai();
  });

  function batDauLamBai() {
    currentStep = 0;
    answers = [];
    elIntro.style.display = 'none';
    elResult.style.display = 'none';
    elQuestion.style.display = 'block';
    elProgressWrap.style.display = 'flex';
    hienThiCauHoi();
    window.scrollTo({ top: 0, behavior: 'smooth' });
  }

  // Kiểm tra xem người dùng có đang chọn "Làm quà tặng" không để đổi đại từ "Bạn" -> "Người ấy"
  function laTimQuaTang() {
    if (currentSetKey === 'qua_tang') return true;
    var bo = BO_CAU_HOI[currentSetKey];
    if (!bo || answers[0] === undefined) return false;
    var chonDau = bo.cau_hoi[0].lua_chon[answers[0]];
    return chonDau && chonDau.ma === 'qua_tang';
  }

  function xuLyTieuDe(raw) {
    var quaTang = laTimQuaTang();
    return raw
      .replace('{ChuNgu}', quaTang ? 'Người ấy' : 'Bạn')
      .replace('{chu_ngu}', quaTang ? 'người ấy' : 'bạn');
  }

  function hienThiCauHoi() {
    var bo = BO_CAU_HOI[currentSetKey];
    var dsCau = bo.cau_hoi;
    var tongCau = dsCau.length;
    var cau = dsCau[currentStep];

    var pt = Math.round(((currentStep + 1) / tongCau) * 100);
    elProgressFill.style.width = pt + '%';
    elProgressText.textContent = 'Câu ' + (currentStep + 1) + ' / ' + tongCau;
    elSetBadge.textContent = bo.icon + ' ' + bo.ten;
    elQTitle.textContent = xuLyTieuDe(cau.tieu_de);

    elOptions.innerHTML = '';
    var daChon = answers[currentStep];

    cau.lua_chon.forEach(function(opt, idx) {
      var div = document.createElement('div');
      div.className = 'quiz-option-card' + (daChon === idx ? ' selected' : '');
      div.innerHTML =
        '<div class="quiz-radio"><span class="quiz-radio-dot"></span></div>' +
        '<div class="quiz-option-content">' +
          '<div class="quiz-option-title"></div>' +
          '<div class="quiz-option-sub"></div>' +
        '</div>';
      div.querySelector('.quiz-option-title').textContent = opt.ten;
      div.querySelector('.quiz-option-sub').textContent = opt.mo_ta;

      div.addEventListener('click', function() {
        answers[currentStep] = idx;
        elOptions.querySelectorAll('.quiz-option-card').forEach(function(c) { c.classList.remove('selected'); });
        div.classList.add('selected');
        btnNext.disabled = false;
      });

      elOptions.appendChild(div);
    });

    btnNext.disabled = (daChon === undefined);
    btnNext.textContent = (currentStep === tongCau - 1) ? 'Xem kết quả' : 'Tiếp tục';
  }

  btnPrev.addEventListener('click', function() {
    if (currentStep > 0) {
      currentStep--;
      hienThiCauHoi();
    } else {
      elQuestion.style.display = 'none';
      elProgressWrap.style.display = 'none';
      elIntro.style.display = 'block';
    }
  });

  btnNext.addEventListener('click', function() {
    var bo = BO_CAU_HOI[currentSetKey];
    if (answers[currentStep] === undefined) return;
    if (currentStep < bo.cau_hoi.length - 1) {
      currentStep++;
      hienThiCauHoi();
      window.scrollTo({ top: 0, behavior: 'smooth' });
    } else {
      hienThiKetQua(true);
    }
  });

  // Bỏ dấu tiếng Việt để so khớp từ khóa chính xác
  function boDau(str) {
    return (str || '').toLowerCase()
      .normalize('NFD').replace(/[\u0300-\u036f]/g, '')
      .replace(/đ/g, 'd');
  }

  function chamDiemSanPham(tapTags) {
    var mapTuKhoa = {
      'go': ['go', 'dan huong', 'tuyet tung', 'hoac huong', 'reu soi', 'bach duong'],
      'cay': ['cay', 'tieu', 'gung', 'nhuc dau khau', 'ambroxan', 'ho phach'],
      'thom': ['thom', 'oai huong', 'bac ha', 'bergamot', 'hoa hoi'],
      'hoa': ['hoa', 'nhai', 'hong', 'lan', 'hoa cam', 'phong lu'],
      'ngot': ['ngot', 'vani', 'ca phe', 'tonka', 'ho phach'],
      'trai_cay': ['trai cay', 'le', 'dua', 'tao', 'cam', 'chanh', 'buoi', 'quyt'],
      'tuoi_mat': ['tuoi mat', 'bien', 'chanh', 'buoi', 'bac ha', 'cam', 'le'],
      'bien': ['bien', 'tuoi mat', 'chanh'],
      'vani': ['vani', 'tonka', 'ngot'],
      'ca_phe': ['ca phe', 'ngot', 'vani']
    };

    var ketQua = SAN_PHAM.map(function(sp) {
      var diem = 72; // điểm nền
      var vanBanSp = boDau(sp.ten + ' ' + sp.thuong_hieu + ' ' + sp.nhom_huong + ' ' + sp.huong_dau + ' ' + sp.huong_giua + ' ' + sp.huong_cuoi + ' ' + sp.mo_ta);

      // Chấm theo giới tính
      if (tapTags.indexOf('nam') !== -1) {
        if (sp.gioi_tinh === 'nam') diem += 12;
        else if (sp.gioi_tinh === 'unisex') diem += 7;
        else diem -= 10;
      } else if (tapTags.indexOf('nu') !== -1) {
        if (sp.gioi_tinh === 'nu') diem += 12;
        else if (sp.gioi_tinh === 'unisex') diem += 7;
        else diem -= 10;
      } else if (tapTags.indexOf('unisex') !== -1) {
        if (sp.gioi_tinh === 'unisex') diem += 12;
        else diem += 5;
      }

      // Chấm theo ngân sách
      if (tapTags.indexOf('gia_thap') !== -1 && sp.gia <= 2500000) diem += 8;
      if (tapTags.indexOf('gia_trung') !== -1 && sp.gia >= 2500000 && sp.gia <= 4200000) diem += 8;
      if (tapTags.indexOf('gia_cao') !== -1 && sp.gia > 3500000) diem += 10;
      if (tapTags.indexOf('sang_trong') !== -1 && sp.gia >= 3300000) diem += 6;

      // Chấm theo nốt hương & phong cách
      tapTags.forEach(function(t) {
        var dsTu = mapTuKhoa[t] || [t.replace(/_/g, ' ')];
        for (var i = 0; i < dsTu.length; i++) {
          if (vanBanSp.indexOf(dsTu[i]) !== -1) {
            diem += 5;
            break;
          }
        }
      });

      if (diem > 98) diem = 98;
      if (diem < 68) diem = 68;
      return { sp: sp, diem: diem };
    });

    ketQua.sort(function(a, b) { return b.diem - a.diem; });
    // Làm đẹp phần trăm tương thích giảm dần tự nhiên (VD: 96%, 93%, 90%, 88%, 85%)
    return ketQua.slice(0, 5).map(function(item, idx) {
      var maxScore = Math.max(82, Math.min(97, item.diem - idx * 2));
      return { sp: item.sp, tuong_thich: maxScore };
    });
  }

  function taoLoiKhuyenChuyenGia(bo, dsLuaChon) {
    var tenHuong = '';
    var tenPhongCach = '';
    var tenDip = '';
    var tenLuuHuong = '';

    bo.cau_hoi.forEach(function(cau, i) {
      var chon = dsLuaChon[i];
      if (!chon) return;
      if (cau.loai === 'huong_tu_nhien') tenHuong = chon.ten.toLowerCase();
      if (cau.loai === 'phong_cach') tenPhongCach = chon.ten.toLowerCase();
      if (cau.loai === 'dip_dung') tenDip = chon.ten.toLowerCase();
      if (cau.loai === 'do_luu_huong') tenLuuHuong = chon.ten.toLowerCase();
    });

    var chuNgu = laTimQuaTang() ? 'Người nhận quà' : 'Bạn';
    return chuNgu + ' đang tìm một mùi hương không ồn ào nhưng vẫn đủ sức để người khác phải nhớ: ' +
      (tenPhongCach || 'thanh lịch, tinh tế, có chiều sâu') + '. ' +
      'Với sự yêu thích dành cho nhóm hương ' + (tenHuong || 'tự nhiên, hài hòa') + ', ' +
      'những mùi hương phù hợp nhất sẽ có cấu trúc tầng hương rõ ràng, ' +
      (tenLuuHuong ? 'đáp ứng trọn vẹn mong muốn "' + tenLuuHuong + '"' : 'lưu hương vừa đủ để trở nên cuốn hút khi tiến gần') + '. ' +
      (tenDip ? 'Đặc biệt trong hoàn cảnh ' + tenDip + ', ' : '') +
      'một chai nước hoa đúng gu sẽ giống như "lớp áo vô hình" giúp tôn lên khí chất riêng và khiến đối phương muốn đến gần hơn. ' +
      'Dưới đây là 5 lựa chọn phù hợp nhất với cá tính và nhu cầu của bạn.';
  }

  function hienThiKetQua(capNhatUrl) {
    var bo = BO_CAU_HOI[currentSetKey];
    var tapTags = [];
    var dsLuaChon = [];

    bo.cau_hoi.forEach(function(cau, idx) {
      var chonIdx = answers[idx] !== undefined ? answers[idx] : 0;
      var chon = cau.lua_chon[chonIdx] || cau.lua_chon[0];
      dsLuaChon.push(chon);
      if (chon && chon.tags) {
        tapTags = tapTags.concat(chon.tags);
      }
    });

    if (capNhatUrl && window.history && window.history.replaceState) {
      var params = new URLSearchParams();
      params.set('bo', currentSetKey);
      params.set('ans', answers.join('-'));
      window.history.replaceState({}, '', window.location.pathname + '?' + params.toString());
    }

    elIntro.style.display = 'none';
    elQuestion.style.display = 'none';
    elProgressWrap.style.display = 'none';
    elResult.style.display = 'block';

    document.getElementById('quizExpertAdvice').textContent = taoLoiKhuyenChuyenGia(bo, dsLuaChon);

    var top5 = chamDiemSanPham(tapTags);
    var recContainer = document.getElementById('quizRecList');
    recContainer.innerHTML = '';

    top5.forEach(function(item) {
      var p = item.sp;
      var card = document.createElement('div');
      card.className = 'quiz-rec-card';

      var imgHtml = p.hinh_anh
        ? '<a href="chi-tiet.php?id=' + p.id + '" class="quiz-rec-thumb"><img src="' + p.hinh_anh + '" alt=""></a>'
        : '<a href="chi-tiet.php?id=' + p.id + '" class="quiz-rec-thumb quiz-rec-noimg">🧴</a>';

      var notHuong = [p.huong_dau, p.huong_giua, p.huong_cuoi].filter(Boolean).join(' • ');
      var moTaNgan = p.mo_ta || ('Nhóm hương ' + p.nhom_huong + ' tinh tế, phù hợp với phong cách của bạn.');

      card.innerHTML =
        imgHtml +
        '<div class="quiz-rec-body">' +
          '<div class="quiz-rec-top">' +
            '<span class="quiz-rec-brand"></span>' +
            '<span class="quiz-rec-match">' + item.tuong_thich + '% Tương thích</span>' +
          '</div>' +
          '<h3 class="quiz-rec-title"><a href="chi-tiet.php?id=' + p.id + '"></a></h3>' +
          '<p class="quiz-rec-desc"></p>' +
          (notHuong ? '<p class="quiz-rec-notes"><b>Nốt hương:</b> <span class="notes-txt"></span></p>' : '') +
          '<div class="quiz-rec-price-row">' +
            '<span>Chiết 10ml thử mùi: <strong class="quiz-price-highlight">' + p.gia_chiet_fmt + '</strong></span>' +
            '<span class="quiz-price-sep">|</span>' +
            '<span class="quiz-price-full">Chai gốc ' + p.dung_tich + 'ml: <b>' + p.gia_fmt + '</b></span>' +
          '</div>' +
          '<div class="quiz-rec-actions">' +
            '<a href="chi-tiet.php?id=' + p.id + '" class="btn btn-outline">Xem chi tiết</a>' +
            '<form method="post" action="gio-hang.php" style="display:inline;">' +
              '<input type="hidden" name="csrf" value="' + CSRF_TOKEN + '">' +
              '<input type="hidden" name="action" value="add">' +
              '<input type="hidden" name="id" value="' + p.id + '">' +
              (p.ton_kho > 0
                ? '<button type="submit" class="btn">🛒 Thêm vào giỏ</button>'
                : '<button type="button" class="btn" disabled>Hết hàng</button>') +
            '</form>' +
          '</div>' +
        '</div>';

      card.querySelector('.quiz-rec-brand').textContent = p.thuong_hieu.toUpperCase();
      card.querySelector('.quiz-rec-title a').textContent = p.ten;
      card.querySelector('.quiz-rec-desc').textContent = moTaNgan;
      if (notHuong) {
        card.querySelector('.notes-txt').textContent = notHuong;
      }

      recContainer.appendChild(card);
    });

    window.scrollTo({ top: 0, behavior: 'smooth' });
  }

  document.getElementById('btnCopyResultLink').addEventListener('click', function() {
    var url = window.location.href;
    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(url).then(function() {
        if (typeof hienToast === 'function') hienToast('Đã sao chép đường dẫn kết quả của bạn!', 'ok');
      });
    } else {
      prompt('Sao chép đường dẫn kết quả của bạn:', url);
    }
  });

  document.getElementById('btnRestartQuiz').addEventListener('click', function() {
    if (window.history && window.history.replaceState) {
      window.history.replaceState({}, '', window.location.pathname);
    }
    elResult.style.display = 'none';
    elQuestion.style.display = 'none';
    elProgressWrap.style.display = 'none';
    elIntro.style.display = 'block';
    window.scrollTo({ top: 0, behavior: 'smooth' });
  });

  // Nếu mở từ link kết quả đã lưu (?bo=...&ans=0-2-1-0-1-1) thì khôi phục ngay
  var urlParams = new URLSearchParams(window.location.search);
  var savedBo = urlParams.get('bo');
  var savedAns = urlParams.get('ans');
  if (savedBo && BO_CAU_HOI[savedBo] && savedAns) {
    currentSetKey = savedBo;
    answers = savedAns.split('-').map(function(x) { return parseInt(x, 10) || 0; });
    hienThiKetQua(false);
  }
})();
</script>

<?php include 'includes/footer.php'; ?>
