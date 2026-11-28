<?php

/**
 * Vertical multi-column product grid for listing pages.
 *
 * @var list<array<string, mixed>> $productGridProducts
 */
$productGridProducts = $productGridProducts ?? [];

if ($productGridProducts === []) {
    return;
}

$productGridSnapshot = $product ?? null;
?>
<div class="product-grid">
    <?php foreach ($productGridProducts as $productGridRow): ?>
        <?php $product = $productGridRow; ?>
        <div class="product-grid__item">
            <?php require __DIR__ . '/product-card.php'; ?>
        </div>
    <?php endforeach; ?>
</div>
<?php
if ($productGridSnapshot !== null) {
    $product = $productGridSnapshot;
}
unset($productGridSnapshot, $productGridRow);
