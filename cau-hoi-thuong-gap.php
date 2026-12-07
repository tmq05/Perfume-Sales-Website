<?php
require 'config/db.php';
$title = 'Câu hỏi thường gặp';

$cauHoi = [
    ['Sản phẩm có chính hãng không?', 'Tất cả sản phẩm tại ' . TEN_SHOP . ' đều có nguồn gốc rõ ràng. Nếu phát hiện sản phẩm không đúng cam kết, quý khách có thể liên hệ để được hỗ trợ đổi trả.'],
    ['Làm sao để chọn được mùi hương phù hợp?', 'Bạn có thể dùng mục "Chọn nước hoa" để lọc theo ngân sách, nhóm hương, loại chai. Ngoài ra hãy đọc bài viết trong "Góc tư vấn" hoặc nhắn Zalo cho shop để được tư vấn.'],
    ['Nước hoa lưu hương được bao lâu?', 'Thời gian lưu hương phụ thuộc vào nồng độ tinh dầu (EDT, EDP, Parfum), thời tiết và cơ địa mỗi người. Thông thường nồng độ càng cao thì lưu hương càng lâu.'],
    ['Shop hỗ trợ những hình thức thanh toán nào?', 'Bạn có thể chọn thanh toán khi nhận hàng (COD) hoặc chuyển khoản ngân hàng. Với chuyển khoản, sau khi đặt hàng web sẽ hiện mã QR và nội dung chuyển khoản, shop xác nhận khi nhận được tiền.'],
    ['Phí vận chuyển được tính thế nào?', 'Miễn phí vận chuyển hoàn toàn trong khu vực Hà Nội; các tỉnh thành khác (ngoài Hà Nội) phí giao hàng là ' . money(PHI_SHIP_TINH_KHAC) . '.' . (MIEN_PHI_SHIP_TU > 0 ? ' Đơn hàng ngoại tỉnh từ ' . money(MIEN_PHI_SHIP_TU) . ' được miễn phí vận chuyển.' : '')],
    ['Tôi có được đổi trả không?', 'Quý khách được đổi trả trong vòng ' . SO_NGAY_DOI_TRA . ' ngày kể từ ngày nhận hàng nếu sản phẩm thuộc các trường hợp được hỗ trợ. Chi tiết xem tại trang Chính sách đổi trả.'],
    ['Thời gian giao hàng là bao lâu?', 'Thời gian giao hàng dự kiến từ 1 đến 5 ngày tùy khu vực. Chi tiết xem tại trang Vận chuyển.'],
    ['Tôi muốn hủy đơn thì làm thế nào?', 'Bạn có thể tự hủy đơn trong mục "Đơn hàng của tôi" khi đơn còn ở trạng thái "Chờ xử lý". Nếu đơn đã được xử lý, hãy liên hệ hotline ' . SDT . '.'],
    ['Mã giảm giá dùng như thế nào?', 'Nhập mã vào ô "Mã giảm giá" ở trang giỏ hàng rồi bấm Áp dụng. Mỗi mã có điều kiện (đơn tối thiểu, số lượt dùng) riêng.'],
    ['Quên mật khẩu thì sao?', 'Hãy liên hệ shop qua hotline hoặc Zalo, chúng tôi sẽ cấp lại mật khẩu mới cho bạn.'],
];

include 'includes/header.php';
?>
<section class="page-hero">
  <h1>Câu hỏi thường gặp</h1>
  <p>Những thắc mắc phổ biến khi mua nước hoa tại <?= e(TEN_SHOP) ?>.</p>
</section>

<div class="faq">
  <?php foreach ($cauHoi as $c): ?>
    <details>
      <summary><?= e($c[0]) ?></summary>
      <p><?= e($c[1]) ?></p>
    </details>
  <?php endforeach; ?>
</div>
<p style="text-align:center">Chưa tìm thấy câu trả lời? <a href="lien-he.php">Liên hệ với chúng tôi</a></p>
<?php include 'includes/footer.php'; ?>
