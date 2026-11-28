(function () {
    function boot() {
        const config = window.headerMenuConfig || {};
        const treeBox = document.getElementById('header-menu-tree');
        const feedback = document.getElementById('header-menu-feedback');
        const modal = document.getElementById('header-menu-modal');
        const form = document.getElementById('header-menu-form');
        const addRoot = document.getElementById('header-menu-add-root');
        const titleInput = document.getElementById('header-menu-title');
        const linkInput = document.getElementById('header-menu-link');
        const shortcut = document.getElementById('header-menu-page-shortcut');
        const modalTitle = document.getElementById('header-menu-modal-title');
        const idInput = document.getElementById('header-menu-id');
        const parentInput = document.getElementById('header-menu-parent-id');
        const sortInput = document.getElementById('header-menu-sort-order');
        const activeInput = document.getElementById('header-menu-is-active');
        const cancelButton = document.getElementById('header-menu-cancel');
        const formError = document.getElementById('header-menu-form-error');

        const required = {
            'header-menu-tree': treeBox,
            'header-menu-modal': modal,
            'header-menu-form': form,
            'header-menu-add-root': addRoot,
            'header-menu-title': titleInput,
            'header-menu-link': linkInput,
            'header-menu-page-shortcut': shortcut,
            'header-menu-id': idInput,
            'header-menu-parent-id': parentInput,
            'header-menu-sort-order': sortInput,
            'header-menu-is-active': activeInput,
            'header-menu-cancel': cancelButton,
            'header-menu-modal-title': modalTitle
        };

        const missing = Object.keys(required).filter(function (id) {
            return !required[id];
        });

        if (missing.length) {
            throw new Error('عناصر مدیریت منو در صفحه نیستند: ' + missing.join(', '));
        }

        let treeData = Array.isArray(config.tree) ? config.tree : [];

        function escapeHtml(value) {
            return String(value ?? '').replace(/[&<>"']/g, function (character) {
                return ({
                    '&': '&amp;',
                    '<': '&lt;',
                    '>': '&gt;',
                    '"': '&quot;',
                    "'": '&#39;'
                })[character];
            });
        }

        function flattenRows(nodes) {
            const rows = [];
            (nodes || []).forEach(function (item) {
                rows.push(item);
                (item.children || []).forEach(function (child) {
                    rows.push(child);
                });
            });
            return rows;
        }

        function findItem(nodes, id) {
            for (const node of nodes || []) {
                if (String(node.id) === String(id)) {
                    return node;
                }
                const found = findItem(node.children || [], id);
                if (found) {
                    return found;
                }
            }
            return null;
        }

        function showFeedback(message, isError) {
            if (!feedback) {
                return;
            }
            feedback.textContent = message;
            feedback.className = isError
                ? 'rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-700'
                : 'rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-700';
        }

        function showFormError(message) {
            if (!formError) {
                return;
            }
            if (!message) {
                formError.textContent = '';
                formError.classList.add('hidden');
                return;
            }
            formError.textContent = message;
            formError.classList.remove('hidden');
        }

        function fillParentOptions(excludeId, selectedParentId) {
            const current = excludeId ? findItem(treeData, excludeId) : null;
            const hasChildren = current && (current.children || []).length > 0;
            parentInput.innerHTML = '<option value="">آیتم اصلی (بدون والد)</option>';

            if (!hasChildren) {
                treeData.forEach(function (item) {
                    if (String(item.id) === String(excludeId)) {
                        return;
                    }
                    const option = document.createElement('option');
                    option.value = String(item.id);
                    option.textContent = item.title;
                    if (String(item.id) === String(selectedParentId || '')) {
                        option.selected = true;
                    }
                    parentInput.appendChild(option);
                });
            }

            parentInput.disabled = !!hasChildren;
        }

        function renderRow(item) {
            const isRoot = !item.parent_id;
            const active = item.is_active === true || item.is_active === 1 || item.is_active === '1';
            const urlLabel = item.url ? item.url : '—';
            const titleClass = isRoot ? '' : ' class="admin-menu-child"';
            let html = '<tr class="transition hover:bg-slate-50">';
            html += '<td class="px-6 py-4 text-sm font-medium text-slate-900"><span' + titleClass + '>' + escapeHtml(item.title) + '</span></td>';
            html += '<td class="px-6 py-4 text-sm text-slate-500" dir="ltr">' + escapeHtml(urlLabel) + '</td>';
            html += '<td class="px-6 py-4 text-sm text-slate-600">' + (isRoot ? 'آیتم اصلی' : 'زیرمنو') + '</td>';
            html += '<td class="px-6 py-4 text-sm text-slate-600">' + escapeHtml(item.sort_order ?? 0) + '</td>';
            html += '<td class="px-6 py-4"><span class="rounded-full px-2 py-1 text-xs ' + (active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500') + '">' + (active ? 'منتشر شده' : 'غیرفعال') + '</span></td>';
            html += '<td class="px-6 py-4"><div class="flex flex-wrap gap-2">';
            html += '<button type="button" class="rounded-lg border border-slate-200 px-3 py-2 text-xs" data-action="edit" data-id="' + escapeHtml(item.id) + '">ویرایش</button>';
            html += '<button type="button" class="rounded-lg border border-slate-200 px-3 py-2 text-xs" data-action="toggle" data-id="' + escapeHtml(item.id) + '">' + (active ? 'غیرفعال کردن' : 'فعال کردن') + '</button>';
            html += '<button type="button" class="rounded-lg border border-rose-200 px-3 py-2 text-xs text-rose-600" data-action="delete" data-id="' + escapeHtml(item.id) + '">حذف</button>';
            html += '</div></td></tr>';
            return html;
        }

        function renderTree() {
            const rows = flattenRows(treeData);
            let body = '';
            if (!rows.length) {
                body = '<tr><td colspan="6" class="px-6 py-12 text-center text-sm text-slate-400">هنوز آیتمی در منو ثبت نشده است.</td></tr>';
            } else {
                body = rows.map(renderRow).join('');
            }

            const tbody = document.getElementById('header-menu-table-body');
            if (tbody) {
                tbody.innerHTML = body;
                return;
            }

            treeBox.innerHTML = '<div class="overflow-hidden rounded-2xl border border-slate-200 bg-white"><div class="overflow-x-auto"><table class="w-full min-w-[720px] text-right"><thead class="border-b border-slate-200 bg-slate-50"><tr><th class="px-6 py-4 text-sm font-semibold text-slate-600">عنوان</th><th class="px-6 py-4 text-sm font-semibold text-slate-600">آدرس لینک</th><th class="px-6 py-4 text-sm font-semibold text-slate-600">نوع آیتم</th><th class="px-6 py-4 text-sm font-semibold text-slate-600">ترتیب</th><th class="px-6 py-4 text-sm font-semibold text-slate-600">وضعیت انتشار</th><th class="px-6 py-4 text-sm font-semibold text-slate-600">عملیات</th></tr></thead><tbody id="header-menu-table-body" class="divide-y divide-slate-100">' + body + '</tbody></table></div></div>';
        }

        function openModal(options) {
            options = options || {};
            form.reset();
            parentInput.disabled = false;
            showFormError('');
            idInput.value = options.id || '';
            activeInput.checked = options.isActive === undefined
                ? true
                : options.isActive === true || options.isActive === 1 || options.isActive === '1';
            titleInput.value = options.title || '';
            linkInput.value = options.link || '';
            sortInput.value = options.sortOrder === undefined || options.sortOrder === null ? '' : options.sortOrder;
            shortcut.value = '';
            modalTitle.textContent = options.id ? 'ویرایش آیتم منو' : 'افزودن آیتم منو';
            fillParentOptions(options.id, options.parentId);
            modal.hidden = false;
            modal.classList.add('is-open');
            titleInput.focus();
        }

        function closeModal() {
            modal.classList.remove('is-open');
            modal.hidden = true;
            showFormError('');
        }

        function postAction(data) {
            const body = new FormData();
            body.append('csrf_token', config.csrf || '');
            Object.keys(data).forEach(function (key) {
                if (data[key] !== undefined && data[key] !== null) {
                    body.append(key, data[key]);
                }
            });

            return fetch(config.actionsUrl, {
                method: 'POST',
                body: body,
                credentials: 'same-origin',
                headers: { 'Accept': 'application/json' }
            }).then(function (response) {
                return response.text().then(function (text) {
                    const jsonStart = text.indexOf('{');
                    const jsonText = jsonStart >= 0 ? text.slice(jsonStart) : text;
                    let payload = {};
                    try {
                        payload = JSON.parse(jsonText);
                    } catch (error) {
                        throw new Error('پاسخ سرور نامعتبر است. صفحه را تازه کنید و دوباره وارد شوید.');
                    }
                    if (!response.ok || !payload.ok) {
                        throw new Error(payload.error || 'عملیات انجام نشد.');
                    }
                    return payload;
                });
            }).then(function (payload) {
                treeData = Array.isArray(payload.tree) ? payload.tree : [];
                renderTree();
                return payload;
            });
        }

        addRoot.addEventListener('click', function (event) {
            event.preventDefault();
            openModal({ parentId: '', isActive: true });
        });

        shortcut.addEventListener('change', function () {
            if (shortcut.value) {
                linkInput.value = shortcut.value;
            }
        });

        form.addEventListener('submit', function (event) {
            event.preventDefault();
            const title = titleInput.value.trim();
            if (title === '') {
                showFormError('عنوان آیتم الزامی است.');
                titleInput.focus();
                return;
            }
            showFormError('');
            postAction({
                action: 'save',
                id: idInput.value,
                parent_id: parentInput.disabled ? '' : parentInput.value,
                title: title,
                link: linkInput.value,
                sort_order: sortInput.value,
                is_active: activeInput.checked ? '1' : '0'
            }).then(function () {
                closeModal();
                showFeedback('منو ذخیره شد.', false);
            }).catch(function (error) {
                showFormError(error.message);
                showFeedback(error.message, true);
            });
        });

        cancelButton.addEventListener('click', closeModal);
        modal.addEventListener('click', function (event) {
            if (event.target === modal) {
                closeModal();
            }
        });

        treeBox.addEventListener('click', function (event) {
            const button = event.target.closest('[data-action]');
            if (!button || !treeBox.contains(button)) {
                return;
            }

            const id = button.getAttribute('data-id');
            const action = button.getAttribute('data-action');
            const item = findItem(treeData, id);

            if (action === 'edit') {
                if (!item) {
                    showFeedback('آیتم موردنظر در فهرست فعلی پیدا نشد. صفحه را تازه کنید.', true);
                    return;
                }
                openModal({
                    id: item.id,
                    parentId: item.parent_id || '',
                    title: item.title,
                    link: item.url || item.link_value || '',
                    sortOrder: item.sort_order,
                    isActive: item.is_active
                });
                return;
            }

            if (action === 'toggle') {
                postAction({ action: 'toggle', id: id }).then(function () {
                    showFeedback('وضعیت انتشار آیتم به‌روز شد.', false);
                }).catch(function (error) {
                    showFeedback(error.message, true);
                });
                return;
            }

            if (action === 'delete') {
                if (!window.confirm('این آیتم و زیرمنوهای آن حذف می‌شوند. ادامه می‌دهید؟')) {
                    return;
                }
                postAction({ action: 'delete', id: id }).then(function () {
                    showFeedback('آیتم منو حذف شد.', false);
                }).catch(function (error) {
                    showFeedback(error.message, true);
                });
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
})();
