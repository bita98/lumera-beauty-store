
<?php

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/site-content.php';
require_once __DIR__ . '/includes/seo.php';
require_once __DIR__ . '/includes/homepage-sections.php';
require_once __DIR__ . '/admin/includes/category-helpers.php';

$pageTitle = trim(siteContentRaw('brand_name')) ?: 'LUMÉRA';
$pageDescription = 'فروشگاه اینترنتی LUMÉRA برای محصولات آرایشی و مراقبت پوست؛ کاتالوگ گزیده، پیشنهادها و خرید آنلاین.';
$pageCanonical = '/shop-project/';

$search = trim((string) ($_GET['q'] ?? ''));
$categoryId = filter_input(INPUT_GET, 'category', FILTER_VALIDATE_INT);

if (!$categoryId || $categoryId < 1) {
    $categoryId = 0;
}

$categories = [];
$products = [];
$discountedProducts = [];
$siteBanners = [];
$benefits = [];
$homepageCategorySections = [];
$databaseError = false;

try {
    ensureCategoryImageColumn($pdo);

    $categoryStatement = $pdo->query(
        'SELECT id, name, slug, image
         FROM categories
         WHERE status = 1
         ORDER BY name ASC'
    );
    $categories = $categoryStatement->fetchAll(PDO::FETCH_ASSOC);

    $conditions = ['p.status = 1'];
    $parameters = [];

    if ($search !== '') {
        $conditions[] = '(p.name LIKE :search_name OR p.description LIKE :search_description)';
        $parameters['search_name'] = '%' . $search . '%';
        $parameters['search_description'] = '%' . $search . '%';
    }

    if ($categoryId > 0) {
        $conditions[] = 'p.category_id = :category_id';
        $parameters['category_id'] = $categoryId;
    }

    $whereClause = implode(' AND ', $conditions);

    $productSql = "
        SELECT p.id, p.name, p.slug, p.description, p.price,
               p.discount_price, p.stock, p.image, p.category_id,
               c.name AS category_name
        FROM products p
        LEFT JOIN categories c ON c.id = p.category_id
        WHERE {$whereClause}
        ORDER BY p.id DESC
        LIMIT 8
    ";

    $productStatement = $pdo->prepare($productSql);
    $productStatement->execute($parameters);
    $products = $productStatement->fetchAll(PDO::FETCH_ASSOC);

    $discountStatement = $pdo->query(
        "SELECT p.id, p.name, p.slug, p.description, p.price,
                p.discount_price, p.stock, p.image, p.category_id,
                c.name AS category_name
         FROM products p
         LEFT JOIN categories c ON c.id = p.category_id
         WHERE p.status = 1
           AND p.discount_price IS NOT NULL
           AND p.discount_price > 0
           AND p.discount_price < p.price
         ORDER BY p.id DESC
         LIMIT 4"
    );
    $discountedProducts = $discountStatement->fetchAll(PDO::FETCH_ASSOC);

    $shownProductIds = array_map('intval', array_column($products, 'id'));
    $discountedProducts = array_values(array_filter(
        $discountedProducts,
        static function (array $product) use ($shownProductIds): bool {
            return !in_array((int) $product['id'], $shownProductIds, true);
        }
    ));

    $bannerStatement = $pdo->query(
        "SELECT id, title, subtitle, image, button_text, button_url
         FROM site_banners
         WHERE is_active = 1
         ORDER BY position ASC, id DESC"
    );
    $siteBanners = $bannerStatement->fetchAll(PDO::FETCH_ASSOC);

    $benefitStatement = $pdo->query(
        "SELECT id, title, description, icon
         FROM site_benefits
         WHERE is_active = 1
         ORDER BY position ASC, id ASC"
    );
    $benefits = $benefitStatement->fetchAll(PDO::FETCH_ASSOC);

    $homepageCategorySections = homepageCategorySectionsForStore($pdo);

} catch (PDOException $exception) {
    $databaseError = true;
}

$benefitIcons = [
    'truck' => '🚚',
    'shield-check' => '🛡️',
    'credit-card' => '💳',
    'headphones' => '🎧',
];

require __DIR__ . '/includes/header.php';
?>

<main class="home-main">
    <div class="container">

        <?php if ($siteBanners): ?>
            <?php
            $bannerCount = count($siteBanners);
            $homeH1Assigned = false;
            ?>
            <section
                class="section site-banners<?= $bannerCount > 1 ? ' site-banner-slider' : '' ?>"
                <?php if ($bannerCount > 1): ?>
                    data-banner-slider
                    aria-roledescription="carousel"
                <?php endif; ?>
                aria-label="بنرهای فروشگاه"
            >
                <div class="site-banner-slider__viewport">
                    <div class="site-banner-slider__track" data-banner-track>
                        <?php foreach ($siteBanners as $index => $banner): ?>
                            <?php
                            $headingTag = 'p';
                            if (!$homeH1Assigned && !empty($banner['title'])) {
                                $headingTag = 'h1';
                                $homeH1Assigned = true;
                            }
                            ?>
                            <article
                                class="site-banner site-banner-slider__slide"
                                data-banner-slide
                                <?= $index === 0 ? '' : 'hidden' ?>
                            >
                                <?php if (!empty($banner['image'])): ?>
                                    <img
                                        class="site-banner__image"
                                        src="<?= e($banner['image']) ?>"
                                        alt="<?= e($banner['title']) ?>"
                                    >
                                <?php endif; ?>

                                <div class="site-banner__content">
                                    <?php if (!empty($banner['title'])): ?>
                                        <<?= $headingTag ?> class="site-banner__title"><?= e($banner['title']) ?></<?= $headingTag ?>>
                                    <?php endif; ?>

                                    <?php if (!empty($banner['subtitle'])): ?>
                                        <p class="site-banner__description"><?= nl2br(e($banner['subtitle'])) ?></p>
                                    <?php endif; ?>

                                    <?php if (!empty($banner['button_text']) && !empty($banner['button_url'])): ?>
                                        <a class="button button--primary" href="<?= e($banner['button_url']) ?>">
                                            <?= e($banner['button_text']) ?>
                                            <svg viewBox="0 0 24 24" aria-hidden="true">
                                                <path d="M19 12H5M12 19l-7-7 7-7"/>
                                            </svg>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>

                    <?php if ($bannerCount > 1): ?>
                        <button type="button" class="site-banner-slider__arrow site-banner-slider__arrow--prev" data-banner-prev aria-label="بنر قبلی">
                            <svg viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M9 5l7 7-7 7" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        </button>
                        <button type="button" class="site-banner-slider__arrow site-banner-slider__arrow--next" data-banner-next aria-label="بنر بعدی">
                            <svg viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M15 5l-7 7 7 7" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        </button>
                    <?php endif; ?>
                </div>

                <?php if ($bannerCount > 1): ?>
                    <div class="site-banner-slider__controls" data-banner-controls hidden>
                        <div class="site-banner-slider__dots" data-banner-dots role="tablist" aria-label="انتخاب بنر">
                            <?php foreach ($siteBanners as $index => $banner): ?>
                                <button
                                    type="button"
                                    class="site-banner-slider__dot<?= $index === 0 ? ' is-active' : '' ?>"
                                    data-banner-dot
                                    data-index="<?= $index ?>"
                                    aria-label="بنر <?= $index + 1 ?>"
                                    <?= $index === 0 ? 'aria-current="true"' : '' ?>
                                ></button>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </section>
            <?php if (empty($homeH1Assigned)): ?>
                <h1 class="sr-only"><?= e(trim(siteContentRaw('brand_name')) ?: 'LUMÉRA') ?></h1>
            <?php endif; ?>
        <?php elseif (
            siteText('hero_title_start') !== '' ||
            siteText('hero_description') !== ''
        ): ?>
            <section class="hero" aria-labelledby="hero-title">
                <div class="hero__content">
                    <?php if (siteText('hero_title_start') !== ''): ?>
                        <h1 class="hero__title" id="hero-title">
                            <?= siteText('hero_title_start') ?>
                        </h1>
                    <?php else: ?>
                        <h1 class="sr-only" id="hero-title"><?= e(trim(siteContentRaw('brand_name')) ?: 'LUMÉRA') ?></h1>
                    <?php endif; ?>

                    <?php if (siteText('hero_description') !== ''): ?>
                        <p class="hero__description"><?= nl2br(siteText('hero_description')) ?></p>
                    <?php endif; ?>

                    <?php if (siteText('hero_button_text') !== '' && siteText('hero_button_url') !== ''): ?>
                        <div class="hero__actions">
                            <a href="<?= siteText('hero_button_url') ?>" class="button button--primary">
                                <?= siteText('hero_button_text') ?>
                                <svg viewBox="0 0 24 24" aria-hidden="true">
                                    <path d="M19 12H5M12 19l-7-7 7-7"/>
                                </svg>
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </section>
        <?php endif; ?>

        <?php if (siteSectionEnabled('show_categories_section') && $categories): ?>
            <section class="section" id="categories" aria-labelledby="categories-title">
                <div class="section-heading">
                    <div>
                        <?php if (siteText('categories_title') !== ''): ?>
                            <h2 class="section-heading__title" id="categories-title"><?= siteText('categories_title') ?></h2>
                        <?php endif; ?>

                        <?php if (siteText('categories_description') !== ''): ?>
                            <p class="section-heading__description"><?= siteText('categories_description') ?></p>
                        <?php endif; ?>
                    </div>

                    <a href="/shop-project/categories.php" class="section-heading__link">
                        همه دسته‌بندی‌ها <span aria-hidden="true">←</span>
                    </a>
                </div>

                <div class="category-rail">
                    <div class="category-rail__viewport" data-category-rail>
                        <button
                            type="button"
                            class="category-rail__arrow category-rail__arrow--prev"
                            data-category-rail-prev
                            aria-label="دسته‌بندی‌های قبلی"
                        >
                            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <path d="M9 5l7 7-7 7" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        </button>

                        <div class="category-rail__track" data-category-rail-track role="list">
                            <?php foreach ($categories as $category): ?>
                                <?php
                                $categoryThumbUrl = !empty($category['image'])
                                    ? categoryImageUrl((string) $category['image'])
                                    : '';
                                ?>
                                <a
                                    class="category-rail__card"
                                    role="listitem"
                                    href="/shop-project/products.php?category=<?= (int) $category['id'] ?>"
                                >
                                    <span class="category-rail__visual" aria-hidden="true">
                                        <?php if ($categoryThumbUrl !== ''): ?>
                                            <img
                                                class="category-rail__image"
                                                src="<?= e($categoryThumbUrl) ?>"
                                                alt=""
                                                width="280"
                                                height="280"
                                                loading="lazy"
                                                decoding="async"
                                            >
                                        <?php else: ?>
                                            <span class="category-rail__placeholder">
                                                <svg viewBox="0 0 24 24" aria-hidden="true">
                                                    <rect x="4" y="4" width="6" height="6" rx="1.5"/>
                                                    <rect x="14" y="4" width="6" height="6" rx="1.5"/>
                                                    <rect x="4" y="14" width="6" height="6" rx="1.5"/>
                                                    <rect x="14" y="14" width="6" height="6" rx="1.5"/>
                                                </svg>
                                            </span>
                                        <?php endif; ?>
                                    </span>
                                    <span class="category-rail__name"><?= e($category['name']) ?></span>
                                </a>
                            <?php endforeach; ?>
                        </div>

                        <button
                            type="button"
                            class="category-rail__arrow category-rail__arrow--next"
                            data-category-rail-next
                            aria-label="دسته‌بندی‌های بعدی"
                        >
                            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <path d="M15 5l-7 7 7 7" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        </button>
                    </div>
                </div>
            </section>
        <?php elseif (siteSectionEnabled('show_categories_section')): ?>
            <section class="section" id="categories">
                <p class="products-empty__description">هنوز دسته‌بندی‌ای برای نمایش وجود ندارد.</p>
            </section>
        <?php endif; ?>

        <?php if ($homepageCategorySections): ?>
            <?php foreach ($homepageCategorySections as $section): ?>
                <section class="section home-cat-section" aria-labelledby="home-cat-<?= (int) $section['id'] ?>">
                    <div class="section-heading">
                        <div>
                            <h2 class="section-heading__title" id="home-cat-<?= (int) $section['id'] ?>"><?= e($section['title']) ?></h2>
                        </div>
                        <a href="/shop-project/products.php?category=<?= (int) $section['category_id'] ?>" class="section-heading__link">
                            مشاهده همه <span aria-hidden="true">←</span>
                        </a>
                    </div>

                    <?php
                    $productRailProducts = $section['products'];
                    $productRailArrows = true;
                    require __DIR__ . '/includes/product-rail.php';
                    ?>
                </section>
            <?php endforeach; ?>
        <?php endif; ?>

        <?php if (siteSectionEnabled('show_products_section')): ?>
        <section class="section" id="products" aria-labelledby="products-title">
            <div class="section-heading">
                <div>
                    <h2 class="section-heading__title" id="products-title">
                        <?php if ($search !== ''): ?>
                            نتایج جستجو
                        <?php elseif ($categoryId > 0): ?>
                            محصولات این دسته‌بندی
                        <?php else: ?>
                            <?= siteText('products_title') ?: 'محصولات' ?>
                        <?php endif; ?>
                    </h2>

                    <?php if ($search !== ''): ?>
                        <p class="section-heading__description">
                            نتیجه جستجو برای
                            <?= e($search) ?>
                        </p>
                    <?php elseif (siteText('products_description') !== ''): ?>
                        <p class="section-heading__description"><?= siteText('products_description') ?></p>
                    <?php endif; ?>
                </div>

                <?php if ($search !== '' || $categoryId > 0): ?>
                    <a href="/shop-project/#products" class="section-heading__link">
                        حذف فیلتر
                    </a>
                <?php endif; ?>
            </div>

            <?php if ($databaseError): ?>
                <div class="products-empty">
                    <p class="products-empty__title">خطا در دریافت اطلاعات</p>
                    <p class="products-empty__description">لطفاً کمی بعد دوباره تلاش کنید.</p>
                </div>
            <?php elseif ($products): ?>
                <?php
                $productRailProducts = $products;
                $productRailArrows = true;
                require __DIR__ . '/includes/product-rail.php';
                ?>
            <?php else: ?>
                <div class="products-empty">
                    <h3 class="products-empty__title">محصولی پیدا نشد</h3>
                    <p class="products-empty__description">محصول دیگری را جستجو کنید یا فیلتر را حذف کنید.</p>
                </div>
            <?php endif; ?>
        </section>
        <?php endif; ?>

        <?php if (siteSectionEnabled('show_discounted_section') && $discountedProducts): ?>
            <?php if (
                siteText('offers_title') !== '' ||
                siteText('offers_description') !== ''
            ): ?>
                <section class="promo-banner" id="offers" aria-labelledby="offers-title">
                    <div class="promo-banner__content">
                        <?php if (siteText('offers_title') !== ''): ?>
                            <h2 class="promo-banner__title" id="offers-title"><?= siteText('offers_title') ?></h2>
                        <?php endif; ?>

                        <?php if (siteText('offers_description') !== ''): ?>
                            <p class="promo-banner__description"><?= siteText('offers_description') ?></p>
                        <?php endif; ?>
                    </div>
                </section>
            <?php endif; ?>

            <section class="section" aria-labelledby="discounted-title">
                <div class="section-heading">
                    <div>
                        <?php if (siteText('discounted_title') !== ''): ?>
                            <h2 class="section-heading__title" id="discounted-title"><?= siteText('discounted_title') ?></h2>
                        <?php endif; ?>

                        <?php if (siteText('discounted_description') !== ''): ?>
                            <p class="section-heading__description"><?= siteText('discounted_description') ?></p>
                        <?php endif; ?>
                    </div>
                    <a href="/shop-project/offers.php" class="section-heading__link">
                        همه پیشنهادها <span aria-hidden="true">←</span>
                    </a>
                </div>

                <?php
                $productRailProducts = $discountedProducts;
                $productRailArrows = true;
                require __DIR__ . '/includes/product-rail.php';
                ?>
            </section>
        <?php endif; ?>

        <?php if ($benefits): ?>
            <section class="benefits" id="why-us">
                <?php foreach ($benefits as $benefit): ?>
                    <?php
                    $iconName = trim((string) ($benefit['icon'] ?? ''));
                    $iconCharacter = $benefitIcons[$iconName] ?? '';
                    ?>

                    <article class="benefit">
                        <?php if ($iconCharacter !== ''): ?>
                            <span class="benefit__icon" aria-hidden="true">
                                <?= $iconCharacter ?>
                            </span>
                        <?php endif; ?>

                        <div>
                            <?php if (!empty($benefit['title'])): ?>
                                <h2 class="benefit__title"><?= e($benefit['title']) ?></h2>
                            <?php endif; ?>

                            <?php if (!empty($benefit['description'])): ?>
                                <p class="benefit__description"><?= e($benefit['description']) ?></p>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </section>
        <?php endif; ?>

    </div>
</main>

<?php if (count($siteBanners) > 1): ?>
    <script src="/shop-project/assets/js/banner-slider.js" defer></script>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>