<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/admin_auth.php';
require_once dirname(__DIR__) . '/includes/admin_layout.php';
require_once dirname(__DIR__) . '/includes/homepage_builder.php';

$user = admin_require_login();
admin_require_permission($user, 'homepage.content.manage');
$pdo = admin_pdo();
$error = '';
$success = '';
$role = (string) ($user['role'] ?? '');
$canManage = admin_role_can($role, 'homepage.content.manage');
$canApprove = admin_role_can($role, 'homepage.content.approve');
$canPublish = admin_role_can($role, 'homepage.content.publish');
$registry = madokmukto_homepage_section_registry();
$publishedPayload = madokmukto_homepage_public_payload();

function homepage_builder_escape($value): string { return admin_escape((string) $value); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!admin_verify_csrf()) {
        $error = 'সেশন যাচাই হয়নি। পেজ রিফ্রেশ করে আবার চেষ্টা করুন।';
    } else {
        $action = (string) ($_POST['action'] ?? '');
        try {
            if ($action === 'save_draft') {
                if (!$canManage) throw new RuntimeException('আপনার খসড়া তৈরির অনুমতি নেই।');
                $sections = [];
                $submitted = $_POST['sections'] ?? [];
                if (!is_array($submitted) || array_diff(array_keys($submitted), array_keys($registry))) {
                    throw new InvalidArgumentException('অজানা Homepage section পাওয়া গেছে।');
                }
                foreach ($submitted as $submittedKey => $submittedValue) {
                    if (!isset($registry[$submittedKey]) || $submittedValue !== '1') {
                        throw new InvalidArgumentException('Homepage section submission সঠিক নয়।');
                    }
                }
                foreach ($registry as $key => $definition) {
                    $sections[$key] = ['visible' => isset($submitted[$key])];
                }
                if (!count(array_filter($sections, static function (array $section): bool { return $section['visible']; }))) {
                    throw new InvalidArgumentException('কমপক্ষে একটি Homepage section দৃশ্যমান রাখতে হবে।');
                }
                $copy = $publishedPayload['copy'] ?? [];
                $submittedCopy = $_POST['copy'] ?? [];
                if (!is_array($submittedCopy) || array_diff(array_keys($submittedCopy), array_keys(madokmukto_homepage_copy_registry()))) {
                    throw new InvalidArgumentException('অজানা Homepage text field পাওয়া গেছে।');
                }
                foreach ($submittedCopy as $copyKey => $languages) {
                    if (!is_array($languages) || array_diff(array_keys($languages), ['bn', 'en'])) {
                        throw new InvalidArgumentException('Homepage translation submission সঠিক নয়।');
                    }
                    foreach ($languages as $language => $value) {
                        if (!is_string($value)) throw new InvalidArgumentException('Homepage text অবশ্যই সাধারণ লেখা হতে হবে।');
                        $value = trim($value);
                        $max = madokmukto_homepage_copy_registry()[$copyKey]['max'];
                        $length = function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
                        if ($length > $max || preg_match('/[<>\\x00-\\x08\\x0B\\x0C\\x0E-\\x1F]/', $value)) throw new InvalidArgumentException('Homepage text নির্ধারিত অক্ষরসীমা অতিক্রম করেছে।');
                        if ($value !== '') $copy[$copyKey][$language] = $value;
                    }
                }
                $payload = madokmukto_homepage_validate_payload(['schema_version' => 1, 'sections' => $sections, 'copy' => $copy]);
                $pdo->beginTransaction();
                $pdo->query('SELECT id FROM homepage_publication WHERE id=1 FOR UPDATE')->fetchColumn();
                $next = (int) $pdo->query('SELECT COALESCE(MAX(revision_no),0)+1 FROM homepage_revisions')->fetchColumn();
                $insert = $pdo->prepare('INSERT INTO homepage_revisions (revision_no,payload_json,status,created_by) VALUES (:revision,:payload,\'draft\',:actor)');
                $insert->execute(['revision' => $next, 'payload' => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 'actor' => (int) $user['id']]);
                $id = (int) $pdo->lastInsertId();
                admin_audit_required($pdo, (int) $user['id'], 'homepage_revision_created', 'homepage_revision', $id);
                $pdo->commit();
                $success = 'নতুন খসড়া Revision #' . $next . ' তৈরি হয়েছে। Preview করে আলাদা অনুমোদন নিন।';
            } elseif ($action === 'approve' || $action === 'publish' || $action === 'rollback') {
                $id = filter_var($_POST['revision_id'] ?? null, FILTER_VALIDATE_INT);
                if (!$id || $id < 1) throw new InvalidArgumentException('Revision নির্বাচন সঠিক নয়।');
                $pdo->beginTransaction();
                $find = $pdo->prepare('SELECT * FROM homepage_revisions WHERE id = :id FOR UPDATE');
                $find->execute(['id' => $id]);
                $revision = $find->fetch(PDO::FETCH_ASSOC);
                if (!$revision) throw new InvalidArgumentException('Revision পাওয়া যায়নি।');
                if ($action === 'approve') {
                    if (!$canApprove) throw new RuntimeException('আপনার অনুমোদনের অনুমতি নেই।');
                    if ($revision['status'] !== 'draft') throw new InvalidArgumentException('শুধু Draft অনুমোদন করা যাবে।');
                    if ((int) $revision['created_by'] === (int) $user['id']) throw new RuntimeException('নিজের তৈরি Revision নিজে অনুমোদন করা যাবে না।');
                    $update = $pdo->prepare("UPDATE homepage_revisions SET status='approved',approved_by=:actor,approved_at=NOW() WHERE id=:id AND status='draft'");
                    $update->execute(['actor' => (int) $user['id'], 'id' => $id]);
                    if ($update->rowCount() !== 1) throw new RuntimeException('Revision অনুমোদন করা যায়নি।');
                    admin_audit_required($pdo, (int) $user['id'], 'homepage_revision_approved', 'homepage_revision', $id);
                    $success = 'Revision #' . (int) $revision['revision_no'] . ' অনুমোদিত হয়েছে।';
                } elseif ($action === 'publish') {
                    if (!$canPublish) throw new RuntimeException('আপনার প্রকাশের অনুমতি নেই।');
                    if ($revision['status'] !== 'approved' || (int) ($revision['approved_by'] ?? 0) === (int) $user['id']) {
                        throw new RuntimeException('অন্য অনুমোদকের অনুমোদিত Revision ছাড়া প্রকাশ করা যাবে না।');
                    }
                    $payload = madokmukto_homepage_validate_payload(json_decode((string) $revision['payload_json'], true));
                    $current = $pdo->query('SELECT revision_id FROM homepage_publication WHERE id=1 FOR UPDATE')->fetchColumn();
                    $previousId = $current !== false ? (int) $current : null;
                    $update = $pdo->prepare('UPDATE homepage_publication SET revision_id=:revision,updated_by=:actor WHERE id=1');
                    $update->execute(['revision' => $id, 'actor' => (int) $user['id']]);
                    $mark = $pdo->prepare("UPDATE homepage_revisions SET status='published',published_at=NOW() WHERE id=:id AND status='approved'");
                    $mark->execute(['id' => $id]);
                    if ($mark->rowCount() !== 1) throw new RuntimeException('Revision প্রকাশ করা যায়নি।');
                    $historyAction = !empty($revision['source_revision_id']) ? 'rollback_publish' : 'publish';
                    $history = $pdo->prepare('INSERT INTO homepage_publication_history (revision_id,previous_revision_id,action,actor_admin_id) VALUES (:revision,:previous,:action,:actor)');
                    $history->execute(['revision' => $id, 'previous' => $previousId ?: null, 'action' => $historyAction, 'actor' => (int) $user['id']]);
                    admin_audit_required($pdo, (int) $user['id'], 'homepage_revision_published', 'homepage_revision', $id);
                    $success = 'Revision #' . (int) $revision['revision_no'] . ' প্রকাশের জন্য সংরক্ষিত হয়েছে। Live verification আলাদা করে সম্পন্ন করতে হবে।';
                } else {
                    if (!$canManage) throw new RuntimeException('আপনার Rollback draft তৈরির অনুমতি নেই।');
                    if ($revision['status'] !== 'published') throw new InvalidArgumentException('Rollback-এর জন্য পূর্বে প্রকাশিত Revision নির্বাচন করুন।');
                    $payload = madokmukto_homepage_validate_payload(json_decode((string) $revision['payload_json'], true));
                    $pdo->query('SELECT id FROM homepage_publication WHERE id=1 FOR UPDATE')->fetchColumn();
                    $next = (int) $pdo->query('SELECT COALESCE(MAX(revision_no),0)+1 FROM homepage_revisions')->fetchColumn();
                    $insert = $pdo->prepare("INSERT INTO homepage_revisions (revision_no,payload_json,status,created_by,source_revision_id) VALUES (:revision,:payload,'draft',:actor,:source)");
                    $insert->execute(['revision' => $next, 'payload' => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 'actor' => (int) $user['id'], 'source' => $id]);
                    $newId = (int) $pdo->lastInsertId();
                    admin_audit_required($pdo, (int) $user['id'], 'homepage_rollback_draft_created', 'homepage_revision', $newId);
                    $success = 'পূর্বের Revision #' . (int) $revision['revision_no'] . ' থেকে নতুন Rollback Draft #' . $next . ' তৈরি হয়েছে। এটি অনুমোদন ও প্রকাশ করতে হবে।';
                }
                $pdo->commit();
            } else {
                throw new InvalidArgumentException('অনুমোদিত কাজ নির্বাচন করুন।');
            }
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            if ($exception instanceof InvalidArgumentException || $exception instanceof RuntimeException) {
                $error = $exception->getMessage();
            } else {
                error_log('Homepage builder action failed: ' . $exception->getMessage());
                $error = 'Homepage পরিবর্তন সম্পন্ন হয়নি। কোনো আংশিক পরিবর্তন প্রয়োগ করা হয়নি।';
            }
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $success !== '') { header('Location: homepage-builder.php?saved=1'); exit; }
if (isset($_GET['saved']) && $_GET['saved'] === '1') { $success = 'Homepage Revision-এর কাজ সম্পন্ন হয়েছে।'; }
$revisions = [];
$currentId = null;
try {
    $revisions = $pdo->query('SELECT r.id,r.revision_no,r.status,r.created_by,r.approved_by,r.created_at,r.approved_at,r.published_at,r.source_revision_id,s.revision_no AS source_revision_no,c.name AS creator_name,a.name AS approver_name FROM homepage_revisions r LEFT JOIN homepage_revisions s ON s.id=r.source_revision_id LEFT JOIN admin_users c ON c.id=r.created_by LEFT JOIN admin_users a ON a.id=r.approved_by ORDER BY r.revision_no DESC LIMIT 100')->fetchAll(PDO::FETCH_ASSOC);
    $currentValue = $pdo->query('SELECT revision_id FROM homepage_publication WHERE id=1')->fetchColumn();
    $currentId = ($currentValue !== false && $currentValue !== null) ? (int) $currentValue : null;
} catch (Throwable $exception) {
    error_log('Homepage builder read failed: ' . $exception->getMessage());
    $error = $error ?: 'Homepage Builder-এর ডেটাবেজ প্রস্তুত নয়। Database Update থেকে Migration 026 প্রয়োগ করুন।';
}
$previewId = filter_var($_GET['preview'] ?? null, FILTER_VALIDATE_INT);
$preview = null;
if ($previewId) {
    $stmt = $pdo->prepare('SELECT id,revision_no,status,payload_json,created_by FROM homepage_revisions WHERE id=:id');
    $stmt->execute(['id' => $previewId]);
    $preview = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}
?><!doctype html>
<html lang="bn"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Homepage Builder | মাদকমুক্ত ফাউন্ডেশন</title><link rel="stylesheet" href="../assets/css/admin-ui.css?v=20261213-admin-shell1"><link rel="stylesheet" href="../assets/css/admin-homepage-builder.css?v=20261214-builder2"></head>
<body class="admin-module-page"><?php admin_render_header($user, 'Homepage Builder', 'homepage-builder'); ?><main class="homepage-builder-wrap">
<header class="homepage-builder-intro"><span class="homepage-builder-kicker">PUBLIC HOMEPAGE CONTROL</span><h1>Homepage Content & Section Control</h1><p>বর্তমান Homepage-এর বিদ্যমান ডিজাইন, রং, ক্যাটাগরি, আইকন, ছবি, সেকশন ক্রম ও কার্যকারিতা কোডে সংরক্ষিত থাকবে। এই পর্যায়ে শুধু অনুমোদিত সেকশনের দৃশ্যমানতা নিয়ন্ত্রণ করা যাবে।</p><p class="homepage-builder-note">Draft → Preview → Approval → Publish → Live Verification → Rollback</p></header>
<?php if ($error !== ''): ?><div class="hb-alert error" role="alert"><?= homepage_builder_escape($error) ?></div><?php endif; ?><?php if ($success !== ''): ?><div class="hb-alert success" role="status"><?= homepage_builder_escape($success) ?></div><?php endif; ?>
<?php if ($preview): $previewPayload = madokmukto_homepage_validate_payload(json_decode((string) $preview['payload_json'], true)); ?>
<section class="hb-panel hb-full-preview"><div class="hb-panel-head"><div><h2>Revision #<?= (int)$preview['revision_no'] ?> — Full Public Design Preview</h2><p>এটি বিদ্যমান Public Homepage-এর প্রকৃত Template, CSS, Icon, Image ও Responsive Layout ব্যবহার করে। Preview কেবল আপনার Admin Session-এ দৃশ্যমান; Live প্রকাশনা অপরিবর্তিত।</p></div><div class="hb-preview-switch"><a class="hb-link" target="_blank" rel="noopener noreferrer" href="../index.php?homepage_preview=<?= (int)$preview['id'] ?>&amp;lang=bn">বাংলা Preview ↗</a><a class="hb-link" target="_blank" rel="noopener noreferrer" href="../index.php?homepage_preview=<?= (int)$preview['id'] ?>&amp;lang=en">English Preview ↗</a></div></div><div class="hb-preview-frame-wrap"><iframe class="hb-preview-frame" title="Authenticated Homepage Revision Preview" loading="lazy" src="../index.php?homepage_preview=<?= (int)$preview['id'] ?>&amp;lang=bn"></iframe></div><a class="hb-link" href="homepage-builder.php">Builder-এ ফিরে যান</a></section>
<?php endif; ?>
<?php if ($canManage): ?><section class="hb-panel"><div class="hb-panel-head"><div><h2>নতুন Draft তৈরি</h2><p>প্রতিটি সংরক্ষণ নতুন immutable Revision তৈরি করে।</p></div><span class="hb-icon" aria-hidden="true">▦</span></div><form method="post"><input type="hidden" name="csrf" value="<?= homepage_builder_escape(admin_csrf_token()) ?>"><input type="hidden" name="action" value="save_draft"><div class="hb-section-grid"><?php foreach ($registry as $key=>$definition): ?><label class="hb-section-toggle"><span><strong><?= homepage_builder_escape($definition['label']) ?></strong><small><?= homepage_builder_escape($key) ?></small></span><input type="checkbox" name="sections[<?= homepage_builder_escape($key) ?>]" value="1"<?= !empty($publishedPayload['sections'][$key]['visible']) ? ' checked' : '' ?>></label><?php endforeach; ?></div><div class="hb-copy-editor"><h3>বাংলা ও English Content</h3><p class="hb-help">শুধু অনুমোদিত Plain Text সম্পাদনা করা যাবে। ফাঁকা রাখলে বর্তমান Public Text অপরিবর্তিত থাকবে। HTML, Script, CSS, URL বা Template সম্পাদনা এখানে অনুমোদিত নয়।</p><?php foreach (madokmukto_homepage_copy_registry() as $copyKey=>$copyDefinition): ?><fieldset class="hb-copy-field"><legend><?= homepage_builder_escape($copyDefinition['label']) ?></legend><label>বাংলা<textarea name="copy[<?= homepage_builder_escape($copyKey) ?>][bn]" maxlength="<?= (int)$copyDefinition['max'] ?>" rows="2"><?= homepage_builder_escape($publishedPayload['copy'][$copyKey]['bn'] ?? '') ?></textarea></label><label>English<textarea name="copy[<?= homepage_builder_escape($copyKey) ?>][en]" maxlength="<?= (int)$copyDefinition['max'] ?>" rows="2"><?= homepage_builder_escape($publishedPayload['copy'][$copyKey]['en'] ?? '') ?></textarea></label><small>সর্বোচ্চ <?= (int)$copyDefinition['max'] ?> অক্ষর</small></fieldset><?php endforeach; ?></div><p class="hb-help">প্রতিটি সংরক্ষণ নতুন immutable Revision তৈরি করবে। Draft Preview-তে সম্পাদিত লেখা দেখা যাবে; অনুমোদন ও Publish ছাড়া Live Homepage পরিবর্তন হবে না।</p><button class="hb-button" type="submit">নতুন Draft সংরক্ষণ</button></form></section><?php endif; ?>
<section class="hb-panel"><div class="hb-panel-head"><div><h2>Revision History</h2><p>বর্তমান Live Revision: <?= $currentId ? '#'.(int)$currentId : 'কোনো Builder Revision প্রকাশিত হয়নি' ?></p></div></div><div class="hb-table-wrap"><table><thead><tr><th>Revision</th><th>অবস্থা</th><th>তৈরি করেছেন</th><th>অনুমোদন</th><th>তারিখ</th><th>কাজ</th></tr></thead><tbody>
<?php foreach ($revisions as $revision): ?><tr><td>#<?= (int)$revision['revision_no'] ?><?= (int)$revision['id']===$currentId?' · LIVE':'' ?><?php if (!empty($revision['source_revision_id'])): ?><small>Rollback from Revision #<?= (int)$revision['source_revision_no'] ?></small><?php endif; ?></td><td><?= homepage_builder_escape($revision['status']) ?></td><td><?= homepage_builder_escape($revision['creator_name'] ?? '—') ?></td><td><?= homepage_builder_escape($revision['approver_name'] ?? '—') ?></td><td><?= homepage_builder_escape($revision['created_at']) ?></td><td class="hb-actions"><a class="hb-link" href="?preview=<?= (int)$revision['id'] ?>">Preview</a>
<?php if ($canApprove && $revision['status']==='draft' && (int)$revision['created_by']!==(int)$user['id']): ?><form method="post"><input type="hidden" name="csrf" value="<?= homepage_builder_escape(admin_csrf_token()) ?>"><input type="hidden" name="action" value="approve"><input type="hidden" name="revision_id" value="<?= (int)$revision['id'] ?>"><button class="hb-button secondary">Approve</button></form><?php endif; ?>
<?php if ($canPublish && $revision['status']==='approved' && (int)($revision['approved_by']??0)!==(int)$user['id']): ?><form method="post"><input type="hidden" name="csrf" value="<?= homepage_builder_escape(admin_csrf_token()) ?>"><input type="hidden" name="action" value="publish"><input type="hidden" name="revision_id" value="<?= (int)$revision['id'] ?>"><button class="hb-button">Publish</button></form><?php endif; ?>
<?php if ($canManage && $revision['status']==='published'): ?><form method="post"><input type="hidden" name="csrf" value="<?= homepage_builder_escape(admin_csrf_token()) ?>"><input type="hidden" name="action" value="rollback"><input type="hidden" name="revision_id" value="<?= (int)$revision['id'] ?>"><button class="hb-button secondary">Rollback Draft</button></form><?php endif; ?></td></tr><?php endforeach; ?><?php if (!$revisions): ?><tr><td colspan="6">Migration 026 প্রয়োগের পর প্রথম Draft তৈরি করা যাবে।</td></tr><?php endif; ?></tbody></table></div></section>
</main></body></html>
