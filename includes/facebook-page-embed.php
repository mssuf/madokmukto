<?php
declare(strict_types=1);

/**
 * Shared, responsive Meta Facebook Page Plugin for the Foundation's public pages.
 * The embedded Page must be public and eligible for Meta's Page Plugin.
 */
if (!function_exists('madokmukto_render_facebook_page_embed')) {
    function madokmukto_render_facebook_page_embed(bool $isBangla): void
    {
        $title = $isBangla ? 'ফেসবুকে মাদকমুক্ত ফাউন্ডেশন' : 'Madokmukto Foundation on Facebook';
        $heading = $isBangla ? 'ফেসবুকে আমাদের সঙ্গে যুক্ত থাকুন' : 'Connect with us on Facebook';
        $description = $isBangla
            ? 'ফাউন্ডেশনের প্রকাশ্য Facebook পেজের আপডেট ও কার্যক্রম এখানে দেখুন।'
            : 'See public updates and activities from the Foundation’s Facebook Page.';
        $fallback = $isBangla ? 'Facebook পেজে যান' : 'Visit our Facebook Page';
        ?>
        <section class="mf-facebook-section" aria-labelledby="mf-facebook-title">
            <div class="mf-facebook-container">
                <div class="mf-facebook-heading">
                    <span class="mf-facebook-kicker">MADOKMUKTO FOUNDATION · FACEBOOK</span>
                    <h2 id="mf-facebook-title"><?= htmlspecialchars($heading, ENT_QUOTES, 'UTF-8') ?></h2>
                    <p><?= htmlspecialchars($description, ENT_QUOTES, 'UTF-8') ?></p>
                </div>
                <div class="mf-facebook-frame">
                    <iframe
                        title="<?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?>"
                        src="https://www.facebook.com/plugins/page.php?href=https%3A%2F%2Fwww.facebook.com%2Fmasufoundation&amp;tabs=timeline&amp;width=500&amp;height=650&amp;small_header=false&amp;adapt_container_width=true&amp;hide_cover=false&amp;show_facepile=true"
                        width="500"
                        height="650"
                        style="border:0;overflow:hidden;width:100%;max-width:500px"
                        scrolling="no"
                        loading="lazy"
                        referrerpolicy="strict-origin-when-cross-origin"
                        allow="encrypted-media; picture-in-picture; web-share"
                        allowfullscreen="true"></iframe>
                </div>
                <p class="mf-facebook-fallback"><a href="https://www.facebook.com/masufoundation" target="_blank" rel="noopener noreferrer"><?= htmlspecialchars($fallback, ENT_QUOTES, 'UTF-8') ?> ↗</a></p>
            </div>
        </section>
        <style>
        .mf-facebook-section{padding:clamp(48px,6vw,76px) 0;background:#f4f8f2}
        .mf-facebook-container{width:min(1160px,calc(100% - 40px));margin:0 auto}
        .mf-facebook-heading{max-width:720px;margin:0 auto 25px;text-align:center}
        .mf-facebook-kicker{font:800 11px/1.5 Manrope,sans-serif;letter-spacing:.12em;color:#387052}
        .mf-facebook-heading h2{margin:9px 0;color:#173e31;font-size:clamp(25px,3vw,34px);line-height:1.35}
        .mf-facebook-heading p{margin:0;color:#66796e;line-height:1.8}
        .mf-facebook-frame{display:flex;justify-content:center;max-width:540px;margin:0 auto;padding:14px;background:#fff;border:1px solid #e0e9df;border-radius:18px;box-shadow:0 12px 35px rgba(16,59,49,.07);overflow:hidden}
        .mf-facebook-frame iframe{display:block;max-width:100%;border:0;border-radius:10px}
        .mf-facebook-fallback{text-align:center;margin:16px 0 0}
        .mf-facebook-fallback a{color:#246443;font-weight:800;text-decoration:none}
        .mf-facebook-fallback a:hover{text-decoration:underline}
        @media(max-width:520px){.mf-facebook-container{width:calc(100% - 28px)}.mf-facebook-frame{padding:7px;border-radius:13px}}
        </style>
        <?php
    }
}
