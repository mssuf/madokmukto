<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/admin_auth.php';
require_once dirname(__DIR__) . '/includes/admin_layout.php';
$user = admin_require_login();
admin_require_permission($user, 'website.navigation.manage');
$pdo = admin_pdo();
$error = '';
$success = '';

function site_menu_valid_href(string $href): bool
{
    if ($href === '' || strlen($href) > 500 || preg_match('/[\x00-\x20<>"\']/', $href)) return false;
    if (preg_match('/^#[A-Za-z][A-Za-z0-9_-]*$/', $href)) return true;
    if (preg_match('/^https:\/\//i', $href)) {
        $parts = parse_url($href);
        return is_array($parts) && strtolower((string) ($parts['scheme'] ?? '')) === 'https'
            && !empty($parts['host']) && !isset($parts['user']) && !isset($parts['pass']);
    }
    return preg_match('/^(?!\/\/)[A-Za-z0-9][A-Za-z0-9._\/?=&%-]*$/', $href) === 1
        && strpos($href, '..') === false && strpos($href, ':') === false;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!admin_verify_csrf()) {
        $error = 'সেশন যাচাই হয়নি। পেজ রিফ্রেশ করে আবার চেষ্টা করুন।';
    } else {
        try {
            $pdo->beginTransaction();
            $action = (string) ($_POST['action'] ?? 'save');
            if ($action === 'add') {
                $bn = trim((string) ($_POST['label_bn'] ?? ''));
                $en = trim((string) ($_POST['label_en'] ?? ''));
                $href = trim((string) ($_POST['href'] ?? ''));
                $location = (string) ($_POST['menu_location'] ?? '');
                $order = filter_var($_POST['sort_order'] ?? 0, FILTER_VALIDATE_INT);
                if (!in_array($location, ['header','footer'], true) || $bn === '' || $en === ''
                    || strlen($bn) > 360 || strlen($en) > 360 || !site_menu_valid_href($href) || $order === false) {
                    throw new InvalidArgumentException('মেনুর নাম, অবস্থান, ক্রম অথবা নিরাপদ লিংক সঠিক নয়।');
                }
                $stmt = $pdo->prepare('INSERT INTO site_menu_items (menu_location,label_bn,label_en,href,sort_order,is_active,is_cta) VALUES (?,?,?,?,?,1,0)');
                $stmt->execute([$location,$bn,$en,$href,$order]);
                admin_audit_required($pdo, (int) $user['id'], 'site_menu_item_created', 'site_menu_items', (int) $pdo->lastInsertId());
            } elseif ($action === 'save') {
                $items = $_POST['items'] ?? [];
                if (!is_array($items) || count($items) > 100) throw new InvalidArgumentException('একবারে সর্বোচ্চ ১০০টি মেনু সম্পাদনা করা যাবে।');
                $update = $pdo->prepare('UPDATE site_menu_items SET label_bn=?,label_en=?,href=?,sort_order=?,is_active=?,is_cta=? WHERE id=? AND menu_location=?');
                foreach ($items as $id => $item) {
                    if (!is_array($item) || !ctype_digit((string) $id) || (int) $id < 1) throw new InvalidArgumentException('মেনু রেকর্ড সঠিক নয়।');
                    $bn = trim((string) ($item['label_bn'] ?? ''));
                    $en = trim((string) ($item['label_en'] ?? ''));
                    $href = trim((string) ($item['href'] ?? ''));
                    $location = (string) ($item['menu_location'] ?? '');
                    $order = filter_var($item['sort_order'] ?? 0, FILTER_VALIDATE_INT);
                    if (!in_array($location, ['header','footer'], true) || $bn === '' || $en === ''
                        || strlen($bn) > 360 || strlen($en) > 360 || !site_menu_valid_href($href) || $order === false) {
                        throw new InvalidArgumentException('মেনু #' . (int) $id . ' এর তথ্য সঠিক নয়।');
                    }
                    $update->execute([$bn,$en,$href,$order,isset($item['is_active'])?1:0,isset($item['is_cta'])?1:0,(int)$id,$location]);
                    if ($update->rowCount() > 1) throw new RuntimeException('অপ্রত্যাশিত একাধিক রেকর্ড পরিবর্তনের চেষ্টা শনাক্ত হয়েছে।');
                }
                admin_audit_required($pdo, (int) $user['id'], 'site_menu_updated', 'site_menu_items', null);
            } else {
                throw new InvalidArgumentException('অনুমোদিত কাজ নির্বাচন করুন।');
            }
            $pdo->commit();
            $success = $action === 'add' ? 'নতুন মেনু যুক্ত হয়েছে।' : 'মেনু পরিবর্তন সংরক্ষিত হয়েছে।';
        } catch (InvalidArgumentException $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $error = $exception->getMessage();
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('Site menu update failed: ' . $exception->getMessage());
            $error = 'মেনু সংরক্ষণ করা যায়নি। কোনো আংশিক পরিবর্তন প্রয়োগ করা হয়নি।';
        }
    }
}
$items = ['header'=>[],'footer'=>[]];
try {
    $stmt = $pdo->query('SELECT id,menu_location,label_bn,label_en,href,sort_order,is_active,is_cta FROM site_menu_items ORDER BY menu_location,sort_order,id');
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $item) $items[$item['menu_location']][] = $item;
} catch (Throwable $exception) {
    error_log('Site menu read failed: ' . $exception->getMessage());
    $error = $error ?: 'মেনু টেবিল পাওয়া যায়নি। ডেটাবেজ আপডেট মডিউলে Migration 025 প্রয়োগ করুন।';
}
?>
<!doctype html>
<html lang="bn">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>Header / Footer Menu | মাদকমুক্ত ফাউন্ডেশন</title>
<link rel="icon" type="image/svg+xml" sizes="any" href="/favicon.svg?v=20261214-brand2">
<link rel="stylesheet" href="../assets/css/admin-ui.css?v=20261213-admin-shell1">
<link rel="stylesheet" href="../assets/css/admin-site-menu.css?v=20261214-menu1">
</head>
<body class="admin-module-page">
<?php admin_render_header($user, 'Header / Footer Menu', 'site-menu'); ?>
<main id="admin-main-content" class="wrap site-menu-page" tabindex="-1">
<section class="site-menu-intro"><span class="eyebrow">PUBLIC NAVIGATION CONTROL</span><h1>Header / Footer Menu Management</h1><p>পাবলিক ওয়েবসাইটের বর্তমান Header ও Footer লিংক, বাংলা/ইংরেজি নাম, ক্রম এবং দৃশ্যমানতা নিয়ন্ত্রণ করুন। বিদ্যমান ডিজাইন, স্টাইল ও ভাষা পরিবর্তন হবে না।</p></section>
<?php if ($error !== ''): ?><div class="site-menu-alert error" role="alert"><?= admin_escape($error) ?></div><?php endif; ?>
<?php if ($success !== ''): ?><div class="site-menu-alert success" role="status"><?= admin_escape($success) ?></div><?php endif; ?>
<form method="post" class="site-menu-form">
<input type="hidden" name="csrf" value="<?= admin_escape(admin_csrf_token()) ?>"><input type="hidden" name="action" value="save">
<?php foreach (['header'=>'Header Navigation','footer'=>'Footer Quick Links'] as $location=>$heading): ?>
<section class="site-menu-card"><div class="site-menu-card-head"><span class="site-menu-icon" aria-hidden="true"><?= $location === 'header' ? '☰' : '▤' ?></span><div><h2><?= admin_escape($heading) ?></h2><p><?= $location === 'header' ? 'মূল নেভিগেশন; Contact CTA স্টাইল আগের মতো থাকবে।' : 'Footer-এর দ্রুত লিংক; Footer-এর বর্তমান কাঠামো অপরিবর্তিত থাকবে।' ?></p></div></div>
<div class="site-menu-table-wrap"><table class="site-menu-table"><thead><tr><th>বাংলা নাম</th><th>English label</th><th>Link</th><th>ক্রম</th><th>সক্রিয়</th><?php if ($location === 'header'): ?><th>CTA</th><?php endif; ?></tr></thead><tbody>
<?php foreach ($items[$location] as $item): ?><tr>
<td><input name="items[<?= (int)$item['id'] ?>][label_bn]" maxlength="120" required value="<?= admin_escape((string)$item['label_bn']) ?>"></td>
<td><input name="items[<?= (int)$item['id'] ?>][label_en]" maxlength="120" required value="<?= admin_escape((string)$item['label_en']) ?>"></td>
<td><input name="items[<?= (int)$item['id'] ?>][href]" maxlength="500" required value="<?= admin_escape((string)$item['href']) ?>"></td>
<td><input class="order-input" type="number" name="items[<?= (int)$item['id'] ?>][sort_order]" value="<?= (int)$item['sort_order'] ?>"></td>
<td><input type="checkbox" name="items[<?= (int)$item['id'] ?>][is_active]" value="1"<?= (int)$item['is_active']===1?' checked':'' ?>><input type="hidden" name="items[<?= (int)$item['id'] ?>][menu_location]" value="<?= admin_escape($location) ?>"></td>
<?php if ($location === 'header'): ?><td><input type="checkbox" name="items[<?= (int)$item['id'] ?>][is_cta]" value="1"<?= (int)$item['is_cta']===1?' checked':'' ?> aria-label="CTA style"></td><?php endif; ?>
</tr><?php endforeach; ?>
<?php if (!$items[$location]): ?><tr><td colspan="6">মেনু পাওয়া যায়নি। Database Update থেকে Migration 025 প্রয়োগ করুন।</td></tr><?php endif; ?>
</tbody></table></div></section>
<?php endforeach; ?>
<div class="site-menu-actions"><span>বন্ধ করা মেনু মুছে যায় না; প্রয়োজনে পুনরায় সক্রিয় করা যাবে। সব পরিবর্তন Audit Log-এ নথিভুক্ত হবে।</span><button type="submit">মেনু সংরক্ষণ করুন</button></div>
</form>
<section class="site-menu-card site-menu-add"><div class="site-menu-card-head"><span class="site-menu-icon" aria-hidden="true">＋</span><div><h2>নতুন মেনু যুক্ত করুন</h2><p>শুধু নিরাপদ internal link, anchor অথবা HTTPS URL গ্রহণ করা হবে।</p></div></div>
<form method="post" class="site-menu-add-grid"><input type="hidden" name="csrf" value="<?= admin_escape(admin_csrf_token()) ?>"><input type="hidden" name="action" value="add">
<label>অবস্থান<select name="menu_location"><option value="header">Header</option><option value="footer">Footer</option></select></label>
<label>বাংলা নাম<input name="label_bn" maxlength="120" required></label><label>English label<input name="label_en" maxlength="120" required></label>
<label>Link<input name="href" maxlength="500" placeholder="#about অথবা contact.php অথবা https://..." required></label><label>ক্রম<input type="number" name="sort_order" value="120"></label><button type="submit">মেনু যুক্ত করুন</button></form></section>
</main></body></html>
