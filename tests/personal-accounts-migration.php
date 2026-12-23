<?php
declare(strict_types=1);
$dsn=(string)getenv('PERSONAL_TEST_DSN');$user=(string)getenv('PERSONAL_TEST_DB_USER');$password=(string)getenv('PERSONAL_TEST_DB_PASSWORD');
if($dsn===''||$user===''){fwrite(STDERR,"Missing isolated MySQL test configuration.\n");exit(1);}
$pdo=new PDO($dsn,$user,$password,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
$migrations=['035_personal_accounts.sql','036_personal_account_services.sql','037_personal_finance_accounting.sql','038_personal_finance_reconciliation.sql','039_personal_rate_limits.sql'];
foreach($migrations as $file){$sql=file_get_contents(__DIR__.'/../database/migrations/'.$file);if($sql===false||trim($sql)==='')throw new RuntimeException('Missing migration '.$file);$sql=preg_replace('/^\\s*--.*$/m','',$sql);$sql=preg_replace('~/\\*.*?\\*/~s','',$sql);if(!is_string($sql))throw new RuntimeException('Could not normalize migration '.$file);foreach(array_filter(array_map('trim',explode(';',$sql))) as $statement)$pdo->exec($statement);}
foreach($migrations as $file){$sql=file_get_contents(__DIR__.'/../database/migrations/'.$file);$sql=preg_replace('/^\\s*--.*$/m','',$sql);$sql=preg_replace('~/\\*.*?\\*/~s','',$sql);foreach(array_filter(array_map('trim',explode(';',$sql))) as $statement)$pdo->exec($statement);}
$required=['personal_users','personal_email_verifications','personal_password_resets','personal_security_events','personal_notifications','personal_finance_books','personal_finance_accounts','personal_finance_categories','personal_finance_transactions','personal_finance_journal_lines','personal_finance_budgets','personal_finance_assets','personal_finance_liabilities','personal_finance_savings_goals','personal_finance_bills','personal_finance_reconciliations','personal_rate_limits'];
$column=$pdo->prepare('SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name=? AND column_name=?');$column->execute(['personal_finance_bills','paid_transaction_id']);if(!(int)$column->fetchColumn())throw new RuntimeException('Missing paid bill journal link.');
$column->execute(['personal_finance_reconciliations','difference_amount']);if(!(int)$column->fetchColumn())throw new RuntimeException('Missing reconciliation difference snapshot.');
foreach($required as $table){$s=$pdo->prepare('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name=?');$s->execute([$table]);if(!(int)$s->fetchColumn())throw new RuntimeException('Missing table '.$table);}
$pdo->beginTransaction();
try{
 $email='finance-ci-'.bin2hex(random_bytes(6)).'@example.invalid';$s=$pdo->prepare("INSERT INTO personal_users (display_name,email,password_hash,status) VALUES ('Finance CI',?,?,'active')");$s->execute([$email,password_hash('CI-only-password-123',PASSWORD_DEFAULT)]);$uid=(int)$pdo->lastInsertId();
 $b=$pdo->prepare("INSERT INTO personal_finance_books (personal_user_id,book_name,book_type) VALUES (?,?,'personal')");$b->execute([$uid,'CI Personal']);$book=(int)$pdo->lastInsertId();
 $a=$pdo->prepare('INSERT INTO personal_finance_accounts (personal_user_id,book_id,account_code,account_name,account_type,normal_balance) VALUES (?,?,?,?,?,?)');$a->execute([$uid,$book,'1000','Cash','asset','debit']);$cash=(int)$pdo->lastInsertId();$a->execute([$uid,$book,'4000','Income','income','credit']);$income=(int)$pdo->lastInsertId();$a->execute([$uid,$book,'5000','Expense','expense','debit']);$expense=(int)$pdo->lastInsertId();
 $t=$pdo->prepare("INSERT INTO personal_finance_transactions (personal_user_id,book_id,transaction_type,description,transaction_date,amount,status,posted_at) VALUES (?,?,'income','Test income',CURDATE(),100.00,'posted',NOW())");$t->execute([$uid,$book]);$tx=(int)$pdo->lastInsertId();
 $line=$pdo->prepare('INSERT INTO personal_finance_journal_lines (personal_user_id,book_id,transaction_id,account_id,debit,credit) VALUES (?,?,?,?,?,?)');$line->execute([$uid,$book,$tx,$cash,'100.00','0.00']);$line->execute([$uid,$book,$tx,$income,'0.00','100.00']);
 $balance=$pdo->prepare('SELECT COALESCE(SUM(debit),0)-COALESCE(SUM(credit),0) FROM personal_finance_journal_lines WHERE personal_user_id=? AND book_id=? AND transaction_id=?');$balance->execute([$uid,$book,$tx]);if(abs((float)$balance->fetchColumn())>0.00001)throw new RuntimeException('Journal is not balanced.');
 $ledger=$pdo->prepare("SELECT COALESCE(SUM(j.debit-j.credit),0) FROM personal_finance_journal_lines j JOIN personal_finance_transactions t ON t.id=j.transaction_id AND t.personal_user_id=j.personal_user_id AND t.book_id=j.book_id WHERE j.personal_user_id=? AND j.book_id=? AND j.account_id=? AND t.status='posted' AND t.transaction_date<=CURDATE()");$ledger->execute([$uid,$book,$cash]);$ledgerBalance=(float)$ledger->fetchColumn();if(abs($ledgerBalance-100.00)>0.00001)throw new RuntimeException('Reconciliation ledger balance calculation failed.');
 $rec=$pdo->prepare("INSERT INTO personal_finance_reconciliations (personal_user_id,book_id,account_id,statement_date,statement_balance,ledger_balance,difference_amount,status) VALUES (?,?,?,CURDATE(),100.00,100.00,0.00,'balanced')");$rec->execute([$uid,$book,$cash]);$recId=(int)$pdo->lastInsertId();
 $recCheck=$pdo->prepare('SELECT status,statement_balance,ledger_balance,difference_amount FROM personal_finance_reconciliations WHERE id=? AND personal_user_id=? AND book_id=?');$recCheck->execute([$recId,$uid,$book]);$recRow=$recCheck->fetch();if(!$recRow||$recRow['status']!=='balanced'||abs((float)$recRow['statement_balance']-100)>0.00001||abs((float)$recRow['ledger_balance']-100)>0.00001||abs((float)$recRow['difference_amount'])>0.00001)throw new RuntimeException('Reconciliation snapshot verification failed.');
 $duplicate=false;try{$rec->execute([$uid,$book,$cash]);}catch(PDOException $e){$duplicate=true;}if(!$duplicate)throw new RuntimeException('Duplicate account/date reconciliation was not rejected.');
 $other=$pdo->prepare('SELECT COUNT(*) FROM personal_finance_books WHERE id=? AND personal_user_id<>?');$other->execute([$book,$uid]);if((int)$other->fetchColumn()!==0)throw new RuntimeException('Book ownership scope failed.');
 $bill=$pdo->prepare("INSERT INTO personal_finance_bills (personal_user_id,book_id,bill_name,bill_type,amount,due_date,status) VALUES (?,?,?, ?,100.00,CURDATE(),'due')");$bill->execute([$uid,$book,'CI utility bill','utility']);$billId=(int)$pdo->lastInsertId();
 try{
  $lock=$pdo->prepare("SELECT amount FROM personal_finance_bills WHERE id=? AND personal_user_id=? AND book_id=? AND status='due' FOR UPDATE");$lock->execute([$billId,$uid,$book]);$billAmount=$lock->fetchColumn();if($billAmount===false)throw new RuntimeException('Bill lock failed.');
  $pay=$pdo->prepare("INSERT INTO personal_finance_transactions (personal_user_id,book_id,transaction_type,description,transaction_date,amount,status,posted_at) VALUES (?,?,'expense','CI bill payment',CURDATE(),?,'posted',NOW())");$pay->execute([$uid,$book,$billAmount]);$paymentTx=(int)$pdo->lastInsertId();
  $line->execute([$uid,$book,$paymentTx,$expense,'100.00','0.00']);$line->execute([$uid,$book,$paymentTx,$cash,'0.00','100.00']);
  $mark=$pdo->prepare("UPDATE personal_finance_bills SET status='paid',paid_at=NOW(),paid_transaction_id=? WHERE id=? AND personal_user_id=? AND book_id=? AND status='due'");$mark->execute([$paymentTx,$billId,$uid,$book]);if($mark->rowCount()!==1)throw new RuntimeException('Bill payment link failed.');
  $verify=$pdo->prepare("SELECT b.status,b.paid_transaction_id,COALESCE(SUM(j.debit),0) debits,COALESCE(SUM(j.credit),0) credits FROM personal_finance_bills b JOIN personal_finance_transactions t ON t.id=b.paid_transaction_id JOIN personal_finance_journal_lines j ON j.transaction_id=t.id WHERE b.id=? AND b.personal_user_id=? AND b.book_id=? GROUP BY b.id");$verify->execute([$billId,$uid,$book]);$paid=$verify->fetch();if(!$paid||$paid['status']!=='paid'||(int)$paid['paid_transaction_id']!==$paymentTx||abs((float)$paid['debits']-(float)$paid['credits'])>0.00001)throw new RuntimeException('Paid bill journal verification failed.');
 }catch(Throwable $e){throw $e;}

 $pdo->rollBack();
}catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}

require_once dirname(__DIR__).'/includes/personal_finance.php';
$email='reversal-ci-'.bin2hex(random_bytes(6)).'@example.invalid';
$u=$pdo->prepare("INSERT INTO personal_users (display_name,email,password_hash,status) VALUES ('Reversal CI',?,?,'active')");
$u->execute([$email,password_hash('CI-only-password-123',PASSWORD_DEFAULT)]);$reverseUid=(int)$pdo->lastInsertId();
$rb=$pdo->prepare("INSERT INTO personal_finance_books (personal_user_id,book_name,book_type) VALUES (?,?,'personal')");
$rb->execute([$reverseUid,'Reversal CI']);$reverseBook=(int)$pdo->lastInsertId();
$ra=$pdo->prepare('INSERT INTO personal_finance_accounts (personal_user_id,book_id,account_code,account_name,account_type,normal_balance) VALUES (?,?,?,?,?,?)');
$ra->execute([$reverseUid,$reverseBook,'1000','Cash','asset','debit']);$reverseCash=(int)$pdo->lastInsertId();
$ra->execute([$reverseUid,$reverseBook,'4000','Income','income','credit']);$reverseIncome=(int)$pdo->lastInsertId();
$rt=$pdo->prepare("INSERT INTO personal_finance_transactions (personal_user_id,book_id,transaction_type,description,transaction_date,amount,status,posted_at) VALUES (?,?,'income','Reversal test',CURDATE(),75.00,'posted',NOW())");
$rt->execute([$reverseUid,$reverseBook]);$originalId=(int)$pdo->lastInsertId();
$rl=$pdo->prepare('INSERT INTO personal_finance_journal_lines (personal_user_id,book_id,transaction_id,account_id,debit,credit) VALUES (?,?,?,?,?,?)');
$rl->execute([$reverseUid,$reverseBook,$originalId,$reverseCash,'75.00','0.00']);
$rl->execute([$reverseUid,$reverseBook,$originalId,$reverseIncome,'0.00','75.00']);
$reversalId=personal_finance_reverse_transaction($pdo,$reverseUid,$reverseBook,$originalId);
$verifyOriginal=$pdo->prepare('SELECT status FROM personal_finance_transactions WHERE id=? AND personal_user_id=? AND book_id=?');
$verifyOriginal->execute([$originalId,$reverseUid,$reverseBook]);
if($verifyOriginal->fetchColumn()!=='void')throw new RuntimeException('Original transaction was not marked void.');
$verifyReversal=$pdo->prepare("SELECT status,transaction_type FROM personal_finance_transactions WHERE id=? AND personal_user_id=? AND book_id=?");
$verifyReversal->execute([$reversalId,$reverseUid,$reverseBook]);$reversal=$verifyReversal->fetch();
if(!$reversal||$reversal['status']!=='posted'||$reversal['transaction_type']!=='adjustment')throw new RuntimeException('Reversal adjustment entry missing.');
$net=$pdo->prepare('SELECT COALESCE(SUM(debit),0)-COALESCE(SUM(credit),0) FROM personal_finance_journal_lines WHERE personal_user_id=? AND book_id=? AND transaction_id IN (?,?)');
$net->execute([$reverseUid,$reverseBook,$originalId,$reversalId]);
if(abs((float)$net->fetchColumn())>0.00001)throw new RuntimeException('Original plus reversal does not net to zero.');
$duplicateRejected=false;
try{personal_finance_reverse_transaction($pdo,$reverseUid,$reverseBook,$originalId);}catch(InvalidArgumentException $e){$duplicateRejected=true;}
if(!$duplicateRejected)throw new RuntimeException('Duplicate reversal was not rejected.');
$cleanup=$pdo->prepare('DELETE FROM personal_finance_journal_lines WHERE personal_user_id=? AND book_id=?');$cleanup->execute([$reverseUid,$reverseBook]);
$cleanup=$pdo->prepare('DELETE FROM personal_finance_transactions WHERE personal_user_id=? AND book_id=?');$cleanup->execute([$reverseUid,$reverseBook]);
$cleanup=$pdo->prepare('DELETE FROM personal_finance_accounts WHERE personal_user_id=? AND book_id=?');$cleanup->execute([$reverseUid,$reverseBook]);
$cleanup=$pdo->prepare('DELETE FROM personal_finance_books WHERE id=? AND personal_user_id=?');$cleanup->execute([$reverseBook,$reverseUid]);
$cleanup=$pdo->prepare('DELETE FROM personal_users WHERE id=?');$cleanup->execute([$reverseUid]);
echo "PASS: Migrations 035-038, reconciliation balance snapshot and duplicate guard, bill payment, immutable journal reversal, zero-net reversal and duplicate-reversal protection integration.\n";
