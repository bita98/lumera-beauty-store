<?php

function productImagePublicUrl(string $filename): string
{
    $filename = trim($filename);

    if ($filename === '') {
        return '';
    }

    if (function_exists('productImageUrl')) {
        return productImageUrl($filename);
    }

    if (function_exists('productImage')) {
        return productImage($filename);
    }

    return '/shop-project/uploads/products/' . rawurlencode(basename($filename));
}

function ensureProductImagesTable(PDO $pdo): void
{
    static $ready = false;

    if ($ready) {
        return;
    }

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS product_images (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `product_id` INT UNSIGNED NOT NULL,
            `filename` VARCHAR(255) NOT NULL,
            `is_primary` TINYINT(1) NOT NULL DEFAULT 0,
            `position` INT NOT NULL DEFAULT 0,
            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY idx_product_images_product (`product_id`, `position`, `id`),
            CONSTRAINT fk_product_images_product
                FOREIGN KEY (`product_id`) REFERENCES `products` (`id`)
                ON DELETE CASCADE ON UPDATE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    $ready = true;
}

function migrateProductLegacyImage(PDO $pdo, int $productId): void
{
    if ($productId < 1) {
        return;
    }

    ensureProductImagesTable($pdo);

    $countStmt = $pdo->prepare('SELECT COUNT(*) FROM product_images WHERE product_id = ?');
    $countStmt->execute([$productId]);

    if ((int) $countStmt->fetchColumn() > 0) {
        return;
    }

    $productStmt = $pdo->prepare('SELECT image FROM products WHERE id = ? LIMIT 1');
    $productStmt->execute([$productId]);
    $filename = trim((string) ($productStmt->fetchColumn() ?: ''));

    if ($filename === '') {
        return;
    }

    $insert = $pdo->prepare(
        'INSERT INTO product_images (`product_id`, `filename`, `is_primary`, `position`)
         VALUES (?, ?, 1, 0)'
    );
    $insert->execute([$productId, basename($filename)]);
}

function fetchProductImages(PDO $pdo, int $productId, bool $migrateLegacy = true): array
{
    if ($productId < 1) {
        return [];
    }

    try {
        ensureProductImagesTable($pdo);

        if ($migrateLegacy) {
            migrateProductLegacyImage($pdo, $productId);
        }

        $statement = $pdo->prepare(
            'SELECT id, filename, is_primary, position
             FROM product_images
             WHERE product_id = ?
             ORDER BY `position` ASC, `id` ASC'
        );
        $statement->execute([$productId]);

        $rows = [];

        foreach ($statement->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $rows[] = [
                'id' => (int) $row['id'],
                'filename' => (string) $row['filename'],
                'is_primary' => (int) $row['is_primary'] === 1,
                'position' => (int) $row['position'],
                'url' => productImagePublicUrl($row['filename']),
            ];
        }

        return $rows;
    } catch (PDOException $exception) {
        error_log('fetchProductImages failed: ' . $exception->getMessage());

        return [];
    }
}

function storeUploadedProductImage(array $file, array &$errors): ?string
{
    if (!function_exists('handleProductImageUpload')) {
        $errors[] = 'آپلود تصویر در این بخش پشتیبانی نمی‌شود.';

        return null;
    }

    return handleProductImageUpload($file, $errors, false);
}

/**
 * @return list<string>
 */
function storeMultipleUploadedProductImages(array $files, array &$errors, int $maxCount = 12): array
{
    $stored = [];
    $pending = [];

    if (!isset($files['name']) || !is_array($files['name'])) {
        return $stored;
    }

    $count = count($files['name']);
    $persianMessage = 'نام فایل باید انگلیسی باشد. لطفاً نام تصویر را به انگلیسی تغییر دهید.';
    $hasPersian = false;

    for ($index = 0; $index < $count && count($pending) < $maxCount; $index++) {
        $uploadError = (int) ($files['error'][$index] ?? UPLOAD_ERR_NO_FILE);

        if ($uploadError === UPLOAD_ERR_NO_FILE) {
            continue;
        }

        $originalName = (string) ($files['name'][$index] ?? '');

        if (function_exists('productImageFilenameHasPersian') && productImageFilenameHasPersian($originalName)) {
            $hasPersian = true;
            continue;
        }

        $pending[] = [
            'name' => $originalName,
            'type' => $files['type'][$index] ?? '',
            'tmp_name' => $files['tmp_name'][$index] ?? '',
            'error' => $uploadError,
            'size' => $files['size'][$index] ?? 0,
        ];
    }

    if ($hasPersian) {
        $errors[] = $persianMessage;

        return [];
    }

    foreach ($pending as $single) {
        $filename = storeUploadedProductImage($single, $errors);

        if ($filename) {
            $stored[] = $filename;
        }
    }

    if ($errors !== []) {
        foreach ($stored as $filename) {
            if (function_exists('deleteProductImage')) {
                deleteProductImage($filename);
            }
        }

        return [];
    }

    return $stored;
}

/**
 * @return array{errors: list<string>, order: list<string>, primary: string, remove_ids: list<int>}
 */
function parseProductGalleryFromPost(array $post): array
{
    $orderRaw = $post['product_gallery_order'] ?? [];
    $removeRaw = $post['product_gallery_remove'] ?? [];
    $primary = trim((string) ($post['product_gallery_primary'] ?? ''));

    if (!is_array($orderRaw)) {
        $orderRaw = [];
    }

    if (!is_array($removeRaw)) {
        $removeRaw = [];
    }

    $removeIds = [];
    foreach ($removeRaw as $value) {
        $id = filter_var($value, FILTER_VALIDATE_INT);
        if ($id && $id > 0) {
            $removeIds[$id] = true;
        }
    }

    $order = [];

    foreach ($orderRaw as $token) {
        $token = trim((string) $token);

        if ($token === '') {
            continue;
        }

        if (preg_match('/^new:(\d+)$/', $token, $matches)) {
            $order[] = 'new:' . (int) $matches[1];
            continue;
        }

        $id = filter_var($token, FILTER_VALIDATE_INT);

        if ($id && $id > 0) {
            $order[] = (string) $id;
        }
    }

    if ($primary === '' && $order !== []) {
        $primary = (string) $order[0];
    }

    return [
        'errors' => [],
        'order' => array_values(array_unique($order)),
        'primary' => $primary,
        'remove_ids' => array_map('intval', array_keys($removeIds)),
    ];
}

function syncProductPrimaryImageColumn(PDO $pdo, int $productId): void
{
    if ($productId < 1) {
        return;
    }

    $statement = $pdo->prepare(
        'SELECT filename
         FROM product_images
         WHERE product_id = ?
         ORDER BY is_primary DESC, position ASC, id ASC
         LIMIT 1'
    );
    $statement->execute([$productId]);
    $filename = trim((string) ($statement->fetchColumn() ?: ''));

    $update = $pdo->prepare('UPDATE products SET image = :image WHERE id = :id');
    $update->execute([
        ':image' => $filename !== '' ? $filename : null,
        ':id' => $productId,
    ]);
}

/**
 * @return list<string> Newly uploaded filenames (for rollback on failure)
 */
function saveProductGallery(
    PDO $pdo,
    int $productId,
    array $post,
    array $uploadedFiles,
    array &$errors
): array {
    if ($productId < 1) {
        return [];
    }

    ensureProductImagesTable($pdo);
    migrateProductLegacyImage($pdo, $productId);

    $parsed = parseProductGalleryFromPost($post);
    $newUploads = storeMultipleUploadedProductImages($uploadedFiles, $errors, 12);

    if ($parsed['order'] === [] && $newUploads === [] && $parsed['remove_ids'] === []) {
        syncProductPrimaryImageColumn($pdo, $productId);

        return [];
    }

    if (count($parsed['order']) > 12) {
        $errors[] = 'حداکثر ۱۲ تصویر برای هر محصول مجاز است.';
    }

    if ($errors !== []) {
        foreach ($newUploads as $filename) {
            if (function_exists('deleteProductImage')) {
                deleteProductImage($filename);
            }
        }

        return [];
    }

    $removeMap = [];

    foreach ($parsed['remove_ids'] as $removeId) {
        $removeMap[$removeId] = true;
    }

    $existingStmt = $pdo->prepare(
        'SELECT id, filename FROM product_images WHERE product_id = ?'
    );
    $existingStmt->execute([$productId]);
    $existingById = [];

    foreach ($existingStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $existingById[(int) $row['id']] = (string) $row['filename'];
    }

    foreach (array_keys($removeMap) as $removeId) {
        if (!isset($existingById[$removeId])) {
            continue;
        }

        if (function_exists('deleteProductImage')) {
            deleteProductImage($existingById[$removeId]);
        }
        unset($existingById[$removeId]);
    }

    $finalRows = [];
    $primaryToken = $parsed['primary'];

    foreach ($parsed['order'] as $token) {
        if (preg_match('/^new:(\d+)$/', $token, $matches)) {
            $uploadIndex = (int) $matches[1];

            if (!isset($newUploads[$uploadIndex])) {
                continue;
            }

            $finalRows[] = [
                'filename' => $newUploads[$uploadIndex],
                'is_primary' => $token === $primaryToken,
            ];
            continue;
        }

        $id = filter_var($token, FILTER_VALIDATE_INT);

        if (!$id || !isset($existingById[$id]) || isset($removeMap[$id])) {
            continue;
        }

        $finalRows[] = [
            'filename' => $existingById[$id],
            'is_primary' => (string) $id === $primaryToken,
        ];
    }

    foreach ($newUploads as $index => $filename) {
        $token = 'new:' . $index;
        $alreadyIncluded = false;

        foreach ($finalRows as $row) {
            if ($row['filename'] === $filename) {
                $alreadyIncluded = true;
                break;
            }
        }

        if (!$alreadyIncluded) {
            $finalRows[] = [
                'filename' => $filename,
                'is_primary' => $token === $primaryToken,
            ];
        }
    }

    if ($finalRows === [] && $newUploads === [] && $parsed['order'] === []) {
        foreach ($existingById as $id => $filename) {
            if (isset($removeMap[$id])) {
                continue;
            }

            $finalRows[] = [
                'filename' => $filename,
                'is_primary' => (string) $id === $primaryToken,
            ];
        }
    }

    if ($finalRows !== [] && !array_reduce($finalRows, static function ($carry, $row) {
        return $carry || $row['is_primary'];
    }, false)) {
        $finalRows[0]['is_primary'] = true;
    } elseif ($finalRows !== []) {
        $primaryFound = false;

        foreach ($finalRows as &$row) {
            if ($row['is_primary']) {
                if ($primaryFound) {
                    $row['is_primary'] = false;
                } else {
                    $primaryFound = true;
                }
            }
        }

        unset($row);

        if (!$primaryFound) {
            $finalRows[0]['is_primary'] = true;
        }
    }

    $delete = $pdo->prepare('DELETE FROM product_images WHERE product_id = ?');
    $delete->execute([$productId]);

    if ($finalRows === []) {
        syncProductPrimaryImageColumn($pdo, $productId);

        return $newUploads;
    }

    $insert = $pdo->prepare(
        'INSERT INTO product_images (`product_id`, `filename`, `is_primary`, `position`)
         VALUES (?, ?, ?, ?)'
    );

    foreach ($finalRows as $position => $row) {
        $insert->execute([
            $productId,
            $row['filename'],
            $row['is_primary'] ? 1 : 0,
            (int) $position,
        ]);
    }

    syncProductPrimaryImageColumn($pdo, $productId);

    return $newUploads;
}

/**
 * @return list<array{id: int, filename: string, is_primary: bool, url: string}>
 */
function fetchProductGalleryForStorefront(PDO $pdo, int $productId): array
{
    return fetchProductImages($pdo, $productId, true);
}