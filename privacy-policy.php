<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$pageKey = 'privacy_policy';
$pageTitle = 'Privacy Policy';
$pageDescription = 'Read how ThaiFoon by Warinda handles personal information.';
$language = currentLanguage();
$isArabic = $language === 'ar';
$sections = [];
try { $sections = getPageSections($pageKey); } catch (PDOException $exception) { error_log('Privacy page sections could not be loaded: '.$exception->getMessage()); }
$sectionMap = [];
foreach ($sections as $section) $sectionMap[$section['section_key']] = $section;
$latestUpdate = 0;
foreach ($sections as $section) $latestUpdate = max($latestUpdate, strtotime((string)($section['updated_at']??'')) ?: 0);
$lastUpdated = date('F j, Y', $latestUpdate ?: time());
$text = static function(array $map,string $key,string $field,string $fallback,bool $arabic): string { $field=preg_replace('/_(en|ar)$/','_'.($arabic?'ar':'en'),$field)?:$field;$value=trim((string)($map[$key][$field]??''));return $value!==''?$value:$fallback; };
$fallbackSections = $isArabic ? [
    ['introduction','مقدمة','تحترم تايفون من واريندا خصوصيتك. توضح هذه السياسة المعلومات التي نجمعها وكيف نستخدمها ونحميها عند استخدام موقعنا أو التواصل معنا.'],
    ['information','المعلومات التي نجمعها','قد نجمع معلومات تقدمها لنا مثل الاسم والبريد الإلكتروني ورقم الهاتف وتفاصيل طلبات التواصل أو الضيافة. وقد نجمع أيضاً بيانات تقنية أساسية تساعدنا على تشغيل الموقع وتحسينه.'],
    ['use','كيف نستخدم معلوماتك','نستخدم المعلومات للرد على الاستفسارات ومعالجة طلبات الضيافة وتحسين خدماتنا والتواصل بشأن طلبك والوفاء بالمتطلبات القانونية.'],
    ['sharing','مشاركة المعلومات','لا نبيع معلوماتك الشخصية. قد نشارك البيانات الضرورية مع مزودي الخدمات الموثوقين الذين يساعدوننا في تشغيل الموقع أو تقديم الخدمة، وفق التزامات مناسبة بالسرية.'],
    ['cookies','ملفات تعريف الارتباط','قد يستخدم الموقع ملفات تعريف الارتباط الضرورية والتقنيات المشابهة لتذكر تفضيلات اللغة ودعم وظائف الموقع الأساسية.'],
    ['security','أمن البيانات والاحتفاظ بها','نتخذ إجراءات معقولة لحماية المعلومات ونحتفظ بها فقط للمدة اللازمة للأغراض الموضحة في هذه السياسة أو وفق ما يقتضيه القانون.'],
    ['rights','اختياراتك وحقوقك','يمكنك التواصل معنا لطلب الوصول إلى معلوماتك أو تصحيحها أو حذفها، مع مراعاة الالتزامات القانونية المعمول بها.'],
    ['contact','تواصل معنا','لأي سؤال متعلق بالخصوصية، تواصل معنا عبر بيانات الاتصال المنشورة في الموقع.'],
] : [
    ['introduction','Introduction','ThaiFoon by Warinda respects your privacy. This policy explains what information we collect and how we use and protect it when you use our website or contact us.'],
    ['information','Information We Collect','We may collect information you provide, such as your name, email address, phone number, and details submitted through contact or catering forms. We may also collect basic technical data needed to operate and improve the website.'],
    ['use','How We Use Your Information','We use information to respond to inquiries, process catering requests, improve our services, communicate about your request, and meet legal requirements.'],
    ['sharing','How Information Is Shared','We do not sell personal information. Necessary data may be shared with trusted service providers who help operate our website or deliver services, subject to appropriate confidentiality obligations.'],
    ['cookies','Cookies and Similar Technologies','The website may use essential cookies and similar technologies to remember language preferences and support core website functionality.'],
    ['security','Data Security and Retention','We take reasonable measures to protect information and keep it only as long as needed for the purposes described in this policy or as required by law.'],
    ['rights','Your Choices and Rights','You may contact us to request access to, correction of, or deletion of your personal information, subject to applicable legal obligations.'],
    ['contact','Contact Us','For privacy-related questions, please contact us using the details published on this website.'],
];
require __DIR__ . '/includes/header.php';
?>
<section class="legal-page"><div class="container"><header class="legal-header"><span><?= $isArabic?'قانوني':'Legal' ?></span><h1><?= e($text($sectionMap,'hero','title_en',$isArabic?'سياسة الخصوصية':'Privacy Policy',$isArabic)) ?></h1><p><?= e($text($sectionMap,'hero','body_en',$isArabic?'خصوصيتك مهمة لنا.':'Your privacy matters to us.',$isArabic)) ?></p><small><?= $isArabic?'آخر تحديث':'Last updated' ?>: <?= e($lastUpdated) ?></small></header><article class="legal-card"><?php foreach($fallbackSections as [$key,$heading,$body]): ?><section id="privacy-<?=e($key)?>"><h2><?=e($text($sectionMap,$key,'title_en',$heading,$isArabic))?></h2><div><?=nl2br(e($text($sectionMap,$key,'body_en',$body,$isArabic)))?></div></section><?php endforeach; ?></article></div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
