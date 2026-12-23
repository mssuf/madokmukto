<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/admin_auth.php';
require_once dirname(__DIR__) . '/includes/admin_layout.php';
$user = admin_require_login();
admin_require_permission($user, 'workflow.view');
$pdo = admin_pdo();
header('Cache-Control: private, no-store, max-age=0');
header('X-Content-Type-Options: nosniff');
$departments = ['GOV'=>'Governance & Secretariat','PRG'=>'Programmes & Community Development','YTH'=>'Youth, Education & Sports','COM'=>'Community Outreach & Awareness','VOL'=>'Membership & Volunteers','FIN'=>'Finance & Audit','DIG'=>'Digital, Website & IT','MEL'=>'Monitoring, Evaluation & Reporting'];
$statuses = ['backlog'=>'Backlog','ready'=>'Ready','in_progress'=>'In Progress','blocked'=>'Blocked','in_review'=>'In Review','approved'=>'Approved','done'=>'Done','cancelled'=>'Cancelled'];
$available=false; $summary=[]; $recent=[];
try {
 $check=$pdo->prepare("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='workflow_tasks'");
 $check->execute(); $available=(int)$check->fetchColumn()===1;
 if($available){$summary=$pdo->query('SELECT department_code,status,COUNT(*) AS total FROM workflow_tasks GROUP BY department_code,status')->fetchAll(PDO::FETCH_ASSOC);$recent=$pdo->query('SELECT task_key,department_code,title,priority,status,due_date FROM workflow_tasks ORDER BY updated_at DESC,id DESC LIMIT 50')->fetchAll(PDO::FETCH_ASSOC);}
} catch(Throwable $error){error_log('Workflow dashboard read failed: '.$error->getMessage());http_response_code(503);}
$totals=array_fill_keys(array_keys($statuses),0);$departmentTotals=array_fill_keys(array_keys($departments),0);
foreach($summary as $row){$status=(string)$row['status'];$department=(string)$row['department_code'];$count=(int)$row['total'];if(isset($totals[$status]))$totals[$status]+=$count;if(isset($departmentTotals[$department]))$departmentTotals[$department]+=$count;}
$totalTasks=array_sum($totals);
function workflow_h($value): string{return htmlspecialchars((string)$value,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
?><!doctype html><html lang="bn"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Central Workflow | মাদকমুক্ত ফাউন্ডেশন</title><link rel="stylesheet" href="../assets/css/admin-ui.css?v=20261213-admin-shell1"><style>
.workflow-wrap{width:min(1120px,calc(100% - 28px));margin:24px auto 48px}.workflow-card{background:#fff;border:1px solid #e1e9df;border-radius:14px;padding:20px;margin-bottom:14px}.workflow-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:10px}.workflow-stat{padding:14px;background:#f5f8f4;border-radius:10px}.workflow-stat strong{display:block;font-size:26px;color:#24543a}.workflow-table{width:100%;border-collapse:collapse}.workflow-table th,.workflow-table td{text-align:left;padding:10px;border-bottom:1px solid #e5ebe5;font-size:13px}.workflow-note{padding:14px;border-left:4px solid #b7791f;background:#fff8e8;border-radius:8px}.workflow-muted{color:#65756b;font-size:13px}@media(max-width:650px){.workflow-table{display:block;overflow-x:auto}}
</style></head><body class="admin-module-page"><?php admin_render_header($user,'Central Workflow','workflow'); ?><main id="admin-main-content" class="workflow-wrap">
<section class="workflow-card"><span class="workflow-muted">MADOKMUKTO FOUNDATION · TASK CONTROL</span><h1>Central Workflow Dashboard</h1><p>আটটি বিভাগের Task, Dependency, Status ও Approval Gate-এর কেন্দ্রীয় পর্যবেক্ষণ।</p></section>
<?php if(!$available):?><section class="workflow-card workflow-note"><strong>Database migration অপেক্ষমাণ</strong><p>Workflow task tables এখনো এই ডেটাবেজে পাওয়া যায়নি। Migration 039 কেবল verified backup/restore এবং G3 অনুমোদনের পরে প্রয়োগ করতে হবে। এই পৃষ্ঠা কোনো schema পরিবর্তন করে না।</p></section><?php else:?>
<section class="workflow-card"><h2>Task Status Summary</h2><div class="workflow-grid"><?php foreach($statuses as $key=>$label):?><div class="workflow-stat"><strong><?=number_format($totals[$key])?></strong><span><?=workflow_h($label)?></span></div><?php endforeach;?></div><p class="workflow-muted">মোট Task: <?=number_format($totalTasks)?></p></section>
<section class="workflow-card"><h2>বিভাগভিত্তিক Task</h2><div class="workflow-grid"><?php foreach($departments as $code=>$label):?><div class="workflow-stat"><strong><?=number_format($departmentTotals[$code])?></strong><span><?=workflow_h($label)?></span></div><?php endforeach;?></div></section>
<section class="workflow-card"><h2>সাম্প্রতিক Task</h2><?php if(!$recent):?><p>এখনো কোনো Task নিবন্ধিত হয়নি।</p><?php else:?><table class="workflow-table"><thead><tr><th>ID</th><th>বিভাগ</th><th>Task</th><th>Priority</th><th>Status</th><th>Due</th></tr></thead><tbody><?php foreach($recent as $task):?><tr><td><?=workflow_h($task['task_key'])?></td><td><?=workflow_h($departments[$task['department_code']]??$task['department_code'])?></td><td><?=workflow_h($task['title'])?></td><td><?=workflow_h($task['priority'])?></td><td><?=workflow_h($statuses[$task['status']]??$task['status'])?></td><td><?=workflow_h($task['due_date']?:'—')?></td></tr><?php endforeach;?></tbody></table><?php endif;?></section><?php endif;?></main></body></html>