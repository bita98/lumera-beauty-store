<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/cart.php';

if (!headers_sent()) {
    header('X-Robots-Tag: noindex, nofollow', false);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /shop-project/products.php');
    exit;
}

if (!csrfVerify($_POST['csrf_token'] ?? null)) {
    header('Location: /shop-project/cart.php?error=csrf');
    exit;
}

$productId = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);
$quantity = filter_input(INPUT_POST, 'quantity', FILTER_VALIDATE_INT);
$redirect = (string) ($_POST['redirect'] ?? '');

if (!$productId || $productId < 1) {
    header('Location: /shop-project/products.php');
    exit;
}

if (!$quantity || $quantity < 1) {
    $quantity = 1;
}

if ($quantity > 99) {
    $quantity = 99;
}

try {
    $statement = $pdo->prepare(
        'SELECT id, slug, stock, status
         FROM products
         WHERE id = :id AND status = 1
         LIMIT 1'
    );
    $statement->execute(['id' => $productId]);
    $product = $statement->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $exception) {
    $product = null;
}

$backUrl = $redirect === 'product' && is_array($product)
    ? productPublicUrl($product)
    : '/shop-project/products.php';

function cartBackUrl(string $url, string $param): string
{
    return $url . (str_contains($url, '?') ? '&' : '?') . $param;
}

if (!$product || (int) $product['stock'] < 1) {
    header('Location: ' . cartBackUrl($backUrl, 'error=stock'));
    exit;
}

try {
    cartAdd($productId, $quantity);

    $stockStatement = $pdo->prepare('SELECT stock FROM products WHERE id = :id');
    $stockStatement->execute(['id' => $productId]);
    $stock = (int) $stockStatement->fetchColumn();

    $item = cartRaw()[$productId] ?? ['quantity' => 1];

    if ((int) $item['quantity'] > $stock) {
        cartSetQuantity($productId, $stock);
        header('Location: ' . cartBackUrl($backUrl, 'stock_limited=1'));
        exit;
    }
} catch (PDOException $exception) {
    header('Location: ' . cartBackUrl($backUrl, 'error=1'));
    exit;
}

header('Location: ' . cartBackUrl($backUrl, 'added=1'));
exit;
