<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/admin_auth.php';
require_once dirname(__DIR__) . '/includes/admin_layout.php';
$user = admin_require_login();
$pdo = admin_pdo();
$canManageNotifications = admin_role_can((string) $user['role'], 'notification.manage');
$error = '';
$success = '';
$tableCheck = $pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'admin_notifications'");
$notificationsReady = (int) $tableCheck->fetchColumn() > 0;

if ($notificationsReady && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!admin_verify_csrf()) {
        $error = 'সেশন যাচাই করা যায়নি। পেজ রিফ্রেশ করুন।';
    } else {
        try {
            $pdo->beginTransaction();
            $action = (string) ($_POST['action'] ?? '');
            if ($action === 'mark_read') {
                $id = (int) ($_POST['id'] ?? 0);
                if ($id < 1) throw new InvalidArgumentException('নোটিফিকেশন নির্বাচন সঠিক নয়।');
                $stmt = $pdo->prepare('UPDATE admin_notifications SET read_at=COALESCE(read_at,NOW()) WHERE id=? AND recipient_admin_id=?');
                $stmt->execute([$id,(int)$user['id']]);
                $success = 'নোটিফিকেশন পঠিত হিসেবে চিহ্নিত হয়েছে।';
            } elseif ($action === 'mark_all_read') {
                $stmt = $pdo->prepare('UPDATE admin_notifications SET read_at=NOW() WHERE recipient_admin_id=? AND read_at IS NULL');
                $stmt->execute([(int)$user['id']]);
                $success = 'সব নোটিফিকেশন পঠিত হিসেবে চিহ্নিত হয়েছে।';
            } elseif ($action === 'send' && $canManageNotifications) {
                $title = trim((string) ($_POST['title'] ?? ''));
                $body = trim((string) ($_POST['body'] ?? ''));
                $priority = (string) ($_POST['priority'] ?? 'info');
                $recipient = (int) ($_POST['recipient_admin_id'] ?? 0);
                if ($title === '' || $body === '' || mb_strlen($title)>200 || mb_strlen($body)>5000
                    || !in_array($priority,['info','warning','urgent'],true)) {
                    throw new InvalidArgumentException('শিরোনাম, বিবরণ অথবা গুরুত্বের মান সঠিক নয়।');
                }
                if ($recipient > 0) {
                    $check=$pdo->prepare("SELECT id FROM admin_users WHERE id=? AND status='active'");
                    $check->execute([$recipient]);
                    if (!$check->fetch()) throw new InvalidArgumentException('নির্বাচিত সক্রিয় অ্যাডমিন পাওয়া যায়নি।');
                    $stmt=$pdo->prepare('INSERT INTO admin_notifications(recipient_admin_id,title,body,priority,created_by) VALUES(?,?,?,?,?)');
                    $stmt->execute([$recipient,$title,$body,$priority,(int)$user['id']]);
                    $createdCount=1;
                } else {
                    $stmt=$pdo->prepare("INSERT INTO admin_notifications(recipient_admin_id,title,body,priority,created_by) SELECT id,?,?,?,? FROM admin_users WHERE status='active'");
                    $stmt->execute([$title,$body,$priority,(int)$user['id']]);
                    $createdCount=$stmt->rowCount();
                }
                if ($createdCount < 1) throw new InvalidArgumentException('কোনো সক্রিয় অ্যাডমিনের কাছে নোটিফিকেশন পাঠানো যায়নি।');
                admin_audit_required($pdo,(int)$user['id'],'admin_notification_sent','admin_notification',null);
                $success = number_format($createdCount) . ' জন অ্যাডমিনের কাছে নোটিফিকেশন পাঠানো হয়েছে।';
            } else {
                throw new InvalidArgumentException('এই কাজের জন্য আপনার অনুমতি নেই।');
            }
            $pdo->commit();
        } catch (InvalidArgumentException $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $error = $exception->getMessage();
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('Admin notifications module failed: ' . $exception->getMessage());
            $error = 'নোটিফিকেশন আপডেট করা যায়নি। সার্ভার লগ পরীক্ষা করুন।';
        }
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $success !== '') { header('Location: notifications.php?saved=1'); exit; }
if (isset($_GET['saved']) && $_GET['saved'] === '1') $success = 'নোটিফিকেশন কার্যক্রম সম্পন্ন হয়েছে।';

$filter = (string) ($_GET['filter'] ?? 'all');
if (!in_array($filter,['all','unread','read'],true)) $filter='all';
$pageNumber = max(1,(int)($_GET['p']??1));
$perPage = 25;
$rows=[];$total=0;$unread=0;$admins=[];
if ($notificationsReady) {
    $count=$pdo->prepare('SELECT COUNT(*) FROM admin_notifications WHERE recipient_admin_id=? AND read_at IS NULL');
    $count->execute([(int)$user['id']]);$unread=(int)$count->fetchColumn();
    $where=' WHERE recipient_admin_id=:recipient';
    if ($filter==='unread') $where.=' AND read_at IS NULL';
    if ($filter==='read') $where.=' AND read_at IS NOT NULL';
    $count=$pdo->prepare('SELECT COUNT(*) FROM admin_notifications'.$where);
    $count->execute(['recipient'=>(int)$user['id']]);$total=(int)$count->fetchColumn();
    $totalPages=max(1,(int)ceil($total/$perPage));if($pageNumber>$totalPages)$pageNumber=$totalPages;
    $stmt=$pdo->prepare('SELECT id,title,body,priority,read_at,created_at FROM admin_notifications'.$where.' ORDER BY created_at DESC,id DESC LIMIT :limit OFFSET :offset');
    $stmt->bindValue(':recipient',(int)$user['id'],PDO::PARAM_INT);
    $stmt->bindValue(':limit',$perPage,PDO::PARAM_INT);$stmt->bindValue(':offset',($pageNumber-1)*$perPage,PDO::PARAM_INT);
    $stmt->execute();$rows=$stmt->fetchAll(PDO::FETCH_ASSOC);
    if($canManageNotifications)$admins=$pdo->query("SELECT id,name,email FROM admin_users WHERE status='active' ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);
} else {$totalPages=1;}
function notification_escape($value): string { return admin_escape((string)($value??'')); }
?><!doctype html><html lang="bn"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>নোটিফিকেশন | মাদকমুক্ত ফাউন্ডেশন</title><link rel="stylesheet" href="../assets/css/admin-notifications.css?v=20261213-notifications1"><link rel="stylesheet" href="../assets/css/admin-ui.css?v=20261213-admin-shell1"></head>
<body class="admin-module-page notifications-page"><?php admin_render_header($user,'নোটিফিকেশন','notifications'); ?>
<main id="admin-main-content" class="notifications-wrap" tabindex="-1">
<header class="notifications-hero"><div><span>ADMIN NOTIFICATIONS</span><h1>নোটিফিকেশন কেন্দ্র</h1><p>আপনার জন্য পাঠানো প্রশাসনিক বার্তা ও গুরুত্বপূর্ণ আপডেট।</p></div><strong><?=number_format($unread)?> <small>অপঠিত</small></strong></header>
<?php if($error):?><div class="notification-message error" role="alert"><?=notification_escape($error)?></div><?php endif;?><?php if($success):?><div class="notification-message success" role="status"><?=notification_escape($success)?></div><?php endif;?>
<?php if(!$notificationsReady):?><section class="notification-panel"><h2>ডেটাবেজ আপডেট প্রয়োজন</h2><p>নোটিফিকেশন চালু করতে Migration 023 প্রয়োগ করুন।</p><a href="database-update.php">ডেটাবেজ আপডেট খুলুন</a></section>
<?php else: ?>
<?php if($canManageNotifications):?><section class="notification-panel"><h2>নতুন নোটিফিকেশন পাঠান</h2><form method="post"><input type="hidden" name="csrf" value="<?=notification_escape(admin_csrf_token())?>"><input type="hidden" name="action" value="send"><label>শিরোনাম *</label><input name="title" maxlength="200" required><label>বার্তা *</label><textarea name="body" maxlength="5000" rows="3" required></textarea><div class="notification-form-grid"><div><label>গুরুত্ব</label><select name="priority"><option value="info">সাধারণ</option><option value="warning">সতর্কতা</option><option value="urgent">জরুরি</option></select></div><div><label>প্রাপক</label><select name="recipient_admin_id"><option value="0">সকল সক্রিয় অ্যাডমিন</option><?php foreach($admins as $admin):?><option value="<?=(int)$admin['id']?>"><?=notification_escape($admin['name'])?> (<?=notification_escape($admin['email'])?>)</option><?php endforeach;?></select></div></div><button type="submit">নোটিফিকেশন পাঠান</button></form></section><?php endif;?>
<section class="notification-panel"><div class="notification-list-heading"><h2>আপনার নোটিফিকেশন</h2><div><form method="post"><input type="hidden" name="csrf" value="<?=notification_escape(admin_csrf_token())?>"><input type="hidden" name="action" value="mark_all_read"><button type="submit" <?=$unread===0?'disabled':''?>>সব পঠিত করুন</button></form></div></div>
<nav class="notification-filters" aria-label="নোটিফিকেশন ফিল্টার"><a href="?filter=all" <?=$filter==='all'?'aria-current="page"':''?>>সব</a><a href="?filter=unread" <?=$filter==='unread'?'aria-current="page"':''?>>অপঠিত</a><a href="?filter=read" <?=$filter==='read'?'aria-current="page"':''?>>পঠিত</a></nav>
<?php if($rows):?><ul class="notification-list"><?php foreach($rows as $row):?><li class="<?=empty($row['read_at'])?'is-unread':''?>"><span class="notification-priority priority-<?=notification_escape($row['priority'])?>" aria-hidden="true">●</span><div class="notification-copy"><strong><?=notification_escape($row['title'])?></strong><p><?=nl2br(notification_escape($row['body']))?></p><time><?=notification_escape($row['created_at'])?></time></div><?php if(empty($row['read_at'])):?><form method="post"><input type="hidden" name="csrf" value="<?=notification_escape(admin_csrf_token())?>"><input type="hidden" name="action" value="mark_read"><input type="hidden" name="id" value="<?=(int)$row['id']?>"><button type="submit">পঠিত</button></form><?php else:?><span class="notification-read-label">পঠিত</span><?php endif;?></li><?php endforeach;?></ul><?php else:?><div class="notification-empty">এই ফিল্টারে কোনো নোটিফিকেশন নেই।</div><?php endif;?>
<?php if($totalPages>1):?><nav class="notification-pagination"><span>পৃষ্ঠা <?=$pageNumber?> / <?=$totalPages?></span><?php if($pageNumber>1):?><a href="?<?=http_build_query(['filter'=>$filter,'p'=>$pageNumber-1])?>">আগের</a><?php endif;?><?php if($pageNumber<$totalPages):?><a href="?<?=http_build_query(['filter'=>$filter,'p'=>$pageNumber+1])?>">পরের</a><?php endif;?></nav><?php endif;?></section>
<?php endif;?>
</main></body></html>
