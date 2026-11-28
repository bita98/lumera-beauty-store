<?php

require_once __DIR__ . '/../includes/auth-check.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../includes/contact-messages.php';

$pageTitle = 'پیام‌های تماس';

function contactMessageEscape($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function contactMessagesRedirect(array $params, string $type, string $message): void
{
    $_SESSION['admin_contact_flash'] = [
        'type' => $type,
        'message' => $message,
    ];

    $query = array_filter($params, static fn ($value): bool => $value !== '' && $value !== null);

    header('Location: index.php' . ($query ? '?' . http_build_query($query) : ''));
    exit;
}

try {
    ensureContactMessagesTable($pdo);
} catch (PDOException $exception) {
    error_log('ensureContactMessagesTable failed: ' . $exception->getMessage());
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $returnParams = [
        'status' => (string) ($_POST['return_status'] ?? 'all'),
        'search' => trim((string) ($_POST['return_search'] ?? '')),
        'id' => filter_input(INPUT_POST, 'return_id', FILTER_VALIDATE_INT) ?: '',
    ];

    if (!csrfVerify($_POST['csrf_token'] ?? null)) {
        contactMessagesRedirect($returnParams, 'error', 'درخواست نامعتبر است. صفحه را دوباره بارگذاری کنید.');
    }

    $messageId = filter_input(INPUT_POST, 'message_id', FILTER_VALIDATE_INT) ?: 0;
    $action = (string) ($_POST['action'] ?? '');

    try {
        if ($messageId < 1) {
            contactMessagesRedirect($returnParams, 'error', 'پیام انتخاب‌شده معتبر نیست.');
        }

        $stmt = $pdo->prepare('SELECT id FROM contact_messages WHERE id = ? LIMIT 1');
        $stmt->execute([$messageId]);

        if (!$stmt->fetchColumn()) {
            contactMessagesRedirect($returnParams, 'error', 'پیام پیدا نشد.');
        }

        if ($action === 'mark_read') {
            $pdo->prepare('UPDATE contact_messages SET is_read = 1 WHERE id = ?')->execute([$messageId]);
            contactMessagesRedirect($returnParams, 'success', 'پیام به‌عنوان خوانده‌شده علامت خورد.');
        }

        if ($action === 'mark_unread') {
            $pdo->prepare('UPDATE contact_messages SET is_read = 0 WHERE id = ?')->execute([$messageId]);
            contactMessagesRedirect($returnParams, 'success', 'پیام به‌عنوان خوانده‌نشده علامت خورد.');
        }

        if ($action === 'delete') {
            $pdo->prepare('DELETE FROM contact_messages WHERE id = ?')->execute([$messageId]);
            unset($returnParams['id']);
            contactMessagesRedirect($returnParams, 'success', 'پیام حذف شد.');
        }

        contactMessagesRedirect($returnParams, 'error', 'عملیات نامعتبر است.');
    } catch (PDOException $exception) {
        error_log('admin contact message action failed: ' . $exception->getMessage());
        contactMessagesRedirect($returnParams, 'error', 'انجام عملیات ممکن نشد.');
    }
}

$flash = $_SESSION['admin_contact_flash'] ?? null;
unset($_SESSION['admin_contact_flash']);

$selectedStatus = (string) ($_GET['status'] ?? 'all');
$search = trim((string) ($_GET['search'] ?? ''));
$viewId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;

if (!in_array($selectedStatus, ['all', 'unread', 'read'], true)) {
    $selectedStatus = 'all';
}

$messages = [];
$counts = ['total' => 0, 'unread' => 0, 'read' => 0];
$viewMessage = null;

try {
    $countStmt = $pdo->query(
        'SELECT
            COUNT(*) AS total,
            SUM(is_read = 0) AS unread,
            SUM(is_read = 1) AS `read`
         FROM contact_messages'
    );
    $counts = $countStmt->fetch(PDO::FETCH_ASSOC) ?: $counts;

    $sql = 'SELECT id, name, email, subject, message, is_read, created_at
            FROM contact_messages
            WHERE 1 = 1';
    $params = [];

    if ($selectedStatus === 'unread') {
        $sql .= ' AND is_read = 0';
    } elseif ($selectedStatus === 'read') {
        $sql .= ' AND is_read = 1';
    }

    if ($search !== '') {
        $sql .= ' AND (name LIKE ? OR email LIKE ? OR subject LIKE ? OR message LIKE ?)';
        $term = '%' . $search . '%';
        $params = [$term, $term, $term, $term];
    }

    $sql .= ' ORDER BY is_read ASC, created_at DESC, id DESC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $messages = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

    if ($viewId > 0) {
        $viewStmt = $pdo->prepare(
            'SELECT id, name, email, subject, message, is_read, created_at
             FROM contact_messages
             WHERE id = ?
             LIMIT 1'
        );
        $viewStmt->execute([$viewId]);
        $viewMessage = $viewStmt->fetch(PDO::FETCH_ASSOC) ?: null;

        if (!$viewMessage) {
            $flash = [
                'type' => 'error',
                'message' => 'پیام موردنظر پیدا نشد.',
            ];
            $viewId = 0;
        }
    }
} catch (PDOException $exception) {
    error_log('admin contact messages list failed: ' . $exception->getMessage());
    $flash = [
        'type' => 'error',
        'message' => 'بارگذاری پیام‌ها انجام نشد.',
    ];
}

function contactMessageListUrl(array $overrides = []): string
{
    global $selectedStatus, $search, $viewId;

    $query = array_filter(array_merge([
        'status' => $selectedStatus !== 'all' ? $selectedStatus : '',
        'search' => $search,
        'id' => $viewId > 0 ? $viewId : '',
    ], $overrides), static fn ($value): bool => $value !== '' && $value !== null && $value !== 0);

    return 'index.php' . ($query ? '?' . http_build_query($query) : '');
}
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= contactMessageEscape($pageTitle) ?></title>
    <link rel="stylesheet" href="/shop-project/assets/css/lumera-theme.css?v=1">
    <link rel="stylesheet" href="/shop-project/assets/css/output.css?v=20260321">
    <link rel="stylesheet" href="/shop-project/assets/css/customer-info.css?v=7">
</head>
<body class="min-h-screen bg-slate-50 text-slate-800">

<?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

<main class="min-h-screen lg:mr-64">
    <?php require_once __DIR__ . '/../includes/header.php'; ?>

    <div class="space-y-6 p-4 sm:p-6 md:p-8">

        <?php if (is_array($flash) && ($flash['message'] ?? '') !== ''): ?>
            <?php $isErrorFlash = ($flash['type'] ?? '') === 'error'; ?>
            <div class="rounded-2xl border px-5 py-4 text-sm <?= $isErrorFlash ? 'border-rose-200 bg-rose-50 text-rose-700' : 'border-emerald-100 bg-emerald-50 text-emerald-800' ?>">
                <?= contactMessageEscape((string) $flash['message']) ?>
            </div>
        <?php endif; ?>

        <div class="flex flex-col gap-4 xl:flex-row xl:items-center xl:justify-between">
            <div>
                <h2 class="text-2xl font-extrabold text-slate-900">پیام‌های تماس</h2>
                <p class="mt-2 text-sm text-slate-500">پیام‌های ارسال‌شده از فرم تماس با ما را بخوانید، وضعیت خوانده‌شدن را مشخص کنید یا حذف کنید.</p>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <a href="<?= contactMessageEscape(contactMessageListUrl(['status' => '', 'id' => ''])) ?>" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:shadow-md <?= $selectedStatus === 'all' ? 'ring-2 ring-slate-900/10' : '' ?>">
                <p class="text-sm font-medium text-slate-500">همه پیام‌ها</p>
                <p class="mt-3 text-3xl font-extrabold text-slate-800"><?= (int) ($counts['total'] ?? 0) ?></p>
            </a>
            <a href="<?= contactMessageEscape(contactMessageListUrl(['status' => 'unread', 'id' => ''])) ?>" class="rounded-2xl border border-amber-100 bg-white p-5 shadow-sm transition hover:shadow-md <?= $selectedStatus === 'unread' ? 'ring-2 ring-slate-900/10' : '' ?>">
                <p class="text-sm font-medium text-slate-500">خوانده‌نشده</p>
                <p class="mt-3 text-3xl font-extrabold text-amber-600"><?= (int) ($counts['unread'] ?? 0) ?></p>
            </a>
            <a href="<?= contactMessageEscape(contactMessageListUrl(['status' => 'read', 'id' => ''])) ?>" class="rounded-2xl border border-emerald-100 bg-white p-5 shadow-sm transition hover:shadow-md <?= $selectedStatus === 'read' ? 'ring-2 ring-slate-900/10' : '' ?>">
                <p class="text-sm font-medium text-slate-500">خوانده‌شده</p>
                <p class="mt-3 text-3xl font-extrabold text-emerald-600"><?= (int) ($counts['read'] ?? 0) ?></p>
            </a>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <form method="GET" class="flex flex-col gap-3 lg:flex-row">
                <div class="flex-1">
                    <input
                        type="text"
                        name="search"
                        value="<?= contactMessageEscape($search) ?>"
                        placeholder="جستجو بر اساس نام، ایمیل، موضوع یا متن پیام..."
                        class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm outline-none transition focus:border-slate-800 focus:bg-white"
                    >
                </div>
                <input type="hidden" name="status" value="<?= contactMessageEscape($selectedStatus) ?>">
                <button type="submit" class="rounded-xl bg-slate-900 px-6 py-3 text-sm font-bold text-white transition hover:bg-slate-800">
                    جستجو
                </button>
                <?php if ($search !== '' || $selectedStatus !== 'all' || $viewId > 0): ?>
                    <a href="index.php" class="rounded-xl bg-slate-100 px-5 py-3 text-center text-sm font-semibold text-slate-600 transition hover:bg-slate-200">
                        پاک کردن فیلتر
                    </a>
                <?php endif; ?>
            </form>
        </div>

        <?php if ($viewMessage): ?>
            <?php $isUnreadView = (int) ($viewMessage['is_read'] ?? 0) !== 1; ?>
            <article class="rounded-2xl border <?= $isUnreadView ? 'border-amber-200 bg-amber-50/40' : 'border-slate-200 bg-white' ?> p-5 shadow-sm sm:p-6">
                <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 class="text-lg font-extrabold text-slate-900">متن کامل پیام</h3>
                            <span class="rounded-full px-3 py-1 text-xs font-semibold <?= $isUnreadView ? 'bg-amber-100 text-amber-800' : 'bg-emerald-50 text-emerald-700' ?>">
                                <?= $isUnreadView ? 'خوانده‌نشده' : 'خوانده‌شده' ?>
                            </span>
                        </div>
                        <p class="mt-2 text-sm text-slate-500"><?= contactMessageEscape(formatJalaliDateTime($viewMessage['created_at'] ?? null)) ?></p>
                    </div>
                    <a href="<?= contactMessageEscape(contactMessageListUrl(['id' => ''])) ?>" class="shrink-0 text-sm font-semibold text-slate-500 hover:text-slate-800">بستن</a>
                </div>

                <dl class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="rounded-xl bg-white/80 p-4">
                        <dt class="text-xs text-slate-400">نام</dt>
                        <dd class="mt-1 font-semibold text-slate-800"><?= contactMessageEscape($viewMessage['name'] ?? '') ?></dd>
                    </div>
                    <div class="rounded-xl bg-white/80 p-4">
                        <dt class="text-xs text-slate-400">ایمیل</dt>
                        <dd class="mt-1 break-all font-semibold text-slate-800">
                            <a class="text-violet-700 hover:underline" href="mailto:<?= contactMessageEscape($viewMessage['email'] ?? '') ?>">
                                <?= contactMessageEscape($viewMessage['email'] ?? '') ?>
                            </a>
                        </dd>
                    </div>
                    <div class="rounded-xl bg-white/80 p-4 sm:col-span-2">
                        <dt class="text-xs text-slate-400">موضوع</dt>
                        <dd class="mt-1 font-semibold text-slate-800"><?= contactMessageEscape(($viewMessage['subject'] ?? '') !== '' && $viewMessage['subject'] !== null ? $viewMessage['subject'] : 'بدون موضوع') ?></dd>
                    </div>
                </dl>

                <div class="mt-4 rounded-xl border border-slate-100 bg-white p-4">
                    <p class="text-xs font-bold text-slate-400">متن پیام</p>
                    <p class="mt-2 whitespace-pre-line break-words text-sm leading-7 text-slate-700"><?= contactMessageEscape($viewMessage['message'] ?? '') ?></p>
                </div>

                <div class="mt-5 grid grid-cols-1 gap-2 sm:grid-cols-3">
                    <?php if ($isUnreadView): ?>
                        <form method="POST">
                            <?= csrfField() ?>
                            <input type="hidden" name="message_id" value="<?= (int) $viewMessage['id'] ?>">
                            <input type="hidden" name="action" value="mark_read">
                            <input type="hidden" name="return_status" value="<?= contactMessageEscape($selectedStatus) ?>">
                            <input type="hidden" name="return_search" value="<?= contactMessageEscape($search) ?>">
                            <input type="hidden" name="return_id" value="<?= (int) $viewMessage['id'] ?>">
                            <button type="submit" class="w-full rounded-xl bg-emerald-50 px-3 py-2.5 text-sm font-semibold text-emerald-700 transition hover:bg-emerald-100">خوانده شد</button>
                        </form>
                    <?php else: ?>
                        <form method="POST">
                            <?= csrfField() ?>
                            <input type="hidden" name="message_id" value="<?= (int) $viewMessage['id'] ?>">
                            <input type="hidden" name="action" value="mark_unread">
                            <input type="hidden" name="return_status" value="<?= contactMessageEscape($selectedStatus) ?>">
                            <input type="hidden" name="return_search" value="<?= contactMessageEscape($search) ?>">
                            <input type="hidden" name="return_id" value="<?= (int) $viewMessage['id'] ?>">
                            <button type="submit" class="w-full rounded-xl bg-amber-50 px-3 py-2.5 text-sm font-semibold text-amber-700 transition hover:bg-amber-100">خوانده‌نشده</button>
                        </form>
                    <?php endif; ?>
                    <form method="POST" class="sm:col-span-2" onsubmit="return confirm('این پیام برای همیشه حذف شود؟');">
                        <?= csrfField() ?>
                        <input type="hidden" name="message_id" value="<?= (int) $viewMessage['id'] ?>">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="return_status" value="<?= contactMessageEscape($selectedStatus) ?>">
                        <input type="hidden" name="return_search" value="<?= contactMessageEscape($search) ?>">
                        <button type="submit" class="w-full rounded-xl bg-rose-50 px-3 py-2.5 text-sm font-semibold text-rose-700 transition hover:bg-rose-100">حذف پیام</button>
                    </form>
                </div>
            </article>
        <?php endif; ?>

        <div class="flex items-center justify-between">
            <h3 class="text-lg font-extrabold text-slate-800">فهرست پیام‌ها</h3>
            <span class="text-sm text-slate-500"><?= count($messages) ?> پیام</span>
        </div>

        <?php if ($messages === []): ?>
            <div class="rounded-2xl border border-slate-200 bg-white px-6 py-16 text-center shadow-sm">
                <h3 class="text-lg font-bold text-slate-700">پیامی پیدا نشد</h3>
                <p class="mt-2 text-sm text-slate-400">هنوز پیامی از فرم تماس ثبت نشده یا نتیجه‌ای با جستجوی شما مطابقت ندارد.</p>
            </div>
        <?php else: ?>
            <div class="space-y-4">
                <?php foreach ($messages as $item): ?>
                    <?php
                    $isUnread = (int) ($item['is_read'] ?? 0) !== 1;
                    $isActive = $viewId > 0 && (int) $item['id'] === $viewId;
                    $subject = trim((string) ($item['subject'] ?? ''));
                    $preview = trim((string) ($item['message'] ?? ''));
                    if (mb_strlen($preview) > 140) {
                        $preview = mb_substr($preview, 0, 140) . '…';
                    }
                    ?>
                    <article class="rounded-2xl border p-4 shadow-sm sm:p-5 <?= $isUnread ? 'border-amber-200 bg-amber-50/50' : 'border-slate-200 bg-white' ?> <?= $isActive ? 'ring-2 ring-slate-900/10' : '' ?>">
                        <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h4 class="font-bold text-slate-800"><?= contactMessageEscape($item['name'] ?? '') ?></h4>
                                    <span class="rounded-full px-2.5 py-1 text-xs font-semibold <?= $isUnread ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-600' ?>">
                                        <?= $isUnread ? 'خوانده‌نشده' : 'خوانده‌شده' ?>
                                    </span>
                                </div>
                                <p class="mt-1 break-all text-sm text-slate-500"><?= contactMessageEscape($item['email'] ?? '') ?></p>
                                <p class="mt-2 text-sm font-semibold text-slate-700"><?= contactMessageEscape($subject !== '' ? $subject : 'بدون موضوع') ?></p>
                                <p class="mt-2 text-sm leading-7 text-slate-600"><?= contactMessageEscape($preview) ?></p>
                                <p class="mt-2 text-xs text-slate-400"><?= contactMessageEscape(formatJalaliDateTime($item['created_at'] ?? null)) ?></p>
                            </div>

                            <div class="grid w-full grid-cols-2 gap-2 lg:w-44 lg:shrink-0 lg:grid-cols-1">
                                <a href="<?= contactMessageEscape(contactMessageListUrl(['id' => (int) $item['id']])) ?>" class="rounded-xl bg-slate-900 px-3 py-2.5 text-center text-sm font-semibold text-white transition hover:bg-slate-800">
                                    مشاهده کامل
                                </a>
                                <?php if ($isUnread): ?>
                                    <form method="POST">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="message_id" value="<?= (int) $item['id'] ?>">
                                        <input type="hidden" name="action" value="mark_read">
                                        <input type="hidden" name="return_status" value="<?= contactMessageEscape($selectedStatus) ?>">
                                        <input type="hidden" name="return_search" value="<?= contactMessageEscape($search) ?>">
                                        <input type="hidden" name="return_id" value="<?= $viewId > 0 ? $viewId : '' ?>">
                                        <button type="submit" class="w-full rounded-xl bg-emerald-50 px-3 py-2.5 text-sm font-semibold text-emerald-700 transition hover:bg-emerald-100">خوانده شد</button>
                                    </form>
                                <?php else: ?>
                                    <form method="POST">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="message_id" value="<?= (int) $item['id'] ?>">
                                        <input type="hidden" name="action" value="mark_unread">
                                        <input type="hidden" name="return_status" value="<?= contactMessageEscape($selectedStatus) ?>">
                                        <input type="hidden" name="return_search" value="<?= contactMessageEscape($search) ?>">
                                        <input type="hidden" name="return_id" value="<?= $viewId > 0 ? $viewId : '' ?>">
                                        <button type="submit" class="w-full rounded-xl bg-amber-50 px-3 py-2.5 text-sm font-semibold text-amber-700 transition hover:bg-amber-100">خوانده‌نشده</button>
                                    </form>
                                <?php endif; ?>
                                <form method="POST" class="col-span-2 lg:col-span-1" onsubmit="return confirm('این پیام برای همیشه حذف شود؟');">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="message_id" value="<?= (int) $item['id'] ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="return_status" value="<?= contactMessageEscape($selectedStatus) ?>">
                                    <input type="hidden" name="return_search" value="<?= contactMessageEscape($search) ?>">
                                    <button type="submit" class="w-full rounded-xl bg-rose-50 px-3 py-2.5 text-sm font-semibold text-rose-700 transition hover:bg-rose-100">حذف</button>
                                </form>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

    </div>
</main>
</body>
</html>
