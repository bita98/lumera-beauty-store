<?php

require_once __DIR__ . '/../includes/auth-check.php';

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../includes/product-helpers.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id) {
    header('Location: /shop-project/admin/products/index.php');
    exit;
}

$stmt = $pdo->prepare(
    'SELECT id, name, image
     FROM products
     WHERE id = :id
     LIMIT 1'
);

$stmt->execute([
    ':id' => $id,
]);

$product = $stmt->fetch();

if (!$product) {
    header('Location: /shop-project/admin/products/index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfVerify($_POST['csrf_token'] ?? null)) {
        $error = 'درخواست نامعتبر است. صفحه را دوباره بارگذاری کنید.';
    } else {
    try {

        $stmt = $pdo->prepare(
            'DELETE FROM products
             WHERE id = :id'
        );

        $stmt->execute([
            ':id' => $id,
        ]);

        deleteProductImage($product['image'] ?? null);

        header('Location: /shop-project/admin/products/index.php?success=deleted');
        exit;

    } catch (PDOException $e) {

        $error = 'خطایی هنگام حذف محصول رخ داد.';
    }
    }
}
?>

<!DOCTYPE html>
<html lang="fa" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>حذف محصول | Shop Project</title>
    <link rel="stylesheet" href="/shop-project/assets/css/output.css">
</head>

<body class="min-h-screen bg-slate-100">

    <div class="flex min-h-screen items-center justify-center p-6">
        <div class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-8 shadow-sm">

            <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-red-50 text-red-500">
                <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M3 6h18"/>
                    <path d="M8 6V4h8v2"/>
                    <path d="M19 6l-1 14H6L5 6"/>
                    <path d="M10 11v5"/>
                    <path d="M14 11v5"/>
                </svg>
            </div>

            <h1 class="mt-5 text-center text-xl font-bold text-slate-900">
                حذف محصول
            </h1>

            <p class="mt-3 text-center text-sm leading-6 text-slate-500">
                آیا مطمئن هستید که می‌خواهید محصول
                <span class="font-semibold text-slate-700">
                    <?= htmlspecialchars($product['name']) ?>
                </span>
                را حذف کنید؟ این عملیات قابل بازگشت نیست.
            </p>

            <?php if ($error): ?>
                <div class="mt-5 rounded-xl border border-red-100 bg-red-50 p-4 text-center text-sm text-red-600">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <form method="POST" class="mt-8 flex gap-3">
                <?= csrfField() ?>
                <button
                    type="submit"
                    class="flex flex-1 items-center justify-center gap-2 rounded-xl bg-red-500 px-5 py-3 text-sm font-medium text-white transition hover:bg-red-600"
                >
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M3 6h18"/>
                        <path d="M8 6V4h8v2"/>
                        <path d="M19 6l-1 14H6L5 6"/>
                        <path d="M10 11v5"/>
                        <path d="M14 11v5"/>
                    </svg>
                    حذف محصول
                </button>

                <a
                    href="/shop-project/admin/products/index.php"
                    class="flex flex-1 items-center justify-center rounded-xl border border-slate-200 px-5 py-3 text-sm font-medium text-slate-600 transition hover:bg-slate-50"
                >
                    انصراف
                </a>
            </form>

        </div>
    </div>

</body>

</html>
