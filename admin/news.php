<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/admin_auth.php';
$user = admin_require_login();
if (!in_array((string)$user['role'], ['super_admin','admin','editor'], true)) { http_response_code(403); exit('অনুমতি নেই।'); }
$pdo = admin_pdo(); $error = ''; $success = '';
function news_slug(string $title): string {
    $slug = strtolower(trim($title));
    $slug = preg_replace('/[^a-z0-9]+/', '-', $slug) ?? '';
    return trim($slug, '-') ?: 'news-' . bin2hex(random_bytes(4));
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!admin_verify_csrf()) $error = 'সেশন যাচাই হয়নি। পেজ রিফ্রেশ করুন।';
    else try { $pdo->beginTransaction();
        $action = (string)($_POST['action'] ?? 'save');
        $id = filter_var($_POST['id'] ?? 0, FILTER_VALIDATE_INT) ?: 0;
        if ($action === 'delete') {
            if ($id < 1) throw new InvalidArgumentException('সংবাদ নির্বাচন সঠিক নয়।');
            $q = $pdo->prepare('DELETE FROM news_posts WHERE id = ?');
            $q->execute([$id]);
            if (!$q->rowCount()) throw new InvalidArgumentException('সংবাদটি পাওয়া যায়নি।');
            admin_audit_required($pdo, (int)$user['id'], 'news_deleted', 'news_post', $id);
            $success = 'সংবাদ মুছে ফেলা হয়েছে।';
        } else {
            $title = trim((string)($_POST['title_bn'] ?? ''));
            $titleEn = trim((string)($_POST['title_en'] ?? ''));
            $summary = trim((string)($_POST['summary_bn'] ?? ''));
            $summaryEn = trim((string)($_POST['summary_en'] ?? ''));
            $body = trim((string)($_POST['body_bn'] ?? ''));
            $bodyEn = trim((string)($_POST['body_en'] ?? ''));
            $status = (string)($_POST['status'] ?? 'draft');
            if ($title === '' || mb_strlen($title) > 255 || mb_strlen($titleEn) > 255) throw new InvalidArgumentException('বাংলা শিরোনাম আবশ্যক; শিরোনাম সর্বোচ্চ ২৫৫ অক্ষর।');
            if (!in_array($status, ['draft','published','archived'], true)) throw new InvalidArgumentException('প্রকাশনার অবস্থা সঠিক নয়।');
            if (mb_strlen($summary) > 10000 || mb_strlen($summaryEn) > 10000 || mb_strlen($body) > 200000 || mb_strlen($bodyEn) > 200000) throw new InvalidArgumentException('কনটেন্ট নির্ধারিত দৈর্ঘ্য অতিক্রম করেছে।');
            $slug = news_slug($title);
            $base = $slug; $n = 1;
            while (true) {
                $q = $pdo->prepare('SELECT id FROM news_posts WHERE slug = ? AND id <> ? LIMIT 1');
                $q->execute([$slug, $id]);
                if (!$q->fetch()) break;
                $slug = $base . '-' . $n++;
            }
            $published = $status === 'published' ? date('Y-m-d H:i:s') : null;
            if ($id > 0) {
                $q = $pdo->prepare('UPDATE news_posts SET slug=?,title_bn=?,title_en=?,summary_bn=?,summary_en=?,body_bn=?,body_en=?,status=?,published_at=CASE WHEN ? IS NULL THEN published_at ELSE ? END WHERE id=?');
                $q->execute([$slug,$title,$titleEn?:null,$summary?:null,$summaryEn?:null,$body?:null,$bodyEn?:null,$status,$published,$published,$id]);
                if (!$q->rowCount()) {
                    $check=$pdo->prepare('SELECT id FROM news_posts WHERE id=?');$check->execute([$id]);
                    if (!$check->fetch()) throw new InvalidArgumentException('সম্পাদনার সংবাদটি পাওয়া যায়নি।');
                }
                admin_audit_required($pdo,(int)$user['id'],'news_updated','news_post',$id);
                $success = 'সংবাদ আপডেট হয়েছে।';
            } else {
                $q = $pdo->prepare('INSERT INTO news_posts (slug,title_bn,title_en,summary_bn,summary_en,body_bn,body_en,author_admin_id,status,published_at) VALUES (?,?,?,?,?,?,?,?,?,?)');
                $q->execute([$slug,$title,$titleEn?:null,$summary?:null,$summaryEn?:null,$body?:null,$bodyEn?:null,(int)$user['id'],$status,$published]);
                $id = (int)$pdo->lastInsertId();
                admin_audit_required($pdo,(int)$user['id'],'news_created','news_post',$id);
                $success = 'নতুন সংবাদ সংরক্ষণ করা হয়েছে।';
            }
        }
    $pdo->commit();} catch (InvalidArgumentException $e) { if ($pdo->inTransaction()) $pdo->rollBack(); $error = $e->getMessage(); }
      catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); error_log('News module: '.$e->getMessage()); $error = 'সংবাদ সংরক্ষণ করা যায়নি। ডাটাবেজ পরীক্ষা করুন।'; }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $success !== '') { header('Location: news.php?saved=1'); exit; }
if (isset($_GET['saved']) && $_GET['saved'] === '1') { $success = 'সংবাদের পরিবর্তন সংরক্ষণ করা হয়েছে।'; }
$edit = null; $editId = (int)($_GET['edit'] ?? 0);
if ($editId > 0) { $q=$pdo->prepare('SELECT * FROM news_posts WHERE id=?');$q->execute([$editId]);$edit=$q->fetch()?:null; }
$rows = $pdo->query('SELECT id,title_bn,status,published_at,created_at FROM news_posts ORDER BY id DESC LIMIT 100')->fetchAll();
function ne($v): string { return admin_escape((string)($v ?? '')); }
?><!doctype html><html lang="bn"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>সংবাদ ব্যবস্থাপনা</title><style>
*{box-sizing:border-box}body{margin:0;background:#f4f7f2;color:#193a30;font-family:system-ui,"Noto Sans Bengali",sans-serif}.wrap{width:min(1050px,calc(100% - 30px));margin:auto}header{background:#103b31;color:white;padding:16px}header a{color:white;float:right}main{padding:25px 0}.panel{background:white;border:1px solid #e1e9df;border-radius:14px;padding:20px;margin-bottom:18px}label{display:block;font-weight:650;margin:12px 0 6px}input,textarea,select{width:100%;padding:11px;border:1px solid #d4dfd4;border-radius:9px;font:inherit}textarea{min-height:100px}button,.btn{background:#176344;color:white;border:0;border-radius:9px;padding:10px 14px;font:inherit;font-weight:700;margin-top:12px;display:inline-block;text-decoration:none;cursor:pointer}.danger{background:#9a392d}.grid{display:grid;grid-template-columns:1fr 1fr;gap:12px}.msg{padding:11px;border-radius:8px;background:#eaf7ed;margin:10px 0}.err{background:#fff0ec;color:#943d2a}table{width:100%;border-collapse:collapse}td,th{text-align:left;padding:10px;border-bottom:1px solid #eee}.table{overflow:auto}.actions{display:flex;gap:7px;align-items:center;flex-wrap:wrap}.actions form{margin:0}.actions button{margin:0}@media(max-width:650px){.grid{grid-template-columns:1fr}.panel{padding:14px}}
</style><link rel="stylesheet" href="../assets/css/admin-ui.css?v=20261213-admin-unified2">
</head><body><header><div class="wrap"><strong>মাদকমুক্ত ফাউন্ডেশন · সংবাদ ব্যবস্থাপনা</strong><a href="index.php?page=dashboard">ড্যাশবোর্ড</a></div></header><main class="wrap"><h1>সংবাদ ও প্রেস রিলিজ</h1>
<?php if($error):?><div class="msg err"><?=ne($error)?></div><?php endif;?><?php if($success):?><div class="msg"><?=ne($success)?></div><?php endif;?>
<section class="panel"><h2><?=$edit?'সংবাদ সম্পাদনা':'নতুন সংবাদ'?></h2><form method="post"><input type="hidden" name="csrf" value="<?=ne(admin_csrf_token())?>"><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?=ne($edit['id']??0)?>"><div class="grid"><div><label>বাংলা শিরোনাম *</label><input name="title_bn" maxlength="255" required value="<?=ne($edit['title_bn']??'')?>"></div><div><label>English title</label><input name="title_en" maxlength="255" value="<?=ne($edit['title_en']??'')?>"></div></div><label>বাংলা সারসংক্ষেপ</label><textarea name="summary_bn"><?=ne($edit['summary_bn']??'')?></textarea><label>English summary</label><textarea name="summary_en"><?=ne($edit['summary_en']??'')?></textarea><label>বাংলা বিস্তারিত</label><textarea name="body_bn"><?=ne($edit['body_bn']??'')?></textarea><label>English body</label><textarea name="body_en"><?=ne($edit['body_en']??'')?></textarea><label>অবস্থা</label><select name="status"><option value="draft" <?=($edit['status']??'draft')==='draft'?'selected':''?>>খসড়া</option><option value="published" <?=($edit['status']??'')==='published'?'selected':''?>>প্রকাশিত</option><option value="archived" <?=($edit['status']??'')==='archived'?'selected':''?>>আর্কাইভ</option></select><button>সংবাদ সংরক্ষণ করুন</button> <a class="btn" href="news.php">নতুন সংবাদ</a></form></section>
<section class="panel"><h2>সাম্প্রতিক সংবাদ</h2><div class="table"><table><thead><tr><th>শিরোনাম</th><th>অবস্থা</th><th>তারিখ</th><th>কাজ</th></tr></thead><tbody><?php foreach($rows as $row):?><tr><td><?=ne($row['title_bn'])?></td><td><?=ne($row['status'])?></td><td><?=ne($row['published_at']??$row['created_at'])?></td><td><div class="actions"><a href="?edit=<?=(int)$row['id']?>">সম্পাদনা</a><form method="post" onsubmit="return confirm('এই সংবাদটি স্থায়ীভাবে মুছে ফেলবেন?')"><input type="hidden" name="csrf" value="<?=ne(admin_csrf_token())?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?=(int)$row['id']?>"><button class="danger" type="submit">মুছুন</button></form></div></td></tr><?php endforeach;?><?php if(!$rows):?><tr><td colspan="4">এখনো সংবাদ নেই।</td></tr><?php endif;?></tbody></table></div></section></main></body></html>