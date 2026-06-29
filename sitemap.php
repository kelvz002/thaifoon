<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

header('Content-Type: application/xml; charset=utf-8');
header('Cache-Control: public, max-age=3600');

$pages = [];
try {
    $statement = database()->prepare(
        "SELECT p.page_key, p.updated_at, MAX(ps.updated_at) AS section_updated_at
         FROM pages p
         LEFT JOIN page_sections ps ON ps.page_key = p.page_key AND ps.status = :section_status
         WHERE p.status = :page_status AND p.page_key <> :error_page
         GROUP BY p.id, p.page_key, p.updated_at
         ORDER BY p.id ASC"
    );
    $statement->execute(['section_status' => 'active', 'page_status' => 'active', 'error_page' => 'error_404']);
    $pages = $statement->fetchAll();
} catch (PDOException $exception) {
    error_log('Sitemap generation failed: ' . $exception->getMessage());
}

if (!$pages) {
    foreach (['home','menu','noodle_bar','branches','offers','about','contact','gallery','franchise','privacy_policy','terms_conditions'] as $pageKey) {
        $pages[] = ['page_key' => $pageKey, 'updated_at' => date('Y-m-d H:i:s'), 'section_updated_at' => null];
    }
}

$xml = static fn(string $value): string => htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
echo '<?xml version="1.0" encoding="UTF-8"?>' . PHP_EOL;
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">' . PHP_EOL;
foreach ($pages as $page) {
    $pageKey = (string) $page['page_key'];
    if (pageFileForKey($pageKey) === null) continue;
    $updated = max(strtotime((string) $page['updated_at']) ?: 0, strtotime((string) ($page['section_updated_at'] ?? '')) ?: 0);
    echo '  <url>' . PHP_EOL;
    echo '    <loc>' . $xml(pageCanonicalUrl($pageKey, 'en')) . '</loc>' . PHP_EOL;
    echo '    <xhtml:link rel="alternate" hreflang="en" href="' . $xml(pageCanonicalUrl($pageKey, 'en')) . '" />' . PHP_EOL;
    echo '    <xhtml:link rel="alternate" hreflang="ar" href="' . $xml(pageCanonicalUrl($pageKey, 'ar')) . '" />' . PHP_EOL;
    if ($updated > 0) echo '    <lastmod>' . gmdate('Y-m-d', $updated) . '</lastmod>' . PHP_EOL;
    echo '    <changefreq>' . ($pageKey === 'home' ? 'weekly' : 'monthly') . '</changefreq>' . PHP_EOL;
    echo '    <priority>' . ($pageKey === 'home' ? '1.0' : (in_array($pageKey, ['menu','noodle_bar','branches','offers'], true) ? '0.8' : '0.6')) . '</priority>' . PHP_EOL;
    echo '  </url>' . PHP_EOL;
}
echo '</urlset>' . PHP_EOL;
