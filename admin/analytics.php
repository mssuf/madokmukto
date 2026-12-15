<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/admin_auth.php';
require_once dirname(__DIR__) . '/includes/admin_layout.php';
require_once dirname(__DIR__) . '/includes/geoip_local.php';
$user = admin_require_login();
admin_require_permission($user, 'analytics.view');
$pdo = admin_pdo();
$pdo->exec("SET time_zone = '+06:00'");
header('X-Content-Type-Options: nosniff');

function analytics_e($value): string { return admin_escape((string) ($value ?? '')); }
function analytics_page_label(string $path): string
{
    $labels = [
        '/' => 'হোম পেজ',
        '/index.php' => 'হোম পেজ',
        '/news.php' => 'সংবাদ',
        '/page.php' => 'তথ্য পেজ',
        '/contact.php' => 'যোগাযোগ',
        '/donate.php' => 'অনুদান',
        '/join.php' => 'সদস্য/স্বেচ্ছাসেবক আবেদন',
        '/privacy.php' => 'গোপনীয়তা নীতি',
        '/terms.php' => 'ব্যবহারের শর্তাবলি',
        '/404.php' => '404 পেজ',
    ];
    if (preg_match('/^\/news\.php\?slug=([a-z0-9-]{1,180})$/i', $path, $match)) return 'সংবাদ: ' . $match[1];
    if (preg_match('/^\/page\.php\?slug=([a-z0-9-]{1,180})$/i', $path, $match)) return 'তথ্য পেজ: ' . $match[1];
    return $labels[$path] ?? $path;
}
function analytics_period_start(string $period)
{
    $tz = new DateTimeZone('Asia/Dhaka');
    $now = new DateTimeImmutable('now', $tz);
    if ($period === 'day') return $now->setTime(0, 0, 0)->format('Y-m-d H:i:s');
    if ($period === 'week') return $now->modify('monday this week')->setTime(0, 0, 0)->format('Y-m-d H:i:s');
    if ($period === 'month') return $now->modify('first day of this month')->setTime(0, 0, 0)->format('Y-m-d H:i:s');
    if ($period === 'year') return $now->setDate((int) $now->format('Y'), 1, 1)->setTime(0, 0, 0)->format('Y-m-d H:i:s');
    return null;
}
$period = (string) ($_GET['period'] ?? 'day');
if (!in_array($period, ['day', 'week', 'month', 'year', 'all'], true)) $period = 'day';
$start = analytics_period_start($period);
$tableCheck = $pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name IN ('visitor_events','visitor_sessions')");
$analyticsReady = (int) $tableCheck->fetchColumn() === 2;
$totalViews = 0; $uniqueVisitors = 0; $liveVisitors = 0; $pageRows = []; $historyRows = []; $sourceRows = []; $sourceReady = false; $locationRows = []; $locationSchemaReady = false;
$geoipReady = madokmukto_geoip_database_ready();
if ($analyticsReady) {
    $liveVisitors = (int) $pdo->query("SELECT COUNT(*) FROM visitor_sessions WHERE last_seen >= DATE_SUB(NOW(), INTERVAL 5 MINUTE)")->fetchColumn();
    if ($start !== null) {
        $stmt = $pdo->prepare('SELECT COUNT(*) AS views, COUNT(DISTINCT visitor_hash) AS visitors FROM visitor_events WHERE visited_at >= ?');
        $stmt->execute([$start]);
        $totals = $stmt->fetch();
        $totalViews = (int) $totals['views'];
        $uniqueVisitors = (int) $totals['visitors'];
    } else {
        $totals = $pdo->query('SELECT COUNT(*) AS views, COUNT(DISTINCT visitor_hash) AS visitors FROM visitor_events')->fetch();
        $totalViews = (int) $totals['views'];
        $uniqueVisitors = (int) $totals['visitors'];
    }
    $pageSql = 'SELECT e.page_path, COUNT(*) AS views, COUNT(DISTINCT e.visitor_hash) AS visitors, (SELECT COUNT(*) FROM visitor_sessions live WHERE live.last_path = e.page_path AND live.last_seen >= DATE_SUB(NOW(), INTERVAL 5 MINUTE)) AS live_visitors FROM visitor_events e';
    if ($start !== null) {
        $pageSql .= ' WHERE visited_at >= ?';
        $pageSql .= ' GROUP BY page_path ORDER BY views DESC';
        $stmt = $pdo->prepare($pageSql); $stmt->execute([$start]); $pageRows = $stmt->fetchAll();
    } else {
        $pageSql .= ' GROUP BY page_path ORDER BY views DESC LIMIT 25';
        $pageRows = $pdo->query($pageSql)->fetchAll();
    }
    if ($period === 'day') {
        $historySql = "SELECT DATE_FORMAT(visited_at, '%Y-%m-%d %H:00') AS period_label, COUNT(*) AS views, COUNT(DISTINCT visitor_hash) AS visitors FROM visitor_events WHERE visited_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR) GROUP BY DATE_FORMAT(visited_at, '%Y-%m-%d %H:00') ORDER BY period_label DESC";
    } elseif ($period === 'week') {
        $historySql = "SELECT DATE(visited_at) AS period_label, COUNT(*) AS views, COUNT(DISTINCT visitor_hash) AS visitors FROM visitor_events WHERE visited_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) GROUP BY DATE(visited_at) ORDER BY period_label DESC";
    } elseif ($period === 'month') {
        $historySql = "SELECT DATE(visited_at) AS period_label, COUNT(*) AS views, COUNT(DISTINCT visitor_hash) AS visitors FROM visitor_events WHERE visited_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) GROUP BY DATE(visited_at) ORDER BY period_label DESC";
    } elseif ($period === 'year') {
        $historySql = "SELECT DATE_FORMAT(visited_at, '%Y-%m') AS period_label, COUNT(*) AS views, COUNT(DISTINCT visitor_hash) AS visitors FROM visitor_events WHERE visited_at >= DATE_SUB(NOW(), INTERVAL 12 MONTH) GROUP BY DATE_FORMAT(visited_at, '%Y-%m') ORDER BY period_label DESC";
    } else {
        $historySql = "SELECT DATE_FORMAT(visited_at, '%Y-%m') AS period_label, COUNT(*) AS views, COUNT(DISTINCT visitor_hash) AS visitors FROM visitor_events GROUP BY DATE_FORMAT(visited_at, '%Y-%m') ORDER BY period_label DESC";
    }
    $historyRows = $pdo->query($historySql)->fetchAll();
    $sourceColumnCount = (int) $pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'visitor_event_sources'")->fetchColumn();
    $sourceReady = $sourceColumnCount === 1;
    if ($sourceReady) {
        $sourceSql = "SELECT COALESCE(s.source_type, 'unknown') AS source_type, COALESCE(s.source_name, 'অজানা / পুরোনো ডেটা') AS source_name, COALESCE(s.source_medium, 'unknown') AS source_medium, COUNT(*) AS views, COUNT(DISTINCT e.visitor_hash) AS visitors FROM visitor_events e LEFT JOIN visitor_event_sources s ON s.event_id = e.id";
        if ($start !== null) {
            $sourceSql .= ' WHERE e.visited_at >= ?';
            $sourceSql .= ' GROUP BY s.source_type, s.source_name, s.source_medium ORDER BY visitors DESC, views DESC LIMIT 10';
            $sourceStmt = $pdo->prepare($sourceSql); $sourceStmt->execute([$start]); $sourceRows = $sourceStmt->fetchAll();
        } else {
            $sourceSql .= ' GROUP BY s.source_type, s.source_name, s.source_medium ORDER BY visitors DESC, views DESC LIMIT 10';
            $sourceRows = $pdo->query($sourceSql)->fetchAll();
        }
    }
    $locationTableCount = (int) $pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'visitor_event_locations'")->fetchColumn();
    $locationSchemaReady = $locationTableCount === 1;
    if ($locationSchemaReady && $geoipReady) {
        $locationSql = "SELECT COALESCE(NULLIF(l.region_name, ''), 'অজানা অঞ্চল') AS region_name, COALESCE(NULLIF(l.city_name, ''), 'অজানা শহর') AS city_name, COUNT(*) AS views, COUNT(DISTINCT e.visitor_hash) AS visitors FROM visitor_events e INNER JOIN visitor_event_locations l ON l.event_id = e.id WHERE l.country_code = 'BD'";
        if ($start !== null) {
            $locationSql .= ' AND e.visited_at >= ?';
            $locationSql .= ' GROUP BY l.region_name, l.city_name ORDER BY visitors DESC, views DESC LIMIT 10';
            $locationStmt = $pdo->prepare($locationSql); $locationStmt->execute([$start]); $locationRows = $locationStmt->fetchAll();
        } else {
            $locationSql .= ' GROUP BY l.region_name, l.city_name ORDER BY visitors DESC, views DESC LIMIT 10';
            $locationRows = $pdo->query($locationSql)->fetchAll();
        }
    }
}
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    if (!$analyticsReady) { http_response_code(503); exit('Analytics database migration is required.'); }
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="madokmukto-visitor-report-' . date('Ymd') . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['Page path', 'Page title', 'Page views', 'Unique visitors', 'Live visitors']);
    foreach ($pageRows as $row) fputcsv($out, [$row['page_path'], analytics_page_label((string) $row['page_path']), (int) $row['views'], (int) $row['visitors'], (int) $row['live_visitors']]);
    fclose($out);
    exit;
}
$periodLabels = ['day' => 'আজ', 'week' => 'এই সপ্তাহ', 'month' => 'এই মাস', 'year' => 'এই বছর', 'all' => 'সর্বমোট'];
?><!doctype html>
<html lang="bn">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>Website Analytics | মাদকমুক্ত ফাউন্ডেশন</title>
<link rel="stylesheet" href="../assets/css/admin-ui.css?v=20261213-admin-shell1">
<style>
.analytics-wrap{width:min(1180px,calc(100% - 30px));margin:26px auto 60px}
.analytics-head{display:flex;justify-content:space-between;align-items:flex-start;gap:16px;flex-wrap:wrap}
.analytics-head h1{margin:0;color:#173d30;font-size:clamp(23px,3vw,30px)}
.analytics-muted{color:#718078;font-size:13px;line-height:1.7}
.analytics-actions{display:flex;gap:8px;flex-wrap:wrap}
.analytics-actions a,.analytics-periods a{display:inline-flex;align-items:center;justify-content:center;padding:9px 13px;border:1px solid #dce8df;border-radius:10px;background:#fff;color:#176344;text-decoration:none;font-weight:700;font-size:13px}
.analytics-periods{display:flex;gap:7px;flex-wrap:wrap;margin:20px 0}
.analytics-periods a.active{background:#12623f;color:#fff;border-color:#12623f}
.analytics-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:13px}
.analytics-card,.analytics-panel{background:#fff;border:1px solid #e1eae2;border-radius:16px;padding:18px;box-shadow:0 5px 20px rgba(16,59,49,.035)}
.analytics-card small{display:block;color:#728178;font-size:13px}.analytics-card strong{display:block;font-size:clamp(24px,3vw,32px);color:#173d30;margin:8px 0 2px;font-variant-numeric:tabular-nums}
.analytics-card.live{background:linear-gradient(135deg,#effbf3,#fff);border-color:#cfe8d5}.analytics-card.live strong{color:#13834d}
.analytics-columns{display:grid;grid-template-columns:1.25fr .75fr;gap:14px;margin-top:15px}
.analytics-panel h2{font-size:18px;margin:0 0 14px;color:#173d30}
.analytics-table{width:100%;border-collapse:collapse;min-width:460px}.analytics-table th,.analytics-table td{text-align:left;padding:11px 9px;border-bottom:1px solid #edf1ec;font-size:13px}.analytics-table th{color:#708076;background:#f8faf7}
.analytics-table-wrap{overflow:auto}
.analytics-bar{height:7px;min-width:2px;border-radius:9px;background:#168653;margin-top:5px}
.analytics-history{display:grid;gap:10px}.analytics-history-row{display:grid;grid-template-columns:92px 1fr 65px;gap:9px;align-items:center;font-size:12px;color:#64756b}.analytics-track{height:8px;background:#edf3ee;border-radius:10px;overflow:hidden}.analytics-track span{display:block;height:100%;background:#26986b;border-radius:10px}
.analytics-note{margin-top:14px;padding:12px 14px;background:#f5f8f5;border-radius:11px;color:#65766b;font-size:12px;line-height:1.7}
@media(max-width:850px){.analytics-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.analytics-columns{grid-template-columns:1fr}}
@media(max-width:480px){.analytics-wrap{width:calc(100% - 20px);margin-top:18px}.analytics-card,.analytics-panel{padding:13px}.analytics-grid{gap:8px}.analytics-card strong{font-size:23px}.analytics-periods a{padding:8px 10px;font-size:12px}}
</style>
</head>
<body class="admin-module-page">
<?php admin_render_header($user, 'Website Analytics', 'analytics'); ?>
<main class="analytics-wrap">
<div class="analytics-head"><div><h1>ওয়েবসাইট ভিজিটর অ্যানালিটিক্স</h1><div class="analytics-muted">পাবলিক ওয়েবসাইটের ভিজিটর, পেজ ভিউ ও সময়ভিত্তিক ইতিহাস।</div></div>
<div class="analytics-actions"><a href="../" target="_blank" rel="noopener noreferrer">পাবলিক সাইট দেখুন ↗</a><?php if ($analyticsReady): ?><a href="?period=<?= analytics_e($period) ?>&amp;export=csv">CSV রিপোর্ট ডাউনলোড</a><?php endif; ?></div></div>
<?php if (!$analyticsReady): ?>
<section class="analytics-panel" style="margin-top:18px"><h2>ডেটাবেজ মাইগ্রেশন প্রয়োজন</h2><p class="analytics-muted">Visitor Analytics চালু করতে Super Admin হিসেবে ডেটাবেজ আপডেট পেজ থেকে Migration 024 প্রয়োগ করুন। বিদ্যমান ডেটা পরিবর্তন হবে না।</p><a href="database-update.php">ডেটাবেজ আপডেট খুলুন →</a></section>
<?php else: ?>
<nav class="analytics-periods" aria-label="রিপোর্টের সময়"><?php foreach ($periodLabels as $key => $label): ?><a class="<?= $period === $key ? 'active' : '' ?>" href="?period=<?= analytics_e($key) ?>"><?= analytics_e($label) ?></a><?php endforeach; ?></nav>
<section class="analytics-grid" aria-label="ভিজিটর সারাংশ">
<div class="analytics-card live"><small>লাইভ অ্যাক্টিভ ভিজিটর</small><strong id="analytics-live-count"><?= number_format($liveVisitors) ?></strong><span class="analytics-muted">শেষ ৫ মিনিটে সক্রিয় · <span id="analytics-live-updated">এখন</span></span></div>
<div class="analytics-card"><small><?= analytics_e($periodLabels[$period]) ?> Unique Visitors</small><strong><?= number_format($uniqueVisitors) ?></strong><span class="analytics-muted">স্বতন্ত্র ব্রাউজার পরিচয়</span></div>
<div class="analytics-card"><small><?= analytics_e($periodLabels[$period]) ?> Page Views</small><strong><?= number_format($totalViews) ?></strong><span class="analytics-muted">মোট পেজ লোড</span></div>
<div class="analytics-card"><small>Lifetime Visitors</small><strong><?= number_format((int) $pdo->query('SELECT COUNT(DISTINCT visitor_hash) FROM visitor_events')->fetchColumn()) ?></strong><span class="analytics-muted">ট্র্যাকিং চালুর পর থেকে</span></div>
</section>
<div class="analytics-columns">
<section class="analytics-panel"><h2>জনপ্রিয় পেজ — <?= analytics_e($periodLabels[$period]) ?></h2><div class="analytics-table-wrap"><table class="analytics-table"><thead><tr><th>পেজ</th><th>Page Views</th><th>Visitors</th><th>লাইভ</th></tr></thead><tbody>
<?php foreach ($pageRows as $row): ?><tr><td><strong><?= analytics_e(analytics_page_label((string) $row['page_path'])) ?></strong><br><span class="analytics-muted"><?= analytics_e($row['page_path']) ?></span></td><td><?= number_format((int) $row['views']) ?><div class="analytics-bar" style="width:<?= (int) round(100 * (int) $row['views'] / max(1, (int) $pageRows[0]['views'])) ?>%"></div></td><td><?= number_format((int) $row['visitors']) ?></td><td><strong data-live-path="<?= analytics_e($row['page_path']) ?>"><?= number_format((int) $row['live_visitors']) ?></strong></td></tr><?php endforeach; ?>
<?php if (!$pageRows): ?><tr><td colspan="4">এখনো কোনো ভিজিটর ডেটা নেই।</td></tr><?php endif; ?>
</tbody></table></div></section>
<section class="analytics-panel"><h2><?= $period === 'day' ? 'ঘণ্টাভিত্তিক ইতিহাস — শেষ ২৪ ঘণ্টা' : ($period === 'week' ? 'দৈনিক ইতিহাস — শেষ ৭ দিন' : ($period === 'month' ? 'দৈনিক ইতিহাস — শেষ ৩০ দিন' : ($period === 'year' ? 'মাসিক ইতিহাস — শেষ ১২ মাস' : 'Lifetime ইতিহাস — মাসভিত্তিক'))) ?></h2><div class="analytics-history">
<?php $maxViews = 1; foreach ($historyRows as $history) $maxViews = max($maxViews, (int) $history['views']); ?>
<?php foreach ($historyRows as $history): ?><div class="analytics-history-row"><span><?= analytics_e($history['period_label']) ?></span><div class="analytics-track"><span style="width:<?= (int) round(100 * (int) $history['views'] / $maxViews) ?>%"></span></div><strong><?= number_format((int) $history['visitors']) ?></strong></div><?php endforeach; ?>
<?php if (!$historyRows): ?><p class="analytics-muted">ডেটা সংগ্রহ শুরু হলে ইতিহাস এখানে দেখা যাবে।</p><?php endif; ?>
</div></section></div>
<div class="analytics-columns">
<section class="analytics-panel"><h2>ভিজিটর আসার সোর্স / মাধ্যম — শীর্ষ ১০</h2>
<?php if (!$sourceReady): ?><p class="analytics-muted">সোর্স রিপোর্ট চালু করতে Migration 032 প্রয়োগ প্রয়োজন। Migration না হওয়া পর্যন্ত আগের ভিজিটর গণনা সচল থাকবে। <a href="database-update.php">Super Admin ডেটাবেজ আপডেট</a></p>
<?php elseif ($sourceRows): ?><div class="analytics-table-wrap"><table class="analytics-table"><thead><tr><th>সোর্স</th><th>ধরন</th><th>মাধ্যম</th><th>ভিজিটর</th><th>পেজ ভিউ</th></tr></thead><tbody>
<?php foreach ($sourceRows as $source): ?><tr><td><?= analytics_e((string) $source['source_name']) ?></td><td><?= analytics_e((string) $source['source_type']) ?></td><td><?= analytics_e((string) $source['source_medium']) ?></td><td><?= number_format((int) $source['visitors']) ?></td><td><?= number_format((int) $source['views']) ?></td></tr><?php endforeach; ?>
</tbody></table></div><?php else: ?><p class="analytics-muted">এখনো সোর্স-সংক্রান্ত নতুন ডেটা নেই। পুরোনো ভিজিটরের সোর্স অনুমান করে দেখানো হয় না।</p><?php endif; ?>
</section>
<section class="analytics-panel"><h2>শীর্ষ ১০ ভিজিটর এলাকা</h2>
<?php if (!$locationSchemaReady): ?><p class="analytics-muted">এলাকা রিপোর্ট চালু করতে Migration 033 প্রয়োগ প্রয়োজন। <a href="database-update.php">Super Admin ডেটাবেজ আপডেট</a></p>
<?php elseif (!$geoipReady): ?><p class="analytics-muted">স্থানীয় GeoIP ডেটাবেস এখনো সার্ভারে পাওয়া যায়নি। নিরাপদ ডেটাবেস আপডেট সম্পন্ন হলে নতুন ভিজিটরের আনুমানিক এলাকা এখানে দেখা যাবে।</p>
<?php elseif ($locationRows): ?><div class="analytics-table-wrap"><table class="analytics-table"><thead><tr><th>অঞ্চল / বিভাগ</th><th>শহর / এলাকা</th><th>ভিজিটর</th><th>পেজ ভিউ</th></tr></thead><tbody>
<?php foreach ($locationRows as $location): ?><tr><td><?= analytics_e((string) $location['region_name']) ?></td><td><?= analytics_e((string) $location['city_name']) ?></td><td><?= number_format((int) $location['visitors']) ?></td><td><?= number_format((int) $location['views']) ?></td></tr><?php endforeach; ?>
</tbody></table></div><p class="analytics-muted">ডেটাবেস সংস্করণ: <?= analytics_e(madokmukto_geoip_database_version()) ?> · <a href="https://db-ip.com" target="_blank" rel="noopener noreferrer">IP Geolocation by DB-IP</a></p>
<?php else: ?><p class="analytics-muted">এখনো স্থানীয় ডেটাবেসে মেলা নতুন বাংলাদেশি ভিজিটর পাওয়া যায়নি। অমিল IP-কে কোনো এলাকা হিসেবে অনুমান করা হয় না।</p><?php endif; ?>
<p class="analytics-muted">এটি IP-ভিত্তিক আনুমানিক অঞ্চল/শহর; নির্দিষ্ট ঠিকানা, উপজেলা বা ইউনিয়ন শনাক্ত করার নিশ্চয়তা নয়।</p></section>
</div>
<div class="analytics-note">গণনার নিয়ম: Page Views প্রতিটি পেজ লোড গণনা করে; Unique Visitors প্রথম-পক্ষের র‍্যান্ডম ব্রাউজার কুকির ভিত্তিতে আনুমানিক। পরিচিত বট ও অ্যাডমিন সেশন বাদ দেওয়া হয়। IP ঠিকানা, নাম, ইমেইল বা User-Agent সংরক্ষণ করা হয় না। সরাসরি সংযোগের IP কেবল স্থানীয় DB-IP Lite ডেটাবেসে সাময়িকভাবে মিলিয়ে আনুমানিক বাংলাদেশি অঞ্চল/শহরের নাম নির্ণয় করা হয়; মিলে গেলে শুধু সেই লেবেল ও ডেটাবেস সংস্করণ রাখা হয়। IP তৃতীয় পক্ষের GeoIP সেবায় পাঠানো হয় না। ডেটা অসম্পূর্ণ বা ভুল হতে পারে। <a href="https://db-ip.com" target="_blank" rel="noopener noreferrer">IP Geolocation by DB-IP</a>।</div> Page Views প্রতিটি পেজ লোড গণনা করে; Unique Visitors প্রথম-পক্ষের র‍্যান্ডম ব্রাউজার কুকির ভিত্তিতে আনুমানিক। পরিচিত বট ও অ্যাডমিন সেশন বাদ দেওয়া হয়। IP ঠিকানা, নাম, ইমেইল বা অপ্রয়োজনীয় URL query parameter সংরক্ষণ করা হয় না; সংবাদ ও তথ্য পেজের প্রকাশ্য slug শুধু পেজ শনাক্ত করতে রাখা হয়। এই Lifetime হিসাব Analytics চালুর পর থেকে গণনা শুরু করবে; আগের ভিজিটর ইতিহাস পাওয়া যাবে না।</div>
<?php endif; ?>
</main>
<script>
(function(){var count=document.getElementById("analytics-live-count");if(!count)return;var updated=document.getElementById("analytics-live-updated");function refresh(){fetch("analytics-live.php",{credentials:"same-origin",headers:{"Accept":"application/json"}}).then(function(response){if(!response.ok)throw new Error("Live counter unavailable");return response.json();}).then(function(data){if(data&&typeof data.live_visitors==="number"){count.textContent=new Intl.NumberFormat("en-US").format(data.live_visitors);if(updated)updated.textContent="আপডেট: "+new Date().toLocaleTimeString("bn-BD");var cells=document.querySelectorAll("[data-live-path]");cells.forEach(function(cell){var path=cell.getAttribute("data-live-path");var value=data.pages&&typeof data.pages[path]==="number"?data.pages[path]:0;cell.textContent=new Intl.NumberFormat("en-US").format(value);});}}).catch(function(){});}window.setInterval(refresh,30000);refresh();})();
</script>
</body></html>
