
<?php

require_once __DIR__ . '/../includes/auth-check.php';
$pageTitle = 'مدیریت کاربران';

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/csrf.php';

ensureStorefrontUserRoles($pdo);

$search = trim($_GET['search'] ?? '');
$perPage = (int) ($_GET['per_page'] ?? 10);
$allowedPerPage = [5, 10, 15, 20];

if (!in_array($perPage, $allowedPerPage, true)) {
    $perPage = 10;
}

function userEscape($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function userIsActive($status): bool
{
    return in_array(strtolower((string) $status), ['1', 'active', 'enabled', 'فعال'], true);
}

function userStatusLabel($status): string
{
    return userIsActive($status) ? 'فعال' : 'غیرفعال';
}

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfVerify($_POST['csrf_token'] ?? null)) {
        $errors[] = 'درخواست نامعتبر است. صفحه را دوباره بارگذاری کنید.';
    } else {
    $action = $_POST['action'] ?? '';
    $userId = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);

    try {
        if (!$userId || $userId < 1) {
            throw new RuntimeException('کاربر انتخاب‌شده معتبر نیست.');
        }

        $stmt = $pdo->prepare('SELECT id, role, status FROM users WHERE id = ?');
        $stmt->execute([$userId]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user) {
            throw new RuntimeException('کاربر پیدا نشد.');
        }

        if ($action === 'update') {
            $firstName = trim($_POST['first_name'] ?? '');
            $lastName = trim($_POST['last_name'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $role = storefrontNormalizeRole((string) ($_POST['role'] ?? 'customer'));

            if ($firstName === '' || $lastName === '') {
                throw new RuntimeException('نام و نام خانوادگی الزامی است.');
            }

            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new RuntimeException('ایمیل معتبر وارد کنید.');
            }

            if (!in_array($role, ['customer', 'admin'], true)) {
                throw new RuntimeException('نقش انتخاب‌شده معتبر نیست.');
            }

            $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ? AND id != ? LIMIT 1');
            $stmt->execute([$email, $userId]);

            if ($stmt->fetchColumn()) {
                throw new RuntimeException('این ایمیل قبلاً ثبت شده است.');
            }

            $stmt = $pdo->prepare(
                'UPDATE users SET first_name = ?, last_name = ?, email = ?, role = ? WHERE id = ?'
            );
            $stmt->execute([$firstName, $lastName, $email, $role, $userId]);

            $success = 'اطلاعات کاربر ویرایش شد.';
        } elseif ($action === 'toggle_status') {
            $active = userIsActive($user['status']);
            $columnStmt = $pdo->query("SHOW COLUMNS FROM users LIKE 'status'");
            $column = $columnStmt->fetch(PDO::FETCH_ASSOC);
            $columnType = strtolower($column['Type'] ?? '');

            if (str_contains($columnType, 'enum(')) {
                preg_match_all("/'((?:[^'\\\\\\\\]|\\\\\\\\.)*)'/", $columnType, $matches);
                $values = $matches[1] ?? [];
                $target = $active ? 'inactive' : 'active';

                if (!in_array($target, $values, true)) {
                    $target = $active ? '0' : '1';
                }

                if (!in_array($target, $values, true)) {
                    throw new RuntimeException('مقادیر وضعیت در دیتابیس قابل تشخیص نیست.');
                }
            } else {
                $target = $active ? 0 : 1;
            }

            $stmt = $pdo->prepare('UPDATE users SET status = ? WHERE id = ?');
            $stmt->execute([$target, $userId]);

            $success = 'وضعیت کاربر تغییر کرد.';
        } elseif ($action === 'delete') {
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }

            $currentAdminId = $_SESSION['user_id'] ?? $_SESSION['admin_id'] ?? null;

            if ($currentAdminId !== null && (int) $currentAdminId === $userId) {
                throw new RuntimeException('نمی‌توانید حساب خودتان را حذف کنید.');
            }

            $stmt = $pdo->prepare('DELETE FROM users WHERE id = ?');
            $stmt->execute([$userId]);

            $success = 'کاربر حذف شد.';
        } else {
            throw new RuntimeException('عملیات نامعتبر است.');
        }
    } catch (RuntimeException $e) {
        $errors[] = $e->getMessage();
    } catch (PDOException $e) {
        $errors[] = 'عملیات انجام نشد. ساختار دیتابیس را بررسی کنید.';
    }
    }
}

try {
    $totalUsers = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();

    $where = '';
    $params = [];

    if ($search !== '') {
        $where = ' WHERE first_name LIKE ? OR last_name LIKE ? OR email LIKE ?';
        $term = '%' . $search . '%';
        $params = [$term, $term, $term];
    }

    $stmt = $pdo->prepare('SELECT COUNT(*) FROM users' . $where);
    $stmt->execute($params);
    $filteredUsers = (int) $stmt->fetchColumn();

    $totalPages = max(1, (int) ceil($filteredUsers / $perPage));
    $page = min(max(1, (int) ($_GET['page'] ?? 1)), $totalPages);
    $offset = ($page - 1) * $perPage;

    $stmt = $pdo->prepare(
        'SELECT id, first_name, last_name, email, role, status, created_at
         FROM users' . $where . '
         ORDER BY id DESC LIMIT ' . $perPage . ' OFFSET ' . $offset
    );
    $stmt->execute($params);
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $activeUsers = (int) $pdo->query(
        "SELECT COUNT(*) FROM users WHERE LOWER(CAST(status AS CHAR)) IN ('1','active','enabled','فعال')"
    )->fetchColumn();

    $adminUsers = (int) $pdo->query(
        "SELECT COUNT(*) FROM users WHERE role = 'admin'"
    )->fetchColumn();
} catch (PDOException $e) {
    $users = [];
    $totalUsers = 0;
    $filteredUsers = 0;
    $totalPages = 1;
    $page = 1;
    $activeUsers = 0;
    $adminUsers = 0;
    $errors[] = 'دریافت اطلاعات کاربران با خطا مواجه شد.';
}
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= userEscape($pageTitle) ?></title>
    <link rel="stylesheet" href="/shop-project/assets/css/output.css">
</head>
<body class="min-h-screen bg-slate-50 text-slate-800">

<?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

<main class="mr-64 min-h-screen">
    <?php require_once __DIR__ . '/../includes/header.php'; ?>

    <div class="space-y-6 p-6">

        <?php foreach ($errors as $error): ?>
            <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
                <?= userEscape($error) ?>
            </div>
        <?php endforeach; ?>

        <?php if ($success !== ''): ?>
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">
                <?= userEscape($success) ?>
            </div>
        <?php endif; ?>

        <section class="grid grid-cols-2 gap-4 xl:grid-cols-4">
            <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm transition hover:-translate-y-1 hover:shadow-md">
                <p class="text-sm text-slate-500">کل کاربران</p>
                <p class="mt-2 text-2xl font-bold"><?= number_format($totalUsers) ?></p>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm transition hover:-translate-y-1 hover:shadow-md">
                <p class="text-sm text-slate-500">کاربران فعال</p>
                <p class="mt-2 text-2xl font-bold text-emerald-600"><?= number_format($activeUsers) ?></p>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm transition hover:-translate-y-1 hover:shadow-md">
                <p class="text-sm text-slate-500">مدیران</p>
                <p class="mt-2 text-2xl font-bold text-violet-600"><?= number_format($adminUsers) ?></p>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm transition hover:-translate-y-1 hover:shadow-md">
                <p class="text-sm text-slate-500">نتایج جستجو</p>
                <p class="mt-2 text-2xl font-bold text-sky-600"><?= number_format($filteredUsers) ?></p>
            </div>
        </section>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex flex-col gap-4 border-b border-slate-100 p-5 lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <h2 class="font-bold text-slate-800">فهرست کاربران</h2>
                    <p class="mt-1 text-sm text-slate-500">مشاهده و مدیریت حساب‌های ثبت‌شده</p>
                </div>

                <form method="GET" class="flex flex-wrap gap-2">
                    <input
                        type="search"
                        name="search"
                        value="<?= userEscape($search) ?>"
                        placeholder="جستجو با نام یا ایمیل..."
                        class="min-w-0 rounded-xl border border-slate-200 px-3 py-2.5 text-sm outline-none transition focus:border-violet-500 focus:ring-2 focus:ring-violet-100 sm:w-64"
                    >
                    <input type="hidden" name="per_page" value="<?= $perPage ?>">
                    <button class="rounded-xl bg-violet-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-violet-700">
                        جستجو
                    </button>
                    <?php if ($search !== ''): ?>
                        <a href="/shop-project/admin/users/index.php" class="rounded-xl border border-slate-200 px-4 py-2.5 text-sm transition hover:bg-slate-50">
                            پاک‌کردن
                        </a>
                    <?php endif; ?>
                </form>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-3">
                <p class="text-sm text-slate-500">
                    <?= number_format($filteredUsers) ?> کاربر
                </p>

                <form method="GET" class="flex items-center gap-2">
                    <input type="hidden" name="search" value="<?= userEscape($search) ?>">
                    <label for="per_page" class="text-sm text-slate-500">تعداد نمایش</label>
                    <select
                        id="per_page"
                        name="per_page"
                        onchange="this.form.submit()"
                        class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm outline-none focus:border-violet-500"
                    >
                        <?php foreach ($allowedPerPage as $option): ?>
                            <option value="<?= $option ?>" <?= $perPage === $option ? 'selected' : '' ?>>
                                <?= $option ?> مورد
                            </option>
                        <?php endforeach; ?>
                    </select>
                </form>
            </div>

            <div class="max-h-[65vh] overflow-auto">
                <table class="w-full min-w-[850px] text-right">
                    <thead class="sticky top-0 z-10 bg-slate-50 text-xs text-slate-500">
                        <tr>
                            <th class="px-5 py-3 font-semibold">#</th>
                            <th class="px-5 py-3 font-semibold">کاربر</th>
                            <th class="px-5 py-3 font-semibold">ایمیل</th>
                            <th class="px-5 py-3 font-semibold">نقش</th>
                            <th class="px-5 py-3 font-semibold">وضعیت</th>
                            <th class="px-5 py-3 font-semibold">تاریخ عضویت</th>
                            <th class="px-5 py-3 font-semibold">عملیات</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php if (!$users): ?>
                            <tr>
                                <td colspan="7" class="px-5 py-12 text-center text-sm text-slate-500">
                                    کاربری پیدا نشد.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($users as $index => $user): ?>
                                <?php
                                $fullName = trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''));
                                $fullName = $fullName !== '' ? $fullName : 'کاربر بدون نام';
                                $isAdmin = storefrontIsAdminRole($user['role'] ?? 'customer');
                                $isCustomer = storefrontIsCustomerRole($user['role'] ?? 'customer');
                                ?>
                                <tr class="transition hover:bg-violet-50/40">
                                    <td class="px-5 py-4 text-sm text-slate-500">
                                        <?= adminFormatListRowNumber($index, $page, $perPage) ?>
                                    </td>
                                    <td class="px-5 py-4">
                                        <div class="flex items-center gap-3">
                                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-violet-50 font-bold text-violet-600">
                                                <?= userEscape(mb_substr($fullName, 0, 1, 'UTF-8')) ?>
                                            </div>
                                            <div>
                                                <p class="text-sm font-semibold"><?= userEscape($fullName) ?></p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-5 py-4 text-sm text-slate-600"><?= userEscape($user['email']) ?></td>
                                    <td class="px-5 py-4">
                                        <span class="rounded-full px-3 py-1 text-xs font-semibold <?= $isAdmin ? 'bg-violet-50 text-violet-700' : 'bg-sky-50 text-sky-700' ?>">
                                            <?= $isAdmin ? 'مدیر' : 'مشتری' ?>
                                        </span>
                                    </td>
                                    <td class="px-5 py-4">
                                        <span class="rounded-full px-3 py-1 text-xs font-semibold <?= userIsActive($user['status'] ?? 0) ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' ?>">
                                            <?= userStatusLabel($user['status'] ?? 0) ?>
                                        </span>
                                    </td>
                                    <td class="px-5 py-4 text-sm text-slate-500">
                                        <?= userEscape(formatJalaliDate($user['created_at'] ?? null)) ?>
                                    </td>
                                    <td class="px-5 py-4">
                                        <div class="flex items-center gap-2">
                                            <button
                                                type="button"
                                                onclick="toggleEdit(<?= (int) $user['id'] ?>)"
                                                class="rounded-lg border border-violet-200 px-3 py-2 text-xs font-semibold text-violet-700 transition hover:bg-violet-50"
                                            >ویرایش</button>

                                            <form method="POST" onsubmit="return confirm('وضعیت این کاربر تغییر کند؟')">
                                                <?= csrfField() ?>
                                                <input type="hidden" name="user_id" value="<?= (int) $user['id'] ?>">
                                                <input type="hidden" name="action" value="toggle_status">
                                                <button class="rounded-lg border border-amber-200 px-3 py-2 text-xs font-semibold text-amber-700 transition hover:bg-amber-50">
                                                    <?= userIsActive($user['status'] ?? 0) ? 'غیرفعال' : 'فعال‌کردن' ?>
                                                </button>
                                            </form>

                                            <form method="POST" onsubmit="return confirm('از حذف این کاربر مطمئن هستید؟')">
                                                <?= csrfField() ?>
                                                <input type="hidden" name="user_id" value="<?= (int) $user['id'] ?>">
                                                <input type="hidden" name="action" value="delete">
                                                <button class="rounded-lg border border-rose-200 px-3 py-2 text-xs font-semibold text-rose-600 transition hover:bg-rose-50">
                                                    حذف
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>

                                <tr id="edit-<?= (int) $user['id'] ?>" class="hidden bg-violet-50/40">
                                    <td colspan="6" class="px-5 py-4">
                                        <form method="POST" class="grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-5">
                                            <?= csrfField() ?>
                                            <input type="hidden" name="user_id" value="<?= (int) $user['id'] ?>">
                                            <input type="hidden" name="action" value="update">

                                            <input
                                                name="first_name"
                                                required
                                                value="<?= userEscape($user['first_name'] ?? '') ?>"
                                                placeholder="نام"
                                                class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm outline-none focus:border-violet-500"
                                            >

                                            <input
                                                name="last_name"
                                                required
                                                value="<?= userEscape($user['last_name'] ?? '') ?>"
                                                placeholder="نام خانوادگی"
                                                class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm outline-none focus:border-violet-500"
                                            >

                                            <input
                                                type="email"
                                                name="email"
                                                required
                                                value="<?= userEscape($user['email'] ?? '') ?>"
                                                placeholder="ایمیل"
                                                class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm outline-none focus:border-violet-500"
                                            >

                                            <select name="role" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm outline-none focus:border-violet-500">
                                                <option value="customer" <?= $isCustomer ? 'selected' : '' ?>>مشتری</option>
                                                <option value="admin" <?= $isAdmin ? 'selected' : '' ?>>مدیر</option>
                                            </select>

                                            <div class="flex gap-2">
                                                <button class="flex-1 rounded-lg bg-violet-600 px-3 py-2 text-sm font-semibold text-white transition hover:bg-violet-700">
                                                    ذخیره
                                                </button>
                                                <button type="button" onclick="toggleEdit(<?= (int) $user['id'] ?>)" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm transition hover:bg-slate-100">
                                                    بستن
                                                </button>
                                            </div>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($totalPages > 1): ?>
                <div class="flex items-center justify-between gap-3 border-t border-slate-100 px-5 py-4">
                    <span class="text-sm text-slate-500">
                        صفحه <?= number_format($page) ?> از <?= number_format($totalPages) ?>
                    </span>
                    <div class="flex gap-2">
                        <?php if ($page > 1): ?>
                            <a href="?search=<?= urlencode($search) ?>&per_page=<?= $perPage ?>&page=<?= $page - 1 ?>" class="rounded-lg border border-slate-200 px-4 py-2 text-sm transition hover:bg-violet-50">قبلی</a>
                        <?php endif; ?>
                        <?php if ($page < $totalPages): ?>
                            <a href="?search=<?= urlencode($search) ?>&per_page=<?= $perPage ?>&page=<?= $page + 1 ?>" class="rounded-lg border border-slate-200 px-4 py-2 text-sm transition hover:bg-violet-50">بعدی</a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        </section>

    </div>
</main>

<script>
function toggleEdit(id) {
    const row = document.getElementById('edit-' + id);
    if (row) {
        row.classList.toggle('hidden');
    }
}
</script>

</body>
</html>
