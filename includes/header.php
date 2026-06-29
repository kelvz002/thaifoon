<?php

declare(strict_types=1);

require_once __DIR__ . '/functions.php';

if (isset($_GET['lang']) && in_array($_GET['lang'], ['en', 'ar'], true)) {
    $cookiePath = (string) (parse_url(SITE_URL, PHP_URL_PATH) ?: '/');
    $cookiePath = $cookiePath === '' ? '/' : $cookiePath;
    setcookie('thaifoon_lang', $_GET['lang'], [
        'expires' => time() + 31536000,
        'path' => $cookiePath,
        'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
        'httponly' => false,
        'samesite' => 'Lax',
    ]);
    $_COOKIE['thaifoon_lang'] = $_GET['lang'];
}

$language = currentLanguage();
$isArabic = $language === 'ar';
$pageKey = $pageKey ?? currentPageKey();
$siteName = (string) getSetting('site_name', APP_NAME);
$logoUrl = media_url((string) getSetting('logo', ''), 'assets/images/logo/thaifoon-logo.png');
$favicon = (string) getSetting('favicon', '');
$orderUrl = getOrderNowLink();
$mobileOrderBadge = trim((string) getSetting('mobile_order_badge', '2'));
$showLanguageSwitcher = isSettingEnabled('show_language_switcher', true);
$showOrderButton = isSettingEnabled('show_order_now_button', true);
$labels = $isArabic ? [
    'home'=>'الرئيسية','menu'=>'القائمة','noodle'=>'بار النودلز','branches'=>'الفروع','offers'=>'العروض',
    'catering'=>'الضيافة','about'=>'من نحن','contact'=>'اتصل بنا','order'=>'اطلب الآن','toggle'=>'فتح القائمة',
    'announcement'=>'مذاق تايلاندي طازج. توصيل سريع. اطلب الآن!',
] : [
    'home'=>'Home','menu'=>'Menu','noodle'=>'Noodle Bar','branches'=>'Branches','offers'=>'Offers',
    'catering'=>'Catering','about'=>'About','contact'=>'Contact','order'=>'Order Now','toggle'=>'Open menu',
    'announcement'=>'Fresh Thai. Fast Delivery. Order Now!',
];
$navigation = [
    ['file'=>'index.php','label'=>$labels['home']], ['file'=>'menu.php','label'=>$labels['menu']],
    ['file'=>'noodle-bar.php','label'=>$labels['noodle']], ['file'=>'branches.php','label'=>$labels['branches']],
    ['file'=>'offers.php','label'=>$labels['offers']],
    ['file'=>'about.php','label'=>$labels['about']], ['file'=>'contact.php','label'=>$labels['contact']],
];
$headerNavigation = getNavigationMenu('header_main');
$mobileNavigation = getNavigationMenu('mobile_main') ?: $headerNavigation;
if (maintenanceModeActive()) {
    $maintenanceTitle = trim((string) getSetting('maintenance_title', 'ThaiFoon is getting a fresh update'));
    $maintenanceMessage = trim((string) getSetting('maintenance_message', 'We are preparing something delicious. Please check back soon.'));
    http_response_code(503);
    header('Retry-After: 3600');
    ?><!doctype html>
<html lang="<?= e($language) ?>" dir="<?= $isArabic ? 'rtl' : 'ltr' ?>">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex, nofollow"><title><?= e($maintenanceTitle) ?></title><link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>"></head>
<body class="<?= $isArabic ? 'is-rtl' : 'is-ltr' ?> page-maintenance"><main class="error-page"><div class="container"><section class="error-card"><img src="<?= e($logoUrl) ?>" alt="<?= e($siteName) ?>"><h1><?= e($maintenanceTitle) ?></h1><p><?= e($maintenanceMessage) ?></p></section></div></main></body></html><?php
    exit;
}
?>
<!doctype html>
<html lang="<?= e($language) ?>" dir="<?= $isArabic ? 'rtl' : 'ltr' ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php renderMetaTags($pageKey); ?>
    <?php if ($favicon): ?><link rel="icon" href="<?= e(media_url($favicon)) ?>"><?php endif; ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Dancing+Script:wght@600&family=Playfair+Display:wght@600;700&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <?php if (safeGoogleFontsUrl() !== ''): ?><link href="<?= e(safeGoogleFontsUrl()) ?>" rel="stylesheet"><?php endif; ?>
    <link rel="stylesheet" href="<?= e(asset_versioned('css/style.css')) ?>">
    <?php renderTypographyVariables(); ?>
    <?php renderCmsResponsiveMediaStyles($pageKey, is_array($sections ?? null) ? $sections : []); ?>
    <?php renderHeadScripts(); ?>
</head>
<body class="<?= $isArabic ? 'is-rtl' : 'is-ltr' ?> page-<?= e(str_replace('_', '-', $pageKey)) ?>">
<?php renderBodyStartScripts(); ?>
<a class="skip-link" href="#main-content"><?= $isArabic ? 'انتقل إلى المحتوى' : 'Skip to content' ?></a>
<div class="announcement"><a href="<?= e(safe_href($orderUrl)) ?>"><span aria-hidden="true">♨</span> <?= e($labels['announcement']) ?> <span aria-hidden="true">›</span></a></div>
<header class="site-header" data-site-header>
    <div class="container header-inner">
        <a class="brand" href="<?= e(url('index.php')) ?>" aria-label="<?= e($siteName) ?>">
            <img src="<?= e($logoUrl) ?>" alt="<?= e($siteName) ?>">
        </a>

        <nav class="primary-nav" id="primary-navigation" aria-label="<?= $isArabic ? 'التنقل الرئيسي' : 'Primary navigation' ?>" data-primary-nav>
            <?php foreach ($headerNavigation as $item): $active = navigation_item_active_class($item); $classes = trim('desktop-nav-item ' . $active . ' ' . (string) ($item['css_class'] ?? '')); $target = (string) ($item['target'] ?? '_self'); ?>
                <a class="<?= e($classes) ?>" href="<?= e(navigation_item_href_url($item)) ?>" <?= $active ? 'aria-current="page"' : '' ?> <?= $target === '_blank' ? 'target="_blank" rel="noopener"' : '' ?>><?= e(navigation_item_label($item, $isArabic)) ?></a>
            <?php endforeach; ?>
            <?php foreach ($mobileNavigation as $item): $active = navigation_item_active_class($item); $classes = trim('mobile-nav-item ' . $active . ' ' . (string) ($item['css_class'] ?? '')); $target = (string) ($item['target'] ?? '_self'); ?>
                <a class="<?= e($classes) ?>" href="<?= e(navigation_item_href_url($item)) ?>" <?= $active ? 'aria-current="page"' : '' ?> <?= $target === '_blank' ? 'target="_blank" rel="noopener"' : '' ?>><?= e(navigation_item_label($item, $isArabic)) ?></a>
            <?php endforeach; ?>
            <?php if ($showLanguageSwitcher): ?><div class="mobile-nav-language" aria-label="Language"><a class="<?= $language === 'en' ? 'is-current' : '' ?>" href="<?= e(languageUrl('en')) ?>">EN</a><span>|</span><a class="<?= $language === 'ar' ? 'is-current' : '' ?>" href="<?= e(languageUrl('ar')) ?>">AR</a></div><?php endif; ?>
        </nav>

        <div class="header-actions">
            <?php if ($showLanguageSwitcher): ?><div class="language-switch" aria-label="Language"><a class="<?= $language === 'en' ? 'is-current' : '' ?>" href="<?= e(languageUrl('en')) ?>">EN</a><span>|</span><a class="<?= $language === 'ar' ? 'is-current' : '' ?>" href="<?= e(languageUrl('ar')) ?>">AR</a></div><?php endif; ?>
            <?php if ($showOrderButton): ?>
            <a class="button button-small header-cta" href="<?= e(safe_href($orderUrl)) ?>" aria-label="<?= e($labels['order']) ?>">
                <svg class="header-bag-icon" aria-hidden="true" viewBox="0 0 32 32" focusable="false">
                    <path d="M9 11.5h14l1.4 14.2a2.3 2.3 0 0 1-2.3 2.5H9.9a2.3 2.3 0 0 1-2.3-2.5L9 11.5Z" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linejoin="round"/>
                    <path d="M12.3 12v-1.7a3.7 3.7 0 0 1 7.4 0V12" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/>
                    <circle cx="12.2" cy="17" r="1" fill="currentColor"/>
                    <circle cx="19.8" cy="17" r="1" fill="currentColor"/>
                </svg>
                <span class="header-cta-label"><?= e($labels['order']) ?></span>
                <?php if ($mobileOrderBadge !== ''): ?><b class="header-cart-badge"><?= e($mobileOrderBadge) ?></b><?php endif; ?>
            </a>
            <?php endif; ?>
            <button class="menu-toggle" type="button" aria-expanded="false" aria-controls="primary-navigation" aria-label="<?= e($labels['toggle']) ?>" data-menu-toggle>
                <span></span><span></span><span></span>
            </button>
        </div>
        <?php if ($showOrderButton): ?><a class="mobile-bag-link" href="<?= e(safe_href($orderUrl)) ?>" aria-label="<?= e($labels['order']) ?>">
            <svg class="mobile-bag-icon" aria-hidden="true" viewBox="0 0 32 32" focusable="false">
                <path d="M9 11.5h14l1.4 14.2a2.3 2.3 0 0 1-2.3 2.5H9.9a2.3 2.3 0 0 1-2.3-2.5L9 11.5Z" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linejoin="round"/>
                <path d="M12.3 12v-1.7a3.7 3.7 0 0 1 7.4 0V12" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/>
                <circle cx="12.2" cy="17" r="1" fill="currentColor"/>
                <circle cx="19.8" cy="17" r="1" fill="currentColor"/>
            </svg>
            <?php if ($mobileOrderBadge !== ''): ?><b><?= e($mobileOrderBadge) ?></b><?php endif; ?>
        </a><?php endif; ?>
    </div>
</header>
<button class="mobile-menu-overlay" type="button" aria-label="Close menu" data-menu-overlay></button>
<main id="main-content">
