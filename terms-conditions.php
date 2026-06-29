<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$pageKey = 'terms_conditions';
$pageTitle = 'Terms & Conditions';
$pageDescription = 'Read the terms governing use of the ThaiFoon website and services.';
$language = currentLanguage();
$isArabic = $language === 'ar';
$sections = [];
try { $sections = getPageSections($pageKey); } catch (PDOException $exception) { error_log('Terms page sections could not be loaded: '.$exception->getMessage()); }
$sectionMap=[];foreach($sections as $section)$sectionMap[$section['section_key']]=$section;
$latestUpdate=0;foreach($sections as $section)$latestUpdate=max($latestUpdate,strtotime((string)($section['updated_at']??''))?:0);
$lastUpdated=date('F j, Y',$latestUpdate?:time());
$text=static function(array $map,string $key,string $field,string $fallback,bool $arabic):string{$field=preg_replace('/_(en|ar)$/','_'.($arabic?'ar':'en'),$field)?:$field;$value=trim((string)($map[$key][$field]??''));return $value!==''?$value:$fallback;};
$fallbackSections=$isArabic?[
    ['acceptance','قبول الشروط','باستخدام موقع تايفون من واريندا، فإنك توافق على هذه الشروط والأحكام. إذا كنت لا توافق عليها، يرجى عدم استخدام الموقع.'],
    ['website','استخدام الموقع','يجب استخدام الموقع بصورة قانونية وعدم محاولة تعطيل خدماته أو الوصول غير المصرح به إلى أنظمته أو بياناته.'],
    ['orders','الطلبات والتوافر','قد تتم معالجة الطلبات عبر منصات توصيل خارجية أو الفروع. تخضع المنتجات والأسعار والتوافر وأوقات التسليم للتغيير والتأكيد وقت الطلب.'],
    ['pricing','الأسعار والعروض','قد تختلف الأسعار والعروض حسب الفرع أو منصة الطلب. العروض متاحة ضمن فترة الصلاحية وحتى نفاد الكمية ما لم يُذكر خلاف ذلك.'],
    ['allergens','الحساسية والمعلومات الغذائية','قد تحتوي أطباقنا على مسببات حساسية أو تتلامس معها. يرجى إبلاغ الفريق بأي حساسية قبل الطلب. لا تضمن معلومات الموقع ملاءمة طبق لاحتياج غذائي معين.'],
    ['intellectual','الملكية الفكرية','تعود ملكية محتوى الموقع والعلامات والشعارات والصور إلى تايفون أو أصحاب الحقوق المعنيين ولا يجوز استخدامها دون إذن.'],
    ['liability','حدود المسؤولية','يُقدم الموقع بحالته المتاحة. إلى الحد الذي يسمح به القانون، لا نتحمل المسؤولية عن الخسائر غير المباشرة أو انقطاع خدمات الأطراف الخارجية.'],
    ['changes','تغييرات الشروط','يجوز لنا تحديث هذه الشروط من وقت لآخر. يسري الإصدار المنشور على هذه الصفحة من تاريخ آخر تحديث.'],
    ['contact','تواصل معنا','لأي سؤال حول هذه الشروط، يرجى التواصل معنا عبر بيانات الاتصال المنشورة في الموقع.'],
]:[
    ['acceptance','Acceptance of These Terms','By using the ThaiFoon by Warinda website, you agree to these terms and conditions. If you do not agree, please do not use the website.'],
    ['website','Website Use','You must use the website lawfully and must not attempt to disrupt its services or gain unauthorized access to systems or data.'],
    ['orders','Orders and Availability','Orders may be processed through third-party delivery platforms or individual branches. Products, pricing, availability, and delivery times may change and are confirmed when an order is placed.'],
    ['pricing','Pricing and Offers','Prices and promotions may vary by branch or ordering platform. Offers apply during their stated validity period and while stocks last unless otherwise stated.'],
    ['allergens','Allergens and Dietary Information','Our dishes may contain or come into contact with allergens. Please tell the team about allergies before ordering. Website information does not guarantee that a dish is suitable for a specific dietary need.'],
    ['intellectual','Intellectual Property','Website content, branding, logos, and images belong to ThaiFoon or their respective rights holders and may not be used without permission.'],
    ['liability','Limitation of Liability','The website is provided as available. To the extent permitted by law, we are not liable for indirect losses or interruptions caused by third-party services.'],
    ['changes','Changes to These Terms','We may update these terms periodically. The version published on this page applies from its stated last-updated date.'],
    ['contact','Contact Us','For questions about these terms, please contact us using the details published on this website.'],
];
require __DIR__ . '/includes/header.php';
?>
<section class="legal-page"><div class="container"><header class="legal-header"><span><?= $isArabic?'قانوني':'Legal' ?></span><h1><?=e($text($sectionMap,'hero','title_en',$isArabic?'الشروط والأحكام':'Terms & Conditions',$isArabic))?></h1><p><?=e($text($sectionMap,'hero','body_en',$isArabic?'شروط استخدام موقع وخدمات تايفون.':'Terms governing use of the ThaiFoon website and services.',$isArabic))?></p><small><?= $isArabic?'آخر تحديث':'Last updated' ?>: <?=e($lastUpdated)?></small></header><article class="legal-card"><?php foreach($fallbackSections as [$key,$heading,$body]):?><section id="terms-<?=e($key)?>"><h2><?=e($text($sectionMap,$key,'title_en',$heading,$isArabic))?></h2><div><?=nl2br(e($text($sectionMap,$key,'body_en',$body,$isArabic)))?></div></section><?php endforeach;?></article></div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
