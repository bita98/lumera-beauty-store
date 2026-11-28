<?php

require_once __DIR__ . '/../includes/auth-check.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../includes/homepage-sections.php';
require_once __DIR__ . '/../includes/content-helpers.php';

$pageTitle = 'بخش‌های دسته‌بندی صفحه اصلی';
$errors = [];
$success = '';

function categorySectionPostedInt(string $key, int $default = 0): int
{
    if (!isset($_POST[$key]) || $_POST[$key] === '') {
        return $default;
    }

    if (filter_var($_POST[$key], FILTER_VALIDATE_INT) === false) {
        return $default;
    }

    return (int) $_POST[$key];
}

try {
    homepageEnsureCategorySectionsTable($pdo);
} catch (Throwable $exception) {
    error_log('homepage_category_sections ensure table failed: ' . $exception->getMessage());
    $errors[] = 'ساخت/بررسی جدول بخش‌ها ناموفق بود: ' . $exception->getMessage();
}

function categorySectionRedirect(string $query = ''): void
{
    $location = '/shop-project/admin/content/category-sections.php';

    if ($query !== '') {
        $location .= '?' . $query;
    }

    header('Location: ' . $location);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfVerify($_POST['csrf_token'] ?? null)) {
        $errors[] = 'درخواست نامعتبر است. صفحه را دوباره بارگذاری کنید.';
    } else {
        $action = (string) ($_POST['action'] ?? '');

        if ($action === 'delete') {
            $id = categorySectionPostedInt('id');

            if ($id < 1) {
                $errors[] = 'شناسه بخش نامعتبر است.';
            } else {
                try {
                    $statement = $pdo->prepare('DELETE FROM homepage_category_sections WHERE `id` = ?');
                    $statement->execute([$id]);

                    if ($statement->rowCount() > 0) {
                        categorySectionRedirect('deleted=1');
                    }

                    $errors[] = 'بخش موردنظر پیدا نشد.';
                } catch (Throwable $exception) {
                    error_log('homepage_category_sections delete failed: ' . $exception->getMessage());
                    $errors[] = 'حذف بخش در دیتابیس انجام نشد: ' . $exception->getMessage();
                }
            }
        }

        if ($action === 'save' && $errors === []) {
            $id = categorySectionPostedInt('id', 0);
            $title = trim((string) ($_POST['title'] ?? ''));
            $categoryId = categorySectionPostedInt('category_id', 0);
            $position = categorySectionPostedInt('position', 0);
            $isActive = isset($_POST['is_active']) ? 1 : 0;

            $position = max(0, min(999, $position));

            if ($title === '') {
                $errors[] = 'عنوان نمایشی بخش الزامی است.';
            } elseif (mb_strlen($title) > 150) {
                $errors[] = 'عنوان نمایشی نباید بیشتر از ۱۵۰ حرف باشد.';
            }

            if ($categoryId < 1) {
                $errors[] = 'یک دسته‌بندی معتبر انتخاب کنید.';
            } elseif (!homepageValidActiveCategoryId($pdo, $categoryId)) {
                $errors[] = 'دسته‌بندی انتخاب‌شده وجود ندارد یا غیرفعال است.';
            } elseif (homepageCategorySectionExistsForCategory($pdo, $categoryId, $id)) {
                $errors[] = 'برای این دسته‌بندی قبلاً یک بخش در صفحه اصلی ثبت شده است.';
            }

            if ($id > 0 && homepageCategorySectionById($pdo, $id) === null) {
                $errors[] = 'بخش موردنظر برای ویرایش پیدا نشد.';
            }

            if ($errors === []) {
                $sql = $id > 0
                    ? 'UPDATE homepage_category_sections
                       SET `category_id` = ?, `title` = ?,
                           `is_active` = ?, `position` = ?
                       WHERE `id` = ?'
                    : 'INSERT INTO homepage_category_sections
                       (`category_id`, `title`, `is_active`, `position`)
                       VALUES (?, ?, ?, ?)';

                $params = $id > 0
                    ? [$categoryId, $title, $isActive, $position, $id]
                    : [$categoryId, $title, $isActive, $position];

                try {
                    $statement = $pdo->prepare($sql);
                    $statement->execute($params);

                    categorySectionRedirect('saved=1');
                } catch (Throwable $exception) {
                    $errorInfo = $exception instanceof PDOException ? $exception->errorInfo : null;
                    error_log(
                        'homepage_category_sections save failed: '
                        . $exception->getMessage()
                        . ($errorInfo ? ' | ' . json_encode($errorInfo, JSON_UNESCAPED_UNICODE) : '')
                        . ' | sql=' . $sql
                    );

                    $detail = $exception->getMessage();
                    if (is_array($errorInfo) && isset($errorInfo[2]) && is_string($errorInfo[2])) {
                        $detail = $errorInfo[2];
                    }

                    $errors[] = 'ذخیره بخش در دیتابیس انجام نشد. ' . $detail;
                }
            }
        }
    }
}

if (isset($_GET['saved'])) {
    $success = 'بخش دسته‌بندی ذخیره شد.';
}

if (isset($_GET['deleted'])) {
    $success = 'بخش دسته‌بندی حذف شد.';
}

$editSection = null;

if (isset($_GET['edit'])) {
    $editId = isset($_GET['edit']) && filter_var($_GET['edit'], FILTER_VALIDATE_INT) !== false
        ? (int) $_GET['edit']
        : 0;

    if ($editId > 0) {
        $editSection = homepageCategorySectionById($pdo, $editId);
    }
}

$categories = homepageActiveCategories($pdo);
$sections = homepageCategorySectionsAll($pdo);
$inputClass = contentInputClass();
$formTitle = $editSection['title'] ?? '';
$formCategoryId = (int) ($editSection['category_id'] ?? 0);
$formPosition = (int) ($editSection['position'] ?? 0);
$formActive = !isset($editSection['is_active']) || (int) $editSection['is_active'] === 1;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && (string) ($_POST['action'] ?? '') === 'save' && $errors !== []) {
    $formTitle = trim((string) ($_POST['title'] ?? ''));
    $formCategoryId = categorySectionPostedInt('category_id', 0);
    $formPosition = categorySectionPostedInt('position', 0);
    $formActive = isset($_POST['is_active']);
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
            <h2 class="text-2xl font-bold text-slate-900">بخش‌های دسته‌بندی صفحه اصلی</h2>
            <p class="mt-2 text-sm text-slate-500">برای هر دسته‌بندی یک ردیف محصول در صفحه اصلی بسازید، عنوان بگذارید و ترتیب نمایش را مشخص کنید.</p>
        </div>

        <?php if ($success !== ''): ?>
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-700"><?= contentEscape($success) ?></div>
        <?php endif; ?>

        <?php foreach ($errors as $error): ?>
            <div class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-700"><?= contentEscape($error) ?></div>
        <?php endforeach; ?>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 md:p-7">
            <h3 class="mb-6 text-lg font-bold text-slate-900">
                <?= $editSection ? 'ویرایش بخش' : 'افزودن بخش جدید' ?>
            </h3>

            <?php if (!$categories): ?>
                <p class="text-sm text-slate-500">ابتدا یک دسته‌بندی فعال در بخش «دسته‌بندی‌ها» بسازید.</p>
            <?php else: ?>
                <form method="POST" class="space-y-5">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="save">
                    <input type="hidden" name="id" value="<?= (int) ($editSection['id'] ?? 0) ?>">

                    <div class="grid gap-5 md:grid-cols-2">
                        <div>
                            <label for="section-title" class="mb-2 block text-sm font-medium text-slate-700">عنوان نمایشی *</label>
                            <input id="section-title" type="text" name="title" required maxlength="150" value="<?= contentEscape($formTitle) ?>" class="<?= $inputClass ?>" placeholder="مثلاً دسته‌بندی موبایل">
                        </div>

                        <div>
                            <label for="section-category" class="mb-2 block text-sm font-medium text-slate-700">دسته‌بندی *</label>
                            <select id="section-category" name="category_id" required class="<?= $inputClass ?>">
                                <option value="">انتخاب کنید</option>
                                <?php foreach ($categories as $category): ?>
                                    <option value="<?= (int) $category['id'] ?>" <?= $formCategoryId === (int) $category['id'] ? 'selected' : '' ?>>
                                        <?= contentEscape($category['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div>
                            <label for="section-position" class="mb-2 block text-sm font-medium text-slate-700">ترتیب نمایش</label>
                            <input id="section-position" type="number" name="position" min="0" max="999" value="<?= (int) $formPosition ?>" class="<?= $inputClass ?>">
                            <p class="mt-2 text-xs text-slate-500">عدد کوچک‌تر بالاتر نمایش داده می‌شود.</p>
                        </div>

                        <div class="flex items-end">
                            <label class="flex items-center gap-3 pb-3 text-sm text-slate-700">
                                <input type="checkbox" name="is_active" value="1" class="h-4 w-4" <?= $formActive ? 'checked' : '' ?>>
                                نمایش این بخش در صفحه اصلی
                            </label>
                        </div>
                    </div>

                    <div class="flex flex-wrap gap-3">
                        <button type="submit" class="rounded-xl bg-slate-900 px-6 py-3 text-sm font-medium text-white hover:bg-slate-800">
                            ذخیره بخش
                        </button>
                        <?php if ($editSection): ?>
                            <a href="/shop-project/admin/content/category-sections.php" class="rounded-xl border border-slate-200 px-6 py-3 text-sm">انصراف</a>
                        <?php endif; ?>
                    </div>
                </form>
            <?php endif; ?>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 md:p-7">
            <h3 class="mb-5 text-lg font-bold text-slate-900">بخش‌های ثبت‌شده</h3>

            <?php if (!$sections): ?>
                <p class="text-sm text-slate-500">هنوز بخشی برای صفحه اصلی ثبت نشده است.</p>
            <?php else: ?>
                <div class="space-y-3">
                    <?php foreach ($sections as $section): ?>
                        <div class="flex flex-col gap-3 rounded-xl border border-slate-100 p-4 sm:flex-row sm:items-center">
                            <div class="min-w-0 flex-1">
                                <h4 class="font-bold text-slate-800"><?= contentEscape($section['title']) ?></h4>
                                <p class="mt-1 text-sm text-slate-500">
                                    دسته:
                                    <?= $section['category_name'] !== null && $section['category_name'] !== ''
                                        ? contentEscape($section['category_name'])
                                        : 'حذف‌شده یا نامعتبر' ?>
                                    · ترتیب: <?= (int) $section['position'] ?>
                                </p>
                                <p class="mt-1 text-sm <?= (int) $section['is_active'] === 1 && (int) ($section['category_status'] ?? 0) === 1 ? 'text-emerald-600' : 'text-slate-400' ?>">
                                    <?php if ((int) ($section['category_status'] ?? 0) !== 1): ?>
                                        غیرفعال در فروشگاه (دسته‌بندی نامعتبر)
                                    <?php else: ?>
                                        <?= (int) $section['is_active'] === 1 ? 'فعال' : 'غیرفعال' ?>
                                    <?php endif; ?>
                                </p>
                            </div>

                            <div class="flex flex-wrap gap-2">
                                <a href="?edit=<?= (int) $section['id'] ?>" class="rounded-lg border border-slate-200 px-4 py-2 text-sm">ویرایش</a>
                                <form method="POST" onsubmit="return confirm('این بخش از صفحه اصلی حذف شود؟')">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int) $section['id'] ?>">
                                    <button type="submit" class="rounded-lg bg-red-50 px-4 py-2 text-sm text-red-600">حذف</button>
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
