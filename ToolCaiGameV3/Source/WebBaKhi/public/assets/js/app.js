/**
 * Main Web App JavaScript - Ngọc Rồng Ba Khí
 */
document.addEventListener('DOMContentLoaded', () => {
    // 1. Tự động highlight liên kết đang active trong header menu
    const currentPath = window.location.pathname;
    document.querySelectorAll('.nav-links a').forEach((link) => {
        const href = link.getAttribute('href');
        if (href && (href === currentPath || (href !== '/' && currentPath.startsWith(href)))) {
            link.classList.add('active');
        }
    });

    // 2. Tự động ẩn thông báo flash sau 6 giây
    const alerts = document.querySelectorAll('.alert');
    if (alerts.length > 0) {
        setTimeout(() => {
            alerts.forEach((al) => {
                al.style.transition = 'opacity 0.5s ease';
                al.style.opacity = '0';
                setTimeout(() => al.remove(), 500);
            });
        }, 6000);
    }
});
