(function () {
    const modal = document.getElementById('giftcodeModal');
    const modalTitle = document.getElementById('giftcodeModalTitle');
    const modalBody = document.getElementById('giftcodeModalBody');
    const modalCopyBtn = modal ? modal.querySelector('.giftcode-modal__copy') : null;

    function openModal(btn) {
        if (!modal || !modalBody) return;
        const card = btn.closest('.giftcode-card');
        const tpl = card ? card.querySelector('template[data-rewards-tpl]') : null;
        if (!tpl) return;

        const code = btn.getAttribute('data-code') || '';
        modalTitle.textContent = code;
        if (modalCopyBtn) {
            modalCopyBtn.setAttribute('data-copy-code', code);
            modalCopyBtn.textContent = 'Copy mã';
        }

        modalBody.innerHTML = '';
        modalBody.appendChild(tpl.content.cloneNode(true));
        modalBody.scrollTop = 0;

        modal.classList.add('is-open');
        modal.setAttribute('aria-hidden', 'false');
        document.body.classList.add('is-modal-open');
    }

    function closeModal() {
        if (!modal || !modal.classList.contains('is-open')) return;
        modal.classList.remove('is-open');
        modal.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('is-modal-open');
    }

    document.addEventListener('click', function (e) {
        if (!(e.target instanceof Element)) return;

        const openBtn = e.target.closest('[data-open-rewards]');
        if (openBtn) {
            openModal(openBtn);
            return;
        }

        if (e.target.closest('[data-close-modal]')) {
            closeModal();
            return;
        }

        const copyBtn = e.target.closest('[data-copy-code]');
        if (!copyBtn) return;

        const code = copyBtn.getAttribute('data-copy-code') || '';
        if (!code) return;

        const done = function () {
            const orig = 'Copy mã';
            copyBtn.textContent = 'Đã sao chép ✓';
            setTimeout(function () { copyBtn.textContent = orig; }, 2000);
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

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            closeModal();
        }
    });
})();