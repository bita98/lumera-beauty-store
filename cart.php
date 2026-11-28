<?php

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/site-content.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/cart.php';

$pageTitle = 'سبد خرید';
$pageRobots = 'noindex, nofollow';
$pageCanonical = '/shop-project/cart.php';

$items = cartItems($pdo);
$totals = cartTotals($items);
$currencyText = siteText('currency') ?: 'تومان';

require __DIR__ . '/includes/header.php';
?>

<main class="bg-slate-50">
    <div class="mx-auto max-w-7xl px-4 py-8">

        <nav class="mb-4 flex items-center gap-2 text-xs text-slate-500" aria-label="مسیر صفحه">
            <a href="/shop-project/" class="hover:text-slate-800">خانه</a>
            <span aria-hidden="true">/</span>
            <span class="font-semibold text-slate-700">سبد خرید</span>
        </nav>

        <h1 class="mb-8 text-2xl font-black text-slate-900">سبد خرید</h1>

        <?php if ($items): ?>
            <div class="grid gap-8 lg:grid-cols-3">

                <div class="space-y-4 lg:col-span-2">
                    <?php foreach ($items as $item): ?>
                        <?php
                        $finalPrice = productFinalPrice($item);
                        $discountPercent = productDiscountPercent($item);
                        $quantity = (int) $item['cart_quantity'];
                        $stock = (int) $item['stock'];
                        ?>
                        <article class="flex flex-col gap-4 rounded-2xl border border-slate-200 bg-white p-4 sm:flex-row sm:items-center">
                            <a href="<?= e(productPublicUrl($item)) ?>" class="h-24 w-24 shrink-0 overflow-hidden rounded-xl bg-slate-50">
                                <?php if (trim((string) $item['image']) !== ''): ?>
                                    <img src="<?= e(productImage($item['image'])) ?>" alt="<?= e($item['name']) ?>" class="h-full w-full object-cover">
                                <?php else: ?>
                                    <span class="flex h-full w-full items-center justify-center">
                                        <svg viewBox="0 0 24 24" fill="none" class="h-10 w-10 text-slate-300" stroke="currentColor" stroke-width="1.3">
                                            <rect x="3" y="3" width="18" height="18" rx="2"/>
                                            <circle cx="8.5" cy="8.5" r="1.5"/>
                                            <path d="m21 15-5-5L5 21"/>
                                        </svg>
                                    </span>
                                <?php endif; ?>
                            </a>

                            <div class="min-w-0 flex-1">
                                <a href="<?= e(productPublicUrl($item)) ?>" class="block font-bold text-slate-800 hover:text-slate-500"><?= e($item['name']) ?></a>

                                <?php if (!empty($item['category_name'])): ?>
                                    <p class="mt-1 text-xs text-slate-400"><?= e($item['category_name']) ?></p>
                                <?php endif; ?>

                                <div class="mt-2 flex items-center gap-2 text-sm">
                                    <?php if ($discountPercent > 0): ?>
                                        <span class="text-xs text-slate-400 line-through"><?= number_format((float) $item['price']) ?></span>
                                        <span class="rounded bg-rose-50 px-1.5 py-0.5 text-xs font-bold text-rose-600"><?= $discountPercent ?>٪</span>
                                    <?php endif; ?>
                                    <span class="font-black text-slate-900"><?= number_format($finalPrice) ?> <?= $currencyText ?></span>
                                </div>
                            </div>

                            <div class="flex items-center gap-3">
                                <form method="POST" action="/shop-project/cart/update.php" class="flex items-center rounded-xl border border-slate-200">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="product_id" value="<?= (int) $item['id'] ?>">
                                    <button type="submit" name="quantity" value="<?= $quantity + 1 ?>" class="px-3 py-2 text-lg font-bold text-slate-500 hover:text-slate-800" aria-label="افزایش تعداد" <?= $quantity >= $stock ? 'disabled' : '' ?>>+</button>
                                    <span class="min-w-10 text-center text-sm font-bold" aria-label="تعداد"><?= $quantity ?></span>
                                    <?php if ($quantity > 1): ?>
                                        <button type="submit" name="quantity" value="<?= $quantity - 1 ?>" class="px-3 py-2 text-lg font-bold text-slate-500 hover:text-slate-800" aria-label="کاهش تعداد">−</button>
                                    <?php else: ?>
                                        <button type="submit" name="quantity" value="0" class="px-3 py-2 text-lg font-bold text-rose-400 hover:text-rose-600" aria-label="حذف محصول">×</button>
                                    <?php endif; ?>
                                </form>

                                <form method="POST" action="/shop-project/cart/update.php">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="product_id" value="<?= (int) $item['id'] ?>">
                                    <input type="hidden" name="quantity" value="0">
                                    <button type="submit" class="rounded-lg border border-slate-200 p-2 text-slate-400 transition hover:border-rose-200 hover:text-rose-600" aria-label="حذف از سبد">
                                        <svg viewBox="0 0 24 24" fill="none" class="h-4 w-4" stroke="currentColor" stroke-width="1.8">
                                            <path d="M3 6h18M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2m3 0v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6"/>
                                        </svg>
                                    </button>
                                </form>
                            </div>
                        </article>
                    <?php endforeach; ?>

                    <div class="flex justify-between">
                        <a href="/shop-project/products.php" class="text-sm font-semibold text-slate-500 hover:text-slate-800">← ادامه خرید</a>
                        <form method="POST" action="/shop-project/cart/update.php" onsubmit="return confirm('کل سبد خرید حذف شود؟');">
                            <?= csrfField() ?>
                            <input type="hidden" name="clear_cart" value="1">
                            <button type="submit" class="text-sm font-semibold text-rose-500 hover:text-rose-700">خالی کردن سبد</button>
                        </form>
                    </div>
                </div>

                <aside class="h-fit rounded-2xl border border-slate-200 bg-white p-6">
                    <h2 class="text-base font-bold text-slate-800">خلاصه سفارش</h2>

                    <dl class="mt-5 space-y-3 text-sm">
                        <div class="flex items-center justify-between">
                            <dt class="text-slate-500">تعداد اقلام</dt>
                            <dd class="font-bold text-slate-800"><?= number_format($totals['items_count']) ?> عدد</dd>
                        </div>

                        <?php if ($totals['discount_savings'] > 0): ?>
                            <div class="flex items-center justify-between">
                                <dt class="text-slate-500">سود شما از تخفیف</dt>
                                <dd class="font-bold text-emerald-600"><?= number_format($totals['discount_savings']) ?> <?= $currencyText ?></dd>
                            </div>
                        <?php endif; ?>

                        <div class="border-t border-slate-100 pt-3">
                            <div class="flex items-center justify-between">
                                <dt class="font-bold text-slate-800">مبلغ قابل پرداخت</dt>
                                <dd class="text-lg font-black text-slate-900"><?= number_format($totals['total']) ?> <?= $currencyText ?></dd>
                            </div>
                        </div>
                    </dl>

                    <a href="/shop-project/checkout.php" class="cart-checkout-link">
                        ادامه و تسویه‌حساب
                    </a>
                </aside>
            </div>
        <?php else: ?>
            <div class="products-empty">
                <h2 class="products-empty__title">سبد خرید شما خالی است</h2>
                <p class="products-empty__description">برای خرید، محصولات را به سبد اضافه کنید.</p>
                <a href="/shop-project/products.php" class="button button--primary mt-6">مشاهده محصولات</a>
            </div>
        <?php endif; ?>

    </div>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
