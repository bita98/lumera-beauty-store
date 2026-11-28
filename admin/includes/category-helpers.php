<?php

require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/product-helpers.php';

function ensureCategoryImageColumn(PDO $pdo): void
{
    static $ready = false;

    if ($ready) {
        return;
    }

    $statement = $pdo->query("SHOW COLUMNS FROM `categories` LIKE 'image'");

    if (!$statement || !$statement->fetch(PDO::FETCH_ASSOC)) {
        $pdo->exec(
            'ALTER TABLE `categories`
             ADD COLUMN `image` VARCHAR(255) NULL DEFAULT NULL
             AFTER `slug`'
        );
    }

    $ready = true;
}

function categoryUploadDir(): string
{
    return dirname(__DIR__, 2) . '/uploads/categories';
}

function deleteCategoryImage(?string $filename): void
{
    if (!$filename) {
        return;
    }

    $path = categoryUploadDir() . '/' . basename($filename);

    if (is_file($path)) {
        unlink($path);
    }
}

function handleCategoryImageUpload(array $file, array &$errors, bool $required = false): ?string
{
    $uploadError = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);

    if ($uploadError === UPLOAD_ERR_NO_FILE) {
        if ($required) {
            $errors[] = 'تصویر دسته‌بندی الزامی است.';
        }

        return null;
    }

    if ($uploadError !== UPLOAD_ERR_OK) {
        $errors[] = 'آپلود تصویر با خطا مواجه شد.';
        return null;
    }

    $tmpName = (string) ($file['tmp_name'] ?? '');
    $originalName = (string) ($file['name'] ?? 'image');

    return persistImageFileInDirectory(
        categoryUploadDir(),
        $tmpName,
        $originalName,
        $errors,
        true
    );
}

/**
 * @return array{image: ?string, previous: ?string, uploaded: ?string}
 */
function resolveCategoryImageStateAfterPost(
    ?string $currentImage,
    array $post,
    array $file,
    array &$errors
): array {
    $remove = isset($post['remove_category_image']);
    $hasUpload = isset($file['error']) && (int) $file['error'] !== UPLOAD_ERR_NO_FILE;

    if ($hasUpload) {
        $uploaded = handleCategoryImageUpload($file, $errors);

        if ($uploaded === null) {
            return [
                'image' => $currentImage,
                'previous' => null,
                'uploaded' => null,
            ];
        }

        return [
            'image' => $uploaded,
            'previous' => $currentImage,
            'uploaded' => $uploaded,
        ];
    }

    if ($remove) {
        return [
            'image' => null,
            'previous' => $currentImage,
            'uploaded' => null,
        ];
    }

    return [
        'image' => $currentImage,
        'previous' => null,
        'uploaded' => null,
    ];
}

function finalizeCategoryImageStorage(?string $previous, ?string $saved, ?string $uploaded): void
{
    if ($previous && $previous !== $saved) {
        deleteCategoryImage($previous);
    }

    if ($uploaded && $uploaded !== $saved) {
        deleteCategoryImage($uploaded);
    }
}