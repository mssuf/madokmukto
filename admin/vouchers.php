<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/admin_auth.php';
require_once dirname(__DIR__) . '/includes/admin_layout.php';
$user = admin_require_login();
$canCreate = admin_role_can((string)$user['role'],'finance.journal.create');
$canReview = admin_role_can((string)$user['role'],'finance.journal.review');
if (!$canCreate && !$canReview) { http_response_code(403); exit('এই বিভাগের জন্য আপনার অনুমতি নেই।'); }
header('Cache-Control: private, no-store');
header('Pragma: no-cache');
header('X-Content-Type-Options: nosniff');
$pdo = admin_pdo();
$error = '';
$success = '';
function voucher_to_paisa($value): int {
    $value = trim((string)$value);
    if (!preg_match('/^(0|[1-9][0-9]{0,9})(\\.[0-9]{1,2})?$/',$value)) throw new InvalidArgumentException('টাকার পরিমাণ সঠিক নয়।');
    $parts = explode('.',$value);
    $fraction = isset($parts[1]) ? str_pad($parts[1],2,'0') : '00';
    return ((int)$parts[0] * 100) + (int)$fraction;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!admin_verify_csrf()) {
        $error = 'সেশন যাচাই হয়নি। পেজ রিফ্রেশ করে আবার চেষ্টা করুন।';
    } else {
        $action = (string)($_POST['action'] ?? '');
        try {
            if ($action === 'create' && $canCreate) {
                $date = (string)($_POST['entry_date'] ?? '');
                $type = (string)($_POST['voucher_type'] ?? 'journal');
                $description = trim((string)($_POST['description'] ?? ''));
                $reference = trim((string)($_POST['reference_no'] ?? ''));
                $dateObject = DateTime::createFromFormat('!Y-m-d', $date);
                if (!$dateObject || $dateObject->format('Y-m-d') !== $date || !in_array($type,['receipt','payment','journal','contra'],true) || $description === '' || mb_strlen($description)>2000 || mb_strlen($reference)>120) throw new InvalidArgumentException('ভাউচারের তারিখ, ধরন ও বিবরণ সঠিকভাবে দিন।');
                $ids = $_POST['account_id'] ?? [];
                $debits = $_POST['debit'] ?? [];
                $credits = $_POST['credit'] ?? [];
                $memos = $_POST['line_description'] ?? [];
                if (!is_array($ids)||!is_array($debits)||!is_array($credits)||!is_array($memos)) throw new InvalidArgumentException('জার্নাল লাইন সঠিক নয়।');
                $lines=[];$totalDebit=0;$totalCredit=0;
                $count=max(count($ids),count($debits),count($credits),count($memos));
                if ($count<2 || $count>40) throw new InvalidArgumentException('কমপক্ষে ২টি এবং সর্বোচ্চ ৪০টি জার্নাল লাইন দিন।');
                for($i=0;$i<$count;$i++){
                    $accountId=(int)($ids[$i]??0);$debitRaw=trim((string)($debits[$i]??''));$creditRaw=trim((string)($credits[$i]??''));
                    if($accountId===0 && $debitRaw==='' && $creditRaw==='') continue;
                    if($accountId<1) throw new InvalidArgumentException('প্রতিটি জার্নাল লাইনে হিসাবের খাত নির্বাচন করুন।');
                    $debit=$debitRaw===''?0:voucher_to_paisa($debitRaw);$credit=$creditRaw===''?0:voucher_to_paisa($creditRaw);
                    if(($debit>0 && $credit>0)||($debit===0 && $credit===0)) throw new InvalidArgumentException('প্রতি লাইনে Debit অথবা Credit—একটি মাত্র পরিমাণ দিতে হবে।');
                    $totalDebit += $debit;$totalCredit += $credit;
                    $lines[]=['account'=>$accountId,'debit'=>$debit,'credit'=>$credit,'memo'=>substr(trim((string)($memos[$i]??'')),0,500)];
                }
                if(count($lines)<2 || $totalDebit<1 || $totalDebit!==$totalCredit) throw new InvalidArgumentException('মোট Debit ও Credit সমান হতে হবে এবং অন্তত দুইটি কার্যকর লাইন থাকতে হবে।');
                $accountCheck=$pdo->prepare('SELECT id FROM chart_of_accounts WHERE id=:id AND is_active=1 AND is_group=0');
                foreach($lines as $line){$accountCheck->execute(['id'=>$line['account']]);if(!$accountCheck->fetchColumn())throw new InvalidArgumentException('নির্বাচিত হিসাবের খাতটি সক্রিয় Ledger Account নয়।');}
                $pdo->beginTransaction();
                $voucherNo='MMF-'.strtoupper($type).'-'.date('Ymd').'-'.strtoupper(bin2hex(random_bytes(3)));
                $insert=$pdo->prepare("INSERT INTO journal_entries(voucher_no,voucher_type,entry_date,description,reference_no,status,created_by) VALUES(:voucher,:type,:date,:description,:reference,'pending',:admin)");
                $insert->execute(['voucher'=>$voucherNo,'type'=>$type,'date'=>$date,'description'=>$description,'reference'=>$reference?:null,'admin'=>(int)$user['id']]);
                $entryId=(int)$pdo->lastInsertId();
                $lineInsert=$pdo->prepare('INSERT INTO journal_lines(journal_entry_id,account_id,line_description,debit_amount,credit_amount,line_no) VALUES(:entry,:account,:memo,:debit,:credit,:line_no)');
                foreach($lines as $index=>$line){$lineInsert->execute(['entry'=>$entryId,'account'=>$line['account'],'memo'=>$line['memo']?:null,'debit'=>number_format($line['debit']/100,2,'.',''),'credit'=>number_format($line['credit']/100,2,'.',''),'line_no'=>$index+1]);}
                admin_audit_required($pdo,(int)$user['id'],'journal_voucher_submitted','journal_entry',$entryId);
                $pdo->commit();
                $success='ভাউচার '.$voucherNo.' অনুমোদনের জন্য জমা হয়েছে।';
            } elseif (($action === 'approve' || $action === 'reject') && $canReview) {
                $entryId=(int)($_POST['entry_id']??0);
                $note=trim((string)($_POST['review_note']??''));
                $stmt=$pdo->prepare('SELECT created_by,status FROM journal_entries WHERE id=:id FOR UPDATE');
                $pdo->beginTransaction();$stmt->execute(['id'=>$entryId]);$entry=$stmt->fetch();
                if(!$entry || $entry['status']!=='pending') throw new InvalidArgumentException('এই ভাউচারটি আর পর্যালোচনার জন্য অপেক্ষমাণ নয়।');
                if((int)$entry['created_by']===(int)$user['id']) throw new InvalidArgumentException('নিজের তৈরি ভাউচার নিজে অনুমোদন করা যাবে না।');
                $balanceCheck=$pdo->prepare('SELECT COUNT(*) AS line_count,CAST(COALESCE(SUM(debit_amount),0)*100 AS UNSIGNED) AS debit_paisa,CAST(COALESCE(SUM(credit_amount),0)*100 AS UNSIGNED) AS credit_paisa FROM journal_lines WHERE journal_entry_id=:id');
                $balanceCheck->execute(['id'=>$entryId]);$balance=$balanceCheck->fetch();
                if(!$balance || (int)$balance['line_count']<2 || (int)$balance['debit_paisa']<1 || (int)$balance['debit_paisa']!==(int)$balance['credit_paisa']) throw new InvalidArgumentException('ভাউচারের Debit/Credit সমতা যাচাই হয়নি; অনুমোদন বন্ধ রাখা হয়েছে।');
                $newStatus=$action==='approve'?'posted':'rejected';
                $update=$pdo->prepare('UPDATE journal_entries SET status=:status,reviewed_by=:reviewer,review_note=:note,reviewed_at=NOW(),posted_at=IF(:posted_status="posted",NOW(),NULL) WHERE id=:id AND status="pending"');
                $update->execute(['status'=>$newStatus,'reviewer'=>(int)$user['id'],'note'=>$note?:null,'posted_status'=>$newStatus,'id'=>$entryId]);
                if($update->rowCount()!==1) throw new InvalidArgumentException('ভাউচারের অবস্থা পরিবর্তিত হয়েছে; তালিকা রিফ্রেশ করুন।');
                admin_audit_required($pdo,(int)$user['id'],'journal_voucher_'.$newStatus,'journal_entry',$entryId);
                $pdo->commit();
                $success=$newStatus==='posted'?'ভাউচার অনুমোদিত ও পোস্ট হয়েছে।':'ভাউচার প্রত্যাখ্যান করা হয়েছে।';
            } else { throw new InvalidArgumentException('এই কাজের অনুমতি নেই।'); }
        } catch(InvalidArgumentException $e){if($pdo->inTransaction())$pdo->rollBack();$error=$e->getMessage();}
          catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();error_log('Journal voucher error: '.$e->getMessage());$error='ভাউচার প্রক্রিয়া সম্পন্ন হয়নি। ডেটাবেজ স্কিমা ও ইনপুট যাচাই করুন।';}
    }
}
$accounts=[];
$entries=[];
try{
    $accounts=$pdo->query("SELECT id,account_code,name_bn FROM chart_of_accounts WHERE is_active=1 AND is_group=0 ORDER BY account_code")->fetchAll();
    $entries=$pdo->query("SELECT j.id,j.voucher_no,j.voucher_type,j.entry_date,j.description,j.status,j.created_by,u.name AS creator,j.review_note,(SELECT COALESCE(SUM(l.debit_amount),0) FROM journal_lines l WHERE l.journal_entry_id=j.id) AS total_amount FROM journal_entries j JOIN admin_users u ON u.id=j.created_by ORDER BY j.id DESC LIMIT 100")->fetchAll();
}catch(Throwable $e){$error=$error?:'Accounting Migration 020 এখনো প্রয়োগ হয়নি। Super Admin-এর Database Update থেকে প্রয়োগ করুন।';}
?><!doctype html><html lang="bn"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>ভাউচার ও জার্নাল | Admin</title><link rel="stylesheet" href="../assets/css/admin-ui.css?v=20261213-admin-shell1"></head><body class="admin-module-page">
<?php admin_render_header($user,'ভাউচার ও জার্নাল','vouchers'); ?>
<main class="wrap"><h1>Voucher & Journal Management</h1><p>প্রতিটি জার্নাল ভারসাম্যপূর্ণ Debit/Credit সহ জমা হবে; অনুমোদনের পরই Trial Balance-এ অন্তর্ভুক্ত হবে।</p>
<?php if($error):?><div class="msg err"><?=admin_escape($error)?></div><?php endif;?><?php if($success):?><div class="msg"><?=admin_escape($success)?></div><?php endif;?>
<?php if($canCreate && $accounts):?><section class="panel"><h2>নতুন ভাউচার জমা দিন</h2><form method="post" id="voucher-form"><input type="hidden" name="csrf" value="<?=admin_escape(admin_csrf_token())?>"><input type="hidden" name="action" value="create"><div class="grid"><div><label>ভাউচার ধরন *</label><select name="voucher_type"><option value="journal">Journal</option><option value="receipt">Receipt</option><option value="payment">Payment</option><option value="contra">Contra</option></select></div><div><label>তারিখ *</label><input type="date" name="entry_date" value="<?=date('Y-m-d')?>" required></div><div><label>রেফারেন্স</label><input name="reference_no" maxlength="120"></div></div><label>বিবরণ *</label><input name="description" maxlength="2000" required><div class="table" style="margin-top:14px"><table id="journal-lines"><thead><tr><th>হিসাবের খাত</th><th>বিবরণ</th><th>Debit (BDT)</th><th>Credit (BDT)</th></tr></thead><tbody>
<?php for($i=0;$i<4;$i++):?><tr><td><select name="account_id[]" <?= $i < 2 ? "required" : "" ?>><option value="">খাত নির্বাচন</option><?php foreach($accounts as $a):?><option value="<?=(int)$a['id']?>"><?=admin_escape($a['account_code'].' · '.$a['name_bn'])?></option><?php endforeach;?></select></td><td><input name="line_description[]" maxlength="500"></td><td><input name="debit[]" type="number" min="0" step="0.01" placeholder="0.00"></td><td><input name="credit[]" type="number" min="0" step="0.01" placeholder="0.00"></td></tr><?php endfor;?></tbody></table></div><button type="button" id="add-journal-line">আরও লাইন যোগ করুন</button><button type="submit">অনুমোদনের জন্য জমা দিন</button></form></section><?php endif;?>
<section class="panel"><h2>ভাউচার তালিকা · সর্বশেষ ১০০টি</h2><div class="table"><table><thead><tr><th>ভাউচার</th><th>তারিখ</th><th>বিবরণ</th><th>তৈরি করেছেন</th><th>পরিমাণ (BDT)</th><th>অবস্থা</th><th>পর্যালোচনা</th></tr></thead><tbody>
<?php foreach($entries as $entry):?><tr><td><?=admin_escape($entry['voucher_no'])?></td><td><?=admin_escape($entry['entry_date'])?></td><td><?=admin_escape($entry['description'])?></td><td><?=admin_escape($entry['creator'])?></td><td><?=number_format((float)$entry['total_amount'],2)?></td><td><?=admin_escape($entry['status'])?></td><td><?php if($canReview && $entry['status']==='pending' && (int)$entry['created_by']!==(int)$user['id']):?><form method="post"><input type="hidden" name="csrf" value="<?=admin_escape(admin_csrf_token())?>"><input type="hidden" name="entry_id" value="<?=(int)$entry['id']?>"><input type="text" name="review_note" maxlength="1000" placeholder="মন্তব্য (ঐচ্ছিক)"><button name="action" value="approve">অনুমোদন</button><button name="action" value="reject">প্রত্যাখ্যান</button></form><?php elseif($entry['status']==='pending'):?>নিজের ভাউচার নিজে অনুমোদন নয়<?php else:?>—<?php endif;?></td></tr><?php endforeach;?><?php if(!$entries):?><tr><td colspan="7">কোনো ভাউচার পাওয়া যায়নি।</td></tr><?php endif;?></tbody></table></div></section>
<p class="muted">Approved/posted journal lines immutable. ভুল হলে আলাদা reversal voucher workflow প্রয়োজন; মূল পোস্টেড এন্ট্রি সরাসরি সম্পাদনা করা হয় না।</p></main>
<script>
(function(){var button=document.getElementById('add-journal-line');var body=document.querySelector('#journal-lines tbody');if(!button||!body)return;button.addEventListener('click',function(){if(body.rows.length>=40)return;var row=body.rows[0].cloneNode(true);Array.prototype.forEach.call(row.querySelectorAll('input'),function(input){input.value='';});var select=row.querySelector('select');if(select)select.selectedIndex=0;body.appendChild(row);});})();
</script></body></html>