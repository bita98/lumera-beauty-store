<?php

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/seo.php';

header('Content-Type: application/xml; charset=UTF-8');

$urls = [
    '/shop-project/',
    '/shop-project/products.php',
    '/shop-project/categories.php',
    '/shop-project/offers.php',
    '/shop-project/about.php',
    '/shop-project/contact.php',
    '/shop-project/guide.php',
    '/shop-project/shipping.php',
    '/shop-project/terms.php',
    '/shop-project/privacy.php',
];

try {
    $categories = $pdo->query(
        'SELECT id FROM categories WHERE status = 1 ORDER BY id ASC'
    )->fetchAll(PDO::FETCH_ASSOC) ?: [];

    foreach ($categories as $category) {
        $urls[] = '/shop-project/products.php?category=' . (int) $category['id'];
    }

    $products = $pdo->query(
        'SELECT id, slug FROM products WHERE status = 1 ORDER BY id DESC'
    )->fetchAll(PDO::FETCH_ASSOC) ?: [];

    foreach ($products as $product) {
        $urls[] = productPublicUrl($product);
    }
} catch (PDOException $exception) {
    error_log('sitemap.php: ' . $exception->getMessage());
}

$urls = array_values(array_unique($urls));

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

foreach ($urls as $path) {
    echo '  <url><loc>' . htmlspecialchars(storefrontAbsoluteUrl($path), ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</loc></url>' . "\n";
}

echo '</urlset>';
