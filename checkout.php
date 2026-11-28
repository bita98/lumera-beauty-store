<?php

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/site-content.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/cart.php';
require_once __DIR__ . '/includes/checkout.php';

$pageTitle = 'تسویه‌حساب';
$pageRobots = 'noindex, nofollow';
$pageCanonical = '/shop-project/checkout.php';

$items = cartItems($pdo);

if (!$items) {
    header('Location: /shop-project/cart.php');
    exit;
}

$totals = cartTotals($items);
$currencyText = siteText('currency') ?: 'تومان';

$errors = [];
if (!empty($_SESSION['checkout_errors']) && is_array($_SESSION['checkout_errors'])) {
    $errors = $_SESSION['checkout_errors'];
    unset($_SESSION['checkout_errors']);
}

$defaults = checkoutDefaults($pdo);
$stored = checkoutStored();
$old = $defaults;

foreach ($stored as $field => $value) {
    if ($value !== '') {
        $old[$field] = $value;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old = checkoutFromArray($_POST);

    if (!csrfVerify($_POST['csrf_token'] ?? null)) {
        $errors[] = 'درخواست نامعتبر است. صفحه را دوباره بارگذاری کنید.';
    } else {
        $errors = checkoutValidate($old);
    }

    if (!$errors) {
        checkoutSave($old);
        header('Location: /shop-project/checkout.php?review=1');
        exit;
    }

    checkoutSave($old);
}

$reviewMode = isset($_GET['review']) && $errors === [] && checkoutValidate($old) === [];

require __DIR__ . '/includes/header.php';
?>

<main class="bg-slate-50">
    <div class="mx-auto max-w-7xl px-4 py-8">

        <nav class="mb-4 flex items-center gap-2 text-xs text-slate-500" aria-label="مسیر صفحه">
            <a href="/shop-project/" class="hover:text-slate-800">خانه</a>
            <span aria-hidden="true">/</span>
            <a href="/shop-project/cart.php" class="hover:text-slate-800">سبد خرید</a>
            <span aria-hidden="true">/</span>
            <span class="font-semibold text-slate-700">تسویه‌حساب</span>
        </nav>

        <h1 class="mb-8 text-2xl font-black text-slate-900">تسویه‌حساب</h1>

        <?php if ($errors): ?>
            <div class="mb-6 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm leading-7 text-rose-700">
                <?php foreach ($errors as $error): ?>
                    <p><?= e($error) ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="grid gap-8 lg:grid-cols-3">

            <div class="lg:col-span-2">
                <?php if (!$reviewMode): ?>
                    <form method="POST" action="/shop-project/checkout.php">
                        <?= csrfField() ?>

                        <section class="customer-form">
                            <h2 class="customer-form__title">اطلاعات شخصی</h2>
                            <div class="customer-form__grid">
                                <div>
                                    <label for="first_name" class="customer-form__label">نام *</label>
                                    <input id="first_name" name="first_name" type="text" required maxlength="100" value="<?= e($old['first_name']) ?>">
                                </div>
                                <div>
                                    <label for="last_name" class="customer-form__label">نام خانوادگی *</label>
                                    <input id="last_name" name="last_name" type="text" required maxlength="100" value="<?= e($old['last_name']) ?>">
                                </div>
                                <div>
                                    <label for="email" class="customer-form__label">ایمیل *</label>
                                    <input id="email" name="email" type="email" required maxlength="255" dir="ltr" value="<?= e($old['email']) ?>">
                                </div>
                                <div>
                                    <label for="phone" class="customer-form__label">شماره موبایل *</label>
                                    <input id="phone" name="phone" type="tel" required maxlength="11" dir="ltr" placeholder="09xxxxxxxxx" value="<?= e($old['phone']) ?>">
                                </div>
                            </div>
                        </section>

                        <section class="customer-form">
                            <h2 class="customer-form__title">نشانی ارسال</h2>
                            <div class="customer-form__grid">
                                <div>
                                    <label for="province" class="customer-form__label">استان</label>
                                    <input id="province" name="province" type="text" maxlength="100" value="<?= e($old['province']) ?>">
                                </div>
                                <div>
                                    <label for="city" class="customer-form__label">شهر</label>
                                    <input id="city" name="city" type="text" maxlength="100" value="<?= e($old['city']) ?>">
                                </div>
                                <div>
                                    <label for="postal_code" class="customer-form__label">کد پستی</label>
                                    <input id="postal_code" name="postal_code" type="text" inputmode="numeric" maxlength="10" dir="ltr" value="<?= e($old['postal_code']) ?>">
                                </div>
                                <div class="customer-form__field--wide">
                                    <label for="address" class="customer-form__label">نشانی کامل پستی *</label>
                                    <textarea id="address" name="address" rows="4" required maxlength="1000"><?= e($old['address']) ?></textarea>
                                </div>
                                <div class="customer-form__field--wide">
                                    <label for="note" class="customer-form__label">یادداشت سفارش (اختیاری)</label>
                                    <textarea id="note" name="note" rows="3" maxlength="1000"><?= e($old['note']) ?></textarea>
                                </div>
                            </div>
                        </section>

                        <button type="submit" class="mt-6 rounded-xl bg-slate-900 px-7 py-3.5 text-sm font-bold text-white transition hover:bg-slate-700">
                            بررسی نهایی سفارش
                        </button>
                    </form>
                <?php else: ?>
                    <?php
                    $reviewFields = [
                        ['label' => 'نام و نام خانوادگی', 'value' => trim($old['first_name'] . ' ' . $old['last_name'])],
                        ['label' => 'ایمیل', 'value' => $old['email'], 'ltr' => true],
                        ['label' => 'شماره موبایل', 'value' => $old['phone'], 'ltr' => true],
                        ['label' => 'استان', 'value' => $old['province']],
                        ['label' => 'شهر', 'value' => $old['city']],
                        ['label' => 'کد پستی', 'value' => $old['postal_code'], 'ltr' => true],
                        ['label' => 'نشانی', 'value' => $old['address'], 'wide' => true, 'multiline' => true, 'keep' => true],
                    ];

                    if ($old['note'] !== '') {
                        $reviewFields[] = ['label' => 'یادداشت', 'value' => $old['note'], 'wide' => true, 'multiline' => true];
                    }

                    renderInfoPanel(
                        'اطلاعات گیرنده',
                        $reviewFields,
                        '<a href="/shop-project/checkout.php">ویرایش</a>'
                    );
                    ?>

                    <form method="POST" action="/shop-project/order/create.php" class="mt-6 rounded-2xl border border-slate-200 bg-white p-6 sm:p-8">
                        <?= csrfField() ?>
                        <?php foreach ($old as $field => $value): ?>
                            <input type="hidden" name="<?= e($field) ?>" value="<?= e($value) ?>">
                        <?php endforeach; ?>

                        <h2 class="text-base font-bold text-slate-800">روش پرداخت</h2>
                        <p class="mt-3 rounded-xl bg-slate-50 p-4 text-sm leading-7 text-slate-500">
                            پرداخت از طریق درگاه آزمایشی فروشگاه انجام می‌شود و تراکنش بانکی واقعی نیست.
                            پس از ثبت سفارش به صفحه پرداخت هدایت می‌شوید.
                        </p>

                        <button type="submit" class="mt-6 w-full rounded-xl bg-emerald-600 py-4 text-sm font-bold text-white transition hover:bg-emerald-700 sm:w-auto sm:px-10">
                            ثبت سفارش
                        </button>
                    </form>
                <?php endif; ?>
            </div>

            <aside class="h-fit rounded-2xl border border-slate-200 bg-white p-6">
                <h2 class="text-base font-bold text-slate-800">سفارش شما</h2>

                <ul class="mt-4 space-y-3 text-sm">
                    <?php foreach ($items as $item): ?>
                        <li class="flex items-start justify-between gap-3">
                            <span class="min-w-0 flex-1 leading-6 text-slate-600"><?= e($item['name']) ?> <span class="text-slate-400">× <?= (int) $item['cart_quantity'] ?></span></span>
                            <span class="shrink-0 font-bold text-slate-800"><?= number_format(productFinalPrice($item) * (int) $item['cart_quantity']) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>

                <dl class="mt-5 space-y-3 border-t border-slate-100 pt-4 text-sm">
                    <?php if ($totals['discount_savings'] > 0): ?>
                        <div class="flex items-center justify-between">
                            <dt class="text-slate-500">سود تخفیف</dt>
                            <dd class="font-bold text-emerald-600"><?= number_format($totals['discount_savings']) ?> <?= $currencyText ?></dd>
                        </div>
                    <?php endif; ?>

                    <div class="flex items-center justify-between">
                        <dt class="font-bold text-slate-800">مبلغ قابل پرداخت</dt>
                        <dd class="text-lg font-black text-slate-900"><?= number_format($totals['total']) ?> <?= $currencyText ?></dd>
                    </div>
                </dl>
            </aside>
        </div>

    </div>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
