<?php
// Đọc cấu hình động từ admin/cau-hinh.php (nếu quản trị viên đã lưu trên giao diện web)
$_cfgFile = __DIR__ . '/settings.json';
$_cfg = is_file($_cfgFile) ? (json_decode((string)file_get_contents($_cfgFile), true) ?: []) : [];

// THÔNG TIN SHOP - có thể sửa trực tiếp trong Quản trị -> Cấu hình Shop
define('TEN_SHOP', $_cfg['ten_shop'] ?? 'HoangTuBanhDauXanh shop');
define('SLOGAN', $_cfg['slogan'] ?? 'Chất lượng tạo niềm tin - Uy tín làm thương hiệu');
define('SDT', $_cfg['sdt'] ?? '0968 351 512');

$_zaloRaw = $_cfg['zalo'] ?? ['0356 889 113', '0968 999 998'];
if (is_string($_zaloRaw)) {
    $_zaloArr = array_values(array_filter(array_map('trim', preg_split('/[,;\n]+/', $_zaloRaw))));
    $_zaloRaw = $_zaloArr ?: ['0356 889 113'];
}
define('ZALO', $_zaloRaw);

define('EMAIL', $_cfg['email'] ?? 'hoangtubanhdauxanh@gmail.com');
define('DIA_CHI', $_cfg['dia_chi'] ?? 'Nhà số 2 ngách 1 ngõ 3 Đường Xuân Khanh - Sơn Tây - Hà Nội');

// BẢNG CAM KẾT Ở TRANG CHỦ
define('TIEU_DE_PHU', $_cfg['tieu_de_phu'] ?? 'Shop nước hoa uy tín');
define('SO_NGAY_DOI_TRA', isset($_cfg['so_ngay_doi_tra']) ? max(1, (int)$_cfg['so_ngay_doi_tra']) : 7);
define('CAM_KET', [
    'Sản phẩm chính hãng 100%',
    'Nguồn gốc xuất xứ rõ ràng',
    'Chính sách đổi hàng trong ' . SO_NGAY_DOI_TRA . ' ngày',
]);

// VẬN CHUYỂN & QUÀ TẶNG ĐẶC QUYỀN
define('PHI_SHIP_HA_NOI', isset($_cfg['phi_ship_ha_noi']) ? max(0, (int)$_cfg['phi_ship_ha_noi']) : 0);
define('PHI_SHIP_TINH_KHAC', isset($_cfg['phi_ship_tinh_khac']) ? max(0, (int)$_cfg['phi_ship_tinh_khac']) : 35000);
define('MIEN_PHI_SHIP_TU', isset($_cfg['mien_phi_ship_tu']) ? max(0, (int)$_cfg['mien_phi_ship_tu']) : 1000000);
define('QUA_TANG_TU', isset($_cfg['qua_tang_tu']) ? max(0, (int)$_cfg['qua_tang_tu']) : 2000000);
define('PHI_GOI_QUA', isset($_cfg['phi_goi_qua']) ? max(0, (int)$_cfg['phi_goi_qua']) : 88000);
define('TOC_DO_THUONG_HIEU', isset($_cfg['toc_do_thuong_hieu']) ? max(5, min(120, (int)$_cfg['toc_do_thuong_hieu'])) : 42);
define('TOC_DO_SLIDER', isset($_cfg['toc_do_slider']) ? max(0, min(20000, (int)$_cfg['toc_do_slider'])) : 6000);
define('BAT_CHATBOT', isset($_cfg['bat_chatbot']) ? (int)$_cfg['bat_chatbot'] : 1);
define('TOC_DO_INTRO_AUTH', isset($_cfg['toc_do_intro_auth']) ? max(0, min(200, (int)$_cfg['toc_do_intro_auth'])) : 100);
define('CHU_INTRO_DANG_NHAP', $_cfg['chu_intro_dang_nhap'] ?? '“Mỗi mùi hương đều lưu giữ một ký ức và một cái tên không thể phai mờ. Giữa màn đêm tĩnh lặng này, làn hương cũ vẫn đang lặng lẽ chờ bạn trở về…”');
define('CHU_INTRO_DANG_KY', $_cfg['chu_intro_dang_ky'] ?? '“Trước khi chọn cho mình một tuyệt tác hương thơm, hãy để chúng tôi lắng nghe câu chuyện và đánh thức dấu ấn độc bản chỉ thuộc về riêng bạn.”');
define('HAN_HOANG_GIA', $_cfg['han_hoang_gia'] ?? '');
define('TU_DONG_TRA_LOI_DG', isset($_cfg['tu_dong_tra_loi_dg']) ? (int)$_cfg['tu_dong_tra_loi_dg'] : 1);

// THANH TOÁN CHUYỂN KHOẢN
define('NGAN_HANG_MA', $_cfg['ngan_hang_ma'] ?? 'MB');
define('NGAN_HANG_TEN', $_cfg['ngan_hang_ten'] ?? 'MB Bank');
define('SO_TAI_KHOAN', $_cfg['so_tai_khoan'] ?? '0968351512');
define('CHU_TAI_KHOAN', $_cfg['chu_tai_khoan'] ?? 'NGUYỄN VĂN THẮNG');
