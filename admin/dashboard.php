<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/admin_auth.php';
require_once dirname(__DIR__) . '/includes/admin_layout.php';
$user = admin_require_login();
$pdo = admin_pdo();
$role = (string) $user['role'];
$dashboardRoleLabels = ['super_admin' => 'সুপার অ্যাডমিন', 'admin' => 'প্রশাসক', 'editor' => 'কনটেন্ট সম্পাদক', 'accounts' => 'হিসাব কর্মকর্তা', 'reviewer' => 'পর্যালোচক'];
$dashboardRoleLabel = $dashboardRoleLabels[$role] ?? 'অনুমোদিত ব্যবহারকারী';
$canContent = admin_role_can($role, 'content.manage');
$canCommunity = admin_role_can($role, 'community.view');
$canFinance = admin_role_can($role, 'finance.view');
$canAccountManage = admin_role_can($role, 'finance.account.manage');
$canJournalCreate = admin_role_can($role, 'finance.journal.create');
$canJournalReview = admin_role_can($role, 'finance.journal.review');
$canTrialBalance = admin_role_can($role, 'finance.trial_balance');
$canAudit = admin_role_can($role, 'audit.view');
$canContact = admin_role_can($role, 'contact.manage');
$canWebsiteSettings = admin_role_can($role, 'website.settings.manage');
$canNavigationManage = admin_role_can($role, 'website.navigation.manage');
$canHomepageBuilder = admin_role_can($role, 'homepage.content.manage') || admin_role_can($role, 'homepage.content.approve') || admin_role_can($role, 'homepage.content.publish');
$canSeoManage = admin_role_can($role, 'website.seo.manage');
$canSystemHealth = admin_role_can($role, 'system.health.view');
$canBackupManage = admin_role_can($role, 'backup.manage');

function dashboard_count(PDO $pdo, string $table)
{
    $allowed = ['members', 'volunteers', 'news_posts', 'activities', 'donations', 'contact_messages', 'campaigns', 'household_support_cases', 'development_issues'];
    if (!in_array($table, $allowed, true)) return null;
    try { return (int) $pdo->query('SELECT COUNT(*) FROM ' . $table)->fetchColumn(); }
    catch (Throwable $error) {
        error_log('Dashboard count failed for ' . $table . ': ' . $error->getMessage());
        return null;
    }
}

$counts = [];
if ($canContent) {
    $counts = [
        ['সদস্য', 'members', 'users'],
        ['স্বেচ্ছাসেবক', 'volunteers', 'hand-heart'],
        ['সংবাদ', 'news_posts', 'newspaper'],
        ['কার্যক্রম', 'activities', 'calendar'],
        ['তহবিল ও প্রকল্প', 'campaigns', 'folder-kanban'],
    ];
}
if ($canCommunity) {
    $counts[] = ['পরিবারের সহায়তা তথ্য', 'household_support_cases', 'hand-heart'];
    $counts[] = ['উন্নয়ন সমস্যা', 'development_issues', 'map-pin'];
}
if ($canContact) {
    $counts[] = ['যোগাযোগ বার্তা', 'contact_messages', 'mail'];
}
if ($canFinance) {
    $counts[] = ['অনুদান রেকর্ড', 'donations', 'wallet'];
}
$dashboardPeriod = isset($_GET['period']) ? (string) $_GET['period'] : '30';
if (!in_array($dashboardPeriod, ['7', '30', '90', '365'], true)) $dashboardPeriod = '30';
$dashboardDays = (int) $dashboardPeriod;
$dashboardSeries = ['members' => [], 'volunteers' => [], 'activities' => [], 'donations' => []];
$dashboardSeriesLabels = [];
$dashboardRecentAudit = [];
$dashboardRecentNews = [];
$dashboardRecentNotices = [];
$dashboardRangeStart = date('Y-m-d', strtotime('-' . ($dashboardDays - 1) . ' days'));
try {
    $dashboardSeriesLabels = [];
    $dashboardDateMap = [];
    for ($i = $dashboardDays - 1; $i >= 0; $i--) {
        $day = date('Y-m-d', strtotime('-' . $i . ' days'));
        $dashboardDateMap[$day] = 0;
        $dashboardSeriesLabels[] = $day;
    }
    $seriesTables = [
        'members' => ['table' => 'members', 'date' => 'created_at'],
        'volunteers' => ['table' => 'volunteers', 'date' => 'created_at'],
        'activities' => ['table' => 'activities', 'date' => 'created_at'],
    ];
    foreach ($seriesTables as $seriesKey => $seriesTable) {
        if (($seriesKey === 'members' || $seriesKey === 'volunteers') && !$canContent) continue;
        $sql = 'SELECT DATE(' . $seriesTable['date'] . ') AS day, COUNT(*) AS total FROM ' . $seriesTable['table']
            . ' WHERE ' . $seriesTable['date'] . ' >= :range_start GROUP BY DATE(' . $seriesTable['date'] . ')';
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['range_start' => $dashboardRangeStart . ' 00:00:00']);
        $values = $dashboardDateMap;
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $day = (string) $row['day'];
            if (array_key_exists($day, $values)) $values[$day] = (int) $row['total'];
        }
        $dashboardSeries[$seriesKey] = array_values($values);
    }
    if ($canFinance) {
        $stmt = $pdo->prepare('SELECT DATE(received_at) AS day, COUNT(*) AS total FROM donations WHERE received_at >= :range_start GROUP BY DATE(received_at)');
        $stmt->execute(['range_start' => $dashboardRangeStart . ' 00:00:00']);
        $values = $dashboardDateMap;
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $day = (string) $row['day'];
            if (array_key_exists($day, $values)) $values[$day] = (int) $row['total'];
        }
        $dashboardSeries['donations'] = array_values($values);
    }
} catch (Throwable $error) {
    error_log('Dashboard analytics failed: ' . $error->getMessage());
    $dashboardSeries = ['members' => [], 'volunteers' => [], 'activities' => [], 'donations' => []];
}
if ($canAudit) {
    try {
        $dashboardRecentAudit = $pdo->query(
            'SELECT l.action, l.entity_type, l.entity_id, l.created_at, u.name AS admin_name
             FROM audit_logs l LEFT JOIN admin_users u ON u.id = l.admin_user_id
             ORDER BY l.id DESC LIMIT 8'
        )->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $error) {
        error_log('Dashboard recent audit lookup failed: ' . $error->getMessage());
    }
}
if ($canContent) {
    try {
        $dashboardRecentNews = $pdo->query(
            "SELECT id, title_bn, published_at FROM news_posts WHERE status = 'published'
             ORDER BY COALESCE(published_at, created_at) DESC LIMIT 4"
        )->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $error) {
        error_log('Dashboard recent publication lookup failed: ' . $error->getMessage());
    }
}
if ($canContent) {
    try {
        $noticeTable = $pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'notices'")->fetchColumn();
        if ((int) $noticeTable > 0) {
            $dashboardRecentNotices = $pdo->query(
                "SELECT id, title_bn, body_bn, published_at FROM notices
                 WHERE status = 'published' AND (published_at IS NULL OR published_at <= NOW())
                 ORDER BY COALESCE(published_at, created_at) DESC LIMIT 4"
            )->fetchAll(PDO::FETCH_ASSOC);
        }
    } catch (Throwable $error) {
        error_log('Dashboard notices lookup failed: ' . $error->getMessage());
    }
}

$balance = null;
if ($canFinance) {
    try {
        $balance = $pdo->query(
            "SELECT COALESCE(SUM(CASE WHEN transaction_type='income' THEN amount ELSE -amount END),0)
             FROM finance_transactions"
        )->fetchColumn();
    } catch (Throwable $error) { $balance = null; }
}

?><!doctype html>
<html lang="bn">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>অ্যাডমিন ড্যাশবোর্ড | মাদকমুক্ত ফাউন্ডেশন</title>
<link rel="stylesheet" href="../assets/css/admin-dashboard.css?v=20261214-dashboard15">
<link rel="stylesheet" href="../assets/css/admin-ui.css?v=20261213-admin-shell1">
</head>
<body class="dashboard-page admin-module-page">
<?php admin_render_header($user, 'প্রশাসনিক ড্যাশবোর্ড', 'dashboard'); ?>
<main id="admin-main-content" class="wrap" tabindex="-1">
<section class="welcome dashboard-hero" aria-labelledby="dashboard-title">
<div class="hero-copy">
<div class="eyebrow">MADOKMUKTO FOUNDATION · ADMIN WORKSPACE</div>
<h1 id="dashboard-title">স্বাগতম, <?= admin_escape((string) $user['name']) ?></h1>
<p>আপনার দায়িত্ব ও অনুমতি অনুযায়ী প্রয়োজনীয় তথ্য এবং ব্যবস্থাপনা বিভাগ এখানে সাজানো হয়েছে।</p>
<div class="hero-meta" aria-label="প্রশাসনিক পরিচিতি"><span class="role-chip">ভূমিকা: <?= admin_escape($dashboardRoleLabel) ?></span><span id="dashboard-date" class="dashboard-date"></span><span class="dashboard-brand-chip">মা.সু- ২০১৫</span></div>
</div>
</section>
<section class="grid dashboard-stats" aria-label="সিস্টেমের সারাংশ">
<?php foreach ($counts as $count): $label = $count[0]; $table = $count[1]; $countValue = dashboard_count($pdo, $table); ?><article class="card dashboard-stat" data-stat="<?= admin_escape((string) $count[2]) ?>"><span class="stat-icon" aria-hidden="true" data-icon="<?= admin_escape((string) $count[2]) ?>"></span><small><?= admin_escape($label) ?></small><div class="num"><?= $countValue === null ? '—' : number_format($countValue) ?></div><span class="stat-caption">সিস্টেমে সংরক্ষিত</span></article><?php endforeach; ?>
<?php if ($canFinance): ?><article class="card dashboard-stat finance-stat"><small>নিট আয়-ব্যয়ের হিসাব (BDT)</small><div class="num"><?= $balance === null ? '—' : number_format((float) $balance, 2) ?></div><span class="stat-caption">আর্থিক লেনদেনের সারাংশ</span></article><?php endif; ?>
</section>
<section class="dashboard-quick-actions" aria-labelledby="quick-actions-title">
<div class="quick-actions-heading"><div><span class="eyebrow">QUICK ACCESS</span><h2 id="quick-actions-title">দ্রুত কাজ শুরু করুন</h2><p>আপনার অনুমোদিত ব্যবস্থাপনা বিভাগে সরাসরি প্রবেশ করুন।</p></div></div>
<div class="quick-actions-grid">
<?php if ($canContent): ?><a class="quick-action" href="members.php"><span class="quick-action-icon" aria-hidden="true">＋</span><span><strong>সদস্য ব্যবস্থাপনা</strong><small>নিবন্ধন ও অনুমোদন</small></span><span class="quick-arrow" aria-hidden="true">↗</span></a><a class="quick-action" href="notices.php"><span class="quick-action-icon" aria-hidden="true">!</span><span><strong>নোটিশ প্রকাশ</strong><small>ঘোষণা ও বিজ্ঞপ্তি</small></span><span class="quick-arrow" aria-hidden="true">↗</span></a><a class="quick-action" href="news.php"><span class="quick-action-icon" aria-hidden="true">▤</span><span><strong>সংবাদ ব্যবস্থাপনা</strong><small>নতুন সংবাদ ও প্রকাশনা</small></span><span class="quick-arrow" aria-hidden="true">↗</span></a><?php endif; ?>
<?php if ($canFinance): ?><a class="quick-action" href="finance.php"><span class="quick-action-icon" aria-hidden="true">৳</span><span><strong>আর্থিক ব্যবস্থাপনা</strong><small>অনুদান ও আয়-ব্যয়ের হিসাব</small></span><span class="quick-arrow" aria-hidden="true">↗</span></a><?php endif; ?>
<?php if ($canContact): ?><a class="quick-action" href="contact-messages.php"><span class="quick-action-icon" aria-hidden="true">✉</span><span><strong>যোগাযোগ বার্তা</strong><small>প্রাপ্ত বার্তা পর্যালোচনা</small></span><span class="quick-arrow" aria-hidden="true">↗</span></a><?php endif; ?>
<?php if ($canAudit): ?><a class="quick-action" href="audit-logs.php"><span class="quick-action-icon" aria-hidden="true">◷</span><span><strong>নিরাপত্তা অডিট</strong><small>প্রশাসনিক কার্যক্রম দেখুন</small></span><span class="quick-arrow" aria-hidden="true">↗</span></a><?php endif; ?>
</div></section>
<section class="dashboard-insights-grid" aria-label="সাম্প্রতিক কার্যক্রম ও পরিসংখ্যান">
<?php if ($canAudit): ?>
<section class="dashboard-insight-card" aria-labelledby="recent-audit-title">
<div class="dashboard-insight-heading"><div><span class="eyebrow">ADMIN ACTIVITY</span><h2 id="recent-audit-title">সাম্প্রতিক প্রশাসনিক কার্যক্রম</h2></div><a href="audit-logs.php">সব দেখুন ↗</a></div>
<?php if ($dashboardRecentAudit): ?><ol class="dashboard-timeline">
<?php foreach ($dashboardRecentAudit as $event): ?>
<li><span class="timeline-dot" aria-hidden="true"></span><div><strong><?= admin_escape((string) $event['action']) ?></strong><p><?= admin_escape((string) ($event['entity_type'] ?: 'সিস্টেম')) ?><?= !empty($event['entity_id']) ? ' #' . (int) $event['entity_id'] : '' ?> · <?= admin_escape((string) ($event['admin_name'] ?: 'সিস্টেম')) ?></p><time datetime="<?= admin_escape((string) $event['created_at']) ?>"><?= admin_escape(date('d-m-Y H:i', strtotime((string) $event['created_at']))) ?></time></div></li>
<?php endforeach; ?>
</ol><?php else: ?><div class="dashboard-empty-state">এখনো কোনো অডিট কার্যক্রম পাওয়া যায়নি।</div><?php endif; ?>
</section>
<?php endif; ?>
<section class="dashboard-insight-card dashboard-analytics" aria-labelledby="analytics-title">
<div class="dashboard-insight-heading"><div><span class="eyebrow">DATABASE ANALYTICS</span><h2 id="analytics-title">ডেটাবেজ কার্যক্রমের প্রবণতা</h2></div></div>
<div class="dashboard-period-filter" role="group" aria-label="পরিসংখ্যানের সময়সীমা">
<a href="?page=dashboard&amp;period=7"<?= $dashboardPeriod === '7' ? ' aria-current="true"' : '' ?>>৭ দিন</a>
<a href="?page=dashboard&amp;period=30"<?= $dashboardPeriod === '30' ? ' aria-current="true"' : '' ?>>৩০ দিন</a>
<a href="?page=dashboard&amp;period=90"<?= $dashboardPeriod === '90' ? ' aria-current="true"' : '' ?>>৩ মাস</a>
<a href="?page=dashboard&amp;period=365"<?= $dashboardPeriod === '365' ? ' aria-current="true"' : '' ?>>১ বছর</a>
</div>
<div class="dashboard-chart-list">
<?php
$chartDefinitions = [
 ['key' => 'members', 'label' => 'সদস্য নিবন্ধন', 'visible' => $canContent, 'color' => 'members'],
 ['key' => 'volunteers', 'label' => 'স্বেচ্ছাসেবক নিবন্ধন', 'visible' => $canContent, 'color' => 'volunteers'],
 ['key' => 'activities', 'label' => 'কার্যক্রম তৈরি', 'visible' => $canContent, 'color' => 'activities'],
 ['key' => 'donations', 'label' => 'অনুদান রেকর্ড', 'visible' => $canFinance, 'color' => 'donations']
];
foreach ($chartDefinitions as $chart):
 if (!$chart['visible']) continue;
 $values = $dashboardSeries[$chart['key']];
 $maxValue = $values ? max(1, max($values)) : 1;
 $totalValue = $values ? array_sum($values) : 0;
?>
<div class="dashboard-chart-row"><div class="dashboard-chart-label"><strong><?= admin_escape($chart['label']) ?></strong><span><?= number_format($totalValue) ?>টি</span></div>
<div class="dashboard-chart-bars" role="img" aria-label="<?= admin_escape($chart['label'] . ': মোট ' . number_format($totalValue)) ?>">
<?php if ($values): foreach ($values as $index => $value): ?><span class="dashboard-chart-bar <?= admin_escape($chart['color']) ?>" style="height:<?= max(3, (int) round(($value / $maxValue) * 100)) ?>%" title="<?= admin_escape($dashboardSeriesLabels[$index] . ': ' . $value) ?>"></span><?php endforeach; else: ?><span class="dashboard-chart-no-data">এই সময়সীমায় তথ্য নেই</span><?php endif; ?>
</div></div>
<?php endforeach; ?>
</div><p class="dashboard-chart-footnote">গ্রাফে প্রতিদিনের নতুন রেকর্ড দেখানো হয়েছে; এটি মোট সদস্য বা আর্থিক ব্যালেন্স নয়।</p>
</section>
<?php if ($canContent): ?>
<section class="dashboard-insight-card dashboard-announcements" aria-labelledby="announcement-title">
<div class="dashboard-insight-heading"><div><span class="eyebrow">FOUNDATION ANNOUNCEMENTS</span><h2 id="announcement-title">নোটিশ ও ঘোষণা</h2></div><a href="notices.php">সব দেখুন ↗</a></div>
<?php if ($dashboardRecentNotices): ?><ul class="dashboard-announcement-list"><?php foreach ($dashboardRecentNotices as $notice): ?><li><span class="announcement-icon" aria-hidden="true">!</span><div><strong><?= admin_escape((string) $notice['title_bn']) ?></strong><p><?= admin_escape(mb_strimwidth((string) $notice['body_bn'], 0, 150, '…', 'UTF-8')) ?></p><time><?= !empty($notice['published_at']) ? admin_escape(date('d-m-Y', strtotime((string) $notice['published_at']))) : 'প্রকাশিত' ?></time></div></li><?php endforeach; ?></ul><?php else: ?><div class="dashboard-empty-state">এখনো কোনো প্রকাশিত নোটিশ নেই। <a href="notices.php">নতুন নোটিশ তৈরি করুন</a></div><?php endif; ?>
</section>
<?php endif; ?>
<?php if ($canContent): ?>
<section class="dashboard-insight-card dashboard-publications" aria-labelledby="publication-title">
<div class="dashboard-insight-heading"><div><span class="eyebrow">PUBLISHED CONTENT</span><h2 id="publication-title">সাম্প্রতিক প্রকাশনা</h2></div><a href="news.php">সব দেখুন ↗</a></div>
<?php if ($dashboardRecentNews): ?><ul class="dashboard-publication-list"><?php foreach ($dashboardRecentNews as $news): ?><li><span class="publication-mark" aria-hidden="true">▤</span><div><strong><?= admin_escape((string) $news['title_bn']) ?></strong><time><?= !empty($news['published_at']) ? admin_escape(date('d-m-Y', strtotime((string) $news['published_at']))) : 'প্রকাশের তারিখ নেই' ?></time></div><a href="news.php">দেখুন</a></li><?php endforeach; ?></ul><?php else: ?><div class="dashboard-empty-state">প্রকাশিত সংবাদ পাওয়া যায়নি।</div><?php endif; ?>
</section>
<?php endif; ?>
</section>
<section class="section dashboard-section" aria-labelledby="module-heading">
<div class="section-heading"><div><div class="eyebrow">WORK AREAS</div><h2 id="module-heading">প্রশাসনিক বিভাগ</h2><p>কাজের ধরন অনুযায়ী বিভাগগুলো আলাদা করে সাজানো হয়েছে।</p></div>
<div class="module-tools"><label class="sr-only" for="module-search">বিভাগ খুঁজুন</label><input id="module-search" type="search" placeholder="বিভাগ খুঁজুন…" aria-label="প্রশাসনিক বিভাগ খুঁজুন" autocomplete="off"><span class="result-count" id="module-result-count" aria-live="polite">সব বিভাগ</span><button type="button" id="refresh-dashboard" class="refresh-button">রিফ্রেশ</button></div></div>
<div class="module-groups" id="admin-module-links">
<section class="module-group"><div class="group-heading"><span class="group-index">01</span><div><h3>শর্টকাট ও অ্যাকাউন্ট</h3><p>ওয়েবসাইট দেখা এবং নিজের অ্যাকাউন্ট পরিচালনা</p></div></div><div class="links">
<a class="link" href="../index.php"><strong>মূল ওয়েবসাইট</strong><span>পাবলিক হোমপেজ দেখুন</span></a>
<a class="link" href="account.php"><strong>আমার অ্যাকাউন্ট</strong><span>নিজের পাসওয়ার্ড পরিবর্তন করুন</span></a>
<a class="link" href="notifications.php"><strong>নোটিফিকেশন কেন্দ্র</strong><span>অপঠিত প্রশাসনিক বার্তা দেখুন</span></a>
</div></section>
<?php if ($canContent): ?>
<section class="module-group"><div class="group-heading"><span class="group-index">02</span><div><h3>প্রতিষ্ঠান ও জনকল্যাণ</h3><p>সদস্য, স্বেচ্ছাসেবক, সংবাদ ও সামাজিক কার্যক্রম</p></div></div><div class="links">
<a class="link" href="organization.php"><strong>কমিটি ও বিভাগ</strong><span>সাংগঠনিক কাঠামো ও দায়িত্ব পরিচালনা</span></a>
<a class="link" href="members.php"><strong>সদস্য ব্যবস্থাপনা</strong><span>নিবন্ধন, তালিকা ও অনুমোদন</span></a>
<a class="link" href="volunteers.php"><strong>স্বেচ্ছাসেবক ব্যবস্থাপনা</strong><span>নিবন্ধন, তালিকা ও অনুমোদন</span></a>
<?php if ($canContact): ?><a class="link" href="contact-messages.php"><strong>যোগাযোগ বার্তা</strong><span>ওয়েবসাইট থেকে পাওয়া বার্তা দেখুন ও অবস্থা হালনাগাদ করুন</span></a><?php endif; ?>
<a class="link" href="notices.php"><strong>নোটিশ ব্যবস্থাপনা</strong><span>গুরুত্বপূর্ণ ঘোষণা তৈরি ও প্রকাশ করুন</span></a>
<a class="link" href="news.php"><strong>সংবাদ ব্যবস্থাপনা</strong><span>সংবাদ ও প্রেস রিলিজ তৈরি</span></a>
<a class="link" href="activities.php"><strong>কার্যক্রম ব্যবস্থাপনা</strong><span>ইভেন্ট ও সামাজিক কার্যক্রম যুক্ত করুন</span></a>
<a class="link" href="campaigns.php"><strong>তহবিল ও প্রকল্প ব্যবস্থাপনা</strong><span>তহবিল, প্রকল্প, লক্ষ্যমাত্রা ও প্রকাশের অবস্থা পরিচালনা করুন</span></a>
<a class="link" href="pages.php"><strong>পেজ ও কনটেন্ট</strong><span>বাংলা ও ইংরেজি পেজ তৈরি ও সম্পাদনা</span></a>
<a class="link" href="gallery.php"><strong>মিডিয়া গ্যালারি</strong><span>নিরাপদ ছবি আপলোড ও প্রকাশনা</span></a>
</div></section>
<?php endif; ?>
<?php if ($canCommunity): ?>
<section class="module-group"><div class="group-heading"><span class="group-index">02A</span><div><h3>জনকল্যাণ ও স্থানীয় উন্নয়ন</h3><p>কমিউনিটি সহায়তা ও স্থানীয় উন্নয়ন তথ্য</p></div></div><div class="links">
<a class="link" href="community-data.php"><strong>জনকল্যাণ ও স্থানীয় উন্নয়ন</strong><span>ইউনিয়ন, পৌরসভা, পরিবার, সরকারি সহায়তা ও উন্নয়ন সমস্যা পরিচালনা করুন</span></a>
</div></section>
<?php endif; ?>
<?php if ($canFinance): ?>
<section class="module-group"><div class="group-heading"><span class="group-index">03</span><div><h3>অর্থ, অনুদান ও হিসাব</h3><p>পেমেন্ট যাচাই, আর্থিক রেকর্ড এবং প্রতিবেদন</p></div></div><div class="links">
<a class="link" href="donation-payments.php"><strong>পেমেন্ট যাচাই</strong><span>বিকাশ / নগদ জমা যাচাই ও অনুমোদন</span></a>
<a class="link" href="finance.php"><strong>আর্থিক ব্যবস্থাপনা</strong><span>অনুদান, রসিদ ও আয়-ব্যয়ের হিসাব</span></a>
<a class="link" href="finance-report.php"><strong>আর্থিক রিপোর্ট</strong><span>মাসিক ও বার্ষিক রিপোর্ট</span></a>
<a class="link" href="finance-reconciliation.php"><strong>হিসাব মিল</strong><span>আর্থিক লেনদেন ও হিসাবের মিল যাচাই</span></a>
<a class="link" href="finance-adjustments.php"><strong>হিসাব সংশোধন ও অনুমোদন</strong><span>সংশোধনের আবেদন, পর্যালোচনা ও হিসাবের ইতিহাস</span></a>
<?php if ($canAccountManage): ?><a class="link" href="accounts.php"><strong>হিসাবের খাত (Chart of Accounts)</strong><span>সম্পদ, দায়, তহবিল, আয় ও ব্যয়ের খাত পরিচালনা</span></a><?php endif; ?>
<?php if ($canJournalCreate || $canJournalReview): ?><a class="link" href="vouchers.php"><strong>ভাউচার ও জার্নাল</strong><span>Debit/Credit জার্নাল জমা, অনুমোদন ও পোস্টিং</span></a><?php endif; ?>
<?php if ($canTrialBalance): ?><a class="link" href="trial-balance.php"><strong>ট্রায়াল ব্যালেন্স</strong><span>Posted জার্নাল থেকে Debit/Credit যাচাই</span></a><?php endif; ?>
</div></section>
<?php endif; ?>
<?php if ($canWebsiteSettings || $canNavigationManage || $canHomepageBuilder || $canSeoManage): ?>
<section class="module-group"><div class="group-heading"><span class="group-index">03A</span><div><h3>ওয়েবসাইট ও প্রকাশনা নিয়ন্ত্রণ</h3><p>পাবলিক ওয়েবসাইটের পরিচিতি, নেভিগেশন, হোমপেজ ও সার্চ তথ্য পরিচালনা</p></div></div><div class="links">
<?php if ($canWebsiteSettings): ?><a class="link" href="site-settings.php"><strong>ওয়েবসাইট সেটিংস</strong><span>প্রতিষ্ঠানের পরিচিতি ও যোগাযোগের তথ্য নিয়ন্ত্রণ</span></a><?php endif; ?>
<?php if ($canNavigationManage): ?><a class="link" href="site-menu.php"><strong>Header / Footer Menu</strong><span>পাবলিক নেভিগেশনের বাংলা-ইংরেজি লিংক ও ক্রম পরিচালনা</span></a><?php endif; ?>
<?php if ($canHomepageBuilder): ?><a class="link" href="homepage-builder.php"><strong>Homepage Builder</strong><span>অনুমোদন ও প্রকাশনা workflow-সহ হোমপেজ কনটেন্ট পরিচালনা</span></a><?php endif; ?>
<?php if ($canSeoManage): ?><a class="link" href="seo-settings.php"><strong>SEO সেটিংস</strong><span>বাংলা ও ইংরেজি হোমপেজ শিরোনাম ও বিবরণ নিয়ন্ত্রণ</span></a><?php endif; ?>
</div></section>
<?php endif; ?>
<?php if ($canSystemHealth || $canBackupManage): ?>
<section class="module-group"><div class="group-heading"><span class="group-index">04A</span><div><h3>সিস্টেম স্বাস্থ্য ও ব্যাকআপ</h3><p>শুধু অনুমোদিত প্রশাসকের জন্য অপারেশনাল পর্যবেক্ষণ ও রিকভারি প্রমাণ</p></div></div><div class="links">
<?php if ($canSystemHealth): ?><a class="link" href="system-health.php"><strong>সিস্টেম স্বাস্থ্য</strong><span>PHP, ডেটাবেজ, প্রয়োজনীয় টেবিল ও স্টোরেজের read-only অবস্থা</span></a><?php endif; ?>
<?php if ($canBackupManage): ?><a class="link" href="backup-operations.php"><strong>Backup ও Restore</strong><span>ব্যাকআপ ইনভেন্টরি, যাচাইকরণ ও isolated restore-test evidence</span></a><?php endif; ?>
</div></section>
<?php endif; ?>
<?php if ($canAudit || $role === 'super_admin'): ?>
<section class="module-group"><div class="group-heading"><span class="group-index">04</span><div><h3>নিরাপত্তা ও সিস্টেম</h3><p>অ্যাক্সেস, ডেটাবেজ ও প্রশাসনিক কার্যক্রমের নজরদারি</p></div></div><div class="links">
<?php if ($canAudit): ?><a class="link" href="audit-logs.php"><strong>নিরাপত্তা অডিট লগ</strong><span>প্রশাসনিক লগইন ও গুরুত্বপূর্ণ পরিবর্তনের রেকর্ড</span></a><a class="link" href="audit-integrity.php"><strong>অডিট অখণ্ডতা যাচাই</strong><span>অডিট রেকর্ডের ধারাবাহিকতা ও অখণ্ডতা পরীক্ষা</span></a><?php endif; ?>
<?php if ($role === 'super_admin'): ?>
<?php if (admin_role_can($role, 'admin_users.manage')): ?><a class="link" href="personal-accounts.php"><strong>ব্যক্তিগত অ্যাকাউন্ট</strong><span>সাধারণ ব্যবহারকারীর অ্যাকাউন্ট, অবস্থা ও নোটিফিকেশন পরিচালনা</span></a><?php endif; ?>
<a class="link" href="users.php"><strong>অ্যাডমিন অ্যাকাউন্ট</strong><span>অ্যাডমিন অ্যাকাউন্ট ও দায়িত্ব নিয়ন্ত্রণ</span></a>
<a class="link" href="database-update.php"><strong>ডেটাবেজ আপডেট</strong><span>প্রয়োজনীয় টেবিল ও সংস্করণ আপডেট</span></a>
<?php endif; ?>
</div></section>
<?php endif; ?>
</div><div class="empty-filter" id="module-empty" role="status">কোনো বিভাগ পাওয়া যায়নি। অন্য শব্দ দিয়ে খুঁজুন।</div></section>
<div class="note">আপনার নির্ধারিত দায়িত্ব অনুযায়ী প্রশাসনিক বিভাগ ও সারাংশ দেখানো হচ্ছে। প্রয়োজনীয় কোনো বিভাগের অনুমতি না থাকলে Super Admin-এর সঙ্গে যোগাযোগ করুন।</div>
<nav class="mobile-dashboard-dock" aria-label="প্রধান মোবাইল নেভিগেশন">
  <a class="mobile-dock-action is-active" href="dashboard.php" aria-current="page"><span aria-hidden="true">⌂</span><small>ড্যাশবোর্ড</small></a>
  <button type="button" class="mobile-dock-action" data-dock-action="modules"><span aria-hidden="true">▦</span><small>বিভাগ</small></button>
  <button type="button" class="mobile-dock-action" data-dock-action="search"><span aria-hidden="true">⌕</span><small>অনুসন্ধান</small></button>
  <a class="mobile-dock-action" href="account.php"><span aria-hidden="true">◉</span><small>প্রোফাইল</small></a>
</nav>
</main><script>
(function(){
 var search=document.getElementById("module-search");
var list=document.getElementById("admin-module-links");
var count=document.getElementById("module-result-count");
var empty=document.getElementById("module-empty");
var refresh=document.getElementById("refresh-dashboard");
if(!search||!list)return;
var links=Array.prototype.slice.call(list.querySelectorAll(".link"));
var groups=Array.prototype.slice.call(list.querySelectorAll(".module-group"));
function filter(){var q=search.value.trim().toLocaleLowerCase();var shown=0;links.forEach(function(link){var match=!q||link.textContent.toLocaleLowerCase().indexOf(q)!==-1;link.hidden=!match;if(match)shown++;});groups.forEach(function(group){group.hidden=!group.querySelector(".link:not([hidden])");});if(count)count.textContent=q?(shown+"টি বিভাগ পাওয়া গেছে"):(links.length+"টি বিভাগ");if(empty)empty.classList.toggle("show",shown===0);}
search.addEventListener("input",filter);
if(refresh)refresh.addEventListener("click",function(){window.location.reload();});
var dock=document.querySelector(".mobile-dashboard-dock");
if(dock){dock.addEventListener("click",function(event){
 var button=event.target.closest("[data-dock-action]");
 if(!button)return;
 var action=button.getAttribute("data-dock-action");
 if(action==="modules"){var target=document.querySelector(".dashboard-section");if(target)target.scrollIntoView({behavior:"smooth",block:"start"});}
 if(action==="search"){var field=document.getElementById("module-search");var section=document.querySelector(".dashboard-section");if(section)section.scrollIntoView({behavior:"smooth",block:"start"});if(field)window.setTimeout(function(){field.focus();},220);}
 });}
document.addEventListener("keydown",function(event){if(event.key==="/"&&!event.ctrlKey&&!event.metaKey&&!event.altKey&&document.activeElement!==search){event.preventDefault();search.focus();}});
 var dateNode=document.getElementById("dashboard-date");if(dateNode){dateNode.textContent=new Intl.DateTimeFormat("bn-BD",{dateStyle:"full"}).format(new Date());}
filter();
})();
</script></body></html>
