window.escapeHtml = window.escapeHtml || function (value) {
    return String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
};

window.showToast = window.showToast || (function () {
    let timer = null;
    return function (message, durationMs) {
        let el = document.getElementById('app-toast');
        if (!el) {
            el = document.createElement('div');
            el.id = 'app-toast';
            el.className = 'app-toast';
            el.setAttribute('role', 'status');
            el.setAttribute('aria-live', 'polite');
            el.hidden = true;
            document.body.appendChild(el);
        }
        el.textContent = String(message ?? '');
        el.hidden = false;
        clearTimeout(timer);
        timer = setTimeout(() => {
            el.hidden = true;
        }, typeof durationMs === 'number' && durationMs > 0 ? durationMs : 2400);
    };
})();

(() => {
    const toggle = document.getElementById('navToggle');
    const nav = document.getElementById('siteNav');

    if (toggle && nav) {
        const setOpen = (isOpen) => {
            nav.classList.toggle('is-open', isOpen);
            toggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        };

        toggle.addEventListener('click', (e) => {
            e.stopPropagation();
            setOpen(!nav.classList.contains('is-open'));
        });

        // Bấm ra ngoài menu hoặc nhấn ESC để đóng trên mobile
        document.addEventListener('click', (e) => {
            if (nav.classList.contains('is-open') && !nav.contains(e.target) && !toggle.contains(e.target)) {
                setOpen(false);
            }
        });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && nav.classList.contains('is-open')) {
                setOpen(false);
                toggle.focus();
            }
        });

        // Tự đóng trạng thái mobile drawer khi kéo màn hình lên PC (> 1024px)
        window.matchMedia('(min-width: 1025px)').addEventListener('change', (e) => {
            if (e.matches) setOpen(false);
        });
    }

    // Account dropdown menu
    const accountBtn = document.getElementById('accountMenuBtn');
    const accountPanel = document.getElementById('accountMenu');
    if (accountBtn && accountPanel) {
        const setAccountOpen = (isOpen) => {
            accountPanel.hidden = !isOpen;
            accountBtn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        };

        accountBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            setAccountOpen(accountPanel.hidden);
        });

        accountPanel.addEventListener('click', (e) => {
            const target = e.target;
            if (target instanceof Element && target.closest('a[role="menuitem"]')) {
                setAccountOpen(false);
            }
        });

        document.addEventListener('click', (e) => {
            if (!accountPanel.hidden && !accountPanel.contains(e.target) && !accountBtn.contains(e.target)) {
                setAccountOpen(false);
            }
        });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && !accountPanel.hidden) {
                setAccountOpen(false);
                accountBtn.focus();
            }
        });
    }

    // Admin mobile slide-in drawer
    const adminToggle = document.getElementById('adminNavToggle');
    const adminClose = document.getElementById('adminNavClose');
    const adminSidebar = document.getElementById('adminSidebar');
    const adminBackdrop = document.getElementById('adminNavBackdrop');

    if (adminToggle && adminSidebar && adminBackdrop) {
        const setAdminOpen = (isOpen) => {
            adminSidebar.classList.toggle('is-open', isOpen);
            adminBackdrop.hidden = !isOpen;
            adminToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
            document.body.classList.toggle('admin-nav-open', isOpen);
        };

        adminToggle.addEventListener('click', (e) => {
            e.stopPropagation();
            setAdminOpen(!adminSidebar.classList.contains('is-open'));
        });

        if (adminClose) {
            adminClose.addEventListener('click', () => setAdminOpen(false));
        }

        adminBackdrop.addEventListener('click', () => setAdminOpen(false));

        adminSidebar.querySelectorAll('.admin-nav__link').forEach((link) => {
            link.addEventListener('click', () => setAdminOpen(false));
        });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && adminSidebar.classList.contains('is-open')) {
                setAdminOpen(false);
                adminToggle.focus();
            }
        });

        window.matchMedia('(min-width: 901px)').addEventListener('change', (e) => {
            if (e.matches) setAdminOpen(false);
        });
    }

    // Admin sidebar collapsible accordion groups
    const adminNav = document.getElementById('adminNav');
    if (adminNav) {
        adminNav.querySelectorAll('[data-admin-group-toggle]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const key = btn.getAttribute('data-admin-group-toggle');
                if (!key) return;
                const group = btn.closest('[data-admin-group]');
                const list = document.getElementById('admin-group-list-' + key);
                if (!group || !list) return;
                const nextOpen = list.hidden;
                list.hidden = !nextOpen;
                group.classList.toggle('is-open', nextOpen);
                btn.setAttribute('aria-expanded', nextOpen ? 'true' : 'false');
            });
        });
    }

    const scrollTopBtn = document.querySelector('[data-scroll-top]');
    if (scrollTopBtn) {
        scrollTopBtn.addEventListener('click', () => {
            const prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            window.scrollTo({
                top: 0,
                behavior: prefersReduced ? 'auto' : 'smooth',
            });
        });
    }

    document.addEventListener('change', (e) => {
        const target = e.target;
        if (target instanceof HTMLElement && target.classList.contains('js-auto-submit')) {
            const form = target.closest('form');
            if (form) form.submit();
        }
    });

    const handleImgError = (img) => {
        if (!(img instanceof HTMLImageElement)) return;
        if (img.hasAttribute('data-fallback-sibling')) {
            img.style.display = 'none';
            if (img.nextElementSibling instanceof HTMLElement) {
                img.nextElementSibling.style.display = 'inline-block';
            }
        } else if (img.hasAttribute('data-hide-parent-on-error') && img.parentElement instanceof HTMLElement) {
            img.parentElement.style.display = 'none';
        }
    };

    document.addEventListener('error', (e) => {
        handleImgError(e.target);
    }, true);

    document.querySelectorAll('img[data-fallback-sibling], img[data-hide-parent-on-error]').forEach((img) => {
        if (img.complete && img.naturalWidth === 0) {
            handleImgError(img);
        }
    });
})();