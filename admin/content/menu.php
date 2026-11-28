<?php

require_once __DIR__ . '/../includes/auth-check.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../includes/header-menu.php';
require_once __DIR__ . '/../includes/content-helpers.php';

$pageTitle = 'مدیریت منوی هدر';

headerMenuEnsureTable($pdo);

$menuTree = headerMenuFullTree($pdo);
$menuPages = headerMenuInternalPages();
$menuCategories = headerMenuCategories($pdo, false);
$inputClass = contentInputClass();
?>

<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= contentEscape($pageTitle) ?></title>
    <link rel="stylesheet" href="/shop-project/assets/css/output.css">
    <link rel="stylesheet" href="/shop-project/assets/css/admin-content.css">
</head>
<body class="min-h-screen bg-slate-50 text-slate-800">

<?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

<main class="mr-64 min-h-screen">
    <?php require_once __DIR__ . '/../includes/header.php'; ?>

    <div class="space-y-6 p-6 md:p-8">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h2 class="text-2xl font-bold text-slate-900">منوی هدر</h2>
                <p class="mt-2 text-sm text-slate-500">آیتم‌های منوی فروشگاه را اضافه، ویرایش یا حذف کنید. برای ساخت زیرمنو، والد را از فهرست انتخاب کنید.</p>
            </div>
            <button type="button" id="header-menu-add-root" class="rounded-xl bg-slate-900 px-5 py-3 text-sm font-medium text-white transition hover:bg-slate-800">افزودن آیتم منو</button>
        </div>

        <div id="header-menu-feedback" class="hidden rounded-xl border p-4 text-sm"></div>

        <div id="header-menu-tree">
            <?php headerMenuRenderAdminTable($menuTree); ?>
        </div>
    </div>
</main>

<div id="header-menu-modal" class="admin-menu-modal" hidden>
    <form id="header-menu-form" class="admin-menu-modal__dialog space-y-5">
        <?= csrfField() ?>
        <input type="hidden" name="id" id="header-menu-id" value="">

        <h3 id="header-menu-modal-title" class="text-lg font-bold text-slate-900">افزودن آیتم منو</h3>
        <div id="header-menu-form-error" class="hidden rounded-xl border border-rose-200 bg-rose-50 p-3 text-sm text-rose-700"></div>

        <div>
            <label class="mb-2 block text-sm font-medium text-slate-700" for="header-menu-title">عنوان</label>
            <input id="header-menu-title" name="title" type="text" maxlength="150" required class="<?= $inputClass ?>">
        </div>

        <div>
            <label class="mb-2 block text-sm font-medium text-slate-700" for="header-menu-parent-id">آیتم والد</label>
            <select id="header-menu-parent-id" name="parent_id" class="<?= $inputClass ?>">
                <option value="">آیتم اصلی (بدون والد)</option>
            </select>
            <p class="mt-2 text-xs text-slate-500">اگر والد انتخاب شود، این ردیف به‌صورت زیرمنو ذخیره می‌شود.</p>
        </div>

        <div>
            <label class="mb-2 block text-sm font-medium text-slate-700" for="header-menu-page-shortcut">صفحات فروشگاه (اختیاری)</label>
            <select id="header-menu-page-shortcut" class="<?= $inputClass ?>">
                <option value="">انتخاب صفحه برای پر شدن لینک</option>
                <?php foreach ($menuPages as $page): ?>
                    <option value="<?= contentEscape($page['url']) ?>"><?= contentEscape($page['label']) ?></option>
                <?php endforeach; ?>
                <?php foreach ($menuCategories as $category): ?>
                    <option value="/shop-project/products.php?category=<?= (int) $category['id'] ?>">
                        دسته: <?= contentEscape($category['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div>
            <label class="mb-2 block text-sm font-medium text-slate-700" for="header-menu-link">آدرس لینک</label>
            <input id="header-menu-link" name="link" type="text" dir="ltr" class="<?= $inputClass ?>" placeholder="خالی، / یا https">
        </div>

        <div>
            <label class="mb-2 block text-sm font-medium text-slate-700" for="header-menu-sort-order">ترتیب نمایش</label>
            <input id="header-menu-sort-order" name="sort_order" type="number" min="0" step="1" class="<?= $inputClass ?>" placeholder="عدد کوچک‌تر زودتر نمایش داده می‌شود">
        </div>

        <label class="flex items-center gap-2 text-sm text-slate-700">
            <input id="header-menu-is-active" type="checkbox" checked>
            انتشار در فروشگاه
        </label>

        <div class="flex justify-end gap-2">
            <button type="button" id="header-menu-cancel" class="rounded-xl border border-slate-200 px-5 py-3 text-sm">انصراف</button>
            <button type="submit" class="rounded-xl bg-slate-900 px-5 py-3 text-sm font-medium text-white">ذخیره آیتم</button>
        </div>
    </form>
</div>

<script>
window.headerMenuConfig = {
    csrf: <?= json_encode(csrfToken(), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>,
    actionsUrl: '/shop-project/admin/content/menu-actions.php',
    tree: <?= json_encode(headerMenuTreePayload($menuTree), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE) ?>
};
</script>
<script src="/shop-project/assets/js/admin-header-menu.js?v=5"></script>

</body>
</html>
