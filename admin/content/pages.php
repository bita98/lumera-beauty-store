<?php

require_once __DIR__ . '/../includes/auth-check.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../includes/content-helpers.php';
require_once __DIR__ . '/../../includes/cms-content-pages.php';

$pageTitle = 'صفحات محتوایی';

cmsContentPagesEnsureTable($pdo);
ensureCmsContentPages($pdo);

$pages = [];

foreach (cmsContentPageSlugs() as $slug) {
    $meta = cmsContentPageMeta($slug);
    $doc = cmsContentPageGet($pdo, $slug) ?? [];
    $pages[] = [
        'slug' => $slug,
        'label' => $meta['label'],
        'url' => $meta['url'],
        'title' => (string) ($doc['title'] ?? $meta['label']),
        'lead' => (string) ($doc['lead'] ?? ''),
        'sections' => count($doc['sections'] ?? []),
    ];
}
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= contentEscape($pageTitle) ?></title>
    <link rel="stylesheet" href="/shop-project/assets/css/output.css">
    <link rel="stylesheet" href="/shop-project/assets/css/admin-content.css">
</head>
<body class="min-h-screen bg-slate-50 text-slate-800">

<?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

<main class="mr-64 min-h-screen">
    <?php require_once __DIR__ . '/../includes/header.php'; ?>

    <div class="space-y-6 p-6 md:p-8">
        <div>
            <h2 class="text-2xl font-bold text-slate-900">صفحات محتوایی</h2>
            <p class="mt-2 max-w-3xl text-sm leading-7 text-slate-500">عنوان، توضیح کوتاه و بخش‌های صفحات درباره ما، تماس، راهنمای خرید، ارسال، قوانین و حریم خصوصی را از اینجا ویرایش کنید. هدر، منو، فوتر، بنر و صفحه اصلی همچنان از منوهای جداگانه مدیریت می‌شوند.</p>
        </div>

        <div class="grid gap-4 md:grid-cols-2">
            <?php foreach ($pages as $page): ?>
                <article class="rounded-2xl border border-slate-200 bg-white p-6">
                    <p class="text-xs font-semibold text-slate-400"><?= contentEscape($page['label']) ?></p>
                    <h3 class="mt-1 text-lg font-bold text-slate-900"><?= contentEscape($page['title']) ?></h3>
                    <?php if ($page['lead'] !== ''): ?>
                        <p class="mt-3 line-clamp-3 text-sm leading-7 text-slate-500"><?= contentEscape($page['lead']) ?></p>
                    <?php endif; ?>
                    <p class="mt-3 text-xs text-slate-400"><?= (int) $page['sections'] ?> بخش</p>
                    <div class="mt-5 flex flex-wrap gap-3">
                        <a href="/shop-project/admin/content/page-edit.php?slug=<?= urlencode($page['slug']) ?>" class="rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-medium text-white transition hover:bg-slate-800">ویرایش</a>
                        <a href="<?= contentEscape($page['url']) ?>" target="_blank" rel="noopener noreferrer" class="rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50">مشاهده در سایت</a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</main>

</body>
</html>
