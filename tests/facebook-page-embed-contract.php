<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$embed = file_get_contents($root . '/includes/facebook-page-embed.php');
$home = file_get_contents($root . '/index.php');
$founder = file_get_contents($root . '/founder/founder.php');
$styles = file_get_contents($root . '/assets/css/ui-modernization.css');

function facebook_embed_assert($condition, $message)
{
    if (!$condition) {
        fwrite(STDERR, 'FAIL: ' . $message . PHP_EOL);
        exit(1);
    }
}

facebook_embed_assert(strpos($embed, 'https://www.facebook.com/masufoundation') !== false, 'Meta Page Plugin targets the supplied Foundation page URL');
facebook_embed_assert(strpos($embed, 'plugins/page.php') !== false && strpos($embed, 'tabs=timeline') !== false, 'embedded Page Plugin requests the public timeline');
facebook_embed_assert(strpos($embed, 'rawurlencode($pageUrl)') !== false, 'Page URL is safely encoded into the plugin URL');
facebook_embed_assert(strpos($embed, 'loading="lazy"') !== false, 'iframe uses lazy loading');
facebook_embed_assert(strpos($embed, 'width="500"') !== false && strpos($embed, 'height="540"') !== false, 'iframe uses supported Page Plugin dimensions');
facebook_embed_assert(strpos($embed, 'referrerpolicy="strict-origin-when-cross-origin"') !== false, 'iframe has a restrictive referrer policy');
facebook_embed_assert(strpos($embed, 'target="_blank" rel="noopener noreferrer"') !== false, 'direct Page link opens safely in a new tab');
facebook_embed_assert(strpos($embed, 'mf-facebook-page-info') !== false, 'a visible Foundation Page identity and direct-link fallback are rendered');
facebook_embed_assert(strpos($home, "includes/facebook-page-embed.php") !== false && strpos($home, 'madokmukto_render_facebook_page_embed($lang === \'bn\')') !== false, 'homepage includes and renders the shared Facebook embed');
facebook_embed_assert(strpos($founder, "includes/facebook-page-embed.php") !== false && strpos($founder, 'madokmukto_render_facebook_page_embed($bn)') !== false, 'canonical Founder profile includes and renders the shared Facebook embed');
facebook_embed_assert(strpos($home, '<footer class="site-footer">') !== false, 'homepage renders a semantic footer');
facebook_embed_assert(strpos($founder, '<footer class="site-footer">') !== false, 'Founder profile renders a semantic footer');
facebook_embed_assert(strpos($home, 'madokmukto_render_facebook_page_embed') < strpos($home, '<footer class="site-footer">'), 'homepage footer follows the Facebook section');
facebook_embed_assert(strpos($founder, 'madokmukto_render_facebook_page_embed') < strpos($founder, '<footer class="site-footer">'), 'Founder footer follows the Facebook section');
facebook_embed_assert(strpos($styles, 'footer.site-footer{') !== false && strpos($styles, 'visibility:visible!important') !== false, 'footer has explicit visible layout rules');
facebook_embed_assert(strpos($styles, '.mf-facebook-frame iframe{display:block;width:100%') !== false, 'Facebook iframe is fluid and responsive');
facebook_embed_assert(strpos($styles, '@media(max-width:480px)') !== false, 'mobile footer layout is explicitly covered');

echo "PASS: homepage and Founder footer plus responsive Facebook Page embed contracts." . PHP_EOL;
