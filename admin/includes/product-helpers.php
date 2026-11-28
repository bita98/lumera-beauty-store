<?php

require_once __DIR__ . '/../../includes/product-attributes.php';
require_once __DIR__ . '/../../includes/product-related.php';
require_once __DIR__ . '/../../includes/product-images.php';

function fetchCategories(PDO $pdo): array
{
    $stmt = $pdo->query(
        'SELECT id, name
         FROM categories
         ORDER BY name ASC'
    );

    return $stmt->fetchAll();
}

function categoryExists(PDO $pdo, int $id): bool
{
    $stmt = $pdo->prepare(
        'SELECT id
         FROM categories
         WHERE id = :id
         LIMIT 1'
    );

    $stmt->execute([
        ':id' => $id,
    ]);

    return (bool) $stmt->fetch();
}

function generateProductSlug(): string
{
    return 'product-' . bin2hex(random_bytes(8));
}

function ensureProductSeoNameColumn(PDO $pdo): void
{
    static $ready = false;

    if ($ready) {
        return;
    }

    $statement = $pdo->query("SHOW COLUMNS FROM `products` LIKE 'seo_name'");

    if (!$statement || !$statement->fetch(PDO::FETCH_ASSOC)) {
        $pdo->exec(
            'ALTER TABLE `products`
             ADD COLUMN `seo_name` VARCHAR(200) NULL DEFAULT NULL
             AFTER `name`'
        );
    }

    $ready = true;
}

function validateProductSeoName($raw): array
{
    $value = trim((string) $raw);

    if ($value === '') {
        return [
            'error' => null,
            'value' => null,
        ];
    }

    if (mb_strlen($value) > 200) {
        return [
            'error' => 'نام انگلیسی محصول (SEO) نباید بیشتر از ۲۰۰ کاراکتر باشد.',
            'value' => null,
        ];
    }

    if (preg_match('/\p{Arabic}/u', $value)) {
        return [
            'error' => 'نام انگلیسی محصول نباید شامل حروف فارسی باشد. فقط حروف انگلیسی، اعداد و فاصله مجاز است.',
            'value' => null,
        ];
    }

    if (!preg_match('/^[A-Za-z0-9 ]+$/', $value)) {
        return [
            'error' => 'نام انگلیسی محصول فقط می‌تواند شامل حروف انگلیسی، اعداد و فاصله باشد.',
            'value' => null,
        ];
    }

    return [
        'error' => null,
        'value' => $value,
    ];
}

function slugifyProductSeoName(string $seoName): string
{
    $slug = strtolower(trim($seoName));
    $slug = preg_replace('/\s+/', '-', $slug) ?? '';
    $slug = preg_replace('/-+/', '-', $slug) ?? '';
    $slug = trim($slug, '-');

    return $slug !== '' ? $slug : generateProductSlug();
}

function allocateUniqueProductSlug(PDO $pdo, string $baseSlug, int $excludeProductId = 0): string
{
    $candidate = $baseSlug;
    $index = 2;

    while (true) {
        $sql = 'SELECT id FROM products WHERE slug = ?';
        $params = [$candidate];

        if ($excludeProductId > 0) {
            $sql .= ' AND id != ?';
            $params[] = $excludeProductId;
        }

        $sql .= ' LIMIT 1';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        if (!$stmt->fetch()) {
            return $candidate;
        }

        $candidate = $baseSlug . '-' . $index;
        $index++;
    }
}

function resolveProductSlugForSave(
    PDO $pdo,
    ?string $seoName,
    ?string $existingSlug,
    bool $isEdit,
    int $productId = 0
): string {
    if ($seoName === null || $seoName === '') {
        if ($isEdit && is_string($existingSlug) && trim($existingSlug) !== '') {
            return trim($existingSlug);
        }

        return generateProductSlug();
    }

    $baseSlug = slugifyProductSeoName($seoName);

    return allocateUniqueProductSlug($pdo, $baseSlug, $isEdit ? $productId : 0);
}

function productUploadDir(): string
{
    return dirname(__DIR__, 2) . '/uploads/products';
}

function productImageUrl(?string $filename): string
{
    $filename = trim((string) $filename);

    if ($filename === '') {
        return '';
    }

    if (preg_match('~^https?://~i', $filename)) {
        return $filename;
    }

    if (str_starts_with($filename, '/')) {
        return $filename;
    }

    if (str_starts_with($filename, 'uploads/') || str_starts_with($filename, 'assets/')) {
        return '/shop-project/' . $filename;
    }

    return '/shop-project/uploads/products/' . rawurlencode(basename($filename));
}

function deleteProductImage(?string $filename): void
{
    if (!$filename) {
        return;
    }

    $path = productUploadDir() . '/' . basename($filename);

    if (is_file($path)) {
        unlink($path);
    }
}

function productImageFilenameHasPersian(string $originalName): bool
{
    $normalized = str_replace(["\0", '\\'], ['', '/'], $originalName);
    $base = basename($normalized);

    return (bool) preg_match('/\p{Arabic}/u', $base);
}

function validateProductImageOriginalName(string $originalName): ?string
{
    if (productImageFilenameHasPersian($originalName)) {
        return 'نام فایل باید انگلیسی باشد. لطفاً نام تصویر را به انگلیسی تغییر دهید.';
    }

    return null;
}

function sanitizeProductImageStem(string $originalName): string
{
    $normalized = str_replace(["\0", '\\'], ['', '/'], $originalName);
    $base = basename($normalized);
    $stem = pathinfo($base, PATHINFO_FILENAME);

    if (!mb_check_encoding($stem, 'UTF-8')) {
        $converted = @mb_convert_encoding($stem, 'UTF-8', 'UTF-8');
        $stem = is_string($converted) ? $converted : 'image';
    }

    $stem = preg_replace('/[^A-Za-z0-9 ._-]+/', '', $stem) ?? '';
    $stem = preg_replace('/\.(php\d*|phtml|phar|cgi|pl|exe|js|html?)/i', '', $stem) ?? '';
    $stem = preg_replace('/\s+/', '-', $stem) ?? '';
    $stem = preg_replace('/-+/', '-', $stem) ?? '';
    $stem = trim($stem, " .-_");

    if ($stem === '' || preg_match('/^(con|prn|aux|nul|com[1-9]|lpt[1-9])$/i', $stem)) {
        $stem = 'image';
    }

    if (strlen($stem) > 180) {
        $stem = trim(substr($stem, 0, 180), " .-_");
    }

    return $stem !== '' ? $stem : 'image';
}

function allocateProductImageFilename(string $directory, string $stem, string $extension): string
{
    $extension = strtolower($extension);
    $candidate = $stem . '.' . $extension;
    $index = 1;

    while (is_file($directory . DIRECTORY_SEPARATOR . $candidate)) {
        $candidate = $stem . '-' . $index . '.' . $extension;
        $index++;
    }

    return $candidate;
}

function persistImageFileInDirectory(
    string $directory,
    string $sourcePath,
    string $originalName,
    array &$errors,
    bool $fromHttpUpload = true
): ?string {
    $maxSize = 2 * 1024 * 1024;

    if (!is_file($sourcePath)) {
        $errors[] = 'فایل تصویر نامعتبر است.';
        return null;
    }

    if (filesize($sourcePath) > $maxSize) {
        $errors[] = 'حجم تصویر نباید بیشتر از ۲ مگابایت باشد.';
        return null;
    }

    if ($fromHttpUpload && !is_uploaded_file($sourcePath)) {
        $errors[] = 'فایل تصویر نامعتبر است.';
        return null;
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($sourcePath);

    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
    ];

    if (!isset($allowed[$mime])) {
        $errors[] = 'فقط تصاویر JPG، PNG، WEBP و GIF مجاز هستند.';
        return null;
    }

    $nameError = validateProductImageOriginalName($originalName);

    if ($nameError !== null) {
        $errors[] = $nameError;
        return null;
    }

    if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
        $errors[] = 'ایجاد پوشه تصاویر با خطا مواجه شد.';
        return null;
    }

    $stem = sanitizeProductImageStem($originalName);
    $filename = allocateProductImageFilename($directory, $stem, $allowed[$mime]);
    $destination = $directory . DIRECTORY_SEPARATOR . $filename;

    $moved = $fromHttpUpload
        ? move_uploaded_file($sourcePath, $destination)
        : copy($sourcePath, $destination);

    if (!$moved || !is_file($destination)) {
        $errors[] = 'ذخیره تصویر با خطا مواجه شد.';
        return null;
    }

    return $filename;
}

function persistProductImageFile(string $sourcePath, string $originalName, array &$errors, bool $fromHttpUpload = true): ?string
{
    return persistImageFileInDirectory(productUploadDir(), $sourcePath, $originalName, $errors, $fromHttpUpload);
}

function handleProductImageUpload(array $file, array &$errors, bool $required = false): ?string
{
    $uploadError = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);

    if ($uploadError === UPLOAD_ERR_NO_FILE) {
        if ($required) {
            $errors[] = 'تصویر محصول الزامی است.';
        }

        return null;
    }

    if ($uploadError !== UPLOAD_ERR_OK) {
        $errors[] = 'آپلود تصویر با خطا مواجه شد.';
        return null;
    }

    $tmpName = (string) ($file['tmp_name'] ?? '');
    $originalName = (string) ($file['name'] ?? 'image');

    return persistProductImageFile($tmpName, $originalName, $errors, true);
}

function stripProductPriceFormatting(string $value): string
{
    $value = str_replace(["\u{00A0}", "\xc2\xa0"], '', trim($value));

    return str_replace([',', '،', ' '], '', $value);
}

function formatProductPriceForAdminInput($value): string
{
    if ($value === null || $value === '') {
        return '';
    }

    $raw = stripProductPriceFormatting((string) $value);

    if ($raw === '' || !is_numeric($raw)) {
        return $raw === '' ? '' : $raw;
    }

    $amount = (int) round((float) $raw);

    if ($amount < 0) {
        $amount = 0;
    }

    return number_format($amount, 0, '.', ',');
}

function validateProductInput(array $post, PDO $pdo): array
{
    $errors = [];

    $name = trim($post['name'] ?? '');
    $description = trim($post['description'] ?? '');
    $priceRaw = stripProductPriceFormatting((string) ($post['price'] ?? ''));
    $stockRaw = trim($post['stock'] ?? '');
    $categoryId = filter_var($post['category_id'] ?? null, FILTER_VALIDATE_INT);
    $status = isset($post['status']) ? 1 : 0;

    if ($name === '') {
        $errors[] = 'نام محصول الزامی است.';
    } elseif (mb_strlen($name) > 200) {
        $errors[] = 'نام محصول نباید بیشتر از ۲۰۰ کاراکتر باشد.';
    }

    if (mb_strlen($description) > 5000) {
        $errors[] = 'توضیحات محصول بیش از حد طولانی است.';
    }

    $price = null;

    if ($priceRaw === '') {
        $errors[] = 'قیمت محصول الزامی است.';
    } elseif (!is_numeric($priceRaw)) {
        $errors[] = 'قیمت محصول باید یک عدد معتبر باشد.';
    } elseif ((float) $priceRaw < 0) {
        $errors[] = 'قیمت محصول نمی‌تواند منفی باشد.';
    } else {
        $priceAmount = (int) round((float) $priceRaw);
        $price = number_format($priceAmount, 2, '.', '');
    }

    $stock = filter_var($stockRaw, FILTER_VALIDATE_INT);

    if ($stock === false || $stock < 0) {
        $errors[] = 'موجودی باید یک عدد صحیح صفر یا بزرگ‌تر باشد.';
    }

    if (!$categoryId) {
        $errors[] = 'انتخاب دسته‌بندی الزامی است.';
    } elseif (!categoryExists($pdo, $categoryId)) {
        $errors[] = 'دسته‌بندی انتخاب‌شده معتبر نیست.';
    }

    $seoNameResult = validateProductSeoName($post['seo_name'] ?? '');

    if ($seoNameResult['error'] !== null) {
        $errors[] = $seoNameResult['error'];
    }

    return [
        'errors' => $errors,
        'data' => [
            'name' => $name,
            'seo_name' => $seoNameResult['value'],
            'description' => $description,
            'price' => $price,
            'stock' => $stock === false ? $stockRaw : $stock,
            'category_id' => $categoryId ?: '',
            'status' => $status,
        ],
    ];
}

function parseDiscountPercent($raw): array
{
    $value = str_replace([',', '،', ' '], '', trim((string) $raw));

    if ($value === '' || !is_numeric($value)) {
        return [
            'error' => 'درصد تخفیف را به‌صورت عدد وارد کنید.',
            'percent' => null,
        ];
    }

    $percent = (float) $value;

    if ($percent <= 0 || $percent >= 100) {
        return [
            'error' => 'درصد تخفیف باید بیشتر از صفر و کمتر از ۱۰۰ باشد.',
            'percent' => null,
        ];
    }

    return [
        'error' => null,
        'percent' => $percent,
    ];
}

function discountedPriceFromPercent(float $originalPrice, float $percent): string
{
    $final = $originalPrice * (1 - ($percent / 100));

    if ($final < 0) {
        $final = 0;
    }

    return number_format($final, 2, '.', '');
}

function productDiscountSnapshot(array $product): array
{
    $price = (float) ($product['price'] ?? 0);
    $discountPrice = (float) ($product['discount_price'] ?? 0);
    $hasDiscount = $price > 0 && $discountPrice > 0 && $discountPrice < $price;
    $percent = $hasDiscount
        ? (int) round((($price - $discountPrice) / $price) * 100)
        : 0;

    return [
        'price' => $price,
        'discount_price' => $hasDiscount ? $discountPrice : null,
        'has_discount' => $hasDiscount,
        'percent' => $percent,
    ];
}

function normalizeProductIds(array $ids): array
{
    $ids = array_map('intval', $ids);
    $ids = array_filter($ids, static fn (int $id): bool => $id > 0);

    return array_values(array_unique($ids));
}

function fetchDiscountProducts(PDO $pdo, array $filters = []): array
{
    $sql = 'SELECT
                p.id,
                p.name,
                p.price,
                p.discount_price,
                p.image,
                p.status,
                p.category_id,
                c.name AS category_name
            FROM products p
            INNER JOIN categories c ON c.id = p.category_id
            WHERE 1 = 1';
    $params = [];

    if (!empty($filters['q'])) {
        $sql .= ' AND p.name LIKE :q';
        $params[':q'] = '%' . $filters['q'] . '%';
    }

    if (!empty($filters['category_id'])) {
        $sql .= ' AND p.category_id = :category_id';
        $params[':category_id'] = (int) $filters['category_id'];
    }

    if (!empty($filters['discounted'])) {
        $sql .= ' AND p.discount_price IS NOT NULL
                  AND p.discount_price > 0
                  AND p.discount_price < p.price';
    }

    $sql .= ' ORDER BY p.id DESC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetchAll();
}

function fetchCategoryDiscountStats(PDO $pdo): array
{
    $stmt = $pdo->query(
        'SELECT
            c.id,
            c.name,
            COUNT(p.id) AS product_count,
            SUM(
                CASE
                    WHEN p.discount_price IS NOT NULL
                         AND p.discount_price > 0
                         AND p.discount_price < p.price
                    THEN 1
                    ELSE 0
                END
            ) AS discounted_count
         FROM categories c
         LEFT JOIN products p ON p.category_id = c.id
         GROUP BY c.id, c.name
         ORDER BY c.name ASC'
    );

    return $stmt->fetchAll();
}

function applyDiscountToProducts(PDO $pdo, array $ids, float $percent): int
{
    $ids = normalizeProductIds($ids);

    if (!$ids) {
        return 0;
    }

    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $updated = 0;

    $pdo->beginTransaction();

    try {
        $select = $pdo->prepare(
            "SELECT id, price
             FROM products
             WHERE id IN ($placeholders)"
        );
        $select->execute($ids);

        $update = $pdo->prepare(
            'UPDATE products
             SET discount_price = :discount_price
             WHERE id = :id'
        );

        foreach ($select->fetchAll() as $product) {
            $price = (float) $product['price'];

            if ($price <= 0) {
                continue;
            }

            $final = discountedPriceFromPercent($price, $percent);

            if ((float) $final <= 0 || (float) $final >= $price) {
                continue;
            }

            $update->execute([
                ':discount_price' => $final,
                ':id' => (int) $product['id'],
            ]);

            $updated++;
        }

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        throw $e;
    }

    return $updated;
}

function clearDiscountFromProducts(PDO $pdo, array $ids): int
{
    $ids = normalizeProductIds($ids);

    if (!$ids) {
        return 0;
    }

    $placeholders = implode(',', array_fill(0, count($ids), '?'));

    $pdo->beginTransaction();

    try {
        $stmt = $pdo->prepare(
            "UPDATE products
             SET discount_price = NULL
             WHERE id IN ($placeholders)"
        );
        $stmt->execute($ids);
        $updated = $stmt->rowCount();
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        throw $e;
    }

    return $updated;
}
