<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/admin_auth.php';
require_once dirname(__DIR__) . '/includes/admin_layout.php';
require_once dirname(__DIR__) . '/includes/private_evidence.php';
$user=admin_require_login();
admin_require_permission($user, 'community.view');
$pdo=admin_pdo();$error='';$success='';
function cd_e($v):string{return admin_escape((string)($v??''));}
function cd_ref(string $prefix):string{return $prefix.'-'.strtoupper(bin2hex(random_bytes(5)));}
function cd_optional_date(string $value,string $label){
 $value=trim($value);if($value==='')return null;
 $date=DateTime::createFromFormat('!Y-m-d',$value);
 if(!$date||$date->format('Y-m-d')!==$value)throw new InvalidArgumentException($label.' সঠিক নয়।');
 return $value;
}

function cd_location_root(PDO $pdo,int $localityId):int{
 if($localityId<1)return 0;
 $q=$pdo->prepare('SELECT id,parent_id,locality_type FROM community_localities WHERE id=? AND is_active=1 LIMIT 1');
 $currentId=$localityId;
 for($depth=0;$depth<12;$depth++){
  $q->execute([$currentId]);$row=$q->fetch(PDO::FETCH_ASSOC);
  if(!$row)return 0;
  if(in_array($row['locality_type'],['union','municipality','city_corporation','thana','metropolitan_thana'],true))return (int)$row['id'];
  if($row['parent_id']===null)return 0;
  $currentId=(int)$row['parent_id'];
 }
 return 0;
}
function cd_validate_location(PDO $pdo,int $localityId,int $wardId):array{
 if($localityId<1){if($wardId>0)throw new InvalidArgumentException('ওয়ার্ড নির্বাচন করতে হলে আগে সংশ্লিষ্ট এলাকা নির্বাচন করুন।');return [null,null];}
 $rootId=cd_location_root($pdo,$localityId);
 if($rootId<1)throw new InvalidArgumentException('নির্বাচিত এলাকার অভিভাবক ইউনিয়ন/পৌরসভা সঠিক নয়।');
 if($wardId>0){
  $q=$pdo->prepare("SELECT id FROM community_localities WHERE id=? AND parent_id=? AND locality_type='ward' AND is_active=1");
  $q->execute([$wardId,$rootId]);
  if(!$q->fetchColumn())throw new InvalidArgumentException('নির্বাচিত ওয়ার্ডটি এই এলাকার ইউনিয়ন/পৌরসভার অন্তর্ভুক্ত নয়।');
 }
 return [$localityId,$wardId>0?$wardId:null];
}
function cd_validate_locality_parent(PDO $pdo,string $type,int $parentId){
 $parents=[
  'division'=>[],
  'district'=>['division'],
  'upazila'=>['district'],
  'city_corporation'=>['district'],
  'municipality'=>['upazila','district'],
  'union'=>['upazila'],
  'ward'=>['union','municipality','city_corporation','thana','metropolitan_thana'],
  'mouza'=>['union','ward'],
  'village'=>['union','ward','mouza'],
  'neighbourhood'=>['municipality','city_corporation','thana','metropolitan_thana','ward'],
 ];
 if(!array_key_exists($type,$parents))throw new InvalidArgumentException('এলাকার ধরন সঠিক নয়।');
 if($parentId<1){
  // Preserve existing root-level legacy union/municipality rows; new imported rows use full ancestry.
  if(in_array($type,['division','union','municipality'],true))return;
  throw new InvalidArgumentException('এই এলাকার জন্য অভিভাবক এলাকা আবশ্যক।');
 }
 $q=$pdo->prepare('SELECT id,parent_id,locality_type FROM community_localities WHERE id=? AND is_active=1 LIMIT 1');
 $q->execute([$parentId]);$current=$q->fetch(PDO::FETCH_ASSOC);
 if(!$current)throw new InvalidArgumentException('নির্বাচিত অভিভাবক এলাকা পাওয়া যায়নি।');
 if(!in_array($current['locality_type'],$parents[$type],true))throw new InvalidArgumentException('নির্বাচিত অভিভাবক এলাকার স্তর সঠিক নয়।');

 // Validate every ancestor edge, not just the submitted parent type. This also
 // rejects cycles, inactive/missing ancestors and urban/rural cross-branch paths.
 $seen=[];
 for($depth=0;$depth<12;$depth++){
  $currentId=(int)$current['id'];
  if(isset($seen[$currentId]))throw new InvalidArgumentException('এলাকার অভিভাবক-সম্পর্কে চক্র পাওয়া গেছে।');
  $seen[$currentId]=true;
  if($current['parent_id']===null){
   if(in_array($current['locality_type'],['division','union','municipality'],true))return;
   throw new InvalidArgumentException('এলাকার পূর্ণ প্রশাসনিক অভিভাবক-শৃঙ্খল সঠিক নয়।');
  }
  $ancestorId=(int)$current['parent_id'];
  if($ancestorId<1||isset($seen[$ancestorId]))throw new InvalidArgumentException('এলাকার অভিভাবক-সম্পর্কে চক্র পাওয়া গেছে।');
  $q->execute([$ancestorId]);$ancestor=$q->fetch(PDO::FETCH_ASSOC);
  if(!$ancestor)throw new InvalidArgumentException('এলাকার পূর্ববর্তী অভিভাবক পাওয়া যায়নি।');
  $allowedAncestors=$parents[$current['locality_type']]??null;
  if(!is_array($allowedAncestors)||!in_array($ancestor['locality_type'],$allowedAncestors,true)){
   throw new InvalidArgumentException('এলাকার পূর্ণ প্রশাসনিক অভিভাবক-শৃঙ্খল সঠিক নয়।');
  }
  $current=$ancestor;
 }
 throw new InvalidArgumentException('এলাকার অভিভাবক-শৃঙ্খল অনুমোদিত গভীরতার চেয়ে বেশি।');
}
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(!admin_verify_csrf()){$error='সেশন যাচাই হয়নি। পেজ রিফ্রেশ করে আবার চেষ্টা করুন।';}
 else try{
  $action=(string)($_POST['action']??'');
  if($action==='locality'){
   if (!admin_role_can((string) $user['role'], 'community.manage')) throw new RuntimeException('এলাকা যুক্ত করার অনুমতি নেই।');
   $type=(string)($_POST['locality_type']??'');$name=trim((string)($_POST['name_bn']??''));$parent=(int)($_POST['parent_id']??0);
   if(!in_array($type,['division','district','upazila','city_corporation','municipality','union','ward','mouza','village','neighbourhood'],true)||$name===''||mb_strlen($name)>180)throw new InvalidArgumentException('এলাকার ধরন ও বাংলা নাম সঠিকভাবে দিন।');
   cd_validate_locality_parent($pdo,$type,$parent);
   $pdo->beginTransaction();try{$q=$pdo->prepare('INSERT INTO community_localities(parent_id,locality_type,name_bn,name_en,code,sort_order) VALUES(?,?,?,?,?,?)');
   $q->execute([$parent?:null,$type,$name,trim((string)($_POST['name_en']??''))?:null,trim((string)($_POST['code']??''))?:null,(int)($_POST['sort_order']??0)]);
   $id=(int)$pdo->lastInsertId();admin_audit_required($pdo,(int)$user['id'],'community_locality_created','community_locality',$id);$pdo->commit();$success='এলাকার তথ্য সংরক্ষণ হয়েছে।';}catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
  }elseif($action==='locality_name_update'){
   if (!admin_role_can((string) $user['role'], 'community.manage')) throw new RuntimeException('এলাকার নাম সংশোধনের অনুমতি নেই।');
   $id=(int)($_POST['locality_id']??0);$name=trim((string)($_POST['name_bn']??''));
   if($id<1||$name===''||mb_strlen($name)>180)throw new InvalidArgumentException('এলাকা নির্বাচন করে সঠিক বাংলা নাম লিখুন।');
   $check=$pdo->prepare('SELECT id FROM community_localities WHERE id=? AND is_active=1');$check->execute([$id]);if(!$check->fetchColumn())throw new InvalidArgumentException('নির্বাচিত এলাকাটি পাওয়া যায়নি।');
   $pdo->beginTransaction();try{$q=$pdo->prepare('UPDATE community_localities SET name_bn=? WHERE id=? AND is_active=1');$q->execute([$name,$id]);
   admin_audit_required($pdo,(int)$user['id'],'community_locality_name_updated','community_locality',$id);$pdo->commit();$success='বাংলা নাম হালনাগাদ হয়েছে।';}catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
  }elseif($action==='household'){
   if (!admin_role_can((string) $user['role'], 'community.manage')) throw new RuntimeException('পরিবারের তথ্য নিবন্ধনের অনুমতি নেই।');
   $name=trim((string)($_POST['contact_name']??''));$phone=trim((string)($_POST['contact_phone']??''));$size=filter_var($_POST['household_size']??1,FILTER_VALIDATE_INT);$locality=(int)($_POST['locality_id']??0);$ward=(int)($_POST['ward_id']??0);
   list($locality,$ward)=cd_validate_location($pdo,$locality,$ward);
   $categories=$_POST['categories']??[];if(!is_array($categories))$categories=[];
   $allowed=['extreme_poverty','poverty','elderly','widow','disability','orphan','education','medical','food','housing','disaster','other'];$categories=array_values(array_intersect($allowed,$categories));
   if($name===''||mb_strlen($name)>180||($phone!==''&&!preg_match('/^[0-9+() -]{7,30}$/',$phone))||$size===false||$size<1||$size>50||!$categories)throw new InvalidArgumentException('যোগাযোগের নাম, পরিবারের সদস্যসংখ্যা ও অন্তত একটি সহায়তার ধরন সঠিকভাবে দিন।');
   $consent=isset($_POST['consent_data'])?1:0;if(!$consent)throw new InvalidArgumentException('তথ্য সংগ্রহের সম্মতি নিশ্চিত করতে হবে।');
   $pdo->beginTransaction();try{$q=$pdo->prepare("INSERT INTO household_support_cases(case_ref,locality_id,ward_id,household_contact_name,household_contact_phone,address_details,household_size,support_categories,monthly_income,priority,verification_status,consent_data,consent_public_stats,notes_private,collected_by) VALUES(?,?,?,?,?,?,?,?,?,?,'pending',?,?,?,?)");
   $q->execute([cd_ref('HH'),$locality,$ward,$name,$phone?:null,trim((string)($_POST['address_details']??''))?:null,(int)$size,implode(',',$categories),($_POST['monthly_income']??'')!==''?(float)$_POST['monthly_income']:null,(string)($_POST['priority']??'normal'),1,isset($_POST['consent_public_stats'])?1:0,trim((string)($_POST['notes_private']??''))?:null,(int)$user['id']]);
   $id=(int)$pdo->lastInsertId();admin_audit_required($pdo,(int)$user['id'],'household_case_created','household_support_case',$id);$pdo->commit();$success='পরিবারের তথ্য গোপনীয়ভাবে সংরক্ষিত হয়েছে; যাচাই না হওয়া পর্যন্ত পরিসংখ্যানে যুক্ত হবে না।';}catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
  }elseif($action==='verify_household'){
   if (!admin_role_can((string) $user['role'], 'community.verify')) throw new RuntimeException('যাচাইয়ের অনুমতি নেই।');
   $id=(int)($_POST['id']??0);$status=(string)($_POST['verification_status']??'');$note=trim((string)($_POST['status_note']??''));
   if($id<1||!in_array($status,['verified','rejected','needs_review','pending'],true)||mb_strlen($note)>1000)throw new InvalidArgumentException('যাচাইয়ের তথ্য বা মন্তব্য সঠিক নয়।');
   if($status==='rejected'&&$note==='')throw new InvalidArgumentException('পরিবারের তথ্য বাতিলের কারণ লিখতে হবে।');
   $pdo->beginTransaction();
   try{
    $lock=$pdo->prepare('SELECT verification_status FROM household_support_cases WHERE id=? FOR UPDATE');$lock->execute([$id]);$previous=$lock->fetchColumn();
    if($previous===false)throw new InvalidArgumentException('পরিবারের রেকর্ডটি পাওয়া যায়নি।');
    if((string)$previous===$status)throw new InvalidArgumentException('পরিবারের রেকর্ডটি ইতিমধ্যে এই যাচাই-অবস্থায় রয়েছে।');
    $history=$pdo->prepare('INSERT INTO household_verification_history(household_case_id,from_status,to_status,review_note,reviewed_by) VALUES(?,?,?,?,?)');
    $history->execute([$id,(string)$previous,$status,$note!==''?$note:null,(int)$user['id']]);
    $q=$pdo->prepare('UPDATE household_support_cases SET verification_status=?,reviewed_by=?,reviewed_at=NOW() WHERE id=?');$q->execute([$status,(int)$user['id'],$id]);
    admin_audit_required($pdo,(int)$user['id'],'household_case_reviewed','household_support_case',$id);
    $pdo->commit();
   }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
   $success='পরিবারের যাচাই-অবস্থা ও সিদ্ধান্তের ইতিহাস সংরক্ষিত হয়েছে।';
  }elseif($action==='support_record'){
   if (!admin_role_can((string) $user['role'], 'community.verify')) throw new RuntimeException('সহায়তার তথ্য যুক্ত করার অনুমতি নেই।');
   $caseId=(int)($_POST['household_case_id']??0);$source=(string)($_POST['support_source']??'other');$program=trim((string)($_POST['support_program']??''));$status=(string)($_POST['application_status']??'identified');
   $sources=['government','foundation','private_donor','other'];$statuses=['identified','preparing','submitted','approved','received','not_eligible','closed'];
   if($caseId<1||$program===''||mb_strlen($program)>180||!in_array($source,$sources,true)||!in_array($status,$statuses,true))throw new InvalidArgumentException('পরিবার, সহায়তার কর্মসূচি, উৎস ও আবেদন-অবস্থা সঠিকভাবে দিন।');
   $amount=trim((string)($_POST['support_amount']??''));if($amount!==''&&(!is_numeric($amount)||(float)$amount<0))throw new InvalidArgumentException('সহায়তার পরিমাণ সঠিক নয়।');
   $appliedOn=cd_optional_date((string)($_POST['applied_on']??''),'আবেদনের তারিখ');
   $receivedOn=cd_optional_date((string)($_POST['received_on']??''),'সহায়তা পাওয়ার তারিখ');
   if($appliedOn!==null&&$receivedOn!==null&&$receivedOn<$appliedOn)throw new InvalidArgumentException('সহায়তা পাওয়ার তারিখ আবেদনের তারিখের আগে হতে পারে না।');
   if($status==='received'&&$receivedOn===null)$receivedOn=date('Y-m-d');
   if($status!=='received'&&$receivedOn!==null)throw new InvalidArgumentException('আবেদন প্রাপ্তির অবস্থায় না থাকলে সহায়তা পাওয়ার তারিখ দেওয়া যাবে না।');
   $pdo->beginTransaction();
   try{
    $check=$pdo->prepare("SELECT id FROM household_support_cases WHERE id=? AND verification_status='verified' AND consent_data=1 FOR UPDATE");
    $check->execute([$caseId]);
    if(!$check->fetchColumn())throw new InvalidArgumentException('সহায়তার রেকর্ডের জন্য যাচাইকৃত ও সম্মতিপ্রাপ্ত পরিবারের তথ্য নির্বাচন করুন।');
    $supportType=trim((string)($_POST['support_type']??''));
    if(mb_strlen($supportType)>180)throw new InvalidArgumentException('সহায়তার ধরন ১৮০ অক্ষরের মধ্যে লিখুন।');
    // The household row lock serializes concurrent submissions for this case.
    // Null-safe comparisons make missing dates/types part of the duplicate key.
    $duplicate=$pdo->prepare('SELECT id FROM community_support_records WHERE household_case_id=? AND support_source=? AND support_program=? AND support_type <=> ? AND applied_on <=> ? LIMIT 1');
    $duplicate->execute([$caseId,$source,$program,$supportType!==''?$supportType:null,$appliedOn]);
    if($duplicate->fetchColumn())throw new InvalidArgumentException('একই পরিবার, উৎস, কর্মসূচি, সহায়তার ধরন ও আবেদনের তারিখে একটি রেকর্ড আগে থেকেই আছে। পুনরায় যুক্ত না করে বিদ্যমান রেকর্ড হালনাগাদ করুন।');
    $q=$pdo->prepare('INSERT INTO community_support_records(household_case_id,support_source,support_program,support_type,amount,application_status,applied_on,received_on,reference_note,created_by) VALUES(?,?,?,?,?,?,?,?,?,?)');
    $q->execute([$caseId,$source,$program,$supportType!==''?$supportType:null,$amount!==''?$amount:null,$status,$appliedOn,$receivedOn,trim((string)($_POST['reference_note']??''))?:null,(int)$user['id']]);
    $id=(int)$pdo->lastInsertId();
    $history=$pdo->prepare('INSERT INTO community_support_status_history(support_record_id,from_status,to_status,change_note,changed_by) VALUES(?,NULL,?,?,?)');
    $history->execute([$id,$status,'প্রাথমিক আবেদন/সহায়তার রেকর্ড তৈরি',(int)$user['id']]);
    admin_audit_required($pdo,(int)$user['id'],'community_support_record_created','community_support_record',$id);
    $pdo->commit();
   }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
   $success='সরকারি/অন্যান্য সহায়তার অগ্রগতি ও প্রাথমিক ইতিহাস সংরক্ষণ হয়েছে।';
  }elseif($action==='support_status'){
   if (!admin_role_can((string) $user['role'], 'community.verify')) throw new RuntimeException('সহায়তার আবেদন-অবস্থা পরিবর্তনের অনুমতি নেই।');
   $id=(int)($_POST['id']??0);$status=(string)($_POST['application_status']??'');
   $allowedStatuses=['identified','preparing','submitted','approved','received','not_eligible','closed'];
   if($id<1||!in_array($status,$allowedStatuses,true))throw new InvalidArgumentException('সহায়তার আবেদন-অবস্থা সঠিক নয়।');
   $receivedOn=cd_optional_date((string)($_POST['received_on']??''),'সহায়তা পাওয়ার তারিখ');
   $changeNote=trim((string)($_POST['status_note']??''));
   if(mb_strlen($changeNote)>1000)throw new InvalidArgumentException('পরিবর্তনের কারণ ১০০০ অক্ষরের মধ্যে লিখুন।');
   $pdo->beginTransaction();
   try{
    $current=$pdo->prepare("SELECT r.application_status,r.applied_on,h.verification_status,h.consent_data FROM community_support_records r INNER JOIN household_support_cases h ON h.id=r.household_case_id WHERE r.id=? LIMIT 1 FOR UPDATE");
    $current->execute([$id]);$record=$current->fetch(PDO::FETCH_ASSOC);
    if(!$record)throw new InvalidArgumentException('সহায়তার আবেদনটি পাওয়া যায়নি।');
    if($record['verification_status']!=='verified'||(int)$record['consent_data']!==1)throw new InvalidArgumentException('পরিবারের যাচাই বা সম্মতির অবস্থা পরিবর্তিত হয়েছে; আবেদন হালনাগাদ করা যাবে না।');
    $previous=(string)$record['application_status'];
    if($previous===$status)throw new InvalidArgumentException('আবেদনটি ইতিমধ্যে এই অবস্থায় রয়েছে।');
    $appliedOn=$record['applied_on']!==null?(string)$record['applied_on']:null;
    if($status==='received'&&$receivedOn===null)$receivedOn=date('Y-m-d');
    if($status!=='received')$receivedOn=null;
    if($appliedOn!==null&&$receivedOn!==null&&$receivedOn<$appliedOn)throw new InvalidArgumentException('সহায়তা পাওয়ার তারিখ আবেদনের তারিখের আগে হতে পারে না।');
    $q=$pdo->prepare('UPDATE community_support_records SET application_status=?,received_on=? WHERE id=?');
    $q->execute([$status,$receivedOn,$id]);
    $history=$pdo->prepare('INSERT INTO community_support_status_history(support_record_id,from_status,to_status,change_note,changed_by) VALUES(?,?,?,?,?)');
    $history->execute([$id,$previous,$status,$changeNote!==''?$changeNote:null,(int)$user['id']]);
    admin_audit_required($pdo,(int)$user['id'],'community_support_record_status_changed','community_support_record',$id);
    $pdo->commit();
   }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
   $success='সহায়তা আবেদনের অবস্থা ও পরিবর্তনের ইতিহাস হালনাগাদ হয়েছে।';
  }elseif($action==='issue'){
   if (!admin_role_can((string) $user['role'], 'community.manage')) throw new RuntimeException('উন্নয়ন সমস্যা যুক্ত করার অনুমতি নেই।');
   $title=trim((string)($_POST['title_bn']??''));$desc=trim((string)($_POST['description']??''));$category=(string)($_POST['issue_category']??'other');$priority=(string)($_POST['priority']??'normal');$lat=trim((string)($_POST['latitude']??''));$lng=trim((string)($_POST['longitude']??''));$locality=(int)($_POST['locality_id']??0);$ward=(int)($_POST['ward_id']??0);
   list($locality,$ward)=cd_validate_location($pdo,$locality,$ward);
   if($title===''||mb_strlen($title)>220||$desc===''||mb_strlen($desc)>10000)throw new InvalidArgumentException('সমস্যার শিরোনাম ও বিবরণ আবশ্যক।');
   $cats=['road','bridge','culvert','drainage','water','sanitation','education','health','electricity','playground','river_erosion','disaster','other'];
   if(!in_array($category,$cats,true)||!in_array($priority,['low','normal','high','urgent'],true))throw new InvalidArgumentException('সমস্যার ধরন বা অগ্রাধিকার সঠিক নয়।');
   if(($lat!==''&&(!is_numeric($lat)||(float)$lat < -90||(float)$lat>90))||($lng!==''&&(!is_numeric($lng)||(float)$lng < -180||(float)$lng>180)))throw new InvalidArgumentException('অবস্থানাঙ্ক সঠিক নয়।');
   $pdo->beginTransaction();try{$q=$pdo->prepare("INSERT INTO development_issues(issue_ref,locality_id,ward_id,title_bn,issue_category,description,location_details,latitude,longitude,priority,status,public_summary,reported_by) VALUES(?,?,?,?,?,?,?,?,?,?,'reported',?,?)");
   $q->execute([cd_ref('DI'),$locality,$ward,$title,$category,$desc,trim((string)($_POST['location_details']??''))?:null,$lat!==''?(float)$lat:null,$lng!==''?(float)$lng:null,$priority,isset($_POST['public_summary'])?1:0,(int)$user['id']]);
   $id=(int)$pdo->lastInsertId();admin_audit_required($pdo,(int)$user['id'],'development_issue_created','development_issue',$id);$pdo->commit();$success='এলাকার সমস্যা সংরক্ষণ হয়েছে। যাচাইয়ের পর পাবলিক ড্যাশবোর্ডে দেখানো যাবে।';}catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
  }elseif($action==='issue_status'){
   if (!admin_role_can((string) $user['role'], 'community.verify')) throw new RuntimeException('অবস্থা হালনাগাদের অনুমতি নেই।');
   $id=(int)($_POST['id']??0);$status=(string)($_POST['status']??'');$note=trim((string)($_POST['status_note']??''));
   $allowedStatuses=['reported','verified','submitted','in_progress','resolved','rejected'];
   if($id<1||!in_array($status,$allowedStatuses,true)||mb_strlen($note)>1000)throw new InvalidArgumentException('সমস্যার অবস্থা বা মন্তব্য সঠিক নয়।');
   if(in_array($status,['resolved','rejected'],true)&&$note==='')throw new InvalidArgumentException('সমাধান বা বাতিল করার কারণ লিখতে হবে।');
   $pdo->beginTransaction();
   try{
    $lock=$pdo->prepare('SELECT status FROM development_issues WHERE id=? FOR UPDATE');$lock->execute([$id]);$previous=$lock->fetchColumn();
    if($previous===false)throw new InvalidArgumentException('উন্নয়ন সমস্যাটি পাওয়া যায়নি।');
    if((string)$previous===$status)throw new InvalidArgumentException('সমস্যাটি ইতিমধ্যে এই অবস্থায় রয়েছে।');
    $history=$pdo->prepare('INSERT INTO development_issue_status_history(development_issue_id,from_status,to_status,status_note,changed_by) VALUES(?,?,?,?,?)');
    $history->execute([$id,(string)$previous,$status,$note!==''?$note:null,(int)$user['id']]);
    $q=$pdo->prepare('UPDATE development_issues SET status=?,reviewed_by=?,reviewed_at=NOW() WHERE id=?');
    $q->execute([$status,(int)$user['id'],$id]);
    admin_audit_required($pdo,(int)$user['id'],'development_issue_status_changed','development_issue',$id);
    $pdo->commit();
   }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
   $success='উন্নয়ন সমস্যার অবস্থা ও অগ্রগতি ইতিহাস সংরক্ষিত হয়েছে।';
  }elseif($action==='issue_progress'){
    if (!admin_role_can((string) $user['role'], 'community.verify')) throw new RuntimeException('উন্নয়ন অগ্রগতি হালনাগাদের অনুমতি নেই।');
    $id=(int)($_POST['id']??0);$office=trim((string)($_POST['responsible_office']??''));$percent=filter_var($_POST['progress_percent']??0,FILTER_VALIDATE_INT);$note=trim((string)($_POST['progress_note']??''));$next=cd_optional_date((string)($_POST['next_review_date']??''),'পরবর্তী পর্যালোচনার তারিখ');
    if($id<1||$office===''||mb_strlen($office)>180||$percent===false||$percent<0||$percent>100||$note===''||mb_strlen($note)>2000)throw new InvalidArgumentException('দায়িত্বপ্রাপ্ত দপ্তর, ০–১০০ শতাংশ অগ্রগতি এবং অগ্রগতির বিবরণ সঠিকভাবে দিন।');
    $pdo->beginTransaction();
    try{
     $lock=$pdo->prepare('SELECT id FROM development_issues WHERE id=? FOR UPDATE');$lock->execute([$id]);
     if(!$lock->fetchColumn())throw new InvalidArgumentException('উন্নয়ন সমস্যাটি পাওয়া যায়নি।');
     $q=$pdo->prepare('INSERT INTO development_issue_progress_updates(development_issue_id,responsible_office,progress_percent,progress_note,next_review_date,updated_by) VALUES(?,?,?,?,?,?)');
     $q->execute([$id,$office,(int)$percent,$note,$next,(int)$user['id']]);
     admin_audit_required($pdo,(int)$user['id'],'development_issue_progress_updated','development_issue',$id);
     $pdo->commit();
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
    $success='দায়িত্বপ্রাপ্ত দপ্তর ও উন্নয়নের অগ্রগতি সংরক্ষিত হয়েছে。';
   }elseif($action==='issue_evidence'){
    if (!admin_role_can((string) $user['role'], 'community.verify')) throw new RuntimeException('প্রমাণপত্র সংযুক্ত করার অনুমতি নেই।');
    $id=(int)($_POST['id']??0);
    if($id<1||!isset($_FILES['evidence_file'])||!is_array($_FILES['evidence_file']))throw new InvalidArgumentException('উন্নয়ন সমস্যা ও প্রমাণপত্র নির্বাচন করুন।');
    $meta=evidence_accept_upload($_FILES['evidence_file']);
    $pdo->beginTransaction();
    $storedPath=null;
    try{
     $lock=$pdo->prepare('SELECT id FROM development_issues WHERE id=? FOR UPDATE');$lock->execute([$id]);
     if(!$lock->fetchColumn())throw new InvalidArgumentException('উন্নয়ন সমস্যাটি পাওয়া যায়নি।');
     $directory=evidence_storage_directory();
     $storageName=bin2hex(random_bytes(32)).'.'.$meta['extension'];
     $storedPath=$directory.DIRECTORY_SEPARATOR.$storageName;
     if(!move_uploaded_file((string)$_FILES['evidence_file']['tmp_name'],$storedPath))throw new RuntimeException('ব্যক্তিগত সংরক্ষণাগারে ফাইল রাখা যায়নি।');
     @chmod($storedPath,0600);
     $q=$pdo->prepare('INSERT INTO development_issue_evidence(development_issue_id,original_name,storage_name,mime_type,file_size,sha256,uploaded_by) VALUES(?,?,?,?,?,?,?)');
     $q->execute([$id,$meta['original_name'],$storageName,$meta['mime'],$meta['size'],$meta['sha256'],(int)$user['id']]);
     $evidenceId=(int)$pdo->lastInsertId();
     admin_audit_required($pdo,(int)$user['id'],'development_issue_evidence_uploaded','development_issue_evidence',$evidenceId);
     $pdo->commit();
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();if($storedPath&&is_file($storedPath))@unlink($storedPath);throw $e;}
    $success='প্রমাণপত্র নিরাপদ ব্যক্তিগত সংরক্ষণাগারে যুক্ত হয়েছে।';
  }elseif($action==='issue_inspection'){
    if (!admin_role_can((string) $user['role'], 'community.verify')) throw new RuntimeException('পরিদর্শন প্রতিবেদন যুক্ত করার অনুমতি নেই।');
    $id=(int)($_POST['id']??0);$date=cd_optional_date((string)($_POST['inspected_on']??''),'পরিদর্শনের তারিখ');$findings=trim((string)($_POST['inspection_findings']??''));$recommendation=trim((string)($_POST['recommended_action']??''));$reference=trim((string)($_POST['official_reference']??''));
    if($id<1||$date===null||$findings===''||mb_strlen($findings)>10000||mb_strlen($recommendation)>5000||mb_strlen($reference)>180)throw new InvalidArgumentException('পরিদর্শনের তারিখ ও পর্যবেক্ষণ লিখুন; অন্যান্য তথ্যের দৈর্ঘ্য সীমার মধ্যে রাখুন।');
    $pdo->beginTransaction();
    try{
     $lock=$pdo->prepare('SELECT id FROM development_issues WHERE id=? FOR UPDATE');$lock->execute([$id]);
     if(!$lock->fetchColumn())throw new InvalidArgumentException('উন্নয়ন সমস্যাটি পাওয়া যায়নি।');
     $q=$pdo->prepare('INSERT INTO development_issue_inspections(development_issue_id,inspected_on,inspection_findings,recommended_action,official_reference,created_by) VALUES(?,?,?,?,?,?)');
     $q->execute([$id,$date,$findings,$recommendation!==''?$recommendation:null,$reference!==''?$reference:null,(int)$user['id']]);
     admin_audit_required($pdo,(int)$user['id'],'development_issue_inspection_created','development_issue',$id);
     $pdo->commit();
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
    $success='সরেজমিন পরিদর্শন প্রতিবেদন সংরক্ষিত হয়েছে।';
   }else throw new InvalidArgumentException('অনুরোধটি সঠিক নয়।');
 }catch(InvalidArgumentException $e){$error=$e->getMessage();}catch(RuntimeException $e){$error=$e->getMessage();}
 catch(PDOException $e){error_log('Community data save: '.$e->getMessage());$error=(string)$e->getCode()==='23000'?'একই এলাকার নাম আগে যুক্ত আছে।':'তথ্য সংরক্ষণ করা যায়নি; ডেটাবেজ আপডেট হয়েছে কি না পরীক্ষা করুন।';}
 catch(Throwable $e){error_log('Community data error: '.$e->getMessage());$error='তথ্য সংরক্ষণ করা যায়নি।';}
}
if($_SERVER['REQUEST_METHOD']==='POST'&&$success!==''){header('Location: community-data.php?saved=1');exit;}
if(isset($_GET['saved']))$success='পরিবর্তন সফলভাবে সংরক্ষিত হয়েছে।';
$localities=$pdo->query("SELECT l.id,l.parent_id,l.locality_type,l.name_bn,l.name_en,COALESCE(NULLIF(l.name_bn,''),l.name_en) AS display_name,COALESCE(NULLIF(p.name_bn,''),p.name_en) AS parent_display FROM community_localities l LEFT JOIN community_localities p ON p.id=l.parent_id WHERE l.is_active=1 ORDER BY l.sort_order,COALESCE(NULLIF(l.name_bn,''),l.name_en)")->fetchAll();
$canViewSensitive = admin_role_can((string) $user['role'], 'community.verify');
$caseNameSql=$canViewSensitive?'h.household_contact_name':'NULL';
$casePhoneSql=$canViewSensitive?'h.household_contact_phone':'NULL';
$cases=$pdo->query("SELECT h.id,h.case_ref,".$caseNameSql." AS household_contact_name,".$casePhoneSql." AS household_contact_phone,h.household_size,h.support_categories,h.priority,h.verification_status,h.consent_public_stats,COALESCE(NULLIF(l.name_bn,''),l.name_en) AS locality_name,COALESCE(NULLIF(w.name_bn,''),w.name_en) AS ward_name FROM household_support_cases h LEFT JOIN community_localities l ON l.id=h.locality_id LEFT JOIN community_localities w ON w.id=h.ward_id ORDER BY h.created_at DESC LIMIT 100")->fetchAll();
$householdHistory=[];if($canViewSensitive){$historyTable=$pdo->query("SHOW TABLES LIKE 'household_verification_history'")->fetchColumn();if($historyTable){$householdHistory=$pdo->query('SELECT v.household_case_id,v.from_status,v.to_status,v.review_note,v.created_at,u.name AS reviewer_name,h.case_ref FROM household_verification_history v INNER JOIN household_support_cases h ON h.id=v.household_case_id LEFT JOIN admin_users u ON u.id=v.reviewed_by ORDER BY v.created_at DESC,v.id DESC LIMIT 200')->fetchAll();}}
$issues=$pdo->query("SELECT d.id,d.issue_ref,d.title_bn,d.issue_category,d.description,d.location_details,d.priority,d.status,d.public_summary,d.created_at,d.updated_at,COALESCE(NULLIF(l.name_bn,''),l.name_en) AS locality_name,COALESCE(NULLIF(w.name_bn,''),w.name_en) AS ward_name,p.responsible_office,p.progress_percent,p.progress_note,p.next_review_date FROM development_issues d LEFT JOIN community_localities l ON l.id=d.locality_id LEFT JOIN community_localities w ON w.id=d.ward_id LEFT JOIN (SELECT development_issue_id,MAX(id) AS latest_id FROM development_issue_progress_updates GROUP BY development_issue_id) latest ON latest.development_issue_id=d.id LEFT JOIN development_issue_progress_updates p ON p.id=latest.latest_id ORDER BY d.created_at DESC LIMIT 100")->fetchAll();
$issueHistory=$canViewSensitive?$pdo->query('SELECT h.from_status,h.to_status,h.status_note,h.created_at,u.name AS changed_by_name,d.issue_ref FROM development_issue_status_history h INNER JOIN development_issues d ON d.id=h.development_issue_id LEFT JOIN admin_users u ON u.id=h.changed_by ORDER BY h.created_at DESC LIMIT 100')->fetchAll():[];
 $issueProgressHistory=$canViewSensitive?$pdo->query('SELECT p.responsible_office,p.progress_percent,p.progress_note,p.next_review_date,p.created_at,u.name AS updated_by_name,d.issue_ref FROM development_issue_progress_updates p INNER JOIN development_issues d ON d.id=p.development_issue_id LEFT JOIN admin_users u ON u.id=p.updated_by ORDER BY p.created_at DESC LIMIT 100')->fetchAll():[];
 $issueEvidence=$canViewSensitive?$pdo->query('SELECT e.id,e.development_issue_id,e.original_name,e.mime_type,e.file_size,e.created_at,u.name AS uploader_name FROM development_issue_evidence e LEFT JOIN admin_users u ON u.id=e.uploaded_by ORDER BY e.created_at DESC,e.id DESC LIMIT 300')->fetchAll():[];
 $issueInspectionHistory=$canViewSensitive?$pdo->query('SELECT i.inspected_on,i.inspection_findings,i.recommended_action,i.official_reference,i.created_at,u.name AS inspector_name,d.issue_ref FROM development_issue_inspections i INNER JOIN development_issues d ON d.id=i.development_issue_id LEFT JOIN admin_users u ON u.id=i.created_by ORDER BY i.inspected_on DESC,i.id DESC LIMIT 100')->fetchAll():[];
$supportRows=$canViewSensitive?$pdo->query("SELECT r.id,r.support_source,r.support_program,r.application_status,r.amount,r.applied_on,r.received_on,h.case_ref,h.household_contact_name FROM community_support_records r INNER JOIN household_support_cases h ON h.id=r.household_case_id ORDER BY r.created_at DESC LIMIT 100")->fetchAll():[];
$supportHistory=$canViewSensitive?$pdo->query("SELECT x.support_record_id,x.from_status,x.to_status,x.change_note,x.created_at,u.name AS changed_by_name,r.support_program,h.case_ref FROM community_support_status_history x INNER JOIN community_support_records r ON r.id=x.support_record_id INNER JOIN household_support_cases h ON h.id=r.household_case_id LEFT JOIN admin_users u ON u.id=x.changed_by ORDER BY x.created_at DESC,x.id DESC LIMIT 200")->fetchAll():[];
$supportProgramSummary=$canViewSensitive?$pdo->query("SELECT r.support_source,r.support_program,COUNT(*) AS total_records,SUM(CASE WHEN r.application_status='submitted' THEN 1 ELSE 0 END) AS submitted_count,SUM(CASE WHEN r.application_status='approved' THEN 1 ELSE 0 END) AS approved_count,SUM(CASE WHEN r.application_status='received' THEN 1 ELSE 0 END) AS received_count,SUM(CASE WHEN r.application_status='not_eligible' THEN 1 ELSE 0 END) AS not_eligible_count,SUM(CASE WHEN r.application_status='closed' THEN 1 ELSE 0 END) AS closed_count,SUM(CASE WHEN r.application_status='received' THEN COALESCE(r.amount,0) ELSE 0 END) AS recorded_received_amount,MAX(r.created_at) AS latest_record_at FROM community_support_records r INNER JOIN household_support_cases h ON h.id=r.household_case_id WHERE h.verification_status='verified' AND h.consent_data=1 GROUP BY r.support_source,r.support_program ORDER BY r.support_source,r.support_program")->fetchAll():[];
$supportLocationSummary=$canViewSensitive?$pdo->query("SELECT COALESCE(root_l.id,root_w.id) AS root_id,COALESCE(NULLIF(root_l.name_bn,''),root_l.name_en,NULLIF(root_w.name_bn,''),root_w.name_en,'এলাকা অনির্ধারিত') AS root_name,COALESCE(NULLIF(w.name_bn,''),w.name_en,'ওয়ার্ড উল্লেখ নেই') AS ward_name,r.support_source,COUNT(DISTINCT r.id) AS total_records,COUNT(DISTINCT CASE WHEN r.application_status='submitted' THEN r.id END) AS submitted_count,COUNT(DISTINCT CASE WHEN r.application_status='approved' THEN r.id END) AS approved_count,COUNT(DISTINCT CASE WHEN r.application_status='received' THEN r.id END) AS received_count,COUNT(DISTINCT CASE WHEN r.application_status='not_eligible' THEN r.id END) AS not_eligible_count,COUNT(DISTINCT CASE WHEN r.application_status='closed' THEN r.id END) AS closed_count,SUM(CASE WHEN r.application_status='received' THEN COALESCE(r.amount,0) ELSE 0 END) AS recorded_received_amount FROM community_support_records r INNER JOIN household_support_cases h ON h.id=r.household_case_id LEFT JOIN community_localities loc ON loc.id=h.locality_id LEFT JOIN community_localities locp ON locp.id=loc.parent_id LEFT JOIN community_localities locg ON locg.id=locp.parent_id LEFT JOIN community_localities w ON w.id=h.ward_id AND w.locality_type='ward' LEFT JOIN community_localities root_l ON root_l.id=CASE WHEN loc.locality_type IN ('union','municipality','city_corporation') THEN loc.id WHEN locp.locality_type IN ('union','municipality','city_corporation') THEN locp.id WHEN locg.locality_type IN ('union','municipality','city_corporation') THEN locg.id ELSE NULL END LEFT JOIN community_localities root_w ON root_w.id=w.parent_id AND root_w.locality_type IN ('union','municipality','city_corporation') WHERE h.verification_status='verified' AND h.consent_data=1 GROUP BY COALESCE(root_l.id,root_w.id),w.id,r.support_source,root_name,ward_name ORDER BY root_name,ward_name,r.support_source")->fetchAll():[];
$issueLocationSummary=$canViewSensitive?$pdo->query("SELECT COALESCE(root_l.id,root_w.id) AS root_id,COALESCE(NULLIF(root_l.name_bn,''),root_l.name_en,NULLIF(root_w.name_bn,''),root_w.name_en,'এলাকা অনির্ধারিত') AS root_name,COALESCE(NULLIF(w.name_bn,''),w.name_en,'ওয়ার্ড উল্লেখ নেই') AS ward_name,COUNT(d.id) AS total_issues,SUM(CASE WHEN d.status IN ('reported','verified','submitted') THEN 1 ELSE 0 END) AS pending_issues,SUM(CASE WHEN d.status='in_progress' THEN 1 ELSE 0 END) AS in_progress_issues,SUM(CASE WHEN d.status='resolved' THEN 1 ELSE 0 END) AS resolved_issues,SUM(CASE WHEN d.status='rejected' THEN 1 ELSE 0 END) AS rejected_issues,MAX(d.updated_at) AS latest_update FROM development_issues d LEFT JOIN community_localities loc ON loc.id=d.locality_id LEFT JOIN community_localities locp ON locp.id=loc.parent_id LEFT JOIN community_localities locg ON locg.id=locp.parent_id LEFT JOIN community_localities w ON w.id=d.ward_id AND w.locality_type='ward' LEFT JOIN community_localities root_l ON root_l.id=CASE WHEN loc.locality_type IN ('union','municipality','city_corporation') THEN loc.id WHEN locp.locality_type IN ('union','municipality','city_corporation') THEN locp.id WHEN locg.locality_type IN ('union','municipality','city_corporation') THEN locg.id ELSE NULL END LEFT JOIN community_localities root_w ON root_w.id=w.parent_id AND root_w.locality_type IN ('union','municipality','city_corporation') GROUP BY COALESCE(root_l.id,root_w.id),w.id,root_name,ward_name ORDER BY root_name,ward_name")->fetchAll():[];

?><!doctype html><html lang="bn"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>জনকল্যাণ ও স্থানীয় উন্নয়ন তথ্য</title><link rel="stylesheet" href="../assets/css/admin-ui.css?v=20261213-admin-shell1"><style>
*{box-sizing:border-box}body{margin:0;background:#f4f7f2;color:#193a30;font-family:system-ui,"Noto Sans Bengali",sans-serif}.wrap{width:min(1180px,calc(100% - 28px));margin:auto}header{background:#103b31;color:#fff;padding:16px}header a{float:right;color:#fff}main{padding:24px 0}.panel{background:#fff;border:1px solid #e1e9df;border-radius:14px;padding:18px;margin:16px 0}.grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}label{display:block;font-weight:650;margin:10px 0 5px}input,select,textarea{width:100%;padding:10px;border:1px solid #d4dfd4;border-radius:8px;font:inherit}textarea{min-height:85px}.checks{display:flex;flex-wrap:wrap;gap:12px}.checks label{font-weight:400}.checks input{width:auto}.btn,button{display:inline-block;border:0;border-radius:8px;background:#176344;color:#fff;padding:10px 14px;font:inherit;font-weight:700;cursor:pointer;text-decoration:none}.msg{padding:11px;border-radius:9px;background:#eaf7ed;margin:12px 0}.err{background:#fff0ec;color:#943d2a}.table-wrap{overflow:auto}table{width:100%;border-collapse:collapse;min-width:760px}td,th{text-align:left;padding:9px;border-bottom:1px solid #edf1ec;font-size:13px}small,.muted{color:#68776e}.inline-form{display:flex;gap:6px;align-items:center}.inline-form select{min-width:130px}.inline-form button{padding:7px 10px}@media(max-width:650px){.grid{grid-template-columns:1fr}.panel{padding:13px}}
</style></head><body class="admin-module-page"><?php admin_render_header($user, 'জনকল্যাণ ও স্থানীয় উন্নয়ন', 'community'); ?><main class="wrap"><h1>সামাজিক তথ্য ও উন্নয়ন সমস্যা</h1><p class="muted">ব্যক্তিগত তথ্য কেবল অনুমোদিত প্রশাসনিক ব্যবহারকারীর জন্য। যাচাই ও সম্মতি ছাড়া কোনো পরিবার পাবলিক পরিসংখ্যানে যুক্ত হবে না।</p>
<?php if($error):?><div class="msg err"><?=cd_e($error)?></div><?php endif;?><?php if($success):?><div class="msg"><?=cd_e($success)?></div><?php endif;?>
<?php if (admin_role_can((string) $user['role'], 'community.manage')):?>
<section class="panel"><h2>বিভাগ থেকে গ্রাম/মৌজা/মহল্লা পর্যন্ত এলাকা যুক্ত করুন</h2><form method="post"><input type="hidden" name="csrf" value="<?=cd_e(admin_csrf_token())?>"><input type="hidden" name="action" value="locality"><div class="grid"><div><label>এলাকার ধরন</label><select name="locality_type"><option value="division">বিভাগ</option><option value="district">জেলা</option><option value="upazila">উপজেলা</option><option value="city_corporation">সিটি করপোরেশন</option><option value="municipality">পৌরসভা</option><option value="union">ইউনিয়ন</option><option value="ward">ওয়ার্ড</option><option value="mouza">মৌজা</option><option value="village">গ্রাম</option><option value="neighbourhood">মহল্লা</option></select></div><div><label>অভিভাবক এলাকা (ঐচ্ছিক)</label><select name="parent_id"><option value="0">নির্বাচন করুন</option><?php foreach($localities as $l):?><option value="<?=(int)$l['id']?>"><?=cd_e(($l['parent_display']??'')!=='' ? $l['parent_display'].' · '.$l['display_name'] : $l['display_name'])?></option><?php endforeach;?></select></div><div><label>বাংলা নাম *</label><input name="name_bn" maxlength="180" required></div><div><label>ইংরেজি নাম</label><input name="name_en" maxlength="180"></div><div><label>কোড (ঐচ্ছিক)</label><input name="code" maxlength="40"></div><div><label>প্রদর্শনের ক্রম</label><input type="number" name="sort_order" value="0"></div></div><button>এলাকা সংরক্ষণ</button></form><p class="muted">এলাকার নাম সরকারি/প্রামাণ্য উৎসের সঙ্গে মিলিয়ে যুক্ত করুন।</p></section>
<section class="panel"><h2>সরকারি এলাকা ডিরেক্টরি</h2><p class="muted">DPHE-এর সরকারি জিও-কোড তালিকা থেকে আমদানি করা ইংরেজি বানান রাখা হয়েছে। বাংলা বানান স্থানীয় ইউনিয়ন পরিষদের নথির সঙ্গে মিলিয়ে পর্যায়ক্রমে যাচাই করা হবে। ওয়ার্ড-সংযোগ কেবল সরকারি ওয়ার্ড তালিকা পাওয়া গেলে দেখানো হয়েছে।</p><div class="table-wrap"><table><thead><tr><th>এলাকা</th><th>ধরন</th><th>অভিভাবক</th><th>বাংলা নাম</th></tr></thead><tbody><?php foreach($localities as $l):?><tr><td><?=cd_e($l['display_name'])?></td><td><?=cd_e(['division'=>'বিভাগ','district'=>'জেলা','upazila'=>'উপজেলা','city_corporation'=>'সিটি করপোরেশন','municipality'=>'পৌরসভা','union'=>'ইউনিয়ন','ward'=>'ওয়ার্ড','mouza'=>'মৌজা','village'=>'গ্রাম','neighbourhood'=>'মহল্লা'][$l['locality_type']]??$l['locality_type'])?></td><td><?=cd_e((string)($l['parent_display']?:'—'))?></td><td><?=$l['name_bn']?'যাচাইকৃত/নথিভুক্ত':'বাংলা বানান যাচাই বাকি'?></td></tr><?php endforeach;?></tbody></table></div></section>
<section class="panel"><h2>সরকারি তালিকার বাংলা বানান যাচাই / সংশোধন</h2><form method="post"><input type="hidden" name="csrf" value="<?=cd_e(admin_csrf_token())?>"><input type="hidden" name="action" value="locality_name_update"><div class="grid"><div><label>এলাকা নির্বাচন</label><select name="locality_id" required><option value="">নির্বাচন করুন</option><?php foreach($localities as $l):?><option value="<?=(int)$l['id']?>"><?=cd_e(($l['parent_display']??'')!=='' ? $l['parent_display'].' · '.$l['display_name'] : $l['display_name'])?></option><?php endforeach;?></select></div><div><label>যাচাইকৃত বাংলা নাম *</label><input name="name_bn" maxlength="180" required></div></div><button>বাংলা নাম সংরক্ষণ</button></form><p class="muted">ইউনিয়ন পরিষদের সরকারি নথি মিলিয়ে নাম লিখুন; অনুমানভিত্তিক বানান সংরক্ষণ করবেন না।</p></section>
<section class="panel"><h2>পরিবারের সহায়তা-প্রয়োজনীয় তথ্য নিবন্ধন</h2><form method="post"><input type="hidden" name="csrf" value="<?=cd_e(admin_csrf_token())?>"><input type="hidden" name="action" value="household"><div class="grid"><div><label>যোগাযোগ ব্যক্তির নাম *</label><input name="contact_name" required maxlength="180"></div><div><label>যোগাযোগ নম্বর (ঐচ্ছিক)</label><input name="contact_phone" maxlength="30"></div><div class="admin-locality-picker" style="grid-column:1/-1"><label for="cd-locality-search">জাতীয় এলাকার নাম খুঁজুন</label><div class="grid"><div><input id="cd-locality-search" type="search" minlength="2" maxlength="120" placeholder="ইউনিয়ন / পৌরসভা / সিটি করপোরেশন / থানা লিখুন"></div><div><button type="button" id="cd-locality-search-button">এলাকা খুঁজুন</button></div><div><label for="cd-locality-root">প্রশাসনিক এলাকা</label><select id="cd-locality-root" disabled><option value="">আগে এলাকার নাম খুঁজুন</option></select></div><div><label for="cd-locality-place">গ্রাম / মৌজা / মহল্লা (ঐচ্ছিক)</label><select id="cd-locality-place" disabled><option value="">প্রথমে প্রশাসনিক এলাকা নির্বাচন করুন</option></select></div><div><label for="cd-locality-ward">ওয়ার্ড (ঐচ্ছিক)</label><select id="cd-locality-ward" disabled><option value="0">ওয়ার্ড নির্বাচন করুন</option></select></div></div><input type="hidden" name="locality_id" id="cd-locality-id" value="0"><input type="hidden" name="ward_id" id="cd-ward-id" value="0"><p id="cd-locality-status" class="muted" aria-live="polite">কমপক্ষে ২ অক্ষর লিখে এলাকার তালিকা খুঁজুন।</p></div><div><label>পরিবারের সদস্যসংখ্যা *</label><input type="number" name="household_size" min="1" max="50" value="1" required></div><div><label>মাসিক আয় (ঐচ্ছিক, টাকা)</label><input type="number" name="monthly_income" min="0" step="0.01"></div><div><label>অগ্রাধিকার</label><select name="priority"><option value="normal">সাধারণ</option><option value="high">উচ্চ</option><option value="urgent">জরুরি</option><option value="low">কম</option></select></div></div><label>সহায়তার প্রয়োজন (এক বা একাধিক)</label><div class="checks"><?php foreach(['extreme_poverty'=>'হতদরিদ্র','poverty'=>'দরিদ্র','elderly'=>'বয়স্ক','widow'=>'বিধবা','disability'=>'প্রতিবন্ধিতা','orphan'=>'এতিম','education'=>'শিক্ষা','medical'=>'চিকিৎসা','food'=>'খাদ্য','housing'=>'বাসস্থান','disaster'=>'দুর্যোগ','other'=>'অন্যান্য'] as $k=>$v):?><label><input type="checkbox" name="categories[]" value="<?=$k?>"> <?=$v?></label><?php endforeach;?></div><label>ঠিকানা / পরিচিতি (ঐচ্ছিক)</label><input name="address_details" maxlength="500"><label>গোপনীয় পর্যবেক্ষণ (ঐচ্ছিক)</label><textarea name="notes_private" maxlength="10000"></textarea><div class="checks"><label><input type="checkbox" name="consent_data" value="1" required> তথ্য সংগ্রহ ও সহায়তা সমন্বয়ের সম্মতি নেওয়া হয়েছে *</label><label><input type="checkbox" name="consent_public_stats" value="1"> পরিচয়বিহীন সমষ্টিগত পরিসংখ্যানে অন্তর্ভুক্তির সম্মতি</label></div><button>পরিবারের তথ্য সংরক্ষণ</button></form></section>
<?php if($canViewSensitive):?><section class="panel"><h2>সরকারি / ফাউন্ডেশন সহায়তার আবেদন ও অগ্রগতি</h2><form method="post"><input type="hidden" name="csrf" value="<?=cd_e(admin_csrf_token())?>"><input type="hidden" name="action" value="support_record"><div class="grid"><div><label>পরিবারের কেস *</label><select name="household_case_id" required><option value="">নির্বাচন করুন</option><?php foreach($cases as $r):if($r['verification_status']==='verified'&&!empty($r['household_contact_name'])):?><option value="<?=(int)$r['id']?>"><?=cd_e($r['case_ref'].' · '.$r['household_contact_name'])?></option><?php endif;endforeach;?></select></div><div><label>সহায়তার উৎস</label><select name="support_source"><option value="government">সরকারি</option><option value="foundation">ফাউন্ডেশন</option><option value="private_donor">ব্যক্তিগত দাতা</option><option value="other">অন্যান্য</option></select></div><div><label>কর্মসূচি / ভাতার নাম *</label><input name="support_program" maxlength="180" required placeholder="যেমন: বয়স্ক ভাতা"></div><div><label>সহায়তার ধরন</label><input name="support_type" maxlength="120"></div><div><label>পরিমাণ (টাকা, ঐচ্ছিক)</label><input type="number" name="support_amount" min="0" step="0.01"></div><div><label>আবেদনের অবস্থা</label><select name="application_status"><?php foreach(['identified'=>'শনাক্ত','preparing'=>'প্রস্তুতি চলছে','submitted'=>'আবেদন জমা','approved'=>'অনুমোদিত','received'=>'সহায়তা পেয়েছেন','not_eligible'=>'যোগ্য নন','closed'=>'বন্ধ'] as $k=>$v):?><option value="<?=$k?>"><?=$v?></option><?php endforeach;?></select></div><div><label>আবেদনের তারিখ</label><input type="date" name="applied_on"></div><div><label>সহায়তা পাওয়ার তারিখ</label><input type="date" name="received_on"></div></div><label>রেফারেন্স / নোট (ব্যক্তিগত)</label><input name="reference_note" maxlength="255"><button>সহায়তার তথ্য সংরক্ষণ</button></form></section><?php endif;?>
<section class="panel"><h2>সহায়তার আবেদন ও প্রাপ্তির ইতিহাস</h2><div class="table-wrap"><table><thead><tr><th>কেস</th><th>পরিবার</th><th>উৎস</th><th>কর্মসূচি</th><th>অবস্থা</th><th>পরিমাণ</th><th>তারিখ</th></tr></thead><tbody><?php foreach($supportRows as $r):?><tr><td><?=cd_e($r['case_ref'])?></td><td><?=cd_e($r['household_contact_name'])?></td><td><?=cd_e(['government'=>'সরকারি','foundation'=>'ফাউন্ডেশন','private_donor'=>'ব্যক্তিগত দাতা','other'=>'অন্যান্য'][$r['support_source']]??$r['support_source'])?></td><td><?=cd_e($r['support_program'])?></td><td><?php if($canViewSensitive):?><form method="post" class="inline-form"><input type="hidden" name="csrf" value="<?=cd_e(admin_csrf_token())?>"><input type="hidden" name="action" value="support_status"><input type="hidden" name="id" value="<?=(int)$r['id']?>"><select name="application_status"><?php foreach(['identified'=>'শনাক্ত','preparing'=>'প্রস্তুতি চলছে','submitted'=>'আবেদন জমা','approved'=>'অনুমোদিত','received'=>'সহায়তা পেয়েছেন','not_eligible'=>'যোগ্য নন','closed'=>'বন্ধ'] as $k=>$v):?><option value="<?=$k?>" <?=$r['application_status']===$k?'selected':''?>><?=$v?></option><?php endforeach;?></select><input type="date" name="received_on" value="<?=cd_e((string)($r['received_on']??''))?>" aria-label="সহায়তা পাওয়ার তারিখ"><input name="status_note" maxlength="1000" placeholder="পরিবর্তনের কারণ (ঐচ্ছিক)" aria-label="পরিবর্তনের কারণ"><button>আপডেট</button></form><?php else:?><?=cd_e($r['application_status'])?><?php endif;?></td><td><?=$r['amount']===null?'—':'৳'.number_format((float)$r['amount'],2)?></td><td><?=cd_e($r['received_on']?:$r['applied_on'])?></td></tr><?php endforeach;?><?php if(!$supportRows):?><tr><td colspan="7">এখনো কোনো সহায়তার রেকর্ড নেই।</td></tr><?php endif;?></tbody></table></div></section>
<?php if($canViewSensitive):?><section class="panel"><h2>সহায়তার আবেদন পরিবর্তনের ইতিহাস (সর্বশেষ ২০০)</h2><div class="table-wrap"><table><thead><tr><th>কেস</th><th>কর্মসূচি</th><th>আগের অবস্থা</th><th>নতুন অবস্থা</th><th>পরিবর্তনের কারণ</th><th>দায়িত্বপ্রাপ্ত</th><th>সময়</th></tr></thead><tbody><?php foreach($supportHistory as $h):?><tr><td><?=cd_e($h['case_ref'])?></td><td><?=cd_e($h['support_program'])?></td><td><?=cd_e($h['from_status']??'প্রাথমিক রেকর্ড')?></td><td><?=cd_e($h['to_status'])?></td><td><?=cd_e($h['change_note']??'—')?></td><td><?=cd_e($h['changed_by_name']??'অ্যাকাউন্ট অনুপলব্ধ')?></td><td><?=cd_e($h['created_at'])?></td></tr><?php endforeach;?><?php if(!$supportHistory):?><tr><td colspan="7">এখনো কোনো পরিবর্তনের ইতিহাস নেই।</td></tr><?php endif;?></tbody></table></div></section><?php endif;?>
<?php if($canViewSensitive):?><section class="panel"><h2>ইউনিয়ন / পৌরসভা ও ওয়ার্ডভিত্তিক সহায়তা রিপোর্ট</h2><p class="muted">শুধু যাচাইকৃত এবং তথ্য-সংগ্রহে সম্মত পরিবারের সহায়তা রেকর্ড গণনা করা হয়েছে। ব্যক্তিগত পরিচয়, ফোন নম্বর বা ঠিকানা এখানে দেখানো হয় না। কোনো রেকর্ডে ওয়ার্ড উল্লেখ না থাকলে তা আলাদাভাবে চিহ্নিত।</p><div class="table-wrap"><table><thead><tr><th>ইউনিয়ন / পৌরসভা</th><th>ওয়ার্ড</th><th>উৎস</th><th>মোট</th><th>জমা</th><th>অনুমোদিত</th><th>পেয়েছেন</th><th>অযোগ্য</th><th>বন্ধ</th><th>নথিভুক্ত প্রাপ্ত অর্থ</th></tr></thead><tbody><?php foreach($supportLocationSummary as $s):?><tr><td><?=cd_e($s['root_name'])?></td><td><?=cd_e($s['ward_name'])?></td><td><?=cd_e(['government'=>'সরকারি','foundation'=>'ফাউন্ডেশন','private_donor'=>'ব্যক্তিগত দাতা','other'=>'অন্যান্য'][$s['support_source']]??$s['support_source'])?></td><td><?=(int)$s['total_records']?></td><td><?=(int)$s['submitted_count']?></td><td><?=(int)$s['approved_count']?></td><td><?=(int)$s['received_count']?></td><td><?=(int)$s['not_eligible_count']?></td><td><?=(int)$s['closed_count']?></td><td>৳<?=number_format((float)$s['recorded_received_amount'],2)?></td></tr><?php endforeach;?><?php if(!$supportLocationSummary):?><tr><td colspan="10">এখনো কোনো যাচাইকৃত সহায়তা রেকর্ড নেই।</td></tr><?php endif;?></tbody></table></div></section>
<section class="panel"><h2>ইউনিয়ন / পৌরসভা ও ওয়ার্ডভিত্তিক উন্নয়ন সমস্যা রিপোর্ট</h2><p class="muted">প্রতিটি এলাকার মোট সমস্যা, অপেক্ষমাণ, চলমান, সমাধান ও বাতিল রেকর্ডের সারাংশ।</p><div class="table-wrap"><table><thead><tr><th>ইউনিয়ন / পৌরসভা</th><th>ওয়ার্ড</th><th>মোট</th><th>অপেক্ষমাণ</th><th>চলমান</th><th>সমাধান</th><th>বাতিল</th><th>সর্বশেষ আপডেট</th></tr></thead><tbody><?php foreach($issueLocationSummary as $s):?><tr><td><?=cd_e($s['root_name'])?></td><td><?=cd_e($s['ward_name'])?></td><td><?=(int)$s['total_issues']?></td><td><?=(int)$s['pending_issues']?></td><td><?=(int)$s['in_progress_issues']?></td><td><?=(int)$s['resolved_issues']?></td><td><?=(int)$s['rejected_issues']?></td><td><?=cd_e($s['latest_update']??'—')?></td></tr><?php endforeach;?><?php if(!$issueLocationSummary):?><tr><td colspan="8">এখনো কোনো উন্নয়ন সমস্যা নিবন্ধিত হয়নি।</td></tr><?php endif;?></tbody></table></div></section>
<section class="panel"><h2>সহায়তা কর্মসূচিভিত্তিক সামারি</h2><p class="muted">শুধু যাচাইকৃত ও তথ্য-সংগ্রহে সম্মত পরিবারের রেকর্ড গণনা করা হয়েছে। অর্থের পরিমাণ কেবল রেকর্ডে থাকা প্রাপ্ত সহায়তার অঙ্ক; এটি স্বাধীনভাবে যাচাইকৃত বিতরণ-প্রমাণ নয়।</p><div class="table-wrap"><table><thead><tr><th>উৎস</th><th>কর্মসূচি</th><th>মোট রেকর্ড</th><th>আবেদন জমা</th><th>অনুমোদিত</th><th>সহায়তা পেয়েছেন</th><th>যোগ্য নন</th><th>বন্ধ</th><th>নথিভুক্ত প্রাপ্ত অর্থ</th></tr></thead><tbody><?php foreach($supportProgramSummary as $s):?><tr><td><?=cd_e(['government'=>'সরকারি','foundation'=>'ফাউন্ডেশন','private_donor'=>'ব্যক্তিগত দাতা','other'=>'অন্যান্য'][$s['support_source']]??$s['support_source'])?></td><td><?=cd_e($s['support_program'])?></td><td><?=(int)$s['total_records']?></td><td><?=(int)$s['submitted_count']?></td><td><?=(int)$s['approved_count']?></td><td><?=(int)$s['received_count']?></td><td><?=(int)$s['not_eligible_count']?></td><td><?=(int)$s['closed_count']?></td><td>৳<?=number_format((float)$s['recorded_received_amount'],2)?></td></tr><?php endforeach;?><?php if(!$supportProgramSummary):?><tr><td colspan="9">এখনো কোনো সহায়তা কর্মসূচির রেকর্ড নেই।</td></tr><?php endif;?></tbody></table></div></section><?php endif;?>
<section class="panel"><h2>এলাকার উন্নয়ন / সংস্কার সমস্যা যুক্ত করুন</h2><form method="post"><input type="hidden" name="csrf" value="<?=cd_e(admin_csrf_token())?>"><input type="hidden" name="action" value="issue"><div class="grid"><div><label>সমস্যার শিরোনাম *</label><input name="title_bn" maxlength="220" required></div><div><label>এলাকা</label><select name="locality_id"><option value="0">নির্বাচন করুন</option><?php foreach($localities as $l):?><option value="<?=(int)$l['id']?>"><?=cd_e((($l['parent_display']??'')!=='') ? $l['parent_display'].' · '.$l['display_name'] : $l['display_name'])?></option><?php endforeach;?></select></div><div><label>ওয়ার্ড (ঐচ্ছিক)</label><select name="ward_id"><option value="0">ওয়ার্ড নির্বাচন করুন</option><?php foreach($localities as $l):if($l['locality_type']==='ward'):?><option value="<?=(int)$l['id']?>"><?=cd_e(($l['parent_display']??'').' · '.$l['display_name'])?></option><?php endif;endforeach;?></select></div><div><label>সমস্যার ধরন</label><select name="issue_category"><?php foreach(['road'=>'রাস্তা','bridge'=>'সেতু','culvert'=>'কালভার্ট','drainage'=>'ড্রেনেজ','water'=>'বিশুদ্ধ পানি','sanitation'=>'স্যানিটেশন','education'=>'শিক্ষা','health'=>'স্বাস্থ্য','electricity'=>'বিদ্যুৎ','playground'=>'খেলার মাঠ','river_erosion'=>'নদীভাঙন','disaster'=>'দুর্যোগ','other'=>'অন্যান্য'] as $k=>$v):?><option value="<?=$k?>"><?=$v?></option><?php endforeach;?></select></div><div><label>অগ্রাধিকার</label><select name="priority"><option value="normal">সাধারণ</option><option value="high">উচ্চ</option><option value="urgent">জরুরি</option><option value="low">কম</option></select></div><div><label>অবস্থান বিবরণ</label><input name="location_details" maxlength="500"></div><div class="grid"><div><label>Latitude</label><input name="latitude" type="number" step="0.0000001" min="-90" max="90"></div><div><label>Longitude</label><input name="longitude" type="number" step="0.0000001" min="-180" max="180"></div></div></div><label>সমস্যার বিবরণ *</label><textarea name="description" maxlength="10000" required></textarea><div class="checks"><label><input type="checkbox" name="public_summary" value="1"> যাচাইয়ের পর পরিচয়বিহীন সারাংশ পাবলিক ড্যাশবোর্ডে দেখানো যাবে</label></div><button>উন্নয়ন সমস্যা সংরক্ষণ</button></form></section>
<?php endif;?>
<section class="panel"><h2>পরিবারের তথ্য ও যাচাই (সর্বশেষ ১০০)</h2><div class="table-wrap"><table><thead><tr><th>রেফারেন্স</th><th>যোগাযোগ (গোপনীয়)</th><th>এলাকা</th><th>সদস্য</th><th>অবস্থা</th><th>যাচাই</th></tr></thead><tbody><?php foreach($cases as $r):?><tr><td><?=cd_e($r['case_ref'])?></td><td><?php if($canViewSensitive):?><?=cd_e($r['household_contact_name'])?><br><?=cd_e($r['household_contact_phone'])?><?php else:?>সীমিত প্রবেশাধিকার<?php endif;?></td><td><?=cd_e($r['locality_name']??'—')?><?php if(!empty($r['ward_name'])):?><br><small>ওয়ার্ড: <?=cd_e($r['ward_name'])?></small><?php endif;?></td><td><?=(int)$r['household_size']?></td><td><?=cd_e($r['verification_status'])?></td><td><?php if (admin_role_can((string) $user['role'], 'community.verify')):?><form method="post" class="inline-form"><input type="hidden" name="csrf" value="<?=cd_e(admin_csrf_token())?>"><input type="hidden" name="action" value="verify_household"><input type="hidden" name="id" value="<?=(int)$r['id']?>"><select name="verification_status"><?php foreach(['pending'=>'অপেক্ষমাণ','verified'=>'যাচাইকৃত','needs_review'=>'পুনরায় যাচাই','rejected'=>'বাতিল'] as $k=>$v):?><option value="<?=$k?>" <?=$r['verification_status']===$k?'selected':''?>><?=$v?></option><?php endforeach;?></select><input name="status_note" maxlength="1000" placeholder="কারণ/অগ্রগতি (সমাধান বা বাতিলে আবশ্যক)"><button>আপডেট</button></form><?php else:?>—<?php endif;?></td></tr><?php endforeach;?><?php if(!$cases):?><tr><td colspan="6">এখনো কোনো পরিবার নিবন্ধিত হয়নি।</td></tr><?php endif;?></tbody></table></div></section>
<section class="panel"><h2>পরিবারের যাচাই সিদ্ধান্তের ইতিহাস (সর্বশেষ ২০০)</h2><div class="table-wrap"><table><thead><tr><th>কেস</th><th>আগের অবস্থা</th><th>নতুন অবস্থা</th><th>মন্তব্য / কারণ</th><th>যাচাইকারী</th><th>সময়</th></tr></thead><tbody><?php foreach($householdHistory as $v):?><tr><td><?=cd_e($v['case_ref'])?></td><td><?=cd_e($v['from_status']??'নতুন রেকর্ড')?></td><td><?=cd_e($v['to_status'])?></td><td><?=cd_e($v['review_note']??'—')?></td><td><?=cd_e($v['reviewer_name']??'অ্যাকাউন্ট অনুপলব্ধ')?></td><td><?=cd_e($v['created_at'])?></td></tr><?php endforeach;?><?php if(!$householdHistory):?><tr><td colspan="6">এখনো কোনো যাচাই সিদ্ধান্তের ইতিহাস নেই।</td></tr><?php endif;?></tbody></table></div></section>
<section class="panel"><h2>এলাকার উন্নয়ন সমস্যা ও অগ্রগতি</h2><div class="table-wrap"><table><thead><tr><th>রেফারেন্স</th><th>সমস্যা ও বিবরণ</th><th>এলাকা</th><th>অগ্রাধিকার</th><th>অবস্থা</th><th>দপ্তর ও অগ্রগতি</th><th>পরিদর্শন</th><th>হালনাগাদ</th></tr></thead><tbody><?php foreach($issues as $r):?><tr><td><?=cd_e($r['issue_ref'])?></td><td><strong><?=cd_e($r['title_bn'])?></strong><br><small><?=cd_e($r['description'])?></small><?php if(!empty($r['location_details'])):?><br><small>অবস্থান: <?=cd_e($r['location_details'])?></small><?php endif;?><br><small>রিপোর্ট: <?=cd_e($r['created_at'])?> · সর্বশেষ: <?=cd_e($r['updated_at'])?></small></td><td><?=cd_e($r['locality_name']??'—')?><?php if(!empty($r['ward_name'])):?><br><small>ওয়ার্ড: <?=cd_e($r['ward_name'])?></small><?php endif;?></td><td><?=cd_e(['low'=>'কম','normal'=>'সাধারণ','high'=>'উচ্চ','urgent'=>'জরুরি'][$r['priority']]??$r['priority'])?></td><td><?=cd_e($r['status'])?></td><td><?php if(!empty($r['responsible_office'])):?><small>দপ্তর: <?=cd_e($r['responsible_office'])?><br>অগ্রগতি: <?=(int)$r['progress_percent']?>%<br><?=cd_e($r['progress_note'])?><?php if(!empty($r['next_review_date'])):?><br>পরবর্তী পর্যালোচনা: <?=cd_e($r['next_review_date'])?><?php endif;?></small><?php else:?>অগ্রগতি যুক্ত হয়নি<?php endif;?></td><td><?php if (admin_role_can((string) $user['role'], 'community.verify')):?><details><summary>পরিদর্শন প্রতিবেদন যুক্ত করুন</summary><form method="post"><input type="hidden" name="csrf" value="<?=cd_e(admin_csrf_token())?>"><input type="hidden" name="action" value="issue_inspection"><input type="hidden" name="id" value="<?=(int)$r['id']?>"><label>পরিদর্শনের তারিখ</label><input type="date" name="inspected_on" required><label>পরিদর্শনে পাওয়া তথ্য</label><textarea name="inspection_findings" maxlength="10000" required></textarea><label>সুপারিশ / করণীয়</label><textarea name="recommended_action" maxlength="5000"></textarea><label>সরকারি পত্র / স্মারক / আবেদন রেফারেন্স (যদি থাকে)</label><input name="official_reference" maxlength="180"><button>প্রতিবেদন সংরক্ষণ</button></form><form method="post" enctype="multipart/form-data"><input type="hidden" name="csrf" value="<?=cd_e(admin_csrf_token())?>"><input type="hidden" name="action" value="issue_evidence"><input type="hidden" name="id" value="<?=(int)$r['id']?>"><label>প্রমাণপত্র (JPG, PNG, WebP, PDF; সর্বোচ্চ ৫ MB)</label><input type="file" name="evidence_file" accept=".jpg,.jpeg,.png,.webp,.pdf" required><button>নিরাপদে ফাইল সংযুক্ত করুন</button></form><?php foreach($issueEvidence as $ev):if((int)$ev['development_issue_id']===(int)$r['id']):?><small><a href="evidence-download.php?id=<?=(int)$ev['id']?>"><?=cd_e($ev['original_name'])?></a> · <?=number_format((int)$ev['file_size']/1024,1)?> KB · <?=cd_e($ev['uploader_name']??'অ্যাকাউন্ট অনুপলব্ধ')?></small><br><?php endif;endforeach;?></details><?php else:?>—<?php endif;?></td><td><?php if (admin_role_can((string) $user['role'], 'community.verify')):?><form method="post" class="inline-form"><input type="hidden" name="csrf" value="<?=cd_e(admin_csrf_token())?>"><input type="hidden" name="action" value="issue_status"><input type="hidden" name="id" value="<?=(int)$r['id']?>"><select name="status"><?php foreach(['reported'=>'প্রতিবেদিত','verified'=>'যাচাইকৃত','submitted'=>'জমা দেওয়া','in_progress'=>'চলমান','resolved'=>'সমাধান','rejected'=>'বাতিল'] as $k=>$v):?><option value="<?=$k?>" <?=$r['status']===$k?'selected':''?>><?=$v?></option><?php endforeach;?></select><input name="status_note" maxlength="1000" placeholder="অবস্থা পরিবর্তনের কারণ"><button>অবস্থা</button></form><details><summary>অগ্রগতি / দপ্তর আপডেট</summary><form method="post"><input type="hidden" name="csrf" value="<?=cd_e(admin_csrf_token())?>"><input type="hidden" name="action" value="issue_progress"><input type="hidden" name="id" value="<?=(int)$r['id']?>"><label>দায়িত্বপ্রাপ্ত দপ্তর</label><input name="responsible_office" maxlength="180" value="<?=cd_e($r['responsible_office']??'')?>" required placeholder="যেমন: স্থানীয় সরকার প্রকৌশল অধিদপ্তর (LGED)"><label>অগ্রগতি (%)</label><input type="number" name="progress_percent" min="0" max="100" value="<?=(int)($r['progress_percent']??0)?>" required><label>কাজের অগ্রগতি / প্রতিবেদন</label><textarea name="progress_note" maxlength="2000" required></textarea><label>পরবর্তী পর্যালোচনার তারিখ</label><input type="date" name="next_review_date" value="<?=cd_e($r['next_review_date']??'')?>"><button>অগ্রগতি সংরক্ষণ</button></form></details><?php else:?>—<?php endif;?></td></tr><?php endforeach;?><?php if(!$issues):?><tr><td colspan="7">এখনো কোনো উন্নয়ন সমস্যা নিবন্ধিত হয়নি।</td></tr><?php endif;?></tbody></table></div></section>
<section class="panel"><h2>উন্নয়ন সমস্যার অগ্রগতি ইতিহাস (সর্বশেষ ১০০)</h2><div class="table-wrap"><table><thead><tr><th>রেফারেন্স</th><th>আগের অবস্থা</th><th>নতুন অবস্থা</th><th>কারণ/মন্তব্য</th><th>পরিবর্তনকারী</th><th>সময়</th></tr></thead><tbody><?php foreach($issueHistory as $h):?><tr><td><?=cd_e($h['issue_ref'])?></td><td><?=cd_e($h['from_status'])?></td><td><?=cd_e($h['to_status'])?></td><td><?=cd_e($h['status_note']??'—')?></td><td><?=cd_e($h['changed_by_name']??'অ্যাকাউন্ট অনুপলব্ধ')?></td><td><?=cd_e($h['created_at'])?></td></tr><?php endforeach;?><?php if(!$issueHistory):?><tr><td colspan="6">এখনো কোনো অবস্থা পরিবর্তনের ইতিহাস নেই।</td></tr><?php endif;?></tbody></table></div></section><section class="panel"><h2>দপ্তর ও উন্নয়ন অগ্রগতির ইতিহাস (সর্বশেষ ১০০)</h2><div class="table-wrap"><table><thead><tr><th>রেফারেন্স</th><th>দায়িত্বপ্রাপ্ত দপ্তর</th><th>অগ্রগতি</th><th>বিবরণ</th><th>পরবর্তী পর্যালোচনা</th><th>আপডেটকারী</th><th>সময়</th></tr></thead><tbody><?php foreach($issueProgressHistory as $p):?><tr><td><?=cd_e($p['issue_ref'])?></td><td><?=cd_e($p['responsible_office'])?></td><td><?=(int)$p['progress_percent']?>%</td><td><?=cd_e($p['progress_note'])?></td><td><?=cd_e($p['next_review_date']??'—')?></td><td><?=cd_e($p['updated_by_name']??'অ্যাকাউন্ট অনুপলব্ধ')?></td><td><?=cd_e($p['created_at'])?></td></tr><?php endforeach;?><?php if(!$issueProgressHistory):?><tr><td colspan="7">এখনো অগ্রগতির কোনো রেকর্ড নেই।</td></tr><?php endif;?></tbody></table></div></section><section class="panel"><h2>সরেজমিন পরিদর্শন প্রতিবেদন (সর্বশেষ ১০০)</h2><div class="table-wrap"><table><thead><tr><th>রেফারেন্স</th><th>তারিখ</th><th>পরিদর্শনে পাওয়া তথ্য</th><th>সুপারিশ / করণীয়</th><th>সরকারি রেফারেন্স</th><th>প্রতিবেদনকারী</th><th>সংরক্ষণের সময়</th></tr></thead><tbody><?php foreach($issueInspectionHistory as $i):?><tr><td><?=cd_e($i['issue_ref'])?></td><td><?=cd_e($i['inspected_on'])?></td><td><?=cd_e($i['inspection_findings'])?></td><td><?=cd_e($i['recommended_action']??'—')?></td><td><?=cd_e($i['official_reference']??'—')?></td><td><?=cd_e($i['inspector_name']??'অ্যাকাউন্ট অনুপলব্ধ')?></td><td><?=cd_e($i['created_at'])?></td></tr><?php endforeach;?><?php if(!$issueInspectionHistory):?><tr><td colspan="7">এখনো কোনো পরিদর্শন প্রতিবেদন নেই।</td></tr><?php endif;?></tbody></table></div></section></main><script>
(function(){
 'use strict';
 var search=document.getElementById('cd-locality-search'), searchButton=document.getElementById('cd-locality-search-button');
 var root=document.getElementById('cd-locality-root'), place=document.getElementById('cd-locality-place'), ward=document.getElementById('cd-locality-ward');
 var localityId=document.getElementById('cd-locality-id'), wardId=document.getElementById('cd-ward-id'), status=document.getElementById('cd-locality-status');
 if(!search||!searchButton||!root||!place||!ward||!localityId||!wardId||!status)return;
 function setOptions(select,items,placeholder,filter){
  select.innerHTML='';var first=document.createElement('option');first.value='';first.textContent=placeholder;select.appendChild(first);
  (items||[]).filter(filter||function(){return true;}).forEach(function(item){var option=document.createElement('option');option.value=String(item.id);option.textContent=item.name||('ID '+item.id);select.appendChild(option);});
 }
 function fetchAll(url,page,items){
  page=page||1;items=items||[];
  return fetch(url+(url.indexOf('?')<0?'?':'&')+'page='+page+'&per_page=500',{credentials:'same-origin',headers:{'Accept':'application/json'}})
   .then(function(response){if(!response.ok)throw new Error('এলাকার তালিকা পাওয়া যায়নি।');return response.json();})
   .then(function(data){if(!data.ok)throw new Error(data.message||'এলাকার তালিকা পাওয়া যায়নি।');items=items.concat(data.items||[]);if(data.has_more&&page<1000)return fetchAll(url,page+1,items);if(data.has_more)throw new Error('অনুমোদিত পৃষ্ঠা-সীমা অতিক্রম করেছে; অনুসন্ধান আরও নির্দিষ্ট করুন।');return items;});
 }
 function resetChildren(){setOptions(place,[],'প্রথমে প্রশাসনিক এলাকা নির্বাচন করুন');place.disabled=true;setOptions(ward,[],'ওয়ার্ড নির্বাচন করুন');ward.disabled=true;localityId.value='0';wardId.value='0';}
 function doSearch(){
  var q=search.value.trim();if(q.length<2){status.textContent='কমপক্ষে ২ অক্ষর লিখুন।';return;}
  searchButton.disabled=true;status.textContent='এলাকার তালিকা লোড হচ্ছে…';resetChildren();root.disabled=true;
  fetchAll('../locality-options.php?mode=roots&q='+encodeURIComponent(q)).then(function(items){setOptions(root,items,'প্রশাসনিক এলাকা নির্বাচন করুন');root.disabled=false;status.textContent=items.length?'মোট '+items.length+'টি প্রশাসনিক এলাকা পাওয়া গেছে।':'কোনো মিল পাওয়া যায়নি; বানান বা এলাকার নাম যাচাই করুন।';}).catch(function(error){status.textContent=error.message;}).then(function(){searchButton.disabled=false;});
 }
 function loadRoot(){
  var id=root.value;resetChildren();if(!id)return;localityId.value=id;place.disabled=false;ward.disabled=false;status.textContent='গ্রাম, মৌজা, মহল্লা ও ওয়ার্ড লোড হচ্ছে…';
  fetchAll('../locality-options.php?mode=places&parent_id='+encodeURIComponent(id)).then(function(items){
   setOptions(place,items,'প্রশাসনিক এলাকার মধ্যেই রাখতে চাইলে এটি অপরিবর্তিত রাখুন;',function(item){return ['village','mouza','neighbourhood'].indexOf(item.type)!==-1;});
   setOptions(ward,items,'ওয়ার্ড নির্বাচন করুন',function(item){return item.type==='ward';});
   place.disabled=false;ward.disabled=false;status.textContent='এলাকার স্তর নির্বাচন করুন। তালিকা সম্পূর্ণ হলে ফর্ম সংরক্ষণ করুন。';
  }).catch(function(error){status.textContent=error.message;});
 }
 root.addEventListener('change',loadRoot);
 place.addEventListener('change',function(){localityId.value=place.value||root.value||'0';});
 ward.addEventListener('change',function(){wardId.value=ward.value||'0';});
 searchButton.addEventListener('click',doSearch);
 search.addEventListener('keydown',function(event){if(event.key==='Enter'){event.preventDefault();doSearch();}});
})();
</script></body></html>