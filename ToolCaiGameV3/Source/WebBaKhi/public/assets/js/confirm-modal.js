(function () {
    const backdrop = document.getElementById('confirm-modal');
    const titleEl = document.getElementById('confirm-modal-title');
    const bodyEl = document.getElementById('confirm-modal-body');
    const okBtn = document.getElementById('confirm-modal-ok');
    const cancelBtn = document.getElementById('confirm-modal-cancel');
    if (!backdrop || !titleEl || !bodyEl || !okBtn || !cancelBtn) {
        return;
    }

    let pendingForm = null;
    let pendingCallback = null;

    function resetOkStyle() {
        okBtn.classList.remove('btn--danger');
        okBtn.classList.add('btn--primary');
    }

    function closeModal() {
        backdrop.hidden = true;
        pendingForm = null;
        pendingCallback = null;
        cancelBtn.hidden = false;
        okBtn.textContent = 'Xác nhận';
        resetOkStyle();
    }

    window.showAlertModal = function (message, title) {
        pendingForm = null;
        pendingCallback = null;
        titleEl.textContent = title || 'Thông báo';
        bodyEl.textContent = message;
        cancelBtn.hidden = true;
        okBtn.textContent = 'Đóng';
        resetOkStyle();
        backdrop.hidden = false;
        okBtn.focus();
    };

    window.showConfirmModal = function (options, onConfirm) {
        const opts = typeof options === 'string' ? { message: options } : (options || {});
        pendingForm = null;
        pendingCallback = typeof onConfirm === 'function' ? onConfirm : null;
        titleEl.textContent = opts.title || 'Xác nhận thao tác';
        bodyEl.textContent = opts.message || '';
        cancelBtn.hidden = false;
        okBtn.textContent = opts.okText || (opts.danger ? 'Xóa' : 'Xác nhận');
        if (opts.danger) {
            okBtn.classList.remove('btn--primary');
            okBtn.classList.add('btn--danger');
        } else {
            resetOkStyle();
        }
        backdrop.hidden = false;
        okBtn.focus();
    };

    document.addEventListener('submit', function (e) {
        const form = e.target;
        if (!(form instanceof HTMLFormElement)) return;
        if (form.dataset.modalConfirmed === '1') return;

        const message = form.dataset.confirm || form.dataset.bossConfirm || form.dataset.nsConfirm;
        if (!message) return;

        e.preventDefault();
        pendingForm = form;
        pendingCallback = null;

        const isLegacyDelete = Boolean(form.dataset.bossConfirm || form.dataset.nsConfirm);
        const title = form.dataset.confirmTitle
            || form.dataset.bossConfirmTitle
            || form.dataset.nsConfirmTitle
            || (isLegacyDelete ? 'Xác nhận' : 'Xác nhận thao tác');
        const isDanger = form.dataset.confirmDanger === '1' || isLegacyDelete;

        titleEl.textContent = title;
        bodyEl.textContent = message;
        cancelBtn.hidden = false;
        okBtn.textContent = form.dataset.confirmOk || (isDanger ? 'Xóa' : 'Xác nhận');
        if (isDanger) {
            okBtn.classList.remove('btn--primary');
            okBtn.classList.add('btn--danger');
        } else {
            resetOkStyle();
        }
        backdrop.hidden = false;
        okBtn.focus();
    });

    okBtn.addEventListener('click', function () {
        const form = pendingForm;
        const cb = pendingCallback;
        closeModal();
        if (form) {
            form.dataset.modalConfirmed = '1';
            form.submit();
        } else if (cb) {
            cb();
        }
    });

    cancelBtn.addEventListener('click', closeModal);

    backdrop.addEventListener('click', function (e) {
        if (e.target === backdrop) {
            closeModal();
        }
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && !backdrop.hidden) {
            closeModal();
        }
    });

    const adminPinModal = document.getElementById('admin-pin-modal');
    if (adminPinModal) {
        const adminPinInput = document.getElementById('admin-pin-input');
        const adminPinCancel = document.getElementById('admin-pin-modal-cancel');

        function openAdminPinModal() {
            adminPinModal.hidden = false;
            if (adminPinInput) {
                adminPinInput.value = '';
                adminPinInput.focus();
            }
        }

        function closeAdminPinModal() {
            adminPinModal.hidden = true;
        }

        document.addEventListener('click', function (e) {
            const trigger = e.target instanceof Element ? e.target.closest('[data-admin-pin-trigger]') : null;
            if (!trigger) return;
            e.preventDefault();
            openAdminPinModal();
        });

        if (adminPinCancel) {
            adminPinCancel.addEventListener('click', closeAdminPinModal);
        }

        adminPinModal.addEventListener('click', function (e) {
            if (e.target === adminPinModal) {
                closeAdminPinModal();
            }
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && !adminPinModal.hidden) {
                closeAdminPinModal();
            }
        });

        const params = new URLSearchParams(window.location.search);
        if (params.get('admin_pin') === '1') {
            openAdminPinModal();
            params.delete('admin_pin');
            const qs = params.toString();
            const cleanUrl = window.location.pathname + (qs ? '?' + qs : '') + window.location.hash;
            window.history.replaceState(null, '', cleanUrl);
        }
    }
})();