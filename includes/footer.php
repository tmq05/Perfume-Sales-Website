<?php
$base = $base ?? '';
$sdtSo = preg_replace('/\D/', '', SDT);
$zaloSo = preg_replace('/\D/', '', ZALO[0]);

// Dữ liệu thực tế cho thông báo mua hàng tinh tế (Social Proof)
$spProof = [];
try {
    $stPr = $pdo->query("SELECT id, ten, thuong_hieu, hinh_anh FROM products WHERE ton_kho > 0 AND hinh_anh IS NOT NULL AND hinh_anh <> '' ORDER BY id DESC LIMIT 8");
    foreach ($stPr->fetchAll(PDO::FETCH_ASSOC) as $pr) {
        $spProof[] = [
            'id' => (int)$pr['id'],
            'ten' => $pr['ten'],
            'anh' => urlAnh($pr['hinh_anh']),
        ];
    }
} catch (Exception $e) {}
?>
</main>
<footer class="site-footer">
  <div class="container footer-cols">
    <div class="ft-brand-col">
      <h4 class="ft-logo"><?= e(TEN_SHOP) ?></h4>
      <p class="ft-slogan">“<?= e(SLOGAN) ?>”</p>
      <div class="ft-badges">
        <span>100% Authentic</span>
        <span>VietQR / COD</span>
        <span>Đổi trả <?= SO_NGAY_DOI_TRA ?> ngày</span>
      </div>
    </div>
    <div>
      <h4>Khám phá</h4>
      <ul>
        <li><a href="<?= $base ?>index.php">Trang chủ</a></li>
        <li><a href="<?= $base ?>chon-nuoc-hoa.php">Chọn nước hoa</a></li>
        <li><a href="<?= $base ?>trac-nghiem.php">Trắc nghiệm mùi hương</a></li>
        <li><a href="<?= $base ?>bai-viet.php">Góc tư vấn</a></li>
        <li><a href="<?= $base ?>gioi-thieu.php">Giới thiệu</a></li>
      </ul>
    </div>
    <div>
      <h4>Chính sách</h4>
      <ul>
        <li><a href="<?= $base ?>chinh-sach.php?trang=doi-tra">Đổi trả hàng</a></li>
        <li><a href="<?= $base ?>chinh-sach.php?trang=van-chuyen">Vận chuyển</a></li>
        <li><a href="<?= $base ?>chinh-sach.php?trang=bao-mat">Bảo mật</a></li>
        <li><a href="<?= $base ?>lien-he.php">Liên hệ tư vấn</a></li>
      </ul>
    </div>
    <div>
      <h4>Liên hệ</h4>
      <ul class="ft-contact-list">
        <li>Hotline: <b><?= e(SDT) ?></b></li>
        <li>Zalo: <b><?= e(implode(' · ', ZALO)) ?></b></li>
        <li>Email: <?= e(EMAIL) ?></li>
        <li><?= e(DIA_CHI) ?></li>
      </ul>
    </div>
  </div>
  <div class="footer-bottom">
    <div class="container ft-bottom-inner" style="justify-content:center">
      <span>© <?= date('Y') ?> <b><?= e(TEN_SHOP) ?></b> &middot; Nước hoa chính hãng cao cấp</span>
    </div>
  </div>
</footer>

<!-- NGĂN KÉO GIỎ HÀNG TRƯỢT NGANG (SLIDE-OUT MINI CART DRAWER) -->
<div class="mc-backdrop" id="mcBackdrop" style="display:none"></div>
<aside class="mc-drawer" id="mcDrawer" aria-hidden="true">
  <div class="mc-head">
    <div>
      <strong>Giỏ hàng của bạn</strong>
      <small id="mcSubCount">0 sản phẩm</small>
    </div>
    <button type="button" class="mc-close" id="mcClose" aria-label="Đóng">&times;</button>
  </div>
  <div class="mc-freeship" id="mcFreeshipBox">
    <div class="mc-fs-text" id="mcFsText">Miễn phí vận chuyển đơn từ <?= e(money(MIEN_PHI_SHIP_TU)) ?></div>
    <div class="mc-fs-bar"><div class="mc-fs-fill" id="mcFsFill" style="width:0%"></div></div>
  </div>
  <div class="mc-body" id="mcBody"></div>
  <div class="mc-foot" id="mcFoot">
    <div class="mc-row" id="mcDiscRow" style="display:none"><span>Ưu đãi voucher</span><b id="mcDiscVal"></b></div>
    <div class="mc-row mc-total"><span>Tạm tính</span><strong id="mcTotalVal">0đ</strong></div>
    <div class="mc-actions">
      <a href="<?= $base ?>gio-hang.php" class="btn btn-outline">Giỏ hàng chi tiết</a>
      <a href="<?= $base ?>thanh-toan.php" class="btn" id="mcCheckoutBtn">Thanh toán ngay &rarr;</a>
    </div>
  </div>
</aside>

<!-- THÔNG BÁO MUA HÀNG THỜI GIAN THỰC TINH TẾ (LIVE SOCIAL PROOF) -->
<div class="sp-live-card" id="spLiveCard" style="display:none">
  <button type="button" class="sp-live-close" id="spLiveClose" aria-label="Đóng">&times;</button>
  <a href="#" id="spLiveLink" class="sp-live-inner">
    <img src="" alt="" id="spLiveImg">
    <div>
      <small id="spLiveWho"></small>
      <strong id="spLiveProd"></strong>
      <span id="spLiveTime">Vừa đặt mua · Chính hãng</span>
    </div>
  </a>
</div>

<div class="float-contact">
  <button type="button" class="fc-top" id="btnBackTop" title="Lên đầu trang" style="display:none">&uarr;</button>
  <?php if (!defined('BAT_CHATBOT') || BAT_CHATBOT): ?>
  <button type="button" class="fc-bot" id="btnToggleBot" title="Trợ lý Mùi hương">
    <span class="fc-bot-dot"></span>
    <img src="<?= $base ?>assets/lux/concierge_avatar.jpg" alt="Concierge" class="fc-bot-img">
    <span class="fc-bot-tip">Tư vấn AI</span>
  </button>
  <?php endif; ?>
  <a class="fc-zalo" href="https://zalo.me/<?= e($zaloSo) ?>" target="_blank" rel="noopener" title="Zalo">Zalo</a>
  <a class="fc-call" href="tel:<?= e($sdtSo) ?>" title="Gọi ngay">
    <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.12.96.36 1.9.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.91.34 1.85.58 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
  </a>
</div>

<!-- KHUNG CHATBOT TƯ VẤN NƯỚC HOA CAO CẤP AI CONCIERGE -->
<div class="chatbot-widget" id="chatbotWidget" style="display:none">
  <div class="cb-header">
    <div class="cb-header-info">
      <div class="cb-avatar"><img src="<?= $base ?>assets/lux/concierge_avatar.jpg" alt="AI"></div>
      <div>
        <strong>Chuyên gia Mùi hương AI</strong>
        <small><span class="cb-online-dot"></span> Tư vấn 24/7 · Nhớ ngữ cảnh</small>
      </div>
    </div>
    <div class="cb-header-btns">
      <button type="button" class="cb-head-btn" id="btnTtsBot" title="Bật / Tắt giọng đọc AI">🔇</button>
      <button type="button" class="cb-head-btn" id="btnExpandBot" title="Phóng to / Thu nhỏ">⤢</button>
      <button type="button" class="cb-head-btn" id="btnResetBot" title="Làm mới cuộc trò chuyện">Làm mới</button>
      <button type="button" class="cb-close" id="btnCloseBot" aria-label="Thu gọn">&times;</button>
    </div>
  </div>

  <div class="cb-messages" id="cbMessages"></div>

  <div class="cb-quick-wrap">
    <div class="cb-quick-chips" id="cbQuickChips">
      <button type="button" data-q="🎯 Tư vấn nhanh 3 bước">🎯 Tư vấn 3 bước</button>
      <button type="button" data-q="Top bán chạy nhất">🔥 Top bán chạy</button>
      <button type="button" data-q="Ưu đãi Đêm Hoàng Gia">👑 Đêm Hoàng Gia</button>
      <button type="button" data-q="Cho mình xin mã giảm giá">🎟 Voucher</button>
      <button type="button" data-q="Gọi lại tư vấn cho tôi">📞 Để lại SĐT</button>
    </div>
  </div>

  <form class="cb-input-area" id="cbForm">
    <button type="button" class="cb-mic-btn" id="btnVoiceBot" title="Nói tiếng Việt để hỏi AI" style="display:none">🎤</button>
    <input type="text" id="cbInput" placeholder="Hỏi tên hãng, mùi hương, ngân sách, đơn hàng..." autocomplete="off">
    <button type="submit" class="cb-send-btn">Gửi</button>
  </form>
</div>

<!-- Cửa sổ Xem Nhanh Sản Phẩm (Quick View Modal) -->
<div class="qv-backdrop" id="qvModal" style="display:none">
  <div class="qv-dialog">
    <button type="button" class="qv-close" id="qvClose" aria-label="Đóng">&times;</button>
    <div class="qv-grid">
      <div class="qv-img-box" id="qvImgBox"></div>
      <div class="qv-info">
        <small id="qvBrand" style="color:var(--muted);font-weight:bold;text-transform:uppercase;letter-spacing:1.2px"></small>
        <h2 id="qvTitle" style="margin:4px 0 8px"></h2>
        <div class="price" id="qvPrice" style="font-size:24px;margin-bottom:8px"></div>
        <p id="qvMeta" style="margin:0 0 10px;font-size:14px;color:var(--rose-deep);font-weight:600"></p>
        <p id="qvDesc" style="margin:0 0 12px;font-size:14px;color:var(--muted);line-height:1.55"></p>
        <div class="qv-notes" id="qvNotes"></div>
        <div class="qv-actions" style="margin-top:16px;display:flex;gap:10px;flex-wrap:wrap">
          <form method="post" action="<?= $base ?>gio-hang.php" id="qvCartForm" style="margin:0">
            <input type="hidden" name="action" value="add">
            <input type="hidden" name="id" id="qvIdInput" value="">
            <button type="submit" class="btn btn-lg" id="qvAddBtn">Thêm vào giỏ</button>
          </form>
          <a href="#" id="qvDetailLink" class="btn btn-lg btn-outline">Chi tiết &amp; Bản đồ hương &rarr;</a>
        </div>
      </div>
    </div>
  </div>
</div>

<a class="float-quiz" href="<?= $base ?>trac-nghiem.php" title="Khám phá mùi hương">
  <span class="float-quiz-inner">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
      <path d="M9 3h6"/>
      <path d="M12 3v3"/>
      <path d="M10 6h4v3l3 2.5V19a2 2 0 0 1-2 2H9a2 2 0 0 1-2-2v-7.5L10 9V6z"/>
      <path d="M10 13a2 2 0 1 0 4 0"/>
    </svg>
  </span>
  <span class="float-quiz-label">Khám phá mùi hương</span>
</a>

<div class="toast-wrap" id="toastWrap"></div>

<script>
var GLOBAL_CSRF = <?= json_encode(csrfToken()) ?>;
var GLOBAL_BASE = <?= json_encode($base) ?>;

// Chèn token chống CSRF vào mọi form POST tĩnh
document.querySelectorAll('form[method="post"], form[method="POST"]').forEach(function (f) {
  if (!f.querySelector('input[name="csrf"]')) {
    var i = document.createElement('input');
    i.type = 'hidden'; i.name = 'csrf'; i.value = GLOBAL_CSRF;
    f.appendChild(i);
  }
});

// Luân chuyển Dải Thông Báo Ưu Đãi Đầu Trang (Top Announcement Bar)
(function () {
  var slides = document.querySelectorAll('#luxAnnounceRotator .la-slide');
  if (slides.length < 2) return;
  var cur = 0;
  setInterval(function () {
    slides[cur].classList.remove('active');
    cur = (cur + 1) % slides.length;
    slides[cur].classList.add('active');
  }, 4200);
})();

// Thông báo nhỏ (toast)
function hienToast(msg, loai, coLink) {
  var wrap = document.getElementById('toastWrap');
  if (!wrap) return;
  var t = document.createElement('div');
  t.className = 'toast ' + (loai || 'ok');
  var span = document.createElement('span');
  span.textContent = msg;
  t.appendChild(span);
  if (coLink) {
    var a = document.createElement('a');
    a.href = GLOBAL_BASE + 'gio-hang.php';
    a.textContent = 'Mở giỏ hàng →';
    a.addEventListener('click', function (ev) {
      if (window.openMiniCartDrawer) { ev.preventDefault(); window.openMiniCartDrawer(); }
    });
    t.appendChild(a);
  }
  wrap.appendChild(t);
  setTimeout(function () {
    t.classList.add('hide');
    setTimeout(function () { t.remove(); }, 300);
  }, 3600);
}

// ===== NGĂN KÉO GIỎ HÀNG TRƯỢT NGANG (MINI CART DRAWER) =====
(function () {
  var drawer = document.getElementById('mcDrawer');
  var backdrop = document.getElementById('mcBackdrop');
  var closeBtn = document.getElementById('mcClose');
  var bodyEl = document.getElementById('mcBody');
  var subCount = document.getElementById('mcSubCount');
  var totalEl = document.getElementById('mcTotalVal');
  var discRow = document.getElementById('mcDiscRow');
  var discVal = document.getElementById('mcDiscVal');
  var fsText = document.getElementById('mcFsText');
  var fsFill = document.getElementById('mcFsFill');
  var checkoutBtn = document.getElementById('mcCheckoutBtn');
  if (!drawer || !backdrop || !bodyEl) return;

  function syncHeaderCount(cnt) {
    document.querySelectorAll('.cart-count').forEach(function (el) { el.textContent = cnt; });
  }

  function renderDrawer(d) {
    syncHeaderCount(d.count || 0);
    subCount.textContent = (d.count || 0) + ' sản phẩm';
    totalEl.textContent = d.phai_tra_fmt || '0đ';
    if (d.giam_fmt) {
      discRow.style.display = 'flex';
      discVal.textContent = d.giam_fmt;
    } else {
      discRow.style.display = 'none';
    }
    fsFill.style.width = (d.free_pct || 0) + '%';
    fsText.innerHTML = d.free_missing
      ? ('Mua thêm <b>' + d.free_missing + '</b> để được <b>Freeship</b>')
      : '<b>Đơn hàng đã đủ điều kiện Miễn phí vận chuyển</b>';

    if (!d.items || !d.items.length) {
      bodyEl.innerHTML = '<div class="mc-empty"><p>Giỏ hàng của bạn đang trống.</p><a href="' + GLOBAL_BASE + 'index.php#san-pham" class="btn btn-outline">Khám phá bộ sưu tập</a></div>';
      checkoutBtn.style.pointerEvents = 'none';
      checkoutBtn.style.opacity = '0.5';
      return;
    }
    checkoutBtn.style.pointerEvents = 'auto';
    checkoutBtn.style.opacity = '1';

    bodyEl.innerHTML = '';
    d.items.forEach(function (it) {
      var row = document.createElement('div');
      row.className = 'mc-item';
      row.innerHTML =
        '<img src="' + GLOBAL_BASE + it.anh + '" alt="">' +
        '<div class="mc-item-info">' +
          '<a href="' + GLOBAL_BASE + 'chi-tiet.php?id=' + it.id + '" class="mc-item-name"></a>' +
          '<small>' + it.dung_tich + 'ml · ' + it.gia_fmt + '</small>' +
          '<div class="mc-qty-row">' +
            '<div class="mc-qty-ctrl">' +
              '<button type="button" data-mc-act="qty" data-id="' + it.id + '" data-delta="-1">&minus;</button>' +
              '<span>' + it.so_luong + '</span>' +
              '<button type="button" data-mc-act="qty" data-id="' + it.id + '" data-delta="1">+</button>' +
            '</div>' +
            '<b class="mc-line-price">' + it.thanh_tien_fmt + '</b>' +
          '</div>' +
        '</div>' +
        '<button type="button" class="mc-del" data-mc-act="remove" data-id="' + it.id + '" title="Xóa">&times;</button>';
      row.querySelector('.mc-item-name').textContent = it.ten;
      bodyEl.appendChild(row);
    });
  }

  function loadDrawer(openAfter) {
    fetch(GLOBAL_BASE + 'gio-hang-api.php', { credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        renderDrawer(d);
        if (openAfter) {
          backdrop.style.display = 'block';
          requestAnimationFrame(function () { drawer.classList.add('open'); });
        }
      });
  }

  function closeDrawer() {
    drawer.classList.remove('open');
    setTimeout(function () { backdrop.style.display = 'none'; }, 240);
  }

  window.openMiniCartDrawer = function () { loadDrawer(true); };

  document.querySelectorAll('[data-open-drawer="1"]').forEach(function (el) {
    el.addEventListener('click', function (ev) {
      if (window.location.pathname.indexOf('gio-hang.php') !== -1) return;
      ev.preventDefault();
      loadDrawer(true);
    });
  });

  closeBtn.addEventListener('click', closeDrawer);
  backdrop.addEventListener('click', closeDrawer);

  bodyEl.addEventListener('click', function (ev) {
    var btn = ev.target.closest ? ev.target.closest('[data-mc-act]') : null;
    if (!btn) return;
    var fd = new FormData();
    fd.append('csrf', GLOBAL_CSRF);
    fd.append('action', btn.getAttribute('data-mc-act'));
    fd.append('id', btn.getAttribute('data-id'));
    if (btn.hasAttribute('data-delta')) fd.append('delta', btn.getAttribute('data-delta'));
    fetch(GLOBAL_BASE + 'gio-hang-api.php', { method: 'POST', body: fd, credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(renderDrawer);
  });
})();

// Bấm "Thêm vào giỏ": gửi AJAX + mở luôn Ngăn kéo Giỏ hàng sang trọng
document.addEventListener('submit', function (ev) {
  var f = ev.target;
  if (!(f instanceof HTMLFormElement)) return;
  var actAttr = f.getAttribute('action') || '';
  if (actAttr !== 'gio-hang.php' && actAttr.indexOf('/gio-hang.php') === -1) return;
  var act = f.querySelector('input[name="action"]');
  if (!act || act.value !== 'add') return;
  var mn = f.querySelector('input[name="mua_ngay"]');
  if (mn && mn.value === '1') return;
  ev.preventDefault();
  var btn = f.querySelector('button[type="submit"]');
  if (btn) btn.disabled = true;
  var fd = new FormData(f);
  fd.append('ajax', '1');
  fetch(GLOBAL_BASE + 'gio-hang.php', { method: 'POST', body: fd, credentials: 'same-origin' })
    .then(function (r) { return r.text(); })
    .then(function (txt) {
      var d;
      try { d = JSON.parse(txt); } catch (e) { hienToast('Có lỗi xảy ra, vui lòng tải lại trang.', 'err'); return; }
      if (d.ok && window.openMiniCartDrawer) {
        var qv = document.getElementById('qvModal');
        if (qv) qv.style.display = 'none';
        window.openMiniCartDrawer();
      } else {
        hienToast(d.msg, d.loai, d.ok);
      }
      if (typeof d.count === 'number') {
        document.querySelectorAll('.cart-count').forEach(function (cnt) { cnt.textContent = d.count; });
      }
    })
    .catch(function () { hienToast('Không kết nối được máy chủ.', 'err'); })
    .then(function () { if (btn) btn.disabled = false; });
});

// ===== TÌM KIẾM GỢI Ý TỨC THÌ CÓ ẢNH THU NHỎ (LIVE SEARCH AUTOCOMPLETE) =====
(function () {
  var inputs = document.querySelectorAll('input[name="q"]');
  inputs.forEach(function (inp) {
    var box = document.createElement('div');
    box.className = 'live-ac-dropdown';
    box.style.display = 'none';
    inp.parentNode.style.position = 'relative';
    inp.parentNode.appendChild(box);
    var timer = null;

    inp.addEventListener('input', function () {
      clearTimeout(timer);
      var v = inp.value.trim();
      if (v.length < 2) { box.style.display = 'none'; return; }
      timer = setTimeout(function () {
        fetch(GLOBAL_BASE + 'tim-kiem-goi-y.php?q=' + encodeURIComponent(v))
          .then(function (r) { return r.json(); })
          .then(function (list) {
            if (!list || !list.length) { box.style.display = 'none'; return; }
            box.innerHTML = '';
            list.forEach(function (it) {
              var a = document.createElement('a');
              a.className = 'live-ac-item';
              a.href = GLOBAL_BASE + 'chi-tiet.php?id=' + it.id;
              a.innerHTML =
                '<img src="' + GLOBAL_BASE + it.anh + '" alt="">' +
                '<div class="lac-info"><strong></strong><small>' + it.thuong_hieu + ' · ' + it.dung_tich + 'ml</small></div>' +
                '<span class="lac-price">' + it.gia_fmt + '</span>';
              a.querySelector('strong').textContent = it.ten;
              box.appendChild(a);
            });
            box.style.display = 'block';
          })
          .catch(function () {});
      }, 220);
    });

    document.addEventListener('click', function (ev) {
      if (!inp.parentNode.contains(ev.target)) box.style.display = 'none';
    });
  });
})();

// ===== THÔNG BÁO MUA HÀNG TINH TẾ (SOCIAL PROOF TOAST) =====
(function () {
  var pool = <?= json_encode($spProof, JSON_UNESCAPED_UNICODE) ?>;
  var card = document.getElementById('spLiveCard');
  var closeBtn = document.getElementById('spLiveClose');
  if (!card || !pool || !pool.length) return;
  if (sessionStorage.getItem('nh_hide_sp') === '1') return;

  var buyers = [
    'Minh Anh · Hà Nội', 'Hoàng Nam · TP.HCM', 'Thanh Thảo · Đà Nẵng',
    'Quốc Bảo · Hải Phòng', 'Khánh Linh · Sơn Tây', 'Gia Huy · Quảng Ninh'
  ];
  var times = ['2 phút trước', '5 phút trước', '9 phút trước', 'Vừa đặt xong'];

  closeBtn.addEventListener('click', function () {
    card.style.display = 'none';
    sessionStorage.setItem('nh_hide_sp', '1');
  });

  function showOne() {
    if (sessionStorage.getItem('nh_hide_sp') === '1') return;
    var p = pool[Math.floor(Math.random() * pool.length)];
    var b = buyers[Math.floor(Math.random() * buyers.length)];
    var tm = times[Math.floor(Math.random() * times.length)];
    document.getElementById('spLiveImg').src = GLOBAL_BASE + p.anh;
    document.getElementById('spLiveWho').textContent = b;
    document.getElementById('spLiveProd').textContent = p.ten;
    document.getElementById('spLiveTime').textContent = tm + ' · Chính hãng';
    document.getElementById('spLiveLink').href = GLOBAL_BASE + 'chi-tiet.php?id=' + p.id;
    card.style.display = 'block';
    requestAnimationFrame(function () { card.classList.add('show'); });
    setTimeout(function () {
      card.classList.remove('show');
      setTimeout(function () { card.style.display = 'none'; }, 350);
    }, 6000);
  }

  setTimeout(function () {
    showOne();
    setInterval(showOne, 32000);
  }, 11000);
})();

// ===== HIỆU ỨNG HOVER THẺ SẢN PHẨM MƯỢT MÀ (TẮT TILT 3D ĐỂ TRÁNH NHẤP NHÁY GPU KHI THUYẾT TRÌNH) =====
(function () {
  // Đã tắt perspective rotateX/rotateY theo mousemove để khung hình cố định, không bị rung/nhấp nháy khi rê chuột
})();

// Menu trên điện thoại
(function () {
  var nav = document.querySelector('.mainmenu');
  if (!nav) return;
  var btn = nav.querySelector('.menu-toggle');
  btn.addEventListener('click', function () { nav.classList.toggle('open'); });
  nav.querySelectorAll('.has-dropdown > a').forEach(function (a) {
    a.addEventListener('click', function (ev) {
      if (window.innerWidth <= 800) {
        var li = a.parentNode;
        if (!li.classList.contains('open')) { ev.preventDefault(); li.classList.add('open'); }
      }
    });
  });
})();

// Nút cuộn lên đầu trang & Quick View Modal
(function () {
  var topBtn = document.getElementById('btnBackTop');
  if (topBtn) {
    window.addEventListener('scroll', function () {
      topBtn.style.display = window.scrollY > 360 ? 'flex' : 'none';
    });
    topBtn.addEventListener('click', function () {
      window.scrollTo({ top: 0, behavior: 'smooth' });
    });
  }

  var modal = document.getElementById('qvModal');
  var closeBtn = document.getElementById('qvClose');
  if (!modal) return;

  function closeQv() { modal.style.display = 'none'; }
  if (closeBtn) closeBtn.addEventListener('click', closeQv);
  modal.addEventListener('click', function (e) { if (e.target === modal) closeQv(); });

  document.addEventListener('click', function (e) {
    var btn = e.target.closest ? e.target.closest('.qv-trigger') : null;
    if (!btn) return;
    e.preventDefault();
    var id = btn.getAttribute('data-id');
    var anh = btn.getAttribute('data-anh');
    var ton = parseInt(btn.getAttribute('data-ton') || '0', 10);

    document.getElementById('qvImgBox').innerHTML = '<img src="' + anh + '" alt="">';
    document.getElementById('qvBrand').textContent = btn.getAttribute('data-th') || '';
    document.getElementById('qvTitle').textContent = btn.getAttribute('data-ten') || '';
    document.getElementById('qvPrice').textContent = btn.getAttribute('data-gia') || '';
    document.getElementById('qvMeta').textContent = (btn.getAttribute('data-dt') || '') + 'ml · ' + (btn.getAttribute('data-huong') || '');
    document.getElementById('qvDesc').textContent = btn.getAttribute('data-mota') || '';

    var dau = btn.getAttribute('data-dau'), giua = btn.getAttribute('data-giua'), cuoi = btn.getAttribute('data-cuoi');
    var notesEl = document.getElementById('qvNotes');
    notesEl.innerHTML = '';
    if (dau || giua || cuoi) {
      notesEl.innerHTML =
        (dau ? '<div><b>Hương đầu:</b> ' + dau + '</div>' : '') +
        (giua ? '<div><b>Hương giữa:</b> ' + giua + '</div>' : '') +
        (cuoi ? '<div><b>Hương cuối:</b> ' + cuoi + '</div>' : '');
    }

    document.getElementById('qvIdInput').value = id;
    document.getElementById('qvDetailLink').href = 'chi-tiet.php?id=' + id;
    var addBtn = document.getElementById('qvAddBtn');
    addBtn.disabled = ton <= 0;
    addBtn.textContent = ton > 0 ? 'Thêm vào giỏ' : 'Hết hàng';
    modal.style.display = 'flex';
  });
})();

// Khung Chatbot Tư vấn Nước hoa Cao Cấp (Dùng ảnh Studio thay Emoji)
(function () {
  var widget = document.getElementById('chatbotWidget');
  var btnToggle = document.getElementById('btnToggleBot');
  var btnClose = document.getElementById('btnCloseBot');
  var btnReset = document.getElementById('btnResetBot');
  var btnExpand = document.getElementById('btnExpandBot');
  var btnTts = document.getElementById('btnTtsBot');
  var btnVoice = document.getElementById('btnVoiceBot');
  var msgBox = document.getElementById('cbMessages');
  var form = document.getElementById('cbForm');
  var input = document.getElementById('cbInput');
  if (!widget || !btnToggle || !msgBox || !form) return;

  var STORAGE_KEY = 'nuochoa_chat_v5';
  var CSRF = GLOBAL_CSRF;
  var BASE = GLOBAL_BASE;
  var ttsEnabled = false;

  if (btnTts && window.speechSynthesis) {
    btnTts.addEventListener('click', function () {
      ttsEnabled = !ttsEnabled;
      btnTts.textContent = ttsEnabled ? '🔊' : '🔇';
      if (!ttsEnabled) window.speechSynthesis.cancel();
    });
  } else if (btnTts) {
    btnTts.style.display = 'none';
  }

  function speakBotReply(rawText) {
    if (!ttsEnabled || !window.speechSynthesis) return;
    try {
      window.speechSynthesis.cancel();
      var clean = rawText.replace(/[*`_#•1️⃣2️⃣🎯✨🌸💎⚖️🛍️🎟📦🚚🛡️📍🔥👑💡🎁✅📞]/g, '').replace(/\s+/g, ' ').trim();
      var ut = new SpeechSynthesisUtterance(clean);
      ut.lang = 'vi-VN';
      ut.rate = 1.05;
      window.speechSynthesis.speak(ut);
    } catch (e) {}
  }

  if (btnExpand) {
    btnExpand.addEventListener('click', function () {
      widget.classList.toggle('cb-expanded');
      btnExpand.textContent = widget.classList.contains('cb-expanded') ? '⤡' : '⤢';
    });
  }

  // Hỗ trợ nhập bằng giọng nói tiếng Việt (Chrome / Edge / Cốc Cốc)
  var SpeechRec = window.SpeechRecognition || window.webkitSpeechRecognition;
  if (SpeechRec && btnVoice) {
    btnVoice.style.display = 'inline-flex';
    var rec = new SpeechRec();
    rec.lang = 'vi-VN';
    rec.interimResults = false;
    var listening = false;
    btnVoice.addEventListener('click', function () {
      if (listening) { rec.stop(); return; }
      try { rec.start(); } catch (e) {}
    });
    rec.onstart = function () { listening = true; btnVoice.classList.add('recording'); input.placeholder = 'Đang nghe giọng nói của bạn...'; };
    rec.onend = function () { listening = false; btnVoice.classList.remove('recording'); input.placeholder = 'Hỏi tên hãng, mùi hương, ngân sách, đơn hàng...'; };
    rec.onresult = function (ev) {
      var transcript = ev.results && ev.results[0] && ev.results[0][0] ? ev.results[0][0].transcript : '';
      if (transcript) sendQuery(transcript);
    };
  }

  var TASKS_MENU = [
    { img: 'assets/lux/note_wood.jpg', title: 'Tư vấn 3 Bước', sub: 'Chấm % hợp gu', q: '🎯 Tư vấn nhanh 3 bước' },
    { img: 'assets/lux/note_floral.jpg', title: 'Top Bán Chạy', sub: 'Được yêu thích nhất', q: 'Top bán chạy nhất' },
    { img: 'assets/lux/svc_giftbox.jpg', title: 'Quà Tặng & Mã', sub: 'Voucher + Hộp quà', q: 'Cho mình xin mã giảm giá đang có' },
    { img: 'assets/lux/svc_authentic.jpg', title: 'Tra cứu Đơn', sub: 'Trạng thái giao', q: 'Kiểm tra đơn hàng của tôi' },
    { img: 'assets/lux/svc_shipping.jpg', title: 'Để lại SĐT', sub: 'Chuyên viên gọi lại', q: 'Gọi lại tư vấn cho tôi' }
  ];

  function formatBotText(txt) {
    var safe = txt.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
    safe = safe.replace(/\*\*(.+?)\*\*/g, '<b>$1</b>');
    safe = safe.replace(/\*(.+?)\*/g, '<em>$1</em>');
    safe = safe.replace(/`(.+?)`/g, '<button type="button" class="cb-code-copy" data-copy="$1">$1 · Chép</button>');
    return safe.replace(/\n/g, '<br>');
  }

  function renderTaskMenuCard() {
    var box = document.createElement('div');
    box.className = 'cb-menu-card';
    var title = document.createElement('div');
    title.className = 'cb-menu-heading';
    title.textContent = 'Danh mục tư vấn nhanh';
    box.appendChild(title);

    var grid = document.createElement('div');
    grid.className = 'cb-task-grid';
    TASKS_MENU.forEach(function (t) {
      var btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'cb-task-btn';
      btn.innerHTML =
        '<span class="cb-task-ico"><img src="' + BASE + t.img + '" alt=""></span>' +
        '<span class="cb-task-txt"><strong>' + t.title + '</strong><small>' + t.sub + '</small></span>';
      btn.addEventListener('click', function () { sendQuery(t.q); });
      grid.appendChild(btn);
    });
    box.appendChild(grid);

    var quizLink = document.createElement('a');
    quizLink.className = 'cb-quiz-cta';
    quizLink.href = BASE + 'trac-nghiem.php';
    quizLink.innerHTML = 'Mở Trắc nghiệm 6 bộ câu hỏi chọn mùi hương &rarr;';
    box.appendChild(quizLink);

    msgBox.appendChild(box);
  }

  function appendMessage(role, text, products, save, suggestions) {
    // Xóa gợi ý nối tiếp cũ để chỉ giữ gợi ý ở tin nhắn mới nhất
    if (role === 'bot') {
      msgBox.querySelectorAll('.cb-followup-row').forEach(function (el) { el.remove(); });
    }

    var wrap = document.createElement('div');
    wrap.className = 'cb-msg ' + (role === 'user' ? 'cb-user' : 'cb-bot');

    var bubble = document.createElement('div');
    bubble.className = 'cb-bubble';
    bubble.innerHTML = role === 'user'
      ? text.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
      : formatBotText(text);
    wrap.appendChild(bubble);

    if (products && products.length) {
      var pList = document.createElement('div');
      pList.className = 'cb-prod-list';
      products.forEach(function (p) {
        var card = document.createElement('div');
        card.className = 'cb-prod-card';
        var imgSrc = p.anh ? (BASE + p.anh) : (BASE + 'assets/lux/concierge_avatar.jpg');
        var saleTag = (p.giam_pt > 0) ? ('<span class="cb-sale-pill">-' + p.giam_pt + '%</span>') : '';
        var matchTag = (p.hop_gu > 0) ? ('<span class="cb-match-pill">' + p.hop_gu + '% hợp gu</span>') : '';
        var starTxt = (p.diem > 0) ? (' · ★ ' + p.diem) : '';
        var chietTxt = p.gia_chiet_10 ? ('<div class="cb-chiet-hint">Chiết 10ml: <b>' + p.gia_chiet_10 + '</b></div>') : '';
        var oldPriceHtml = p.gia_cu_fmt ? (' <span class="cb-old-p">' + p.gia_cu_fmt + '</span>') : '';
        var decantBtnHtml = p.gia_chiet_10
          ? ('<button type="button" class="cb-pbtn-decant" data-pid="' + p.id + '" data-size="10" title="Thêm bản Chiết 10ml vào giỏ">+ Chiết 10ml</button>')
          : '';

        card.innerHTML =
          '<a href="' + BASE + p.url + '" class="cb-prod-thumb">' + saleTag + '<img src="' + imgSrc + '" alt=""></a>' +
          '<div class="cb-prod-info">' +
            '<div class="cb-prod-toprow"><a class="cb-prod-name" href="' + BASE + p.url + '"></a>' + matchTag + '</div>' +
            '<small class="cb-prod-meta"></small>' +
            chietTxt +
            '<div class="cb-prod-bottom">' +
              '<span class="cb-prod-price">' + p.gia_fmt + oldPriceHtml + '</span>' +
              '<div class="cb-prod-btns">' +
                decantBtnHtml +
                '<button type="button" class="cb-pbtn-add" data-pid="' + p.id + '" data-size="0">+ Fullbox</button>' +
              '</div>' +
            '</div>' +
          '</div>';
        card.querySelector('.cb-prod-name').textContent = p.ten;
        card.querySelector('.cb-prod-meta').textContent = p.thuong_hieu + ' · ' + p.dung_tich + starTxt;
        pList.appendChild(card);
      });
      wrap.appendChild(pList);
    }

    if (role === 'bot' && suggestions && suggestions.length) {
      var sugRow = document.createElement('div');
      sugRow.className = 'cb-followup-row';
      suggestions.forEach(function (sq) {
        var b = document.createElement('button');
        b.type = 'button';
        b.className = 'cb-followup-btn';
        b.textContent = sq;
        b.addEventListener('click', function () { sendQuery(sq); });
        sugRow.appendChild(b);
      });
      wrap.appendChild(sugRow);
    }

    msgBox.appendChild(wrap);
    msgBox.scrollTop = msgBox.scrollHeight;

    if (save !== false) {
      try {
        var hist = JSON.parse(sessionStorage.getItem(STORAGE_KEY) || '[]');
        hist.push({ role: role, text: text, products: products || [], suggestions: suggestions || [] });
        if (hist.length > 24) hist = hist.slice(-24);
        sessionStorage.setItem(STORAGE_KEY, JSON.stringify(hist));
      } catch (e) {}
    }
  }

  function initHistory(forceReset) {
    if (forceReset) {
      try { sessionStorage.removeItem(STORAGE_KEY); } catch (e) {}
      var rfd = new FormData();
      rfd.append('csrf', CSRF);
      rfd.append('reset', '1');
      fetch(BASE + 'chatbot-api.php', { method: 'POST', body: rfd, credentials: 'same-origin' }).catch(function(){});
    }
    msgBox.innerHTML = '';
    var hist = [];
    try { hist = JSON.parse(sessionStorage.getItem(STORAGE_KEY) || '[]'); } catch (e) {}
    if (!hist.length) {
      appendMessage(
        'bot',
        'Xin chào quý khách đến với **<?= e(TEN_SHOP) ?>**.\nChọn nhanh chủ đề bên dưới hoặc nhắn trực tiếp (VD: *tặng bạn gái dưới 3 triệu*, *Dior Sauvage giá bao nhiêu*):',
        [],
        true,
        []
      );
      renderTaskMenuCard();
    } else {
      hist.forEach(function (m, idx) {
        appendMessage(m.role, m.text, m.products, false, idx === hist.length - 1 ? (m.suggestions || []) : []);
        if (idx === 0) renderTaskMenuCard();
      });
    }
    msgBox.scrollTop = msgBox.scrollHeight;
  }

  function sendQuery(q) {
    q = (q || '').trim();
    if (!q) return;
    appendMessage('user', q, [], true, []);
    input.value = '';

    var typing = document.createElement('div');
    typing.className = 'cb-msg cb-bot cb-typing';
    typing.innerHTML = '<div class="cb-bubble"><span class="cb-dots"><i></i><i></i><i></i></span> Đang phân tích mùi hương...</div>';
    msgBox.appendChild(typing);
    msgBox.scrollTop = msgBox.scrollHeight;

    var fd = new FormData();
    fd.append('csrf', CSRF);
    fd.append('msg', q);
    var curPidMatch = window.location.search.match(/[?&]id=(\d+)/);
    if (curPidMatch && window.location.pathname.indexOf('chi-tiet.php') !== -1) {
      fd.append('context_pid', curPidMatch[1]);
    }

    fetch(BASE + 'chatbot-api.php', { method: 'POST', body: fd, credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        typing.remove();
        var rep = d.reply || 'Đã ghi nhận yêu cầu của bạn.';
        appendMessage('bot', rep, d.products || [], true, d.suggestions || []);
        speakBotReply(rep);
      })
      .catch(function () {
        typing.remove();
        appendMessage('bot', 'Kết nối gián đoạn, vui lòng gọi Hotline **<?= e(SDT) ?>**.', [], false, []);
      });
  }

  msgBox.addEventListener('click', function (ev) {
    var copyBtn = ev.target.closest ? ev.target.closest('.cb-code-copy') : null;
    if (copyBtn) {
      var code = copyBtn.getAttribute('data-copy');
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(code).then(function () {
          copyBtn.textContent = 'Đã chép ' + code;
          hienToast('Đã sao chép mã: ' + code, 'ok', true);
        });
      }
      return;
    }

    var addBtn = ev.target.closest ? ev.target.closest('.cb-pbtn-add, .cb-pbtn-decant') : null;
    if (addBtn) {
      var pid = addBtn.getAttribute('data-pid');
      var sz = parseInt(addBtn.getAttribute('data-size') || '0', 10);
      addBtn.disabled = true;
      var fd = new FormData();
      fd.append('csrf', CSRF);
      fd.append('action', 'add');
      fd.append('id', pid);
      if (sz > 0) fd.append('dung_tich_chon', String(sz));
      fd.append('ajax', '1');
      fetch(BASE + 'gio-hang.php', { method: 'POST', body: fd, credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (d) {
          addBtn.textContent = d.ok ? (sz === 10 ? '✓ Đã thêm 10ml' : '✓ Đã thêm') : 'Hết hàng';
          if (d.ok && window.openMiniCartDrawer) window.openMiniCartDrawer();
          if (typeof d.count === 'number') {
            document.querySelectorAll('.cart-count').forEach(function (c) { c.textContent = d.count; });
          }
        })
        .catch(function () { addBtn.disabled = false; });
    }
  });

  btnToggle.addEventListener('click', function () {
    var open = widget.style.display !== 'flex';
    widget.style.display = open ? 'flex' : 'none';
    if (open) {
      if (!msgBox.children.length) initHistory(false);
      setTimeout(function () { input.focus(); msgBox.scrollTop = msgBox.scrollHeight; }, 60);
    }
  });

  if (btnReset) btnReset.addEventListener('click', function () { initHistory(true); });
  if (btnClose) btnClose.addEventListener('click', function () { widget.style.display = 'none'; });

  form.addEventListener('submit', function (ev) {
    ev.preventDefault();
    sendQuery(input.value);
  });

  document.querySelectorAll('#cbQuickChips button').forEach(function (b) {
    b.addEventListener('click', function () {
      sendQuery(b.getAttribute('data-q'));
    });
  });
})();

// Lọc nhanh tên thương hiệu & nhóm hương ngay trong Mega-Menu
(function () {
  function bindMegaFilter(inpId, gridId, attrName) {
    var inp = document.getElementById(inpId);
    var grid = document.getElementById(gridId);
    if (!inp || !grid) return;
    inp.addEventListener('input', function () {
      var q = inp.value.trim().toLowerCase();
      grid.querySelectorAll('li').forEach(function (li) {
        var nm = li.getAttribute(attrName) || '';
        li.style.display = (!q || nm.indexOf(q) !== -1) ? '' : 'none';
      });
    });
  }
  bindMegaFilter('brandMegaFilter', 'brandMegaGrid', 'data-brand-name');
  bindMegaFilter('scentMegaFilter', 'scentMegaGrid', 'data-scent-name');
})();

// Bật / tắt hiển thị mật khẩu (dùng icon SVG thanh mảnh thay emoji)
document.querySelectorAll('.pw-toggle').forEach(function (btn) {
  btn.innerHTML = '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>';
  btn.addEventListener('click', function () {
    var inp = btn.parentNode.querySelector('input');
    if (!inp) return;
    inp.type = (inp.type === 'password') ? 'text' : 'password';
    btn.style.opacity = (inp.type === 'password') ? '0.65' : '1';
  });
});

// Chuẩn hóa toàn bộ ô chọn ngày (input[type="date"]) sang hiển thị dd/mm/yyyy (Ngày/Tháng/Năm)
(function () {
  var desc = Object.getOwnPropertyDescriptor(HTMLInputElement.prototype, 'value');
  function toVn(iso) {
    if (!iso || !/^\d{4}-\d{2}-\d{2}$/.test(iso)) return '';
    var p = iso.split('-');
    return p[2] + '/' + p[1] + '/' + p[0];
  }
  function toIso(vn) {
    var m = String(vn || '').trim().match(/^(\d{1,2})[\/\-\.](\d{1,2})[\/\-\.](\d{4})$/);
    if (!m) return '';
    var d = m[1].padStart(2, '0'), mo = m[2].padStart(2, '0'), y = m[3];
    if (parseInt(mo, 10) < 1 || parseInt(mo, 10) > 12 || parseInt(d, 10) < 1 || parseInt(d, 10) > 31) return '';
    return y + '-' + mo + '-' + d;
  }
  document.querySelectorAll('input[type="date"]').forEach(function (real) {
    if (real.dataset.vnReady === '1') return;
    real.dataset.vnReady = '1';

    var wrap = document.createElement('span');
    wrap.className = 'vn-date-wrap';
    var vis = document.createElement('input');
    vis.type = 'text';
    vis.className = (real.className ? real.className + ' ' : '') + 'vn-date-vis';
    vis.placeholder = 'dd/mm/yyyy';
    vis.maxLength = 10;
    vis.autocomplete = 'off';
    if (real.style.padding) vis.style.padding = real.style.padding;
    if (real.style.fontSize) vis.style.fontSize = real.style.fontSize;
    vis.value = toVn(real.value);

    var ico = document.createElement('span');
    ico.className = 'vn-date-ico';
    ico.textContent = '📅';

    real.parentNode.insertBefore(wrap, real);
    wrap.appendChild(vis);
    wrap.appendChild(ico);
    wrap.appendChild(real);
    real.classList.add('vn-date-native');

    real.addEventListener('change', function () { vis.value = toVn(real.value); });
    vis.addEventListener('input', function () {
      var iso = toIso(vis.value);
      if (iso) {
        desc.set.call(real, iso);
        real.dispatchEvent(new Event('change', { bubbles: true }));
      } else if (vis.value.trim() === '') {
        desc.set.call(real, '');
      }
    });
    vis.addEventListener('blur', function () {
      var iso = toIso(vis.value);
      if (iso) vis.value = toVn(iso);
      else if (vis.value.trim() !== '') vis.value = toVn(real.value);
    });
    real.addEventListener('click', function () {
      if (typeof real.showPicker === 'function') {
        try { real.showPicker(); } catch (e) {}
      }
    });
    if (desc && desc.get && desc.set) {
      Object.defineProperty(real, 'value', {
        get: function () { return desc.get.call(real); },
        set: function (v) { desc.set.call(real, v); vis.value = toVn(v); }
      });
    }
  });
})();
</script>
</body>
</html>
