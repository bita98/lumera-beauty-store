<?php

/**
 * Horizontal product rail: up to 4 visible cards, overflow scrolls on one row.
 *
 * @var list<array<string, mixed>> $productRailProducts
 * @var bool $productRailArrows
 */
$productRailProducts = $productRailProducts ?? [];
$productRailArrows = $productRailArrows ?? true;

if ($productRailProducts === []) {
    return;
}

?>
<div class="product-rail">
    <div class="product-rail__viewport" data-product-rail>
        <?php if ($productRailArrows): ?>
            <button type="button" class="product-rail__arrow product-rail__arrow--prev" data-product-rail-prev aria-label="محصولات قبلی">
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <path d="M9 5l7 7-7 7" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </button>
        <?php endif; ?>

        <div class="product-rail__track" data-product-rail-track>
            <?php foreach ($productRailProducts as $productRailRow): ?>
                <?php $product = $productRailRow; ?>
                <div class="product-rail__item">
                    <?php require __DIR__ . '/product-card.php'; ?>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if ($productRailArrows): ?>
            <button type="button" class="product-rail__arrow product-rail__arrow--next" data-product-rail-next aria-label="محصولات بعدی">
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <path d="M15 5l-7 7 7 7" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </button>
        <?php endif; ?>
    </div>
</div>