<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/visitor_tracking.php';
session_start();
if (empty($_SESSION['public_csrf'])) $_SESSION['public_csrf'] = bin2hex(random_bytes(32));
function je(string $v): string { return htmlspecialchars($v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
$error=''; $success='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    $token=(string)($_POST['csrf']??'');
    if($token===''||!hash_equals((string)$_SESSION['public_csrf'],$token)) $error='নিরাপত্তা যাচাই ব্যর্থ হয়েছে। পেজ রিফ্রেশ করুন।';
    elseif(trim((string)($_POST['website']??''))!=='') $error='অনুরোধটি গ্রহণ করা যায়নি।';
    elseif(!empty($_SESSION['join_sent_at']) && time()-(int)$_SESSION['join_sent_at']<30) $error='অনুগ্রহ করে ৩০ সেকেন্ড পর আবার আবেদন করুন।';
    else {
        try {
            $pdo=require __DIR__.'/includes/db.php';
            require_once __DIR__.'/includes/public_rate_limit.php';
            if (!public_rate_limit_allow($pdo, 'join', 15, 900)) throw new InvalidArgumentException('এই নেটওয়ার্ক থেকে সাময়িকভাবে অনেক আবেদন পাঠানো হয়েছে। কিছুক্ষণ পর আবার চেষ্টা করুন।');
            $type=(string)($_POST['application_type']??'volunteer');
            $name=trim((string)($_POST['full_name']??''));$phone=trim((string)($_POST['phone']??''));$email=strtolower(trim((string)($_POST['email']??'')));$area=trim((string)($_POST['area']??''));$interests=trim((string)($_POST['interests']??''));
            if(!in_array($type,['member','volunteer'],true)||$name===''||mb_strlen($name)>180||mb_strlen($phone)>30||mb_strlen($area)>180||mb_strlen($interests)>500) throw new InvalidArgumentException('প্রয়োজনীয় তথ্য সঠিকভাবে পূরণ করুন।');
            if($email!==''&&(!filter_var($email,FILTER_VALIDATE_EMAIL)||mb_strlen($email)>190)) throw new InvalidArgumentException('ইমেইল ঠিকানা সঠিক নয়।');
            if($type==='member'){
                $code='MMF-'.date('ym').'-'.strtoupper(bin2hex(random_bytes(3)));
                $q=$pdo->prepare("INSERT INTO members(member_code,full_name,phone,email,area,status) VALUES(:code,:name,:phone,:email,:area,'pending')");
                $q->execute(['code'=>$code,'name'=>$name,'phone'=>$phone?:null,'email'=>$email?:null,'area'=>$area?:null]);
            } else {
                $q=$pdo->prepare("INSERT INTO volunteers(full_name,phone,email,area,interests,status) VALUES(:name,:phone,:email,:area,:interests,'pending')");
                $q->execute(['name'=>$name,'phone'=>$phone?:null,'email'=>$email?:null,'area'=>$area?:null,'interests'=>$interests?:null]);
            }
            $_SESSION['join_sent_at']=time();
            $_SESSION['public_csrf']=bin2hex(random_bytes(32));
            $success='আপনার আবেদন গ্রহণ করা হয়েছে। যাচাই ও অনুমোদনের পর ফাউন্ডেশনের পক্ষ থেকে যোগাযোগ করা হবে।';
        } catch(InvalidArgumentException $e){$error=$e->getMessage();}
        catch(Throwable $e){error_log('Public join form: '.$e->getMessage());$error='এই মুহূর্তে আবেদন সংরক্ষণ করা যাচ্ছে না। অনুগ্রহ করে পরে আবার চেষ্টা করুন।';}
    }
}
?><!doctype html><html lang="bn"><head><meta charset="utf-8"><meta name="google-site-verification" content="rx4LIlgBPd-w63LjS8rxWBBNyrdNfCbG85Rs-XadW7E"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="index,follow"><meta name="description" content="মাদকমুক্ত ফাউন্ডেশনের সামাজিক সচেতনতা, শিক্ষা, যুব উন্নয়ন ও মানবিক কার্যক্রমে স্বেচ্ছাসেবক হিসেবে যুক্ত হোন।"><link rel="canonical" href="https://madokmuktofoundation.com/join.php"><meta property="og:type" content="website"><meta property="og:site_name" content="Madokmukto Foundation"><meta property="og:title" content="যুক্ত হোন | মাদকমুক্ত ফাউন্ডেশন"><meta property="og:description" content="মাদকমুক্ত ফাউন্ডেশনের সামাজিক সচেতনতা, শিক্ষা, যুব উন্নয়ন ও মানবিক কার্যক্রমে স্বেচ্ছাসেবক হিসেবে যুক্ত হোন।"><meta property="og:url" content="https://madokmuktofoundation.com/join.php"><meta name="twitter:card" content="summary"><title>যুক্ত হোন | মাদকমুক্ত ফাউন্ডেশন</title><link rel="stylesheet" href="assets/css/style.css?v=20261214-brand2"><link rel="stylesheet" href="assets/css/layout-fix.css?v=20261209"><style>.join{max-width:850px;margin:55px auto;padding:0 20px}.panel{background:white;border:1px solid #e2eae1;border-radius:18px;padding:clamp(20px,4vw,36px)}.grid{display:grid;grid-template-columns:1fr 1fr;gap:15px}.panel label{display:block;font-weight:650;margin:12px 0 6px}.panel input,.panel select,.panel textarea{width:100%;padding:12px;border:1px solid #d5e0d5;border-radius:10px;font:inherit}.panel button{margin-top:18px;border:0;border-radius:10px;background:#176344;color:white;padding:13px 22px;font:inherit;font-weight:700}.notice{padding:13px;border-radius:10px;margin:14px 0}.ok{background:#eaf7ed;color:#205b32}.bad{background:#fff0ec;color:#943d2a}.hp{position:absolute;left:-10000px}@media(max-width:600px){.grid{grid-template-columns:1fr}}</style><link rel="icon" type="image/svg+xml" sizes="any" href="/favicon.svg?v=20261214-brand2"><link rel="shortcut icon" href="/favicon.svg?v=20261214-brand2"><link rel="apple-touch-icon" href="/favicon.svg?v=20261214-brand2"></head><body><header class="site-header"><div class="container nav-wrap"><a class="brand" href="index.php"><span class="brand-mark">মু</span><span class="brand-name">মাদকমুক্ত <small>FOUNDATION · EST. 2015</small></span></a><a class="nav-cta" href="index.php">হোমপেজ</a></div></header><main class="join"><p><a href="index.php">← হোমপেজ</a></p><h1>ফাউন্ডেশনের সঙ্গে যুক্ত হোন</h1><p>সদস্য বা স্বেচ্ছাসেবক হিসেবে আবেদন করুন। সব আবেদন যাচাই না হওয়া পর্যন্ত অপেক্ষমাণ থাকবে।</p><?php if($success!==''):?><div class="notice ok"><?=je($success)?></div><?php endif;?><?php if($error!==''):?><div class="notice bad"><?=je($error)?></div><?php endif;?><section class="panel"><form method="post"><input type="hidden" name="csrf" value="<?=je((string)$_SESSION['public_csrf'])?>"><div class="hp"><label>Website<input name="website" tabindex="-1" autocomplete="off"></label></div><div class="grid"><div><label for="application_type">আবেদনের ধরন *</label><select id="application_type" name="application_type"><option value="volunteer">স্বেচ্ছাসেবক</option><option value="member">সদস্য</option></select></div><div><label for="full_name">পূর্ণ নাম *</label><input id="full_name" name="full_name" maxlength="180" required></div><div><label for="phone">মোবাইল নম্বর</label><input id="phone" name="phone" maxlength="30" inputmode="tel"></div><div><label for="email">ইমেইল</label><input id="email" name="email" type="email" maxlength="190"></div><div><label for="area">এলাকা / ইউনিয়ন</label><input id="area" name="area" maxlength="180"></div><div><label for="interests">কাজের আগ্রহ / দক্ষতা</label><input id="interests" name="interests" maxlength="500"></div></div><button type="submit">আবেদন জমা দিন</button></form></section><p>আবেদন জমা দেওয়ার মাধ্যমে আপনি <a href="privacy.php">গোপনীয়তা নীতি</a> সম্পর্কে অবগত হচ্ছেন।</p></main><footer class="site-footer"><div class="container footer-bottom"><p>© <?=date('Y')?> মাদকমুক্ত ফাউন্ডেশন</p><a href="contact.php">যোগাযোগ</a></div></footer></body></html>