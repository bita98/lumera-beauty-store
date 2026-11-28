<?php

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/seo.php';
require_once __DIR__ . '/includes/site-content.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/product-attributes.php';
require_once __DIR__ . '/includes/product-related.php';
require_once __DIR__ . '/includes/product-images.php';
require_once __DIR__ . '/includes/product-reviews.php';

$productId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$slugParam = isset($_GET['slug']) ? trim((string) $_GET['slug']) : '';

if (($slugParam === '') && (!$productId || $productId < 1)) {
    http_response_code(404);
    $pageTitle = 'محصول پیدا نشد';
    $pageRobots = 'noindex, nofollow';
    require __DIR__ . '/includes/header.php';
    echo '<main class="bg-slate-50"><div class="mx-auto max-w-7xl px-4 py-16"><div class="products-empty"><h1 class="products-empty__title">محصول پیدا نشد</h1><p class="products-empty__description">آدرس واردشده معتبر نیست یا محصول حذف شده است.</p><a href="/shop-project/products.php" class="button button--primary mt-6">بازگشت به فهرست محصولات</a></div></div></main>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

$product = null;
$relatedProducts = [];
$productAttributes = [];
$productAttributeListItems = [];
$productGalleryImages = [];
$productReviews = [];
$productReviewsSummary = ['count' => 0, 'average' => 0.0];
$customerProductReview = null;

$productSelect = 'SELECT p.id, p.name, p.seo_name, p.slug, p.description, p.price,
                p.discount_price, p.stock, p.image, p.category_id,
                c.name AS category_name
         FROM products p
         LEFT JOIN categories c ON c.id = p.category_id';

try {
    if ($slugParam !== '') {
        $statement = $pdo->prepare(
            $productSelect . '
         WHERE p.slug = :slug AND p.status = 1
         LIMIT 1'
        );
        $statement->execute(['slug' => $slugParam]);
        $product = $statement->fetch(PDO::FETCH_ASSOC) ?: null;
        $productId = $product ? (int) $product['id'] : 0;
    } else {
        $statement = $pdo->prepare(
            $productSelect . '
         WHERE p.id = :id AND p.status = 1
         LIMIT 1'
        );
        $statement->execute(['id' => $productId]);
        $product = $statement->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    if ($product) {
        $relatedProducts = fetchManualRelatedProducts($pdo, $productId);
        $productAttributes = fetchProductAttributes($pdo, $productId);
        $productAttributeListItems = fetchProductAttributeListItems($pdo, $productId);
        $productGalleryImages = fetchProductGalleryForStorefront($pdo, $productId);

        foreach ($productGalleryImages as $galleryImage) {
            if (!empty($galleryImage['is_primary'])) {
                $product['image'] = $galleryImage['filename'];
                break;
            }
        }
    }
} catch (PDOException $exception) {
    $product = null;
}

if (!$product) {
    http_response_code(404);
    $pageTitle = 'محصول پیدا نشد';
    $pageRobots = 'noindex, nofollow';
    require __DIR__ . '/includes/header.php';
    echo '<main class="bg-slate-50"><div class="mx-auto max-w-7xl px-4 py-16"><div class="products-empty"><h1 class="products-empty__title">محصول پیدا نشد</h1><p class="products-empty__description">این محصول وجود ندارد یا از فروشگاه حذف شده است.</p><a href="/shop-project/products.php" class="button button--primary mt-6">بازگشت به فهرست محصولات</a></div></div></main>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

storefrontRedirectToCanonical(productPublicUrl($product), ['added']);

$brandNameRaw = trim(siteContentRaw('brand_name')) ?: 'LUMÉRA';
$pageTitle = (string) $product['name'] . ' | ' . $brandNameRaw;
$pageDescription = storefrontMetaDescriptionFromText((string) ($product['description'] ?? ''));

if ($pageDescription === '') {
    $pageDescription = 'خرید ' . $product['name'] . ' از فروشگاه ' . $brandNameRaw . '.';
}

$pageCanonical = productPublicUrl($product);
$pageOgType = 'product';
$pageOgImage = productImage($product['image'] ?? '');

$productName = $product['name'];
$productGalleryImages = $productGalleryImages ?? [];
$productImage = productImage($product['image'] ?? '');

foreach ($productGalleryImages as $galleryImage) {
    if (!empty($galleryImage['is_primary']) && !empty($galleryImage['url'])) {
        $productImage = $galleryImage['url'];
        break;
    }
}

if ($productImage === '' && $productGalleryImages !== []) {
    $productImage = (string) ($productGalleryImages[0]['url'] ?? '');
}
$productPrice = (float) $product['price'];
$finalPrice = productFinalPrice($product);
$discountPercent = productDiscountPercent($product);
$inStock = productInStock($product);
$stock = (int) $product['stock'];
$currencyText = 'تومان';

try {
    ensureProductReviewsTable($pdo);
    $productReviews = fetchApprovedProductReviews($pdo, (int) $product['id']);
    $productReviewsSummary = fetchApprovedProductReviewsSummary($pdo, (int) $product['id']);
} catch (PDOException $exception) {
    $productReviews = [];
    $productReviewsSummary = ['count' => 0, 'average' => 0.0];
}

$cartNotice = '';
if (isset($_GET['added'])) {
    $cartNotice = 'محصول به سبد خرید اضافه شد.';
} elseif (isset($_GET['stock_limited'])) {
    $cartNotice = 'تعداد درخواستی بیشتر از موجودی انبار بود و به حداکثر موجودی تنظیم شد.';
} elseif (isset($_GET['error'])) {
    $cartNotice = 'افزودن به سبد خرید انجام نشد. لطفاً دوباره تلاش کنید.';
}

$reviewUserId = (int) ($_SESSION['user_id'] ?? 0);
$reviewIsLoggedIn = $reviewUserId > 0;
$reviewNotice = '';
$reviewErrors = [];
$reviewFormRating = 5;
$reviewFormComment = '';
$reviewHadPostedValues = false;
$canSubmitReview = false;
$canEditPendingReview = false;
$reviewLoginUrl = '/shop-project/auth/login.php';
$reviewRegisterUrl = '/shop-project/auth/register.php';

if ($reviewIsLoggedIn) {
    try {
        $customerProductReview = fetchCustomerProductReview($pdo, (int) $product['id'], $reviewUserId);
    } catch (PDOException $exception) {
        $customerProductReview = null;
    }
}

if (!empty($_SESSION['product_review_errors']) && is_array($_SESSION['product_review_errors'])) {
    $reviewErrors = array_values(array_filter(array_map('strval', $_SESSION['product_review_errors'])));
}
unset($_SESSION['product_review_errors']);

if (!empty($_SESSION['product_review_old']) && is_array($_SESSION['product_review_old'])) {
    $reviewHadPostedValues = true;
    $oldRating = filter_var($_SESSION['product_review_old']['rating'] ?? null, FILTER_VALIDATE_INT);
    if ($oldRating !== false && $oldRating >= 1 && $oldRating <= 5) {
        $reviewFormRating = $oldRating;
    }
    $reviewFormComment = trim((string) ($_SESSION['product_review_old']['comment'] ?? ''));
}
unset($_SESSION['product_review_old']);

if (isset($_GET['review'])) {
    if ($_GET['review'] === 'submitted') {
        $reviewNotice = 'نظر شما ثبت شد و پس از تأیید نمایش داده می‌شود.';
    } elseif ($_GET['review'] === 'updated') {
        $reviewNotice = 'نظر شما ویرایش شد و پس از تأیید نمایش داده می‌شود.';
    }
}

$customerReviewStatus = strtolower(trim((string) ($customerProductReview['status'] ?? '')));
$wantsReviewEditor = isset($_GET['edit_review']) && (string) $_GET['edit_review'] === '1';

if ($reviewHadPostedValues && $customerReviewStatus === 'pending') {
    $wantsReviewEditor = true;
}

$reviewEditUrl = productPublicUrl($product);
$reviewEditUrl .= (str_contains($reviewEditUrl, '?') ? '&' : '?') . 'edit_review=1#product-reviews';

if ($reviewIsLoggedIn && $customerProductReview === null) {
    $canSubmitReview = true;
} elseif ($reviewIsLoggedIn && $customerReviewStatus === 'pending') {
    $canEditPendingReview = true;
    $canSubmitReview = $wantsReviewEditor;
    if ($canSubmitReview && !$reviewHadPostedValues) {
        $reviewFormComment = (string) ($customerProductReview['comment'] ?? '');
        $existingRating = (int) ($customerProductReview['rating'] ?? 5);
        if ($existingRating >= 1 && $existingRating <= 5) {
            $reviewFormRating = $existingRating;
        }
    }
}

require __DIR__ . '/includes/header.php';
?>

<main class="bg-slate-50">
    <div class="mx-auto max-w-7xl px-4 py-8">

        <nav class="mb-6 flex flex-wrap items-center gap-2 text-xs text-slate-500" aria-label="مسیر صفحه">
            <a href="/shop-project/" class="hover:text-slate-800">خانه</a>
            <span aria-hidden="true">/</span>
            <a href="/shop-project/products.php" class="hover:text-slate-800">فهرست محصولات</a>
            <?php if (!empty($product['category_name'])): ?>
                <span aria-hidden="true">/</span>
                <a href="/shop-project/products.php?category=<?= (int) $product['category_id'] ?>" class="hover:text-slate-800"><?= e($product['category_name']) ?></a>
            <?php endif; ?>
            <span aria-hidden="true">/</span>
            <span class="font-semibold text-slate-700"><?= e($productName) ?></span>
        </nav>

        <?php if ($cartNotice !== ''): ?>
            <div class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">
                <?= e($cartNotice) ?>
                <?php if (isset($_GET['added'])): ?>
                    <a href="/shop-project/cart.php" class="mr-2 font-bold underline">مشاهده سبد خرید</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <div class="grid gap-8 lg:grid-cols-2">

            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
                <?php if ($productImage !== ''): ?>
                    <div class="product-gallery" data-product-gallery>
                        <div class="relative aspect-square">
                            <button
                                type="button"
                                class="product-gallery__zoom"
                                data-product-gallery-open
                                aria-label="بزرگ‌نمایی تصویر"
                            >
                                <img
                                    src="<?= e($productImage) ?>"
                                    alt="<?= e($productName) ?>"
                                    class="product-gallery__main h-full w-full object-cover<?= $inStock ? '' : ' grayscale' ?>"
                                    data-product-gallery-main
                                >
                            </button>

                            <?php if (!$inStock): ?>
                                <span class="absolute right-4 top-4 rounded-lg bg-slate-700 px-3 py-1.5 text-sm font-bold text-white">ناموجود</span>
                            <?php elseif ($discountPercent > 0): ?>
                                <span class="absolute right-4 top-4 rounded-lg bg-rose-600 px-3 py-1.5 text-sm font-bold text-white"><?= $discountPercent ?>٪ تخفیف</span>
                            <?php endif; ?>
                        </div>

                        <?php if (count($productGalleryImages) > 1): ?>
                            <div class="product-gallery__thumbs" role="tablist" aria-label="تصاویر محصول">
                                <?php foreach ($productGalleryImages as $galleryIndex => $galleryImage): ?>
                                    <?php
                                    $galleryUrl = (string) ($galleryImage['url'] ?? '');
                                    $isActive = !empty($galleryImage['is_primary']) || ($galleryIndex === 0 && $productImage === $galleryUrl);
                                    ?>
                                    <button
                                        type="button"
                                        class="product-gallery__thumb<?= $isActive ? ' is-active' : '' ?>"
                                        data-product-gallery-thumb
                                        data-gallery-src="<?= e($galleryUrl) ?>"
                                        aria-label="نمایش تصویر <?= (int) ($galleryIndex + 1) ?>"
                                        aria-selected="<?= $isActive ? 'true' : 'false' ?>"
                                    >
                                        <?php if ($galleryUrl !== ''): ?>
                                            <img src="<?= e($galleryUrl) ?>" alt="" class="h-full w-full object-cover">
                                        <?php endif; ?>
                                    </button>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <div class="relative aspect-square">
                        <div class="flex h-full w-full items-center justify-center bg-slate-50">
                            <svg viewBox="0 0 24 24" fill="none" class="h-24 w-24 text-slate-300" stroke="currentColor" stroke-width="1.3">
                                <rect x="3" y="3" width="18" height="18" rx="2"/>
                                <circle cx="8.5" cy="8.5" r="1.5"/>
                                <path d="m21 15-5-5L5 21"/>
                            </svg>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <div class="flex flex-col rounded-2xl border border-slate-200 bg-white p-6 sm:p-8">
                <?php if (!empty($product['category_name'])): ?>
                    <a href="/shop-project/products.php?category=<?= (int) $product['category_id'] ?>" class="mb-3 inline-block w-fit rounded-lg bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600 hover:bg-slate-200">
                        <?= e($product['category_name']) ?>
                    </a>
                <?php endif; ?>

                <div class="w-full text-right">
                    <h1 class="text-2xl font-black leading-relaxed text-slate-900 sm:text-3xl"><?= e($productName) ?></h1>
                    <?php
                    $productSeoName = trim((string) ($product['seo_name'] ?? ''));
                    if ($productSeoName !== ''):
                    ?>
                        <p class="mt-1 text-sm font-normal leading-snug text-slate-400 sm:mt-1.5 sm:text-[0.9375rem]"><?= e($productSeoName) ?></p>
                    <?php endif; ?>
                </div>

                <div class="mt-6 flex items-end gap-4">
                    <?php if ($discountPercent > 0): ?>
                        <p class="text-sm text-slate-400 line-through"><?= number_format($productPrice) ?> <?= $currencyText ?></p>
                    <?php endif; ?>
                    <p class="text-3xl font-black text-slate-900"><?= number_format($finalPrice) ?> <span class="text-base font-bold text-slate-500"><?= $currencyText ?></span></p>
                </div>

                <div class="mt-5 flex items-center gap-2 text-sm">
                    <?php if ($inStock): ?>
                        <span class="inline-flex h-2.5 w-2.5 rounded-full bg-emerald-500" aria-hidden="true"></span>
                        <span class="font-semibold text-emerald-600">موجود در انبار</span>
                        <?php if ($stock <= 5): ?>
                            <span class="text-rose-600">(تنها <?= $stock ?> عدد باقی مانده)</span>
                        <?php endif; ?>
                    <?php else: ?>
                        <span class="inline-flex h-2.5 w-2.5 rounded-full bg-rose-500" aria-hidden="true"></span>
                        <span class="font-semibold text-rose-600">ناموجود</span>
                    <?php endif; ?>
                </div>

                <?php if ($inStock): ?>
                    <form method="POST" action="/shop-project/cart/add.php" class="mt-8 flex flex-col gap-3 sm:flex-row">
                        <?= csrfField() ?>
                        <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
                        <input type="hidden" name="redirect" value="product">

                        <div class="flex items-center rounded-xl border border-slate-200">
                            <button type="button" data-quantity-step="-1" class="px-4 py-3 text-lg font-bold text-slate-500 hover:text-slate-800" aria-label="کاهش تعداد">−</button>
                            <input type="number" name="quantity" value="1" min="1" max="<?= $stock ?>" class="w-14 border-0 bg-transparent p-0 text-center text-sm font-bold outline-none" aria-label="تعداد">
                            <button type="button" data-quantity-step="1" class="px-4 py-3 text-lg font-bold text-slate-500 hover:text-slate-800" aria-label="افزایش تعداد">+</button>
                        </div>

                        <button type="submit" class="flex-1 rounded-xl bg-slate-900 px-6 py-3.5 text-sm font-bold text-white transition hover:bg-slate-700">
                            افزودن به سبد خرید
                        </button>
                    </form>
                <?php else: ?>
                    <div class="mt-8 rounded-xl border border-slate-200 bg-slate-50 px-6 py-4 text-sm text-slate-500">
                        این محصول فعلاً موجود نیست؛ به‌زودی تکمیل می‌شود.
                    </div>
                <?php endif; ?>

                <?php if (trim((string) $product['description']) !== ''): ?>
                    <div class="mt-8 border-t border-slate-100 pt-6">
                        <h2 class="mb-3 text-base font-bold text-slate-800">توضیحات محصول</h2>
                        <p class="text-sm leading-8 text-slate-600"><?= nl2br(e($product['description'])) ?></p>
                    </div>
                <?php endif; ?>

                <?php if ($productAttributes || $productAttributeListItems): ?>
                    <div class="mt-8 border-t border-slate-100 pt-6">
                        <h2 class="mb-4 text-base font-bold text-slate-800">ویژگی‌ها و مشخصات محصول</h2>

                        <?php if ($productAttributes): ?>
                            <dl class="overflow-hidden rounded-xl border border-slate-200">
                                <?php $pairIndex = 0; ?>
                                <?php foreach ($productAttributes as $attribute): ?>
                                    <?php
                                    $attrTitle = trim((string) ($attribute['title'] ?? ''));
                                    $attrValue = trim((string) ($attribute['value'] ?? ''));

                                    if ($attrTitle === '' && $attrValue === '') {
                                        continue;
                                    }
                                    ?>
                                    <div class="grid grid-cols-1 sm:grid-cols-3 <?= $pairIndex % 2 === 0 ? 'bg-slate-50' : 'bg-white' ?>">
                                        <dt class="border-b border-slate-100 px-4 py-3 text-sm font-semibold text-slate-700 sm:border-b-0 sm:border-l sm:border-slate-100">
                                            <?= $attrTitle !== '' ? e($attrTitle) : '—' ?>
                                        </dt>
                                        <dd class="px-4 py-3 text-sm text-slate-600 sm:col-span-2">
                                            <?= $attrValue !== '' ? e($attrValue) : '—' ?>
                                        </dd>
                                    </div>
                                    <?php $pairIndex++; ?>
                                <?php endforeach; ?>
                            </dl>
                        <?php endif; ?>

                        <?php if ($productAttributeListItems): ?>
                            <ul class="<?= $productAttributes ? 'mt-4' : '' ?> list-none space-y-2 rounded-xl border border-slate-200 bg-slate-50 p-4">
                                <?php foreach ($productAttributeListItems as $listItem): ?>
                                    <?php $listText = trim((string) ($listItem['text'] ?? '')); ?>
                                    <?php if ($listText === '') {
                                        continue;
                                    } ?>
                                    <li class="flex items-start gap-2 text-sm leading-7 text-slate-700">
                                        <span class="mt-2 h-1.5 w-1.5 shrink-0 rounded-full bg-violet-500" aria-hidden="true"></span>
                                        <span><?= e($listText) ?></span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <section class="product-reviews" id="product-reviews" aria-labelledby="product-reviews-title">
            <header class="product-reviews__header">
                <div>
                    <p class="product-reviews__eyebrow">LUMÉRA</p>
                    <h2 class="product-reviews__title" id="product-reviews-title">نظرات مشتریان</h2>
                </div>
                <div class="product-reviews__score">
                    <?php if ((int) $productReviewsSummary['count'] > 0): ?>
                        <span class="product-reviews__average"><?= e(toPersianDigits((string) $productReviewsSummary['average'])) ?></span>
                        <span class="product-reviews__average-meta">
                            از ۵
                            <small><?= e(toPersianDigits((string) (int) $productReviewsSummary['count'])) ?> نظر تأییدشده</small>
                        </span>
                    <?php else: ?>
                        <span class="product-reviews__average-meta">هنوز نظر تأییدشده‌ای ثبت نشده است.</span>
                    <?php endif; ?>
                </div>
            </header>

            <?php if ($reviewNotice !== ''): ?>
                <div class="product-reviews__notice" role="status"><?= e($reviewNotice) ?></div>
            <?php endif; ?>

            <?php if ($reviewErrors !== []): ?>
                <div class="product-reviews__errors" role="alert">
                    <ul>
                        <?php foreach ($reviewErrors as $reviewError): ?>
                            <li><?= e($reviewError) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <?php if ($productReviews !== []): ?>
                <ul class="product-reviews__list">
                    <?php foreach ($productReviews as $reviewRow): ?>
                        <?php
                        $reviewRating = (int) ($reviewRow['rating'] ?? 0);
                        $adminReply = trim((string) ($reviewRow['admin_reply'] ?? ''));
                        ?>
                        <li class="product-review">
                            <div class="product-review__top">
                                <div class="product-review__identity">
                                    <span class="product-review__avatar" aria-hidden="true"><?= e(mb_substr((string) ($reviewRow['customer_name'] ?: 'م'), 0, 1, 'UTF-8')) ?></span>
                                    <div>
                                        <strong class="product-review__name"><?= e((string) ($reviewRow['customer_name'] ?: 'مشتری')) ?></strong>
                                        <time class="product-review__date" datetime="<?= e((string) ($reviewRow['created_at'] ?? '')) ?>">
                                            <?= e(formatJalaliDate($reviewRow['created_at'] ?? null)) ?>
                                        </time>
                                    </div>
                                </div>
                                <span class="product-review__stars" dir="ltr" aria-label="امتیاز <?= (int) $reviewRating ?> از ۵">
                                    <?php for ($star = 1; $star <= 5; $star++): ?>
                                        <span class="<?= $star <= $reviewRating ? 'is-on' : '' ?>">★</span>
                                    <?php endfor; ?>
                                </span>
                            </div>
                            <p class="product-review__comment"><?= nl2br(e((string) ($reviewRow['comment'] ?? ''))) ?></p>
                            <?php if ($adminReply !== ''): ?>
                                <div class="product-review__reply">
                                    <p class="product-review__reply-label">پاسخ فروشگاه</p>
                                    <p class="product-review__reply-text"><?= nl2br(e($adminReply)) ?></p>
                                </div>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>

            <div class="product-reviews__composer">
                <?php if (!$reviewIsLoggedIn): ?>
                    <h3 class="product-reviews__form-title">نظر خود را بنویسید</h3>
                    <p class="product-reviews__hint">برای ثبت نظر وارد حساب کاربری شوید یا ثبت‌نام کنید.</p>
                    <div class="product-reviews__auth-actions">
                        <a class="button button--primary" href="<?= e($reviewLoginUrl) ?>">ورود</a>
                        <a class="button button--secondary" href="<?= e($reviewRegisterUrl) ?>">ثبت‌نام</a>
                    </div>
                <?php elseif ($canSubmitReview): ?>
                    <h3 class="product-reviews__form-title"><?= $canEditPendingReview ? 'ویرایش نظر' : 'ثبت نظر' ?></h3>
                    <?php if ($canEditPendingReview): ?>
                        <p class="product-reviews__hint">نظر شما هنوز تأیید نشده است. در صورت نیاز آن را ویرایش کنید.</p>
                    <?php endif; ?>

                    <form class="product-reviews__form" method="POST" action="/shop-project/reviews/store.php">
                        <?= csrfField() ?>
                        <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
                        <input type="hidden" name="action" value="<?= $canEditPendingReview ? 'update' : 'create' ?>">
                        <?php if ($canEditPendingReview): ?>
                            <input type="hidden" name="review_id" value="<?= (int) $customerProductReview['id'] ?>">
                        <?php endif; ?>

                        <fieldset class="product-reviews__rating">
                            <legend>امتیاز شما</legend>
                            <div class="product-reviews__star-picker" dir="ltr">
                                <?php for ($star = 5; $star >= 1; $star--): ?>
                                    <input
                                        id="review-star-<?= $star ?>"
                                        type="radio"
                                        name="rating"
                                        value="<?= $star ?>"
                                        <?= (int) $reviewFormRating === $star ? 'checked' : '' ?>
                                        required
                                    >
                                    <label for="review-star-<?= $star ?>" title="<?= $star ?> ستاره">★</label>
                                <?php endfor; ?>
                            </div>
                        </fieldset>

                        <label class="product-reviews__comment-label" for="review-comment">متن نظر</label>
                        <textarea
                            id="review-comment"
                            name="comment"
                            rows="5"
                            maxlength="2000"
                            required
                            placeholder="تجربه خود را از این محصول بنویسید"
                        ><?= e($reviewFormComment) ?></textarea>

                        <button type="submit" class="button button--primary">
                            <?= $canEditPendingReview ? 'ذخیره تغییرات' : 'ارسال نظر' ?>
                        </button>
                    </form>
                <?php elseif (is_array($customerProductReview)): ?>
                    <h3 class="product-reviews__form-title">نظر شما</h3>
                    <div class="product-reviews__own">
                        <p class="product-reviews__own-status">
                            <?php if ($customerReviewStatus === 'approved'): ?>
                                نظر شما تأیید شده و در فهرست نظرات نمایش داده می‌شود.
                            <?php elseif ($customerReviewStatus === 'rejected'): ?>
                                نظر شما رد شده است و امکان ثبت نظر جدید برای این محصول وجود ندارد.
                            <?php else: ?>
                                نظر شما ثبت شد و پس از تأیید نمایش داده می‌شود.
                            <?php endif; ?>
                        </p>
                        <?php if ($customerReviewStatus === 'pending'): ?>
                            <a class="button button--secondary" href="<?= e($reviewEditUrl) ?>">ویرایش نظر</a>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <h3 class="product-reviews__form-title">ثبت نظر</h3>
                    <p class="product-reviews__hint">برای ثبت نظر وارد حساب کاربری شوید.</p>
                    <div class="product-reviews__auth-actions">
                        <a class="button button--primary" href="<?= e($reviewLoginUrl) ?>">ورود</a>
                        <a class="button button--secondary" href="<?= e($reviewRegisterUrl) ?>">ثبت‌نام</a>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <?php if ($relatedProducts): ?>
            <section class="mt-14">
                <div class="section-heading">
                    <div>
                        <h2 class="section-heading__title">محصولات مرتبط</h2>
                    </div>
                </div>

                <?php
                $productRailProducts = $relatedProducts;
                $productRailArrows = true;
                $productDetailSnapshot = $product;
                require __DIR__ . '/includes/product-rail.php';
                $product = $productDetailSnapshot;
                unset($productDetailSnapshot, $productRailProducts);
                ?>
            </section>
        <?php endif; ?>

    </div>
</main>

<script src="/shop-project/assets/js/product-gallery.js?v=3" defer></script>
<script>
document.querySelectorAll('[data-quantity-step]').forEach(function (button) {
    button.addEventListener('click', function () {
        var input = button.parentElement.querySelector('input[name="quantity"]');

        if (!input) {
            return;
        }

        var step = parseInt(button.getAttribute('data-quantity-step'), 10) || 1;
        var min = parseInt(input.getAttribute('min'), 10) || 1;
        var max = parseInt(input.getAttribute('max'), 10) || 99;
        var value = (parseInt(input.value, 10) || min) + step;

        input.value = Math.min(Math.max(value, min), max);
    });
});
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
