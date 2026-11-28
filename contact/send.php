<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/contact-messages.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrfVerify($_POST['csrf_token'] ?? null)) {
    header('Location: /shop-project/contact.php?sent=0');
    exit;
}

$name = trim((string) ($_POST['name'] ?? ''));
$email = trim((string) ($_POST['email'] ?? ''));
$subject = trim((string) ($_POST['subject'] ?? ''));
$message = trim((string) ($_POST['message'] ?? ''));

$valid = $name !== '' && mb_strlen($name) <= 150
    && filter_var($email, FILTER_VALIDATE_EMAIL) && strlen($email) <= 255
    && $message !== '' && mb_strlen($message) <= 2000
    && mb_strlen($subject) <= 200;

if (!$valid) {
    header('Location: /shop-project/contact.php?sent=0');
    exit;
}

try {
    ensureContactMessagesTable($pdo);

    $statement = $pdo->prepare(
        'INSERT INTO contact_messages (name, email, subject, message)
         VALUES (:name, :email, :subject, :message)'
    );

    $statement->execute([
        'name' => $name,
        'email' => $email,
        'subject' => $subject !== '' ? $subject : null,
        'message' => $message,
    ]);
} catch (PDOException $exception) {
    header('Location: /shop-project/contact.php?sent=0');
    exit;
}

header('Location: /shop-project/contact.php?sent=1');
exit;
