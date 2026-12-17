<?php
declare(strict_types=1);

header('Content-Type: application/xml; charset=UTF-8');
header('X-Content-Type-Options: nosniff');

$baseUrl = 'https://madokmuktofoundation.com';
$urls = array(
    array(
        'loc' => $baseUrl . '/',
        'lastmod' => '',
        'alternates' => array(
            'bn-BD' => $baseUrl . '/',
            'en' => $baseUrl . '/?lang=en',
            'x-default' => $baseUrl . '/'
        )
    )
);

foreach (array('contact.php', 'join.php', 'donate.php', 'privacy.php', 'terms.php', 'notices.php', 'organization.php', 'founder/founder.php') as $publicPath) {
    $urls[] = array('loc' => $baseUrl . '/' . $publicPath, 'lastmod' => '', 'alternates' => array());
}

try {
    $pdo = require __DIR__ . '/includes/db.php';

    $pages = $pdo->query("SELECT slug, updated_at FROM pages WHERE status = 'published' AND published_at IS NOT NULL AND published_at <= NOW() ORDER BY updated_at DESC");
    foreach ($pages->fetchAll(PDO::FETCH_ASSOC) as $page) {
        $basePageUrl = $baseUrl . '/page.php?slug=' . rawurlencode((string)$page['slug']);
        $lastmod = !empty($page['updated_at']) ? date('Y-m-d', strtotime((string)$page['updated_at'])) : '';
        $urls[] = array(
            'loc' => $basePageUrl,
            'lastmod' => $lastmod,
            'alternates' => array(
                'bn-BD' => $basePageUrl,
                'en' => $basePageUrl . '&lang=en',
                'x-default' => $basePageUrl
            )
        );
    }

    $news = $pdo->query("SELECT slug, updated_at FROM news_posts WHERE status = 'published' AND published_at IS NOT NULL AND published_at <= NOW() ORDER BY published_at DESC");
    $noticeTable = $pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'notices'");
    if ((int)$noticeTable->fetchColumn() > 0) {
        $notices = $pdo->query("SELECT id, updated_at FROM notices WHERE status = 'published' AND published_at IS NOT NULL AND published_at <= NOW() ORDER BY published_at DESC");
        foreach ($notices->fetchAll(PDO::FETCH_ASSOC) as $notice) {
            $baseNoticeUrl = $baseUrl . '/notice.php?id=' . (int)$notice['id'];
            $lastmod = !empty($notice['updated_at']) ? date('Y-m-d', strtotime((string)$notice['updated_at'])) : '';
            $urls[] = array(
                'loc' => $baseNoticeUrl,
                'lastmod' => $lastmod,
                'alternates' => array(
                    'bn-BD' => $baseNoticeUrl,
                    'en' => $baseNoticeUrl . '&lang=en',
                    'x-default' => $baseNoticeUrl
                )
            );
        }
    }

    foreach ($news->fetchAll(PDO::FETCH_ASSOC) as $post) {
        $baseNewsUrl = $baseUrl . '/news.php?slug=' . rawurlencode((string)$post['slug']);
        $lastmod = !empty($post['updated_at']) ? date('Y-m-d', strtotime((string)$post['updated_at'])) : '';
        $urls[] = array(
            'loc' => $baseNewsUrl,
            'lastmod' => $lastmod,
            'alternates' => array(
                'bn-BD' => $baseNewsUrl,
                'en' => $baseNewsUrl . '&lang=en',
                'x-default' => $baseNewsUrl
            )
        );
    }
} catch (Throwable $error) {
    error_log('Madokmukto sitemap generation failed: ' . $error->getMessage());
    http_response_code(503);
    header('Retry-After: 300');
    exit;
}

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">' . "\n";

foreach ($urls as $url) {
    echo "  <url>\n";
    echo '    <loc>' . htmlspecialchars($url['loc'], ENT_XML1 | ENT_QUOTES, 'UTF-8') . "</loc>\n";
    if (!empty($url['lastmod'])) {
        echo '    <lastmod>' . htmlspecialchars($url['lastmod'], ENT_XML1 | ENT_QUOTES, 'UTF-8') . "</lastmod>\n";
    }
    foreach ($url['alternates'] as $language => $alternateUrl) {
        echo '    <xhtml:link rel="alternate" hreflang="' . htmlspecialchars($language, ENT_XML1 | ENT_QUOTES, 'UTF-8') . '" href="' . htmlspecialchars($alternateUrl, ENT_XML1 | ENT_QUOTES, 'UTF-8') . '" />' . "\n";
    }
    echo "  </url>\n";
}

echo '</urlset>';
