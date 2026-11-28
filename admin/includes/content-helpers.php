<?php

require_once __DIR__ . '/../../includes/site-content.php';

function contentEscape($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function contentInputClass(): string
{
    return 'w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none transition focus:border-slate-900 focus:ring-2 focus:ring-slate-900/10';
}

function saveSiteContent(PDO $pdo, array $pairs, bool $useTransaction = true): void
{
    global $siteContent;

    $ownTransaction = $useTransaction && !$pdo->inTransaction();

    if ($ownTransaction) {
        $pdo->beginTransaction();
    }

    try {
        $stmt = $pdo->prepare(
            'INSERT INTO site_homepage_content (content_key, content_value)
             VALUES (:content_key, :content_value)
             ON DUPLICATE KEY UPDATE content_value = VALUES(content_value)'
        );

        $applied = [];

        foreach ($pairs as $key => $value) {
            $key = (string) $key;
            $value = is_string($value) ? trim($value) : (string) $value;

            $stmt->execute([
                'content_key' => $key,
                'content_value' => $value,
            ]);

            $applied[$key] = $value;
        }

        if ($ownTransaction) {
            $pdo->commit();
        }

        foreach ($applied as $key => $value) {
            $siteContent[$key] = $value;
        }
    } catch (PDOException $exception) {
        if ($ownTransaction && $pdo->inTransaction()) {
            $pdo->rollBack();
        }

        throw $exception;
    }
}

function contentFormValue(array $form, string $key): string
{
    $value = $form[$key] ?? '';

    return is_string($value) ? $value : '';
}

function contentOptionalPhone(string $phone): bool
{
    if ($phone === '') {
        return true;
    }

    return (bool) preg_match('/^[0-9+\-\s()]{3,40}$/', $phone);
}

function contentPostedRepeatRows(array $posted, string $firstKey, string $secondKey): array
{
    $first = $posted[$firstKey] ?? [];
    $second = $posted[$secondKey] ?? [];

    if (!is_array($first)) {
        $first = [];
    }

    if (!is_array($second)) {
        $second = [];
    }

    $count = max(count($first), count($second));
    $rows = [];

    for ($i = 0; $i < $count; $i++) {
        $left = isset($first[$i]) && is_string($first[$i]) ? trim($first[$i]) : '';
        $right = isset($second[$i]) && is_string($second[$i]) ? trim($second[$i]) : '';
        $rows[] = [$left, $right];
    }

    return $rows;
}

function contentPostExceededLimit(): bool
{
    return $_SERVER['REQUEST_METHOD'] === 'POST'
        && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0
        && $_POST === []
        && $_FILES === [];
}

function contentSocialNetworkCatalog(): array
{
    return [
        'instagram' => 'اینستاگرام',
        'telegram' => 'تلگرام',
        'whatsapp' => 'واتساپ',
        'x' => 'ایکس',
        'linkedin' => 'لینکدین',
        'youtube' => 'یوتیوب',
        'aparat' => 'آپارات',
        'facebook' => 'فیسبوک',
        'eitaa' => 'ایتا',
        'bale' => 'بله',
        'rubika' => 'روبیکا',
        'other' => 'سایر',
    ];
}

function contentSocialNetworkKey(string $label): string
{
    $label = trim($label);

    if ($label === '') {
        return '';
    }

    foreach (contentSocialNetworkCatalog() as $key => $name) {
        if ($key !== 'other' && $name === $label) {
            return $key;
        }
    }

    return 'other';
}

function contentPostedSocialItems(array $posted): array
{
    $networks = $posted['social_network'] ?? [];
    $urls = $posted['social_url'] ?? [];
    $labels = $posted['social_label'] ?? [];

    if (!is_array($networks)) {
        $networks = [];
    }

    if (!is_array($urls)) {
        $urls = [];
    }

    if (!is_array($labels)) {
        $labels = [];
    }

    $catalog = contentSocialNetworkCatalog();
    $count = max(count($networks), count($urls), count($labels));
    $items = [];

    for ($i = 0; $i < $count; $i++) {
        $network = isset($networks[$i]) && is_string($networks[$i]) ? trim($networks[$i]) : '';
        $url = isset($urls[$i]) && is_string($urls[$i]) ? trim($urls[$i]) : '';
        $customLabel = isset($labels[$i]) && is_string($labels[$i]) ? trim($labels[$i]) : '';

        if ($network !== '' && $network !== 'other' && isset($catalog[$network])) {
            $label = $catalog[$network];
        } else {
            $label = $customLabel;
            if ($network === '' && $label !== '') {
                $network = contentSocialNetworkKey($label);
            } elseif ($label !== '') {
                $network = 'other';
            }
        }

        $items[] = [
            'network' => $network,
            'label' => $label,
            'url' => $url,
        ];
    }

    return $items;
}

function postedContentValue(array $posted, string $key): string
{
    $value = $posted[$key] ?? '';

    return is_string($value) ? trim($value) : '';
}

function contentOptionalUrl(string $url): bool
{
    if ($url === '') {
        return true;
    }

    return (bool) preg_match('~^(https?://|/|#)~i', $url);
}

function contentSiteUploadDirectory(): string
{
    return dirname(__DIR__, 2) . '/uploads/site';
}

function deleteManagedSiteFile(?string $url): void
{
    $url = trim((string) $url);
    $prefix = '/shop-project/uploads/site/';

    if ($url === '' || !str_starts_with($url, $prefix)) {
        return;
    }

    $fileName = basename($url);

    if (!preg_match('/^[A-Za-z0-9._-]+$/', $fileName)) {
        return;
    }

    $path = contentSiteUploadDirectory() . DIRECTORY_SEPARATOR . $fileName;

    if (is_file($path)) {
        @unlink($path);
    }
}

function processSiteLogoUpload(array $file, array &$errors, string $filePrefix): ?string
{
    $uploadError = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);

    if ($uploadError === UPLOAD_ERR_NO_FILE || trim((string) ($file['name'] ?? '')) === '') {
        return null;
    }

    $uploadErrors = [
        UPLOAD_ERR_INI_SIZE => 'حجم لوگو از محدودیت سرور بیشتر است.',
        UPLOAD_ERR_FORM_SIZE => 'حجم لوگو از محدودیت فرم بیشتر است.',
        UPLOAD_ERR_PARTIAL => 'آپلود لوگو ناقص انجام شد.',
        UPLOAD_ERR_NO_TMP_DIR => 'پوشه موقت آپلود در دسترس نیست.',
        UPLOAD_ERR_CANT_WRITE => 'نوشتن فایل لوگو روی دیسک انجام نشد.',
        UPLOAD_ERR_EXTENSION => 'یک افزونه PHP مانع آپلود لوگو شد.',
    ];

    if ($uploadError !== UPLOAD_ERR_OK) {
        $errors[] = $uploadErrors[$uploadError] ?? 'آپلود لوگو انجام نشد.';
        return null;
    }

    if (($file['size'] ?? 0) > 2 * 1024 * 1024) {
        $errors[] = 'حجم لوگو نباید بیشتر از ۲ مگابایت باشد.';
        return null;
    }

    $tmpName = (string) ($file['tmp_name'] ?? '');

    if ($tmpName === '' || !is_file($tmpName) || !is_uploaded_file($tmpName)) {
        $errors[] = 'فایل لوگو نامعتبر است.';
        return null;
    }

    $mime = '';

    if (class_exists('finfo')) {
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = (string) $finfo->file($tmpName);
    }

    $allowedMimes = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
    ];

    $imageInfo = @getimagesize($tmpName);
    $allowedTypes = [
        IMAGETYPE_JPEG => 'jpg',
        IMAGETYPE_PNG => 'png',
        IMAGETYPE_GIF => 'gif',
    ];

    if (defined('IMAGETYPE_WEBP')) {
        $allowedTypes[IMAGETYPE_WEBP] = 'webp';
    }

    $extension = $allowedMimes[$mime] ?? null;

    if ($extension === null && $imageInfo && isset($allowedTypes[$imageInfo[2]])) {
        $extension = $allowedTypes[$imageInfo[2]];
    }

    if ($extension === null) {
        $errors[] = 'فرمت لوگو باید JPG، PNG یا WEBP باشد.';
        return null;
    }

    $directory = contentSiteUploadDirectory();

    if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
        $errors[] = 'ساخت پوشه ذخیره لوگو انجام نشد.';
        return null;
    }

    if (!is_writable($directory)) {
        $errors[] = 'پوشه ذخیره لوگو قابل نوشتن نیست.';
        return null;
    }

    $fileName = $filePrefix . '-' . bin2hex(random_bytes(12)) . '.' . $extension;
    $savedPath = $directory . DIRECTORY_SEPARATOR . $fileName;

    if (!move_uploaded_file($tmpName, $savedPath)) {
        $errors[] = 'ذخیره فایل لوگو انجام نشد.';
        return null;
    }

    return '/shop-project/uploads/site/' . $fileName;
}

function handleSiteLogoUpload(
    PDO $pdo,
    array $file,
    array &$errors,
    string $contentKey,
    string $filePrefix
): ?string {
    $logoUrl = processSiteLogoUpload($file, $errors, $filePrefix);

    if ($logoUrl === null) {
        return null;
    }

    $oldUrl = siteContentRaw($contentKey);

    try {
        saveSiteContent($pdo, [$contentKey => $logoUrl]);
    } catch (PDOException $exception) {
        deleteManagedSiteFile($logoUrl);
        $errors[] = 'لوگو بارگذاری شد اما ذخیره اطلاعات آن انجام نشد.';
        return null;
    }

    if ($oldUrl !== '' && $oldUrl !== $logoUrl) {
        deleteManagedSiteFile($oldUrl);
    }

    return $logoUrl;
}

function handleBrandLogoUpload(PDO $pdo, array $file, array &$errors): ?string
{
    return handleSiteLogoUpload($pdo, $file, $errors, 'brand_logo_url', 'brand-logo');
}

function deleteSiteLogo(PDO $pdo, string $contentKey): void
{
    $oldUrl = siteContentRaw($contentKey);
    saveSiteContent($pdo, [$contentKey => '']);
    deleteManagedSiteFile($oldUrl);
}
