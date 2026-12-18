<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$embed = file_get_contents($root . '/includes/facebook-page-embed.php');
$home = file_get_contents($root . '/index.php');
$founder = file_get_contents($root . '/founder/founder.php');

function facebook_embed_assert($condition, $message)
{
    if (!$condition) {
        fwrite(STDERR, 'FAIL: ' . $message . PHP_EOL);
        exit(1);
    }
}

facebook_embed_assert(strpos($embed, 'facebook.com%2Fmasufoundation') !== false, 'Meta Page Plugin targets the supplied Foundation page handle');
facebook_embed_assert(strpos($embed, 'tabs=timeline') !== false, 'embedded Page displays the public timeline');
facebook_embed_assert(strpos($embed, 'loading="lazy"') !== false, 'iframe uses lazy loading');
facebook_embed_assert(strpos($embed, 'max-width:500px') !== false, 'embed respects Meta plugin maximum width');
facebook_embed_assert(strpos($embed, 'referrerpolicy="strict-origin-when-cross-origin"') !== false, 'iframe has a restrictive referrer policy');
facebook_embed_assert(strpos($embed, 'target="_blank" rel="noopener noreferrer"') !== false, 'fallback link opens safely in a new tab');
facebook_embed_assert(strpos($home, "includes/facebook-page-embed.php") !== false && strpos($home, 'madokmukto_render_facebook_page_embed($lang === \'bn\')') !== false, 'homepage includes and renders the shared Facebook embed');
facebook_embed_assert(strpos($founder, "includes/facebook-page-embed.php") !== false && strpos($founder, 'madokmukto_render_facebook_page_embed($bn)') !== false, 'canonical Founder profile includes and renders the shared Facebook embed');

echo "PASS: responsive Facebook Page Plugin is shared by the homepage and canonical Founder profile." . PHP_EOL;
