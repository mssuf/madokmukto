<?php
declare(strict_types=1);
require_once __DIR__ . '/personal_auth.php';

function personal_finance_user_id(): int
{
    $user = personal_require_login();
    return (int)$user['id'];
}
function personal_finance_book(PDO $pdo, int $userId, int $bookId): array
{
    $q=$pdo->prepare('SELECT * FROM personal_finance_books WHERE id=:book AND personal_user_id=:uid AND is_archived=0 LIMIT 1');
    $q->execute(['book'=>$bookId,'uid'=>$userId]);
    $book=$q->fetch();
    if (!$book) { http_response_code(404); exit('হিসাবের খাতা পাওয়া যায়নি।'); }
    return $book;
}
function personal_finance_create_defaults(PDO $pdo, int $userId, string $name, string $type): int
{
    $allowed=['personal','family','business','property','project','custom'];
    if (!in_array($type,$allowed,true)) $type='custom';
    $pdo->beginTransaction();
    try {
        $s=$pdo->prepare('INSERT INTO personal_finance_books (personal_user_id,book_name,book_type,is_default) VALUES (:uid,:name,:type,:default)');
        $s->execute(['uid'=>$userId,'name'=>$name,'type'=>$type,'default'=>0]);
        $bookId=(int)$pdo->lastInsertId();
        $accounts=[
          ['1000','নগদ অর্থ','asset','debit'],['1010','ব্যাংক হিসাব','asset','debit'],['1020','মোবাইল আর্থিক হিসাব','asset','debit'],
          ['2000','ঋণ ও দায়','liability','credit'],['3000','মালিকের মূলধন','equity','credit'],
          ['4000','অন্যান্য আয়','income','credit'],['5000','খাবার ও বাজার','expense','debit'],['5010','বাসা ও ইউটিলিটি','expense','debit'],
          ['5020','যাতায়াত','expense','debit'],['5030','শিক্ষা ও চিকিৎসা','expense','debit'],['5040','অন্যান্য ব্যয়','expense','debit']
        ];
        $a=$pdo->prepare('INSERT INTO personal_finance_accounts (personal_user_id,book_id,account_code,account_name,account_type,normal_balance,is_system) VALUES (:uid,:book,:code,:name,:type,:normal,1)');
        foreach($accounts as $row) $a->execute(['uid'=>$userId,'book'=>$bookId,'code'=>$row[0],'name'=>$row[1],'type'=>$row[2],'normal'=>$row[3]]);
        $cats=[
          ['বেতন','income'],['ব্যবসায়িক আয়','income'],['অন্যান্য আয়','income'],
          ['খাবার ও বাজার','expense'],['বাসা ও ইউটিলিটি','expense'],['যাতায়াত','expense'],['শিক্ষা ও চিকিৎসা','expense'],['অন্যান্য ব্যয়','expense'],['স্থানান্তর','transfer']
        ];
        $c=$pdo->prepare('INSERT INTO personal_finance_categories (personal_user_id,book_id,category_name,category_type,is_system) VALUES (:uid,:book,:name,:type,1)');
        foreach($cats as $row) $c->execute(['uid'=>$userId,'book'=>$bookId,'name'=>$row[0],'type'=>$row[1]]);
        $pdo->commit();
        return $bookId;
    } catch(Throwable $e) { if($pdo->inTransaction())$pdo->rollBack(); throw $e; }
}
function personal_finance_csrf(): string { return personal_csrf_token(); }
function personal_finance_post_guard(): void
{
    if($_SERVER['REQUEST_METHOD']!=='POST' || !personal_verify_csrf()){http_response_code(400);exit('নিরাপত্তা যাচাই ব্যর্থ হয়েছে।');}
}
function personal_finance_money($value): string
{
    if(!is_numeric($value) || (float)$value<0 || !is_finite((float)$value)) throw new InvalidArgumentException('অর্থের পরিমাণ সঠিক নয়।');
    $formatted=number_format((float)$value,2,'.','');
    if(strlen(str_replace(['.','-'],'',$formatted))>18) throw new InvalidArgumentException('অর্থের পরিমাণ সীমা অতিক্রম করেছে।');
    return $formatted;
}
function personal_finance_post_journal(PDO $pdo,int $uid,int $bookId,string $type,string $description,string $date,string $amount,array $debitAccountIds,array $creditAccountIds,?int $categoryId=null): int
{
    $totalDebit=0.0;$totalCredit=0.0;
    foreach($debitAccountIds as $id){$totalDebit+=(float)$amount;}
    foreach($creditAccountIds as $id){$totalCredit+=(float)$amount;}
    if(!$debitAccountIds || !$creditAccountIds || abs($totalDebit-$totalCredit)>0.00001) throw new InvalidArgumentException('ডেবিট ও ক্রেডিট সমান হতে হবে।');
    $check=$pdo->prepare('SELECT id FROM personal_finance_accounts WHERE id=:id AND book_id=:book AND personal_user_id=:uid AND is_active=1');
    foreach(array_merge($debitAccountIds,$creditAccountIds) as $id){$check->execute(['id'=>(int)$id,'book'=>$bookId,'uid'=>$uid]);if(!$check->fetchColumn())throw new RuntimeException('নির্বাচিত হিসাবটি এই খাতার নয়।');}
    $pdo->beginTransaction();
    try{
      $s=$pdo->prepare("INSERT INTO personal_finance_transactions (personal_user_id,book_id,category_id,transaction_type,description,transaction_date,amount,status,posted_at) VALUES (:uid,:book,:category,:type,:description,:date,:amount,'posted',NOW())");
      $s->execute(['uid'=>$uid,'book'=>$bookId,'category'=>$categoryId,'type'=>$type,'description'=>$description,'date'=>$date,'amount'=>$amount]);
      $tx=(int)$pdo->lastInsertId();
      $line=$pdo->prepare('INSERT INTO personal_finance_journal_lines (personal_user_id,book_id,transaction_id,account_id,line_description,debit,credit) VALUES (:uid,:book,:tx,:account,:description,:debit,:credit)');
      foreach($debitAccountIds as $id)$line->execute(['uid'=>$uid,'book'=>$bookId,'tx'=>$tx,'account'=>(int)$id,'description'=>$description,'debit'=>$amount,'credit'=>'0.00']);
      foreach($creditAccountIds as $id)$line->execute(['uid'=>$uid,'book'=>$bookId,'tx'=>$tx,'account'=>(int)$id,'description'=>$description,'debit'=>'0.00','credit'=>$amount]);
      $pdo->commit();return $tx;
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
}
function personal_finance_h(string $v): string{return htmlspecialchars($v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function personal_finance_header(string $title,array $book): void
{
    echo '<!doctype html><html lang="bn"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>'.personal_finance_h($title).'</title><link rel="stylesheet" href="/assets/css/admin-ui.css"></head><body><main class="container" style="max-width:1100px;margin:24px auto;padding:16px"><nav><a href="/account/finance.php">আর্থিক ড্যাশবোর্ড</a> · <a href="/account/books.php">হিসাবের খাতা</a> · <a href="/account/transactions.php">লেনদেন</a> · <a href="/account/reports.php">রিপোর্ট</a> · <a href="/account/assets.php">সম্পদ ও দায়</a> · <a href="/account/budgets.php">বাজেট ও সঞ্চয়</a> · <a href="/account/">অ্যাকাউন্ট</a></nav><h1>'.personal_finance_h($title).'</h1><p>বর্তমান খাতা: <strong>'.personal_finance_h((string)$book['book_name']).'</strong> · '.personal_finance_h((string)$book['currency']).'</p>';
}
function personal_finance_footer(): void{echo '</main></body></html>';}
