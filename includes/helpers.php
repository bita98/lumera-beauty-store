
<?php

if (!function_exists('e')) {
    function e($value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('productImage')) {
    function productImage(?string $image): string
    {
        $image = trim((string) $image);

        if ($image === '') {
            return '';
        }

        if (preg_match('~^https?://~i', $image)) {
            return $image;
        }

        if (str_starts_with($image, '/')) {
            return $image;
        }

        if (str_starts_with($image, 'assets/')) {
            return '/shop-project/' . $image;
        }

        if (str_starts_with($image, 'uploads/')) {
            return '/shop-project/' . $image;
        }

        return '/shop-project/uploads/products/' . rawurlencode(basename($image));
    }
}

if (!function_exists('categoryImageUrl')) {
    function categoryImageUrl(?string $filename): string
    {
        $filename = trim((string) $filename);

        if ($filename === '') {
            return '';
        }

        if (preg_match('~^https?://~i', $filename)) {
            return $filename;
        }

        if (str_starts_with($filename, '/')) {
            return $filename;
        }

        if (str_starts_with($filename, 'uploads/') || str_starts_with($filename, 'assets/')) {
            return '/shop-project/' . $filename;
        }

        return '/shop-project/uploads/categories/' . rawurlencode(basename($filename));
    }
}

if (!function_exists('formatPrice')) {
    function formatPrice($price): string
    {
        return number_format((float) $price, 0, '.', ',');
    }
}

if (!function_exists('productHasDiscount')) {
    function productHasDiscount(array $product): bool
    {
        $price = (float) ($product['price'] ?? 0);
        $discountPrice = (float) ($product['discount_price'] ?? 0);

        return $price > 0
            && $discountPrice > 0
            && $discountPrice < $price;
    }
}

if (!function_exists('productFinalPrice')) {
    function productFinalPrice(array $product): float
    {
        $price = (float) ($product['price'] ?? 0);

        if (productHasDiscount($product)) {
            return (float) $product['discount_price'];
        }

        return $price;
    }
}

if (!function_exists('productDiscountPercent')) {
    function productDiscountPercent(array $product): int
    {
        if (!productHasDiscount($product)) {
            return 0;
        }

        $price = (float) $product['price'];

        return (int) round((($price - (float) $product['discount_price']) / $price) * 100);
    }
}

if (!function_exists('productInStock')) {
    function productInStock(array $product): bool
    {
        return (int) ($product['stock'] ?? 0) > 0;
    }
}

if (!function_exists('productHasSeoSlug')) {
    function productHasSeoSlug(?string $slug): bool
    {
        $slug = trim((string) $slug);

        if ($slug === '') {
            return false;
        }

        return !preg_match('/^product-[a-f0-9]{16}$/i', $slug);
    }
}

if (!function_exists('productPublicUrl')) {
    function productPublicUrl(array $product): string
    {
        $id = (int) ($product['id'] ?? 0);
        $slug = (string) ($product['slug'] ?? '');

        if ($id < 1) {
            return '/shop-project/products.php';
        }

        if (productHasSeoSlug($slug)) {
            return '/shop-project/product.php?slug=' . rawurlencode($slug);
        }

        return '/shop-project/product.php?id=' . $id;
    }
}

require_once __DIR__ . '/datetime.php';
require_once __DIR__ . '/customer-ui.php';
