<?php

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/site-content.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';

$pageTitle = 'فهرست محصولات | LUMÉRA';
$pageDescription = 'کاتالوگ محصولات آرایشی و مراقبت پوست LUMÉRA را ببینید و بر اساس دسته‌بندی، قیمت یا تخفیف فیلتر کنید.';

$search = trim((string) ($_GET['q'] ?? ''));
$categoryId = filter_input(INPUT_GET, 'category', FILTER_VALIDATE_INT);
$sort = (string) ($_GET['sort'] ?? 'newest');
$page = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT);

if (!$categoryId || $categoryId < 1) {
    $categoryId = 0;
}

$sortOptions = [
    'newest' => 'جدیدترین',
    'cheapest' => 'ارزان‌ترین',
    'expensive' => 'گران‌ترین',
    'discount' => 'بیشترین تخفیف',
];

if (!array_key_exists($sort, $sortOptions)) {
    $sort = 'newest';
}

if (!$page || $page < 1) {
    $page = 1;
}

$perPage = 12;

$sortQueries = [
    'newest' => 'p.id DESC',
    'cheapest' => 'final_price ASC, p.id DESC',
    'expensive' => 'final_price DESC, p.id DESC',
    'discount' => 'discount_percent DESC, p.id DESC',
];

$orderBy = $sortQueries[$sort];

$categories = [];
$products = [];
$totalProducts = 0;
$databaseError = false;
$currentCategory = null;

try {
    $categoryStatement = $pdo->query(
        'SELECT id, name
         FROM categories
         WHERE status = 1
         ORDER BY name ASC'
    );
    $categories = $categoryStatement->fetchAll(PDO::FETCH_ASSOC);

    if ($categoryId > 0) {
        $categoryStatement = $pdo->prepare(
            'SELECT id, name FROM categories WHERE id = :id AND status = 1 LIMIT 1'
        );
        $categoryStatement->execute(['id' => $categoryId]);
        $currentCategory = $categoryStatement->fetch(PDO::FETCH_ASSOC) ?: null;

        if (!$currentCategory) {
            $categoryId = 0;
        } else {
            $pageTitle = 'محصولات ' . $currentCategory['name'];
        }
    }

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

    $countStatement = $pdo->prepare(
        "SELECT COUNT(*)
         FROM products p
         WHERE {$whereClause}"
    );
    $countStatement->execute($parameters);
    $totalProducts = (int) $countStatement->fetchColumn();

    $offset = ($page - 1) * $perPage;

    $productSql = "
        SELECT p.id, p.name, p.slug, p.description, p.price,
               p.discount_price, p.stock, p.image, p.category_id,
               c.name AS category_name,
               IF(p.discount_price IS NOT NULL AND p.discount_price > 0 AND p.discount_price < p.price,
                   p.discount_price, p.price) AS final_price,
               IF(p.discount_price IS NOT NULL AND p.discount_price > 0 AND p.discount_price < p.price,
                   ROUND((p.price - p.discount_price) / p.price * 100), 0) AS discount_percent
        FROM products p
        LEFT JOIN categories c ON c.id = p.category_id
        WHERE {$whereClause}
        ORDER BY {$orderBy}
        LIMIT {$perPage} OFFSET {$offset}
    ";

    $productStatement = $pdo->prepare($productSql);
    $productStatement->execute($parameters);
    $products = $productStatement->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $exception) {
    $databaseError = true;
}

$totalPages = max(1, (int) ceil($totalProducts / $perPage));
$page = min($page, $totalPages);

function productsPageUrl(array $overrides = []): string
{
    global $search, $categoryId, $sort;

    $query = array_merge([
        'q' => $search,
        'category' => $categoryId,
        'sort' => $sort,
    ], $overrides);

    $query = array_filter($query, static fn ($value) => $value !== '' && $value !== 0);

    return '/shop-project/products.php' . ($query ? '?' . http_build_query($query) : '');
}

$pageCanonical = '/shop-project/products.php' . ($categoryId > 0 ? '?category=' . $categoryId : '');

if ($search !== '') {
    $pageRobots = 'noindex, follow';
}

require __DIR__ . '/includes/header.php';
?>

<main class="bg-slate-50">
    <div class="mx-auto max-w-7xl px-4 py-8">

        <nav class="mb-4 flex items-center gap-2 text-xs text-slate-500" aria-label="مسیر صفحه">
            <a href="/shop-project/" class="hover:text-slate-800">خانه</a>
            <span aria-hidden="true">/</span>
            <span class="font-semibold text-slate-700">فهرست محصولات</span>
            <?php if ($currentCategory): ?>
                <span aria-hidden="true">/</span>
                <span class="font-semibold text-slate-700"><?= e($currentCategory['name']) ?></span>
            <?php endif; ?>
        </nav>

        <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="text-2xl font-black text-slate-900">
                    <?php if ($currentCategory): ?>
                        محصولات دسته <?= e($currentCategory['name']) ?>
                    <?php elseif ($search !== ''): ?>
                        نتایج جستجو برای «<?= e($search) ?>»
                    <?php else: ?>
                        فهرست محصولات
                    <?php endif; ?>
                </h1>
                <p class="mt-2 text-sm text-slate-500">
                    <?php if ($databaseError): ?>
                        خطا در دریافت محصولات از دیتابیس.
                    <?php elseif ($totalProducts > 0): ?>
                        <?= number_format($totalProducts) ?> محصول یافت شد.
                    <?php else: ?>
                        محصولی برای نمایش وجود ندارد.
                    <?php endif; ?>
                </p>
            </div>
        </div>

        <form method="GET" action="/shop-project/products.php" class="mb-8 grid gap-3 rounded-2xl border border-slate-200 bg-white p-4 sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <label for="filter-q" class="mb-2 block text-xs font-semibold text-slate-600">جستجو</label>
                <input
                    id="filter-q"
                    type="search"
                    name="q"
                    value="<?= e($search) ?>"
                    placeholder="نام محصول..."
                    class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm outline-none transition focus:border-slate-400"
                >
            </div>

            <div>
                <label for="filter-category" class="mb-2 block text-xs font-semibold text-slate-600">دسته‌بندی</label>
                <select
                    id="filter-category"
                    name="category"
                    class="w-full rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm outline-none transition focus:border-slate-400"
                >
                    <option value="">همه دسته‌ها</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?= (int) $category['id'] ?>" <?= $categoryId === (int) $category['id'] ? 'selected' : '' ?>>
                            <?= e($category['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label for="filter-sort" class="mb-2 block text-xs font-semibold text-slate-600">مرتب‌سازی</label>
                <select
                    id="filter-sort"
                    name="sort"
                    class="w-full rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm outline-none transition focus:border-slate-400"
                >
                    <?php foreach ($sortOptions as $key => $label): ?>
                        <option value="<?= e($key) ?>" <?= $sort === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="flex items-end gap-2">
                <button type="submit" class="flex-1 rounded-xl bg-slate-900 px-5 py-2.5 text-sm font-bold text-white transition hover:bg-slate-700">
                    اعمال فیلتر
                </button>
                <a href="/shop-project/products.php" class="rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-100">
                    حذف
                </a>
            </div>
        </form>

        <?php if ($databaseError): ?>
            <div class="rounded-2xl border border-rose-200 bg-rose-50 p-6 text-center text-sm text-rose-700">
                دریافت محصولات انجام نشد. لطفاً بعداً تلاش کنید.
            </div>
        <?php elseif ($products): ?>
            <?php
            $productGridProducts = $products;
            require __DIR__ . '/includes/product-grid.php';
            ?>

            <?php if ($totalPages > 1): ?>
                <nav class="mt-10 flex flex-wrap items-center justify-center gap-2" aria-label="صفحه‌بندی">
                    <?php if ($page > 1): ?>
                        <a href="<?= e(productsPageUrl(['page' => $page - 1])) ?>" class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-100">قبلی</a>
                    <?php endif; ?>

                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <?php if ($i === $page): ?>
                            <span class="rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-bold text-white"><?= $i ?></span>
                        <?php else: ?>
                            <a href="<?= e(productsPageUrl(['page' => $i])) ?>" class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-100"><?= $i ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>

                    <?php if ($page < $totalPages): ?>
                        <a href="<?= e(productsPageUrl(['page' => $page + 1])) ?>" class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-100">بعدی</a>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>
        <?php else: ?>
            <div class="products-empty">
                <h2 class="products-empty__title">محصولی پیدا نشد</h2>
                <p class="products-empty__description">
                    فیلترها را تغییر دهید یا عبارت دیگری جستجو کنید.
                </p>
                <a href="/shop-project/products.php" class="button button--primary mt-6">نمایش همه محصولات</a>
            </div>
        <?php endif; ?>

    </div>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
