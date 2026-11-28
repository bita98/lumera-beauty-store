<?php

require_once __DIR__ . '/../includes/auth-check.php';
$isEdit = $isEdit ?? false;
$existingImage = $existingImage ?? null;
$submitLabel = $submitLabel ?? 'ذخیره محصول';
?>

<div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
    <?= csrfField() ?>

    <div class="grid gap-6 md:grid-cols-2">

        <div class="md:col-span-2">
            <label class="mb-2 block text-sm font-medium text-slate-700" for="name">
                نام محصول
            </label>

            <input
                id="name"
                type="text"
                name="name"
                value="<?= htmlspecialchars((string) $name) ?>"
                placeholder="مثلاً گوشی هوشمند"
                maxlength="200"
                class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none transition focus:border-slate-900 focus:ring-2 focus:ring-slate-900/10"
            >
        </div>

        <div class="md:col-span-2">
            <label class="mb-2 block text-sm font-medium text-slate-700" for="seo_name">
                نام انگلیسی محصول (SEO)
                <span class="font-normal text-slate-400">(اختیاری)</span>
            </label>

            <input
                id="seo_name"
                type="text"
                name="seo_name"
                value="<?= htmlspecialchars((string) ($seo_name ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                placeholder="e.g. Luxury Face Serum"
                maxlength="200"
                dir="ltr"
                lang="en"
                autocomplete="off"
                class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm text-left outline-none transition focus:border-slate-900 focus:ring-2 focus:ring-slate-900/10"
            >

            <p class="mt-2 text-xs text-slate-500">
                فقط حروف انگلیسی، اعداد و فاصله. برای آدرس SEO-friendly و slug محصول استفاده می‌شود.
            </p>
        </div>

        <?php
        $priceDisplay = formatProductPriceForAdminInput($price ?? '');
        ?>
        <div>
            <label class="mb-2 block text-sm font-medium text-slate-700" for="price">
                قیمت (تومان)
            </label>

            <input
                id="price"
                type="text"
                name="price"
                value="<?= htmlspecialchars($priceDisplay, ENT_QUOTES, 'UTF-8') ?>"
                placeholder="2,500,000"
                inputmode="numeric"
                autocomplete="off"
                data-admin-product-price
                class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none transition focus:border-slate-900 focus:ring-2 focus:ring-slate-900/10"
            >
        </div>

        <div>
            <label class="mb-2 block text-sm font-medium text-slate-700" for="stock">
                موجودی
            </label>

            <input
                id="stock"
                type="number"
                name="stock"
                min="0"
                step="1"
                value="<?= htmlspecialchars((string) $stock) ?>"
                placeholder="۱۰"
                class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none transition focus:border-slate-900 focus:ring-2 focus:ring-slate-900/10"
            >
        </div>

        <div class="md:col-span-2">
            <label class="mb-2 block text-sm font-medium text-slate-700" for="category_id">
                دسته‌بندی
            </label>

            <select
                id="category_id"
                name="category_id"
                class="w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm outline-none transition focus:border-slate-900 focus:ring-2 focus:ring-slate-900/10"
            >
                <option value="">انتخاب دسته‌بندی</option>

                <?php foreach ($categories as $category): ?>
                    <option
                        value="<?= (int) $category['id'] ?>"
                        <?= (int) $category_id === (int) $category['id'] ? 'selected' : '' ?>
                    >
                        <?= htmlspecialchars($category['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="md:col-span-2">
            <label class="mb-2 block text-sm font-medium text-slate-700" for="description">
                توضیحات
            </label>

            <textarea
                id="description"
                name="description"
                rows="5"
                placeholder="توضیحات محصول را وارد کنید"
                class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none transition focus:border-slate-900 focus:ring-2 focus:ring-slate-900/10"
            ><?= htmlspecialchars((string) $description) ?></textarea>
        </div>

        <?php
        $productGalleryImages = $productGalleryImages ?? [];
        $galleryInitialPayload = [];

        foreach ($productGalleryImages as $galleryRow) {
            $galleryInitialPayload[] = [
                'id' => (int) $galleryRow['id'],
                'filename' => (string) $galleryRow['filename'],
                'is_primary' => !empty($galleryRow['is_primary']),
                'url' => productImageUrl($galleryRow['filename']),
            ];
        }

        $galleryInitialJson = json_encode($galleryInitialPayload, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
        ?>

        <div class="md:col-span-2">
            <h3 class="text-sm font-bold text-slate-800">گالری تصاویر محصول</h3>
            <p class="mt-1 text-xs text-slate-400">
                چند تصویر بارگذاری کنید، ترتیب را تغییر دهید و یکی را به‌عنوان تصویر اصلی انتخاب کنید. تصویر اصلی در کارت‌ها و فهرست‌ها نمایش داده می‌شود.
            </p>

            <div
                class="admin-gallery mt-4"
                data-admin-product-gallery
                data-initial="<?= htmlspecialchars((string) $galleryInitialJson, ENT_QUOTES, 'UTF-8') ?>"
                data-max="12"
            >
                <label class="admin-gallery__upload" for="product_gallery_upload">
                    <span class="admin-gallery__upload-title">افزودن تصاویر</span>
                    <span class="admin-gallery__upload-hint">JPG، PNG، WEBP، GIF — حداکثر ۲ مگابایت برای هر فایل</span>
                    <input
                        id="product_gallery_upload"
                        type="file"
                        name="product_gallery_upload[]"
                        accept="image/jpeg,image/png,image/webp,image/gif"
                        multiple
                        class="admin-gallery__file"
                        data-gallery-file
                    >
                </label>

                <p class="admin-gallery__empty<?= $galleryInitialPayload !== [] ? ' is-hidden' : '' ?>" data-gallery-empty>هنوز تصویری اضافه نشده است.</p>
                <div class="admin-gallery__list" data-gallery-list></div>
                <div class="admin-gallery__inputs" data-gallery-inputs hidden></div>
            </div>
        </div>

        <?php
        $productAttributes = $productAttributes ?? [];
        $productAttributeListItems = $productAttributeListItems ?? [];
        $attributeRows = $productAttributes !== [] ? $productAttributes : [['title' => '', 'value' => '']];
        $attributeListRows = $productAttributeListItems !== [] ? $productAttributeListItems : [['text' => '']];
        ?>

        <div class="md:col-span-2 space-y-8 border-t border-slate-100 pt-6">
            <section data-repeat>
                <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h3 class="text-sm font-bold text-slate-800">ویژگی‌های عنوان‌دار</h3>
                        <p class="mt-1 text-xs text-slate-400">عنوان و مقدار هر دو اختیاری‌اند؛ ردیف کاملاً خالی ذخیره نمی‌شود.</p>
                    </div>
                    <button
                        type="button"
                        data-repeat-add
                        class="rounded-xl border border-slate-200 px-4 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-50"
                    >
                        افزودن ردیف
                    </button>
                </div>

                <div class="admin-repeat" data-repeat-list>
                    <?php foreach ($attributeRows as $attributeRow): ?>
                        <div class="admin-repeat__row admin-repeat__row--link" data-repeat-item>
                            <input
                                name="attr_title[]"
                                type="text"
                                value="<?= htmlspecialchars((string) ($attributeRow['title'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                maxlength="120"
                                placeholder="عنوان (مثلاً نوع پوست)"
                                class="admin-repeat__control"
                            >
                            <input
                                name="attr_value[]"
                                type="text"
                                value="<?= htmlspecialchars((string) ($attributeRow['value'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                maxlength="255"
                                placeholder="مقدار (مثلاً خشک و حساس)"
                                class="admin-repeat__control"
                            >
                            <button type="button" data-repeat-remove class="admin-repeat__remove">حذف</button>
                        </div>
                    <?php endforeach; ?>
                </div>

                <template>
                    <div class="admin-repeat__row admin-repeat__row--link" data-repeat-item>
                        <input name="attr_title[]" type="text" maxlength="120" placeholder="عنوان (مثلاً نوع پوست)" class="admin-repeat__control">
                        <input name="attr_value[]" type="text" maxlength="255" placeholder="مقدار (مثلاً خشک و حساس)" class="admin-repeat__control">
                        <button type="button" data-repeat-remove class="admin-repeat__remove">حذف</button>
                    </div>
                </template>
            </section>

            <section class="border-t border-slate-100 pt-6" data-repeat>
                <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h3 class="text-sm font-bold text-slate-800">ویژگی‌های لیستی</h3>
                        <p class="mt-1 text-xs text-slate-400">هر آیتم یک متن کوتاه است؛ ترتیب همان‌طور که وارد می‌کنید حفظ می‌شود.</p>
                    </div>
                    <button
                        type="button"
                        data-repeat-add
                        class="rounded-xl border border-slate-200 px-4 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-50"
                    >
                        افزودن آیتم
                    </button>
                </div>

                <div class="admin-repeat" data-repeat-list>
                    <?php foreach ($attributeListRows as $listRow): ?>
                        <div class="admin-repeat__row admin-repeat__row--single" data-repeat-item>
                            <input
                                name="attr_list_item[]"
                                type="text"
                                value="<?= htmlspecialchars((string) ($listRow['text'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                maxlength="500"
                                placeholder="مثلاً بدون پارابن"
                                class="admin-repeat__control"
                            >
                            <button type="button" data-repeat-remove class="admin-repeat__remove">حذف</button>
                        </div>
                    <?php endforeach; ?>
                </div>

                <template>
                    <div class="admin-repeat__row admin-repeat__row--single" data-repeat-item>
                        <input name="attr_list_item[]" type="text" maxlength="500" placeholder="مثلاً بدون پارابن" class="admin-repeat__control">
                        <button type="button" data-repeat-remove class="admin-repeat__remove">حذف</button>
                    </div>
                </template>
            </section>
        </div>

        <?php
        $productRelatedIds = $productRelatedIds ?? [];
        $relatedPickerProducts = $relatedPickerProducts ?? [];
        $relatedSelectedProducts = $relatedSelectedProducts ?? [];

        $relatedCatalogPayload = [];

        foreach ($relatedPickerProducts as $pickerProduct) {
            $relatedCatalogPayload[] = [
                'id' => (int) $pickerProduct['id'],
                'name' => (string) $pickerProduct['name'],
                'price' => (float) ($pickerProduct['price'] ?? 0),
                'status' => (int) ($pickerProduct['status'] ?? 0),
                'image' => productImageUrl($pickerProduct['image'] ?? null),
            ];
        }

        $relatedSelectedPayload = [];

        foreach ($relatedSelectedProducts as $selectedProduct) {
            $relatedSelectedPayload[] = [
                'id' => (int) $selectedProduct['id'],
                'name' => (string) $selectedProduct['name'],
                'price' => (float) ($selectedProduct['price'] ?? 0),
                'status' => (int) ($selectedProduct['status'] ?? 0),
                'image' => productImageUrl($selectedProduct['image'] ?? null),
            ];
        }

        $relatedCatalogJson = json_encode($relatedCatalogPayload, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
        $relatedSelectedJson = json_encode($relatedSelectedPayload, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
        ?>

        <div class="md:col-span-2 border-t border-slate-100 pt-6">
            <h3 class="text-sm font-bold text-slate-800">محصولات مرتبط</h3>
            <p class="mt-1 text-xs text-slate-400">
                با جستجو محصول را پیدا کنید و به لیست اضافه کنید. اگر محصولی انتخاب نکنید، در فروشگاه بخش محصولات مرتبط نمایش داده نمی‌شود.
            </p>

            <?php if ($relatedCatalogPayload === []): ?>
                <p class="mt-4 rounded-xl border border-slate-100 bg-slate-50 px-4 py-3 text-sm text-slate-500">
                    محصول دیگری برای انتخاب وجود ندارد.
                </p>
            <?php else: ?>
                <div
                    class="admin-related mt-4"
                    data-admin-related
                    data-catalog="<?= htmlspecialchars((string) $relatedCatalogJson, ENT_QUOTES, 'UTF-8') ?>"
                    data-initial="<?= htmlspecialchars((string) $relatedSelectedJson, ENT_QUOTES, 'UTF-8') ?>"
                    data-max="24"
                >
                    <div class="admin-related__grid">
                        <section class="admin-related__card">
                            <header class="admin-related__card-head">
                                <h4 class="admin-related__card-title">جستجو و افزودن</h4>
                                <p class="admin-related__card-hint">نام محصول را بنویسید و روی نتیجه کلیک کنید.</p>
                            </header>

                            <div class="admin-related__search-wrap">
                                <svg class="admin-related__search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <circle cx="11" cy="11" r="7"/>
                                    <path d="m21 21-4.3-4.3"/>
                                </svg>
                                <input
                                    type="search"
                                    class="admin-related__search"
                                    placeholder="جستجو بر اساس نام محصول..."
                                    autocomplete="off"
                                    data-related-search
                                >
                            </div>

                            <p class="admin-related__search-prompt" data-related-prompt>برای مشاهده نتایج، نام محصول را جستجو کنید.</p>
                            <p class="admin-related__search-empty is-hidden" data-related-no-results>محصولی با این نام پیدا نشد.</p>

                            <p class="admin-related__max-alert is-hidden" data-related-max-alert role="alert"></p>
                            <div class="admin-related__results" data-related-results></div>
                        </section>

                        <section class="admin-related__card">
                            <header class="admin-related__card-head admin-related__card-head--row">
                                <div>
                                    <h4 class="admin-related__card-title">محصولات انتخاب‌شده</h4>
                                    <p class="admin-related__card-hint">ترتیب نمایش در فروشگاه از بالا به پایین است.</p>
                                </div>
                                <span class="admin-related__count" data-related-count>۰</span>
                            </header>

                            <p class="admin-related__selected-empty" data-related-selected-empty>هنوز محصول مرتبطی انتخاب نشده است.</p>
                            <div class="admin-related__selected" data-related-selected></div>
                        </section>
                    </div>

                    <div class="admin-related__inputs" data-related-inputs hidden></div>
                    <p class="admin-related__limit-note" data-related-limit-note></p>
                </div>
            <?php endif; ?>
        </div>

    </div>

    <div class="mt-6 flex items-center justify-between rounded-xl bg-slate-50 p-4">
        <div>
            <p class="text-sm font-medium text-slate-700">
                وضعیت محصول
            </p>
            <p class="mt-1 text-xs text-slate-400">
                محصول فعال در فروشگاه نمایش داده می‌شود.
            </p>
        </div>

        <label class="relative inline-flex cursor-pointer items-center">
            <input
                type="checkbox"
                name="status"
                value="1"
                class="peer sr-only"
                <?= $status ? 'checked' : '' ?>
            >

            <div class="h-6 w-11 rounded-full bg-slate-300 transition peer-checked:bg-emerald-500 after:absolute after:left-[2px] after:top-[2px] after:h-5 after:w-5 after:rounded-full after:bg-white after:transition-all after:content-[''] peer-checked:after:translate-x-5"></div>
        </label>
    </div>

    <div class="mt-8 flex flex-wrap items-center gap-3 border-t border-slate-100 pt-6">
        <button
            type="submit"
            class="flex items-center gap-2 rounded-xl bg-slate-900 px-6 py-3 text-sm font-medium text-white transition hover:bg-slate-800"
        >
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2Z"/>
                <path d="M17 21v-8H7v8"/>
                <path d="M7 3v5h8"/>
            </svg>

            <?= htmlspecialchars($submitLabel) ?>
        </button>

        <a
            href="/shop-project/admin/products/index.php"
            class="rounded-xl border border-slate-200 px-6 py-3 text-sm font-medium text-slate-600 transition hover:bg-slate-50"
        >
            انصراف
        </a>
    </div>

</div>
