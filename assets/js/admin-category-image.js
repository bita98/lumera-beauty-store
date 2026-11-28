(function () {
    document.querySelectorAll('[data-admin-category-image]').forEach(function (root) {
        var fileInput = root.querySelector('[data-category-image-file]');
        var removeInput = root.querySelector('[data-category-image-remove]');
        var previewWrap = root.querySelector('[data-category-image-preview]');
        var previewImg = root.querySelector('[data-category-image-img]');
        var previewName = root.querySelector('[data-category-image-name]');

        if (!fileInput || !previewWrap || !previewImg) {
            return;
        }

        var initialUrl = (root.getAttribute('data-initial-url') || '').trim();
        var objectUrl = '';

        function revokeObjectUrl() {
            if (objectUrl) {
                URL.revokeObjectURL(objectUrl);
                objectUrl = '';
            }
        }

        function showPreview(url, label, source) {
            if (!url) {
                hidePreview();
                return;
            }

            previewImg.src = url;
            previewImg.alt = source === 'new' ? 'پیش‌نمایش تصویر انتخاب‌شده' : 'تصویر فعلی دسته‌بندی';
            previewImg.classList.remove('hidden');

            if (previewName) {
                previewName.textContent = label || '';
                previewName.classList.toggle('hidden', label === '');
            }

            previewWrap.classList.remove('hidden');
            previewWrap.setAttribute('data-preview-source', source || 'saved');
        }

        function hidePreview() {
            previewWrap.classList.add('hidden');
            previewImg.removeAttribute('src');
            previewImg.classList.add('hidden');

            if (previewName) {
                previewName.textContent = '';
            }
        }

        function currentFileLabel() {
            var file = fileInput.files && fileInput.files[0];
            return file ? file.name : '';
        }

        function syncPreview() {
            if (removeInput && removeInput.checked) {
                revokeObjectUrl();
                hidePreview();
                return;
            }

            var file = fileInput.files && fileInput.files[0];

            if (file) {
                revokeObjectUrl();
                objectUrl = URL.createObjectURL(file);
                showPreview(objectUrl, file.name, 'new');
                return;
            }

            revokeObjectUrl();

            if (initialUrl) {
                var savedName = root.getAttribute('data-initial-name') || '';
                showPreview(initialUrl, savedName, 'saved');
                return;
            }

            hidePreview();
        }

        fileInput.addEventListener('change', function () {
            if (removeInput && removeInput.checked) {
                removeInput.checked = false;
            }

            syncPreview();
        });

        if (removeInput) {
            removeInput.addEventListener('change', function () {
                if (removeInput.checked) {
                    fileInput.value = '';
                }

                syncPreview();
            });
        }

        syncPreview();
    });
})();