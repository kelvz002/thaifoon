<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';
$errorStatus=(int)($GLOBALS['thaifoon_error_status']??404);http_response_code(in_array($errorStatus,[403,404],true)?$errorStatus:404);
$pageKey='error_404';$pageTitle='Page Not Found';$pageDescription='The page you requested could not be found.';$language=currentLanguage();$isArabic=$language==='ar';$section=null;
try{$section=getPageSection($pageKey,'main');}catch(PDOException $exception){error_log('404 page content could not be loaded: '.$exception->getMessage());}
$pick=static function(?array $row,string $field,string $fallback,bool $arabic):string{$key=preg_replace('/_(en|ar)$/','_'.($arabic?'ar':'en'),$field)?:$field;$value=trim((string)($row[$key]??''));return $value!==''?$value:$fallback;};
$image=trim((string)($section['image']??''));
$sections=$section?['main'=>$section]:[];
require __DIR__ . '/includes/header.php';
?>
<section class="error-page"><div class="container error-layout"><div class="error-copy"><div class="error-code">404</div><h1><?=e($pick($section,'title_en',$isArabic?'عذراً! الصفحة غير موجودة':'Oops! Page Not Found',$isArabic))?></h1><span class="error-rule" aria-hidden="true">✦</span><p><?=nl2br(e($pick($section,'body_en',$isArabic?'يبدو أن هذه الصفحة سلكت طريقاً خاطئاً إلى تايلاند.\nلنعد بك إلى شيء لذيذ!':'Looks like this page took a wrong turn to Thailand.\nLet’s get you back to something delicious!',$isArabic)))?></p><div class="error-actions"><a class="button" href="<?=e(url(trim((string)($section['button_link']??''))?:'index.php'))?>"><?=e($pick($section,'button_text_en',$isArabic?'العودة للرئيسية':'Back to Home',$isArabic))?></a><a class="button button-outline" href="<?=e(url('menu.php'))?>"><?= $isArabic?'عرض القائمة':'View Menu' ?> →</a></div></div><div class="error-media"><?php if($image):?><img src="<?=e(media_url($image))?>" alt=""><?php else:?><div class="error-food-placeholder" aria-hidden="true"><span>♨</span><b>ThaiFoon</b></div><?php endif;?></div></div></section>
<section class="error-menu-cta"><div class="container"><span aria-hidden="true">♨</span><div><h2><?= $isArabic?'هل تشعر بالجوع؟':'Craving Thai?' ?></h2><p><?= $isArabic?'استكشف قائمتنا واستمتع بأطباقك المفضلة.':'Explore our menu and treat yourself to your favorites.' ?></p></div><a href="<?=e(url('menu.php'))?>"><?= $isArabic?'عرض القائمة':'View Menu' ?> →</a></div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
