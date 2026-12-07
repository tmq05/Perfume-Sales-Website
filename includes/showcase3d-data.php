<?php
function getShowcase3DThemes() {
    return [
        'oud' => [
            'label' => 'Vàng Hổ Phách (Golden Oud)',
            'bg' => 'radial-gradient(circle at 52% 46%, rgba(212, 132, 42, 0.34) 0%, rgba(68, 34, 16, 0.78) 44%, #120906 96%)',
            'accent' => '#e8a849',
            'glow' => 'rgba(232, 168, 73, 0.42)',
        ],
        'rose' => [
            'label' => 'Hồng Nhung (Velvet Rose)',
            'bg' => 'radial-gradient(circle at 52% 46%, rgba(214, 108, 134, 0.34) 0%, rgba(72, 24, 38, 0.80) 45%, #14080d 96%)',
            'accent' => '#f0a3b8',
            'glow' => 'rgba(240, 163, 184, 0.40)',
        ],
        'ocean' => [
            'label' => 'Xanh Đại Dương (Ocean Blue)',
            'bg' => 'radial-gradient(circle at 52% 46%, rgba(68, 142, 206, 0.34) 0%, rgba(18, 40, 68, 0.82) 45%, #070e18 96%)',
            'accent' => '#7ec3ff',
            'glow' => 'rgba(126, 195, 255, 0.38)',
        ],
        'cognac' => [
            'label' => 'Nâu Rượu Cognac (Spiced Cognac)',
            'bg' => 'radial-gradient(circle at 52% 46%, rgba(198, 92, 52, 0.35) 0%, rgba(68, 22, 16, 0.82) 45%, #130706 96%)',
            'accent' => '#f09c67',
            'glow' => 'rgba(240, 156, 103, 0.40)',
        ],
        'forest' => [
            'label' => 'Xanh Rừng Già (Wild Forest)',
            'bg' => 'radial-gradient(circle at 52% 46%, rgba(92, 158, 112, 0.30) 0%, rgba(22, 48, 34, 0.82) 45%, #08110c 96%)',
            'accent' => '#95d5a6',
            'glow' => 'rgba(149, 213, 166, 0.36)',
        ],
        'midnight' => [
            'label' => 'Tím Màn Đêm (Midnight Elixir)',
            'bg' => 'radial-gradient(circle at 52% 46%, rgba(146, 118, 204, 0.28) 0%, rgba(32, 24, 54, 0.84) 45%, #090710 96%)',
            'accent' => '#cbb6ff',
            'glow' => 'rgba(203, 182, 255, 0.36)',
        ],
    ];
}

function getDefaultShowcase3DSlides() {
    $themes = getShowcase3DThemes();
    return [
        [
            'code' => '01',
            'active' => 1,
            'product_id' => 0,
            'tag' => 'FRAGRANCE 01 — WOODY AMBER',
            'short' => 'Golden Oud',
            'title' => 'Golden Oud',
            'wm' => 'GOLDEN OUD',
            'slogan' => 'Quyền lực trong từng giọt hương.',
            'desc' => 'Nhựa hổ phách óng ánh như than hồng rực ấm, trái tim trầm hương khói quyện cùng gỗ đàn hương kem mịn. Đậm sâu, uy quyền và vượt thời gian.',
            'triad' => 'AMBER · OUD · SANDALWOOD',
            'top' => 'Hổ Phách & Bạch Đậu Khấu',
            'heart' => 'Trầm Hương (Oud) Quý Hiếm',
            'base' => 'Gỗ Đàn Hương & Đậu Tonka',
            'bottle' => 'assets/lux/cut_tomford.png',
            'brand_q' => 'Tom Ford',
            'kw' => 'Oud',
            'theme' => 'oud',
            'bg' => $themes['oud']['bg'],
            'accent' => $themes['oud']['accent'],
            'glow' => $themes['oud']['glow'],
            'tilt' => -8,
        ],
        [
            'code' => '02',
            'active' => 1,
            'product_id' => 0,
            'tag' => 'FRAGRANCE 02 — VELVET ROSE',
            'short' => 'Velvet Rose',
            'title' => 'Velvet Rose',
            'wm' => 'VELVET ROSE',
            'slogan' => 'Kiêu sa tựa cánh hồng nhung sương sớm.',
            'desc' => 'Vải thiều mọng nước mở lối cho đóa hồng Damask Thổ Nhĩ Kỳ bung nở trên nền gỗ Cashmeran và xạ hương trắng mịn như lụa.',
            'triad' => 'LYCHEE · DAMASK ROSE · CASHMERAN',
            'top' => 'Quả Vải, Đại Hoàng & Bergamot',
            'heart' => 'Hoa Hồng Damask & Mẫu Đơn',
            'base' => 'Xạ Hương Trắng & Gỗ Cashmeran',
            'bottle' => 'assets/lux/cut_delina.png',
            'brand_q' => 'Parfums de Marly',
            'kw' => 'Delina',
            'theme' => 'rose',
            'bg' => $themes['rose']['bg'],
            'accent' => $themes['rose']['accent'],
            'glow' => $themes['rose']['glow'],
            'tilt' => -7,
        ],
        [
            'code' => '03',
            'active' => 1,
            'product_id' => 0,
            'tag' => 'FRAGRANCE 03 — SAPPHIRE CITRUS',
            'short' => 'Ocean Blue',
            'title' => 'Ocean Blue',
            'wm' => 'OCEAN BLUE',
            'slogan' => 'Phóng khoáng như đại dương xanh thẳm.',
            'desc' => 'Tia sáng bưởi hồng và cam Bergamot sắc lạnh chạm vào cỏ hương bài, bách xù và long diên hương vương giả đầy cuốn hút.',
            'triad' => 'BERGAMOT · JUNIPER · AMBERGRIS',
            'top' => 'Bưởi Hồng & Cam Bergamot',
            'heart' => 'Lá Bạc Hà, Bách Xù & Phong Lữ',
            'base' => 'Long Diên Hương, Tuyết Tùng & Vani',
            'bottle' => 'assets/lux/cut_eros.png',
            'brand_q' => 'Versace',
            'kw' => 'Eros',
            'theme' => 'ocean',
            'bg' => $themes['ocean']['bg'],
            'accent' => $themes['ocean']['accent'],
            'glow' => $themes['ocean']['glow'],
            'tilt' => -8,
        ],
        [
            'code' => '04',
            'active' => 1,
            'product_id' => 0,
            'tag' => 'FRAGRANCE 04 — SPICED COGNAC',
            'short' => 'Cognac Silk',
            'title' => 'Cognac Silk',
            'wm' => 'COGNAC SILK',
            'slogan' => 'Men say ngọt ấm của đêm tiệc hoàng gia.',
            'desc' => 'Hương rượu Cognac ủ thùng gỗ sồi hòa quyện quế ấm, kẹo hạt dẻ praline và vani Madagascar tạo nên sức hút mê hoặc khó cưỡng.',
            'triad' => 'COGNAC · CINNAMON · VANILLA',
            'top' => 'Tinh Chất Cognac & Cam Đắng',
            'heart' => 'Quế Ceylon, Gỗ Sồi & Đậu Tonka',
            'base' => 'Praline, Vani & Gỗ Đàn Hương',
            'bottle' => 'assets/lux/cut_kilian.png',
            'brand_q' => 'By Kilian',
            'kw' => 'Kilian',
            'theme' => 'cognac',
            'bg' => $themes['cognac']['bg'],
            'accent' => $themes['cognac']['accent'],
            'glow' => $themes['cognac']['glow'],
            'tilt' => -7,
        ],
        [
            'code' => '05',
            'active' => 1,
            'product_id' => 0,
            'tag' => 'FRAGRANCE 05 — WILD BOTANICAL',
            'short' => 'Wild Forest',
            'title' => 'Wild Forest',
            'wm' => 'WILD FOREST',
            'slogan' => 'Hơi thở nguyên bản của rừng già sương phủ.',
            'desc' => 'Sự giao thoa độc bản giữa lá vả xanh, trà đen hun khói, gỗ tuyết tùng Atlas và rêu sồi ẩm mượt đầy chất nghệ sĩ.',
            'triad' => 'FIG LEAF · CEDARWOOD · VETIVER',
            'top' => 'Lá Vả Xanh & Cam Bergamot',
            'heart' => 'Trà Đen, Hoa Diên Vĩ & Tuyết Tùng',
            'base' => 'Cỏ Hương Bài & Rêu Sồi Rừng',
            'bottle' => 'assets/lux/cut_unisex.png',
            'brand_q' => 'Le Labo',
            'kw' => 'Le Labo',
            'theme' => 'forest',
            'bg' => $themes['forest']['bg'],
            'accent' => $themes['forest']['accent'],
            'glow' => $themes['forest']['glow'],
            'tilt' => -8,
        ],
        [
            'code' => '06',
            'active' => 1,
            'product_id' => 0,
            'tag' => 'FRAGRANCE 06 — NOIR ELIXIR',
            'short' => 'Midnight',
            'title' => 'Midnight',
            'wm' => 'MIDNIGHT',
            'slogan' => 'Bí ẩn màn đêm, lịch lãm tuyệt đối.',
            'desc' => 'Tiêu đen Tứ Xuyên bùng nổ cùng oải hương Pháp, nhũ hương và hổ phách xám tạo nên vầng hào quang nam tính đầy uy lực.',
            'triad' => 'BLACK PEPPER · LAVENDER · AMBROXAN',
            'top' => 'Chanh Vàng, Bạc Hà & Oải Hương',
            'heart' => 'Nhũ Hương, Hoa Nhài & Gỗ Tuyết Tùng',
            'base' => 'Long Diên Hương, Đậu Tonka & Xạ Hương',
            'bottle' => 'assets/lux/cut_roja.png',
            'brand_q' => 'Roja Parfums',
            'kw' => 'Scandal',
            'theme' => 'midnight',
            'bg' => $themes['midnight']['bg'],
            'accent' => $themes['midnight']['accent'],
            'glow' => $themes['midnight']['glow'],
            'tilt' => -8,
        ],
    ];
}

function getShowcase3DConfig() {
    $defaults = getDefaultShowcase3DSlides();
    $themes = getShowcase3DThemes();
    $cfgFile = __DIR__ . '/../config/showcase3d.json';
    $enabled = 1;
    $savedSlides = [];

    if (file_exists($cfgFile)) {
        $raw = json_decode((string)file_get_contents($cfgFile), true);
        if (is_array($raw)) {
            $enabled = isset($raw['enabled']) ? (int)$raw['enabled'] : 1;
            $savedSlides = is_array($raw['slides'] ?? null) ? $raw['slides'] : [];
        }
    }

    $slides = [];
    foreach ($defaults as $idx => $def) {
        $ov = is_array($savedSlides[$idx] ?? null) ? $savedSlides[$idx] : [];
        $merged = array_merge($def, $ov);
        $thKey = $merged['theme'] ?? $def['theme'];
        if (isset($themes[$thKey])) {
            $merged['bg'] = $themes[$thKey]['bg'];
            $merged['accent'] = $themes[$thKey]['accent'];
            $merged['glow'] = $themes[$thKey]['glow'];
        }
        $merged['active'] = isset($merged['active']) ? (int)$merged['active'] : 1;
        $merged['product_id'] = (int)($merged['product_id'] ?? 0);
        $slides[] = $merged;
    }

    return ['enabled' => $enabled, 'slides' => $slides];
}
