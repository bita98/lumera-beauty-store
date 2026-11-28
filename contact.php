<?php

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/site-content.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/csrf.php';

$doc = storePageDocument('contact');
$pageTitle = $doc['seo_title'];
$pageDescription = $doc['description'];
$pageCanonical = '/shop-project/contact.php';

$sent = isset($_GET['sent']) && $_GET['sent'] === '1';
$invalid = isset($_GET['sent']) && $_GET['sent'] === '0';

$contactPhone = trim(siteContentRaw('contact_phone'));
$contactEmail = trim(siteContentRaw('contact_email'));
$contactAddress = trim(siteContentRaw('contact_address'));
$hasContactDetails = $contactPhone !== '' || $contactEmail !== '' || $contactAddress !== '';

require __DIR__ . '/includes/header.php';
?>

<main class="content-page">
    <div class="content-page__wrap">
        <nav class="content-page__breadcrumb" aria-label="مسیر صفحه">
            <a href="/shop-project/" class="content-page__breadcrumb-link">خانه</a>
            <span class="content-page__breadcrumb-sep" aria-hidden="true">/</span>
            <span class="content-page__breadcrumb-current"><?= e($doc['crumb']) ?></span>
        </nav>

        <header class="content-page__intro">
            <p class="content-page__eyebrow"><?= e($doc['eyebrow']) ?></p>
            <h1 class="content-page__title"><?= e($doc['title']) ?></h1>
            <p class="content-page__lead"><?= e($doc['lead']) ?></p>
        </header>

        <div class="content-page__split">
            <article class="content-page__card">
                <?php foreach ($doc['sections'] as $section): ?>
                    <section class="content-page__section">
                        <?php if (!empty($section['heading'])): ?>
                            <h2 class="content-page__heading"><?= e($section['heading']) ?></h2>
                        <?php endif; ?>
                        <?php foreach ($section['paragraphs'] as $paragraph): ?>
                            <p><?= e($paragraph) ?></p>
                        <?php endforeach; ?>
                    </section>
                <?php endforeach; ?>

                <?php if ($hasContactDetails): ?>
                    <section class="content-page__section">
                        <h2 class="content-page__heading">راه‌های ارتباطی فروشگاه</h2>
                        <ul class="content-page__facts">
                            <?php if ($contactPhone !== ''): ?>
                                <li>
                                    <span>تلفن</span>
                                    <a href="tel:<?= e(preg_replace('/\s+/', '', $contactPhone)) ?>"><?= e($contactPhone) ?></a>
                                </li>
                            <?php endif; ?>
                            <?php if ($contactEmail !== ''): ?>
                                <li>
                                    <span>ایمیل</span>
                                    <a href="mailto:<?= e($contactEmail) ?>" dir="ltr"><?= e($contactEmail) ?></a>
                                </li>
                            <?php endif; ?>
                            <?php if ($contactAddress !== ''): ?>
                                <li>
                                    <span>نشانی</span>
                                    <span><?= nl2br(e($contactAddress)) ?></span>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </section>
                <?php endif; ?>
            </article>

            <div class="content-page__card">
                <h2 class="content-page__heading">ارسال پیام</h2>

                <?php if ($sent): ?>
                    <div class="content-page__notice content-page__notice--ok">
                        پیام شما ثبت شد. اگر ایمیل را درست وارد کرده باشید، پاسخ از همان مسیر ارسال می‌شود.
                    </div>
                <?php elseif ($invalid): ?>
                    <div class="content-page__notice content-page__notice--err">
                        ارسال انجام نشد. نام، ایمیل معتبر و متن پیام را کامل کنید و دوباره تلاش کنید.
                    </div>
                <?php endif; ?>

                <form method="POST" action="/shop-project/contact/send.php" class="content-page__form">
                    <?= csrfField() ?>

                    <div class="content-page__form-grid">
                        <div>
                            <label for="name">نام *</label>
                            <input id="name" name="name" type="text" required maxlength="150">
                        </div>
                        <div>
                            <label for="email">ایمیل *</label>
                            <input id="email" name="email" type="email" required maxlength="255" dir="ltr">
                        </div>
                    </div>

                    <div>
                        <label for="subject">موضوع</label>
                        <input id="subject" name="subject" type="text" maxlength="200" placeholder="مثلاً پیگیری سفارش یا پرسش درباره محصول">
                    </div>

                    <div>
                        <label for="message">پیام *</label>
                        <textarea id="message" name="message" rows="6" required maxlength="2000"></textarea>
                    </div>

                    <button type="submit" class="button button--primary">ارسال پیام</button>
                </form>
            </div>
        </div>

        <?php if (!empty($doc['related'])): ?>
            <nav class="content-page__related" aria-label="صفحه‌های مرتبط">
                <?php foreach ($doc['related'] as $item): ?>
                    <a class="content-page__related-link" href="<?= e($item['url']) ?>"><?= e($item['label']) ?></a>
                <?php endforeach; ?>
            </nav>
        <?php endif; ?>
    </div>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
