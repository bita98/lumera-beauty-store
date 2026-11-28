<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/cart.php';

if (!headers_sent()) {
    header('X-Robots-Tag: noindex, nofollow', false);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrfVerify($_POST['csrf_token'] ?? null)) {
    header('Location: /shop-project/cart.php');
    exit;
}

$productId = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);
$quantity = filter_input(INPUT_POST, 'quantity', FILTER_VALIDATE_INT);

$clearAll = isset($_POST['clear_cart']);

if ($clearAll) {
    cartClear();
    header('Location: /shop-project/cart.php');
    exit;
}

if ($productId && $productId > 0) {
    if ($quantity === false || $quantity === null || $quantity < 1) {
        cartRemove($productId);
    } else {
        try {
            $statement = $pdo->prepare('SELECT stock FROM products WHERE id = :id AND status = 1');
            $statement->execute(['id' => $productId]);
            $stock = (int) $statement->fetchColumn();

            if ($stock < 1) {
                cartRemove($productId);
            } else {
                cartSetQuantity($productId, min($quantity, $stock));
            }
        } catch (PDOException $exception) {
            // در صورت خطا سبد بدون تغییر می‌ماند.
        }
    }
}

header('Location: /shop-project/cart.php');
exit;
