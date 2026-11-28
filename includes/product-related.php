<?php

function ensureProductRelatedTable(PDO $pdo): void
{
    static $ready = false;

    if ($ready) {
        return;
    }

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS product_related (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `product_id` INT UNSIGNED NOT NULL,
            `related_product_id` INT UNSIGNED NOT NULL,
            `position` INT NOT NULL DEFAULT 0,
            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY uq_product_related_pair (`product_id`, `related_product_id`),
            KEY idx_product_related_product (`product_id`, `position`, `id`),
            KEY idx_product_related_related (`related_product_id`),
            CONSTRAINT fk_product_related_product
                FOREIGN KEY (`product_id`) REFERENCES `products` (`id`)
                ON DELETE CASCADE ON UPDATE CASCADE,
            CONSTRAINT fk_product_related_related_product
                FOREIGN KEY (`related_product_id`) REFERENCES `products` (`id`)
                ON DELETE CASCADE ON UPDATE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    $ready = true;
}

/**
 * @return array{errors: list<string>, related_ids: list<int>}
 */
function parseProductRelatedFromPost(array $post, int $productId = 0): array
{
    $raw = $post['related_product_id'] ?? [];

    if (!is_array($raw)) {
        $raw = [];
    }

    $errors = [];
    $relatedIds = [];
    $seen = [];

    foreach ($raw as $value) {
        $id = filter_var($value, FILTER_VALIDATE_INT);

        if ($id === false || $id < 1) {
            continue;
        }

        if ($productId > 0 && $id === $productId) {
            $errors[] = 'محصول جاری نمی‌تواند به‌عنوان محصول مرتبط خودش انتخاب شود.';
            continue;
        }

        if (isset($seen[$id])) {
            continue;
        }

        $seen[$id] = true;
        $relatedIds[] = $id;

        if (count($relatedIds) > 24) {
            $errors[] = 'حداکثر ۲۴ محصول مرتبط قابل انتخاب است.';
            break;
        }
    }

    return [
        'errors' => array_values(array_unique($errors)),
        'related_ids' => $relatedIds,
    ];
}

function processProductRelatedFromPost(PDO $pdo, array $post, int $productId = 0): array
{
    $parsed = parseProductRelatedFromPost($post, $productId);
    $validated = validateProductRelatedIds($pdo, $parsed['related_ids'], $productId);

    return [
        'errors' => array_values(array_unique(array_merge($parsed['errors'], $validated['errors']))),
        'related_ids' => $validated['related_ids'],
    ];
}

function validateProductRelatedIds(PDO $pdo, array $relatedIds, int $productId = 0): array
{
    $errors = [];

    if ($relatedIds === []) {
        return ['errors' => [], 'related_ids' => []];
    }

    $placeholders = implode(',', array_fill(0, count($relatedIds), '?'));

    try {
        $statement = $pdo->prepare(
            "SELECT id FROM products WHERE id IN ($placeholders)"
        );
        $statement->execute(array_values($relatedIds));
        $existing = $statement->fetchAll(PDO::FETCH_COLUMN);
        $existingMap = [];

        foreach ($existing as $rowId) {
            $existingMap[(int) $rowId] = true;
        }

        $valid = [];

        foreach ($relatedIds as $id) {
            if (!isset($existingMap[$id])) {
                $errors[] = 'یکی از محصولات مرتبط انتخاب‌شده در فروشگاه وجود ندارد.';
                continue;
            }

            if ($productId > 0 && $id === $productId) {
                $errors[] = 'محصول جاری نمی‌تواند به‌عنوان محصول مرتبط خودش انتخاب شود.';
                continue;
            }

            $valid[] = $id;
        }

        return [
            'errors' => array_values(array_unique($errors)),
            'related_ids' => $valid,
        ];
    } catch (PDOException $exception) {
        error_log('validateProductRelatedIds failed: ' . $exception->getMessage());

        return [
            'errors' => ['بررسی محصولات مرتبط انجام نشد.'],
            'related_ids' => [],
        ];
    }
}

function fetchProductRelatedIds(PDO $pdo, int $productId): array
{
    if ($productId < 1) {
        return [];
    }

    try {
        ensureProductRelatedTable($pdo);

        $statement = $pdo->prepare(
            'SELECT related_product_id
             FROM product_related
             WHERE product_id = ?
             ORDER BY `position` ASC, `id` ASC'
        );
        $statement->execute([$productId]);

        $ids = [];

        foreach ($statement->fetchAll(PDO::FETCH_COLUMN) as $row) {
            $ids[] = (int) $row;
        }

        return $ids;
    } catch (PDOException $exception) {
        error_log('fetchProductRelatedIds failed: ' . $exception->getMessage());

        return [];
    }
}

function fetchProductsByIdsInOrder(PDO $pdo, array $ids): array
{
    $ids = array_values(array_filter(array_map(static function ($id) {
        return filter_var($id, FILTER_VALIDATE_INT) ?: null;
    }, $ids)));

    if ($ids === []) {
        return [];
    }

    $placeholders = implode(',', array_fill(0, count($ids), '?'));

    try {
        $statement = $pdo->prepare(
            "SELECT id, name, status, price, image
             FROM products
             WHERE id IN ($placeholders)"
        );
        $statement->execute($ids);
        $rows = [];

        foreach ($statement->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $rows[(int) $row['id']] = $row;
        }

        $ordered = [];

        foreach ($ids as $id) {
            if (isset($rows[$id])) {
                $ordered[] = $rows[$id];
            }
        }

        return $ordered;
    } catch (PDOException $exception) {
        error_log('fetchProductsByIdsInOrder failed: ' . $exception->getMessage());

        return [];
    }
}

function fetchProductsForRelatedPicker(PDO $pdo, int $excludeProductId = 0): array
{
    try {
        $sql =
            'SELECT id, name, status, price, image
             FROM products';

        if ($excludeProductId > 0) {
            $sql .= ' WHERE id <> :exclude_id';
        }

        $sql .= ' ORDER BY name ASC';

        if ($excludeProductId > 0) {
            $statement = $pdo->prepare($sql);
            $statement->execute(['exclude_id' => $excludeProductId]);
        } else {
            $statement = $pdo->query($sql);
        }

        return $statement->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (PDOException $exception) {
        error_log('fetchProductsForRelatedPicker failed: ' . $exception->getMessage());

        return [];
    }
}

function saveProductRelatedProducts(PDO $pdo, int $productId, array $relatedIds): void
{
    if ($productId < 1) {
        return;
    }

    ensureProductRelatedTable($pdo);

    $delete = $pdo->prepare('DELETE FROM product_related WHERE product_id = ?');
    $delete->execute([$productId]);

    if ($relatedIds === []) {
        return;
    }

    $insert = $pdo->prepare(
        'INSERT INTO product_related (`product_id`, `related_product_id`, `position`)
         VALUES (?, ?, ?)'
    );

    foreach (array_values($relatedIds) as $position => $relatedId) {
        if ($relatedId === $productId) {
            continue;
        }

        $insert->execute([$productId, $relatedId, (int) $position]);
    }
}

function fetchManualRelatedProducts(PDO $pdo, int $productId): array
{
    if ($productId < 1) {
        return [];
    }

    try {
        ensureProductRelatedTable($pdo);

        $statement = $pdo->prepare(
            'SELECT p.id, p.name, p.slug, p.description, p.price,
                    p.discount_price, p.stock, p.image, p.category_id,
                    c.name AS category_name
             FROM product_related pr
             INNER JOIN products p ON p.id = pr.related_product_id
             LEFT JOIN categories c ON c.id = p.category_id
             WHERE pr.product_id = :product_id
               AND p.status = 1
             ORDER BY pr.position ASC, pr.id ASC'
        );
        $statement->execute(['product_id' => $productId]);

        return $statement->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (PDOException $exception) {
        error_log('fetchManualRelatedProducts failed: ' . $exception->getMessage());

        return [];
    }
}