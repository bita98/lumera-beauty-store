<?php

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';

requireAdmin();

if (!headers_sent()) {
    header('X-Robots-Tag: noindex, nofollow', false);
}

$stmt = $pdo->prepare(
    'SELECT id, role, status FROM users WHERE id = :id LIMIT 1'
);

$stmt->execute(['id' => $_SESSION['user_id']]);
$currentUser = $stmt->fetch(PDO::FETCH_ASSOC);

if (
    !$currentUser ||
    (int) $currentUser['status'] !== 1 ||
    $currentUser['role'] !== 'admin'
) {
    $_SESSION = [];
    session_destroy();

    header('Location: /shop-project/auth/login.php');
    exit;
}

require_once __DIR__ . '/table-helpers.php';
