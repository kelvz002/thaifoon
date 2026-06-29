-- ThaiFoon navigation/menu management
-- Run once on existing databases. Safe to run multiple times.

CREATE TABLE IF NOT EXISTS navigation_menus (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    menu_key VARCHAR(100) NOT NULL,
    name VARCHAR(190) NOT NULL,
    description TEXT NULL,
    status ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_navigation_menus_key (menu_key),
    KEY idx_navigation_menus_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS navigation_items (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    menu_id BIGINT UNSIGNED NOT NULL,
    parent_id BIGINT UNSIGNED NULL,
    label_en VARCHAR(190) NOT NULL,
    label_ar VARCHAR(190) NULL,
    url VARCHAR(500) NULL,
    page_key VARCHAR(100) NULL,
    target ENUM('_self', '_blank') NOT NULL DEFAULT '_self',
    icon VARCHAR(255) NULL,
    css_class VARCHAR(190) NULL,
    sort_order INT UNSIGNED NOT NULL DEFAULT 0,
    status ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_navigation_items_menu (menu_id, status, sort_order),
    KEY idx_navigation_items_parent (parent_id),
    CONSTRAINT fk_navigation_items_menu FOREIGN KEY (menu_id) REFERENCES navigation_menus (id) ON DELETE CASCADE,
    CONSTRAINT fk_navigation_items_parent FOREIGN KEY (parent_id) REFERENCES navigation_items (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO navigation_menus (menu_key, name, description, status) VALUES
('header_main', 'Header Main', 'Main desktop website navigation', 'active'),
('mobile_main', 'Mobile Main', 'Main mobile website navigation', 'active'),
('footer_quick_links', 'Footer Quick Links', 'Footer quick navigation links', 'active'),
('footer_menu_links', 'Footer Menu Links', 'Footer menu category links', 'active'),
('footer_legal_links', 'Footer Legal Links', 'Footer privacy and terms links', 'active'),
('cta_links', 'CTA Links', 'Shared call-to-action links', 'active')
ON DUPLICATE KEY UPDATE
    name = VALUES(name),
    description = VALUES(description),
    status = VALUES(status);

CREATE TEMPORARY TABLE IF NOT EXISTS tmp_navigation_seed (
    menu_key VARCHAR(100) NOT NULL,
    label_en VARCHAR(190) NOT NULL,
    label_ar VARCHAR(190) NULL,
    url VARCHAR(500) NULL,
    page_key VARCHAR(100) NULL,
    sort_order INT UNSIGNED NOT NULL,
    status ENUM('active', 'inactive') NOT NULL DEFAULT 'active'
);

TRUNCATE TABLE tmp_navigation_seed;

INSERT INTO tmp_navigation_seed (menu_key, label_en, label_ar, url, page_key, sort_order, status) VALUES
('header_main','Home','الرئيسية','/index.php','home',10,'active'),
('header_main','Menu','القائمة','/menu.php','menu',20,'active'),
('header_main','Noodle Bar','بار النودلز','/noodle-bar.php','noodle_bar',30,'active'),
('header_main','Branches','الفروع','/branches.php','branches',40,'active'),
('header_main','Offers','العروض','/offers.php','offers',50,'active'),
('header_main','Catering','الضيافة','/catering.php','catering',60,'inactive'),
('header_main','About','من نحن','/about.php','about',70,'active'),
('header_main','Contact','اتصل بنا','/contact.php','contact',80,'active'),
('mobile_main','Home','الرئيسية','/index.php','home',10,'active'),
('mobile_main','Menu','القائمة','/menu.php','menu',20,'active'),
('mobile_main','Noodle Bar','بار النودلز','/noodle-bar.php','noodle_bar',30,'active'),
('mobile_main','Branches','الفروع','/branches.php','branches',40,'active'),
('mobile_main','Offers','العروض','/offers.php','offers',50,'active'),
('mobile_main','Catering','الضيافة','/catering.php','catering',60,'inactive'),
('mobile_main','About','من نحن','/about.php','about',70,'active'),
('mobile_main','Contact','اتصل بنا','/contact.php','contact',80,'active'),
('footer_quick_links','Home','الرئيسية','/index.php','home',10,'active'),
('footer_quick_links','Menu','القائمة','/menu.php','menu',20,'active'),
('footer_quick_links','Noodle Bar','بار النودلز','/noodle-bar.php','noodle_bar',30,'active'),
('footer_quick_links','Branches','الفروع','/branches.php','branches',40,'active'),
('footer_quick_links','Offers','العروض','/offers.php','offers',50,'active'),
('footer_quick_links','Catering','الضيافة','/catering.php','catering',60,'inactive'),
('footer_quick_links','About','من نحن','/about.php','about',70,'active'),
('footer_quick_links','Contact','اتصل بنا','/contact.php','contact',80,'active'),
('footer_menu_links','Noodle Bar','بار النودلز','/menu.php?category=noodle-bar','menu',10,'active'),
('footer_menu_links','Rice Dishes','أطباق الأرز','/menu.php?category=rice-dishes','menu',20,'active'),
('footer_menu_links','ThaiFoon Specials','أطباق تايفون الخاصة','/menu.php?category=thaifoon-specials','menu',30,'active'),
('footer_menu_links','Healthy Bites','خيارات صحية','/menu.php?category=healthy-bites','menu',40,'active'),
('footer_menu_links','Appetizers','المقبلات','/menu.php?category=appetizers','menu',50,'active'),
('footer_menu_links','Kids Meal','وجبات الأطفال','/menu.php?category=kids-meal','menu',60,'active'),
('footer_menu_links','Desserts','الحلويات','/menu.php?category=desserts','menu',70,'active'),
('footer_menu_links','Drinks','المشروبات','/menu.php?category=drinks','menu',80,'active'),
('footer_legal_links','Privacy Policy','سياسة الخصوصية','/privacy-policy.php','privacy_policy',10,'active'),
('footer_legal_links','Terms & Conditions','الشروط والأحكام','/terms-conditions.php','terms_conditions',20,'active'),
('cta_links','Order Now','اطلب الآن','/menu.php','menu',10,'active'),
('cta_links','View Menu','عرض القائمة','/menu.php','menu',20,'active'),
('cta_links','Request Catering','طلب ضيافة','/catering.php','catering',30,'inactive'),
('cta_links','Find Branch','ابحث عن فرع','/branches.php','branches',40,'active');
INSERT INTO navigation_items (menu_id, label_en, label_ar, url, page_key, target, sort_order, status)
SELECT nm.id, s.label_en, s.label_ar, s.url, s.page_key, '_self', s.sort_order, s.status
FROM tmp_navigation_seed s
INNER JOIN navigation_menus nm ON nm.menu_key = s.menu_key
WHERE NOT EXISTS (
    SELECT 1
    FROM navigation_items ni
    WHERE ni.menu_id = nm.id
      AND ni.label_en = s.label_en
      AND COALESCE(ni.url, '') = COALESCE(s.url, '')
);

DROP TEMPORARY TABLE IF EXISTS tmp_navigation_seed;

