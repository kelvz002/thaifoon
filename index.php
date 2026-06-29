<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$pageKey = 'home';
$pageTitle = 'Fresh Thai Noodles, Made Your Way';
$pageDescription = 'Choose your noodles, pick your protein, add your favorite Thai sauce or soup, and enjoy bold Thai flavors freshly prepared by ThaiFoon by Warinda.';
$language = currentLanguage();
$isArabic = $language === 'ar';
$sections = [];
$bestSellers = [];
$menuCategories = [];
$homeBranches = [];
$builderImages = [];

try {
    foreach (getPageSections('home') as $section) {
        $sections[$section['section_key']] = $section;
    }

    $statement = database()->prepare(
        'SELECT mi.*, mc.name_en AS category_name_en, mc.name_ar AS category_name_ar
         FROM menu_items mi
         INNER JOIN menu_categories mc ON mc.id = mi.category_id
         WHERE mi.status = :status AND (mi.is_best_seller = 1 OR mi.include_in_recommended = 1)
         ORDER BY mi.sort_order ASC, mi.id ASC LIMIT 6'
    );
    $statement->execute(['status'=>'active']);
    $bestSellers = $statement->fetchAll();

    try {
        $statement = database()->prepare('SELECT * FROM menu_categories WHERE status=:status AND show_on_homepage = 1 ORDER BY sort_order ASC,id ASC LIMIT 6');
        $statement->execute(['status'=>'active']);
        $menuCategories = $statement->fetchAll();
    } catch (PDOException $categoryException) {
        $statement = database()->prepare('SELECT * FROM menu_categories WHERE status=:status ORDER BY sort_order ASC,id ASC LIMIT 6');
        $statement->execute(['status'=>'active']);
        $menuCategories = $statement->fetchAll();
    }

    $statement = database()->prepare('SELECT * FROM branches WHERE status=:status ORDER BY sort_order ASC,id ASC LIMIT 3');
    $statement->execute(['status'=>'active']);
    $homeBranches = $statement->fetchAll();

    $statement = database()->prepare("SELECT option_type,image FROM noodle_options WHERE status=:status AND image IS NOT NULL AND option_type IN ('noodle','protein','sauce','spice') ORDER BY sort_order ASC,id ASC");
    $statement->execute(['status'=>'active']);
    foreach ($statement->fetchAll() as $option) {
        $builderImages[$option['option_type']] ??= $option['image'];
    }
} catch (PDOException $exception) {
    error_log('Home page data load failed: '.$exception->getMessage());
}

$sectionText = static function (array $sections, string $key, string $field, string $fallback, bool $isArabic): string {
    $section = $sections[$key] ?? [];
    $localizedField = $isArabic && str_ends_with($field, '_en') ? substr($field, 0, -3).'_ar' : $field;
    return trim((string)($section[$localizedField] ?? '')) ?: trim((string)($section[$field] ?? '')) ?: $fallback;
};
$sectionImage = static fn(array $sections,string $key):?string=>!empty($sections[$key]['image'])?$sections[$key]['image']:null;
$resolveLink = static function (?string $link,string $fallback):string {$link=trim((string)$link)?:$fallback;if(!is_safe_link($link))$link=$fallback;return preg_match('#^(https?://|#)#i',$link)?safe_href($link,url($fallback)):url($link);};
$heroTitle=$sectionText($sections,'hero','title_en','Fresh Thai Noodles, Made Your Way',$isArabic);
$heroBody=$sectionText($sections,'hero','body_en','Choose your noodles, pick your protein, add your favorite Thai sauce or soup, and enjoy bold Thai flavors freshly prepared by ThaiFoon by Warinda.',$isArabic);
$heroParts=explode(',',$heroTitle,2);
$heroPrimary=trim($heroParts[0] ?? '');
$heroPrimaryFirst=$heroPrimary;
$heroPrimaryAccent='';
if (!$isArabic && preg_match('/^(Fresh Thai)\s+(Noodles)$/i', $heroPrimary, $heroTitleMatches)) {
    $heroPrimaryFirst=$heroTitleMatches[1];
    $heroPrimaryAccent=$heroTitleMatches[2];
}
$heroImage=$sectionImage($sections,'hero');
$heroButton=$sectionText($sections,'hero','button_text_en',$isArabic?'استكشف القائمة':'Order Now',$isArabic);
$heroLink=$resolveLink($sections['hero']['button_link']??null,'menu.php');
$builderSteps=[
    ['number'=>1,'type'=>'noodle','key'=>'builder_noodle','title'=>$sectionText($sections,'builder_noodle','title_en',$isArabic?'اختر النودلز':'Choose Your Noodle',$isArabic),'body'=>$sectionText($sections,'builder_noodle','body_en',$isArabic?'نودلز الأرز والبيض والزجاج والمزيد.':'Rice noodles, egg noodles, glass noodles & more.',$isArabic)],
    ['number'=>2,'type'=>'protein','key'=>'builder_protein','title'=>$sectionText($sections,'builder_protein','title_en',$isArabic?'اختر البروتين':'Choose Your Protein',$isArabic),'body'=>$sectionText($sections,'builder_protein','body_en',$isArabic?'روبيان، دجاج، لحم، توفو والمزيد.':'Shrimp, chicken, beef, tofu & more.',$isArabic)],
    ['number'=>3,'type'=>'sauce','key'=>'builder_sauce','title'=>$sectionText($sections,'builder_sauce','title_en',$isArabic?'اختر الصلصة أو الشوربة':'Choose Sauce or Soup',$isArabic),'body'=>$sectionText($sections,'builder_sauce','body_en',$isArabic?'باد تاي، توم يام، كاري أخضر والمزيد.':'Pad Thai, Tom Yum, green curry & more.',$isArabic)],
    ['number'=>4,'type'=>'spice','key'=>'builder_spice','title'=>$sectionText($sections,'builder_spice','title_en',$isArabic?'اختر مستوى التوابل':'Choose Your Spice Level',$isArabic),'body'=>$sectionText($sections,'builder_spice','body_en',$isArabic?'خفيف، متوسط، حار، أو حار تايلاندي.':'Mild, medium, hot, or Thai hot.',$isArabic)],
];
$promises=[
    ['key'=>'promise_fresh','mark'=>'LE','title'=>$sectionText($sections,'promise_fresh','title_en',$isArabic?'مكونات طازجة':'Fresh Ingredients',$isArabic),'body'=>$sectionText($sections,'promise_fresh','body_en',$isArabic?'مختارة يومياً للجودة والطعم.':'Handpicked daily for peak freshness and quality.',$isArabic)],
    ['key'=>'promise_flavors','mark'=>'CH','title'=>$sectionText($sections,'promise_flavors','title_en',$isArabic?'نكهات تايلاندية جريئة':'Bold Thai Flavors',$isArabic),'body'=>$sectionText($sections,'promise_flavors','body_en',$isArabic?'وصفات أصيلة بالأعشاب والتوابل.':'Authentic recipes crafted with traditional herbs and spices.',$isArabic)],
    ['key'=>'promise_made_your_way','mark'=>'BW','title'=>$sectionText($sections,'promise_made_your_way','title_en',$isArabic?'على طريقتك':'Made Your Way',$isArabic),'body'=>$sectionText($sections,'promise_made_your_way','body_en',$isArabic?'أطباق مخصصة كما تحبها.':'Custom bowls made your way—just the way you love it.',$isArabic)],
    ['key'=>'promise_convenience','mark'=>'FD','title'=>$sectionText($sections,'promise_convenience','title_en',$isArabic?'راحة وسرعة':'Fast Casual Convenience',$isArabic),'body'=>$sectionText($sections,'promise_convenience','body_en',$isArabic?'طعام طازج سريع وبابتسامة.':'Delicious Thai food, freshly made and served with a smile.',$isArabic)],
];
$deliveryPlatforms=['Talabat'=>getSetting('talabat_link',getSetting('delivery_talabat_url','')),'Careem'=>getSetting('careem_link',getSetting('delivery_careem_url','')),'Noon'=>getSetting('noon_link',getSetting('delivery_snoonu_url','')),'Keeta'=>getSetting('keeta_link','')];
$deliveryPlatforms=array_map(static fn(mixed $link):string=>safe_href((string)$link,''),$deliveryPlatforms);

require __DIR__ . '/includes/header.php';
?>
<section class="home-hero"<?= cms_section_attrs($sections['hero'] ?? null) ?>>
    <div class="container home-hero-grid">
        <div class="home-hero-copy">
            <span class="home-lotus-rule" aria-hidden="true">✦</span>
            <h1><span class="home-hero-title-main"><?=e($heroPrimaryFirst)?></span><?php if($heroPrimaryAccent):?> <span class="home-hero-title-accent"><?=e($heroPrimaryAccent.(count($heroParts)>1?',':''))?></span><?php else:?><?=count($heroParts)>1?',':''?><?php endif;?><?php if(isset($heroParts[1])):?><em><?=e(trim($heroParts[1]))?></em><?php endif;?></h1>
            <p><?=e($heroBody)?></p>
            <div class="button-row"><a class="button" href="<?=e($heroLink)?>"><?=e($heroButton)?></a><a class="button button-outline" href="<?=e(url('menu.php'))?>"><?=$isArabic?'عرض القائمة':'View Menu'?></a></div>
        </div>
        <div class="home-hero-media"><?php if($heroImage || !empty($sections['hero']['image_mobile'])):?><?= responsive_image_html($sections['hero'] ?? [], $heroTitle) ?><?php else:?><div class="home-bowl-placeholder" aria-label="Fresh Thai noodle bowl"><span>🍜</span><i>🌿</i><b>🌶</b></div><?php endif;?></div>
    </div>
</section>

<section class="home-section home-builder-section"<?= cms_section_attrs($sections['builder'] ?? null) ?>>
    <div class="container"><div class="home-section-heading"><h2><?=e($sectionText($sections,'builder','title_en',$isArabic?'حضّر طبق تايفون الخاص بك':'Build Your ThaiFoon Bowl',$isArabic))?></h2></div><div class="home-builder-grid">
        <article class="home-mobile-builder-feature"><div><h2><?=$isArabic?'ابنِ طبقك':'Build Your Bowl'?></h2><p><?=$isArabic?'تماماً كما تحب.':'Just the way you like it!'?></p><ul><li><?=$isArabic?'اختر النودلز':'Choose your noodles'?></li><li><?=$isArabic?'اختر البروتين':'Pick your protein'?></li><li><?=$isArabic?'اختر الصلصة أو الشوربة':'Select your sauce or soup'?></li><li><?=$isArabic?'أضف التوابل':'Add toppings & spice'?></li></ul><a class="button" href="<?=e(url('noodle-bar.php'))?>"><?=$isArabic?'ابدأ الآن':'Build Now'?> →</a></div><div class="home-mobile-builder-image"><?php if($heroImage):?><img src="<?=e(media_url($heroImage))?>" alt="<?=e($heroTitle)?>"><?php else:?><span aria-hidden="true">🍜</span><?php endif;?><strong>100%<small><?=$isArabic?'مكونات طازجة':'Fresh Ingredients'?></small></strong></div></article>
        <?php foreach($builderSteps as $step): $stepSection=$sections[$step['key']]??[];$stepPhoto=responsive_image_html($stepSection,$step['title']);$stepIcon=renderSectionIcon($stepSection,'home-builder-dynamic-icon','');?><a class="home-builder-card" href="<?=e(url('noodle-bar.php'))?>"><span class="home-step-number"><?=$step['number']?></span><div><h3><?=e($step['title'])?></h3><?php if($stepPhoto):?><?=$stepPhoto?><?php elseif($stepIcon):?><span class="home-builder-uploaded-icon"><?=$stepIcon?></span><?php elseif(!empty($builderImages[$step['type']])):?><img src="<?=e(media_url($builderImages[$step['type']]))?>" alt=""><?php else:?><span class="home-builder-symbol" aria-hidden="true"><?=e($step['type']==='spice'?'🌶':'◉')?></span><?php endif;?><p><?=e($step['body'])?></p></div></a><?php endforeach;?>
    </div></div>
</section>

<section class="home-section home-recommended-section"><div class="container"><div class="home-section-heading home-heading-inline"><h2><?=e($sectionText($sections,'recommended','title_en',$isArabic?'الأكثر توصية':'Highly Recommended',$isArabic))?></h2><span><?=$isArabic?'الأكثر مبيعاً':'★ Best Sellers'?></span></div>
    <?php if($bestSellers):?><div class="home-products-grid"><?php foreach($bestSellers as $item):?><article class="home-product-card"><div class="home-product-image"><?php if($item['image']):?><img src="<?=e(media_url($item['image']))?>" alt="<?=e($isArabic&&$item['name_ar']?$item['name_ar']:$item['name_en'])?>"><?php else:?><span aria-hidden="true">🍜</span><?php endif;?><b><?=$isArabic?'الأكثر مبيعاً':'Best Seller'?></b></div><div class="home-product-body"><h3><?=e($isArabic&&$item['name_ar']?$item['name_ar']:$item['name_en'])?></h3><p><?=e($isArabic&&$item['description_ar']?$item['description_ar']:$item['description_en'])?></p><strong><?=e(formatPrice($item['price']))?></strong></div></article><?php endforeach;?></div>
    <?php else:?><div class="home-empty-card"><?=$isArabic?'ستظهر الأطباق الأكثر مبيعاً هنا قريباً.':'Best-selling dishes will appear here as soon as they are published.'?></div><?php endif;?></div></section>

<section class="home-section home-menu-section"><div class="container"><div class="home-section-heading"><h2><?=e($sectionText($sections,'menu_categories','title_en',$isArabic?'استكشف قائمتنا':'Explore Our Menu',$isArabic))?></h2></div>
    <?php if($menuCategories):?><div class="home-category-grid"><?php foreach($menuCategories as $category):$categoryIcon=renderMenuCategoryIcon($category,'home-category-dynamic-icon','');?><a class="home-category-card" href="<?=e(url('menu.php?category='.urlencode($category['slug'])))?>"><div><?php if($category['image'] || !empty($category['image_mobile'])):?><?=responsive_image_html($category,$isArabic&&$category['name_ar']?$category['name_ar']:$category['name_en'])?><?php elseif($categoryIcon):?><?=$categoryIcon?><?php else:?><span><?=e(strtoupper(substr($category['name_en'],0,1)))?></span><?php endif;?></div><h3><?=e($isArabic&&$category['name_ar']?$category['name_ar']:$category['name_en'])?></h3></a><?php endforeach;?></div><?php else:?><div class="home-empty-card"><?=$isArabic?'ستظهر فئات القائمة هنا قريباً.':'Menu categories will appear here as soon as they are published.'?></div><?php endif;?></div></section>

<section class="home-promise-section"><div class="container"><div class="home-section-heading"><h2><?=e($sectionText($sections,'promise','title_en',$isArabic?'وعد تايفون الطازج':'Our Fresh Thai Promise',$isArabic))?></h2></div><div class="home-promise-grid"><?php foreach($promises as $promise):$promiseSection=$sections[$promise['key']]??[];$promiseIcon=renderSectionIcon($promiseSection,'home-promise-dynamic-icon',e($promise['mark']));?><article><span class="home-promise-icon"><?=$promiseIcon?></span><div><h3><?=e($promise['title'])?></h3><p><?=e($promise['body'])?></p></div></article><?php endforeach;?></div></div></section>

<section class="home-section home-preview-section"><div class="container home-preview-grid"><article class="home-about-preview"><div><h2><?=e($sectionText($sections,'about_preview','title_en',$isArabic?'عن واريندا':'About Warinda',$isArabic))?></h2><p><?=e($sectionText($sections,'about_preview','body_en',$isArabic?'تقدم واريندا قلب تايلاند إلى مائدتك بوصفات عائلية ومكونات طازجة وضيافة دافئة.':'Warinda brings the heart of Thailand to your table. Inspired by family recipes and Thai street food culture, ThaiFoon serves fresh, authentic flavors with warm hospitality.',$isArabic))?></p><a class="button button-small" href="<?=e(url('about.php'))?>"><?=$isArabic?'اقرأ المزيد':'Read More'?> →</a></div><?php if($sectionImage($sections,'about_preview') || !empty($sections['about_preview']['image_mobile'])):?><?=responsive_image_html($sections['about_preview']??[],'About Warinda')?><?php else:?><div class="home-preview-placeholder">TF</div><?php endif;?></article>
<section class="home-branches-preview"><div class="home-preview-title"><h2><?=e($sectionText($sections,'branches_preview','title_en',$isArabic?'فروعنا':'Our Branches',$isArabic))?></h2><a href="<?=e(url('branches.php'))?>"><?=$isArabic?'عرض جميع الفروع':'View All Branches'?> →</a></div><?php if($homeBranches):?><div class="home-branch-grid"><?php foreach($homeBranches as $branch):?><article id="branch-<?=(int)$branch['id']?>"><?php if($branch['image']):?><img src="<?=e(media_url($branch['image']))?>" alt=""><?php else:?><div class="home-branch-placeholder">TF</div><?php endif;?><div><h3><?=e($isArabic&&$branch['name_ar']?$branch['name_ar']:$branch['name_en'])?></h3><p><?=e($isArabic&&$branch['mall_area_ar']?$branch['mall_area_ar']:$branch['mall_area_en'])?></p><a href="<?=e(url('branches.php#branch-'.(int)$branch['id']))?>"><?=$isArabic?'عرض الفرع':'View Branch'?></a></div></article><?php endforeach;?></div><?php else:?><div class="home-empty-card"><?=$isArabic?'ستظهر الفروع هنا قريباً.':'Branch locations will appear here as soon as they are published.'?></div><?php endif;?></section></div></section>

<section class="home-delivery-section"><div class="container home-delivery-card"><div class="home-delivery-icon" aria-hidden="true">↗</div><div><h2><?=e($sectionText($sections,'delivery_cta','title_en',$isArabic?'هل ترغب بالطعام التايلاندي؟ نحن نوصل!':'Craving Thai? We Deliver!',$isArabic))?></h2><p><?=e($sectionText($sections,'delivery_cta','body_en',$isArabic?'اطلب عبر الإنترنت للتوصيل أو الاستلام—طازج وسريع ولذيذ.':'Order online for delivery or pickup—fresh, fast, and delicious.',$isArabic))?></p></div><div class="home-delivery-links"><?php foreach($deliveryPlatforms as $label=>$link):?><?php if($link):?><a href="<?=e($link)?>" target="_blank" rel="noopener"><?=e($label)?></a><?php else:?><span><?=e($label)?></span><?php endif;?><?php endforeach;?><a class="home-order-button" href="<?=e(getOrderNowLink())?>"><?=$isArabic?'اطلب الآن':'Order Now'?></a></div></div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
