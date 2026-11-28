<?php

require_once __DIR__ . '/../includes/auth-check.php';

$pageTitle = 'ویرایش دسته‌بندی';

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../includes/category-helpers.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id) {
    header('Location: /shop-project/admin/categories/index.php');
    exit;
}

ensureCategoryImageColumn($pdo);

$stmt = $pdo->prepare(
    'SELECT id, name, status, image
     FROM categories
     WHERE id = :id
     LIMIT 1'
);

$stmt->execute([
    ':id' => $id
]);

$category = $stmt->fetch();

if (!$category) {
    header('Location: /shop-project/admin/categories/index.php');
    exit;
}

$errors = [];

$name = $category['name'];
$status = (int) $category['status'];
$categoryImage = $category['image'] ?? null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !csrfVerify($_POST['csrf_token'] ?? null)) {
    $errors[] = 'درخواست نامعتبر است. صفحه را دوباره بارگذاری کنید.';
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name = trim($_POST['name'] ?? '');
    $status = isset($_POST['status']) ? 1 : 0;

    if ($name === '') {
        $errors[] = 'نام دسته‌بندی الزامی است.';
    }

    $imageState = resolveCategoryImageStateAfterPost(
        $categoryImage,
        $_POST,
        $_FILES['category_image'] ?? [],
        $errors
    );

    if (!$errors) {
        try {
            $stmt = $pdo->prepare(
                'UPDATE categories
                 SET name = :name,
                     status = :status,
                     image = :image
                 WHERE id = :id'
            );

            $stmt->execute([
                ':name' => $name,
                ':status' => $status,
                ':image' => $imageState['image'],
                ':id' => $id,
            ]);

            finalizeCategoryImageStorage(
                $imageState['previous'],
                $imageState['image'],
                $imageState['uploaded']
            );

            header('Location: /shop-project/admin/categories/index.php?success=updated');
            exit;
        } catch (PDOException $e) {
            if ($imageState['uploaded']) {
                deleteCategoryImage($imageState['uploaded']);
            }

            $errors[] = 'خطایی هنگام ویرایش دسته‌بندی رخ داد.';
        }
    } elseif ($imageState['uploaded']) {
        deleteCategoryImage($imageState['uploaded']);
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
    <div class="mb-8 max-w-3xl">
        <h1 class="text-2xl font-bold text-slate-900">
            ویرایش دسته‌بندی
        </h1>

        <p class="mt-2 text-sm text-slate-500">
            ویرایش اطلاعات دسته‌بندی
        </p>
    </div>

    <?php if ($errors): ?>

        <div class="mb-6 max-w-3xl rounded-2xl border border-red-100 bg-red-50 p-4">

            <ul class="space-y-1 text-sm text-red-600">

                <?php foreach ($errors as $error): ?>

                    <li>
                        <?= htmlspecialchars($error) ?>
                    </li>

                <?php endforeach; ?>

            </ul>

        </div>

    <?php endif; ?>

    <form method="POST" action="/shop-project/admin/categories/edit.php?id=<?= (int) $id ?>" enctype="multipart/form-data" class="max-w-3xl">
        <?= csrfField() ?>

        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">

            <div>

                <label class="mb-2 block text-sm font-medium text-slate-700">
                    نام دسته‌بندی
                </label>

                <input
                    type="text"
                    name="name"
                    value="<?= htmlspecialchars($name) ?>"
                    class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none transition focus:border-slate-900 focus:ring-2 focus:ring-slate-900/10"
                >

            </div>

            <?php require __DIR__ . '/_image-field.php'; ?>

            <div class="mt-6 flex items-center justify-between rounded-xl bg-slate-50 p-4">

                <div>

                    <p class="text-sm font-medium text-slate-700">
                        وضعیت دسته‌بندی
                    </p>

                    <p class="mt-1 text-xs text-slate-400">
                        دسته‌بندی فعال در فروشگاه نمایش داده می‌شود.
                    </p>

                </div>

                <label class="relative inline-flex cursor-pointer items-center">

                    <input
                        type="checkbox"
                        name="status"
                        value="1"
                        class="peer sr-only"
                        <?= $status ? 'checked' : '' ?>
                    >

                    <div class="h-6 w-11 rounded-full bg-slate-300 transition peer-checked:bg-emerald-500 after:absolute after:left-[2px] after:top-[2px] after:h-5 after:w-5 after:rounded-full after:bg-white after:transition-all after:content-[''] peer-checked:after:translate-x-5"></div>

                </label>

            </div>

            <div class="mt-8 flex items-center gap-3 border-t border-slate-100 pt-6">

                <button
                    type="submit"
                    class="flex items-center gap-2 rounded-xl bg-slate-900 px-6 py-3 text-sm font-medium text-white transition hover:bg-slate-800"
                >
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2Z"/>
                        <path d="M17 21v-8H7v8"/>
                        <path d="M7 3v5h8"/>
                    </svg>

                    ذخیره تغییرات
                </button>

                <a
                    href="/shop-project/admin/categories/index.php"
                    class="rounded-xl border border-slate-200 px-6 py-3 text-sm font-medium text-slate-600 transition hover:bg-slate-50"
                >
                    انصراف
                </a>

            </div>

        </div>

    </form>
    </div>
</main>

<script src="/shop-project/assets/js/admin-category-image.js?v=1"></script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>