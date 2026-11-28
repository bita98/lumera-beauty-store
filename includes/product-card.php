<?php

require_once __DIR__ . '/site-content.php';
require_once __DIR__ . '/helpers.php';

$productName = (string) ($product['name'] ?? '');
$productImage = productImage($product['image'] ?? '');
$productPrice = (float) ($product['price'] ?? 0);
$productId = (int) ($product['id'] ?? 0);
$productUrl = productPublicUrl($product);
$inStock = productInStock($product);

if ($productName === '') {
    $productName = 'محصول';
}

$finalPrice = productFinalPrice($product);
$discountPercent = productDiscountPercent($product);

$detailsText = 'جزئیات';
$currencyText = 'تومان';
$discountText = 'تخفیف';
?>

<article class="overflow-hidden rounded-2xl border border-slate-200 bg-white transition hover:-translate-y-1 hover:shadow-lg<?= $inStock ? '' : ' opacity-80' ?>">

    <a href="<?= e($productUrl) ?>" class="relative block aspect-square overflow-hidden bg-slate-50">

        <?php if ($productImage !== ''): ?>
            <img
                src="<?= e($productImage) ?>"
                alt="<?= e($productName) ?>"
                class="h-full w-full object-cover<?= $inStock ? '' : ' grayscale' ?>"
                loading="lazy"
            >
        <?php else: ?>
            <div class="flex h-full w-full items-center justify-center">
                <svg viewBox="0 0 24 24" fill="none" class="h-16 w-16 text-slate-300" stroke="currentColor" stroke-width="1.3">
                    <rect x="3" y="3" width="18" height="18" rx="2"/>
                    <circle cx="8.5" cy="8.5" r="1.5"/>
                    <path d="m21 15-5-5L5 21"/>
                </svg>
            </div>
        <?php endif; ?>

        <?php if (!$inStock): ?>
            <span class="absolute right-3 top-3 rounded-lg bg-slate-700 px-2.5 py-1 text-xs font-bold text-white">ناموجود</span>
        <?php elseif ($discountPercent > 0 && $discountText !== ''): ?>
            <span class="absolute right-3 top-3 rounded-lg bg-rose-600 px-2.5 py-1 text-xs font-bold text-white">
                <?= $discountPercent ?>٪ <?= $discountText ?>
            </span>
        <?php endif; ?>

    </a>

    <div class="p-4">

        <a href="<?= e($productUrl) ?>" class="line-clamp-2 min-h-12 font-bold text-slate-800 hover:text-slate-500">
            <?= e($productName) ?>
        </a>

        <div class="mt-4 flex items-end justify-between gap-3">

            <div>
                <?php if ($discountPercent > 0): ?>
                    <p class="text-xs text-slate-400 line-through">
                        <?= number_format($productPrice) ?>
                        <?= $currencyText ?>
                    </p>
                <?php endif; ?>

                <p class="mt-1 font-black text-slate-900">
                    <?= number_format($finalPrice) ?>
                    <?= $currencyText ?>
                </p>
            </div>

            <a
                href="<?= e($productUrl) ?>"
                class="shrink-0 rounded-lg border border-slate-200 px-3 py-2 text-xs font-semibold hover:bg-slate-50"
                aria-label="<?= e($detailsText) ?>"
            >
                <?= $detailsText ?>
            </a>

        </div>
    </div>
</article>
