<?php

require_once __DIR__ . '/../includes/auth-check.php';

$pageTitle = 'ویرایش محصول';

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../includes/product-helpers.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id) {
    header('Location: /shop-project/admin/products/index.php');
    exit;
}

ensureProductSeoNameColumn($pdo);

$stmt = $pdo->prepare(
    'SELECT id, category_id, name, seo_name, slug, description, price, stock, image, status
     FROM products
     WHERE id = :id
     LIMIT 1'
);

$stmt->execute([
    ':id' => $id,
]);

$product = $stmt->fetch();

if (!$product) {
    header('Location: /shop-project/admin/products/index.php');
    exit;
}

$errors = [];
$name = $product['name'];
$seo_name = $product['seo_name'] ?? '';
$existingSlug = (string) ($product['slug'] ?? '');
$description = $product['description'] ?? '';
$price = formatProductPriceForAdminInput($product['price']);
$stock = $product['stock'];
$category_id = $product['category_id'];
$status = (int) $product['status'];
$existingImage = $product['image'];
$productGalleryImages = fetchProductImages($pdo, $id);
$isEdit = true;
$submitLabel = 'ذخیره تغییرات';
$productAttributes = fetchProductAttributes($pdo, $id);
$productAttributeListItems = fetchProductAttributeListItems($pdo, $id);
$productRelatedIds = fetchProductRelatedIds($pdo, $id);
$relatedPickerProducts = fetchProductsForRelatedPicker($pdo, $id);
$relatedSelectedProducts = fetchProductsByIdsInOrder($pdo, $productRelatedIds);

$categories = fetchCategories($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !csrfVerify($_POST['csrf_token'] ?? null)) {
    $errors[] = 'درخواست نامعتبر است. صفحه را دوباره بارگذاری کنید.';
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $validated = validateProductInput($_POST, $pdo);
    $parsedAttributes = parseProductAttributesFromPost($_POST);
    $parsedAttributeList = parseProductAttributeListFromPost($_POST);
    $parsedRelated = processProductRelatedFromPost($pdo, $_POST, $id);

    $errors = array_merge(
        $validated['errors'],
        $parsedAttributes['errors'],
        $parsedAttributeList['errors'],
        $parsedRelated['errors']
    );
    $name = $validated['data']['name'];
    $seo_name = $validated['data']['seo_name'] ?? trim((string) ($_POST['seo_name'] ?? ''));
    $description = $validated['data']['description'];
    $price = formatProductPriceForAdminInput(
        $validated['data']['price'] ?? ($_POST['price'] ?? '')
    );
    $stock = $validated['data']['stock'];
    $category_id = $validated['data']['category_id'];
    $status = $validated['data']['status'];
    $productAttributes = $parsedAttributes['attributes'];
    $productAttributeListItems = $parsedAttributeList['items'];
    $productRelatedIds = $parsedRelated['related_ids'];
    $relatedSelectedProducts = fetchProductsByIdsInOrder($pdo, $productRelatedIds);

    if (empty($errors)) {
        $priceToSave = $validated['data']['price'];

        try {
            ensureProductAttributesTable($pdo);
            ensureProductAttributeListTable($pdo);
            ensureProductRelatedTable($pdo);
            ensureProductImagesTable($pdo);
            $pdo->beginTransaction();

            $slug = resolveProductSlugForSave(
                $pdo,
                $validated['data']['seo_name'] ?? null,
                $existingSlug,
                true,
                $id
            );

            $stmt = $pdo->prepare(
                'UPDATE products
                 SET category_id = :category_id,
                     name = :name,
                     seo_name = :seo_name,
                     slug = :slug,
                     description = :description,
                     price = :price,
                     stock = :stock,
                     image = :image,
                     status = :status
                 WHERE id = :id'
            );

            $stmt->execute([
                ':category_id' => $category_id,
                ':name' => $name,
                ':seo_name' => $validated['data']['seo_name'],
                ':slug' => $slug,
                ':description' => $description !== '' ? $description : null,
                ':price' => $priceToSave,
                ':stock' => $stock,
                ':image' => $existingImage,
                ':status' => $status,
                ':id' => $id,
            ]);

            saveProductAttributes($pdo, $id, $productAttributes);
            saveProductAttributeListItems($pdo, $id, $productAttributeListItems);
            saveProductRelatedProducts($pdo, $id, $productRelatedIds);
            $newGalleryUploads = saveProductGallery(
                $pdo,
                $id,
                $_POST,
                $_FILES['product_gallery_upload'] ?? [],
                $errors
            );

            if (!empty($errors)) {
                foreach ($newGalleryUploads as $uploadedFile) {
                    deleteProductImage($uploadedFile);
                }
                throw new PDOException('gallery save failed');
            }

            $pdo->commit();

            header('Location: /shop-project/admin/products/index.php?success=updated');
            exit;
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if (empty($errors)) {
                $errors[] = 'خطایی هنگام ویرایش محصول رخ داد.';
            }
        }
    }

    $productGalleryImages = fetchProductImages($pdo, $id);
}

?>

<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="stylesheet" href="/shop-project/assets/css/output.css">
    <link rel="stylesheet" href="/shop-project/assets/css/admin-content.css">
</head>

<body class="min-h-screen bg-slate-50 text-slate-800">

<?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

<main class="mr-64 min-h-screen">
    <?php require_once __DIR__ . '/../includes/header.php'; ?>

    <div class="p-6 md:p-8">
        <div class="mb-8 flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">ویرایش محصول</h1>
                <p class="mt-2 text-sm text-slate-500">ویرایش اطلاعات محصول</p>
            </div>

            <a
                href="/shop-project/admin/products/index.php"
                class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm font-medium text-slate-700 transition hover:bg-slate-100"
            >
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M19 12H5"/>
                    <path d="m12 19-7-7 7-7"/>
                </svg>
                بازگشت به محصولات
            </a>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="mb-6 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">
                <ul class="list-inside list-disc space-y-1">
                    <?php foreach ($errors as $error): ?>
                        <li><?= htmlspecialchars((string) $error, ENT_QUOTES, 'UTF-8') ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form
            action=""
            method="POST"
            enctype="multipart/form-data"
            class="max-w-3xl"
        >
            <?php require __DIR__ . '/form.php'; ?>
        </form>
    </div>
</main>

<script src="/shop-project/assets/js/admin-repeatable.js?v=2"></script>
<script src="/shop-project/assets/js/admin-related-picker.js?v=3"></script>
<script src="/shop-project/assets/js/admin-product-price.js?v=1"></script>
<script src="/shop-project/assets/js/admin-product-gallery.js?v=2"></script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
