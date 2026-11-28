<?php

require_once __DIR__ . '/../includes/auth-check.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../includes/content-helpers.php';
require_once __DIR__ . '/../../includes/store-pages.php';
require_once __DIR__ . '/../../includes/cms-content-pages.php';
require_once __DIR__ . '/../../includes/csrf.php';

$slug = trim((string) ($_GET['slug'] ?? $_POST['slug'] ?? ''));

if (!in_array($slug, cmsContentPageSlugs(), true)) {
    header('Location: /shop-project/admin/content/pages.php');
    exit;
}

cmsContentPagesEnsureTable($pdo);
ensureCmsContentPages($pdo);

$meta = cmsContentPageMeta($slug);
$pageTitle = 'ویرایش ' . $meta['label'];
$errors = [];
$success = '';
$inputClass = contentInputClass();

$doc = cmsContentPageGet($pdo, $slug);

if (!is_array($doc)) {
    $defaults = storePageDocuments()[$slug] ?? [];
    $doc = cmsContentPageNormalize(['slug' => $slug] + $defaults, $defaults['sections'] ?? [], $defaults['related'] ?? []);
}

$form = [
    'crumb' => $doc['crumb'],
    'title' => $doc['title'],
    'seo_title' => $doc['seo_title'],
    'meta_description' => $doc['description'],
    'eyebrow' => $doc['eyebrow'],
    'lead' => $doc['lead'],
];

$sections = [];
foreach ($doc['sections'] as $section) {
    $sections[] = [
        'heading' => (string) ($section['heading'] ?? ''),
        'body' => isset($section['body']) ? (string) $section['body'] : cmsParagraphsToBody($section['paragraphs'] ?? []),
    ];
}

$related = $doc['related'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfVerify($_POST['csrf_token'] ?? null)) {
        $errors[] = 'نشست منقضی شده است. صفحه را دوباره بارگذاری کنید.';
    }

    $form['crumb'] = trim((string) ($_POST['crumb'] ?? ''));
    $form['title'] = trim((string) ($_POST['title'] ?? ''));
    $form['seo_title'] = trim((string) ($_POST['seo_title'] ?? ''));
    $form['meta_description'] = trim((string) ($_POST['meta_description'] ?? ''));
    $form['eyebrow'] = trim((string) ($_POST['eyebrow'] ?? ''));
    $form['lead'] = trim((string) ($_POST['lead'] ?? ''));

    $headings = $_POST['section_heading'] ?? [];
    $bodies = $_POST['section_body'] ?? [];
    $sections = [];

    if (!is_array($headings)) {
        $headings = [];
    }
    if (!is_array($bodies)) {
        $bodies = [];
    }

    $count = max(count($headings), count($bodies));

    for ($i = 0; $i < $count; $i++) {
        $heading = isset($headings[$i]) && is_string($headings[$i]) ? trim($headings[$i]) : '';
        $body = isset($bodies[$i]) && is_string($bodies[$i]) ? trim($bodies[$i]) : '';
        $sections[] = ['heading' => $heading, 'body' => $body];
    }

    $relatedRows = contentPostedRepeatRows($_POST, 'related_label', 'related_url');
    $related = [];

    foreach ($relatedRows as $index => $row) {
        [$label, $url] = $row;
        if ($label === '' && $url === '') {
            continue;
        }
        if ($label === '' || $url === '') {
            $errors[] = 'لینک مرتبط ردیف ' . ($index + 1) . ': عنوان و آدرس را با هم پر کنید یا ردیف را خالی بگذارید.';
            continue;
        }
        if (!contentOptionalUrl($url)) {
            $errors[] = 'لینک مرتبط ردیف ' . ($index + 1) . ': آدرس باید با / یا http شروع شود.';
            continue;
        }
        $related[] = ['label' => $label, 'url' => $url];
    }

    if ($form['title'] === '') {
        $errors[] = 'عنوان صفحه الزامی است.';
    }

    if (mb_strlen($form['title']) > 200) {
        $errors[] = 'عنوان صفحه نباید بیشتر از ۲۰۰ کاراکتر باشد.';
    }

    if (mb_strlen($form['seo_title']) > 200) {
        $errors[] = 'عنوان سئو نباید بیشتر از ۲۰۰ کاراکتر باشد.';
    }

    if (mb_strlen($form['meta_description']) > 500) {
        $errors[] = 'توضیح سئو نباید بیشتر از ۵۰۰ کاراکتر باشد.';
    }

    if (!$errors) {
        try {
            cmsContentPageSave($pdo, $slug, $form, $sections, $related);
            $success = 'محتوای صفحه ذخیره شد.';
            $doc = cmsContentPageGet($pdo, $slug) ?? $doc;
            $form['crumb'] = $doc['crumb'];
            $form['title'] = $doc['title'];
            $form['seo_title'] = $doc['seo_title'];
            $form['meta_description'] = $doc['description'];
            $form['eyebrow'] = $doc['eyebrow'];
            $form['lead'] = $doc['lead'];
            $sections = [];
            foreach ($doc['sections'] as $section) {
                $sections[] = [
                    'heading' => (string) ($section['heading'] ?? ''),
                    'body' => isset($section['body']) ? (string) $section['body'] : cmsParagraphsToBody($section['paragraphs'] ?? []),
                ];
            }
            $related = $doc['related'];
        } catch (PDOException $exception) {
            $errors[] = 'ذخیره صفحه انجام نشد.';
        }
    }
}

if ($sections === []) {
    $sections[] = ['heading' => '', 'body' => ''];
}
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
                <p class="text-sm text-slate-500"><a href="/shop-project/admin/content/pages.php" class="hover:text-slate-800">صفحات محتوایی</a> / <?= contentEscape($meta['label']) ?></p>
                <h2 class="mt-2 text-2xl font-bold text-slate-900"><?= contentEscape($pageTitle) ?></h2>
                <p class="mt-2 text-sm text-slate-500">عنوان صفحه، متن مقدمه و هر بخش را جداگانه ویرایش کنید. پاراگراف‌های داخل هر بخش را با یک خط خالی از هم جدا کنید.</p>
            </div>
            <a href="<?= contentEscape($meta['url']) ?>" target="_blank" rel="noopener noreferrer" class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50">مشاهده در سایت</a>
        </div>

        <?php if ($success !== ''): ?>
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-700"><?= contentEscape($success) ?></div>
        <?php endif; ?>

        <?php if ($errors): ?>
            <div class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm leading-7 text-rose-700">
                <?php foreach ($errors as $error): ?>
                    <p><?= contentEscape($error) ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="POST" class="space-y-6">
            <?= csrfField() ?>
            <input type="hidden" name="slug" value="<?= contentEscape($slug) ?>">

            <section class="rounded-2xl border border-slate-200 bg-white p-6">
                <h3 class="font-semibold text-slate-900">مشخصات صفحه</h3>
                <div class="mt-5 grid gap-5 md:grid-cols-2">
                    <div>
                        <label class="mb-2 block text-sm font-medium text-slate-700" for="title">عنوان صفحه</label>
                        <input id="title" name="title" type="text" maxlength="200" required value="<?= contentEscape($form['title']) ?>" class="<?= $inputClass ?>">
                    </div>
                    <div>
                        <label class="mb-2 block text-sm font-medium text-slate-700" for="crumb">عنوان مسیر (breadcrumb)</label>
                        <input id="crumb" name="crumb" type="text" maxlength="150" value="<?= contentEscape($form['crumb']) ?>" class="<?= $inputClass ?>">
                    </div>
                    <div>
                        <label class="mb-2 block text-sm font-medium text-slate-700" for="eyebrow">خط بالای عنوان</label>
                        <input id="eyebrow" name="eyebrow" type="text" maxlength="120" value="<?= contentEscape($form['eyebrow']) ?>" class="<?= $inputClass ?>">
                    </div>
                    <div>
                        <label class="mb-2 block text-sm font-medium text-slate-700" for="seo_title">عنوان سئو (title مرورگر)</label>
                        <input id="seo_title" name="seo_title" type="text" maxlength="200" value="<?= contentEscape($form['seo_title']) ?>" class="<?= $inputClass ?>">
                    </div>
                    <div class="md:col-span-2">
                        <label class="mb-2 block text-sm font-medium text-slate-700" for="meta_description">توضیح سئو</label>
                        <textarea id="meta_description" name="meta_description" rows="2" maxlength="500" class="<?= $inputClass ?>"><?= contentEscape($form['meta_description']) ?></textarea>
                    </div>
                    <div class="md:col-span-2">
                        <label class="mb-2 block text-sm font-medium text-slate-700" for="lead">متن مقدمه</label>
                        <textarea id="lead" name="lead" rows="5" class="<?= $inputClass ?>"><?= contentEscape($form['lead']) ?></textarea>
                    </div>
                </div>
            </section>

            <section class="rounded-2xl border border-slate-200 bg-white p-6" data-repeat>
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h3 class="font-semibold text-slate-900">بخش‌های صفحه</h3>
                        <p class="mt-1 text-sm text-slate-500">هر بخش یک عنوان و متن دارد. ترتیب همین فهرست در سایت نمایش داده می‌شود.</p>
                    </div>
                    <button type="button" data-repeat-add class="rounded-xl border border-slate-200 px-4 py-2 text-sm">افزودن بخش</button>
                </div>
                <div class="admin-repeat admin-repeat--sections mt-5" data-repeat-list>
                    <?php foreach ($sections as $section): ?>
                        <div class="admin-repeat__row admin-repeat__row--section" data-repeat-item>
                            <button type="button" data-repeat-remove class="admin-repeat__remove admin-repeat__remove--icon" aria-label="حذف بخش" title="حذف بخش">حذف</button>
                            <div class="admin-repeat__section-fields">
                                <label class="admin-repeat__section-label">عنوان بخش</label>
                                <input name="section_heading[]" type="text" maxlength="200" value="<?= contentEscape($section['heading']) ?>" placeholder="مثلاً نگاه ما به زیبایی" class="admin-repeat__control">
                                <label class="admin-repeat__section-label">متن بخش</label>
                                <textarea name="section_body[]" rows="12" placeholder="متن این بخش را اینجا بنویسید. پاراگراف‌ها را با یک خط خالی از هم جدا کنید." class="admin-repeat__control admin-repeat__control--area"><?= contentEscape($section['body']) ?></textarea>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <template>
                    <div class="admin-repeat__row admin-repeat__row--section" data-repeat-item>
                        <button type="button" data-repeat-remove class="admin-repeat__remove admin-repeat__remove--icon" aria-label="حذف بخش" title="حذف بخش">حذف</button>
                        <div class="admin-repeat__section-fields">
                            <label class="admin-repeat__section-label">عنوان بخش</label>
                            <input name="section_heading[]" type="text" maxlength="200" placeholder="مثلاً نگاه ما به زیبایی" class="admin-repeat__control">
                            <label class="admin-repeat__section-label">متن بخش</label>
                            <textarea name="section_body[]" rows="12" placeholder="متن این بخش را اینجا بنویسید. پاراگراف‌ها را با یک خط خالی از هم جدا کنید." class="admin-repeat__control admin-repeat__control--area"></textarea>
                        </div>
                    </div>
                </template>
            </section>

            <section class="rounded-2xl border border-slate-200 bg-white p-6" data-repeat>
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h3 class="font-semibold text-slate-900">لینک‌های مرتبط</h3>
                        <p class="mt-1 text-sm text-slate-500">این لینک‌ها پایین صفحه نمایش داده می‌شوند.</p>
                    </div>
                    <button type="button" data-repeat-add class="rounded-xl border border-slate-200 px-4 py-2 text-sm">افزودن لینک</button>
                </div>
                <div class="admin-repeat mt-4" data-repeat-list>
                    <?php foreach ($related as $item): ?>
                        <div class="admin-repeat__row admin-repeat__row--link" data-repeat-item>
                            <input name="related_label[]" type="text" value="<?= contentEscape($item['label'] ?? '') ?>" placeholder="عنوان" class="admin-repeat__control">
                            <input name="related_url[]" type="text" dir="ltr" value="<?= contentEscape($item['url'] ?? '') ?>" placeholder="/shop-project/guide.php" class="admin-repeat__control admin-repeat__url">
                            <button type="button" data-repeat-remove class="admin-repeat__remove">حذف</button>
                        </div>
                    <?php endforeach; ?>
                </div>
                <template>
                    <div class="admin-repeat__row admin-repeat__row--link" data-repeat-item>
                        <input name="related_label[]" type="text" placeholder="عنوان" class="admin-repeat__control">
                        <input name="related_url[]" type="text" dir="ltr" placeholder="/shop-project/guide.php" class="admin-repeat__control admin-repeat__url">
                        <button type="button" data-repeat-remove class="admin-repeat__remove">حذف</button>
                    </div>
                </template>
            </section>

            <?php if ($slug === 'contact'): ?>
                <p class="text-sm leading-7 text-slate-500">فرم ارسال پیام در صفحه تماس ثابت است. تلفن، ایمیل و نشانی از بخش «فوتر» خوانده می‌شوند.</p>
            <?php endif; ?>

            <div class="flex justify-end gap-3">
                <a href="/shop-project/admin/content/pages.php" class="rounded-xl border border-slate-200 px-6 py-3 text-sm font-medium text-slate-700">بازگشت</a>
                <button type="submit" class="rounded-xl bg-slate-900 px-6 py-3 text-sm font-medium text-white transition hover:bg-slate-800">ذخیره صفحه</button>
            </div>
        </form>
    </div>
</main>

<script src="/shop-project/assets/js/admin-repeatable.js?v=2"></script>
</body>
</html>
