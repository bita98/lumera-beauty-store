<?php

require_once __DIR__ . '/../includes/auth-check.php';

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrfVerify($_POST['csrf_token'] ?? null)) {
    header('Location: /shop-project/admin/orders/index.php');
    exit;
}

$orderId = filter_input(INPUT_POST, 'order_id', FILTER_VALIDATE_INT);
$status = (string) ($_POST['status'] ?? '');
$paymentStatus = (string) ($_POST['payment_status'] ?? '');

$allowedStatuses = array_keys(orderStatusLabels());
$allowedPaymentStatuses = array_keys(orderPaymentLabels());

if (
    !$orderId || $orderId < 1 ||
    !in_array($status, $allowedStatuses, true) ||
    !in_array($paymentStatus, $allowedPaymentStatuses, true)
) {
    header('Location: /shop-project/admin/orders/index.php?error=1');
    exit;
}

try {
    $statement = $pdo->prepare(
        'UPDATE orders
         SET status = :status,
             payment_status = :payment_status
         WHERE id = :id'
    );

    $statement->execute([
        'status' => $status,
        'payment_status' => $paymentStatus,
        'id' => $orderId,
    ]);
} catch (PDOException $exception) {
    header('Location: /shop-project/admin/orders/view.php?id=' . $orderId . '&error=1');
    exit;
}

header('Location: /shop-project/admin/orders/view.php?id=' . $orderId . '&saved=1');
exit;
