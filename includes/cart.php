<?php

require_once __DIR__ . '/helpers.php';

if (!function_exists('cartRaw')) {
    function cartRaw(): array
    {
        if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
            $_SESSION['cart'] = [];
        }

        return $_SESSION['cart'];
    }
}

if (!function_exists('cartAdd')) {
    function cartAdd(int $productId, int $quantity): void
    {
        $cart = cartRaw();

        $current = (int) ($cart[$productId]['quantity'] ?? 0);
        $cart[$productId] = ['quantity' => max(1, $current + max(1, $quantity))];

        $_SESSION['cart'] = $cart;
    }
}

if (!function_exists('cartSetQuantity')) {
    function cartSetQuantity(int $productId, int $quantity): void
    {
        $cart = cartRaw();

        if ($quantity < 1) {
            cartRemove($productId);

            return;
        }

        if (array_key_exists($productId, $cart)) {
            $cart[$productId] = ['quantity' => $quantity];
        }

        $_SESSION['cart'] = $cart;
    }
}

if (!function_exists('cartRemove')) {
    function cartRemove(int $productId): void
    {
        $cart = cartRaw();
        unset($cart[$productId]);
        $_SESSION['cart'] = $cart;
    }
}

if (!function_exists('cartClear')) {
    function cartClear(): void
    {
        $_SESSION['cart'] = [];
    }
}

if (!function_exists('cartCount')) {
    function cartCount(): int
    {
        $count = 0;

        foreach (cartRaw() as $item) {
            $count += (int) (is_array($item) ? ($item['quantity'] ?? 1) : $item);
        }

        return $count;
    }
}

if (!function_exists('cartItems')) {
    function cartItems(PDO $pdo): array
    {
        $cart = cartRaw();

        if (!$cart) {
            return [];
        }

        $ids = array_map('intval', array_keys($cart));

        $placeholders = implode(',', array_fill(0, count($ids), '?'));

        try {
            $stmt = $pdo->prepare(
                "SELECT p.id, p.name, p.slug, p.price, p.discount_price,
                        p.stock, p.image, p.status,
                        c.name AS category_name
                 FROM products p
                 LEFT JOIN categories c ON c.id = p.category_id
                 WHERE p.id IN ($placeholders)"
            );

            $stmt->execute($ids);
            $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $exception) {
            return [];
        }

        $items = [];

        foreach ($products as $product) {
            if ((int) $product['status'] !== 1) {
                cartRemove((int) $product['id']);
                continue;
            }

            $requested = max(1, (int) ($cart[(int) $product['id']]['quantity'] ?? 1));
            $stock = (int) $product['stock'];
            $quantity = min($requested, max(0, $stock));

            if ($quantity < $requested) {
                $_SESSION['cart'][(int) $product['id']] = ['quantity' => $quantity];
            }

            if ($quantity < 1) {
                cartRemove((int) $product['id']);
                continue;
            }

            $product['cart_quantity'] = $quantity;
            $items[] = $product;
        }

        return $items;
    }
}

if (!function_exists('cartTotals')) {
    function cartTotals(array $items): array
    {
        $subtotal = 0.0;
        $discountSavings = 0.0;

        foreach ($items as $item) {
            $final = productFinalPrice($item);
            $subtotal += $final * (int) $item['cart_quantity'];

            if (productHasDiscount($item)) {
                $discountSavings += ((float) $item['price'] - $final) * (int) $item['cart_quantity'];
            }
        }

        return [
            'subtotal' => $subtotal,
            'discount_savings' => $discountSavings,
            'total' => $subtotal,
            'items_count' => array_sum(array_map(
                static fn (array $item): int => (int) $item['cart_quantity'],
                $items
            )),
        ];
    }
}
