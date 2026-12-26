(function () {
    const trigger = document.getElementById('maint-secret-trigger');
    if (!trigger) return;
    const loginUrl = trigger.getAttribute('data-login-url') || '/login';
    let clicks = 0;
    let timer = null;
    trigger.addEventListener('click', function () {
        clicks += 1;
        clearTimeout(timer);
        if (clicks >= 5) {
            window.location.href = loginUrl;
            return;
        }
        timer = setTimeout(function () { clicks = 0; }, 1500);
    });
})();
