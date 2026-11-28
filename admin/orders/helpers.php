<?php

require_once __DIR__ . '/../../includes/helpers.php';

const ORDER_LIST_DEFAULT_PER_PAGE = 10;
const ORDER_LIST_ALLOWED_PER_PAGE = [5, 10, 15, 20];

function orderStatusLabels(): array
{
    return [
        'pending_payment' => 'در انتظار پرداخت',
        'processing' => 'در حال پردازش',
        'shipped' => 'ارسال شده',
        'delivered' => 'تحویل شده',
        'cancelled' => 'لغو شده',
        'failed' => 'ناموفق',
    ];
}

function orderPaymentLabels(): array
{
    return [
        'unpaid' => 'پرداخت نشده',
        'paid' => 'پرداخت شده',
        'failed' => 'ناموفق',
        'refunded' => 'بازگشت داده شده',
    ];
}

function orderStatusBadgeClasses(): array
{
    return [
        'pending_payment' => 'bg-amber-50 text-amber-700',
        'processing' => 'bg-sky-50 text-sky-700',
        'shipped' => 'bg-violet-50 text-violet-700',
        'delivered' => 'bg-emerald-50 text-emerald-700',
        'cancelled' => 'bg-slate-100 text-slate-600',
        'failed' => 'bg-rose-50 text-rose-700',
    ];
}

function orderPaymentMethodLabel(?string $method): string
{
    $method = trim((string) $method);

    $labels = [
        'test_gateway' => 'درگاه پرداخت آزمایشی',
        'online' => 'پرداخت آنلاین',
    ];

    return $labels[$method] ?? ($method !== '' ? $method : '—');
}

function orderFormatDateTime(?string $value): string
{
    return formatJalaliDateTime($value);
}

function orderListUrl(array $overrides = []): string
{
    $query = array_merge([
        'q' => trim((string) ($_GET['q'] ?? '')),
        'status' => (string) ($_GET['status'] ?? ''),
        'payment_status' => (string) ($_GET['payment_status'] ?? ''),
        'page' => (int) ($_GET['page'] ?? 1),
        'per_page' => (int) ($_GET['per_page'] ?? ORDER_LIST_DEFAULT_PER_PAGE),
    ], $overrides);

    if ($query['q'] === '') {
        unset($query['q']);
    }

    if ($query['status'] === '') {
        unset($query['status']);
    }

    if ($query['payment_status'] === '') {
        unset($query['payment_status']);
    }

    if ((int) $query['page'] <= 1) {
        unset($query['page']);
    }

    if ((int) $query['per_page'] === ORDER_LIST_DEFAULT_PER_PAGE) {
        unset($query['per_page']);
    }

    $queryString = http_build_query($query);

    return '/shop-project/admin/orders/index.php' . ($queryString !== '' ? '?' . $queryString : '');
}

function orderPageWindow(int $current, int $totalPages): array
{
    if ($totalPages <= 7) {
        return range(1, $totalPages);
    }

    $pages = [1];
    $start = max(2, $current - 1);
    $end = min($totalPages - 1, $current + 1);

    if ($start > 2) {
        $pages[] = 0;
    }

    for ($i = $start; $i <= $end; $i++) {
        $pages[] = $i;
    }

    if ($end < $totalPages - 1) {
        $pages[] = 0;
    }

    $pages[] = $totalPages;

    return $pages;
}

function orderRenderPagination(int $page, int $totalPages): void
{
    if ($totalPages <= 1) {
        return;
    }
    ?>
    <nav class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 px-5 py-4" aria-label="صفحه‌بندی سفارش‌ها">
        <span class="text-sm text-slate-500">صفحه <?= number_format($page) ?> از <?= number_format($totalPages) ?></span>
        <div class="flex flex-wrap items-center gap-2">
            <?php if ($page > 1): ?>
                <a href="<?= e(orderListUrl(['page' => $page - 1])) ?>" class="rounded-lg border border-slate-200 px-4 py-2 text-sm transition hover:bg-slate-100">قبلی</a>
            <?php else: ?>
                <span class="rounded-lg border border-slate-200 px-4 py-2 text-sm text-slate-300">قبلی</span>
            <?php endif; ?>

            <?php foreach (orderPageWindow($page, $totalPages) as $number): ?>
                <?php if ($number === 0): ?>
                    <span class="px-1 text-sm text-slate-400">…</span>
                <?php elseif ($number === $page): ?>
                    <span class="rounded-lg bg-slate-900 px-3 py-2 text-sm font-semibold text-white"><?= $number ?></span>
                <?php else: ?>
                    <a href="<?= e(orderListUrl(['page' => $number])) ?>" class="rounded-lg border border-slate-200 px-3 py-2 text-sm transition hover:bg-slate-100"><?= $number ?></a>
                <?php endif; ?>
            <?php endforeach; ?>

            <?php if ($page < $totalPages): ?>
                <a href="<?= e(orderListUrl(['page' => $page + 1])) ?>" class="rounded-lg border border-slate-200 px-4 py-2 text-sm transition hover:bg-slate-100">بعدی</a>
            <?php else: ?>
                <span class="rounded-lg border border-slate-200 px-4 py-2 text-sm text-slate-300">بعدی</span>
            <?php endif; ?>
        </div>
    </nav>
    <?php
}
