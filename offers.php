<?php

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/site-content.php';

$pageTitle = 'پیشنهادها و تخفیف‌ها | LUMÉRA';
$pageDescription = 'محصولات دارای تخفیف و پیشنهادهای جاری فروشگاه LUMÉRA را در یک صفحه ببینید.';
$pageCanonical = '/shop-project/offers.php';

$discountedProducts = [];
$databaseError = false;

try {
    $statement = $pdo->query(
        'SELECT p.id, p.name, p.slug, p.description, p.price,
                p.discount_price, p.stock, p.image, p.category_id,
                c.name AS category_name
         FROM products p
         LEFT JOIN categories c ON c.id = p.category_id
         WHERE p.status = 1
           AND p.discount_price IS NOT NULL
           AND p.discount_price > 0
           AND p.discount_price < p.price
         ORDER BY ((p.price - p.discount_price) / NULLIF(p.price, 0)) DESC, p.id DESC
         LIMIT 24'
    );
    $discountedProducts = $statement->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $exception) {
    $databaseError = true;
}

require __DIR__ . '/includes/header.php';
?>

<main class="bg-slate-50">
    <div class="mx-auto max-w-7xl px-4 py-8">

        <nav class="mb-4 flex items-center gap-2 text-xs text-slate-500" aria-label="مسیر صفحه">
            <a href="/shop-project/" class="hover:text-slate-800">خانه</a>
            <span aria-hidden="true">/</span>
            <span class="font-semibold text-slate-700">پیشنهادها و تخفیف‌ها</span>
        </nav>

        <div class="mb-8">
            <h1 class="text-2xl font-black text-slate-900"><?= siteText('offers_title') ?: 'پیشنهادهای ویژه' ?></h1>
            <?php if (siteText('offers_description') !== ''): ?>
                <p class="mt-2 text-sm text-slate-500"><?= siteText('offers_description') ?></p>
            <?php endif; ?>
        </div>

        <?php if ($databaseError): ?>
            <div class="rounded-2xl border border-rose-200 bg-rose-50 p-6 text-center text-sm text-rose-700">
                دریافت محصولات تخفیف‌دار انجام نشد. لطفاً بعداً تلاش کنید.
            </div>
        <?php elseif ($discountedProducts): ?>
            <?php
            $productGridProducts = $discountedProducts;
            require __DIR__ . '/includes/product-grid.php';
            ?>
        <?php else: ?>
            <div class="products-empty">
                <h2 class="products-empty__title">فعلاً محصول تخفیف‌داری نداریم</h2>
                <p class="products-empty__description">به‌زودی با پیشنهادهای ویژه برگردید.</p>
                <a href="/shop-project/products.php" class="button button--primary mt-6">مشاهده همه محصولات</a>
            </div>
        <?php endif; ?>

    </div>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
