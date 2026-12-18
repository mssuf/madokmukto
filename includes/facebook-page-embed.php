<?php
declare(strict_types=1);

/**
 * Lightweight Facebook Page link for public pages.
 * The third-party Page Plugin iframe is intentionally disabled so the
 * homepage does not depend on Facebook availability, cookies or embed policy.
 */
if (!function_exists('madokmukto_render_facebook_page_embed')) {
    /**
     * Render the Foundation's direct Facebook Page link.
     *
     * Keep the argument intentionally untyped: this shared include is used by
     * legacy public entry points and must not turn an unexpected language
     * value into a fatal TypeError during homepage rendering.
     */
    function madokmukto_render_facebook_page_embed($isBangla)
    {
        $isBangla = ($isBangla === true || $isBangla === 'bn' || $isBangla === 1 || $isBangla === '1');
        $heading = $isBangla ? 'ফেসবুকে আমাদের সঙ্গে যুক্ত থাকুন' : 'Connect with us on Facebook';
        $description = $isBangla
            ? 'ফাউন্ডেশনের প্রকাশ্য Facebook পেজে আমাদের আপডেট ও কার্যক্রম দেখুন।'
            : 'Visit the Foundation’s public Facebook Page for updates and activities.';
        $fallback = $isBangla ? 'Facebook পেজে সরাসরি দেখুন' : 'Visit our Facebook Page';
        $pageUrl = 'https://www.facebook.com/masufoundation';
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
                </div>
            </div>
        </section>
        <?php
    }
}
