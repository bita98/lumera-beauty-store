<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/site-content.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

requireLogin();

$orderCode = trim((string) ($_GET['code'] ?? ''));

if ($orderCode === '') {
    header('Location: /shop-project/account/orders.php');
    exit;
}

$order = null;
$items = [];

$statusLabels = [
    'pending_payment' => 'در انتظار پرداخت',
    'processing' => 'در حال پردازش',
    'shipped' => 'ارسال شده',
    'delivered' => 'تحویل شده',
    'cancelled' => 'لغو شده',
    'failed' => 'ناموفق',
];

$paymentLabels = [
    'unpaid' => 'پرداخت نشده',
    'paid' => 'پرداخت شده',
    'failed' => 'ناموفق',
    'refunded' => 'بازگشت داده شده',
];

try {
    $statement = $pdo->prepare(
        'SELECT id, order_code, customer_first_name, customer_last_name,
                customer_phone, province, city, postal_code, address, note,
                subtotal, discount_amount, total, status, payment_status,
                payment_ref, created_at
         FROM orders
         WHERE order_code = :order_code
           AND user_id = :user_id
         LIMIT 1'
    );
    $statement->execute([
        'order_code' => $orderCode,
        'user_id' => $_SESSION['user_id'],
    ]);
    $order = $statement->fetch(PDO::FETCH_ASSOC) ?: null;

    if ($order) {
        $itemsStatement = $pdo->prepare(
            'SELECT oi.product_name, oi.unit_price, oi.quantity, oi.line_total, p.image
             FROM order_items oi
             LEFT JOIN products p ON p.id = oi.product_id
             WHERE oi.order_id = :order_id
             ORDER BY oi.id ASC'
        );
        $itemsStatement->execute(['order_id' => (int) $order['id']]);
        $items = $itemsStatement->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (PDOException $exception) {
    $order = null;
}

if (!$order) {
    http_response_code(404);
    $pageTitle = 'سفارش پیدا نشد';
    $pageRobots = 'noindex, nofollow';
    require_once __DIR__ . '/../includes/header.php';
    echo '<main class="bg-slate-50"><div class="mx-auto max-w-3xl px-4 py-16"><div class="products-empty"><h1 class="products-empty__title">سفارش پیدا نشد</h1><a href="/shop-project/account/orders.php" class="button button--primary mt-6">سفارش‌های من</a></div></div></main>';
    require_once __DIR__ . '/../includes/footer.php';
    exit;
}

$pageTitle = 'سفارش ' . $order['order_code'];
$pageRobots = 'noindex, nofollow';

require_once __DIR__ . '/../includes/header.php';
?>

<main class="bg-slate-50">
    <div class="mx-auto max-w-4xl px-4 py-8">

        <nav class="mb-4 flex items-center gap-2 text-xs text-slate-500" aria-label="مسیر صفحه">
            <a href="/shop-project/" class="hover:text-slate-800">خانه</a>
            <span aria-hidden="true">/</span>
            <a href="/shop-project/account/orders.php" class="hover:text-slate-800">سفارش‌های من</a>
            <span aria-hidden="true">/</span>
            <span class="font-semibold text-slate-700" dir="ltr"><?= e($order['order_code']) ?></span>
        </nav>

        <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-black text-slate-900" dir="ltr"><?= e($order['order_code']) ?></h1>
                <p class="mt-2 text-sm text-slate-500">ثبت‌شده در <?= e(formatJalaliDateTime($order['created_at'])) ?></p>
            </div>

            <?php if ($order['payment_status'] !== 'paid' && !in_array($order['status'], ['cancelled', 'failed'], true)): ?>
                <a href="/shop-project/payment.php?order=<?= urlencode($order['order_code']) ?>" class="rounded-xl bg-emerald-600 px-6 py-3 text-sm font-bold text-white hover:bg-emerald-700">پرداخت سفارش</a>
            <?php endif; ?>
        </div>

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
            <div class="divide-y divide-slate-50">
                <?php foreach ($items as $item): ?>
                    <div class="flex items-center gap-4 px-5 py-4">
                        <div class="h-14 w-14 shrink-0 overflow-hidden rounded-xl bg-slate-50">
                            <?php if (!empty($item['image'])): ?>
                                <img src="<?= e(productImage($item['image'])) ?>" alt="" class="h-full w-full object-cover">
                            <?php endif; ?>
                        </div>

                        <div class="min-w-0 flex-1">
                            <p class="truncate font-semibold text-slate-700"><?= e($item['product_name']) ?></p>
                            <p class="mt-1 text-xs text-slate-400"><?= number_format((float) $item['unit_price']) ?> × <?= number_format((int) $item['quantity']) ?></p>
                        </div>

                        <p class="shrink-0 font-black text-slate-900"><?= number_format((float) $item['line_total']) ?></p>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="space-y-2 border-t border-slate-100 bg-slate-50 px-5 py-4 text-sm">
                <div class="flex justify-between">
                    <span class="text-slate-500">جمع اقلام</span>
                    <span class="font-bold text-slate-800"><?= number_format((float) $order['subtotal']) ?></span>
                </div>

                <?php if ((float) $order['discount_amount'] > 0): ?>
                    <div class="flex justify-between">
                        <span class="text-slate-500">سود تخفیف</span>
                        <span class="font-bold text-emerald-600"><?= number_format((float) $order['discount_amount']) ?></span>
                    </div>
                <?php endif; ?>

                <div class="flex justify-between border-t border-slate-200 pt-2">
                    <span class="font-bold text-slate-800">مبلغ کل</span>
                    <span class="text-lg font-black text-slate-900"><?= number_format((float) $order['total']) ?></span>
                </div>
            </div>
        </div>

        <div class="mt-6 space-y-6">
            <?php
            renderInfoPanel('اطلاعات گیرنده و ارسال', [
                ['label' => 'نام و نام خانوادگی', 'value' => trim($order['customer_first_name'] . ' ' . $order['customer_last_name'])],
                ['label' => 'شماره تماس', 'value' => $order['customer_phone'], 'ltr' => true],
                ['label' => 'استان', 'value' => $order['province']],
                ['label' => 'شهر', 'value' => $order['city']],
                ['label' => 'کد پستی', 'value' => $order['postal_code'], 'ltr' => true],
                ['label' => 'نشانی', 'value' => $order['address'], 'wide' => true, 'multiline' => true, 'keep' => true],
            ]);
            ?>

            <section class="rounded-2xl border border-slate-200 bg-white p-5">
                <h2 class="font-bold text-slate-800">وضعیت سفارش</h2>
                <dl class="mt-4 space-y-3 text-sm">
                    <div class="flex items-center justify-between">
                        <dt class="text-slate-400">وضعیت</dt>
                        <dd class="font-bold text-slate-700"><?= e($statusLabels[$order['status']] ?? $order['status']) ?></dd>
                    </div>
                    <div class="flex items-center justify-between">
                        <dt class="text-slate-400">پرداخت</dt>
                        <dd class="font-bold <?= $order['payment_status'] === 'paid' ? 'text-emerald-600' : 'text-slate-700' ?>"><?= e($paymentLabels[$order['payment_status']] ?? $order['payment_status']) ?></dd>
                    </div>
                    <?php if (!empty($order['payment_ref'])): ?>
                        <div class="flex items-center justify-between">
                            <dt class="text-slate-400">کد پیگیری</dt>
                            <dd class="font-bold text-slate-700" dir="ltr"><?= e($order['payment_ref']) ?></dd>
                        </div>
                    <?php endif; ?>
                </dl>
            </section>
        </div>

    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
