<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/api/form-utils.php';

public_form_start_session();
$_SESSION['franchise_csrf'] ??= bin2hex(random_bytes(32));
$formFlash = $_SESSION['franchise_form_message'] ?? null;
unset($_SESSION['franchise_form_message']);

$pageKey = 'franchise';
$pageTitle = 'Franchise Opportunities';
$pageDescription = 'Learn about ThaiFoon franchise opportunities.';
$language = currentLanguage();
$isArabic = $language === 'ar';
$sections = [];

try {
    foreach (getPageSections($pageKey) as $section) {
        $sections[$section['section_key']] = $section;
    }
} catch (PDOException $exception) {
    error_log('Franchise page sections could not be loaded: ' . $exception->getMessage());
}

$sectionText = static function (array $sections, string $key, string $field, string $fallback, bool $arabic): string {
    $localizedField = preg_replace('/_(en|ar)$/', '_' . ($arabic ? 'ar' : 'en'), $field) ?: $field;
    $value = trim((string) ($sections[$key][$localizedField] ?? ''));
    if ($value === '' && $localizedField !== $field) {
        $value = trim((string) ($sections[$key][$field] ?? ''));
    }
    return $value !== '' ? $value : $fallback;
};
$sectionImage = static fn(array $sections, string $key): string => trim((string) ($sections[$key]['image'] ?? ''));
$heroImage = $sectionImage($sections, 'hero') ?: $sectionImage($sections, 'intro');

require __DIR__ . '/includes/header.php';
?>
<section class="franchise-page-hero">
    <div class="container franchise-hero-grid">
        <div class="franchise-hero-copy">
            <span class="franchise-hero-rule" aria-hidden="true">✦</span>
        <span class="eyebrow"><?= e($sectionText($sections, 'hero', 'subtitle_en', $isArabic ? 'انمُ مع تايفون' : 'Grow with ThaiFoon', $isArabic)) ?></span>
        <h1><?= e($sectionText($sections, 'hero', 'title_en', $isArabic ? 'فرص امتياز تايفون' : 'Franchise Opportunities', $isArabic)) ?></h1>
        <p><?= e($sectionText($sections, 'hero', 'body_en', $isArabic ? 'قدّم النكهات التايلاندية الطازجة والضيافة الدافئة لمجتمعك.' : 'Bring fresh Thai flavors and warm hospitality to your community.', $isArabic)) ?></p>
        <a class="button cms-button" href="#franchise-form"><?= e($sectionText($sections, 'hero', 'button_text_en', $isArabic ? 'سجل اهتمامك' : 'Register Interest', $isArabic)) ?></a>
        </div>
        <div class="franchise-hero-media">
            <?php if ($heroImage || !empty($sections['hero']['image_mobile'])): ?>
                <?= responsive_image_html(array_merge($sections['hero'] ?? [], ['image' => $heroImage]), $pageTitle) ?>
            <?php else: ?>
                <div class="franchise-hero-placeholder" aria-hidden="true"><span>TF</span></div>
            <?php endif; ?>
        </div>
    </div>
</section>

<section class="page-shell franchise-intro">
    <div class="container placeholder-card">
        <?php if ($sectionImage($sections, 'intro')): ?>
            <img class="franchise-intro-image" src="<?= e(media_url($sectionImage($sections, 'intro'))) ?>" alt="">
        <?php endif; ?>
        <h2><?= e($sectionText($sections, 'intro', 'title_en', $isArabic ? 'شاركنا نمو ThaiFoon' : 'Partner with ThaiFoon', $isArabic)) ?></h2>
        <p><?= e($sectionText($sections, 'intro', 'body_en', $isArabic ? 'نبحث عن شركاء يؤمنون بالطعام الطازج والخدمة الدافئة وتجربة الضيافة التايلاندية الحديثة.' : 'We are looking for partners who believe in fresh food, warm service, and a modern Thai hospitality experience.', $isArabic)) ?></p>
    </div>
</section>

<section class="page-shell franchise-inquiry" id="franchise-form">
    <div class="container placeholder-card">
        <h2><?= e($sectionText($sections, 'inquiry_form', 'title_en', $isArabic ? 'أخبرنا عن اهتمامك' : 'Tell Us About Your Interest', $isArabic)) ?></h2>
        <p><?= e($sectionText($sections, 'inquiry_form', 'body_en', $isArabic ? 'أرسل التفاصيل وسيتواصل معك فريقنا لمناقشة الفرصة.' : 'Share your details and our team will contact you to discuss the opportunity.', $isArabic)) ?></p>
        <form class="contact-form" method="post" action="<?= e(url('api/submit-franchise.php')) ?>" novalidate>
            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['franchise_csrf']) ?>">
            <label class="contact-website-field" aria-hidden="true">Website<input type="text" name="website" tabindex="-1" autocomplete="off"></label>
            <div class="contact-form-message <?= is_array($formFlash) ? 'is-' . e($formFlash['type'] ?? 'error') : '' ?>" role="status" aria-live="polite"><?= is_array($formFlash) ? e($formFlash['message'] ?? '') : '' ?></div>
            <div class="contact-form-grid">
                <label><span><?= $isArabic ? 'الاسم' : 'Name' ?> *</span><input type="text" name="name" maxlength="190" required autocomplete="name"></label>
                <label><span><?= $isArabic ? 'الشركة' : 'Company' ?></span><input type="text" name="company" maxlength="190" autocomplete="organization"></label>
                <label><span><?= $isArabic ? 'البريد الإلكتروني' : 'Email' ?> *</span><input type="email" name="email" maxlength="190" required autocomplete="email"></label>
                <label><span><?= $isArabic ? 'الهاتف' : 'Phone' ?> *</span><input type="tel" name="phone" maxlength="50" required autocomplete="tel"></label>
                <label><span><?= $isArabic ? 'الدولة / المدينة' : 'Country / City' ?> *</span><input type="text" name="country_city" maxlength="190" required></label>
                <label><span><?= $isArabic ? 'الاهتمام الاستثماري' : 'Investment Interest' ?> *</span><input type="text" name="investment_interest" maxlength="255" required placeholder="<?= $isArabic ? 'مثال: فرع واحد، منطقة متعددة' : 'Example: single branch, multi-location area' ?>"></label>
                <label class="contact-form-wide"><span><?= $isArabic ? 'الرسالة' : 'Message' ?> *</span><textarea name="message" rows="6" maxlength="5000" required></textarea></label>
            </div>
            <button type="submit"><span><?= $isArabic ? 'إرسال طلب الامتياز' : 'Send Franchise Inquiry' ?></span><b aria-hidden="true">→</b></button>
        </form>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
