(function () {
    const btn = document.getElementById('btn-copy-debug');
    const payloadEl = document.getElementById('debug-payload');
    if (!btn || !payloadEl) return;
    let payload = '';
    try {
        payload = JSON.parse(payloadEl.textContent || '""');
    } catch (err) {
        return;
    }

    btn.addEventListener('click', function () {
        const done = function () {
            btn.textContent = 'Đã copy!';
            setTimeout(function () { btn.textContent = 'Copy thông tin lỗi'; }, 2000);
        };

        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(payload).then(done);
            return;
        }

        const ta = document.createElement('textarea');
        ta.value = payload;
        ta.style.position = 'fixed';
        ta.style.opacity = '0';
        document.body.appendChild(ta);
        ta.select();
        document.execCommand('copy');
        document.body.removeChild(ta);
        done();
    });
})();
