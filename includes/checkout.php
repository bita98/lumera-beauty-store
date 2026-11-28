<?php

require_once __DIR__ . '/auth.php';

function checkoutEmpty(): array
{
    return [
        'first_name' => '',
        'last_name' => '',
        'email' => '',
        'phone' => '',
        'province' => '',
        'city' => '',
        'postal_code' => '',
        'address' => '',
        'note' => '',
    ];
}

function checkoutFromArray(array $source): array
{
    $data = checkoutEmpty();

    foreach ($data as $field => $unused) {
        $data[$field] = trim((string) ($source[$field] ?? ''));
    }

    return $data;
}

function checkoutStored(): array
{
    if (!isset($_SESSION['checkout']) || !is_array($_SESSION['checkout'])) {
        return checkoutEmpty();
    }

    return checkoutFromArray($_SESSION['checkout']);
}

function checkoutSave(array $data): void
{
    $_SESSION['checkout'] = checkoutFromArray($data);
}

function checkoutClear(): void
{
    unset($_SESSION['checkout'], $_SESSION['checkout_errors']);
}

function checkoutDefaults(PDO $pdo): array
{
    $data = checkoutEmpty();
    $data['first_name'] = (string) ($_SESSION['user_first_name'] ?? '');
    $data['last_name'] = (string) ($_SESSION['user_last_name'] ?? '');

    if (!isLoggedIn()) {
        return $data;
    }

    $userId = (int) ($_SESSION['user_id'] ?? 0);

    if ($userId < 1) {
        return $data;
    }

    try {
        $userStatement = $pdo->prepare(
            'SELECT first_name, last_name, email
             FROM users
             WHERE id = :id
             LIMIT 1'
        );
        $userStatement->execute(['id' => $userId]);
        $user = $userStatement->fetch(PDO::FETCH_ASSOC) ?: null;

        if ($user) {
            $data['first_name'] = (string) $user['first_name'];
            $data['last_name'] = (string) $user['last_name'];
            $data['email'] = (string) $user['email'];
        }

        $orderStatement = $pdo->prepare(
            'SELECT customer_email, customer_phone, province, city, postal_code, address
             FROM orders
             WHERE user_id = :user_id
             ORDER BY id DESC
             LIMIT 1'
        );
        $orderStatement->execute(['user_id' => $userId]);
        $lastOrder = $orderStatement->fetch(PDO::FETCH_ASSOC) ?: null;

        if ($lastOrder) {
            if ($data['email'] === '') {
                $data['email'] = (string) $lastOrder['customer_email'];
            }

            $data['phone'] = (string) $lastOrder['customer_phone'];
            $data['province'] = (string) $lastOrder['province'];
            $data['city'] = (string) $lastOrder['city'];
            $data['postal_code'] = (string) $lastOrder['postal_code'];
            $data['address'] = (string) $lastOrder['address'];
        }
    } catch (PDOException $exception) {
        // مقادیر پیش‌فرض خالی می‌مانند.
    }

    return $data;
}

function checkoutValidate(array $input): array
{
    $errors = [];

    if ($input['first_name'] === '' || mb_strlen($input['first_name']) > 100) {
        $errors[] = 'نام را وارد کنید.';
    }

    if ($input['last_name'] === '' || mb_strlen($input['last_name']) > 100) {
        $errors[] = 'نام خانوادگی را وارد کنید.';
    }

    if (!filter_var($input['email'], FILTER_VALIDATE_EMAIL) || strlen($input['email']) > 255) {
        $errors[] = 'ایمیل معتبر وارد کنید.';
    }

    if (!preg_match('/^09\d{9}$/', $input['phone'])) {
        $errors[] = 'شماره موبایل باید به شکل 09xxxxxxxxx باشد.';
    }

    if ($input['address'] === '' || mb_strlen($input['address']) > 1000) {
        $errors[] = 'نشانی کامل پستی را وارد کنید.';
    }

    if ($input['postal_code'] !== '' && !preg_match('/^\d{10}$/', $input['postal_code'])) {
        $errors[] = 'کد پستی باید ۱۰ رقم باشد.';
    }

    if (mb_strlen($input['province']) > 100 || mb_strlen($input['city']) > 100) {
        $errors[] = 'استان و شهر را به‌درستی وارد کنید.';
    }

    if (mb_strlen($input['note']) > 1000) {
        $errors[] = 'یادداشت سفارش خیلی طولانی است.';
    }

    return $errors;
}
