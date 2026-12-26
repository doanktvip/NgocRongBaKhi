(() => {
    const script = document.currentScript;
    if (!script) {
        return;
    }

    const baseUrl = script.dataset.base || '/assets/img/';
    const count = Math.max(1, parseInt(script.dataset.count || '7', 10) || 7);
    const interval = Math.max(100, parseInt(script.dataset.interval || '1000', 10) || 1000);

    let link = document.getElementById('favicon');
    if (!link) {
        link = document.createElement('link');
        link.id = 'favicon';
        link.rel = 'icon';
        link.type = 'image/png';
        document.head.appendChild(link);
    }

    /** @type {Array<string|null>} */
    const frames = new Array(count).fill(null);
    let timerId = null;

    const currentIndex = () => Math.floor(Date.now() / interval) % count;

    const applyFrame = () => {
        const idx = currentIndex();
        const blobUrl = frames[idx];
        if (blobUrl) {
            link.href = blobUrl;
        }
    };

    const startTimer = () => {
        if (timerId !== null || document.hidden) {
            return;
        }
        applyFrame();
        timerId = window.setInterval(applyFrame, interval);
    };

    const stopTimer = () => {
        if (timerId !== null) {
            window.clearInterval(timerId);
            timerId = null;
        }
    };

    const preloadFrame = (idx) => {
        const url = `${baseUrl}${idx + 1}.png`;
        fetch(url, { cache: 'force-cache' })
            .then((res) => (res.ok ? res.blob() : null))
            .then((blob) => {
                if (!blob) {
                    return;
                }
                frames[idx] = URL.createObjectURL(blob);
                if (idx === currentIndex() && !document.hidden) {
                    link.href = frames[idx];
                }
            })
            .catch(() => {
                // Bỏ qua an toàn khi ảnh favicon lỗi mạng hoặc bị chặn
            });
    };

    for (let i = 0; i < count; i++) {
        preloadFrame(i);
    }

    document.addEventListener('visibilitychange', () => {
        if (document.hidden) {
            stopTimer();
        } else {
            startTimer();
        }
    });

    window.addEventListener('pagehide', () => {
        stopTimer();
        for (let i = 0; i < frames.length; i++) {
            if (frames[i]) {
                URL.revokeObjectURL(frames[i]);
                frames[i] = null;
            }
        }
    });

    startTimer();
})();
