<?php

$currentPath = $_SERVER['PHP_SELF'];

$contactMessagesUnreadCount = 0;

if (isset($pdo) && $pdo instanceof PDO) {
    require_once __DIR__ . '/../../includes/contact-messages.php';
    $contactMessagesUnreadCount = contactMessagesUnreadCount($pdo);
}

$menuSections = [
    [
        'title' => 'منوی اصلی',
        'items' => [
            [
                'label' => 'داشبورد',
                'url' => '/shop-project/admin/index.php',
                'paths' => ['/admin/index.php', '/admin/'],
                'icon' => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/>',
            ],
            [
                'label' => 'محصولات',
                'url' => '/shop-project/admin/products/index.php',
                'paths' => ['/admin/products/'],
                'icon' => '<path d="m12 3 9 5-9 5-9-5 9-5Z"/><path d="m3 12 9 5 9-5"/><path d="m3 16 9 5 9-5"/>',
            ],
            [
                'label' => 'دسته‌بندی‌ها',
                'url' => '/shop-project/admin/categories/index.php',
                'paths' => ['/admin/categories/'],
                'icon' => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>',
            ],
            [
                'label' => 'سفارش‌ها',
                'url' => '/shop-project/admin/orders/index.php',
                'paths' => ['/admin/orders/'],
                'icon' => '<path d="M6 2 3 6v14h18V6l-3-4Z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/>',
            ],
            [
                'label' => 'کاربران',
                'url' => '/shop-project/admin/users/index.php',
                'paths' => ['/admin/users/'],
                'icon' => '<path d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="10" cy="7" r="4"/><path d="M20 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
            ],
            [
                'label' => 'تخفیف‌ها',
                'url' => '/shop-project/admin/coupons/index.php',
                'paths' => ['/admin/coupons/'],
                'icon' => '<path d="m20.59 13.41-7.17 7.17a2 2 0 0 1-2.83 0L3 13V3h10l7.59 7.59a2 2 0 0 1 0 2.82Z"/><path d="M7 7h.01"/>',
            ],
            [
                'label' => 'نظرات',
                'url' => '/shop-project/admin/reviews/index.php',
                'paths' => ['/admin/reviews/'],
                'icon' => '<path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5Z"/>',
            ],
            [
                'label' => 'پیام‌های تماس',
                'url' => '/shop-project/admin/contact-messages/index.php',
                'paths' => ['/admin/contact-messages/'],
                'icon' => '<rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/>',
                'badge' => $contactMessagesUnreadCount,
            ],
        ],
    ],
    [
        'title' => 'محتوای سایت',
        'items' => [
            [
                'label' => 'هدر سایت',
                'url' => '/shop-project/admin/content/header.php',
                'paths' => ['/admin/content/header.php'],
                'icon' => '<rect x="3" y="4" width="18" height="6" rx="1"/><path d="M3 14h18M3 18h12"/>',
            ],
            [
                'label' => 'منوی هدر',
                'url' => '/shop-project/admin/content/menu.php',
                'paths' => ['/admin/content/menu.php'],
                'icon' => '<path d="M4 6h16M4 12h16M4 18h10"/>',
            ],
            [
                'label' => 'صفحه اصلی',
                'url' => '/shop-project/admin/content/homepage.php',
                'paths' => ['/admin/content/homepage.php'],
                'icon' => '<rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="8.5" cy="9" r="1.5"/><path d="m21 15-5-5L5 20"/>',
            ],
            [
                'label' => 'بخش‌های دسته‌بندی',
                'url' => '/shop-project/admin/content/category-sections.php',
                'paths' => ['/admin/content/category-sections.php'],
                'icon' => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><path d="M3 14h18M3 18h12"/>',
            ],
            [
                'label' => 'بنرها',
                'url' => '/shop-project/admin/content/banners.php',
                'paths' => ['/admin/content/banners.php'],
                'icon' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 15 5-4 4 3 4-5 5 6"/>',
            ],
            [
                'label' => 'صفحات محتوایی',
                'url' => '/shop-project/admin/content/pages.php',
                'paths' => ['/admin/content/pages.php', '/admin/content/page-edit.php'],
                'icon' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"/><path d="M14 2v6h6"/><path d="M8 13h8M8 17h6"/>',
            ],
            [
                'label' => 'فوتر',
                'url' => '/shop-project/admin/content/footer.php',
                'paths' => ['/admin/content/footer.php'],
                'icon' => '<path d="M4 4h16v16H4z"/><path d="M4 16h16"/>',
            ],
            [
                'label' => 'مزایای فروشگاه',
                'url' => '/shop-project/admin/content/benefits.php',
                'paths' => ['/admin/content/benefits.php'],
                'icon' => '<circle cx="12" cy="8" r="6"/><path d="M15.477 12.89 17 22l-5-3-5 3 1.523-9.11"/>',
            ],
        ],
    ],
];

if (!function_exists('adminSidebarItemIsActive')) {
    function adminSidebarItemIsActive(string $currentPath, array $paths): bool
    {
        foreach ($paths as $path) {
            if ($path === '/admin/') {
                if (str_ends_with($currentPath, '/admin/')) {
                    return true;
                }
            } elseif ($path === '/admin/index.php') {
                if (str_ends_with($currentPath, '/admin/index.php')) {
                    return true;
                }
            } elseif (str_contains($currentPath, $path)) {
                return true;
            }
        }

        return false;
    }
}

?>
<link rel="stylesheet" href="/shop-project/assets/css/lumera-theme.css?v=1">
<link rel="stylesheet" href="/shop-project/assets/css/customer-info.css?v=7">
<aside class="admin-sidebar fixed right-0 top-0 z-40 h-screen w-64 flex-col border-l border-slate-200 bg-white">

    <div class="flex h-20 shrink-0 items-center border-b border-slate-200 px-6">
        <a href="/shop-project/admin/index.php" class="flex items-center gap-3">
            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-slate-900 text-white">
                <svg xmlns="http://www.w3.org/2000/svg" width="23" height="23" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M3 9h18l-2-6H5L3 9Z"/>
                    <path d="M5 9v12h14V9"/>
                    <path d="M9 21v-7h6v7"/>
                </svg>
            </div>
            <div>
                <p class="text-base font-bold text-slate-900">Shop Project</p>
                <p class="mt-1 text-xs text-slate-500">مدیریت فروشگاه</p>
            </div>
        </a>
    </div>

    <nav class="flex-1 space-y-6 overflow-y-auto px-4 py-5">
        <?php foreach ($menuSections as $sectionIndex => $section): ?>
            <div class="<?= $sectionIndex > 0 ? 'space-y-1' : 'space-y-1' ?>">
                <p class="mb-3 px-3 text-xs font-semibold text-slate-400"><?= htmlspecialchars($section['title'], ENT_QUOTES, 'UTF-8') ?></p>

                <?php foreach ($section['items'] as $item): ?>
                    <?php
                    $active = adminSidebarItemIsActive($currentPath, $item['paths']);
                    $linkClass = $active
                        ? 'bg-slate-900 !text-white'
                        : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900';
                    ?>

                    <a href="<?= htmlspecialchars($item['url'], ENT_QUOTES, 'UTF-8') ?>"
                       class="flex items-center gap-3 rounded-xl px-3 py-3 text-sm font-medium transition <?= $linkClass ?>"
                       <?= $active ? 'aria-current="page"' : '' ?>>

                        <svg xmlns="http://www.w3.org/2000/svg"
                             width="20" height="20" viewBox="0 0 24 24"
                             fill="none" stroke="currentColor" stroke-width="1.7"
                             stroke-linecap="round" stroke-linejoin="round"
                             class="shrink-0">
                            <?= $item['icon'] ?>
                        </svg>

                        <span class="min-w-0 flex-1"><?= htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8') ?></span>
                        <?php
                        $badgeCount = (int) ($item['badge'] ?? 0);
                        if ($badgeCount > 0):
                        ?>
                            <span class="inline-flex min-w-6 shrink-0 items-center justify-center rounded-full px-2 py-0.5 text-[11px] font-bold <?= $active ? 'bg-white text-slate-900' : 'bg-violet-600 text-white' ?>">
                                <?= $badgeCount > 99 ? '99+' : $badgeCount ?>
                            </span>
                        <?php endif; ?>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
    </nav>

    <div class="border-t border-slate-200 p-4">
        <a href="/shop-project/" target="_blank"
           class="flex items-center gap-3 rounded-xl px-3 py-3 text-sm font-medium text-slate-600 transition hover:bg-slate-100 hover:text-slate-900">
            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                <path d="M15 3h6v6"/>
                <path d="M10 14 21 3"/>
                <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/>
            </svg>
            <span>مشاهده فروشگاه</span>
        </a>
    </div>

</aside>
