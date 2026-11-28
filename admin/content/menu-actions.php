<?php

require_once __DIR__ . '/../../includes/header-menu.php';

function headerMenuPostedInt(string $key): int
{
    if (!isset($_POST[$key]) || !is_numeric($_POST[$key])) {
        return 0;
    }

    return (int) $_POST[$key];
}

function headerMenuActionSave(PDO $pdo): void
{
    $id = headerMenuPostedInt('id');
    $parentId = headerMenuPostedInt('parent_id');
    $title = trim((string) ($_POST['title'] ?? ''));
    $linkInput = trim((string) ($_POST['link'] ?? $_POST['link_value'] ?? ''));
    $isActive = isset($_POST['is_active']) && $_POST['is_active'] === '1' ? 1 : 0;
    $sortPosted = trim((string) ($_POST['sort_order'] ?? ''));
    $sortOrder = $sortPosted === '' ? null : filter_var($sortPosted, FILTER_VALIDATE_INT);

    if ($title === '') {
        throw new RuntimeException('عنوان آیتم الزامی است.');
    }

    if (mb_strlen($title) > 150) {
        throw new RuntimeException('عنوان نباید بیشتر از ۱۵۰ کاراکتر باشد.');
    }

    if ($linkInput === '') {
        $linkType = 'custom';
        $linkValue = '';
    } else {
        $guessed = headerMenuGuessLink($linkInput);

        if ($guessed['type'] === 'custom') {
            $linkValue = headerMenuSanitizeCustomUrl($linkInput);

            if ($linkValue === '') {
                throw new RuntimeException('لینک آیتم باید خالی باشد یا با / یا http شروع شود.');
            }

            $linkType = 'custom';
        } else {
            $linkType = $guessed['type'];
            $linkValue = $guessed['value'];
        }
    }

    $tree = headerMenuFullTree($pdo);
    $parent = null;

    if ($parentId > 0) {
        $parent = headerMenuFind($tree, $parentId);

        if (!$parent) {
            throw new RuntimeException('آیتم والد پیدا نشد.');
        }

        if ($parent['depth'] + 1 >= HEADER_MENU_MAX_DEPTH) {
            throw new RuntimeException('فقط یک سطح زیرمنو برای هر آیتم اصلی پشتیبانی می‌شود.');
        }
    }

    if ($id > 0) {
        $current = headerMenuFind($tree, $id);

        if (!$current) {
            throw new RuntimeException('آیتم منو پیدا نشد.');
        }

        if ($parentId === $id) {
            throw new RuntimeException('آیتم نمی‌تواند زیرمجموعه خودش باشد.');
        }

        if ($parentId > 0 && $current['children'] !== []) {
            throw new RuntimeException('آیتمی که زیرمنو دارد نمی‌تواند خودش به زیرمنو تبدیل شود.');
        }

        if ($parent && headerMenuFind($current['children'], $parentId)) {
            throw new RuntimeException('نمی‌توان آیتم را به زیرمجموعه خودش منتقل کرد.');
        }

        $newDepth = $parent ? $parent['depth'] + 1 : 0;

        if ($newDepth + headerMenuSubtreeHeight($current) - 1 >= HEADER_MENU_MAX_DEPTH) {
            throw new RuntimeException('این جابه‌جایی از حداکثر عمق منو بیشتر می‌شود.');
        }

        if ($sortOrder === false || $sortOrder === null) {
            $sortOrder = (int) $current['sort_order'];
        } else {
            $sortOrder = max(0, (int) $sortOrder);
        }

        $stmt = $pdo->prepare(
            'UPDATE header_menu_items
             SET title = :title, link_type = :link_type, link_value = :link_value,
                 is_active = :is_active, parent_id = :parent_id, sort_order = :sort_order
             WHERE id = :id'
        );
        $stmt->execute([
            'title' => $title,
            'link_type' => $linkType,
            'link_value' => $linkValue,
            'is_active' => $isActive,
            'parent_id' => $parentId > 0 ? $parentId : null,
            'sort_order' => $sortOrder,
            'id' => $id,
        ]);

        return;
    }

    if ($sortOrder === false || $sortOrder === null) {
        $orderStmt = $pdo->prepare(
            'SELECT COALESCE(MAX(sort_order), -1) + 1
             FROM header_menu_items
             WHERE parent_id <=> :parent_id'
        );
        $orderStmt->execute(['parent_id' => $parentId > 0 ? $parentId : null]);
        $sortOrder = (int) $orderStmt->fetchColumn();
    } else {
        $sortOrder = max(0, (int) $sortOrder);
    }

    $stmt = $pdo->prepare(
        'INSERT INTO header_menu_items (parent_id, title, link_type, link_value, is_active, sort_order)
         VALUES (:parent_id, :title, :link_type, :link_value, :is_active, :sort_order)'
    );
    $stmt->execute([
        'parent_id' => $parentId > 0 ? $parentId : null,
        'title' => $title,
        'link_type' => $linkType,
        'link_value' => $linkValue,
        'is_active' => $isActive,
        'sort_order' => $sortOrder,
    ]);
}

function headerMenuActionDelete(PDO $pdo): void
{
    $id = headerMenuPostedInt('id');

    if ($id < 1) {
        throw new RuntimeException('شناسه آیتم نامعتبر است.');
    }

    $stmt = $pdo->prepare('DELETE FROM header_menu_items WHERE id = :id');
    $stmt->execute(['id' => $id]);

    if ($stmt->rowCount() < 1) {
        throw new RuntimeException('آیتم منو پیدا نشد.');
    }
}

function headerMenuActionToggle(PDO $pdo): void
{
    $id = headerMenuPostedInt('id');

    if ($id < 1) {
        throw new RuntimeException('شناسه آیتم نامعتبر است.');
    }

    $stmt = $pdo->prepare(
        'UPDATE header_menu_items SET is_active = IF(is_active = 1, 0, 1) WHERE id = :id'
    );
    $stmt->execute(['id' => $id]);

    if ($stmt->rowCount() < 1) {
        throw new RuntimeException('آیتم منو پیدا نشد.');
    }
}

if (realpath((string) ($_SERVER['SCRIPT_FILENAME'] ?? '')) === realpath(__FILE__)) {
    ob_start();

    require_once __DIR__ . '/../includes/auth-check.php';
    require_once __DIR__ . '/../../includes/csrf.php';

    if (ob_get_length()) {
        ob_clean();
    }

    header('Content-Type: application/json; charset=utf-8');

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['ok' => false, 'error' => 'روش درخواست نامعتبر است.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if (!csrfVerify($_POST['csrf_token'] ?? null)) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'نشست منقضی شده است. صفحه را دوباره بارگذاری کنید.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $action = (string) ($_POST['action'] ?? '');

    try {
        headerMenuEnsureTable($pdo);

        if ($action === 'save') {
            headerMenuActionSave($pdo);
        } elseif ($action === 'delete') {
            headerMenuActionDelete($pdo);
        } elseif ($action === 'toggle') {
            headerMenuActionToggle($pdo);
        } else {
            throw new RuntimeException('عملیات نامعتبر است.');
        }

        $tree = headerMenuFullTree($pdo);

        echo json_encode([
            'ok' => true,
            'tree' => headerMenuTreePayload($tree),
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    } catch (RuntimeException $exception) {
        http_response_code(422);
        echo json_encode(['ok' => false, 'error' => $exception->getMessage()], JSON_UNESCAPED_UNICODE);
    } catch (PDOException $exception) {
        http_response_code(500);
        echo json_encode(['ok' => false, 'error' => 'ذخیره منو انجام نشد.'], JSON_UNESCAPED_UNICODE);
    }
}

