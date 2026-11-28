<?php

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/site-content.php';

$doc = storePageDocument('privacy');
$pageTitle = $doc['seo_title'];
$pageDescription = $doc['description'];
$pageCanonical = '/shop-project/privacy.php';

require __DIR__ . '/includes/header.php';
storePageRender($doc);
require __DIR__ . '/includes/footer.php';
