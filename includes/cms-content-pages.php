<?php

if (defined('CMS_CONTENT_PAGES_LOADED')) {
    return;
}

define('CMS_CONTENT_PAGES_LOADED', true);

function cmsContentPageSlugs(): array
{
    return ['about', 'contact', 'guide', 'shipping', 'terms', 'privacy'];
}

function cmsContentPageMeta(string $slug): array
{
    $map = [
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

    return $map[$slug] ?? ['label' => $slug, 'url' => '/shop-project/'];
}

function cmsBodyToParagraphs(string $body): array
{
    $body = trim($body);

    if ($body === '') {
        return [];
    }

    $parts = preg_split("/\n\s*\n/u", $body) ?: [];
    $paragraphs = [];

    foreach ($parts as $part) {
        $text = trim((string) $part);
        if ($text !== '') {
            $paragraphs[] = $text;
        }
    }

    return $paragraphs;
}

function cmsParagraphsToBody(array $paragraphs): string
{
    $clean = [];

    foreach ($paragraphs as $paragraph) {
        $text = trim((string) $paragraph);
        if ($text !== '') {
            $clean[] = $text;
        }
    }

    return implode("\n\n", $clean);
}

function cmsContentPagesEnsureTable(PDO $pdo): void
{
    static $ready = false;

    if ($ready) {
        return;
    }

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS cms_content_pages (
            slug VARCHAR(40) NOT NULL,
            crumb VARCHAR(150) NOT NULL DEFAULT \'\',
            title VARCHAR(200) NOT NULL DEFAULT \'\',
            seo_title VARCHAR(200) NOT NULL DEFAULT \'\',
            meta_description VARCHAR(500) NOT NULL DEFAULT \'\',
            eyebrow VARCHAR(120) NOT NULL DEFAULT \'\',
            lead TEXT NOT NULL,
            related_links TEXT NULL,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (slug)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS cms_content_page_sections (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            page_slug VARCHAR(40) NOT NULL,
            heading VARCHAR(200) NOT NULL DEFAULT \'\',
            body TEXT NOT NULL,
            sort_order INT NOT NULL DEFAULT 0,
            PRIMARY KEY (id),
            KEY idx_cms_page_sections_sort (page_slug, sort_order),
            CONSTRAINT fk_cms_page_sections_page
                FOREIGN KEY (page_slug) REFERENCES cms_content_pages (slug)
                ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );

    $ready = true;
}

function cmsContentPageNormalize(array $row, array $sections = [], array $related = []): array
{
    $slug = (string) ($row['slug'] ?? 'about');
    $defaults = function_exists('storePageDocuments') ? (storePageDocuments()[$slug] ?? []) : [];

    return [
        'slug' => $slug,
        'crumb' => (string) ($row['crumb'] ?? $defaults['crumb'] ?? ''),
        'title' => (string) ($row['title'] ?? $defaults['title'] ?? ''),
        'seo_title' => (string) ($row['seo_title'] ?? $defaults['seo_title'] ?? ''),
        'description' => (string) ($row['meta_description'] ?? $row['description'] ?? $defaults['description'] ?? ''),
        'eyebrow' => (string) ($row['eyebrow'] ?? $defaults['eyebrow'] ?? ''),
        'lead' => (string) ($row['lead'] ?? $defaults['lead'] ?? ''),
        'sections' => $sections,
        'related' => $related !== [] ? $related : (is_array($defaults['related'] ?? null) ? $defaults['related'] : []),
    ];
}

function cmsContentPageDecodeRelated(?string $json): array
{
    if ($json === null || trim($json) === '') {
        return [];
    }

    $decoded = json_decode($json, true);

    if (!is_array($decoded)) {
        return [];
    }

    $items = [];

    foreach ($decoded as $row) {
        if (!is_array($row)) {
            continue;
        }

        $label = trim((string) ($row['label'] ?? ''));
        $url = trim((string) ($row['url'] ?? ''));

        if ($label !== '' && $url !== '') {
            $items[] = ['label' => $label, 'url' => $url];
        }
    }

    return $items;
}

function cmsContentPageGet(PDO $pdo, string $slug): ?array
{
    cmsContentPagesEnsureTable($pdo);

    $stmt = $pdo->prepare(
        'SELECT slug, crumb, title, seo_title, meta_description, eyebrow, lead, related_links
         FROM cms_content_pages
         WHERE slug = :slug
         LIMIT 1'
    );
    $stmt->execute(['slug' => $slug]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$row) {
        return null;
    }

    $sectionStmt = $pdo->prepare(
        'SELECT heading, body
         FROM cms_content_page_sections
         WHERE page_slug = :slug
         ORDER BY sort_order ASC, id ASC'
    );
    $sectionStmt->execute(['slug' => $slug]);

    $sections = [];

    foreach ($sectionStmt->fetchAll(PDO::FETCH_ASSOC) as $section) {
        $sections[] = [
            'heading' => (string) ($section['heading'] ?? ''),
            'paragraphs' => cmsBodyToParagraphs((string) ($section['body'] ?? '')),
            'body' => (string) ($section['body'] ?? ''),
        ];
    }

    return cmsContentPageNormalize($row, $sections, cmsContentPageDecodeRelated($row['related_links'] ?? null));
}

function cmsContentPageSave(PDO $pdo, string $slug, array $page, array $sections, array $related): void
{
    cmsContentPagesEnsureTable($pdo);

    $relatedJson = json_encode(array_values($related), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($relatedJson === false) {
        $relatedJson = '[]';
    }

    $pdo->beginTransaction();

    try {
        $stmt = $pdo->prepare(
            'INSERT INTO cms_content_pages
                (slug, crumb, title, seo_title, meta_description, eyebrow, lead, related_links)
             VALUES
                (:slug, :crumb, :title, :seo_title, :meta_description, :eyebrow, :lead, :related_links)
             ON DUPLICATE KEY UPDATE
                crumb = VALUES(crumb),
                title = VALUES(title),
                seo_title = VALUES(seo_title),
                meta_description = VALUES(meta_description),
                eyebrow = VALUES(eyebrow),
                lead = VALUES(lead),
                related_links = VALUES(related_links)'
        );

        $stmt->execute([
            'slug' => $slug,
            'crumb' => (string) ($page['crumb'] ?? ''),
            'title' => (string) ($page['title'] ?? ''),
            'seo_title' => (string) ($page['seo_title'] ?? ''),
            'meta_description' => (string) ($page['meta_description'] ?? ''),
            'eyebrow' => (string) ($page['eyebrow'] ?? ''),
            'lead' => (string) ($page['lead'] ?? ''),
            'related_links' => $relatedJson,
        ]);

        $delete = $pdo->prepare('DELETE FROM cms_content_page_sections WHERE page_slug = :slug');
        $delete->execute(['slug' => $slug]);

        $insert = $pdo->prepare(
            'INSERT INTO cms_content_page_sections (page_slug, heading, body, sort_order)
             VALUES (:page_slug, :heading, :body, :sort_order)'
        );

        $order = 0;

        foreach ($sections as $section) {
            $heading = trim((string) ($section['heading'] ?? ''));
            $body = trim((string) ($section['body'] ?? ''));

            if ($heading === '' && $body === '') {
                continue;
            }

            $insert->execute([
                'page_slug' => $slug,
                'heading' => $heading,
                'body' => $body,
                'sort_order' => $order,
            ]);
            $order++;
        }

        $pdo->commit();
    } catch (PDOException $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        throw $exception;
    }
}

function cmsContentPagesSeed(PDO $pdo): void
{
    cmsContentPagesEnsureTable($pdo);

    if (!function_exists('storePageDocuments')) {
        return;
    }

    $defaults = storePageDocuments();
    $existing = [];

    try {
        $rows = $pdo->query('SELECT slug FROM cms_content_pages')->fetchAll(PDO::FETCH_COLUMN);
        $existing = is_array($rows) ? array_flip($rows) : [];
    } catch (PDOException $exception) {
        $existing = [];
    }

    foreach (cmsContentPageSlugs() as $slug) {
        if (isset($existing[$slug])) {
            continue;
        }

        $doc = $defaults[$slug] ?? null;

        if (!is_array($doc)) {
            continue;
        }

        $sections = [];

        foreach ($doc['sections'] ?? [] as $section) {
            $sections[] = [
                'heading' => (string) ($section['heading'] ?? ''),
                'body' => cmsParagraphsToBody(is_array($section['paragraphs'] ?? null) ? $section['paragraphs'] : []),
            ];
        }

        cmsContentPageSave(
            $pdo,
            $slug,
            [
                'crumb' => (string) ($doc['crumb'] ?? ''),
                'title' => (string) ($doc['title'] ?? ''),
                'seo_title' => (string) ($doc['seo_title'] ?? ''),
                'meta_description' => (string) ($doc['description'] ?? ''),
                'eyebrow' => (string) ($doc['eyebrow'] ?? ''),
                'lead' => (string) ($doc['lead'] ?? ''),
            ],
            $sections,
            is_array($doc['related'] ?? null) ? $doc['related'] : []
        );
    }

    cmsContentPagesMigrateLegacyAbout($pdo);
}

function cmsContentPagesMigrateLegacyAbout(PDO $pdo): void
{
    global $siteContent;

    if (!is_array($siteContent)) {
        $siteContent = [];
    }

    if (($siteContent['cms_pages_about_legacy_v1'] ?? '') === '1') {
        return;
    }

    $aboutTitle = trim((string) ($siteContent['about_title'] ?? ''));
    $aboutText = trim((string) ($siteContent['about_text'] ?? ''));

    $placeholders = function_exists('storeAboutPlaceholderValues')
        ? storeAboutPlaceholderValues()
        : ['', 'درباره ما', 'توضیحات و متن درباره ما'];

    $isPlaceholderTitle = function_exists('storeTextIsPlaceholder')
        ? storeTextIsPlaceholder($aboutTitle, $placeholders)
        : ($aboutTitle === '' || $aboutTitle === 'درباره ما');

    $isPlaceholderText = function_exists('storeTextIsPlaceholder')
        ? storeTextIsPlaceholder($aboutText, $placeholders)
        : ($aboutText === '');

    $fallbackBody = function_exists('storeAboutFallbackBody') ? storeAboutFallbackBody() : '';

    $page = cmsContentPageGet($pdo, 'about');

    if (is_array($page)) {
        $update = [
            'crumb' => $page['crumb'],
            'title' => $page['title'],
            'seo_title' => $page['seo_title'],
            'meta_description' => $page['description'],
            'eyebrow' => $page['eyebrow'],
            'lead' => $page['lead'],
        ];
        $changed = false;

        if (!$isPlaceholderTitle && $aboutTitle !== '' && $aboutTitle !== $page['title']) {
            $update['title'] = $aboutTitle;
            $update['crumb'] = $aboutTitle;
            $changed = true;
        }

        $sections = [];
        foreach ($page['sections'] as $section) {
            $sections[] = [
                'heading' => (string) ($section['heading'] ?? ''),
                'body' => isset($section['body'])
                    ? (string) $section['body']
                    : cmsParagraphsToBody($section['paragraphs'] ?? []),
            ];
        }

        if (
            !$isPlaceholderText
            && $aboutText !== ''
            && $aboutText !== $fallbackBody
            && $aboutText !== $page['lead']
        ) {
            array_unshift($sections, [
                'heading' => '',
                'body' => $aboutText,
            ]);
            $changed = true;
        }

        if ($changed) {
            cmsContentPageSave($pdo, 'about', $update, $sections, $page['related']);
        }
    }

    if (function_exists('storefrontUpsertContent')) {
        storefrontUpsertContent($pdo, ['cms_pages_about_legacy_v1' => '1']);
    }
}

function ensureCmsContentPages(PDO $pdo): void
{
    static $ran = false;

    if ($ran) {
        return;
    }

    $ran = true;
    cmsContentPagesSeed($pdo);
}
