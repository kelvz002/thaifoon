<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$pageKey = 'about';
$pageTitle = 'About ThaiFoon by Warinda';
$pageDescription = 'Discover the story, authentic flavors, Noodle Bar experience, and warm Thai hospitality behind ThaiFoon.';
$language = currentLanguage();
$isArabic = $language === 'ar';

$sections = [];
$sectionRecords = [];
$featuresBySection = [];

try {
    $sectionStatement = database()->prepare('SELECT * FROM page_sections WHERE page_key = :page_key ORDER BY sort_order ASC, id ASC');
    $sectionStatement->execute(['page_key' => $pageKey]);
    foreach ($sectionStatement->fetchAll() as $section) {
        $key = (string) ($section['section_key'] ?? '');
        if ($key === '' || isset($sectionRecords[$key])) {
            continue;
        }
        $sectionRecords[$key] = $section;
        if (($section['status'] ?? 'active') === 'active') {
            $sections[$key] = $section;
        }
    }

    $featureStatement = database()->prepare(
        'SELECT * FROM section_feature_items
         WHERE page_key = :page_key AND status = :status
         ORDER BY sort_order ASC, id ASC'
    );
    $featureStatement->execute(['page_key' => $pageKey, 'status' => 'active']);
    foreach ($featureStatement->fetchAll() as $item) {
        $featuresBySection[(string) $item['section_key']][] = $item;
    }
} catch (Throwable $exception) {
    error_log('About page content could not be loaded: ' . $exception->getMessage());
}

$sectionIsVisible = static function (string $key) use ($sectionRecords): bool {
    return !isset($sectionRecords[$key]) || ($sectionRecords[$key]['status'] ?? 'active') === 'active';
};

$sectionText = static function (string $key, string $field, string $fallback) use ($sections, $isArabic): string {
    $localizedField = preg_replace('/_(en|ar)$/', '_' . ($isArabic ? 'ar' : 'en'), $field) ?: $field;
    $value = trim((string) ($sections[$key][$localizedField] ?? ''));
    if ($value === '' && $localizedField !== $field) {
        $value = trim((string) ($sections[$key][$field] ?? ''));
    }
    return $value !== '' ? $value : $fallback;
};

$itemText = static function (array $item, string $base, string $fallback) use ($isArabic): string {
    $field = $base . ($isArabic ? '_ar' : '_en');
    $fallbackField = $base . ($isArabic ? '_en' : '_ar');
    $value = trim((string) ($item[$field] ?? ''));
    if ($value === '') {
        $value = trim((string) ($item[$fallbackField] ?? ''));
    }
    return $value !== '' ? $value : $fallback;
};

$safeSectionLink = static function (string $key, string $fallback) use ($sections): string {
    $link = trim((string) ($sections[$key]['button_link'] ?? ''));
    if ($link === '') {
        $link = $fallback;
    }
    return safe_href($link, $fallback);
};

$mediaFromSection = static function (string $key, array $fields) use ($sections): string {
    foreach ($fields as $field) {
        $value = trim((string) ($sections[$key][$field] ?? ''));
        if ($value !== '') {
            return $value;
        }
    }
    return '';
};

$sectionAlt = static function (string $key, string $fallback) use ($sections, $isArabic): string {
    $field = $isArabic ? 'image_alt_ar' : 'image_alt_en';
    $value = trim((string) ($sections[$key][$field] ?? ''));
    if ($value === '') {
        $value = trim((string) ($sections[$key]['image_alt_en'] ?? ''));
    }
    return $value !== '' ? $value : $fallback;
};

$sectionPicture = static function (string $key, string $class, string $fallbackLabel) use ($mediaFromSection, $sectionAlt): string {
    $desktop = $mediaFromSection($key, ['desktop_image', 'image', 'background_image']);
    $mobile = $mediaFromSection($key, ['mobile_image', 'image_mobile', 'mobile_background_image']);
    if ($desktop === '') {
        return '<div class="' . e($class . ' about-image-fallback') . '" aria-hidden="true"><span>TF</span></div>';
    }

    $html = '<picture>';
    if ($mobile !== '') {
        $html .= '<source media="(max-width: 767px)" srcset="' . e(media_url($mobile)) . '">';
    }
    $html .= '<img src="' . e(media_url($desktop)) . '" alt="' . e($sectionAlt($key, $fallbackLabel)) . '" class="' . e($class) . '" loading="lazy">';
    $html .= '</picture>';
    return $html;
};

$renderFeatureIcon = static function (array $item, string $class, string $fallback) use ($itemText): string {
    $sizeOverrides = [
        'icon_size_desktop' => (string) ($item['icon_size_desktop'] ?? ''),
        'icon_size_tablet' => (string) ($item['icon_size_tablet'] ?? ''),
        'icon_size_mobile' => (string) ($item['icon_size_mobile'] ?? ''),
    ];
    $iconImage = trim((string) ($item['icon_image'] ?? ''));
    if ($iconImage !== '') {
        $style = getResponsiveIconStyle($sizeOverrides['icon_size_desktop'], $sizeOverrides['icon_size_tablet'], $sizeOverrides['icon_size_mobile']);
        return '<img src="' . e(media_url($iconImage)) . '" alt="' . e($itemText($item, 'title', '')) . '" class="' . e('dynamic-icon ' . $class) . '"' . ($style !== '' ? ' style="' . e($style) . '"' : '') . ' loading="lazy">';
    }
    $iconId = (int) ($item['icon_id'] ?? 0);
    if ($iconId > 0) {
        return renderIcon(getIconById($iconId), $class, $fallback, $sizeOverrides);
    }
    return $fallback;
};

$fallbackFeatures = [
    'food_philosophy' => [
        ['Fresh Ingredients', 'مكونات طازجة', 'We use the finest, quality ingredients every day.', 'نستخدم أجود المكونات الطازجة كل يوم.', '🌿'],
        ['Authentic Flavors', 'نكهات أصيلة', 'Bringing you the true taste of Thai cuisine.', 'نقدم لك المذاق الحقيقي للمطبخ التايلاندي.', '♨'],
        ['Customizable', 'قابل للتخصيص', 'Build your bowl your way with our Noodle Bar.', 'حضّر طبقك على طريقتك مع بار النودلز.', '◈'],
        ['Made with Love', 'مصنوع بحب', 'Every dish is crafted with passion and warm hospitality.', 'كل طبق يُحضّر بشغف وضيافة دافئة.', '♡'],
    ],
    'noodle_bar' => [
        ['Choose Your Noodle', 'اختر النودلز', 'Rice noodles, egg noodles, glass noodles, and more.', 'نودلز الأرز أو البيض أو الزجاج والمزيد.', '1'],
        ['Choose Your Protein', 'اختر البروتين', 'Shrimp, chicken, beef, tofu, and more.', 'روبيان، دجاج، لحم، توفو والمزيد.', '2'],
        ['Choose Sauce or Soup', 'اختر الصلصة أو الشوربة', 'Pad Thai, Tom Yum, green curry, and more.', 'باد تاي، توم يام، كاري أخضر والمزيد.', '3'],
        ['Choose Spice Level', 'اختر مستوى الحرارة', 'Mild, medium, hot, or Thai hot.', 'خفيف، متوسط، حار أو حار تايلاندي.', '4'],
    ],
    'hospitality' => [
        ['Quality You Can Taste', 'جودة يمكنك تذوقها', 'Freshly prepared Thai comfort food with care.', 'طعام تايلاندي طازج يُحضّر بعناية.', '♨'],
        ['Hygienic & Safe', 'نظيف وآمن', 'Clean kitchens, trusted ingredients, and careful service.', 'مطابخ نظيفة ومكونات موثوقة وخدمة دقيقة.', '♢'],
        ['Fast & Friendly Service', 'خدمة سريعة وودودة', 'Warm hospitality served quickly and with a smile.', 'ضيافة دافئة تُقدم بسرعة وابتسامة.', '☺'],
    ],
    'inside_thaifoon' => [
        ['Comfortable Spaces', 'مساحات مريحة', 'Warm interiors made for easy Thai dining.', 'مساحات دافئة لتجربة طعام تايلاندية مريحة.', 'TF'],
        ['Fast & Friendly Service', 'خدمة سريعة وودودة', 'A team ready to welcome you.', 'فريق جاهز للترحيب بك.', 'TF'],
        ['Freshly Made Dishes', 'أطباق طازجة', 'Fresh noodles, bold sauces, and vibrant Thai flavors.', 'نودلز طازجة وصلصات غنية ونكهات تايلاندية نابضة.', 'TF'],
        ['Our Happy Team', 'فريقنا السعيد', 'Friendly people behind every ThaiFoon experience.', 'فريق ودود وراء كل تجربة في تايفون.', 'TF'],
    ],
    'stats' => [
        ['10+', '+10', 'Branches Across Qatar', 'فروع في قطر', '⌂'],
        ['100K+', '+100 ألف', 'Happy Customers', 'عملاء سعداء', '☺'],
        ['200+', '+200', 'Delicious Dishes', 'طبق لذيذ', '♨'],
        ['5+', '+5', 'Years of Experience', 'سنوات خبرة', '♡'],
    ],
];

$featuresFor = static function (string $sectionKey) use ($featuresBySection, $fallbackFeatures, $isArabic): array {
    if (!empty($featuresBySection[$sectionKey])) {
        return $featuresBySection[$sectionKey];
    }
    return array_map(static fn(array $row): array => [
        'title_en' => $row[0],
        'title_ar' => $row[1],
        'description_en' => $row[2],
        'description_ar' => $row[3],
        'fallback_icon' => $row[4],
    ], $fallbackFeatures[$sectionKey] ?? []);
};

$heroTitleFallback = $isArabic ? 'عن تايفون' : 'About Us';
$heroSubtitleFallback = $isArabic ? 'نجلب نكهات تايلاند الأصيلة إليك' : 'Bringing Thailand’s Authentic Flavors to You';
$heroBodyFallback = $isArabic
    ? 'تايفون من واريندا وجهتك للأطباق التايلاندية الطازجة والغنية بالنكهات والقابلة للتخصيص.'
    : 'ThaiFoon by Warinda is your go-to destination for fresh, flavorful, and customizable Thai cuisine.';
$orderUrl = getOrderNowLink();

require __DIR__ . '/includes/header.php';
?>
<main class="about-page">
    <?php if ($sectionIsVisible('hero')): ?>
        <section class="about-hero about-section"<?= cms_section_attrs($sections['hero'] ?? null) ?>>
            <div class="about-hero-copy">
                <h1><?= e($sectionText('hero', 'title_en', $heroTitleFallback)) ?></h1>
                <div class="about-lotus-divider" aria-hidden="true"><span></span><b>♧</b><span></span></div>
                <h2><?= e($sectionText('hero', 'subtitle_en', $heroSubtitleFallback)) ?></h2>
                <p><?= e($sectionText('hero', 'body_en', $heroBodyFallback)) ?></p>
                <a class="about-button" href="<?= e($safeSectionLink('hero', '#about-story')) ?>"><?= e($sectionText('hero', 'button_text_en', $isArabic ? 'قصتنا' : 'Our Story')) ?> <span>→</span></a>
            </div>
            <div class="about-hero-media">
                <?= $sectionPicture('hero', 'about-hero-image', $sectionText('hero', 'title_en', $heroTitleFallback)) ?>
            </div>
        </section>
    <?php endif; ?>

    <?php if ($sectionIsVisible('brand_story')): ?>
        <section class="about-story about-section" id="about-story"<?= cms_section_attrs($sections['brand_story'] ?? null) ?>>
            <div class="container about-story-card">
                <div class="about-story-image"><?= $sectionPicture('brand_story', 'about-story-photo', $sectionText('brand_story', 'title_en', $isArabic ? 'قصتنا' : 'Our Story')) ?></div>
                <div class="about-story-copy">
                    <span class="about-section-icon" aria-hidden="true">♧</span>
                    <h2><?= e($sectionText('brand_story', 'title_en', $isArabic ? 'قصتنا' : 'Our Story')) ?></h2>
                    <div class="about-body-copy"><?= nl2br(e($sectionText('brand_story', 'body_en', $isArabic ? 'تأسست تايفون من واريندا لتقديم مذاق الشارع التايلاندي بلمسة عصرية، من مكونات مختارة بعناية إلى نكهات جريئة وضيافة دافئة.' : "Founded by Warinda, ThaiFoon was created to share the true taste of Thai street food with a modern twist.\n\nFrom handpicked ingredients to bold flavors, every dish is made with love, care, and authentic Thai soul."))) ?></div>
                    <strong class="about-signature">Warinda</strong>
                    <small><?= $isArabic ? 'المؤسسة ورئيسة الطهاة' : 'Founder & Head Chef' ?></small>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <?php if ($sectionIsVisible('food_philosophy')): ?>
        <section class="about-feature-section about-section"<?= cms_section_attrs($sections['food_philosophy'] ?? null) ?>>
            <div class="container">
                <div class="about-section-heading">
                    <div class="about-lotus-divider" aria-hidden="true"><span></span><b>♧</b><span></span></div>
                    <h2><?= e($sectionText('food_philosophy', 'title_en', $isArabic ? 'لماذا تختار تايفون؟' : 'Why Choose ThaiFoon?')) ?></h2>
                    <p><?= e($sectionText('food_philosophy', 'body_en', $isArabic ? 'طعام تايلاندي طازج ونكهات أصيلة وتجربة مصنوعة على طريقتك.' : 'Fresh Thai food, authentic flavors, and a made-your-way experience.')) ?></p>
                </div>
                <div class="about-feature-grid">
                    <?php foreach ($featuresFor('food_philosophy') as $item): ?>
                        <article>
                            <span class="about-feature-icon" aria-hidden="true"><?= $renderFeatureIcon($item, 'about-feature-dynamic-icon', e((string) ($item['fallback_icon'] ?? '♧'))) ?></span>
                            <h3><?= e($itemText($item, 'title', 'Fresh Ingredients')) ?></h3>
                            <p><?= e($itemText($item, 'description', 'Freshly prepared every day.')) ?></p>
                        </article>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <?php if ($sectionIsVisible('promise_banner')): ?>
        <section class="about-promise about-section"<?= cms_section_attrs($sections['promise_banner'] ?? null) ?>>
            <div class="container about-promise-card">
                <div class="about-promise-image"><?= $sectionPicture('promise_banner', 'about-promise-photo', $sectionText('promise_banner', 'title_en', $isArabic ? 'وعدنا' : 'Our Promise')) ?></div>
                <div class="about-promise-copy">
                    <h2><?= e($sectionText('promise_banner', 'title_en', $isArabic ? 'وعدنا' : 'Our Promise')) ?></h2>
                    <p><?= e($sectionText('promise_banner', 'body_en', $isArabic ? 'أن نقدم طعاماً تايلاندياً لذيذاً وخدمة ممتازة وتجربة لا تُنسى في كل مرة.' : 'To deliver delicious Thai food, excellent service, and a memorable experience—every time.')) ?></p>
                    <div class="about-promise-points">
                        <?php foreach ($featuresFor('hospitality') as $item): ?>
                            <span><?= $renderFeatureIcon($item, 'about-promise-icon', e((string) ($item['fallback_icon'] ?? '♧'))) ?> <?= e($itemText($item, 'title', 'Quality')) ?></span>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <?php if ($sectionIsVisible('noodle_bar')): ?>
        <section class="about-noodle about-section"<?= cms_section_attrs($sections['noodle_bar'] ?? null) ?>>
            <div class="container">
                <div class="about-section-heading">
                    <h2><?= e($sectionText('noodle_bar', 'title_en', $isArabic ? 'تجربة بار النودلز' : 'The Noodle Bar Experience')) ?></h2>
                    <p><?= e($sectionText('noodle_bar', 'body_en', $isArabic ? 'حضّر طبقك المثالي في أربع خطوات سهلة—طازج وسريع وعلى طريقتك.' : 'Build your perfect bowl in four easy steps. Fresh, fast, and made your way.')) ?></p>
                </div>
                <div class="about-noodle-layout">
                    <div class="about-noodle-steps">
                        <?php foreach ($featuresFor('noodle_bar') as $index => $item): ?>
                            <article>
                                <b><?= e((string) ($index + 1)) ?></b>
                                <span class="about-step-icon" aria-hidden="true"><?= $renderFeatureIcon($item, 'about-step-dynamic-icon', '') ?></span>
                                <h3><?= e($itemText($item, 'title', 'Choose')) ?></h3>
                                <p><?= e($itemText($item, 'description', 'Build your bowl.')) ?></p>
                            </article>
                        <?php endforeach; ?>
                    </div>
                    <div class="about-noodle-image"><?= $sectionPicture('noodle_bar', 'about-noodle-photo', $sectionText('noodle_bar', 'title_en', 'Noodle Bar')) ?></div>
                </div>
                <div class="about-noodle-action">
                    <a class="about-button" href="<?= e($safeSectionLink('noodle_bar', url('noodle-bar.php'))) ?>">
                        <?= e($sectionText('noodle_bar', 'button_text_en', $isArabic ? 'حضّر طبقك' : 'Build Your Bowl')) ?> <span>→</span>
                    </a>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <?php if ($sectionIsVisible('hospitality')): ?>
        <section class="about-hospitality about-section"<?= cms_section_attrs($sections['hospitality'] ?? null) ?>>
            <div class="container about-hospitality-layout">
                <div class="about-hospitality-copy">
                    <h2><?= e($sectionText('hospitality', 'title_en', $isArabic ? 'الضيافة التايلاندية الدافئة' : 'Warm Thai Hospitality')) ?></h2>
                    <p><?= e($sectionText('hospitality', 'body_en', $isArabic ? 'نؤمن أن الضيافة هي قلب كل وجبة رائعة. فريقنا هنا ليرحب بك بابتسامة.' : 'At ThaiFoon, hospitality is at the heart of every great meal. Our team is here to welcome you with a smile.')) ?></p>
                    <blockquote>“<?= e($isArabic ? 'الطعام الجيد يجمع الناس، والخدمة الرائعة تجعل التجربة لا تُنسى.' : 'Good food brings people together. Great service makes it memorable.') ?>”</blockquote>
                </div>
                <div class="about-hospitality-image"><?= $sectionPicture('hospitality', 'about-hospitality-photo', $sectionText('hospitality', 'title_en', 'Warm Thai Hospitality')) ?></div>
            </div>
        </section>
    <?php endif; ?>

    <?php if ($sectionIsVisible('inside_thaifoon')): ?>
        <section class="about-inside about-section"<?= cms_section_attrs($sections['inside_thaifoon'] ?? null) ?>>
            <div class="container">
                <div class="about-section-heading">
                    <div class="about-lotus-divider" aria-hidden="true"><span></span><b>✦</b><span></span></div>
                    <h2><?= e($sectionText('inside_thaifoon', 'title_en', $isArabic ? 'داخل تايفون' : 'Inside ThaiFoon')) ?></h2>
                    <p><?= e($sectionText('inside_thaifoon', 'body_en', $isArabic ? 'مساحات دافئة وأطباق طازجة وفريق سعيد بخدمتك.' : 'Warm spaces, freshly made dishes, and a team happy to serve you.')) ?></p>
                </div>
                <div class="about-inside-grid">
                    <?php foreach ($featuresFor('inside_thaifoon') as $item): ?>
                        <article>
                            <div class="about-inside-image">
                                <?= $renderFeatureIcon($item, 'about-inside-photo', '<span>TF</span>') ?>
                            </div>
                            <h3><?= e($itemText($item, 'title', 'Inside ThaiFoon')) ?></h3>
                        </article>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <?php if ($sectionIsVisible('stats')): ?>
        <section class="about-stats about-section"<?= cms_section_attrs($sections['stats'] ?? null) ?>>
            <div class="container about-stats-card">
                <?php foreach ($featuresFor('stats') as $item): ?>
                    <article>
                        <span aria-hidden="true"><?= $renderFeatureIcon($item, 'about-stats-icon', e((string) ($item['fallback_icon'] ?? '✦'))) ?></span>
                        <strong><?= e($itemText($item, 'title', '10+')) ?></strong>
                        <p><?= e($itemText($item, 'description', 'Happy Customers')) ?></p>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <?php if ($sectionIsVisible('cta')): ?>
        <section class="about-cta about-section"<?= cms_section_attrs($sections['cta'] ?? null) ?>>
            <div class="container about-cta-card">
                <div>
                    <span aria-hidden="true">♨</span>
                    <div>
                        <h2><?= e($sectionText('cta', 'title_en', $isArabic ? 'هل تشتهي التايلاندي؟' : 'Craving Thai?')) ?></h2>
                        <p><?= e($sectionText('cta', 'body_en', $isArabic ? 'زر أقرب فرع أو اطلب عبر الإنترنت الآن!' : 'Visit your nearest branch or order online now!')) ?></p>
                    </div>
                </div>
                <a class="about-button about-order-button" href="<?= e($safeSectionLink('cta', $orderUrl)) ?>"><?= e($sectionText('cta', 'button_text_en', $isArabic ? 'اطلب الآن' : 'Order Now')) ?> <span>→</span></a>
            </div>
        </section>
    <?php endif; ?>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
