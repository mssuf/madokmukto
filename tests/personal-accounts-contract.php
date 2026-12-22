<?php
declare(strict_types=1);
$root=dirname(__DIR__);
$files=['auth'=>'includes/personal_auth.php','migration035'=>'database/migrations/035_personal_accounts.sql','migration036'=>'database/migrations/036_personal_account_services.sql','migration037'=>'database/migrations/037_personal_finance_accounting.sql','migration038'=>'database/migrations/038_personal_finance_reconciliation.sql','finance'=>'includes/personal_finance.php','books'=>'account/books.php','dashboard'=>'account/finance.php','newTransaction'=>'account/transaction-new.php','transactions'=>'account/transactions.php','reverse'=>'account/transaction-reverse.php','reports'=>'account/reports.php','assets'=>'account/assets.php','budgets'=>'account/budgets.php','bills'=>'account/bills.php','ledger'=>'account/ledger.php','reconciliation'=>'account/reconciliation.php','export'=>'account/export.php','accountHome'=>'account/index.php','register'=>'account/register.php','login'=>'account/login.php'];
$source=[];foreach($files as $key=>$path){$source[$key]=file_get_contents($root.'/'.$path);if(!is_string($source[$key])){fwrite(STDERR,'FAIL: missing '.$path.PHP_EOL);exit(1);}}
$authCode='';foreach(token_get_all($source['auth']) as $token){if(is_array($token)&&($token[0]===T_COMMENT||$token[0]===T_DOC_COMMENT))continue;$authCode.=is_array($token)?$token[1]:$token;}
$reverseLintOutput=[];$reverseLintStatus=1;exec(escapeshellarg(PHP_BINARY).' -l '.escapeshellarg($root.'/account/transaction-reverse.php'),$reverseLintOutput,$reverseLintStatus);
$checks=[
'dedicated personal session'=>strpos($source['auth'],"session_name('madokmukto_personal')")!==false,
'finance book table'=>strpos($source['migration037'],'CREATE TABLE IF NOT EXISTS personal_finance_books')!==false,
'multi-book ownership'=>strpos($source['migration037'],'personal_user_id BIGINT UNSIGNED NOT NULL')!==false&&strpos($source['books'],'personal_user_id=:uid')!==false,
'separate account chart per book'=>strpos($source['migration037'],'uq_pfa_book_code')!==false,
'double-entry journal lines'=>strpos($source['migration037'],'personal_finance_journal_lines')!==false&&strpos($source['finance'],'personal_finance_post_journal')!==false,
'journal account ownership check'=>strpos($source['finance'],'book_id=:book AND personal_user_id=:uid')!==false,
'journal category ownership and type check'=>strpos($source['finance'],'SELECT category_type FROM personal_finance_categories WHERE id=:id AND personal_user_id=:uid AND book_id=:book AND is_active=1')!==false&&strpos($source['finance'],'$categoryType!==$type')!==false,
'income debit asset and credit income'=>strpos($source['finance'],"\$type==='income'")!==false&&strpos($source['finance'],"\$types[1]!=='income'")!==false,
'expense debit expense and credit asset'=>strpos($source['finance'],"\$types[0]!=='expense'")!==false,
'transfer requires two asset accounts'=>strpos($source['finance'],"\$type==='transfer'")!==false,
'money input decimal validation'=>strpos($source['finance'],'/^[0-9]{1,16}(?:\\.[0-9]{1,2})?$/')!==false,
'CSRF protection for finance writes'=>strpos($source['finance'],'personal_finance_post_guard')!==false,
'book-scoped transaction register'=>strpos($source['transactions'],'personal_user_id=:uid AND t.book_id=:book')!==false,
'active book selection is revalidated against owner and archive status'=>strpos($source['transactions'],'personal_user_id=:uid AND is_archived=0 LIMIT 1')!==false&&strpos($source['transactions'],'if(!$book){$bookId=$first;')!==false,
'transaction date filters reject invalid and reversed ranges'=>strpos($source['transactions'],"DateTime::createFromFormat('!Y-m-d',\$value)")!==false&&strpos($source['transactions'],'$from>$to')!==false&&strpos($source['transactions'],'http_response_code(400)')!==false,
'report date filters reject invalid and reversed ranges'=>strpos($source['reports'],"DateTime::createFromFormat('!Y-m-d',\$value)")!==false&&strpos($source['reports'],'$from>$to')!==false&&strpos($source['reports'],'http_response_code(400)')!==false,
'asset and liability registers'=>strpos($source['migration037'],'personal_finance_assets')!==false&&strpos($source['migration037'],'personal_finance_liabilities')!==false,
'budget and savings goals'=>strpos($source['migration037'],'personal_finance_budgets')!==false&&strpos($source['migration037'],'personal_finance_savings_goals')!==false,
'bill tracking'=>strpos($source['migration037'],'personal_finance_bills')!==false&&strpos($source['bills'],'personal_finance_post_guard')!==false,
'bill payment posts a linked expense journal atomically'=>strpos($source['migration037'],'paid_transaction_id BIGINT UNSIGNED NULL')!==false&&strpos($source['finance'],'function personal_finance_pay_bill')!==false&&strpos($source['finance'],'FOR UPDATE')!==false&&strpos($source['finance'],'paid_transaction_id=:tx')!==false&&strpos($source['bills'],'personal_finance_pay_bill')!==false,
'financial reports and trial balance'=>strpos($source['reports'],'ট্রায়াল ব্যালেন্স')!==false&&strpos($source['reports'],'$td-$tc')!==false,
'ledger debit/credit totals respect posted date range'=>strpos($source['reports'],'CASE WHEN t.id IS NOT NULL THEN j.debit ELSE 0 END')!==false&&strpos($source['reports'],'CASE WHEN t.id IS NOT NULL THEN j.credit ELSE 0 END')!==false,
'reconciliation migration adds owner scoped immutable statement snapshots'=>strpos($source['migration038'],'personal_finance_reconciliations')!==false&&strpos($source['migration038'],'UNIQUE KEY uq_pfr_account_statement_date')!==false,
'reconciliation is owner book and asset account scoped with posted ledger cutoff'=>strpos($source['reconciliation'],'personal_user_id=:uid AND book_id=:book')!==false&&strpos($source['reconciliation'],"account_type='asset'")!==false&&strpos($source['reconciliation'],"t.status='posted'")!==false&&strpos($source['reconciliation'],'t.transaction_date<=:date')!==false&&strpos($source['reconciliation'],'personal_finance_post_guard')!==false,
'reconciliation snapshots preserve mismatch without auto journal adjustment'=>strpos($source['reconciliation'],'difference_amount')!==false&&strpos($source['reconciliation'],'কোনো স্বয়ংক্রিয় সমন্বয় করা হয়নি')!==false,
'finance dashboard linked from account home'=>strpos($source['accountHome'],'/account/finance.php')!==false,
'general ledger provides opening and closing balances'=>strpos($source['ledger'],'opening_debit')!==false&&strpos($source['ledger'],'period_debit')!==false&&strpos($source['ledger'],'সমাপনী মোট')!==false,
'ledger-based balance sheet includes assets liabilities equity and retained earnings'=>strpos($source['reports'],'$ledgerAssets')!==false&&strpos($source['reports'],'$ledgerLiabilities')!==false&&strpos($source['reports'],'$ledgerEquity')!==false&&strpos($source['reports'],'$retainedEarnings=$earnedIncome-$incurredExpense')!==false&&strpos($source['reports'],'$balanceDifference=$ledgerAssets-$totalLiabilitiesEquity')!==false,
'cash flow summary is owner and book scoped and limited to posted default cash accounts'=>strpos($source['reports'],"a.account_code IN ('1000','1010','1020')")!==false&&strpos($source['reports'],"t.status='posted'")!==false&&strpos($source['reports'],'j.personal_user_id=:uid AND j.book_id=:book')!==false&&strpos($source['reports'],'$cashNet')!==false,
'balance sheet clearly discloses informational asset and liability registers are excluded'=>strpos($source['reports'],'আলাদা সম্পদ/দায় রেজিস্টারের তথ্য এখানে স্বয়ংক্রিয়ভাবে যোগ করা হয় না')!==false,
'CSV exports are owner scoped and protected from formula injection'=>strpos($source['export'],'personal_user_id=:uid AND t.book_id=:book')!==false&&strpos($source['export'],'function personal_csv_cell')!==false&&strpos($source['export'],'preg_match')!==false&&strpos($source['export'],'=+@-')!==false&&strpos($source['export'],'text/csv; charset=UTF-8')!==false,
'transaction reversal endpoint PHP syntax'=>($reverseLintStatus===0),
'posted transactions reverse through balanced immutable journal entries'=>strpos($source['finance'],'function personal_finance_reverse_transaction')!==false&&strpos($source['finance'],'FOR UPDATE')!==false&&strpos($source['finance'],"SET status='void',voided_at=NOW()")!==false&&strpos($source['finance'],"'adjustment'")!==false&&strpos($source['reverse'],'personal_finance_post_guard')!==false&&strpos($source['reverse'],'personal_finance_reverse_transaction')!==false&&strpos($source['transactions'],'transaction-reverse.php')!==false,
'legacy user auth remains isolated'=>strpos($authCode,'admin_users')===false
];
foreach($checks as $name=>$passed){if(!$passed){fwrite(STDERR,'FAIL: '.$name.PHP_EOL);exit(1);}}
echo 'PASS: '.count($checks).' Personal Finance architecture contracts'.PHP_EOL;
