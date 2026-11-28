<?php

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/site-content.php';

$pageTitle = 'دسته‌بندی‌ها | LUMÉRA';
$pageDescription = 'دسته‌بندی‌های مراقبت پوست و آرایش فروشگاه LUMÉRA را مرور کنید و وارد کاتالوگ هر گروه شوید.';
$pageCanonical = '/shop-project/categories.php';

$categories = [];
$databaseError = false;

try {
    $statement = $pdo->query(
        'SELECT c.id, c.name, c.image,
                (SELECT COUNT(*)
                 FROM products p
                 WHERE p.category_id = c.id AND p.status = 1) AS product_count
         FROM categories c
         WHERE c.status = 1
         ORDER BY c.name ASC'
    );
    $categories = $statement->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $exception) {
    $databaseError = true;
}

require __DIR__ . '/includes/header.php';
?>

<main class="categories-page">
    <div class="container categories-page__wrap">

        <nav class="categories-page__breadcrumb" aria-label="مسیر صفحه">
            <a href="/shop-project/" class="categories-page__breadcrumb-link">خانه</a>
            <span class="categories-page__breadcrumb-sep" aria-hidden="true">/</span>
            <span class="categories-page__breadcrumb-current">دسته‌بندی‌ها</span>
        </nav>

        <header class="categories-page__intro">
            <p class="categories-page__eyebrow"><?= e(siteText('brand_name')) ?></p>
            <h1 class="categories-page__title">دسته‌بندی محصولات</h1>
            <p class="categories-page__lead">کالکشن‌های ما را مرور کنید و محصولات هر دسته را یکجا ببینید.</p>
        </header>

        <?php if ($databaseError): ?>
            <div class="categories-page__alert" role="alert">
                دریافت دسته‌بندی‌ها انجام نشد. لطفاً بعداً تلاش کنید.
            </div>
        <?php elseif ($categories): ?>
            <ul class="categories-page__grid" role="list">
                <?php foreach ($categories as $category): ?>
                    <?php
                    $categoryThumbUrl = !empty($category['image'])
                        ? categoryImageUrl((string) $category['image'])
                        : '';
                    $productCount = (int) ($category['product_count'] ?? 0);
                    ?>
                    <li class="categories-page__item" role="listitem">
                        <a
                            class="category-tile"
                            href="/shop-project/products.php?category=<?= (int) $category['id'] ?>"
                        >
                            <span class="category-tile__visual" aria-hidden="true">
                                <?php if ($categoryThumbUrl !== ''): ?>
                                    <img
                                        class="category-tile__image"
                                        src="<?= e($categoryThumbUrl) ?>"
                                        alt=""
                                        width="400"
                                        height="400"
                                        loading="lazy"
                                        decoding="async"
                                    >
                                <?php else: ?>
                                    <span class="category-tile__placeholder">
                                        <svg viewBox="0 0 24 24" aria-hidden="true">
                                            <rect x="3" y="3" width="18" height="18" rx="4"/>
                                            <path d="M8 12h8M12 8v8"/>
                                        </svg>
                                    </span>
                                <?php endif; ?>
                            </span>
                            <span class="category-tile__body">
                                <span class="category-tile__name"><?= e($category['name']) ?></span>
                                <?php if ($productCount > 0): ?>
                                    <span class="category-tile__meta"><?= number_format($productCount) ?> محصول</span>
                                <?php endif; ?>
                            </span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <div class="products-empty">
                <h2 class="products-empty__title">دسته‌بندی‌ای وجود ندارد</h2>
                <p class="products-empty__description">هنوز دسته‌بندی فعالی برای نمایش ثبت نشده است.</p>
                <a href="/shop-project/products.php" class="button button--primary mt-6">مشاهده همه محصولات</a>
            </div>
        <?php endif; ?>

    </div>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>