
<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

if (!headers_sent()) {
    header('X-Robots-Tag: noindex, nofollow', false);
}

if (isLoggedIn()) {
    header('Location: /shop-project/');
    exit;
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$errors = [];
$firstName = '';
$lastName = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $firstName = trim($_POST['first_name'] ?? '');
    $lastName = trim($_POST['last_name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $passwordConfirmation = $_POST['password_confirmation'] ?? '';
    $token = $_POST['csrf_token'] ?? '';

    if (
        !is_string($token) ||
        !hash_equals($_SESSION['csrf_token'], $token)
    ) {
        $errors[] = 'درخواست نامعتبر است. صفحه را دوباره بارگذاری کنید.';
    }

    if ($firstName === '' || mb_strlen($firstName) > 100) {
        $errors[] = 'نام را به‌درستی وارد کنید.';
    }

    if ($lastName === '' || mb_strlen($lastName) > 100) {
        $errors[] = 'نام خانوادگی را به‌درستی وارد کنید.';
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 191) {
        $errors[] = 'ایمیل معتبر وارد کنید.';
    }

    if (
        !is_string($password) ||
        strlen($password) < 6 ||
        strlen($password) > 72
    ) {
        $errors[] = 'رمز عبور باید حداقل ۶ کاراکتر باشد.';
    }

    if (
        !is_string($passwordConfirmation) ||
        $password !== $passwordConfirmation
    ) {
        $errors[] = 'تکرار رمز عبور مطابقت ندارد.';
    }

    if (!$errors) {
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO users
                    (first_name, last_name, email, password, role, status)
                 VALUES
                    (:first_name, :last_name, :email, :password, :role, :status)'
            );

            $stmt->execute([
                'first_name' => $firstName,
                'last_name' => $lastName,
                'email' => $email,
                'password' => password_hash($password, PASSWORD_DEFAULT),
                'role' => 'customer',
                'status' => 1,
            ]);

            header('Location: /shop-project/auth/login.php?registered=1');
            exit;
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $errors[] = 'این ایمیل قبلاً ثبت شده است.';
            } else {
                error_log($e->getMessage());
                $errors[] = 'خطایی رخ داد. دوباره تلاش کنید.';
            }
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
    <title>ثبت‌نام | فروشگاه</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Vazirmatn:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Vazirmatn', sans-serif; }
    </style>
</head>
<body class="flex min-h-screen items-center justify-center bg-slate-50 px-4 py-10">
<main class="w-full max-w-md overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-xl">
    <header class="bg-gradient-to-l from-violet-700 to-indigo-600 px-8 py-8 text-center text-white">
        <h1 class="text-2xl font-extrabold">ساخت حساب کاربری</h1>
        <p class="mt-2 text-sm text-violet-100">برای شروع، اطلاعاتت رو وارد کن.</p>
    </header>

    <div class="p-8">
        <?php if ($errors): ?>
            <div class="mb-5 rounded-xl bg-red-50 p-3 text-sm leading-7 text-red-700">
                <?php foreach ($errors as $error): ?>
                    <p><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="POST" class="space-y-4">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

            <div>
                <label for="first_name" class="mb-2 block text-sm font-semibold">نام</label>
                <input id="first_name" name="first_name" type="text" required maxlength="100" autocomplete="given-name"
                    value="<?= htmlspecialchars($firstName, ENT_QUOTES, 'UTF-8') ?>"
                    class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 outline-none focus:border-violet-500">
            </div>

            <div>
                <label for="last_name" class="mb-2 block text-sm font-semibold">نام خانوادگی</label>
                <input id="last_name" name="last_name" type="text" required maxlength="100" autocomplete="family-name"
                    value="<?= htmlspecialchars($lastName, ENT_QUOTES, 'UTF-8') ?>"
                    class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 outline-none focus:border-violet-500">
            </div>

            <div>
                <label for="email" class="mb-2 block text-sm font-semibold">ایمیل</label>
                <input id="email" name="email" type="email" required maxlength="191" autocomplete="email" dir="ltr"
                    value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>"
                    class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-left outline-none focus:border-violet-500">
            </div>

            <div>
                <label for="password" class="mb-2 block text-sm font-semibold">رمز عبور</label>
                <input id="password" name="password" type="password" required minlength="6" maxlength="72" autocomplete="new-password" dir="ltr"
                    class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-left outline-none focus:border-violet-500">
                <p class="mt-1 text-xs text-slate-500">حداقل ۶ کاراکتر</p>
            </div>

            <div>
                <label for="password_confirmation" class="mb-2 block text-sm font-semibold">تکرار رمز عبور</label>
                <input id="password_confirmation" name="password_confirmation" type="password" required minlength="6" maxlength="72" autocomplete="new-password" dir="ltr"
                    class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-left outline-none focus:border-violet-500">
            </div>

            <button type="submit" class="w-full rounded-xl bg-violet-600 py-3.5 font-bold text-white transition hover:bg-violet-700">
                ثبت‌نام
            </button>
        </form>

        <p class="mt-6 text-center text-sm text-slate-600">
            قبلاً حساب ساختی؟
            <a href="/shop-project/auth/login.php" class="font-bold text-violet-600">ورود</a>
        </p>

        <a href="/shop-project/" class="mt-4 block text-center text-sm text-slate-500">بازگشت به فروشگاه</a>
    </div>
</main>
</body>
</html>
