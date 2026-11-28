<?php

function homepageEnsureCategorySectionsTable(PDO $pdo): void
{
    static $ready = false;

    if ($ready) {
        return;
    }

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS homepage_category_sections (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `category_id` INT UNSIGNED NOT NULL,
            `title` VARCHAR(150) NOT NULL,
            `is_active` TINYINT(1) NOT NULL DEFAULT 1,
            `position` INT NOT NULL DEFAULT 0,
            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY idx_homepage_sections_active_position (`is_active`, `position`, `id`),
            KEY idx_homepage_sections_category (`category_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    $columns = [];

    foreach ($pdo->query('SHOW COLUMNS FROM homepage_category_sections') as $column) {
        $columns[(string) $column['Field']] = $column;
    }

    if (!isset($columns['created_at'])) {
        $pdo->exec(
            'ALTER TABLE homepage_category_sections
             ADD COLUMN `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP'
        );
    } else {
        $default = strtolower((string) ($columns['created_at']['Default'] ?? ''));

        if ($default === '' || $default === 'null') {
            $pdo->exec(
                'ALTER TABLE homepage_category_sections
                 MODIFY `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP'
            );
        }
    }

    $ready = true;
}

function homepageCategorySectionsAll(PDO $pdo): array
{
    homepageEnsureCategorySectionsTable($pdo);

    $statement = $pdo->query(
        'SELECT s.id, s.category_id, s.title, s.is_active, s.position, s.created_at,
                c.name AS category_name, c.status AS category_status
         FROM homepage_category_sections s
         LEFT JOIN categories c ON c.id = s.category_id
         ORDER BY s.position ASC, s.id ASC'
    );

    return $statement->fetchAll(PDO::FETCH_ASSOC) ?: [];
}

function homepageCategorySectionById(PDO $pdo, int $id): ?array
{
    homepageEnsureCategorySectionsTable($pdo);

    $statement = $pdo->prepare(
        'SELECT s.id, s.category_id, s.title, s.is_active, s.position
         FROM homepage_category_sections s
         WHERE s.id = ?
         LIMIT 1'
    );
    $statement->execute([$id]);
    $row = $statement->fetch(PDO::FETCH_ASSOC);

    return $row ?: null;
}

function homepageActiveCategories(PDO $pdo): array
{
    $statement = $pdo->query(
        'SELECT id, name
         FROM categories
         WHERE status = 1
         ORDER BY name ASC'
    );

    return $statement->fetchAll(PDO::FETCH_ASSOC) ?: [];
}

function homepageValidActiveCategoryId(PDO $pdo, int $categoryId): bool
{
    if ($categoryId < 1) {
        return false;
    }

    $statement = $pdo->prepare(
        'SELECT id FROM categories WHERE id = ? AND status = 1 LIMIT 1'
    );
    $statement->execute([$categoryId]);

    return (bool) $statement->fetchColumn();
}

function homepageCategorySectionExistsForCategory(PDO $pdo, int $categoryId, int $ignoreId = 0): bool
{
    $sql = 'SELECT id FROM homepage_category_sections WHERE category_id = ?';
    $params = [$categoryId];

    if ($ignoreId > 0) {
        $sql .= ' AND id <> ?';
        $params[] = $ignoreId;
    }

    $sql .= ' LIMIT 1';

    $statement = $pdo->prepare($sql);
    $statement->execute($params);

    return (bool) $statement->fetchColumn();
}

function homepageCategoryProducts(PDO $pdo, int $categoryId, int $limit = 12): array
{
    $limit = max(1, min(24, $limit));

    $statement = $pdo->prepare(
        "SELECT p.id, p.name, p.slug, p.description, p.price,
                p.discount_price, p.stock, p.image, p.category_id,
                c.name AS category_name
         FROM products p
         INNER JOIN categories c ON c.id = p.category_id
         WHERE p.status = 1
           AND c.status = 1
           AND p.category_id = ?
         ORDER BY p.id DESC
         LIMIT {$limit}"
    );
    $statement->execute([$categoryId]);

    return $statement->fetchAll(PDO::FETCH_ASSOC) ?: [];
}

/**
 * @return list<array{id:int,category_id:int,title:string,products:list<array<string,mixed>>}>
 */
function homepageCategorySectionsForStore(PDO $pdo): array
{
    homepageEnsureCategorySectionsTable($pdo);

    $statement = $pdo->query(
        'SELECT s.id, s.category_id, s.title
         FROM homepage_category_sections s
         INNER JOIN categories c ON c.id = s.category_id AND c.status = 1
         WHERE s.is_active = 1
         ORDER BY s.position ASC, s.id ASC'
    );
    $sections = $statement->fetchAll(PDO::FETCH_ASSOC) ?: [];
    $result = [];

    foreach ($sections as $section) {
        $categoryId = (int) $section['category_id'];
        $products = homepageCategoryProducts($pdo, $categoryId, 12);

        if ($products === []) {
            continue;
        }

        $result[] = [
            'id' => (int) $section['id'],
            'category_id' => $categoryId,
            'title' => (string) $section['title'],
            'products' => $products,
        ];
    }

    return $result;
}
