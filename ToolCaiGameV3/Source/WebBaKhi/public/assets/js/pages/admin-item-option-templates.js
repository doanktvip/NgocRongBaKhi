(function () {
    'use strict';

    const cfgEl = document.getElementById('item-options-config');
    const cfg = cfgEl ? JSON.parse(cfgEl.textContent || '{}') : {};

    const createAction = cfg.createAction || '/admin/item-options';
    const updateBase = cfg.updateBase || '/admin/item-options/';
    const iconBase = cfg.iconBase || '/admin/items/icon/x2/';
    const itemEditBase = cfg.itemEditBase || '/admin/items/';

    const formModal = document.getElementById('optFormModal');
    const itemsModal = document.getElementById('optItemsModal');
    const formEl = document.getElementById('optTemplateForm');
    const formTitle = document.getElementById('optFormModalTitle');
    const submitBtn = document.getElementById('optFormSubmitBtn');
    const idInput = document.getElementById('opt-form-id');
    const typeInput = document.getElementById('opt-form-type');
    const nameInput = document.getElementById('opt-form-name');

    const itemsTitle = document.getElementById('optItemsModalTitle');
    const itemsBody = document.getElementById('optItemsModalBody');

    const esc = window.escapeHtml || function (s) {
        return String(s ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    };

    function openModal(modal) {
        if (!modal) return;
        modal.classList.add('is-open');
        modal.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
    }

    function closeAllModals() {
        [formModal, itemsModal].forEach(function (m) {
            if (!m) return;
            m.classList.remove('is-open');
            m.setAttribute('aria-hidden', 'true');
        });
        document.body.style.overflow = '';
    }

    document.addEventListener('click', async function (e) {
        if (!(e.target instanceof Element)) return;

        if (e.target.closest('[data-opt-close]')) {
            closeAllModals();
            return;
        }

        const createBtn = e.target.closest('.js-opt-open-create');
        if (createBtn && formEl) {
            formEl.action = createAction;
            if (formTitle) formTitle.textContent = 'Thêm chỉ số mới';
            if (submitBtn) submitBtn.textContent = 'Thêm chỉ số';
            if (idInput) {
                idInput.value = createBtn.getAttribute('data-next-id') || '0';
                idInput.readOnly = false;
            }
            if (typeInput) typeInput.value = '0';
            if (nameInput) nameInput.value = '';
            openModal(formModal);
            setTimeout(function () { if (nameInput) nameInput.focus(); }, 60);
            return;
        }

        const editBtn = e.target.closest('.js-opt-open-edit');
        if (editBtn && formEl) {
            const id = editBtn.getAttribute('data-id') || '0';
            formEl.action = updateBase + encodeURIComponent(id) + '/update';
            if (formTitle) formTitle.textContent = 'Sửa chỉ số #' + id;
            if (submitBtn) submitBtn.textContent = 'Lưu thay đổi';
            if (idInput) {
                idInput.value = id;
                idInput.readOnly = true;
            }
            if (typeInput) typeInput.value = editBtn.getAttribute('data-type') || '0';
            if (nameInput) nameInput.value = editBtn.getAttribute('data-name') || '';
            openModal(formModal);
            setTimeout(function () { if (nameInput) nameInput.focus(); }, 60);
            return;
        }

        const showItemsBtn = e.target.closest('.js-opt-show-items');
        if (showItemsBtn && itemsBody) {
            const id = showItemsBtn.getAttribute('data-id') || '0';
            const name = showItemsBtn.getAttribute('data-name') || '';
            if (itemsTitle) itemsTitle.textContent = '#' + id + ' — ' + name;
            itemsBody.innerHTML = '<p class="text-muted" style="margin: 12px 0;">Đang tải danh sách vật phẩm...</p>';
            openModal(itemsModal);

            try {
                const res = await fetch(updateBase + encodeURIComponent(id) + '/items', {
                    headers: { 'Accept': 'application/json' },
                    credentials: 'same-origin'
                });
                const data = await res.json();
                if (!res.ok || !data || !data.ok) {
                    itemsBody.innerHTML = '<p class="text-muted" style="margin: 12px 0;">' + esc((data && data.message) ? data.message : 'Không tải được danh sách vật phẩm.') + '</p>';
                    return;
                }
                const list = Array.isArray(data.items) ? data.items : [];
                if (!list.length) {
                    itemsBody.innerHTML = '<p class="text-muted" style="margin: 12px 0;">Không có vật phẩm nào sử dụng chỉ số này.</p>';
                    return;
                }
                itemsBody.innerHTML = '<div class="opt-items-list">' + list.map(function (it) {
                    const iconId = Number(it.icon_id || 0);
                    const imgHtml = iconId > 0
                        ? '<img src="' + esc(iconBase + encodeURIComponent(String(iconId))) + '" alt="">'
                        : '';
                    return '<div class="opt-item-row">'
                        + '<div class="opt-item-row__left">'
                        + '<div class="gc-icon-box">' + imgHtml + '</div>'
                        + '<div>'
                        + '<div><strong>' + esc(it.name) + '</strong> <span class="text-muted tabular">(#' + esc(it.id) + ')</span></div>'
                        + '<div class="text-muted" style="font-size: 0.78rem;">Tham số mặc định: <strong style="color: #fbbf24;">' + esc(it.param) + '</strong></div>'
                        + '</div>'
                        + '</div>'
                        + '<a class="btn btn--ghost opt-btn-sm" href="' + esc(itemEditBase + encodeURIComponent(String(it.id)) + '/edit#options') + '">Sửa item &rarr;</a>'
                        + '</div>';
                }).join('') + '</div>';
            } catch (err) {
                console.error('[admin-item-option-templates] Lỗi tải danh sách vật phẩm:', err);
                itemsBody.innerHTML = '<p class="text-muted" style="margin: 12px 0;">Không tải được danh sách vật phẩm.</p>';
            }
        }
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            closeAllModals();
        }
    });
})();
