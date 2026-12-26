(() => {
    document.querySelectorAll('[data-toggle-password]').forEach((btn) => {
        const inputId = btn.dataset.togglePassword;
        const input = inputId ? document.getElementById(inputId) : null;
        if (!input) return;

        btn.addEventListener('click', () => {
            const isHidden = input.type === 'password';
            input.type = isHidden ? 'text' : 'password';
            btn.setAttribute('aria-pressed', isHidden ? 'true' : 'false');
            btn.setAttribute('aria-label', isHidden ? 'Ẩn mật khẩu' : 'Hiện mật khẩu');
        });
    });

    const form = document.querySelector('[data-auth-form]');
    const submitBtn = form ? form.querySelector('[data-submit-btn]') : null;

    if (form && submitBtn) {
        form.addEventListener('submit', () => {
            submitBtn.disabled = true;
            submitBtn.textContent = 'Đang xử lý...';
        });
    }
})();