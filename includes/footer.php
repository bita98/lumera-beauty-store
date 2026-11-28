<?php

require_once __DIR__ . '/site-content.php';

if (!function_exists('e')) {
    function e($value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
    }
}

$contactPhone = siteContentRaw('contact_phone');
$contactEmail = siteContentRaw('contact_email');
$contactAddress = siteContentRaw('contact_address');
$socialItems = siteFooterSocialItems();
$extraFooterLinks = siteFooterLinkItems();
$footerLinksTitle = siteText('footer_links_title') !== '' ? siteText('footer_links_title') : 'راهنمای فروشگاه';
$footerContactTitle = siteText('footer_contact_title') !== '' ? siteText('footer_contact_title') : 'ارتباط با ما';
$brandName = siteText('brand_name');
$footerLogoUrl = siteUrl('footer_logo_url');
$footerDescription = siteText('footer_description');
$footerCopyright = siteText('footer_copyright');
$footerBottomNote = siteText('footer_bottom_note');
$hasSocial = $socialItems !== [];
$showIntro = $footerLogoUrl !== '' || $brandName !== '' || $footerDescription !== '' || $hasSocial;
$showLinks = $extraFooterLinks !== [];
$hasContact = $contactPhone !== '' || $contactEmail !== '' || $contactAddress !== '';
$showContact = $hasContact;
$showBottom = $footerCopyright !== '' || $footerBottomNote !== '';
$showFooter = $showIntro || $showLinks || $showContact || $showBottom;
?>

<?php if ($showFooter): ?>
<footer class="store-footer mt-20 border-t border-slate-200 bg-slate-50">
    <?php if ($showIntro || $showLinks || $showContact): ?>
    <div class="mx-auto grid max-w-7xl gap-10 px-4 py-12 sm:grid-cols-2 lg:grid-cols-3">

        <?php if ($showIntro): ?>
        <div>
            <?php if ($footerLogoUrl !== ''): ?>
                <a href="/shop-project/" class="inline-flex">
                    <img src="<?= $footerLogoUrl ?>" alt="<?= $brandName !== '' ? $brandName : 'لوگوی فوتر' ?>" class="mb-4 h-12 max-w-[180px] object-contain">
                </a>
            <?php endif; ?>

            <?php if ($brandName !== ''): ?>
                <a href="/shop-project/" class="store-footer__brand text-lg font-black">
                    <?= $brandName ?>
                </a>
            <?php endif; ?>

            <?php if ($footerDescription !== ''): ?>
                <p class="store-footer__text mt-4 text-sm leading-7">
                    <?= nl2br($footerDescription) ?>
                </p>
            <?php endif; ?>

            <?php if ($hasSocial): ?>
                <div class="mt-5 flex flex-wrap gap-3 text-sm font-semibold">
                    <?php foreach ($socialItems as $social): ?>
                        <a href="<?= e($social['url']) ?>" target="_blank" rel="noopener noreferrer" class="store-footer__link"><?= e($social['label']) ?></a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <?php if ($showLinks): ?>
        <div>
            <h2 class="store-footer__heading"><?= $footerLinksTitle ?></h2>
            <ul class="space-y-3 text-sm">
                <?php foreach ($extraFooterLinks as $link): ?>
                    <li><a href="<?= e($link['url']) ?>" class="store-footer__link"><?= e($link['text']) ?></a></li>
                <?php endforeach; ?>
            </ul>
        </div>
        <?php endif; ?>

        <?php if ($showContact): ?>
        <div>
            <h2 class="store-footer__heading"><?= $footerContactTitle ?></h2>
            <div class="store-footer__text space-y-2 text-sm leading-7">
                <?php if ($contactPhone !== ''): ?>
                    <p><?= e($contactPhone) ?></p>
                <?php endif; ?>
                <?php if ($contactEmail !== ''): ?>
                    <p><?= e($contactEmail) ?></p>
                <?php endif; ?>
                <?php if ($contactAddress !== ''): ?>
                    <p><?= nl2br(e($contactAddress)) ?></p>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

    </div>
    <?php endif; ?>

    <?php if ($showBottom): ?>
    <div class="store-footer__bottom border-t">
        <div class="mx-auto flex max-w-7xl flex-col gap-2 px-4 py-5 text-sm sm:flex-row sm:items-center sm:justify-between">
            <?php if ($footerCopyright !== ''): ?>
                <span><?= $footerCopyright ?></span>
            <?php endif; ?>
            <?php if ($footerBottomNote !== ''): ?>
                <span><?= $footerBottomNote ?></span>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>
</footer>
<?php endif; ?>

<script src="/shop-project/assets/js/product-rail.js?v=20260320" defer></script>
<script src="/shop-project/assets/js/category-rail.js?v=1" defer></script>
</body>
</html>
