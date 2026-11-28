<?php

if (defined('HEADER_MENU_LOADED')) {
    return;
}

define('HEADER_MENU_LOADED', true);
define('HEADER_MENU_MAX_DEPTH', 2);

require_once __DIR__ . '/../config/database.php';

function headerMenuInternalPages(): array
{
    return [
        'home' => [
            'label' => 'خانه',
            'url' => '/shop-project/',
        ],
        'products' => [
            'label' => 'محصولات',
            'url' => '/shop-project/products.php',
        ],
        'categories' => [
            'label' => 'دسته‌بندی‌ها',
            'url' => '/shop-project/categories.php',
        ],
        'offers' => [
            'label' => 'پیشنهادها',
            'url' => '/shop-project/offers.php',
        ],
        'about' => [
            'label' => 'درباره ما',
            'url' => '/shop-project/about.php',
        ],
        'contact' => [
            'label' => 'تماس با ما',
            'url' => '/shop-project/contact.php',
        ],
        'guide' => [
            'label' => 'راهنمای خرید',
            'url' => '/shop-project/guide.php',
        ],
        'shipping' => [
            'label' => 'ارسال و تحویل',
            'url' => '/shop-project/shipping.php',
        ],
        'terms' => [
            'label' => 'قوانین و مقررات',
            'url' => '/shop-project/terms.php',
        ],
        'privacy' => [
            'label' => 'حریم خصوصی',
            'url' => '/shop-project/privacy.php',
        ],
    ];
}

function headerMenuEnsureTable(PDO $pdo): void
{
    static $ready = false;

    if ($ready) {
        return;
    }

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS header_menu_items (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            parent_id INT UNSIGNED NULL DEFAULT NULL,
            title VARCHAR(150) NOT NULL,
            link_type VARCHAR(20) NOT NULL DEFAULT \'page\',
            link_value VARCHAR(500) NOT NULL DEFAULT \'\',
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            sort_order INT NOT NULL DEFAULT 0,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_header_menu_parent_sort (parent_id, sort_order),
            CONSTRAINT fk_header_menu_parent
                FOREIGN KEY (parent_id) REFERENCES header_menu_items (id)
                ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );

    headerMenuMigrateLegacy($pdo);
    $ready = true;
}

function headerMenuMigrateLegacy(PDO $pdo): void
{
    global $siteContent;

    if (!isset($siteContent) || !is_array($siteContent)) {
        require_once __DIR__ . '/site-content.php';
    }

    if (!is_array($siteContent)) {
        $siteContent = [];
    }

    if (($siteContent['header_menu_migrated'] ?? '') === '1') {
        return;
    }

    $count = (int) $pdo->query('SELECT COUNT(*) FROM header_menu_items')->fetchColumn();

    if ($count === 0) {
        $insert = $pdo->prepare(
            'INSERT INTO header_menu_items (parent_id, title, link_type, link_value, is_active, sort_order)
             VALUES (NULL, :title, :link_type, :link_value, 1, :sort_order)'
        );

        $order = 0;

        for ($i = 1; $i <= 6; $i++) {
            $title = trim((string) ($siteContent['header_nav_' . $i . '_text'] ?? ''));
            $url = trim((string) ($siteContent['header_nav_' . $i . '_url'] ?? ''));

            if ($title === '' || $url === '') {
                continue;
            }

            $guessed = headerMenuGuessLink($url);
            $insert->execute([
                'title' => $title,
                'link_type' => $guessed['type'],
                'link_value' => $guessed['value'],
                'sort_order' => $order,
            ]);
            $order++;
        }
    }

    $flag = $pdo->prepare(
        'INSERT INTO site_homepage_content (content_key, content_value)
         VALUES (\'header_menu_migrated\', \'1\')
         ON DUPLICATE KEY UPDATE content_value = VALUES(content_value)'
    );
    $flag->execute();
    $siteContent['header_menu_migrated'] = '1';
}

function headerMenuGuessLink(string $url): array
{
    $path = (string) (parse_url($url, PHP_URL_PATH) ?? $url);
    $query = [];
    parse_str((string) (parse_url($url, PHP_URL_QUERY) ?? ''), $query);

    $path = rtrim($path, '/');
    if ($path === '/shop-project' || $path === '/shop-project/index.php' || $path === '') {
        return ['type' => 'page', 'value' => 'home'];
    }

    $map = [
        '/shop-project/products.php' => 'products',
        '/shop-project/categories.php' => 'categories',
        '/shop-project/offers.php' => 'offers',
        '/shop-project/about.php' => 'about',
        '/shop-project/contact.php' => 'contact',
        '/shop-project/guide.php' => 'guide',
        '/shop-project/shipping.php' => 'shipping',
        '/shop-project/terms.php' => 'terms',
        '/shop-project/privacy.php' => 'privacy',
    ];

    if (isset($map[$path]) && empty($query['category'])) {
        return ['type' => 'page', 'value' => $map[$path]];
    }

    if ($path === '/shop-project/products.php' && !empty($query['category']) && ctype_digit((string) $query['category'])) {
        return ['type' => 'category', 'value' => (string) (int) $query['category']];
    }

    return ['type' => 'custom', 'value' => $url];
}

function headerMenuCategories(PDO $pdo, bool $activeOnly = true): array
{
    $sql = 'SELECT id, name, status FROM categories';

    if ($activeOnly) {
        $sql .= ' WHERE status = 1';
    }

    $sql .= ' ORDER BY name ASC';

    return $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC) ?: [];
}

function headerMenuFetchRows(PDO $pdo): array
{
    headerMenuEnsureTable($pdo);

    return $pdo->query(
        'SELECT id, parent_id, title, link_type, link_value, is_active, sort_order
         FROM header_menu_items
         ORDER BY sort_order ASC, id ASC'
    )->fetchAll(PDO::FETCH_ASSOC) ?: [];
}

function headerMenuBuildTree(array $rows, $parentId = null): array
{
    $tree = [];

    foreach ($rows as $row) {
        $rowParent = $row['parent_id'] === null ? null : (int) $row['parent_id'];
        $compareParent = $parentId === null ? null : (int) $parentId;

        if ($rowParent !== $compareParent) {
            continue;
        }

        $item = $row;
        $item['id'] = (int) $row['id'];
        $item['parent_id'] = $rowParent;
        $item['is_active'] = (int) $row['is_active'] === 1;
        $item['sort_order'] = (int) $row['sort_order'];
        $item['children'] = headerMenuBuildTree($rows, $item['id']);
        $tree[] = $item;
    }

    return $tree;
}

function headerMenuEnrichTree(array $tree, array $categoriesById, int $depth = 0): array
{
    $pages = headerMenuInternalPages();
    $enriched = [];

    foreach ($tree as $item) {
        $type = (string) $item['link_type'];
        $value = trim((string) $item['link_value']);
        $url = '';
        $destinationLabel = 'بدون مقصد';

        if ($type === 'page' && isset($pages[$value])) {
            $url = $pages[$value]['url'];
            $destinationLabel = 'صفحه: ' . $pages[$value]['label'];
        } elseif ($type === 'category') {
            $categoryId = (int) $value;
            if (isset($categoriesById[$categoryId])) {
                $url = '/shop-project/products.php?category=' . $categoryId;
                $destinationLabel = 'دسته‌بندی: ' . $categoriesById[$categoryId]['name'];
            } else {
                $destinationLabel = 'دسته‌بندی نامعتبر';
            }
        } elseif ($type === 'custom' && $value !== '') {
            $url = $value;
            $destinationLabel = 'آدرس سفارشی';
        }

        $item['url'] = $url;
        $item['destination_label'] = $destinationLabel;
        $item['depth'] = $depth;
        $item['children'] = headerMenuEnrichTree($item['children'], $categoriesById, $depth + 1);
        $enriched[] = $item;
    }

    return $enriched;
}

function headerMenuFullTree(PDO $pdo): array
{
    $rows = headerMenuFetchRows($pdo);
    $categories = [];

    foreach (headerMenuCategories($pdo, false) as $category) {
        $categories[(int) $category['id']] = $category;
    }

    return headerMenuEnrichTree(headerMenuBuildTree($rows), $categories);
}

function headerMenuActiveTree(array $tree): array
{
    $visible = [];

    foreach ($tree as $item) {
        if (!$item['is_active']) {
            continue;
        }

        $item['children'] = headerMenuActiveTree($item['children']);

        if ($item['url'] === '' && $item['children'] === []) {
            continue;
        }

        $visible[] = $item;
    }

    return $visible;
}

function headerMenuStorefrontTree(PDO $pdo): array
{
    try {
        return headerMenuActiveTree(headerMenuFullTree($pdo));
    } catch (PDOException $exception) {
        return [];
    }
}

function headerMenuFind(array $tree, int $id): ?array
{
    foreach ($tree as $item) {
        if ($item['id'] === $id) {
            return $item;
        }

        $found = headerMenuFind($item['children'], $id);

        if ($found) {
            return $found;
        }
    }

    return null;
}

function headerMenuSubtreeHeight(array $item): int
{
    if ($item['children'] === []) {
        return 1;
    }

    $max = 0;

    foreach ($item['children'] as $child) {
        $max = max($max, headerMenuSubtreeHeight($child));
    }

    return 1 + $max;
}

function headerMenuSanitizeCustomUrl(string $url): string
{
    $url = trim($url);

    if ($url === '') {
        return '';
    }

    if (preg_match('/^(javascript|data):/i', $url)) {
        return '';
    }

    if ($url[0] === '/') {
        return $url;
    }

    if (filter_var($url, FILTER_VALIDATE_URL) && preg_match('#^https?://#i', $url)) {
        return $url;
    }

    return '';
}

function headerMenuRenderStorefront(array $tree, int $level = 0): void
{
    if ($tree === []) {
        return;
    }

    $listClass = $level === 0 ? 'header-nav__list' : 'header-nav__submenu';
    ?>
    <ul class="<?= $listClass ?>">
        <?php foreach ($tree as $item): ?>
            <?php $hasChildren = $item['children'] !== []; ?>
            <li class="header-nav__item<?= $hasChildren ? ' has-children' : '' ?>">
                <div class="header-nav__row">
                    <?php if ($item['url'] !== ''): ?>
                        <a href="<?= htmlspecialchars($item['url'], ENT_QUOTES, 'UTF-8') ?>" class="header-nav__link">
                            <?= htmlspecialchars($item['title'], ENT_QUOTES, 'UTF-8') ?>
                        </a>
                    <?php else: ?>
                        <span class="header-nav__link"><?= htmlspecialchars($item['title'], ENT_QUOTES, 'UTF-8') ?></span>
                    <?php endif; ?>
                    <?php if ($hasChildren): ?>
                        <button type="button" class="header-nav__subtoggle" data-header-nav-sub aria-expanded="false" aria-label="باز کردن زیرمنوی <?= htmlspecialchars($item['title'], ENT_QUOTES, 'UTF-8') ?>">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4">
                                <path d="m6 9 6 6 6-6" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        </button>
                    <?php endif; ?>
                </div>
                <?php if ($hasChildren): ?>
                    <?php headerMenuRenderStorefront($item['children'], $level + 1); ?>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ul>
    <?php
}

function headerMenuFlattenAdminRows(array $tree): array
{
    $rows = [];

    foreach ($tree as $item) {
        $rows[] = $item;
        foreach ($item['children'] as $child) {
            $rows[] = $child;
        }
    }

    return $rows;
}

function headerMenuRenderAdminTable(array $tree): void
{
    $rows = headerMenuFlattenAdminRows($tree);
    ?>
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[720px] text-right">
                <thead class="border-b border-slate-200 bg-slate-50">
                    <tr>
                        <th class="px-6 py-4 text-sm font-semibold text-slate-600">عنوان</th>
                        <th class="px-6 py-4 text-sm font-semibold text-slate-600">آدرس لینک</th>
                        <th class="px-6 py-4 text-sm font-semibold text-slate-600">نوع آیتم</th>
                        <th class="px-6 py-4 text-sm font-semibold text-slate-600">ترتیب</th>
                        <th class="px-6 py-4 text-sm font-semibold text-slate-600">وضعیت انتشار</th>
                        <th class="px-6 py-4 text-sm font-semibold text-slate-600">عملیات</th>
                    </tr>
                </thead>
                <tbody id="header-menu-table-body" class="divide-y divide-slate-100">
                    <?php if ($rows === []): ?>
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center text-sm text-slate-400">هنوز آیتمی در منو ثبت نشده است.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($rows as $item): ?>
                            <?php headerMenuRenderAdminTableRow($item); ?>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php
}

function headerMenuRenderAdminTableRow(array $item): void
{
    $isRoot = (int) ($item['depth'] ?? 0) === 0;
    $urlLabel = $item['url'] !== '' ? $item['url'] : '—';
    $active = !empty($item['is_active']);
    ?>
    <tr class="transition hover:bg-slate-50">
        <td class="px-6 py-4 text-sm font-medium text-slate-900">
            <span class="<?= $isRoot ? '' : 'admin-menu-child' ?>"><?= htmlspecialchars($item['title'], ENT_QUOTES, 'UTF-8') ?></span>
        </td>
        <td class="px-6 py-4 text-sm text-slate-500" dir="ltr"><?= htmlspecialchars($urlLabel, ENT_QUOTES, 'UTF-8') ?></td>
        <td class="px-6 py-4 text-sm text-slate-600"><?= $isRoot ? 'آیتم اصلی' : 'زیرمنو' ?></td>
        <td class="px-6 py-4 text-sm text-slate-600"><?= (int) ($item['sort_order'] ?? 0) ?></td>
        <td class="px-6 py-4">
            <span class="rounded-full px-2 py-1 text-xs <?= $active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' ?>">
                <?= $active ? 'منتشر شده' : 'غیرفعال' ?>
            </span>
        </td>
        <td class="px-6 py-4">
            <div class="flex flex-wrap gap-2">
                <button type="button" class="rounded-lg border border-slate-200 px-3 py-2 text-xs" data-action="edit" data-id="<?= (int) $item['id'] ?>">ویرایش</button>
                <button type="button" class="rounded-lg border border-slate-200 px-3 py-2 text-xs" data-action="toggle" data-id="<?= (int) $item['id'] ?>"><?= $active ? 'غیرفعال کردن' : 'فعال کردن' ?></button>
                <button type="button" class="rounded-lg border border-rose-200 px-3 py-2 text-xs text-rose-600" data-action="delete" data-id="<?= (int) $item['id'] ?>">حذف</button>
            </div>
        </td>
    </tr>
    <?php
}

function headerMenuTreePayload(array $tree): array
{
    $payload = [];

    foreach ($tree as $item) {
        $payload[] = [
            'id' => $item['id'],
            'parent_id' => $item['parent_id'],
            'title' => $item['title'],
            'link_type' => $item['link_type'],
            'link_value' => $item['link_value'],
            'is_active' => $item['is_active'],
            'sort_order' => (int) ($item['sort_order'] ?? 0),
            'depth' => $item['depth'],
            'url' => $item['url'],
            'destination_label' => $item['destination_label'],
            'children' => headerMenuTreePayload($item['children']),
        ];
    }

    return $payload;
}

