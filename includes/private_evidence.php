<?php
declare(strict_types=1);

/**
 * Private evidence storage. Files are placed one directory above the application
 * root and requests fail closed if that location resolves inside DOCUMENT_ROOT.
 */
function evidence_storage_directory(): string
{
    $parent = realpath(dirname(__DIR__, 2));
    if ($parent === false) {
        throw new RuntimeException('Private evidence storage path is unavailable.');
    }
    $documentRoot = isset($_SERVER['DOCUMENT_ROOT']) ? realpath((string) $_SERVER['DOCUMENT_ROOT']) : false;
    if ($documentRoot !== false) {
        $doc = rtrim(str_replace('\\\\', '/', $documentRoot), '/') . '/';
        $candidate = rtrim(str_replace('\\\\', '/', $parent), '/') . '/';
        if (strpos($candidate, $doc) === 0 || rtrim($candidate, '/') === rtrim($doc, '/')) {
            throw new RuntimeException('Private evidence storage must be outside the public document root.');
        }
    }
    $directory = $parent . DIRECTORY_SEPARATOR . 'madokmukto-private' . DIRECTORY_SEPARATOR . 'evidence';
    if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) {
        throw new RuntimeException('Private evidence storage could not be created.');
    }
    @chmod(dirname($directory), 0700);
    @chmod($directory, 0700);
    $real = realpath($directory);
    if ($real === false || ($documentRoot !== false && strpos(
        rtrim(str_replace('\\\\', '/', $real), '/') . '/',
        rtrim(str_replace('\\\\', '/', $documentRoot), '/') . '/'
    ) === 0)) {
        throw new RuntimeException('Private evidence storage location failed its safety check.');
    }
    return $real;
}

function evidence_accept_upload(array $file): array
{
    if (!isset($file['error']) || (int) $file['error'] !== UPLOAD_ERR_OK) {
        throw new InvalidArgumentException('ফাইল আপলোড সম্পন্ন হয়নি। আবার চেষ্টা করুন।');
    }
    if (!isset($file['tmp_name'], $file['size']) || !is_uploaded_file((string) $file['tmp_name'])) {
        throw new InvalidArgumentException('আপলোড করা ফাইল যাচাই করা যায়নি।');
    }
    $size = (int) $file['size'];
    if ($size < 1 || $size > 5 * 1024 * 1024) {
        throw new InvalidArgumentException('ফাইলের আকার ৫ MB-এর মধ্যে হতে হবে।');
    }
    if (!class_exists('finfo')) {
        throw new RuntimeException('সার্ভারে MIME যাচাইয়ের সুবিধা সক্রিয় নেই।');
    }
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = (string) $finfo->file((string) $file['tmp_name']);
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'application/pdf' => 'pdf',
    ];
    if (!isset($allowed[$mime])) {
        throw new InvalidArgumentException('শুধু JPG, PNG, WebP অথবা PDF ফাইল গ্রহণ করা হবে।');
    }
    if (strpos($mime, 'image/') === 0) {
        $image = @getimagesize((string) $file['tmp_name']);
        if (!$image || !isset($image['mime']) || $image['mime'] !== $mime) {
            throw new InvalidArgumentException('ছবির ফাইলটি সঠিক বা বৈধ নয়।');
        }
    } else {
        $handle = fopen((string) $file['tmp_name'], 'rb');
        $signature = $handle ? fread($handle, 5) : '';
        if ($handle) fclose($handle);
        if ($signature !== '%PDF-') {
            throw new InvalidArgumentException('PDF ফাইলের গঠন যাচাই করা যায়নি।');
        }
    }
    $original = basename(str_replace('\\\\', '/', (string) ($file['name'] ?? 'evidence')));
    $original = preg_replace('/[^A-Za-z0-9._ -]/', '_', $original);
    $original = substr((string) $original, 0, 180);
    if ($original === '' || $original === '.' || $original === '..') $original = 'evidence.' . $allowed[$mime];
    return [
        'mime' => $mime,
        'extension' => $allowed[$mime],
        'size' => $size,
        'original_name' => $original,
        'sha256' => hash_file('sha256', (string) $file['tmp_name']),
    ];
}
