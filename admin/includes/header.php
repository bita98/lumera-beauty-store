<?php
if (!isset($pageTitle)) {
    $pageTitle = 'پنل مدیریت فروشگاه';
}

if (!headers_sent()) {
    header('X-Robots-Tag: noindex, nofollow', false);
}
?>

<header class="sticky top-0 z-30 flex min-h-20 flex-wrap items-center justify-between gap-4 border-b border-slate-200 bg-white/95 px-8 py-4 backdrop-blur">
    <h1 class="text-xl font-bold text-slate-900">
        <?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?>
    </h1>

    <a
        href="/shop-project/"
        target="_blank"
        class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 transition hover:border-slate-300 hover:bg-slate-50"
    >
        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
            <path d="M14 3h7v7M10 14 21 3"/>
            <path d="M19 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2h6"/>
        </svg>
        مشاهده فروشگاه
    </a>
</header>
