<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/includes/personal_finance.php';
$uid=personal_finance_user_id();$pdo=personal_pdo();
$q=$pdo->prepare('SELECT id FROM personal_finance_books WHERE personal_user_id=:uid AND is_archived=0 ORDER BY is_default DESC,id LIMIT 1');$q->execute(['uid'=>$uid]);$first=(int)$q->fetchColumn();
if(!$first)$first=personal_finance_create_defaults($pdo,$uid,'আমার ব্যক্তিগত হিসাব','personal');
$bookId=(int)($_SESSION['personal_finance_book_id']??$first);
try{$book=personal_finance_book($pdo,$uid,$bookId);}catch(Throwable $e){$bookId=$first;$book=personal_finance_book($pdo,$uid,$bookId);$_SESSION['personal_finance_book_id']=$bookId;}
$error='';
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);header('Allow: POST');exit('শুধু POST অনুরোধ গ্রহণযোগ্য।');}
personal_finance_post_guard();
$transactionId=(int)($_POST['transaction_id']??0);
try{
 if($transactionId<1)throw new InvalidArgumentException('লেনদেন নির্বাচন সঠিক নয়।');
 $reversalId=personal_finance_reverse_transaction($pdo,$uid,$bookId,$transactionId);
 header('Location: /account/transactions.php?reversed='.$reversalId);exit;
}catch(Throwable $e){
 $message=$e instanceof InvalidArgumentException||$e instanceof RuntimeException?$e->getMessage():'রিভার্সাল সম্পন্ন করা যায়নি।';
 if(!($e instanceof InvalidArgumentException)&&!($e instanceof RuntimeException))error_log('Personal finance reversal: '.$e->getMessage());
 http_response_code(400);
}
?><!doctype html><html lang="bn"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>লেনদেন রিভার্সাল</title><link rel="stylesheet" href="/assets/css/admin-ui.css"></head><body><main class="container" style="max-width:760px;margin:24px auto;padding:16px"><h1>লেনদেন রিভার্সাল ব্যর্থ</h1><p role="alert"><?=personal_finance_h($message)?></p><p><a href="/account/transactions.php">লেনদেনের তালিকায় ফিরে যান</a></p></main></body></html>
