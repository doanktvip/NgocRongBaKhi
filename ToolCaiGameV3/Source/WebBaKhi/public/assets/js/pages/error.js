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
            const retryUrl = reloadBtn.dataset.retryUrl || '';
            if (retryUrl) {
                window.location.href = retryUrl;
                return;
            }
            window.location.reload();
        });
    }

    const countdownEl = document.querySelector('[data-countdown]');
    if (countdownEl) {
        let remaining = parseInt(countdownEl.dataset.countdown || '0', 10);
        const textEl = document.querySelector('[data-countdown-text]');
        const readyLabel = reloadBtn && reloadBtn.dataset.retryUrl ? 'Quay lại thử lại' : 'Thử tải lại trang';

        if (remaining > 0) {
            const endAt = Date.now() + remaining * 1000;
            const timer = window.setInterval(() => {
                remaining = Math.max(0, Math.ceil((endAt - Date.now()) / 1000));
                countdownEl.textContent = String(remaining);

                if (reloadBtn && remaining > 0) {
                    reloadBtn.textContent = `Thử lại sau (${remaining}s)`;
                }

                if (remaining <= 0) {
                    window.clearInterval(timer);
                    if (textEl) {
                        textEl.textContent = 'Đã hết thời gian chờ. Bạn có thể thử lại ngay bây giờ.';
                    }
                    if (reloadBtn) {
                        reloadBtn.disabled = false;
                        reloadBtn.textContent = readyLabel;
                    }
                }
            }, 1000);
        }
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