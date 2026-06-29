<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/api/form-utils.php';

public_form_start_session();
$_SESSION['contact_csrf'] ??= bin2hex(random_bytes(32));
$formFlash = $_SESSION['contact_form_message'] ?? null;
unset($_SESSION['contact_form_message']);

$pageKey = 'contact';
$pageTitle = 'Contact ThaiFoon';
$pageDescription = 'Contact ThaiFoon for questions, feedback, branch inquiries, or special requests.';
$language = currentLanguage();
$isArabic = $language === 'ar';
$sections = [];
$branches = [];
$faqs = [];

try {
    foreach (getPageSections($pageKey) as $section) {
        $sections[$section['section_key']] = $section;
    }

    $branchStatement = database()->prepare(
        'SELECT * FROM branches WHERE status = :status ORDER BY sort_order ASC, id ASC LIMIT 3'
    );
    $branchStatement->execute(['status' => 'active']);
    $branches = $branchStatement->fetchAll();
} catch (PDOException $exception) {
    error_log('Contact page data could not be loaded: ' . $exception->getMessage());
}

try {
    $faqStatement = database()->prepare(
        'SELECT * FROM faqs WHERE page_key = :page_key AND status = :status ORDER BY sort_order ASC, id ASC'
    );
    $faqStatement->execute(['page_key' => $pageKey, 'status' => 'active']);
    $faqs = $faqStatement->fetchAll();
} catch (PDOException $exception) {
    error_log('Contact FAQs could not be loaded: ' . $exception->getMessage());
}

$sectionText = static function (array $sections, string $key, string $field, string $fallback, bool $arabic): string {
    $localizedField = preg_replace('/_(en|ar)$/', '_' . ($arabic ? 'ar' : 'en'), $field) ?: $field;
    $value = trim((string) ($sections[$key][$localizedField] ?? ''));
    if ($value === '' && $localizedField !== $field) {
        $value = trim((string) ($sections[$key][$field] ?? ''));
    }

    return $value !== '' ? $value : $fallback;
};

$sectionAlt = static function (array $sections, string $key, string $fallback, bool $arabic): string {
    $field = $arabic ? 'image_alt_ar' : 'image_alt_en';
    $value = trim((string) ($sections[$key][$field] ?? ''));
    if ($value === '' && $field !== 'image_alt_en') {
        $value = trim((string) ($sections[$key]['image_alt_en'] ?? ''));
    }

    return $value !== '' ? $value : $fallback;
};

$localized = static function (array $row, string $field, bool $arabic): string {
    $preferred = trim((string) ($row[$field . ($arabic ? '_ar' : '_en')] ?? ''));
    $fallback = trim((string) ($row[$field . ($arabic ? '_en' : '_ar')] ?? ''));

    return $preferred !== '' ? $preferred : $fallback;
};

$safeButtonLink = static function (array $sections, string $key, string $fallback): string {
    $link = trim((string) ($sections[$key]['button_link'] ?? ''));
    if ($link === '') {
        $link = $fallback;
    }

    return safe_href($link, $fallback);
};

$sectionMedia = static function (array $section, array $fields): string {
    foreach ($fields as $field) {
        $value = trim((string) ($section[$field] ?? ''));
        if ($value !== '') {
            return $value;
        }
    }

    return '';
};

$contactEmail = trim((string) getSetting('primary_email', getSetting('contact_email', ''))) ?: 'hello@thaifoon.com';
$contactPhone = trim((string) getSetting('primary_phone', getSetting('contact_phone', ''))) ?: '+974 4000 1234';
$whatsapp = trim((string) getSetting('whatsapp_number', ''));
$heroSection = $sections['hero'] ?? [];
$heroTitle = $sectionText($sections, 'hero', 'title_en', $isArabic ? 'تواصل مع تايفون' : 'Contact ThaiFoon', $isArabic);
$heroFallback = $isArabic
    ? 'لديك سؤال أو طلب ضيافة أو استفسار عن فرع أو ملاحظة؟ يسعدنا أن نسمع منك.'
    : 'Have a question, catering request, branch inquiry, or feedback? We would love to hear from you.';
$heroBody = $sectionText($sections, 'hero', 'subtitle_en', '', $isArabic);
if ($heroBody === '') {
    $heroBody = $sectionText($sections, 'hero', 'body_en', $heroFallback, $isArabic);
}
$heroBackground = $sectionMedia($heroSection, ['background_image', 'desktop_image', 'image']);
$heroMobileBackground = $sectionMedia($heroSection, ['mobile_background_image', 'mobile_image', 'image_mobile', 'background_image', 'desktop_image', 'image']);
$heroImageHtml = $heroBackground === ''
    ? responsive_image_html($heroSection, $sectionAlt($sections, 'hero', $heroTitle, $isArabic), 'contact-hero-img')
    : '';

$formSection = $sections['contact_form'] ?? [];
$branchSection = $sections['branch_shortcut'] ?? [];
$socialSection = $sections['social_strip'] ?? [];
$faqSection = $sections['faq'] ?? [];
$featureSection = $sections['image_feature'] ?? [];
$featureTitle = $sectionText($sections, 'image_feature', 'title_en', $isArabic ? 'داخل تايفون' : 'Inside ThaiFoon', $isArabic);
$featureBody = $sectionText($sections, 'image_feature', 'body_en', $isArabic ? 'مساحات دافئة، أطباق طازجة، وضيافة تايلاندية مريحة.' : 'Warm interiors, fresh dishes, and friendly Thai hospitality.', $isArabic);
$featureImageHtml = responsive_image_html($featureSection, $sectionAlt($sections, 'image_feature', $featureTitle, $isArabic), 'contact-feature-img', true);
$featureBackground = $sectionMedia($featureSection, ['background_image']);
$featureMobileBackground = $sectionMedia($featureSection, ['mobile_background_image', 'background_image']);

$socialLinks = [
    ['Instagram', 'IG', trim((string) getSetting('instagram', getSetting('instagram_url', '')))],
    ['Facebook', 'FB', trim((string) getSetting('facebook', getSetting('facebook_url', '')))],
    ['TikTok', 'TT', trim((string) getSetting('tiktok', getSetting('tiktok_url', '')))],
    ['YouTube', 'YT', trim((string) getSetting('youtube', getSetting('youtube_url', '')))],
];
$socialLinks = array_values(array_filter($socialLinks, static fn(array $item): bool => safe_href((string) $item[2], '') !== ''));
$dividerIcon = renderIcon('divider_lotus', 'contact-inline-icon', '♧');
$buttonArrowIcon = renderIcon('button_arrow', 'contact-inline-icon', '↗');
$branchPhoneIcon = renderIcon('branch_phone', 'contact-inline-icon contact-meta-icon', '&#9742;');
$branchClockIcon = renderIcon('branch_clock', 'contact-inline-icon contact-meta-icon', '&#9719;');
$branchCallIcon = renderIcon('branch_call', 'contact-inline-icon contact-action-icon', '&#9742;');
$branchMapIcon = renderIcon('branch_location', 'contact-inline-icon contact-action-icon', '&#9906;');

if (!$faqs) {
    $faqs = $isArabic ? [
        ['question_ar' => 'هل تقدمون خدمة التوصيل؟', 'answer_ar' => 'نعم، التوصيل متاح عبر شركائنا وفروع مختارة.'],
        ['question_ar' => 'هل تتوفر خيارات نباتية أو خالية من الغلوتين؟', 'answer_ar' => 'نوفر أطباقاً مناسبة للنباتيين وخيارات قابلة للتخصيص. يرجى التواصل مع الفرع للاستفسار عن مسببات الحساسية.'],
        ['question_ar' => 'هل يمكنني تخصيص طبق النودلز؟', 'answer_ar' => 'بالتأكيد. اختر نوع النودلز والبروتين والصلصة أو الشوربة ومستوى الحرارة.'],
        ['question_ar' => 'هل تقدمون الضيافة للفعاليات؟', 'answer_ar' => 'خدمة الضيافة قادمة قريباً. للطلبات الخاصة، أرسل لنا رسالة وسيقوم فريقنا بالمساعدة.'],
        ['question_ar' => 'كيف يمكنني تقديم ملاحظة أو شكوى؟', 'answer_ar' => 'استخدم نموذج التواصل في هذه الصفحة مع ذكر الفرع والتاريخ وتفاصيل الطلب إن وجدت.'],
    ] : [
        ['question_en' => 'Do you offer delivery?', 'answer_en' => 'Yes. Delivery is available through our delivery partners and selected branches.'],
        ['question_en' => 'Do you have vegetarian or gluten-free options?', 'answer_en' => 'We offer vegetarian-friendly dishes and customizable bowls. Please contact the branch for allergen guidance.'],
        ['question_en' => 'Can I customize my noodle bowl?', 'answer_en' => 'Absolutely. Choose your noodle, protein, sauce or soup, and spice level.'],
        ['question_en' => 'Do you provide catering for events?', 'answer_en' => 'Catering is coming soon. For special requests, please send us a message and our team will assist.'],
        ['question_en' => 'How can I give feedback or make a complaint?', 'answer_en' => 'Use the contact form on this page and include the branch, date, and order details if available.'],
    ];
}

$contactDynamicRules = [];
if ($heroBackground !== '') {
    $encoded = json_encode(media_url($heroBackground), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    if (is_string($encoded)) {
        $contactDynamicRules[] = '.contact-page .contact-hero{--contact-hero-bg:url(' . $encoded . ');}';
    }
}
if ($heroMobileBackground !== '' && $heroMobileBackground !== $heroBackground) {
    $encoded = json_encode(media_url($heroMobileBackground), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    if (is_string($encoded)) {
        $contactDynamicRules[] = '@media (max-width:767px){.contact-page .contact-hero{--contact-hero-bg:url(' . $encoded . ');}}';
    }
}
if ($featureBackground !== '') {
    $encoded = json_encode(media_url($featureBackground), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    if (is_string($encoded)) {
        $contactDynamicRules[] = '.contact-page .contact-feature-image{--contact-feature-bg:url(' . $encoded . ');}';
    }
}
if ($featureMobileBackground !== '' && $featureMobileBackground !== $featureBackground) {
    $encoded = json_encode(media_url($featureMobileBackground), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    if (is_string($encoded)) {
        $contactDynamicRules[] = '@media (max-width:767px){.contact-page .contact-feature-image{--contact-feature-bg:url(' . $encoded . ');}}';
    }
}

require __DIR__ . '/includes/header.php';
?>
<?php if ($contactDynamicRules): ?><style id="contact-page-dynamic-media"><?= implode('', $contactDynamicRules) ?></style><?php endif; ?>
<div class="contact-page contact-body">
    <section class="contact-hero contact-hero-section contact-page-hero"<?= cms_section_attrs($heroSection) ?>>
        <div class="contact-hero-layout contact-hero-content">
            <div class="contact-hero-copy">
                <div class="contact-hero-copy-inner">
                <h1><?= e($heroTitle) ?></h1>
                    <div class="contact-lotus-divider" aria-hidden="true"><span></span><b><?= renderSectionIcon($faqSection, 'contact-inline-icon', $dividerIcon) ?></b><span></span></div>
                <p><?= e($heroBody) ?></p>
                </div>
            </div>
            <div class="contact-hero-media" aria-hidden="<?= $heroBackground !== '' ? 'true' : 'false' ?>">
                <?php if ($heroImageHtml): ?>
                    <?= $heroImageHtml ?>
                <?php elseif ($heroBackground === ''): ?>
                    <div class="contact-image-placeholder" aria-hidden="true"><span>TF</span></div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <section class="contact-card-section">
        <div class="container contact-main-grid contact-card-grid">
            <form class="contact-card contact-form-card" id="contact-form" method="post" action="<?= e(url('api/submit-contact.php')) ?>" data-contact-form novalidate<?= cms_section_attrs($formSection) ?>>
                <div class="contact-card-title"><span aria-hidden="true"><?= renderSectionIcon($formSection, 'contact-inline-icon', $dividerIcon) ?></span><h2><?= e($sectionText($sections, 'contact_form', 'title_en', $isArabic ? 'أرسل لنا رسالة' : 'Send Us a Message', $isArabic)) ?></h2></div>
                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['contact_csrf']) ?>">
                <label class="contact-website-field" aria-hidden="true">Website<input type="text" name="website" tabindex="-1" autocomplete="off"></label>
                <div class="contact-form-message <?= is_array($formFlash) ? 'is-' . e($formFlash['type'] ?? 'error') : '' ?>" role="status" aria-live="polite" data-contact-message><?= is_array($formFlash) ? e($formFlash['message'] ?? '') : '' ?></div>
                <div class="contact-form-grid">
                    <label><span><?= $isArabic ? 'الاسم الكامل' : 'Full Name' ?></span><input type="text" name="name" maxlength="190" required autocomplete="name"><small data-contact-error="name"></small></label>
                    <label><span><?= $isArabic ? 'البريد الإلكتروني' : 'Email Address' ?></span><input type="email" name="email" maxlength="190" required autocomplete="email"><small data-contact-error="email"></small></label>
                    <label><span><?= $isArabic ? 'رقم الهاتف' : 'Phone Number' ?></span><input type="tel" name="phone" maxlength="50" autocomplete="tel"><small data-contact-error="phone"></small></label>
                    <label><span><?= $isArabic ? 'الموضوع' : 'Subject' ?></span><input type="text" name="subject" maxlength="255" required><small data-contact-error="subject"></small></label>
                    <label class="contact-form-wide"><span><?= $isArabic ? 'الرسالة' : 'Message' ?></span><textarea name="message" rows="8" maxlength="5000" required placeholder="<?= e($isArabic ? 'اكتب رسالتك هنا...' : 'Type your message here...') ?>"></textarea><small data-contact-error="message"></small></label>
                </div>
                <button class="contact-submit-button" type="submit"><span><?= e($sectionText($sections, 'contact_form', 'button_text_en', $isArabic ? 'إرسال الرسالة' : 'Send Message', $isArabic)) ?></span><b aria-hidden="true"><?= $buttonArrowIcon ?></b></button>
            </form>

            <?php if (isSettingEnabled('show_branch_shortcut', true)): ?><aside class="contact-card contact-branch-card"<?= cms_section_attrs($branchSection) ?>>
                <div class="contact-card-title"><span aria-hidden="true"><?= renderSectionIcon($branchSection, 'contact-inline-icon', $dividerIcon) ?></span><h2><?= e($sectionText($sections, 'branch_shortcut', 'title_en', $isArabic ? 'تواصل مع فرع' : 'Branch Contact Shortcut', $isArabic)) ?></h2></div>
                <div class="contact-branch-list">
                    <?php if (!$branches): ?><p class="contact-empty"><?= $isArabic ? 'ستظهر تفاصيل الفروع هنا قريباً.' : 'Branch details will appear here soon.' ?></p><?php endif; ?>
                    <?php foreach ($branches as $branch):
                        $branchName = $localized($branch, 'name', $isArabic);
                        $branchAddress = $localized($branch, 'address', $isArabic);
                        $branchHours = $localized($branch, 'opening_hours', $isArabic);
                        $branchPhone = trim((string) ($branch['phone'] ?? ''));
                        $phoneHref = preg_replace('/[^+0-9]/', '', $branchPhone);
                        $mapLink = safe_href((string) ($branch['google_maps_link'] ?? ''), '');
                    ?>
                        <article class="contact-branch-item">
                            <?php if (!empty($branch['image'])): ?><img src="<?= e(media_url((string) $branch['image'])) ?>" alt="<?= e($branchName) ?>" loading="lazy"><?php else: ?><div class="contact-branch-placeholder" aria-hidden="true">TF</div><?php endif; ?>
                            <div>
                                <h3><?= e($branchName) ?></h3>
                                <?php if ($branchAddress): ?><p><?= e($branchAddress) ?></p><?php endif; ?>
                                <?php if ($branchPhone): ?><small class="contact-branch-meta"><?= $branchPhoneIcon ?> <?= e($branchPhone) ?></small><?php endif; ?>
                                <?php if ($branchHours): ?><small class="contact-branch-meta"><?= $branchClockIcon ?> <?= e($branchHours) ?></small><?php endif; ?>
                            </div>
                            <nav aria-label="<?= e($branchName) ?>">
                                <?php if ($phoneHref): ?><a class="contact-call-button" href="tel:<?= e($phoneHref) ?>" aria-label="<?= e($isArabic ? 'اتصل' : 'Call') ?>"><?= $branchCallIcon ?></a><?php endif; ?>
                                <?php if ($mapLink): ?><a class="contact-map-button" href="<?= e($mapLink) ?>" target="_blank" rel="noopener" aria-label="<?= e($isArabic ? 'الخريطة' : 'Map') ?>"><?= $branchMapIcon ?></a><?php endif; ?>
                            </nav>
                        </article>
                    <?php endforeach; ?>
                </div>
                <a class="contact-branches-button" href="<?= e($safeButtonLink($sections, 'branch_shortcut', url('branches.php'))) ?>"><?= e($sectionText($sections, 'branch_shortcut', 'button_text_en', $isArabic ? 'عرض جميع الفروع' : 'View All Branches', $isArabic)) ?> <span aria-hidden="true">→</span></a>
            </aside><?php endif; ?>
        </div>
    </section>

    <?php if (isSettingEnabled('show_social_strip', true)): ?><section class="contact-social-strip"<?= cms_section_attrs($socialSection) ?>>
        <div class="container contact-social-card">
            <div class="contact-social-heading"><span></span><h2><?= e($sectionText($sections, 'social_strip', 'title_en', $isArabic ? 'تابع تايفون' : 'Follow ThaiFoon', $isArabic)) ?></h2><span></span></div>
            <?php if ($socialLinks): ?>
                <div class="contact-social-links">
                    <?php foreach ($socialLinks as [$name, $mark, $link]): $socialIcon = renderIcon('social_' . strtolower($name), 'contact-social-icon', e($mark)); ?>
                        <a href="<?= e(safe_href((string) $link)) ?>" target="_blank" rel="noopener"><b><?= $socialIcon ?></b><span><?= e($name) ?></span></a>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="contact-empty"><?= $isArabic ? 'ستظهر روابط التواصل الاجتماعي هنا بعد إضافتها من الإعدادات.' : 'Social links will appear here after they are added in Website Settings.' ?></p>
            <?php endif; ?>
        </div>
    </section><?php endif; ?>

    <section class="contact-faq-feature-section">
        <div class="container contact-lower-grid contact-faq-feature-grid">
            <div class="contact-faq contact-faq-wrap"<?= cms_section_attrs($faqSection) ?>>
                <div class="contact-faq-heading">
                    <h2><?= e($sectionText($sections, 'faq', 'title_en', $isArabic ? 'الأسئلة الشائعة' : 'Frequently Asked Questions', $isArabic)) ?></h2>
                    <div class="contact-lotus-divider" aria-hidden="true"><span></span><b><?= renderSectionIcon($heroSection, 'contact-inline-icon', $dividerIcon) ?></b><span></span></div>
                </div>
                <div class="contact-faq-list">
                    <?php foreach ($faqs as $index => $faq):
                        $question = $localized($faq, 'question', $isArabic);
                        $answer = $localized($faq, 'answer', $isArabic);
                    ?>
                        <article>
                            <h5 class="contact-faq-question"><button type="button" aria-expanded="false" data-faq-toggle><span><?= e($question) ?></span><b aria-hidden="true">+</b></button></h5>
                            <div><p><?= e($answer) ?></p></div>
                        </article>
                    <?php endforeach; ?>
                </div>
            </div>

            <aside class="contact-feature-image"<?= cms_section_attrs($featureSection) ?>>
                <?php if ($featureImageHtml): ?>
                    <?= $featureImageHtml ?>
                <?php elseif ($featureBackground === ''): ?>
                    <div class="contact-feature-placeholder" aria-hidden="true"><strong>Fresh Noodles</strong><span>Bold Flavors</span><em>Warm Hospitality</em></div>
                <?php endif; ?>
                <div class="contact-feature-caption">
                    <h2><?= e($featureTitle) ?></h2>
                    <p><?= e($featureBody) ?></p>
                </div>
            </aside>
        </div>
    </section>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
