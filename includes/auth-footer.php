</main>
<footer class="store-auth-footbar">
  &copy; <?= date('Y') ?> <b><?= e(TEN_SHOP) ?></b> &middot; Cam kết chính hãng 100% &middot; Đổi trả <?= (int)SO_NGAY_DOI_TRA ?> ngày
</footer>

<script>
// Tự động gắn CSRF cho mọi biểu mẫu POST trên trang Auth
(function () {
  var token = <?= json_encode(csrfToken()) ?>;
  document.querySelectorAll('form[method="post"], form[method="POST"]').forEach(function (f) {
    if (!f.querySelector('input[name="csrf"]')) {
      var inp = document.createElement('input');
      inp.type = 'hidden';
      inp.name = 'csrf';
      inp.value = token;
      f.appendChild(inp);
    }
  });
})();

// Nút Ẩn / Hiện mật khẩu
document.querySelectorAll('.pw-toggle').forEach(function (btn) {
  btn.addEventListener('click', function () {
    var inp = btn.parentNode.querySelector('input');
    if (!inp) return;
    inp.type = (inp.type === 'password') ? 'text' : 'password';
    btn.textContent = (inp.type === 'password') ? '👁' : '🙈';
  });
});

// Sao chép nhanh mã voucher chào mừng
document.querySelectorAll('.bvl-voucher-btn').forEach(function (btn) {
  btn.addEventListener('click', function () {
    var code = btn.getAttribute('data-code') || 'CHAOBAN10';
    if (navigator.clipboard) navigator.clipboard.writeText(code);
    var old = btn.innerHTML;
    btn.innerHTML = '✓ Đã chép mã ' + code + '!';
    setTimeout(function () { btn.innerHTML = old; }, 2200);
  });
});

// Ghi nhớ email đăng nhập tiện lợi
(function () {
  var loginForm = document.getElementById('storeLoginForm');
  var emailInp = document.getElementById('loginEmailInp');
  var remChk = document.getElementById('rememberEmailChk');
  if (!loginForm || !emailInp || !remChk) return;
  try {
    var saved = localStorage.getItem('nh_saved_email');
    if (saved && !emailInp.value) {
      emailInp.value = saved;
      remChk.checked = true;
    }
    loginForm.addEventListener('submit', function () {
      if (remChk.checked && emailInp.value.trim()) {
        localStorage.setItem('nh_saved_email', emailInp.value.trim());
      } else {
        localStorage.removeItem('nh_saved_email');
      }
    });
  } catch (e) {}
})();

// Đo độ mạnh mật khẩu & kiểm tra khớp mật khẩu theo thời gian thực
(function () {
  var pwMain = document.querySelector('[data-pw-meter]');
  var fill = document.getElementById('pwMeterFill');
  var txt = document.getElementById('pwMeterText');
  var pwConfirm = document.querySelector('[data-pw-confirm]');
  var matchTxt = document.getElementById('pwMatchText');

  function updateStrength() {
    if (!pwMain || !fill || !txt) return;
    var v = pwMain.value;
    if (!v) {
      fill.style.width = '0%';
      txt.textContent = 'Nhập tối thiểu 6 ký tự (kết hợp chữ hoa, số để bảo mật cao hơn)';
      txt.style.color = '#8a6f72';
      return;
    }
    var score = 0;
    if (v.length >= 6) score++;
    if (v.length >= 9) score++;
    if (/[A-Z]/.test(v) && /[a-z]/.test(v)) score++;
    if (/[0-9]/.test(v) || /[^A-Za-z0-9]/.test(v)) score++;

    if (v.length < 6) {
      fill.style.width = '25%';
      fill.style.background = '#d9534f';
      txt.textContent = '⚠ Mật khẩu còn ngắn (cần từ 6 ký tự)';
      txt.style.color = '#c9302c';
    } else if (score <= 2) {
      fill.style.width = '60%';
      fill.style.background = '#e09b2d';
      txt.textContent = '✓ Độ mạnh: Khá (hợp lệ)';
      txt.style.color = '#b37400';
    } else {
      fill.style.width = '100%';
      fill.style.background = '#2e9e5b';
      txt.textContent = '✦ Độ mạnh: Rất an toàn';
      txt.style.color = '#1e7e34';
    }
  }

  function updateMatch() {
    if (!pwMain || !pwConfirm || !matchTxt) return;
    if (!pwConfirm.value) {
      matchTxt.textContent = '';
      return;
    }
    if (pwMain.value === pwConfirm.value) {
      matchTxt.textContent = '✓ Mật khẩu xác nhận đã khớp';
      matchTxt.style.color = '#1e7e34';
    } else {
      matchTxt.textContent = '✕ Mật khẩu nhập lại chưa khớp';
      matchTxt.style.color = '#c9302c';
    }
  }

  if (pwMain) pwMain.addEventListener('input', function () { updateStrength(); updateMatch(); });
  if (pwConfirm) pwConfirm.addEventListener('input', updateMatch);
})();
</script>
</body>
</html>
