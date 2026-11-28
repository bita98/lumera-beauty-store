
<?php

if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_strict_mode', '1');

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/shop-project/',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();
}

function storefrontNormalizeRole(?string $role): string
{
    $role = strtolower(trim((string) $role));

    if ($role === 'admin') {
        return 'admin';
    }

    if ($role === 'customer' || $role === 'user' || $role === '') {
        return 'customer';
    }

    return $role;
}

function storefrontIsAdminRole(?string $role): bool
{
    return storefrontNormalizeRole($role) === 'admin';
}

function storefrontIsCustomerRole(?string $role): bool
{
    return storefrontNormalizeRole($role) === 'customer';
}

function ensureStorefrontUserRoles(PDO $pdo): void
{
    static $done = false;

    if ($done) {
        return;
    }

    $done = true;

    try {
        $pdo->exec(
            "UPDATE users
             SET role = 'customer'
             WHERE role IS NULL
                OR role = ''
                OR LOWER(role) = 'user'"
        );
    } catch (PDOException $exception) {
        // Role column may already be constrained; login still normalizes the session.
    }
}

function isLoggedIn(): bool
{
    if (!isset($_SESSION['user_id'], $_SESSION['user_role'])) {
        return false;
    }

    $role = storefrontNormalizeRole((string) $_SESSION['user_role']);
    $_SESSION['user_role'] = $role;

    return in_array($role, ['admin', 'customer'], true);
}

function requireLogin(): void
{
    if (!isLoggedIn()) {
        header('Location: /shop-project/auth/login.php');
        exit;
    }

    if (!headers_sent()) {
        header('X-Robots-Tag: noindex, nofollow', false);
    }
}

function requireAdmin(): void
{
    requireLogin();

    if (!storefrontIsAdminRole((string) ($_SESSION['user_role'] ?? ''))) {
        http_response_code(403);
        exit('شما اجازه دسترسی به این بخش را ندارید.');
    }
}

function requireUser(): void
{
    requireLogin();

    if (!storefrontIsCustomerRole((string) ($_SESSION['user_role'] ?? ''))) {
        http_response_code(403);
        exit('شما اجازه دسترسی به این بخش را ندارید.');
    }
}
