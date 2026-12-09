<?php
declare(strict_types=1);
session_start();
if (isset($_GET['lang']) && in_array($_GET['lang'], ['bn', 'en'], true)) {
    $_SESSION['site_lang'] = $_GET['lang'];
}
$lang = $_SESSION['site_lang'] ?? 'bn';
$copy = [
 'bn' => [
  'tag'=>'অরাজনৈতিক, স্বেচ্ছাসেবী ও সামাজিক উন্নয়নমূলক সংগঠন',
  'nav_home'=>'হোম','nav_about'=>'আমাদের সম্পর্কে','nav_work'=>'কার্যক্রম','nav_contact'=>'যোগাযোগ',
  'hero_tag'=>'স্থাপিত: ২০১৫','hero_title'=>'মাদকমুক্ত সমাজ গড়ি, <span>সম্ভাবনাময় ভবিষ্যৎ</span> তৈরি করি',
  'hero_text'=>'যুবসমাজের ইতিবাচক বিকাশ, শিক্ষা, খেলাধুলা ও সামাজিক সচেতনতার মাধ্যমে একটি সুস্থ, মানবিক ও মাদকমুক্ত সমাজ গঠনে আমাদের অঙ্গীকার।',
  'learn'=>'আমাদের সম্পর্কে জানুন','activities_btn'=>'আমাদের কার্যক্রম',
  'about_kicker'=>'আমাদের পরিচয়','about_title'=>'একটি সচেতন, মানবিক ও দায়িত্বশীল সমাজের প্রত্যয়ে',
  'about_text'=>'মাদকমুক্ত ফাউন্ডেশন একটি অরাজনৈতিক, স্বেচ্ছাসেবী ও সামাজিক উন্নয়নমূলক সংগঠন। ২০১৫ সাল থেকে স্থানীয় জনগোষ্ঠীকে সঙ্গে নিয়ে সচেতনতা, শিক্ষা, যুব উন্নয়ন, ক্রীড়া ও মানবিক উদ্যোগে কাজ করে যাচ্ছে।',
  'mission_title'=>'আমাদের লক্ষ্য','mission_text'=>'মাদক, জুয়া ও অপরাধপ্রবণতা থেকে দূরে রেখে তরুণদের ইতিবাচক কাজে সম্পৃক্ত করা এবং সচেতন, দক্ষ ও দায়িত্বশীল নাগরিক হিসেবে গড়ে উঠতে সহায়তা করা।',
  'work_kicker'=>'আমাদের উদ্যোগ','work_title'=>'যে বিষয়গুলোতে আমরা কাজ করি',
  'w1'=>'সামাজিক সচেতনতা','w1d'=>'মাদক, জুয়া ও অপরাধ প্রতিরোধে সচেতনতামূলক আয়োজন ও কমিউনিটি আলোচনা।',
  'w2'=>'শিক্ষা ও দক্ষতা','w2d'=>'শিক্ষার প্রসার, তথ্যপ্রযুক্তি জ্ঞান এবং ঝরে পড়া শিক্ষার্থীদের সহায়তায় উদ্যোগ।',
  'w3'=>'যুব উন্নয়ন ও ক্রীড়া','w3d'=>'তরুণদের সুস্থ বিনোদন, খেলাধুলা, নেতৃত্ব ও দলগত কাজে উৎসাহিত করা।',
  'w4'=>'মানবিক সহায়তা','w4d'=>'সামর্থ্য অনুযায়ী অসহায় ও সুবিধাবঞ্চিত মানুষের পাশে দাঁড়ানো।',
  'join_title'=>'পরিবর্তন শুরু হোক আমাদের প্রত্যেকের হাত ধরে','join_text'=>'নিজ নিজ অবস্থান থেকে সচেতনতা ছড়িয়ে দিন, ভালো কাজে অংশ নিন এবং একটি সুন্দর সমাজ গঠনে সহযোগী হোন।',
  'contact_title'=>'যোগাযোগ করুন','address_label'=>'ঠিকানা','address'=>'ভূটিয়ারকোনা বাজার, মাওহা ইউনিয়ন, গৌরীপুর, ময়মনসিংহ, বাংলাদেশ',
  'email_label'=>'ইমেইল','phone_label'=>'ফোন','footer'=>'© '.date('Y').' মাদকমুক্ত ফাউন্ডেশন। সর্বস্বত্ব সংরক্ষিত।',
  'nonprofit'=>'সামাজিক কল্যাণে স্বেচ্ছাসেবী উদ্যোগ'
 ],
 'en' => [
  'tag'=>'A non-political, voluntary and social development organization',
  'nav_home'=>'Home','nav_about'=>'About','nav_work'=>'Our Work','nav_contact'=>'Contact',
  'hero_tag'=>'Established: 2015','hero_title'=>'Building a drug-free society, <span>shaping a brighter future</span>',
  'hero_text'=>'We are committed to a healthy, compassionate and drug-free society through positive youth development, education, sports and community awareness.',
  'learn'=>'Discover our foundation','activities_btn'=>'Our activities',
  'about_kicker'=>'Who we are','about_title'=>'Working towards an aware, compassionate and responsible society',
  'about_text'=>'Madokmukto Foundation is a non-political, voluntary and social development organization. Since 2015, we have worked with local communities through awareness, education, youth development, sports and humanitarian initiatives.',
  'mission_title'=>'Our mission','mission_text'=>'To engage young people in positive activities, help prevent drug abuse, gambling and crime, and support them in becoming aware, skilled and responsible citizens.',
  'work_kicker'=>'What we do','work_title'=>'Our areas of focus',
  'w1'=>'Community awareness','w1d'=>'Community conversations and awareness initiatives to help prevent drugs, gambling and crime.',
  'w2'=>'Education & skills','w2d'=>'Supporting education, digital literacy and initiatives for students at risk of dropping out.',
  'w3'=>'Youth & sports','w3d'=>'Encouraging healthy recreation, sports, leadership and teamwork among young people.',
  'w4'=>'Humanitarian support','w4d'=>'Standing beside disadvantaged people through community-led support.',
  'join_title'=>'Positive change begins with each of us','join_text'=>'Spread awareness, take part in constructive activities and help build a better community.',
  'contact_title'=>'Get in touch','address_label'=>'Address','address'=>'Bhutiyarkona Bazar, Mawha Union, Gauripur, Mymensingh, Bangladesh',
  'email_label'=>'Email','phone_label'=>'Phone','footer'=>'© '.date('Y').' Madokmukto Foundation. All rights reserved.',
  'nonprofit'=>'A voluntary initiative for social good'
 ]
];
$t = $copy[$lang];
function e(string $value): string { return htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); }
?>
<!doctype html>
<html lang="<?= e($lang) ?>">
<head>
 <meta charset="utf-8">
 <meta name="viewport" content="width=device-width, initial-scale=1">
 <meta name="description" content="<?= e($lang === 'bn' ? 'মাদকমুক্ত ফাউন্ডেশন—যুব উন্নয়ন, শিক্ষা, ক্রীড়া ও সামাজিক সচেতনতায় স্বেচ্ছাসেবী উদ্যোগ।' : 'Madokmukto Foundation — a voluntary initiative for youth development, education, sports and community awareness.') ?>">
 <meta name="theme-color" content="#102c26">
 <title><?= e($lang === 'bn' ? 'মাদকমুক্ত ফাউন্ডেশন | Madokmukto Foundation' : 'Madokmukto Foundation | Building a brighter future') ?></title>
 <link rel="preconnect" href="https://fonts.googleapis.com">
 <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
 <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
 <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<header class="site-header">
 <div class="container nav-wrap">
  <a class="brand" href="#home" aria-label="Madokmukto Foundation home"><span class="brand-mark">মু</span><span class="brand-name">মাদকমুক্ত <small>FOUNDATION · 2015</small></span></a>
  <button class="menu-toggle" type="button" aria-label="Toggle navigation" aria-expanded="false">☰</button>
  <nav class="main-nav" aria-label="Main navigation">
   <a href="#home"><?= e($t['nav_home']) ?></a><a href="#about"><?= e($t['nav_about']) ?></a><a href="#work"><?= e($t['nav_work']) ?></a><a href="#news"><?= e($lang === 'bn' ? 'সংবাদ' : 'News') ?></a><a href="#activities"><?= e($lang === 'bn' ? 'কার্যক্রম' : 'Activities') ?></a><a href="#gallery"><?= e($lang === 'bn' ? 'গ্যালারি' : 'Gallery') ?></a><a href="#pages"><?= e($lang === 'bn' ? 'আরও তথ্য' : 'More') ?></a><a href="#contact"><?= e($t['nav_contact']) ?></a>
   <a class="lang-switch" href="?lang=<?= $lang === 'bn' ? 'en' : 'bn' ?>"><?= $lang === 'bn' ? 'English' : 'বাংলা' ?></a>
  </nav>
 </div>
</header>
<main>
<section class="hero" id="home">
 <div class="hero-pattern"></div><div class="container hero-content">
  <span class="eyebrow"><?= e($t['hero_tag']) ?></span><p class="hero-org"><?= e($t['tag']) ?></p>
  <h1><?= $t['hero_title'] ?></h1><p class="hero-copy"><?= e($t['hero_text']) ?></p>
  <div class="hero-actions"><a class="btn btn-primary" href="#about"><?= e($t['learn']) ?> <span>↗</span></a><a class="btn btn-outline" href="#work"><?= e($t['activities_btn']) ?></a></div>
  <div class="hero-note"><span class="note-dot"></span><?= e($t['nonprofit']) ?></div>
 </div>
 <div class="hero-side" aria-label="Foundation focus areas">
  <div class="visual-glow"></div>
  <div class="visual-ring ring-a"></div><div class="visual-ring ring-b"></div>
  <div class="visual-core"><span class="core-mark">মু</span><span class="core-caption">MADOKMUKTO<br>FOUNDATION</span></div>
  <div class="visual-chip chip-top"><span class="chip-dot"></span><?= e($lang === 'bn' ? 'যুবসমাজের ইতিবাচক বিকাশ' : 'Positive youth development') ?></div>
  <div class="visual-chip chip-bottom"><span class="chip-dot"></span><?= e($lang === 'bn' ? 'শিক্ষা · ক্রীড়া · সচেতনতা' : 'Education · Sports · Awareness') ?></div>
  <span class="side-label">COMMUNITY · CARE · CHANGE</span>
 </div>
</section>
<section class="impact-strip" aria-label="<?= e($lang === 'bn' ? 'ফাউন্ডেশনের পরিচিতি' : 'Foundation at a glance') ?>">
 <div class="container impact-grid">
  <div class="impact-item"><span class="impact-symbol">✦</span><div><strong><?= e($lang === 'bn' ? '২০১৫ সাল থেকে' : 'Since 2015') ?></strong><small><?= e($lang === 'bn' ? 'সামাজিক উন্নয়নে অঙ্গীকার' : 'Committed to social development') ?></small></div></div>
  <div class="impact-item"><span class="impact-symbol">◎</span><div><strong><?= e($lang === 'bn' ? 'অরাজনৈতিক উদ্যোগ' : 'Non-political initiative') ?></strong><small><?= e($lang === 'bn' ? 'স্বেচ্ছাসেবী ও জনকল্যাণমূলক' : 'Volunteer-led for public good') ?></small></div></div>
  <div class="impact-item"><span class="impact-symbol">↗</span><div><strong><?= e($lang === 'bn' ? 'চারটি অগ্রাধিকার ক্ষেত্র' : 'Four focus areas') ?></strong><small><?= e($lang === 'bn' ? 'সচেতনতা · শিক্ষা · ক্রীড়া · সহায়তা' : 'Awareness · Education · Sports · Support') ?></small></div></div>
 </div>
</section>
<section class="about section" id="about"><div class="container about-grid">
 <div class="section-heading"><span class="kicker"><?= e($t['about_kicker']) ?></span><h2><?= e($t['about_title']) ?></h2><div class="heading-line"></div></div>
 <div class="about-copy"><p><?= e($t['about_text']) ?></p><div class="mission-card"><span class="mission-icon">◎</span><div><h3><?= e($t['mission_title']) ?></h3><p><?= e($t['mission_text']) ?></p></div></div></div>
</div></section>
<section class="work section" id="work"><div class="container"><div class="section-heading centered"><span class="kicker"><?= e($t['work_kicker']) ?></span><h2><?= e($t['work_title']) ?></h2></div>
 <div class="work-grid">
 <?php foreach ([['01','w1','w1d','◈'],['02','w2','w2d','⌘'],['03','w3','w3d','⚽'],['04','w4','w4d','♡']] as $item): ?>
 <article class="work-card"><div class="card-top"><span class="card-icon"><?= e($item[3]) ?></span><span class="card-number"><?= e($item[0]) ?></span></div><h3><?= e($t[$item[1]]) ?></h3><p><?= e($t[$item[2]]) ?></p></article>
 <?php endforeach; ?>
 </div></div></section>
<?php require __DIR__."/includes/public_sections.php"; ?>
<section class="callout"><div class="container callout-inner"><div><span class="kicker light"><?= e($t['nonprofit']) ?></span><h2><?= e($t['join_title']) ?></h2><p><?= e($t['join_text']) ?></p></div><a class="btn btn-light" href="#contact"><?= e($t['nav_contact']) ?> <span>↗</span></a></div></section>
<section class="contact section" id="contact"><div class="container contact-grid"><div class="section-heading"><span class="kicker"><?= e($t['nav_contact']) ?></span><h2><?= e($t['contact_title']) ?></h2><p class="contact-intro"><?= e($t['tag']) ?></p></div>
 <div class="contact-details"><div class="contact-item"><span class="contact-icon">⌖</span><div><small><?= e($t['address_label']) ?></small><p><?= e($t['address']) ?></p></div></div><div class="contact-item"><span class="contact-icon">@</span><div><small><?= e($t['email_label']) ?></small><p><a href="mailto:info@madokmuktofoundation.com">info@madokmuktofoundation.com</a></p></div></div><div class="contact-item"><span class="contact-icon">↗</span><div><small>Website</small><p><a href="https://madokmuktofoundation.com">madokmuktofoundation.com</a></p></div></div></div>
</div></section>
</main>
<footer class="site-footer"><div class="container footer-inner"><a class="footer-brand" href="#home">মাদকমুক্ত ফাউন্ডেশন</a><p><?= e($t['footer']) ?></p></div></footer>
<script src="assets/js/main.js"></script>
</body></html>