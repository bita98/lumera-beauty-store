(function () {
    var PLACEHOLDER_SRC =
        "data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='80' height='80' viewBox='0 0 80 80'%3E%3Crect fill='%23e2e8f0' width='80' height='80'/%3E%3Cpath fill='%2394a3b8' d='M24 52h32v4H24zM30 32h20v16H30z'/%3E%3C/svg%3E";

    function parseJsonAttribute(element, attribute) {
        try {
            var raw = element.getAttribute(attribute) || '[]';

            return JSON.parse(raw);
        } catch (error) {
            return [];
        }
    }

    function formatPrice(price) {
        var value = Number(price) || 0;

        try {
            return new Intl.NumberFormat('fa-IR').format(value) + ' تومان';
        } catch (formatError) {
            return String(value) + ' تومان';
        }
    }

    function formatCount(count) {
        try {
            return new Intl.NumberFormat('fa-IR').format(count);
        } catch (formatError) {
            return String(count);
        }
    }

    function escapeHtml(text) {
        return String(text)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function catalogMap(catalog) {
        var map = Object.create(null);

        catalog.forEach(function (product) {
            map[product.id] = product;
        });

        return map;
    }

    document.querySelectorAll('[data-admin-related]').forEach(function (root) {
        var catalog = parseJsonAttribute(root, 'data-catalog');
        var initial = parseJsonAttribute(root, 'data-initial');
        var maxItems = parseInt(root.getAttribute('data-max'), 10) || 24;
        var productsById = catalogMap(catalog);
        var selected = [];

        initial.forEach(function (item) {
            if (item && item.id) {
                selected.push(item.id);
            }
        });

        var searchInput = root.querySelector('[data-related-search]');
        var resultsEl = root.querySelector('[data-related-results]');
        var promptEl = root.querySelector('[data-related-prompt]');
        var noResultsEl = root.querySelector('[data-related-no-results]');
        var selectedEl = root.querySelector('[data-related-selected]');
        var selectedEmptyEl = root.querySelector('[data-related-selected-empty]');
        var countEl = root.querySelector('[data-related-count]');
        var inputsEl = root.querySelector('[data-related-inputs]');
        var limitNoteEl = root.querySelector('[data-related-limit-note]');
        var maxAlertEl = root.querySelector('[data-related-max-alert]');
        var form = root.closest('form');
        var dragIndex = null;

        function productForId(id) {
            if (productsById[id]) {
                return productsById[id];
            }

            var fromInitial = initial.find(function (item) {
                return item.id === id;
            });

            return fromInitial || null;
        }

        function isSelected(id) {
            return selected.indexOf(id) !== -1;
        }

        function syncInputs() {
            if (!inputsEl) {
                return;
            }

            inputsEl.innerHTML = selected
                .map(function (id) {
                    return '<input type="hidden" name="related_product_id[]" value="' + id + '">';
                })
                .join('');
        }

        function setMaxAlert(message) {
            if (!maxAlertEl) {
                return;
            }

            if (!message) {
                maxAlertEl.textContent = '';
                maxAlertEl.classList.add('is-hidden');
                return;
            }

            maxAlertEl.textContent = message;
            maxAlertEl.classList.remove('is-hidden');
        }

        function renderSelected() {
            if (!selectedEl) {
                return;
            }

            var items = selected
                .map(function (id) {
                    return productForId(id);
                })
                .filter(function (item) {
                    return item !== null;
                });

            if (countEl) {
                countEl.textContent = formatCount(items.length);
            }

            if (limitNoteEl) {
                limitNoteEl.textContent =
                    'حداکثر ' + formatCount(maxItems) + ' محصول مرتبط قابل انتخاب است.';
            }

            if (selectedEmptyEl) {
                if (items.length === 0) {
                    selectedEmptyEl.classList.remove('is-hidden');
                } else {
                    selectedEmptyEl.classList.add('is-hidden');
                }
            }

            selectedEl.innerHTML = items
                .map(function (product, index) {
                    var imageSrc = product.image || PLACEHOLDER_SRC;
                    var inactiveBadge =
                        product.status === 1
                            ? ''
                            : '<span class="admin-related__badge">غیرفعال</span>';

                    return (
                        '<article class="admin-related__selected-item" data-related-selected-item draggable="true" data-index="' +
                        index +
                        '">' +
                        '<button type="button" class="admin-related__drag" data-related-drag aria-label="جابه‌جایی">' +
                        '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="9" cy="7" r="1.5"/><circle cx="15" cy="7" r="1.5"/><circle cx="9" cy="12" r="1.5"/><circle cx="15" cy="12" r="1.5"/><circle cx="9" cy="17" r="1.5"/><circle cx="15" cy="17" r="1.5"/></svg>' +
                        '</button>' +
                        '<img class="admin-related__thumb" src="' +
                        escapeHtml(imageSrc) +
                        '" alt="">' +
                        '<div class="admin-related__meta">' +
                        '<p class="admin-related__name">' +
                        escapeHtml(product.name) +
                        inactiveBadge +
                        '</p>' +
                        '<p class="admin-related__price">' +
                        escapeHtml(formatPrice(product.price)) +
                        '</p>' +
                        '</div>' +
                        '<div class="admin-related__item-actions">' +
                        '<button type="button" class="admin-related__order" data-related-move="up" aria-label="انتقال به بالا">▲</button>' +
                        '<button type="button" class="admin-related__order" data-related-move="down" aria-label="انتقال به پایین">▼</button>' +
                        '<button type="button" class="admin-related__remove" data-related-remove>حذف</button>' +
                        '</div>' +
                        '</article>'
                    );
                })
                .join('');

            syncInputs();
        }

        function renderResults(query) {
            if (!resultsEl) {
                return;
            }

            var normalized = (query || '').trim().toLowerCase();
            setMaxAlert('');

            if (normalized === '') {
                resultsEl.innerHTML = '';
                if (promptEl) {
                    promptEl.classList.remove('is-hidden');
                }
                if (noResultsEl) {
                    noResultsEl.classList.add('is-hidden');
                }
                return;
            }

            if (promptEl) {
                promptEl.classList.add('is-hidden');
            }

            var matches = catalog
                .filter(function (product) {
                    if (isSelected(product.id)) {
                        return false;
                    }

                    return String(product.name).toLowerCase().indexOf(normalized) !== -1;
                })
                .slice(0, 12);

            if (matches.length === 0) {
                resultsEl.innerHTML = '';
                if (noResultsEl) {
                    noResultsEl.classList.remove('is-hidden');
                }
                return;
            }

            if (noResultsEl) {
                noResultsEl.classList.add('is-hidden');
            }

            resultsEl.innerHTML = matches
                .map(function (product) {
                    var imageSrc = product.image || PLACEHOLDER_SRC;
                    var inactiveBadge =
                        product.status === 1
                            ? ''
                            : '<span class="admin-related__badge">غیرفعال</span>';

                    return (
                        '<button type="button" class="admin-related__result" data-related-add="' +
                        product.id +
                        '">' +
                        '<img class="admin-related__thumb" src="' +
                        escapeHtml(imageSrc) +
                        '" alt="">' +
                        '<div class="admin-related__meta">' +
                        '<p class="admin-related__name">' +
                        escapeHtml(product.name) +
                        inactiveBadge +
                        '</p>' +
                        '<p class="admin-related__price">' +
                        escapeHtml(formatPrice(product.price)) +
                        '</p>' +
                        '</div>' +
                        '<span class="admin-related__add-label">افزودن</span>' +
                        '</button>'
                    );
                })
                .join('');
        }

        function addProduct(id) {
            id = parseInt(id, 10);

            if (!id || isSelected(id) || !productForId(id)) {
                return;
            }

            if (selected.length >= maxItems) {
                setMaxAlert('حداکثر ' + formatCount(maxItems) + ' محصول مرتبط قابل انتخاب است.');
                return;
            }

            selected.push(id);
            renderSelected();
            renderResults(searchInput ? searchInput.value : '');
        }

        function removeProduct(id) {
            id = parseInt(id, 10);
            selected = selected.filter(function (itemId) {
                return itemId !== id;
            });
            renderSelected();
            renderResults(searchInput ? searchInput.value : '');
        }

        function moveProduct(index, direction) {
            var target = direction === 'up' ? index - 1 : index + 1;

            if (target < 0 || target >= selected.length) {
                return;
            }

            var temp = selected[index];
            selected[index] = selected[target];
            selected[target] = temp;
            renderSelected();
        }

        function reorderByDrop(fromIndex, toIndex) {
            if (fromIndex === null || toIndex === null || fromIndex === toIndex) {
                return;
            }

            var item = selected.splice(fromIndex, 1)[0];
            selected.splice(toIndex, 0, item);
            renderSelected();
        }

        if (searchInput) {
            searchInput.addEventListener('input', function () {
                renderResults(searchInput.value);
            });
        }

        if (resultsEl) {
            resultsEl.addEventListener('click', function (event) {
                var button = event.target.closest('[data-related-add]');

                if (!button) {
                    return;
                }

                addProduct(button.getAttribute('data-related-add'));
            });
        }

        if (selectedEl) {
            selectedEl.addEventListener('click', function (event) {
                var removeBtn = event.target.closest('[data-related-remove]');

                if (removeBtn) {
                    var item = removeBtn.closest('[data-related-selected-item]');
                    var index = item ? parseInt(item.getAttribute('data-index'), 10) : -1;

                    if (index >= 0 && selected[index]) {
                        removeProduct(selected[index]);
                    }

                    return;
                }

                var moveBtn = event.target.closest('[data-related-move]');

                if (moveBtn) {
                    var row = moveBtn.closest('[data-related-selected-item]');
                    var rowIndex = row ? parseInt(row.getAttribute('data-index'), 10) : -1;
                    var dir = moveBtn.getAttribute('data-related-move');

                    if (rowIndex >= 0) {
                        moveProduct(rowIndex, dir);
                    }
                }
            });

            selectedEl.addEventListener('dragstart', function (event) {
                var item = event.target.closest('[data-related-selected-item]');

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

            selectedEl.addEventListener('dragend', function (event) {
                var item = event.target.closest('[data-related-selected-item]');

                if (item) {
                    item.classList.remove('is-dragging');
                }

                dragIndex = null;
                selectedEl.querySelectorAll('[data-related-selected-item]').forEach(function (row) {
                    row.classList.remove('is-drop-target');
                });
            });

            selectedEl.addEventListener('dragover', function (event) {
                event.preventDefault();
                var target = event.target.closest('[data-related-selected-item]');

                selectedEl.querySelectorAll('[data-related-selected-item]').forEach(function (row) {
                    row.classList.remove('is-drop-target');
                });

                if (target) {
                    target.classList.add('is-drop-target');
                }
            });

            selectedEl.addEventListener('drop', function (event) {
                event.preventDefault();
                var target = event.target.closest('[data-related-selected-item]');

                if (!target) {
                    return;
                }

                var toIndex = parseInt(target.getAttribute('data-index'), 10);
                var fromIndex = dragIndex;

                if (fromIndex === null && event.dataTransfer) {
                    fromIndex = parseInt(event.dataTransfer.getData('text/plain'), 10);
                }

                reorderByDrop(fromIndex, toIndex);
            });
        }

        if (form) {
            form.addEventListener('submit', function () {
                syncInputs();
            });
        }

        renderSelected();
        renderResults('');
    });
})();