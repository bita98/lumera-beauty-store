
<?php

require_once __DIR__ . '/../includes/auth-check.php';

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/csrf.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$pageTitle = 'مدیریت مزایای فروشگاه';
$activeContent = 'benefits';
$errors = [];
$success = '';

function escapeBenefit($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$availableIcons = [
    'truck' => '🚚 ارسال سریع',
    'shield-check' => '🛡️ ضمانت کیفیت',
    'credit-card' => '💳 پرداخت امن',
    'headphones' => '🎧 پشتیبانی',
    'refresh-cw' => '🔄 ضمانت بازگشت',
    'gift' => '🎁 هدیه و تخفیف',
    'package-check' => '📦 بسته‌بندی مطمئن',
    'badge-check' => '✅ ضمانت اصالت',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfVerify($_POST['csrf_token'] ?? null)) {
        $errors[] = 'درخواست نامعتبر است. صفحه را دوباره بارگذاری کنید.';
    } else {
    $action = $_POST['action'] ?? '';

    if ($action === 'delete') {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

        if ($id && $id > 0) {
            $stmt = $pdo->prepare('DELETE FROM site_benefits WHERE id = ?');
            $stmt->execute([$id]);

            $success = $stmt->rowCount()
                ? 'مزیت فروشگاه با موفقیت حذف شد.'
                : 'مزیت موردنظر پیدا نشد.';
        }
    }

    if ($action === 'toggle') {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        $active = isset($_POST['is_active']) ? (int) $_POST['is_active'] : 0;

        if ($id && $id > 0) {
            $stmt = $pdo->prepare(
                'UPDATE site_benefits SET is_active = ? WHERE id = ?'
            );
            $stmt->execute([$active ? 1 : 0, $id]);

            $success = 'وضعیت نمایش مزیت تغییر کرد.';
        }
    }

    if ($action === 'save') {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT) ?: 0;
        $title = trim((string) ($_POST['title'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $icon = trim((string) ($_POST['icon'] ?? 'truck'));
        $position = filter_input(INPUT_POST, 'position', FILTER_VALIDATE_INT);
        $position = $position !== false && $position !== null
            ? max(0, $position)
            : 0;
        $isActive = isset($_POST['is_active']) ? 1 : 0;

        if ($title === '') {
            $errors[] = 'عنوان مزیت الزامی است.';
        } elseif (mb_strlen($title) > 150) {
            $errors[] = 'عنوان مزیت نباید بیشتر از ۱۵۰ کاراکتر باشد.';
        }

        if (mb_strlen($description) > 255) {
            $errors[] = 'توضیحات نباید بیشتر از ۲۵۵ کاراکتر باشد.';
        }

        if (!array_key_exists($icon, $availableIcons)) {
            $errors[] = 'آیکون انتخاب‌شده معتبر نیست.';
        }

        if (!$errors && $id > 0) {
            $stmt = $pdo->prepare('SELECT id FROM site_benefits WHERE id = ?');
            $stmt->execute([$id]);

            if (!$stmt->fetchColumn()) {
                $errors[] = 'مزیت موردنظر پیدا نشد.';
            }
        }

        if (!$errors) {
            if ($id > 0) {
                $stmt = $pdo->prepare(
                    'UPDATE site_benefits
                     SET title = ?, description = ?, icon = ?,
                         position = ?, is_active = ?
                     WHERE id = ?'
                );

                $stmt->execute([
                    $title,
                    $description,
                    $icon,
                    $position,
                    $isActive,
                    $id,
                ]);
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO site_benefits
                     (title, description, icon, position, is_active)
                     VALUES (?, ?, ?, ?, ?)'
                );

                $stmt->execute([
                    $title,
                    $description,
                    $icon,
                    $position,
                    $isActive,
                ]);
            }

            header('Location: benefits.php?saved=1');
            exit;
        }
    }
    }
}

if (isset($_GET['saved'])) {
    $success = 'تغییرات با موفقیت ذخیره شد.';
}

$editBenefit = null;

if (isset($_GET['edit'])) {
    $editId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);

    if ($editId && $editId > 0) {
        $stmt = $pdo->prepare('SELECT * FROM site_benefits WHERE id = ?');
        $stmt->execute([$editId]);
        $editBenefit = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$editBenefit) {
            $errors[] = 'مزیت موردنظر پیدا نشد.';
        }
    }
}

$stmt = $pdo->query(
    'SELECT * FROM site_benefits ORDER BY position ASC, id ASC'
);
$benefits = $stmt->fetchAll(PDO::FETCH_ASSOC);

$totalBenefits = count($benefits);
$activeBenefits = count(array_filter(
    $benefits,
    static fn($benefit) => (int) $benefit['is_active'] === 1
));
?>

<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= escapeBenefit($pageTitle) ?></title>
    <link rel="stylesheet" href="/shop-project/assets/css/output.css">
</head>

<body class="min-h-screen bg-slate-50 text-slate-800">

<?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

<main class="mr-64 min-h-screen">
    <?php require_once __DIR__ . '/../includes/header.php'; ?>

    <div class="space-y-6 p-6 md:p-8">

        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h2 class="text-2xl font-bold text-slate-900">مزایای فروشگاه</h2>
                <p class="mt-2 text-sm text-slate-500">تعداد مزایا محدود نیست. هر آیتم را جداگانه اضافه، ویرایش یا حذف کنید.</p>
            </div>
            <a href="benefits.php#benefit-form" class="rounded-xl bg-slate-900 px-5 py-3 text-sm font-medium text-white transition hover:bg-slate-800">افزودن آیتم جدید</a>
        </div>


        <?php if ($success !== ''): ?>
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-700">
                <?= escapeBenefit($success) ?>
            </div>
        <?php endif; ?>

        <?php foreach ($errors as $error): ?>
            <div class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-700">
                <?= escapeBenefit($error) ?>
            </div>
        <?php endforeach; ?>

        <div class="grid grid-cols-2 gap-4">
            <div class="rounded-2xl border border-slate-200 bg-white p-5">
                <p class="text-sm text-slate-500">مجموع مزایا</p>
                <p class="mt-2 text-3xl font-black text-slate-800">
                    <?= $totalBenefits ?>
                </p>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5">
                <p class="text-sm text-slate-500">مزایای فعال</p>
                <p class="mt-2 text-3xl font-black text-emerald-600">
                    <?= $activeBenefits ?>
                </p>
            </div>
        </div>

        <section id="benefit-form" class="rounded-2xl border border-slate-200 bg-white p-5 md:p-7">
            <h2 class="mb-6 text-lg font-bold">
                <?= $editBenefit ? 'ویرایش مزیت' : 'افزودن مزیت جدید' ?>
            </h2>

            <form method="POST" action="" class="space-y-5">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="save">
                <input
                    type="hidden"
                    name="id"
                    value="<?= (int) ($editBenefit['id'] ?? 0) ?>"
                >

                <div class="grid gap-5 md:grid-cols-2">
                    <div>
                        <label for="title" class="mb-2 block text-sm font-semibold">
                            عنوان مزیت *
                        </label>
                        <input
                            id="title"
                            type="text"
                            name="title"
                            maxlength="150"
                            required
                            value="<?= escapeBenefit($editBenefit['title'] ?? '') ?>"
                            placeholder="مثلاً ارسال سریع"
                            class="w-full rounded-xl border border-slate-200 px-4 py-3 outline-none transition focus:border-slate-900 focus:ring-2 focus:ring-slate-900/10"
                        >
                    </div>

                    <div>
                        <label for="icon" class="mb-2 block text-sm font-semibold">
                            آیکون
                        </label>
                        <select
                            id="icon"
                            name="icon"
                            required
                            class="w-full rounded-xl border border-slate-200 bg-white px-4 py-3 outline-none transition focus:border-slate-900 focus:ring-2 focus:ring-slate-900/10"
                        >
                            <?php foreach ($availableIcons as $iconValue => $iconLabel): ?>
                                <option
                                    value="<?= escapeBenefit($iconValue) ?>"
                                    <?= ($editBenefit['icon'] ?? 'truck') === $iconValue ? 'selected' : '' ?>
                                >
                                    <?= escapeBenefit($iconLabel) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div>
                    <label for="description" class="mb-2 block text-sm font-semibold">
                        توضیحات
                    </label>
                    <textarea
                        id="description"
                        name="description"
                        rows="3"
                        maxlength="255"
                        placeholder="اختیاری"
                        class="w-full rounded-xl border border-slate-200 px-4 py-3 outline-none transition focus:border-slate-900 focus:ring-2 focus:ring-slate-900/10"
                    ><?= escapeBenefit($editBenefit['description'] ?? '') ?></textarea>
                </div>

                <div class="grid gap-5 md:grid-cols-2">
                    <div>
                        <label for="position" class="mb-2 block text-sm font-semibold">
                            ترتیب نمایش
                        </label>
                        <input
                            id="position"
                            type="number"
                            name="position"
                            min="0"
                            value="<?= (int) ($editBenefit['position'] ?? 0) ?>"
                            class="w-full rounded-xl border border-slate-200 px-4 py-3 outline-none transition focus:border-slate-900 focus:ring-2 focus:ring-slate-900/10"
                        >
                    </div>

                    <div class="flex items-center pt-7">
                        <label class="flex cursor-pointer items-center gap-3 text-sm font-medium">
                            <input
                                type="checkbox"
                                name="is_active"
                                value="1"
                                <?= !isset($editBenefit['is_active']) || (int) $editBenefit['is_active'] === 1 ? 'checked' : '' ?>
                                class="h-4 w-4 accent-slate-900"
                            >
                            نمایش این مزیت در سایت فعال باشد
                        </label>
                    </div>
                </div>

                <div class="flex flex-wrap gap-3">
                    <button
                        type="submit"
                        class="rounded-xl bg-slate-900 px-6 py-3 font-bold text-white transition hover:bg-slate-800"
                    >
                        <?= $editBenefit ? 'ذخیره تغییرات' : 'افزودن مزیت' ?>
                    </button>

                    <?php if ($editBenefit): ?>
                        <a
                            href="benefits.php"
                            class="rounded-xl border border-slate-200 px-6 py-3 text-sm font-semibold transition hover:bg-slate-50"
                        >
                            انصراف
                        </a>
                    <?php endif; ?>
                </div>
            </form>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 md:p-7">
            <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-lg font-bold">مزایای ثبت‌شده</h2>
                <span class="text-sm text-slate-500">
                    <?= $totalBenefits ?> مزیت
                </span>
            </div>

            <?php if (!$benefits): ?>
                <div class="rounded-xl border border-dashed border-slate-300 p-8 text-center">
                    <p class="font-semibold text-slate-700">
                        هنوز مزیتی ثبت نشده است.
                    </p>
                    <p class="mt-2 text-sm text-slate-500">
                        از فرم بالا اولین مزیت فروشگاه را اضافه کن.
                    </p>
                </div>
            <?php else: ?>
                <div class="space-y-4">
                    <?php foreach ($benefits as $benefit): ?>
                        <article class="flex flex-col gap-4 rounded-xl border border-slate-100 p-4 md:flex-row md:items-center">
                            <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-sm font-bold text-slate-700">
                                <?= escapeBenefit($availableIcons[$benefit['icon']] ?? $benefit['icon']) ?>
                            </div>

                            <div class="min-w-0 flex-1">
                                <h3 class="font-bold text-slate-800">
                                    <?= escapeBenefit($benefit['title']) ?>
                                </h3>

                                <p class="mt-1 text-sm leading-6 text-slate-500">
                                    <?= escapeBenefit($benefit['description']) ?>
                                </p>

                                <div class="mt-2 flex flex-wrap gap-3 text-xs">
                                    <span class="text-slate-500">
                                        ترتیب: <?= (int) $benefit['position'] ?>
                                    </span>

                                    <span class="<?= (int) $benefit['is_active'] === 1 ? 'text-emerald-600' : 'text-slate-400' ?>">
                                        <?= (int) $benefit['is_active'] === 1 ? 'فعال' : 'غیرفعال' ?>
                                    </span>
                                </div>
                            </div>

                            <div class="flex flex-wrap gap-2">
                                <a
                                    href="?edit=<?= (int) $benefit['id'] ?>"
                                    class="rounded-lg border border-slate-200 px-4 py-2 text-sm font-medium transition hover:bg-slate-50"
                                >
                                    ویرایش
                                </a>

                                <form method="POST" onsubmit="return confirm('از حذف این مزیت مطمئنی؟')">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input
                                        type="hidden"
                                        name="id"
                                        value="<?= (int) $benefit['id'] ?>"
                                    >
                                    <button
                                        type="submit"
                                        class="rounded-lg bg-rose-50 px-4 py-2 text-sm font-medium text-rose-600 transition hover:bg-rose-100"
                                    >
                                        حذف
                                    </button>
                                </form>

                                <form method="POST">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="action" value="toggle">
                                    <input
                                        type="hidden"
                                        name="id"
                                        value="<?= (int) $benefit['id'] ?>"
                                    >
                                    <input
                                        type="hidden"
                                        name="is_active"
                                        value="<?= (int) $benefit['is_active'] === 1 ? '0' : '1' ?>"
                                    >
                                    <button
                                        type="submit"
                                        class="rounded-lg border border-slate-200 px-4 py-2 text-sm font-medium transition hover:bg-slate-50"
                                    >
                                        <?= (int) $benefit['is_active'] === 1 ? 'غیرفعال کردن' : 'فعال کردن' ?>
                                    </button>
                                </form>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

    </div>
</main>

</body>
</html>