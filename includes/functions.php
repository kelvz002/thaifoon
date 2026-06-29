<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/app.php';
require_once dirname(__DIR__) . '/config/database.php';

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = ''): string
{
    return SITE_URL . ($path !== '' ? '/' . ltrim($path, '/') : '');
}

function asset(string $path): string
{
    return ASSET_URL . '/' . ltrim($path, '/');
}

function asset_versioned(string $path): string
{
    $relativePath = ltrim($path, '/');
    $filePath = BASE_PATH . '/assets/' . $relativePath;
    $version = is_file($filePath) ? filemtime($filePath) . '-' . filesize($filePath) : (string) time();

    return asset($relativePath) . '?v=' . rawurlencode($version);
}

function redirect(string $location, int $status = 302): void
{
    $location = trim(str_replace(["\r", "\n"], '', $location));
    $destination = url('404.php');

    if (!preg_match('#^https?://#i', $location)) {
        $destination = url($location);
    } else {
        $site = parse_url(SITE_URL);
        $target = parse_url($location);
        if ($site && $target
            && strtolower((string) ($site['scheme'] ?? '')) === strtolower((string) ($target['scheme'] ?? ''))
            && strtolower((string) ($site['host'] ?? '')) === strtolower((string) ($target['host'] ?? ''))
            && (int) ($site['port'] ?? 0) === (int) ($target['port'] ?? 0)) {
            $destination = $location;
        }
    }

    header('Location: ' . $destination, true, $status);
    exit;
}

function is_safe_http_url(?string $value): bool
{
    $value = trim((string) $value);
    if ($value === '' || filter_var($value, FILTER_VALIDATE_URL) === false) return false;
    return in_array(strtolower((string) parse_url($value, PHP_URL_SCHEME)), ['http', 'https'], true);
}

function is_safe_link(?string $value, bool $allowRelative = true): bool
{
    $value = trim((string) $value);
    if ($value === '') return true;
    if (preg_match('/[\x00-\x1F\x7F]/', $value)) return false;
    if (is_safe_http_url($value)) return true;
    return $allowRelative
        && !str_starts_with($value, '//')
        && !str_contains($value, '\\')
        && !preg_match('/^[a-z][a-z0-9+.-]*:/i', $value);
}

function safe_href(?string $value, string $fallback = '#'): string
{
    $value = trim((string) $value);
    if (is_safe_link($value)) return $value === '' ? $fallback : $value;

    if (preg_match('#^(mailto|tel):#i', $value)
        && !preg_match('/[\x00-\x1F\x7F]/', $value)) {
        return $value;
    }

    return $fallback;
}

function render_approved_error(int $status = 404): never
{
    $GLOBALS['thaifoon_error_status'] = in_array($status, [403, 404], true) ? $status : 404;
    require BASE_PATH . '/404.php';
    exit;
}

function slugify(string $value): string
{
    $value = trim(function_exists('mb_strtolower') ? mb_strtolower($value, 'UTF-8') : strtolower($value));
    $transliterated = function_exists('iconv') ? iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value) : false;
    $value = $transliterated !== false ? $transliterated : $value;
    $value = preg_replace('/[^a-z0-9]+/i', '-', $value) ?? '';

    return trim($value, '-') ?: 'item';
}

function upload_image(array $file, string $directory = 'page-sections'): ?string
{
    $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);

    if ($error === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    $uploadErrors = [
        UPLOAD_ERR_INI_SIZE => 'The image exceeds the server upload limit.',
        UPLOAD_ERR_FORM_SIZE => 'The image exceeds the allowed upload limit.',
        UPLOAD_ERR_PARTIAL => 'The image upload was interrupted. Please try again.',
        UPLOAD_ERR_NO_TMP_DIR => 'The server upload folder is unavailable.',
        UPLOAD_ERR_CANT_WRITE => 'The server could not save the uploaded image.',
        UPLOAD_ERR_EXTENSION => 'The image upload was stopped by the server.',
    ];

    if ($error !== UPLOAD_ERR_OK) {
        throw new RuntimeException($uploadErrors[$error] ?? 'The image could not be uploaded. Please try again.');
    }

    $contentMimeMap = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];
    $iconMimeMap = $contentMimeMap + [
        'image/svg+xml' => 'svg',
        'text/plain' => 'svg',
    ];
    $directoryMimeMaps = [
        'menu' => $contentMimeMap,
        'branches' => $contentMimeMap,
        'offers' => $contentMimeMap,
        'gallery' => $contentMimeMap,
        'catering' => $contentMimeMap,
        'seo' => $contentMimeMap,
        'page-sections' => $contentMimeMap,
        'icons' => $iconMimeMap,
        'settings' => $contentMimeMap + [
            'image/svg+xml' => 'svg',
            'text/plain' => 'svg',
            'image/x-icon' => 'ico',
            'image/vnd.microsoft.icon' => 'ico',
        ],
    ];

    if (!isset($directoryMimeMaps[$directory])) {
        throw new RuntimeException('The upload destination is not allowed.');
    }

    $temporaryPath = is_string($file['tmp_name'] ?? null) ? $file['tmp_name'] : '';

    if ($temporaryPath === '' || !is_uploaded_file($temporaryPath)) {
        throw new RuntimeException('The uploaded image is invalid.');
    }

    $actualSize = @filesize($temporaryPath);

    if ($actualSize === false || $actualSize < 1) {
        throw new RuntimeException('The uploaded image is empty or unreadable.');
    }

    if ($actualSize > MAX_UPLOAD_SIZE) {
        $maximumMegabytes = number_format(MAX_UPLOAD_SIZE / 1048576, 0);
        throw new RuntimeException('The image must be ' . $maximumMegabytes . ' MB or smaller.');
    }

    if (!class_exists('finfo')) {
        throw new RuntimeException('Secure image validation is unavailable on this server.');
    }

    $fileInfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $fileInfo->file($temporaryPath);
    $mimeMap = $directoryMimeMaps[$directory];

    $originalExtension = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
    if (in_array($directory, ['icons', 'settings'], true) && $originalExtension === 'svg' && $mimeType === 'text/plain') {
        $mimeType = 'image/svg+xml';
    }

    if (!is_string($mimeType) || !isset($mimeMap[$mimeType])) {
        throw new RuntimeException($directory === 'settings'
            ? 'Please upload a JPG, JPEG, PNG, WebP, SVG, or ICO image.'
            : ($directory === 'icons'
                ? 'Please upload a JPG, JPEG, PNG, WebP, or SVG icon.'
                : 'Please upload a JPG, JPEG, PNG, or WebP image.'));
    }

    $isIcon = in_array($mimeType, ['image/x-icon', 'image/vnd.microsoft.icon'], true);
    $isSvgIcon = in_array($directory, ['icons', 'settings'], true) && $mimeType === 'image/svg+xml';
    $imageInfo = @getimagesize($temporaryPath);

    if ($isSvgIcon) {
        $svg = file_get_contents($temporaryPath);
        if (!is_string($svg) || stripos($svg, '<svg') === false) {
            throw new RuntimeException('The uploaded SVG icon is invalid.');
        }
        if (preg_match('/<\s*script|on[a-z]+\s*=|javascript\s*:|<\s*foreignObject/i', $svg) === 1) {
            throw new RuntimeException('The SVG icon contains unsafe content.');
        }
    } elseif (!$isIcon) {
        if (!is_array($imageInfo) || empty($imageInfo[0]) || empty($imageInfo[1]) || empty($imageInfo['mime'])) {
            throw new RuntimeException('The uploaded file is not a valid image.');
        }

        if (!isset($contentMimeMap[(string) $imageInfo['mime']]) || (string) $imageInfo['mime'] !== $mimeType) {
            throw new RuntimeException('The image type does not match its file contents.');
        }

        $width = (int) $imageInfo[0];
        $height = (int) $imageInfo[1];

        if ($width > 12000 || $height > 12000 || ($width * $height) > 40000000) {
            throw new RuntimeException('The image dimensions are too large. Please upload a smaller image.');
        }
    }

    $uploadDirectory = UPLOAD_PATH . '/' . $directory;

    if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0755, true) && !is_dir($uploadDirectory)) {
        throw new RuntimeException('The upload folder is unavailable.');
    }

    $uploadRoot = realpath(UPLOAD_PATH);
    $resolvedDirectory = realpath($uploadDirectory);

    if (!$uploadRoot || !$resolvedDirectory || ($resolvedDirectory !== $uploadRoot && !str_starts_with($resolvedDirectory, $uploadRoot . DIRECTORY_SEPARATOR))) {
        throw new RuntimeException('The upload destination is invalid.');
    }

    try {
        $filename = bin2hex(random_bytes(16)) . '.' . $mimeMap[$mimeType];
    } catch (Throwable $exception) {
        throw new RuntimeException('A safe image filename could not be generated. Please try again.');
    }
    $destination = $resolvedDirectory . DIRECTORY_SEPARATOR . $filename;

    if (!move_uploaded_file($temporaryPath, $destination)) {
        throw new RuntimeException('The image could not be saved.');
    }

    @chmod($destination, 0644);

    return 'uploads/' . $directory . '/' . $filename;
}

function delete_uploaded_image(?string $relativePath): void
{
    if (!$relativePath || !str_starts_with($relativePath, 'uploads/')) {
        return;
    }

    $uploadRoot = realpath(UPLOAD_PATH);
    $absolutePath = realpath(BASE_PATH . '/' . ltrim($relativePath, '/'));

    if ($uploadRoot && $absolutePath && str_starts_with($absolutePath, $uploadRoot . DIRECTORY_SEPARATOR) && is_file($absolutePath)) {
        unlink($absolutePath);
    }
}

function get_setting(string $key, mixed $default = null): mixed
{
    $settings = getAllSettings();
    $aliases = [
        'contact_phone' => ['primary_phone'],
        'contact_email' => ['primary_email'],
        'facebook_url' => ['facebook'],
        'instagram_url' => ['instagram'],
        'tiktok_url' => ['tiktok'],
        'youtube_url' => ['youtube'],
        'order_url' => ['order_now_link', 'whatsapp_order_link', 'talabat_link', 'delivery_talabat_url', 'careem_link', 'delivery_careem_url'],
        'delivery_talabat_url' => ['talabat_link'],
        'delivery_careem_url' => ['careem_link'],
        'delivery_snoonu_url' => ['noon_link'],
        'address_en' => ['main_address_en'],
        'address_ar' => ['main_address_ar'],
        'address_country_code' => ['business_country'],
        'price_range' => ['schema_price_range'],
        'currency_decimals' => ['currency_decimal_places'],
    ];
    $value = array_key_exists($key, $settings) ? $settings[$key] : null;
    if (($value === null || $value === '') && isset($aliases[$key])) {
        foreach ($aliases[$key] as $alias) {
            if (array_key_exists($alias, $settings) && $settings[$alias] !== '') {
                $value = $settings[$alias];
                break;
            }
        }
    }
    if ($value === null || $value === '') {
        $value = $default;
    }

    if (str_ends_with($key, '_url') && is_scalar($value)) {
        return safe_href((string) $value, '');
    }

    return $value;
}

function getAllSettings(): array
{
    static $settings = null;

    if (is_array($settings)) {
        return $settings;
    }

    $settings = [];

    try {
        $statement = database()->prepare('SELECT setting_key, setting_value FROM site_settings');
        $statement->execute();

        foreach ($statement->fetchAll() as $row) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }
    } catch (PDOException $exception) {
        return $settings;
    }

    return $settings;
}

function getSetting(string $key, mixed $default = null): mixed
{
    return get_setting($key, $default);
}

function setSetting(string $key, mixed $value, string $type = 'text'): bool
{
    $key = trim($key);
    if ($key === '') return false;

    try {
        $statement = database()->prepare(
            'INSERT INTO site_settings (setting_key, setting_value, setting_type)
             VALUES (:setting_key, :setting_value, :setting_type)
             ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), setting_type = VALUES(setting_type)'
        );
        return $statement->execute([
            'setting_key' => $key,
            'setting_value' => is_scalar($value) ? (string) $value : json_encode($value, JSON_UNESCAPED_UNICODE),
            'setting_type' => $type,
        ]);
    } catch (PDOException $exception) {
        error_log('Setting save failed: ' . $exception->getMessage());
        return false;
    }
}

function isSettingEnabled(string $key, bool $default = false): bool
{
    $value = getSetting($key, $default ? '1' : '0');
    if (is_bool($value)) return $value;
    $normalized = strtolower(trim((string) $value));
    return in_array($normalized, ['1', 'yes', 'true', 'on', 'enabled'], true);
}

function getCurrencySymbol(): string
{
    $custom = trim((string) getSetting('currency_custom_symbol', ''));
    if ($custom !== '') return $custom;
    $symbol = trim((string) getSetting('currency_symbol', ''));
    if ($symbol !== '') return $symbol;
    return trim((string) getSetting('currency_code', 'AED')) ?: 'AED';
}

function formatPrice(float|int|string|null $amount): string
{
    if ($amount === null || $amount === '') return '';
    if (!isSettingEnabled('show_prices', true)) return '';

    $number = (float) $amount;
    $decimals = max(0, min(6, (int) getSetting('currency_decimal_places', getSetting('currency_decimals', '2'))));
    $showTrailingZeros = isSettingEnabled('show_trailing_zeros', true);
    $decimalSeparator = (string) getSetting('currency_decimal_separator', '.');
    $thousandSeparator = (string) getSetting('currency_thousand_separator', ',');
    if ($decimalSeparator === '') $decimalSeparator = '.';
    if ($thousandSeparator === '') $thousandSeparator = ',';

    $formatted = number_format($number, $decimals, $decimalSeparator, $thousandSeparator);
    if (!$showTrailingZeros && $decimals > 0) {
        $formatted = rtrim(rtrim($formatted, '0'), $decimalSeparator);
    }

    $currency = getCurrencySymbol();
    if (!isSettingEnabled('show_currency_code', true) && trim((string) getSetting('currency_custom_symbol', '')) === '') {
        $currency = '';
    }

    $position = (string) getSetting('currency_position', 'before_space');
    $price = match ($position) {
        'after' => $formatted . $currency,
        'after_space' => trim($formatted . ' ' . $currency),
        'before' => $currency . $formatted,
        default => trim($currency . ' ' . $formatted),
    };

    $prefix = trim((string) getSetting('price_prefix', ''));
    $suffix = trim((string) getSetting('price_suffix', ''));
    return trim(($prefix !== '' ? $prefix . ' ' : '') . $price . ($suffix !== '' ? ' ' . $suffix : ''));
}

function getOrderNowLink(): string
{
    foreach (['order_now_link', 'order_url', 'whatsapp_order_link', 'talabat_link', 'delivery_talabat_url', 'careem_link', 'delivery_careem_url', 'deliveroo_link', 'keeta_link', 'noon_link'] as $key) {
        $value = trim((string) getSetting($key, ''));
        if ($value !== '') return safe_href($value, url('menu.php'));
    }
    return url('menu.php');
}

function media_url(?string $path, string $fallback = ''): string
{
    $path = trim((string) $path);

    if ($path === '') {
        $path = $fallback;
    }

    if (preg_match('#^[a-z][a-z0-9+.-]*:#i', $path)) {
        return is_safe_http_url($path) ? $path : url(ltrim($fallback, '/'));
    }

    return url(ltrim($path, '/'));
}

function responsive_image_html(
    array $record,
    string $alt = '',
    string $class = '',
    bool $lazy = false,
    string $desktopField = 'image',
    string $mobileField = 'image_mobile'
): string {
    $desktop = $desktopField === 'image'
        ? trim((string) (($record['desktop_image'] ?? '') ?: ($record['image'] ?? '')))
        : trim((string) ($record[$desktopField] ?? ''));
    $mobile = $mobileField === 'image_mobile'
        ? trim((string) (($record['mobile_image'] ?? '') ?: ($record['image_mobile'] ?? '')))
        : trim((string) ($record[$mobileField] ?? ''));

    if ($desktop === '' && $mobile === '') {
        return '';
    }

    $desktop = $desktop !== '' ? $desktop : $mobile;
    $attributes = $class !== '' ? ' class="' . e($class) . '"' : '';
    $attributes .= $lazy ? ' loading="lazy"' : '';
    $html = '<picture>';

    if ($mobile !== '') {
        $html .= '<source media="(max-width: 767px)" srcset="' . e(media_url($mobile)) . '">';
    }

    $html .= '<img src="' . e(media_url($desktop)) . '" alt="' . e($alt) . '"' . $attributes . '>';
    return $html . '</picture>';
}

function getIconByKey(string $iconKey): ?array
{
    $iconKey = trim($iconKey);
    if ($iconKey === '') return null;

    try {
        $statement = database()->prepare('SELECT * FROM icons WHERE icon_key = :icon_key AND status = :status LIMIT 1');
        $statement->execute(['icon_key' => $iconKey, 'status' => 'active']);
        $icon = $statement->fetch();
        return $icon ?: null;
    } catch (PDOException $exception) {
        return null;
    }
}

function getIconById(int|string|null $iconId): ?array
{
    $iconId = filter_var($iconId, FILTER_VALIDATE_INT) ?: 0;
    if ($iconId < 1) return null;

    try {
        $statement = database()->prepare('SELECT * FROM icons WHERE id = :id AND status = :status LIMIT 1');
        $statement->execute(['id' => $iconId, 'status' => 'active']);
        $icon = $statement->fetch();
        return $icon ?: null;
    } catch (PDOException $exception) {
        return null;
    }
}

function icon_css_size(?string $value): ?string
{
    return cms_font_size($value);
}

function getResponsiveIconStyle(?string $desktop = null, ?string $tablet = null, ?string $mobile = null, ?string $heightDesktop = null, ?string $heightTablet = null, ?string $heightMobile = null): string
{
    $styles = [];
    $map = [
        '--icon-width-desktop' => icon_css_size($desktop),
        '--icon-width-tablet' => icon_css_size($tablet),
        '--icon-width-mobile' => icon_css_size($mobile),
        '--icon-height-desktop' => icon_css_size($heightDesktop),
        '--icon-height-tablet' => icon_css_size($heightTablet),
        '--icon-height-mobile' => icon_css_size($heightMobile),
    ];

    foreach ($map as $property => $value) {
        if ($value !== null) $styles[] = $property . ':' . $value;
    }

    return implode(';', $styles);
}

function renderIcon(null|array|string $icon, string $class = '', string $fallback = '', array $overrides = []): string
{
    if (is_string($icon)) {
        $icon = getIconByKey($icon);
    }

    if (!$icon || empty($icon['icon_file'])) {
        return $fallback;
    }

    $language = currentLanguage();
    $alt = trim((string) ($language === 'ar' ? ($icon['alt_text_ar'] ?? '') : ($icon['alt_text_en'] ?? '')));
    if ($alt === '') $alt = trim((string) ($icon['alt_text_en'] ?? $icon['name'] ?? ''));

    $style = getResponsiveIconStyle(
        (string) ($overrides['icon_size_desktop'] ?? $overrides['width_desktop'] ?? $icon['width_desktop'] ?? ''),
        (string) ($overrides['icon_size_tablet'] ?? $overrides['width_tablet'] ?? $icon['width_tablet'] ?? ''),
        (string) ($overrides['icon_size_mobile'] ?? $overrides['width_mobile'] ?? $icon['width_mobile'] ?? ''),
        (string) ($overrides['height_desktop'] ?? $icon['height_desktop'] ?? ''),
        (string) ($overrides['height_tablet'] ?? $icon['height_tablet'] ?? ''),
        (string) ($overrides['height_mobile'] ?? $icon['height_mobile'] ?? '')
    );
    $classes = trim('dynamic-icon ' . $class);

    $iconFile = (string) $icon['icon_file'];
    $iconUrl = media_url($iconFile);
    $localIconPath = BASE_PATH . '/' . ltrim($iconFile, '/');
    if (is_file($localIconPath)) {
        $separator = str_contains($iconUrl, '?') ? '&' : '?';
        $iconUrl .= $separator . 'v=' . rawurlencode(filemtime($localIconPath) . '-' . filesize($localIconPath));
    }

    return '<img src="' . e($iconUrl) . '" alt="' . e($alt) . '" class="' . e($classes) . '"' . ($style !== '' ? ' style="' . e($style) . '"' : '') . ' loading="lazy">';
}

function renderSectionIcon(?array $section, string $class = '', string $fallback = ''): string
{
    if (!$section) return $fallback;

    $pageKey = trim((string) ($section['page_key'] ?? ''));
    $sectionKey = trim((string) ($section['section_key'] ?? ''));
    $candidates = [];

    if ($pageKey !== '' && $sectionKey !== '') {
        $candidates[] = $pageKey . '_' . $sectionKey;
    }

    if ($sectionKey !== '') {
        $candidates[] = $sectionKey;
        $candidates[] = 'section_' . $sectionKey;
    }

    foreach (array_unique($candidates) as $iconKey) {
        $rendered = renderIcon($iconKey, $class, '');
        if ($rendered !== '') {
            return $rendered;
        }
    }

    return $fallback;
}

function renderMenuCategoryIcon(array $category, string $class = '', string $fallback = ''): string
{
    $uploaded = trim((string) ($category['icon_image'] ?? ''));
    if ($uploaded !== '') {
        return renderIcon([
            'icon_file' => $uploaded,
            'name' => $category['name_en'] ?? 'Menu category icon',
            'alt_text_en' => $category['name_en'] ?? '',
            'alt_text_ar' => $category['name_ar'] ?? '',
            'width_desktop' => $category['icon_size_desktop'] ?? '',
            'width_tablet' => $category['icon_size_tablet'] ?? '',
            'width_mobile' => $category['icon_size_mobile'] ?? '',
        ], $class, $fallback);
    }

    $selectedIcon = getIconById($category['icon_id'] ?? null);
    if (!$selectedIcon) {
        $slug = trim((string) ($category['slug'] ?? ''));
        if ($slug !== '') {
            $selectedIcon = getIconByKey('menu_category_' . str_replace('-', '_', $slug));
        }
    }

    return renderIcon($selectedIcon, $class, $fallback, [
        'icon_size_desktop' => $category['icon_size_desktop'] ?? '',
        'icon_size_tablet' => $category['icon_size_tablet'] ?? '',
        'icon_size_mobile' => $category['icon_size_mobile'] ?? '',
    ]);
}

function currentPageKey(): string
{
    $map = [
        'index.php' => 'home', 'menu.php' => 'menu', 'noodle-bar.php' => 'noodle_bar',
        'branches.php' => 'branches', 'offers.php' => 'offers',
        'about.php' => 'about', 'contact.php' => 'contact', 'gallery.php' => 'gallery',
        'franchise.php' => 'franchise', 'privacy-policy.php' => 'privacy_policy',
        'terms-conditions.php' => 'terms_conditions', '404.php' => 'error_404',
    ];

    return $map[current_page()] ?? 'home';
}

function currentLanguage(): string
{
    $requested = (string) ($_GET['lang'] ?? '');

    if (in_array($requested, ['en', 'ar'], true)) {
        return $requested;
    }

    $saved = (string) ($_COOKIE['thaifoon_lang'] ?? 'en');

    return in_array($saved, ['en', 'ar'], true) ? $saved : 'en';
}

function languageUrl(string $language): string
{
    $language = in_array($language, ['en', 'ar'], true) ? $language : 'en';
    $requestUri = (string) ($_SERVER['REQUEST_URI'] ?? '/index.php');
    $path = parse_url($requestUri, PHP_URL_PATH) ?: '/index.php';
    parse_str((string) (parse_url($requestUri, PHP_URL_QUERY) ?: ''), $query);
    $query['lang'] = $language;

    return $path . '?' . http_build_query($query);
}

function pageFileForKey(string $pageKey): ?string
{
    $map = [
        'home' => '', 'menu' => 'menu.php', 'noodle_bar' => 'noodle-bar.php',
        'branches' => 'branches.php', 'offers' => 'offers.php',
        'about' => 'about.php', 'contact' => 'contact.php', 'gallery' => 'gallery.php',
        'franchise' => 'franchise.php', 'privacy_policy' => 'privacy-policy.php',
        'terms_conditions' => 'terms-conditions.php', 'error_404' => '404.php',
    ];

    return array_key_exists($pageKey, $map) ? $map[$pageKey] : null;
}

function pageCanonicalUrl(string $pageKey, ?string $language = null): string
{
    $file = pageFileForKey($pageKey);
    $canonicalRoot = rtrim((string) getSetting('site_canonical_url', SITE_URL), '/');
    $base = $file === '' ? $canonicalRoot . '/' : $canonicalRoot . '/' . ltrim((string) $file, '/');

    return $language === 'ar' ? $base . '?lang=ar' : $base;
}

function navigationPageUrlMap(): array
{
    return [
        'home' => '/index.php',
        'menu' => '/menu.php',
        'noodle_bar' => '/noodle-bar.php',
        'branches' => '/branches.php',
        'offers' => '/offers.php',
        'catering' => '/catering.php',
        'about' => '/about.php',
        'contact' => '/contact.php',
        'gallery' => '/gallery.php',
        'franchise' => '/franchise.php',
        'privacy_policy' => '/privacy-policy.php',
        'terms_conditions' => '/terms-conditions.php',
        'error_404' => '/404.php',
    ];
}

function navigationUrlForPageKey(?string $pageKey): string
{
    $pageKey = trim((string) $pageKey);
    $map = navigationPageUrlMap();

    return $map[$pageKey] ?? '';
}

function navigation_default_menus(): array
{
    return [
        'header_main' => ['name' => 'Header Main', 'description' => 'Main desktop website navigation'],
        'mobile_main' => ['name' => 'Mobile Main', 'description' => 'Main mobile website navigation'],
        'footer_quick_links' => ['name' => 'Footer Quick Links', 'description' => 'Footer quick navigation links'],
        'footer_menu_links' => ['name' => 'Footer Menu Links', 'description' => 'Footer menu category links'],
        'footer_legal_links' => ['name' => 'Footer Legal Links', 'description' => 'Footer privacy and terms links'],
        'cta_links' => ['name' => 'CTA Links', 'description' => 'Shared call-to-action links'],
    ];
}

function navigation_default_items(string $menuKey): array
{
    $main = [
        ['Home', 'الرئيسية', '/index.php', 'home', 10, 'active'],
        ['Menu', 'القائمة', '/menu.php', 'menu', 20, 'active'],
        ['Noodle Bar', 'بار النودلز', '/noodle-bar.php', 'noodle_bar', 30, 'active'],
        ['Branches', 'الفروع', '/branches.php', 'branches', 40, 'active'],
        ['Offers', 'العروض', '/offers.php', 'offers', 50, 'active'],
        ['Catering', 'الضيافة', '/catering.php', 'catering', 60, 'inactive'],
        ['About', 'من نحن', '/about.php', 'about', 70, 'active'],
        ['Contact', 'اتصل بنا', '/contact.php', 'contact', 80, 'active'],
    ];

    $footerMenu = [
        ['Noodle Bar', 'بار النودلز', '/menu.php?category=noodle-bar', 'menu', 10, 'active'],
        ['Rice Dishes', 'أطباق الأرز', '/menu.php?category=rice-dishes', 'menu', 20, 'active'],
        ['ThaiFoon Specials', 'أطباق تايفون الخاصة', '/menu.php?category=thaifoon-specials', 'menu', 30, 'active'],
        ['Healthy Bites', 'خيارات صحية', '/menu.php?category=healthy-bites', 'menu', 40, 'active'],
        ['Appetizers', 'المقبلات', '/menu.php?category=appetizers', 'menu', 50, 'active'],
        ['Kids Meal', 'وجبات الأطفال', '/menu.php?category=kids-meal', 'menu', 60, 'active'],
        ['Desserts', 'الحلويات', '/menu.php?category=desserts', 'menu', 70, 'active'],
        ['Drinks', 'المشروبات', '/menu.php?category=drinks', 'menu', 80, 'active'],
    ];

    $legal = [
        ['Privacy Policy', 'سياسة الخصوصية', '/privacy-policy.php', 'privacy_policy', 10, 'active'],
        ['Terms & Conditions', 'الشروط والأحكام', '/terms-conditions.php', 'terms_conditions', 20, 'active'],
    ];

    $cta = [
        ['Order Now', 'اطلب الآن', '/menu.php', 'menu', 10, 'active'],
        ['View Menu', 'عرض القائمة', '/menu.php', 'menu', 20, 'active'],
        ['Request Catering', 'طلب ضيافة', '/catering.php', 'catering', 30, 'inactive'],
        ['Find Branch', 'ابحث عن فرع', '/branches.php', 'branches', 40, 'active'],
    ];

    return match ($menuKey) {
        'header_main', 'mobile_main', 'footer_quick_links' => array_map(static fn(array $item): array => [
            'id' => 0, 'parent_id' => null, 'label_en' => $item[0], 'label_ar' => $item[1],
            'url' => $item[2], 'page_key' => $item[3], 'target' => '_self', 'icon' => null,
            'css_class' => null, 'sort_order' => $item[4], 'status' => $item[5],
        ], $main),
        'footer_menu_links' => array_map(static fn(array $item): array => [
            'id' => 0, 'parent_id' => null, 'label_en' => $item[0], 'label_ar' => $item[1],
            'url' => $item[2], 'page_key' => $item[3], 'target' => '_self', 'icon' => null,
            'css_class' => null, 'sort_order' => $item[4], 'status' => $item[5],
        ], $footerMenu),
        'footer_legal_links' => array_map(static fn(array $item): array => [
            'id' => 0, 'parent_id' => null, 'label_en' => $item[0], 'label_ar' => $item[1],
            'url' => $item[2], 'page_key' => $item[3], 'target' => '_self', 'icon' => null,
            'css_class' => null, 'sort_order' => $item[4], 'status' => $item[5],
        ], $legal),
        'cta_links' => array_map(static fn(array $item): array => [
            'id' => 0, 'parent_id' => null, 'label_en' => $item[0], 'label_ar' => $item[1],
            'url' => $item[2], 'page_key' => $item[3], 'target' => '_self', 'icon' => null,
            'css_class' => null, 'sort_order' => $item[4], 'status' => $item[5],
        ], $cta),
        default => [],
    };
}

function normalize_navigation_item(array $item): array
{
    $url = trim((string) ($item['url'] ?? ''));
    if ($url === '') {
        $url = navigationUrlForPageKey((string) ($item['page_key'] ?? ''));
    }

    $target = (string) ($item['target'] ?? '_self');
    if (!in_array($target, ['_self', '_blank'], true)) {
        $target = '_self';
    }

    $item = $item + [
        'id' => 0,
        'parent_id' => null,
        'label_en' => '',
        'label_ar' => '',
        'icon' => null,
        'css_class' => null,
        'sort_order' => 0,
        'status' => 'active',
    ];
    $item['url'] = $url;
    $item['target'] = $target;

    return $item;
}

function getNavigationMenu(string $menuKey): array
{
    $menuKey = trim($menuKey);
    if ($menuKey === '') {
        return [];
    }

    try {
        $statement = database()->prepare(
            "SELECT ni.*
             FROM navigation_menus nm
             INNER JOIN navigation_items ni ON ni.menu_id = nm.id
             WHERE nm.menu_key = :menu_key
               AND nm.status = 'active'
               AND ni.status = 'active'
             ORDER BY COALESCE(ni.parent_id, 0) ASC, ni.sort_order ASC, ni.id ASC"
        );
        $statement->execute(['menu_key' => $menuKey]);
        $items = $statement->fetchAll();
    } catch (Throwable $exception) {
        $items = navigation_default_items($menuKey);
    }

    $items = array_values(array_filter($items, static fn(array $item): bool => ($item['status'] ?? 'active') === 'active'));
    return array_map('normalize_navigation_item', $items);
}

function getNavigationMenuItems(string $menuKey): array
{
    try {
        $statement = database()->prepare(
            "SELECT ni.*, nm.menu_key, nm.name AS menu_name
             FROM navigation_menus nm
             INNER JOIN navigation_items ni ON ni.menu_id = nm.id
             WHERE nm.menu_key = :menu_key
             ORDER BY COALESCE(ni.parent_id, 0) ASC, ni.sort_order ASC, ni.id ASC"
        );
        $statement->execute(['menu_key' => $menuKey]);

        return $statement->fetchAll();
    } catch (Throwable $exception) {
        return [];
    }
}

function navigation_item_label(array $item, ?bool $isArabic = null): string
{
    $isArabic ??= currentLanguage() === 'ar';
    $preferred = trim((string) ($item[$isArabic ? 'label_ar' : 'label_en'] ?? ''));
    $fallback = trim((string) ($item[$isArabic ? 'label_en' : 'label_ar'] ?? ''));

    return $preferred !== '' ? $preferred : $fallback;
}

function navigation_item_href(array $item): string
{
    $url = trim((string) ($item['url'] ?? ''));
    if ($url === '') {
        $url = navigationUrlForPageKey((string) ($item['page_key'] ?? ''));
    }

    return safe_href($url, '#');
}

function navigation_item_href_url(array $item): string
{
    $href = navigation_item_href($item);

    if ($href === '#'
        || preg_match('#^[a-z][a-z0-9+.-]*:#i', $href)
        || str_starts_with($href, '/')) {
        return $href;
    }

    return url($href);
}

function navigation_item_active_class(array $item, string $class = 'is-active'): string
{
    $current = currentPageKey();
    $pageKey = trim((string) ($item['page_key'] ?? ''));

    return $pageKey !== '' && $pageKey === $current ? $class : '';
}

function navigation_tree(array $items): array
{
    $byParent = [];
    foreach ($items as $item) {
        $parent = (int) ($item['parent_id'] ?? 0);
        $byParent[$parent][] = $item;
    }

    $attach = static function (int $parentId) use (&$attach, &$byParent): array {
        $branch = [];
        foreach ($byParent[$parentId] ?? [] as $item) {
            $itemId = (int) ($item['id'] ?? 0);
            $item['children'] = $itemId > 0 ? $attach($itemId) : [];
            $branch[] = $item;
        }

        return $branch;
    };

    return $attach(0);
}

function renderNavigationMenu(string $menuKey, array $options = []): string
{
    $items = navigation_tree(getNavigationMenu($menuKey));
    $linkClass = (string) ($options['link_class'] ?? '');
    $activeClass = (string) ($options['active_class'] ?? 'is-active');
    $includeChildren = (bool) ($options['children'] ?? true);

    $renderItems = static function (array $branch) use (&$renderItems, $linkClass, $activeClass, $includeChildren): string {
        $html = '';
        foreach ($branch as $item) {
            $classes = trim($linkClass . ' ' . navigation_item_active_class($item, $activeClass) . ' ' . (string) ($item['css_class'] ?? ''));
            $target = (string) ($item['target'] ?? '_self');
            $targetAttrs = $target === '_blank' ? ' target="_blank" rel="noopener"' : '';
            $aria = navigation_item_active_class($item, $activeClass) !== '' ? ' aria-current="page"' : '';
            $html .= '<a' . ($classes !== '' ? ' class="' . e($classes) . '"' : '') . ' href="' . e(navigation_item_href_url($item)) . '"' . $targetAttrs . $aria . '>';
            if (!empty($item['icon'])) $html .= '<span aria-hidden="true">' . e($item['icon']) . '</span>';
            $html .= e(navigation_item_label($item)) . '</a>';
            if ($includeChildren && !empty($item['children'])) {
                $html .= '<div class="navigation-submenu">' . $renderItems($item['children']) . '</div>';
            }
        }

        return $html;
    };

    return $renderItems($items);
}

function getSeoPage(string $pageKey): ?array
{
    static $cache = [];
    if (array_key_exists($pageKey, $cache)) return $cache[$pageKey];

    try {
        $statement = database()->prepare('SELECT * FROM pages WHERE page_key = :page_key LIMIT 1');
        $statement->execute(['page_key' => $pageKey]);
        $cache[$pageKey] = $statement->fetch() ?: null;
    } catch (PDOException $exception) {
        $cache[$pageKey] = null;
    }

    return $cache[$pageKey];
}

function renderJsonLd(array $data): void
{
    echo '<script type="application/ld+json">'
        . json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_INVALID_UTF8_SUBSTITUTE)
        . '</script>' . PHP_EOL;
}

function renderRestaurantSchema(): void
{
    $sameAs = array_values(array_filter([
        getSetting('facebook_url', ''), getSetting('instagram_url', ''),
        getSetting('tiktok_url', ''), getSetting('youtube_url', ''),
        getSetting('snapchat', ''), getSetting('linkedin', ''), getSetting('x_twitter', ''), getSetting('google_business_profile', ''),
    ], static fn(mixed $value): bool => is_string($value) && is_safe_http_url($value)));
    $orderUrl = trim((string) getOrderNowLink());
    $cuisines = array_filter(array_map('trim', explode(',', (string) getSetting('schema_serves_cuisine', 'Thai,Noodles,Asian'))));
    $schema = [
        '@context' => 'https://schema.org', '@type' => 'Restaurant',
        '@id' => pageCanonicalUrl('home') . '#restaurant', 'name' => (string) getSetting('schema_restaurant_name', getSetting('site_name', APP_NAME)),
        'url' => pageCanonicalUrl('home'),
        'logo' => media_url((string) getSetting('logo', ''), 'assets/images/logo/thaifoon-logo.png'),
        'image' => media_url((string) getSetting('default_og_image', getSetting('logo', '')), 'assets/images/logo/thaifoon-logo.png'),
        'description' => (string) getSetting('site_description', 'Fresh Thai noodles, bold flavors, and warm hospitality—made your way.'),
        'telephone' => (string) getSetting('contact_phone', ''),
        'email' => (string) getSetting('contact_email', ''),
        'servesCuisine' => $cuisines ?: ['Thai', 'Noodles', 'Asian'],
        'priceRange' => (string) getSetting('schema_price_range', '$$'),
        'menu' => pageCanonicalUrl('menu'),
        'address' => ['@type' => 'PostalAddress', 'streetAddress' => (string) getSetting('main_address_en', ''), 'addressLocality' => (string) getSetting('business_city', ''), 'addressCountry' => (string) getSetting('business_country', 'AE')],
    ];
    $areaServed = trim((string) getSetting('schema_area_served', ''));
    if ($areaServed !== '') $schema['areaServed'] = $areaServed;
    if ($sameAs) $schema['sameAs'] = $sameAs;
    if ($orderUrl !== '') $schema['potentialAction'] = ['@type' => 'OrderAction', 'target' => $orderUrl];
    renderJsonLd($schema);
}

function renderBreadcrumbSchema(string $pageKey, string $pageName, string $canonical): void
{
    if (in_array($pageKey, ['home', 'error_404'], true)) return;
    renderJsonLd([
        '@context' => 'https://schema.org', '@type' => 'BreadcrumbList',
        'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => pageCanonicalUrl('home')],
            ['@type' => 'ListItem', 'position' => 2, 'name' => $pageName, 'item' => $canonical],
        ],
    ]);
}

function renderBranchStructuredData(array $branches, bool $isArabic = false): void
{
    $graph = [];
    foreach ($branches as $branch) {
        $name = trim((string) ($isArabic && !empty($branch['name_ar']) ? $branch['name_ar'] : $branch['name_en']));
        $area = trim((string) ($isArabic && !empty($branch['mall_area_ar']) ? $branch['mall_area_ar'] : ($branch['mall_area_en'] ?? '')));
        $address = trim((string) ($isArabic && !empty($branch['address_ar']) ? $branch['address_ar'] : ($branch['address_en'] ?? '')));
        $item = [
            '@type' => ['Restaurant', 'LocalBusiness'],
            '@id' => pageCanonicalUrl('branches') . '#branch-' . (int) $branch['id'],
            'name' => $name, 'url' => pageCanonicalUrl('branches') . '#branch-' . (int) $branch['id'],
            'parentOrganization' => ['@id' => SITE_URL . '/#restaurant'],
            'servesCuisine' => ['Thai', 'Noodles'],
            'address' => ['@type' => 'PostalAddress', 'streetAddress' => $address, 'addressLocality' => $area, 'addressCountry' => (string) getSetting('address_country_code', 'QA')],
        ];
        if (!empty($branch['phone'])) $item['telephone'] = $branch['phone'];
        if (!empty($branch['image'])) $item['image'] = media_url($branch['image']);
        if (!empty($branch['opening_hours_en'])) $item['openingHours'] = $branch['opening_hours_en'];
        if (!empty($branch['google_maps_link'])) $item['hasMap'] = $branch['google_maps_link'];
        if (!empty($branch['order_link'])) $item['potentialAction'] = ['@type' => 'OrderAction', 'target' => $branch['order_link']];
        $graph[] = $item;
    }
    if ($graph) renderJsonLd(['@context' => 'https://schema.org', '@graph' => $graph]);
}

function renderMetaTags(string $pageKey): void
{
    global $pageTitle, $pageDescription;
    $language = currentLanguage();
    $page = getSeoPage($pageKey);
    $siteName = (string) getSetting('site_name', APP_NAME);
    $localizedTitle = $page && $language === 'ar' && !empty($page['title_ar']) ? $page['title_ar'] : ($page['title_en'] ?? $pageTitle ?? $siteName);
    $title = trim((string) ($page['meta_title'] ?? ''));
    if ($title === '') $title = trim((string) getSetting('default_meta_title', ''));
    if ($title === '') $title = $localizedTitle === $siteName ? $siteName : $localizedTitle . ' | ' . $siteName;
    $description = trim((string) ($page['meta_description'] ?? ''));
    if ($description === '') $description = trim((string) getSetting('default_meta_description', ''));
    if ($description === '') $description = (string) ($pageDescription ?? getSetting('site_description', 'Fresh Thai noodles, bold flavors, and warm hospitality—made your way.'));
    $ogTitle = trim((string) ($page['og_title'] ?? '')) ?: trim((string) getSetting('default_og_title', '')) ?: $title;
    $ogDescription = trim((string) ($page['og_description'] ?? '')) ?: trim((string) getSetting('default_og_description', '')) ?: $description;
    $ogImage = trim((string) ($page['og_image'] ?? '')) ?: (string) getSetting('default_og_image', getSetting('logo', 'assets/images/logo/thaifoon-logo.png'));
    $canonical = pageCanonicalUrl($pageKey, $language);
    $robotsDefault = isSettingEnabled('robots_indexing', true) ? 'index, follow' : 'noindex, follow';
    $robots = $pageKey === 'error_404' || ($page && ($page['status'] ?? 'active') !== 'active') ? 'noindex, follow' : $robotsDefault;

    echo '<title>' . e($title) . '</title>' . PHP_EOL;
    echo '<meta name="description" content="' . e($description) . '">' . PHP_EOL;
    echo '<meta name="robots" content="' . e($robots) . '">' . PHP_EOL;
    $keywords = trim((string) ($page['meta_keywords'] ?? '')) ?: trim((string) getSetting('default_meta_keywords', ''));
    if ($keywords !== '') echo '<meta name="keywords" content="' . e($keywords) . '">' . PHP_EOL;
    echo '<link rel="canonical" href="' . e($canonical) . '">' . PHP_EOL;
    echo '<link rel="alternate" hreflang="en" href="' . e(pageCanonicalUrl($pageKey, 'en')) . '">' . PHP_EOL;
    echo '<link rel="alternate" hreflang="ar" href="' . e(pageCanonicalUrl($pageKey, 'ar')) . '">' . PHP_EOL;
    echo '<link rel="alternate" hreflang="x-default" href="' . e(pageCanonicalUrl($pageKey, 'en')) . '">' . PHP_EOL;
    echo '<meta property="og:type" content="website">' . PHP_EOL;
    echo '<meta property="og:site_name" content="' . e($siteName) . '">' . PHP_EOL;
    echo '<meta property="og:locale" content="' . ($language === 'ar' ? 'ar_AR' : 'en_US') . '">' . PHP_EOL;
    echo '<meta property="og:title" content="' . e($ogTitle) . '">' . PHP_EOL;
    echo '<meta property="og:description" content="' . e($ogDescription) . '">' . PHP_EOL;
    echo '<meta property="og:url" content="' . e($canonical) . '">' . PHP_EOL;
    echo '<meta property="og:image" content="' . e(media_url($ogImage)) . '">' . PHP_EOL;
    echo '<meta property="og:image:alt" content="' . e($ogTitle) . '">' . PHP_EOL;
    echo '<meta name="twitter:card" content="summary_large_image">' . PHP_EOL;
    echo '<meta name="twitter:title" content="' . e($ogTitle) . '">' . PHP_EOL;
    echo '<meta name="twitter:description" content="' . e($ogDescription) . '">' . PHP_EOL;
    echo '<meta name="twitter:image" content="' . e(media_url($ogImage)) . '">' . PHP_EOL;
    if ($pageKey !== 'error_404') {
        renderRestaurantSchema();
        renderBreadcrumbSchema($pageKey, (string) $localizedTitle, $canonical);
    }
}

function renderHeadScripts(): void
{
    $ga = trim((string) getSetting('google_analytics_id', ''));
    if ($ga !== '' && preg_match('/^[A-Z0-9-]+$/i', $ga)) {
        echo '<script async src="https://www.googletagmanager.com/gtag/js?id=' . e($ga) . '"></script>' . PHP_EOL;
        echo "<script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());gtag('config','" . e($ga) . "');</script>" . PHP_EOL;
    }

    $gtm = trim((string) getSetting('google_tag_manager_id', ''));
    if ($gtm !== '' && preg_match('/^GTM-[A-Z0-9]+$/i', $gtm)) {
        echo "<script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer','" . e($gtm) . "');</script>" . PHP_EOL;
    }

    $verification = trim((string) getSetting('google_search_console_verification', ''));
    if ($verification !== '') echo '<meta name="google-site-verification" content="' . e($verification) . '">' . PHP_EOL;

    $custom = trim((string) getSetting('custom_head_scripts', ''));
    if ($custom !== '') echo $custom . PHP_EOL;
}

function renderBodyStartScripts(): void
{
    $gtm = trim((string) getSetting('google_tag_manager_id', ''));
    if ($gtm !== '' && preg_match('/^GTM-[A-Z0-9]+$/i', $gtm)) {
        echo '<noscript><iframe src="https://www.googletagmanager.com/ns.html?id=' . e($gtm) . '" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>' . PHP_EOL;
    }
    $custom = trim((string) getSetting('custom_body_start_scripts', ''));
    if ($custom !== '') echo $custom . PHP_EOL;
}

function renderFooterScripts(): void
{
    $custom = trim((string) getSetting('custom_footer_scripts', ''));
    if ($custom !== '') echo $custom . PHP_EOL;
}

function maintenanceModeActive(): bool
{
    if (!isSettingEnabled('maintenance_mode', false)) return false;
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    if (str_starts_with($path, rtrim(parse_url(SITE_URL, PHP_URL_PATH) ?: '', '/') . '/admin')) return false;

    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    $allowed = array_filter(array_map('trim', preg_split('/[\r\n,]+/', (string) getSetting('maintenance_allowed_ips', '')) ?: []));
    return $ip === '' || !in_array($ip, $allowed, true);
}

function getFooterMenuCategories(int $limit = 7): array
{
    try {
        $statement = database()->prepare('SELECT name_en, name_ar, slug FROM menu_categories WHERE status = :status ORDER BY sort_order ASC, id ASC LIMIT ' . max(1, min($limit, 12)));
        $statement->execute(['status' => 'active']);
        return $statement->fetchAll();
    } catch (PDOException $exception) {
        return [];
    }
}

function getFooterBranches(int $limit = 5): array
{
    try {
        $statement = database()->prepare('SELECT id, name_en, name_ar FROM branches WHERE status = :status ORDER BY sort_order ASC, id ASC LIMIT ' . max(1, min($limit, 10)));
        $statement->execute(['status' => 'active']);
        return $statement->fetchAll();
    } catch (PDOException $exception) {
        return [];
    }
}

function current_page(): string
{
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/index.php', PHP_URL_PATH) ?: '/index.php';
    $page = basename($path);

    return $page === '' ? 'index.php' : $page;
}

function active_nav(string|array $pages, string $class = 'is-active'): string
{
    return in_array(current_page(), (array) $pages, true) ? $class : '';
}

function getPageSection(string $pageKey, string $sectionKey): ?array
{
    $statement = database()->prepare(
        'SELECT * FROM page_sections
         WHERE page_key = :page_key
           AND section_key = :section_key
           AND status = :status
         LIMIT 1'
    );
    $statement->execute([
        'page_key' => $pageKey,
        'section_key' => $sectionKey,
        'status' => 'active',
    ]);
    $section = $statement->fetch();

    return $section ?: null;
}

function getPageSections(string $pageKey): array
{
    $statement = database()->prepare(
        'SELECT * FROM page_sections
         WHERE page_key = :page_key
           AND status = :status
         ORDER BY sort_order ASC, id ASC'
    );
    $statement->execute([
        'page_key' => $pageKey,
        'status' => 'active',
    ]);

    return $statement->fetchAll();
}

function cms_css_length(?string $value, bool $allowNegative = false): ?string
{
    $value = trim((string) $value);

    if ($value === '') {
        return null;
    }

    $sign = $allowNegative ? '-?' : '';

    if (preg_match('/^' . $sign . '\d{1,4}(\.\d{1,3})?$/', $value) === 1) {
        if (!$allowNegative && str_starts_with($value, '-')) return null;
        return $value === '0' || $value === '-0' ? '0' : $value . 'px';
    }

    if (preg_match('/^' . $sign . '\d{1,3}(\.\d{1,3})?(px|rem|em|%)$/', $value) === 1) {
        return $value;
    }

    if (!$allowNegative && preg_match('/^clamp\(\s*\d{1,3}(\.\d{1,3})?(px|rem|em|%)\s*,\s*\d{1,3}(\.\d{1,3})?(vw|px|rem|em|%)\s*,\s*\d{1,3}(\.\d{1,3})?(px|rem|em|%)\s*\)$/', $value) === 1) {
        return $value;
    }

    return null;
}

function cms_font_size(?string $value): ?string
{
    return cms_css_length($value);
}

function cms_line_height(?string $value): ?string
{
    $value = trim((string) $value);
    if ($value === '') return null;
    if (preg_match('/^\d{1,2}(\.\d{1,3})?$/', $value) === 1) return $value;
    return cms_css_length($value);
}

function typography_font_stack(?string $value): ?string
{
    return match (trim((string) $value)) {
        'playfair' => "Playfair Display, Georgia, serif",
        'poppins' => "Poppins, Arial, sans-serif",
        'dancing' => "Dancing Script, cursive",
        'georgia' => "Georgia, Times New Roman, serif",
        'system' => "system-ui, -apple-system, BlinkMacSystemFont, Segoe UI, sans-serif",
        default => null,
    };
}

function typography_setting(string $key, string $default = '', array $aliases = []): string
{
    $settings = getAllSettings();

    if (array_key_exists($key, $settings)) {
        $value = trim((string) $settings[$key]);
        if ($value !== '') return $value;
    }

    foreach ($aliases as $alias) {
        if (!array_key_exists($alias, $settings)) continue;
        $value = trim((string) $settings[$alias]);
        if ($value !== '') return $value;
    }

    return $default;
}

function typography_css_length(?string $value, string $default = '', bool $allowNegative = false): string
{
    $value = trim((string) $value);
    if ($value === '') return $default;
    if (preg_match('/^-?\d{1,4}(\.\d{1,3})?$/', $value) === 1) {
        if (!$allowNegative && str_starts_with($value, '-')) return $default;
        return $value . 'px';
    }
    return cms_css_length($value, $allowNegative) ?: $default;
}

function typography_font_weight(?string $value, string $default): string
{
    $value = trim((string) $value);
    return in_array($value, ['300','400','500','600','700','800','900'], true) ? $value : $default;
}

function typography_line_height_value(?string $value, string $default): string
{
    return cms_line_height($value) ?: $default;
}

function safeGoogleFontsUrl(): string
{
    $url = trim((string) getSetting('google_fonts_url', ''));
    if ($url === '' || !str_starts_with($url, 'https://fonts.googleapis.com/')) return '';
    return is_safe_http_url($url) ? $url : '';
}

function renderTypographyVariables(): void
{
    $headingStack = typography_font_stack(typography_setting('font_heading_family', 'playfair', ['typography_heading_font_family'])) ?: 'Playfair Display, Georgia, serif';
    $bodyStack = typography_font_stack(typography_setting('font_body_family', 'poppins', ['typography_body_font_family'])) ?: 'Poppins, Arial, sans-serif';
    $navStack = typography_font_stack(typography_setting('font_nav_family', 'poppins', ['typography_nav_font_family'])) ?: 'Poppins, Arial, sans-serif';
    $buttonStack = typography_font_stack(typography_setting('font_button_family', 'poppins', ['typography_button_font_family'])) ?: 'Poppins, Arial, sans-serif';

    $sizeDefaults = [
        'h1' => ['desktop' => 'clamp(3.2rem,5vw,4.8rem)', 'tablet' => 'clamp(2.9rem,7vw,4rem)', 'mobile' => 'clamp(2.55rem,11vw,3.65rem)'],
        'h2' => ['desktop' => 'clamp(1.8rem,2.6vw,2.5rem)', 'tablet' => 'clamp(1.65rem,4vw,2.2rem)', 'mobile' => 'clamp(1.55rem,7vw,2.05rem)'],
        'h3' => ['desktop' => '1.05rem', 'tablet' => '1rem', 'mobile' => '0.95rem'],
        'h4' => ['desktop' => '0.9rem', 'tablet' => '0.86rem', 'mobile' => '0.82rem'],
        'h5' => ['desktop' => '0.78rem', 'tablet' => '0.74rem', 'mobile' => '0.7rem'],
        'body' => ['desktop' => '0.82rem', 'tablet' => '0.78rem', 'mobile' => '0.74rem'],
        'small' => ['desktop' => '0.62rem', 'tablet' => '0.59rem', 'mobile' => '0.56rem'],
        'nav' => ['desktop' => '0.77rem', 'tablet' => '0.82rem', 'mobile' => '0.82rem'],
        'button' => ['desktop' => '0.7rem', 'tablet' => '0.68rem', 'mobile' => '0.66rem'],
        'accent' => ['desktop' => '0.72rem', 'tablet' => '0.68rem', 'mobile' => '0.64rem'],
        'badge' => ['desktop' => '0.56rem', 'tablet' => '0.52rem', 'mobile' => '0.48rem'],
        'form' => ['desktop' => '0.67rem', 'tablet' => '0.65rem', 'mobile' => '0.63rem'],
    ];

    $legacySizeAliases = [
        'h1' => 'h1',
        'h2' => 'h2',
        'h3' => 'h3',
        'h4' => 'h4',
        'h5' => 'h5',
        'body' => 'p',
        'small' => 'small',
        'nav' => 'nav',
        'button' => 'button',
        'accent' => 'accent',
        'badge' => 'badge',
        'form' => 'form_input',
    ];

    $variables = [
        '--font-heading-family' => $headingStack,
        '--font-body-family' => $bodyStack,
        '--font-nav-family' => $navStack,
        '--font-button-family' => $buttonStack,
        '--line-height-heading' => typography_line_height_value(typography_setting('line_height_heading', '1.1'), '1.1'),
        '--line-height-body' => typography_line_height_value(typography_setting('line_height_body', '1.6'), '1.6'),
        '--line-height-button' => typography_line_height_value(typography_setting('line_height_button', '1.2'), '1.2'),
        '--font-weight-heading' => typography_font_weight(typography_setting('font_weight_heading', '700'), '700'),
        '--font-weight-body' => typography_font_weight(typography_setting('font_weight_body', '400'), '400'),
        '--font-weight-nav' => typography_font_weight(typography_setting('font_weight_nav', '600'), '600'),
        '--font-weight-button' => typography_font_weight(typography_setting('font_weight_button', '700'), '700'),
        '--letter-spacing-heading' => typography_css_length(typography_setting('letter_spacing_heading', '0'), '0', true),
        '--letter-spacing-body' => typography_css_length(typography_setting('letter_spacing_body', '0'), '0', true),
        '--letter-spacing-nav' => typography_css_length(typography_setting('letter_spacing_nav', '0'), '0', true),
        '--letter-spacing-button' => typography_css_length(typography_setting('letter_spacing_button', '0'), '0', true),
    ];

    foreach ($sizeDefaults as $token => $defaults) {
        $legacy = $legacySizeAliases[$token] ?? $token;
        foreach ($defaults as $device => $default) {
            $variables['--font-' . $token . '-' . $device] = typography_css_length(
                typography_setting('font_' . $token . '_' . $device, '', [$legacy . '_font_size_' . $device]),
                $default
            );
        }
    }

    $css = ':root{';
    foreach ($variables as $property => $value) {
        if (preg_match('/^--[a-z0-9-]+$/', $property) !== 1) continue;
        if ($value === '') continue;
        $css .= $property . ':' . $value . ';';
    }
    $css .= '--home-hero-title-desktop:var(--font-h1-desktop);--home-hero-title-mobile:var(--font-h1-mobile);--home-hero-body-desktop:var(--font-body-desktop);--home-hero-body-mobile:var(--font-body-mobile);--home-section-title-desktop:var(--font-h2-desktop);--home-section-title-mobile:var(--font-h2-mobile);';
    $css .= '}';

    echo '<style id="typography-settings">' . $css . '</style>' . PHP_EOL;
}

function renderGlobalTypographyStyles(): void
{
    renderTypographyVariables();
}

function cms_font_attrs(?array $section, string $field): string
{
    return '';
}

function cms_section_attrs(?array $section): string
{
    return '';
}

function renderCmsTypographyStyles(string $pageKey, array $sections): void
{
    // Page Content Manager typography controls were retired.
    // Global typography is rendered exclusively from Website Settings.
    return;
}
function renderCmsResponsiveMediaStyles(string $pageKey, array $sections): void
{
    $sectionMap = [];
    foreach ($sections as $key => $section) {
        if (!is_array($section)) continue;
        $sectionKey = is_string($key) ? $key : (string) ($section['section_key'] ?? '');
        if ($sectionKey !== '') $sectionMap[$sectionKey] = $section;
    }

    $selectors = [
        'home' => ['hero'=>'.home-hero-media img','about_preview'=>'.home-about-preview > img'],
        'menu' => ['hero'=>'.menu-hero-image > img'],
        'noodle_bar' => ['hero'=>'.noodle-hero-media img'],
        'branches' => ['hero'=>'.branches-hero-media img'],
        'offers' => ['hero'=>'.offers-hero-media > img'],
        'catering' => ['hero'=>'.catering-hero-media img'],
        'about' => [
            'hero'=>'.about-hero-media img','brand_story'=>'.about-story-media img',
            'noodle_bar'=>'.about-noodle-media img','hospitality'=>'.about-hospitality-media img',
            'store_photo'=>'.about-inside-grid article:nth-child(1) img',
            'service_photo'=>'.about-inside-grid article:nth-child(2) img',
            'food_photo'=>'.about-inside-grid article:nth-child(3) img',
            'team_photo'=>'.about-inside-grid article:nth-child(4) img',
        ],
        'contact' => ['hero'=>'.contact-hero-media img','image_feature'=>'.contact-feature-image img'],
        'gallery' => ['hero'=>'.gallery-hero-media img'],
        'franchise' => ['intro'=>'.franchise-intro-image'],
        'error_404' => ['main'=>'.error-media img'],
    ];

    $rules = [];
    foreach ($selectors[$pageKey] ?? [] as $sectionKey => $selector) {
        $mobile = trim((string) (($sectionMap[$sectionKey]['mobile_image'] ?? '') ?: ($sectionMap[$sectionKey]['image_mobile'] ?? '')));
        if ($mobile === '') continue;
        $quotedUrl = json_encode(media_url($mobile), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
        if (is_string($quotedUrl)) $rules[] = $selector . '{content:url(' . $quotedUrl . ') !important;}';
    }

    if ($rules !== []) {
        echo '<style id="cms-responsive-media">@media (max-width:767px){' . implode('', $rules) . '}</style>' . PHP_EOL;
    }
}

function getNoodleOptions(string $optionType): array
{
    $allowedTypes = ['noodle', 'protein', 'sauce', 'soup', 'spice'];

    if (!in_array($optionType, $allowedTypes, true)) {
        return [];
    }

    $statement = database()->prepare(
        'SELECT * FROM noodle_options
         WHERE option_type = :option_type
           AND status = :status
         ORDER BY sort_order ASC, id ASC'
    );
    $statement->execute([
        'option_type' => $optionType,
        'status' => 'active',
    ]);

    return $statement->fetchAll();
}

