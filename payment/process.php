<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/mock-payment.php';

if (!headers_sent()) {
    header('X-Robots-Tag: noindex, nofollow', false);
}

function paymentAbort(): void
{
    header('Location: /shop-project/');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    paymentAbort();
}

if (!csrfVerify($_POST['csrf_token'] ?? null)) {
    paymentAbort();
}

$orderCode = trim((string) ($_POST['order_code'] ?? ''));
$action = (string) ($_POST['action'] ?? '');
$token = (string) ($_POST['payment_token'] ?? '');

if ($orderCode === '' || !preg_match('/^ORD-\d{6}-[A-F0-9]{8}$/i', $orderCode)) {
    paymentAbort();
}

if (!in_array($action, ['success', 'failed'], true)) {
    paymentAbort();
}

try {
    $statement = $pdo->prepare(
        'SELECT id, order_code, user_id, total, status, payment_status
         FROM orders
         WHERE order_code = :order_code
         LIMIT 1'
    );
    $statement->execute(['order_code' => $orderCode]);
    $order = $statement->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $exception) {
    $order = null;
}

if (!$order) {
    paymentAbort();
}

$sessionOrder = (string) ($_SESSION['pay_order_code'] ?? '');
$ownsOrder = isLoggedIn()
    && !empty($order['user_id'])
    && (int) $order['user_id'] === (int) $_SESSION['user_id'];
$hasPaymentAccess = $ownsOrder
    || ($sessionOrder !== '' && hash_equals($sessionOrder, (string) $order['order_code']));

if (!$hasPaymentAccess || !mockPaymentVerify($token, $order)) {
    paymentAbort();
}

if ($order['payment_status'] === 'paid') {
    header('Location: /shop-project/payment/result.php?order=' . urlencode($orderCode));
    exit;
}

try {
    $pdo->beginTransaction();

    if ($action === 'success') {
        $paymentRef = 'TEST-' . strtoupper(bin2hex(random_bytes(6)));
        $update = $pdo->prepare(
            'UPDATE orders
             SET payment_status = :payment_status,
                 status = :status,
                 payment_ref = :payment_ref,
                 payment_method = :payment_method
             WHERE id = :id
               AND payment_status <> :paid_status'
        );
        $update->execute([
            'payment_status' => 'paid',
            'status' => 'processing',
            'payment_ref' => $paymentRef,
            'payment_method' => 'test_gateway',
            'id' => (int) $order['id'],
            'paid_status' => 'paid',
        ]);

        if ($update->rowCount() !== 1) {
            $pdo->rollBack();
            header('Location: /shop-project/payment/result.php?order=' . urlencode($orderCode));
            exit;
        }
    } else {
        $update = $pdo->prepare(
            'UPDATE orders
             SET payment_status = :payment_status,
                 status = :status
             WHERE id = :id
               AND payment_status <> :paid_status'
        );
        $update->execute([
            'payment_status' => 'failed',
            'status' => 'pending_payment',
            'id' => (int) $order['id'],
            'paid_status' => 'paid',
        ]);
    }

    $pdo->commit();
} catch (PDOException $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    paymentAbort();
}

header('Location: /shop-project/payment/result.php?order=' . urlencode($orderCode));
exit;
