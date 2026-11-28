
<?php

require_once __DIR__ . '/includes/auth-check.php';
$pageTitle = 'داشبورد';

require_once __DIR__ . '/../config/database.php';

$stats = [
    'products' => 0,
    'categories' => 0,
    'users' => 0,
    'orders' => 0,
    'reviews' => 0,
];

$recentProducts = [];
$recentUsers = [];
$recentReviews = [];

const DASHBOARD_DEFAULT_PER_PAGE = 5;
const DASHBOARD_ALLOWED_PER_PAGE = [5, 10, 15, 20];

function dashboardRequestedPage(string $key): int
{
    $page = filter_input(INPUT_GET, $key, FILTER_VALIDATE_INT);

    return $page !== false && $page !== null && $page > 0 ? $page : 1;
}

function dashboardNormalizePager(int $requestedPage, int $totalItems, int $perPage): array
{
    $totalPages = $perPage > 0 && $totalItems > 0
        ? (int) ceil($totalItems / $perPage)
        : 0;
    $page = $requestedPage < 1 ? 1 : $requestedPage;

    if ($totalPages > 0 && $page > $totalPages) {
        $page = $totalPages;
    }

    $offset = max(0, ($page - 1) * $perPage);

    return [$page, $totalPages, $offset];
}

function dashboardPageWindow(int $current, int $totalPages): array
{
    if ($totalPages <= 7) {
        return range(1, $totalPages);
    }

    $pages = [1];
    $start = max(2, $current - 1);
    $end = min($totalPages - 1, $current + 1);

    if ($start > 2) {
        $pages[] = 0;
    }

    for ($i = $start; $i <= $end; $i++) {
        $pages[] = $i;
    }

    if ($end < $totalPages - 1) {
        $pages[] = 0;
    }

    $pages[] = $totalPages;

    return $pages;
}

function dashboardUrl(array $overrides = []): string
{
    global $perPage, $productPage, $userPage, $reviewPage;

    $query = array_merge([
        'per_page' => $perPage,
        'products_page' => $productPage,
        'users_page' => $userPage,
        'reviews_page' => $reviewPage,
    ], $overrides);

    return '/shop-project/admin/index.php?' . http_build_query($query);
}

function dashboardRenderPagination(string $pageKey, int $page, int $totalPages, string $fragment): void
{
    if ($totalPages <= 1) {
        return;
    }
    ?>
    <nav class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 px-5 py-4" aria-label="صفحه‌بندی">
        <span class="text-sm text-slate-500">صفحه <?= number_format($page) ?> از <?= number_format($totalPages) ?></span>
        <div class="flex flex-wrap items-center gap-2">
            <?php if ($page > 1): ?>
                <a href="<?= htmlspecialchars(dashboardUrl([$pageKey => $page - 1]) . $fragment, ENT_QUOTES, 'UTF-8') ?>" class="rounded-lg border border-slate-200 px-4 py-2 text-sm transition hover:bg-violet-50">قبلی</a>
            <?php else: ?>
                <span class="rounded-lg border border-slate-200 px-4 py-2 text-sm text-slate-300">قبلی</span>
            <?php endif; ?>

            <?php foreach (dashboardPageWindow($page, $totalPages) as $number): ?>
                <?php if ($number === 0): ?>
                    <span class="px-1 text-sm text-slate-400">…</span>
                <?php elseif ($number === $page): ?>
                    <span class="rounded-lg bg-slate-900 px-3 py-2 text-sm font-semibold text-white"><?= $number ?></span>
                <?php else: ?>
                    <a href="<?= htmlspecialchars(dashboardUrl([$pageKey => $number]) . $fragment, ENT_QUOTES, 'UTF-8') ?>" class="rounded-lg border border-slate-200 px-3 py-2 text-sm transition hover:bg-violet-50"><?= $number ?></a>
                <?php endif; ?>
            <?php endforeach; ?>

            <?php if ($page < $totalPages): ?>
                <a href="<?= htmlspecialchars(dashboardUrl([$pageKey => $page + 1]) . $fragment, ENT_QUOTES, 'UTF-8') ?>" class="rounded-lg border border-slate-200 px-4 py-2 text-sm transition hover:bg-violet-50">بعدی</a>
            <?php else: ?>
                <span class="rounded-lg border border-slate-200 px-4 py-2 text-sm text-slate-300">بعدی</span>
            <?php endif; ?>
        </div>
    </nav>
    <?php
}

$perPage = isset($_GET['per_page']) ? (int) $_GET['per_page'] : DASHBOARD_DEFAULT_PER_PAGE;

if (!in_array($perPage, DASHBOARD_ALLOWED_PER_PAGE, true)) {
    $perPage = DASHBOARD_DEFAULT_PER_PAGE;
}

$countQueries = [
    'products' => 'SELECT COUNT(*) FROM products',
    'categories' => 'SELECT COUNT(*) FROM categories',
    'users' => 'SELECT COUNT(*) FROM users',
    'orders' => 'SELECT COUNT(*) FROM orders',
    'reviews' => 'SELECT COUNT(*) FROM reviews',
];

foreach ($countQueries as $key => $query) {
    try {
        $stats[$key] = (int) $pdo->query($query)->fetchColumn();
    } catch (PDOException $e) {
        $stats[$key] = 0;
    }
}

[$productPage, $productTotalPages, $productOffset] = dashboardNormalizePager(
    dashboardRequestedPage('products_page'),
    $stats['products'],
    $perPage
);
[$userPage, $userTotalPages, $userOffset] = dashboardNormalizePager(
    dashboardRequestedPage('users_page'),
    $stats['users'],
    $perPage
);
[$reviewPage, $reviewTotalPages, $reviewOffset] = dashboardNormalizePager(
    dashboardRequestedPage('reviews_page'),
    $stats['reviews'],
    $perPage
);

try {
    $stmt = $pdo->prepare(
        'SELECT id, name, price, stock
         FROM products
         ORDER BY id DESC
         LIMIT :limit OFFSET :offset'
    );
    $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $productOffset, PDO::PARAM_INT);
    $stmt->execute();
    $recentProducts = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $recentProducts = [];
}

try {
    $stmt = $pdo->prepare(
        'SELECT id, first_name, last_name, email
         FROM users
         ORDER BY id DESC
         LIMIT :limit OFFSET :offset'
    );
    $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $userOffset, PDO::PARAM_INT);
    $stmt->execute();
    $recentUsers = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $recentUsers = [];
}

try {
    $stmt = $pdo->prepare(
        'SELECT *
         FROM reviews
         ORDER BY id DESC
         LIMIT :limit OFFSET :offset'
    );
    $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $reviewOffset, PDO::PARAM_INT);
    $stmt->execute();
    $recentReviews = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $recentReviews = [];
}

function formatPrice($price): string
{
    return number_format((float) $price) . ' تومان';
}

function reviewName(array $review): string
{
    foreach (['name', 'user_name', 'author', 'first_name'] as $key) {
        if (!empty($review[$key])) {
            return (string) $review[$key];
        }
    }

    return 'کاربر فروشگاه';
}

function reviewText(array $review): string
{
    foreach (['comment', 'content', 'text', 'review', 'message'] as $key) {
        if (!empty($review[$key])) {
            return (string) $review[$key];
        }
    }

    return 'متنی برای این دیدگاه ثبت نشده است.';
}
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="stylesheet" href="/shop-project/assets/css/output.css">
</head>
<body class="min-h-screen bg-slate-50 text-slate-800">

<?php require_once __DIR__ . '/includes/sidebar.php'; ?>

<main class="mr-64 min-h-screen">
    <?php require_once __DIR__ . '/includes/header.php'; ?>

    <div class="space-y-8 p-8">

        <section class="grid grid-cols-1 gap-5 sm:grid-cols-2 xl:grid-cols-4">

            <div class="rounded-2xl border border-sky-100 bg-white p-6 shadow-sm transition duration-200 hover:-translate-y-1 hover:shadow-lg">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-slate-500">کل محصولات</p>
                        <p class="mt-3 text-3xl font-bold text-slate-800"><?= number_format($stats['products']) ?></p>
                    </div>
                    <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-sky-50 text-sky-600">
                        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <path d="m12 3 9 5-9 5-9-5 9-5Z"/>
                            <path d="m3 12 9 5 9-5M3 16l9 5 9-5"/>
                        </svg>
                    </div>
                </div>
            </div>

            <div class="rounded-2xl border border-emerald-100 bg-white p-6 shadow-sm transition duration-200 hover:-translate-y-1 hover:shadow-lg">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-slate-500">دسته‌بندی‌ها</p>
                        <p class="mt-3 text-3xl font-bold text-slate-800"><?= number_format($stats['categories']) ?></p>
                    </div>
                    <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <rect x="3" y="3" width="7" height="7" rx="2"/>
                            <rect x="14" y="3" width="7" height="7" rx="2"/>
                            <rect x="3" y="14" width="7" height="7" rx="2"/>
                            <rect x="14" y="14" width="7" height="7" rx="2"/>
                        </svg>
                    </div>
                </div>
            </div>

            <div class="rounded-2xl border border-amber-100 bg-white p-6 shadow-sm transition duration-200 hover:-translate-y-1 hover:shadow-lg">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-slate-500">کاربران</p>
                        <p class="mt-3 text-3xl font-bold text-slate-800"><?= number_format($stats['users']) ?></p>
                    </div>
                    <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-amber-50 text-amber-600">
                        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <circle cx="9" cy="8" r="4"/>
                            <path d="M2 21v-2a7 7 0 0 1 14 0v2M16 4.5a4 4 0 0 1 0 7.5M18 14a6 6 0 0 1 4 5.5V21"/>
                        </svg>
                    </div>
                </div>
            </div>

            <div class="rounded-2xl border border-rose-100 bg-white p-6 shadow-sm transition duration-200 hover:-translate-y-1 hover:shadow-lg">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-slate-500">سفارش‌ها</p>
                        <p class="mt-3 text-3xl font-bold text-slate-800"><?= number_format($stats['orders']) ?></p>
                    </div>
                    <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-rose-50 text-rose-600">
                        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <path d="M3 3h2l2.4 12.2a2 2 0 0 0 2 1.6h8.8a2 2 0 0 0 2-1.6L22 8H6"/>
                            <circle cx="10" cy="21" r="1"/>
                            <circle cx="18" cy="21" r="1"/>
                        </svg>
                    </div>
                </div>
            </div>

        </section>

        <section class="grid grid-cols-1 gap-6 xl:grid-cols-2">

            <div id="dashboard-products" class="min-w-0 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm transition duration-200 hover:border-violet-200 hover:shadow-lg">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-5">
                    <div>
                        <h2 class="font-bold text-slate-800">آخرین محصولات</h2>
                        <p class="mt-1 text-xs text-slate-500">جدیدترین محصولات فروشگاه</p>
                    </div>
                    <a href="/shop-project/admin/products/index.php" class="text-sm font-medium text-violet-600 transition hover:text-violet-800">مشاهده همه</a>
                </div>

                <div class="divide-y divide-slate-100">
                    <?php if (!$recentProducts): ?>
                        <p class="p-6 text-center text-sm text-slate-500">هنوز محصولی ثبت نشده است.</p>
                    <?php else: ?>
                        <?php foreach ($recentProducts as $product): ?>
                            <div class="flex items-center justify-between gap-3 px-5 py-4 transition hover:bg-slate-50">
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-semibold text-slate-800">
                                        <?= htmlspecialchars($product['name'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                                    </p>
                                    <p class="mt-1 text-xs text-slate-500">
                                        موجودی: <?= number_format((int) ($product['stock'] ?? 0)) ?>
                                    </p>
                                </div>
                                <span class="shrink-0 text-xs font-semibold text-slate-700">
                                    <?= formatPrice($product['price'] ?? 0) ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                <?php dashboardRenderPagination('products_page', $productPage, $productTotalPages, '#dashboard-products'); ?>
            </div>

            <div id="dashboard-users" class="min-w-0 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm transition duration-200 hover:border-violet-200 hover:shadow-lg">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-5">
                    <div>
                        <h2 class="font-bold text-slate-800">آخرین کاربران</h2>
                        <p class="mt-1 text-xs text-slate-500">جدیدترین کاربران ثبت‌نام‌شده</p>
                    </div>
                    <a href="/shop-project/admin/users/index.php" class="text-sm font-medium text-violet-600 transition hover:text-violet-800">مشاهده همه</a>
                </div>

                <div class="divide-y divide-slate-100">
                    <?php if (!$recentUsers): ?>
                        <p class="p-6 text-center text-sm text-slate-500">هنوز کاربری ثبت نشده است.</p>
                    <?php else: ?>
                        <?php foreach ($recentUsers as $user): ?>
                            <div class="flex items-center gap-3 px-5 py-4 transition hover:bg-slate-50">
                                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-violet-50 text-sm font-bold text-violet-600">
                                    <?= htmlspecialchars(mb_substr(($user['first_name'] ?? 'ک'), 0, 1), ENT_QUOTES, 'UTF-8') ?>
                                </div>
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-semibold text-slate-800">
                                        <?= htmlspecialchars(trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')), ENT_QUOTES, 'UTF-8') ?: 'کاربر' ?>
                                    </p>
                                    <p class="mt-1 truncate text-xs text-slate-500">
                                        <?= htmlspecialchars($user['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                                    </p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                <?php dashboardRenderPagination('users_page', $userPage, $userTotalPages, '#dashboard-users'); ?>
            </div>

        </section>

        <section id="dashboard-reviews" class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm transition duration-200 hover:border-violet-200 hover:shadow-lg">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-5">
                <div>
                    <h2 class="font-bold text-slate-800">آخرین دیدگاه‌ها</h2>
                    <p class="mt-1 text-xs text-slate-500">آخرین نظرات ثبت‌شده در فروشگاه</p>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <span class="text-sm text-slate-400"><?= number_format($stats['reviews']) ?> دیدگاه</span>

                    <form method="GET" action="" class="flex items-center gap-2">
                        <label for="per_page" class="text-sm text-slate-500">نمایش</label>
                        <select
                            id="per_page"
                            name="per_page"
                            onchange="this.form.submit()"
                            class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-700 outline-none transition hover:border-violet-300 focus:border-violet-500 focus:ring-2 focus:ring-violet-100"
                        >
                            <?php foreach ($allowedPerPage as $option): ?>
                                <option value="<?= $option ?>" <?= $perPage === $option ? 'selected' : '' ?>>
                                    <?= $option ?> مورد
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </form>

                    <a href="/shop-project/admin/reviews/index.php" class="text-sm font-medium text-violet-600 transition hover:text-violet-800">مدیریت دیدگاه‌ها</a>
                </div>
            </div>

            <div class="divide-y divide-slate-100">
                <?php if (!$recentReviews): ?>
                    <p class="p-6 text-center text-sm text-slate-500">هنوز دیدگاهی ثبت نشده است.</p>
                <?php else: ?>
                    <?php foreach ($recentReviews as $review): ?>
                        <div class="px-5 py-4 transition hover:bg-slate-50">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <p class="text-sm font-semibold text-slate-800">
                                    <?= htmlspecialchars(reviewName($review), ENT_QUOTES, 'UTF-8') ?>
                                </p>

                                <?php if (isset($review['rating']) && is_numeric($review['rating'])): ?>
                                    <p class="text-sm text-amber-500">
                                        <?= str_repeat('★', max(0, min(5, (int) $review['rating']))) ?>
                                    </p>
                                <?php endif; ?>
                            </div>

                            <p class="mt-2 break-words text-sm leading-6 text-slate-500">
                                <?= htmlspecialchars(reviewText($review), ENT_QUOTES, 'UTF-8') ?>
                            </p>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            <?php dashboardRenderPagination('reviews_page', $reviewPage, $reviewTotalPages, '#dashboard-reviews'); ?>
        </section>

    </div>
</main>

</body>
</html>