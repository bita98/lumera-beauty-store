<?php

require_once __DIR__ . '/../config/database.php';

if (!isset($siteContent) || !is_array($siteContent)) {
    $siteContent = [];

    try {
        $stmt = $pdo->query(
            'SELECT content_key, content_value FROM site_homepage_content'
        );

        $siteContent = $stmt->fetchAll(PDO::FETCH_KEY_PAIR) ?: [];
    } catch (PDOException $exception) {
        $siteContent = [];
    }
}

if (!function_exists('siteContentRaw')) {
    function siteContentRaw(string $key, string $default = ''): string
    {
        global $siteContent;

        $value = $siteContent[$key] ?? null;

        if ($value === null || trim((string) $value) === '') {
            return $default;
        }

        return (string) $value;
    }
}

if (!function_exists('siteText')) {
    function siteText(string $key): string
    {
        return htmlspecialchars(siteContentRaw($key), ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('siteUrl')) {
    function siteUrl(string $key): string
    {
        return htmlspecialchars(trim(siteContentRaw($key)), ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('siteSectionEnabled')) {
    function siteSectionEnabled(string $key): bool
    {
        global $siteContent;

        if (!array_key_exists($key, $siteContent)) {
            return true;
        }

        $value = trim((string) $siteContent[$key]);

        return $value !== '0' && strtolower($value) !== 'off';
    }
}

if (!function_exists('siteAnnouncementEnabled')) {
    function siteAnnouncementEnabled(): bool
    {
        global $siteContent;

        $text = trim(siteContentRaw('announcement_text'));

        if ($text === '' || !array_key_exists('announcement_enabled', $siteContent)) {
            return false;
        }

        return siteSectionEnabled('announcement_enabled');
    }
}

if (!function_exists('siteContentList')) {
    function siteContentList(string $key): array
    {
        $raw = siteContentRaw($key);

        if ($raw === '') {
            return [];
        }

        $decoded = json_decode($raw, true);

        return is_array($decoded) ? $decoded : [];
    }
}

if (!function_exists('siteFooterSocialItems')) {
    function siteFooterSocialItems(): array
    {
        global $siteContent;

        if (is_array($siteContent) && array_key_exists('footer_social_items', $siteContent)) {
            $items = [];

            foreach (siteContentList('footer_social_items') as $row) {
                if (!is_array($row)) {
                    continue;
                }

                $label = trim((string) ($row['label'] ?? ''));
                $url = trim((string) ($row['url'] ?? ''));

                if ($label !== '' && $url !== '' && (!function_exists('storefrontUrlLooksUnusable') || !storefrontUrlLooksUnusable($url))) {
                    $items[] = ['label' => $label, 'url' => $url];
                }
            }

            return $items;
        }

        $legacy = [
            'اینستاگرام' => 'social_instagram',
            'تلگرام' => 'social_telegram',
            'واتساپ' => 'social_whatsapp',
        ];
        $items = [];

        foreach ($legacy as $label => $key) {
            $url = trim(siteContentRaw($key));

            if ($url !== '' && (!function_exists('storefrontUrlLooksUnusable') || !storefrontUrlLooksUnusable($url))) {
                $items[] = ['label' => $label, 'url' => $url];
            }
        }

        return $items;
    }
}

if (!function_exists('siteFooterLinkItems')) {
    function siteFooterLinkItems(): array
    {
        global $siteContent;

        if (is_array($siteContent) && array_key_exists('footer_link_items', $siteContent)) {
            $items = [];

            foreach (siteContentList('footer_link_items') as $row) {
                if (!is_array($row)) {
                    continue;
                }

                $text = trim((string) ($row['text'] ?? ''));
                $url = trim((string) ($row['url'] ?? ''));

                if ($text !== '' && $url !== '') {
                    $items[] = ['text' => $text, 'url' => $url];
                }
            }

            return $items;
        }

        $items = [];

        for ($i = 1; $i <= 20; $i++) {
            $text = trim(siteContentRaw('footer_link_' . $i . '_text'));
            $url = trim(siteContentRaw('footer_link_' . $i . '_url'));

            if ($text !== '' && $url !== '') {
                $items[] = ['text' => $text, 'url' => $url];
            }
        }

        return $items;
    }
}

require_once __DIR__ . '/header-menu.php';
require_once __DIR__ . '/store-pages.php';
require_once __DIR__ . '/cms-content-pages.php';

if (isset($pdo) && $pdo instanceof PDO) {
    ensureStorefrontInformationArchitecture($pdo);
    ensureCmsContentPages($pdo);
}

if (!function_exists('siteHeaderNavTree')) {
    function siteHeaderNavTree(): array
    {
        global $pdo;

        return headerMenuStorefrontTree($pdo);
    }
}
