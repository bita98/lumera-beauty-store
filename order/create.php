<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/cart.php';
require_once __DIR__ . '/../includes/checkout.php';

if (!headers_sent()) {
    header('X-Robots-Tag: noindex, nofollow', false);
}

function checkoutReturnWithError(string $message): void
{
    $_SESSION['checkout_errors'] = [$message];
    header('Location: /shop-project/checkout.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /shop-project/checkout.php');
    exit;
}

if (!csrfVerify($_POST['csrf_token'] ?? null)) {
    checkoutReturnWithError('درخواست نامعتبر است. صفحه را دوباره بارگذاری کنید.');
}

$items = cartItems($pdo);

if (!$items) {
    header('Location: /shop-project/cart.php');
    exit;
}

$posted = checkoutFromArray($_POST);
$stored = checkoutStored();
$input = $posted;

foreach ($input as $field => $value) {
    if ($value === '' && ($stored[$field] ?? '') !== '') {
        $input[$field] = $stored[$field];
    }
}

$errors = checkoutValidate($input);

if ($errors) {
    checkoutSave($input);
    $_SESSION['checkout_errors'] = $errors;
    header('Location: /shop-project/checkout.php');
    exit;
}

checkoutSave($input);

$totals = cartTotals($items);
$orderId = 0;
$orderCode = '';
$userId = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;

if ($userId !== null && $userId < 1) {
    $userId = null;
}

try {
    $pdo->beginTransaction();

    $insertOrder = $pdo->prepare(
        'INSERT INTO orders
            (order_code, user_id, customer_first_name, customer_last_name,
             customer_email, customer_phone, province, city, postal_code,
             address, note, subtotal, discount_amount, total,
             status, payment_status, payment_method)
         VALUES
            (:order_code, :user_id, :first_name, :last_name,
             :email, :phone, :province, :city, :postal_code,
             :address, :note, :subtotal, :discount_amount, :total,
             :status, :payment_status, :payment_method)'
    );

    $orderCode = 'ORD-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(4)));

    $insertOrder->bindValue(':order_code', $orderCode);
    $insertOrder->bindValue(':user_id', $userId, $userId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
    $insertOrder->bindValue(':first_name', $input['first_name']);
    $insertOrder->bindValue(':last_name', $input['last_name']);
    $insertOrder->bindValue(':email', $input['email']);
    $insertOrder->bindValue(':phone', $input['phone']);
    $insertOrder->bindValue(':province', $input['province']);
    $insertOrder->bindValue(':city', $input['city']);
    $insertOrder->bindValue(':postal_code', $input['postal_code']);
    $insertOrder->bindValue(':address', $input['address']);
    $insertOrder->bindValue(':note', $input['note'] !== '' ? $input['note'] : null, $input['note'] === '' ? PDO::PARAM_NULL : PDO::PARAM_STR);
    $insertOrder->bindValue(':subtotal', $totals['subtotal']);
    $insertOrder->bindValue(':discount_amount', $totals['discount_savings']);
    $insertOrder->bindValue(':total', $totals['total']);
    $insertOrder->bindValue(':status', 'pending_payment');
    $insertOrder->bindValue(':payment_status', 'unpaid');
    $insertOrder->bindValue(':payment_method', 'test_gateway');
    $insertOrder->execute();

    $orderId = (int) $pdo->lastInsertId();

    $insertItem = $pdo->prepare(
        'INSERT INTO order_items
            (order_id, product_id, product_name, unit_price, quantity, line_total)
         VALUES
            (:order_id, :product_id, :product_name, :unit_price, :quantity, :line_total)'
    );

    $updateStock = $pdo->prepare(
        'UPDATE products
         SET stock = stock - :quantity
         WHERE id = :product_id
           AND status = 1
           AND stock >= :quantity_check'
    );

    foreach ($items as $item) {
        $quantity = (int) $item['cart_quantity'];
        $unitPrice = productFinalPrice($item);

        $insertItem->execute([
            'order_id' => $orderId,
            'product_id' => (int) $item['id'],
            'product_name' => $item['name'],
            'unit_price' => $unitPrice,
            'quantity' => $quantity,
            'line_total' => $unitPrice * $quantity,
        ]);

        $updateStock->execute([
            'quantity' => $quantity,
            'product_id' => (int) $item['id'],
            'quantity_check' => $quantity,
        ]);

        if ($updateStock->rowCount() !== 1) {
            throw new RuntimeException('stock_conflict');
        }
    }

    $pdo->commit();
} catch (PDOException | RuntimeException $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    $message = $exception->getMessage() === 'stock_conflict'
        ? 'موجودی یکی از محصولات کافی نیست. سبد خرید را بررسی کنید.'
        : 'ثبت سفارش انجام نشد. لطفاً دوباره تلاش کنید.';

    checkoutReturnWithError($message);
}

cartClear();
checkoutClear();
$_SESSION['pay_order_code'] = $orderCode;

header('Location: /shop-project/payment.php?order=' . urlencode($orderCode));
exit;
