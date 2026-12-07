 <?php
require 'config/db.php';
$title = 'Thanh toán';

// Phải đăng nhập mới đặt hàng
if (!isset($_SESSION['user'])) {
    header('Location: dang-nhap.php?next=thanh-toan');
    exit;
}

// ===== Trang đặt hàng thành công (kèm hướng dẫn thanh toán & chuyển đổi trạng thái trực tiếp) =====
if (isset($_GET['ok'])) {
    $oid = (int)$_GET['ok'];
    $st = $pdo->prepare("SELECT * FROM orders WHERE id = ? AND user_id = ?");
    $st->execute([$oid, $_SESSION['user']['id']]);
    $o = $st->fetch(PDO::FETCH_ASSOC);
    if (!$o) {
        header('Location: don-hang.php');
        exit;
    }

    // Xử lý các thao tác chuyển đổi trạng thái thanh toán / phương thức ngay sau khi mua
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['order_action'])) {
        $act = $_POST['order_action'];
        if ($act === 'xac_nhan_ck' && $o['trang_thai'] !== 'Đã hủy') {
            $maGd = mb_substr(trim($_POST['ma_giao_dich'] ?? ''), 0, 60);
            $ghiChuThem = $maGd !== '' ? (' [Đã CK VietQR · Mã GD: ' . $maGd . ']') : ' [Khách xác nhận đã CK VietQR]';
            $ghiChuMoi = mb_substr(trim((string)$o['ghi_chu'] . $ghiChuThem), 0, 255);
            $pdo->prepare("UPDATE orders SET thanh_toan = 'da', ghi_chu = ? WHERE id = ? AND user_id = ?")
                ->execute([$ghiChuMoi, $oid, $_SESSION['user']['id']]);
            header('Location: thanh-toan.php?ok=' . $oid . '&msg=paid');
            exit;
        }
        if ($act === 'doi_sang_cod' && $o['trang_thai'] === 'Chờ xử lý' && ($o['thanh_toan'] ?? 'chua') !== 'da') {
            $pdo->prepare("UPDATE orders SET phuong_thuc = 'cod' WHERE id = ? AND user_id = ?")
                ->execute([$oid, $_SESSION['user']['id']]);
            header('Location: thanh-toan.php?ok=' . $oid . '&msg=cod');
            exit;
        }
        if ($act === 'doi_sang_ck' && $o['trang_thai'] === 'Chờ xử lý' && ($o['thanh_toan'] ?? 'chua') !== 'da') {
            $pdo->prepare("UPDATE orders SET phuong_thuc = 'ck' WHERE id = ? AND user_id = ?")
                ->execute([$oid, $_SESSION['user']['id']]);
            header('Location: thanh-toan.php?ok=' . $oid . '&msg=ck');
            exit;
        }
        if ($act === 'da_nhan_hang' && $o['trang_thai'] === 'Đang giao') {
            $pdo->prepare("UPDATE orders SET trang_thai = 'Hoàn thành', thanh_toan = 'da' WHERE id = ? AND user_id = ?")
                ->execute([$oid, $_SESSION['user']['id']]);
            header('Location: thanh-toan.php?ok=' . $oid . '&msg=done');
            exit;
        }
    }

    $items = layChiTietDonHang($pdo, [$oid])[$oid] ?? [];
    $tamTinh = 0;
    foreach ($items as $it) $tamTinh += $it['gia'] * $it['so_luong'];
    $laCK = (($o['phuong_thuc'] ?? 'cod') === 'ck');
    $daTT = (($o['thanh_toan'] ?? 'chua') === 'da');
    $daHuy = ($o['trang_thai'] === 'Đã hủy');
    $noiDungCK = 'DH' . $oid;
    $msgCode = $_GET['msg'] ?? '';

    // Xác định bước hiện tại trong quy trình 4 bước sau khi mua
    // 1: Đặt đơn thành công -> 2: Xác nhận thanh toán -> 3: Đóng gói & Đang giao -> 4: Hoàn thành
    $stepFlow = 1;
    if ($daTT || !$laCK) $stepFlow = 2;
    if ($o['trang_thai'] === 'Đang giao') $stepFlow = 3;
    if ($o['trang_thai'] === 'Hoàn thành') $stepFlow = 4;

    $title = 'Đặt hàng thành công #' . $oid;
    include 'includes/header.php';
    ?>
    <div class="steps"><span class="done">1. Giỏ hàng</span><span class="done">2. Thanh toán</span><span class="current">3. Hoàn tất &amp; Theo dõi trạng thái</span></div>

    <div class="success-box" style="margin-bottom:18px">
      <div class="success-icon">✓</div>
      <h1><?= $daTT ? 'Thanh toán &amp; Đặt hàng thành công!' : 'Đặt hàng thành công!' ?></h1>
      <p>Mã đơn hàng: <b>#<?= $oid ?></b> &middot; Trạng thái đơn: <b><?= e($o['trang_thai']) ?></b> &middot; Thanh toán: <b style="color:<?= $daTT ? '#86efac' : '#fde68a' ?>"><?= $daTT ? '✓ Đã thanh toán' : ($laCK ? '⏳ Chờ chuyển khoản QR' : '💵 Thanh toán khi nhận hàng (COD)') ?></b></p>
    </div>

    <?php if ($msgCode === 'paid'): ?>
      <div class="alert alert-ok" style="margin-bottom:18px;font-size:15px">
        ✅ <b>Đã xác nhận chuyển khoản thành công cho đơn #<?= $oid ?>!</b> Trạng thái thanh toán đã chuyển sang <b>"Đã thanh toán"</b> và đơn hàng được ưu tiên chuyển sang khâu đóng gói xuất kho.
      </div>
    <?php elseif ($msgCode === 'cod'): ?>
      <div class="alert alert-ok" style="margin-bottom:18px">
        ✓ Đã chuyển phương thức đơn hàng #<?= $oid ?> sang <b>Thanh toán khi nhận hàng (COD)</b>.
      </div>
    <?php elseif ($msgCode === 'ck'): ?>
      <div class="alert alert-ok" style="margin-bottom:18px">
        ✓ Đã chuyển phương thức đơn hàng #<?= $oid ?> sang <b>Chuyển khoản nhanh VietQR</b>. Mời bạn quét mã bên dưới.
      </div>
    <?php elseif ($msgCode === 'done'): ?>
      <div class="alert alert-ok" style="margin-bottom:18px">
        🎉 <b>Cảm ơn bạn đã xác nhận nhận hàng!</b> Đơn hàng #<?= $oid ?> đã chuyển sang trạng thái <b>Hoàn thành</b>. Bạn đã có thể đánh giá sản phẩm hoặc yêu cầu hỗ trợ đổi/trả.
      </div>
    <?php endif; ?>

    <!-- SƠ ĐỒ TIẾN TRÌNH CHUYỂN ĐỔI TRẠNG THÁI ĐƠN HÀNG SAU KHI MUA -->
    <div class="pay-box" style="margin-bottom:20px;padding:18px 22px">
      <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;margin-bottom:14px">
        <h3 style="margin:0;font-size:18px">🔄 Tiến trình chuyển đổi trạng thái đơn hàng #<?= $oid ?></h3>
        <span class="badge" style="background:<?= $daHuy ? '#fdecea;color:#b24f4e' : ($o['trang_thai'] === 'Hoàn thành' ? '#e8f6ec;color:#1e7e34' : '#fdf3e4;color:#8a5210') ?>">
          <?php if ($daHuy): ?>
            ✕ Đơn hàng đã hủy
          <?php elseif ($o['trang_thai'] === 'Hoàn thành'): ?>
            🎉 Bước 4/4: Đã giao &amp; Hoàn thành
          <?php elseif ($o['trang_thai'] === 'Đang giao'): ?>
            🚚 Bước 3/4: Đang giao hàng tới bạn
          <?php elseif ($daTT): ?>
            ✅ Bước 2/4: Đã thanh toán · Chờ shop xuất kho
          <?php elseif ($laCK): ?>
            ⏳ Bước 1/4: Chờ bạn quét QR &amp; Xác nhận chuyển khoản
          <?php else: ?>
            📝 Bước 2/4: Đã chốt COD · Chờ shop đóng gói giao hàng
          <?php endif; ?>
        </span>
      </div>
      <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:10px">
        <div style="padding:12px 14px;border-radius:12px;border:1.5px solid <?= $stepFlow >= 1 ? '#5c2d35' : '#e6d8d4' ?>;background:<?= $stepFlow >= 1 ? '#fdf6f4' : '#faf8f7' ?>">
          <strong style="display:block;color:#5c2d35;font-size:14px">1. 📝 Đặt đơn thành công</strong>
          <small style="color:#6b5356;display:block;margin-top:3px">Hệ thống đã tạo đơn #<?= $oid ?> &amp; giữ sản phẩm trong kho (<?= date('d/m H:i', strtotime($o['ngay_tao'])) ?>).</small>
        </div>
        <div style="padding:12px 14px;border-radius:12px;border:1.5px solid <?= $daTT ? '#1e7e34' : ($stepFlow >= 2 ? '#5c2d35' : '#e6a700') ?>;background:<?= $daTT ? '#f0fdf4' : ($stepFlow >= 2 ? '#fdf6f4' : '#fffbeb') ?>">
          <strong style="display:block;color:<?= $daTT ? '#15803d' : ($stepFlow >= 2 ? '#5c2d35' : '#b45309') ?>;font-size:14px">
            2. 💳 <?= $daTT ? 'Đã thanh toán' : ($laCK ? 'Chờ thanh toán QR' : 'Xác nhận thu hộ COD') ?>
          </strong>
          <small style="color:#6b5356;display:block;margin-top:3px">
            <?= $daTT ? 'Đã ghi nhận thanh toán đầy đủ cho đơn hàng.' : ($laCK ? 'Quét mã VietQR bên dưới rồi bấm "Tôi đã chuyển khoản".' : 'Thanh toán tiền mặt cho shipper khi nhận nước hoa.') ?>
          </small>
        </div>
        <?php $vcCt = thongTinVanChuyenDon($o); ?>
        <div style="padding:12px 14px;border-radius:12px;border:1.5px solid <?= $stepFlow >= 3 ? '#1d4ed8' : '#e6d8d4' ?>;background:<?= $stepFlow >= 3 ? '#eff6ff' : '#faf8f7' ?>">
          <strong style="display:block;color:<?= $stepFlow >= 3 ? '#1d4ed8' : '#7a6366' ?>;font-size:14px">3. 🚚 Đóng gói &amp; Đang giao</strong>
          <small style="color:#6b5356;display:block;margin-top:3px">
            <?php if ($o['trang_thai'] === 'Đang giao'): ?>
              Thời gian giao: <b><?= e($vcCt['khung_ngay']) ?></b> · Dự kiến nhận: <b><?= e($vcCt['ngay_nhan_fmt']) ?></b> (<?= e($vcCt['nhan_con_lai']) ?>).
            <?php elseif ($stepFlow >= 4): ?>
              Đã giao thành công qua <?= e($vcCt['don_vi']) ?> (#<?= e($vcCt['ma_vd']) ?>).
            <?php else: ?>
              Sau khi duyệt đơn, thời gian giao dự kiến khoảng <b><?= e($vcCt['khung_ngay']) ?></b>.
            <?php endif; ?>
          </small>
        </div>
        <div style="padding:12px 14px;border-radius:12px;border:1.5px solid <?= $stepFlow >= 4 ? '#15803d' : '#e6d8d4' ?>;background:<?= $stepFlow >= 4 ? '#f0fdf4' : '#faf8f7' ?>">
          <strong style="display:block;color:<?= $stepFlow >= 4 ? '#15803d' : '#7a6366' ?>;font-size:14px">4. 🎉 Hoàn thành &amp; Đánh giá</strong>
          <small style="color:#6b5356;display:block;margin-top:3px">
            <?= $stepFlow >= 4 ? 'Đã nhận hàng! Bạn có thể đánh giá sao & đổi/trả trong ' . (int)SO_NGAY_DOI_TRA . ' ngày.' : 'Khi nhận được hàng, bấm "Đã nhận hàng" để hoàn tất đơn.' ?>
          </small>
        </div>
      </div>
    </div>

    <div class="checkout checkout-done">
      <div class="checkout-left-col">
        <?php if ($laCK && !$daTT && !$daHuy): ?>
          <div class="pay-box">
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:12px">
              <h3 style="margin:0">Hướng dẫn chuyển khoản VietQR</h3>
              <span class="badge" style="background:#fff3d6;color:#92400e;font-size:13px;padding:5px 12px">⏱ Phiên giữ đơn: <b id="qrTimerTxt">15:00</b></span>
            </div>
            <div class="pay-grid">
              <div class="qr-frame">
                <img class="qr" src="<?= e(qrThanhToan($o['tong_tien'], $noiDungCK)) ?>" alt="Mã QR chuyển khoản" onerror="this.style.display='none'">
                <small>Quét mã bằng App Ngân hàng</small>
              </div>
              <div class="pay-bank-col">
                <table class="bank-table">
                  <tr><td>Ngân hàng</td><td><b class="bt-val"><?= e(NGAN_HANG_TEN) ?></b></td></tr>
                  <tr>
                    <td>Số tài khoản</td>
                    <td>
                      <b class="bt-val bt-stk"><?= e(SO_TAI_KHOAN) ?></b>
                      <button type="button" class="copy-mini-btn" data-copy-txt="<?= e(SO_TAI_KHOAN) ?>">Chép</button>
                    </td>
                  </tr>
                  <tr><td>Chủ tài khoản</td><td><b class="bt-val"><?= e(CHU_TAI_KHOAN) ?></b></td></tr>
                  <tr>
                    <td>Số tiền</td>
                    <td>
                      <b class="bt-val bt-money"><?= money($o['tong_tien']) ?></b>
                      <button type="button" class="copy-mini-btn" data-copy-txt="<?= (int)$o['tong_tien'] ?>">Chép</button>
                    </td>
                  </tr>
                  <tr>
                    <td>Nội dung</td>
                    <td>
                      <b class="bt-val bt-code"><?= e($noiDungCK) ?></b>
                      <button type="button" class="copy-mini-btn" data-copy-txt="<?= e($noiDungCK) ?>">Chép</button>
                    </td>
                  </tr>
                </table>
                <div class="pay-note-box" style="margin-bottom:12px">
                  Vui lòng chuyển khoản đúng <b>số tiền <?= money($o['tong_tien']) ?></b> và <b>nội dung <?= e($noiDungCK) ?></b>. Sau khi chuyển khoản trên App Ngân hàng xong, hãy bấm nút <b>"Tôi đã chuyển khoản"</b> bên dưới để hệ thống chuyển trạng thái sang <b>Đã thanh toán</b>.
                </div>

                <!-- KHUNG XÁC NHẬN ĐÃ CHUYỂN KHOẢN -> TỰ ĐỘNG CHUYỂN TRẠNG THÁI ĐÃ THANH TOÁN -->
                <div style="padding:14px 16px;border-radius:12px;background:#f4fbf6;border:1.5px solid #86efac">
                  <form method="post" id="confirmPaidForm" style="margin:0">
                    <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
                    <input type="hidden" name="order_action" value="xac_nhan_ck">
                    <label style="display:block;font-size:13px;font-weight:700;color:#166534;margin-bottom:6px">
                      💳 Bạn đã quét mã thanh toán xong?
                    </label>
                    <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:8px">
                      <input type="text" name="ma_giao_dich" placeholder="Mã giao dịch ngân hàng (tùy chọn, VD: FT26330...)" style="flex:1;min-width:200px;padding:9px 12px;font-size:13.5px;border-radius:9px;border:1px solid #bbf7d0;background:#fff">
                      <button type="submit" class="btn" id="btnConfirmPaid" style="background:#15803d;border-color:#15803d;white-space:nowrap">
                        ✅ Tôi đã chuyển khoản
                      </button>
                    </div>
                    <small style="color:#15803d;display:block;font-size:12.5px">Khi bấm xác nhận, đơn hàng #<?= $oid ?> sẽ lập tức cập nhật sang trạng thái <b>"Đã thanh toán"</b>.</small>
                  </form>
                </div>

                <?php if ($o['trang_thai'] === 'Chờ xử lý'): ?>
                  <form method="post" style="margin:10px 0 0;text-align:right">
                    <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
                    <input type="hidden" name="order_action" value="doi_sang_cod">
                    <button type="submit" class="btn btn-outline" style="padding:6px 12px;font-size:12.5px">
                      🔄 Không quét được QR? Đổi sang Thanh toán khi nhận hàng (COD)
                    </button>
                  </form>
                <?php endif; ?>
              </div>
            </div>
          </div>
          <script>
          document.querySelectorAll('.copy-mini-btn').forEach(function (b) {
            b.addEventListener('click', function () {
              var v = b.getAttribute('data-copy-txt') || '';
              if (navigator.clipboard) navigator.clipboard.writeText(v);
              var old = b.textContent;
              b.textContent = '✓ Đã chép';
              setTimeout(function () { b.textContent = old; }, 1600);
            });
          });
          (function(){
            var form = document.getElementById('confirmPaidForm');
            var btn = document.getElementById('btnConfirmPaid');
            if (form && btn) {
              form.addEventListener('submit', function(e) {
                if (form.getAttribute('data-submitting') === '1') return;
                e.preventDefault();
                form.setAttribute('data-submitting', '1');
                btn.disabled = true;
                btn.innerHTML = '🔄 Đang xác thực giao dịch VietQR...';
                setTimeout(function() { form.submit(); }, 900);
              });
            }
            var elT = document.getElementById('qrTimerTxt');
            var sec = 900;
            if (elT) {
              setInterval(function(){
                if (sec > 0) sec--;
                var m = String(Math.floor(sec / 60)).padStart(2, '0');
                var s = String(sec % 60).padStart(2, '0');
                elT.textContent = m + ':' + s;
              }, 1000);
            }
          })();
          </script>
        <?php elseif ($laCK && $daTT): ?>
          <div class="pay-box" style="border:1.5px solid #86efac;background:#f4fbf6">
            <div style="display:flex;align-items:center;gap:12px">
              <div style="width:44px;height:44px;border-radius:50%;background:#15803d;color:#fff;display:flex;align-items:center;justify-content:center;font-size:22px;font-weight:800;flex-shrink:0">✓</div>
              <div>
                <h3 style="margin:0 0 4px;color:#166534">Đã thanh toán qua Chuyển khoản VietQR</h3>
                <p style="margin:0;color:#15803d;font-size:14.5px">Hệ thống đã ghi nhận thanh toán <b><?= money($o['tong_tien']) ?></b> (Nội dung: <b><?= e($noiDungCK) ?></b>). Đơn hàng của bạn đang ở trạng thái <b><?= e($o['trang_thai']) ?></b>.</p>
              </div>
            </div>
          </div>
        <?php elseif (!$laCK): ?>
          <div class="pay-box">
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:8px">
              <h3 style="margin:0">💵 Thanh toán khi nhận hàng (COD)</h3>
              <span class="badge" style="background:<?= $daTT ? '#e8f6ec;color:#1e7e34' : '#fdf3e4;color:#8a5210' ?>">
                <?= $daTT ? '✓ Đã thu tiền COD' : 'Thanh toán khi nhận hàng' ?>
              </span>
            </div>
            <p style="margin:0 0 12px;line-height:1.65;font-size:15.5px">
              Bạn sẽ thanh toán <b><?= money($o['tong_tien']) ?></b> cho nhân viên giao hàng sau khi kiểm tra sản phẩm. Khi giao hàng thành công, trạng thái sẽ tự động chuyển sang <b>"Hoàn thành &amp; Đã thanh toán"</b>.
            </p>
            <?php if ($o['trang_thai'] === 'Chờ xử lý' && !$daTT): ?>
              <form method="post" style="margin:0">
                <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
                <input type="hidden" name="order_action" value="doi_sang_ck">
                <button type="submit" class="btn btn-outline" style="padding:7px 14px;font-size:13px">
                  💳 Muốn thanh toán trước? Đổi sang Chuyển khoản VietQR ngay
                </button>
              </form>
            <?php endif; ?>
          </div>
        <?php endif; ?>

        <div class="pay-box" style="margin-bottom:0">
          <h3>Thông tin giao hàng</h3>
          <div class="ship-info-grid">
            <div><small>Người nhận</small><b><?= e($o['ten_nguoi_nhan']) ?></b></div>
            <div><small>Số điện thoại</small><b><?= e($o['sdt']) ?></b></div>
            <div class="sig-full"><small>Địa chỉ giao hàng</small><b><?= e($o['dia_chi']) ?></b></div>
            <div><small>Thời gian giao dự kiến</small><b><?= e($vcCt['khung_ngay']) ?> (<?= e($vcCt['ngay_nhan_fmt']) ?>)</b></div>
            <div><small>Đơn vị &amp; Mã vận đơn</small><b><?= e($vcCt['don_vi']) ?> · #<?= e($vcCt['ma_vd']) ?></b></div>
            <?php if (!empty($o['ghi_chu'])): ?>
              <div class="sig-full"><small>Ghi chú đơn hàng</small><b><?= e($o['ghi_chu']) ?></b></div>
            <?php endif; ?>
            <?php if (!empty($o['goi_qua'])): ?>
              <?php $laQuaMienPhi = ((int)QUA_TANG_TU <= 0 || ((int)$o['tong_tien'] - (int)$o['phi_ship']) >= (int)QUA_TANG_TU); ?>
              <div class="sig-full"><small>Dịch vụ quà tặng</small><b>Gói hộp quà lụa &amp; thiệp viết tay (<?= $laQuaMienPhi ? 'Miễn phí' : '+' . money(PHI_GOI_QUA) ?>)<?= !empty($o['loi_chuc']) ? (' · Lời chúc: "' . e($o['loi_chuc']) . '"') : '' ?></b></div>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <aside class="order-summary order-summary-tall">
        <div>
          <h3>Đơn hàng #<?= $oid ?></h3>
          <div class="os-status-row">
            <span>Trạng thái: <b><?= e($o['trang_thai']) ?></b></span>
            <span><?= e(date('d/m/Y H:i', strtotime($o['ngay_tao']))) ?></span>
          </div>
          <div style="margin:0 0 12px;padding:8px 12px;border-radius:9px;font-size:13.5px;display:flex;justify-content:space-between;align-items:center;background:<?= $daTT ? '#e8f6ec;color:#166534;border:1px solid #bbf7d0' : '#fff8eb;color:#92400e;border:1px solid #fde68a' ?>">
            <span>Thanh toán:</span>
            <b><?= $daTT ? '✓ Đã thanh toán' : ($laCK ? '⏳ Chờ chuyển khoản' : '💵 Thu hộ COD') ?></b>
          </div>
          <table>
            <?php foreach ($items as $it): ?>
              <tr><td><?= e($it['ten'] ?? 'Sản phẩm đã bị xóa') ?> <b>×<?= $it['so_luong'] ?></b></td><td><?= money($it['gia'] * $it['so_luong']) ?></td></tr>
            <?php endforeach; ?>
          </table>
          <div class="line"><span>Tạm tính</span><b><?= money($tamTinh) ?></b></div>
          <?php if ((int)$o['giam_gia'] > 0): ?>
            <div class="line"><span>Giảm giá (<?= e($o['ma_giam_gia']) ?>)</span><b style="color:#1e7e34">-<?= money($o['giam_gia']) ?></b></div>
          <?php endif; ?>
          <div class="line"><span>Phí vận chuyển</span><b><?= (int)$o['phi_ship'] > 0 ? money($o['phi_ship']) : 'Miễn phí' ?></b></div>
          <div class="line total"><span>Tổng thanh toán</span><span><?= money($o['tong_tien']) ?></span></div>
          <div class="os-method-pill">Hình thức: <b><?= e(tenPhuongThuc($o['phuong_thuc'] ?? 'cod')) ?></b></div>
        </div>

        <div class="os-bottom-stack">
          <?php if ($o['trang_thai'] === 'Đang giao'): ?>
            <form method="post" style="margin:0 0 10px" onsubmit="return confirm('Xác nhận bạn đã nhận đủ sản phẩm của đơn hàng #<?= $oid ?>?')">
              <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
              <input type="hidden" name="order_action" value="da_nhan_hang">
              <button type="submit" class="btn" style="width:100%;background:#15803d;border-color:#15803d">📦 Tôi đã nhận được hàng</button>
            </form>
          <?php endif; ?>
          <div class="os-assurance">
            <div>✓ Cam kết 100% nước hoa chính hãng</div>
            <div>✓ Đổi trả miễn phí trong <?= (int)SO_NGAY_DOI_TRA ?> ngày</div>
            <div>✓ Hotline hỗ trợ đơn: <b><?= e(SDT) ?></b></div>
          </div>
          <div class="os-btn-group">
            <a class="btn" href="don-hang.php">📦 Theo dõi trạng thái đơn hàng</a>
            <a class="btn btn-outline" href="index.php">Tiếp tục mua sắm</a>
            <a class="btn btn-outline" href="hoa-don.php?id=<?= $oid ?>" target="_blank">In hóa đơn</a>
          </div>
        </div>
      </aside>
    </div>
    <?php
    include 'includes/footer.php';
    exit;
}

// ===== Trang thanh toán =====
[$items, $tong] = layGioHang($pdo);
if (!$items) {
    header('Location: gio-hang.php');
    exit;
}

// Thông tin đã lưu của tài khoản (để điền sẵn)
$st = $pdo->prepare("SELECT ten, sdt FROM users WHERE id = ?");
$st->execute([$_SESSION['user']['id']]);
$u = $st->fetch(PDO::FETCH_ASSOC) ?: ['ten' => '', 'sdt' => ''];

// Xử lý áp dụng / bỏ mã giảm giá ngay tại trang Thanh toán
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['coupon_action'])) {
    $cAct = $_POST['coupon_action'];
    if ($cAct === 'apply') {
        $maNhap = strtoupper(trim($_POST['ma_voucher'] ?? ''));
        if ($maNhap === '') {
            $_SESSION['tt_coupon_err'] = 'Vui lòng nhập hoặc chọn mã giảm giá.';
        } else {
            [$gTmp, $errTmp] = kiemTraMaGiamGia($pdo, $maNhap, $tong);
            if ($errTmp) {
                $_SESSION['tt_coupon_err'] = $errTmp;
            } else {
                $_SESSION['coupon'] = $maNhap;
                $_SESSION['tt_coupon_ok'] = 'Đã áp dụng mã giảm giá ' . $maNhap . ' (-' . money($gTmp) . ')!';
            }
        }
    } elseif ($cAct === 'remove') {
        unset($_SESSION['coupon']);
        $_SESSION['tt_coupon_ok'] = 'Đã gỡ mã giảm giá khỏi đơn hàng.';
    }
    header('Location: thanh-toan.php');
    exit;
}

// Mã giảm giá
$ttCouponOk = $_SESSION['tt_coupon_ok'] ?? '';
$ttCouponErr = $_SESSION['tt_coupon_err'] ?? '';
unset($_SESSION['tt_coupon_ok'], $_SESSION['tt_coupon_err']);

$maDangDung = $_SESSION['coupon'] ?? '';
$giam = 0; $loiMa = ''; $coupon = null;
if ($maDangDung !== '') {
    [$giam, $loiMa, $coupon] = kiemTraMaGiamGia($pdo, $maDangDung, $tong);
    if ($loiMa) { $giam = 0; $coupon = null; }
}
$sauGiam = $tong - $giam;
$duDieuKienQua = ((int)QUA_TANG_TU <= 0 || $sauGiam >= (int)QUA_TANG_TU);
$conThieuQua = max(0, (int)QUA_TANG_TU - $sauGiam);

// Danh sách mã giảm giá đang hoạt động để khách chọn nhanh ngay tại trang Thanh toán
$dsMaKhaDungTT = $pdo->query("SELECT * FROM coupons
    WHERE hoat_dong = 1 AND con_lai > 0
      AND (ngay_bat_dau IS NULL OR ngay_bat_dau <= CURDATE())
      AND (han_dung IS NULL OR han_dung >= CURDATE())
    ORDER BY don_toi_thieu ASC, id DESC")->fetchAll(PDO::FETCH_ASSOC);
$daDungMaTT = laySoLanDungMaCuaUser($pdo, $_SESSION['user']['id']);

$dsTinh = danhSachTinhThanh();
$tinhChon = trim($_POST['tinh_thanh'] ?? '');
$pt = $_POST['phuong_thuc'] ?? 'cod';
if (!in_array($pt, ['cod', 'ck'], true)) $pt = 'cod';

$loi = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ten = trim($_POST['ten'] ?? '');
    $sdt = trim($_POST['sdt'] ?? '');
    $quanHuyen = trim($_POST['quan_huyen'] ?? '');
    $diaChiCt = trim($_POST['dia_chi_ct'] ?? '');
    $ghiChu = mb_substr(trim($_POST['ghi_chu'] ?? ''), 0, 255);
    $goiQua = !empty($_POST['goi_qua']) ? 1 : 0;
    $loiChuc = $goiQua ? mb_substr(trim($_POST['loi_chuc'] ?? ''), 0, 255) : '';

    if ($ten === '' || $sdt === '' || $quanHuyen === '' || $diaChiCt === '') {
        $loi = 'Vui lòng nhập đầy đủ thông tin giao hàng.';
    } elseif (!preg_match('/^[0-9 .+\-]{8,20}$/', $sdt)) {
        $loi = 'Số điện thoại không hợp lệ.';
    } elseif (!in_array($tinhChon, $dsTinh, true)) {
        $loi = 'Vui lòng chọn tỉnh / thành phố.';
    } else {
        try {
            $pdo->beginTransaction();

            // Khóa và kiểm tra tồn kho
            $chk = $pdo->prepare("SELECT ton_kho FROM products WHERE id = ? FOR UPDATE");
            foreach ($items as $it) {
                $chk->execute([$it['id']]);
                $ton = $chk->fetchColumn();
                if ($ton === false || (int)$ton < (int)$it['so_luong']) {
                    throw new RuntimeException('Sản phẩm "' . $it['ten'] . '" không đủ hàng, vui lòng kiểm tra lại giỏ hàng.');
                }
            }

            // Trừ lượt dùng mã giảm giá & kiểm tra chặt giới hạn lượt/tài khoản trong transaction
            $giamLuu = 0; $maLuu = null;
            if ($coupon) {
                $gioiHanUser = max(1, (int)($coupon['gioi_han_user'] ?? 1));
                $stChkU = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE user_id = ? AND ma_giam_gia = ? AND trang_thai <> 'Đã hủy' FOR UPDATE");
                $stChkU->execute([$_SESSION['user']['id'], $coupon['ma']]);
                if ((int)$stChkU->fetchColumn() >= $gioiHanUser) {
                    throw new RuntimeException('Tài khoản của bạn đã dùng hết lượt cho mã ' . $coupon['ma'] . ' (tối đa ' . $gioiHanUser . ' lần/tài khoản).');
                }
                $up = $pdo->prepare("UPDATE coupons SET con_lai = con_lai - 1 WHERE id = ? AND con_lai > 0");
                $up->execute([$coupon['id']]);
                if ($up->rowCount() !== 1) {
                    throw new RuntimeException('Mã giảm giá đã hết lượt sử dụng.');
                }
                $giamLuu = $giam;
                $maLuu = $coupon['ma'];
            }

            // Tính phí vận chuyển, phí gói quà (nếu mua thêm dưới ngưỡng miễn phí) và tổng thanh toán
            $tienHangSauGiam = $tong - $giamLuu;
            $phiGoiQua = 0;
            if ($goiQua && (int)QUA_TANG_TU > 0 && $tienHangSauGiam < (int)QUA_TANG_TU) {
                $phiGoiQua = (int)PHI_GOI_QUA;
                $ghiChu = trim(($ghiChu !== '' ? $ghiChu . ' | ' : '') . 'Mua thêm hộp quà & thiệp (+' . number_format($phiGoiQua, 0, ',', '.') . 'đ)');
            }
            $phiShip = tinhPhiShip($tinhChon, $tienHangSauGiam);
            $tongThanhToan = $tienHangSauGiam + $phiGoiQua + $phiShip;
            $diaChi = $diaChiCt . ', ' . $quanHuyen . ', ' . $tinhChon;

            $pdo->prepare("INSERT INTO orders (user_id, ten_nguoi_nhan, sdt, dia_chi, tong_tien, giam_gia, ma_giam_gia, phuong_thuc, thanh_toan, phi_ship, tinh_thanh, ghi_chu, goi_qua, loi_chuc)
                           VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)")
                ->execute([$_SESSION['user']['id'], $ten, $sdt, $diaChi, $tongThanhToan, $giamLuu, $maLuu,
                           $pt, 'chua', $phiShip, $tinhChon, $ghiChu !== '' ? $ghiChu : null, $goiQua, $loiChuc !== '' ? $loiChuc : null]);
            $orderId = $pdo->lastInsertId();

            $ins = $pdo->prepare("INSERT INTO order_items (order_id, product_id, so_luong, gia) VALUES (?,?,?,?)");
            $tru = $pdo->prepare("UPDATE products SET ton_kho = ton_kho - ? WHERE id = ?");
            foreach ($items as $it) {
                $ins->execute([$orderId, $it['id'], $it['so_luong'], $it['gia']]);
                $tru->execute([$it['so_luong'], $it['id']]);
            }
            $pdo->commit();

            // Lưu số điện thoại, địa chỉ cho lần sau (nếu tài khoản chưa có)
            $pdo->prepare("UPDATE users SET sdt = IF(sdt IS NULL OR sdt = '', ?, sdt), dia_chi = IF(dia_chi IS NULL OR dia_chi = '', ?, dia_chi) WHERE id = ?")
                ->execute([$sdt, $diaChi, $_SESSION['user']['id']]);

            $_SESSION['cart'] = [];
            unset($_SESSION['coupon']);
            header('Location: thanh-toan.php?ok=' . $orderId);
            exit;
        } catch (RuntimeException $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $loi = $ex->getMessage();
        } catch (Exception $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $loi = 'Có lỗi khi đặt hàng, vui lòng thử lại.';
        }
    }
}

include 'includes/header.php';
?>
<nav class="breadcrumb">
  <a href="index.php">Trang chủ</a> <span>›</span>
  <a href="gio-hang.php">Giỏ hàng</a> <span>›</span>
  <strong>Thanh toán</strong>
</nav>
<div class="steps"><span class="done">1. Giỏ hàng</span><span class="current">2. Thanh toán</span><span>3. Hoàn tất</span></div>
<h1>Thanh toán</h1>

<?php if ($ttCouponOk): ?><div class="alert alert-ok">✓ <?= e($ttCouponOk) ?></div><?php endif; ?>
<?php if ($ttCouponErr): ?><div class="alert alert-error"><?= e($ttCouponErr) ?></div><?php endif; ?>
<?php if ($loiMa): ?><div class="alert alert-error">Mã giảm giá: <?= e($loiMa) ?></div><?php endif; ?>
<?php if ($loi): ?><div class="alert alert-error"><?= e($loi) ?></div><?php endif; ?>

<!-- Form ẩn xử lý áp dụng / bỏ mã giảm giá (đặt ngoài form checkout để không lồng form) -->
<form method="post" action="thanh-toan.php" id="ttCouponForm" style="display:none">
  <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
  <input type="hidden" name="coupon_action" id="ttCouponAction" value="apply">
  <input type="hidden" name="ma_voucher" id="ttCouponCodeVal" value="">
</form>

<form method="post" class="checkout" id="ttMainCheckoutForm">
  <div>
    <div class="pay-box">
      <h3>1. Thông tin giao hàng</h3>
      <label>Họ tên người nhận</label>
      <input type="text" name="ten" value="<?= e($_POST['ten'] ?? $u['ten'] ?? $_SESSION['user']['ten']) ?>" required>
      <label>Số điện thoại</label>
      <input type="text" name="sdt" value="<?= e($_POST['sdt'] ?? $u['sdt'] ?? '') ?>" required>
      <label>Tỉnh / Thành phố</label>
      <select name="tinh_thanh" id="tinh" required>
        <option value="">-- Chọn tỉnh / thành phố --</option>
        <?php foreach ($dsTinh as $t): ?>
          <option value="<?= e($t) ?>" <?= $t === $tinhChon ? 'selected' : '' ?>><?= e($t) ?></option>
        <?php endforeach; ?>
      </select>
      <label>Phường / Xã, Quận / Huyện</label>
      <input type="text" name="quan_huyen" value="<?= e($_POST['quan_huyen'] ?? '') ?>" required>
      <label>Số nhà, tên đường</label>
      <input type="text" name="dia_chi_ct" value="<?= e($_POST['dia_chi_ct'] ?? '') ?>" required>
      <label>Ghi chú cho shop (không bắt buộc)</label>
      <textarea name="ghi_chu" maxlength="255" placeholder="Ví dụ: giao giờ hành chính, gọi trước khi giao..."><?= e($_POST['ghi_chu'] ?? '') ?></textarea>

      <?php if ($duDieuKienQua): ?>
        <div class="gift-box-opt">
          <label class="gift-chk-label">
            <input type="checkbox" name="goi_qua" value="1" id="chkGoiQua" <?= !empty($_POST['goi_qua']) ? 'checked' : '' ?>>
            <span>
              <b>🎁 Gói hộp quà lụa &amp; thiệp viết tay (Miễn phí)</b>
              <?php if ((int)QUA_TANG_TU > 0): ?>
                <small style="display:inline-block;margin-left:6px;padding:2px 8px;border-radius:99px;background:#e8f6ec;color:#15803d;font-weight:700;font-size:11.5px">✓ Đơn đạt từ <?= money(QUA_TANG_TU) ?></small>
              <?php endif; ?>
            </span>
          </label>
          <div id="giftMsgWrap" style="<?= !empty($_POST['goi_qua']) ? '' : 'display:none;' ?>margin-top:10px">
            <input type="text" name="loi_chuc" maxlength="255" value="<?= e($_POST['loi_chuc'] ?? '') ?>" placeholder="Nhập lời chúc viết tay trên thiệp lụa...">
          </div>
        </div>
        <script>
        (function(){
          var chk = document.getElementById('chkGoiQua');
          var wrap = document.getElementById('giftMsgWrap');
          if (chk && wrap) chk.addEventListener('change', function(){ wrap.style.display = chk.checked ? 'block' : 'none'; });
        })();
        </script>
      <?php else: ?>
        <div class="gift-box-opt" style="background:#fdf8f6;border-color:#e5cbc7">
          <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:10px;flex-wrap:wrap">
            <label class="gift-chk-label" style="flex:1;min-width:240px">
              <input type="checkbox" name="goi_qua" value="1" id="chkGoiQua" <?= !empty($_POST['goi_qua']) ? 'checked' : '' ?>>
              <span>
                <b>🎁 Mua thêm Hộp quà lụa &amp; thiệp viết tay</b>
                <small style="display:inline-block;margin-left:6px;padding:2px 8px;border-radius:99px;background:#f8e9e6;color:var(--rose-deep);font-weight:700;font-size:11.5px">+<?= money(PHI_GOI_QUA) ?></small>
                <small style="display:block;color:var(--muted);font-size:12.5px;margin-top:3px">
                  Miễn phí cho đơn từ <b><?= money(QUA_TANG_TU) ?></b> (còn thiếu <b style="color:var(--rose-deep)"><?= money($conThieuQua) ?></b>) — hoặc tick chọn để mua thêm với giá <b><?= money(PHI_GOI_QUA) ?></b>.
                </small>
              </span>
            </label>
            <a href="index.php#san-pham" style="font-size:12.5px;font-weight:700;color:var(--rose-deep);text-decoration:none;padding:5px 11px;border-radius:99px;background:#fff;border:1px solid #dec3bf;white-space:nowrap">+ Mua thêm &rarr;</a>
          </div>
          <div id="giftMsgWrap" style="<?= !empty($_POST['goi_qua']) ? '' : 'display:none;' ?>margin-top:10px">
            <input type="text" name="loi_chuc" maxlength="255" value="<?= e($_POST['loi_chuc'] ?? '') ?>" placeholder="Nhập lời chúc viết tay trên thiệp lụa...">
          </div>
        </div>
        <script>
        (function(){
          var chk = document.getElementById('chkGoiQua');
          var wrap = document.getElementById('giftMsgWrap');
          if (chk && wrap) chk.addEventListener('change', function(){ wrap.style.display = chk.checked ? 'block' : 'none'; });
        })();
        </script>
      <?php endif; ?>
    </div>

    <div class="pay-box">
      <h3>2. Mã giảm giá &amp; Ưu đãi</h3>
      <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin-bottom:12px">
        <input type="text" id="ttCouponInput" value="<?= e($maDangDung) ?>" placeholder="Nhập mã giảm giá (VD: CHAOBAN10)..." style="flex:1;min-width:210px;text-transform:uppercase;margin:0">
        <button type="button" class="btn" id="ttBtnApplyCoupon" style="white-space:nowrap">Áp dụng mã</button>
        <?php if ($maDangDung !== ''): ?>
          <button type="button" class="btn btn-outline" id="ttBtnRemoveCoupon" style="white-space:nowrap">✕ Bỏ mã <?= e($maDangDung) ?></button>
        <?php endif; ?>
      </div>

      <?php if ($dsMaKhaDungTT): ?>
        <div style="font-size:13px;font-weight:700;color:var(--rose-deep);margin-bottom:8px">🎟 Voucher hiện có cho bạn:</div>
        <div class="voucher-strip" style="margin-bottom:0">
          <?php foreach ($dsMaKhaDungTT as $cp): ?>
            <?php
              $ghUser = max(1, (int)($cp['gioi_han_user'] ?? 1));
              $soLanDaDung = (int)($daDungMaTT[$cp['ma']] ?? 0);
              $hetLuotUser = ($soLanDaDung >= $ghUser);
              $chuaDuDon = ((int)$cp['don_toi_thieu'] > 0 && $tong < (int)$cp['don_toi_thieu']);
              $dangChon = (strtoupper($maDangDung) === strtoupper($cp['ma']) && $giam > 0);
            ?>
            <div class="voucher-mini" style="<?= ($hetLuotUser || $chuaDuDon) ? 'opacity:0.65' : '' ?>;<?= $dangChon ? 'border-color:#15803d;background:#f0fdf4' : '' ?>">
              <div>
                <strong>🎟 <?= e($cp['ma']) ?></strong>
                <small>
                  Giảm <?= $cp['loai'] === 'phantram' ? ((int)$cp['gia_tri'] . '%') : money($cp['gia_tri']) ?>
                  <?= (int)$cp['don_toi_thieu'] > 0 ? (' · Đơn từ ' . money($cp['don_toi_thieu'])) : ' · Mọi đơn hàng' ?>
                  <?php if ($chuaDuDon): ?>
                    · <span style="color:#b45309">Thiếu <?= money((int)$cp['don_toi_thieu'] - $tong) ?></span>
                  <?php endif; ?>
                </small>
              </div>
              <?php if ($dangChon): ?>
                <span class="badge" style="background:#dcfce7;color:#15803d;margin:0">✓ Đang dùng</span>
              <?php elseif ($hetLuotUser): ?>
                <button type="button" class="btn btn-outline" disabled style="padding:5px 12px;font-size:12.5px;cursor:not-allowed">Hết lượt</button>
              <?php elseif ($chuaDuDon): ?>
                <button type="button" class="btn btn-outline" disabled style="padding:5px 12px;font-size:12.5px;cursor:not-allowed">Chưa đủ đk</button>
              <?php else: ?>
                <button type="button" class="btn btn-outline tt-pick-voucher" data-code="<?= e($cp['ma']) ?>" style="padding:5px 12px;font-size:12.5px">Dùng ngay</button>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        </div>
      <?php else: ?>
        <small style="color:var(--muted)">Hiện chưa có mã khuyến mãi công khai nào.</small>
      <?php endif; ?>
    </div>

    <div class="pay-box">
      <h3>3. Phương thức thanh toán</h3>
      <label class="radio-row">
        <input type="radio" name="phuong_thuc" value="cod" <?= $pt === 'cod' ? 'checked' : '' ?>>
        <span><b>Thanh toán khi nhận hàng (COD)</b><br><small>Kiểm tra sản phẩm trước khi thanh toán.</small></span>
      </label>
      <label class="radio-row">
        <input type="radio" name="phuong_thuc" value="ck" <?= $pt === 'ck' ? 'checked' : '' ?>>
        <span><b>Chuyển khoản nhanh VietQR</b><br><small>Mã QR kèm đúng số tiền &amp; mã đơn hàng sẽ hiển thị ngay sau khi bạn bấm <b>Đặt hàng</b>.</small></span>
      </label>
    </div>
  </div>

  <aside class="order-summary">
    <h3>Đơn hàng của bạn</h3>
    <table>
      <?php foreach ($items as $it): ?>
        <tr><td><?= e($it['ten']) ?> x<?= $it['so_luong'] ?></td><td><?= money($it['thanh_tien']) ?></td></tr>
      <?php endforeach; ?>
    </table>
    <div class="line"><span>Tạm tính</span><span><?= money($tong) ?></span></div>
    <?php if ($giam > 0): ?>
      <div class="line"><span>Giảm giá (<?= e($maDangDung) ?>)</span><span>-<?= money($giam) ?></span></div>
    <?php endif; ?>
    <div class="line" id="rowPhiQua" style="display:none"><span>Hộp quà lụa &amp; thiệp viết tay</span><span>+<?= money(PHI_GOI_QUA) ?></span></div>
    <div class="line"><span>Phí vận chuyển</span><span id="phiShip">Chọn tỉnh/thành</span></div>
    <div class="line total"><span>Tổng thanh toán</span><span id="tongTT"><?= money($sauGiam) ?></span></div>
    <?php if (MIEN_PHI_SHIP_TU > 0): ?>
      <p class="note">Miễn phí vận chuyển cho đơn từ <?= money(MIEN_PHI_SHIP_TU) ?>.</p>
    <?php endif; ?>
    <button class="btn" type="submit">Đặt hàng</button>
    <p style="margin:12px 0 0"><a class="btn-back" style="width:100%;justify-content:center" href="gio-hang.php">&larr; Quay lại giỏ hàng</a></p>
  </aside>
</form>

<script>
// Cập nhật phí vận chuyển, phí hộp quà và tổng tiền khi chọn tỉnh / thành (máy chủ vẫn tính lại khi đặt hàng)
(function () {
  var CFG = { tam: <?= (int)$sauGiam ?>, hn: <?= (int)PHI_SHIP_HA_NOI ?>, khac: <?= (int)PHI_SHIP_TINH_KHAC ?>, free: <?= (int)MIEN_PHI_SHIP_TU ?>, phiQua: <?= (int)PHI_GOI_QUA ?>, duQua: <?= $duDieuKienQua ? 'true' : 'false' ?> };
  function vnd(n) { return String(n).replace(/\B(?=(\d{3})+(?!\d))/g, '.') + 'đ'; }
  var sel = document.getElementById('tinh');
  var chkQua = document.getElementById('chkGoiQua');
  var rowQua = document.getElementById('rowPhiQua');
  function capNhat() {
    var ship = null;
    if (sel.value) ship = (sel.value === 'Hà Nội') ? 0 : ((CFG.free > 0 && CFG.tam >= CFG.free) ? 0 : CFG.khac);
    var quaFee = (chkQua && chkQua.checked && !CFG.duQua) ? CFG.phiQua : 0;
    if (rowQua) rowQua.style.display = quaFee > 0 ? 'flex' : 'none';
    var totalAmt = CFG.tam + quaFee + (ship || 0);
    document.getElementById('phiShip').textContent = ship === null ? 'Chọn tỉnh/thành' : (ship === 0 ? 'Miễn phí' : vnd(ship));
    document.getElementById('tongTT').textContent = vnd(totalAmt);
  }
  sel.addEventListener('change', capNhat);
  if (chkQua) chkQua.addEventListener('change', capNhat);
  capNhat();

  // Áp dụng / bỏ mã giảm giá ngay trên trang Thanh toán và giữ nguyên thông tin giao hàng vừa nhập
  var mainForm = document.getElementById('ttMainCheckoutForm');
  var cForm = document.getElementById('ttCouponForm');
  var cAct = document.getElementById('ttCouponAction');
  var cCode = document.getElementById('ttCouponCodeVal');
  var cInput = document.getElementById('ttCouponInput');
  var DRAFT_KEY = 'nuochoa_tt_draft';

  function saveDraft() {
    if (!mainForm) return;
    try {
      var data = {};
      mainForm.querySelectorAll('input[name], select[name], textarea[name]').forEach(function (el) {
        if (el.type === 'hidden') return;
        if (el.type === 'checkbox') data[el.name] = el.checked ? '1' : '0';
        else if (el.type === 'radio') { if (el.checked) data[el.name] = el.value; }
        else data[el.name] = el.value;
      });
      sessionStorage.setItem(DRAFT_KEY, JSON.stringify(data));
    } catch (e) {}
  }

  function restoreDraft() {
    if (!mainForm) return;
    try {
      var raw = sessionStorage.getItem(DRAFT_KEY);
      if (!raw) return;
      var data = JSON.parse(raw);
      Object.keys(data).forEach(function (k) {
        var els = mainForm.querySelectorAll('[name="' + k + '"]');
        els.forEach(function (el) {
          if (el.type === 'checkbox') {
            el.checked = (data[k] === '1');
            el.dispatchEvent(new Event('change'));
          } else if (el.type === 'radio') {
            el.checked = (el.value === data[k]);
          } else if (data[k] !== undefined && data[k] !== '') {
            el.value = data[k];
          }
        });
      });
      capNhat();
      sessionStorage.removeItem(DRAFT_KEY);
    } catch (e) {}
  }

  restoreDraft();
  if (mainForm) {
    mainForm.addEventListener('submit', function () {
      try { sessionStorage.removeItem(DRAFT_KEY); } catch (e) {}
    });
  }

  function submitCoupon(action, code) {
    if (!cForm) return;
    saveDraft();
    cAct.value = action;
    cCode.value = (code || '').trim().toUpperCase();
    cForm.submit();
  }

  var btnApply = document.getElementById('ttBtnApplyCoupon');
  var btnRemove = document.getElementById('ttBtnRemoveCoupon');
  if (btnApply && cInput) {
    btnApply.addEventListener('click', function () { submitCoupon('apply', cInput.value); });
    cInput.addEventListener('keydown', function (e) {
      if (e.key === 'Enter') { e.preventDefault(); submitCoupon('apply', cInput.value); }
    });
  }
  if (btnRemove) {
    btnRemove.addEventListener('click', function () { submitCoupon('remove', ''); });
  }
  document.querySelectorAll('.tt-pick-voucher').forEach(function (btn) {
    btn.addEventListener('click', function () {
      submitCoupon('apply', btn.getAttribute('data-code') || '');
    });
  });
})();
</script>
<?php include 'includes/footer.php'; ?>
