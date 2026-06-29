<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$pageKey = 'offers';
$pageTitle = 'ThaiFoon Offers';
$pageDescription = 'Discover current ThaiFoon deals, combo meals, and limited-time offers.';
$language = currentLanguage();
$isArabic = $language === 'ar';
$offers = [];
$specialMenuItems = [];
$sections = [];

try {
    foreach (getPageSections($pageKey) as $section) {
        $sections[$section['section_key']] = $section;
    }
    $statement = database()->prepare(
        'SELECT * FROM offers
         WHERE status = :status
           AND (valid_from IS NULL OR valid_from <= CURDATE())
           AND (valid_to IS NULL OR valid_to >= CURDATE())
         ORDER BY sort_order ASC, id ASC'
    );
    $statement->execute(['status' => 'active']);
    $offers = $statement->fetchAll();

    $specialStatement = database()->prepare(
        'SELECT mi.*, mc.name_en AS category_name_en, mc.name_ar AS category_name_ar, mc.slug AS category_slug
         FROM menu_items mi
         INNER JOIN menu_categories mc ON mc.id = mi.category_id
         WHERE mi.status = :item_status
           AND mc.status = :category_status
           AND mi.include_in_special_offers = 1
         ORDER BY mi.sort_order ASC, mi.id ASC'
    );
    $specialStatement->execute(['item_status' => 'active', 'category_status' => 'active']);
    $specialMenuItems = $specialStatement->fetchAll();
} catch (PDOException $exception) {
    error_log('Offers page data could not be loaded: ' . $exception->getMessage());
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
$formatDate = static function (?string $date): string {
    if (!$date) return '';
    $timestamp = strtotime($date);
    return $timestamp ? date('j M Y', $timestamp) : $date;
};
$savingPercent = static function (array $offer): ?int {
    $original = (float) ($offer['original_price'] ?? 0);
    $price = (float) ($offer['price'] ?? 0);
    if ($original <= 0 || $price < 0 || $price >= $original) return null;
    return (int) round((($original - $price) / $original) * 100);
};

$featuredOffer = $offers[0] ?? null;
$cardOffers = array_slice($offers, 1);
$heroImage = trim((string) ($sections['hero']['image'] ?? ''));
if ($heroImage === '' && $featuredOffer) $heroImage = trim((string) ($featuredOffer['image'] ?? ''));
$globalOrderUrl = safe_href(getOrderNowLink(), url('menu.php'));
$deliveryPlatforms = [
    'Talabat' => getSetting('talabat_link', getSetting('delivery_talabat_url', '')),
    'Careem' => getSetting('careem_link', getSetting('delivery_careem_url', '')),
    'Noon' => getSetting('noon_link', getSetting('delivery_snoonu_url', '')),
    'Keeta' => getSetting('keeta_link', ''),
];
$deliveryPlatforms = array_map(static fn(mixed $link): string => safe_href((string) $link, ''), $deliveryPlatforms);
$offersDividerIcon = renderIcon('divider_lotus', 'offers-inline-icon', '✦');
$offersFoodIcon = renderIcon('offers_food', 'offers-inline-icon', '♨');
$offersValueIcon = renderSectionIcon($sections['hero_benefit_value'] ?? [], 'offers-inline-icon', '◇');
$offersFreshIcon = renderSectionIcon($sections['hero_benefit_fresh'] ?? [], 'offers-inline-icon', '♨');
$offersDeliveryIcon = renderSectionIcon($sections['hero_benefit_delivery'] ?? [], 'offers-inline-icon', '↗');
$offersButtonIcon = renderIcon('button_arrow', 'offers-inline-icon', '✦');

require __DIR__ . '/includes/header.php';
?>
<section class="offers-page-hero">
    <div class="container offers-hero-grid">
        <div class="offers-hero-copy">
            <span class="offers-hero-rule" aria-hidden="true"><?= $offersDividerIcon ?></span>
            <h1><?= e($sectionText($sections, 'hero', 'title_en', $isArabic ? 'عروض تايفون' : 'ThaiFoon Offers', $isArabic)) ?></h1>
            <p><?= e($sectionText($sections, 'hero', 'body_en', $isArabic ? 'عروض شهية، مصنوعة من أجلك. استمتع بأطباق تايلاندية طازجة ووجبات كومبو وعروض لفترة محدودة.' : 'Enjoy fresh Thai favorites, combo meals, and limited-time deals from ThaiFoon by Warinda.', $isArabic)) ?></p>
            <div class="offers-hero-benefits"><span><?= $offersValueIcon ?> <small><?= $isArabic ? 'قيمة رائعة كل يوم' : 'Great Deals Every Day' ?></small></span><span><?= $offersFreshIcon ?> <small><?= $isArabic ? 'مكونات طازجة' : 'Fresh Ingredients' ?></small></span><span><?= $offersDeliveryIcon ?> <small><?= $isArabic ? 'تناول واستلام وتوصيل' : 'Dine-in, Takeaway & Delivery' ?></small></span></div>
        </div>
        <div class="offers-hero-media"><?php if ($heroImage || !empty($sections['hero']['image_mobile'])): ?><?= responsive_image_html(array_merge($sections['hero'] ?? [], ['image' => $heroImage]), $pageTitle) ?><?php else: ?><div class="offers-hero-placeholder" aria-hidden="true"><span><?= $offersFoodIcon ?></span></div><?php endif; ?><strong><?= $isArabic ? 'عروض شهية بانتظارك!' : 'Delicious Offers Await!' ?></strong></div>
    </div>
</section>

<main id="main-content" class="offers-page">
    <div class="container">
        <nav class="offers-mobile-nav" aria-label="<?= $isArabic ? 'أقسام العروض' : 'Offer sections' ?>"><a class="is-active" href="#featured-offer"><?= $offersDividerIcon ?> <span><?= $isArabic ? 'كل العروض' : 'All Offers' ?></span></a><a href="#more-offers"><?= $offersFoodIcon ?> <span><?= $isArabic ? 'عروض كومبو' : 'Combos' ?></span></a><a href="#more-offers"><?= $offersValueIcon ?> <span><?= $isArabic ? 'أفضل قيمة' : 'Great Value' ?></span></a><a href="#more-offers"><?= renderIcon('branch_clock', 'offers-inline-icon', '◷') ?> <span><?= $isArabic ? 'وقت محدود' : 'Limited Time' ?></span></a></nav>

        <?php if ($featuredOffer):
            $featuredOrderUrl = safe_href(trim((string) ($featuredOffer['order_link'] ?? '')), $globalOrderUrl);
            $featuredSaving = $savingPercent($featuredOffer);
        ?>
            <section class="featured-offer" id="featured-offer">
                <div class="featured-offer-copy">
                    <?php if ($featuredOffer['badge']): ?><span class="featured-offer-badge"><?= e($featuredOffer['badge']) ?></span><?php endif; ?>
                    <p class="featured-label"><?= $isArabic ? 'العرض المميز' : 'Featured Deal' ?></p>
                    <h2><?= e($localized($featuredOffer, 'title', $isArabic)) ?></h2>
                    <p><?= e($localized($featuredOffer, 'description', $isArabic)) ?></p>
                    <div class="featured-price"><?php if ($featuredOffer['price'] !== null): ?><small><?= $isArabic ? 'ابتداءً من' : 'From' ?></small><strong><?= e(formatPrice($featuredOffer['price'])) ?></strong><?php endif; ?><?php if ($featuredOffer['original_price'] !== null): ?><del><?= e(formatPrice($featuredOffer['original_price'])) ?></del><?php endif; ?></div>
                    <div class="featured-offer-footer"><?php if ($featuredOffer['valid_to']): ?><span><?= renderIcon('offer_validity', 'offers-inline-icon', '▣') ?> <?= $isArabic ? 'صالح حتى' : 'Valid until' ?> <strong><?= e($formatDate($featuredOffer['valid_to'])) ?></strong></span><?php else: ?><span><?= renderIcon('offer_validity', 'offers-inline-icon', '▣') ?> <?= $isArabic ? 'عرض مستمر' : 'Ongoing offer' ?></span><?php endif; ?><a href="<?= e($featuredOrderUrl) ?>" <?= str_starts_with($featuredOrderUrl, 'http') ? 'target="_blank" rel="noopener"' : '' ?>><?= $isArabic ? 'اطلب الآن' : 'Order Now' ?> <?= $offersButtonIcon ?></a></div>
                </div>
                <div class="featured-offer-image"><?php if ($featuredOffer['image']): ?><img src="<?= e(media_url($featuredOffer['image'])) ?>" alt="<?= e($localized($featuredOffer, 'title', $isArabic)) ?>"><?php else: ?><span aria-hidden="true"><?= $offersFoodIcon ?></span><?php endif; ?><?php if ($featuredSaving): ?><b><?= $isArabic ? 'وفر' : 'Save' ?><strong><?= $featuredSaving ?>%</strong></b><?php endif; ?></div>
            </section>
        <?php elseif (!$specialMenuItems): ?>
            <section class="offers-empty"><span aria-hidden="true"><?= $offersValueIcon ?></span><h2><?= $isArabic ? 'لا توجد عروض حالية' : 'No current offers' ?></h2><p><?= $isArabic ? 'تابعنا لمعرفة العروض الجديدة قريباً.' : 'Fresh new deals will appear here soon.' ?></p></section>
        <?php endif; ?>

        <?php if ($cardOffers): ?><section class="offers-list" id="more-offers"><div class="offers-section-title"><span></span><h2><?= $isArabic ? 'المزيد من العروض الشهية' : 'More Delicious Offers' ?></h2><span></span></div><div class="offers-card-grid">
            <?php foreach ($cardOffers as $offer):
                $orderUrl = safe_href(trim((string) ($offer['order_link'] ?? '')), $globalOrderUrl);
                $saving = $savingPercent($offer);
            ?>
                <article class="offer-card">
                    <div class="offer-card-image"><?php if ($offer['image']): ?><img src="<?= e(media_url($offer['image'])) ?>" alt="<?= e($localized($offer, 'title', $isArabic)) ?>" loading="lazy"><?php else: ?><span aria-hidden="true"><?= $offersFoodIcon ?></span><?php endif; ?><?php if ($offer['badge']): ?><b><?= e($offer['badge']) ?></b><?php endif; ?><?php if ($saving): ?><i><?= $isArabic ? 'وفر' : 'Save' ?> <?= $saving ?>%</i><?php endif; ?></div>
                    <div class="offer-card-body"><h3><?= e($localized($offer, 'title', $isArabic)) ?></h3><p><?= e($localized($offer, 'description', $isArabic)) ?></p><div class="offer-card-meta"><div><?php if ($offer['price'] !== null): ?><strong><?= e(formatPrice($offer['price'])) ?></strong><?php endif; ?><?php if ($offer['original_price'] !== null): ?><del><?= e(formatPrice($offer['original_price'])) ?></del><?php endif; ?></div><?php if ($offer['valid_to']): ?><small><?= renderIcon('offer_validity', 'offers-inline-icon', '▣') ?> <?= $isArabic ? 'حتى' : 'Valid until' ?><br><?= e($formatDate($offer['valid_to'])) ?></small><?php else: ?><small><?= renderIcon('offer_validity', 'offers-inline-icon', '▣') ?> <?= $isArabic ? 'عرض مستمر' : 'Ongoing' ?></small><?php endif; ?></div><a href="<?= e($orderUrl) ?>" <?= str_starts_with($orderUrl, 'http') ? 'target="_blank" rel="noopener"' : '' ?>><?= $isArabic ? 'اطلب الآن' : 'Order Now' ?> <?= $offersButtonIcon ?></a></div>
                </article>
            <?php endforeach; ?>
        </div></section><?php endif; ?>

        <?php if ($specialMenuItems): ?><section class="offers-list" id="menu-special-offers"><div class="offers-section-title"><span></span><h2><?= $isArabic ? 'عروض تايفون الخاصة' : 'ThaiFoon Special Offers' ?></h2><span></span></div><div class="offers-card-grid">
            <?php foreach ($specialMenuItems as $item):
                $itemName = $localized($item, 'name', $isArabic);
                $itemDescription = $localized($item, 'description', $isArabic);
            ?>
                <article class="offer-card">
                    <div class="offer-card-image"><?php if (!empty($item['image'])): ?><img src="<?= e(media_url($item['image'])) ?>" alt="<?= e($itemName) ?>" loading="lazy"><?php else: ?><span aria-hidden="true"><?= $offersFoodIcon ?></span><?php endif; ?><b><?= $isArabic ? 'خاص' : 'Special' ?></b></div>
                    <div class="offer-card-body"><h3><?= e($itemName) ?></h3><?php if ($itemDescription !== ''): ?><p><?= e($itemDescription) ?></p><?php endif; ?><div class="offer-card-meta"><div><strong><?= e(formatPrice($item['price'])) ?></strong></div></div><a href="<?= e($globalOrderUrl) ?>" <?= str_starts_with($globalOrderUrl, 'http') ? 'target="_blank" rel="noopener"' : '' ?>><?= $isArabic ? 'اطلب الآن' : 'Order Now' ?> <?= $offersButtonIcon ?></a></div>
                </article>
            <?php endforeach; ?>
        </div></section><?php endif; ?>

        <aside class="offers-terms"><span aria-hidden="true">i</span><p><?= e($sectionText($sections, 'terms_note', 'body_en', $isArabic ? 'العروض متاحة لتناول الطعام والاستلام والتوصيل في فروع مختارة. قد تختلف الأسعار حسب الفرع. العروض سارية حتى نفاد الكمية. تطبق الشروط والأحكام.' : 'Offers are available for dine-in, takeaway, and delivery at selected branches. Prices may vary by branch. Valid while stocks last. Terms and conditions apply.', $isArabic)) ?></p></aside>
    </div>
</main>

<section class="offers-order-cta"><div class="container"><div><span aria-hidden="true"><?= $offersDeliveryIcon ?></span><div><h2><?= e($sectionText($sections, 'order_cta', 'title_en', $isArabic ? 'هل ترغب بعرض؟ اطلب تايفون الآن' : 'Craving a Deal? Order ThaiFoon Now', $isArabic)) ?></h2><p><?= e($sectionText($sections, 'order_cta', 'body_en', $isArabic ? 'استمتع بتوصيل سريع أو استلام من أقرب فرع.' : 'Enjoy quick delivery or pickup from your nearest branch.', $isArabic)) ?></p></div></div><div class="offers-order-links"><?php foreach ($deliveryPlatforms as $name => $link): ?><?php if ($link): ?><a href="<?= e((string) $link) ?>" target="_blank" rel="noopener"><?= e($name) ?></a><?php else: ?><span><?= e($name) ?></span><?php endif; ?><?php endforeach; ?><a class="offers-order-button" href="<?= e($globalOrderUrl) ?>"><?= $isArabic ? 'اطلب الآن' : 'Order Now' ?> <?= $offersButtonIcon ?></a></div></div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
