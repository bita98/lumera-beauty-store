<?php

require_once __DIR__ . '/../includes/auth-check.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../includes/content-helpers.php';
require_once __DIR__ . '/../../includes/csrf.php';

$pageTitle = 'محتوای صفحه اصلی';
$activeContent = 'home';
$errors = [];
$success = '';

$textKeys = [
    'hero_title_start',
    'hero_description',
    'hero_button_text',
    'hero_button_url',
    'categories_title',
    'categories_description',
    'products_title',
    'products_description',
    'offers_title',
    'offers_description',
    'discounted_title',
    'discounted_description',
];

$toggleKeys = [
    'show_categories_section',
    'show_products_section',
    'show_discounted_section',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfVerify($_POST['csrf_token'] ?? null)) {
        $errors[] = 'درخواست نامعتبر است. صفحه را دوباره بارگذاری کنید.';
    } else {
    $posted = is_array($_POST['content'] ?? null) ? $_POST['content'] : [];
    $data = [];

    foreach ($textKeys as $key) {
        $data[$key] = postedContentValue($posted, $key);
    }

    foreach ($toggleKeys as $key) {
        $data[$key] = isset($posted[$key]) ? '1' : '0';
    }

    try {
        saveSiteContent($pdo, $data);
        $success = 'محتوای صفحه اصلی ذخیره شد.';
    } catch (PDOException $exception) {
        $errors[] = 'ذخیره محتوای صفحه اصلی انجام نشد.';
    }
    }
}

$inputClass = 'w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none transition focus:border-slate-900 focus:ring-2 focus:ring-slate-900/10';
?>

<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= contentEscape($pageTitle) ?></title>
    <link rel="stylesheet" href="/shop-project/assets/css/output.css">
</head>
<body class="min-h-screen bg-slate-50 text-slate-800">

<?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

<main class="mr-64 min-h-screen">
    <?php require_once __DIR__ . '/../includes/header.php'; ?>

    <div class="space-y-6 p-6 md:p-8">
        <div>
            <h2 class="text-2xl font-bold text-slate-900">صفحه اصلی</h2>
            <p class="mt-2 text-sm text-slate-500">عنوان و نمایش بخش‌های صفحه اصلی را تنظیم کنید. بنرهای تصویری از بخش «بنرها» در سایدبار مدیریت می‌شوند.</p>
        </div>


        <?php if ($success !== ''): ?>
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-700"><?= contentEscape($success) ?></div>
        <?php endif; ?>

        <?php foreach ($errors as $error): ?>
            <div class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-700"><?= contentEscape($error) ?></div>
        <?php endforeach; ?>

        <form method="POST" class="space-y-6">
            <?= csrfField() ?>
            <section class="rounded-2xl border border-slate-200 bg-white p-6">
                <h3 class="font-semibold text-slate-900">بنر متنی جایگزین</h3>
                <p class="mt-1 text-sm text-slate-500">اگر بنر تصویری فعال نباشد، این بخش در بالای صفحه اصلی نمایش داده می‌شود.</p>
                <div class="mt-5 grid gap-5 md:grid-cols-2">
                    <div class="md:col-span-2">
                        <label class="mb-2 block text-sm font-medium text-slate-700">عنوان</label>
                        <input name="content[hero_title_start]" type="text" value="<?= contentEscape(siteContentRaw('hero_title_start')) ?>" class="<?= $inputClass ?>">
                    </div>
                    <div class="md:col-span-2">
                        <label class="mb-2 block text-sm font-medium text-slate-700">توضیحات</label>
                        <textarea name="content[hero_description]" rows="3" class="<?= $inputClass ?>"><?= contentEscape(siteContentRaw('hero_description')) ?></textarea>
                    </div>
                    <div>
                        <label class="mb-2 block text-sm font-medium text-slate-700">متن دکمه</label>
                        <input name="content[hero_button_text]" type="text" value="<?= contentEscape(siteContentRaw('hero_button_text')) ?>" class="<?= $inputClass ?>">
                    </div>
                    <div>
                        <label class="mb-2 block text-sm font-medium text-slate-700">لینک دکمه</label>
                        <input name="content[hero_button_url]" type="text" dir="ltr" value="<?= contentEscape(siteContentRaw('hero_button_url')) ?>" class="<?= $inputClass ?>">
                    </div>
                </div>
            </section>

            <section class="rounded-2xl border border-violet-100 bg-violet-50/60 p-6">
                <h3 class="font-semibold text-slate-900">ردیف محصولات هر دسته‌بندی</h3>
                <p class="mt-2 text-sm leading-7 text-slate-600">برای نمایش چند بخش جدا مثل موبایل، لپ‌تاپ یا لوازم جانبی در صفحه اصلی، از صفحه اختصاصی بخش‌های دسته‌بندی استفاده کنید.</p>
                <a href="/shop-project/admin/content/category-sections.php" class="mt-4 inline-flex rounded-xl bg-slate-900 px-5 py-2.5 text-sm font-medium text-white hover:bg-slate-800">مدیریت بخش‌های دسته‌بندی</a>
            </section>

            <section class="rounded-2xl border border-slate-200 bg-white p-6">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h3 class="font-semibold text-slate-900">بخش دسته‌بندی‌ها</h3>
                    <label class="flex items-center gap-2 text-sm text-slate-700">
                        <input type="checkbox" name="content[show_categories_section]" value="1" class="h-4 w-4" <?= siteSectionEnabled('show_categories_section') ? 'checked' : '' ?>>
                        نمایش در صفحه اصلی
                    </label>
                </div>
                <div class="mt-5 grid gap-5 md:grid-cols-2">
                    <div>
                        <label class="mb-2 block text-sm font-medium text-slate-700">عنوان</label>
                        <input name="content[categories_title]" type="text" value="<?= contentEscape(siteContentRaw('categories_title')) ?>" class="<?= $inputClass ?>">
                    </div>
                    <div>
                        <label class="mb-2 block text-sm font-medium text-slate-700">توضیحات</label>
                        <input name="content[categories_description]" type="text" value="<?= contentEscape(siteContentRaw('categories_description')) ?>" class="<?= $inputClass ?>">
                    </div>
                </div>
            </section>

            <section class="rounded-2xl border border-slate-200 bg-white p-6">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h3 class="font-semibold text-slate-900">بخش محصولات</h3>
                    <label class="flex items-center gap-2 text-sm text-slate-700">
                        <input type="checkbox" name="content[show_products_section]" value="1" class="h-4 w-4" <?= siteSectionEnabled('show_products_section') ? 'checked' : '' ?>>
                        نمایش در صفحه اصلی
                    </label>
                </div>
                <div class="mt-5 grid gap-5 md:grid-cols-2">
                    <div>
                        <label class="mb-2 block text-sm font-medium text-slate-700">عنوان</label>
                        <input name="content[products_title]" type="text" value="<?= contentEscape(siteContentRaw('products_title')) ?>" class="<?= $inputClass ?>">
                    </div>
                    <div>
                        <label class="mb-2 block text-sm font-medium text-slate-700">توضیحات</label>
                        <input name="content[products_description]" type="text" value="<?= contentEscape(siteContentRaw('products_description')) ?>" class="<?= $inputClass ?>">
                    </div>
                </div>
            </section>

            <section class="rounded-2xl border border-slate-200 bg-white p-6">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h3 class="font-semibold text-slate-900">بخش پیشنهادها و تخفیف‌ها</h3>
                    <label class="flex items-center gap-2 text-sm text-slate-700">
                        <input type="checkbox" name="content[show_discounted_section]" value="1" class="h-4 w-4" <?= siteSectionEnabled('show_discounted_section') ? 'checked' : '' ?>>
                        نمایش در صفحه اصلی
                    </label>
                </div>
                <div class="mt-5 grid gap-5 md:grid-cols-2">
                    <div>
                        <label class="mb-2 block text-sm font-medium text-slate-700">عنوان پیشنهادها</label>
                        <input name="content[offers_title]" type="text" value="<?= contentEscape(siteContentRaw('offers_title')) ?>" class="<?= $inputClass ?>">
                    </div>
                    <div>
                        <label class="mb-2 block text-sm font-medium text-slate-700">توضیحات پیشنهادها</label>
                        <input name="content[offers_description]" type="text" value="<?= contentEscape(siteContentRaw('offers_description')) ?>" class="<?= $inputClass ?>">
                    </div>
                    <div>
                        <label class="mb-2 block text-sm font-medium text-slate-700">عنوان محصولات تخفیف‌دار</label>
                        <input name="content[discounted_title]" type="text" value="<?= contentEscape(siteContentRaw('discounted_title')) ?>" class="<?= $inputClass ?>">
                    </div>
                    <div>
                        <label class="mb-2 block text-sm font-medium text-slate-700">توضیحات محصولات تخفیف‌دار</label>
                        <input name="content[discounted_description]" type="text" value="<?= contentEscape(siteContentRaw('discounted_description')) ?>" class="<?= $inputClass ?>">
                    </div>
                </div>
            </section>

            <div class="flex justify-end gap-3">
                <a href="/shop-project/admin/content/banners.php" class="rounded-xl border border-slate-200 bg-white px-6 py-3 text-sm font-medium text-slate-700 transition hover:bg-slate-100">مدیریت بنرها</a>
                <button type="submit" class="rounded-xl bg-slate-900 px-6 py-3 text-sm font-medium text-white transition hover:bg-slate-800">ذخیره صفحه اصلی</button>
            </div>
        </form>
    </div>
</main>

</body>
</html>
