(() => {
    const backBtn = document.querySelector('[data-error-back]');
    if (backBtn) {
        backBtn.addEventListener('click', () => {
            const fallback = backBtn.dataset.fallback || '/';
            const hasSameOriginReferrer =
                document.referrer &&
                document.referrer.startsWith(window.location.origin);

            if (window.history.length > 1 && hasSameOriginReferrer) {
                window.history.back();
                return;
            }
            window.location.href = fallback;
        });
    }

    const reloadBtn = document.querySelector('[data-error-reload]');
    if (reloadBtn) {
        reloadBtn.addEventListener('click', () => {
            window.location.reload();
        });
    }

    const copyBtn = document.querySelector('[data-error-copy]');
    if (copyBtn) {
        const defaultLabel = copyBtn.textContent.trim();
        let resetTimer = null;

        const markCopied = () => {
            copyBtn.textContent = 'Đã sao chép!';
            copyBtn.classList.add('is-copied');
            clearTimeout(resetTimer);
            resetTimer = window.setTimeout(() => {
                copyBtn.textContent = defaultLabel;
                copyBtn.classList.remove('is-copied');
            }, 2000);
        };

        copyBtn.addEventListener('click', async () => {
            const text = copyBtn.dataset.errorCopy || '';
            if (!text) return;

            try {
                if (navigator.clipboard && window.isSecureContext) {
                    await navigator.clipboard.writeText(text);
                } else {
                    const helper = document.createElement('textarea');
                    helper.value = text;
                    helper.setAttribute('readonly', '');
                    helper.style.position = 'fixed';
                    helper.style.opacity = '0';
                    document.body.appendChild(helper);
                    helper.select();
                    document.execCommand('copy');
                    document.body.removeChild(helper);
                }
                markCopied();
            } catch {
                copyBtn.textContent = 'Không thể sao chép';
            }
        });
    }
})();