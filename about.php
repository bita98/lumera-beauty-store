<?php

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/site-content.php';

$doc = storePageDocument('about');
$pageTitle = $doc['seo_title'] !== '' ? $doc['seo_title'] : $doc['title'];
$pageDescription = $doc['description'];
$pageCanonical = '/shop-project/about.php';

require __DIR__ . '/includes/header.php';
storePageRender($doc);
require __DIR__ . '/includes/footer.php';
