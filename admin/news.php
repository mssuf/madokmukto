<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/admin_auth.php';
$user = admin_require_login();
if (!in_array((string)$user['role'], ['super_admin','admin','editor'], true)) { http_response_code(403); exit('অনুমতি নেই।'); }
$pdo = admin_pdo(); $error=''; $success='';
function news_slug(string $title): string {
    $slug = strtolower(trim($title));
    $slug = preg_replace('/[^a-z0-9]+/', '-', $slug) ?? '';
    return trim($slug, '-') ?: 'news-' . bin2hex(random_bytes(4));
}
if ($_SERVER['REQUEST_METHOD']==='POST') {
    if (!admin_verify_csrf()) $error='সেশন যাচাই হয়নি। পেজ রিফ্রেশ করুন।';
    else try {
        $title=trim((string)($_POST['title_bn']??'')); $titleEn=trim((string)($_POST['title_en']??''));
        $summary=trim((string)($_POST['summary_bn']??'')); $body=trim((string)($_POST['body_bn']??''));
        $bodyEn=trim((string)($_POST['body_en']??'')); $status=(string)($_POST['status']??'draft');
        if ($title==='' || mb_strlen($title)>255) throw new InvalidArgumentException('বাংলা শিরোনাম আবশ্যক (সর্বোচ্চ ২৫৫ অক্ষর)।');
        if (!in_array($status,['draft','published','archived'],true)) throw new InvalidArgumentException('প্রকাশনার অবস্থা সঠিক নয়।');
        $slug=news_slug($title);
        $base=$slug; $n=1;
        while (true) { $q=$pdo->prepare('SELECT id FROM news_posts WHERE slug=:slug'); $q->execute(['slug'=>$slug]); if (!$q->fetch()) break; $slug=$base.'-'.$n++; }
        $q=$pdo->prepare("INSERT INTO news_posts (slug,title_bn,title_en,summary_bn,body_bn,body_en,author_admin_id,status,published_at) VALUES (:slug,:title,:title_en,:summary,:body,:body_en,:author,:status,:published)");
        $q->execute(['slug'=>$slug,'title'=>$title,'title_en'=>$titleEn?:null,'summary'=>$summary?:null,'body'=>$body?:null,'body_en'=>$bodyEn?:null,'author'=>(int)$user['id'],'status'=>$status,'published'=>$status==='published'?date('Y-m-d H:i:s'):null]);
        admin_audit($pdo,(int)$user['id'],'news_created','news_post',(int)$pdo->lastInsertId()); $success='সংবাদ সংরক্ষণ করা হয়েছে।';
    } catch (InvalidArgumentException $e) {$error=$e->getMessage();}
      catch (Throwable $e) {error_log('News module: '.$e->getMessage());$error='সংবাদ সংরক্ষণ করা যায়নি। ডাটাবেজ পরীক্ষা করুন।';}
}
$rows=$pdo->query('SELECT id,title_bn,status,published_at,created_at FROM news_posts ORDER BY id DESC LIMIT 100')->fetchAll();
?><!doctype html><html lang="bn"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>সংবাদ ব্যবস্থাপনা</title><style>
*{box-sizing:border-box}body{margin:0;background:#f4f7f2;color:#193a30;font-family:system-ui,"Noto Sans Bengali",sans-serif}.wrap{width:min(1050px,calc(100% - 30px));margin:auto}header{background:#103b31;color:white;padding:16px}header a{color:white;float:right}main{padding:25px 0}.panel{background:white;border:1px solid #e1e9df;border-radius:14px;padding:20px;margin-bottom:18px}h1{font-size:24px}label{display:block;font-weight:650;margin:12px 0 6px}input,textarea,select{width:100%;padding:11px;border:1px solid #d4dfd4;border-radius:9px;font:inherit}textarea{min-height:100px}button{background:#176344;color:white;border:0;border-radius:9px;padding:11px 16px;font:inherit;font-weight:700;margin-top:14px}.grid{display:grid;grid-template-columns:1fr 1fr;gap:12px}.msg{padding:11px;border-radius:8px;background:#eaf7ed;margin:10px 0}.err{background:#fff0ec;color:#943d2a}table{width:100%;border-collapse:collapse}td,th{text-align:left;padding:10px;border-bottom:1px solid #eee}.table{overflow:auto}@media(max-width:650px){.grid{grid-template-columns:1fr}.panel{padding:14px}}
</style></head><body><header><div class="wrap"><strong>মাদকমুক্ত ফাউন্ডেশন · সংবাদ ব্যবস্থাপনা</strong><a href="index.php?page=dashboard">ড্যাশবোর্ড</a></div></header><main class="wrap"><h1>সংবাদ ও প্রেস রিলিজ</h1>
<?php if($error):?><div class="msg err"><?=admin_escape($error)?></div><?php endif;?><?php if($success):?><div class="msg"><?=admin_escape($success)?></div><?php endif;?>
<section class="panel"><h2>নতুন সংবাদ</h2><form method="post"><input type="hidden" name="csrf" value="<?=admin_escape(admin_csrf_token())?>"><div class="grid"><div><label>বাংলা শিরোনাম *</label><input name="title_bn" maxlength="255" required></div><div><label>English title</label><input name="title_en" maxlength="255"></div></div><label>বাংলা সারসংক্ষেপ</label><textarea name="summary_bn"></textarea><label>বাংলা বিস্তারিত</label><textarea name="body_bn"></textarea><label>English body</label><textarea name="body_en"></textarea><label>অবস্থা</label><select name="status"><option value="draft">খসড়া</option><option value="published">প্রকাশিত</option><option value="archived">আর্কাইভ</option></select><button>সংবাদ সংরক্ষণ করুন</button></form></section>
<section class="panel"><h2>সাম্প্রতিক সংবাদ</h2><div class="table"><table><thead><tr><th>শিরোনাম</th><th>অবস্থা</th><th>তারিখ</th></tr></thead><tbody><?php foreach($rows as $row):?><tr><td><?=admin_escape((string)$row['title_bn'])?></td><td><?=admin_escape((string)$row['status'])?></td><td><?=admin_escape((string)($row['published_at']??$row['created_at']))?></td></tr><?php endforeach;?><?php if(!$rows):?><tr><td colspan="3">এখনো সংবাদ নেই।</td></tr><?php endif;?></tbody></table></div></section></main></body></html>