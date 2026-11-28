
<?php

require_once __DIR__ . '/../includes/auth-check.php';

$pageTitle = 'محصولات';

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../includes/product-helpers.php';

$success = $_GET['success'] ?? null;

$stmt = $pdo->query(
    'SELECT
        p.id,
        p.name,
        p.price,
        p.stock,
        p.image,
        p.status,
        p.created_at,
        c.name AS category_name
     FROM products p
     INNER JOIN categories c ON c.id = p.category_id
     ORDER BY p.id DESC'
);

$products = $stmt->fetchAll();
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

        <?php if ($success === 'created'): ?>
            <div class="flex items-center gap-3 rounded-2xl border border-emerald-100 bg-emerald-50 px-5 py-4 text-sm text-emerald-700">
                <span class="text-lg">✓</span>
                محصول با موفقیت ایجاد شد.
            </div>
        <?php elseif ($success === 'updated'): ?>
            <div class="flex items-center gap-3 rounded-2xl border border-emerald-100 bg-emerald-50 px-5 py-4 text-sm text-emerald-700">
                <span class="text-lg">✓</span>
                محصول با موفقیت ویرایش شد.
            </div>
        <?php elseif ($success === 'deleted'): ?>
            <div class="flex items-center gap-3 rounded-2xl border border-emerald-100 bg-emerald-50 px-5 py-4 text-sm text-emerald-700">
                <span class="text-lg">✓</span>
                محصول با موفقیت حذف شد.
            </div>
        <?php endif; ?>

        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-2xl font-bold text-slate-900">محصولات</h2>
                <p class="mt-2 text-sm text-slate-500">مدیریت محصولات فروشگاه</p>
            </div>

            <a
                href="/shop-project/admin/products/create.php"
                class="inline-flex items-center justify-center gap-2 rounded-xl bg-slate-900 px-5 py-3 text-sm font-medium text-white transition hover:bg-slate-800"
            >
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M12 5v14"/>
                    <path d="M5 12h14"/>
                </svg>
                افزودن محصول
            </a>
        </div>

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[720px] text-right">
                    <thead class="border-b border-slate-200 bg-slate-50">
                        <tr>
                            <th class="px-6 py-4 text-sm font-semibold text-slate-600">#</th>
                            <th class="px-6 py-4 text-sm font-semibold text-slate-600">تصویر</th>
                            <th class="px-6 py-4 text-sm font-semibold text-slate-600">نام محصول</th>
                            <th class="px-6 py-4 text-sm font-semibold text-slate-600">دسته‌بندی</th>
                            <th class="px-6 py-4 text-sm font-semibold text-slate-600">قیمت</th>
                            <th class="px-6 py-4 text-sm font-semibold text-slate-600">موجودی</th>
                            <th class="px-6 py-4 text-sm font-semibold text-slate-600">وضعیت</th>
                            <th class="px-6 py-4 text-sm font-semibold text-slate-600">عملیات</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-slate-100">
                        <?php if (!$products): ?>
                            <tr>
                                <td colspan="8" class="px-6 py-12 text-center text-sm text-slate-400">
                                    هنوز محصولی ایجاد نشده است.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($products as $index => $product): ?>
                                <tr class="transition hover:bg-slate-50">
                                    <td class="px-6 py-4 text-sm text-slate-500">
                                        <?= adminFormatListRowNumber($index) ?>
                                    </td>

                                    <td class="px-6 py-4">
                                        <?php if (!empty($product['image'])): ?>
                                            <img
                                                src="<?= htmlspecialchars(productImageUrl($product['image']), ENT_QUOTES, 'UTF-8') ?>"
                                                alt="<?= htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8') ?>"
                                                class="h-12 w-12 rounded-xl object-cover"
                                            >
                                        <?php else: ?>
                                            <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-slate-100 text-slate-400">
                                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                    <rect x="3" y="3" width="18" height="18" rx="2"/>
                                                    <circle cx="8.5" cy="8.5" r="1.5"/>
                                                    <path d="m21 15-5-5L5 21"/>
                                                </svg>
                                            </div>
                                        <?php endif; ?>
                                    </td>

                                    <td class="px-6 py-4">
                                        <span class="font-medium text-slate-900">
                                            <?= htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                    </td>

                                    <td class="px-6 py-4 text-sm text-slate-600">
                                        <?= htmlspecialchars($product['category_name'], ENT_QUOTES, 'UTF-8') ?>
                                    </td>

                                    <td class="px-6 py-4 text-sm font-medium text-slate-900">
                                        <?= number_format((float) $product['price']) ?>
                                        <span class="text-xs font-normal text-slate-400">تومان</span>
                                    </td>

                                    <td class="px-6 py-4">
                                        <?php if ((int) $product['stock'] > 0): ?>
                                            <span class="text-sm text-slate-700"><?= (int) $product['stock'] ?></span>
                                        <?php else: ?>
                                            <span class="rounded-full bg-red-50 px-3 py-1 text-xs font-medium text-red-600">ناموجود</span>
                                        <?php endif; ?>
                                    </td>

                                    <td class="px-6 py-4">
                                        <?php if ($product['status']): ?>
                                            <span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-medium text-emerald-600">فعال</span>
                                        <?php else: ?>
                                            <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-500">غیرفعال</span>
                                        <?php endif; ?>
                                    </td>

                                    <td class="px-6 py-4">
                                        <div class="flex items-center gap-2">
                                            <a
                                                href="/shop-project/admin/products/edit.php?id=<?= (int) $product['id'] ?>"
                                                class="flex h-9 w-9 items-center justify-center rounded-lg text-slate-500 transition hover:bg-slate-100 hover:text-slate-900"
                                                aria-label="ویرایش"
                                            >
                                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                    <path d="M12 20h9"/>
                                                    <path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/>
                                                </svg>
                                            </a>

                                            <a
                                                href="/shop-project/admin/products/delete.php?id=<?= (int) $product['id'] ?>"
                                                class="flex h-9 w-9 items-center justify-center rounded-lg text-red-500 transition hover:bg-red-50"
                                                aria-label="حذف"
                                            >
                                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                    <path d="M3 6h18"/>
                                                    <path d="M8 6V4h8v2"/>
                                                    <path d="M19 6l-1 14H6L5 6"/>
                                                    <path d="M10 11v5"/>
                                                    <path d="M14 11v5"/>
                                                </svg>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</main>

</body>
</html>