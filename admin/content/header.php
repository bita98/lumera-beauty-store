<?php

require_once __DIR__ . '/../includes/auth-check.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../includes/content-helpers.php';
require_once __DIR__ . '/../../includes/csrf.php';

$pageTitle = 'مدیریت هدر سایت';
$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfVerify($_POST['csrf_token'] ?? null)) {
        $errors[] = 'درخواست نامعتبر است. صفحه را دوباره بارگذاری کنید.';
    } else {
    $posted = is_array($_POST['content'] ?? null) ? $_POST['content'] : [];
    $data = [
        'brand_name' => postedContentValue($posted, 'brand_name'),
        'brand_tagline' => postedContentValue($posted, 'brand_tagline'),
        'announcement_enabled' => isset($posted['announcement_enabled']) ? '1' : '0',
        'announcement_text' => postedContentValue($posted, 'announcement_text'),
        'announcement_url' => postedContentValue($posted, 'announcement_url'),
    ];

    if ($data['announcement_url'] !== '' && !contentOptionalUrl($data['announcement_url'])) {
        $errors[] = 'لینک نوار اطلاع‌رسانی معتبر نیست.';
    }

    if (!$errors) {
        try {
            saveSiteContent($pdo, $data);
            $success = 'تنظیمات هدر ذخیره شد.';
        } catch (PDOException $exception) {
            $errors[] = 'ذخیره تنظیمات هدر انجام نشد.';
        }
    }

    if (!$errors) {
        $logoUrl = handleBrandLogoUpload($pdo, $_FILES['brand_logo'] ?? [], $errors);

        if ($logoUrl && $success !== '') {
            $success = 'تنظیمات هدر و لوگوی فروشگاه ذخیره شدند.';
        } elseif ($errors) {
            $success = '';
        }
    }
    }
}

$inputClass = contentInputClass();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $announcementEnabled = isset($_POST['content']['announcement_enabled']);
} else {
    global $siteContent;
    $announcementEnabled = array_key_exists('announcement_enabled', $siteContent)
        && siteSectionEnabled('announcement_enabled')
        && siteContentRaw('announcement_text') !== '';
}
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
            <h2 class="text-2xl font-bold text-slate-900">هدر سایت</h2>
            <p class="mt-2 text-sm text-slate-500">نام فروشگاه، لوگو، نوار اطلاع‌رسانی و متن صفحه درباره ما را از اینجا مدیریت کنید.</p>
        </div>

        <?php if ($success !== ''): ?>
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-700"><?= contentEscape($success) ?></div>
        <?php endif; ?>

        <?php foreach ($errors as $error): ?>
            <div class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-700"><?= contentEscape($error) ?></div>
        <?php endforeach; ?>

        <form method="POST" enctype="multipart/form-data" class="space-y-6">
            <?= csrfField() ?>
            <section class="rounded-2xl border border-slate-200 bg-white p-6">
                <h3 class="font-semibold text-slate-900">هویت فروشگاه</h3>
                <div class="mt-5 grid gap-5 md:grid-cols-2">
                    <div>
                        <label class="mb-2 block text-sm font-medium text-slate-700" for="brand_name">نام فروشگاه</label>
                        <input id="brand_name" name="content[brand_name]" type="text" value="<?= contentEscape(siteContentRaw('brand_name')) ?>" class="<?= $inputClass ?>">
                    </div>
                    <div>
                        <label class="mb-2 block text-sm font-medium text-slate-700" for="brand_tagline">شعار فروشگاه</label>
                        <input id="brand_tagline" name="content[brand_tagline]" type="text" value="<?= contentEscape(siteContentRaw('brand_tagline')) ?>" class="<?= $inputClass ?>">
                    </div>
                    <div class="md:col-span-2">
                        <label class="mb-2 block text-sm font-medium text-slate-700" for="brand_logo">لوگوی هدر</label>
                        <?php if (siteContentRaw('brand_logo_url') !== ''): ?>
                            <img src="<?= contentEscape(siteContentRaw('brand_logo_url')) ?>" alt="لوگوی فعلی" class="mb-3 h-16 max-w-40 rounded-lg border border-slate-200 bg-white object-contain p-2">
                        <?php endif; ?>
                        <input id="brand_logo" name="brand_logo" type="file" accept=".jpg,.jpeg,.png,.webp,.gif" class="<?= $inputClass ?>">
                        <p class="mt-2 text-xs text-slate-400">JPG، PNG، WEBP یا GIF — حداکثر ۲ مگابایت</p>
                    </div>
                </div>
            </section>

            <section class="rounded-2xl border border-slate-200 bg-white p-6">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h3 class="font-semibold text-slate-900">نوار اطلاع‌رسانی</h3>
                        <p class="mt-1 text-sm text-slate-500">اگر متن خالی باشد یا نمایش خاموش شود، نواری در فروشگاه دیده نمی‌شود.</p>
                    </div>
                    <label class="flex items-center gap-2 text-sm text-slate-700">
                        <input type="checkbox" name="content[announcement_enabled]" value="1" class="h-4 w-4" <?= $announcementEnabled ? 'checked' : '' ?>>
                        نمایش نوار
                    </label>
                </div>

                <div class="mt-5 grid gap-5">
                    <div>
                        <label class="mb-2 block text-sm font-medium text-slate-700" for="announcement_text">متن اطلاع‌رسانی</label>
                        <input id="announcement_text" name="content[announcement_text]" type="text" value="<?= contentEscape(siteContentRaw('announcement_text')) ?>" class="<?= $inputClass ?>">
                    </div>
                    <div>
                        <label class="mb-2 block text-sm font-medium text-slate-700" for="announcement_url">لینک مقصد (اختیاری)</label>
                        <input id="announcement_url" name="content[announcement_url]" type="text" dir="ltr" value="<?= contentEscape(siteContentRaw('announcement_url')) ?>" class="<?= $inputClass ?>">
                    </div>
                </div>
            </section>

            <p class="text-sm text-slate-500">متن صفحات درباره ما، تماس، راهنما، ارسال، قوانین و حریم خصوصی از منوی «صفحات محتوایی» ویرایش می‌شود.</p>

            <div class="flex justify-end">
                <button type="submit" class="rounded-xl bg-slate-900 px-6 py-3 text-sm font-medium text-white transition hover:bg-slate-800">ذخیره هدر</button>
            </div>
        </form>
    </div>
</main>

</body>
</html>
