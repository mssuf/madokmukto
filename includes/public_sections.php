<?php
declare(strict_types=1);
$publicNews=[];$publicActivities=[];$publicGallery=[];$publicPages=[];$publicCampaigns=[];$publicFunds=[];$communityDashboard=null;
$communityLocalities=[];$communityFormReady=false;
try {
 $pdo=require __DIR__.'/db.php';
 try {
  $communityFormReady=(int)$pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='community_localities'")->fetchColumn()===1;
 } catch (Throwable $ignored) {$communityLocalities=[];}

 try {$publicCampaigns=$pdo->query("SELECT id,campaign_type,slug,title_bn,title_en,description_bn,description_en,target_amount,starts_on,ends_on,status,is_featured,sort_order FROM campaigns WHERE campaign_type='project' AND status='active' AND (starts_on IS NULL OR starts_on<=CURDATE()) AND (ends_on IS NULL OR ends_on>=CURDATE()) ORDER BY is_featured DESC,sort_order ASC,id DESC LIMIT 6")->fetchAll();} catch (Throwable $ignored) {}
 try {$publicFunds=$pdo->query("SELECT id,campaign_type,slug,title_bn,title_en,description_bn,description_en,target_amount,starts_on,ends_on,status,is_featured,sort_order FROM campaigns WHERE campaign_type='fund' AND status='active' AND (starts_on IS NULL OR starts_on<=CURDATE()) AND (ends_on IS NULL OR ends_on>=CURDATE()) ORDER BY is_featured DESC,sort_order ASC,id DESC LIMIT 6")->fetchAll();} catch (Throwable $ignored) {}
 $publicNews=$pdo->query("SELECT slug,title_bn,title_en,summary_bn,summary_en,published_at FROM news_posts WHERE status='published' AND published_at IS NOT NULL AND published_at<=NOW() ORDER BY published_at DESC LIMIT 3")->fetchAll();
 $publicActivities=$pdo->query("SELECT title_bn,title_en,description_bn,description_en,event_date,location FROM activities WHERE status IN ('planned','completed') ORDER BY event_date DESC,id DESC LIMIT 4")->fetchAll();
 try {
  $trashTableReady=(int)$pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='media_gallery_trash'")->fetchColumn()===1;
  if($trashTableReady){
   $publicGallery=$pdo->query("SELECT g.title_bn,g.title_en,g.file_path,g.alt_text FROM media_gallery g WHERE g.status='published' AND NOT EXISTS (SELECT 1 FROM media_gallery_trash t WHERE t.media_id=g.id) ORDER BY g.id DESC LIMIT 6")->fetchAll();
  }else{
   // Backward compatibility before Migration 027; no trash rows can exist yet.
   $publicGallery=$pdo->query("SELECT title_bn,title_en,file_path,alt_text FROM media_gallery WHERE status='published' ORDER BY id DESC LIMIT 6")->fetchAll();
  }
 } catch (Throwable $ignored) {}
 try {$publicPages=$pdo->query("SELECT slug,title_bn,title_en FROM pages WHERE status='published' AND published_at IS NOT NULL AND published_at<=NOW() ORDER BY title_bn LIMIT 12")->fetchAll();} catch (Throwable $ignored) {}
 try {
  $communityDashboard=[
   'localities'=>(int)$pdo->query("SELECT COUNT(*) FROM community_localities WHERE is_active=1")->fetchColumn(),
   'households'=>(int)$pdo->query("SELECT COUNT(*) FROM household_support_cases WHERE verification_status='verified' AND consent_data=1 AND consent_public_stats=1")->fetchColumn(),
   'people'=>(int)$pdo->query("SELECT COALESCE(SUM(household_size),0) FROM household_support_cases WHERE verification_status='verified' AND consent_data=1 AND consent_public_stats=1")->fetchColumn(),
   'government_help'=>(int)$pdo->query("SELECT COUNT(*) FROM community_support_records r INNER JOIN household_support_cases h ON h.id=r.household_case_id WHERE r.support_source='government' AND r.application_status IN ('submitted','approved','received') AND h.verification_status='verified' AND h.consent_data=1 AND h.consent_public_stats=1")->fetchColumn(),
   'issues_open'=>(int)$pdo->query("SELECT COUNT(*) FROM development_issues WHERE public_summary=1 AND status IN ('verified','submitted','in_progress')")->fetchColumn(),
   'issues_resolved'=>(int)$pdo->query("SELECT COUNT(*) FROM development_issues WHERE public_summary=1 AND status='resolved'")->fetchColumn(),
   'locality_breakdown'=>$pdo->query("SELECT l.id,COALESCE(NULLIF(l.name_bn,''),l.name_en) AS name_bn,l.locality_type,COUNT(DISTINCT h.id) AS households,COUNT(DISTINCT d.id) AS issues_open FROM community_localities l LEFT JOIN household_support_cases h ON h.locality_id=l.id AND h.verification_status='verified' AND h.consent_data=1 AND h.consent_public_stats=1 LEFT JOIN development_issues d ON d.locality_id=l.id AND d.public_summary=1 AND d.status IN ('verified','submitted','in_progress') WHERE l.is_active=1 AND l.locality_type IN ('municipality','union','city_corporation') GROUP BY l.id,l.name_bn,l.locality_type ORDER BY l.sort_order,l.name_bn")->fetchAll()
  ];
 } catch (Throwable $ignored) {$communityDashboard=null;}

} catch (Throwable $ignored) {}
$pickPublic=static function(array $row,string $bn,string $en,string $lang):string { return (string)($lang==='bn'?($row[$bn]??''):(($row[$en]??'')?:($row[$bn]??''))); };
?>
<?php if ($publicCampaigns && madokmukto_homepage_section_visible('funds')): ?>
<section class="section public-campaigns" id="campaigns"><div class="container">
<div class="section-heading"><span class="kicker"><?= $lang==='bn'?'চলমান সহায়তা উদ্যোগ':'Current support campaigns' ?></span><h2><?= $lang==='bn'?'চলমান তহবিল ও জনকল্যাণ উদ্যোগ':'Active funds & community initiatives' ?></h2><p><?= $lang==='bn'?'প্রতিটি উদ্যোগের উদ্দেশ্য ও নির্ধারিত লক্ষ্যমাত্রা দেখে স্বেচ্ছায় সহযোগিতা করতে পারেন।':'Explore each fund’s purpose and target before choosing whether to contribute.' ?></p></div>
<div class="public-campaign-grid">
<?php foreach($publicCampaigns as $campaign): ?><article class="public-campaign-card">
<?php if((int)$campaign['is_featured']===1): ?><span class="public-campaign-featured"><?= $lang==='bn'?'বিশেষ উদ্যোগ':'Featured' ?></span><?php endif; ?>
<h3><?= e($pickPublic($campaign,'title_bn','title_en',$lang)) ?></h3>
<?php $campaignDescription=$pickPublic($campaign,'description_bn','description_en',$lang); if($campaignDescription!==''): ?><p><?= e($campaignDescription) ?></p><?php endif; ?>
<?php if($campaign['target_amount']!==null && (float)$campaign['target_amount']>0): ?><div class="public-campaign-target"><small><?= $lang==='bn'?'লক্ষ্যমাত্রা':'Target' ?></small><strong>৳<?= e(number_format((float)$campaign['target_amount'],0)) ?></strong></div><?php endif; ?>
<?php if(!empty($campaign['ends_on'])): ?><small class="public-campaign-date"><?= $lang==='bn'?'শেষ তারিখ':'Ends' ?>: <?= e((string)$campaign['ends_on']) ?></small><?php endif; ?>
<a href="donate.php?purpose=<?= rawurlencode('campaign-'.(string)$campaign['slug']) ?>"><?= $lang==='bn'?'এই উদ্যোগে সহযোগিতা করুন':'Support this campaign' ?> <span aria-hidden="true">↗</span></a>
</article><?php endforeach; ?></div></div></section>
<?php endif; ?>
<?php if (madokmukto_homepage_section_visible('news')): ?>
<section class="section public-activities" id="news"><div class="container"><div class="section-heading"><span class="kicker"><?= $lang==='bn'?'সর্বশেষ সংবাদ':'Latest updates' ?></span><h2><?= $lang==='bn'?'সংবাদ ও ঘোষণা':'News & announcements' ?></h2></div>
<?php if($publicNews): ?><div class="public-grid"><?php foreach($publicNews as $post): ?><article class="public-card"><small><?= e((string)$post['published_at']) ?></small><h3><?= e($pickPublic($post,'title_bn','title_en',$lang)) ?></h3><p><?= e($pickPublic($post,'summary_bn','summary_en',$lang)) ?></p><a href="news.php?slug=<?= rawurlencode((string)$post['slug']) ?>"><?= $lang==='bn'?'বিস্তারিত পড়ুন':'Read more' ?> ↗</a></article><?php endforeach; ?></div><?php else: ?><div class="public-empty"><p><?= $lang==='bn'?'নতুন সংবাদ প্রকাশিত হলে এখানে দেখা যাবে।':'New announcements will appear here when published.' ?></p></div><?php endif; ?></div></section>
<?php endif; ?>
<?php if (madokmukto_homepage_section_visible('activities')): ?>
<section class="section public-activities" id="activities"><div class="container"><div class="section-heading"><span class="kicker"><?= $lang==='bn'?'মাঠপর্যায়ের উদ্যোগ':'Community initiatives' ?></span><h2><?= $lang==='bn'?'আমাদের কার্যক্রম':'Our activities' ?></h2></div>
<?php if($publicActivities): ?><div class="public-grid"><?php foreach($publicActivities as $activity): ?><article class="public-card"><small><?= e((string)($activity['event_date']??'')) ?><?= !empty($activity['location'])?' · '.e((string)$activity['location']):'' ?></small><h3><?= e($pickPublic($activity,'title_bn','title_en',$lang)) ?></h3><p><?= e($pickPublic($activity,'description_bn','description_en',$lang)) ?></p></article><?php endforeach; ?></div><?php else: ?><div class="public-empty"><p><?= $lang==='bn'?'নতুন কার্যক্রম যুক্ত হলে এখানে প্রকাশ করা হবে।':'New community activities will be listed here.' ?></p></div><?php endif; ?></div></section>
<?php endif; ?>
<?php if($publicPages): ?><?php if (madokmukto_homepage_section_visible('pages')): ?>
<section class="section public-pages" id="pages"><div class="container"><div class="section-heading"><span class="kicker"><?= $lang==='bn'?'প্রয়োজনীয় তথ্য':'Useful information' ?></span><h2><?= $lang==='bn'?'আরও জানুন':'Explore more' ?></h2></div><div class="public-page-links"><?php foreach($publicPages as $publicPage): ?><a href="page.php?slug=<?= rawurlencode((string)$publicPage['slug']) ?>"><?= e($pickPublic($publicPage,'title_bn','title_en',$lang)) ?> <span>↗</span></a><?php endforeach; ?></div></div></section>
<?php endif; ?><?php endif; ?>

<?php if($communityDashboard!==null): ?>
<?php if (madokmukto_homepage_section_visible('community-impact')): ?>
<section class="section community-dashboard" id="community-impact">
 <div class="container">
  <div class="section-heading centered"><span class="kicker"><?= $lang==='bn'?'জনকল্যাণ ও স্থানীয় উন্নয়ন':'Community welfare & local development' ?></span><h2><?= $lang==='bn'?'তথ্যভিত্তিক জনকল্যাণ চিত্র':'Community impact at a glance' ?></h2><p><?= $lang==='bn'?'যাচাইকৃত ও পরিসংখ্যান প্রকাশে সম্মত তথ্যের সমষ্টিগত চিত্র। ব্যক্তিগত পরিচয় বা সংবেদনশীল তথ্য এখানে প্রকাশ করা হয় না।':'Aggregated figures from verified records with consent for public statistics. Personal and sensitive details are never shown.' ?></p></div>
  <div class="community-stat-grid">
   <article><span>⌂</span><strong><?=number_format($communityDashboard['localities'])?></strong><small><?= $lang==='bn'?'নিবন্ধিত এলাকা':'Registered localities' ?></small></article>
   <article><span>♡</span><strong><?=number_format($communityDashboard['households'])?></strong><small><?= $lang==='bn'?'যাচাইকৃত সহায়তা-প্রয়োজনীয় পরিবার':'Verified households' ?></small></article>
   <article><span>◎</span><strong><?=number_format($communityDashboard['people'])?></strong><small><?= $lang==='bn'?'পরিবারের সদস্য':'Household members' ?></small></article>
   <article><span>↗</span><strong><?=number_format($communityDashboard['government_help'])?></strong><small><?= $lang==='bn'?'সরকারি সহায়তার আবেদন/প্রাপ্তি':'Government support applications/received' ?></small></article>
   <article><span>⚒</span><strong><?=number_format($communityDashboard['issues_open'])?></strong><small><?= $lang==='bn'?'চলমান উন্নয়ন সমস্যা':'Open development issues' ?></small></article>
   <article><span>✓</span><strong><?=number_format($communityDashboard['issues_resolved'])?></strong><small><?= $lang==='bn'?'সমাধান হওয়া সমস্যা':'Resolved issues' ?></small></article>
  </div>
  <?php if(!empty($communityDashboard['locality_breakdown'])): ?>
  <div class="community-locality-list"><h3><?= $lang==='bn'?'ইউনিয়ন ও পৌরসভাভিত্তিক চিত্র':'Union & municipality overview' ?></h3>
   <?php $maxLocalityHouseholds=1; foreach($communityDashboard['locality_breakdown'] as $localityMetric){$maxLocalityHouseholds=max($maxLocalityHouseholds,(int)$localityMetric['households']);} ?>
   <?php foreach($communityDashboard['locality_breakdown'] as $localityMetric): $localityCount=(int)$localityMetric['households']; ?>
    <div class="community-locality-row"><div class="community-locality-heading"><strong><?=e((string)$localityMetric['name_bn'])?></strong><span><?=number_format($localityCount)?> <?= $lang==='bn'?'পরিবার':'households' ?> · <?=number_format((int)$localityMetric['issues_open'])?> <?= $lang==='bn'?'চলমান সমস্যা':'open issues' ?></span></div><div class="community-locality-track"><span style="width:<?= (int)round(($localityCount/$maxLocalityHouseholds)*100) ?>%"></span></div></div>
   <?php endforeach; ?>
  </div>
  <?php endif; ?>
  <p class="community-dashboard-note"><?= $lang==='bn'?'এগুলো নিবন্ধিত ও যাচাইকৃত তথ্যের হিসাব; তথ্য সংগ্রহ সম্পূর্ণ না হওয়া পর্যন্ত এগুলোকে উপজেলার মোট জনসংখ্যা বা মোট দরিদ্র পরিবারের সংখ্যা হিসেবে বিবেচনা করা যাবে না।':'These are registered records, not estimates of the entire upazila population or all households in need.' ?></p>
 </div>
</section>
<?php endif; ?>
<style>
.public-campaigns{background:linear-gradient(180deg,#f7f9f5,#eef4eb)}
.public-campaign-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:18px;margin-top:28px}
.public-campaign-card{display:flex;flex-direction:column;align-items:flex-start;min-height:250px;padding:25px;border:1px solid #e0e9dc;border-radius:17px;background:#fff;box-shadow:0 9px 25px rgba(18,61,50,.045)}
.public-campaign-featured{display:inline-flex;padding:5px 10px;border-radius:999px;background:#edf5df;color:#42652f;font-size:12px;font-weight:700}
.public-campaign-card h3{margin:13px 0 8px;color:#173d30;font-size:21px;line-height:1.45}
.public-campaign-card p{margin:0 0 16px;color:#687a72;line-height:1.8}
.public-campaign-target{display:flex;flex-direction:column;gap:3px;margin-top:auto;padding:12px 0}
.public-campaign-target small,.public-campaign-date{color:#75847b;font-size:12px}
.public-campaign-target strong{color:#1d6346;font:800 24px/1.3 Manrope,system-ui}
.public-campaign-card>a{display:inline-flex;gap:8px;align-items:center;margin-top:12px;padding:11px 15px;border-radius:9px;background:#15583f;color:#fff;font-weight:700;text-decoration:none}
.public-campaign-card>a:hover{background:#0d412f}
@media(max-width:800px){.public-campaign-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:560px){.public-campaign-grid{grid-template-columns:1fr}.public-campaign-card{min-height:0;padding:21px}}
</style>
<style>
.community-dashboard{background:#f4f7f2}.community-locality-list{background:#fff;border:1px solid #e1e9df;border-radius:14px;padding:20px;margin-top:22px}.community-locality-list h3{margin:0 0 16px;font-size:19px}.community-locality-row{margin:13px 0}.community-locality-heading{display:flex;justify-content:space-between;gap:10px;font-size:14px}.community-locality-heading span{color:#68776e;text-align:right}.community-locality-track{height:8px;background:#edf2ed;border-radius:20px;overflow:hidden;margin-top:7px}.community-locality-track span{display:block;height:100%;background:#287457;border-radius:20px}@media(max-width:520px){.community-locality-list{padding:14px}.community-locality-heading{display:block}.community-locality-heading span{display:block;text-align:left;margin-top:3px}}.community-stat-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px;margin-top:26px}.community-stat-grid article{background:#fff;border:1px solid #e1e9df;border-radius:14px;padding:20px;display:flex;flex-direction:column;gap:7px}.community-stat-grid article span{color:#287457;font-size:23px}.community-stat-grid strong{font:800 30px/1.2 Manrope,system-ui;color:#173f32}.community-stat-grid small{color:#63746a;font-size:14px}.community-dashboard-note{text-align:center;color:#68776e;font-size:13px;line-height:1.7;margin:18px auto 0;max-width:850px}@media(max-width:700px){.community-stat-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.community-stat-grid article{padding:15px}.community-stat-grid strong{font-size:25px}}@media(max-width:390px){.community-stat-grid{grid-template-columns:1fr}}
</style>
<?php endif; ?>

<?php
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
if (empty($_SESSION['community_csrf'])) $_SESSION['community_csrf']=bin2hex(random_bytes(32));
$communityFormError=(string)($_SESSION['community_form_error']??'');unset($_SESSION['community_form_error']);
$communityFormSuccess=(string)($_SESSION['community_form_success']??'');unset($_SESSION['community_form_success']);
$communityTypes=['municipality'=>'পৌরসভা','union'=>'ইউনিয়ন','ward'=>'ওয়ার্ড','village'=>'গ্রাম','neighbourhood'=>'মহল্লা'];
?>
<?php if (madokmukto_homepage_section_visible('community-submit')): ?>
<section class="section public-community-submit" id="community-submit">
 <div class="container">
  <div class="section-heading centered"><span class="kicker"><?= $lang==='bn'?'জনকল্যাণ ও স্থানীয় উন্নয়ন তথ্যকেন্দ্র':'Community welfare & local development' ?></span><h2><?= $lang==='bn'?'আপনার এলাকার তথ্য ও প্রয়োজন জানান':'Share community needs and local information' ?></h2><p><?= $lang==='bn'?'গৌরীপুর উপজেলার ইউনিয়ন ও পৌরসভা এলাকার জনকল্যাণ, সহায়তার প্রয়োজন এবং উন্নয়ন সমস্যার তথ্য দিন। জমা দেওয়া তথ্য প্রশাসনিকভাবে যাচাই করা হবে।':'Submit community welfare needs and local development issues. Every submission is reviewed before action or publication.' ?></p></div>
  <?php if($communityFormError!==''): ?><div class="community-form-alert error" role="alert"><?=e($communityFormError)?></div><?php endif; ?>
  <?php if($communityFormSuccess!==''): ?><div class="community-form-alert success" role="status"><?=e($communityFormSuccess)?></div><?php endif; ?>
  <?php if(!$communityFormReady): ?><div class="community-form-alert"><?= $lang==='bn'?'তথ্য সংগ্রহ ফরম চালু করতে ডেটাবেজের সামাজিক তথ্য মডিউল আপডেট প্রয়োজন।':'The community data module must be enabled in the database before submissions can be accepted.' ?></div>
  <?php else: ?>
  <div class="community-form-grid">
   <article class="community-form-card"><span class="community-form-icon">♡</span><h3><?= $lang==='bn'?'অসহায় ও সহায়তা-প্রয়োজনীয় পরিবার':'Household support request' ?></h3><p><?= $lang==='bn'?'নিজের বা সম্মতিপ্রাপ্ত পরিবারের সহায়তার প্রয়োজন জানান।':'Share a support need for yourself or a household that has consented.' ?></p>
    <form method="post" action="community-submit.php" class="community-public-form">
     <input type="hidden" name="csrf" value="<?=e((string)$_SESSION['community_csrf'])?>"><input type="hidden" name="form_type" value="household">
     <div class="community-honeypot" aria-hidden="true"><label>Website <input name="website" tabindex="-1" autocomplete="off"></label></div>
     <label>যোগাযোগকারীর নাম *<input name="contact_name" maxlength="180" required autocomplete="name"></label>
     <label>ফোন নম্বর (ঐচ্ছিক)<input name="contact_phone" maxlength="30" inputmode="tel" autocomplete="tel"></label>
     <div class="community-location-picker" data-community-location><div class="community-location-head"><strong>⌖ এলাকার সঠিক অবস্থান</strong><span>ধাপে ধাপে নির্বাচন করুন</span></div><label>বিভাগ<select class="community-division" required><option value="">বিভাগ নির্বাচন করুন</option></select></label><label>জেলা<select class="community-district" required disabled><option value="">প্রথমে বিভাগ নির্বাচন করুন</option></select></label><label>উপজেলা / থানা / পৌরসভা / সিটি কর্পোরেশন<select class="community-upazila" required disabled><option value="">প্রথমে জেলা নির্বাচন করুন</option></select></label><div class="community-location-steps" aria-hidden="true"><span class="is-active">১ · বিভাগ</span><span>২ · জেলা</span><span>৩ · উপজেলা/সিটি কর্পোরেশন</span><span>৪ · ইউনিয়ন/পৌরসভা</span><span>৫ · গ্রাম/মৌজা/মহল্লা</span><span>৬ · ওয়ার্ড</span></div><label class="community-root-wrap">ইউনিয়ন / পৌরসভার নাম<select class="community-root" required><option value="">এলাকা খুঁজে ফলাফল নির্বাচন করুন</option></select></label><label>গ্রাম / মৌজা / মহল্লার নাম<select class="community-village" required disabled><option value="">প্রথমে প্রশাসনিক এলাকা নির্বাচন করুন</option></select></label><label>সংশ্লিষ্ট ওয়ার্ড নম্বর (ম্যানুয়ালি নির্বাচন করুন)<select class="community-ward" name="ward_id" required disabled><option value="">ওয়ার্ড নম্বর নির্বাচন করুন</option></select></label><input type="hidden" name="root_id" value=""><div class="community-location-summary" aria-live="polite">এখনো কোনো এলাকা নির্বাচন করা হয়নি।</div><input type="hidden" name="locality_id" value="0"><small class="community-location-help">প্রশাসনিক এলাকা নির্বাচন করে গ্রামের নাম এবং সংশ্লিষ্ট ওয়ার্ড নম্বর—দুটিই ড্রপডাউন থেকে নির্বাচন করুন।</small></div>
     <label>পরিবারের সদস্যসংখ্যা *<input type="number" name="household_size" min="1" max="50" value="1" required></label>
     <fieldset><legend>কী ধরনের সহায়তা প্রয়োজন? *</legend><div class="community-checks"><?php foreach(['extreme_poverty'=>'হতদরিদ্র','poverty'=>'দরিদ্র','elderly'=>'বয়স্ক','widow'=>'বিধবা','disability'=>'প্রতিবন্ধিতা','orphan'=>'এতিম','education'=>'শিক্ষা','medical'=>'চিকিৎসা','food'=>'খাদ্য','housing'=>'বাসস্থান','disaster'=>'দুর্যোগ','other'=>'অন্যান্য'] as $key=>$label): ?><label><input type="checkbox" name="categories[]" value="<?=$key?>"> <?=$label?></label><?php endforeach; ?></div></fieldset>
     <label>ঠিকানা / সংক্ষিপ্ত বিবরণ (ঐচ্ছিক)<textarea name="address_details" maxlength="500" rows="2"></textarea></label>
     <label class="community-consent"><input type="checkbox" name="consent_data" value="1" required> আমি সংশ্লিষ্ট ব্যক্তি/পরিবারের সম্মতি নিয়ে তথ্য জমা দিচ্ছি। তথ্যটি সহায়তা সমন্বয় ও যাচাইয়ের জন্য ব্যবহার করা যাবে। *</label>
     <label class="community-consent"><input type="checkbox" name="consent_public_stats" value="1"> পরিচয়বিহীন সমষ্টিগত পরিসংখ্যানে অন্তর্ভুক্তির সম্মতি দিচ্ছি।</label>
     <button type="submit" class="community-submit-btn">তথ্য জমা দিন</button>
    </form>
   </article>
   <article class="community-form-card"><span class="community-form-icon">⚒</span><h3><?= $lang==='bn'?'এলাকার সমস্যা ও উন্নয়ন প্রস্তাব':'Report a local issue' ?></h3><p><?= $lang==='bn'?'রাস্তা, সেতু, কালভার্ট, পানি, শিক্ষা, স্বাস্থ্যসহ এলাকার সমস্যা জানান।':'Report roads, bridges, drainage, water, education, health and other local needs.' ?></p>
    <form method="post" action="community-submit.php" class="community-public-form">
     <input type="hidden" name="csrf" value="<?=e((string)$_SESSION['community_csrf'])?>"><input type="hidden" name="form_type" value="issue">
     <div class="community-honeypot" aria-hidden="true"><label>Website <input name="website" tabindex="-1" autocomplete="off"></label></div>
     <label>সমস্যার শিরোনাম *<input name="title_bn" maxlength="220" required placeholder="যেমন: গ্রামের রাস্তা সংস্কার প্রয়োজন"></label>
     <div class="community-location-picker" data-community-location><div class="community-location-head"><strong>⌖ এলাকার সঠিক অবস্থান</strong><span>ধাপে ধাপে নির্বাচন করুন</span></div><label class="community-location-search">এলাকা খুঁজুন<input type="search" class="community-root-search" placeholder="ইউনিয়ন, পৌরসভা বা সিটি কর্পোরেশনের নাম লিখুন…" autocomplete="off"></label><div class="community-location-steps" aria-hidden="true"><span class="is-active">১ · প্রশাসনিক এলাকা</span><span>২ · গ্রাম/মৌজা/মহল্লা</span><span>৩ · ওয়ার্ড</span></div><label>ইউনিয়ন / পৌরসভা / সিটি কর্পোরেশনের নাম<select class="community-root" required><option value="">ইউনিয়ন / পৌরসভা নির্বাচন করুন</option></select></label><label>গ্রাম / মৌজা / মহল্লার নাম<select class="community-village" required disabled><option value="">প্রথমে প্রশাসনিক এলাকা নির্বাচন করুন</option></select></label><label>সংশ্লিষ্ট ওয়ার্ড নম্বর (ম্যানুয়ালি নির্বাচন করুন)<select class="community-ward" name="ward_id" required disabled><option value="">ওয়ার্ড নম্বর নির্বাচন করুন</option></select></label><input type="hidden" name="root_id" value=""><div class="community-location-summary" aria-live="polite">এখনো কোনো এলাকা নির্বাচন করা হয়নি।</div><input type="hidden" name="locality_id" value="0"><small class="community-location-help">প্রশাসনিক এলাকা নির্বাচন করে গ্রাম/মৌজা/মহল্লার নাম এবং সংশ্লিষ্ট ওয়ার্ড নম্বর—দুটিই ড্রপডাউন থেকে নির্বাচন করুন।</small></div>
     <label>সমস্যার ধরন<select name="issue_category"><?php foreach(['road'=>'রাস্তা','bridge'=>'সেতু','culvert'=>'কালভার্ট','drainage'=>'ড্রেনেজ','water'=>'বিশুদ্ধ পানি','sanitation'=>'স্যানিটেশন','education'=>'শিক্ষা','health'=>'স্বাস্থ্য','electricity'=>'বিদ্যুৎ','playground'=>'খেলার মাঠ','river_erosion'=>'নদীভাঙন','disaster'=>'দুর্যোগ','other'=>'অন্যান্য'] as $key=>$label): ?><option value="<?=$key?>"><?=$label?></option><?php endforeach; ?></select></label>
     <label>অগ্রাধিকার<select name="priority"><option value="normal">সাধারণ</option><option value="high">উচ্চ</option><option value="urgent">জরুরি</option><option value="low">কম</option></select></label>
     <label>সমস্যার বিস্তারিত *<textarea name="description" maxlength="10000" rows="4" required></textarea></label>
     <label>অবস্থান / নিকটস্থ পরিচিত স্থান<input name="location_details" maxlength="500"></label>
     <div class="community-coordinate-grid"><label>Latitude (ঐচ্ছিক)<input name="latitude" type="number" step="0.0000001" min="-90" max="90"></label><label>Longitude (ঐচ্ছিক)<input name="longitude" type="number" step="0.0000001" min="-180" max="180"></label></div>
     <label class="community-consent"><input type="checkbox" name="public_summary" value="1"> যাচাইয়ের পর পরিচয়বিহীন সারাংশ জনসাধারণকে দেখানো যাবে।</label>
     <button type="submit" class="community-submit-btn">সমস্যা জমা দিন</button>
    </form>
   </article>
  </div>
  <script>
  (function(){
    function option(select,value,label){var item=document.createElement('option');item.value=value;item.textContent=label;select.appendChild(item);}
    function reset(select,label){if(!select)return;select.innerHTML='';option(select,'',label);select.disabled=true;}
    function fill(select,items,label){if(!select)return;select.innerHTML='';option(select,'',label);(items||[]).forEach(function(item){option(select,String(item.id),item.name);});select.disabled=!items||items.length===0;}
    function request(url){
      return fetch(url,{credentials:'same-origin',headers:{'Accept':'application/json'}}).then(function(response){
        return response.json().then(function(data){if(!response.ok||!data.ok)throw new Error(data.message||'তথ্য পাওয়া যায়নি।');return data;});
      });
    }
    function hideLabel(select){if(select){var label=select.closest('label');if(label)label.style.display='none';}}
    document.querySelectorAll('[data-community-location]').forEach(function(box){
      var division=box.querySelector('.community-division'),district=box.querySelector('.community-district');
      var admin=box.querySelector('.community-upazila'),root=box.querySelector('.community-root');
      var rootWrap=box.querySelector('.community-root-wrap'),rootSearch=box.querySelector('.community-root-search');
      var village=box.querySelector('.community-village'),ward=box.querySelector('.community-ward');
      var hidden=box.querySelector('input[name="locality_id"]'),rootHidden=box.querySelector('input[name="root_id"]');
      var summary=box.querySelector('.community-location-summary'),help=box.querySelector('.community-location-help');
      var steps=box.querySelectorAll('.community-location-steps span');
      var divisions=[],districts=[],admins=[],roots=[],places=[];
      var sequence={district:0,admin:0,root:0,places:0,search:0};
      function message(text){if(help)help.textContent=text;}
      function find(items,id){return (items||[]).find(function(item){return Number(item.id)===Number(id);});}
      function resetDescendants(){
        sequence.root++;sequence.places++;
        roots=[];places=[];reset(root,'প্রথমে উপজেলা / প্রশাসনিক এলাকা নির্বাচন করুন');
        reset(village,'প্রথমে প্রশাসনিক এলাকা নির্বাচন করুন');reset(ward,'প্রথমে প্রশাসনিক এলাকা নির্বাচন করুন');
        if(rootHidden)rootHidden.value='';if(hidden)hidden.value='0';
      }
      function updateSummary(){
        var labels=[];
        var divisionItem=find(divisions,division&&division.value),districtItem=find(districts,district&&district.value);
        var adminItem=find(admins,admin&&admin.value),rootItem=find(roots,root&&root.value);
        var villageItem=find(places,village&&village.value),wardItem=find(places,ward&&ward.value);
        if(divisionItem)labels.push(divisionItem.name);if(districtItem)labels.push(districtItem.name);
        if(adminItem)labels.push(adminItem.name);
        if(rootItem&&(!rootWrap||rootWrap.style.display!=='none'))labels.push(rootItem.name);
        if(villageItem)labels.push(villageItem.name);if(wardItem)labels.push(wardItem.name);
        if(summary)summary.textContent=labels.length?'নির্বাচিত: '+labels.join(' › '):'এখনো কোনো এলাকা নির্বাচন করা হয়নি।';
        if(steps.length){
          var active=[!!(division&&division.value),!!(district&&district.value),!!(admin&&admin.value),!!(rootHidden&&rootHidden.value),!!(village&&village.value),!!(ward&&ward.value)];
          steps.forEach(function(step,index){step.classList.toggle('is-active',!!active[index]);});
        }
      }
      function loadChildren(parentId,target,expected,label,key){
        var token=++sequence[key];reset(target,label);
        if(!parentId)return Promise.resolve([]);
        return request('locality-options.php?mode=children&parent_id='+encodeURIComponent(parentId)).then(function(data){
          if(token!==sequence[key])return [];
          var items=(data.items||[]).filter(function(item){return expected.indexOf(item.type)!==-1;});
          fill(target,items,label);
          if(data.truncated)message('এই স্তরের তালিকা ১,০০০ রেকর্ডে সীমিত হয়েছে; প্রশাসনিক উৎস যাচাই প্রয়োজন।');
          else if(!items.length)message('এই এলাকার অধীনে কোনো সক্রিয় রেকর্ড পাওয়া যায়নি। প্রশাসনিক তালিকা হালনাগাদ প্রয়োজন।');
          return items;
        }).catch(function(error){if(token===sequence[key])message(error.message);return [];});
      }
      function loadPlaces(rootId){
        var token=++sequence.places;places=[];reset(village,'গ্রাম / মৌজা / মহল্লা নির্বাচন করুন');reset(ward,'ওয়ার্ড নম্বর নির্বাচন করুন');
        if(rootHidden)rootHidden.value=rootId?String(rootId):'';if(hidden)hidden.value='0';
        if(!rootId){updateSummary();return;}
        message('নির্বাচিত এলাকার অধীন গ্রাম ও ওয়ার্ড লোড হচ্ছে…');
        request('locality-options.php?mode=places&parent_id='+encodeURIComponent(rootId)).then(function(data){
          if(token!==sequence.places)return;
          places=data.items||[];
          var villageItems=places.filter(function(item){return ['village','mouza','neighbourhood'].indexOf(item.type)!==-1;});
          var wardItems=places.filter(function(item){return item.type==='ward';});
          villageItems.forEach(function(item){
            var label=item.type==='mouza'?'মৌজা':(item.type==='neighbourhood'?'মহল্লা':'গ্রাম');
            option(village,String(item.id),item.name+' · '+label);
          });
          wardItems.forEach(function(item){option(ward,String(item.id),item.name);});
          village.disabled=villageItems.length===0;ward.disabled=wardItems.length===0;
          message(data.truncated?'এই এলাকার তালিকা ১,০০০ রেকর্ডে সীমিত হয়েছে; আরও পৃষ্ঠা প্রয়োজন.':'গ্রাম/মৌজা/মহল্লা এবং সংশ্লিষ্ট ওয়ার্ড নির্বাচন করুন।');
          if(!villageItems.length||!wardItems.length)message('এই এলাকার গ্রাম/মৌজা/মহল্লা অথবা ওয়ার্ডের তালিকা অসম্পূর্ণ। প্রশাসনিক ডেটা যাচাই প্রয়োজন।');
          updateSummary();
        }).catch(function(error){if(token===sequence.places)message(error.message);});
      }
      function selectRoot(item){
        roots=item?[item]:[];
        if(item){fill(root,[item],'ইউনিয়ন / পৌরসভা / প্রশাসনিক এলাকা নির্বাচন করুন');root.value=String(item.id);root.disabled=false;loadPlaces(Number(item.id));}
        else{reset(root,'এলাকার ফলাফল নির্বাচন করুন');resetDescendants();}
        updateSummary();
      }
      function loadRootSearch(query){
        var token=++sequence.search;
        if(!root)return;
        reset(root,'এলাকার ফলাফল নির্বাচন করুন');
        resetDescendants();
        if(query.length<2){message(query?'এলাকার নামের অন্তত ২টি অক্ষর লিখুন।':'এলাকার নাম লিখে খুঁজুন।');return;}
        var url='locality-options.php?mode=roots'+(query?'&q='+encodeURIComponent(query):'');
        request(url).then(function(data){
          if(token!==sequence.search)return;
          roots=data.items||[];fill(root,roots,'এলাকার ফলাফল নির্বাচন করুন');
          message(roots.length?(data.truncated?'১,০০০টির বেশি ফলাফল রয়েছে; নাম আরও নির্দিষ্ট করুন।':'ফলাফল থেকে সঠিক ইউনিয়ন/পৌরসভা/এলাকা নির্বাচন করুন।'):'কোনো সক্রিয় প্রশাসনিক এলাকা পাওয়া যায়নি।');
        }).catch(function(error){if(token===sequence.search)message(error.message);});
      }
      function useLegacyRoots(){
        [division,district,admin].forEach(function(select){if(select){select.required=false;select.disabled=true;}});
        hideLabel(division);hideLabel(district);hideLabel(admin);
        var stepWrap=box.querySelector('.community-location-steps');if(stepWrap)stepWrap.style.display='none';
        message('জাতীয় বিভাগ-জেলা-উপজেলা তালিকা এখনো সম্পূর্ণ নয়। বর্তমানে ডেটাবেজে নিবন্ধিত ইউনিয়ন/পৌরসভা থেকে নির্বাচন করুন।');
        var token=++sequence.search;
        request('locality-options.php?mode=roots&scope=legacy').then(function(data){
          if(token!==sequence.search)return;
          roots=data.items||[];fill(root,roots,'নিবন্ধিত ইউনিয়ন / পৌরসভা নির্বাচন করুন');
          if(!roots.length)message('এখনো কোনো সক্রিয় ইউনিয়ন/পৌরসভা নিবন্ধিত নেই। প্রশাসককে জাতীয় এলাকার ডেটা যাচাই ও যুক্ত করতে হবে।');
        }).catch(function(error){if(token===sequence.search)message(error.message);});
      }
      if(division&&district&&admin){
        reset(district,'প্রথমে বিভাগ নির্বাচন করুন');reset(admin,'প্রথমে জেলা নির্বাচন করুন');
        reset(root,'প্রথমে উপজেলা নির্বাচন করুন');reset(village,'প্রথমে প্রশাসনিক এলাকা নির্বাচন করুন');reset(ward,'প্রথমে প্রশাসনিক এলাকা নির্বাচন করুন');
        request('locality-options.php?mode=top').then(function(data){
          divisions=data.items||[];
          if(divisions.length){fill(division,divisions,'বিভাগ নির্বাচন করুন');message('বিভাগ নির্বাচন করে পরবর্তী ধাপে যান।');}
          else useLegacyRoots();
        }).catch(function(){useLegacyRoots();});
        division.addEventListener('change',function(){
          sequence.district++;sequence.admin++;districts=[];admins=[];resetDescendants();
          reset(district,'জেলা নির্বাচন করুন');reset(admin,'প্রথমে জেলা নির্বাচন করুন');
          loadChildren(Number(division.value||0),district,['district'],'জেলা নির্বাচন করুন','district').then(function(items){districts=items;updateSummary();});
          updateSummary();
        });
        district.addEventListener('change',function(){
          sequence.admin++;admins=[];resetDescendants();reset(admin,'উপজেলা / থানা / পৌরসভা / সিটি কর্পোরেশন নির্বাচন করুন');
          loadChildren(Number(district.value||0),admin,['upazila','thana','metropolitan_thana','city_corporation','municipality'],'উপজেলা / সিটি কর্পোরেশন নির্বাচন করুন','admin').then(function(items){admins=items;updateSummary();});
          updateSummary();
        });
        admin.addEventListener('change',function(){
          sequence.root++;sequence.places++;var selected=find(admins,admin.value);resetDescendants();
          if(!selected){updateSummary();return;}
          if(['city_corporation','municipality','thana','metropolitan_thana'].indexOf(selected.type)!==-1){
            roots=[selected];if(rootWrap)rootWrap.style.display='none';root.required=false;root.disabled=true;
            if(rootHidden)rootHidden.value=String(selected.id);loadPlaces(Number(selected.id));
          }else{
            if(rootWrap)rootWrap.style.display='';root.required=true;
            loadChildren(selected.id,root,['union','municipality'],'ইউনিয়ন / পৌরসভা নির্বাচন করুন','root').then(function(items){roots=items;updateSummary();});
          }
          updateSummary();
        });
      }else if(rootSearch){
        reset(village,'প্রথমে প্রশাসনিক এলাকা নির্বাচন করুন');reset(ward,'প্রথমে প্রশাসনিক এলাকা নির্বাচন করুন');
        message('ইউনিয়ন, পৌরসভা বা প্রশাসনিক এলাকার নাম লিখে খুঁজুন।');
        var searchTimer=null;
        rootSearch.addEventListener('input',function(){
          if(searchTimer)clearTimeout(searchTimer);
          var query=rootSearch.value.trim();
          searchTimer=setTimeout(function(){loadRootSearch(query);},250);
        });
      }else{
        message('এই ফরমের প্রশাসনিক লোকেশন কন্ট্রোল পাওয়া যায়নি। পেজ রিফ্রেশ করুন।');
      }
      if(root)root.addEventListener('change',function(){loadPlaces(Number(root.value||0));updateSummary();});
      if(village)village.addEventListener('change',function(){if(hidden)hidden.value=village.value||'0';updateSummary();});
      if(ward)ward.addEventListener('change',updateSummary);
      updateSummary();
    });
  })();
  </script>  <p class="community-privacy-note">গোপনীয়তা: ব্যক্তিগত তথ্য প্রকাশ করা হবে না। যাচাইয়ের আগে কোনো আবেদন বা সমস্যা নিশ্চিত তথ্য হিসেবে গণ্য হবে না। সরকারি সহায়তা পাওয়ার নিশ্চয়তা দেওয়া হয় না। জাতীয় পরিচয়পত্র, ব্যাংক তথ্য বা পাসওয়ার্ড জমা দেবেন না।</p>
  <?php endif; ?>
 </div>
</section>
<?php endif; ?>
<style>
.public-community-submit{position:relative;isolation:isolate;overflow:hidden;background:radial-gradient(ellipse at 8% 8%,#e1f0dc 0,transparent 34%),linear-gradient(145deg,#f5f8f2 0%,#eef5ee 55%,#f8faf6 100%);padding:clamp(54px,7vw,92px) 0}.public-community-submit:before{content:"";position:absolute;z-index:-1;right:-100px;top:80px;width:320px;height:320px;border:1px solid #c8ddca;border-radius:50%;box-shadow:0 0 0 35px #dcebd855,0 0 0 75px #dcebd833}.public-community-submit .section-heading>p{max-width:760px;margin:12px auto;color:#687a72;line-height:1.9}.community-form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:22px;margin-top:34px;align-items:stretch}.community-form-card{position:relative;background:rgba(255,255,255,.96);border:1px solid #dce8dc;border-radius:22px;padding:clamp(20px,3vw,30px);box-shadow:0 18px 50px rgba(16,59,49,.075);transition:transform .2s ease,box-shadow .2s ease}.community-form-card:hover{transform:translateY(-3px);box-shadow:0 22px 55px rgba(16,59,49,.11)}.community-form-card:before{content:"";position:absolute;inset:0 0 auto;height:5px;border-radius:22px 22px 0 0;background:linear-gradient(90deg,#1b6947,#b8d879)}.community-form-icon{display:grid;place-items:center;width:52px;height:52px;border-radius:17px;background:linear-gradient(145deg,#e5f2d9,#f2f7e9);color:#276343;font-size:25px;box-shadow:inset 0 0 0 1px #d7e8cf}.community-form-card h3{font-size:clamp(20px,2vw,24px);line-height:1.35;margin:14px 0 6px;color:#193f31}.community-form-card>p{color:#687a72;font-size:14px;line-height:1.75;margin:0 0 20px}.community-public-form{display:grid;gap:14px}.community-location-picker{display:grid;gap:12px;padding:16px;border:1px solid #d7e6d6;border-radius:15px;background:linear-gradient(145deg,#f6faf3,#fbfdf9)}.community-location-head{display:flex;align-items:center;justify-content:space-between;gap:10px;color:#1e573c}.community-location-head strong{font-size:14px}.community-location-head span{font-size:11px;color:#6d8274}.community-location-search{font-size:12px!important}.community-location-steps{display:grid;grid-template-columns:repeat(3,1fr);gap:6px}.community-location-steps span{padding:7px 5px;text-align:center;border-radius:8px;background:#e9eee8;color:#718078;font-size:11px;font-weight:700}.community-location-steps span.is-active{background:#dcefd7;color:#1d613f;box-shadow:inset 0 0 0 1px #c6e2c1}.community-location-help{font-size:12px;color:#65766d;line-height:1.65}.community-location-summary{padding:9px 11px;border-radius:9px;background:#eaf3e7;color:#28563c;font-size:12px;line-height:1.6;overflow-wrap:anywhere}.community-public-form label{display:grid;gap:6px;font-size:14px;font-weight:700;color:#24483a}.community-public-form input:not([type=checkbox]),.community-public-form select,.community-public-form textarea{width:100%;min-height:46px;padding:11px 13px;border:1px solid #d5e1d5;border-radius:10px;background:#fff;color:#193a30;font:inherit;font-weight:400;transition:border-color .18s,box-shadow .18s}.community-public-form textarea{min-height:96px;resize:vertical}.community-public-form input:focus,.community-public-form select:focus,.community-public-form textarea:focus{outline:0;border-color:#3c8a5e;box-shadow:0 0 0 3px #3c8a5e20}.community-public-form input::placeholder,.community-public-form textarea::placeholder{color:#9aa79d}.community-public-form fieldset{border:1px solid #dce7dc;border-radius:12px;padding:14px}.community-public-form legend{font-size:14px;font-weight:800;padding:0 6px;color:#24483a}.community-checks{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}.community-checks label,.community-public-form label.community-consent{display:flex;align-items:flex-start;gap:8px;font-weight:500;font-size:13px;line-height:1.65}.community-public-form input[type=checkbox]{width:17px;height:17px;flex:0 0 17px;margin-top:3px;accent-color:#176344}.community-coordinate-grid{display:grid;grid-template-columns:1fr 1fr;gap:10px}.community-submit-btn{display:flex;justify-content:center;align-items:center;gap:9px;min-height:49px;border:0;border-radius:11px;background:linear-gradient(100deg,#15583d,#28784d);color:#fff;padding:13px 18px;font:inherit;font-weight:800;cursor:pointer;box-shadow:0 8px 18px #17634424;transition:transform .18s,box-shadow .18s}.community-submit-btn:hover{background:linear-gradient(100deg,#104a34,#1d6842);transform:translateY(-1px);box-shadow:0 11px 22px #17634430}.community-form-alert{padding:14px 17px;border-radius:12px;background:#fff4dc;color:#75521c;margin:15px 0;border:1px solid #f1dfb8}.community-form-alert.success{background:#eaf7ed;color:#205b37;border-color:#cfe8d3}.community-form-alert.error{background:#fff0ec;color:#943d2a;border-color:#f2d0c8}.community-privacy-note{max-width:900px;margin:24px auto 0;text-align:center;color:#687a72;font-size:13px;line-height:1.9;padding:14px 18px;border:1px dashed #cbdcc9;border-radius:12px;background:#ffffff9c}.community-honeypot{position:absolute!important;left:-10000px!important;width:1px!important;height:1px!important;overflow:hidden!important}
@media(max-width:760px){.community-form-grid{grid-template-columns:1fr}.community-form-card{padding:21px}.community-coordinate-grid{grid-template-columns:1fr 1fr}.public-community-submit:before{right:-210px;top:30px}}
@media(max-width:420px){.community-checks{grid-template-columns:1fr 1fr}.community-location-picker{padding:12px}.community-location-head{align-items:flex-start;flex-direction:column;gap:3px}.community-coordinate-grid{grid-template-columns:1fr}}
@media(prefers-reduced-motion:reduce){.community-form-card,.community-submit-btn{transition:none}.community-form-card:hover,.community-submit-btn:hover{transform:none}}
</style>

<?php if (madokmukto_homepage_section_visible('funds')): ?>
<section class="funds-home section" id="funds">
 <div class="container">
  <div class="section-heading funds-heading">
   <span class="kicker"><?= $lang==='bn'?'মানবিক তহবিল ও চলমান উদ্যোগ':'Humanitarian funds & active initiatives' ?></span>
   <h2><?= $lang==='bn'?'আপনার ছোট্ট সহযোগিতায় বদলে যেতে পারে একটি জীবন':'Your contribution can change a life' ?></h2>
   <p><?= $lang==='bn'?'নির্দিষ্ট তহবিলে অনুদান দিয়ে মানুষের প্রয়োজনের সময়ে পাশে দাঁড়ান। প্রতিটি অনুদান যাচাই করে সংশ্লিষ্ট খাতে হিসাবভুক্ত করা হবে।':'Support a specific cause when people need it most. Every contribution is verified and recorded under its designated fund.' ?></p>
  </div>
  <?php if($publicFunds): ?>
  <?php $featuredCampaign=null; foreach($publicFunds as $campaign){if((int)$campaign['is_featured']===1){$featuredCampaign=$campaign;break;}} ?>
  <?php if($featuredCampaign): ?>
  <article class="fund-feature"><div class="fund-feature-copy"><span class="fund-status"><?= $lang==='bn'?'বিশেষভাবে নির্বাচিত':'Featured initiative' ?></span><h3><?= e($pickPublic($featuredCampaign,'title_bn','title_en',$lang)) ?></h3><p><?= e($pickPublic($featuredCampaign,'description_bn','description_en',$lang)) ?></p><a class="fund-feature-btn" href="donate.php?purpose=campaign-<?= rawurlencode((string)$featuredCampaign['slug']) ?>"><?= $lang==='bn'?'এই উদ্যোগে সহযোগিতা করুন':'Support this initiative' ?> ↗</a></div><div class="fund-feature-art" aria-hidden="true"><span>♡</span><span>✦</span></div></article>
  <?php endif; ?>
  <div class="fund-grid">
  <?php foreach($publicCampaigns as $campaign): if($featuredCampaign && (int)$campaign['id']===(int)$featuredCampaign['id']) continue; ?>
   <article class="fund-card"><span class="fund-icon"><?= $campaign['campaign_type']==='fund'?'♡':'✦' ?></span><h3><?= e($pickPublic($campaign,'title_bn','title_en',$lang)) ?></h3><p><?= e($pickPublic($campaign,'description_bn','description_en',$lang)) ?></p><?php if($campaign['target_amount']!==null): ?><p><strong><?= $lang==='bn'?'লক্ষ্যমাত্রা':'Target' ?>: ৳<?= number_format((float)$campaign['target_amount'],0) ?></strong></p><?php endif; ?><a href="donate.php?purpose=campaign-<?= rawurlencode((string)$campaign['slug']) ?>"><?= $lang==='bn'?'এই উদ্যোগে অনুদান দিন':'Donate to this initiative' ?> ↗</a></article>
  <?php endforeach; ?>
  </div>
  <?php else: ?>
  <article class="fund-feature">
   <div class="fund-feature-copy">
    <span class="fund-status"><?= $lang==='bn'?'বিশেষ মৌসুমি উদ্যোগ':'Seasonal priority' ?></span>
    <span class="fund-symbol" aria-hidden="true">❄</span>
    <h3><?= $lang==='bn'?'শীতার্ত সহায়তা তহবিল':'Winter relief fund' ?></h3>
    <p><?= $lang==='bn'?'শীতের কষ্ট লাঘবে অসহায় ও শীতার্ত মানুষের হাতে কম্বল, উষ্ণ কাপড় এবং প্রয়োজন অনুযায়ী প্রয়োজনীয় সামগ্রী পৌঁছে দিতে আপনার সহযোগিতা প্রয়োজন।':'Help provide blankets, warm clothing and essential supplies to people facing hardship during winter.' ?></p>
    <a class="fund-feature-btn" href="donate.php?purpose=winter_relief"><?= $lang==='bn'?'শীতার্তদের পাশে দাঁড়ান':'Support winter relief' ?> <span>↗</span></a>
   </div>
   <div class="fund-feature-art" aria-hidden="true"><span>❄</span><span>🧣</span><span>♡</span></div>
  </article>
  <div class="fund-grid">
   <article class="fund-card"><span class="fund-icon">✚</span><h3><?= $lang==='bn'?'চিকিৎসা সহায়তা তহবিল':'Medical support fund' ?></h3><p><?= $lang==='bn'?'অসচ্ছল ও অসুস্থ মানুষের চিকিৎসা, ওষুধ এবং জরুরি স্বাস্থ্যসেবায় সহায়তা।':'Help cover treatment, medicine and urgent healthcare for people in need.' ?></p><a href="donate.php?purpose=medical"><?= $lang==='bn'?'এই তহবিলে অনুদান দিন':'Donate to this fund' ?> ↗</a></article>
   <article class="fund-card"><span class="fund-icon">▤</span><h3><?= $lang==='bn'?'শিক্ষা সহায়তা তহবিল':'Education support fund' ?></h3><p><?= $lang==='bn'?'সুবিধাবঞ্চিত শিক্ষার্থীদের বই, খাতা, শিক্ষা উপকরণ ও পড়াশোনা চালিয়ে যেতে সহযোগিতা।':'Support learning materials and continued education for disadvantaged students.' ?></p><a href="donate.php?purpose=education"><?= $lang==='bn'?'এই তহবিলে অনুদান দিন':'Donate to this fund' ?> ↗</a></article>
   <article class="fund-card"><span class="fund-icon">♡</span><h3><?= $lang==='bn'?'হতদরিদ্র সহায়তা তহবিল':'Essential needs fund' ?></h3><p><?= $lang==='bn'?'অসহায় পরিবারের খাদ্য, নিত্যপ্রয়োজনীয় সামগ্রী ও জরুরি মানবিক সহায়তা।':'Provide food, essential supplies and urgent support to vulnerable families.' ?></p><a href="donate.php?purpose=poor_relief"><?= $lang==='bn'?'এই তহবিলে অনুদান দিন':'Donate to this fund' ?> ↗</a></article>
   <article class="fund-card"><span class="fund-icon">☼</span><h3><?= $lang==='bn'?'উৎসব সহায়তা তহবিল':'Festival support fund' ?></h3><p><?= $lang==='bn'?'ঈদ, পূজা ও বিভিন্ন উৎসবে অসচ্ছল মানুষের আনন্দ ভাগাভাগি ও প্রয়োজনীয় সহায়তা।':'Share the joy of festivals with families who need a helping hand.' ?></p><a href="donate.php?purpose=festival"><?= $lang==='bn'?'এই তহবিলে অনুদান দিন':'Donate to this fund' ?> ↗</a></article>
   <article class="fund-card"><span class="fund-icon">♻</span><h3><?= $lang==='bn'?'পরিচ্ছন্নতা তহবিল':'Clean community fund' ?></h3><p><?= $lang==='bn'?'পরিচ্ছন্ন পরিবেশ, বর্জ্য ব্যবস্থাপনা ও জনসচেতনতামূলক কার্যক্রম বাস্তবায়ন।':'Support clean-up drives, better waste practices and public awareness.' ?></p><a href="donate.php?purpose=cleanliness"><?= $lang==='bn'?'এই তহবিলে অনুদান দিন':'Donate to this fund' ?> ↗</a></article>
   <article class="fund-card fund-card-general"><span class="fund-icon">✦</span><h3><?= $lang==='bn'?'সাধারণ মানবিক তহবিল':'General humanitarian fund' ?></h3><p><?= $lang==='bn'?'ফাউন্ডেশনের অনুমোদিত সামাজিক উন্নয়ন ও জরুরি মানবিক উদ্যোগে সহায়তা।':'Support approved community development and urgent humanitarian initiatives.' ?></p><a href="donate.php?purpose=general"><?= $lang==='bn'?'সাধারণ অনুদান দিন':'Make a general donation' ?> ↗</a></article>
  </div>

  <?php endif; ?>
  <div class="fund-transparency"><strong><?= $lang==='bn'?'অনুদানে স্বচ্ছতা আমাদের অঙ্গীকার':'Transparency is our commitment' ?></strong><p><?= $lang==='bn'?'প্রতিটি জমা অ্যাডমিন যাচাইয়ের পর অনুমোদিত হবে। তহবিলভিত্তিক আয়-ব্যয় ও বাস্তবায়িত কার্যক্রমের তথ্য পর্যায়ক্রমে প্রকাশ করা হবে।':'Each payment is approved only after manual verification. Fund-wise income, expenses and completed activities will be shared through reports.' ?></p><a href="donate.php"><?= $lang==='bn'?'অনুদান প্রক্রিয়া দেখুন':'See how to donate' ?> ↗</a></div>
 </div>
</section>
<?php endif; ?>
<style>
.funds-home{background:#f5f8f3;padding:76px 0}.funds-heading{max-width:780px;margin:0 auto 34px;text-align:center}.funds-heading>p{color:#66796e;line-height:1.85}.fund-feature{display:grid;grid-template-columns:1.4fr .6fr;gap:24px;align-items:center;min-height:280px;padding:clamp(24px,5vw,48px);border-radius:24px;background:linear-gradient(115deg,#123d32,#236a4a);color:#fff;overflow:hidden;position:relative}.fund-feature-copy{position:relative;z-index:1}.fund-status{display:inline-block;padding:6px 12px;border-radius:30px;background:#d8edaa;color:#234b32;font-size:12px;font-weight:800}.fund-feature h3{font-size:clamp(27px,4vw,38px);margin:15px 0 10px;color:#fff}.fund-feature p{max-width:650px;color:#e0eee4;line-height:1.9}.fund-symbol{display:none}.fund-feature-btn{display:inline-flex;gap:12px;align-items:center;margin-top:12px;padding:12px 18px;border-radius:9px;background:#d8edaa;color:#183f31;font-weight:800;text-decoration:none}.fund-feature-art{height:190px;display:flex;align-items:center;justify-content:center;gap:4px;font-size:58px;color:#e3f1d7;position:relative}.fund-feature-art:before,.fund-feature-art:after{content:"";position:absolute;width:185px;height:185px;border:1px solid #ffffff35;border-radius:50%;box-shadow:0 0 0 25px #ffffff0b,0 0 0 50px #ffffff08}.fund-feature-art:after{width:115px;height:115px}.fund-feature-art span{position:relative;z-index:1}.fund-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:17px;margin-top:22px}.fund-card{padding:24px;background:#fff;border:1px solid #e2eae0;border-radius:17px;box-shadow:0 8px 25px #163d2b08}.fund-icon{display:grid;place-items:center;width:45px;height:45px;border-radius:13px;background:#edf5e9;color:#286847;font-size:25px}.fund-card h3{font-size:20px;margin:17px 0 8px;color:#1b4938}.fund-card p{min-height:76px;color:#6c7b72;line-height:1.8;font-size:14px}.fund-card a,.fund-transparency a{color:#246443;font-weight:800;text-decoration:none}.fund-card a:hover,.fund-transparency a:hover{text-decoration:underline}.fund-card-general{background:#fafff4;border-color:#d7e8c9}.fund-transparency{margin-top:22px;padding:22px 25px;border:1px solid #dfe9d9;border-radius:15px;background:#fff}.fund-transparency strong{color:#1c4d39}.fund-transparency p{margin:8px 0 12px;color:#6c7b72;line-height:1.8;font-size:14px}@media(max-width:800px){.fund-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.fund-feature{grid-template-columns:1fr .35fr}.fund-feature-art{font-size:42px}}@media(max-width:560px){.funds-home{padding:52px 0}.fund-grid{grid-template-columns:1fr}.fund-card p{min-height:0}.fund-feature{grid-template-columns:1fr}.fund-feature-art{height:100px;font-size:34px}.fund-feature-art:before{width:90px;height:90px}.fund-feature-art:after{width:55px;height:55px}}
</style>
<?php if (madokmukto_homepage_section_visible('gallery')): ?>
<section class="section" id="gallery"><div class="container"><div class="section-heading"><span class="kicker"><?= $lang==='bn'?'ছবিতে আমাদের উদ্যোগ':'In pictures' ?></span><h2><?= $lang==='bn'?'কার্যক্রমের কিছু মুহূর্ত':'Moments from our work' ?></h2></div>
<?php if($publicGallery): ?><div class="public-gallery-grid"><?php foreach($publicGallery as $photo): ?><figure><img src="<?= e((string)$photo['file_path']) ?>" alt="<?= e((string)($photo['alt_text']?:$photo['title_bn'])) ?>" loading="lazy"><figcaption><?= e($pickPublic($photo,'title_bn','title_en',$lang)) ?></figcaption></figure><?php endforeach; ?></div><?php else: ?><div class="public-empty"><p><?= $lang==='bn'?'ফাউন্ডেশনের কার্যক্রমের ছবি শিগগিরই এখানে যুক্ত হবে।':'Photos from our work will be added here.' ?></p></div><?php endif; ?></div></section>
<?php endif; ?>
<style>
.public-empty{margin-top:24px;padding:25px;border:1px dashed #d9e5d4;border-radius:13px;background:#fff;color:#718078;text-align:center}.public-empty p{margin:0}.public-activities{background:#f5f7f1}.public-pages{background:#f5f7f1}.public-page-links{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px;margin-top:28px}.public-page-links a{display:flex;justify-content:space-between;gap:12px;padding:16px 18px;background:#fff;border:1px solid #e4ebe2;border-radius:11px;color:#245b40;text-decoration:none;font-weight:650}.public-page-links a:hover{border-color:#80a990}.public-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:18px;margin-top:35px}.public-card{background:#fff;border:1px solid #e4ebe2;border-radius:15px;padding:24px}.public-card small{color:#789087;font-size:12px}.public-card h3{font-size:21px;line-height:1.4;margin:12px 0}.public-card p{color:#687a72;font-size:15px;line-height:1.8}.public-card a{color:#286847;font-weight:700}.public-gallery-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:16px;margin-top:35px}.public-gallery-grid figure{margin:0;border-radius:14px;overflow:hidden;background:#f4f7f2}.public-gallery-grid img{width:100%;height:230px;object-fit:cover;display:block}.public-gallery-grid figcaption{padding:12px 15px;font-weight:600}@media(max-width:760px){.public-grid,.public-gallery-grid{grid-template-columns:1fr 1fr}}@media(max-width:520px){.public-grid,.public-gallery-grid,.public-page-links{grid-template-columns:1fr}}
</style>