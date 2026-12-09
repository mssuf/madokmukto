<?php
declare(strict_types=1);
header('Content-Type: application/xml; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
$baseUrl = 'https://madokmuktofoundation.com';
$urls = array(array('loc'=>$baseUrl.'/', 'lastmod'=>date('Y-m-d'), 'changefreq'=>'weekly', 'priority'=>'1.0'));
foreach (array('contact.php','join.php','donate.php','privacy.php','terms.php') as $publicPath) {
    $urls[] = array('loc'=>$baseUrl.'/'.$publicPath, 'lastmod'=>date('Y-m-d'), 'changefreq'=>'monthly', 'priority'=>'0.5');
}
try {
    $pdo = require __DIR__ . '/includes/db.php';
    $pages = $pdo->query("SELECT slug, updated_at FROM pages WHERE status = 'published' ORDER BY updated_at DESC");
    foreach ($pages->fetchAll(PDO::FETCH_ASSOC) as $page) {
        $urls[] = array('loc'=>$baseUrl.'/page.php?slug='.rawurlencode((string)$page['slug']), 'lastmod'=>!empty($page['updated_at'])?date('Y-m-d',strtotime($page['updated_at'])):date('Y-m-d'), 'changefreq'=>'monthly', 'priority'=>'0.6');
    }
    $news = $pdo->query("SELECT slug, updated_at FROM news_posts WHERE status = 'published' AND published_at IS NOT NULL AND published_at <= NOW() ORDER BY published_at DESC");
    foreach ($news->fetchAll(PDO::FETCH_ASSOC) as $post) {
        $urls[] = array('loc'=>$baseUrl.'/news.php?slug='.rawurlencode((string)$post['slug']), 'lastmod'=>!empty($post['updated_at'])?date('Y-m-d',strtotime($post['updated_at'])):date('Y-m-d'), 'changefreq'=>'monthly', 'priority'=>'0.7');
    }
} catch (Throwable $error) {
    error_log('Madokmukto sitemap generation failed: '.$error->getMessage());
}
echo '<?xml version="1.0" encoding="UTF-8"?>'."\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";
foreach ($urls as $url) {
    echo "  <url>\n";
    echo '    <loc>'.htmlspecialchars($url['loc'], ENT_XML1|ENT_QUOTES, 'UTF-8')."</loc>\n";
    echo '    <lastmod>'.htmlspecialchars($url['lastmod'], ENT_XML1|ENT_QUOTES, 'UTF-8')."</lastmod>\n";
    echo '    <changefreq>'.$url['changefreq']."</changefreq>\n";
    echo '    <priority>'.$url['priority']."</priority>\n";
    echo "  </url>\n";
}
echo '</urlset>';
