<?php

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/site-content.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/mock-payment.php';

$orderCode = trim((string) ($_GET['order'] ?? ''));

if ($orderCode === '' || !preg_match('/^ORD-\d{6}-[A-F0-9]{8}$/i', $orderCode)) {
    header('Location: /shop-project/');
    exit;
}

try {
    $statement = $pdo->prepare(
        'SELECT id, order_code, user_id, total, status, payment_status, payment_method,
                customer_first_name, customer_last_name, customer_email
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
    http_response_code(404);
    $pageTitle = 'سفارش پیدا نشد';
    $pageRobots = 'noindex, nofollow';
    require __DIR__ . '/includes/header.php';
    echo '<main class="bg-slate-50"><div class="mx-auto max-w-3xl px-4 py-16"><div class="products-empty"><h1 class="products-empty__title">سفارش پیدا نشد</h1><a href="/shop-project/" class="button button--primary mt-6">بازگشت به فروشگاه</a></div></div></main>';
    require __DIR__ . '/includes/footer.php';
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

$alreadyPaid = $order['payment_status'] === 'paid';
$pageTitle = 'درگاه پرداخت آزمایشی';
$pageRobots = 'noindex, nofollow';
$currencyText = siteText('currency') ?: 'تومان';
$paymentToken = $alreadyPaid ? '' : mockPaymentStart($order);

require __DIR__ . '/includes/header.php';
?>

<main class="bg-slate-50">
    <div class="mx-auto max-w-lg px-4 py-12">

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
            <div class="border-b border-slate-100 bg-slate-900 px-6 py-5 text-center">
                <p class="text-xs font-semibold tracking-wide text-slate-300">TEST MODE</p>
                <h1 class="mt-1 text-lg font-black text-white">درگاه پرداخت آزمایشی</h1>
            </div>

            <div class="p-6 sm:p-8">

                <?php if ($alreadyPaid): ?>
                    <div class="text-center">
                        <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-emerald-100">
                            <svg viewBox="0 0 24 24" fill="none" class="h-8 w-8 text-emerald-600" stroke="currentColor" stroke-width="2"><path d="m5 13 4 4L19 7" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        </span>
                        <h2 class="mt-4 text-xl font-black text-slate-900">این سفارش قبلاً پرداخت شده است</h2>
                        <p class="mt-3 text-sm text-slate-500">شماره سفارش: <span class="font-bold text-slate-800" dir="ltr"><?= e($order['order_code']) ?></span></p>
                        <a href="/shop-project/account/orders.php" class="mt-6 inline-block rounded-xl bg-slate-900 px-7 py-3.5 text-sm font-bold text-white">مشاهده سفارش‌های من</a>
                    </div>
                <?php else: ?>
                    <p class="rounded-xl bg-amber-50 px-4 py-3 text-center text-xs leading-6 text-amber-800">
                        این درگاه آزمایشی است و به بانک متصل نیست. هیچ مبلغ واقعی کسر نمی‌شود و اطلاعات کارت دریافت نمی‌شود.
                    </p>

                    <?php
                    renderInfoPanel('اطلاعات پرداخت', [
                        ['label' => 'شماره سفارش', 'value' => $order['order_code'], 'ltr' => true],
                        ['label' => 'مبلغ قابل پرداخت', 'value' => number_format((float) $order['total']) . ' ' . $currencyText],
                        ['label' => 'پرداخت‌کننده', 'value' => trim($order['customer_first_name'] . ' ' . $order['customer_last_name']), 'wide' => true],
                    ]);
                    ?>

                    <form method="POST" action="/shop-project/payment/process.php" class="mt-6 space-y-3">
                        <?= csrfField() ?>
                        <input type="hidden" name="order_code" value="<?= e($order['order_code']) ?>">
                        <input type="hidden" name="payment_token" value="<?= e($paymentToken) ?>">

                        <button type="submit" name="action" value="success" class="w-full rounded-xl bg-emerald-600 py-4 text-sm font-bold text-white transition hover:bg-emerald-700">
                            پرداخت موفق
                        </button>
                        <button type="submit" name="action" value="failed" class="w-full rounded-xl border border-rose-200 bg-white py-3.5 text-sm font-bold text-rose-600 transition hover:bg-rose-50">
                            پرداخت ناموفق
                        </button>
                    </form>

                    <a href="/shop-project/payment/cancel.php?order=<?= urlencode($order['order_code']) ?>" class="mt-4 block text-center text-sm font-semibold text-slate-500 hover:text-slate-800">
                        انصراف از پرداخت و بازگشت به فروشگاه
                    </a>
                <?php endif; ?>

            </div>
        </div>
    </div>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
