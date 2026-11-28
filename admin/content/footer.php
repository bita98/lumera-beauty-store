<?php

require_once __DIR__ . '/../includes/auth-check.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../includes/content-helpers.php';
require_once __DIR__ . '/../../includes/csrf.php';

$pageTitle = 'مدیریت فوتر';
$errors = [];
$success = '';
$socialCatalog = contentSocialNetworkCatalog();

$scalarKeys = [
    'footer_description',
    'footer_links_title',
    'footer_contact_title',
    'footer_copyright',
    'footer_bottom_note',
    'contact_phone',
    'contact_email',
    'contact_address',
];

$form = [];

foreach ($scalarKeys as $key) {
    $form[$key] = siteContentRaw($key);
}

$socialItems = [];
foreach (siteFooterSocialItems() as $item) {
    $label = (string) ($item['label'] ?? '');
    $socialItems[] = [
        'network' => contentSocialNetworkKey($label),
        'label' => $label,
        'url' => (string) ($item['url'] ?? ''),
    ];
}

$linkItems = siteFooterLinkItems();
$footerLogoUrl = siteContentRaw('footer_logo_url');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfVerify($_POST['csrf_token'] ?? null)) {
        $errors[] = 'درخواست نامعتبر است. صفحه را دوباره بارگذاری کنید.';
    } elseif (contentPostExceededLimit()) {
        $errors[] = 'حجم ارسال‌شده بیشتر از محدودیت سرور است. لوگوی قبلی بدون تغییر باقی ماند.';
    } else {
        $posted = is_array($_POST['content'] ?? null) ? $_POST['content'] : [];

        foreach ($scalarKeys as $key) {
            $form[$key] = postedContentValue($posted, $key);
        }

        $socialItems = contentPostedSocialItems($_POST);

        foreach ($socialItems as $index => $item) {
            $rowNumber = $index + 1;
            $label = $item['label'];
            $url = $item['url'];
            $network = $item['network'];

            if ($label === '' && $url === '' && ($network === '' || $network === 'other')) {
                continue;
            }

            if ($label === '') {
                $errors[] = 'شبکه اجتماعی ردیف ' . $rowNumber . ': نوع شبکه یا عنوان را مشخص کنید.';
            }

            if ($url === '') {
                $errors[] = 'شبکه اجتماعی ردیف ' . $rowNumber . ': آدرس را وارد کنید یا ردیف را خالی بگذارید.';
            } elseif (!contentOptionalUrl($url)) {
                $errors[] = 'شبکه اجتماعی ردیف ' . $rowNumber . ': آدرس باید با / یا http شروع شود.';
            }
        }

        $linkItems = [];
        foreach (contentPostedRepeatRows($_POST, 'footer_link_text', 'footer_link_url') as $index => $row) {
            [$text, $url] = $row;
            $linkItems[] = ['text' => $text, 'url' => $url];
            $rowNumber = $index + 1;

            if ($text === '' && $url === '') {
                continue;
            }

            if ($text === '') {
                $errors[] = 'لینک فوتر ردیف ' . $rowNumber . ': عنوان را وارد کنید یا آدرس را خالی بگذارید.';
            }

            if ($url === '') {
                $errors[] = 'لینک فوتر ردیف ' . $rowNumber . ': آدرس را وارد کنید یا عنوان را خالی بگذارید.';
            } elseif (!contentOptionalUrl($url)) {
                $errors[] = 'لینک فوتر ردیف ' . $rowNumber . ': آدرس باید با / یا http شروع شود.';
            }
        }

        if ($form['contact_email'] !== '' && !filter_var($form['contact_email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'ایمیل واردشده معتبر نیست.';
        }

        if (!contentOptionalPhone($form['contact_phone'])) {
            $errors[] = 'شماره تلفن واردشده معتبر نیست.';
        }

        $deleteLogo = !empty($_POST['delete_footer_logo']);
        $uploadedLogo = null;
        $oldLogoUrl = siteContentRaw('footer_logo_url');

        if (!$deleteLogo) {
            $uploadedLogo = processSiteLogoUpload($_FILES['footer_logo'] ?? [], $errors, 'footer-logo');
        }

        if (!$errors) {
            $socialToSave = [];
            foreach ($socialItems as $item) {
                if ($item['label'] !== '' && $item['url'] !== '') {
                    $socialToSave[] = [
                        'label' => $item['label'],
                        'url' => $item['url'],
                    ];
                }
            }

            $linksToSave = [];
            foreach ($linkItems as $item) {
                if ($item['text'] !== '' && $item['url'] !== '') {
                    $linksToSave[] = $item;
                }
            }

            $pairs = $form;
            $pairs['footer_social_items'] = json_encode($socialToSave, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $pairs['footer_link_items'] = json_encode($linksToSave, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $jsonFailed = $pairs['footer_social_items'] === false || $pairs['footer_link_items'] === false;

            if ($jsonFailed) {
                $errors[] = 'ذخیره فهرست لینک‌ها انجام نشد. اطلاعات قبلی بدون تغییر باقی ماند.';

                if ($uploadedLogo) {
                    deleteManagedSiteFile($uploadedLogo);
                }
            } else {
                if ($deleteLogo) {
                    $pairs['footer_logo_url'] = '';
                } elseif ($uploadedLogo) {
                    $pairs['footer_logo_url'] = $uploadedLogo;
                }

                try {
                    $pdo->beginTransaction();
                    saveSiteContent($pdo, $pairs, false);
                    $pdo->commit();

                    if ($deleteLogo || $uploadedLogo) {
                        if ($oldLogoUrl !== '' && $oldLogoUrl !== ($pairs['footer_logo_url'] ?? $oldLogoUrl)) {
                            deleteManagedSiteFile($oldLogoUrl);
                        }
                    }

                    $success = 'تنظیمات فوتر ذخیره شد.';
                    $socialItems = [];
                    foreach ($socialToSave as $item) {
                        $socialItems[] = [
                            'network' => contentSocialNetworkKey($item['label']),
                            'label' => $item['label'],
                            'url' => $item['url'],
                        ];
                    }
                    $linkItems = $linksToSave;
                    $footerLogoUrl = siteContentRaw('footer_logo_url');
                } catch (PDOException $exception) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }

                    if ($uploadedLogo) {
                        deleteManagedSiteFile($uploadedLogo);
                    }

                    $errors[] = 'ذخیره فوتر انجام نشد. اطلاعات قبلی بدون تغییر باقی ماند.';
                }
            }
        } elseif ($uploadedLogo) {
            deleteManagedSiteFile($uploadedLogo);
        }
    }
}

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
        <div>
            <h2 class="text-2xl font-bold text-slate-900">فوتر سایت</h2>
            <p class="mt-2 text-sm text-slate-500">همه فیلدها اختیاری هستند. ردیف خالی ذخیره نمی‌شود و در فروشگاه نمایش داده نمی‌شود.</p>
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
                <h3 class="font-semibold text-slate-900">لوگوی فوتر</h3>
                <div class="mt-4">
                    <?php if ($footerLogoUrl !== ''): ?>
                        <img src="<?= contentEscape($footerLogoUrl) ?>" alt="لوگوی فعلی فوتر" class="mb-3 h-16 max-w-40 rounded-lg border border-slate-200 bg-white object-contain p-2">
                        <label class="mb-4 flex items-center gap-2 text-sm text-slate-700">
                            <input type="checkbox" name="delete_footer_logo" value="1" class="h-4 w-4" <?= !empty($_POST['delete_footer_logo']) && $errors ? 'checked' : '' ?>>
                            حذف لوگوی فوتر
                        </label>
                    <?php endif; ?>
                    <label class="mb-2 block text-sm font-medium text-slate-700" for="footer_logo">آپلود یا جایگزینی لوگو</label>
                    <input id="footer_logo" name="footer_logo" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" class="<?= $inputClass ?>">
                    <p class="mt-2 text-xs text-slate-400">JPG، PNG یا WEBP — حداکثر ۲ مگابایت</p>
                </div>
            </section>

            <section class="rounded-2xl border border-slate-200 bg-white p-6">
                <h3 class="font-semibold text-slate-900">معرفی فروشگاه</h3>
                <div class="mt-4">
                    <label class="mb-2 block text-sm font-medium text-slate-700" for="footer_description">متن معرفی</label>
                    <textarea id="footer_description" name="content[footer_description]" rows="3" class="<?= $inputClass ?>"><?= contentEscape(contentFormValue($form, 'footer_description')) ?></textarea>
                </div>
                <div class="mt-4 grid gap-4 md:grid-cols-2">
                    <div>
                        <label class="mb-2 block text-sm font-medium text-slate-700" for="footer_links_title">عنوان ستون لینک‌ها</label>
                        <input id="footer_links_title" name="content[footer_links_title]" type="text" value="<?= contentEscape(contentFormValue($form, 'footer_links_title')) ?>" class="<?= $inputClass ?>">
                    </div>
                    <div>
                        <label class="mb-2 block text-sm font-medium text-slate-700" for="footer_contact_title">عنوان ستون تماس</label>
                        <input id="footer_contact_title" name="content[footer_contact_title]" type="text" value="<?= contentEscape(contentFormValue($form, 'footer_contact_title')) ?>" class="<?= $inputClass ?>">
                    </div>
                </div>
            </section>

            <section class="rounded-2xl border border-slate-200 bg-white p-6">
                <h3 class="font-semibold text-slate-900">اطلاعات تماس</h3>
                <div class="mt-4 grid gap-4 md:grid-cols-2">
                    <div>
                        <label class="mb-2 block text-sm font-medium text-slate-700" for="contact_phone">شماره تلفن</label>
                        <input id="contact_phone" name="content[contact_phone]" type="text" dir="ltr" value="<?= contentEscape(contentFormValue($form, 'contact_phone')) ?>" class="<?= $inputClass ?>">
                    </div>
                    <div>
                        <label class="mb-2 block text-sm font-medium text-slate-700" for="contact_email">ایمیل</label>
                        <input id="contact_email" name="content[contact_email]" type="text" dir="ltr" value="<?= contentEscape(contentFormValue($form, 'contact_email')) ?>" class="<?= $inputClass ?>">
                    </div>
                    <div class="md:col-span-2">
                        <label class="mb-2 block text-sm font-medium text-slate-700" for="contact_address">آدرس</label>
                        <textarea id="contact_address" name="content[contact_address]" rows="2" class="<?= $inputClass ?>"><?= contentEscape(contentFormValue($form, 'contact_address')) ?></textarea>
                    </div>
                </div>
            </section>

            <section class="rounded-2xl border border-slate-200 bg-white p-6" data-repeat>
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h3 class="font-semibold text-slate-900">شبکه‌های اجتماعی</h3>
                    <button type="button" data-repeat-add class="rounded-xl border border-slate-200 px-4 py-2 text-sm">افزودن شبکه اجتماعی</button>
                </div>
                <div class="admin-repeat mt-4" data-repeat-list>
                    <?php foreach ($socialItems as $item): ?>
                        <?php $network = $item['network'] !== '' ? $item['network'] : 'other'; ?>
                        <div class="admin-repeat__row" data-repeat-item data-social-row>
                            <select name="social_network[]" class="admin-repeat__control" data-social-network>
                                <option value="">انتخاب شبکه</option>
                                <?php foreach ($socialCatalog as $key => $name): ?>
                                    <option value="<?= contentEscape($key) ?>" <?= $network === $key ? 'selected' : '' ?>><?= contentEscape($name) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <input name="social_url[]" type="text" dir="ltr" value="<?= contentEscape($item['url'] ?? '') ?>" placeholder="https://" class="admin-repeat__control admin-repeat__url">
                            <button type="button" data-repeat-remove class="admin-repeat__remove">حذف</button>
                            <div class="admin-repeat__custom" data-social-custom <?= $network === 'other' ? '' : 'hidden' ?>>
                                <input name="social_label[]" type="text" value="<?= $network === 'other' ? contentEscape($item['label'] ?? '') : '' ?>" placeholder="عنوان نمایشی" class="admin-repeat__control">
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <template>
                    <div class="admin-repeat__row" data-repeat-item data-social-row>
                        <select name="social_network[]" class="admin-repeat__control" data-social-network>
                            <option value="">انتخاب شبکه</option>
                            <?php foreach ($socialCatalog as $key => $name): ?>
                                <option value="<?= contentEscape($key) ?>"><?= contentEscape($name) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <input name="social_url[]" type="text" dir="ltr" placeholder="https://" class="admin-repeat__control admin-repeat__url">
                        <button type="button" data-repeat-remove class="admin-repeat__remove">حذف</button>
                        <div class="admin-repeat__custom" data-social-custom hidden>
                            <input name="social_label[]" type="text" placeholder="عنوان نمایشی" class="admin-repeat__control">
                        </div>
                    </div>
                </template>
            </section>

            <section class="rounded-2xl border border-slate-200 bg-white p-6" data-repeat>
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h3 class="font-semibold text-slate-900">لینک‌های فوتر</h3>
                    <button type="button" data-repeat-add class="rounded-xl border border-slate-200 px-4 py-2 text-sm">افزودن لینک</button>
                </div>
                <div class="admin-repeat mt-4" data-repeat-list>
                    <?php foreach ($linkItems as $item): ?>
                        <div class="admin-repeat__row admin-repeat__row--link" data-repeat-item>
                            <input name="footer_link_text[]" type="text" value="<?= contentEscape($item['text'] ?? '') ?>" placeholder="عنوان" class="admin-repeat__control">
                            <input name="footer_link_url[]" type="text" dir="ltr" value="<?= contentEscape($item['url'] ?? '') ?>" placeholder="/shop-project/about.php" class="admin-repeat__control admin-repeat__url">
                            <button type="button" data-repeat-remove class="admin-repeat__remove">حذف</button>
                        </div>
                    <?php endforeach; ?>
                </div>
                <template>
                    <div class="admin-repeat__row admin-repeat__row--link" data-repeat-item>
                        <input name="footer_link_text[]" type="text" placeholder="عنوان" class="admin-repeat__control">
                        <input name="footer_link_url[]" type="text" dir="ltr" placeholder="/shop-project/about.php" class="admin-repeat__control admin-repeat__url">
                        <button type="button" data-repeat-remove class="admin-repeat__remove">حذف</button>
                    </div>
                </template>
            </section>

            <section class="rounded-2xl border border-slate-200 bg-white p-6">
                <h3 class="font-semibold text-slate-900">متن پایین فوتر</h3>
                <div class="mt-4 grid gap-4 md:grid-cols-2">
                    <div>
                        <label class="mb-2 block text-sm font-medium text-slate-700" for="footer_copyright">متن کپی‌رایت</label>
                        <input id="footer_copyright" name="content[footer_copyright]" type="text" value="<?= contentEscape(contentFormValue($form, 'footer_copyright')) ?>" class="<?= $inputClass ?>">
                    </div>
                    <div>
                        <label class="mb-2 block text-sm font-medium text-slate-700" for="footer_bottom_note">یادداشت پایین صفحه</label>
                        <input id="footer_bottom_note" name="content[footer_bottom_note]" type="text" value="<?= contentEscape(contentFormValue($form, 'footer_bottom_note')) ?>" class="<?= $inputClass ?>">
                    </div>
                </div>
            </section>

            <div class="flex justify-end">
                <button type="submit" class="rounded-xl bg-slate-900 px-6 py-3 text-sm font-medium text-white transition hover:bg-slate-800">ذخیره فوتر</button>
            </div>
        </form>
    </div>
</main>

<script src="/shop-project/assets/js/admin-repeatable.js?v=2"></script>

</body>
</html>
