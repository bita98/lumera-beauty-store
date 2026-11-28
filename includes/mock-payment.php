<?php

function mockPaymentStart(array $order): string
{
    $token = bin2hex(random_bytes(16));

    $_SESSION['mock_payment'] = [
        'order_id' => (int) $order['id'],
        'order_code' => (string) $order['order_code'],
        'amount' => number_format((float) $order['total'], 2, '.', ''),
        'token' => $token,
        'expires' => time() + 1800,
    ];

    return $token;
}

function mockPaymentIntent(): ?array
{
    $intent = $_SESSION['mock_payment'] ?? null;

    if (!is_array($intent)) {
        return null;
    }

    return $intent;
}

function mockPaymentVerify(string $token, array $order): bool
{
    $intent = mockPaymentIntent();

    if (!$intent) {
        return false;
    }

    if ((int) ($intent['expires'] ?? 0) < time()) {
        return false;
    }

    $expectedToken = (string) ($intent['token'] ?? '');
    $orderAmount = number_format((float) $order['total'], 2, '.', '');

    return $expectedToken !== ''
        && hash_equals($expectedToken, $token)
        && (int) $intent['order_id'] === (int) $order['id']
        && hash_equals((string) $intent['order_code'], (string) $order['order_code'])
        && hash_equals((string) $intent['amount'], $orderAmount);
}

function mockPaymentClear(): void
{
    unset($_SESSION['mock_payment']);
}
