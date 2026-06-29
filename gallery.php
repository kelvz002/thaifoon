<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$pageKey = 'gallery';
$pageTitle = 'ThaiFoon Gallery';
$pageDescription = 'A glimpse of ThaiFoon food, warm branches, and memorable dining moments.';
$language = currentLanguage();
$isArabic = $language === 'ar';
$galleryImages = [];
$sections = [];

try {
    foreach (getPageSections($pageKey) as $section) $sections[$section['section_key']] = $section;
    $statement = database()->prepare(
        "SELECT * FROM gallery
         WHERE status = :status AND category <> :hidden_category
         ORDER BY FIELD(category, 'food', 'branches', 'noodle_bar', 'drinks', 'desserts'), sort_order ASC, id ASC"
    );
    $statement->execute(['status' => 'active', 'hidden_category' => 'catering']);
    $galleryImages = $statement->fetchAll();
} catch (PDOException $exception) {
    error_log('Gallery page data could not be loaded: ' . $exception->getMessage());
}

$sectionText = static function (array $sections, string $key, string $field, string $fallback, bool $arabic): string {
    $localizedField = preg_replace('/_(en|ar)$/', '_' . ($arabic ? 'ar' : 'en'), $field) ?: $field;
    $value = trim((string) ($sections[$key][$localizedField] ?? ''));
    if ($value === '' && $localizedField !== $field) $value = trim((string) ($sections[$key][$field] ?? ''));
    return $value !== '' ? $value : $fallback;
};
$localizedTitle = static function (array $row, bool $arabic): string {
    $preferred = trim((string) ($row[$arabic ? 'title_ar' : 'title_en'] ?? ''));
    $fallback = trim((string) ($row[$arabic ? 'title_en' : 'title_ar'] ?? ''));
    return $preferred !== '' ? $preferred : $fallback;
};
$heroImage = trim((string) ($sections['hero']['image'] ?? ''));
if ($heroImage === '' && $galleryImages) $heroImage = trim((string) ($galleryImages[0]['image'] ?? ''));
$instagramUrl = safe_href(trim((string) getSetting('instagram', getSetting('instagram_url', ''))), '#gallery-grid');
$instagramHandle = trim((string) getSetting('instagram_handle', '')) ?: '@thaifoon';
$categories = $isArabic ? [
    'all'=>['✦','الكل'], 'food'=>['♨','الطعام'], 'branches'=>['▣','الفروع'], 'noodle_bar'=>['◒','بار النودلز'],
    'drinks'=>['▱','المشروبات'], 'desserts'=>['♨','الحلويات'], 'catering'=>['◇','الضيافة'],
] : [
    'all'=>['✦','All'], 'food'=>['♨','Food'], 'branches'=>['▣','Branches'], 'noodle_bar'=>['◒','Noodle Bar'],
    'drinks'=>['▱','Drinks'], 'desserts'=>['♨','Desserts'], 'catering'=>['◇','Catering'],
];
$categories = array_filter($categories, static fn(string $key): bool => $key !== 'catering', ARRAY_FILTER_USE_KEY);

require __DIR__ . '/includes/header.php';
?>
<section class="gallery-page-hero"><div class="container gallery-hero-grid"><div class="gallery-hero-copy"><span class="gallery-hero-rule" aria-hidden="true">✦</span><h1><?= e($sectionText($sections, 'hero', 'title_en', $isArabic ? 'معرض تايفون' : 'ThaiFoon Gallery', $isArabic)) ?></h1><p><?= e($sectionText($sections, 'hero', 'body_en', $isArabic ? 'لمحة عن أطباقنا التايلاندية الطازجة وفروعنا الدافئة ولحظات الطعام التي لا تُنسى.' : 'A look at our fresh Thai dishes, warm branches, and flavorful dining moments.', $isArabic)) ?></p></div><div class="gallery-hero-media"><?php if ($heroImage): ?><img src="<?= e(media_url($heroImage)) ?>" alt=""><?php else: ?><div class="gallery-hero-placeholder" aria-hidden="true"><span>TF</span></div><?php endif; ?></div></div></section>

<section class="gallery-page" data-gallery-page><div class="container"><nav class="gallery-filter-tabs" aria-label="<?= $isArabic ? 'فئات المعرض' : 'Gallery categories' ?>"><?php foreach ($categories as $key=>[$icon,$label]): ?><button class="<?= $key==='all'?'is-active':'' ?>" type="button" aria-pressed="<?= $key==='all'?'true':'false' ?>" data-gallery-filter="<?= e($key) ?>"><span aria-hidden="true"><?= e($icon) ?></span><strong><?= e($label) ?></strong></button><?php endforeach; ?></nav>
    <div class="gallery-masonry" id="gallery-grid" data-gallery-grid><?php foreach ($galleryImages as $index=>$item): $title=$localizedTitle($item,$isArabic);$alt=trim((string)($item['alt_text']??''))?:$title;?><figure class="gallery-item gallery-item-<?= ($index % 7) + 1 ?>" data-gallery-item data-category="<?= e($item['category']) ?>"><img src="<?= e(media_url($item['image'])) ?>" alt="<?= e($alt) ?>" loading="lazy"><button type="button" data-gallery-view data-image="<?= e(media_url($item['image'])) ?>" data-caption="<?= e($title) ?>" aria-label="<?= e(($isArabic?'عرض ':'View ') . ($title ?: ($isArabic?'الصورة':'image'))) ?>"><span aria-hidden="true">⌕</span></button><?php if ($title): ?><figcaption><?= e($title) ?></figcaption><?php endif; ?></figure><?php endforeach; ?></div>
    <div class="gallery-empty <?= $galleryImages ? '' : 'is-visible' ?>" data-gallery-empty><span aria-hidden="true">▧</span><h2><?= $isArabic ? 'لا توجد صور في هذه الفئة' : 'No images found' ?></h2><p><?= $isArabic ? 'ستظهر لحظات جديدة من تايفون هنا قريباً.' : 'Fresh ThaiFoon moments will appear here soon.' ?></p></div>
</div></section>

<section class="gallery-instagram"><div class="container"><div class="gallery-instagram-icon" aria-hidden="true">◎</div><div><h2><?= e($sectionText($sections, 'instagram_cta', 'title_en', $isArabic ? 'تابع تايفون على إنستغرام' : 'Follow ThaiFoon on Instagram', $isArabic)) ?></h2><p><?= e($sectionText($sections, 'instagram_cta', 'body_en', $isArabic ? 'المزيد من التحديثات واللقطات خلف الكواليس والأطباق الجديدة واللحظات الخاصة.' : 'More updates, behind-the-scenes moments, new dishes, and special memories.', $isArabic)) ?></p><a href="<?= e($instagramUrl) ?>" <?= str_starts_with($instagramUrl,'http')?'target="_blank" rel="noopener"':'' ?>><?= $isArabic ? 'تابعنا' : 'Follow Us' ?> <?= e($instagramHandle) ?></a></div><div class="gallery-instagram-thumbs"><?php foreach (array_slice($galleryImages,0,4) as $item): ?><img src="<?= e(media_url($item['image'])) ?>" alt="<?= e($localizedTitle($item,$isArabic) ?: $pageTitle) ?>" loading="lazy"><?php endforeach; ?></div></div></section>

<dialog class="gallery-lightbox" data-gallery-lightbox><button type="button" data-gallery-close aria-label="<?= $isArabic ? 'إغلاق' : 'Close' ?>">×</button><img alt=""><p></p></dialog>
<?php require __DIR__ . '/includes/footer.php'; ?>
