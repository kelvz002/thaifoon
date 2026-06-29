<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$adminPageTitle = 'Website Settings';
$error = admin_flash('error');
$success = admin_flash('success');

$fontFamilyOptions = [
    'playfair' => 'Playfair Display',
    'poppins' => 'Poppins',
    'dancing' => 'Dancing Script',
    'georgia' => 'Georgia / Serif',
    'system' => 'System Sans',
];

$typographyFields = [
    'google_fonts_url' => ['label'=>'Google Fonts URL','type'=>'url','setting_type'=>'url','placeholder'=>'https://fonts.googleapis.com/css2?...','help'=>'Optional. Only fonts.googleapis.com stylesheet URLs are allowed.'],
    'font_heading_family' => ['label'=>'Heading Font Family','type'=>'select','setting_type'=>'font_family','default'=>'playfair','options'=>$fontFamilyOptions],
    'font_body_family' => ['label'=>'Body Font Family','type'=>'select','setting_type'=>'font_family','default'=>'poppins','options'=>$fontFamilyOptions],
    'font_nav_family' => ['label'=>'Navigation Font Family','type'=>'select','setting_type'=>'font_family','default'=>'poppins','options'=>$fontFamilyOptions],
    'font_button_family' => ['label'=>'Button Font Family','type'=>'select','setting_type'=>'font_family','default'=>'poppins','options'=>$fontFamilyOptions],
];

$typographySizeFields = [
    'h1' => 'H1 / Hero Title',
    'h2' => 'H2 / Section Title',
    'h3' => 'H3 / Card Title',
    'h4' => 'H4 / Subheading',
    'h5' => 'H5 / Small Heading',
    'body' => 'Body / Paragraph',
    'small' => 'Small / Caption',
    'nav' => 'Navigation',
    'button' => 'Button / CTA',
    'accent' => 'Accent / Eyebrow',
    'badge' => 'Badge / Label',
    'form' => 'Form Text',
];

foreach ($typographySizeFields as $token => $label) {
    foreach (['desktop' => 'Desktop', 'tablet' => 'Tablet', 'mobile' => 'Mobile'] as $device => $deviceLabel) {
        $typographyFields['font_' . $token . '_' . $device] = [
            'label' => $label . ' Size ' . $deviceLabel,
            'type' => 'text',
            'setting_type' => 'css_length',
            'placeholder' => 'e.g. 48px, 3rem, or clamp(3rem, 6vw, 5rem)',
        ];
    }
}

$typographyFields += [
    'line_height_heading' => ['label'=>'Heading Line Height','type'=>'text','setting_type'=>'line_height','default'=>'1.1','placeholder'=>'e.g. 1.1'],
    'line_height_body' => ['label'=>'Body Line Height','type'=>'text','setting_type'=>'line_height','default'=>'1.6','placeholder'=>'e.g. 1.6'],
    'line_height_button' => ['label'=>'Button Line Height','type'=>'text','setting_type'=>'line_height','default'=>'1.2','placeholder'=>'e.g. 1.2'],
    'font_weight_heading' => ['label'=>'Heading Font Weight','type'=>'select','setting_type'=>'font_weight','default'=>'700','options'=>['300'=>'Light 300','400'=>'Regular 400','500'=>'Medium 500','600'=>'SemiBold 600','700'=>'Bold 700','800'=>'ExtraBold 800','900'=>'Black 900']],
    'font_weight_body' => ['label'=>'Body Font Weight','type'=>'select','setting_type'=>'font_weight','default'=>'400','options'=>['300'=>'Light 300','400'=>'Regular 400','500'=>'Medium 500','600'=>'SemiBold 600','700'=>'Bold 700','800'=>'ExtraBold 800','900'=>'Black 900']],
    'font_weight_nav' => ['label'=>'Navigation Font Weight','type'=>'select','setting_type'=>'font_weight','default'=>'600','options'=>['300'=>'Light 300','400'=>'Regular 400','500'=>'Medium 500','600'=>'SemiBold 600','700'=>'Bold 700','800'=>'ExtraBold 800','900'=>'Black 900']],
    'font_weight_button' => ['label'=>'Button Font Weight','type'=>'select','setting_type'=>'font_weight','default'=>'700','options'=>['300'=>'Light 300','400'=>'Regular 400','500'=>'Medium 500','600'=>'SemiBold 600','700'=>'Bold 700','800'=>'ExtraBold 800','900'=>'Black 900']],
    'letter_spacing_heading' => ['label'=>'Heading Letter Spacing','type'=>'text','setting_type'=>'css_length_signed','default'=>'0','placeholder'=>'e.g. -0.03em'],
    'letter_spacing_body' => ['label'=>'Body Letter Spacing','type'=>'text','setting_type'=>'css_length_signed','default'=>'0','placeholder'=>'e.g. 0'],
    'letter_spacing_nav' => ['label'=>'Navigation Letter Spacing','type'=>'text','setting_type'=>'css_length_signed','default'=>'0','placeholder'=>'e.g. 0.01em'],
    'letter_spacing_button' => ['label'=>'Button Letter Spacing','type'=>'text','setting_type'=>'css_length_signed','default'=>'0','placeholder'=>'e.g. 0.01em'],
];

$settingTabs = [
    'general' => [
        'label' => 'General',
        'description' => 'Basic website identity, language, timezone, and date/time formatting.',
        'fields' => [
            'site_name' => ['label'=>'Site Name','type'=>'text','setting_type'=>'text','default'=>'ThaiFoon by Warinda','required'=>true],
            'site_tagline' => ['label'=>'Site Tagline','type'=>'text','setting_type'=>'text','default'=>'Fresh Thai Noodles, Made Your Way'],
            'site_description' => ['label'=>'Site Description','type'=>'textarea','setting_type'=>'textarea','default'=>'Fresh Thai noodles, bold flavors, and warm hospitality—made your way.'],
            'default_language' => ['label'=>'Default Language','type'=>'select','setting_type'=>'text','default'=>'en','options'=>['en'=>'English','ar'=>'Arabic']],
            'available_languages' => ['label'=>'Available Languages','type'=>'text','setting_type'=>'text','default'=>'en,ar'],
            'timezone' => ['label'=>'Timezone','type'=>'select','setting_type'=>'text','default'=>'Asia/Dubai','options'=>['Asia/Dubai'=>'Asia/Dubai','Asia/Kuwait'=>'Asia/Kuwait','Asia/Qatar'=>'Asia/Qatar']],
            'date_format' => ['label'=>'Date Format','type'=>'text','setting_type'=>'text','default'=>'d M Y'],
            'time_format' => ['label'=>'Time Format','type'=>'text','setting_type'=>'text','default'=>'h:i A'],
        ],
    ],
    'branding' => [
        'label' => 'Branding',
        'description' => 'Manage logo assets, default sharing image, and brand color values.',
        'fields' => [
            'logo' => ['label'=>'Logo','type'=>'image','setting_type'=>'image'],
            'logo_dark' => ['label'=>'Logo Dark','type'=>'image','setting_type'=>'image'],
            'logo_light' => ['label'=>'Logo Light','type'=>'image','setting_type'=>'image'],
            'favicon' => ['label'=>'Favicon','type'=>'image','setting_type'=>'image'],
            'footer_logo' => ['label'=>'Footer Logo','type'=>'image','setting_type'=>'image'],
            'admin_logo' => ['label'=>'Admin Logo','type'=>'image','setting_type'=>'image'],
            'default_og_image' => ['label'=>'Default OG Image','type'=>'image','setting_type'=>'image'],
            'brand_primary_color' => ['label'=>'Primary Color','type'=>'color','setting_type'=>'color','default'=>'#8A3B82'],
            'brand_secondary_color' => ['label'=>'Secondary Color','type'=>'color','setting_type'=>'color','default'=>'#FFF7EC'],
            'brand_accent_color' => ['label'=>'Accent Color','type'=>'color','setting_type'=>'color','default'=>'#E2A93B'],
            'brand_background_color' => ['label'=>'Background Color','type'=>'color','setting_type'=>'color','default'=>'#FFF7EC'],
        ],
    ],
    'typography' => [
        'label' => 'Typography',
        'description' => 'Control global typefaces, desktop/tablet/mobile sizes, weights, line-height, letter spacing, colors, and accent text.',
        'fields' => $typographyFields,
    ],
    'currency' => [
        'label' => 'Currency & Pricing',
        'description' => 'Controls price display across menu, offers, homepage cards, and noodle options.',
        'fields' => [
            'currency_code' => ['label'=>'Currency Code','type'=>'text','setting_type'=>'text','default'=>'AED'],
            'currency_symbol' => ['label'=>'Currency Symbol','type'=>'text','setting_type'=>'text','default'=>'AED'],
            'currency_custom_symbol' => ['label'=>'Custom Currency Symbol','type'=>'text','setting_type'=>'text','default'=>''],
            'currency_position' => ['label'=>'Currency Position','type'=>'select','setting_type'=>'text','default'=>'before_space','options'=>['before'=>'Before: AED42','before_space'=>'Before Space: AED 42','after'=>'After: 42AED','after_space'=>'After Space: 42 AED']],
            'currency_decimal_places' => ['label'=>'Decimal Places','type'=>'number','setting_type'=>'number','default'=>'2','attrs'=>'min="0" max="6"'],
            'currency_decimal_separator' => ['label'=>'Decimal Separator','type'=>'text','setting_type'=>'text','default'=>'.'],
            'currency_thousand_separator' => ['label'=>'Thousand Separator','type'=>'text','setting_type'=>'text','default'=>','],
            'show_trailing_zeros' => ['label'=>'Show Trailing Zeros','type'=>'boolean','setting_type'=>'boolean','default'=>'1'],
            'price_prefix' => ['label'=>'Price Prefix','type'=>'text','setting_type'=>'text'],
            'price_suffix' => ['label'=>'Price Suffix','type'=>'text','setting_type'=>'text'],
            'tax_label' => ['label'=>'Tax Label','type'=>'text','setting_type'=>'text','default'=>'VAT'],
            'tax_included' => ['label'=>'Tax Included','type'=>'boolean','setting_type'=>'boolean','default'=>'1'],
            'service_charge_label' => ['label'=>'Service Charge Label','type'=>'text','setting_type'=>'text','default'=>'Service charge'],
            'service_charge_enabled' => ['label'=>'Service Charge Enabled','type'=>'boolean','setting_type'=>'boolean','default'=>'0'],
        ],
    ],
    'contact' => [
        'label' => 'Contact Details',
        'description' => 'Global contact values used by footer and Contact page fallbacks.',
        'fields' => [
            'primary_phone' => ['label'=>'Primary Phone','type'=>'text','setting_type'=>'phone'],
            'secondary_phone' => ['label'=>'Secondary Phone','type'=>'text','setting_type'=>'phone'],
            'whatsapp_number' => ['label'=>'WhatsApp Number','type'=>'text','setting_type'=>'phone'],
            'primary_email' => ['label'=>'Primary Email','type'=>'email','setting_type'=>'email'],
            'support_email' => ['label'=>'Support Email','type'=>'email','setting_type'=>'email'],
            'catering_email' => ['label'=>'Catering Email','type'=>'email','setting_type'=>'email'],
            'franchise_email' => ['label'=>'Franchise Email','type'=>'email','setting_type'=>'email'],
            'main_address_en' => ['label'=>'Main Address EN','type'=>'textarea','setting_type'=>'textarea'],
            'main_address_ar' => ['label'=>'Main Address AR','type'=>'textarea','setting_type'=>'textarea','dir'=>'rtl'],
            'google_maps_link' => ['label'=>'Google Maps Link','type'=>'url','setting_type'=>'url'],
            'opening_hours_en' => ['label'=>'Opening Hours EN','type'=>'textarea','setting_type'=>'textarea'],
            'opening_hours_ar' => ['label'=>'Opening Hours AR','type'=>'textarea','setting_type'=>'textarea','dir'=>'rtl'],
        ],
    ],
    'business' => [
        'label' => 'Business / Branch Defaults',
        'description' => 'Defaults and business data used as fallbacks. Branch records still control branch-specific content.',
        'fields' => [
            'business_country' => ['label'=>'Business Country','type'=>'text','setting_type'=>'text','default'=>'AE'],
            'business_city' => ['label'=>'Business City','type'=>'text','setting_type'=>'text','default'=>'Dubai'],
            'business_area' => ['label'=>'Business Area','type'=>'text','setting_type'=>'text'],
            'business_registration_name' => ['label'=>'Business Registration Name','type'=>'text','setting_type'=>'text'],
            'business_license_number' => ['label'=>'Business License Number','type'=>'text','setting_type'=>'text'],
            'default_branch_order_link' => ['label'=>'Default Branch Order Link','type'=>'url','setting_type'=>'url'],
            'default_branch_opening_hours_en' => ['label'=>'Default Branch Opening Hours EN','type'=>'textarea','setting_type'=>'textarea'],
            'default_branch_opening_hours_ar' => ['label'=>'Default Branch Opening Hours AR','type'=>'textarea','setting_type'=>'textarea','dir'=>'rtl'],
        ],
    ],
    'social' => [
        'label' => 'Social Media',
        'description' => 'Empty social URLs are hidden on the frontend.',
        'fields' => [
            'instagram' => ['label'=>'Instagram','type'=>'url','setting_type'=>'url'],
            'facebook' => ['label'=>'Facebook','type'=>'url','setting_type'=>'url'],
            'tiktok' => ['label'=>'TikTok','type'=>'url','setting_type'=>'url'],
            'youtube' => ['label'=>'YouTube','type'=>'url','setting_type'=>'url'],
            'snapchat' => ['label'=>'Snapchat','type'=>'url','setting_type'=>'url'],
            'linkedin' => ['label'=>'LinkedIn','type'=>'url','setting_type'=>'url'],
            'x_twitter' => ['label'=>'X / Twitter','type'=>'url','setting_type'=>'url'],
            'google_business_profile' => ['label'=>'Google Business Profile','type'=>'url','setting_type'=>'url'],
        ],
    ],
    'delivery' => [
        'label' => 'Delivery / Ordering',
        'description' => 'Order buttons keep their current design and use these links as their source.',
        'fields' => [
            'order_now_link' => ['label'=>'Order Now Link','type'=>'url','setting_type'=>'url'],
            'talabat_link' => ['label'=>'Talabat Link','type'=>'url','setting_type'=>'url'],
            'careem_link' => ['label'=>'Careem Link','type'=>'url','setting_type'=>'url'],
            'noon_link' => ['label'=>'Noon Link','type'=>'url','setting_type'=>'url'],
            'keeta_link' => ['label'=>'Keeta Link','type'=>'url','setting_type'=>'url'],
            'deliveroo_link' => ['label'=>'Deliveroo Link','type'=>'url','setting_type'=>'url'],
            'whatsapp_order_link' => ['label'=>'WhatsApp Order Link','type'=>'url','setting_type'=>'url'],
            'online_ordering_enabled' => ['label'=>'Online Ordering Enabled','type'=>'boolean','setting_type'=>'boolean','default'=>'1'],
            'delivery_enabled' => ['label'=>'Delivery Enabled','type'=>'boolean','setting_type'=>'boolean','default'=>'1'],
            'pickup_enabled' => ['label'=>'Pickup Enabled','type'=>'boolean','setting_type'=>'boolean','default'=>'1'],
            'delivery_note_en' => ['label'=>'Delivery Note EN','type'=>'textarea','setting_type'=>'textarea'],
            'delivery_note_ar' => ['label'=>'Delivery Note AR','type'=>'textarea','setting_type'=>'textarea','dir'=>'rtl'],
        ],
    ],
    'seo' => [
        'label' => 'SEO Defaults',
        'description' => 'Global SEO fallbacks. Page-level SEO still takes priority.',
        'fields' => [
            'default_meta_title' => ['label'=>'Default Meta Title','type'=>'text','setting_type'=>'text'],
            'default_meta_description' => ['label'=>'Default Meta Description','type'=>'textarea','setting_type'=>'textarea'],
            'default_meta_keywords' => ['label'=>'Default Meta Keywords','type'=>'textarea','setting_type'=>'textarea'],
            'default_og_title' => ['label'=>'Default OG Title','type'=>'text','setting_type'=>'text'],
            'default_og_description' => ['label'=>'Default OG Description','type'=>'textarea','setting_type'=>'textarea'],
            'site_canonical_url' => ['label'=>'Site Canonical URL','type'=>'url','setting_type'=>'url','default'=>SITE_URL],
            'robots_indexing' => ['label'=>'Allow Search Indexing','type'=>'boolean','setting_type'=>'boolean','default'=>'1'],
            'schema_restaurant_name' => ['label'=>'Schema Restaurant Name','type'=>'text','setting_type'=>'text','default'=>'ThaiFoon by Warinda'],
            'schema_price_range' => ['label'=>'Schema Price Range','type'=>'text','setting_type'=>'text','default'=>'$$'],
            'schema_serves_cuisine' => ['label'=>'Schema Serves Cuisine','type'=>'text','setting_type'=>'text','default'=>'Thai,Noodles,Asian'],
            'schema_area_served' => ['label'=>'Schema Area Served','type'=>'text','setting_type'=>'text','default'=>'UAE'],
        ],
    ],
    'scripts' => [
        'label' => 'Scripts & Tracking',
        'description' => 'Tracking IDs and custom scripts. Only non-empty fields are rendered.',
        'fields' => [
            'google_analytics_id' => ['label'=>'Google Analytics ID','type'=>'text','setting_type'=>'text'],
            'google_tag_manager_id' => ['label'=>'Google Tag Manager ID','type'=>'text','setting_type'=>'text'],
            'google_search_console_verification' => ['label'=>'Google Search Console Verification','type'=>'text','setting_type'=>'text'],
            'meta_pixel_id' => ['label'=>'Meta Pixel ID','type'=>'text','setting_type'=>'text'],
            'tiktok_pixel_id' => ['label'=>'TikTok Pixel ID','type'=>'text','setting_type'=>'text'],
            'custom_head_scripts' => ['label'=>'Custom Head Scripts','type'=>'textarea','setting_type'=>'textarea'],
            'custom_body_start_scripts' => ['label'=>'Custom Body Start Scripts','type'=>'textarea','setting_type'=>'textarea'],
            'custom_footer_scripts' => ['label'=>'Custom Footer Scripts','type'=>'textarea','setting_type'=>'textarea'],
        ],
    ],
    'email' => [
        'label' => 'Email / Forms',
        'description' => 'Stored for form notification configuration. SMTP sending is not enabled unless implemented separately.',
        'fields' => [
            'form_recipient_email' => ['label'=>'Default Form Recipient','type'=>'email','setting_type'=>'email'],
            'contact_form_recipient' => ['label'=>'Contact Form Recipient','type'=>'email','setting_type'=>'email'],
            'catering_form_recipient' => ['label'=>'Catering Form Recipient','type'=>'email','setting_type'=>'email'],
            'franchise_form_recipient' => ['label'=>'Franchise Form Recipient','type'=>'email','setting_type'=>'email'],
            'send_admin_email_notifications' => ['label'=>'Send Admin Email Notifications','type'=>'boolean','setting_type'=>'boolean','default'=>'0'],
            'send_user_confirmation_email' => ['label'=>'Send User Confirmation Email','type'=>'boolean','setting_type'=>'boolean','default'=>'0'],
            'email_from_name' => ['label'=>'Email From Name','type'=>'text','setting_type'=>'text','default'=>'ThaiFoon by Warinda'],
            'email_from_address' => ['label'=>'Email From Address','type'=>'email','setting_type'=>'email'],
            'smtp_enabled' => ['label'=>'SMTP Enabled','type'=>'boolean','setting_type'=>'boolean','default'=>'0'],
            'smtp_host' => ['label'=>'SMTP Host','type'=>'text','setting_type'=>'text'],
            'smtp_port' => ['label'=>'SMTP Port','type'=>'number','setting_type'=>'number','attrs'=>'min="1" max="65535"'],
            'smtp_username' => ['label'=>'SMTP Username','type'=>'text','setting_type'=>'text'],
            'smtp_password' => ['label'=>'SMTP Password','type'=>'password','setting_type'=>'password'],
            'smtp_encryption' => ['label'=>'SMTP Encryption','type'=>'select','setting_type'=>'text','options'=>[''=>'None','tls'=>'TLS','ssl'=>'SSL']],
        ],
    ],
    'display' => [
        'label' => 'Display Preferences',
        'description' => 'Only controls frontend areas that already exist.',
        'fields' => [
            'show_language_switcher' => ['label'=>'Show Language Switcher','type'=>'boolean','setting_type'=>'boolean','default'=>'1'],
            'show_order_now_button' => ['label'=>'Show Order Now Button','type'=>'boolean','setting_type'=>'boolean','default'=>'1'],
            'show_social_strip' => ['label'=>'Show Social Strip','type'=>'boolean','setting_type'=>'boolean','default'=>'1'],
            'show_newsletter' => ['label'=>'Show Newsletter','type'=>'boolean','setting_type'=>'boolean','default'=>'0'],
            'show_footer_newsletter' => ['label'=>'Show Footer Newsletter','type'=>'boolean','setting_type'=>'boolean','default'=>'0'],
            'show_branch_shortcut' => ['label'=>'Show Branch Shortcut','type'=>'boolean','setting_type'=>'boolean','default'=>'1'],
            'show_prices' => ['label'=>'Show Prices','type'=>'boolean','setting_type'=>'boolean','default'=>'1'],
            'show_currency_code' => ['label'=>'Show Currency Text','type'=>'boolean','setting_type'=>'boolean','default'=>'1'],
            'show_tax_note' => ['label'=>'Show Tax Note','type'=>'boolean','setting_type'=>'boolean','default'=>'0'],
            'enable_animations' => ['label'=>'Enable Animations','type'=>'boolean','setting_type'=>'boolean','default'=>'1'],
            'enable_lazy_loading' => ['label'=>'Enable Lazy Loading','type'=>'boolean','setting_type'=>'boolean','default'=>'1'],
        ],
    ],
    'maintenance' => [
        'label' => 'Maintenance',
        'description' => 'Temporarily show a maintenance screen for public visitors. Admin remains accessible.',
        'fields' => [
            'maintenance_mode' => ['label'=>'Maintenance Mode','type'=>'boolean','setting_type'=>'boolean','default'=>'0'],
            'maintenance_title' => ['label'=>'Maintenance Title','type'=>'text','setting_type'=>'text','default'=>'ThaiFoon is getting a fresh update'],
            'maintenance_message' => ['label'=>'Maintenance Message','type'=>'textarea','setting_type'=>'textarea','default'=>'We are preparing something delicious. Please check back soon.'],
            'maintenance_allowed_ips' => ['label'=>'Allowed IPs','type'=>'textarea','setting_type'=>'textarea'],
            'admin_email_for_alerts' => ['label'=>'Admin Email for Alerts','type'=>'email','setting_type'=>'email'],
        ],
    ],
];

$settingDefinitions = [];
foreach ($settingTabs as $tab) {
    foreach ($tab['fields'] as $key => $definition) {
        $settingDefinitions[$key] = $definition;
    }
}

$aliases = [
    'primary_phone' => ['contact_phone'],
    'primary_email' => ['contact_email'],
    'instagram' => ['instagram_url'],
    'facebook' => ['facebook_url'],
    'tiktok' => ['tiktok_url'],
    'youtube' => ['youtube_url'],
    'order_now_link' => ['order_url'],
    'talabat_link' => ['delivery_talabat_url'],
    'careem_link' => ['delivery_careem_url'],
    'noon_link' => ['delivery_snoonu_url'],
    'currency_decimal_places' => ['currency_decimals'],
    'main_address_en' => ['address_en'],
    'main_address_ar' => ['address_ar'],
    'business_country' => ['address_country_code'],
    'schema_price_range' => ['price_range'],
    'font_heading_family' => ['typography_heading_font_family'],
    'font_body_family' => ['typography_body_font_family'],
    'font_nav_family' => ['typography_nav_font_family'],
    'font_button_family' => ['typography_button_font_family'],
    'font_h1_desktop' => ['h1_font_size_desktop'],
    'font_h1_tablet' => ['h1_font_size_tablet'],
    'font_h1_mobile' => ['h1_font_size_mobile'],
    'font_h2_desktop' => ['h2_font_size_desktop'],
    'font_h2_tablet' => ['h2_font_size_tablet'],
    'font_h2_mobile' => ['h2_font_size_mobile'],
    'font_h3_desktop' => ['h3_font_size_desktop'],
    'font_h3_tablet' => ['h3_font_size_tablet'],
    'font_h3_mobile' => ['h3_font_size_mobile'],
    'font_h4_desktop' => ['h4_font_size_desktop'],
    'font_h4_tablet' => ['h4_font_size_tablet'],
    'font_h4_mobile' => ['h4_font_size_mobile'],
    'font_h5_desktop' => ['h5_font_size_desktop'],
    'font_h5_tablet' => ['h5_font_size_tablet'],
    'font_h5_mobile' => ['h5_font_size_mobile'],
    'font_body_desktop' => ['p_font_size_desktop', 'body_font_size_desktop'],
    'font_body_tablet' => ['p_font_size_tablet', 'body_font_size_tablet'],
    'font_body_mobile' => ['p_font_size_mobile', 'body_font_size_mobile'],
    'font_small_desktop' => ['small_font_size_desktop'],
    'font_small_tablet' => ['small_font_size_tablet'],
    'font_small_mobile' => ['small_font_size_mobile'],
    'font_nav_desktop' => ['nav_font_size_desktop'],
    'font_nav_tablet' => ['nav_font_size_tablet'],
    'font_nav_mobile' => ['nav_font_size_mobile'],
    'font_button_desktop' => ['button_font_size_desktop'],
    'font_button_tablet' => ['button_font_size_tablet'],
    'font_button_mobile' => ['button_font_size_mobile'],
    'font_accent_desktop' => ['accent_font_size_desktop', 'script_font_size_desktop'],
    'font_accent_tablet' => ['accent_font_size_tablet', 'script_font_size_tablet'],
    'font_accent_mobile' => ['accent_font_size_mobile', 'script_font_size_mobile'],
    'font_badge_desktop' => ['badge_font_size_desktop'],
    'font_badge_tablet' => ['badge_font_size_tablet'],
    'font_badge_mobile' => ['badge_font_size_mobile'],
    'font_form_desktop' => ['form_label_font_size_desktop', 'form_input_font_size_desktop'],
    'font_form_tablet' => ['form_label_font_size_tablet', 'form_input_font_size_tablet'],
    'font_form_mobile' => ['form_label_font_size_mobile', 'form_input_font_size_mobile'],
    'line_height_heading' => ['h1_line_height', 'h2_line_height', 'h3_line_height', 'h4_line_height', 'h5_line_height'],
    'line_height_body' => ['p_line_height', 'body_line_height', 'small_line_height'],
    'line_height_button' => ['button_line_height'],
    'font_weight_heading' => ['h1_font_weight', 'h2_font_weight', 'h3_font_weight', 'h4_font_weight', 'h5_font_weight'],
    'font_weight_body' => ['p_font_weight', 'body_font_weight', 'small_font_weight'],
    'font_weight_nav' => ['nav_font_weight'],
    'font_weight_button' => ['button_font_weight'],
    'letter_spacing_heading' => ['h1_letter_spacing', 'h2_letter_spacing', 'h3_letter_spacing', 'h4_letter_spacing', 'h5_letter_spacing'],
    'letter_spacing_body' => ['p_letter_spacing', 'body_letter_spacing', 'small_letter_spacing'],
    'letter_spacing_nav' => ['nav_letter_spacing'],
    'letter_spacing_button' => ['button_letter_spacing'],
];

$settings = [];
try {
    $statement = database()->prepare('SELECT setting_key, setting_value FROM site_settings');
    $statement->execute();
    foreach ($statement->fetchAll() as $row) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
} catch (PDOException $exception) {
    error_log('Settings load failed: ' . $exception->getMessage());
    $error = 'Website settings are temporarily unavailable.';
}

$value = static function (string $key, string $default = '') use (&$settings, $settingDefinitions, $aliases): string {
    if (array_key_exists($key, $settings)) {
        if ($settings[$key] !== '') return (string) $settings[$key];
    }

    foreach ($aliases[$key] ?? [] as $alias) {
        if (array_key_exists($alias, $settings) && $settings[$alias] !== '') {
            return (string) $settings[$alias];
        }
    }

    return (string) ($settingDefinitions[$key]['default'] ?? $default);
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!admin_csrf_is_valid($_POST['csrf_token'] ?? null)) {
        $error = 'Your session expired. Please try again.';
    } else {
        $activeTab = (string) ($_POST['settings_tab'] ?? 'all');
        $tabsToSave = $activeTab === 'all' || !isset($settingTabs[$activeTab]) ? array_keys($settingTabs) : [$activeTab];
        $values = [];
        $types = [];
        $uploaded = [];

        foreach ($tabsToSave as $tabKey) {
            foreach ($settingTabs[$tabKey]['fields'] as $key => $definition) {
                $type = (string) ($definition['type'] ?? 'text');
                $settingType = (string) ($definition['setting_type'] ?? 'text');
                $types[$key] = $settingType;
                if ($type === 'boolean') {
                    $values[$key] = isset($_POST[$key]) ? '1' : '0';
                } elseif ($type === 'image') {
                    $values[$key] = $value($key);
                } elseif ($type === 'password' && trim((string) ($_POST[$key] ?? '')) === '') {
                    $values[$key] = $value($key);
                } else {
                    $values[$key] = trim((string) ($_POST[$key] ?? ''));
                }
            }
        }

        foreach ($values as $key => $fieldValue) {
            $definition = $settingDefinitions[$key] ?? [];
            if (!empty($definition['required']) && trim((string) $fieldValue) === '') {
                $error = $definition['label'] . ' is required.';
                break;
            }
            if (($definition['type'] ?? '') === 'email' && $fieldValue !== '' && !filter_var($fieldValue, FILTER_VALIDATE_EMAIL)) {
                $error = 'Please enter a valid email address for ' . $definition['label'] . '.';
                break;
            }
            if (($definition['type'] ?? '') === 'url' && $fieldValue !== '' && !is_safe_http_url($fieldValue)) {
                $error = 'Please enter a valid HTTP or HTTPS URL for ' . $definition['label'] . '.';
                break;
            }
            if ($key === 'google_fonts_url' && $fieldValue !== '' && !str_starts_with($fieldValue, 'https://fonts.googleapis.com/')) {
                $error = 'Google Fonts URL must start with https://fonts.googleapis.com/.';
                break;
            }
            if (($definition['type'] ?? '') === 'color' && $fieldValue !== '' && !preg_match('/^#[0-9a-f]{6}$/i', $fieldValue)) {
                $error = 'Please enter a valid color for ' . $definition['label'] . '.';
                break;
            }
            if (($definition['setting_type'] ?? '') === 'css_length' && $fieldValue !== '' && !cms_css_length($fieldValue)) {
                $error = 'Please enter a valid CSS size for ' . $definition['label'] . '.';
                break;
            }
            if (($definition['setting_type'] ?? '') === 'css_length_signed' && $fieldValue !== '' && !cms_css_length($fieldValue, true)) {
                $error = 'Please enter a valid CSS spacing value for ' . $definition['label'] . '.';
                break;
            }
            if (($definition['setting_type'] ?? '') === 'line_height' && $fieldValue !== '' && !cms_line_height($fieldValue)) {
                $error = 'Please enter a valid line height for ' . $definition['label'] . '.';
                break;
            }
            if (($definition['setting_type'] ?? '') === 'font_weight' && $fieldValue !== '' && !in_array($fieldValue, ['300','400','500','600','700','800','900'], true)) {
                $error = 'Please choose a valid font weight for ' . $definition['label'] . '.';
                break;
            }
            if (($definition['setting_type'] ?? '') === 'text_transform' && $fieldValue !== '' && !in_array($fieldValue, ['none','uppercase','lowercase','capitalize'], true)) {
                $error = 'Please choose a valid text transform for ' . $definition['label'] . '.';
                break;
            }
            if (($definition['setting_type'] ?? '') === 'font_family' && $fieldValue !== '' && !in_array($fieldValue, ['playfair','poppins','dancing','georgia','system'], true)) {
                $error = 'Please choose a valid font family for ' . $definition['label'] . '.';
                break;
            }
        }

        if (!$error) {
            try {
                foreach ($values as $key => $fieldValue) {
                    if (($settingDefinitions[$key]['type'] ?? '') === 'image' && isset($_FILES[$key]) && ($_FILES[$key]['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                        $newPath = upload_image($_FILES[$key], 'settings');
                        if ($newPath) {
                            $uploaded[$key] = $newPath;
                            $values[$key] = $newPath;
                        }
                    }
                }

                foreach ($aliases as $source => $aliasKeys) {
                    if (array_key_exists($source, $values)) {
                        foreach ($aliasKeys as $alias) {
                            $values[$alias] = $values[$source];
                            $types[$alias] = $types[$source] ?? 'text';
                        }
                    }
                }

                $connection = database();
                $connection->beginTransaction();
                $upsert = $connection->prepare(
                    'INSERT INTO site_settings (setting_key, setting_value, setting_type)
                     VALUES (:setting_key, :setting_value, :setting_type)
                     ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), setting_type = VALUES(setting_type)'
                );
                foreach ($values as $key => $fieldValue) {
                    $upsert->execute([
                        'setting_key' => $key,
                        'setting_value' => $fieldValue,
                        'setting_type' => $types[$key] ?? 'text',
                    ]);
                }
                $connection->commit();

                foreach ($uploaded as $key => $newPath) {
                    $oldPath = (string) ($settings[$key] ?? '');
                    if ($oldPath !== '' && $oldPath !== $newPath) delete_uploaded_image($oldPath);
                }
                admin_flash('success', 'Website settings updated successfully.');
                redirect('admin/settings.php#settings-' . e($activeTab));
            } catch (PDOException $exception) {
                if (isset($connection) && $connection->inTransaction()) $connection->rollBack();
                foreach ($uploaded as $path) delete_uploaded_image($path);
                error_log('Settings save failed: ' . $exception->getMessage());
                $error = 'Website settings could not be saved.';
            } catch (RuntimeException $exception) {
                foreach ($uploaded as $path) delete_uploaded_image($path);
                $error = $exception->getMessage();
            }
        }

        $settings = array_merge($settings, $values ?? []);
    }
}

$renderField = static function (string $key, array $definition) use ($value): void {
    $type = (string) ($definition['type'] ?? 'text');
    $label = (string) ($definition['label'] ?? $key);
    $current = $value($key);
    $dir = isset($definition['dir']) ? ' dir="' . e((string) $definition['dir']) . '"' : '';
    $attrs = isset($definition['attrs']) ? ' ' . (string) $definition['attrs'] : '';
    $placeholder = isset($definition['placeholder']) ? ' placeholder="' . e((string) $definition['placeholder']) . '"' : '';
    echo '<label' . $dir . '>' . e($label);
    if ($type === 'textarea') {
        echo '<textarea name="' . e($key) . '" rows="4"' . $placeholder . '>' . e($current) . '</textarea>';
    } elseif ($type === 'select') {
        echo '<select name="' . e($key) . '">';
        foreach (($definition['options'] ?? []) as $optionValue => $optionLabel) {
            echo '<option value="' . e((string) $optionValue) . '"' . ($current === (string) $optionValue ? ' selected' : '') . '>' . e((string) $optionLabel) . '</option>';
        }
        echo '</select>';
    } elseif ($type === 'boolean') {
        echo '<span class="admin-switch"><input type="checkbox" name="' . e($key) . '" value="1"' . ($current === '1' || strtolower($current) === 'yes' ? ' checked' : '') . '><span><strong>' . e($label) . '</strong><small>Enabled / disabled</small></span></span>';
    } elseif ($type === 'image') {
        echo '<input type="file" name="' . e($key) . '" accept="image/jpeg,image/png,image/webp,image/svg+xml,image/x-icon,.ico">';
        if ($current !== '') echo '<small>Current: ' . e($current) . '</small><div class="admin-settings-previews"><div><img src="' . e(url($current)) . '" alt="' . e($label) . '"></div></div>';
    } elseif ($type === 'password') {
        echo '<input type="password" name="' . e($key) . '" value="" autocomplete="new-password" placeholder="' . ($current !== '' ? 'Leave blank to keep current password' : '') . '">';
    } else {
        $inputType = in_array($type, ['text','email','url','number','color'], true) ? $type : 'text';
        echo '<input type="' . e($inputType) . '" name="' . e($key) . '" value="' . e($current) . '"' . $attrs . $placeholder . '>';
    }
    if (!empty($definition['help'])) echo '<small>' . e((string) $definition['help']) . '</small>';
    echo '</label>';
};
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Website Settings | <?= e(APP_NAME) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(admin_url('assets/css/admin.css')) ?>">
</head>
<body class="admin-body">
<?php require __DIR__ . '/includes/sidebar.php'; ?>
<div class="admin-main">
    <?php require __DIR__ . '/includes/topbar.php'; ?>
    <main class="admin-content">
        <?php if ($error): ?><div class="admin-alert admin-alert-error" role="alert"><?= e($error) ?></div><?php endif; ?>
        <?php if ($success): ?><div class="admin-alert admin-alert-success" role="status"><?= e($success) ?></div><?php endif; ?>
        <section class="admin-panel">
            <div class="admin-panel-heading admin-content-heading">
                <div>
                    <span class="admin-kicker">Configuration</span>
                    <h2>Website Settings</h2>
                    <p>Manage global business, branding, currency, contact, delivery, SEO, scripts, display, and maintenance settings.</p>
                </div>
            </div>
            <div class="admin-row-actions" style="flex-wrap:wrap;justify-content:flex-start">
                <?php foreach ($settingTabs as $tabKey => $tab): ?>
                    <a class="admin-row-action" href="#settings-<?= e($tabKey) ?>"><?= e($tab['label']) ?></a>
                <?php endforeach; ?>
            </div>
        </section>

        <?php foreach ($settingTabs as $tabKey => $tab): ?>
            <section class="admin-panel admin-form-panel" id="settings-<?= e($tabKey) ?>">
                <div class="admin-panel-heading">
                    <div>
                        <span class="admin-kicker"><?= e($tab['label']) ?></span>
                        <h2><?= e($tab['label']) ?></h2>
                        <p><?= e($tab['description']) ?></p>
                    </div>
                </div>
                <form id="settings-form-<?= e($tabKey) ?>" class="admin-form admin-settings-form" method="post" action="<?= e(admin_url('settings.php#settings-' . $tabKey)) ?>" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?= e(admin_csrf_token()) ?>">
                    <input type="hidden" name="settings_tab" value="<?= e($tabKey) ?>">
                    <div class="admin-settings-save-dock" aria-label="<?= e($tab['label']) ?> save controls">
                        <div>
                            <strong><?= e($tab['label']) ?></strong>
                            <small>Save changes for this settings group</small>
                        </div>
                        <button class="admin-button" type="submit">Save <?= e($tab['label']) ?></button>
                    </div>
                    <div class="admin-form-grid admin-form-grid-3">
                        <?php foreach ($tab['fields'] as $key => $definition): ?>
                            <?php $renderField($key, $definition); ?>
                        <?php endforeach; ?>
                    </div>
                    <?php if ($tabKey === 'currency'): ?>
                        <p class="admin-help">Preview: <strong><?= e(formatPrice(42)) ?></strong></p>
                    <?php endif; ?>
                    <?php if ($tabKey === 'typography'): ?>
                        <?php
                            $previewHeadingStack = typography_font_stack($value('font_heading_family', 'playfair')) ?: 'Georgia, serif';
                            $previewBodyStack = typography_font_stack($value('font_body_family', 'poppins')) ?: 'Arial, sans-serif';
                            $previewButtonStack = typography_font_stack($value('font_button_family', 'poppins')) ?: 'Arial, sans-serif';
                            $previewNavStack = typography_font_stack($value('font_nav_family', 'poppins')) ?: 'Arial, sans-serif';
                            $previewH1 = typography_css_length($value('font_h1_desktop', ''), '48px');
                            $previewH2 = typography_css_length($value('font_h2_desktop', ''), '32px');
                            $previewBody = typography_css_length($value('font_body_desktop', ''), '16px');
                            $previewButton = typography_css_length($value('font_button_desktop', ''), '14px');
                            $previewNav = typography_css_length($value('font_nav_desktop', ''), '13px');
                        ?>
                        <div class="admin-panel" style="margin-top:1rem;padding:1rem">
                            <span class="admin-kicker">Typography Preview</span>
                            <h1 style="margin:.35rem 0;font-family:<?= e($previewHeadingStack) ?>;font-size:<?= e($previewH1) ?>;line-height:<?= e($value('line_height_heading', '1.1')) ?>">Fresh Thai Noodles</h1>
                            <h2 style="margin:.35rem 0;font-family:<?= e($previewHeadingStack) ?>;font-size:<?= e($previewH2) ?>;line-height:<?= e($value('line_height_heading', '1.1')) ?>">Section Title Preview</h2>
                            <p style="max-width:680px;font-family:<?= e($previewBodyStack) ?>;font-size:<?= e($previewBody) ?>;line-height:<?= e($value('line_height_body', '1.6')) ?>">Body text preview for ThaiFoon content, cards, descriptions, branch details, and page copy.</p>
                            <p style="font-family:<?= e($previewNavStack) ?>;font-size:<?= e($previewNav) ?>;font-weight:<?= e($value('font_weight_nav', '600')) ?>">Home &nbsp; Menu &nbsp; Noodle Bar &nbsp; Branches</p>
                            <span class="admin-button" style="font-family:<?= e($previewButtonStack) ?>;font-size:<?= e($previewButton) ?>;line-height:<?= e($value('line_height_button', '1.2')) ?>">Button Preview</span>
                        </div>
                    <?php endif; ?>
                    <div class="admin-form-actions admin-settings-bottom-actions">
                        <span>Finished editing <?= e($tab['label']) ?>?</span>
                        <button class="admin-button" type="submit">Save <?= e($tab['label']) ?></button>
                    </div>
                </form>
            </section>
        <?php endforeach; ?>
    </main>
</div>
<script src="<?= e(admin_url('assets/js/admin.js')) ?>" defer></script>
</body>
</html>
