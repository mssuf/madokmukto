<?php
declare(strict_types=1);

/**
 * Shared responsive Meta Page Plugin for the Foundation's public pages.
 * The Facebook Page must be public and eligible for Meta's Page Plugin.
 */
if (!function_exists('madokmukto_render_facebook_page_embed')) {
    function madokmukto_render_facebook_page_embed(bool $isBangla): void
    {
        $title = $isBangla ? 'ফেসবুকে মাদকমুক্ত ফাউন্ডেশন' : 'Madokmukto Foundation on Facebook';
        $heading = $isBangla ? 'ফেসবুকে আমাদের সঙ্গে যুক্ত থাকুন' : 'Connect with us on Facebook';
        $description = $isBangla
            ? 'ফাউন্ডেশনের প্রকাশ্য Facebook পেজের আপডেট ও কার্যক্রম এখানে দেখুন।'
            : 'See public updates and activities from the Foundation’s Facebook Page.';
        $fallback = $isBangla ? 'Facebook পেজে সরাসরি দেখুন' : 'Open the Facebook Page';
        $pageUrl = 'https://www.facebook.com/masufoundation';
        $pluginUrl = 'https://www.facebook.com/plugins/page.php?href=' . rawurlencode($pageUrl)
            . '&tabs=timeline&width=500&height=540&small_header=false&adapt_container_width=true&hide_cover=false&show_facepile=true';
        ?>
        <section class="mf-facebook-section" aria-labelledby="mf-facebook-title">
            <div class="mf-facebook-container">
                <div class="mf-facebook-heading">
                    <span class="mf-facebook-kicker">MADOKMUKTO FOUNDATION · FACEBOOK</span>
                    <h2 id="mf-facebook-title"><?= htmlspecialchars($heading, ENT_QUOTES, 'UTF-8') ?></h2>
                    <p><?= htmlspecialchars($description, ENT_QUOTES, 'UTF-8') ?></p>
                </div>
                <div class="mf-facebook-card">
                    <div class="mf-facebook-page-info">
                        <span class="mf-facebook-mark" aria-hidden="true">f</span>
                        <div>
                            <strong>Madokmukto Foundation</strong>
                            <span>facebook.com/masufoundation</span>
                        </div>
                        <a class="mf-facebook-open" href="<?= htmlspecialchars($pageUrl, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer"><?= htmlspecialchars($fallback, ENT_QUOTES, 'UTF-8') ?> ↗</a>
                    </div>
                    <div class="mf-facebook-frame">
                        <iframe
                            title="<?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?>"
                            src="<?= htmlspecialchars($pluginUrl, ENT_QUOTES, 'UTF-8') ?>"
                            width="500"
                            height="540"
                            loading="lazy"
                            scrolling="no"
                            referrerpolicy="strict-origin-when-cross-origin"
                            allow="encrypted-media; picture-in-picture; web-share"
                            allowfullscreen="true"></iframe>
                    </div>
                </div>
            </div>
        </section>
        <?php
    }
}
