<?php
declare(strict_types=1);
require_once __DIR__ . '/personal_auth.php';
function personal_finance_user_id(): int { $user=personal_require_login();return (int)$user['id']; }
function personal_finance_book(PDO $pdo,int $userId,int $bookId): array
{
 $q=$pdo->prepare('SELECT * FROM personal_finance_books WHERE id=:book AND personal_user_id=:uid AND is_archived=0 LIMIT 1');$q->execute(['book'=>$bookId,'uid'=>$userId]);$book=$q->fetch();
 if(!$book){http_response_code(404);exit('হিসাবের খাতা পাওয়া যায়নি।');}return $book;
}
function personal_finance_create_defaults(PDO $pdo,int $userId,string $name,string $type): int
{
 $allowed=['personal','family','business','property','project','custom'];if(!in_array($type,$allowed,true))$type='custom';
 $check=$pdo->prepare('SELECT COUNT(*) FROM personal_finance_books WHERE personal_user_id=:uid AND is_default=1');$check->execute(['uid'=>$userId]);$makeDefault=(int)$check->fetchColumn()===0?1:0;
 $pdo->beginTransaction();
 try{
  $s=$pdo->prepare('INSERT INTO personal_finance_books (personal_user_id,book_name,book_type,is_default) VALUES (:uid,:name,:type,:default)');$s->execute(['uid'=>$userId,'name'=>$name,'type'=>$type,'default'=>$makeDefault]);$bookId=(int)$pdo->lastInsertId();
  $accounts=[['1000','নগদ অর্থ','asset','debit'],['1010','ব্যাংক হিসাব','asset','debit'],['1020','মোবাইল আর্থিক হিসাব','asset','debit'],['2000','ঋণ ও দায়','liability','credit'],['3000','মালিকের মূলধন','equity','credit'],['4000','অন্যান্য আয়','income','credit'],['5000','খাবার ও বাজার','expense','debit'],['5010','বাসা ও ইউটিলিটি','expense','debit'],['5020','যাতায়াত','expense','debit'],['5030','শিক্ষা ও চিকিৎসা','expense','debit'],['5040','অন্যান্য ব্যয়','expense','debit']];
  $a=$pdo->prepare('INSERT INTO personal_finance_accounts (personal_user_id,book_id,account_code,account_name,account_type,normal_balance,is_system) VALUES (:uid,:book,:code,:name,:type,:normal,1)');
  foreach($accounts as $r)$a->execute(['uid'=>$userId,'book'=>$bookId,'code'=>$r[0],'name'=>$r[1],'type'=>$r[2],'normal'=>$r[3]]);
  $cats=[['বেতন','income'],['ব্যবসায়িক আয়','income'],['অন্যান্য আয়','income'],['খাবার ও বাজার','expense'],['বাসা ও ইউটিলিটি','expense'],['যাতায়াত','expense'],['শিক্ষা ও চিকিৎসা','expense'],['অন্যান্য ব্যয়','expense'],['স্থানান্তর','transfer']];
  $c=$pdo->prepare('INSERT INTO personal_finance_categories (personal_user_id,book_id,category_name,category_type,is_system) VALUES (:uid,:book,:name,:type,1)');
  foreach($cats as $r)$c->execute(['uid'=>$userId,'book'=>$bookId,'name'=>$r[0],'type'=>$r[1]]);
  $pdo->commit();return $bookId;
 }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
}
function personal_finance_csrf(): string{return personal_csrf_token();}
function personal_finance_post_guard(): void{if($_SERVER['REQUEST_METHOD']!=='POST'||!personal_verify_csrf()){http_response_code(400);exit('নিরাপত্তা যাচাই ব্যর্থ হয়েছে।');}}
function personal_finance_money($value): string
{
 $raw=trim((string)$value);if(!preg_match('/^[0-9]{1,16}(?:\.[0-9]{1,2})?$/',$raw))throw new InvalidArgumentException('অর্থের পরিমাণ সঠিক নয়।');
 $parts=explode('.',$raw,2);$whole=ltrim($parts[0],'0');if($whole==='')$whole='0';$fraction=isset($parts[1])?str_pad($parts[1],2,'0'): '00';return $whole.'.'.$fraction;
}
function personal_finance_post_journal(PDO $pdo,int $uid,int $bookId,string $type,string $description,string $date,string $amount,array $debitAccountIds,array $creditAccountIds,int $categoryId=0): int
{
 if(count($debitAccountIds)!==1||count($creditAccountIds)!==1||(int)$debitAccountIds[0]===(int)$creditAccountIds[0])throw new InvalidArgumentException('প্রতিটি এন্ট্রিতে একটি ডেবিট ও একটি পৃথক ক্রেডিট হিসাব নির্বাচন করুন।');
 $accountQ=$pdo->prepare('SELECT id,account_type FROM personal_finance_accounts WHERE id=:id AND book_id=:book AND personal_user_id=:uid AND is_active=1');$types=[];
 foreach([$debitAccountIds[0],$creditAccountIds[0]] as $id){$accountQ->execute(['id'=>(int)$id,'book'=>$bookId,'uid'=>$uid]);$row=$accountQ->fetch();if(!$row)throw new RuntimeException('নির্বাচিত হিসাবটি এই খাতার নয়।');$types[]=$row['account_type'];}
 if($type==='income'&&($types[0]!=='asset'||$types[1]!=='income'))throw new InvalidArgumentException('আয়ের জন্য ডেবিটে নগদ/ব্যাংক এবং ক্রেডিটে আয় হিসাব নির্বাচন করুন।');
 if($type==='expense'&&($types[0]!=='expense'||$types[1]!=='asset'))throw new InvalidArgumentException('ব্যয়ের জন্য ডেবিটে ব্যয় এবং ক্রেডিটে নগদ/ব্যাংক হিসাব নির্বাচন করুন।');
 if($type==='transfer'&&($types[0]!=='asset'||$types[1]!=='asset'))throw new InvalidArgumentException('স্থানান্তরের উভয় পাশেই সম্পদধর্মী হিসাব নির্বাচন করুন।');
 if($type==='opening'&&($types[0]!=='asset'||$types[1]!=='equity'))throw new InvalidArgumentException('প্রারম্ভিক ব্যালেন্সের জন্য ডেবিটে সম্পদ এবং ক্রেডিটে মূলধন হিসাব নির্বাচন করুন।');
 if($categoryId>0){
  $categoryQ=$pdo->prepare('SELECT category_type FROM personal_finance_categories WHERE id=:id AND personal_user_id=:uid AND book_id=:book AND is_active=1 LIMIT 1');
  $categoryQ->execute(['id'=>$categoryId,'uid'=>$uid,'book'=>$bookId]);$categoryType=$categoryQ->fetchColumn();
  if($categoryType===false||$categoryType!==$type)throw new InvalidArgumentException('নির্বাচিত ক্যাটাগরিটি এই খাতা বা লেনদেনের ধরনের জন্য বৈধ নয়।');
 }
 $pdo->beginTransaction();
 try{
  $s=$pdo->prepare("INSERT INTO personal_finance_transactions (personal_user_id,book_id,category_id,transaction_type,description,transaction_date,amount,status,posted_at) VALUES (:uid,:book,:category,:type,:description,:date,:amount,'posted',NOW())");
  $s->execute(['uid'=>$uid,'book'=>$bookId,'category'=>$categoryId>0?$categoryId:null,'type'=>$type,'description'=>$description,'date'=>$date,'amount'=>$amount]);$tx=(int)$pdo->lastInsertId();
  $line=$pdo->prepare('INSERT INTO personal_finance_journal_lines (personal_user_id,book_id,transaction_id,account_id,line_description,debit,credit) VALUES (:uid,:book,:tx,:account,:description,:debit,:credit)');
  $line->execute(['uid'=>$uid,'book'=>$bookId,'tx'=>$tx,'account'=>(int)$debitAccountIds[0],'description'=>$description,'debit'=>$amount,'credit'=>'0.00']);
  $line->execute(['uid'=>$uid,'book'=>$bookId,'tx'=>$tx,'account'=>(int)$creditAccountIds[0],'description'=>$description,'debit'=>'0.00','credit'=>$amount]);
  $pdo->commit();return $tx;
 }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
}

function personal_finance_pay_bill(PDO $pdo,int $uid,int $bookId,int $billId,int $paymentAccountId): int
{
 $pdo->beginTransaction();
 try{
  $billQ=$pdo->prepare("SELECT id,bill_name,amount,status FROM personal_finance_bills WHERE id=:id AND personal_user_id=:uid AND book_id=:book AND status IN ('due','overdue') FOR UPDATE");
  $billQ->execute(['id'=>$billId,'uid'=>$uid,'book'=>$bookId]);$bill=$billQ->fetch();
  if(!$bill)throw new InvalidArgumentException('বিলটি পাওয়া যায়নি অথবা ইতোমধ্যে পরিশোধ হয়েছে।');
  $accountQ=$pdo->prepare("SELECT id FROM personal_finance_accounts WHERE id=:id AND personal_user_id=:uid AND book_id=:book AND account_type='asset' AND is_active=1 LIMIT 1");
  $accountQ->execute(['id'=>$paymentAccountId,'uid'=>$uid,'book'=>$bookId]);if(!$accountQ->fetchColumn())throw new InvalidArgumentException('পরিশোধের জন্য নিজের খাতার সক্রিয় নগদ/ব্যাংক হিসাব নির্বাচন করুন।');
  $expenseQ=$pdo->prepare("SELECT id FROM personal_finance_accounts WHERE personal_user_id=:uid AND book_id=:book AND account_type='expense' AND is_active=1 ORDER BY account_code LIMIT 1");
  $expenseQ->execute(['uid'=>$uid,'book'=>$bookId]);$expenseId=(int)$expenseQ->fetchColumn();if(!$expenseId)throw new RuntimeException('এই খাতায় কোনো সক্রিয় ব্যয় হিসাব নেই।');
  $amount=(string)$bill['amount'];$description='বিল পরিশোধ: '.$bill['bill_name'];
  $txQ=$pdo->prepare("INSERT INTO personal_finance_transactions (personal_user_id,book_id,transaction_type,description,transaction_date,amount,status,posted_at) VALUES (:uid,:book,'expense',:description,CURDATE(),:amount,'posted',NOW())");
  $txQ->execute(['uid'=>$uid,'book'=>$bookId,'description'=>$description,'amount'=>$amount]);$txId=(int)$pdo->lastInsertId();
  $line=$pdo->prepare('INSERT INTO personal_finance_journal_lines (personal_user_id,book_id,transaction_id,account_id,line_description,debit,credit) VALUES (:uid,:book,:tx,:account,:description,:debit,:credit)');
  $line->execute(['uid'=>$uid,'book'=>$bookId,'tx'=>$txId,'account'=>$expenseId,'description'=>$description,'debit'=>$amount,'credit'=>'0.00']);
  $line->execute(['uid'=>$uid,'book'=>$bookId,'tx'=>$txId,'account'=>$paymentAccountId,'description'=>$description,'debit'=>'0.00','credit'=>$amount]);
  $paid=$pdo->prepare("UPDATE personal_finance_bills SET status='paid',paid_at=NOW(),paid_transaction_id=:tx WHERE id=:id AND personal_user_id=:uid AND book_id=:book AND status IN ('due','overdue')");
  $paid->execute(['tx'=>$txId,'id'=>$billId,'uid'=>$uid,'book'=>$bookId]);if($paid->rowCount()!==1)throw new RuntimeException('বিলের অবস্থা পরিবর্তন করা যায়নি।');
  $pdo->commit();return $txId;
 }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
}

function personal_finance_h(string $v): string{return htmlspecialchars($v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}


/**
 * Reverse a posted transaction without deleting its immutable journal history.
 * The original is marked void and a balanced adjustment entry is posted with
 * every original debit/credit side swapped, in one database transaction.
 */
function personal_finance_reverse_transaction(PDO $pdo,int $uid,int $bookId,int $transactionId): int
{
 $pdo->beginTransaction();
 try{
  $txQ=$pdo->prepare("SELECT id,transaction_type,description,transaction_date,amount,status FROM personal_finance_transactions WHERE id=:id AND personal_user_id=:uid AND book_id=:book FOR UPDATE");
  $txQ->execute(['id'=>$transactionId,'uid'=>$uid,'book'=>$bookId]);$original=$txQ->fetch();
  if(!$original||$original['status']!=='posted')throw new InvalidArgumentException('লেনদেনটি পাওয়া যায়নি অথবা ইতোমধ্যে বাতিল/রিভার্স করা হয়েছে।');
  $lineQ=$pdo->prepare('SELECT account_id,line_description,debit,credit FROM personal_finance_journal_lines WHERE transaction_id=:id AND personal_user_id=:uid AND book_id=:book ORDER BY id');
  $lineQ->execute(['id'=>$transactionId,'uid'=>$uid,'book'=>$bookId]);$lines=$lineQ->fetchAll();
  if(count($lines)<2)throw new RuntimeException('মূল লেনদেনের জার্নাল অসম্পূর্ণ; নিরাপদে রিভার্স করা যাচ্ছে না।');
  $debits=0.0;$credits=0.0;
  foreach($lines as $line){$debits+=(float)$line['debit'];$credits+=(float)$line['credit'];}
  if(abs($debits-$credits)>0.00001||$debits<=0)throw new RuntimeException('মূল জার্নাল ব্যালেন্সড নয়; রিভার্স করা যাচ্ছে না।');
  $description='রিভার্সাল #'.$transactionId.' — '.$original['description'];
  if(personal_utf8_length($description)>500){preg_match('/^(.{1,490})/us',$description,$match);$description=(string)($match[1]??'রিভার্সাল #'.$transactionId).'…';}
  $newQ=$pdo->prepare("INSERT INTO personal_finance_transactions (personal_user_id,book_id,transaction_type,description,transaction_date,amount,status,posted_at) VALUES (:uid,:book,'adjustment',:description,CURDATE(),:amount,'posted',NOW())");
  $newQ->execute(['uid'=>$uid,'book'=>$bookId,'description'=>$description,'amount'=>number_format($debits,2,'.','')]);$reversalId=(int)$pdo->lastInsertId();
  $insert=$pdo->prepare('INSERT INTO personal_finance_journal_lines (personal_user_id,book_id,transaction_id,account_id,line_description,debit,credit) VALUES (:uid,:book,:tx,:account,:description,:debit,:credit)');
  foreach($lines as $line){
   $insert->execute(['uid'=>$uid,'book'=>$bookId,'tx'=>$reversalId,'account'=>(int)$line['account_id'],'description'=>'রিভার্সাল: '.(string)$line['line_description'],'debit'=>(string)$line['credit'],'credit'=>(string)$line['debit']]);
  }
  $void=$pdo->prepare("UPDATE personal_finance_transactions SET status='void',voided_at=NOW() WHERE id=:id AND personal_user_id=:uid AND book_id=:book AND status='posted'");
  $void->execute(['id'=>$transactionId,'uid'=>$uid,'book'=>$bookId]);if($void->rowCount()!==1)throw new RuntimeException('মূল লেনদেনের অবস্থা পরিবর্তন করা যায়নি।');
  personal_security_event($pdo,$uid,'finance_reversal','লেনদেন #'.$transactionId.' রিভার্স করা হয়েছে; নতুন এন্ট্রি #'.$reversalId);
  $pdo->commit();return $reversalId;
 }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
}
