<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/admin_auth.php';
require_once dirname(__DIR__) . '/includes/admin_layout.php';

$user = admin_require_login();
admin_require_permission($user, 'development.progress.view');

header('Cache-Control: private, no-store, max-age=0');
header('Pragma: no-cache');
header('X-Content-Type-Options: nosniff');

/*
 * Evidence-based release register.
 * "verified" means a production smoke/acceptance check is documented.
 * "ci" means an isolated automated runtime/contract test passed; it is not
 * equivalent to production acceptance. Update this register with each release.
 */
$features = [
    ['group' => 'Public Website', 'title' => 'মূল Public Website routes', 'detail' => 'হোমপেজ, যোগাযোগ, যোগদান, অনুদান তথ্য, নীতিমালা ও সাইটম্যাপের HTTP smoke check।', 'status' => 'verified', 'evidence' => 'Production smoke run 50071807727'],
    ['group' => 'Security & Access', 'title' => 'নির্বাচিত নিরাপত্তা ও Admin access checks', 'detail' => 'নির্বাচিত security headers, private GeoIP artifact block এবং unauthenticated Admin redirect পরীক্ষা।', 'status' => 'verified', 'evidence' => 'Production smoke run 50071807727'],
    ['group' => 'Admin System', 'title' => 'Admin authentication boundary', 'detail' => 'Admin login route ও protected route-এর unauthenticated access guard যাচাই।', 'status' => 'verified', 'evidence' => 'Production smoke run 50071807727'],
    ['group' => 'Public Website', 'title' => 'যোগাযোগ ও স্বেচ্ছাসেবক আবেদন workflow', 'detail' => 'Public Contact/Join এবং Contact Messages-এর isolated HTTP/MySQL runtime test সফল; Production end-to-end acceptance আলাদা।', 'status' => 'ci', 'evidence' => 'CI run 50080233481 — Public Contact and Join / Contact Messages jobs'],
    ['group' => 'Members & Volunteers', 'title' => 'সদস্য ও স্বেচ্ছাসেবক runtime', 'detail' => 'Members ও Volunteers-এর authenticated HTTP/MySQL CRUD, role-gate ও transaction-safety runtime test সফল; Production acceptance বাকি।', 'status' => 'ci', 'evidence' => 'CI run 50080233481 — Members and Volunteers runtime job'],
    ['group' => 'Community Data', 'title' => 'Community Data authenticated runtime', 'detail' => 'Community Data-এর role gates, CRUD, history ও private evidence authenticated HTTP/MySQL runtime test সফল; household verification acceptance বাকি।', 'status' => 'ci', 'evidence' => 'CI run 50080233481 — Community Data runtime job'],
    ['group' => 'Analytics', 'title' => 'Visitor Analytics runtime', 'detail' => 'Visitor privacy tracking, report filters, live JSON ও CSV authenticated HTTP/MySQL runtime test সফল; Production data accuracy acceptance বাকি।', 'status' => 'ci', 'evidence' => 'CI run 50080233481 — Visitor Analytics runtime job'],
    ['group' => 'Donation & Finance', 'title' => 'Donation ও Finance runtime', 'detail' => 'Donation submission safeguards এবং Finance payment, adjustment ও voucher workflows-এর isolated HTTP/MySQL test সফল; real gateway settlement readiness প্রমাণিত নয়।', 'status' => 'ci', 'evidence' => 'CI run 50080233481 — Public Donation / Finance runtime jobs'],
    ['group' => 'Admin System', 'title' => 'Admin-এর অন্যান্য ব্যবস্থাপনা মডিউল', 'detail' => 'Admin Core, User Management, Organization, Website Settings, Site Menu, Homepage Builder, SEO, Notices, Contact Messages, Campaigns/Funds, Media Library, Audit Logs ও Notifications-এর নির্বাচিত isolated HTTP/MySQL runtime test সফল; সব role ও সব record-level permission-এর Production acceptance এখনো বাকি।', 'status' => 'ci', 'evidence' => 'CI run 50080233481 — authenticated Admin runtime jobs'],
    ['group' => 'National Location', 'title' => 'National Locality API pagination', 'detail' => 'Pagination ও typed-child filtering-এর পরিবর্তন PR #60-এ আছে; এখনো main branch-এ merge হয়নি।', 'status' => 'review', 'evidence' => 'https://github.com/mssuf/madokmukto/pull/60'],
    ['group' => 'National Location', 'title' => 'পূর্ণ typed hierarchy ও ancestry validation', 'detail' => 'Division থেকে Ward/Village পর্যন্ত প্রতিটি parent-child edge, cycle ও malformed record যাচাই বাকি।', 'status' => 'progress', 'evidence' => 'Red Team locality audit: remediation pending'],
    ['group' => 'National Location', 'title' => 'সরকারি জাতীয় locality dataset reconciliation', 'detail' => 'BGISP/BBS উৎস, geocode, Bangla/English নাম, coverage ও provenance পূর্ণ যাচাই হয়নি।', 'status' => 'pending', 'evidence' => 'জাতীয় ডেটাসেট যাচাই বাকি'],
    ['group' => 'National Location', 'title' => 'Production জাতীয় ডেটাসেট import', 'detail' => 'Import Preview, অনুমোদন, verified backup/restore ও আলাদা অনুমতি ছাড়া কোনো Production import হবে না।', 'status' => 'blocked', 'evidence' => 'Production import সম্পন্ন নয়'],
    ['group' => 'National Location', 'title' => 'Public ও Admin shared locality picker', 'detail' => 'একই ছয়-স্তরের reusable picker ও Admin CRUD integration সম্পূর্ণ নয়।', 'status' => 'progress', 'evidence' => 'Public picker/API integration pending'],
    ['group' => 'Community Data', 'title' => 'Household verification ও field workflow', 'detail' => 'যাচাই, duplicate handling, assignment এবং role-based end-to-end acceptance বাকি।', 'status' => 'progress', 'evidence' => 'Runtime acceptance pending'],
    ['group' => 'Support & Welfare', 'title' => 'Support case, evidence ও issue workflow', 'detail' => 'Record-level evidence access, download authorization, assignment ও audit trail-এর পূর্ণ acceptance বাকি।', 'status' => 'progress', 'evidence' => 'Security/runtime acceptance pending'],
    ['group' => 'Payment Gateway', 'title' => 'Production payment gateway', 'detail' => 'Provider integration, sandbox, signed webhook, replay protection, reconciliation ও refund acceptance নিশ্চিত নয়।', 'status' => 'pending', 'evidence' => 'Production gateway readiness unverified'],
    ['group' => 'Database & Recovery', 'title' => 'Encrypted backup ও isolated restore proof', 'detail' => 'Backup Operations migration replay ও restore-evidence integrity-এর isolated MySQL test সফল; এটি বাস্তব encrypted backup archive-এর সফল restore প্রমাণ করে না। স্বাধীন restore evidence বাকি।', 'status' => 'blocked', 'evidence' => 'CI run 50080233481 — Backup Operations integration; Production restore proof not verified'],
    ['group' => 'Database & Recovery', 'title' => 'Production migration 029–033 verification', 'detail' => 'Migration state ও schema readiness Production-এ নিশ্চিত নয়; কোনো migration চালানো হয়নি।', 'status' => 'blocked', 'evidence' => 'Read-only preflight/approval required'],
    ['group' => 'QA & Performance', 'title' => 'Responsive browser QA', 'detail' => 'Responsive browser QA workflow ধাপটি approved staging URL না থাকায় skipped; mobile/tablet/desktop browser acceptance এখনো হয়নি।', 'status' => 'pending', 'evidence' => 'CI run 50080233481 — responsive QA job; browser test skipped'],
    ['group' => 'QA & Performance', 'title' => 'Performance / PageSpeed score', 'detail' => 'PageSpeed API credential না থাকায় নির্ভরযোগ্য Lighthouse score পাওয়া যায়নি।', 'status' => 'pending', 'evidence' => 'PageSpeed score unavailable'],
];

$statusMeta = [
    'verified' => ['label' => 'Production-এ যাচাইকৃত', 'class' => 'verified'],
    'ci' => ['label' => 'CI পরীক্ষিত · Production বাকি', 'class' => 'ci'],
    'code' => ['label' => 'কোড রয়েছে · QA বাকি', 'class' => 'code'],
    'progress' => ['label' => 'চলমান', 'class' => 'progress'],
    'review' => ['label' => 'Review / Merge বাকি', 'class' => 'review'],
    'pending' => ['label' => 'শুরু / যাচাই বাকি', 'class' => 'pending'],
    'blocked' => ['label' => 'নিরাপত্তা-গেট / বাধা', 'class' => 'blocked'],
];

$counts = [];
foreach ($statusMeta as $key => $meta) {
    $counts[$key] = 0;
}
foreach ($features as $feature) {
    if (isset($counts[$feature['status']])) {
        $counts[$feature['status']]++;
    }
}
$totalFeatures = count($features);
$verifiedCount = $counts['verified'];
$completionPercent = $totalFeatures > 0 ? (int) round(($verifiedCount / $totalFeatures) * 100) : 0;
$groupedFeatures = [];
foreach ($features as $feature) {
    $groupedFeatures[$feature['group']][] = $feature;
}
$lastReviewed = '১৭ ডিসেম্বর ২০২৬';
$baselineCommit = '9424c8373e8dfaa5f7ebb1ea357cbd785266c5c3';

?><!doctype html>
<html lang="bn">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>ওয়েবসাইট উন্নয়ন অগ্রগতি | মাদকমুক্ত ফাউন্ডেশন</title>
<link rel="stylesheet" href="../assets/css/admin-ui.css?v=20261213-admin-shell1">
<style>
.dev-progress-wrap{width:min(1120px,calc(100% - 28px));margin:24px auto 48px}
.dev-progress-intro,.dev-progress-panel,.dev-progress-card{background:#fff;border:1px solid #e1e9df;border-radius:16px;box-shadow:0 8px 28px rgba(25,58,48,.05)}
.dev-progress-intro{padding:clamp(18px,3vw,28px);margin-bottom:18px}
.dev-progress-kicker{font-size:12px;letter-spacing:.08em;font-weight:800;color:#57805f}
.dev-progress-title{font-size:clamp(23px,3vw,31px)!important;margin:5px 0 8px!important}
.dev-progress-muted{margin:0;color:#68796f;line-height:1.75}
.dev-progress-meter{height:13px;border-radius:20px;background:#e9efe7;overflow:hidden;margin:17px 0 8px}
.dev-progress-meter span{display:block;height:100%;width:var(--progress);background:linear-gradient(90deg,#1c6548,#a5c96b);border-radius:20px}
.dev-progress-meta{display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;color:#61766a;font-size:13px}
.dev-progress-stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px;margin:18px 0}
.dev-progress-stat{padding:16px;min-width:0}
.dev-progress-stat strong{display:block;font-size:clamp(23px,3vw,30px);line-height:1.25;color:#1c4937}
.dev-progress-stat span{font-size:13px;color:#68796f}
.dev-progress-panel{padding:clamp(16px,2.5vw,24px);margin:18px 0}
.dev-progress-panel h2{margin:0 0 14px;font-size:20px}
.dev-progress-legend{display:flex;gap:8px;flex-wrap:wrap;margin:10px 0 0}
.dev-progress-badge{display:inline-flex;align-items:center;border-radius:30px;padding:4px 9px;font-size:11px;font-weight:800;line-height:1.5;white-space:normal}
.dev-progress-badge.verified{background:#e7f5eb;color:#17643a}
.dev-progress-badge.ci{background:#e9f1ff;color:#24558e}
.dev-progress-badge.code{background:#edf2f0;color:#455d54}
.dev-progress-badge.progress{background:#fff4dc;color:#81550a}
.dev-progress-badge.review{background:#f0eaff;color:#60439a}
.dev-progress-badge.pending{background:#f0f1f0;color:#59645e}
.dev-progress-badge.blocked{background:#ffebe8;color:#963d32}
.dev-progress-group{margin:22px 0 0}
.dev-progress-group h3{font-size:16px;margin:0 0 10px}
.dev-progress-list{display:grid;gap:9px}
.dev-progress-item{border:1px solid #e6ece5;border-radius:12px;padding:13px;display:grid;grid-template-columns:minmax(0,1fr) auto;gap:12px;align-items:start}
.dev-progress-item h4{margin:0 0 4px;color:#234a38;font-size:15px}
.dev-progress-item p{margin:0;color:#68796f;font-size:13px;line-height:1.65}
.dev-progress-evidence{font-size:12px;color:#718076;margin-top:5px;overflow-wrap:anywhere}
.dev-progress-note{border-left:4px solid #c2d99a;background:#f6f9f2;padding:13px 15px;border-radius:8px;color:#53675b;font-size:13px;line-height:1.75}
.dev-progress-source{font-size:12px;color:#748078;overflow-wrap:anywhere}
@media(max-width:760px){.dev-progress-stats{grid-template-columns:repeat(2,minmax(0,1fr))}.dev-progress-item{grid-template-columns:1fr}.dev-progress-item .dev-progress-badge{justify-self:start}}
@media(max-width:420px){.dev-progress-stats{gap:8px}.dev-progress-stat{padding:12px}}
</style>
</head>
<body class="admin-module-page">
<?php admin_render_header($user, 'ওয়েবসাইট উন্নয়ন অগ্রগতি', 'development-progress'); ?>
<main class="dev-progress-wrap">
<section class="dev-progress-intro" aria-labelledby="dev-progress-title">
<div class="dev-progress-kicker">MADOKMUKTO FOUNDATION · DEVELOPMENT TRACKER</div>
<h1 class="dev-progress-title" id="dev-progress-title">সম্পূর্ণ প্ল্যাটফর্মের উন্নয়ন অগ্রগতি</h1>
<p class="dev-progress-muted">Public Website, Admin System, জাতীয় লোকেশন, সদস্য, জনকল্যাণ, অর্থ ব্যবস্থাপনা, নিরাপত্তা ও Production readiness—সব কাজের যাচাইকৃত অবস্থা এক জায়গায়।</p>
<div class="dev-progress-meter" role="progressbar" aria-label="Production acceptance completion" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= $completionPercent ?>" style="--progress:<?= $completionPercent ?>%"><span></span></div>
<div class="dev-progress-meta"><strong><?= number_format($completionPercent) ?>% Production-এ সম্পন্ন ও যাচাইকৃত</strong><span><?= number_format($verifiedCount) ?> / <?= number_format($totalFeatures) ?>টি কাজ সম্পূর্ণ acceptance পেয়েছে</span></div>
</section>

<section class="dev-progress-stats" aria-label="উন্নয়নের সারাংশ">
<article class="dev-progress-card dev-progress-stat"><strong><?= number_format($verifiedCount) ?></strong><span>Production-এ যাচাইকৃত</span></article>
<article class="dev-progress-card dev-progress-stat"><strong><?= number_format($counts['ci']) ?></strong><span>CI পরীক্ষিত · Production বাকি</span></article>
<article class="dev-progress-card dev-progress-stat"><strong><?= number_format($counts['progress'] + $counts['code'] + $counts['review']) ?></strong><span>কোড / চলমান / Review</span></article>
<article class="dev-progress-card dev-progress-stat"><strong><?= number_format($counts['pending'] + $counts['blocked']) ?></strong><span>বাকি / বাধাগ্রস্ত</span></article>
</section>

<section class="dev-progress-panel">
<h2>অবস্থার অর্থ</h2>
<div class="dev-progress-legend">
<?php foreach ($statusMeta as $meta): ?><span class="dev-progress-badge <?= admin_escape($meta['class']) ?>"><?= admin_escape($meta['label']) ?></span><?php endforeach; ?>
</div>
<p class="dev-progress-source">সর্বশেষ পর্যালোচনা: <?= admin_escape($lastReviewed) ?> · যাচাইকৃত main baseline: <code><?= admin_escape($baselineCommit) ?></code></p>
</section>

<?php foreach ($groupedFeatures as $groupName => $items): ?>
<section class="dev-progress-panel dev-progress-group" aria-labelledby="group-<?= admin_escape(substr(sha1($groupName), 0, 10)) ?>">
<h3 id="group-<?= admin_escape(substr(sha1($groupName), 0, 10)) ?>"><?= admin_escape($groupName) ?></h3>
<div class="dev-progress-list">
<?php foreach ($items as $feature): $meta = $statusMeta[$feature['status']]; ?>
<article class="dev-progress-item">
<div>
<h4><?= admin_escape($feature['title']) ?></h4>
<p><?= admin_escape($feature['detail']) ?></p>
<div class="dev-progress-evidence">প্রমাণ / নোট: <?php if (strpos($feature['evidence'], 'https://') === 0): ?><a href="<?= admin_escape($feature['evidence']) ?>" target="_blank" rel="noopener noreferrer"><?= admin_escape($feature['evidence']) ?></a><?php else: ?><?= admin_escape($feature['evidence']) ?><?php endif; ?></div>
</div>
<span class="dev-progress-badge <?= admin_escape($meta['class']) ?>"><?= admin_escape($meta['label']) ?></span>
</article>
<?php endforeach; ?>
</div>
</section>
<?php endforeach; ?>

<section class="dev-progress-panel">
<h2>অগ্রগতি গণনার নিয়ম</h2>
<p class="dev-progress-note">শতাংশটি মোট <?= number_format($totalFeatures) ?>টি ট্র্যাক করা deliverable-এর মধ্যে Production-এ বাস্তবে পরীক্ষা ও গ্রহণযোগ্যতার প্রমাণ থাকা deliverable-এর অনুপাত। শুধু কোড লেখা বা CI-তে test pass করলেই Production-এ সম্পন্ন ধরা হয় না। CI পরীক্ষিত, Review বাকি, চলমান এবং বাধাগ্রস্ত কাজ আলাদা দেখানো হয়েছে। এই রেজিস্টার প্রতিটি যাচাইকৃত release-এর পর প্রমাণ দেখে হালনাগাদ করতে হবে; এটি live GitHub/HostNin API feed নয়।</p>
<p class="dev-progress-source">Production smoke evidence: <a href="https://github.com/mssuf/madokmukto/actions/runs/50071807727" target="_blank" rel="noopener noreferrer">GitHub Actions run 50071807727</a> · সর্বশেষ CI evidence: <a href="https://github.com/mssuf/madokmukto/actions/runs/50080233481" target="_blank" rel="noopener noreferrer">run 50080233481</a> · Database preflight contracts: <a href="https://github.com/mssuf/madokmukto/actions/runs/50080233460" target="_blank" rel="noopener noreferrer">run 50080233460</a> · Locality review: <a href="https://github.com/mssuf/madokmukto/pull/60" target="_blank" rel="noopener noreferrer">PR #60</a>.</p>
</section>
</main>
</body>
</html>
