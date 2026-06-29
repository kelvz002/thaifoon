<?php

declare(strict_types=1);

function pageContentDefinitions(): array
{
    return [
        'home' => ['title'=>'Home','url'=>'index.php','sections'=>['hero','builder','builder_noodle','builder_protein','builder_sauce','builder_spice','recommended','menu_categories','promise','promise_fresh','promise_flavors','promise_made_your_way','promise_convenience','about_preview','branches_preview','delivery_cta']],
        'menu' => ['title'=>'Menu','url'=>'menu.php','sections'=>['hero','hero_callout','category_tabs','menu_tools','menu_grid','empty_state','delivery_cta']],
        'noodle_bar' => ['title'=>'Noodle Bar','url'=>'noodle-bar.php','sections'=>['hero','hero_formula','ordering_guide','step_noodles','step_protein','step_sauce_soup','step_spice','builder_noodles','builder_protein','builder_flavor','builder_spice','bowl_summary','noodle_options','protein_options','sauce_options','soup_options','spice_guide','must_try','order_cta']],
        'branches' => ['title'=>'Branches','url'=>'branches.php','sections'=>['hero','hero_benefit_locations','hero_benefit_fresh','hero_benefit_delivery','branch_filter','branch_list','branch_cards','empty_state','map_section','map_locations','delivery_cta']],
        'offers' => ['title'=>'Offers','url'=>'offers.php','sections'=>['hero','hero_benefit_value','hero_benefit_fresh','hero_benefit_delivery','mobile_offer_nav','featured_offer','offers_grid','offer_cards','empty_state','terms_note','order_cta']],
        'catering' => ['title'=>'Catering (Coming Soon)','url'=>'catering.php','sections'=>['hero','intro','packages','why_choose','inquiry_form']],
        'about' => ['title'=>'About','url'=>'about.php','sections'=>['hero','brand_story','food_philosophy','promise_banner','noodle_bar','hospitality','inside_thaifoon','stats','cta']],
        'contact' => ['title'=>'Contact','url'=>'contact.php','sections'=>['hero','contact_form','branch_shortcut','social_strip','faq','image_feature']],
        'gallery' => ['title'=>'Gallery','url'=>'gallery.php','sections'=>['hero','filter_tabs','gallery_grid','instagram_cta']],
        'franchise' => ['title'=>'Franchise','url'=>'franchise.php','sections'=>['hero','why_thaifoon','business_format','brand_strengths','franchise_support','ideal_locations','inquiry_form']],
        'privacy_policy' => ['title'=>'Privacy Policy','url'=>'privacy-policy.php','sections'=>['hero','policy_content','contact_info']],
        'terms_conditions' => ['title'=>'Terms & Conditions','url'=>'terms-conditions.php','sections'=>['hero','terms_content','contact_info']],
        'error_404' => ['title'=>'404 Page','url'=>'404.php','sections'=>['hero','message','cta']],
    ];
}

function pageContentSectionAliases(): array
{
    return [
        'home' => ['builder'=>['build_bowl'],'recommended'=>['best_sellers'],'promise'=>['fresh_promise']],
        'error_404' => ['hero'=>['main']],
    ];
}

function pageContentAdminLabel(string $sectionKey): string
{
    return ucwords(str_replace('_', ' ', $sectionKey)) . ' Section';
}

function pageContentRequiredSectionKeys(string $pageKey): array
{
    $definitions = pageContentDefinitions();

    return $definitions[$pageKey]['sections'] ?? [];
}

function pageContentStrictSectionPage(string $pageKey): bool
{
    return in_array($pageKey, ['contact', 'about'], true);
}

function syncPageContentDefinitionSections(string $pageKey): void
{
    $sectionKeys = pageContentRequiredSectionKeys($pageKey);
    if ($sectionKeys === []) {
        return;
    }

    $insert = database()->prepare(
        "INSERT INTO page_sections (page_key, section_key, admin_label, sort_order, status)
         VALUES (:page_key, :section_key, :admin_label, :sort_order, 'active')
         ON DUPLICATE KEY UPDATE
            admin_label = COALESCE(NULLIF(admin_label, ''), VALUES(admin_label)),
            sort_order = VALUES(sort_order)"
    );

    $sort = 10;
    foreach ($sectionKeys as $sectionKey) {
        $insert->execute([
            'page_key' => $pageKey,
            'section_key' => $sectionKey,
            'admin_label' => pageContentAdminLabel($sectionKey),
            'sort_order' => $sort,
        ]);
        $sort += 10;
    }

    if (pageContentStrictSectionPage($pageKey)) {
        $placeholders = implode(',', array_fill(0, count($sectionKeys), '?'));
        $cleanup = database()->prepare(
            "UPDATE page_sections
             SET status = 'inactive'
             WHERE page_key = ?
               AND section_key NOT IN ($placeholders)
               AND status = 'active'"
        );
        $cleanup->execute(array_merge([$pageKey], $sectionKeys));
    }
}

function ensureShopifyPageContentSchema(): void
{
    database()->exec("CREATE TABLE IF NOT EXISTS icons (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        icon_key VARCHAR(100) NOT NULL,
        name VARCHAR(190) NOT NULL,
        icon_type ENUM('section_icon','menu_category_icon','usp_icon','divider_icon','button_icon','branch_icon','social_icon','custom') NOT NULL DEFAULT 'custom',
        icon_file VARCHAR(255) NULL,
        alt_text_en VARCHAR(255) NULL,
        alt_text_ar VARCHAR(255) NULL,
        width_desktop VARCHAR(32) NULL,
        width_tablet VARCHAR(32) NULL,
        width_mobile VARCHAR(32) NULL,
        height_desktop VARCHAR(32) NULL,
        height_tablet VARCHAR(32) NULL,
        height_mobile VARCHAR(32) NULL,
        status ENUM('active','inactive') NOT NULL DEFAULT 'active',
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY uq_icons_icon_key (icon_key),
        KEY idx_icons_type_status (icon_type, status),
        KEY idx_icons_status (status)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    database()->exec("CREATE TABLE IF NOT EXISTS section_feature_items (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        page_key VARCHAR(100) NOT NULL,
        section_key VARCHAR(100) NOT NULL,
        title_en VARCHAR(190) NULL,
        title_ar VARCHAR(190) NULL,
        description_en TEXT NULL,
        description_ar TEXT NULL,
        icon_id BIGINT UNSIGNED NULL,
        icon_image VARCHAR(255) NULL,
        icon_size_desktop VARCHAR(32) NULL,
        icon_size_tablet VARCHAR(32) NULL,
        icon_size_mobile VARCHAR(32) NULL,
        sort_order INT UNSIGNED NOT NULL DEFAULT 0,
        status ENUM('active','inactive') NOT NULL DEFAULT 'active',
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY idx_section_feature_items_display (page_key, section_key, status, sort_order),
        KEY idx_section_feature_items_icon (icon_id),
        CONSTRAINT fk_section_feature_items_icon FOREIGN KEY (icon_id) REFERENCES icons (id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $required = [
        'admin_label' => 'VARCHAR(190) NULL AFTER section_key',
        'desktop_image' => 'VARCHAR(255) NULL AFTER image',
        'mobile_image' => 'VARCHAR(255) NULL AFTER desktop_image',
        'background_image' => 'VARCHAR(255) NULL AFTER mobile_image',
        'mobile_background_image' => 'VARCHAR(255) NULL AFTER background_image',
        'image_alt_en' => 'VARCHAR(255) NULL AFTER mobile_background_image',
        'image_alt_ar' => 'VARCHAR(255) NULL AFTER image_alt_en',
        'image_mobile' => 'VARCHAR(255) NULL AFTER image_alt_ar',
        'icon' => 'VARCHAR(255) NULL AFTER image_mobile',
        'icon_mobile' => 'VARCHAR(255) NULL AFTER icon',
        'icon_id' => 'BIGINT UNSIGNED NULL AFTER icon_mobile',
        'icon_position' => "ENUM('before_title','after_title','divider','card_icon','background_accent') NOT NULL DEFAULT 'card_icon' AFTER icon_id",
        'icon_size_desktop' => 'VARCHAR(32) NULL AFTER icon_position',
        'icon_size_tablet' => 'VARCHAR(32) NULL AFTER icon_size_desktop',
        'icon_size_mobile' => 'VARCHAR(32) NULL AFTER icon_size_tablet',
        'title_font_size_desktop' => 'VARCHAR(32) NULL AFTER icon_size_mobile',
        'title_font_size_mobile' => 'VARCHAR(32) NULL AFTER title_font_size_desktop',
        'subtitle_font_size_desktop' => 'VARCHAR(32) NULL AFTER title_font_size_mobile',
        'subtitle_font_size_mobile' => 'VARCHAR(32) NULL AFTER subtitle_font_size_desktop',
        'body_font_size_desktop' => 'VARCHAR(32) NULL AFTER subtitle_font_size_mobile',
        'body_font_size_mobile' => 'VARCHAR(32) NULL AFTER body_font_size_desktop',
        'button_font_size_desktop' => 'VARCHAR(32) NULL AFTER body_font_size_mobile',
        'button_font_size_mobile' => 'VARCHAR(32) NULL AFTER button_font_size_desktop',
    ];
    $columns = database()->query('SHOW COLUMNS FROM page_sections')->fetchAll();
    $existing = array_fill_keys(array_column($columns, 'Field'), true);

    foreach ($required as $column => $definition) {
        if (!isset($existing[$column])) {
            database()->exec('ALTER TABLE page_sections ADD COLUMN ' . $column . ' ' . $definition);
            $existing[$column] = true;
        }
    }

    database()->exec("UPDATE page_sections SET desktop_image = image WHERE (desktop_image IS NULL OR desktop_image = '') AND image IS NOT NULL AND image <> ''");
    if (isset($existing['image_mobile'])) {
        database()->exec("UPDATE page_sections SET mobile_image = image_mobile WHERE (mobile_image IS NULL OR mobile_image = '') AND image_mobile IS NOT NULL AND image_mobile <> ''");
    }
    database()->exec("UPDATE page_sections SET admin_label = CONCAT(UPPER(LEFT(REPLACE(section_key, '_', ' '), 1)), SUBSTRING(REPLACE(section_key, '_', ' '), 2), ' Section') WHERE admin_label IS NULL OR admin_label = ''");
}

function ensureDefaultPageContentSections(): void
{
    $definitions = pageContentDefinitions();
    $aliases = pageContentSectionAliases();
    $find = database()->prepare('SELECT section_key FROM page_sections WHERE page_key = :page_key');
    $insert = database()->prepare(
        "INSERT IGNORE INTO page_sections (page_key, section_key, admin_label, sort_order, status)
         SELECT :page_key, :section_key, :admin_label, :sort_order, 'active'
         FROM pages WHERE page_key = :existing_page_key LIMIT 1"
    );

    foreach ($definitions as $pageKey => $definition) {
        $find->execute(['page_key'=>$pageKey]);
        $existing = array_fill_keys($find->fetchAll(PDO::FETCH_COLUMN), true);
        $sort = 10;
        foreach ($definition['sections'] as $sectionKey) {
            $fulfilled = isset($existing[$sectionKey]);
            foreach ($aliases[$pageKey][$sectionKey] ?? [] as $alias) {
                $fulfilled = $fulfilled || isset($existing[$alias]);
            }
            if (!$fulfilled) {
                $insert->execute([
                    'page_key'=>$pageKey,
                    'existing_page_key'=>$pageKey,
                    'section_key'=>$sectionKey,
                    'admin_label'=>pageContentAdminLabel($sectionKey),
                    'sort_order'=>$sort,
                ]);
                $existing[$sectionKey] = true;
            }
            $sort += 10;
        }
    }
}

function preparePageContentManager(): void
{
    ensureShopifyPageContentSchema();
    ensureDefaultPageContentSections();
    ensureAboutDefaultFeatureItems();
}

function ensureAboutDefaultFeatureItems(): void
{
    $groups = [
        'food_philosophy' => [
            ['Fresh Ingredients', 'مكونات طازجة', 'We use the finest, quality ingredients every day.', 'نستخدم أجود المكونات الطازجة كل يوم.', 10],
            ['Authentic Flavors', 'نكهات أصيلة', 'Bringing you the true taste of Thai cuisine.', 'نقدم لك المذاق الحقيقي للمطبخ التايلاندي.', 20],
            ['Customizable', 'قابل للتخصيص', 'Build your bowl your way with our Noodle Bar.', 'حضّر طبقك على طريقتك مع بار النودلز.', 30],
            ['Made with Love', 'مصنوع بحب', 'Every dish is crafted with passion and warm hospitality.', 'كل طبق يُحضّر بشغف وضيافة دافئة.', 40],
        ],
        'noodle_bar' => [
            ['Choose Your Noodle', 'اختر النودلز', 'Rice noodles, egg noodles, glass noodles, and more.', 'نودلز الأرز أو البيض أو الزجاج والمزيد.', 10],
            ['Choose Your Protein', 'اختر البروتين', 'Shrimp, chicken, beef, tofu, and more.', 'روبيان، دجاج، لحم، توفو والمزيد.', 20],
            ['Choose Sauce or Soup', 'اختر الصلصة أو الشوربة', 'Pad Thai, Tom Yum, green curry, and more.', 'باد تاي، توم يام، كاري أخضر والمزيد.', 30],
            ['Choose Spice Level', 'اختر مستوى الحرارة', 'Mild, medium, hot, or Thai hot.', 'خفيف، متوسط، حار أو حار تايلاندي.', 40],
        ],
        'hospitality' => [
            ['Quality You Can Taste', 'جودة يمكنك تذوقها', 'Freshly prepared Thai comfort food with care.', 'طعام تايلاندي طازج يُحضّر بعناية.', 10],
            ['Hygienic & Safe', 'نظيف وآمن', 'Clean kitchens, trusted ingredients, and careful service.', 'مطابخ نظيفة ومكونات موثوقة وخدمة دقيقة.', 20],
            ['Fast & Friendly Service', 'خدمة سريعة وودودة', 'Warm hospitality served quickly and with a smile.', 'ضيافة دافئة تُقدم بسرعة وابتسامة.', 30],
        ],
        'inside_thaifoon' => [
            ['Comfortable Spaces', 'مساحات مريحة', 'Warm interiors made for easy Thai dining.', 'مساحات دافئة لتجربة طعام تايلاندية مريحة.', 10],
            ['Fast & Friendly Service', 'خدمة سريعة وودودة', 'A team ready to welcome you.', 'فريق جاهز للترحيب بك.', 20],
            ['Freshly Made Dishes', 'أطباق طازجة', 'Fresh noodles, bold sauces, and vibrant Thai flavors.', 'نودلز طازجة وصلصات غنية ونكهات تايلاندية نابضة.', 30],
            ['Our Happy Team', 'فريقنا السعيد', 'Friendly people behind every ThaiFoon experience.', 'فريق ودود وراء كل تجربة في تايفون.', 40],
        ],
        'stats' => [
            ['10+', '+10', 'Branches Across Qatar', 'فروع في قطر', 10],
            ['100K+', '+100 ألف', 'Happy Customers', 'عملاء سعداء', 20],
            ['200+', '+200', 'Delicious Dishes', 'طبق لذيذ', 30],
            ['5+', '+5', 'Years of Experience', 'سنوات خبرة', 40],
        ],
    ];

    $count = database()->prepare('SELECT COUNT(*) FROM section_feature_items WHERE page_key = :page_key AND section_key = :section_key');
    $insert = database()->prepare(
        'INSERT INTO section_feature_items
            (page_key, section_key, title_en, title_ar, description_en, description_ar, sort_order, status)
         VALUES
            (:page_key, :section_key, :title_en, :title_ar, :description_en, :description_ar, :sort_order, "active")'
    );

    foreach ($groups as $sectionKey => $items) {
        $count->execute(['page_key' => 'about', 'section_key' => $sectionKey]);
        if ((int) $count->fetchColumn() > 0) {
            continue;
        }

        foreach ($items as [$titleEn, $titleAr, $descriptionEn, $descriptionAr, $sortOrder]) {
            $insert->execute([
                'page_key' => 'about',
                'section_key' => $sectionKey,
                'title_en' => $titleEn,
                'title_ar' => $titleAr,
                'description_en' => $descriptionEn,
                'description_ar' => $descriptionAr,
                'sort_order' => $sortOrder,
            ]);
        }
    }
}
