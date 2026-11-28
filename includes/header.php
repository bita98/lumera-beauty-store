<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/site-content.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/seo.php';

if (!function_exists('e')) {
    function e($value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
    }
}

$pageTitle = $pageTitle ?? siteText('brand_name');
$pageDescription = trim((string) ($pageDescription ?? ''));
$pageRobots = trim((string) ($pageRobots ?? ''));
$pageOgType = trim((string) ($pageOgType ?? 'website'));
$pageOgImage = trim((string) ($pageOgImage ?? ''));
$pageCanonical = trim((string) ($pageCanonical ?? ''));

if ($pageCanonical === '') {
    $pageCanonical = storefrontDefaultCanonicalPath();
}

if ($pageOgImage === '') {
    $pageOgImage = trim((string) (siteContentRaw('brand_logo_url') ?? ''));
}

$canonicalHref = storefrontAbsoluteUrl($pageCanonical);
$ogImageHref = $pageOgImage !== '' ? storefrontAbsoluteUrl($pageOgImage) : '';
$ogSiteName = trim(siteContentRaw('brand_name')) ?: 'LUMÉRA';

if ($pageRobots !== '') {
    storefrontSendRobotsHeader($pageRobots);
}

$isLoggedIn = isset($_SESSION['user_id']);
$cartCount = 0;

if (isset($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $item) {
        $cartCount += (int) (is_array($item) ? ($item['quantity'] ?? 1) : $item);
    }
}

$homeUrl = '/shop-project/';
$productsUrl = '/shop-project/products.php';

$loginUrl = '/shop-project/auth/login.php';
$registerUrl = '/shop-project/auth/register.php';
$accountUrl = '/shop-project/account/index.php';
$cartUrl = '/shop-project/cart.php';

$searchQuery = trim((string) ($_GET['q'] ?? ''));

$announcementText = siteContentRaw('announcement_text');
$announcementUrl = siteContentRaw('announcement_url');
$brandName = siteText('brand_name');
$brandTagline = siteText('brand_tagline');
$headerNavItems = siteHeaderNavTree();
$searchPlaceholder = 'جستجو...';
$searchAria = 'جستجو';
$loginText = 'ورود';
$registerText = 'ثبت‌نام';
$accountText = 'حساب کاربری';
$logoutText = 'خروج';
$logoutUrl = '/shop-project/auth/logout.php';
$cartAria = 'سبد خرید';

$brandLogoUrl = siteUrl('brand_logo_url');
$brandLogoLink = $homeUrl;
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <?php if ($pageDescription !== ''): ?>
        <meta name="description" content="<?= e($pageDescription) ?>">
    <?php endif; ?>
    <?php if ($pageRobots !== ''): ?>
        <meta name="robots" content="<?= e($pageRobots) ?>">
    <?php endif; ?>
    <link rel="canonical" href="<?= e($canonicalHref) ?>">
    <meta property="og:locale" content="fa_IR">
    <meta property="og:type" content="<?= e($pageOgType !== '' ? $pageOgType : 'website') ?>">
    <meta property="og:site_name" content="<?= e($ogSiteName) ?>">
    <meta property="og:title" content="<?= e($pageTitle) ?>">
    <?php if ($pageDescription !== ''): ?>
        <meta property="og:description" content="<?= e($pageDescription) ?>">
    <?php endif; ?>
    <meta property="og:url" content="<?= e($canonicalHref) ?>">
    <?php if ($ogImageHref !== ''): ?>
        <meta property="og:image" content="<?= e($ogImageHref) ?>">
    <?php endif; ?>
    <link rel="stylesheet" href="/shop-project/assets/css/lumera-theme.css?v=1">
    <link rel="stylesheet" href="/shop-project/assets/css/output.css?v=20260321">
    <link rel="stylesheet" href="/shop-project/assets/css/store.css?v=20260321g">
    <link rel="stylesheet" href="/shop-project/assets/css/customer-info.css?v=6">
    <link rel="stylesheet" href="/shop-project/assets/css/header-nav.css?v=20260321b">
</head>
<body class="min-h-screen bg-white text-slate-800">

<?php if (siteAnnouncementEnabled()): ?>
    <div class="bg-slate-900 px-4 py-2 text-center text-sm text-white">
        <?php if ($announcementUrl !== ''): ?>
            <a href="<?= e($announcementUrl) ?>" class="hover:underline"><?= e($announcementText) ?></a>
        <?php else: ?>
            <?= e($announcementText) ?>
        <?php endif; ?>
    </div>
<?php endif; ?>

<header class="sticky top-0 z-40 border-b border-slate-200 bg-white">
    <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-4">
        <a href="<?= e($brandLogoLink) ?>" class="flex min-w-0 items-center gap-3">
            <?php if ($brandLogoUrl !== ''): ?>
                <img src="<?= e($brandLogoUrl) ?>" alt="<?= e($brandName ?: 'لوگوی فروشگاه') ?>" class="h-11 w-11 shrink-0 rounded-xl object-contain">
            <?php else: ?>
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-slate-900 text-white">
                    <svg viewBox="0 0 24 24" fill="none" class="h-6 w-6" stroke="currentColor" stroke-width="1.8">
                        <path d="M3 7h18l-2 13H5L3 7Z" stroke-linejoin="round"/>
                        <path d="M8 9V6a4 4 0 0 1 8 0v3" stroke-linecap="round"/>
                    </svg>
                </span>
            <?php endif; ?>

            <?php if ($brandName !== '' || $brandTagline !== ''): ?>
            <span class="min-w-0">
                <?php if ($brandName !== ''): ?>
                    <span class="block truncate text-lg font-black"><?= $brandName ?></span>
                <?php endif; ?>
                <?php if ($brandTagline !== ''): ?>
                    <span class="block truncate text-xs text-slate-500"><?= $brandTagline ?></span>
                <?php endif; ?>
            </span>
            <?php endif; ?>
        </a>

        <form action="<?= e($productsUrl) ?>" method="GET" class="hidden max-w-md flex-1 md:flex">
            <label for="store-search" class="sr-only"><?= $searchAria ?></label>
            <input id="store-search" type="search" name="q" value="<?= e($searchQuery) ?>" placeholder="<?= e($searchPlaceholder) ?>" class="w-full rounded-r-xl border border-l-0 border-slate-200 px-4 py-3 outline-none focus:border-slate-400">
            <button type="submit" class="rounded-l-xl bg-slate-900 px-5 py-3 text-white" aria-label="<?= $searchAria ?>">
                <svg viewBox="0 0 24 24" fill="none" class="h-5 w-5" stroke="currentColor" stroke-width="1.8">
                    <circle cx="11" cy="11" r="7"/>
                    <path d="m16 16 4 4" stroke-linecap="round"/>
                </svg>
            </button>
        </form>

        <div class="flex shrink-0 items-center gap-3">
            <?php if ($isLoggedIn): ?>
                <a href="<?= e($accountUrl) ?>" class="hidden text-sm font-semibold sm:inline"><?= $accountText ?></a>
            <?php else: ?>
                <a href="<?= e($loginUrl) ?>" class="hidden text-sm font-semibold sm:inline"><?= $loginText ?></a>
                <a href="<?= e($registerUrl) ?>" class="hidden text-sm font-semibold text-slate-500 sm:inline"><?= $registerText ?></a>
            <?php endif; ?>

            <a href="<?= e($cartUrl) ?>" class="relative flex h-11 w-11 items-center justify-center rounded-xl border border-slate-200" aria-label="<?= $cartAria ?>">
                <svg viewBox="0 0 24 24" fill="none" class="h-5 w-5" stroke="currentColor" stroke-width="1.8">
                    <path d="M3 4h2l2.2 11.2a2 2 0 0 0 2 1.6h8.5a2 2 0 0 0 2-1.6L21 8H6" stroke-linecap="round" stroke-linejoin="round"/>
                    <circle cx="10" cy="20" r="1"/>
                    <circle cx="18" cy="20" r="1"/>
                </svg>
                <?php if ($cartCount > 0): ?>
                    <span class="absolute -right-1 -top-1 flex h-5 min-w-5 items-center justify-center rounded-full bg-slate-900 px-1 text-xs text-white"><?= $cartCount ?></span>
                <?php endif; ?>
            </a>
        </div>
    </div>

    <form action="<?= e($productsUrl) ?>" method="GET" class="header-search-mobile px-4 pb-3 md:hidden">
        <label for="store-search-mobile" class="sr-only"><?= $searchAria ?></label>
        <div class="flex">
            <input id="store-search-mobile" type="search" name="q" value="<?= e($searchQuery) ?>" placeholder="<?= e($searchPlaceholder) ?>" class="w-full rounded-r-xl border border-l-0 border-slate-200 px-4 py-2.5 text-sm outline-none focus:border-slate-400">
            <button type="submit" class="rounded-l-xl bg-slate-900 px-4 py-2.5 text-white" aria-label="<?= $searchAria ?>">
                <svg viewBox="0 0 24 24" fill="none" class="h-5 w-5" stroke="currentColor" stroke-width="1.8">
                    <circle cx="11" cy="11" r="7"/>
                    <path d="m16 16 4 4" stroke-linecap="round"/>
                </svg>
            </button>
        </div>
    </form>

    <nav class="header-nav" data-header-nav>
        <div class="header-nav__bar">
            <button type="button" class="header-nav__mobile-toggle" data-header-nav-open aria-expanded="false">
                <span>منو</span>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5">
                    <path d="M4 7h16M4 12h16M4 17h16" stroke-linecap="round"/>
                </svg>
            </button>
            <?php headerMenuRenderStorefront($headerNavItems); ?>
            <ul class="header-nav__list header-nav__account">
                <?php if ($isLoggedIn): ?>
                    <li class="header-nav__item">
                        <div class="header-nav__row">
                            <a href="<?= e($accountUrl) ?>" class="header-nav__link"><?= $accountText ?></a>
                        </div>
                    </li>
                    <li class="header-nav__item">
                        <form method="POST" action="<?= e($logoutUrl) ?>" class="header-nav__row">
                            <?= csrfField() ?>
                            <button type="submit" class="header-nav__link header-nav__link--button"><?= $logoutText ?></button>
                        </form>
                    </li>
                <?php else: ?>
                    <li class="header-nav__item">
                        <div class="header-nav__row">
                            <a href="<?= e($loginUrl) ?>" class="header-nav__link"><?= $loginText ?></a>
                        </div>
                    </li>
                    <li class="header-nav__item">
                        <div class="header-nav__row">
                            <a href="<?= e($registerUrl) ?>" class="header-nav__link"><?= $registerText ?></a>
                        </div>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </nav>
    <script src="/shop-project/assets/js/header-nav.js" defer></script>
</header>
