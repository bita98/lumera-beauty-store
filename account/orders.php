<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/site-content.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

requireLogin();

$pageTitle = 'سفارش‌های من';
$pageRobots = 'noindex, nofollow';

$orders = [];
$databaseError = false;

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

$statusBadgeClasses = [
    'pending_payment' => 'bg-amber-50 text-amber-700',
    'processing' => 'bg-sky-50 text-sky-700',
    'shipped' => 'bg-violet-50 text-violet-700',
    'delivered' => 'bg-emerald-50 text-emerald-700',
    'cancelled' => 'bg-slate-100 text-slate-600',
    'failed' => 'bg-rose-50 text-rose-700',
];

try {
    $statement = $pdo->prepare(
        'SELECT o.id, o.order_code, o.total, o.status, o.payment_status, o.created_at,
                (SELECT COUNT(*) FROM order_items oi WHERE oi.order_id = o.id) AS items_count
         FROM orders o
         WHERE o.user_id = :user_id
         ORDER BY o.id DESC'
    );
    $statement->execute(['user_id' => $_SESSION['user_id']]);
    $orders = $statement->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $exception) {
    $databaseError = true;
}

require_once __DIR__ . '/../includes/header.php';
?>

<main class="bg-slate-50">
    <div class="mx-auto max-w-5xl px-4 py-8">

        <nav class="mb-4 flex items-center gap-2 text-xs text-slate-500" aria-label="مسیر صفحه">
            <a href="/shop-project/" class="hover:text-slate-800">خانه</a>
            <span aria-hidden="true">/</span>
            <a href="/shop-project/account/index.php" class="hover:text-slate-800">حساب کاربری</a>
            <span aria-hidden="true">/</span>
            <span class="font-semibold text-slate-700">سفارش‌های من</span>
        </nav>

        <h1 class="mb-8 text-2xl font-black text-slate-900">سفارش‌های من</h1>

        <?php if ($databaseError): ?>
            <div class="rounded-2xl border border-rose-200 bg-rose-50 p-6 text-center text-sm text-rose-700">
                دریافت سفارش‌ها انجام نشد. لطفاً بعداً تلاش کنید.
            </div>
        <?php elseif ($orders): ?>
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
                <div class="overflow-x-auto">
                    <table class="w-full text-right text-sm">
                        <thead class="border-b border-slate-100 bg-slate-50 text-xs text-slate-500">
                            <tr>
                                <th class="px-5 py-4 font-semibold">کد سفارش</th>
                                <th class="px-5 py-4 font-semibold">اقلام</th>
                                <th class="px-5 py-4 font-semibold">مبلغ</th>
                                <th class="px-5 py-4 font-semibold">وضعیت</th>
                                <th class="px-5 py-4 font-semibold">تاریخ</th>
                                <th class="px-5 py-4"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-50">
                            <?php foreach ($orders as $order): ?>
                                <tr>
                                    <td class="px-5 py-4 font-bold text-slate-800" dir="ltr"><?= e($order['order_code']) ?></td>
                                    <td class="px-5 py-4 text-slate-600"><?= number_format((int) $order['items_count']) ?> قلم</td>
                                    <td class="px-5 py-4 font-black text-slate-900"><?= number_format((float) $order['total']) ?></td>
                                    <td class="px-5 py-4">
                                        <span class="inline-block rounded-lg px-2.5 py-1 text-xs font-bold <?= e($statusBadgeClasses[$order['status']] ?? 'bg-slate-100 text-slate-600') ?>">
                                            <?= e($statusLabels[$order['status']] ?? $order['status']) ?>
                                        </span>
                                    </td>
                                    <td class="px-5 py-4 text-xs text-slate-500"><?= e(formatJalaliDateTime($order['created_at'])) ?></td>
                                    <td class="px-5 py-4">
                                        <a href="/shop-project/account/order.php?code=<?= urlencode($order['order_code']) ?>" class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-100">جزئیات</a>
                                        <?php if ($order['payment_status'] !== 'paid' && !in_array($order['status'], ['cancelled', 'failed'], true)): ?>
                                            <a href="/shop-project/payment.php?order=<?= urlencode($order['order_code']) ?>" class="mr-2 rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-bold text-white hover:bg-emerald-700">پرداخت</a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php else: ?>
            <div class="products-empty">
                <h2 class="products-empty__title">هنوز سفارشی ثبت نکرده‌اید</h2>
                <p class="products-empty__description">اولین خرید خود را از فروشگاه انجام دهید.</p>
                <a href="/shop-project/products.php" class="button button--primary mt-6">مشاهده محصولات</a>
            </div>
        <?php endif; ?>

    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
