HƯỚNG DẪN CHẠY (cài mới)
1. Copy thư mục "nuochoa" vào htdocs của XAMPP.
2. Start Apache và MySQL trong XAMPP.
3. Vào http://localhost:8080/phpmyadmin -> tab Import -> chọn database.sql -> Import.
4. Mở http://localhost:8080/nuochoa/

NẾU ĐÃ IMPORT database.sql BẢN CŨ
- Chọn database nuochoa trong phpMyAdmin -> tab Import -> chọn update.sql -> Import (chỉ thêm bảng đánh giá, không mất dữ liệu).

TẠO TÀI KHOẢN ADMIN
- Đăng ký 1 tài khoản trên web.
- phpMyAdmin -> nuochoa -> bảng users -> sửa cột vai_tro thành admin.
- Sau đó admin có thể đổi quyền người khác ngay trong trang Quản trị -> Người dùng.

ẢNH SẢN PHẨM
- Ảnh tải lên được lưu trong thư mục assets/uploads/.

SỬA THÔNG TIN SHOP
- Mở file config/site.php: sửa tên shop, slogan, số điện thoại, Zalo, email, địa chỉ. Menu, footer và trang Liên hệ tự cập nhật.
- Đổi màu giao diện: sửa các biến màu ở đầu file assets/style.css.

TÍNH NĂNG MỚI (bản nâng cấp)
- Database tự nâng cấp: lần đầu mở web, hệ thống tự thêm cột/bảng mới (giá cũ, tồn kho, mã giảm giá, yêu thích, bài viết...). Không cần import thêm file SQL.
- Mã giảm giá mẫu: CHAOBAN10 (giảm 10%), GIAM100K (giảm 100.000đ cho đơn từ 1.000.000đ). Quản lý trong Quản trị -> Mã giảm giá.
- Quản trị -> Sản phẩm: thêm giá cũ (hiện giá gạch ngang và % giảm), số lượng tồn kho.
- Quản trị -> Bài viết: viết bài tư vấn hiển thị ở "Góc tư vấn".
- Quản trị -> Người dùng: có nút đặt lại mật khẩu cho khách (mật khẩu mới hiện một lần).
- Chính sách đổi trả/vận chuyển/bảo mật: file chinh-sach.php (sửa nội dung cho đúng chính sách thật của shop). Số ngày đổi trả sửa ở config/site.php.

TÍNH NĂNG BỔ SUNG THÊM
- Trang chủ: Bán chạy và Sản phẩm mới hiện ngay đầu trang; bảng cam kết/tư vấn nằm phía dưới.
- Tìm kiếm có gợi ý khi gõ, lọc theo khoảng giá.
- So sánh tối đa 3 sản phẩm (nút "So sánh" trên sản phẩm).
- Trang chi tiết: sản phẩm liên quan, đã xem gần đây, huy hiệu "Đã mua hàng" trong đánh giá.
- Khách tự hủy đơn khi còn "Chờ xử lý"; in hóa đơn.
- Quản trị: biểu đồ doanh thu 7 ngày, cảnh báo sắp hết hàng, xuất danh sách đơn hàng ra CSV (mở bằng Excel).
- Câu hỏi thường gặp: cau-hoi-thuong-gap.php.

TRANG QUẢN TRỊ RIÊNG
- Địa chỉ: http://localhost:8080/nuochoa/admin/  (có đăng nhập riêng, không dùng chung trang đăng nhập của khách).
- Phiên quản trị tách biệt với phiên mua hàng: có thể đăng nhập khách ở một tab và admin ở tab khác cùng lúc.
- Chỉ tài khoản có vai_tro = admin mới đăng nhập được trang quản trị. Đổi quyền: Quản trị -> Người dùng.
- Đổi mật khẩu admin: Quản trị -> Đổi mật khẩu.

THANH TOÁN VÀ VẬN CHUYỂN
- Mở config/site.php: sửa phí ship (Hà Nội / tỉnh khác), mức miễn phí vận chuyển, và THÔNG TIN TÀI KHOẢN NGÂN HÀNG (mã ngân hàng, số tài khoản, chủ tài khoản) để mã QR chuyển khoản đúng.
- Có thể tự đặt ảnh QR của ngân hàng vào assets/qr-thanh-toan.png, web sẽ ưu tiên dùng ảnh này.
- Khách chọn COD hoặc chuyển khoản. Với chuyển khoản, admin xác nhận "Đã thanh toán" trong Quản trị -> Thống kê & đơn hàng.
- Thêm vào giỏ hàng hiện thông báo nhỏ ở góc phải, không chuyển trang.
