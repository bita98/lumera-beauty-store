<?php

require_once __DIR__ . '/../includes/auth-check.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/helpers.php';

$pageTitle = 'جزئیات سفارش';

$orderId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);

if (!$orderId || $orderId < 1) {
    header('Location: /shop-project/admin/orders/index.php');
    exit;
}

$statusLabels = orderStatusLabels();
$paymentLabels = orderPaymentLabels();
$statusBadgeClasses = orderStatusBadgeClasses();

$successMessage = '';
$errorMessage = '';

if (isset($_GET['saved'])) {
    $successMessage = 'وضعیت سفارش به‌روزرسانی شد.';
}

if (isset($_GET['error'])) {
    $errorMessage = 'به‌روزرسانی وضعیت انجام نشد.';
}

$order = null;
$items = [];

try {
    $statement = $pdo->prepare(
        'SELECT o.*, u.email AS user_email, u.first_name AS user_first_name, u.last_name AS user_last_name
         FROM orders o
         LEFT JOIN users u ON u.id = o.user_id
         WHERE o.id = :id
         LIMIT 1'
    );
    $statement->execute(['id' => $orderId]);
    $order = $statement->fetch(PDO::FETCH_ASSOC) ?: null;

    if ($order) {
        $itemsStatement = $pdo->prepare(
            'SELECT oi.id, oi.order_id, oi.product_id, oi.product_name,
                    oi.unit_price, oi.quantity, oi.line_total, p.image
             FROM order_items oi
             LEFT JOIN products p ON p.id = oi.product_id
             WHERE oi.order_id = :order_id
             ORDER BY oi.id ASC'
        );
        $itemsStatement->execute(['order_id' => $orderId]);
        $items = $itemsStatement->fetchAll(PDO::FETCH_ASSOC);

        $pageTitle = 'سفارش ' . $order['order_code'];
    }
} catch (PDOException $exception) {
    $order = null;
}

if (!$order) {
    header('Location: /shop-project/admin/orders/index.php');
    exit;
}

$itemsSubtotal = 0.0;
$itemsQuantity = 0;

foreach ($items as $item) {
    $itemsSubtotal += (float) $item['line_total'];
    $itemsQuantity += (int) $item['quantity'];
}

$discountAmount = (float) $order['discount_amount'];
$orderTotal = (float) $order['total'];
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <link rel="stylesheet" href="/shop-project/assets/css/output.css">
    <link rel="stylesheet" href="/shop-project/assets/css/customer-info.css?v=6">
</head>
<body class="min-h-screen bg-slate-50 text-slate-800">

<?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

<main class="min-h-screen bg-slate-50 p-4 sm:p-6 lg:mr-64">
    <div class="mx-auto max-w-5xl">

        <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-black text-slate-800" dir="ltr"><?= e($order['order_code']) ?></h1>
                <p class="mt-2 text-sm text-slate-500">تاریخ ثبت سفارش: <?= e(orderFormatDateTime($order['created_at'])) ?></p>
            </div>
            <a href="/shop-project/admin/orders/index.php" class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-100">بازگشت به فهرست</a>
        </div>

        <?php if ($successMessage !== ''): ?>
            <div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-700"><?= e($successMessage) ?></div>
        <?php endif; ?>

        <?php if ($errorMessage !== ''): ?>
            <div class="mb-5 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-700"><?= e($errorMessage) ?></div>
        <?php endif; ?>

        <div class="grid gap-6 lg:grid-cols-3">

            <div class="space-y-6 lg:col-span-2">

                <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
                    <div class="border-b border-slate-100 px-5 py-4">
                        <h2 class="font-bold text-slate-800">اقلام سفارش</h2>
                        <p class="mt-1 text-xs text-slate-400"><?= number_format($itemsQuantity) ?> محصول در <?= number_format(count($items)) ?> ردیف</p>
                    </div>

                    <?php if (!$items): ?>
                        <p class="px-5 py-8 text-sm text-slate-500">برای این سفارش قلمی ثبت نشده است.</p>
                    <?php else: ?>
                        <div class="overflow-x-auto">
                            <table class="w-full min-w-[640px] text-right text-sm">
                                <thead class="border-b border-slate-100 bg-slate-50 text-xs text-slate-500">
                                    <tr>
                                        <th class="px-5 py-3 font-semibold">#</th>
                                        <th class="px-5 py-3 font-semibold">محصول</th>
                                        <th class="px-5 py-3 font-semibold">تعداد</th>
                                        <th class="px-5 py-3 font-semibold">قیمت واحد</th>
                                        <th class="px-5 py-3 font-semibold">قیمت نهایی ردیف</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-50">
                                    <?php foreach ($items as $index => $item): ?>
                                        <?php $imageUrl = productImage($item['image'] ?? ''); ?>
                                        <tr>
                                            <td class="px-5 py-4 text-sm text-slate-500">
                                                <?= adminFormatListRowNumber($index) ?>
                                            </td>
                                            <td class="px-5 py-4">
                                                <div class="flex items-center gap-3">
                                                    <div class="h-14 w-14 shrink-0 overflow-hidden rounded-xl bg-slate-50">
                                                        <?php if ($imageUrl !== ''): ?>
                                                            <img src="<?= e($imageUrl) ?>" alt="" class="h-full w-full object-cover">
                                                        <?php endif; ?>
                                                    </div>
                                                    <p class="font-semibold text-slate-700"><?= e($item['product_name']) ?></p>
                                                </div>
                                            </td>
                                            <td class="px-5 py-4 text-slate-600"><?= number_format((int) $item['quantity']) ?></td>
                                            <td class="px-5 py-4 text-slate-700"><?= number_format((float) $item['unit_price']) ?></td>
                                            <td class="px-5 py-4 font-black text-slate-900"><?= number_format((float) $item['line_total']) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>

                    <div class="space-y-2 border-t border-slate-100 bg-slate-50 px-5 py-4 text-sm">
                        <div class="flex justify-between">
                            <span class="text-slate-500">جمع کل محصولات</span>
                            <span class="font-bold text-slate-800"><?= number_format($itemsSubtotal) ?></span>
                        </div>

                        <?php if ($discountAmount > 0): ?>
                            <div class="flex justify-between">
                                <span class="text-slate-500">تخفیف</span>
                                <span class="font-bold text-emerald-600"><?= number_format($discountAmount) ?></span>
                            </div>
                        <?php endif; ?>

                        <div class="flex justify-between border-t border-slate-200 pt-2">
                            <span class="font-bold text-slate-800">مبلغ نهایی پرداخت</span>
                            <span class="text-lg font-black text-slate-900"><?= number_format($orderTotal) ?></span>
                        </div>
                    </div>
                </section>

                <?php
                $customerFields = [
                    ['label' => 'نام و نام خانوادگی', 'value' => trim($order['customer_first_name'] . ' ' . $order['customer_last_name'])],
                    ['label' => 'ایمیل', 'value' => $order['customer_email'], 'ltr' => true],
                    ['label' => 'شماره تماس', 'value' => $order['customer_phone'], 'ltr' => true],
                ];

                if (!empty($order['user_email'])) {
                    $customerFields[] = ['label' => 'حساب کاربری', 'value' => $order['user_email'], 'ltr' => true];
                }

                renderInfoPanel('اطلاعات مشتری', $customerFields);

                $shippingFields = [
                    ['label' => 'استان', 'value' => $order['province']],
                    ['label' => 'شهر', 'value' => $order['city']],
                    ['label' => 'کد پستی', 'value' => $order['postal_code'], 'ltr' => true],
                    ['label' => 'نشانی', 'value' => $order['address'], 'wide' => true, 'multiline' => true, 'keep' => true],
                ];

                if (!empty($order['note'])) {
                    $shippingFields[] = ['label' => 'یادداشت مشتری', 'value' => $order['note'], 'wide' => true, 'multiline' => true];
                }

                renderInfoPanel('اطلاعات ارسال', $shippingFields);
                ?>
            </div>

            <aside class="h-fit space-y-6">

                <section class="rounded-2xl border border-slate-200 bg-white p-5">
                    <h2 class="font-bold text-slate-800">پرداخت و وضعیت</h2>

                    <div class="mt-4 space-y-3 text-sm">
                        <div class="flex items-center justify-between gap-3">
                            <span class="text-slate-500">وضعیت سفارش</span>
                            <span class="rounded-lg px-2.5 py-1 text-xs font-bold <?= e($statusBadgeClasses[$order['status']] ?? 'bg-slate-100 text-slate-600') ?>">
                                <?= e($statusLabels[$order['status']] ?? $order['status']) ?>
                            </span>
                        </div>

                        <div class="flex items-center justify-between gap-3">
                            <span class="text-slate-500">وضعیت پرداخت</span>
                            <span class="font-bold <?= $order['payment_status'] === 'paid' ? 'text-emerald-600' : 'text-slate-700' ?>">
                                <?= e($paymentLabels[$order['payment_status']] ?? $order['payment_status']) ?>
                            </span>
                        </div>

                        <div class="flex items-center justify-between gap-3">
                            <span class="text-slate-500">روش پرداخت</span>
                            <span class="font-bold text-slate-700"><?= e(orderPaymentMethodLabel($order['payment_method'] ?? '')) ?></span>
                        </div>

                        <div class="flex items-center justify-between gap-3">
                            <span class="text-slate-500">نتیجه تراکنش</span>
                            <span class="font-bold text-slate-700">
                                <?= $order['payment_status'] === 'paid' ? 'موفق' : ($order['payment_status'] === 'failed' ? 'ناموفق' : 'انجام نشده') ?>
                            </span>
                        </div>

                        <?php if (!empty($order['payment_ref'])): ?>
                            <div class="flex items-center justify-between gap-3">
                                <span class="text-slate-500">شماره پیگیری</span>
                                <span class="font-bold text-slate-700" dir="ltr"><?= e($order['payment_ref']) ?></span>
                            </div>
                        <?php endif; ?>

                        <div class="flex items-center justify-between gap-3">
                            <span class="text-slate-500">تاریخ ثبت</span>
                            <span class="font-bold text-slate-700"><?= e(orderFormatDateTime($order['created_at'])) ?></span>
                        </div>
                    </div>
                </section>

                <section class="rounded-2xl border border-slate-200 bg-white p-5">
                    <h2 class="font-bold text-slate-800">تغییر وضعیت</h2>

                    <form method="POST" action="/shop-project/admin/orders/update-status.php" class="mt-4 space-y-4">
                        <?= csrfField() ?>
                        <input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>">

                        <div>
                            <label for="status" class="mb-2 block text-sm font-semibold text-slate-700">وضعیت سفارش</label>
                            <select id="status" name="status" class="w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm outline-none transition focus:border-slate-400">
                                <?php foreach ($statusLabels as $statusKey => $statusLabel): ?>
                                    <option value="<?= e($statusKey) ?>" <?= $order['status'] === $statusKey ? 'selected' : '' ?>><?= e($statusLabel) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div>
                            <label for="payment_status" class="mb-2 block text-sm font-semibold text-slate-700">وضعیت پرداخت</label>
                            <select id="payment_status" name="payment_status" class="w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm outline-none transition focus:border-slate-400">
                                <?php foreach ($paymentLabels as $paymentKey => $paymentLabel): ?>
                                    <option value="<?= e($paymentKey) ?>" <?= $order['payment_status'] === $paymentKey ? 'selected' : '' ?>><?= e($paymentLabel) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <button type="submit" class="w-full rounded-xl bg-slate-900 py-3.5 text-sm font-bold text-white transition hover:bg-slate-700">
                            ذخیره تغییرات
                        </button>
                    </form>
                </section>
            </aside>
        </div>

    </div>
</main>

</body>
</html>
