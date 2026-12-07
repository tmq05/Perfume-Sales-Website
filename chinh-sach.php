<?php
require 'config/db.php';

$cacTrang = [
    'doi-tra' => 'Chính sách đổi trả',
    'van-chuyen' => 'Chính sách vận chuyển',
    'bao-mat' => 'Bảo mật thông tin',
];
$key = $_GET['trang'] ?? 'doi-tra';
if (!isset($cacTrang[$key])) $key = 'doi-tra';

$title = $cacTrang[$key];
include 'includes/header.php';
?>
<div class="tabs">
  <?php foreach ($cacTrang as $k => $ten): ?>
    <a class="<?= $k === $key ? 'active' : '' ?>" href="chinh-sach.php?trang=<?= $k ?>"><?= e($ten) ?></a>
  <?php endforeach; ?>
</div>

<div class="policy">
  <h1><?= e($cacTrang[$key]) ?></h1>

  <?php if ($key === 'doi-tra'): ?>
    <h3>1. Thời gian đổi trả</h3>
    <p>Quý khách được đổi trả sản phẩm trong vòng <b><?= SO_NGAY_DOI_TRA ?> ngày</b> kể từ ngày nhận hàng.</p>
    <h3>2. Trường hợp được đổi trả</h3>
    <ul>
      <li>Giao sai sản phẩm so với đơn đặt hàng.</li>
      <li>Sản phẩm bị lỗi, hư hỏng hoặc vỡ trong quá trình vận chuyển.</li>
      <li>Sản phẩm không đúng với mô tả trên website.</li>
    </ul>
    <h3>3. Điều kiện</h3>
    <ul>
      <li>Sản phẩm còn nguyên hộp, tem nhãn và chưa qua sử dụng (trừ trường hợp lỗi do nhà cung cấp).</li>
      <li>Có mã đơn hàng hoặc thông tin mua hàng.</li>
    </ul>
    <h3>4. Cách thực hiện</h3>
    <p>Liên hệ hotline <b><?= e(SDT) ?></b> hoặc Zalo <b><?= e(implode(' - ', ZALO)) ?></b>, gửi kèm mã đơn hàng và hình ảnh sản phẩm. Chúng tôi sẽ hướng dẫn các bước tiếp theo.</p>

  <?php elseif ($key === 'van-chuyen'): ?>
    <h3>1. Phạm vi giao hàng</h3>
    <p>Giao hàng toàn quốc thông qua các đơn vị vận chuyển đối tác.</p>
    <h3>2. Thời gian dự kiến</h3>
    <ul>
      <li>Nội thành: khoảng 1 đến 2 ngày.</li>
      <li>Các tỉnh thành khác: khoảng 2 đến 5 ngày.</li>
    </ul>
    <h3>3. Phí vận chuyển</h3>
    <ul>
      <li>Trong bán kính Hà Nội: <b style="color:#15803d">Miễn phí vận chuyển hoàn toàn (0đ)</b></li>
      <li>Các tỉnh thành khác (ngoài Hà Nội): <b><?= money(PHI_SHIP_TINH_KHAC) ?></b></li>
      <?php if (MIEN_PHI_SHIP_TU > 0): ?><li>Miễn phí vận chuyển cho đơn hàng từ <b><?= money(MIEN_PHI_SHIP_TU) ?></b> (sau khi trừ giảm giá).</li><?php endif; ?>
    </ul>
    <h3>4. Kiểm tra khi nhận hàng</h3>
    <p>Quý khách vui lòng kiểm tra bao bì và sản phẩm khi nhận. Nếu phát hiện hư hỏng, hãy liên hệ ngay với shop để được hỗ trợ. Nước hoa là sản phẩm dễ vỡ nên được đóng gói cẩn thận trước khi gửi.</p>
    <h3>5. Hình thức thanh toán</h3>
    <ul>
      <li><b>Thanh toán khi nhận hàng (COD):</b> trả tiền cho nhân viên giao hàng khi nhận sản phẩm.</li>
      <li><b>Chuyển khoản ngân hàng:</b> sau khi đặt hàng, web hiển thị mã QR và nội dung chuyển khoản. Shop xác nhận khi nhận được tiền.</li>
    </ul>

  <?php else: ?>
    <h3>1. Thông tin chúng tôi thu thập</h3>
    <p>Họ tên, số điện thoại, địa chỉ nhận hàng và email, chỉ dùng để xử lý đơn hàng và hỗ trợ khách hàng.</p>
    <h3>2. Sử dụng và chia sẻ thông tin</h3>
    <ul>
      <li>Thông tin được dùng để xác nhận, giao hàng và chăm sóc sau bán.</li>
      <li>Chúng tôi chỉ chia sẻ cho đơn vị vận chuyển trong phạm vi cần thiết để giao hàng.</li>
      <li>Không bán hoặc trao đổi thông tin cá nhân cho bên thứ ba vì mục đích thương mại.</li>
    </ul>
    <h3>3. Bảo mật tài khoản</h3>
    <p>Mật khẩu được mã hóa trước khi lưu trữ. Quý khách nên đặt mật khẩu đủ mạnh và không chia sẻ cho người khác.</p>
    <h3>4. Quyền của khách hàng</h3>
    <p>Quý khách có thể chỉnh sửa thông tin trong mục Tài khoản hoặc liên hệ <?= e(EMAIL) ?> để yêu cầu cập nhật, xóa thông tin.</p>
  <?php endif; ?>
</div>
<?php include 'includes/footer.php'; ?>
