<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/site-content.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/cart.php';

requireLogin();

$pageTitle = 'حساب کاربری';
$pageRobots = 'noindex, nofollow';

$user = null;
$orders = [];
$ordersCount = 0;
$totalSpent = 0.0;

try {
    $statement = $pdo->prepare(
        'SELECT id, first_name, last_name, email, role, created_at
         FROM users
         WHERE id = :id
         LIMIT 1'
    );
    $statement->execute(['id' => $_SESSION['user_id']]);
    $user = $statement->fetch(PDO::FETCH_ASSOC) ?: null;

    if ($user) {
        $ordersStatement = $pdo->prepare(
            'SELECT id, order_code, total, status, payment_status, created_at
             FROM orders
             WHERE user_id = :user_id
             ORDER BY id DESC
             LIMIT 5'
        );
        $ordersStatement->execute(['user_id' => (int) $user['id']]);
        $orders = $ordersStatement->fetchAll(PDO::FETCH_ASSOC);

        $statsStatement = $pdo->prepare(
            'SELECT COUNT(*), COALESCE(SUM(total), 0)
             FROM orders
             WHERE user_id = :user_id AND payment_status = "paid"'
        );
        $statsStatement->execute(['user_id' => (int) $user['id']]);
        [$ordersCount, $totalSpent] = $statsStatement->fetch(PDO::FETCH_NUM);
    }
} catch (PDOException $exception) {
    $user = null;
}

if (!$user) {
    header('Location: /shop-project/auth/logout.php');
    exit;
}

$statusLabels = [
    'pending_payment' => 'در انتظار پرداخت',
    'processing' => 'در حال پردازش',
    'shipped' => 'ارسال شده',
    'delivered' => 'تحویل شده',
    'cancelled' => 'لغو شده',
    'failed' => 'ناموفق',
];

require_once __DIR__ . '/../includes/header.php';
?>

<main class="bg-slate-50">
    <div class="mx-auto max-w-5xl px-4 py-8">

        <nav class="mb-4 flex items-center gap-2 text-xs text-slate-500" aria-label="مسیر صفحه">
            <a href="/shop-project/" class="hover:text-slate-800">خانه</a>
            <span aria-hidden="true">/</span>
            <span class="font-semibold text-slate-700">حساب کاربری</span>
        </nav>

        <div class="mb-8 flex items-center gap-4">
            <span class="flex h-16 w-16 items-center justify-center rounded-2xl bg-slate-900 text-xl font-black text-white">
                <?= e(mb_substr($user['first_name'], 0, 1)) ?>
            </span>
            <div>
                <h1 class="text-2xl font-black text-slate-900"><?= e($user['first_name'] . ' ' . $user['last_name']) ?></h1>
                <p class="mt-1 text-sm text-slate-500">عضو از <?= e(formatJalaliDate($user['created_at'])) ?></p>
            </div>
        </div>

        <?php
        renderInfoPanel('اطلاعات شخصی', [
            ['label' => 'نام', 'value' => $user['first_name']],
            ['label' => 'نام خانوادگی', 'value' => $user['last_name']],
            ['label' => 'ایمیل', 'value' => $user['email'], 'ltr' => true],
            ['label' => 'تاریخ عضویت', 'value' => formatJalaliDateTime($user['created_at'])],
        ], '', 'wide');
        ?>

        <div class="mb-8 mt-6 grid gap-4 sm:grid-cols-3">
            <div class="rounded-2xl border border-slate-200 bg-white p-5">
                <p class="text-xs font-semibold text-slate-400">سفارش‌های پرداخت‌شده</p>
                <p class="mt-2 text-2xl font-black text-slate-900"><?= number_format((int) $ordersCount) ?></p>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5">
                <p class="text-xs font-semibold text-slate-400">مجموع خرید</p>
                <p class="mt-2 text-2xl font-black text-slate-900"><?= number_format((float) $totalSpent) ?> <span class="text-sm font-bold text-slate-400"><?= siteText('currency') ?: 'تومان' ?></span></p>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5">
                <p class="text-xs font-semibold text-slate-400">اقلام سبد فعلی</p>
                <p class="mt-2 text-2xl font-black text-slate-900"><?= number_format(cartCount()) ?></p>
            </div>
        </div>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                <h2 class="font-bold text-slate-800">آخرین سفارش‌ها</h2>
                <a href="/shop-project/account/orders.php" class="text-xs font-semibold text-slate-500 hover:text-slate-800">همه سفارش‌ها</a>
            </div>

            <?php if ($orders): ?>
                <div class="divide-y divide-slate-50">
                    <?php foreach ($orders as $order): ?>
                        <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-4">
                            <div>
                                <p class="font-bold text-slate-800" dir="ltr"><?= e($order['order_code']) ?></p>
                                <p class="mt-1 text-xs text-slate-400"><?= e(formatJalaliDateTime($order['created_at'])) ?></p>
                            </div>

                            <div class="flex items-center gap-4">
                                <span class="rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-bold text-slate-600">
                                    <?= e($statusLabels[$order['status']] ?? $order['status']) ?>
                                </span>
                                <span class="font-black text-slate-900"><?= number_format((float) $order['total']) ?></span>
                                <a href="/shop-project/account/order.php?code=<?= urlencode($order['order_code']) ?>" class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-100">جزئیات</a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="p-10 text-center">
                    <p class="font-bold text-slate-700">هنوز سفارشی ثبت نکرده‌اید</p>
                    <a href="/shop-project/products.php" class="button button--primary mt-5">شروع خرید</a>
                </div>
            <?php endif; ?>
        </section>

        <div class="mt-6 flex flex-wrap gap-3">
            <a href="/shop-project/account/orders.php" class="rounded-xl border border-slate-200 bg-white px-6 py-3 text-sm font-bold text-slate-700 hover:bg-slate-100">سفارش‌های من</a>
            <a href="/shop-project/auth/logout.php" class="rounded-xl border border-rose-200 bg-white px-6 py-3 text-sm font-bold text-rose-600 hover:bg-rose-50">خروج از حساب</a>
        </div>

    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
