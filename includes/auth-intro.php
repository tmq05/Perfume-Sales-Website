<?php
// Hiệu ứng mở màn 3D Haute Parfumerie: Chai nước hoa pha lê cổ điển bên trái,
// tay bóp nhung bên trái, phun sương & khói lụa vào giữa màn hình rồi hiện câu chữ từ làn khói.
$scriptNow = basename($_SERVER['SCRIPT_NAME'] ?? '');
$isAuthIntroPage = in_array($scriptNow, ['dang-nhap.php', 'dang-ky.php'], true);
$coLoiHoacPost = ($_SERVER['REQUEST_METHOD'] === 'POST') || !empty($loi) || (($_GET['dk'] ?? '') === 'ok') || !empty($conGiayKhoa);

$introSpeedPct = defined('TOC_DO_INTRO_AUTH') ? (int)TOC_DO_INTRO_AUTH : 100;
if (!$isAuthIntroPage || $coLoiHoacPost || $introSpeedPct <= 0) {
    return;
}
$introScale = $introSpeedPct / 100;

$isRegisterIntro = ($scriptNow === 'dang-ky.php');
$introEyebrow = $isRegisterIntro
    ? 'MAISON DE PARFUM · KHỞI ĐẦU DẤU ẤN RIÊNG'
    : 'MAISON DE PARFUM · CHÀO MỪNG TRỞ LẠI';
$introQuote = $isRegisterIntro
    ? (defined('CHU_INTRO_DANG_KY') ? CHU_INTRO_DANG_KY : '“Trước khi chọn cho mình một tuyệt tác hương thơm, hãy để chúng tôi lắng nghe câu chuyện và đánh thức dấu ấn độc bản chỉ thuộc về riêng bạn.”')
    : (defined('CHU_INTRO_DANG_NHAP') ? CHU_INTRO_DANG_NHAP : '“Mỗi mùi hương đều lưu giữ một ký ức và một cái tên không thể phai mờ. Giữa màn đêm tĩnh lặng này, làn hương cũ vẫn đang lặng lẽ chờ bạn trở về…”');
$introHint = $isRegisterIntro
    ? 'Bóp nhẹ bóng nhung để đánh thức làn hương'
    : 'Bóp nhẹ bóng nhung để mở làn hương';
$introTheme = $isRegisterIntro ? 'rose' : 'amber';
$shopLabel = mb_strimwidth(TEN_SHOP, 0, 16, '');
$shopFontSize = mb_strlen($shopLabel, 'UTF-8') > 12 ? '10.2' : '12.2';
$quoteWords = preg_split('/\s+/u', trim($introQuote));
?>
<style>
.pi-lock-scroll { overflow: hidden !important; }

.pi-overlay {
  position: fixed;
  inset: 0;
  z-index: 9999;
  background:
    radial-gradient(ellipse 68% 62% at 22% 52%, #29141a 0%, #11080b 46%, #050203 100%);
  display: flex;
  align-items: center;
  justify-content: center;
  overflow: hidden;
  transition: opacity <?= number_format(max(0.35, 1.15 * min(1, $introScale)), 2, '.', '') ?>s cubic-bezier(.22,1,.36,1), filter <?= number_format(max(0.35, 1.15 * min(1, $introScale)), 2, '.', '') ?>s ease;
  user-select: none;
  -webkit-tap-highlight-color: transparent;
}
.pi-overlay.theme-rose {
  background:
    radial-gradient(ellipse 68% 62% at 22% 52%, #2f1222 0%, #12070d 46%, #050204 100%);
}
.pi-overlay.pi-leaving {
  opacity: 0;
  filter: blur(12px);
  pointer-events: none;
}
.pi-overlay *:focus,
.pi-overlay *:focus-visible {
  outline: none !important;
  box-shadow: none;
}

/* Chùm sáng volumetric xiên từ góc trên trái xuống chai pha lê */
.pi-godray {
  position: absolute;
  top: -22%;
  left: 6%;
  width: 520px;
  height: 130vh;
  background: linear-gradient(162deg,
    rgba(255, 224, 166, 0.14) 0%,
    rgba(235, 184, 112, 0.05) 38%,
    rgba(235, 184, 112, 0.01) 66%,
    transparent 82%);
  transform: rotate(-14deg);
  filter: blur(26px);
  pointer-events: none;
  z-index: 1;
}
.pi-overlay.theme-rose .pi-godray {
  background: linear-gradient(162deg,
    rgba(252, 178, 210, 0.15) 0%,
    rgba(218, 118, 158, 0.05) 38%,
    rgba(218, 118, 158, 0.01) 66%,
    transparent 82%);
}

/* Mặt bàn đá obsidian bóng gương phía dưới chai */
.pi-table-surface {
  position: absolute;
  left: 0;
  right: 0;
  top: calc(50% + 142px);
  bottom: 0;
  background: linear-gradient(180deg,
    rgba(246, 208, 146, 0.08) 0%,
    rgba(24, 12, 16, 0.65) 14%,
    rgba(5, 2, 3, 0.96) 100%);
  border-top: 1px solid rgba(246, 208, 146, 0.16);
  pointer-events: none;
  z-index: 2;
}
.pi-overlay.theme-rose .pi-table-surface {
  background: linear-gradient(180deg,
    rgba(244, 172, 204, 0.08) 0%,
    rgba(26, 10, 18, 0.65) 14%,
    rgba(5, 2, 4, 0.96) 100%);
  border-top-color: rgba(244, 172, 204, 0.18);
}

#piSmokeCanvas {
  position: absolute;
  inset: 0;
  width: 100%;
  height: 100%;
  pointer-events: none;
  z-index: 4;
}

/* Bố cục chai nước hoa đặt bên trái, vòi phun hướng thẳng vào giữa màn hình */
.pi-stage-3d {
  position: absolute;
  left: clamp(22px, 10vw, 170px);
  top: 50%;
  transform: translateY(-50%);
  z-index: 5;
  perspective: 1300px;
  display: flex;
  flex-direction: column;
  align-items: center;
  transition: opacity 1.3s ease, transform 1.3s cubic-bezier(.22,1,.36,1), filter 1.3s ease;
}
.pi-stage-3d.pi-sprayed {
  opacity: 0.78;
  transform: translateY(-50%) translateX(-16px) scale(0.965);
}

.pi-bottle-rig {
  position: relative;
  width: 350px;
  height: 370px;
  transform-style: preserve-3d;
  transition: transform 0.24s ease-out;
  display: flex;
  align-items: center;
  justify-content: center;
}

/* Ánh sáng khúc xạ caustic trên mặt bàn gương dưới đế chai */
.pi-caustic-glow {
  position: absolute;
  bottom: 24px;
  left: 58%;
  transform: translateX(-50%) rotateX(78deg);
  width: 240px;
  height: 82px;
  border-radius: 50%;
  background: radial-gradient(circle,
    rgba(252, 212, 138, 0.44) 0%,
    rgba(218, 152, 74, 0.16) 44%,
    transparent 74%);
  filter: blur(11px);
  pointer-events: none;
  animation: piCausticBreath 4.2s ease-in-out infinite;
}
.pi-overlay.theme-rose .pi-caustic-glow {
  background: radial-gradient(circle,
    rgba(248, 166, 202, 0.46) 0%,
    rgba(202, 98, 140, 0.16) 44%,
    transparent 74%);
}
@keyframes piCausticBreath {
  0%, 100% { opacity: 0.78; transform: translateX(-50%) rotateX(78deg) scale(1); }
  50% { opacity: 1; transform: translateX(-50%) rotateX(78deg) scale(1.07); }
}

.pi-bottle-svg {
  width: 340px;
  height: 365px;
  filter: drop-shadow(0 30px 48px rgba(0, 0, 0, 0.9));
  overflow: visible;
}

/* Tay bóp nhung bên trái — mượt, đàn hồi, không khung vuông trắng */
.pi-bulb-hit {
  cursor: pointer;
  outline: none !important;
  -webkit-tap-highlight-color: transparent;
  transform-box: fill-box;
  transform-origin: 84% 38%;
  transition: transform 0.22s cubic-bezier(.22,1.25,.36,1), filter 0.3s ease;
}
.pi-bulb-hit:hover {
  filter: brightness(1.18) drop-shadow(0 0 22px rgba(248, 206, 136, 0.6));
}
.pi-bulb-hit.pi-squeezing {
  transform: scale(0.79, 0.89) rotate(8deg);
}
.pi-tassel-group {
  transform-box: fill-box;
  transform-origin: 50% 0%;
  transition: transform 0.55s cubic-bezier(.22,1.4,.36,1);
}
.pi-bulb-hit.pi-squeezing .pi-tassel-group {
  transform: rotate(-16deg);
}

.pi-bulb-ring {
  fill: none;
  stroke: rgba(250, 216, 156, 0.52);
  stroke-width: 1.3;
  transform-box: fill-box;
  transform-origin: center;
  animation: piPulseRing 2.5s ease-out infinite;
  pointer-events: none;
}
.pi-bulb-ring-2 {
  animation-delay: 1.25s;
}
.pi-overlay.theme-rose .pi-bulb-ring {
  stroke: rgba(248, 176, 206, 0.58);
}
@keyframes piPulseRing {
  0% { transform: scale(0.92); opacity: 0.78; }
  80% { transform: scale(1.48); opacity: 0; }
  100% { transform: scale(1.48); opacity: 0; }
}

/* Ánh sóng nhẹ trên mặt tinh chất trong chai */
.pi-liquid-shimmer {
  animation: piLiquidGlow 3.6s ease-in-out infinite;
}
@keyframes piLiquidGlow {
  0%, 100% { opacity: 0.34; }
  50% { opacity: 0.62; }
}

/* Nút gợi ý bên dưới chai */
.pi-hint-box {
  margin-top: 4px;
  text-align: center;
  transition: opacity 0.6s ease, transform 0.6s ease;
}
.pi-hint-box.pi-hide {
  opacity: 0;
  transform: translateY(10px);
  pointer-events: none;
}
.pi-hint-brand {
  font-family: 'Playfair Display', Georgia, serif;
  font-size: 11px;
  letter-spacing: 0.34em;
  text-transform: uppercase;
  color: rgba(242, 214, 172, 0.62);
  margin-bottom: 10px;
}
.pi-hint-btn {
  background: linear-gradient(135deg, rgba(255, 240, 214, 0.08), rgba(235, 192, 126, 0.03));
  border: 1px solid rgba(240, 200, 138, 0.38);
  color: #f9e8ce;
  padding: 10px 22px;
  border-radius: 999px;
  font-size: 13px;
  letter-spacing: 0.04em;
  cursor: pointer;
  transition: all 0.3s ease;
  backdrop-filter: blur(8px);
}
.pi-overlay.theme-rose .pi-hint-btn {
  border-color: rgba(244, 172, 200, 0.44);
  color: #fdeaf1;
}
.pi-hint-btn:hover {
  background: rgba(240, 200, 138, 0.16);
  transform: translateY(-1.5px);
  box-shadow: 0 0 28px rgba(240, 200, 138, 0.25);
}

/* Câu chữ hiện lên từng chữ từ trong làn khói giữa màn hình */
.pi-quote-wrap {
  position: absolute;
  left: 58%;
  top: 48%;
  transform: translate(-50%, -50%);
  z-index: 6;
  width: min(740px, 58vw);
  padding: 0 28px;
  text-align: center;
  pointer-events: none;
}
.pi-quote-crest {
  font-size: 15px;
  color: rgba(246, 206, 142, 0.88);
  margin-bottom: 10px;
  opacity: 0;
  transform: scale(0.7);
  transition: opacity 0.9s ease, transform 0.9s cubic-bezier(.22,1,.36,1);
}
.pi-overlay.theme-rose .pi-quote-crest { color: rgba(248, 178, 208, 0.9); }
.pi-quote-wrap.pi-show .pi-quote-crest {
  opacity: 1;
  transform: scale(1);
}

.pi-quote-eyebrow {
  font-family: 'Cormorant Garamond', 'Playfair Display', Georgia, serif;
  font-size: 13px;
  font-weight: 600;
  letter-spacing: 0.36em;
  text-transform: uppercase;
  color: rgba(244, 206, 146, 0.88);
  margin-bottom: 18px;
  opacity: 0;
  filter: blur(8px);
  transform: translateY(8px);
  transition: opacity 1s ease 0.15s, filter 1s ease 0.15s, transform 1s ease 0.15s;
}
.pi-overlay.theme-rose .pi-quote-eyebrow { color: rgba(248, 182, 210, 0.9); }
.pi-quote-wrap.pi-show .pi-quote-eyebrow {
  opacity: 1;
  filter: blur(0);
  transform: translateY(0);
}

.pi-quote-text {
  font-family: 'Cormorant Garamond', 'Playfair Display', Georgia, serif;
  font-style: italic;
  font-weight: 500;
  font-size: clamp(27px, 3.35vw, 44px);
  line-height: 1.44;
  letter-spacing: 0.015em;
  color: #fff8ee;
  text-shadow: 0 6px 34px rgba(0, 0, 0, 0.88), 0 0 42px rgba(244, 202, 134, 0.32);
  margin: 0;
}
.pi-word {
  display: inline-block;
  margin-right: 0.22em;
  opacity: 0;
  filter: blur(12px);
  transform: translateY(12px) scale(0.96);
  transition: opacity 0.95s cubic-bezier(.22,1,.36,1), filter 0.95s ease, transform 0.95s cubic-bezier(.22,1,.36,1);
}
.pi-quote-wrap.pi-show .pi-word {
  opacity: 1;
  filter: blur(0);
  transform: translateY(0) scale(1);
}

.pi-quote-line {
  width: 0;
  height: 1px;
  margin: 26px auto 0;
  background: linear-gradient(90deg, transparent, rgba(246, 208, 146, 0.9), transparent);
  transition: width 1.3s cubic-bezier(.22,1,.36,1) 0.9s;
}
.pi-quote-wrap.pi-show .pi-quote-line {
  width: 118px;
}

.pi-quote-sub {
  margin-top: 16px;
  font-family: 'Cormorant Garamond', Georgia, serif;
  font-size: 13px;
  letter-spacing: 0.24em;
  text-transform: uppercase;
  color: rgba(255, 244, 232, 0.48);
  opacity: 0;
  transition: opacity 0.9s ease 1.3s;
}
.pi-quote-wrap.pi-show .pi-quote-sub {
  opacity: 1;
}

.pi-skip-btn {
  position: absolute;
  right: 26px;
  bottom: 22px;
  z-index: 8;
  background: rgba(255, 255, 255, 0.03);
  border: 1px solid rgba(255, 255, 255, 0.16);
  color: rgba(255, 244, 232, 0.68);
  padding: 7px 16px;
  border-radius: 999px;
  font-size: 12.5px;
  cursor: pointer;
  transition: all 0.25s ease;
  backdrop-filter: blur(6px);
}
.pi-skip-btn:hover {
  color: #fff;
  border-color: rgba(255, 255, 255, 0.42);
  background: rgba(255, 255, 255, 0.08);
}

/* Thẻ form hiện lên mượt mà sau khi màn khói tan */
body.pi-awaiting-reveal .boutique-auth-card {
  opacity: 0;
  transform: translateY(22px) scale(0.985);
}
.boutique-auth-card {
  transition: opacity 0.95s cubic-bezier(.22,1,.36,1), transform 0.95s cubic-bezier(.22,1,.36,1);
}

@media (max-width: 860px) {
  .pi-stage-3d {
    left: 50%;
    top: 47%;
    transform: translate(-50%, -50%);
  }
  .pi-stage-3d.pi-sprayed {
    opacity: 0.14;
    transform: translate(-50%, -44%) scale(0.88);
    filter: blur(5px);
  }
  .pi-quote-wrap {
    left: 50%;
    top: 50%;
    width: 90vw;
  }
}
</style>

<div id="perfumeIntroOverlay" class="pi-overlay theme-<?= e($introTheme) ?>" role="dialog" aria-label="Hiệu ứng mở hương nước hoa">
  <div class="pi-godray"></div>
  <div class="pi-table-surface"></div>
  <canvas id="piSmokeCanvas"></canvas>

  <!-- Chai pha lê cổ điển bên trái: tay bóp bên trái, vòi phun hướng sang phải vào giữa màn hình -->
  <div class="pi-stage-3d" id="piStage3D">
    <div class="pi-bottle-rig" id="piBottleRig">
      <div class="pi-caustic-glow"></div>
      <svg class="pi-bottle-svg" viewBox="0 0 340 375" xmlns="http://www.w3.org/2000/svg">
        <defs>
          <!-- Thủy tinh pha lê 3D đa lớp -->
          <linearGradient id="piGlassBody" x1="0" y1="0" x2="1" y2="1">
            <stop offset="0%" stop-color="#ffffff" stop-opacity="0.42"/>
            <stop offset="18%" stop-color="#fcecd6" stop-opacity="0.14"/>
            <stop offset="52%" stop-color="#221116" stop-opacity="0.48"/>
            <stop offset="82%" stop-color="#f6dec0" stop-opacity="0.18"/>
            <stop offset="100%" stop-color="#ffffff" stop-opacity="0.34"/>
          </linearGradient>
          <linearGradient id="piGlassRim" x1="0" y1="0" x2="1" y2="1">
            <stop offset="0%" stop-color="#fff7e8" stop-opacity="0.82"/>
            <stop offset="48%" stop-color="#d8ae6e" stop-opacity="0.34"/>
            <stop offset="100%" stop-color="#fff2d8" stop-opacity="0.72"/>
          </linearGradient>
          <!-- Tinh chất nước hoa trong suốt có chiều sâu -->
          <linearGradient id="piLiquid" x1="0.12" y1="0" x2="0.88" y2="1">
            <?php if ($isRegisterIntro): ?>
              <stop offset="0%" stop-color="#fbd0de" stop-opacity="0.88"/>
              <stop offset="42%" stop-color="#c65f80" stop-opacity="0.93"/>
              <stop offset="100%" stop-color="#4d1629" stop-opacity="0.98"/>
            <?php else: ?>
              <stop offset="0%" stop-color="#fde6b2" stop-opacity="0.90"/>
              <stop offset="42%" stop-color="#cc8634" stop-opacity="0.94"/>
              <stop offset="100%" stop-color="#4e2309" stop-opacity="0.98"/>
            <?php endif; ?>
          </linearGradient>
          <!-- Phản chiếu mờ trên mặt bàn obsidian -->
          <linearGradient id="piMirrorFade" x1="0" y1="0" x2="0" y2="1">
            <?php if ($isRegisterIntro): ?>
              <stop offset="0%" stop-color="#d67c9c" stop-opacity="0.24"/>
            <?php else: ?>
              <stop offset="0%" stop-color="#e8b86d" stop-opacity="0.24"/>
            <?php endif; ?>
            <stop offset="100%" stop-color="#000000" stop-opacity="0"/>
          </linearGradient>
          <!-- Vàng đồng chạm khắc -->
          <linearGradient id="piGoldMetal" x1="0" y1="0" x2="1" y2="0">
            <stop offset="0%" stop-color="#644116"/>
            <stop offset="24%" stop-color="#fae4b0"/>
            <stop offset="50%" stop-color="#b88438"/>
            <stop offset="78%" stop-color="#fff4d6"/>
            <stop offset="100%" stop-color="#583610"/>
          </linearGradient>
          <!-- Quả bóng bóp nhung 3D -->
          <radialGradient id="piBulbGrad" cx="34%" cy="26%" r="72%">
            <?php if ($isRegisterIntro): ?>
              <stop offset="0%" stop-color="#e87da0"/>
              <stop offset="48%" stop-color="#842446"/>
              <stop offset="100%" stop-color="#270813"/>
            <?php else: ?>
              <stop offset="0%" stop-color="#c24454"/>
              <stop offset="48%" stop-color="#681725"/>
              <stop offset="100%" stop-color="#1e050a"/>
            <?php endif; ?>
          </radialGradient>
          <linearGradient id="piSheen" x1="0" y1="0" x2="1" y2="0">
            <stop offset="0%" stop-color="#ffffff" stop-opacity="0"/>
            <stop offset="50%" stop-color="#ffffff" stop-opacity="0.48"/>
            <stop offset="100%" stop-color="#ffffff" stop-opacity="0"/>
          </linearGradient>
          <radialGradient id="piNozzleFlash" cx="50%" cy="50%" r="50%">
            <stop offset="0%" stop-color="#fff8ea" stop-opacity="0.98"/>
            <stop offset="50%" stop-color="#f6cc84" stop-opacity="0.42"/>
            <stop offset="100%" stop-color="#f6cc84" stop-opacity="0"/>
          </radialGradient>
        </defs>

        <!-- Dây lụa bện uốn mềm sang TRÁI nối cổ chai tới quả bóng bóp -->
        <path d="M162 96 C118 96, 106 126, 100 150" fill="none" stroke="url(#piGoldMetal)" stroke-width="5.8" stroke-linecap="round"/>
        <path d="M162 96 C118 96, 106 126, 100 150" fill="none" stroke="#301c0b" stroke-width="1.5" stroke-dasharray="3 4" stroke-linecap="round"/>

        <!-- TAY BÓP NHUNG BÊN TRÁI (không có khung vuông trắng) -->
        <g id="piBulbBtn" class="pi-bulb-hit" role="button" aria-label="Bóp bóng xịt nước hoa">
          <circle cx="82" cy="188" r="39" class="pi-bulb-ring"/>
          <circle cx="82" cy="188" r="39" class="pi-bulb-ring pi-bulb-ring-2"/>
          <!-- Khớp nối vàng -->
          <rect x="91" y="143" width="18" height="11" rx="3" fill="url(#piGoldMetal)" transform="rotate(-16 100 148)"/>
          <!-- Bóng bóp nhung phồng 3D -->
          <ellipse cx="82" cy="188" rx="33" ry="40" fill="url(#piBulbGrad)" transform="rotate(14 82 188)"/>
          <!-- Các đường múi nhung 3D -->
          <path d="M101 165 C93 182, 90 200, 92 219" fill="none" stroke="rgba(255,224,224,0.18)" stroke-width="1.3"/>
          <path d="M82 151 C76 175, 75 200, 78 224" fill="none" stroke="rgba(255,224,224,0.15)" stroke-width="1.3"/>
          <path d="M64 162 C61 182, 62 200, 67 218" fill="none" stroke="rgba(0,0,0,0.22)" stroke-width="1.3"/>
          <!-- Phản sáng bóng 3D -->
          <ellipse cx="70" cy="172" rx="7.5" ry="17" fill="rgba(255,238,238,0.26)" transform="rotate(18 70 172)"/>
          <!-- Tua rua vàng đung đưa nhẹ khi bóp -->
          <g class="pi-tassel-group">
            <circle cx="70" cy="224" r="4.5" fill="url(#piGoldMetal)"/>
            <path d="M70 226 L63 249 M73 227 L71 252 M66 225 L56 246 M76 226 L78 248" stroke="url(#piGoldMetal)" stroke-width="1.9" stroke-linecap="round"/>
          </g>
        </g>

        <!-- Phản chiếu ngược mờ ảo trên mặt bàn đá bóng phía dưới chai -->
        <path d="M134 322 L266 322 L276 364 L124 364 Z" fill="url(#piMirrorFade)"/>

        <!-- Đế pha lê dày cắt vát nhiều tầng -->
        <path d="M118 296 L282 296 L268 322 L132 322 Z" fill="rgba(255,246,230,0.18)" stroke="url(#piGlassRim)" stroke-width="1.4"/>
        <path d="M136 312 L264 312" stroke="rgba(255,244,218,0.34)" stroke-width="1.1"/>
        <path d="M144 302 L256 302" stroke="rgba(255,255,255,0.20)" stroke-width="0.9"/>

        <!-- Thân chai pha lê cắt giác Art-Deco bo vai sang trọng -->
        <path d="M142 134 L258 134 Q274 146 284 166 L280 296 L120 296 L116 166 Q126 146 142 134 Z" fill="url(#piGlassBody)" stroke="url(#piGlassRim)" stroke-width="1.6"/>

        <!-- Tinh chất nước hoa bên trong chai -->
        <path d="M130 184 L270 184 L267 286 L133 286 Z" fill="url(#piLiquid)"/>
        <!-- Ánh sáng caustic rực nhẹ dưới đáy tinh chất -->
        <ellipse cx="200" cy="283" rx="58" ry="8" fill="rgba(255,236,188,0.34)" class="pi-liquid-shimmer"/>
        <!-- Mặt thoáng tinh chất cong 3D -->
        <ellipse cx="200" cy="184" rx="70" ry="6.5" fill="rgba(255,248,230,0.42)" class="pi-liquid-shimmer"/>

        <!-- Ống hút thủy tinh bên trong -->
        <path d="M200 128 L200 282" stroke="rgba(255,255,255,0.36)" stroke-width="2.2"/>

        <!-- Các đường cắt giác pha lê tạo khối 3D -->
        <path d="M144 135 L154 166 L151 296" fill="none" stroke="rgba(255,255,255,0.32)" stroke-width="1.2"/>
        <path d="M256 135 L246 166 L249 296" fill="none" stroke="rgba(255,255,255,0.22)" stroke-width="1.2"/>
        <path d="M126 166 L274 166" fill="none" stroke="rgba(255,255,255,0.12)" stroke-width="0.9"/>
        <rect id="piGlassSheen" x="148" y="148" width="26" height="140" rx="11" fill="url(#piSheen)" opacity="0.76"/>

        <!-- Nhãn đen viền vàng lá cổ điển -->
        <rect x="142" y="196" width="116" height="68" rx="4" fill="#140a0d" stroke="url(#piGoldMetal)" stroke-width="1.7"/>
        <rect x="146" y="200" width="108" height="60" rx="2" fill="none" stroke="rgba(246,218,162,0.44)" stroke-width="0.8"/>
        <text x="200" y="213" text-anchor="middle" font-size="7" fill="#e8c88c">✦</text>
        <text x="200" y="223" text-anchor="middle" font-family="Playfair Display, Georgia, serif" font-size="7.6" letter-spacing="2.5" fill="#e8c88c">ATELIER</text>
        <text x="200" y="239" text-anchor="middle" font-family="Playfair Display, Georgia, serif" font-style="italic" font-size="<?= $shopFontSize ?>" fill="#fff5e4"><?= e($shopLabel) ?></text>
        <text x="200" y="253" text-anchor="middle" font-size="6.5" letter-spacing="1.8" fill="rgba(232,200,140,0.78)">EXTRAIT DE PARFUM</text>

        <!-- Cổ chai chạm rãnh dọc cổ điển -->
        <rect x="174" y="108" width="52" height="26" rx="4" fill="url(#piGoldMetal)"/>
        <line x1="174" y1="115" x2="226" y2="115" stroke="rgba(58,32,8,0.45)" stroke-width="1.1"/>
        <line x1="174" y1="126" x2="226" y2="126" stroke="rgba(58,32,8,0.45)" stroke-width="1.1"/>
        <line x1="184" y1="115" x2="184" y2="126" stroke="rgba(58,32,8,0.32)" stroke-width="1"/>
        <line x1="194" y1="115" x2="194" y2="126" stroke="rgba(58,32,8,0.32)" stroke-width="1"/>
        <line x1="206" y1="115" x2="206" y2="126" stroke="rgba(58,32,8,0.32)" stroke-width="1"/>
        <line x1="216" y1="115" x2="216" y2="126" stroke="rgba(58,32,8,0.32)" stroke-width="1"/>

        <!-- Đầu vòi phun hướng sang PHẢI thẳng vào giữa màn hình -->
        <rect x="188" y="88" width="24" height="20" rx="3" fill="url(#piGoldMetal)"/>
        <rect x="160" y="92" width="28" height="8" rx="3" fill="url(#piGoldMetal)"/>
        <path d="M212 94 L250 88.5 L250 99.5 L212 102 Z" fill="url(#piGoldMetal)"/>
        <circle id="piNozzleTip" cx="251" cy="94" r="3.2" fill="#fff2d4"/>
        <circle id="piNozzleGlow" cx="251" cy="94" r="28" fill="url(#piNozzleFlash)" opacity="0"/>
      </svg>
    </div>

    <div class="pi-hint-box" id="piHintBox">
      <div class="pi-hint-brand"><?= e(TEN_SHOP) ?> · HAUTE PARFUMERIE</div>
      <button type="button" class="pi-hint-btn" id="piHintTrigger">✨ <?= e($introHint) ?></button>
    </div>
  </div>

  <!-- Câu chữ hiện lên từng chữ từ trong làn khói giữa màn hình -->
  <div class="pi-quote-wrap" id="piQuoteWrap">
    <div class="pi-quote-crest">✦</div>
    <div class="pi-quote-eyebrow"><?= e($introEyebrow) ?></div>
    <p class="pi-quote-text">
      <?php foreach ($quoteWords as $wIdx => $wText): ?>
        <span class="pi-word" style="transition-delay:<?= number_format((0.18 + $wIdx * 0.085) * $introScale, 3, '.', '') ?>s"><?= e($wText) ?></span>
      <?php endforeach; ?>
    </p>
    <div class="pi-quote-line"></div>
    <div class="pi-quote-sub">Chạm bất kỳ đâu để tiếp tục</div>
  </div>

  <button type="button" class="pi-skip-btn" id="piSkipBtn">Bỏ qua hiệu ứng &rarr;</button>
</div>

<script>
(function () {
  var overlay = document.getElementById('perfumeIntroOverlay');
  if (!overlay) return;

  document.body.classList.add('pi-lock-scroll', 'pi-awaiting-reveal');

  var rig = document.getElementById('piBottleRig');
  var sheen = document.getElementById('piGlassSheen');
  var bulbBtn = document.getElementById('piBulbBtn');
  var nozzleGlow = document.getElementById('piNozzleGlow');
  var hintTrigger = document.getElementById('piHintTrigger');
  var hintBox = document.getElementById('piHintBox');
  var stage3D = document.getElementById('piStage3D');
  var quoteWrap = document.getElementById('piQuoteWrap');
  var skipBtn = document.getElementById('piSkipBtn');
  var canvas = document.getElementById('piSmokeCanvas');
  var ctx = canvas.getContext('2d');

  var isRose = overlay.classList.contains('theme-rose');
  var sprayed = false;
  var closed = false;
  var rafId = null;
  var tick = 0;
  var particles = [];
  var ribbons = [];
  var ambientBokeh = [];
  var coneFlash = { active: false, ox: 0, oy: 0, alpha: 0, len: 0 };

  function resizeCanvas() {
    canvas.width = window.innerWidth;
    canvas.height = window.innerHeight;
  }
  resizeCanvas();
  window.addEventListener('resize', resizeCanvas);

  // Hạt bokeh ánh kim trôi rất chậm trong màn tối
  for (var a = 0; a < 38; a++) {
    ambientBokeh.push({
      x: Math.random() * canvas.width,
      y: Math.random() * canvas.height,
      r: 0.7 + Math.random() * 2.2,
      vx: (Math.random() - 0.5) * 0.14,
      vy: -0.06 - Math.random() * 0.2,
      phase: Math.random() * Math.PI * 2,
      baseAlpha: 0.08 + Math.random() * 0.28
    });
  }

  // Nghiêng chai pha lê 3D mềm mại theo con trỏ chuột
  overlay.addEventListener('mousemove', function (e) {
    if (sprayed || !rig) return;
    var rx = (e.clientX / window.innerWidth - 0.32) * 18;
    var ry = (0.5 - e.clientY / window.innerHeight) * 14;
    rig.style.transform = 'rotateY(' + rx.toFixed(1) + 'deg) rotateX(' + ry.toFixed(1) + 'deg)';
    if (sheen) {
      var sx = 148 + (e.clientX / window.innerWidth - 0.32) * 46;
      sheen.setAttribute('x', sx.toFixed(1));
    }
  });

  // Tiếng xịt nước hoa êm mịn bằng Web Audio API
  function playMistSound() {
    try {
      var AudioCtx = window.AudioContext || window.webkitAudioContext;
      if (!AudioCtx) return;
      var actx = new AudioCtx();
      var dur = 0.56;
      var buf = actx.createBuffer(1, actx.sampleRate * dur, actx.sampleRate);
      var data = buf.getChannelData(0);
      for (var i = 0; i < data.length; i++) {
        var env = Math.sin((i / data.length) * Math.PI);
        data[i] = (Math.random() * 2 - 1) * env * 0.22;
      }
      var src = actx.createBufferSource();
      src.buffer = buf;
      var filter = actx.createBiquadFilter();
      filter.type = 'bandpass';
      filter.frequency.value = 3800;
      filter.Q.value = 0.75;
      var gain = actx.createGain();
      gain.gain.setValueAtTime(0.008, actx.currentTime);
      gain.gain.exponentialRampToValueAtTime(0.24, actx.currentTime + 0.05);
      gain.gain.exponentialRampToValueAtTime(0.001, actx.currentTime + dur);
      src.connect(filter);
      filter.connect(gain);
      gain.connect(actx.destination);
      src.start();
    } catch (e) {}
  }

  function spawnSprayToCenter() {
    var nozzleEl = document.getElementById('piNozzleTip');
    var rect = nozzleEl ? nozzleEl.getBoundingClientRect() : { left: canvas.width * 0.28, top: canvas.height * 0.40 };
    var ox = rect.left + 4;
    var oy = rect.top + 2;
    var targetX = canvas.width * 0.57;
    var targetY = canvas.height * 0.48;
    var distX = Math.max(200, targetX - ox);

    // Chùm sáng sương hình quạt ở đầu vòi phun
    coneFlash = { active: true, ox: ox, oy: oy, alpha: 0.42, len: distX * 0.72 };

    // 1. Sương phun siêu mịn (micro-droplets) bắn từ đầu vòi thành hình quạt
    for (var d = 0; d < 110; d++) {
      var angle = (Math.random() - 0.5) * 0.52;
      var speed = (distX / 36) * (0.35 + Math.random() * 1.15);
      particles.push({
        type: 'droplet',
        x: ox,
        y: oy + (Math.random() - 0.5) * 3,
        vx: Math.cos(angle) * speed,
        vy: Math.sin(angle) * speed * 0.85 - 0.15,
        r: 0.8 + Math.random() * 2.1,
        alpha: 0.55 + Math.random() * 0.4,
        decay: 0.009 + Math.random() * 0.009,
        twinkle: Math.random() * Math.PI * 2
      });
    }

    // 2. Các đám sương khói mịn tỏa dần từ vòi sang giữa màn hình
    for (var m = 0; m < 64; m++) {
      var spread = (Math.random() - 0.5) * 0.62;
      var spd = (distX / 54) * (0.42 + Math.random() * 0.92);
      particles.push({
        type: 'mist',
        x: ox + Math.random() * 14,
        y: oy + (Math.random() - 0.5) * 8,
        vx: Math.cos(spread) * spd,
        vy: Math.sin(spread) * spd * 0.8 - 0.28,
        r: 10 + Math.random() * 20,
        grow: 0.85 + Math.random() * 1.15,
        alpha: 0.18 + Math.random() * 0.18,
        decay: 0.0016 + Math.random() * 0.0016,
        wobble: Math.random() * Math.PI * 2,
        wobbleSpeed: 0.02 + Math.random() * 0.024
      });
    }

    // 3. Những sợi khói lụa mảnh & mềm uốn sóng bay ngang vào tâm câu chữ
    for (var r = 0; r < 9; r++) {
      ribbons.push({
        ox: ox,
        oy: oy + (r - 4) * 5,
        targetLen: distX * (0.85 + Math.random() * 0.65),
        dy: (targetY - oy) + (r - 4) * 26,
        phase: r * 0.85,
        speed: 0.02 + r * 0.0022,
        amp: 16 + r * 6,
        width: 5 + (r % 3) * 6,
        alpha: 0.22,
        progress: 0
      });
    }

    // 4. Làn sương mờ ôm lấy vùng chữ ở giữa màn hình
    setTimeout(function () {
      if (closed) return;
      for (var c = 0; c < 34; c++) {
        particles.push({
          type: 'mist',
          x: targetX + (Math.random() - 0.5) * 380,
          y: targetY + (Math.random() - 0.5) * 150,
          vx: 0.18 + Math.random() * 0.45,
          vy: -0.15 - Math.random() * 0.32,
          r: 36 + Math.random() * 52,
          grow: 0.42 + Math.random() * 0.55,
          alpha: 0.11 + Math.random() * 0.11,
          decay: 0.001 + Math.random() * 0.001,
          wobble: Math.random() * Math.PI * 2,
          wobbleSpeed: 0.015 + Math.random() * 0.018
        });
      }
    }, 240);
  }

  function drawFrame() {
    if (closed) return;
    tick += 0.03;
    ctx.clearRect(0, 0, canvas.width, canvas.height);

    // Bokeh nền lấp lánh nhẹ
    ambientBokeh.forEach(function (d) {
      d.x += d.vx;
      d.y += d.vy;
      if (d.y < -12) { d.y = canvas.height + 12; d.x = Math.random() * canvas.width; }
      var aNow = d.baseAlpha * (0.65 + 0.35 * Math.sin(tick + d.phase));
      ctx.beginPath();
      ctx.arc(d.x, d.y, d.r, 0, Math.PI * 2);
      ctx.fillStyle = isRose ? 'rgba(248,194,218,' + aNow.toFixed(3) + ')' : 'rgba(250,222,170,' + aNow.toFixed(3) + ')';
      ctx.fill();
    });

    // Luồng sáng sương hình quạt thoáng qua từ vòi phun
    if (coneFlash.active && coneFlash.alpha > 0.005) {
      ctx.save();
      var cg = ctx.createLinearGradient(coneFlash.ox, coneFlash.oy, coneFlash.ox + coneFlash.len, coneFlash.oy);
      if (isRose) {
        cg.addColorStop(0, 'rgba(255, 224, 238, ' + coneFlash.alpha.toFixed(3) + ')');
        cg.addColorStop(0.5, 'rgba(232, 148, 184, ' + (coneFlash.alpha * 0.35).toFixed(3) + ')');
        cg.addColorStop(1, 'rgba(232, 148, 184, 0)');
      } else {
        cg.addColorStop(0, 'rgba(255, 244, 218, ' + coneFlash.alpha.toFixed(3) + ')');
        cg.addColorStop(0.5, 'rgba(238, 192, 122, ' + (coneFlash.alpha * 0.35).toFixed(3) + ')');
        cg.addColorStop(1, 'rgba(238, 192, 122, 0)');
      }
      ctx.fillStyle = cg;
      ctx.filter = 'blur(12px)';
      ctx.beginPath();
      ctx.moveTo(coneFlash.ox, coneFlash.oy);
      ctx.lineTo(coneFlash.ox + coneFlash.len, coneFlash.oy - 115);
      ctx.lineTo(coneFlash.ox + coneFlash.len, coneFlash.oy + 125);
      ctx.closePath();
      ctx.fill();
      ctx.restore();
      coneFlash.alpha *= 0.94;
    }

    // Dải khói lụa mềm uốn lượn
    ctx.save();
    ctx.globalCompositeOperation = 'screen';
    ribbons.forEach(function (rb) {
      rb.progress = Math.min(1.3, rb.progress + rb.speed);
      if (rb.progress > 0.65) rb.alpha = Math.max(0, rb.alpha - 0.0014);
      if (rb.alpha <= 0.004) return;

      ctx.save();
      ctx.beginPath();
      var steps = 36;
      var curLen = rb.targetLen * Math.min(1, rb.progress);
      for (var k = 0; k <= steps; k++) {
        var t = k / steps;
        var px = rb.ox + t * curLen;
        var py = rb.oy + t * rb.dy + Math.sin(t * 5.6 + rb.phase + rb.progress * 3.0) * rb.amp * t;
        if (k === 0) ctx.moveTo(px, py);
        else ctx.lineTo(px, py);
      }
      ctx.strokeStyle = isRose
        ? 'rgba(246, 186, 212, ' + rb.alpha.toFixed(3) + ')'
        : 'rgba(250, 220, 170, ' + rb.alpha.toFixed(3) + ')';
      ctx.lineWidth = rb.width + rb.progress * 20;
      ctx.lineCap = 'round';
      ctx.filter = 'blur(15px)';
      ctx.stroke();
      ctx.restore();
    });

    // Hạt sương khói & hạt tinh dầu lấp lánh
    for (var i = particles.length - 1; i >= 0; i--) {
      var p = particles[i];
      if (p.type === 'mist') {
        p.wobble += p.wobbleSpeed;
        p.vx *= 0.974;
        p.vy = p.vy * 0.976 - 0.01;
        p.x += p.vx + Math.cos(p.wobble) * 0.42;
        p.y += p.vy + Math.sin(p.wobble) * 0.42;
        p.r += p.grow;
        p.alpha -= p.decay;
        if (p.alpha <= 0) { particles.splice(i, 1); continue; }

        var grad = ctx.createRadialGradient(p.x, p.y, 0, p.x, p.y, p.r);
        if (isRose) {
          grad.addColorStop(0, 'rgba(252, 214, 230, ' + (p.alpha * 0.8) + ')');
          grad.addColorStop(0.52, 'rgba(204, 118, 154, ' + (p.alpha * 0.3) + ')');
          grad.addColorStop(1, 'rgba(204, 118, 154, 0)');
        } else {
          grad.addColorStop(0, 'rgba(255, 236, 196, ' + (p.alpha * 0.8) + ')');
          grad.addColorStop(0.52, 'rgba(218, 160, 88, ' + (p.alpha * 0.28) + ')');
          grad.addColorStop(1, 'rgba(218, 160, 88, 0)');
        }
        ctx.fillStyle = grad;
        ctx.beginPath();
        ctx.arc(p.x, p.y, p.r, 0, Math.PI * 2);
        ctx.fill();
      } else {
        p.vx *= 0.964;
        p.vy = p.vy * 0.966 - 0.06;
        p.x += p.vx;
        p.y += p.vy;
        p.alpha -= p.decay;
        if (p.alpha <= 0) { particles.splice(i, 1); continue; }
        var tw = 0.65 + 0.35 * Math.sin(tick * 3 + p.twinkle);
        ctx.beginPath();
        ctx.arc(p.x, p.y, p.r, 0, Math.PI * 2);
        ctx.fillStyle = isRose
          ? 'rgba(255, 224, 238, ' + (p.alpha * tw).toFixed(3) + ')'
          : 'rgba(255, 242, 206, ' + (p.alpha * tw).toFixed(3) + ')';
        ctx.fill();
      }
    }
    ctx.restore();

    rafId = requestAnimationFrame(drawFrame);
  }
  rafId = requestAnimationFrame(drawFrame);

  function finishIntro() {
    if (closed) return;
    closed = true;
    overlay.classList.add('pi-leaving');
    document.body.classList.remove('pi-lock-scroll', 'pi-awaiting-reveal');
    setTimeout(function () {
      if (rafId) cancelAnimationFrame(rafId);
      if (overlay.parentNode) overlay.parentNode.removeChild(overlay);
      var firstInp = document.querySelector('.auth-form input[autofocus], .auth-form input[type="email"], .auth-form input[type="text"]');
      if (firstInp) firstInp.focus();
    }, 1050);
  }

  function triggerSpray() {
    if (sprayed) return;
    sprayed = true;

    // 1. Bóp quả bóng nhung bên trái + tua rua đung đưa + lóe sáng đầu vòi
    if (bulbBtn) {
      bulbBtn.classList.add('pi-squeezing');
      setTimeout(function () { bulbBtn.classList.remove('pi-squeezing'); }, 280);
    }
    if (nozzleGlow) {
      nozzleGlow.style.transition = 'opacity 0.16s ease';
      nozzleGlow.style.opacity = '1';
      setTimeout(function () { nozzleGlow.style.opacity = '0'; }, 340);
    }
    if (hintBox) hintBox.classList.add('pi-hide');

    playMistSound();
    spawnSprayToCenter();

    var introScale = <?= number_format($introScale, 2, '.', '') ?>;
    // 2. Chai pha lê lùi nhẹ tạo chiều sâu
    setTimeout(function () {
      if (stage3D) stage3D.classList.add('pi-sprayed');
    }, Math.round(300 * introScale));

    // 3. Từng chữ tan sương hiện ra giữa làn khói ở trung tâm màn hình
    setTimeout(function () {
      if (quoteWrap) quoteWrap.classList.add('pi-show');
    }, Math.round(520 * introScale));

    // 4. Cho phép click để vào form sớm sau khi chữ hiện, hoặc tự động mở form
    setTimeout(function () {
      overlay.addEventListener('click', finishIntro, { once: true });
    }, Math.round(1300 * introScale));

    setTimeout(finishIntro, Math.round(7400 * introScale));
  }

  if (bulbBtn) bulbBtn.addEventListener('click', triggerSpray);
  if (hintTrigger) hintTrigger.addEventListener('click', triggerSpray);
  if (skipBtn) {
    skipBtn.addEventListener('click', function (e) {
      e.stopPropagation();
      finishIntro();
    });
  }
})();
</script>
