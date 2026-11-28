<?php

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/site-content.php';

$doc = storePageDocument('shipping');
$pageTitle = $doc['seo_title'];
$pageDescription = $doc['description'];
$pageCanonical = '/shop-project/shipping.php';

require __DIR__ . '/includes/header.php';
storePageRender($doc);
require __DIR__ . '/includes/footer.php';
