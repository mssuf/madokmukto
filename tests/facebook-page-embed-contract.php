<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$embed = file_get_contents($root . '/includes/facebook-page-embed.php');
$home = file_get_contents($root . '/index.php');
$founder = file_get_contents($root . '/founder/founder.php');
$styles = file_get_contents($root . '/assets/css/ui-modernization.css');
$baseStyles = file_get_contents($root . '/assets/css/style.css');

function facebook_embed_assert($condition, $message)
{
    if (!$condition) {
        fwrite(STDERR, 'FAIL: ' . $message . PHP_EOL);
        exit(1);
    }
}

facebook_embed_assert(strpos($embed, 'https://www.facebook.com/masufoundation') !== false, 'Meta Page Plugin targets the supplied Foundation page URL');
facebook_embed_assert(strpos($embed, 'plugins/page.php') === false && strpos($embed, '<iframe') === false, 'third-party Facebook Page Plugin iframe is disabled');
facebook_embed_assert(strpos($embed, 'target="_blank" rel="noopener noreferrer"') !== false, 'direct Page link opens safely in a new tab');
facebook_embed_assert(strpos($embed, 'mf-facebook-page-info') !== false, 'a visible Foundation Page identity and direct-link fallback are rendered');
facebook_embed_assert(strpos($home, "includes/facebook-page-embed.php") !== false && strpos($home, 'madokmukto_render_facebook_page_embed($lang === \'bn\')') !== false, 'homepage includes and renders the shared Facebook Page link section');
facebook_embed_assert(strpos($founder, "includes/facebook-page-embed.php") !== false && strpos($founder, 'madokmukto_render_facebook_page_embed($bn)') !== false, 'canonical Founder profile includes and renders the shared Facebook Page link section');
facebook_embed_assert(strpos($home, '<footer class="site-footer">') !== false, 'homepage renders a semantic footer');
facebook_embed_assert(strpos($founder, '<footer class="site-footer">') !== false, 'Founder profile renders a semantic footer');
facebook_embed_assert(strpos($home, 'madokmukto_render_facebook_page_embed') < strpos($home, '<footer class="site-footer">'), 'homepage footer follows the Facebook section');
facebook_embed_assert(strpos($founder, 'madokmukto_render_facebook_page_embed') < strpos($founder, '<footer class="site-footer">'), 'Founder footer follows the Facebook section');
facebook_embed_assert(strpos($styles, '.site-footer{background:linear-gradient(125deg,#09271f,#103b30);border-top:4px solid #b8d978}') !== false, 'original dark-green footer background and lime top border are preserved');
facebook_embed_assert(strpos($styles, '.footer-main{gap:clamp(22px,4vw,55px)}') !== false, 'original footer column spacing is preserved');
facebook_embed_assert(strpos($baseStyles, '.footer-main{display:grid;grid-template-columns:1.3fr .7fr 1fr;gap:60px;padding:16px 0 34px}') !== false, 'original three-column footer layout is preserved');
facebook_embed_assert(strpos($baseStyles, '.footer-main{grid-template-columns:1fr 1fr;gap:28px}') !== false && strpos($baseStyles, '.footer-main{grid-template-columns:1fr;gap:24px}') !== false, 'original tablet and mobile footer layouts are preserved');
facebook_embed_assert(strpos($styles, 'footer.site-footer{') === false && strpos($styles, 'footer.site-footer .footer-main{') === false, 'no forced footer overrides disrupt the original layout');
facebook_embed_assert(strpos($embed, 'target="_blank" rel="noopener noreferrer"') !== false && strpos($embed, 'facebook.com/masufoundation') !== false, 'Facebook Page remains available through a safe direct link');
facebook_embed_assert(strpos($baseStyles, '@media(max-width:650px)') !== false && strpos($baseStyles, '.footer-inner{align-items:flex-start;flex-direction:column') !== false, 'original mobile footer stacking rule is preserved');

// Exercise the shared renderer with both expected booleans and a legacy null value.
require_once $root . '/includes/facebook-page-embed.php';
foreach ([true, false, null, 'bn', 'en'] as $languageValue) {
    ob_start();
    madokmukto_render_facebook_page_embed($languageValue);
    $renderedFacebook = ob_get_clean();
    facebook_embed_assert(strpos($renderedFacebook, 'mf-facebook-section') !== false, 'shared Facebook renderer handles legacy language values without a fatal type error');
    facebook_embed_assert(strpos($renderedFacebook, 'facebook.com/masufoundation') !== false, 'shared Facebook renderer retains the Foundation Page link');
}

echo "PASS: homepage and Founder footer plus lightweight Facebook Page link contracts." . PHP_EOL;
