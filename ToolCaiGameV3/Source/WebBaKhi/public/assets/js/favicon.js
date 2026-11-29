(() => {
    const script = document.currentScript;
    const baseUrl = script.dataset.base || '/assets/img/';
    const count = parseInt(script.dataset.count || '7', 10);
    const interval = parseInt(script.dataset.interval || '400', 10);

    let link = document.getElementById('favicon');
    if (!link) {
        link = document.createElement('link');
        link.id = 'favicon';
        link.rel = 'icon';
        link.type = 'image/png';
        document.head.appendChild(link);
    }

    const updateFavicon = () => {
        const index = (Math.floor(Date.now() / interval) % count) + 1;
        link.href = `${baseUrl}${index}.png`;
    };

    // Đặt đúng viên ngọc ngay lập tức khi vừa load trang (không bị nháy về 1.png)
    updateFavicon();
    setInterval(updateFavicon, interval);
})();