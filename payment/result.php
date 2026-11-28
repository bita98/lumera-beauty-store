<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/site-content.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

$orderCode = trim((string) ($_GET['order'] ?? ''));

if ($orderCode === '' || !preg_match('/^ORD-\d{6}-[A-F0-9]{8}$/i', $orderCode)) {
    header('Location: /shop-project/');
    exit;
}

try {
    $statement = $pdo->prepare(
        'SELECT id, order_code, user_id, total, status, payment_status, payment_ref
         FROM orders
         WHERE order_code = :order_code
         LIMIT 1'
    );
    $statement->execute(['order_code' => $orderCode]);
    $order = $statement->fetch(PDO::FETCH_ASSOC) ?: null;
} catch (PDOException $exception) {
    $order = null;
}

if (!$order) {
    header('Location: /shop-project/');
    exit;
}

$sessionOrder = (string) ($_SESSION['pay_order_code'] ?? '');
$ownsOrder = isLoggedIn()
    && !empty($order['user_id'])
    && (int) $order['user_id'] === (int) $_SESSION['user_id'];
$hasPaymentAccess = $ownsOrder
    || ($sessionOrder !== '' && hash_equals($sessionOrder, (string) $order['order_code']));

if (!$hasPaymentAccess) {
    header('Location: /shop-project/');
    exit;
}

$isSuccess = $order['payment_status'] === 'paid';
$pageTitle = 'نتیجه پرداخت';
$pageRobots = 'noindex, nofollow';
$currencyText = siteText('currency') ?: 'تومان';

require __DIR__ . '/../includes/header.php';
?>

<main class="bg-slate-50">
    <div class="mx-auto max-w-2xl px-4 py-16">

        <div class="rounded-2xl border border-slate-200 bg-white p-8 text-center">

            <?php if ($isSuccess): ?>
                <span class="mx-auto flex h-20 w-20 items-center justify-center rounded-full bg-emerald-100">
                    <svg viewBox="0 0 24 24" fill="none" class="h-10 w-10 text-emerald-600" stroke="currentColor" stroke-width="2"><path d="m5 13 4 4L19 7" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </span>
                <h1 class="mt-5 text-2xl font-black text-slate-900">پرداخت با موفقیت انجام شد</h1>
                <p class="mt-3 text-sm leading-7 text-slate-500">
                    سفارش شما ثبت و در حال پردازش است.
                    <?php if (!empty($order['payment_ref'])): ?>
                        شماره پیگیری آزمایشی:
                        <span class="font-bold text-slate-800" dir="ltr"><?= e($order['payment_ref']) ?></span>
                    <?php endif; ?>
                </p>
            <?php else: ?>
                <span class="mx-auto flex h-20 w-20 items-center justify-center rounded-full bg-rose-100">
                    <svg viewBox="0 0 24 24" fill="none" class="h-10 w-10 text-rose-600" stroke="currentColor" stroke-width="2"><path d="m6 6 12 12M18 6 6 18" stroke-linecap="round"/></svg>
                </span>
                <h1 class="mt-5 text-2xl font-black text-slate-900">پرداخت ناموفق بود</h1>
                <p class="mt-3 text-sm leading-7 text-slate-500">
                    سفارش با شماره <span class="font-bold text-slate-800" dir="ltr"><?= e($order['order_code']) ?></span>
                    ثبت شده اما پرداخت انجام نشد. می‌توانید دوباره تلاش کنید؛ سفارش جدیدی ساخته نمی‌شود.
                </p>
            <?php endif; ?>

            <dl class="mx-auto mt-6 max-w-sm space-y-3 rounded-xl bg-slate-50 p-5 text-sm">
                <div class="flex items-center justify-between">
                    <dt class="text-slate-500">شماره سفارش</dt>
                    <dd class="font-bold text-slate-800" dir="ltr"><?= e($order['order_code']) ?></dd>
                </div>
                <div class="flex items-center justify-between">
                    <dt class="text-slate-500">مبلغ</dt>
                    <dd class="font-black text-slate-900"><?= number_format((float) $order['total']) ?> <?= $currencyText ?></dd>
                </div>
                <div class="flex items-center justify-between">
                    <dt class="text-slate-500">وضعیت پرداخت</dt>
                    <dd class="font-bold <?= $isSuccess ? 'text-emerald-600' : 'text-rose-600' ?>">
                        <?= $isSuccess ? 'پرداخت شده' : 'پرداخت نشده' ?>
                    </dd>
                </div>
            </dl>

            <div class="mt-8 flex flex-col justify-center gap-3 sm:flex-row">
                <?php if (!$isSuccess): ?>
                    <a href="/shop-project/payment.php?order=<?= urlencode($order['order_code']) ?>" class="rounded-xl bg-slate-900 px-7 py-3.5 text-sm font-bold text-white hover:bg-slate-700">تلاش مجدد برای پرداخت</a>
                <?php endif; ?>
                <?php if (isLoggedIn()): ?>
                    <a href="/shop-project/account/orders.php" class="rounded-xl border border-slate-200 px-7 py-3.5 text-sm font-bold text-slate-700 hover:bg-slate-100">سفارش‌های من</a>
                <?php endif; ?>
                <a href="/shop-project/" class="rounded-xl border border-slate-200 px-7 py-3.5 text-sm font-bold text-slate-700 hover:bg-slate-100">بازگشت به فروشگاه</a>
            </div>

        </div>
    </div>
</main>

<?php require __DIR__ . '/../includes/footer.php'; ?>
