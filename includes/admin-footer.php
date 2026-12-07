</main>
<div class="admin-foot">Khu vực quản trị - <?= e(TEN_SHOP) ?></div>
<script>
// Chèn token chống CSRF vào mọi form POST
document.querySelectorAll('form[method="post"]').forEach(function (f) {
  var i = document.createElement('input');
  i.type = 'hidden'; i.name = 'csrf'; i.value = '<?= e(csrfToken()) ?>';
  f.appendChild(i);
});

document.querySelectorAll('.pw-toggle').forEach(function (btn) {
  btn.addEventListener('click', function () {
    var inp = btn.parentNode.querySelector('input');
    if (!inp) return;
    inp.type = (inp.type === 'password') ? 'text' : 'password';
    btn.textContent = (inp.type === 'password') ? '👁' : '🙈';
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
    var cs = window.getComputedStyle(real);
    if (cs.width && cs.width !== 'auto' && real.style.width === '100%') {
      wrap.style.width = '100%';
    } else if (real.closest('.cf-grid-2') || real.closest('.admin-panel:not(.chart-filter-row) form') && !real.style.width) {
      if (!real.closest('.chart-filter-row') && !real.closest('.order-filter-bar') && !real.id.match(/inpTuNgay|inpDenNgay/i)) {
        wrap.style.width = '100%';
      }
    }
    if (real.style.marginBottom) wrap.style.marginBottom = real.style.marginBottom;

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

    real.addEventListener('change', function () {
      vis.value = toVn(real.value);
    });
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
      if (iso) {
        vis.value = toVn(iso);
      } else if (vis.value.trim() !== '') {
        vis.value = toVn(real.value);
      }
    });
    real.addEventListener('click', function () {
      if (typeof real.showPicker === 'function') {
        try { real.showPicker(); } catch (e) {}
      }
    });

    if (desc && desc.get && desc.set) {
      Object.defineProperty(real, 'value', {
        get: function () { return desc.get.call(real); },
        set: function (v) {
          desc.set.call(real, v);
          vis.value = toVn(v);
        }
      });
    }
  });
})();
</script>
</body>
</html>
