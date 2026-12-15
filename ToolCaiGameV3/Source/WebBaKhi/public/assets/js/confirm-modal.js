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

    function closeModal() {
        backdrop.hidden = true;
        pendingForm = null;
        cancelBtn.hidden = false;
        okBtn.textContent = 'Xác nhận';
    }

    window.showAlertModal = function (message, title) {
        pendingForm = null;
        titleEl.textContent = title || 'Thông báo';
        bodyEl.textContent = message;
        cancelBtn.hidden = true;
        okBtn.textContent = 'Đóng';
        backdrop.hidden = false;
        okBtn.focus();
    };

    document.addEventListener('submit', function (e) {
        const form = e.target;
        if (!(form instanceof HTMLFormElement)) return;
        const message = form.dataset.confirm;
        if (!message) return;

        e.preventDefault();
        pendingForm = form;
        titleEl.textContent = form.dataset.confirmTitle || 'Xác nhận thao tác';
        bodyEl.textContent = message;
        cancelBtn.hidden = false;
        okBtn.textContent = 'Xác nhận';
        backdrop.hidden = false;
        okBtn.focus();
    });

    okBtn.addEventListener('click', function () {
        const form = pendingForm;
        closeModal();
        if (form) {
            form.submit();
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