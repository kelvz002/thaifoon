<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$pageKey = 'noodle_bar';
$pageTitle = 'Build Your Own Thai Noodle Bowl';
$pageDescription = 'Choose your noodles, select your protein, pick your sauce or soup, and finish with your perfect spice level.';
$language = currentLanguage();
$isArabic = $language === 'ar';
$options = ['noodle' => [], 'protein' => [], 'sauce' => [], 'soup' => [], 'spice' => []];
$mustTryItems = [];
$sections = [];
$loadError = null;

try {
    foreach (getPageSections($pageKey) as $section) {
        $sections[$section['section_key']] = $section;
    }
    foreach (array_keys($options) as $type) {
        $options[$type] = getNoodleOptions($type);
    }

    $mustTryStatement = database()->prepare(
        "SELECT mi.*, mc.name_en AS category_name_en, mc.name_ar AS category_name_ar, mc.slug AS category_slug
         FROM menu_items mi
         INNER JOIN menu_categories mc ON mc.id = mi.category_id
         WHERE mi.status = :item_status AND mc.status = :category_status
           AND (mc.slug = :noodle_slug OR mi.is_best_seller = 1 OR mi.is_chefs_pick = 1)
         ORDER BY CASE WHEN mc.slug = :preferred_slug THEN 0 ELSE 1 END,
                  mi.is_best_seller DESC, mi.is_chefs_pick DESC, mi.sort_order ASC, mi.id ASC
         LIMIT 4"
    );
    $mustTryStatement->execute([
        'item_status' => 'active', 'category_status' => 'active',
        'noodle_slug' => 'noodle-bar', 'preferred_slug' => 'noodle-bar',
    ]);
    $mustTryItems = $mustTryStatement->fetchAll();
} catch (PDOException $exception) {
    error_log('Noodle Bar page data could not be loaded: ' . $exception->getMessage());
    $loadError = $isArabic ? 'خيارات بار النودلز غير متاحة مؤقتاً.' : 'Noodle Bar choices are temporarily unavailable.';
}

$localized = static function (array $row, string $field, bool $arabic): string {
    $preferred = trim((string) ($row[$field . ($arabic ? '_ar' : '_en')] ?? ''));
    $fallback = trim((string) ($row[$field . ($arabic ? '_en' : '_ar')] ?? ''));
    return $preferred !== '' ? $preferred : $fallback;
};
$sectionText = static function (array $sections, string $key, string $field, string $fallback, bool $arabic): string {
    $localizedField = preg_replace('/_(en|ar)$/', '_' . ($arabic ? 'ar' : 'en'), $field) ?: $field;
    $value = trim((string) ($sections[$key][$localizedField] ?? ''));
    if ($value === '' && $localizedField !== $field) $value = trim((string) ($sections[$key][$field] ?? ''));
    return $value !== '' ? $value : $fallback;
};

$heroImage = trim((string) ($sections['hero']['image'] ?? ''));
if ($heroImage === '' && $mustTryItems) $heroImage = (string) ($mustTryItems[0]['image'] ?? '');
$orderUrl = safe_href(getOrderNowLink(), url('menu.php'));
$deliveryPlatforms = [
    'Talabat' => getSetting('talabat_link', getSetting('delivery_talabat_url', '')),
    'Careem' => getSetting('careem_link', getSetting('delivery_careem_url', '')),
    'Noon' => getSetting('noon_link', getSetting('delivery_snoonu_url', '')),
];
$deliveryPlatforms = array_map(static fn(mixed $link): string => safe_href((string) $link, ''), $deliveryPlatforms);
$stepLabels = $isArabic
    ? [1 => ['النودلز', 'اختر نوع النودلز المفضل'], 2 => ['البروتين', 'أضف البروتين المفضل'], 3 => ['الصلصة أو الشوربة', 'اختر صلصة أو شوربة تايلاندية'], 4 => ['مستوى الحرارة', 'اجعله خفيفاً أو حاراً']]
    : [1 => ['Noodles', 'Pick your favorite noodle'], 2 => ['Protein', 'Add your preferred protein'], 3 => ['Sauce / Soup', 'Choose a sauce or fragrant soup'], 4 => ['Spice Level', 'Make it mild or fire it up']];
$stepSectionKeys = [1 => 'step_noodles', 2 => 'step_protein', 3 => 'step_sauce_soup', 4 => 'step_spice'];
$stepFallbackIcons = [1 => 'â™¨', 2 => 'â—‡', 3 => 'â—‰', 4 => 'ðŸŒ¶'];
$spiceMeta = [
    'mild' => ['🌶', $isArabic ? 'دفء خفيف ولمسة نكهة.' : 'Gentle flavor, just a hint of heat.'],
    'medium' => ['🌶🌶', $isArabic ? 'توازن مثالي بين النكهة والحرارة.' : 'Perfect balance of flavor and spice.'],
    'hot' => ['🌶🌶🌶', $isArabic ? 'حرارة قوية ونكهة جريئة.' : 'Bringing the heat and bold flavor.'],
    'very hot' => ['🌶🌶🌶🌶', $isArabic ? 'لعشاق الحرارة الحقيقيين فقط.' : 'For true spice lovers only.'],
];

require __DIR__ . '/includes/header.php';
?>
<section class="noodle-page-hero">
    <div class="container noodle-hero-grid">
        <div class="noodle-hero-copy">
            <span class="noodle-hero-kicker"><?= $isArabic ? 'بار النودلز' : 'Noodle Bar' ?></span>
            <h1><?= e($sectionText($sections, 'hero', 'title_en', $isArabic ? 'حضّر طبق النودلز التايلاندي الخاص بك' : 'Build Your Own Thai Noodle Bowl', $isArabic)) ?></h1>
            <p><?= e($sectionText($sections, 'hero', 'body_en', $isArabic ? 'اختر النودلز، وحدد البروتين، واختر الصلصة أو الشوربة، وأنهِ طبقك بمستوى الحرارة المثالي.' : 'Choose your noodles, select your protein, pick your sauce or soup, and finish with your perfect spice level.', $isArabic)) ?></p>
            <strong class="noodle-brand-promise"><?= $isArabic ? 'نودلز تايلاندية طازجة، مصنوعة على طريقتك.' : 'Fresh Thai Noodles, Made Your Way.' ?></strong>
            <a class="button" href="#noodle-builder"><?= $isArabic ? 'ابدأ طلبك' : 'Start Your Order' ?> <span aria-hidden="true">✦</span></a>
            <div class="noodle-hero-formula" aria-label="<?= $isArabic ? 'أربع خطوات لتحضير طبقك' : 'Four steps to your perfect bowl' ?>">
                <span>♨<small><?= e($stepLabels[1][0]) ?></small></span><b>+</b><span>◇<small><?= e($stepLabels[2][0]) ?></small></span><b>+</b><span>◉<small><?= e($stepLabels[3][0]) ?></small></span><b>+</b><span>🌶<small><?= e($stepLabels[4][0]) ?></small></span><b>=</b><span>◒<small><?= $isArabic ? 'طبقك المثالي' : 'Your Perfect Bowl' ?></small></span>
            </div>
        </div>
        <div class="noodle-hero-media"><?php if ($heroImage || !empty($sections['hero']['image_mobile'])): ?><?= responsive_image_html(array_merge($sections['hero'] ?? [], ['image' => $heroImage]), $pageTitle) ?><?php else: ?><div class="noodle-hero-placeholder" aria-hidden="true"><span>♨</span></div><?php endif; ?></div>
    </div>
</section>

<main id="main-content" class="noodle-builder-page" data-noodle-builder>
    <div class="container">
        <section class="noodle-order-guide" aria-labelledby="ordering-guide-title">
            <h2 id="ordering-guide-title" class="sr-only"><?= $isArabic ? 'دليل الطلب في أربع خطوات' : 'Four-step ordering guide' ?></h2>
            <?php foreach ($stepLabels as $number => [$title, $description]):
                $stepKey = $stepSectionKeys[$number] ?? '';
                $stepSection = $sections[$stepKey] ?? [];
                $stepTitle = $stepKey ? $sectionText($sections, $stepKey, 'title_en', $title, $isArabic) : $title;
                $stepDescription = $stepKey ? $sectionText($sections, $stepKey, 'body_en', $description, $isArabic) : $description;
                $stepAlt = trim((string) ($stepSection[$isArabic ? 'image_alt_ar' : 'image_alt_en'] ?? '')) ?: $stepTitle;
                $stepImage = responsive_image_html($stepSection, $stepAlt, 'noodle-guide-photo', true);
                $title = $stepTitle;
                $description = $stepDescription;
            ?>
                <?php if ($stepImage !== ''): ?><article><span><?= $number ?></span><div class="noodle-guide-icon"><?= $stepImage ?></div><h3><?= e($stepTitle) ?></h3><p><?= e($stepDescription) ?></p></article><?php else: ?>
                <article><span><?= $number ?></span><div class="noodle-guide-icon" aria-hidden="true"><?= ['♨','◇','◉','🌶'][$number - 1] ?></div><h3><?= e($title) ?></h3><p><?= e($description) ?></p></article>
                <?php endif; ?>
            <?php endforeach; ?>
        </section>

        <?php if ($loadError): ?><div class="builder-message" role="status"><?= e($loadError) ?></div><?php endif; ?>

        <section class="noodle-step is-open" data-builder-step="1">
            <button class="noodle-step-toggle" type="button" aria-expanded="true" data-step-toggle><span>1</span><div><h2><?= $isArabic ? 'اختر النودلز' : 'Choose Your Noodles' ?></h2><p><?= $isArabic ? 'اختر نوع النودلز الطازج المفضل لديك.' : 'Select your favorite fresh noodle.' ?></p></div><b aria-hidden="true">⌄</b></button>
            <div class="noodle-step-content"><div class="noodle-options-grid noodle-options-noodles">
                <?php if (!$options['noodle']): ?><p class="builder-empty"><?= $isArabic ? 'ستتوفر الخيارات قريباً.' : 'Choices for this step will be available soon.' ?></p><?php endif; ?>
                <?php foreach ($options['noodle'] as $option): ?>
                    <button class="noodle-option-card" type="button" data-builder-option data-option-type="noodle" data-option-name="<?= e($localized($option, 'name', $isArabic)) ?>">
                        <span class="noodle-option-check" aria-hidden="true">✓</span><?php if ($option['image']): ?><img src="<?= e(media_url($option['image'])) ?>" alt="<?= e($localized($option, 'name', $isArabic)) ?>"><?php else: ?><span class="noodle-option-placeholder" aria-hidden="true">♨</span><?php endif; ?><strong><?= e($localized($option, 'name', $isArabic)) ?></strong>
                    </button>
                <?php endforeach; ?>
            </div><p class="noodle-tip">💡 <strong><?= $isArabic ? 'نصيحة:' : 'Tip:' ?></strong> <?= $isArabic ? 'كل نوع نودلز يضيف قواماً ومذاقاً فريداً إلى طبقك.' : 'Each noodle brings a unique texture and taste to your bowl.' ?></p></div>
        </section>

        <section class="noodle-step" data-builder-step="2">
            <button class="noodle-step-toggle" type="button" aria-expanded="false" data-step-toggle><span>2</span><div><h2><?= $isArabic ? 'اختر البروتين' : 'Choose Your Protein' ?></h2><p><?= $isArabic ? 'أضف البروتين المفضل لديك.' : 'Add your preferred protein to power your bowl.' ?></p></div><b aria-hidden="true">⌄</b></button>
            <div class="noodle-step-content"><div class="noodle-options-grid noodle-options-protein">
                <?php if (!$options['protein']): ?><p class="builder-empty"><?= $isArabic ? 'ستتوفر الخيارات قريباً.' : 'Choices for this step will be available soon.' ?></p><?php endif; ?>
                <?php foreach ($options['protein'] as $option): ?><button class="noodle-option-card" type="button" data-builder-option data-option-type="protein" data-option-name="<?= e($localized($option, 'name', $isArabic)) ?>"><span class="noodle-option-check" aria-hidden="true">✓</span><?php if ($option['image']): ?><img src="<?= e(media_url($option['image'])) ?>" alt=""><?php else: ?><span class="noodle-option-placeholder" aria-hidden="true">◇</span><?php endif; ?><strong><?= e($localized($option, 'name', $isArabic)) ?></strong><?php if ((float) $option['price_adjustment'] !== 0.0): ?><small>+ <?= e(formatPrice($option['price_adjustment'])) ?></small><?php endif; ?></button><?php endforeach; ?>
            </div></div>
        </section>

        <section class="noodle-step" data-builder-step="3">
            <button class="noodle-step-toggle" type="button" aria-expanded="false" data-step-toggle><span>3</span><div><h2><?= $isArabic ? 'اختر الصلصة أو الشوربة' : 'Choose Your Stir-Fried Sauce or Soup' ?></h2><p><?= $isArabic ? 'اختر نكهتك التايلاندية المفضلة.' : 'Go bold with a sauce, or warm it up with a soup.' ?></p></div><b aria-hidden="true">⌄</b></button>
            <div class="noodle-step-content"><div class="noodle-flavor-columns">
                <?php foreach (['sauce' => ($isArabic ? 'صلصات القلي' : 'Stir-Fried Sauces'), 'soup' => ($isArabic ? 'خيارات الشوربة' : 'Soup Options')] as $type => $heading): ?>
                    <div><h3><?= e($heading) ?></h3><div class="noodle-options-grid noodle-options-flavor"><?php if (!$options[$type]): ?><p class="builder-empty"><?= $isArabic ? 'ستتوفر الخيارات قريباً.' : 'Choices coming soon.' ?></p><?php endif; ?><?php foreach ($options[$type] as $option): ?><button class="noodle-option-card" type="button" data-builder-option data-option-type="flavor" data-option-name="<?= e($localized($option, 'name', $isArabic)) ?>"><span class="noodle-option-check" aria-hidden="true">✓</span><?php if ($option['image']): ?><img src="<?= e(media_url($option['image'])) ?>" alt=""><?php else: ?><span class="noodle-option-placeholder" aria-hidden="true"><?= $type === 'soup' ? '◉' : '●' ?></span><?php endif; ?><strong><?= e($localized($option, 'name', $isArabic)) ?></strong></button><?php endforeach; ?></div></div>
                <?php endforeach; ?>
            </div></div>
        </section>

        <section class="noodle-step" data-builder-step="4">
            <button class="noodle-step-toggle" type="button" aria-expanded="false" data-step-toggle><span>4</span><div><h2><?= $isArabic ? 'اختر مستوى الحرارة' : 'Choose Your Spice Level' ?></h2><p><?= $isArabic ? 'من الدفء اللطيف إلى الحرارة التايلاندية الجريئة.' : 'Made your way — from gentle warmth to bold Thai heat.' ?></p></div><b aria-hidden="true">⌄</b></button>
            <div class="noodle-step-content"><div class="noodle-spice-grid">
                <?php if (!$options['spice']): ?><p class="builder-empty"><?= $isArabic ? 'ستتوفر الخيارات قريباً.' : 'Spice levels will be available soon.' ?></p><?php endif; ?>
                <?php foreach ($options['spice'] as $option): $spiceKey = strtolower(str_replace('_', ' ', (string) $option['name_en'])); $meta = $spiceMeta[$spiceKey] ?? ['🌶', $localized($option, 'description', $isArabic)]; ?>
                    <button class="noodle-spice-card is-<?= e(str_replace(' ', '-', $spiceKey)) ?>" type="button" data-builder-option data-option-type="spice" data-option-name="<?= e($localized($option, 'name', $isArabic)) ?>"><span><?= e($meta[0]) ?></span><div><strong><?= e($localized($option, 'name', $isArabic)) ?></strong><small><?= e($localized($option, 'description', $isArabic) ?: $meta[1]) ?></small></div><i aria-hidden="true">✓</i></button>
                <?php endforeach; ?>
            </div></div>
        </section>

        <aside class="noodle-selection-summary" aria-live="polite"><div><span aria-hidden="true">◒</span><div><h2><?= $isArabic ? 'ملخص طبقك' : 'Your Bowl Summary' ?></h2><p data-bowl-summary><?= $isArabic ? 'اختر خياراتك من الخطوات أعلاه.' : 'Choose your favorites from the steps above.' ?></p></div></div><a href="<?= e($orderUrl) ?>"><?= $isArabic ? 'اطلب طبقك' : 'Order Your Bowl' ?> <span aria-hidden="true">✦</span></a></aside>
    </div>
</main>

<section class="noodle-must-try">
    <div class="container"><div class="noodle-section-title"><h2><?= e($sectionText($sections, 'must_try', 'title_en', $isArabic ? 'ابتكارات نودلز لا بد من تجربتها' : 'Must-Try Noodle Creations', $isArabic)) ?></h2><span><?= $isArabic ? 'مفضلات الشيف' : "Chef's Favorites" ?></span></div>
        <div class="noodle-must-grid"><?php if (!$mustTryItems): ?><p class="builder-empty"><?= $isArabic ? 'ستظهر أطباقنا المميزة هنا قريباً.' : 'Our must-try noodles will appear here soon.' ?></p><?php endif; ?><?php foreach ($mustTryItems as $item): ?><article><div class="noodle-must-image"><?php if ($item['image']): ?><img src="<?= e(media_url($item['image'])) ?>" alt=""><?php else: ?><span>♨</span><?php endif; ?><?php if ($item['is_best_seller']): ?><b><?= $isArabic ? 'الأكثر مبيعاً' : 'Best Seller' ?></b><?php elseif ($item['is_chefs_pick']): ?><b><?= $isArabic ? 'اختيار الشيف' : "Chef's Pick" ?></b><?php endif; ?></div><div><h3><?= e($localized($item, 'name', $isArabic)) ?></h3><p><?= e($localized($item, 'description', $isArabic)) ?></p><footer><strong><?= e(formatPrice($item['price'])) ?></strong><a href="<?= e($orderUrl) ?>"><?= $isArabic ? 'اطلب الآن' : 'Order Now' ?></a></footer></div></article><?php endforeach; ?></div>
    </div>
</section>

<section class="noodle-order-cta"><div class="container"><div><span aria-hidden="true">♨</span><div><h2><?= e($sectionText($sections, 'order_cta', 'title_en', $isArabic ? 'جاهز لتحضير طبقك؟' : 'Ready to Build Your Bowl?', $isArabic)) ?></h2><p><?= e($sectionText($sections, 'order_cta', 'body_en', $isArabic ? 'نودلز تايلاندية طازجة، مصنوعة على طريقتك.' : 'Fresh Thai Noodles, Made Your Way.', $isArabic)) ?></p></div></div><div class="noodle-order-actions"><?php foreach ($deliveryPlatforms as $name => $link): ?><?php if ($link): ?><a href="<?= e((string) $link) ?>" target="_blank" rel="noopener"><?= e($name) ?></a><?php else: ?><span><?= e($name) ?></span><?php endif; ?><?php endforeach; ?><a class="noodle-order-button" href="<?= e($orderUrl) ?>"><?= $isArabic ? 'اطلب الآن' : 'Order Now' ?> ✦</a></div></div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
