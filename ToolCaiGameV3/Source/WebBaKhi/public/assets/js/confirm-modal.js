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
    }

    document.addEventListener('submit', function (e) {
        const form = e.target;
        if (!(form instanceof HTMLFormElement)) return;
        const message = form.dataset.confirm;
        if (!message) return;

        e.preventDefault();
        pendingForm = form;
        titleEl.textContent = form.dataset.confirmTitle || 'Xác nhận thao tác';
        bodyEl.textContent = message;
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
})();
