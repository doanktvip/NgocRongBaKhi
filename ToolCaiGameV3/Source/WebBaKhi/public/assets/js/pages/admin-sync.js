(function () {
    'use strict';

    const form = document.getElementById('sync-selected-form');
    const allForm = document.getElementById('sync-all-form');
    const checkboxes = Array.from(document.querySelectorAll('.js-sync-module'));
    const btnSelected = document.getElementById('btn-sync-selected');

    const updateSelectedState = () => {
        if (!btnSelected) {
            return;
        }
        const checkedCount = checkboxes.filter((cb) => cb.checked).length;
        btnSelected.disabled = checkedCount === 0;
        btnSelected.textContent = checkedCount > 0
            ? `Đồng bộ mục đã chọn (${checkedCount})`
            : 'Đồng bộ mục đã chọn';
    };

    document.getElementById('btn-select-pending')?.addEventListener('click', () => {
        checkboxes.forEach((cb) => {
            cb.checked = cb.dataset.dirty === '1';
        });
        updateSelectedState();
    });

    document.getElementById('btn-select-all')?.addEventListener('click', () => {
        checkboxes.forEach((cb) => {
            cb.checked = true;
        });
        updateSelectedState();
    });

    document.getElementById('btn-select-none')?.addEventListener('click', () => {
        checkboxes.forEach((cb) => {
            cb.checked = false;
        });
        updateSelectedState();
    });

    checkboxes.forEach((cb) => cb.addEventListener('change', updateSelectedState));

    const bindLoading = (targetForm, buttonId) => {
        if (!targetForm) {
            return;
        }
        targetForm.addEventListener('submit', () => {
            const btn = document.getElementById(buttonId);
            if (btn) {
                btn.disabled = true;
                btn.textContent = 'Đang đồng bộ...';
            }
        });
    };

    bindLoading(form, 'btn-sync-selected');
    bindLoading(allForm, 'btn-sync-pending');
    updateSelectedState();
})();
