<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/media_gallery.php';

function media_assert(bool $condition, string $message)
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

media_assert(madokmukto_media_text_length('বাংলা') === 5, 'UTF-8 Bengali length must count characters.');
media_assert(madokmukto_media_text_length(str_repeat('ক', 255)) === 255, '255 Bengali characters must be accepted.');
media_assert(madokmukto_media_text_length(str_repeat('ক', 256)) === 256, '256 Bengali characters must be counted correctly.');

$tmp = tempnam(sys_get_temp_dir(), 'media-gallery-');
if ($tmp === false) {
    throw new RuntimeException('Could not create temporary image fixture.');
}
try {
    // A tiny, valid 1x1 PNG fixture.
    $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jK6sAAAAASUVORK5CYII=', true);
    if ($png === false || file_put_contents($tmp, $png) === false) {
        throw new RuntimeException('Could not write PNG fixture.');
    }
    $extension = madokmukto_media_validate_image($tmp, 'image/png', strlen($png));
    media_assert($extension === 'png', 'Valid PNG should return canonical extension.');

    // getimagesize() reads PNG IHDR dimensions without decoding image pixels.
    $widePng = substr_replace($png, pack('N', 8001), 16, 4);
    file_put_contents($tmp, $widePng);
    $rejected = false;
    try {
        madokmukto_media_validate_image($tmp, 'image/png', strlen($widePng));
    } catch (InvalidArgumentException $error) {
        $rejected = true;
    }
    media_assert($rejected, 'Image width above 8000 pixels must be rejected.');

    $pixelLimitPng = substr_replace($png, pack('N', 5000), 16, 4);
    $pixelLimitPng = substr_replace($pixelLimitPng, pack('N', 5000), 20, 4);
    file_put_contents($tmp, $pixelLimitPng);
    $rejected = false;
    try {
        madokmukto_media_validate_image($tmp, 'image/png', strlen($pixelLimitPng));
    } catch (InvalidArgumentException $error) {
        $rejected = true;
    }
    media_assert($rejected, 'Image above 20 megapixels must be rejected.');

    file_put_contents($tmp, $png);
    $rejected = false;
    try {
        madokmukto_media_validate_image($tmp, 'image/jpeg', strlen($png));
    } catch (InvalidArgumentException $error) {
        $rejected = true;
    }
    media_assert($rejected, 'MIME/header mismatch must be rejected.');

    $rejected = false;
    try {
        madokmukto_media_validate_image($tmp, 'image/png', 5 * 1024 * 1024 + 1);
    } catch (InvalidArgumentException $error) {
        $rejected = true;
    }
    media_assert($rejected, 'Oversize upload must be rejected.');

    media_assert(madokmukto_media_upload_error_message(UPLOAD_ERR_NO_FILE) !== '', 'Missing file error must be explained.');
    media_assert(madokmukto_media_upload_error_message(UPLOAD_ERR_OK) === '', 'Successful upload must not have an error message.');
} finally {
    if (is_file($tmp)) {
        unlink($tmp);
    }
}

echo "PASS: Media Gallery UTF-8 validation, image MIME/header consistency, size and upload-error contracts.\\n";
