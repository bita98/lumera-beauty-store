<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/product-reviews.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /shop-project/products.php');
    exit;
}

$productId = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT) ?: 0;

$userId = (int) ($_SESSION['user_id'] ?? 0);

if ($userId < 1) {
    header('Location: /shop-project/auth/login.php');
    exit;
}

function productReviewRedirectUrl(array $product, array $query = []): string
{
    $url = productPublicUrl($product);

    if ($query !== []) {
        $url .= (str_contains($url, '?') ? '&' : '?') . http_build_query($query);
    }

    return $url . '#product-reviews';
}

function productReviewFailRedirect(array $product, array $errors, array $old = [], array $query = []): void
{
    $_SESSION['product_review_errors'] = $errors;
    $_SESSION['product_review_old'] = $old;
    header('Location: ' . productReviewRedirectUrl($product, $query));
    exit;
}

$product = null;

if ($productId > 0) {
    try {
        $statement = $pdo->prepare(
            'SELECT id, slug, name, status
             FROM products
             WHERE id = :id AND status = 1
             LIMIT 1'
        );
        $statement->execute([':id' => $productId]);
        $product = $statement->fetch(PDO::FETCH_ASSOC) ?: null;
    } catch (PDOException $exception) {
        $product = null;
    }
}

if (!$product) {
    header('Location: /shop-project/products.php');
    exit;
}

if (!csrfVerify($_POST['csrf_token'] ?? null)) {
    productReviewFailRedirect($product, ['درخواست نامعتبر است. صفحه را دوباره بارگذاری کنید.']);
}

$action = (string) ($_POST['action'] ?? 'create');
$validated = validateProductReviewInput($_POST);
$old = [
    'rating' => $validated['rating'],
    'comment' => $validated['comment'],
];

if ($validated['errors'] !== []) {
    productReviewFailRedirect($product, $validated['errors'], $old);
}

try {
    ensureProductReviewsTable($pdo);

    if ($action === 'update') {
        $reviewId = filter_input(INPUT_POST, 'review_id', FILTER_VALIDATE_INT) ?: 0;
        $result = updateProductReviewByCustomer(
            $pdo,
            $reviewId,
            $userId,
            $validated['rating'],
            $validated['comment']
        );

        if (!$result['ok']) {
            productReviewFailRedirect($product, $result['errors'], $old, ['edit_review' => 1]);
        }

        unset($_SESSION['product_review_old'], $_SESSION['product_review_errors']);
        header('Location: ' . productReviewRedirectUrl($product, ['review' => 'updated']));
        exit;
    }

    $userStatement = $pdo->prepare(
        'SELECT first_name, last_name, email
         FROM users
         WHERE id = :id
         LIMIT 1'
    );
    $userStatement->execute([':id' => $userId]);
    $user = $userStatement->fetch(PDO::FETCH_ASSOC) ?: [];

    $fullName = trim(
        trim((string) ($user['first_name'] ?? ''))
        . ' '
        . trim((string) ($user['last_name'] ?? ''))
    );

    if ($fullName === '') {
        $fullName = trim((string) ($_SESSION['user_first_name'] ?? '') . ' ' . ($_SESSION['user_last_name'] ?? ''));
    }

    $result = insertProductReview(
        $pdo,
        (int) $product['id'],
        $userId,
        $validated['rating'],
        $validated['comment'],
        [
            'customer_name' => $fullName !== '' ? $fullName : 'مشتری',
            'customer_email' => (string) ($user['email'] ?? ''),
        ]
    );

    if (!$result['ok']) {
        productReviewFailRedirect($product, $result['errors'], $old);
    }

    unset($_SESSION['product_review_old'], $_SESSION['product_review_errors']);
    header('Location: ' . productReviewRedirectUrl($product, ['review' => 'submitted']));
    exit;
} catch (Throwable $exception) {
    error_log('product review store failed: ' . $exception->getMessage());
    productReviewFailRedirect($product, ['ثبت نظر انجام نشد. لطفاً دوباره تلاش کنید.'], $old);
}
