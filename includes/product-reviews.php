<?php

function ensureProductReviewsTable(PDO $pdo): void
{
    static $ready = false;

    if ($ready) {
        return;
    }

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS `reviews` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `product_id` INT UNSIGNED NOT NULL,
            `user_id` INT UNSIGNED NULL DEFAULT NULL,
            `customer_name` VARCHAR(150) NOT NULL DEFAULT '',
            `customer_email` VARCHAR(191) NOT NULL DEFAULT '',
            `rating` TINYINT UNSIGNED NOT NULL DEFAULT 5,
            `comment` TEXT NOT NULL,
            `status` VARCHAR(20) NOT NULL DEFAULT 'pending',
            `admin_reply` TEXT NULL DEFAULT NULL,
            `replied_at` DATETIME NULL DEFAULT NULL,
            `replied_by` INT UNSIGNED NULL DEFAULT NULL,
            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `idx_reviews_product_status` (`product_id`, `status`, `id`),
            KEY `idx_reviews_user_product` (`user_id`, `product_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    $columns = [
        'user_id' => 'INT UNSIGNED NULL DEFAULT NULL',
        'admin_reply' => 'TEXT NULL DEFAULT NULL',
        'replied_at' => 'DATETIME NULL DEFAULT NULL',
        'replied_by' => 'INT UNSIGNED NULL DEFAULT NULL',
        'updated_at' => 'TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP',
    ];

    foreach ($columns as $name => $definition) {
        ensureProductReviewsColumn($pdo, $name, $definition);
    }

    ensureProductReviewsIndex($pdo, 'idx_reviews_product_status', '`product_id`, `status`, `id`');
    ensureProductReviewsIndex($pdo, 'idx_reviews_user_product', '`user_id`, `product_id`');

    $ready = true;
}

function ensureProductReviewsColumn(PDO $pdo, string $column, string $definition): void
{
    $statement = $pdo->query("SHOW COLUMNS FROM `reviews` LIKE " . $pdo->quote($column));

    if ($statement && $statement->fetch(PDO::FETCH_ASSOC)) {
        return;
    }

    $pdo->exec("ALTER TABLE `reviews` ADD COLUMN `{$column}` {$definition}");
}

function productReviewsHasColumn(PDO $pdo, string $column): bool
{
    $statement = $pdo->query("SHOW COLUMNS FROM `reviews` LIKE " . $pdo->quote($column));

    return (bool) ($statement && $statement->fetch(PDO::FETCH_ASSOC));
}

function productReviewsLogFailure(string $context, Throwable $exception): void
{
    error_log($context . ': ' . $exception->getMessage());
}

function ensureProductReviewsIndex(PDO $pdo, string $indexName, string $columns): void
{
    $statement = $pdo->query("SHOW INDEX FROM `reviews` WHERE Key_name = " . $pdo->quote($indexName));

    if ($statement && $statement->fetch(PDO::FETCH_ASSOC)) {
        return;
    }

    $pdo->exec("ALTER TABLE `reviews` ADD INDEX `{$indexName}` ({$columns})");
}

/**
 * @return array{errors: list<string>, rating: int, comment: string}
 */
function validateProductReviewInput(array $post): array
{
    $errors = [];
    $rating = filter_var($post['rating'] ?? null, FILTER_VALIDATE_INT);
    $comment = trim((string) ($post['comment'] ?? ''));

    if ($rating === false || $rating < 1 || $rating > 5) {
        $errors[] = 'امتیاز باید عددی بین ۱ تا ۵ باشد.';
        $rating = 0;
    }

    if ($comment === '') {
        $errors[] = 'متن نظر الزامی است.';
    } elseif (mb_strlen($comment) > 2000) {
        $errors[] = 'متن نظر نباید بیشتر از ۲۰۰۰ کاراکتر باشد.';
    }

    return [
        'errors' => $errors,
        'rating' => $rating,
        'comment' => $comment,
    ];
}

function fetchCustomerProductReview(PDO $pdo, int $productId, int $userId): ?array
{
    if ($productId < 1 || $userId < 1) {
        return null;
    }

    ensureProductReviewsTable($pdo);

    $statement = $pdo->prepare(
        'SELECT id, product_id, user_id, customer_name, customer_email,
                rating, comment, status, admin_reply, replied_at, replied_by, created_at
         FROM reviews
         WHERE product_id = :product_id AND user_id = :user_id
         ORDER BY id DESC
         LIMIT 1'
    );
    $statement->execute([
        ':product_id' => $productId,
        ':user_id' => $userId,
    ]);

    $row = $statement->fetch(PDO::FETCH_ASSOC);

    return $row ?: null;
}

function customerHasProductReview(PDO $pdo, int $productId, int $userId): bool
{
    return fetchCustomerProductReview($pdo, $productId, $userId) !== null;
}

/**
 * @return list<array<string, mixed>>
 */
function fetchApprovedProductReviews(PDO $pdo, int $productId): array
{
    if ($productId < 1) {
        return [];
    }

    ensureProductReviewsTable($pdo);

    $statement = $pdo->prepare(
        'SELECT id, product_id, user_id, customer_name, rating, comment,
                admin_reply, replied_at, created_at
         FROM reviews
         WHERE product_id = :product_id AND status = :status
         ORDER BY created_at DESC, id DESC'
    );
    $statement->execute([
        ':product_id' => $productId,
        ':status' => 'approved',
    ]);

    return $statement->fetchAll(PDO::FETCH_ASSOC) ?: [];
}

/**
 * @return array{count: int, average: float}
 */
function fetchApprovedProductReviewsSummary(PDO $pdo, int $productId): array
{
    if ($productId < 1) {
        return ['count' => 0, 'average' => 0.0];
    }

    ensureProductReviewsTable($pdo);

    $statement = $pdo->prepare(
        'SELECT COUNT(*) AS review_count, AVG(rating) AS review_average
         FROM reviews
         WHERE product_id = :product_id AND status = :status'
    );
    $statement->execute([
        ':product_id' => $productId,
        ':status' => 'approved',
    ]);

    $row = $statement->fetch(PDO::FETCH_ASSOC) ?: [];
    $count = (int) ($row['review_count'] ?? 0);
    $average = $count > 0 ? round((float) ($row['review_average'] ?? 0), 1) : 0.0;

    return [
        'count' => $count,
        'average' => $average,
    ];
}

function fetchProductReviewById(PDO $pdo, int $reviewId): ?array
{
    if ($reviewId < 1) {
        return null;
    }

    ensureProductReviewsTable($pdo);

    $statement = $pdo->prepare(
        'SELECT id, product_id, user_id, customer_name, customer_email,
                rating, comment, status, admin_reply, replied_at, replied_by, created_at
         FROM reviews
         WHERE id = :id
         LIMIT 1'
    );
    $statement->execute([':id' => $reviewId]);
    $row = $statement->fetch(PDO::FETCH_ASSOC);

    return $row ?: null;
}

/**
 * @param array{customer_name?: string, customer_email?: string} $customer
 * @return array{ok: bool, errors: list<string>, review_id: int}
 */
function insertProductReview(
    PDO $pdo,
    int $productId,
    int $userId,
    int $rating,
    string $comment,
    array $customer = []
): array {
    $errors = [];

    if ($productId < 1) {
        $errors[] = 'محصول معتبر نیست.';
    }

    if ($userId < 1) {
        $errors[] = 'برای ثبت نظر باید وارد حساب کاربری شوید.';
    }

    if ($rating < 1 || $rating > 5) {
        $errors[] = 'امتیاز باید عددی بین ۱ تا ۵ باشد.';
    }

    $comment = trim($comment);

    if ($comment === '') {
        $errors[] = 'متن نظر الزامی است.';
    } elseif (mb_strlen($comment) > 2000) {
        $errors[] = 'متن نظر نباید بیشتر از ۲۰۰۰ کاراکتر باشد.';
    }

    if ($errors !== []) {
        return ['ok' => false, 'errors' => $errors, 'review_id' => 0];
    }

    ensureProductReviewsTable($pdo);

    if (customerHasProductReview($pdo, $productId, $userId)) {
        return [
            'ok' => false,
            'errors' => ['برای این محصول قبلاً نظر ثبت کرده‌اید.'],
            'review_id' => 0,
        ];
    }

    $name = trim((string) ($customer['customer_name'] ?? ''));
    $email = trim((string) ($customer['customer_email'] ?? ''));

    if (mb_strlen($name) > 150) {
        $name = mb_substr($name, 0, 150);
    }

    if (strlen($email) > 180) {
        $email = substr($email, 0, 180);
    }

    try {
        $statement = $pdo->prepare(
            'INSERT INTO `reviews`
                (`product_id`, `user_id`, `customer_name`, `customer_email`, `rating`, `comment`, `status`)
             VALUES
                (?, ?, ?, ?, ?, ?, ?)'
        );

        $statement->execute([
            $productId,
            $userId,
            $name,
            $email,
            $rating,
            $comment,
            'pending',
        ]);

        $reviewId = (int) $pdo->lastInsertId();

        if ($reviewId < 1) {
            error_log('insertProductReview: lastInsertId was empty after insert.');

            return [
                'ok' => false,
                'errors' => ['ثبت نظر انجام نشد. لطفاً دوباره تلاش کنید.'],
                'review_id' => 0,
            ];
        }

        return [
            'ok' => true,
            'errors' => [],
            'review_id' => $reviewId,
        ];
    } catch (Throwable $exception) {
        productReviewsLogFailure('insertProductReview', $exception);

        return [
            'ok' => false,
            'errors' => ['ثبت نظر انجام نشد. لطفاً دوباره تلاش کنید.'],
            'review_id' => 0,
        ];
    }
}

/**
 * Customer may edit only their own pending review for this product.
 *
 * @return array{ok: bool, errors: list<string>}
 */
function updateProductReviewByCustomer(
    PDO $pdo,
    int $reviewId,
    int $userId,
    int $rating,
    string $comment
): array {
    $errors = [];

    if ($reviewId < 1 || $userId < 1) {
        return [
            'ok' => false,
            'errors' => ['ویرایش نظر امکان‌پذیر نیست.'],
        ];
    }

    if ($rating < 1 || $rating > 5) {
        $errors[] = 'امتیاز باید عددی بین ۱ تا ۵ باشد.';
    }

    $comment = trim($comment);

    if ($comment === '') {
        $errors[] = 'متن نظر الزامی است.';
    } elseif (mb_strlen($comment) > 2000) {
        $errors[] = 'متن نظر نباید بیشتر از ۲۰۰۰ کاراکتر باشد.';
    }

    if ($errors !== []) {
        return ['ok' => false, 'errors' => $errors];
    }

    ensureProductReviewsTable($pdo);

    $existing = fetchProductReviewById($pdo, $reviewId);

    if (
        !$existing
        || (int) ($existing['user_id'] ?? 0) !== $userId
        || strtolower(trim((string) ($existing['status'] ?? ''))) !== 'pending'
    ) {
        error_log(sprintf(
            'updateProductReviewByCustomer denied: review=%d user=%d owner=%s status=%s',
            $reviewId,
            $userId,
            (string) ($existing['user_id'] ?? 'missing'),
            (string) ($existing['status'] ?? 'missing')
        ));

        return [
            'ok' => false,
            'errors' => ['فقط نظر در انتظار تأیید خودتان را می‌توانید ویرایش کنید.'],
        ];
    }

    try {
        $sql = 'UPDATE `reviews` SET `rating` = ?, `comment` = ?';

        if (productReviewsHasColumn($pdo, 'updated_at')) {
            $sql .= ', `updated_at` = CURRENT_TIMESTAMP';
        }

        $sql .= ' WHERE `id` = ? AND `user_id` = ? AND `status` = ?';

        $statement = $pdo->prepare($sql);
        $statement->execute([
            $rating,
            $comment,
            $reviewId,
            $userId,
            'pending',
        ]);

        $fresh = fetchProductReviewById($pdo, $reviewId);

        if (
            !$fresh
            || (int) ($fresh['rating'] ?? 0) !== $rating
            || trim((string) ($fresh['comment'] ?? '')) !== $comment
        ) {
            error_log(sprintf(
                'updateProductReviewByCustomer mismatch after UPDATE review=%d rating=%d comment_len=%d',
                $reviewId,
                $rating,
                mb_strlen($comment)
            ));

            return ['ok' => false, 'errors' => ['ویرایش نظر در پایگاه داده ذخیره نشد.']];
        }

        return ['ok' => true, 'errors' => []];
    } catch (Throwable $exception) {
        productReviewsLogFailure('updateProductReviewByCustomer', $exception);

        return ['ok' => false, 'errors' => ['ویرایش نظر انجام نشد. لطفاً دوباره تلاش کنید.']];
    }
}

/**
 * @return array{ok: bool, errors: list<string>}
 */
function updateProductReviewStatus(PDO $pdo, int $reviewId, string $status): array
{
    $allowed = ['pending', 'approved', 'rejected'];

    if ($reviewId < 1 || !in_array($status, $allowed, true)) {
        return ['ok' => false, 'errors' => ['وضعیت نظر معتبر نیست.']];
    }

    ensureProductReviewsTable($pdo);

    $statement = $pdo->prepare(
        'UPDATE reviews
         SET status = :status
         WHERE id = :id'
    );
    $statement->execute([
        ':status' => $status,
        ':id' => $reviewId,
    ]);

    if ($statement->rowCount() < 1 && fetchProductReviewById($pdo, $reviewId) === null) {
        return ['ok' => false, 'errors' => ['نظر پیدا نشد.']];
    }

    return ['ok' => true, 'errors' => []];
}

/**
 * @return array{ok: bool, errors: list<string>}
 */
function deleteProductReview(PDO $pdo, int $reviewId): array
{
    if ($reviewId < 1) {
        return ['ok' => false, 'errors' => ['نظر معتبر نیست.']];
    }

    ensureProductReviewsTable($pdo);

    $statement = $pdo->prepare('DELETE FROM reviews WHERE id = :id');
    $statement->execute([':id' => $reviewId]);

    if ($statement->rowCount() < 1) {
        return ['ok' => false, 'errors' => ['نظر پیدا نشد یا قبلاً حذف شده است.']];
    }

    return ['ok' => true, 'errors' => []];
}

/**
 * @return array{ok: bool, errors: list<string>}
 */
function saveProductReviewAdminReply(PDO $pdo, int $reviewId, string $reply, int $adminId): array
{
    $reply = trim($reply);

    if ($reviewId < 1) {
        return ['ok' => false, 'errors' => ['نظر معتبر نیست.']];
    }

    if ($adminId < 1) {
        return ['ok' => false, 'errors' => ['شناسه مدیریت معتبر نیست.']];
    }

    if ($reply === '') {
        return ['ok' => false, 'errors' => ['متن پاسخ مدیریت الزامی است.']];
    }

    if (mb_strlen($reply) > 2000) {
        return ['ok' => false, 'errors' => ['پاسخ مدیریت نباید بیشتر از ۲۰۰۰ کاراکتر باشد.']];
    }

    ensureProductReviewsTable($pdo);

    if (fetchProductReviewById($pdo, $reviewId) === null) {
        return ['ok' => false, 'errors' => ['نظر پیدا نشد.']];
    }

    $statement = $pdo->prepare(
        'UPDATE reviews
         SET admin_reply = :admin_reply,
             replied_at = NOW(),
             replied_by = :replied_by
         WHERE id = :id'
    );
    $statement->execute([
        ':admin_reply' => $reply,
        ':replied_by' => $adminId,
        ':id' => $reviewId,
    ]);

    return ['ok' => true, 'errors' => []];
}

/**
 * @return array{ok: bool, errors: list<string>}
 */
function clearProductReviewAdminReply(PDO $pdo, int $reviewId): array
{
    if ($reviewId < 1) {
        return ['ok' => false, 'errors' => ['نظر معتبر نیست.']];
    }

    ensureProductReviewsTable($pdo);

    if (fetchProductReviewById($pdo, $reviewId) === null) {
        return ['ok' => false, 'errors' => ['نظر پیدا نشد.']];
    }

    $statement = $pdo->prepare(
        'UPDATE reviews
         SET admin_reply = NULL,
             replied_at = NULL,
             replied_by = NULL
         WHERE id = :id'
    );
    $statement->execute([':id' => $reviewId]);

    return ['ok' => true, 'errors' => []];
}
