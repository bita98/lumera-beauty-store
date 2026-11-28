<?php

require_once __DIR__ . '/../includes/auth-check.php';

$pageTitle = 'تخفیف‌ها';

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../includes/product-helpers.php';

$allowedTabs = ['products', 'category', 'active'];
$tab = $_GET['tab'] ?? 'products';

if (!in_array($tab, $allowedTabs, true)) {
    $tab = 'products';
}

$errors = [];
$success = $_GET['success'] ?? null;
$updatedCount = max(0, (int) ($_GET['count'] ?? 0));
$search = trim((string) ($_GET['q'] ?? ''));
$filterCategoryId = filter_input(INPUT_GET, 'category_id', FILTER_VALIDATE_INT) ?: 0;
$previewCategoryId = filter_input(INPUT_GET, 'preview_category', FILTER_VALIDATE_INT) ?: 0;

function discountRedirect(string $tab, string $success, int $count = 0, array $extra = []): void
{
    $params = array_filter(array_merge([
        'tab' => $tab,
        'success' => $success,
        'count' => $count,
    ], $extra), static fn ($value) => $value !== null && $value !== '');

    header('Location: /shop-project/admin/coupons/index.php?' . http_build_query($params));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfVerify($_POST['csrf_token'] ?? null)) {
        $errors[] = 'درخواست نامعتبر است. صفحه را دوباره بارگذاری کنید.';
    } else {
    $action = (string) ($_POST['action'] ?? '');

    try {
        if ($action === 'apply_selected') {
            $parsed = parseDiscountPercent($_POST['percent'] ?? '');
            $ids = normalizeProductIds($_POST['product_ids'] ?? []);

            if ($parsed['error']) {
                $errors[] = $parsed['error'];
                $tab = 'products';
            } elseif (!$ids) {
                $errors[] = 'حداقل یک محصول را انتخاب کنید.';
                $tab = 'products';
            } else {
                $count = applyDiscountToProducts($pdo, $ids, $parsed['percent']);
                discountRedirect('products', 'applied', $count);
            }
        } elseif ($action === 'apply_category') {
            $parsed = parseDiscountPercent($_POST['percent'] ?? '');
            $categoryId = filter_input(INPUT_POST, 'category_id', FILTER_VALIDATE_INT) ?: 0;

            if ($parsed['error']) {
                $errors[] = $parsed['error'];
                $tab = 'category';
            } elseif (!$categoryId || !categoryExists($pdo, $categoryId)) {
                $errors[] = 'دسته‌بندی معتبر انتخاب کنید.';
                $tab = 'category';
            } else {
                $ids = array_map(
                    'intval',
                    array_column(fetchDiscountProducts($pdo, ['category_id' => $categoryId]), 'id')
                );

                if (!$ids) {
                    $errors[] = 'این دسته‌بندی محصولی برای اعمال تخفیف ندارد.';
                    $tab = 'category';
                } else {
                    $count = applyDiscountToProducts($pdo, $ids, $parsed['percent']);
                    discountRedirect('category', 'applied', $count, ['preview_category' => $categoryId]);
                }
            }
        } elseif ($action === 'update_percent') {
            $parsed = parseDiscountPercent($_POST['percent'] ?? '');
            $productId = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT) ?: 0;

            if ($parsed['error']) {
                $errors[] = $parsed['error'];
                $tab = 'active';
            } elseif (!$productId) {
                $errors[] = 'محصول انتخاب‌شده معتبر نیست.';
                $tab = 'active';
            } else {
                $count = applyDiscountToProducts($pdo, [$productId], $parsed['percent']);
                discountRedirect('active', 'updated', $count);
            }
        } elseif ($action === 'clear_selected') {
            $ids = normalizeProductIds($_POST['product_ids'] ?? []);

            if (!$ids) {
                $errors[] = 'حداقل یک محصول را برای حذف تخفیف انتخاب کنید.';
                $tab = 'active';
            } else {
                $count = clearDiscountFromProducts($pdo, $ids);
                discountRedirect('active', 'cleared', $count);
            }
        } else {
            $errors[] = 'درخواست نامعتبر است.';
        }
    } catch (Throwable $e) {
        $errors[] = 'عملیات تخفیف انجام نشد. لطفاً دوباره تلاش کنید.';
    }
    }
}

$categories = fetchCategories($pdo);
$categoryStats = fetchCategoryDiscountStats($pdo);
$products = fetchDiscountProducts($pdo, [
    'q' => $search,
    'category_id' => $filterCategoryId ?: null,
]);
$activeDiscounts = fetchDiscountProducts($pdo, [
    'q' => $search,
    'category_id' => $filterCategoryId ?: null,
    'discounted' => true,
]);

$categoryProducts = [];
$selectedCategory = null;

if ($previewCategoryId) {
    foreach ($categoryStats as $stat) {
        if ((int) $stat['id'] === $previewCategoryId) {
            $selectedCategory = $stat;
            break;
        }
    }

    $categoryProducts = fetchDiscountProducts($pdo, ['category_id' => $previewCategoryId]);
}

$successMessages = [
    'applied' => $updatedCount > 0
        ? 'تخفیف روی ' . number_format($updatedCount) . ' محصول اعمال شد.'
        : 'تخفیفی اعمال نشد.',
    'updated' => 'درصد تخفیف محصول به‌روزرسانی شد.',
    'cleared' => $updatedCount > 0
        ? 'تخفیف از ' . number_format($updatedCount) . ' محصول حذف شد.'
        : 'تخفیفی برای حذف پیدا نشد.',
];

$tabs = [
    'products' => 'تخفیف محصولات',
    'category' => 'تخفیف دسته‌بندی',
    'active' => 'تخفیف‌های فعال',
];

$inputClass = 'w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none transition focus:border-slate-900 focus:ring-2 focus:ring-slate-900/10';
$buttonClass = 'inline-flex items-center justify-center rounded-xl bg-slate-900 px-5 py-3 text-sm font-medium text-white transition hover:bg-slate-800';
$secondaryButtonClass = 'inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm font-medium text-slate-700 transition hover:bg-slate-100';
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

<?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

<main class="mr-64 min-h-screen">
    <?php require_once __DIR__ . '/../includes/header.php'; ?>

    <div class="space-y-6 p-6 md:p-8">

        <?php if ($success && isset($successMessages[$success])): ?>
            <div class="flex items-center gap-3 rounded-2xl border border-emerald-100 bg-emerald-50 px-5 py-4 text-sm text-emerald-700">
                <span class="text-lg">✓</span>
                <?= htmlspecialchars($successMessages[$success], ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <?php if ($errors): ?>
            <div class="rounded-2xl border border-red-100 bg-red-50 px-5 py-4 text-sm text-red-700">
                <ul class="list-inside list-disc space-y-1">
                    <?php foreach ($errors as $error): ?>
                        <li><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <div>
            <h2 class="text-2xl font-bold text-slate-900">تخفیف‌ها</h2>
            <p class="mt-2 text-sm text-slate-500">
                درصد تخفیف را وارد کنید تا قیمت نهایی از روی قیمت اصلی محاسبه شود. قیمت اصلی محصول تغییر نمی‌کند.
            </p>
        </div>

        <div class="flex flex-wrap gap-2 border-b border-slate-200 pb-px">
            <?php foreach ($tabs as $tabKey => $tabLabel): ?>
                <a
                    href="/shop-project/admin/coupons/index.php?tab=<?= urlencode($tabKey) ?>"
                    class="rounded-t-xl px-4 py-3 text-sm font-medium transition <?= $tab === $tabKey ? 'bg-slate-900 text-white' : 'text-slate-600 hover:bg-slate-100' ?>"
                >
                    <?= htmlspecialchars($tabLabel, ENT_QUOTES, 'UTF-8') ?>
                </a>
            <?php endforeach; ?>
        </div>

        <?php if ($tab === 'products'): ?>
            <form method="GET" class="grid gap-3 rounded-2xl border border-slate-200 bg-white p-4 md:grid-cols-4">
                <input type="hidden" name="tab" value="products">
                <input type="text" name="q" value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>" placeholder="جستجو بر اساس نام محصول" class="<?= $inputClass ?> md:col-span-2">
                <select name="category_id" class="<?= $inputClass ?>">
                    <option value="">همه دسته‌بندی‌ها</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?= (int) $category['id'] ?>" <?= $filterCategoryId === (int) $category['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($category['name'], ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="<?= $secondaryButtonClass ?>">اعمال فیلتر</button>
            </form>

            <form method="POST" class="space-y-4" data-discount-form>
                <?= csrfField() ?>
                <input type="hidden" name="action" value="apply_selected">

                <div class="flex flex-wrap items-end gap-4 rounded-2xl border border-slate-200 bg-white p-4">
                    <div class="w-40">
                        <label class="mb-2 block text-sm font-medium text-slate-700" for="percent-products">درصد تخفیف</label>
                        <input id="percent-products" type="number" name="percent" min="1" max="99" step="1" data-percent-input class="<?= $inputClass ?>" placeholder="مثلاً ۲۰">
                    </div>
                    <p class="text-sm text-slate-500">
                        انتخاب‌شده: <span data-selected-count class="font-semibold text-slate-900">0</span> محصول
                    </p>
                    <button type="button" class="<?= $secondaryButtonClass ?>" data-select-all-btn>انتخاب همه</button>
                    <button type="submit" class="<?= $buttonClass ?>">اعمال روی انتخاب‌شده‌ها</button>
                </div>

                <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[920px] text-right">
                            <thead class="border-b border-slate-200 bg-slate-50">
                                <tr>
                                    <th class="px-4 py-4 text-sm font-semibold text-slate-600">#</th>
                                    <th class="px-4 py-4"><input type="checkbox" data-select-all aria-label="انتخاب همه"></th>
                                    <th class="px-4 py-4 text-sm font-semibold text-slate-600">محصول</th>
                                    <th class="px-4 py-4 text-sm font-semibold text-slate-600">دسته‌بندی</th>
                                    <th class="px-4 py-4 text-sm font-semibold text-slate-600">قیمت اصلی</th>
                                    <th class="px-4 py-4 text-sm font-semibold text-slate-600">تخفیف فعلی</th>
                                    <th class="px-4 py-4 text-sm font-semibold text-slate-600">قیمت نهایی</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <?php if (!$products): ?>
                                    <tr>
                                        <td colspan="7" class="px-6 py-12 text-center text-sm text-slate-400">محصولی پیدا نشد.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($products as $index => $product): ?>
                                        <?php $snapshot = productDiscountSnapshot($product); ?>
                                        <tr class="hover:bg-slate-50" data-product-row data-price="<?= htmlspecialchars((string) $snapshot['price'], ENT_QUOTES, 'UTF-8') ?>">
                                            <td class="px-4 py-4 text-sm text-slate-500">
                                                <?= adminFormatListRowNumber($index) ?>
                                            </td>
                                            <td class="px-4 py-4">
                                                <input type="checkbox" name="product_ids[]" value="<?= (int) $product['id'] ?>" data-product-check>
                                            </td>
                                            <td class="px-4 py-4">
                                                <div class="flex items-center gap-3">
                                                    <?php if (!empty($product['image'])): ?>
                                                        <img src="<?= htmlspecialchars(productImageUrl($product['image']), ENT_QUOTES, 'UTF-8') ?>" alt="" class="h-11 w-11 rounded-xl object-cover">
                                                    <?php else: ?>
                                                        <div class="h-11 w-11 rounded-xl bg-slate-100"></div>
                                                    <?php endif; ?>
                                                    <div>
                                                        <p class="font-medium text-slate-900"><?= htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8') ?></p>
                                                        <p class="text-xs text-slate-400"><?= (int) $product['status'] === 1 ? 'فعال' : 'غیرفعال' ?></p>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="px-4 py-4 text-sm text-slate-600"><?= htmlspecialchars($product['category_name'], ENT_QUOTES, 'UTF-8') ?></td>
                                            <td class="px-4 py-4 text-sm font-medium text-slate-900"><?= number_format($snapshot['price']) ?></td>
                                            <td class="px-4 py-4 text-sm">
                                                <?php if ($snapshot['has_discount']): ?>
                                                    <span class="rounded-full bg-rose-50 px-2.5 py-1 text-xs font-medium text-rose-600"><?= $snapshot['percent'] ?>٪</span>
                                                <?php else: ?>
                                                    <span class="text-slate-400">ندارد</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="px-4 py-4 text-sm font-medium text-slate-900" data-preview-price>
                                                <?= $snapshot['has_discount'] ? number_format((float) $snapshot['discount_price']) : '—' ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </form>

        <?php elseif ($tab === 'category'): ?>
            <div class="grid gap-4 lg:grid-cols-5">
                <div class="space-y-3 lg:col-span-2">
                    <?php foreach ($categoryStats as $stat): ?>
                        <a
                            href="/shop-project/admin/coupons/index.php?tab=category&preview_category=<?= (int) $stat['id'] ?>"
                            class="block rounded-2xl border p-4 transition <?= $previewCategoryId === (int) $stat['id'] ? 'border-slate-900 bg-white shadow-sm' : 'border-slate-200 bg-white hover:border-slate-300' ?>"
                        >
                            <div class="flex items-center justify-between gap-3">
                                <p class="font-medium text-slate-900"><?= htmlspecialchars($stat['name'], ENT_QUOTES, 'UTF-8') ?></p>
                                <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs text-slate-600"><?= number_format((int) $stat['product_count']) ?> محصول</span>
                            </div>
                            <p class="mt-2 text-xs text-slate-400"><?= number_format((int) $stat['discounted_count']) ?> محصول دارای تخفیف</p>
                        </a>
                    <?php endforeach; ?>
                </div>

                <div class="lg:col-span-3">
                    <?php if (!$selectedCategory): ?>
                        <div class="rounded-2xl border border-slate-200 bg-white p-8 text-sm text-slate-500">
                            یک دسته‌بندی را انتخاب کنید تا محصولات آن را ببینید و تخفیف اعمال کنید.
                        </div>
                    <?php else: ?>
                        <form method="POST" class="space-y-4" data-discount-form>
                            <?= csrfField() ?>
                            <input type="hidden" name="action" value="apply_category">
                            <input type="hidden" name="category_id" value="<?= (int) $selectedCategory['id'] ?>">

                            <div class="rounded-2xl border border-slate-200 bg-white p-5">
                                <h3 class="text-lg font-semibold text-slate-900"><?= htmlspecialchars($selectedCategory['name'], ENT_QUOTES, 'UTF-8') ?></h3>
                                <p class="mt-1 text-sm text-slate-500"><?= number_format((int) $selectedCategory['product_count']) ?> محصول در این دسته</p>

                                <div class="mt-4 grid gap-4 md:grid-cols-2">
                                    <div>
                                        <label class="mb-2 block text-sm font-medium text-slate-700">درصد تخفیف</label>
                                        <input type="number" name="percent" min="1" max="99" step="1" data-percent-input class="<?= $inputClass ?>" placeholder="مثلاً ۱۵">
                                    </div>
                                </div>

                                <button type="submit" class="<?= $buttonClass ?> mt-4">اعمال روی همه محصولات این دسته</button>
                            </div>

                            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                                <div class="overflow-x-auto">
                                    <table class="w-full min-w-[640px] text-right">
                                        <thead class="border-b border-slate-200 bg-slate-50">
                                            <tr>
                                                <th class="px-4 py-4 text-sm font-semibold text-slate-600">#</th>
                                                <th class="px-4 py-4 text-sm font-semibold text-slate-600">محصول</th>
                                                <th class="px-4 py-4 text-sm font-semibold text-slate-600">قیمت اصلی</th>
                                                <th class="px-4 py-4 text-sm font-semibold text-slate-600">تخفیف فعلی</th>
                                                <th class="px-4 py-4 text-sm font-semibold text-slate-600">قیمت نهایی</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-slate-100">
                                            <?php if (!$categoryProducts): ?>
                                                <tr>
                                                    <td colspan="5" class="px-6 py-12 text-center text-sm text-slate-400">این دسته محصولی ندارد.</td>
                                                </tr>
                                            <?php else: ?>
                                                <?php foreach ($categoryProducts as $index => $product): ?>
                                                    <?php $snapshot = productDiscountSnapshot($product); ?>
                                                    <tr data-product-row data-price="<?= htmlspecialchars((string) $snapshot['price'], ENT_QUOTES, 'UTF-8') ?>">
                                                        <td class="px-4 py-4 text-sm text-slate-500">
                                                            <?= adminFormatListRowNumber($index) ?>
                                                        </td>
                                                        <td class="px-4 py-4 font-medium text-slate-900"><?= htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8') ?></td>
                                                        <td class="px-4 py-4 text-sm"><?= number_format($snapshot['price']) ?></td>
                                                        <td class="px-4 py-4 text-sm"><?= $snapshot['has_discount'] ? $snapshot['percent'] . '٪' : 'ندارد' ?></td>
                                                        <td class="px-4 py-4 text-sm" data-preview-price>
                                                            <?= $snapshot['has_discount'] ? number_format((float) $snapshot['discount_price']) : '—' ?>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </form>
                    <?php endif; ?>
                </div>
            </div>

        <?php else: ?>
            <form method="GET" class="grid gap-3 rounded-2xl border border-slate-200 bg-white p-4 md:grid-cols-4">
                <input type="hidden" name="tab" value="active">
                <input type="text" name="q" value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>" placeholder="جستجوی تخفیف فعال" class="<?= $inputClass ?> md:col-span-2">
                <select name="category_id" class="<?= $inputClass ?>">
                    <option value="">همه دسته‌بندی‌ها</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?= (int) $category['id'] ?>" <?= $filterCategoryId === (int) $category['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($category['name'], ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="<?= $secondaryButtonClass ?>">اعمال فیلتر</button>
            </form>

            <form method="POST" class="space-y-4" data-discount-form>
                <?= csrfField() ?>
                <input type="hidden" name="action" value="clear_selected">

                <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-white p-4">
                    <p class="text-sm text-slate-500">انتخاب‌شده: <span data-selected-count class="font-semibold text-slate-900">0</span> محصول</p>
                    <button type="submit" class="<?= $secondaryButtonClass ?>">حذف تخفیف انتخاب‌شده‌ها</button>
                </div>

                <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[920px] text-right">
                            <thead class="border-b border-slate-200 bg-slate-50">
                                <tr>
                                    <th class="px-4 py-4 text-sm font-semibold text-slate-600">#</th>
                                    <th class="px-4 py-4"><input type="checkbox" data-select-all <?= $activeDiscounts ? '' : 'disabled' ?>></th>
                                    <th class="px-4 py-4 text-sm font-semibold text-slate-600">محصول</th>
                                    <th class="px-4 py-4 text-sm font-semibold text-slate-600">دسته‌بندی</th>
                                    <th class="px-4 py-4 text-sm font-semibold text-slate-600">قیمت اصلی</th>
                                    <th class="px-4 py-4 text-sm font-semibold text-slate-600">درصد</th>
                                    <th class="px-4 py-4 text-sm font-semibold text-slate-600">قیمت نهایی</th>
                                    <th class="px-4 py-4 text-sm font-semibold text-slate-600">ویرایش</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <?php if (!$activeDiscounts): ?>
                                    <tr>
                                        <td colspan="8" class="px-6 py-12 text-center text-sm text-slate-400">تخفیف فعالی پیدا نشد.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($activeDiscounts as $index => $product): ?>
                                        <?php $snapshot = productDiscountSnapshot($product); ?>
                                        <tr class="hover:bg-slate-50">
                                            <td class="px-4 py-4 text-sm text-slate-500">
                                                <?= adminFormatListRowNumber($index) ?>
                                            </td>
                                            <td class="px-4 py-4">
                                                <input type="checkbox" name="product_ids[]" value="<?= (int) $product['id'] ?>" data-product-check>
                                            </td>
                                            <td class="px-4 py-4 font-medium text-slate-900"><?= htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8') ?></td>
                                            <td class="px-4 py-4 text-sm text-slate-600"><?= htmlspecialchars($product['category_name'], ENT_QUOTES, 'UTF-8') ?></td>
                                            <td class="px-4 py-4 text-sm"><?= number_format($snapshot['price']) ?></td>
                                            <td class="px-4 py-4 text-sm text-rose-600"><?= $snapshot['percent'] ?>٪</td>
                                            <td class="px-4 py-4 text-sm font-medium"><?= number_format((float) $snapshot['discount_price']) ?></td>
                                            <td class="px-4 py-4">
                                                <div class="flex gap-2">
                                                    <input form="update-percent-<?= (int) $product['id'] ?>" type="number" name="percent" min="1" max="99" value="<?= (int) $snapshot['percent'] ?>" class="w-20 rounded-xl border border-slate-200 px-3 py-2 text-sm">
                                                    <button form="update-percent-<?= (int) $product['id'] ?>" class="rounded-xl bg-slate-900 px-3 py-2 text-xs font-medium text-white">ذخیره</button>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </form>

            <?php foreach ($activeDiscounts as $product): ?>
                <form id="update-percent-<?= (int) $product['id'] ?>" method="POST" class="hidden">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="update_percent">
                    <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
                </form>
            <?php endforeach; ?>
        <?php endif; ?>

    </div>
</main>

<script>
(function () {
    document.querySelectorAll('[data-discount-form]').forEach(function (form) {
        const selectAll = form.querySelector('[data-select-all]');
        const selectAllBtn = form.querySelector('[data-select-all-btn]');
        const checks = form.querySelectorAll('[data-product-check]');
        const countEl = form.querySelector('[data-selected-count]');
        const percentInput = form.querySelector('[data-percent-input]');

        function updateCount() {
            if (countEl) {
                countEl.textContent = String(form.querySelectorAll('[data-product-check]:checked').length);
            }
        }

        function updatePreview() {
            const percent = parseFloat(percentInput && percentInput.value ? percentInput.value : '');
            form.querySelectorAll('[data-product-row]').forEach(function (row) {
                const cell = row.querySelector('[data-preview-price]');
                if (!cell) {
                    return;
                }
                const price = parseFloat(row.getAttribute('data-price') || '0');
                if (!percent || percent <= 0 || percent >= 100 || price <= 0) {
                    return;
                }
                cell.textContent = Math.round(price * (1 - percent / 100)).toLocaleString('en-US');
            });
        }

        function setAll(checked) {
            checks.forEach(function (input) {
                input.checked = checked;
            });
            if (selectAll) {
                selectAll.checked = checked;
            }
            updateCount();
        }

        if (selectAll) {
            selectAll.addEventListener('change', function () {
                setAll(selectAll.checked);
            });
        }

        if (selectAllBtn) {
            selectAllBtn.addEventListener('click', function () {
                setAll(true);
            });
        }

        checks.forEach(function (input) {
            input.addEventListener('change', updateCount);
        });

        if (percentInput) {
            percentInput.addEventListener('input', updatePreview);
        }

        updateCount();
    });
})();
</script>

</body>
</html>
