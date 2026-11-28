<?php

$categoryImage = $categoryImage ?? null;
$inputId = $inputId ?? 'category_image';
$initialPreviewUrl = !empty($categoryImage) ? categoryImageUrl($categoryImage) : '';
?>
<div
    class="mt-6 border-t border-slate-100 pt-6"
    data-admin-category-image
    data-initial-url="<?= htmlspecialchars($initialPreviewUrl, ENT_QUOTES, 'UTF-8') ?>"
    data-initial-name="<?= htmlspecialchars((string) ($categoryImage ?? ''), ENT_QUOTES, 'UTF-8') ?>"
>
    <label class="mb-2 block text-sm font-medium text-slate-700" for="<?= htmlspecialchars($inputId, ENT_QUOTES, 'UTF-8') ?>">
        تصویر دسته‌بندی
    </label>
    <p class="mb-3 text-xs text-slate-400">
        JPG، PNG، WEBP یا GIF — حداکثر ۲ مگابایت. نام فایل باید انگلیسی و مناسب سئو باشد.
    </p>

    <div
        data-category-image-preview
        class="<?= $initialPreviewUrl === '' ? 'hidden ' : '' ?>mb-4 flex flex-wrap items-start gap-3 rounded-xl border border-slate-200 bg-slate-50 p-3"
    >
        <img
            data-category-image-img
            src="<?= $initialPreviewUrl !== '' ? htmlspecialchars($initialPreviewUrl, ENT_QUOTES, 'UTF-8') : '' ?>"
            alt="پیش‌نمایش تصویر دسته‌بندی"
            class="h-24 w-24 flex-shrink-0 rounded-lg border border-slate-200 bg-white object-contain p-0.5<?= $initialPreviewUrl === '' ? ' hidden' : '' ?>"
        >
        <div class="min-w-0 flex-1">
            <p class="text-sm font-medium text-slate-700">تصویر فعلی</p>
            <p
                data-category-image-name
                class="mt-1 truncate text-xs text-slate-500<?= empty($categoryImage) ? ' hidden' : '' ?>"
                dir="ltr"
            ><?= htmlspecialchars((string) ($categoryImage ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
            <?php if (!empty($categoryImage)): ?>
                <label class="mt-2 inline-flex cursor-pointer items-center gap-2 text-sm text-red-600">
                    <input
                        type="checkbox"
                        name="remove_category_image"
                        value="1"
                        data-category-image-remove
                        class="rounded border-slate-300 text-red-600 focus:ring-red-500"
                    >
                    حذف تصویر
                </label>
            <?php else: ?>
                <input type="checkbox" name="remove_category_image" value="1" data-category-image-remove class="hidden" tabindex="-1" aria-hidden="true">
            <?php endif; ?>
        </div>
    </div>

    <input
        id="<?= htmlspecialchars($inputId, ENT_QUOTES, 'UTF-8') ?>"
        type="file"
        name="category_image"
        accept="image/jpeg,image/png,image/webp,image/gif"
        data-category-image-file
        class="w-full rounded-xl border border-dashed border-slate-300 bg-white px-4 py-3 text-sm file:me-4 file:rounded-lg file:border-0 file:bg-slate-900 file:px-4 file:py-2 file:text-sm file:font-medium file:text-white hover:file:bg-slate-800"
    >
    <?php if (!empty($categoryImage)): ?>
        <p class="mt-2 text-xs text-slate-400">برای جایگزینی، فایل جدید انتخاب کنید.</p>
    <?php endif; ?>
</div>