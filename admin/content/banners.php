<?php

require_once __DIR__ . '/../includes/auth-check.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/csrf.php';

$pageTitle = 'مدیریت بنرها';
$activeContent = 'banners';
$errors = [];
$success = '';

$uploadDir = __DIR__ . '/../../uploads/banners/';
$uploadUrl = '/shop-project/uploads/banners/';

if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

function escapeBanner($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfVerify($_POST['csrf_token'] ?? null)) {
        $errors[] = 'درخواست نامعتبر است. صفحه را دوباره بارگذاری کنید.';
    } else {
    $action = $_POST['action'] ?? '';

    if ($action === 'delete') {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

        if ($id) {
            $stmt = $pdo->prepare('SELECT image FROM site_banners WHERE id = ?');
            $stmt->execute([$id]);
            $banner = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($banner) {
                $stmt = $pdo->prepare('DELETE FROM site_banners WHERE id = ?');
                $stmt->execute([$id]);

                if (!empty($banner['image'])) {
                    $filePath = $uploadDir . basename($banner['image']);

                    if (is_file($filePath)) {
                        unlink($filePath);
                    }
                }

                $success = 'بنر با موفقیت حذف شد.';
            }
        }
    }

    if ($action === 'save') {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT) ?: 0;
        $title = trim($_POST['title'] ?? '');
        $subtitle = trim($_POST['subtitle'] ?? '');
        $buttonText = trim($_POST['button_text'] ?? '');
        $buttonUrl = trim($_POST['button_url'] ?? '');
        $position = filter_input(INPUT_POST, 'position', FILTER_VALIDATE_INT);

        $position = $position !== false && $position !== null
            ? max(0, $position)
            : 0;

        $isActive = isset($_POST['is_active']) ? 1 : 0;
        $image = null;

        if ($title === '') {
            $errors[] = 'عنوان بنر الزامی است.';
        }

        if ($buttonUrl !== '' && !preg_match('~^(https?://|/|#)~i', $buttonUrl)) {
            $errors[] = 'لینک دکمه معتبر نیست.';
        }

        if (
            isset($_FILES['image']) &&
            $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE
        ) {
            if ($_FILES['image']['error'] !== UPLOAD_ERR_OK) {
                $errors[] = 'آپلود تصویر ناموفق بود.';
            } else {
                $file = $_FILES['image'];

                if ($file['size'] > 5 * 1024 * 1024) {
                    $errors[] = 'حجم تصویر نباید بیشتر از ۵ مگابایت باشد.';
                } else {
                    $finfo = new finfo(FILEINFO_MIME_TYPE);
                    $mime = $finfo->file($file['tmp_name']);

                    $allowedTypes = [
                        'image/jpeg' => 'jpg',
                        'image/png' => 'png',
                        'image/webp' => 'webp',
                    ];

                    if (!isset($allowedTypes[$mime])) {
                        $errors[] = 'فرمت تصویر باید JPG، PNG یا WebP باشد.';
                    } else {
                        $image = bin2hex(random_bytes(16))
                            . '.' . $allowedTypes[$mime];
                    }
                }
            }
        }

        $oldImage = null;

        if (!$errors && $id > 0) {
            $stmt = $pdo->prepare('SELECT image FROM site_banners WHERE id = ?');
            $stmt->execute([$id]);
            $existing = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$existing) {
                $errors[] = 'بنر موردنظر پیدا نشد.';
            } else {
                $oldImage = $existing['image'];
            }
        }

        if (!$errors) {
            if ($image !== null) {
                if (!move_uploaded_file(
                    $_FILES['image']['tmp_name'],
                    $uploadDir . $image
                )) {
                    $errors[] = 'ذخیره تصویر انجام نشد.';
                } else {
                    $image = $uploadUrl . $image;
                }
            }

            if (!$errors) {
                if ($id > 0) {
                    if ($image !== null) {
                        $stmt = $pdo->prepare(
                            'UPDATE site_banners
                             SET title = ?, subtitle = ?, image = ?,
                                 button_text = ?, button_url = ?,
                                 position = ?, is_active = ?
                             WHERE id = ?'
                        );

                        $stmt->execute([
                            $title,
                            $subtitle,
                            $image,
                            $buttonText,
                            $buttonUrl,
                            $position,
                            $isActive,
                            $id,
                        ]);

                        if ($oldImage) {
                            $oldPath = $uploadDir . basename($oldImage);

                            if (is_file($oldPath)) {
                                unlink($oldPath);
                            }
                        }
                    } else {
                        $stmt = $pdo->prepare(
                            'UPDATE site_banners
                             SET title = ?, subtitle = ?,
                                 button_text = ?, button_url = ?,
                                 position = ?, is_active = ?
                             WHERE id = ?'
                        );

                        $stmt->execute([
                            $title,
                            $subtitle,
                            $buttonText,
                            $buttonUrl,
                            $position,
                            $isActive,
                            $id,
                        ]);
                    }
                } else {
                    $stmt = $pdo->prepare(
                        'INSERT INTO site_banners
                         (title, subtitle, image, button_text, button_url,
                          position, is_active)
                         VALUES (?, ?, ?, ?, ?, ?, ?)'
                    );

                    $stmt->execute([
                        $title,
                        $subtitle,
                        $image,
                        $buttonText,
                        $buttonUrl,
                        $position,
                        $isActive,
                    ]);
                }

                header('Location: banners.php?saved=1');
                exit;
            }
        }
    }
    }
}

if (isset($_GET['saved'])) {
    $success = 'تغییرات با موفقیت ذخیره شد.';
}

$editBanner = null;

if (isset($_GET['edit'])) {
    $editId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);

    if ($editId) {
        $stmt = $pdo->prepare('SELECT * FROM site_banners WHERE id = ?');
        $stmt->execute([$editId]);
        $editBanner = $stmt->fetch(PDO::FETCH_ASSOC);
    }
}

$stmt = $pdo->query(
    'SELECT * FROM site_banners ORDER BY position ASC, id DESC'
);
$banners = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= escapeBanner($pageTitle) ?></title>
    <link rel="stylesheet" href="/shop-project/assets/css/output.css">
</head>

<body class="min-h-screen bg-slate-50 text-slate-800">

<?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

<main class="mr-64 min-h-screen">
    <?php require_once __DIR__ . '/../includes/header.php'; ?>

    <div class="space-y-6 p-6 md:p-8">

        <div>
            <h2 class="text-2xl font-bold text-slate-900">بنرهای صفحه اصلی</h2>
            <p class="mt-2 text-sm text-slate-500">تصویر، عنوان، لینک و ترتیب نمایش بنرها را مدیریت کنید.</p>
        </div>


        <?php if ($success): ?>
            <div class="rounded-xl bg-green-50 p-4 text-green-700">
                <?= escapeBanner($success) ?>
            </div>
        <?php endif; ?>

        <?php if ($errors): ?>
            <div class="space-y-2 rounded-xl bg-red-50 p-4 text-red-700">
                <?php foreach ($errors as $error): ?>
                    <p><?= escapeBanner($error) ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 md:p-7">
            <h2 class="mb-6 text-lg font-bold">
                <?= $editBanner ? 'ویرایش بنر' : 'افزودن بنر جدید' ?>
            </h2>

            <form method="POST" enctype="multipart/form-data" class="space-y-5">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="id"
                       value="<?= (int) ($editBanner['id'] ?? 0) ?>">

                <div class="grid gap-5 md:grid-cols-2">
                    <div>
                        <label class="mb-2 block text-sm font-medium">عنوان بنر *</label>
                        <input type="text" name="title" required
                               value="<?= escapeBanner($editBanner['title'] ?? '') ?>"
                               class="w-full rounded-xl border border-slate-200 px-4 py-3 outline-none focus:border-slate-900 focus:ring-2 focus:ring-slate-900/10">
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-medium">ترتیب نمایش</label>
                        <input type="number" name="position" min="0"
                               value="<?= (int) ($editBanner['position'] ?? 0) ?>"
                               class="w-full rounded-xl border border-slate-200 px-4 py-3 outline-none focus:border-slate-900 focus:ring-2 focus:ring-slate-900/10">
                    </div>
                </div>

                <div>
                    <label class="mb-2 block text-sm font-medium">توضیحات بنر</label>
                    <textarea name="subtitle" rows="3"
                              class="w-full rounded-xl border border-slate-200 px-4 py-3 outline-none focus:border-slate-900 focus:ring-2 focus:ring-slate-900/10"><?= escapeBanner($editBanner['subtitle'] ?? '') ?></textarea>
                </div>

                <div>
                    <label class="mb-2 block text-sm font-medium">تصویر بنر</label>
                    <input type="file" name="image" accept=".jpg,.jpeg,.png,.webp"
                           class="w-full rounded-xl border border-slate-200 p-3">
                    <p class="mt-2 text-xs text-slate-500">
                        فرمت JPG، PNG یا WebP؛ حداکثر ۵ مگابایت
                    </p>

                    <?php if (!empty($editBanner['image'])): ?>
                        <img src="<?= escapeBanner($editBanner['image']) ?>"
                             alt="تصویر بنر"
                             class="mt-4 h-36 max-w-full rounded-xl object-cover">
                    <?php endif; ?>
                </div>

                <div class="grid gap-5 md:grid-cols-2">
                    <div>
                        <label class="mb-2 block text-sm font-medium">متن دکمه</label>
                        <input type="text" name="button_text"
                               value="<?= escapeBanner($editBanner['button_text'] ?? '') ?>"
                               class="w-full rounded-xl border border-slate-200 px-4 py-3 outline-none focus:border-slate-900 focus:ring-2 focus:ring-slate-900/10">
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-medium">لینک دکمه</label>
                        <input type="text" name="button_url"
                               value="<?= escapeBanner($editBanner['button_url'] ?? '') ?>"
                               placeholder="/shop-project/products.php"
                               class="w-full rounded-xl border border-slate-200 px-4 py-3 outline-none focus:border-slate-900 focus:ring-2 focus:ring-slate-900/10">
                    </div>
                </div>

                <label class="flex items-center gap-3 text-sm">
                    <input type="checkbox" name="is_active" value="1"
                           <?= !isset($editBanner['is_active']) || $editBanner['is_active'] ? 'checked' : '' ?>>
                    نمایش این بنر در سایت فعال باشد
                </label>

                <div class="flex flex-wrap gap-3">
                    <button type="submit"
                            class="rounded-xl bg-slate-900 px-6 py-3 font-medium text-white hover:bg-slate-800">
                        ذخیره بنر
                    </button>

                    <?php if ($editBanner): ?>
                        <a href="banners.php"
                           class="rounded-xl border border-slate-200 px-6 py-3">
                            انصراف
                        </a>
                    <?php endif; ?>
                </div>
            </form>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 md:p-7">
            <h2 class="mb-5 text-lg font-bold">بنرهای ثبت‌شده</h2>

            <?php if (!$banners): ?>
                <p class="text-sm text-slate-500">هنوز بنری ثبت نشده است.</p>
            <?php else: ?>
                <div class="space-y-4">
                    <?php foreach ($banners as $banner): ?>
                        <div class="flex flex-col gap-4 rounded-xl border border-slate-100 p-4 md:flex-row md:items-center">
                            <?php if (!empty($banner['image'])): ?>
                                <img src="<?= escapeBanner($banner['image']) ?>"
                                     alt="<?= escapeBanner($banner['title']) ?>"
                                     class="h-24 w-full rounded-lg object-cover md:w-36">
                            <?php endif; ?>

                            <div class="min-w-0 flex-1">
                                <h3 class="font-bold">
                                    <?= escapeBanner($banner['title']) ?>
                                </h3>

                                <p class="mt-1 text-sm text-slate-500">
                                    ترتیب: <?= (int) $banner['position'] ?>
                                </p>

                                <p class="mt-1 text-sm <?= $banner['is_active'] ? 'text-green-600' : 'text-slate-400' ?>">
                                    <?= $banner['is_active'] ? 'فعال' : 'غیرفعال' ?>
                                </p>
                            </div>

                            <div class="flex flex-wrap gap-2">
                                <a href="?edit=<?= (int) $banner['id'] ?>"
                                   class="rounded-lg border border-slate-200 px-4 py-2 text-sm">
                                    ویرایش
                                </a>

                                <form method="POST"
                                      onsubmit="return confirm('از حذف این بنر مطمئنی؟')">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id"
                                           value="<?= (int) $banner['id'] ?>">
                                    <button type="submit"
                                            class="rounded-lg bg-red-50 px-4 py-2 text-sm text-red-600">
                                        حذف
                                    </button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

    </div>
</main>

</body>
</html>