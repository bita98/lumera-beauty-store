<?php

require_once __DIR__ . '/../includes/auth-check.php';

$pageTitle = 'افزودن دسته‌بندی';

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../includes/category-helpers.php';

$errors = [];
$name = '';

function generateUniqueCategorySlug(PDO $pdo): string
{
    do {
        $slug = 'category-' . bin2hex(random_bytes(7));
        $statement = $pdo->prepare('SELECT id FROM categories WHERE slug = ? LIMIT 1');
        $statement->execute([$slug]);
    } while ($statement->fetchColumn());

    return $slug;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfVerify($_POST['csrf_token'] ?? null)) {
        $errors[] = 'درخواست نامعتبر است. صفحه را دوباره بارگذاری کنید.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $errors === []) {
    $name = trim((string) ($_POST['name'] ?? ''));

    if ($name === '') {
        $errors[] = 'نام دسته‌بندی را وارد کنید.';
    } elseif (mb_strlen($name) > 100) {
        $errors[] = 'نام دسته‌بندی نباید بیشتر از ۱۰۰ کاراکتر باشد.';
    }

    if ($errors === []) {
        $stmt = $pdo->prepare('SELECT id FROM categories WHERE name = ? LIMIT 1');
        $stmt->execute([$name]);

        if ($stmt->fetch()) {
            $errors[] = 'این دسته‌بندی قبلاً ثبت شده است.';
        }
    }

    if ($errors === []) {
        ensureCategoryImageColumn($pdo);

        $image = null;
        $uploadFile = $_FILES['category_image'] ?? null;

        if (is_array($uploadFile)) {
            $image = handleCategoryImageUpload($uploadFile, $errors);
        }

        if ($errors === []) {
            try {
                $stmt = $pdo->prepare('INSERT INTO categories (`name`, `slug`, `image`) VALUES (?, ?, ?)');
                $stmt->execute([$name, generateUniqueCategorySlug($pdo), $image]);

                header('Location: /shop-project/admin/categories/index.php?success=created');
                exit;
            } catch (PDOException $exception) {
                if ($image) {
                    deleteCategoryImage($image);
                }

                $detail = is_array($exception->errorInfo) && isset($exception->errorInfo[2])
                    ? (string) $exception->errorInfo[2]
                    : $exception->getMessage();

                error_log('categories INSERT failed: ' . $exception->getMessage());
                $errors[] = 'ذخیره دسته‌بندی انجام نشد. ' . $detail;
            }
        }
    }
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

<?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

<main class="mr-64 min-h-screen">
    <?php require_once __DIR__ . '/../includes/header.php'; ?>

    <div class="p-6 md:p-8">
        <div class="mb-8 flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">افزودن دسته‌بندی</h1>
                <p class="mt-2 text-sm text-slate-500">یک دسته‌بندی جدید برای محصولات فروشگاه بسازید.</p>
            </div>

            <a
                href="/shop-project/admin/categories/index.php"
                class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm font-medium text-slate-700 transition hover:bg-slate-100"
            >
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M19 12H5"/>
                    <path d="m12 19-7-7 7-7"/>
                </svg>
                بازگشت به دسته‌بندی‌ها
            </a>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="mb-6 max-w-3xl rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">
                <ul class="list-inside list-disc space-y-1">
                    <?php foreach ($errors as $error): ?>
                        <li><?= htmlspecialchars((string) $error, ENT_QUOTES, 'UTF-8') ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <div class="max-w-3xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm md:p-8">
            <div class="mb-6 flex items-center gap-4">
                <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-slate-100 text-slate-700">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <path d="M12 5v14M5 12h14"/>
                    </svg>
                </div>
                <div>
                    <h2 class="font-bold text-slate-900">اطلاعات دسته‌بندی</h2>
                    <p class="mt-1 text-sm text-slate-500">نام دسته‌بندی را وارد کنید.</p>
                </div>
            </div>

            <form action="/shop-project/admin/categories/create.php" method="POST" enctype="multipart/form-data">
                <?= csrfField() ?>
                <div>
                    <label for="name" class="mb-2 block text-sm font-medium text-slate-700">
                        نام دسته‌بندی
                    </label>
                    <input
                        id="name"
                        type="text"
                        name="name"
                        value="<?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?>"
                        maxlength="100"
                        required
                        autofocus
                        placeholder="مثلاً موبایل و تبلت"
                        class="w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm outline-none transition placeholder:text-slate-400 focus:border-slate-900 focus:ring-2 focus:ring-slate-900/10"
                    >
                </div>

                <?php
                $categoryImage = null;
                require __DIR__ . '/_image-field.php';
                ?>

                <div class="mt-8 flex flex-wrap items-center gap-3 border-t border-slate-100 pt-6">
                    <button
                        type="submit"
                        class="inline-flex items-center gap-2 rounded-xl bg-slate-900 px-6 py-3 text-sm font-medium text-white transition hover:bg-slate-800"
                    >
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2Z"/>
                            <path d="M17 21v-8H7v8"/>
                            <path d="M7 3v5h8"/>
                        </svg>
                        ذخیره دسته‌بندی
                    </button>

                    <a
                        href="/shop-project/admin/categories/index.php"
                        class="rounded-xl border border-slate-200 px-6 py-3 text-sm font-medium text-slate-600 transition hover:bg-slate-50"
                    >
                        انصراف
                    </a>
                </div>
            </form>
        </div>
    </div>
</main>

<script src="/shop-project/assets/js/admin-category-image.js?v=1"></script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>

</body>
</html>