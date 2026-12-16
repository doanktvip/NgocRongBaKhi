(function () {
    const cfgEl = document.getElementById('item-options-config');
    const cfg   = cfgEl ? JSON.parse(cfgEl.textContent || '{}') : {};

    const createAction = cfg.createAction || '/admin/item-options';
    const updateBase   = cfg.updateBase || '/admin/item-options/';
    const iconBase     = cfg.iconBase || '/admin/items/icon/x2/';
    const itemEditBase = cfg.itemEditBase || '/admin/items/';

    const formModal   = document.getElementById('optFormModal');
    const itemsModal  = document.getElementById('optItemsModal');
    const formEl      = document.getElementById('optTemplateForm');
    const formTitle   = document.getElementById('optFormModalTitle');
    const submitBtn   = document.getElementById('optFormSubmitBtn');
    const idInput     = document.getElementById('opt-form-id');
    const typeInput   = document.getElementById('opt-form-type');
    const nameInput   = document.getElementById('opt-form-name');

    const itemsTitle  = document.getElementById('optItemsModalTitle');
    const itemsBody   = document.getElementById('optItemsModalBody');

    function esc(s) {
        return String(s == null ? '' : s)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;')
            .replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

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

        const copyBtn = e.target.closest('.js-opt-copy-id');
        if (copyBtn) {
            const val = copyBtn.getAttribute('data-copy-id') || '';
            if (!val) return;
            const done = function () {
                const orig = copyBtn.textContent;
                copyBtn.textContent = '✓';
                setTimeout(function () { copyBtn.textContent = orig; }, 1200);
            };
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(val).then(done);
            } else {
                const ta = document.createElement('textarea');
                ta.value = val;
                ta.style.position = 'fixed';
                ta.style.opacity = '0';
                document.body.appendChild(ta);
                ta.select();
                document.execCommand('copy');
                document.body.removeChild(ta);
                done();
            }
            return;
        }

        const createBtn = e.target.closest('.js-opt-open-create');
        if (createBtn && formEl) {
            formEl.action = createAction;
            formTitle.textContent = 'Thêm chỉ số mới';
            submitBtn.textContent = 'Thêm chỉ số';
            idInput.value = createBtn.getAttribute('data-next-id') || '0';
            idInput.readOnly = false;
            typeInput.value = '0';
            nameInput.value = '';
            openModal(formModal);
            setTimeout(function () { nameInput.focus(); }, 60);
            return;
        }

        const editBtn = e.target.closest('.js-opt-open-edit');
        if (editBtn && formEl) {
            const id = editBtn.getAttribute('data-id') || '0';
            formEl.action = updateBase + encodeURIComponent(id) + '/update';
            formTitle.textContent = 'Sửa chỉ số #' + id;
            submitBtn.textContent = 'Lưu thay đổi';
            idInput.value = id;
            idInput.readOnly = true;
            typeInput.value = editBtn.getAttribute('data-type') || '0';
            nameInput.value = editBtn.getAttribute('data-name') || '';
            openModal(formModal);
            setTimeout(function () { nameInput.focus(); }, 60);
            return;
        }

        const showItemsBtn = e.target.closest('.js-opt-show-items');
        if (showItemsBtn && itemsBody) {
            const id = showItemsBtn.getAttribute('data-id') || '0';
            const name = showItemsBtn.getAttribute('data-name') || '';
            itemsTitle.textContent = '#' + id + ' — ' + name;
            itemsBody.innerHTML = '<p class="text-muted" style="margin: 12px 0;">Đang tải danh sách vật phẩm...</p>';
            openModal(itemsModal);

            try {
                const res = await fetch(updateBase + encodeURIComponent(id) + '/items', {
                    headers: { 'Accept': 'application/json' }
                });
                const data = await res.json();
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
                        +   '<div class="gc-icon-box">' + imgHtml + '</div>'
                        +   '<div>'
                        +     '<div><strong>' + esc(it.name) + '</strong> <span class="text-muted tabular">(#' + esc(it.id) + ')</span></div>'
                        +     '<div class="text-muted" style="font-size: 0.78rem;">Tham số mặc định: <strong style="color: #fbbf24;">' + esc(it.param) + '</strong></div>'
                        +   '</div>'
                        + '</div>'
                        + '<a class="btn btn--ghost opt-btn-sm" href="' + esc(itemEditBase + encodeURIComponent(String(it.id)) + '/edit#options') + '">Sửa item &rarr;</a>'
                        + '</div>';
                }).join('') + '</div>';
            } catch (err) {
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
