(function () {
    var PLACEHOLDER =
        "data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='120' height='120'%3E%3Crect fill='%23e2e8f0' width='120' height='120'/%3E%3C/svg%3E";

    function parseJson(root, attribute) {
        try {
            return JSON.parse(root.getAttribute(attribute) || '[]');
        } catch (error) {
            return [];
        }
    }

    function escapeHtml(text) {
        return String(text)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    document.querySelectorAll('[data-admin-product-gallery]').forEach(function (root) {
        var existing = parseJson(root, 'data-initial');
        var maxItems = parseInt(root.getAttribute('data-max'), 10) || 12;
        var existingById = Object.create(null);
        var pendingUploads = [];
        var removed = {};
        var orderTokens = [];
        var primaryToken = '';
        var dragIndex = null;

        existing.forEach(function (row) {
            var token = String(row.id);
            existingById[token] = {
                id: row.id,
                filename: row.filename || 'تصویر',
                url: row.url || PLACEHOLDER
            };
            orderTokens.push(token);

            if (row.is_primary) {
                primaryToken = token;
            }
        });

        if (orderTokens.length && primaryToken === '') {
            primaryToken = orderTokens[0];
        }

        var listEl = root.querySelector('[data-gallery-list]');
        var emptyEl = root.querySelector('[data-gallery-empty]');
        var inputsEl = root.querySelector('[data-gallery-inputs]');
        var fileInput = root.querySelector('[data-gallery-file]');
        var form = root.closest('form');

        function resolveRow(token) {
            if (token.indexOf('new:') === 0) {
                var index = parseInt(token.split(':')[1], 10);
                var entry = pendingUploads[index];

                if (!entry) {
                    return null;
                }

                return {
                    token: token,
                    url: entry.preview,
                    name: entry.file.name || 'تصویر جدید'
                };
            }

            var existingRow = existingById[token];

            if (!existingRow || removed[token]) {
                return null;
            }

            return {
                token: token,
                url: existingRow.url,
                name: existingRow.filename
            };
        }

        function rows() {
            return orderTokens
                .map(resolveRow)
                .filter(function (row) {
                    return row !== null;
                });
        }

        function render() {
            var list = rows();

            if (emptyEl) {
                emptyEl.classList.toggle('is-hidden', list.length > 0);
            }

            if (!listEl) {
                return;
            }

            listEl.innerHTML = list
                .map(function (row, index) {
                    var isPrimary = row.token === primaryToken;

                    return (
                        '<article class="admin-gallery__item" data-gallery-item draggable="true" data-index="' +
                        index +
                        '" data-token="' +
                        escapeHtml(row.token) +
                        '">' +
                        '<button type="button" class="admin-gallery__drag" aria-label="جابه‌جایی" tabindex="-1">' +
                        '<svg viewBox="0 0 24 24" fill="currentColor"><circle cx="9" cy="7" r="1.5"/><circle cx="15" cy="7" r="1.5"/><circle cx="9" cy="12" r="1.5"/><circle cx="15" cy="12" r="1.5"/><circle cx="9" cy="17" r="1.5"/><circle cx="15" cy="17" r="1.5"/></svg>' +
                        '</button>' +
                        '<img class="admin-gallery__thumb" src="' +
                        escapeHtml(row.url) +
                        '" alt="">' +
                        '<div class="admin-gallery__meta">' +
                        '<p class="admin-gallery__name">' +
                        escapeHtml(row.name) +
                        '</p>' +
                        (isPrimary ? '<span class="admin-gallery__badge">تصویر اصلی</span>' : '') +
                        '</div>' +
                        '<div class="admin-gallery__actions">' +
                        '<button type="button" class="admin-gallery__btn" data-gallery-primary>انتخاب به‌عنوان اصلی</button>' +
                        '<button type="button" class="admin-gallery__btn admin-gallery__btn--danger" data-gallery-remove>حذف</button>' +
                        '</div>' +
                        '</article>'
                    );
                })
                .join('');

            syncInputs();
        }

        function syncInputs() {
            if (!inputsEl) {
                return;
            }

            var list = rows();
            var html = '';

            list.forEach(function (row) {
                html += '<input type="hidden" name="product_gallery_order[]" value="' + escapeHtml(row.token) + '">';
            });

            Object.keys(removed).forEach(function (id) {
                html += '<input type="hidden" name="product_gallery_remove[]" value="' + escapeHtml(id) + '">';
            });

            var primary = primaryToken;

            if (primary === '' && list[0]) {
                primary = list[0].token;
            }

            if (primary !== '') {
                html += '<input type="hidden" name="product_gallery_primary" value="' + escapeHtml(primary) + '">';
            }

            inputsEl.innerHTML = html;
        }

        function removeToken(token) {
            if (token.indexOf('new:') === 0) {
                var index = parseInt(token.split(':')[1], 10);
                pendingUploads.splice(index, 1);
                orderTokens = orderTokens
                    .filter(function (value) {
                        return value !== token;
                    })
                    .map(function (value) {
                        if (value.indexOf('new:') !== 0) {
                            return value;
                        }

                        var oldIndex = parseInt(value.split(':')[1], 10);
                        return oldIndex > index ? 'new:' + (oldIndex - 1) : value;
                    });
            } else {
                removed[token] = true;
                orderTokens = orderTokens.filter(function (value) {
                    return value !== token;
                });
            }

            if (primaryToken === token) {
                primaryToken = orderTokens[0] || '';
            }

            rebuildFileInput();
            render();
        }

        function rebuildFileInput() {
            if (!fileInput || typeof DataTransfer === 'undefined') {
                return;
            }

            var transfer = new DataTransfer();
            pendingUploads.forEach(function (entry) {
                transfer.items.add(entry.file);
            });
            fileInput.files = transfer.files;
        }

        if (fileInput) {
            fileInput.addEventListener('change', function () {
                var files = Array.prototype.slice.call(fileInput.files || []);

                files.forEach(function (file) {
                    if (orderTokens.length >= maxItems) {
                        return;
                    }

                    var index = pendingUploads.length;
                    var preview = PLACEHOLDER;

                    try {
                        preview = URL.createObjectURL(file);
                    } catch (error) {
                        preview = PLACEHOLDER;
                    }

                    pendingUploads.push({ file: file, preview: preview });
                    orderTokens.push('new:' + index);
                });

                fileInput.value = '';
                rebuildFileInput();
                render();
            });
        }

        if (listEl) {
            listEl.addEventListener('click', function (event) {
                var removeBtn = event.target.closest('[data-gallery-remove]');

                if (removeBtn) {
                    var removeRow = removeBtn.closest('[data-gallery-item]');
                    if (removeRow) {
                        removeToken(removeRow.getAttribute('data-token') || '');
                    }

                    return;
                }

                var primaryBtn = event.target.closest('[data-gallery-primary]');

                if (primaryBtn) {
                    var primaryRow = primaryBtn.closest('[data-gallery-item]');
                    if (primaryRow) {
                        primaryToken = primaryRow.getAttribute('data-token') || '';
                        render();
                    }
                }
            });

            listEl.addEventListener('dragstart', function (event) {
                var item = event.target.closest('[data-gallery-item]');
                if (!item) {
                    return;
                }

                dragIndex = parseInt(item.getAttribute('data-index'), 10);
                item.classList.add('is-dragging');

                if (event.dataTransfer) {
                    event.dataTransfer.effectAllowed = 'move';
                    event.dataTransfer.setData('text/plain', String(dragIndex));
                }
            });

            listEl.addEventListener('dragend', function () {
                dragIndex = null;
                listEl.querySelectorAll('[data-gallery-item]').forEach(function (row) {
                    row.classList.remove('is-dragging', 'is-drop-target');
                });
            });

            listEl.addEventListener('dragover', function (event) {
                event.preventDefault();
                var item = event.target.closest('[data-gallery-item]');
                listEl.querySelectorAll('[data-gallery-item]').forEach(function (row) {
                    row.classList.remove('is-drop-target');
                });

                if (item) {
                    item.classList.add('is-drop-target');
                }
            });

            listEl.addEventListener('drop', function (event) {
                event.preventDefault();
                var item = event.target.closest('[data-gallery-item]');
                if (!item) {
                    return;
                }

                var toIndex = parseInt(item.getAttribute('data-index'), 10);
                var fromIndex = dragIndex;

                if (fromIndex === null && event.dataTransfer) {
                    fromIndex = parseInt(event.dataTransfer.getData('text/plain'), 10);
                }

                if (fromIndex === null || toIndex === null || fromIndex === toIndex) {
                    return;
                }

                var list = rows();
                var token = list[fromIndex] ? list[fromIndex].token : null;

                if (!token) {
                    return;
                }

                orderTokens = orderTokens.filter(function (value) {
                    return value !== token;
                });

                var listTokens = list.map(function (row) {
                    return row.token;
                });
                listTokens.splice(fromIndex, 1);
                listTokens.splice(toIndex, 0, token);
                orderTokens = listTokens;
                render();
            });
        }

        if (form) {
            form.addEventListener('submit', function () {
                syncInputs();
            });
        }

        render();
        syncInputs();
    });
})();