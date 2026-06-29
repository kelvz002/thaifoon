<?php

declare(strict_types=1);

$language = $language ?? currentLanguage();
$isArabic = $language === 'ar';
$siteName = (string) getSetting('site_name', APP_NAME);
$logoUrl = media_url((string) getSetting('footer_logo', getSetting('logo', '')), 'assets/images/logo/thaifoon-logo.png');
$description = (string) getSetting($isArabic ? 'footer_description_ar' : 'footer_description_en', 'Fresh Thai noodles, bold flavors, and warm hospitality—made your way.');
$phone = (string) getSetting('primary_phone', getSetting('contact_phone', '+974 4000 1234'));
$email = (string) getSetting('primary_email', getSetting('contact_email', 'hello@thaifoon.com'));
$whatsapp = (string) getSetting('whatsapp_number', '');
$branches = getFooterBranches();
$deliveryLinks = [
    'Talabat' => getSetting('talabat_link', getSetting('delivery_talabat_url', '')),
    'Careem' => getSetting('careem_link', getSetting('delivery_careem_url', '')),
    'Noon' => getSetting('noon_link', getSetting('delivery_snoonu_url', '')),
    'Keeta' => getSetting('keeta_link', ''),
    'Deliveroo' => getSetting('deliveroo_link', ''),
];
$socialLinks = [
    'f' => ['Facebook', getSetting('facebook', getSetting('facebook_url', ''))],
    'ig' => ['Instagram', getSetting('instagram', getSetting('instagram_url', ''))],
    'tt' => ['TikTok', getSetting('tiktok', getSetting('tiktok_url', ''))],
    'yt' => ['YouTube', getSetting('youtube', getSetting('youtube_url', ''))],
    'sc' => ['Snapchat', getSetting('snapchat', '')],
    'in' => ['LinkedIn', getSetting('linkedin', '')],
    'x' => ['X', getSetting('x_twitter', '')],
];
$footerQuickLinks = getNavigationMenu('footer_quick_links');
$footerMenuLinks = getNavigationMenu('footer_menu_links');
$footerLegalLinks = getNavigationMenu('footer_legal_links');
$footerLabels = $isArabic
    ? ['quick'=>'روابط سريعة','menu'=>'القائمة','branches'=>'فروعنا','delivery'=>'شركاء التوصيل','contact'=>'اتصل بنا','all_branches'=>'عرض جميع الفروع']
    : ['quick'=>'Quick Links','menu'=>'Menu','branches'=>'Our Branches','delivery'=>'Delivery Partners','contact'=>'Contact Us','all_branches'=>'View All Branches'];
?>
</main>
<footer class="site-footer">
    <div class="container footer-grid">
        <section class="footer-about">
            <a class="footer-brand" href="<?= e(url('index.php')) ?>"><img src="<?= e($logoUrl) ?>" alt="<?= e($siteName) ?>"></a>
            <p><?= e($description) ?></p>
            <div class="footer-socials"><?php foreach ($socialLinks as $mark => [$label,$link]): ?><?php if ($link): ?><a href="<?= e(safe_href($link)) ?>" target="_blank" rel="noopener" aria-label="<?= e($label) ?>"><?= e($mark) ?></a><?php endif; ?><?php endforeach; ?></div>
        </section>
        <section><h4><?= e($footerLabels['quick']) ?></h4><?php foreach ($footerQuickLinks as $item): $target=(string)($item['target']??'_self'); ?><a href="<?= e(navigation_item_href_url($item)) ?>" <?= $target === '_blank' ? 'target="_blank" rel="noopener"' : '' ?>><?= e(navigation_item_label($item, $isArabic)) ?></a><?php endforeach; ?></section>
        <section><h4><?= e($footerLabels['menu']) ?></h4><?php foreach ($footerMenuLinks as $item): $target=(string)($item['target']??'_self'); ?><a href="<?= e(navigation_item_href_url($item)) ?>" <?= $target === '_blank' ? 'target="_blank" rel="noopener"' : '' ?>><?= e(navigation_item_label($item, $isArabic)) ?></a><?php endforeach; ?></section>
        <section><h4><?= e($footerLabels['branches']) ?></h4><?php if ($branches): foreach ($branches as $branch): ?><a href="<?= e(url('branches.php#branch-' . (int) $branch['id'])) ?>"><?= e($isArabic && $branch['name_ar'] ? $branch['name_ar'] : $branch['name_en']) ?></a><?php endforeach; else: ?><a href="<?= e(url('branches.php')) ?>"><?= e($footerLabels['all_branches']) ?></a><?php endif; ?><a class="footer-highlight" href="<?= e(url('branches.php')) ?>"><?= e($footerLabels['all_branches']) ?> →</a></section>
        <section><h4><?= e($footerLabels['delivery']) ?></h4><div class="delivery-links"><?php foreach ($deliveryLinks as $label => $link): ?><?php if ($link): ?><a href="<?= e(safe_href($link)) ?>" target="_blank" rel="noopener"><?= e($label) ?></a><?php else: ?><span><?= e($label) ?></span><?php endif; ?><?php endforeach; ?></div></section>
        <section class="footer-contact"><h4><?= e($footerLabels['contact']) ?></h4><?php if ($phone): ?><a href="tel:<?= e($phone) ?>"><span aria-hidden="true">☎</span><?= e($phone) ?></a><?php endif; ?><?php if ($email): ?><a href="mailto:<?= e($email) ?>"><span aria-hidden="true">✉</span><?= e($email) ?></a><?php endif; ?><?php if ($whatsapp): ?><a href="https://wa.me/<?= e(preg_replace('/\D+/', '', $whatsapp)) ?>" target="_blank" rel="noopener"><span aria-hidden="true">WA</span><?= e($whatsapp) ?></a><?php endif; ?></section>
    </div>
    <div class="container footer-bottom"><p><?= e((string) getSetting('copyright_text', '© ' . date('Y') . ' ThaiFoon by Warinda. All rights reserved.')) ?></p><div><?php foreach ($footerLegalLinks as $item): $target=(string)($item['target']??'_self'); ?><a href="<?= e(navigation_item_href_url($item)) ?>" <?= $target === '_blank' ? 'target="_blank" rel="noopener"' : '' ?>><?= e(navigation_item_label($item, $isArabic)) ?></a><?php endforeach; ?></div></div>
</footer>
<script src="<?= e(asset_versioned('js/main.js')) ?>" defer></script>
<?php renderFooterScripts(); ?>
</body>
</html>
