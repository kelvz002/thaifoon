-- ThaiFoon FAQ management
-- Safe to run multiple times.

CREATE TABLE IF NOT EXISTS faqs (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    page_key VARCHAR(100) NOT NULL,
    question_en VARCHAR(255) NOT NULL,
    question_ar VARCHAR(255) NULL,
    answer_en TEXT NOT NULL,
    answer_ar TEXT NULL,
    sort_order INT UNSIGNED NOT NULL DEFAULT 0,
    status ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_faqs_page_display (page_key, status, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO faqs (page_key, question_en, question_ar, answer_en, answer_ar, sort_order, status)
SELECT seed.page_key, seed.question_en, seed.question_ar, seed.answer_en, seed.answer_ar, seed.sort_order, 'active'
FROM (
    SELECT 'contact' AS page_key, 'Do you offer delivery?' AS question_en, 'هل تقدمون خدمة التوصيل؟' AS question_ar,
           'Yes. Delivery is available through our delivery partners and selected branches.' AS answer_en,
           'نعم، التوصيل متاح عبر شركائنا وفروع مختارة.' AS answer_ar, 10 AS sort_order
    UNION ALL SELECT 'contact', 'Do you have vegetarian or gluten-free options?', 'هل تتوفر خيارات نباتية أو خالية من الغلوتين؟',
           'We offer vegetarian-friendly dishes and customizable bowls. Please contact the branch for allergen guidance.',
           'نوفر أطباقاً مناسبة للنباتيين وخيارات قابلة للتخصيص. يرجى التواصل مع الفرع للاستفسار عن مسببات الحساسية.', 20
    UNION ALL SELECT 'contact', 'Can I customize my noodle bowl?', 'هل يمكنني تخصيص طبق النودلز؟',
           'Absolutely. Choose your noodle, protein, sauce or soup, and spice level.',
           'بالتأكيد. اختر نوع النودلز والبروتين والصلصة أو الشوربة ومستوى الحرارة.', 30
    UNION ALL SELECT 'contact', 'Do you provide catering for events?', 'هل تقدمون الضيافة للفعاليات؟',
           'Catering is coming soon. For special requests, please send us a message and our team will assist.',
           'خدمة الضيافة قادمة قريباً. للطلبات الخاصة، أرسل لنا رسالة وسيقوم فريقنا بالمساعدة.', 40
    UNION ALL SELECT 'contact', 'How can I give feedback or make a complaint?', 'كيف يمكنني تقديم ملاحظة أو شكوى؟',
           'Use the contact form on this page and include the branch, date, and order details if available.',
           'استخدم نموذج التواصل في هذه الصفحة مع ذكر الفرع والتاريخ وتفاصيل الطلب إن وجدت.', 50
) AS seed
WHERE NOT EXISTS (
    SELECT 1 FROM faqs existing
    WHERE existing.page_key = seed.page_key
      AND existing.question_en = seed.question_en
);
