(function () {
    const list = document.getElementById('downloads-list');
    const addBtn = document.getElementById('btn-add-download-row');
    const tpl = document.getElementById('download-row-tpl');
    if (!list || !addBtn || !tpl) {
        return;
    }

    addBtn.addEventListener('click', function () {
        const frag = tpl.content.cloneNode(true);
        list.appendChild(frag);
    });

    list.addEventListener('click', function (e) {
        const target = e.target;
        if (!(target instanceof HTMLElement)) {
            return;
        }
        const btn = target.closest('.js-remove-download-row');
        if (!btn) {
            return;
        }
        const row = btn.closest('.js-download-row');
        if (row) {
            row.remove();
        }
    });
})();
