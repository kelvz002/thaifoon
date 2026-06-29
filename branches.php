<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$pageKey = 'branches';
$pageTitle = 'Our Branches';
$pageDescription = 'Find your nearest ThaiFoon branch and enjoy fresh Thai flavors.';
$language = currentLanguage();
$isArabic = $language === 'ar';
$branches = [];
$sections = [];

try {
    foreach (getPageSections($pageKey) as $section) {
        $sections[$section['section_key']] = $section;
    }
    $statement = database()->prepare('SELECT * FROM branches WHERE status = :status ORDER BY sort_order ASC, id ASC');
    $statement->execute(['status' => 'active']);
    $branches = $statement->fetchAll();
} catch (PDOException $exception) {
    error_log('Branches page data could not be loaded: ' . $exception->getMessage());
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
$resolveGoogleMapsLink = static function (string $googleMapsLink): string {
    $googleMapsLink = trim($googleMapsLink);

    if ($googleMapsLink === '' || !preg_match('#^https://maps\.app\.goo\.gl/#i', $googleMapsLink) || !function_exists('curl_init')) {
        return $googleMapsLink;
    }

    static $resolvedLinks = [];
    if (array_key_exists($googleMapsLink, $resolvedLinks)) {
        return $resolvedLinks[$googleMapsLink];
    }

    $resolvedLinks[$googleMapsLink] = $googleMapsLink;
    $curl = curl_init($googleMapsLink);

    if (!$curl) {
        return $googleMapsLink;
    }

    curl_setopt_array($curl, [
        CURLOPT_NOBODY => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS => 5,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 4,
        CURLOPT_CONNECTTIMEOUT => 2,
        CURLOPT_USERAGENT => 'Mozilla/5.0',
    ]);
    curl_exec($curl);
    $effectiveUrl = (string) curl_getinfo($curl, CURLINFO_EFFECTIVE_URL);
    curl_close($curl);

    if (preg_match('#^https://www\.google\.[^/]+/maps/#i', $effectiveUrl)) {
        $resolvedLinks[$googleMapsLink] = $effectiveUrl;
    }

    return $resolvedLinks[$googleMapsLink];
};

$googleMapEmbedUrl = static function (string $googleMapsLink = '', string $fallbackQuery = '') use ($resolveGoogleMapsLink): string {
    $googleMapsLink = trim($googleMapsLink);
    $fallbackQuery = trim($fallbackQuery);
    $query = '';

    if ($googleMapsLink !== '') {
        $googleMapsLink = $resolveGoogleMapsLink($googleMapsLink);
        $parts = parse_url($googleMapsLink);

        if (preg_match_all('/!3d(-?\d+(?:\.\d+)?)!4d(-?\d+(?:\.\d+)?)/', $googleMapsLink, $coordinateMatches, PREG_SET_ORDER) && $coordinateMatches) {
            $coordinates = end($coordinateMatches);
            $query = $coordinates[1] . ',' . $coordinates[2];
        }

        if ($query === '' && preg_match('/@(-?\d+(?:\.\d+)?),(-?\d+(?:\.\d+)?)/', $googleMapsLink, $matches)) {
            $query = $matches[1] . ',' . $matches[2];
        }

        if ($query === '' && !empty($parts['query'])) {
            parse_str((string) $parts['query'], $queryParams);
            foreach (['q', 'query', 'destination', 'daddr'] as $param) {
                if (!empty($queryParams[$param]) && is_scalar($queryParams[$param])) {
                    $query = (string) $queryParams[$param];
                    break;
                }
            }
        }
        if ($query === '' && !empty($parts['path']) && preg_match('#/place/([^/@]+)#', (string) $parts['path'], $matches)) {
            $query = urldecode(str_replace('+', ' ', $matches[1]));
        }
    }

    if ($query === '') $query = $fallbackQuery;
    if ($query === '') $query = 'ThaiFoon by Warinda restaurant';

    return 'https://www.google.com/maps?q=' . rawurlencode($query) . '&z=17&output=embed';
};

$areas = [];
foreach ($branches as $branch) {
    $area = $localized($branch, 'mall_area', $isArabic);
    if ($area !== '') $areas[$area] = $area;
}
natcasesort($areas);

$heroImage = trim((string) ($sections['hero']['image'] ?? ''));
if ($heroImage === '' && $branches) $heroImage = trim((string) ($branches[0]['image'] ?? ''));
$globalOrderUrl = safe_href(getOrderNowLink(), url('menu.php'));
$mapEmbed = safe_href(trim((string) getSetting('branches_map_embed', '')), '');
$firstBranch = $branches[0] ?? [];
$firstBranchMapLink = trim((string) ($firstBranch['google_maps_link'] ?? ''));
$firstBranchQuery = trim(implode(' ', array_filter([
    (string) ($firstBranch['name_en'] ?? ''),
    (string) ($firstBranch['mall_area_en'] ?? ''),
    (string) ($firstBranch['address_en'] ?? ''),
])));
$defaultMapSrc = $mapEmbed !== '' ? $mapEmbed : $googleMapEmbedUrl($firstBranchMapLink, $firstBranchQuery);
$defaultMapStatus = $branches
    ? (($isArabic ? 'تعرض الخريطة فرع ' : 'Showing ') . $localized($firstBranch, 'name', $isArabic) . ($isArabic ? ' على خرائط Google.' : ' on Google Maps.'))
    : ($isArabic ? 'أضف روابط خرائط Google للفروع لعرض المواقع هنا.' : 'Add Google Maps links to branches to show locations here.');
$deliveryPlatforms = [
    'Talabat' => getSetting('talabat_link', getSetting('delivery_talabat_url', '')),
    'Careem' => getSetting('careem_link', getSetting('delivery_careem_url', '')),
    'Noon' => getSetting('noon_link', getSetting('delivery_snoonu_url', '')),
    'Keeta' => getSetting('keeta_link', ''),
];
$deliveryPlatforms = array_map(static fn(mixed $link): string => safe_href((string) $link, ''), $deliveryPlatforms);
$branchCount = count($branches);
$branchGridColumns = max(1, min($branchCount, 5));
$branchGridTabletColumns = max(1, min($branchCount, 3));
$branchLocationIcon = renderIcon('branch_location', 'branches-inline-icon', '⌖');
$branchClockIcon = renderIcon('branch_clock', 'branches-inline-icon', '◷');
$branchPhoneIcon = renderIcon('branch_phone', 'branches-inline-icon', '☎');
$branchMapIcon = renderIcon('branch_map', 'branches-inline-icon', '⌖');
$branchDeliveryIcon = renderIcon('button_arrow', 'branches-inline-icon', '↗');
$branchDividerIcon = renderIcon('divider_lotus', 'branches-inline-icon', '✦');

require __DIR__ . '/includes/header.php';
renderBranchStructuredData($branches, $isArabic);
?>
<section class="branches-page-hero">
    <div class="container branches-hero-grid">
        <div class="branches-hero-copy">
            <span class="branches-hero-rule" aria-hidden="true"><?= $branchDividerIcon ?></span>
            <h1><?= e($sectionText($sections, 'hero', 'title_en', $isArabic ? 'فروعنا' : 'Find ThaiFoon Near You', $isArabic)) ?></h1>
            <p><?= e($sectionText($sections, 'hero', 'body_en', $isArabic ? 'اعثر على أقرب فرع تايفون واستمتع بنكهات تايلاندية طازجة.' : 'Visit your nearest ThaiFoon branch and enjoy fresh Thai noodles, rice dishes, soups, appetizers, desserts, and drinks.', $isArabic)) ?></p>
            <div class="branches-hero-benefits"><span><?= $branchLocationIcon ?> <small><?= $isArabic ? 'مواقع مريحة' : 'Convenient Locations' ?></small></span><span><?= renderIcon('branches_fresh', 'branches-inline-icon', '◇') ?> <small><?= $isArabic ? 'مكونات طازجة يومياً' : 'Fresh Every Day' ?></small></span><span><?= $branchDeliveryIcon ?> <small><?= $isArabic ? 'توصيل واستلام سريع' : 'Fast Delivery & Pickup' ?></small></span></div>
        </div>
        <div class="branches-hero-media"><?php if ($heroImage || !empty($sections['hero']['image_mobile'])): ?><?= responsive_image_html(array_merge($sections['hero'] ?? [], ['image' => $heroImage]), $pageTitle) ?><?php else: ?><div class="branches-hero-placeholder" aria-hidden="true"><span>TF</span></div><?php endif; ?></div>
    </div>
</section>

<main id="main-content" class="branches-page" data-branches-page data-map-branch-prefix="<?= e($isArabic ? 'تعرض الخريطة فرع ' : 'Showing ') ?>" data-map-branch-suffix="<?= e($isArabic ? ' على خرائط Google.' : ' on Google Maps.') ?>">
    <div class="container">
        <section class="branches-filter-panel" aria-label="<?= $isArabic ? 'البحث في الفروع' : 'Find a branch' ?>">
            <label class="branches-search"><span aria-hidden="true"><?= renderIcon('branch_search', 'branches-inline-icon', '⌕') ?></span><span class="sr-only"><?= $isArabic ? 'ابحث حسب المنطقة أو الفرع' : 'Search by area or branch' ?></span><input type="search" placeholder="<?= $isArabic ? 'ابحث حسب المنطقة أو الفرع' : 'Search by area or branch' ?>" autocomplete="off" data-branch-search></label>
            <label class="branches-area-select"><span class="sr-only"><?= $isArabic ? 'تصفية حسب المنطقة' : 'Filter by area' ?></span><select data-branch-area><option value="all"><?= $isArabic ? 'كل المناطق' : 'All Areas' ?></option><?php foreach ($areas as $area): ?><option value="<?= e(strtolower($area)) ?>"><?= e($area) ?></option><?php endforeach; ?></select></label>
            <div class="branches-service-tabs" role="tablist" aria-label="<?= $isArabic ? 'خدمات الفروع' : 'Branch services' ?>">
                <button class="is-active" type="button" role="tab" aria-selected="true" data-branch-service="all"><?= renderIcon('branch_all', 'branches-inline-icon', '▣') ?> <strong><?= $isArabic ? 'كل الفروع' : 'All Branches' ?></strong></button>
                <button type="button" role="tab" aria-selected="false" data-branch-service="delivery"><?= $branchDeliveryIcon ?> <strong><?= $isArabic ? 'التوصيل' : 'Delivery' ?></strong></button>
                <button type="button" role="tab" aria-selected="false" data-branch-service="maps"><?= $branchMapIcon ?> <strong><?= $isArabic ? 'الموقع' : 'Map Location' ?></strong></button>
            </div>
            <p class="branches-results"><strong data-branch-count><?= count($branches) ?></strong> <span data-branch-count-label><?= $isArabic ? 'فروع متاحة' : 'branches found' ?></span></p>
        </section>

        <div class="branches-card-grid" data-branch-grid style="--branches-grid-columns: <?= $branchGridColumns ?>; --branches-grid-tablet-columns: <?= $branchGridTabletColumns ?>;">
            <?php foreach ($branches as $index => $branch):
                $name = $localized($branch, 'name', $isArabic);
                $area = $localized($branch, 'mall_area', $isArabic);
                $address = $localized($branch, 'address', $isArabic);
                $hours = $localized($branch, 'opening_hours', $isArabic);
                $mapsLink = safe_href(trim((string) ($branch['google_maps_link'] ?? '')), '');
                $orderLink = safe_href(trim((string) ($branch['order_link'] ?? '')), $globalOrderUrl);
                $searchText = strtolower(implode(' ', [$branch['name_en'], $branch['name_ar'] ?? '', $branch['mall_area_en'] ?? '', $branch['mall_area_ar'] ?? '', $branch['address_en'] ?? '', $branch['address_ar'] ?? '']));
            ?>
                <article class="branch-card" id="branch-<?= (int) $branch['id'] ?>" data-branch-card data-area="<?= e(strtolower($area)) ?>" data-delivery="<?= !empty($branch['order_link']) ? '1' : '0' ?>" data-maps="<?= $mapsLink ? '1' : '0' ?>" data-search="<?= e($searchText) ?>">
                    <div class="branch-card-image"><?php if ($branch['image']): ?><img src="<?= e(media_url($branch['image'])) ?>" alt="<?= e($name) ?>" loading="lazy"><?php else: ?><span aria-hidden="true">TF</span><?php endif; ?><?php if ($index === 0): ?><b>★ <?= $isArabic ? 'مميز' : 'Popular' ?></b><?php endif; ?></div>
                    <div class="branch-card-body">
                        <h2><?= e($name) ?></h2>
                        <?php if ($area): ?><p class="branch-area"><?= e($area) ?></p><?php endif; ?>
                        <?php if ($address): ?><p class="branch-address"><?= e($address) ?></p><?php endif; ?>
                        <?php if ($hours): ?><p class="branch-hours"><span aria-hidden="true"><?= $branchClockIcon ?></span> <?= nl2br(e($hours)) ?></p><?php endif; ?>
                        <?php if ($branch['phone']): ?><a class="branch-phone" href="tel:<?= e(preg_replace('/[^+0-9]/', '', (string) $branch['phone'])) ?>"><span aria-hidden="true"><?= $branchPhoneIcon ?></span> <?= e($branch['phone']) ?></a><?php endif; ?>
                        <div class="branch-services"><span><?= $branchDeliveryIcon ?> <?= $isArabic ? 'توصيل' : 'Delivery' ?></span><span><?= renderIcon('branch_takeaway', 'branches-inline-icon', '▱') ?> <?= $isArabic ? 'استلام' : 'Takeaway' ?></span></div>
                        <div class="branch-actions"><?php if ($mapsLink): ?><a class="branch-maps-button" href="<?= e($mapsLink) ?>" target="_blank" rel="noopener"><?= $isArabic ? 'خرائط Google' : 'Google Maps' ?></a><?php endif; ?><a class="branch-order-button" href="<?= e($orderLink) ?>" <?= str_starts_with($orderLink, 'http') ? 'target="_blank" rel="noopener"' : '' ?>><?= $isArabic ? 'اطلب الآن' : 'Order Now' ?></a></div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>

        <div class="branches-empty <?= $branches ? '' : 'is-visible' ?>" data-branches-empty><span aria-hidden="true"><?= $branchLocationIcon ?></span><h2><?= $isArabic ? 'لم يتم العثور على فروع' : 'No branches found' ?></h2><p><?= $isArabic ? 'جرّب منطقة أو عبارة بحث أخرى.' : 'Try another area or search phrase.' ?></p></div>

        <section class="branches-map-section" aria-labelledby="branches-map-title">
            <div class="branches-map-visual"><h2 id="branches-map-title"><?= $isArabic ? 'اختر أقرب فرع' : 'Choose Your Nearest Branch' ?></h2>
                <iframe src="<?= e($defaultMapSrc) ?>" title="<?= $isArabic ? 'خريطة فروع تايفون' : 'ThaiFoon branch map' ?>" loading="lazy" referrerpolicy="no-referrer-when-downgrade" data-branches-map-frame></iframe>
                <p class="branches-map-status" data-branches-map-status><?= e($defaultMapStatus) ?></p>
            </div>
            <div class="branches-map-list"><?php foreach ($branches as $index => $branch): $branchMapLink = trim((string) ($branch['google_maps_link'] ?? '')); $branchMapQuery = trim(implode(' ', array_filter([(string) ($branch['name_en'] ?? ''), (string) ($branch['mall_area_en'] ?? ''), (string) ($branch['address_en'] ?? '')]))); $branchMapSrc = $googleMapEmbedUrl($branchMapLink, $branchMapQuery); ?><article class="<?= $index === 0 ? 'is-active' : '' ?>" role="button" tabindex="0" data-branch-map-item data-map-src="<?= e($branchMapSrc) ?>" data-map-label="<?= e($localized($branch, 'name', $isArabic)) ?>"><span><?= $index + 1 ?></span><?php if ($branch['image']): ?><img src="<?= e(media_url($branch['image'])) ?>" alt="<?= e($localized($branch, 'name', $isArabic)) ?>" loading="lazy"><?php else: ?><div>TF</div><?php endif; ?><p><strong><?= e($localized($branch, 'name', $isArabic)) ?></strong><small><?= e($localized($branch, 'mall_area', $isArabic)) ?></small></p><?php if ($branch['phone']): ?><a href="tel:<?= e(preg_replace('/[^+0-9]/', '', (string) $branch['phone'])) ?>"><?= e($branch['phone']) ?></a><?php endif; ?></article><?php endforeach; ?></div>
        </section>
    </div>
</main>

<section class="branches-delivery-cta"><div class="container"><div><span aria-hidden="true"><?= $branchDeliveryIcon ?></span><div><h2><?= e($sectionText($sections, 'delivery_cta', 'title_en', $isArabic ? 'اطلب من أقرب فرع تايفون' : 'Order from Your Nearest ThaiFoon', $isArabic)) ?></h2><p><?= e($sectionText($sections, 'delivery_cta', 'body_en', $isArabic ? 'استمتع بتوصيل سريع أو استلام من فرعك المفضل.' : 'Enjoy quick delivery or pickup from your favorite branch.', $isArabic)) ?></p></div></div><div class="branches-delivery-links"><?php foreach ($deliveryPlatforms as $name => $link): ?><?php if ($link): ?><a href="<?= e((string) $link) ?>" target="_blank" rel="noopener"><?= e($name) ?></a><?php else: ?><span><?= e($name) ?></span><?php endif; ?><?php endforeach; ?><a class="branches-delivery-order" href="<?= e($globalOrderUrl) ?>"><?= $isArabic ? 'اطلب الآن' : 'Order Now' ?> <?= $branchDividerIcon ?></a></div></div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
