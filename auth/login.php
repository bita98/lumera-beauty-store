<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

if (!headers_sent()) {
    header('X-Robots-Tag: noindex, nofollow', false);
}

if (isLoggedIn()) {
    header('Location: ' . (
        ($_SESSION['user_role'] ?? '') === 'admin'
            ? '/shop-project/admin/'
            : '/shop-project/'
    ));
    exit;
}

$errors = [];
$email = '';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $token = $_POST['csrf_token'] ?? '';

    if (
        !is_string($token) ||
        !hash_equals($_SESSION['csrf_token'], $token)
    ) {
        $errors[] = 'صفحه را دوباره بارگذاری کنید.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || !is_string($password)) {
        $errors[] = 'ایمیل یا رمز عبور اشتباه است.';
    } else {
        try {
            $stmt = $pdo->prepare(
                'SELECT id, first_name, last_name, email, password, role, status
                 FROM users
                 WHERE LOWER(TRIM(email)) = :email
                 LIMIT 1'
            );

            $stmt->execute(['email' => $email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if (
                !$user
                || !password_verify($password, trim((string) $user['password']))
            ) {
                $errors[] = 'ایمیل یا رمز عبور اشتباه است.';
            } elseif ((int) $user['status'] !== 1) {
                $errors[] = 'حساب کاربری غیرفعال است.';
            } else {
                ensureStorefrontUserRoles($pdo);
                $role = storefrontNormalizeRole((string) ($user['role'] ?? ''));

                if (!in_array($role, ['admin', 'customer'], true)) {
                    $errors[] = 'نقش حساب کاربری معتبر نیست.';
                } else {
                    session_regenerate_id(true);

                    $_SESSION['user_id'] = (int) $user['id'];
                    $_SESSION['user_role'] = $role;
                    $_SESSION['user_first_name'] = $user['first_name'];
                    $_SESSION['user_last_name'] = $user['last_name'];
                    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                    header(
                        'Location: ' . (
                            $role === 'admin'
                                ? '/shop-project/admin/'
                                : '/shop-project/'
                        )
                    );
                    exit;
                }
            }
        } catch (PDOException $e) {
            error_log('Login failed: ' . $e->getMessage());
            $errors[] = 'ورود انجام نشد. لطفاً دوباره تلاش کنید.';
        }
    }
}

$csrfToken = $_SESSION['csrf_token'];
?>

<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>ورود | فروشگاه</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Vazirmatn:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>body{font-family:'Vazirmatn',sans-serif}</style>
</head>
<body class="flex min-h-screen items-center justify-center bg-slate-50 px-4 py-10">
<main class="w-full max-w-md overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-xl">
    <header class="bg-gradient-to-l from-violet-700 to-indigo-600 px-8 py-8 text-center text-white">
        <h1 class="text-2xl font-extrabold">خوش برگشتی!</h1>
        <p class="mt-2 text-sm text-violet-100">وارد حساب کاربری خودت شو.</p>
    </header>

    <div class="p-8">
        <?php if (isset($_GET['registered'])): ?>
            <p class="mb-5 rounded-xl bg-emerald-50 p-3 text-sm text-emerald-700">ثبت‌نام با موفقیت انجام شد.</p>
        <?php endif; ?>

        <?php if ($errors): ?>
            <div class="mb-5 rounded-xl bg-red-50 p-3 text-sm leading-7 text-red-700">
                <?php foreach ($errors as $error): ?>
                    <p><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="POST" class="space-y-5">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

            <div>
                <label for="email" class="mb-2 block text-sm font-semibold">ایمیل</label>
                <input id="email" name="email" type="email" required maxlength="191" autocomplete="email" dir="ltr"
                    value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>"
                    class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-left outline-none focus:border-violet-500">
            </div>

            <div>
                <label for="password" class="mb-2 block text-sm font-semibold">رمز عبور</label>
                <input id="password" name="password" type="password" required autocomplete="current-password" dir="ltr"
                    class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-left outline-none focus:border-violet-500">
            </div>

            <button type="submit" class="w-full rounded-xl bg-violet-600 py-3.5 font-bold text-white transition hover:bg-violet-700">ورود</button>
        </form>

        <p class="mt-6 text-center text-sm text-slate-600">
            حساب نداری؟
            <a href="/shop-project/auth/register.php" class="font-bold text-violet-600">ثبت‌نام</a>
        </p>

        <a href="/shop-project/" class="mt-4 block text-center text-sm text-slate-500">بازگشت به فروشگاه</a>
    </div>
</main>
</body>
</html>
