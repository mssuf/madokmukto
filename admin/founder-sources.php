<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/admin_auth.php';
require_once dirname(__DIR__) . '/includes/admin_layout.php';

$user = admin_require_login();
$role = (string) $user['role'];
$canManage = admin_role_can($role, 'founder.sources.manage');
$canReview = admin_role_can($role, 'founder.sources.review');
if (!$canManage && !$canReview) {
    admin_require_permission($user, 'founder.sources.review');
}
$pdo = admin_pdo();
$error = '';
$success = '';
$schemaReady = false;

try {
    $check = $pdo->prepare("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name IN ('founder_sources','founder_source_items')");
    $check->execute();
    $schemaReady = (int) $check->fetchColumn() === 2;
} catch (Throwable $exception) {
    error_log('Founder source schema check failed: ' . $exception->getMessage());
}

function founder_source_valid_https_url(string $value): bool
{
    if ($value === '' || strlen($value) > 1000 || filter_var($value, FILTER_VALIDATE_URL) === false) return false;
    $parts = parse_url($value);
    if (!is_array($parts) || strtolower((string) ($parts['scheme'] ?? '')) !== 'https'
        || empty($parts['host']) || isset($parts['user']) || isset($parts['pass'])) return false;
    $host = strtolower((string) $parts['host']);
    if ($host === 'localhost' || strpos($host, '.') === false || filter_var($host, FILTER_VALIDATE_IP)) return false;
    return true;
}

function founder_source_normalize_url(string $value): string
{
    $parts = parse_url($value);
    if (!is_array($parts) || empty($parts['host'])) return $value;
    $host = strtolower((string) $parts['host']);
    $path = isset($parts['path']) && $parts['path'] !== '' ? (string) $parts['path'] : '/';
    if ($path !== '/') $path = rtrim($path, '/');
    $query = '';
    if (isset($parts['query']) && $parts['query'] !== '') {
        parse_str((string) $parts['query'], $queryParts);
        if (is_array($queryParts)) {
            ksort($queryParts, SORT_STRING);
            $query = http_build_query($queryParts, '', '&', PHP_QUERY_RFC3986);
        }
    }
    $port = isset($parts['port']) && (int) $parts['port'] !== 443 ? ':' . (int) $parts['port'] : '';
    return 'https://' . $host . $port . $path . ($query !== '' ? '?' . $query : '');
}

function founder_source_hash(string $title, string $summary): string
{
    $text = trim(preg_replace('/\s+/u', ' ', $title . ' ' . $summary));
    return hash('sha256', strtolower($text));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!admin_verify_csrf()) {
        $error = 'সেশন যাচাই হয়নি। পেজ রিফ্রেশ করে আবার চেষ্টা করুন।';
    } elseif (!$schemaReady) {
        $error = 'Founder Knowledge Hub-এর ডেটাবেজ migration 034 এখনো প্রয়োগ করা হয়নি।';
    } else {
        $action = (string) ($_POST['action'] ?? '');
        try {
            $pdo->beginTransaction();
            if (in_array($action, ['source_add','source_update','source_verify','source_disable','source_remove'], true)) {
                if (!$canManage) throw new RuntimeException('আপনার Source Management অনুমতি নেই।');
                $sourceId = (int) ($_POST['source_id'] ?? 0);
                if ($action === 'source_add' || $action === 'source_update') {
                    $scope = (string) ($_POST['entity_scope'] ?? 'foundation');
                    $type = (string) ($_POST['source_type'] ?? 'official_website');
                    $method = (string) ($_POST['access_method'] ?? 'manual');
                    $label = trim((string) ($_POST['label'] ?? ''));
                    $url = trim((string) ($_POST['source_url'] ?? ''));
                    $feed = trim((string) ($_POST['feed_url'] ?? ''));
                    $note = trim((string) ($_POST['authorization_note'] ?? ''));
                    if (!in_array($scope, ['foundation','founder','news_and_documents'], true)
                        || !in_array($type, ['official_website','rss_feed','official_social_account','news','public_document'], true)
                        || !in_array($method, ['manual','rss','official_api'], true)
                        || $label === '' || strlen($label) > 180 || !founder_source_valid_https_url($url)
                        || ($feed !== '' && !founder_source_valid_https_url($feed))
                        || ($method === 'rss' && $feed === '')
                        || strlen($note) > 500) {
                        throw new RuntimeException('তথ্য সঠিক নয়। HTTPS URL, উৎসের ধরন ও প্রয়োজনীয় তথ্য যাচাই করুন।');
                    }
                    $url = founder_source_normalize_url($url);
                    if ($feed !== '') $feed = founder_source_normalize_url($feed);
                    if ($action === 'source_add') {
                        $stmt = $pdo->prepare("INSERT INTO founder_sources (entity_scope,source_type,access_method,label,source_url,feed_url,authorization_note,created_by) VALUES (:scope,:type,:method,:label,:url,:feed,:note,:admin)");
                        $stmt->execute(['scope'=>$scope,'type'=>$type,'method'=>$method,'label'=>$label,'url'=>$url,'feed'=>$feed !== '' ? $feed : null,'note'=>$note !== '' ? $note : null,'admin'=>(int)$user['id']]);
                        $sourceId = (int) $pdo->lastInsertId();
                        admin_audit_required($pdo, (int)$user['id'], 'founder_source_added', 'founder_source', $sourceId);
                        $success = 'উৎসটি যোগ হয়েছে। যাচাই না হওয়া পর্যন্ত এটি সংগ্রহের জন্য সক্রিয় হবে না।';
                    } else {
                        if ($sourceId < 1) throw new RuntimeException('উৎস নির্বাচন সঠিক নয়।');
                        $sourceLock = $pdo->prepare("SELECT id FROM founder_sources WHERE id=:id AND status <> 'removed' FOR UPDATE");
                        $sourceLock->execute(['id'=>$sourceId]);
                        if (!$sourceLock->fetchColumn()) {
                            throw new RuntimeException('উৎসটি পাওয়া যায়নি অথবা ইতিমধ্যে সরানো হয়েছে।');
                        }
                        $stmt = $pdo->prepare("UPDATE founder_sources SET entity_scope=:scope,source_type=:type,access_method=:method,label=:label,source_url=:url,feed_url=:feed,authorization_note=:note,verification_status='pending',verified_by=NULL,verified_at=NULL,updated_by=:admin WHERE id=:id AND status <> 'removed'");
                        $stmt->execute(['scope'=>$scope,'type'=>$type,'method'=>$method,'label'=>$label,'url'=>$url,'feed'=>$feed !== '' ? $feed : null,'note'=>$note !== '' ? $note : null,'admin'=>(int)$user['id'],'id'=>$sourceId]);
                        admin_audit_required($pdo, (int)$user['id'], 'founder_source_updated', 'founder_source', $sourceId);
                        $success = 'উৎসের তথ্য আপডেট হয়েছে; পুনরায় যাচাই প্রয়োজন।';
                    }
                } else {
                    if ($sourceId < 1) throw new RuntimeException('উৎস নির্বাচন সঠিক নয়।');
                    $existingSource = $pdo->prepare("SELECT id FROM founder_sources WHERE id=:id AND status <> 'removed' FOR UPDATE");
                    $existingSource->execute(['id'=>$sourceId]);
                    if (!$existingSource->fetchColumn()) {
                        throw new RuntimeException('উৎসটি পাওয়া যায়নি অথবা ইতিমধ্যে সরানো হয়েছে।');
                    }
                    if ($action === 'source_verify') {
                        $note = trim((string) ($_POST['authorization_note'] ?? ''));
                        if ($note === '' || strlen($note) > 500) throw new RuntimeException('উৎসের মালিকানা/অনুমোদন যাচাইয়ের নোট ১–৫০০ অক্ষরের মধ্যে আবশ্যক।');
                        $stmt = $pdo->prepare("UPDATE founder_sources SET verification_status='verified',status='active',authorization_note=:note,verified_by=:verified_by,verified_at=NOW(),updated_by=:updated_by WHERE id=:id AND status <> 'removed'");
                        $stmt->execute(['note'=>$note,'verified_by'=>(int)$user['id'],'updated_by'=>(int)$user['id'],'id'=>$sourceId]);
                        admin_audit_required($pdo, (int)$user['id'], 'founder_source_verified', 'founder_source', $sourceId);
                        $success = 'উৎসটি যাচাইকৃত হিসেবে চিহ্নিত হয়েছে।';
                    } elseif ($action === 'source_disable') {
                        $stmt = $pdo->prepare("UPDATE founder_sources SET status='disabled',updated_by=:admin WHERE id=:id AND status <> 'removed'");
                        $stmt->execute(['admin'=>(int)$user['id'],'id'=>$sourceId]);
                        admin_audit_required($pdo, (int)$user['id'], 'founder_source_disabled', 'founder_source', $sourceId);
                        $success = 'উৎসটি নিষ্ক্রিয় করা হয়েছে।';
                    } else {
                        $stmt = $pdo->prepare("UPDATE founder_sources SET status='removed',updated_by=:admin WHERE id=:id AND status <> 'removed'");
                        $stmt->execute(['admin'=>(int)$user['id'],'id'=>$sourceId]);
                        admin_audit_required($pdo, (int)$user['id'], 'founder_source_removed', 'founder_source', $sourceId);
                        $success = 'উৎসটি soft-remove করা হয়েছে; ইতিহাস সংরক্ষিত আছে।';
                    }
                }
            } elseif (in_array($action, ['item_add','item_approve','item_reject','item_correct','item_remove'], true)) {
                if (!$canReview) throw new RuntimeException('আপনার Editorial Review অনুমতি নেই।');
                $itemId = (int) ($_POST['item_id'] ?? 0);
                if ($action === 'item_add' || $action === 'item_correct') {
                    $sourceId = (int) ($_POST['source_id'] ?? 0);
                    $title = trim((string) ($_POST['title'] ?? ''));
                    $summary = trim((string) ($_POST['summary'] ?? ''));
                    $url = trim((string) ($_POST['canonical_url'] ?? ''));
                    $language = (string) ($_POST['language_code'] ?? 'bn');
                    $author = trim((string) ($_POST['author_label'] ?? ''));
                    $notes = trim((string) ($_POST['review_notes'] ?? ''));
                    if ($title === '' || strlen($title) > 250 || $summary === '' || strlen($summary) > 12000
                        || !founder_source_valid_https_url($url) || !in_array($language, ['bn','en','other'], true)
                        || strlen($author) > 180) throw new RuntimeException('তথ্য, সারাংশ বা HTTPS source URL সঠিক নয়।');
                    $url = founder_source_normalize_url($url);
                    $sourceCheck = $pdo->prepare("SELECT id FROM founder_sources WHERE id=:id AND status='active' AND verification_status='verified' FOR UPDATE");
                    $sourceCheck->execute(['id'=>$sourceId]);
                    if (!$sourceCheck->fetchColumn()) throw new RuntimeException('শুধু সক্রিয় ও যাচাইকৃত উৎসের তথ্য review queue-তে যোগ করা যাবে।');
                    $hash = founder_source_hash($title, $summary);
                    if ($action === 'item_add') {
                        $stmt = $pdo->prepare("INSERT INTO founder_source_items (source_id,title,summary,canonical_url,normalized_hash,language_code,author_label,collected_at,review_status,created_by) VALUES (:source,:title,:summary,:url,:hash,:language,:author,NOW(),'pending',:admin)");
                        $stmt->execute(['source'=>$sourceId,'title'=>$title,'summary'=>$summary,'url'=>$url,'hash'=>$hash,'language'=>$language,'author'=>$author !== '' ? $author : null,'admin'=>(int)$user['id']]);
                        $itemId = (int) $pdo->lastInsertId();
                        admin_audit_required($pdo, (int)$user['id'], 'founder_item_submitted_for_review', 'founder_source_item', $itemId);
                        $success = 'তথ্যটি পর্যালোচনা তালিকায় যোগ হয়েছে; প্রকাশ করা হয়নি।';
                    } else {
                        if ($itemId < 1) throw new RuntimeException('তথ্য নির্বাচন সঠিক নয়।');
                        $itemLock = $pdo->prepare("SELECT review_status FROM founder_source_items WHERE id=:id FOR UPDATE");
                        $itemLock->execute(['id'=>$itemId]);
                        $currentItemStatus = $itemLock->fetchColumn();
                        if ($currentItemStatus === false || $currentItemStatus === 'removed') {
                            throw new RuntimeException('তথ্যটি পাওয়া যায়নি অথবা ইতিমধ্যে সরানো হয়েছে।');
                        }
                        $stmt = $pdo->prepare("UPDATE founder_source_items SET source_id=:source,title=:title,summary=:summary,canonical_url=:url,normalized_hash=:hash,language_code=:language,author_label=:author,review_status='corrected',review_notes=:notes,reviewed_by=:admin,reviewed_at=NOW() WHERE id=:id AND review_status <> 'removed'");
                        $stmt->execute(['source'=>$sourceId,'title'=>$title,'summary'=>$summary,'url'=>$url,'hash'=>$hash,'language'=>$language,'author'=>$author !== '' ? $author : null,'notes'=>$notes !== '' ? $notes : null,'admin'=>(int)$user['id'],'id'=>$itemId]);
                        admin_audit_required($pdo, (int)$user['id'], 'founder_item_corrected', 'founder_source_item', $itemId);
                        $success = 'তথ্য সংশোধন করা হয়েছে; স্বয়ংক্রিয়ভাবে প্রকাশ করা হয়নি।';
                    }
                } else {
                    if ($itemId < 1) throw new RuntimeException('তথ্য নির্বাচন সঠিক নয়।');
                    $existingItem = $pdo->prepare("SELECT review_status FROM founder_source_items WHERE id=:id FOR UPDATE");
                    $existingItem->execute(['id'=>$itemId]);
                    $existingStatus = $existingItem->fetchColumn();
                    if ($existingStatus === false || $existingStatus === 'removed') {
                        throw new RuntimeException('তথ্যটি পাওয়া যায়নি অথবা ইতিমধ্যে সরানো হয়েছে।');
                    }
                    $notes = trim((string) ($_POST['review_notes'] ?? ''));
                    if ($action === 'item_approve' || $action === 'item_reject') {
                        if (!in_array($existingStatus, ['pending','corrected'], true)) {
                            throw new RuntimeException('শুধু pending অথবা সংশোধিত তথ্য অনুমোদন/প্রত্যাখ্যান করা যাবে।');
                        }
                        $status = $action === 'item_approve' ? 'approved' : 'rejected';
                    } else {
                        $status = 'removed';
                    }
                    $stmt = $pdo->prepare("UPDATE founder_source_items SET review_status=:status,review_notes=:notes,reviewed_by=:admin,reviewed_at=NOW() WHERE id=:id");
                    $stmt->execute(['status'=>$status,'notes'=>$notes !== '' ? $notes : null,'admin'=>(int)$user['id'],'id'=>$itemId]);
                    admin_audit_required($pdo, (int)$user['id'], 'founder_item_' . $status, 'founder_source_item', $itemId);
                    $success = $status === 'approved' ? 'তথ্যটি সম্পাদকীয়ভাবে অনুমোদিত হয়েছে; পাবলিক সাইটে স্বয়ংক্রিয় প্রকাশ হয়নি।' : ($status === 'rejected' ? 'তথ্যটি প্রত্যাখ্যান করা হয়েছে।' : 'তথ্যটি takedown/removed হিসেবে চিহ্নিত হয়েছে।');
                }
            } else {
                throw new RuntimeException('অনুরোধটি সমর্থিত নয়।');
            }
            $pdo->commit();
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('Founder source management failed: ' . $exception->getMessage());
            $error = $exception instanceof PDOException ? 'তথ্য সংরক্ষণ হয়নি। URL/hash duplicate হতে পারে অথবা schema constraint বাধা দিয়েছে।' : $exception->getMessage();
        }
    }
}

$sources = [];
$verifiedSources = [];
$items = [];
$sourceTotal = 0;
$itemTotal = 0;
$sourcePage = max(1, (int) ($_GET['source_page'] ?? 1));
$itemPage = max(1, (int) ($_GET['item_page'] ?? 1));
$pageSize = 50;
$search = trim((string) ($_GET['q'] ?? ''));
if (strlen($search) > 100) $search = substr($search, 0, 100);
$sourceStatus = (string) ($_GET['source_status'] ?? '');
if (!in_array($sourceStatus, ['active','disabled','removed'], true)) $sourceStatus = '';
$reviewStatus = (string) ($_GET['review_status'] ?? '');
if (!in_array($reviewStatus, ['pending','approved','rejected','corrected','removed'], true)) $reviewStatus = '';
function founder_source_page_url(string $key, int $page): string
{
    $query = $_GET;
    $query[$key] = $page;
    return '?' . http_build_query($query);
}
if ($schemaReady) {
    try {
        $sourceWhere = [];
        $sourceParams = [];
        if ($search !== '') {
            $sourceWhere[] = '(s.label LIKE :source_label_q OR s.source_url LIKE :source_url_q OR s.authorization_note LIKE :source_note_q)';
            $needle = '%' . $search . '%';
            $sourceParams['source_label_q'] = $needle;
            $sourceParams['source_url_q'] = $needle;
            $sourceParams['source_note_q'] = $needle;
        }
        if ($sourceStatus !== '') {
            $sourceWhere[] = 's.status = :source_status';
            $sourceParams['source_status'] = $sourceStatus;
        }
        $sourceSqlWhere = $sourceWhere ? ' WHERE ' . implode(' AND ', $sourceWhere) : '';
        $countSources = $pdo->prepare('SELECT COUNT(*) FROM founder_sources s' . $sourceSqlWhere);
        $countSources->execute($sourceParams);
        $sourceTotal = (int) $countSources->fetchColumn();
        $sourcePages = max(1, (int) ceil($sourceTotal / $pageSize));
        $sourcePage = min($sourcePage, $sourcePages);
        $sourceQuery = $pdo->prepare("SELECT s.*, a.name AS verifier_name FROM founder_sources s LEFT JOIN admin_users a ON a.id=s.verified_by" . $sourceSqlWhere . " ORDER BY s.created_at DESC LIMIT :page_limit OFFSET :page_offset");
        foreach ($sourceParams as $key => $value) $sourceQuery->bindValue(':' . $key, $value, PDO::PARAM_STR);
        $sourceQuery->bindValue(':page_limit', $pageSize, PDO::PARAM_INT);
        $sourceQuery->bindValue(':page_offset', ($sourcePage - 1) * $pageSize, PDO::PARAM_INT);
        $sourceQuery->execute();
        $sources = $sourceQuery->fetchAll(PDO::FETCH_ASSOC);

        // Keep verified-source selectors independent from list search, filters and pagination.
        $verifiedSourceQuery = $pdo->prepare("SELECT id,label FROM founder_sources WHERE status='active' AND verification_status='verified' ORDER BY label ASC, id ASC");
        $verifiedSourceQuery->execute();
        $verifiedSources = $verifiedSourceQuery->fetchAll(PDO::FETCH_ASSOC);

        $itemWhere = [];
        $itemParams = [];
        if ($search !== '') {
            $itemWhere[] = '(i.title LIKE :item_title_q OR i.summary LIKE :item_summary_q OR i.canonical_url LIKE :item_url_q)';
            $needle = '%' . $search . '%';
            $itemParams['item_title_q'] = $needle;
            $itemParams['item_summary_q'] = $needle;
            $itemParams['item_url_q'] = $needle;
        }
        if ($reviewStatus !== '') {
            $itemWhere[] = 'i.review_status = :review_status';
            $itemParams['review_status'] = $reviewStatus;
        }
        $itemSqlWhere = $itemWhere ? ' WHERE ' . implode(' AND ', $itemWhere) : '';
        $countItems = $pdo->prepare('SELECT COUNT(*) FROM founder_source_items i' . $itemSqlWhere);
        $countItems->execute($itemParams);
        $itemTotal = (int) $countItems->fetchColumn();
        $itemPages = max(1, (int) ceil($itemTotal / $pageSize));
        $itemPage = min($itemPage, $itemPages);
        $itemQuery = $pdo->prepare("SELECT i.*, s.label AS source_label FROM founder_source_items i LEFT JOIN founder_sources s ON s.id=i.source_id" . $itemSqlWhere . " ORDER BY CASE i.review_status WHEN 'pending' THEN 0 ELSE 1 END, i.collected_at DESC LIMIT :page_limit OFFSET :page_offset");
        foreach ($itemParams as $key => $value) $itemQuery->bindValue(':' . $key, $value, PDO::PARAM_STR);
        $itemQuery->bindValue(':page_limit', $pageSize, PDO::PARAM_INT);
        $itemQuery->bindValue(':page_offset', ($itemPage - 1) * $pageSize, PDO::PARAM_INT);
        $itemQuery->execute();
        $items = $itemQuery->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $exception) {
        error_log('Founder source list load failed: ' . $exception->getMessage());
        $error = 'উৎস বা review তালিকা পড়া যায়নি। Migration 034 ও database schema পরীক্ষা করুন।';
    }
}
?>
<!doctype html>
<html lang="bn">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>প্রতিষ্ঠাতা তথ্যের উৎস | মাদকমুক্ত ফাউন্ডেশন</title>
<link rel="stylesheet" href="../assets/css/admin-ui.css?v=20261213-admin-shell1">
<link rel="stylesheet" href="../assets/css/admin-design-system.css?v=20261214-brand2">
<style>
.fh-page{padding:28px 0 56px}.fh-intro{margin-bottom:22px}.fh-intro h1{margin:5px 0 8px}.fh-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(270px,1fr));gap:16px}.fh-card{background:#fff;border:1px solid #dfe8e1;border-radius:15px;padding:18px;min-width:0}.fh-card h2{font-size:18px;margin:0 0 12px}.fh-form{display:grid;gap:10px}.fh-form label{display:grid;gap:5px;font-weight:650;font-size:13px}.fh-form input,.fh-form select,.fh-form textarea{width:100%;padding:10px;border:1px solid #ccd8cf;border-radius:9px;font:inherit;background:#fff}.fh-form textarea{min-height:90px;resize:vertical}.fh-btn{border:0;border-radius:9px;background:#145b40;color:#fff;padding:10px 14px;font:inherit;font-weight:700;cursor:pointer}.fh-btn.alt{background:#eaf1eb;color:#204b38}.fh-btn.warn{background:#fff1dd;color:#754b13}.fh-table-wrap{overflow:auto}.fh-table{width:100%;border-collapse:collapse;min-width:760px}.fh-table th,.fh-table td{padding:10px;border-bottom:1px solid #e7ede8;text-align:left;vertical-align:top;font-size:13px}.fh-table th{background:#f4f7f4}.fh-status{display:inline-block;padding:3px 8px;border-radius:20px;background:#edf2ed;font-size:12px}.fh-actions{display:flex;flex-wrap:wrap;gap:6px}.fh-alert{padding:12px 14px;border-radius:10px;margin:14px 0;background:#eaf5ec;color:#205b32}.fh-alert.error{background:#fff0ec;color:#943d2a}.fh-note{color:#617168;font-size:13px;line-height:1.6}.fh-inline{display:inline}.fh-inline input[type=text]{max-width:260px}.fh-kicker{font-size:11px;letter-spacing:.1em;font-weight:800;color:#55715f}
@media(max-width:640px){.fh-page{padding-top:18px}.fh-card{padding:14px}}
</style>
</head>
<body class="admin-module-page">
<?php admin_render_header($user, 'প্রতিষ্ঠাতা তথ্যের উৎস', 'founder-sources'); ?>
<main id="admin-main-content" class="wrap fh-page" tabindex="-1">
<section class="fh-intro"><span class="fh-kicker">FOUNDER KNOWLEDGE HUB</span><h1>প্রতিষ্ঠাতা ও ফাউন্ডেশনের তথ্যের উৎস</h1><p class="fh-note">অনুমোদিত public source নিবন্ধন, যাচাই এবং সম্পাদকীয় review নিয়ন্ত্রণ করুন। এখানে কোনো তথ্য স্বয়ংক্রিয়ভাবে প্রকাশিত হয় না।</p></section>
<?php if ($error !== ''): ?><div class="fh-alert error" role="alert"><?= admin_escape($error) ?></div><?php endif; ?>
<?php if ($success !== ''): ?><div class="fh-alert" role="status"><?= admin_escape($success) ?></div><?php endif; ?>
<?php if (!$schemaReady): ?>
<div class="fh-card"><h2>ডেটাবেজ প্রস্তুত নয়</h2><p class="fh-note">Migration 034 এখনো এই ডেটাবেজে প্রয়োগ করা হয়নি। এই পেজ কোনো schema বা production data পরিবর্তন করবে না। নিরাপদ backup ও অনুমোদনসহ আলাদা migration প্রক্রিয়া প্রয়োজন।</p></div>
<?php else: ?>
<div class="fh-grid">
<?php if ($canManage): ?>
<section class="fh-card"><h2>নতুন উৎস যোগ করুন</h2><form method="post" class="fh-form">
<input type="hidden" name="csrf" value="<?= admin_escape(admin_csrf_token()) ?>"><input type="hidden" name="action" value="source_add">
<label>কোন পরিচয়ের উৎস<select name="entity_scope"><option value="foundation">ফাউন্ডেশন</option><option value="founder">প্রতিষ্ঠাতা</option><option value="news_and_documents">সংবাদ ও নথি</option></select></label>
<label>উৎসের ধরন<select name="source_type"><option value="official_website">Official website</option><option value="rss_feed">RSS feed</option><option value="official_social_account">Official social account</option><option value="news">News</option><option value="public_document">Public document</option></select></label>
<label>Access method<select name="access_method"><option value="manual">Manual review only</option><option value="rss">RSS (authorization required)</option><option value="official_api">Official API (credentials required)</option></select></label>
<label>উৎসের নাম<input name="label" maxlength="180" required></label>
<label>মূল public URL<input name="source_url" type="url" maxlength="1000" placeholder="https://" required></label>
<label>Feed URL (RSS হলে আবশ্যক)<input name="feed_url" type="url" maxlength="1000" placeholder="https://"></label>
<label>অনুমোদন/মালিকানা যাচাই নোট<textarea name="authorization_note" maxlength="500"></textarea></label>
<button class="fh-btn" type="submit">উৎস সংরক্ষণ</button></form></section>
<?php endif; ?>
<?php if ($canReview): ?>
<section class="fh-card"><h2>ম্যানুয়াল তথ্য Review Queue-তে দিন</h2><p class="fh-note">এটি সংগ্রহ নয়; যাচাইকৃত উৎস থেকে সম্পাদক কর্তৃক সরবরাহ করা সারাংশ। মূল URL অবশ্যই HTTPS হতে হবে।</p><form method="post" class="fh-form">
<input type="hidden" name="csrf" value="<?= admin_escape(admin_csrf_token()) ?>"><input type="hidden" name="action" value="item_add">
<label>যাচাইকৃত উৎস<select name="source_id" required><option value="">উৎস নির্বাচন করুন</option><?php foreach ($verifiedSources as $source): ?><option value="<?= (int)$source['id'] ?>"><?= admin_escape((string)$source['label']) ?></option><?php endforeach; ?></select></label>
<label>শিরোনাম<input name="title" maxlength="250" required></label>
<label>সংক্ষিপ্ত তথ্য/সারাংশ<textarea name="summary" maxlength="12000" required></textarea></label>
<label>মূল প্রকাশ্য URL<input name="canonical_url" type="url" maxlength="1000" placeholder="https://" required></label>
<label>ভাষা<select name="language_code"><option value="bn">বাংলা</option><option value="en">English</option><option value="other">Other</option></select></label>
<label>লেখক/প্রকাশক (ঐচ্ছিক)<input name="author_label" maxlength="180"></label>
<button class="fh-btn" type="submit">Review Queue-তে যোগ করুন</button></form></section>
<?php endif; ?>
</div>
<section class="fh-card" style="margin-top:18px"><h2>তালিকা খুঁজুন ও ফিল্টার করুন</h2><form method="get" class="fh-form" style="grid-template-columns:repeat(auto-fit,minmax(170px,1fr));align-items:end"><label>নাম, শিরোনাম, URL বা সারাংশ<input type="search" name="q" maxlength="100" value="<?= admin_escape($search) ?>" placeholder="খুঁজুন..."></label><label>উৎসের অবস্থা<select name="source_status"><option value="">সব উৎস</option><?php foreach (['active'=>'সক্রিয়','disabled'=>'নিষ্ক্রিয়','removed'=>'সরানো'] as $value=>$label): ?><option value="<?= admin_escape($value) ?>"<?= $sourceStatus===$value?' selected':'' ?>><?= admin_escape($label) ?></option><?php endforeach; ?></select></label><label>Review অবস্থা<select name="review_status"><option value="">সব Review</option><?php foreach (['pending'=>'অপেক্ষমাণ','approved'=>'অনুমোদিত','corrected'=>'সংশোধিত','rejected'=>'প্রত্যাখ্যাত','removed'=>'Takedown'] as $value=>$label): ?><option value="<?= admin_escape($value) ?>"<?= $reviewStatus===$value?' selected':'' ?>><?= admin_escape($label) ?></option><?php endforeach; ?></select></label><button class="fh-btn" type="submit">ফিল্টার প্রয়োগ</button><a class="fh-btn alt" href="founder-sources.php">ফিল্টার মুছুন</a></form></section>
<section class="fh-card" style="margin-top:18px"><h2>নিবন্ধিত উৎস <small>(মোট <?= (int)$sourceTotal ?>)</small></h2><div class="fh-table-wrap"><table class="fh-table"><thead><tr><th>উৎস</th><th>Scope / Type</th><th>Verification</th><th>Status</th><th>Actions</th></tr></thead><tbody>
<?php foreach ($sources as $source): ?><tr><td><strong><?= admin_escape((string)$source['label']) ?></strong><br><a href="<?= admin_escape((string)$source['source_url']) ?>" target="_blank" rel="noopener noreferrer"><?= admin_escape((string)$source['source_url']) ?></a><br><small><?= admin_escape((string)($source['authorization_note'] ?? '')) ?></small></td><td><?= admin_escape((string)$source['entity_scope']) ?><br><?= admin_escape((string)$source['source_type']) ?><br><?= admin_escape((string)$source['access_method']) ?></td><td><span class="fh-status"><?= admin_escape((string)$source['verification_status']) ?></span><br><small><?= admin_escape((string)($source['verifier_name'] ?? '')) ?></small></td><td><?= admin_escape((string)$source['status']) ?></td><td><div class="fh-actions">
<?php if ($canManage && $source['status'] !== 'removed'): ?>
<details><summary>সম্পাদনা</summary><form method="post" class="fh-form"><input type="hidden" name="csrf" value="<?= admin_escape(admin_csrf_token()) ?>"><input type="hidden" name="source_id" value="<?= (int)$source['id'] ?>"><input type="hidden" name="action" value="source_update">
<label>নাম<input name="label" maxlength="180" value="<?= admin_escape((string)$source['label']) ?>" required></label>
<label>মূল URL<input name="source_url" type="url" maxlength="1000" value="<?= admin_escape((string)$source['source_url']) ?>" required></label>
<label>Feed URL<input name="feed_url" type="url" maxlength="1000" value="<?= admin_escape((string)($source['feed_url'] ?? '')) ?>"></label>
<label>অনুমোদন নোট<textarea name="authorization_note" maxlength="500"><?= admin_escape((string)($source['authorization_note'] ?? '')) ?></textarea></label>
<label>Scope<select name="entity_scope"><option value="foundation"<?= $source['entity_scope']==='foundation'?' selected':'' ?>>Foundation</option><option value="founder"<?= $source['entity_scope']==='founder'?' selected':'' ?>>Founder</option><option value="news_and_documents"<?= $source['entity_scope']==='news_and_documents'?' selected':'' ?>>News & documents</option></select></label><label>Type<select name="source_type"><?php foreach (['official_website','rss_feed','official_social_account','news','public_document'] as $typeOption): ?><option value="<?= admin_escape($typeOption) ?>"<?= $source['source_type']===$typeOption?' selected':'' ?>><?= admin_escape($typeOption) ?></option><?php endforeach; ?></select></label><label>Access<select name="access_method"><?php foreach (['manual','rss','official_api'] as $methodOption): ?><option value="<?= admin_escape($methodOption) ?>"<?= $source['access_method']===$methodOption?' selected':'' ?>><?= admin_escape($methodOption) ?></option><?php endforeach; ?></select></label>
<button class="fh-btn alt" type="submit">Update source</button></form></details>
<form method="post" class="fh-inline"><input type="hidden" name="csrf" value="<?= admin_escape(admin_csrf_token()) ?>"><input type="hidden" name="source_id" value="<?= (int)$source['id'] ?>"><input type="hidden" name="action" value="source_verify"><label class="fh-inline">যাচাইয়ের নোট <input type="text" name="authorization_note" maxlength="500" value="<?= admin_escape((string)($source['authorization_note'] ?? '')) ?>" required></label><button class="fh-btn" type="submit">Verify</button></form>
<form method="post" class="fh-inline"><input type="hidden" name="csrf" value="<?= admin_escape(admin_csrf_token()) ?>"><input type="hidden" name="source_id" value="<?= (int)$source['id'] ?>"><input type="hidden" name="action" value="source_disable"><button class="fh-btn alt" type="submit">Disable</button></form>
<form method="post" class="fh-inline"><input type="hidden" name="csrf" value="<?= admin_escape(admin_csrf_token()) ?>"><input type="hidden" name="source_id" value="<?= (int)$source['id'] ?>"><input type="hidden" name="action" value="source_remove"><button class="fh-btn warn" type="submit">Remove</button></form>
<?php endif; ?></div></td></tr><?php endforeach; ?>
<?php if (!$sources): ?><tr><td colspan="5">এখনো কোনো উৎস নিবন্ধিত হয়নি।</td></tr><?php endif; ?>
</tbody></table></div><nav class="fh-actions" aria-label="উৎস তালিকার পৃষ্ঠা" style="margin-top:12px"><?php if ($sourcePage > 1): ?><a class="fh-btn alt" href="<?= admin_escape(founder_source_page_url('source_page',$sourcePage-1)) ?>">আগের পৃষ্ঠা</a><?php endif; ?><span class="fh-note">পৃষ্ঠা <?= (int)$sourcePage ?> / <?= (int)max(1,(int)ceil($sourceTotal/$pageSize)) ?></span><?php if ($sourcePage < (int)ceil($sourceTotal/$pageSize)): ?><a class="fh-btn alt" href="<?= admin_escape(founder_source_page_url('source_page',$sourcePage+1)) ?>">পরের পৃষ্ঠা</a><?php endif; ?></nav></section>
<section class="fh-card" style="margin-top:18px"><h2>তথ্য পর্যালোচনা তালিকা <small>(মোট <?= (int)$itemTotal ?>)</small></h2><div class="fh-table-wrap"><table class="fh-table"><thead><tr><th>তথ্য ও উৎস</th><th>Collected</th><th>Status</th><th>Review action</th></tr></thead><tbody>
<?php foreach ($items as $item): ?><tr><td><strong><?= admin_escape((string)$item['title']) ?></strong><br><?= admin_escape((string)$item['summary']) ?><br><a href="<?= admin_escape((string)$item['canonical_url']) ?>" target="_blank" rel="noopener noreferrer">মূল উৎস</a><br><small><?= admin_escape((string)($item['source_label'] ?? 'Source removed')) ?></small></td><td><?= admin_escape((string)$item['collected_at']) ?></td><td><span class="fh-status"><?= admin_escape((string)$item['review_status']) ?></span><br><small><?= admin_escape((string)($item['review_notes'] ?? '')) ?></small></td><td><?php if ($canReview && $item['review_status'] !== 'removed'): ?><div class="fh-actions">
<details><summary>সংশোধন</summary><form method="post" class="fh-form"><input type="hidden" name="csrf" value="<?= admin_escape(admin_csrf_token()) ?>"><input type="hidden" name="action" value="item_correct"><input type="hidden" name="item_id" value="<?= (int)$item['id'] ?>"><label>Source<select name="source_id" required><?php foreach ($verifiedSources as $sourceOption): ?><option value="<?= (int)$sourceOption['id'] ?>"<?= (int)$sourceOption['id']===(int)$item['source_id']?' selected':'' ?>><?= admin_escape((string)$sourceOption['label']) ?></option><?php endforeach; ?></select></label><label>শিরোনাম<input name="title" maxlength="250" value="<?= admin_escape((string)$item['title']) ?>" required></label><label>সারাংশ<textarea name="summary" maxlength="12000" required><?= admin_escape((string)$item['summary']) ?></textarea></label><label>Canonical URL<input name="canonical_url" type="url" maxlength="1000" value="<?= admin_escape((string)$item['canonical_url']) ?>" required></label><label>Language<select name="language_code"><option value="bn"<?= $item['language_code']==='bn'?' selected':'' ?>>বাংলা</option><option value="en"<?= $item['language_code']==='en'?' selected':'' ?>>English</option><option value="other"<?= $item['language_code']==='other'?' selected':'' ?>>Other</option></select></label><label>Author<input name="author_label" maxlength="180" value="<?= admin_escape((string)($item['author_label'] ?? '')) ?>"></label><button class="fh-btn alt" type="submit">সংশোধন সংরক্ষণ</button></form></details>
<?php foreach (['item_approve'=>'Approve','item_reject'=>'Reject','item_remove'=>'Takedown'] as $act=>$label): if ($act === 'item_remove' || in_array($item['review_status'], ['pending','corrected'], true)): ?><form method="post" class="fh-inline"><input type="hidden" name="csrf" value="<?= admin_escape(admin_csrf_token()) ?>"><input type="hidden" name="item_id" value="<?= (int)$item['id'] ?>"><input type="hidden" name="action" value="<?= admin_escape($act) ?>"><button class="fh-btn <?= $act==='item_remove'?'warn':'alt' ?>" type="submit"><?= admin_escape($label) ?></button></form><?php endif; endforeach; ?>
</div><?php endif; ?></td></tr><?php endforeach; ?>
<?php if (!$items): ?><tr><td colspan="4">Review Queue খালি।</td></tr><?php endif; ?>
</tbody></table></div><nav class="fh-actions" aria-label="Review তালিকার পৃষ্ঠা" style="margin-top:12px"><?php if ($itemPage > 1): ?><a class="fh-btn alt" href="<?= admin_escape(founder_source_page_url('item_page',$itemPage-1)) ?>">আগের পৃষ্ঠা</a><?php endif; ?><span class="fh-note">পৃষ্ঠা <?= (int)$itemPage ?> / <?= (int)max(1,(int)ceil($itemTotal/$pageSize)) ?></span><?php if ($itemPage < (int)ceil($itemTotal/$pageSize)): ?><a class="fh-btn alt" href="<?= admin_escape(founder_source_page_url('item_page',$itemPage+1)) ?>">পরের পৃষ্ঠা</a><?php endif; ?></nav></section>
<p class="fh-note" style="margin-top:14px">নীতি: approved মানে সম্পাদকীয়ভাবে যাচাইকৃত; এটি স্বয়ংক্রিয় public publication নয়। উৎস নিষ্ক্রিয় বা remove করলেও source/item history রাখা হয়।</p>
<?php endif; ?>
</main></body></html>
