<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/includes/personal_finance.php';
$uid=personal_finance_user_id();$pdo=personal_pdo();
$q=$pdo->prepare('SELECT id FROM personal_finance_books WHERE personal_user_id=:uid AND is_archived=0 ORDER BY is_default DESC,id LIMIT 1');$q->execute(['uid'=>$uid]);$first=(int)$q->fetchColumn();
if(!$first)$first=personal_finance_create_defaults($pdo,$uid,'আমার ব্যক্তিগত হিসাব','personal');
$bookId=(int)($_SESSION['personal_finance_book_id']??$first);$book=personal_finance_book($pdo,$uid,$bookId);
$from=(string)($_GET['from']??date('Y-01-01'));$to=(string)($_GET['to']??date('Y-m-d'));$kind=(string)($_GET['kind']??'transactions');
$isDate=function($v){$d=DateTime::createFromFormat('!Y-m-d',$v);return $d&&$d->format('Y-m-d')===$v;};
if(!$isDate($from)||!$isDate($to)||$from>$to){http_response_code(400);exit('তারিখের সীমা সঠিক নয়।');}
if(!in_array($kind,['transactions','ledger'],true)){http_response_code(400);exit('Export ধরন সঠিক নয়।');}
function personal_csv_cell($value): string{$v=(string)$value;if($v!==''&&preg_match('/^[\s]*[=+@-]/u',$v))$v="'".$v;return $v;}
$filename='personal-'.$kind.'-'.$from.'-'.$to.'.csv';
header('Content-Type: text/csv; charset=UTF-8');header('Content-Disposition: attachment; filename="'.$filename.'"');header('X-Content-Type-Options: nosniff');header('Cache-Control: private, no-store');
$out=fopen('php://output','w');if($out===false)exit;fwrite($out,"\xEF\xBB\xBF");
if($kind==='transactions'){
 fputcsv($out,['তারিখ','ধরন','বিবরণ','ক্যাটাগরি','পরিমাণ','মুদ্রা','অবস্থা']);
 $s=$pdo->prepare("SELECT t.transaction_date,t.transaction_type,t.description,c.category_name,t.amount,t.currency,t.status FROM personal_finance_transactions t LEFT JOIN personal_finance_categories c ON c.id=t.category_id AND c.personal_user_id=t.personal_user_id AND c.book_id=t.book_id WHERE t.personal_user_id=:uid AND t.book_id=:book AND t.transaction_date BETWEEN :from AND :to ORDER BY t.transaction_date,t.id");$s->execute(['uid'=>$uid,'book'=>$bookId,'from'=>$from,'to'=>$to]);
 while($r=$s->fetch(PDO::FETCH_NUM)){foreach($r as &$v)$v=personal_csv_cell($v);unset($v);fputcsv($out,$r);}
}else{
 fputcsv($out,['তারিখ','লেনদেন ID','হিসাব কোড','হিসাবের নাম','ডেবিট','ক্রেডিট','বিবরণ']);
 $s=$pdo->prepare("SELECT t.transaction_date,t.id,a.account_code,a.account_name,j.debit,j.credit,COALESCE(j.line_description,t.description) FROM personal_finance_journal_lines j JOIN personal_finance_transactions t ON t.id=j.transaction_id AND t.personal_user_id=j.personal_user_id AND t.book_id=j.book_id JOIN personal_finance_accounts a ON a.id=j.account_id AND a.personal_user_id=j.personal_user_id AND a.book_id=j.book_id WHERE j.personal_user_id=:uid AND j.book_id=:book AND t.transaction_date BETWEEN :from AND :to AND t.status='posted' ORDER BY t.transaction_date,t.id,j.id");$s->execute(['uid'=>$uid,'book'=>$bookId,'from'=>$from,'to'=>$to]);
 while($r=$s->fetch(PDO::FETCH_NUM)){foreach($r as &$v)$v=personal_csv_cell($v);unset($v);fputcsv($out,$r);}
}
fclose($out);exit;
