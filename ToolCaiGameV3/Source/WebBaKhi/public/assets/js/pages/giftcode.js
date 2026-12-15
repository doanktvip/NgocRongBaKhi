(function () {
    document.addEventListener('click', function (e) {
        const btn = e.target instanceof Element ? e.target.closest('[data-copy-code]') : null;
        if (!btn) return;
        const code = btn.getAttribute('data-copy-code') || '';
        if (!code) return;

        const done = function () {
            const orig = btn.textContent;
            btn.textContent = 'Đã sao chép ✓';
            setTimeout(function () { btn.textContent = orig; }, 2000);
        };

        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(code).then(done);
            return;
        }

        const ta = document.createElement('textarea');
        ta.value = code;
        ta.style.position = 'fixed';
        ta.style.opacity = '0';
        document.body.appendChild(ta);
        ta.select();
        document.execCommand('copy');
        document.body.removeChild(ta);
        done();
    });
})();
