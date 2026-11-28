<?php

function ensureProductAttributesTable(PDO $pdo): void
{
    static $ready = false;

    if ($ready) {
        return;
    }

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS product_attributes (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `product_id` INT UNSIGNED NOT NULL,
            `title` VARCHAR(120) NOT NULL,
            `value` VARCHAR(255) NOT NULL,
            `position` INT NOT NULL DEFAULT 0,
            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY idx_product_attributes_product (`product_id`, `position`, `id`),
            CONSTRAINT fk_product_attributes_product
                FOREIGN KEY (`product_id`) REFERENCES `products` (`id`)
                ON DELETE CASCADE ON UPDATE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    $ready = true;
}

function ensureProductAttributeListTable(PDO $pdo): void
{
    static $ready = false;

    if ($ready) {
        return;
    }

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS product_attribute_list_items (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `product_id` INT UNSIGNED NOT NULL,
            `text` VARCHAR(500) NOT NULL,
            `position` INT NOT NULL DEFAULT 0,
            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY idx_product_attr_list_product (`product_id`, `position`, `id`),
            CONSTRAINT fk_product_attr_list_product
                FOREIGN KEY (`product_id`) REFERENCES `products` (`id`)
                ON DELETE CASCADE ON UPDATE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    $ready = true;
}

function parseProductAttributesFromPost(array $post): array
{
    $titles = $post['attr_title'] ?? [];
    $values = $post['attr_value'] ?? [];

    if (!is_array($titles)) {
        $titles = [];
    }

    if (!is_array($values)) {
        $values = [];
    }

    $count = max(count($titles), count($values));
    $attributes = [];
    $errors = [];

    for ($index = 0; $index < $count && $index < 40; $index++) {
        $title = trim((string) ($titles[$index] ?? ''));
        $value = trim((string) ($values[$index] ?? ''));

        if ($title === '' && $value === '') {
            continue;
        }

        if (mb_strlen($title) > 120) {
            $errors[] = 'عنوان ویژگی نباید بیشتر از ۱۲۰ کاراکتر باشد.';
            continue;
        }

        if (mb_strlen($value) > 255) {
            $errors[] = 'مقدار ویژگی نباید بیشتر از ۲۵۵ کاراکتر باشد.';
            continue;
        }

        $attributes[] = [
            'title' => $title,
            'value' => $value,
        ];
    }

    return [
        'errors' => array_values(array_unique($errors)),
        'attributes' => $attributes,
    ];
}

function parseProductAttributeListFromPost(array $post): array
{
    $rawItems = $post['attr_list_item'] ?? [];

    if (!is_array($rawItems)) {
        $rawItems = [];
    }

    $items = [];
    $errors = [];

    foreach ($rawItems as $rawItem) {
        if (count($items) >= 40) {
            break;
        }

        $text = trim((string) $rawItem);

        if ($text === '') {
            continue;
        }

        if (mb_strlen($text) > 500) {
            $errors[] = 'هر آیتم لیست ویژگی نباید بیشتر از ۵۰۰ کاراکتر باشد.';
            continue;
        }

        $items[] = ['text' => $text];
    }

    return [
        'errors' => array_values(array_unique($errors)),
        'items' => $items,
    ];
}

function fetchProductAttributes(PDO $pdo, int $productId): array
{
    if ($productId < 1) {
        return [];
    }

    try {
        ensureProductAttributesTable($pdo);

        $statement = $pdo->prepare(
            'SELECT `title`, `value`
             FROM product_attributes
             WHERE product_id = ?
             ORDER BY `position` ASC, `id` ASC'
        );
        $statement->execute([$productId]);

        return $statement->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (PDOException $exception) {
        error_log('fetchProductAttributes failed: ' . $exception->getMessage());
        return [];
    }
}

function fetchProductAttributeListItems(PDO $pdo, int $productId): array
{
    if ($productId < 1) {
        return [];
    }

    try {
        ensureProductAttributeListTable($pdo);

        $statement = $pdo->prepare(
            'SELECT `text`
             FROM product_attribute_list_items
             WHERE product_id = ?
             ORDER BY `position` ASC, `id` ASC'
        );
        $statement->execute([$productId]);

        $rows = $statement->fetchAll(PDO::FETCH_ASSOC) ?: [];

        return array_map(
            static function (array $row): array {
                return ['text' => (string) ($row['text'] ?? '')];
            },
            $rows
        );
    } catch (PDOException $exception) {
        error_log('fetchProductAttributeListItems failed: ' . $exception->getMessage());
        return [];
    }
}

function saveProductAttributes(PDO $pdo, int $productId, array $attributes): void
{
    if ($productId < 1) {
        return;
    }

    ensureProductAttributesTable($pdo);

    $delete = $pdo->prepare('DELETE FROM product_attributes WHERE product_id = ?');
    $delete->execute([$productId]);

    if ($attributes === []) {
        return;
    }

    $insert = $pdo->prepare(
        'INSERT INTO product_attributes (`product_id`, `title`, `value`, `position`)
         VALUES (?, ?, ?, ?)'
    );

    foreach ($attributes as $position => $attribute) {
        $insert->execute([
            $productId,
            (string) ($attribute['title'] ?? ''),
            (string) ($attribute['value'] ?? ''),
            (int) $position,
        ]);
    }
}

function saveProductAttributeListItems(PDO $pdo, int $productId, array $items): void
{
    if ($productId < 1) {
        return;
    }

    ensureProductAttributeListTable($pdo);

    $delete = $pdo->prepare('DELETE FROM product_attribute_list_items WHERE product_id = ?');
    $delete->execute([$productId]);

    if ($items === []) {
        return;
    }

    $insert = $pdo->prepare(
        'INSERT INTO product_attribute_list_items (`product_id`, `text`, `position`)
         VALUES (?, ?, ?)'
    );

    foreach ($items as $position => $item) {
        $text = trim((string) ($item['text'] ?? ''));

        if ($text === '') {
            continue;
        }

        $insert->execute([$productId, $text, (int) $position]);
    }
}