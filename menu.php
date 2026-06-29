<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$pageKey = 'menu';
$pageTitle = 'ThaiFoon Menu';
$pageDescription = 'Explore fresh Thai noodles, rice dishes, soups, appetizers, healthy bites, desserts, drinks, and signature meals by Warinda.';
$language = currentLanguage();
$isArabic = $language === 'ar';
$categories = [];
$menuItems = [];
$sections = [];

try {
    foreach (getPageSections($pageKey) as $section) {
        $sections[$section['section_key']] = $section;
    }

    $categoryStatement = database()->prepare(
        'SELECT * FROM menu_categories WHERE status = :status ORDER BY sort_order ASC, id ASC'
    );
    $categoryStatement->execute(['status' => 'active']);
    $categories = $categoryStatement->fetchAll();
    $categoryIdsBySlug = [];
    foreach ($categories as $category) {
        $categoryIdsBySlug[(string) ($category['slug'] ?? '')] = (int) $category['id'];
    }

    $itemStatement = database()->prepare(
        'SELECT mi.*, mc.name_en AS category_name_en, mc.name_ar AS category_name_ar, mc.slug AS category_slug
         FROM menu_items mi
         INNER JOIN menu_categories mc ON mc.id = mi.category_id
         WHERE mi.status = :item_status AND mc.status = :category_status
         ORDER BY mc.sort_order ASC, mi.sort_order ASC, mi.id ASC'
    );
    $itemStatement->execute(['item_status' => 'active', 'category_status' => 'active']);
    $menuItems = $itemStatement->fetchAll();
} catch (PDOException $exception) {
    error_log('Menu page data could not be loaded: ' . $exception->getMessage());
}

$localized = static function (array $row, string $field, bool $arabic): string {
    $preferred = trim((string) ($row[$field . ($arabic ? '_ar' : '_en')] ?? ''));
    $fallback = trim((string) ($row[$field . ($arabic ? '_en' : '_ar')] ?? ''));
    return $preferred !== '' ? $preferred : $fallback;
};

$sectionText = static function (array $sections, string $key, string $field, string $fallback, bool $arabic): string {
    $localizedField = preg_replace('/_(en|ar)$/', '_' . ($arabic ? 'ar' : 'en'), $field) ?: $field;
    $value = trim((string) ($sections[$key][$localizedField] ?? ''));
    if ($value === '' && $localizedField !== $field) {
        $value = trim((string) ($sections[$key][$field] ?? ''));
    }
    return $value !== '' ? $value : $fallback;
};

$hero = $sections['hero'] ?? [];
$heroImage = trim((string) ($hero['image'] ?? ''));
if ($heroImage === '') {
    foreach ($menuItems as $item) {
        if (!empty($item['image'])) {
            $heroImage = (string) $item['image'];
            break;
        }
    }
}

$orderUrl = safe_href(getOrderNowLink(), '#menu-catalogue');
$categoryIcons = [
    'noodle-bar' => '♨', 'highly-recommended' => '✧', 'rice-dishes' => '♨',
    'thaifoon-specials' => '♨', 'healthy-bites' => '◇', 'appetizers' => '◫',
    'kids-meal' => '♡', 'desserts' => '♨', 'drinks' => '▱',
];
$spiceLabels = $isArabic
    ? ['none' => '', 'mild' => 'خفيف', 'medium' => 'متوسط', 'hot' => 'حار', 'very_hot' => 'حار جداً']
    : ['none' => '', 'mild' => 'Mild', 'medium' => 'Medium', 'hot' => 'Hot', 'very_hot' => 'Very Hot'];
$spiceCounts = ['none' => 0, 'mild' => 1, 'medium' => 2, 'hot' => 3, 'very_hot' => 4];
$deliveryPlatforms = [
    'Talabat' => getSetting('talabat_link', getSetting('delivery_talabat_url', '')),
    'Careem' => getSetting('careem_link', getSetting('delivery_careem_url', '')),
    'Noon' => getSetting('noon_link', getSetting('delivery_snoonu_url', '')),
];
$deliveryPlatforms = array_map(static fn(mixed $link): string => safe_href((string) $link, ''), $deliveryPlatforms);
$menuDividerIcon = renderIcon('divider_lotus', 'menu-inline-icon', '✦');
$menuNoodleIcon = renderIcon('menu_noodle_bar', 'menu-inline-icon', $categoryIcons['noodle-bar'] ?? '♨');
$menuSearchIcon = renderIcon('menu_search', 'menu-inline-icon', '⌕');
$menuButtonIcon = renderIcon('button_arrow', 'menu-inline-icon', '✦');
$menuAllIcon = renderIcon('menu_all', 'menu-inline-icon', '✦');
$menuDishIcon = renderIcon('menu_dish', 'menu-inline-icon', $categoryIcons['noodle-bar'] ?? '♨');
$menuDeliveryIcon = renderIcon('menu_delivery', 'menu-inline-icon', $categoryIcons['noodle-bar'] ?? '♨');
$menuHeroIcon = renderSectionIcon($hero, 'menu-inline-icon', $menuDividerIcon);

require __DIR__ . '/includes/header.php';
?>
<section class="menu-page-hero">
    <div class="container menu-hero-grid">
        <div class="menu-hero-copy">
            <span class="menu-hero-ornament" aria-hidden="true"><?= $menuHeroIcon ?></span>
            <h1><?= e($sectionText($sections, 'hero', 'title_en', $isArabic ? 'قائمة تايفون' : 'ThaiFoon Menu', $isArabic)) ?></h1>
            <p><?= e($sectionText($sections, 'hero', 'body_en', $isArabic ? 'نكهات تايلاندية طازجة، مصنوعة على طريقتك.' : 'Explore fresh Thai noodles, rice dishes, soups, appetizers, healthy bites, desserts, drinks, and signature meals by Warinda.', $isArabic)) ?></p>
        </div>
        <div class="menu-hero-image">
            <?php if ($heroImage !== '' || !empty($hero['image_mobile'])): ?>
                <?= responsive_image_html(array_merge($hero, ['image' => $heroImage]), $pageTitle) ?>
            <?php else: ?>
                <div class="menu-hero-placeholder" aria-hidden="true"><span><?= $menuDishIcon ?></span></div>
            <?php endif; ?>
            <a class="menu-builder-callout" href="<?= e(url('noodle-bar.php')) ?>">
                <strong><span aria-hidden="true"><?= $menuNoodleIcon ?></span> <?= $isArabic ? 'بار النودلز' : 'Noodle Bar' ?></strong>
                <small><?= $isArabic ? 'حضّر طبقك في 4 خطوات سهلة' : 'Build your bowl in 4 simple steps' ?></small>
                <b aria-hidden="true"><?= renderIcon('button_arrow', 'menu-inline-icon', '›') ?></b>
            </a>
        </div>
    </div>
</section>

<main id="main-content" class="menu-catalogue" data-menu-catalogue>
    <div class="container">
        <div class="menu-category-tabs" role="tablist" aria-label="<?= $isArabic ? 'فئات القائمة' : 'Menu categories' ?>">
            <button class="menu-category-tab is-active" type="button" role="tab" aria-selected="true" data-menu-category="all">
                <span aria-hidden="true" data-menu-tab-icon><?= $menuAllIcon ?></span><strong><?= $isArabic ? 'الكل' : 'All' ?></strong>
            </button>
            <?php foreach ($categories as $category): ?>
                <button class="menu-category-tab" type="button" role="tab" aria-selected="false" data-menu-category="<?= (int) $category['id'] ?>">
                    <span aria-hidden="true" data-menu-tab-icon><?= renderMenuCategoryIcon($category, 'menu-category-dynamic-icon', e($categoryIcons[$category['slug']] ?? strtoupper(substr($category['name_en'], 0, 1)))) ?></span>
                    <strong><?= e($localized($category, 'name', $isArabic)) ?></strong>
                </button>
            <?php endforeach; ?>
        </div>

        <div class="menu-tools">
            <div>
                <span class="menu-current-icon" aria-hidden="true" data-menu-current-icon><?= $menuAllIcon ?></span>
                <div><h2 data-menu-title><?= $isArabic ? 'كل الأطباق' : 'All Dishes' ?></h2><p><?= $isArabic ? 'اكتشف النكهات التايلاندية الطازجة والمحضرة حسب الطلب.' : 'Fresh Thai flavors, prepared to order.' ?></p></div>
            </div>
            <label class="menu-search">
                <span class="sr-only"><?= $isArabic ? 'ابحث في القائمة' : 'Search the menu' ?></span>
                <span aria-hidden="true"><?= $menuSearchIcon ?></span>
                <input type="search" placeholder="<?= $isArabic ? 'ابحث عن طبق...' : 'Search dishes...' ?>" autocomplete="off" data-menu-search>
            </label>
        </div>

        <div class="menu-item-grid" data-menu-grid>
            <?php foreach ($menuItems as $item):
                $name = $localized($item, 'name', $isArabic);
                $secondaryName = trim((string) ($item[$isArabic ? 'name_en' : 'name_ar'] ?? ''));
                $description = $localized($item, 'description', $isArabic);
                $spiceLevel = (string) ($item['spice_level'] ?? 'none');
                $pepperCount = $spiceCounts[$spiceLevel] ?? 0;
                $badges = [];
                if ($item['is_best_seller']) $badges[] = ['best', $isArabic ? 'الأكثر مبيعاً' : 'Best Seller'];
                if ($item['is_chefs_pick']) $badges[] = ['chef', $isArabic ? 'اختيار الشيف' : "Chef's Pick"];
                if ($item['is_vegetarian']) $badges[] = ['vegetarian', $isArabic ? 'نباتي' : 'Vegetarian'];
                if ($item['is_new']) $badges[] = ['new', $isArabic ? 'جديد' : 'New'];
                if ($item['is_spicy']) $badges[] = ['spicy', $isArabic ? 'حار' : 'Spicy'];
            ?>
                <?php
                $extraCategoryIds = [];
                if (!empty($item['include_in_recommended']) && !empty($categoryIdsBySlug['highly-recommended']) && (int) $item['category_id'] !== $categoryIdsBySlug['highly-recommended']) {
                    $extraCategoryIds[] = $categoryIdsBySlug['highly-recommended'];
                }
                if (!empty($item['include_in_special_offers']) && !empty($categoryIdsBySlug['thaifoon-specials']) && (int) $item['category_id'] !== $categoryIdsBySlug['thaifoon-specials']) {
                    $extraCategoryIds[] = $categoryIdsBySlug['thaifoon-specials'];
                }
                ?>
                <article class="menu-dish-card" data-menu-item data-category="<?= (int) $item['category_id'] ?>" data-extra-categories="<?= e(implode(',', $extraCategoryIds)) ?>" data-search="<?= e(strtolower($item['name_en'] . ' ' . ($item['name_ar'] ?? '') . ' ' . ($item['description_en'] ?? '') . ' ' . ($item['description_ar'] ?? '') . ' ' . $item['category_name_en'])) ?>">
                    <div class="menu-dish-image">
                        <?php if (!empty($item['image'])): ?><img src="<?= e(media_url($item['image'])) ?>" alt="<?= e($name) ?>" loading="lazy"><?php else: ?><div class="menu-dish-placeholder" aria-hidden="true"><?= $menuDishIcon ?></div><?php endif; ?>
                        <?php if ($badges): ?><div class="menu-dish-badges"><?php foreach ($badges as [$badgeClass, $badgeLabel]): ?><span class="is-<?= e($badgeClass) ?>"><?= e($badgeLabel) ?></span><?php endforeach; ?></div><?php endif; ?>
                    </div>
                    <div class="menu-dish-body">
                        <h3><?= e($name) ?></h3>
                        <?php if ($secondaryName !== ''): ?><p class="menu-dish-ar" lang="<?= $isArabic ? 'en' : 'ar' ?>" dir="<?= $isArabic ? 'ltr' : 'rtl' ?>"><?= e($secondaryName) ?></p><?php endif; ?>
                        <?php if ($description !== ''): ?><p class="menu-dish-description"><?= e($description) ?></p><?php endif; ?>
                        <?php if ($pepperCount > 0): ?><div class="menu-spice"><span aria-hidden="true"><?= str_repeat('🌶', $pepperCount) ?></span><small><?= e($spiceLabels[$spiceLevel] ?? '') ?></small></div><?php endif; ?>
                        <div class="menu-dish-footer">
                            <strong><?= e(formatPrice($item['price'])) ?></strong>
                            <a href="<?= e($orderUrl) ?>" <?= str_starts_with($orderUrl, 'http') ? 'target="_blank" rel="noopener"' : '' ?>><?= $isArabic ? 'اطلب الآن' : 'Order Now' ?> <span aria-hidden="true"><?= $menuButtonIcon ?></span></a>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>

        <div class="menu-empty-state <?= $menuItems ? '' : 'is-visible' ?>" data-menu-empty>
            <span aria-hidden="true"><?= $menuDishIcon ?></span>
            <h2><?= $isArabic ? 'لا توجد أطباق هنا بعد' : 'No dishes found' ?></h2>
            <p><?= $isArabic ? 'جرّب فئة أو عبارة بحث أخرى.' : 'Try another category or search phrase.' ?></p>
        </div>
    </div>
</main>

<section class="menu-delivery-section">
    <div class="container menu-delivery-banner">
        <div class="menu-delivery-copy"><span aria-hidden="true"><?= $menuDeliveryIcon ?></span><div><h2><?= e($sectionText($sections, 'delivery_cta', 'title_en', $isArabic ? 'اطلب تايفون بطريقتك' : 'Order ThaiFoon Your Way', $isArabic)) ?></h2><p><?= e($sectionText($sections, 'delivery_cta', 'body_en', $isArabic ? 'اختر التوصيل أو الاستلام — طازج وسريع ولذيذ.' : 'Choose delivery or pick-up — fresh, fast, and delicious.', $isArabic)) ?></p></div></div>
        <div class="menu-delivery-actions"><?php foreach ($deliveryPlatforms as $platform => $link): ?><?php if ($link): ?><a href="<?= e((string) $link) ?>" target="_blank" rel="noopener"><?= e($platform) ?></a><?php else: ?><span><?= e($platform) ?></span><?php endif; ?><?php endforeach; ?><a class="menu-delivery-order" href="<?= e($orderUrl) ?>"><?= $isArabic ? 'اطلب الآن' : 'Order Now' ?> <?= $menuButtonIcon ?></a></div>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
