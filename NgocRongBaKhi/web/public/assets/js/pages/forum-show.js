(function () {
    const form = document.getElementById('forum-like-form');
    const btn = document.getElementById('forum-like-btn');
    if (!form || !btn) return;

    form.addEventListener('submit', async function (e) {
        e.preventDefault();
        btn.disabled = true;
        try {
            const res = await fetch(form.action, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': btn.dataset.csrfToken || '',
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                credentials: 'same-origin'
            });
            if (res.ok) {
                const data = await res.json();
                btn.classList.toggle('btn--primary', !!data.liked);
                btn.classList.toggle('btn--ghost', !data.liked);
                btn.innerHTML = (data.liked ? '❤ Đã thích' : '🤍 Thích') + ' (<span id="forum-like-count">' + Number(data.likes || 0) + '</span>)';
            }
        } catch (err) {
            form.submit();
        } finally {
            btn.disabled = false;
        }
    });
})();

(function () {
    const loadBtn = document.getElementById('forum-load-more-comments');
    const list = document.getElementById('forum-comments-list');
    if (!loadBtn || !list) return;

    loadBtn.addEventListener('click', async function () {
        loadBtn.disabled = true;
        const origText = loadBtn.textContent;
        loadBtn.textContent = 'Đang tải...';
        try {
            const url = loadBtn.dataset.url + '?offset=' + encodeURIComponent(loadBtn.dataset.offset || '0');
            const res = await fetch(url, { credentials: 'same-origin' });
            if (res.ok) {
                const data = await res.json();
                if (data.html) {
                    list.insertAdjacentHTML('beforeend', data.html);
                }
                if (data.has_more) {
                    loadBtn.dataset.offset = String(data.next_offset || 0);
                    loadBtn.textContent = origText;
                    loadBtn.disabled = false;
                } else {
                    loadBtn.remove();
                }
                return;
            }
        } catch (err) {
            // fallback
        }
        loadBtn.textContent = origText;
        loadBtn.disabled = false;
    });
})();
