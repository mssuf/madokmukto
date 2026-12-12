<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/admin_auth.php';
$user = admin_require_login();
$role = (string) $user['role'];
$canRequest = in_array($role, ['super_admin', 'admin', 'accounts'], true);
$canReview = in_array($role, ['super_admin', 'admin'], true);
if (!$canRequest && !$canReview) { http_response_code(403); exit('এই বিভাগ ব্যবহারের অনুমতি নেই।'); }
$pdo = admin_pdo();
function adjustment_audit_required(PDO $pdo, int $adminId, string $action, int $entityId): void {
 $q=$pdo->prepare('INSERT INTO audit_logs (admin_user_id,action,entity_type,entity_id,ip_address) VALUES (:admin,:action,:entity,:entity_id,:ip)');
 $q->execute(['admin'=>$adminId,'action'=>$action,'entity'=>'finance_adjustment_request','entity_id'=>$entityId,'ip'=>substr((string)($_SERVER['REMOTE_ADDR']??''),0,45)]);
}
$pdo->exec("CREATE TABLE IF NOT EXISTS finance_adjustment_requests (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 transaction_id BIGINT UNSIGNED NOT NULL,
 requested_by BIGINT UNSIGNED NOT NULL,
 original_type ENUM('income','expense') NOT NULL,
 original_category VARCHAR(120) NOT NULL,
 original_amount DECIMAL(12,2) NOT NULL,
 original_description TEXT NULL,
 original_date DATE NOT NULL,
 original_reference VARCHAR(100) NULL,
 proposed_type ENUM('income','expense') NOT NULL,
 proposed_category VARCHAR(120) NOT NULL,
 proposed_amount DECIMAL(12,2) NOT NULL,
 proposed_description TEXT NULL,
 proposed_date DATE NOT NULL,
 reason VARCHAR(2000) NOT NULL,
 status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
 reviewed_by BIGINT UNSIGNED NULL,
 review_note VARCHAR(2000) NULL,
 reversal_transaction_id BIGINT UNSIGNED NULL,
 replacement_transaction_id BIGINT UNSIGNED NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 reviewed_at DATETIME NULL,
 PRIMARY KEY (id),
 KEY idx_fin_adj_status (status, created_at),
 KEY idx_fin_adj_transaction (transaction_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
$error = ''; $success = '';
$validDate = function ($value) {
 if (!is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) return false;
 $date = DateTime::createFromFormat('!Y-m-d', $value);
 return $date instanceof DateTime && $date->format('Y-m-d') === $value;
};
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
 if (!admin_verify_csrf()) $error = 'সেশন যাচাই হয়নি। পেজ রিফ্রেশ করে আবার চেষ্টা করুন।';
 else {
  try {
   $action = (string) ($_POST['action'] ?? '');
   if ($action === 'request' && $canRequest) {
    $transactionId = filter_var($_POST['transaction_id'] ?? null, FILTER_VALIDATE_INT);
    $type = (string) ($_POST['proposed_type'] ?? '');
    $category = trim((string) ($_POST['proposed_category'] ?? ''));
    $amount = filter_var($_POST['proposed_amount'] ?? null, FILTER_VALIDATE_FLOAT);
    $description = trim((string) ($_POST['proposed_description'] ?? ''));
    $date = (string) ($_POST['proposed_date'] ?? '');
    $reason = trim((string) ($_POST['reason'] ?? ''));
    if (!$transactionId || !in_array($type, ['income','expense'], true) || $category === '' || mb_strlen($category) > 120 || $amount === false || $amount <= 0 || $amount > 9999999999.99 || !$validDate($date) || $reason === '' || mb_strlen($reason) > 2000 || mb_strlen($description) > 5000) {
     throw new InvalidArgumentException('সংশোধনের তথ্য সঠিকভাবে পূরণ করুন।');
    }
    $pdo->beginTransaction();
    $q = $pdo->prepare("SELECT t.* FROM finance_transactions t WHERE t.id = :id AND NOT EXISTS (SELECT 1 FROM donations d WHERE d.receipt_no = t.reference_no) FOR UPDATE");
    $q->execute(['id' => $transactionId]);
    $source = $q->fetch(PDO::FETCH_ASSOC);
    if (!$source) throw new InvalidArgumentException('লেনদেনটি পাওয়া যায়নি অথবা এটি অনুদান/রসিদ-সংযুক্ত। অনুদান এখানে সংশোধন করা যাবে না।');
    $q = $pdo->prepare("SELECT COUNT(*) FROM finance_adjustment_requests WHERE transaction_id = :id AND status IN ('pending','approved')");
    $q->execute(['id' => $transactionId]);
    if ((int) $q->fetchColumn() > 0) throw new InvalidArgumentException('এই লেনদেনের সংশোধনের আবেদন অপেক্ষমাণ অথবা ইতিমধ্যে অনুমোদিত আছে।');
    $q = $pdo->prepare("INSERT INTO finance_adjustment_requests (transaction_id,requested_by,original_type,original_category,original_amount,original_description,original_date,original_reference,proposed_type,proposed_category,proposed_amount,proposed_description,proposed_date,reason) VALUES (:tid,:uid,:otype,:ocat,:oamount,:odesc,:odate,:oref,:ptype,:pcat,:pamount,:pdesc,:pdate,:reason)");
    $q->execute([
     'tid' => $transactionId, 'uid' => (int) $user['id'],
     'otype' => $source['transaction_type'], 'ocat' => $source['category'], 'oamount' => $source['amount'],
     'odesc' => $source['description'], 'odate' => $source['transaction_date'], 'oref' => $source['reference_no'],
     'ptype' => $type, 'pcat' => $category, 'pamount' => $amount, 'pdesc' => $description ?: null,
     'pdate' => $date, 'reason' => $reason
    ]);
    $requestId = (int) $pdo->lastInsertId();
    adjustment_audit_required($pdo, (int) $user['id'], 'finance_adjustment_requested', $requestId);
    $pdo->commit();
    $success = 'সংশোধনের আবেদন জমা হয়েছে। অনুমোদনের আগে মূল হিসাব অপরিবর্তিত থাকবে।';
   } elseif (($action === 'approve' || $action === 'reject') && $canReview) {
    $requestId = filter_var($_POST['request_id'] ?? null, FILTER_VALIDATE_INT);
    $note = trim((string) ($_POST['review_note'] ?? ''));
    if (!$requestId || mb_strlen($note) > 2000) throw new InvalidArgumentException('পর্যালোচনার তথ্য সঠিক নয়।');
    $pdo->beginTransaction();
    $q = $pdo->prepare('SELECT * FROM finance_adjustment_requests WHERE id = :id FOR UPDATE');
    $q->execute(['id' => $requestId]);
    $request = $q->fetch(PDO::FETCH_ASSOC);
    if (!$request || $request['status'] !== 'pending') throw new InvalidArgumentException('আবেদনটি পাওয়া যায়নি অথবা ইতিমধ্যে নিষ্পত্তি হয়েছে।');
    if ((int) $request['requested_by'] === (int) $user['id']) throw new InvalidArgumentException('নিজের জমা দেওয়া আবেদন নিজে অনুমোদন বা বাতিল করা যাবে না।');
    if ($action === 'approve') {
     $q = $pdo->prepare('SELECT * FROM finance_transactions WHERE id = :id FOR UPDATE');
     $q->execute(['id' => (int) $request['transaction_id']]);
     $source = $q->fetch(PDO::FETCH_ASSOC);
     $duplicate = $pdo->prepare("SELECT COUNT(*) FROM finance_adjustment_requests WHERE transaction_id=:tid AND status='approved' AND id<>:id");
     $duplicate->execute(['tid' => (int) $request['transaction_id'], 'id' => (int) $requestId]);
     if ((int) $duplicate->fetchColumn() > 0) throw new InvalidArgumentException('এই মূল লেনদেনের একটি সংশোধন ইতিমধ্যে অনুমোদিত হয়েছে।');
     if (!$source || $source['transaction_type'] !== $request['original_type'] || $source['category'] !== $request['original_category'] || (string) $source['amount'] !== (string) $request['original_amount'] || (string) $source['transaction_date'] !== (string) $request['original_date'] || (string) ($source['description'] ?? '') !== (string) ($request['original_description'] ?? '') || (string) ($source['reference_no'] ?? '') !== (string) ($request['original_reference'] ?? '')) {
      throw new InvalidArgumentException('আবেদন করার পর মূল লেনদেন বদলে গেছে। নিরাপত্তার জন্য অনুমোদন বন্ধ রাখা হয়েছে।');
     }
     $q = $pdo->prepare('INSERT INTO finance_transactions (transaction_type,category,amount,description,transaction_date,reference_no,recorded_by) VALUES (:type,:category,:amount,:description,:date,:reference,:admin)');
     $reverseType = $source['transaction_type'] === 'income' ? 'expense' : 'income';
     $q->execute(['type' => $reverseType, 'category' => 'সংশোধন বাতিল #' . $requestId, 'amount' => $source['amount'], 'description' => 'সংশোধন আবেদন #' . $requestId . ' অনুমোদনে মূল লেনদেন #' . $source['id'] . ' বিপরীত এন্ট্রি। কারণ: ' . $request['reason'], 'date' => date('Y-m-d'), 'reference' => 'ADJ-REV-' . $requestId, 'admin' => (int) $user['id']]);
     $reversalId = (int) $pdo->lastInsertId();
     $q->execute(['type' => $request['proposed_type'], 'category' => $request['proposed_category'], 'amount' => $request['proposed_amount'], 'description' => $request['proposed_description'], 'date' => $request['proposed_date'], 'reference' => $request['original_reference'], 'admin' => (int) $user['id']]);
     $replacementId = (int) $pdo->lastInsertId();
     $q = $pdo->prepare("UPDATE finance_adjustment_requests SET status='approved',reviewed_by=:uid,review_note=:note,reversal_transaction_id=:rid,replacement_transaction_id=:pid,reviewed_at=NOW() WHERE id=:id AND status='pending'");
     $q->execute(['uid' => (int) $user['id'], 'note' => $note ?: null, 'rid' => $reversalId, 'pid' => $replacementId, 'id' => $requestId]);
     if ($q->rowCount() !== 1) throw new RuntimeException('আবেদনের অবস্থা হালনাগাদ করা যায়নি।');
    } else {
     $q = $pdo->prepare("UPDATE finance_adjustment_requests SET status='rejected',reviewed_by=:uid,review_note=:note,reviewed_at=NOW() WHERE id=:id AND status='pending'");
     $q->execute(['uid' => (int) $user['id'], 'note' => $note ?: null, 'id' => $requestId]);
     if ($q->rowCount() !== 1) throw new RuntimeException('আবেদনের অবস্থা হালনাগাদ করা যায়নি।');
    }
    adjustment_audit_required($pdo, (int) $user['id'], $action === 'approve' ? 'finance_adjustment_approved' : 'finance_adjustment_rejected', $requestId);
    $pdo->commit();
    $success = $action === 'approve' ? 'সংশোধন অনুমোদিত হয়েছে। মূল এন্ট্রি অক্ষত রেখে বিপরীত ও নতুন এন্ট্রি তৈরি হয়েছে।' : 'সংশোধনের আবেদন বাতিল করা হয়েছে।';
   } else {
    throw new InvalidArgumentException('এই কাজের অনুমতি নেই।');
   }
  } catch (InvalidArgumentException $e) {
   if ($pdo->inTransaction()) $pdo->rollBack();
   $error = $e->getMessage();
  } catch (Throwable $e) {
   if ($pdo->inTransaction()) $pdo->rollBack();
   error_log('Finance adjustment: ' . $e->getMessage());
   $error = 'কাজটি সম্পন্ন করা যায়নি। ডাটাবেজ/সার্ভার লগ পরীক্ষা করুন।';
  }
 }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $success !== '') { header('Location: finance-adjustments.php?saved=1'); exit; }
if (isset($_GET['saved']) && $_GET['saved'] === '1') { $success = 'আর্থিক সংশোধনের কার্যক্রম সংরক্ষণ করা হয়েছে।'; }
$transactions = [];
if ($canRequest) {
 $transactions = $pdo->query("SELECT t.id,t.transaction_type,t.category,t.amount,t.transaction_date,t.description FROM finance_transactions t WHERE NOT EXISTS (SELECT 1 FROM donations d WHERE d.receipt_no=t.reference_no) ORDER BY t.id DESC LIMIT 200")->fetchAll(PDO::FETCH_ASSOC);
}
$sql = "SELECT r.*, u.name AS requester_name, v.name AS reviewer_name FROM finance_adjustment_requests r LEFT JOIN admin_users u ON u.id=r.requested_by LEFT JOIN admin_users v ON v.id=r.reviewed_by";
if (!$canReview) $sql .= " WHERE r.requested_by=" . (int) $user['id'];
$sql .= " ORDER BY r.id DESC LIMIT 100";
$requests = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
function adj_e($value): string { return admin_escape((string) ($value ?? '—')); }
function adj_type($value): string { return $value === 'income' ? 'আয়' : 'ব্যয়'; }
?><!doctype html><html lang="bn"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>হিসাব সংশোধন | মাদকমুক্ত ফাউন্ডেশন</title><style>
*{box-sizing:border-box}body{margin:0;background:#f4f7f2;color:#193a30;font-family:system-ui,"Noto Sans Bengali",sans-serif}.wrap{width:min(1150px,calc(100% - 30px));margin:auto}header{background:#103b31;color:white;padding:16px}header a{float:right;color:white}main{padding:24px 0}.panel{background:white;border:1px solid #e1e9df;border-radius:14px;padding:18px;margin:16px 0}.grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}label{display:block;font-weight:650;margin:10px 0 5px}input,select,textarea{width:100%;padding:10px;border:1px solid #d4dfd4;border-radius:8px;font:inherit}textarea{min-height:75px}button{border:0;border-radius:8px;padding:10px 14px;background:#176344;color:white;font:inherit;font-weight:700;margin-top:10px}.reject{background:#8a3b2d}.msg{padding:12px;border-radius:8px;background:#eaf7ed;margin:12px 0}.err{background:#fff0ec;color:#943d2a}.muted{font-size:13px;color:#718078}.table{overflow:auto}table{width:100%;border-collapse:collapse;min-width:850px}td,th{text-align:left;padding:10px;border-bottom:1px solid #edf1ec;font-size:13px;vertical-align:top}.status{font-weight:700}.pending{color:#98630b}.approved{color:#176344}.rejected{color:#943d2a}.review-form{min-width:190px}.review-form textarea{min-height:48px}@media(max-width:650px){.grid{grid-template-columns:1fr}.panel{padding:13px}}
</style><link rel="stylesheet" href="../assets/css/admin-ui.css?v=20261209">
</head><body><header><div class="wrap"><strong>মাদকমুক্ত ফাউন্ডেশন · হিসাব সংশোধন</strong><a href="dashboard.php">ড্যাশবোর্ড</a></div></header><main class="wrap"><h1>আর্থিক লেনদেন সংশোধন</h1><p class="muted">মূল লেনদেন মুছে ফেলা বা বদলানো হয় না। অনুমোদনে পুরোনো এন্ট্রির বিপরীত হিসাব ও নতুন এন্ট্রি তৈরি হয়। অনুদান/রসিদ-সংযুক্ত লেনদেন এই প্রক্রিয়ায় অন্তর্ভুক্ত নয়।</p>
<?php if($error):?><div class="msg err"><?=adj_e($error)?></div><?php endif;?><?php if($success):?><div class="msg"><?=adj_e($success)?></div><?php endif;?>
<?php if($canRequest):?><section class="panel"><h2>সংশোধনের আবেদন জমা</h2><form method="post"><input type="hidden" name="csrf" value="<?=admin_escape(admin_csrf_token())?>"><input type="hidden" name="action" value="request"><label>মূল লেনদেন নির্বাচন *</label><select name="transaction_id" required><option value="">লেনদেন নির্বাচন করুন</option><?php foreach($transactions as $t):?><option value="<?=(int)$t['id']?>">#<?=(int)$t['id']?> · <?=adj_type($t['transaction_type'])?> · <?=adj_e($t['category'])?> · <?=number_format((float)$t['amount'],2)?> BDT · <?=adj_e($t['transaction_date'])?></option><?php endforeach;?></select><div class="grid"><div><label>সঠিক ধরন *</label><select name="proposed_type"><option value="income">আয়</option><option value="expense">ব্যয়</option></select></div><div><label>সঠিক খাত *</label><input name="proposed_category" maxlength="120" required></div><div><label>সঠিক পরিমাণ (BDT) *</label><input name="proposed_amount" type="number" min="0.01" max="9999999999.99" step="0.01" required></div><div><label>সঠিক তারিখ *</label><input name="proposed_date" type="date" value="<?=date('Y-m-d')?>" required></div></div><label>সঠিক বিবরণ</label><textarea name="proposed_description" maxlength="5000"></textarea><label>সংশোধনের কারণ *</label><textarea name="reason" maxlength="2000" required></textarea><button>অনুমোদনের জন্য জমা দিন</button></form></section><?php endif;?>
<section class="panel"><h2><?= $canReview ? 'সকল সংশোধন আবেদন' : 'আমার সংশোধন আবেদন' ?></h2><div class="table"><table><thead><tr><th>আবেদন</th><th>মূল লেনদেন</th><th>প্রস্তাবিত সংশোধন</th><th>আবেদনকারী / সময়</th><th>অবস্থা ও পর্যালোচনা</th><?php if($canReview):?><th>অনুমোদন / বাতিল</th><?php endif;?></tr></thead><tbody><?php foreach($requests as $r):?><tr><td>#<?=(int)$r['id']?><br><span class="muted"><?=adj_e($r['reason'])?></span></td><td>#<?=(int)$r['transaction_id']?> · <?=adj_type($r['original_type'])?><br><?=adj_e($r['original_category'])?><br><?=number_format((float)$r['original_amount'],2)?> BDT<br><?=adj_e($r['original_date'])?></td><td><?=adj_type($r['proposed_type'])?> · <?=adj_e($r['proposed_category'])?><br><?=number_format((float)$r['proposed_amount'],2)?> BDT<br><?=adj_e($r['proposed_date'])?><br><?=adj_e($r['proposed_description'])?></td><td><?=adj_e($r['requester_name'])?><br><?=adj_e($r['created_at'])?></td><td><span class="status <?=adj_e($r['status'])?>"><?= $r['status']==='pending'?'অপেক্ষমাণ':($r['status']==='approved'?'অনুমোদিত':'বাতিল') ?></span><br><?=adj_e($r['reviewer_name'])?><br><?=adj_e($r['review_note'])?><?php if($r['status']==='approved'):?><br><span class="muted">বিপরীত এন্ট্রি #<?=(int)$r['reversal_transaction_id']?> · নতুন এন্ট্রি #<?=(int)$r['replacement_transaction_id']?></span><?php endif;?></td><?php if($canReview):?><td><?php if($r['status']==='pending' && (int)$r['requested_by']!==(int)$user['id']):?><form class="review-form" method="post"><input type="hidden" name="csrf" value="<?=admin_escape(admin_csrf_token())?>"><input type="hidden" name="request_id" value="<?=(int)$r['id']?>"><textarea name="review_note" maxlength="2000" placeholder="পর্যালোচনা নোট (ঐচ্ছিক)"></textarea><button name="action" value="approve">অনুমোদন</button><button class="reject" name="action" value="reject">বাতিল</button></form><?php elseif($r['status']==='pending'):?><span class="muted">নিজের আবেদন নিজে নিষ্পত্তি করা যাবে না।</span><?php else:?><span class="muted">নিষ্পত্তি সম্পন্ন</span><?php endif;?></td><?php endif;?></tr><?php endforeach;?><?php if(!$requests):?><tr><td colspan="<?=$canReview?6:5?>">এখনো কোনো সংশোধনের আবেদন নেই।</td></tr><?php endif;?></tbody></table></div></section></main></body></html>