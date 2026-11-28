<?php

require_once __DIR__ . '/../includes/auth-check.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../includes/product-reviews.php';

$pageTitle = 'مدیریت نظرات';

$allowedStatuses = ['pending', 'approved', 'rejected'];

function reviewEscape($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function adminReviewsRedirect(array $params, string $type, string $message): void
{
    $_SESSION['admin_review_flash'] = [
        'type' => $type,
        'message' => $message,
    ];

    $query = array_filter($params, static fn ($value): bool => $value !== '' && $value !== null);

    header('Location: index.php' . ($query ? '?' . http_build_query($query) : ''));
    exit;
}

try {
    ensureProductReviewsTable($pdo);
} catch (PDOException $exception) {
    error_log('ensureProductReviewsTable failed: ' . $exception->getMessage());
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $returnParams = [
        'status' => (string) ($_POST['return_status'] ?? 'all'),
        'search' => trim((string) ($_POST['return_search'] ?? '')),
    ];

    if (!csrfVerify($_POST['csrf_token'] ?? null)) {
        adminReviewsRedirect($returnParams, 'error', 'درخواست نامعتبر است. صفحه را دوباره بارگذاری کنید.');
    }

    $reviewId = filter_input(INPUT_POST, 'review_id', FILTER_VALIDATE_INT) ?: 0;
    $action = (string) ($_POST['action'] ?? '');
    $adminId = (int) ($_SESSION['user_id'] ?? 0);

    $result = ['ok' => false, 'errors' => ['عملیات نامعتبر است.']];
    $successMessage = '';

    try {
        if ($action === 'approve') {
            $result = updateProductReviewStatus($pdo, $reviewId, 'approved');
            $successMessage = 'نظر تأیید شد.';
        } elseif ($action === 'reject') {
            $result = updateProductReviewStatus($pdo, $reviewId, 'rejected');
            $successMessage = 'نظر رد شد.';
        } elseif ($action === 'delete') {
            $result = deleteProductReview($pdo, $reviewId);
            $successMessage = 'نظر حذف شد.';
        } elseif ($action === 'reply') {
            $result = saveProductReviewAdminReply(
                $pdo,
                $reviewId,
                (string) ($_POST['admin_reply'] ?? ''),
                $adminId
            );
            $hadReply = trim((string) ($_POST['had_reply'] ?? '')) === '1';
            $successMessage = $hadReply ? 'پاسخ مدیریت ویرایش شد.' : 'پاسخ مدیریت ثبت شد.';
        } elseif ($action === 'clear_reply') {
            $result = clearProductReviewAdminReply($pdo, $reviewId);
            $successMessage = 'پاسخ مدیریت حذف شد.';
        }
    } catch (PDOException $exception) {
        error_log('admin review action failed: ' . $exception->getMessage());
        $result = ['ok' => false, 'errors' => ['انجام عملیات با خطا مواجه شد.']];
    }

    if (!$result['ok']) {
        adminReviewsRedirect(
            $returnParams,
            'error',
            implode(' ', $result['errors'] !== [] ? $result['errors'] : ['انجام عملیات ممکن نشد.'])
        );
    }

    adminReviewsRedirect($returnParams, 'success', $successMessage);
}

$flash = $_SESSION['admin_review_flash'] ?? null;
unset($_SESSION['admin_review_flash']);

$selectedStatus = $_GET['status'] ?? 'all';
$search = trim((string) ($_GET['search'] ?? ''));

$sql = "
    SELECT
        reviews.id,
        reviews.customer_name,
        reviews.customer_email,
        reviews.rating,
        reviews.comment,
        reviews.status,
        reviews.admin_reply,
        reviews.replied_at,
        reviews.replied_by,
        reviews.created_at,
        products.name AS product_name
    FROM reviews
    LEFT JOIN products ON products.id = reviews.product_id
    WHERE 1 = 1
";

$params = [];

if (in_array($selectedStatus, $allowedStatuses, true)) {
    $sql .= ' AND reviews.status = ?';
    $params[] = $selectedStatus;
} else {
    $selectedStatus = 'all';
}

if ($search !== '') {
    $sql .= ' AND (
        reviews.customer_name LIKE ?
        OR reviews.comment LIKE ?
        OR products.name LIKE ?
    )';

    $term = '%' . $search . '%';
    $params[] = $term;
    $params[] = $term;
    $params[] = $term;
}

$sql .= ' ORDER BY reviews.created_at DESC, reviews.id DESC';

$reviews = [];
$reviewCounts = ['total' => 0, 'pending' => 0, 'approved' => 0, 'rejected' => 0];

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $reviews = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

    $countStmt = $pdo->query("
        SELECT
            COUNT(*) AS total,
            SUM(status = 'pending') AS pending,
            SUM(status = 'approved') AS approved,
            SUM(status = 'rejected') AS rejected
        FROM reviews
    ");
    $reviewCounts = $countStmt->fetch(PDO::FETCH_ASSOC) ?: $reviewCounts;
} catch (PDOException $exception) {
    $flash = [
        'type' => 'error',
        'message' => 'بارگذاری نظرات انجام نشد.',
    ];
}

$statusLabels = [
    'pending' => 'در انتظار تأیید',
    'approved' => 'تأییدشده',
    'rejected' => 'ردشده',
];

$statusClasses = [
    'pending' => 'bg-amber-50 text-amber-700',
    'approved' => 'bg-emerald-50 text-emerald-700',
    'rejected' => 'bg-rose-50 text-rose-700',
];
?>

<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="stylesheet" href="/shop-project/assets/css/lumera-theme.css?v=1">
    <link rel="stylesheet" href="/shop-project/assets/css/output.css?v=20260321">
</head>
<body class="min-h-screen bg-slate-50 text-slate-800">

<?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

<main class="mr-64 min-h-screen">
    <?php require_once __DIR__ . '/../includes/header.php'; ?>

    <div class="space-y-6 p-6 md:p-8">

        <?php if (is_array($flash) && ($flash['message'] ?? '') !== ''): ?>
            <?php $isErrorFlash = ($flash['type'] ?? '') === 'error'; ?>
            <div class="rounded-2xl border px-5 py-4 text-sm <?= $isErrorFlash ? 'border-rose-200 bg-rose-50 text-rose-700' : 'border-emerald-100 bg-emerald-50 text-emerald-800' ?>">
                <?= reviewEscape((string) $flash['message']) ?>
            </div>
        <?php endif; ?>

        <div class="flex flex-col gap-4 xl:flex-row xl:items-center xl:justify-between">
            <div>
                <h2 class="text-2xl font-extrabold text-slate-900">مدیریت نظرات</h2>
                <p class="mt-2 text-sm text-slate-500">
                    نظرات مشتریان را تأیید، رد یا پاسخ دهید. نظرات قدیمی بدون حساب کاربری هم در این فهرست هستند.
                </p>
            </div>

            <div class="flex items-center gap-3 rounded-2xl border border-slate-200 bg-white px-5 py-4 shadow-sm">
                <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-slate-100 text-2xl">💬</div>
                <div>
                    <p class="text-sm text-slate-500">مجموع نظرات</p>
                    <p class="mt-1 text-2xl font-extrabold text-slate-800">
                        <?= (int) ($reviewCounts['total'] ?? 0) ?>
                    </p>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-5 sm:grid-cols-3">
            <a href="?status=pending" class="rounded-2xl border border-amber-100 bg-white p-5 shadow-sm transition hover:shadow-md <?= $selectedStatus === 'pending' ? 'ring-2 ring-slate-900/10' : '' ?>">
                <p class="text-sm font-medium text-slate-500">در انتظار تأیید</p>
                <p class="mt-3 text-3xl font-extrabold text-amber-600"><?= (int) ($reviewCounts['pending'] ?? 0) ?></p>
            </a>
            <a href="?status=approved" class="rounded-2xl border border-emerald-100 bg-white p-5 shadow-sm transition hover:shadow-md <?= $selectedStatus === 'approved' ? 'ring-2 ring-slate-900/10' : '' ?>">
                <p class="text-sm font-medium text-slate-500">تأییدشده</p>
                <p class="mt-3 text-3xl font-extrabold text-emerald-600"><?= (int) ($reviewCounts['approved'] ?? 0) ?></p>
            </a>
            <a href="?status=rejected" class="rounded-2xl border border-rose-100 bg-white p-5 shadow-sm transition hover:shadow-md <?= $selectedStatus === 'rejected' ? 'ring-2 ring-slate-900/10' : '' ?>">
                <p class="text-sm font-medium text-slate-500">ردشده</p>
                <p class="mt-3 text-3xl font-extrabold text-rose-600"><?= (int) ($reviewCounts['rejected'] ?? 0) ?></p>
            </a>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <form method="GET" class="flex flex-col gap-3 lg:flex-row">
                <div class="flex-1">
                    <input
                        type="text"
                        name="search"
                        value="<?= reviewEscape($search) ?>"
                        placeholder="جستجو بر اساس مشتری، محصول یا متن نظر..."
                        class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm outline-none transition focus:border-slate-800 focus:bg-white"
                    >
                </div>

                <div class="lg:w-56">
                    <select
                        name="status"
                        class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm outline-none focus:border-slate-800"
                    >
                        <option value="all" <?= $selectedStatus === 'all' ? 'selected' : '' ?>>همه نظرات</option>
                        <option value="pending" <?= $selectedStatus === 'pending' ? 'selected' : '' ?>>در انتظار تأیید</option>
                        <option value="approved" <?= $selectedStatus === 'approved' ? 'selected' : '' ?>>تأییدشده</option>
                        <option value="rejected" <?= $selectedStatus === 'rejected' ? 'selected' : '' ?>>ردشده</option>
                    </select>
                </div>

                <button type="submit" class="rounded-xl bg-slate-900 px-6 py-3 text-sm font-bold text-white transition hover:bg-slate-800">
                    جستجو
                </button>

                <?php if ($search !== '' || $selectedStatus !== 'all'): ?>
                    <a href="index.php" class="rounded-xl bg-slate-100 px-5 py-3 text-center text-sm font-semibold text-slate-600 transition hover:bg-slate-200">
                        پاک کردن فیلتر
                    </a>
                <?php endif; ?>
            </form>
        </div>

        <div class="flex items-center justify-between">
            <h3 class="text-lg font-extrabold text-slate-800">فهرست نظرات</h3>
            <span class="text-sm text-slate-500"><?= count($reviews) ?> نظر</span>
        </div>

        <?php if (empty($reviews)): ?>
            <div class="rounded-2xl border border-slate-200 bg-white px-6 py-16 text-center shadow-sm">
                <div class="mb-4 text-5xl">💬</div>
                <h3 class="text-lg font-bold text-slate-700">نظری پیدا نشد</h3>
                <p class="mt-2 text-sm text-slate-400">
                    هنوز نظری ثبت نشده یا نتیجه‌ای با جستجوی شما مطابقت ندارد.
                </p>
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 gap-5 xl:grid-cols-2">
                <?php foreach ($reviews as $review): ?>
                    <?php
                    $status = (string) ($review['status'] ?? '');
                    $adminReply = trim((string) ($review['admin_reply'] ?? ''));
                    $hasReply = $adminReply !== '';
                    $customerName = trim((string) ($review['customer_name'] ?? '')) ?: 'مشتری';
                    ?>

                    <article class="flex min-w-0 flex-col rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div class="mb-4 flex items-start justify-between gap-3">
                            <div class="flex min-w-0 items-center gap-3">
                                <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-slate-100 font-bold text-slate-700">
                                    <?= reviewEscape(mb_substr($customerName, 0, 1, 'UTF-8')) ?>
                                </div>
                                <div class="min-w-0">
                                    <h4 class="truncate font-bold text-slate-800"><?= reviewEscape($customerName) ?></h4>
                                    <p class="mt-1 text-xs text-slate-400">
                                        <?= reviewEscape(formatJalaliDate($review['created_at'] ?? null)) ?>
                                    </p>
                                </div>
                            </div>

                            <span class="shrink-0 rounded-full px-3 py-1.5 text-xs font-semibold <?= $statusClasses[$status] ?? 'bg-slate-100 text-slate-600' ?>">
                                <?= reviewEscape($statusLabels[$status] ?? $status) ?>
                            </span>
                        </div>

                        <div class="mb-4 rounded-xl bg-slate-50 p-3">
                            <p class="mb-1 text-xs text-slate-400">محصول</p>
                            <p class="truncate text-sm font-semibold text-slate-700">
                                <?= reviewEscape($review['product_name'] ?? 'محصول حذف‌شده') ?>
                            </p>
                        </div>

                        <div class="mb-3 flex items-center justify-between">
                            <span class="text-sm font-semibold text-slate-600">امتیاز</span>
                            <div class="flex items-center gap-0.5" dir="ltr" aria-label="امتیاز <?= (int) $review['rating'] ?> از ۵">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <span class="<?= $i <= (int) $review['rating'] ? 'text-amber-500' : 'text-slate-200' ?> text-lg">★</span>
                                <?php endfor; ?>
                            </div>
                        </div>

                        <div class="mb-4 rounded-xl border border-slate-100 p-4">
                            <p class="whitespace-pre-line break-words text-sm leading-7 text-slate-600"><?= reviewEscape($review['comment'] ?? '') ?></p>
                        </div>

                        <?php if ($hasReply): ?>
                            <div class="mb-4 rounded-xl border border-slate-200 bg-slate-50 p-4">
                                <p class="text-xs font-bold text-slate-500">پاسخ مدیریت</p>
                                <?php if (!empty($review['replied_at'])): ?>
                                    <p class="mt-1 text-xs text-slate-400"><?= reviewEscape(formatJalaliDate($review['replied_at'])) ?></p>
                                <?php endif; ?>
                                <p class="mt-2 whitespace-pre-line break-words text-sm leading-7 text-slate-700"><?= reviewEscape($adminReply) ?></p>
                            </div>
                        <?php endif; ?>

                        <form method="POST" class="mb-4 space-y-2">
                            <?= csrfField() ?>
                            <input type="hidden" name="review_id" value="<?= (int) $review['id'] ?>">
                            <input type="hidden" name="action" value="reply">
                            <input type="hidden" name="had_reply" value="<?= $hasReply ? '1' : '0' ?>">
                            <input type="hidden" name="return_status" value="<?= reviewEscape($selectedStatus) ?>">
                            <input type="hidden" name="return_search" value="<?= reviewEscape($search) ?>">
                            <label class="block text-xs font-bold text-slate-500" for="admin-reply-<?= (int) $review['id'] ?>">
                                <?= $hasReply ? 'ویرایش پاسخ' : 'پاسخ مدیریت' ?>
                            </label>
                            <textarea
                                id="admin-reply-<?= (int) $review['id'] ?>"
                                name="admin_reply"
                                rows="3"
                                maxlength="2000"
                                required
                                class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm leading-7 text-slate-700 outline-none focus:border-slate-800"
                                placeholder="پاسخ فروشگاه را بنویسید"
                            ><?= reviewEscape($adminReply) ?></textarea>
                            <button type="submit" class="w-full rounded-xl bg-slate-900 px-3 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-800">
                                <?= $hasReply ? 'ذخیره پاسخ' : 'ثبت پاسخ' ?>
                            </button>
                        </form>

                        <?php if ($hasReply): ?>
                            <form method="POST" class="mb-4" onsubmit="return confirm('پاسخ مدیریت حذف شود؟');">
                                <?= csrfField() ?>
                                <input type="hidden" name="review_id" value="<?= (int) $review['id'] ?>">
                                <input type="hidden" name="action" value="clear_reply">
                                <input type="hidden" name="return_status" value="<?= reviewEscape($selectedStatus) ?>">
                                <input type="hidden" name="return_search" value="<?= reviewEscape($search) ?>">
                                <button type="submit" class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">
                                    حذف پاسخ
                                </button>
                            </form>
                        <?php endif; ?>

                        <div class="mt-auto grid grid-cols-2 gap-2">
                            <?php if ($status !== 'approved'): ?>
                                <form method="POST" onsubmit="return confirm('این نظر تأیید شود؟');">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="review_id" value="<?= (int) $review['id'] ?>">
                                    <input type="hidden" name="action" value="approve">
                                    <input type="hidden" name="return_status" value="<?= reviewEscape($selectedStatus) ?>">
                                    <input type="hidden" name="return_search" value="<?= reviewEscape($search) ?>">
                                    <button type="submit" class="w-full rounded-xl bg-emerald-50 px-3 py-2.5 text-sm font-semibold text-emerald-700 transition hover:bg-emerald-100">
                                        تأیید
                                    </button>
                                </form>
                            <?php endif; ?>

                            <?php if ($status !== 'rejected'): ?>
                                <form method="POST" onsubmit="return confirm('این نظر رد شود؟');">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="review_id" value="<?= (int) $review['id'] ?>">
                                    <input type="hidden" name="action" value="reject">
                                    <input type="hidden" name="return_status" value="<?= reviewEscape($selectedStatus) ?>">
                                    <input type="hidden" name="return_search" value="<?= reviewEscape($search) ?>">
                                    <button type="submit" class="w-full rounded-xl bg-amber-50 px-3 py-2.5 text-sm font-semibold text-amber-700 transition hover:bg-amber-100">
                                        رد
                                    </button>
                                </form>
                            <?php endif; ?>

                            <form method="POST" class="col-span-2" onsubmit="return confirm('این نظر برای همیشه حذف شود؟');">
                                <?= csrfField() ?>
                                <input type="hidden" name="review_id" value="<?= (int) $review['id'] ?>">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="return_status" value="<?= reviewEscape($selectedStatus) ?>">
                                <input type="hidden" name="return_search" value="<?= reviewEscape($search) ?>">
                                <button type="submit" class="w-full rounded-xl bg-rose-50 px-3 py-2.5 text-sm font-semibold text-rose-700 transition hover:bg-rose-100">
                                    حذف نظر
                                </button>
                            </form>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

    </div>
</main>

</body>
</html>
