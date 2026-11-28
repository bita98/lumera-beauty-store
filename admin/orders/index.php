<?php

require_once __DIR__ . '/../includes/auth-check.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/helpers.php';

$pageTitle = 'مدیریت سفارش‌ها';

$statusLabels = orderStatusLabels();
$paymentLabels = orderPaymentLabels();
$statusBadgeClasses = orderStatusBadgeClasses();

$search = trim((string) ($_GET['q'] ?? ''));
$statusFilter = (string) ($_GET['status'] ?? '');
$paymentFilter = (string) ($_GET['payment_status'] ?? '');

if (!array_key_exists($statusFilter, $statusLabels)) {
    $statusFilter = '';
}

if (!array_key_exists($paymentFilter, $paymentLabels)) {
    $paymentFilter = '';
}

$perPage = (int) ($_GET['per_page'] ?? ORDER_LIST_DEFAULT_PER_PAGE);

if (!in_array($perPage, ORDER_LIST_ALLOWED_PER_PAGE, true)) {
    $perPage = ORDER_LIST_DEFAULT_PER_PAGE;
}

$page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT);
$page = $page !== false && $page !== null && $page > 0 ? $page : 1;

$orders = [];
$totalOrders = 0;
$totalPages = 0;
$databaseError = false;

try {
    $conditions = [];
    $parameters = [];

    if ($statusFilter !== '') {
        $conditions[] = 'o.status = :status';
        $parameters['status'] = $statusFilter;
    }

    if ($paymentFilter !== '') {
        $conditions[] = 'o.payment_status = :payment_status';
        $parameters['payment_status'] = $paymentFilter;
    }

    if ($search !== '') {
        $like = '%' . $search . '%';
        $conditions[] = '(o.order_code LIKE :search_code
            OR o.customer_phone LIKE :search_phone
            OR o.customer_first_name LIKE :search_first
            OR o.customer_last_name LIKE :search_last
            OR CONCAT(o.customer_first_name, " ", o.customer_last_name) LIKE :search_full)';
        $parameters['search_code'] = $like;
        $parameters['search_phone'] = $like;
        $parameters['search_first'] = $like;
        $parameters['search_last'] = $like;
        $parameters['search_full'] = $like;
    }

    $whereSql = $conditions ? (' WHERE ' . implode(' AND ', $conditions)) : '';

    $countStatement = $pdo->prepare('SELECT COUNT(*) FROM orders o' . $whereSql);
    $countStatement->execute($parameters);
    $totalOrders = (int) $countStatement->fetchColumn();

    $totalPages = $totalOrders > 0 ? (int) ceil($totalOrders / $perPage) : 0;

    if ($totalPages > 0 && $page > $totalPages) {
        $page = $totalPages;
    }

    $offset = max(0, ($page - 1) * $perPage);

    $sql = 'SELECT o.id, o.order_code, o.customer_first_name, o.customer_last_name,
                   o.customer_phone, o.total, o.status, o.payment_status,
                   o.created_at,
                   (SELECT COALESCE(SUM(oi.quantity), 0)
                    FROM order_items oi
                    WHERE oi.order_id = o.id) AS items_quantity
            FROM orders o'
        . $whereSql
        . ' ORDER BY o.id DESC
            LIMIT :limit OFFSET :offset';

    $statement = $pdo->prepare($sql);

    foreach ($parameters as $name => $value) {
        $statement->bindValue(':' . $name, $value);
    }

    $statement->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $statement->bindValue(':offset', $offset, PDO::PARAM_INT);
    $statement->execute();
    $orders = $statement->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $exception) {
    $databaseError = true;
}

$hasActiveFilters = $search !== '' || $statusFilter !== '' || $paymentFilter !== '';
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <link rel="stylesheet" href="/shop-project/assets/css/output.css">
</head>
<body class="min-h-screen bg-slate-50 text-slate-800">

<?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

<main class="min-h-screen bg-slate-50 p-4 sm:p-6 lg:mr-64">
    <div class="mx-auto max-w-6xl">

        <div class="mb-6">
            <h1 class="text-2xl font-black text-slate-800">مدیریت سفارش‌ها</h1>
            <p class="mt-2 text-sm text-slate-500">سفارش‌های ثبت‌شده در فروشگاه را بررسی و مدیریت کنید.</p>
        </div>

        <form method="GET" action="/shop-project/admin/orders/index.php" class="mb-6 rounded-2xl border border-slate-200 bg-white p-4">
            <div class="flex flex-col gap-3 lg:flex-row lg:items-end">
                <div class="min-w-0 flex-1">
                    <label for="q" class="mb-2 block text-xs font-semibold text-slate-500">جستجو</label>
                    <input
                        id="q"
                        type="search"
                        name="q"
                        value="<?= e($search) ?>"
                        placeholder="شماره سفارش، نام مشتری یا شماره تماس"
                        class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm outline-none transition focus:border-slate-400"
                    >
                </div>
                <div class="w-full lg:w-44">
                    <label for="status" class="mb-2 block text-xs font-semibold text-slate-500">وضعیت سفارش</label>
                    <select id="status" name="status" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm outline-none focus:border-slate-400">
                        <option value="">همه</option>
                        <?php foreach ($statusLabels as $statusKey => $statusLabel): ?>
                            <option value="<?= e($statusKey) ?>" <?= $statusFilter === $statusKey ? 'selected' : '' ?>><?= e($statusLabel) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="w-full lg:w-44">
                    <label for="payment_status" class="mb-2 block text-xs font-semibold text-slate-500">وضعیت پرداخت</label>
                    <select id="payment_status" name="payment_status" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm outline-none focus:border-slate-400">
                        <option value="">همه</option>
                        <?php foreach ($paymentLabels as $paymentKey => $paymentLabel): ?>
                            <option value="<?= e($paymentKey) ?>" <?= $paymentFilter === $paymentKey ? 'selected' : '' ?>><?= e($paymentLabel) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <input type="hidden" name="per_page" value="<?= (int) $perPage ?>">
                <button type="submit" class="rounded-xl bg-slate-900 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-700">اعمال</button>
                <?php if ($hasActiveFilters): ?>
                    <a href="/shop-project/admin/orders/index.php" class="rounded-xl border border-slate-200 px-5 py-2.5 text-center text-sm font-semibold text-slate-600 hover:bg-slate-100">پاک کردن</a>
                <?php endif; ?>
            </div>
        </form>

        <?php if ($databaseError): ?>
            <div class="rounded-2xl border border-rose-200 bg-rose-50 p-5 text-sm text-rose-700">
                دریافت سفارش‌ها انجام نشد. اتصال دیتابیس را بررسی کنید.
            </div>
        <?php else: ?>
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-3">
                    <p class="text-sm text-slate-500"><?= number_format($totalOrders) ?> سفارش</p>
                    <form method="GET" class="flex items-center gap-2">
                        <?php if ($search !== ''): ?>
                            <input type="hidden" name="q" value="<?= e($search) ?>">
                        <?php endif; ?>
                        <?php if ($statusFilter !== ''): ?>
                            <input type="hidden" name="status" value="<?= e($statusFilter) ?>">
                        <?php endif; ?>
                        <?php if ($paymentFilter !== ''): ?>
                            <input type="hidden" name="payment_status" value="<?= e($paymentFilter) ?>">
                        <?php endif; ?>
                        <label for="per_page" class="text-sm text-slate-500">نمایش</label>
                        <select id="per_page" name="per_page" onchange="this.form.submit()" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm outline-none focus:border-slate-400">
                            <?php foreach (ORDER_LIST_ALLOWED_PER_PAGE as $option): ?>
                                <option value="<?= $option ?>" <?= $perPage === $option ? 'selected' : '' ?>><?= $option ?></option>
                            <?php endforeach; ?>
                        </select>
                    </form>
                </div>

                <?php if ($orders): ?>
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[980px] text-right text-sm">
                            <thead class="border-b border-slate-100 bg-slate-50 text-xs text-slate-500">
                                <tr>
                                    <th class="px-5 py-4 font-semibold">#</th>
                                    <th class="px-5 py-4 font-semibold">شماره سفارش</th>
                                    <th class="px-5 py-4 font-semibold">نام و نام خانوادگی</th>
                                    <th class="px-5 py-4 font-semibold">شماره تماس</th>
                                    <th class="px-5 py-4 font-semibold">تاریخ ثبت</th>
                                    <th class="px-5 py-4 font-semibold">تعداد محصولات</th>
                                    <th class="px-5 py-4 font-semibold">مبلغ کل</th>
                                    <th class="px-5 py-4 font-semibold">وضعیت پرداخت</th>
                                    <th class="px-5 py-4 font-semibold">وضعیت سفارش</th>
                                    <th class="px-5 py-4"></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-50">
                                <?php foreach ($orders as $index => $order): ?>
                                    <tr class="transition hover:bg-slate-50/60">
                                        <td class="px-5 py-4 text-sm text-slate-500">
                                            <?= adminFormatListRowNumber($index, $page, $perPage) ?>
                                        </td>
                                        <td class="px-5 py-4 font-bold text-slate-800" dir="ltr"><?= e($order['order_code']) ?></td>
                                        <td class="px-5 py-4 font-semibold text-slate-700"><?= e(trim($order['customer_first_name'] . ' ' . $order['customer_last_name'])) ?></td>
                                        <td class="px-5 py-4 text-slate-600" dir="ltr"><?= e($order['customer_phone']) ?></td>
                                        <td class="px-5 py-4 text-xs text-slate-500"><?= e(orderFormatDateTime($order['created_at'])) ?></td>
                                        <td class="px-5 py-4 text-slate-600"><?= number_format((int) $order['items_quantity']) ?></td>
                                        <td class="px-5 py-4 font-black text-slate-900"><?= number_format((float) $order['total']) ?></td>
                                        <td class="px-5 py-4 text-xs font-semibold <?= $order['payment_status'] === 'paid' ? 'text-emerald-600' : 'text-slate-500' ?>">
                                            <?= e($paymentLabels[$order['payment_status']] ?? $order['payment_status']) ?>
                                        </td>
                                        <td class="px-5 py-4">
                                            <span class="inline-block rounded-lg px-2.5 py-1 text-xs font-bold <?= e($statusBadgeClasses[$order['status']] ?? 'bg-slate-100 text-slate-600') ?>">
                                                <?= e($statusLabels[$order['status']] ?? $order['status']) ?>
                                            </span>
                                        </td>
                                        <td class="px-5 py-4">
                                            <a href="/shop-project/admin/orders/view.php?id=<?= (int) $order['id'] ?>" class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-100">جزئیات</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php orderRenderPagination($page, $totalPages); ?>
                <?php else: ?>
                    <div class="p-10 text-center">
                        <p class="font-bold text-slate-700"><?= $hasActiveFilters ? 'سفارشی با این مشخصات پیدا نشد' : 'سفارشی ثبت نشده است' ?></p>
                        <p class="mt-2 text-sm text-slate-500">
                            <?= $hasActiveFilters ? 'عبارت جستجو یا فیلتر را تغییر دهید.' : 'به‌محض ثبت اولین سفارش، اینجا نمایش داده می‌شود.' ?>
                        </p>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

    </div>
</main>

</body>
</html>
