/**
 * Dynamic Animated Icon & Favicon Cycler - Ngọc Rồng Ba Khí
 * Cycles continuously through frames 2.webp -> 9.webp
 */
(function() {
    const frameNames = ['2.webp', '3.webp', '4.webp', '5.webp', '6.webp', '7.webp', '8.webp', '9.webp'];
    const assetBase = (window.ASSET_URL || '/public/assets/img/').replace(/\/?$/, '/');
    const intervalMs = 160; // Tốc độ chuyển frame mượt mà (~6fps)

    // Preload toàn bộ các frame ảnh
    const loadedImages = [];
    frameNames.forEach((name) => {
        const img = new Image();
        img.src = assetBase + name;
        loadedImages.push(img);
    });

    let currentFrame = 0;

    // Tìm hoặc tạo link favicon trong <head>
    let favicon = document.getElementById('dynamic-favicon');
    if (!favicon) {
        favicon = document.querySelector("link[rel*='icon']");
    }
    if (!favicon) {
        favicon = document.createElement('link');
        favicon.id = 'dynamic-favicon';
        favicon.rel = 'shortcut icon';
        favicon.type = 'image/webp';
        document.head.appendChild(favicon);
    }

    // Header logo icon element
    const brandBox = document.getElementById('brand-dragon-ball');
    let brandImg = null;
    if (brandBox) {
        // Xóa canvas nếu có và thay bằng thẻ img mượt mà
        brandBox.innerHTML = '';
        brandImg = document.createElement('img');
        brandImg.src = assetBase + frameNames[0];
        brandImg.alt = 'Ngọc Rồng Ba Khí Icon';
        brandImg.style.width = '100%';
        brandImg.style.height = '100%';
        brandImg.style.objectFit = 'cover';
        brandBox.appendChild(brandImg);
    }

    // Vòng lặp chuyển đổi frame liên tục
    function animateFrame() {
        currentFrame = (currentFrame + 1) % frameNames.length;
        const currentUrl = assetBase + frameNames[currentFrame];

        // 1. Cập nhật Icon trên tab trình duyệt (Favicon)
        if (favicon) {
            favicon.href = currentUrl;
        }

        // 2. Cập nhật Icon trên thanh điều hướng Header website
        if (brandImg) {
            brandImg.src = currentUrl;
        }
    }

    // Bắt đầu vòng lặp chuyển đổi ảnh liên tục
    setInterval(animateFrame, intervalMs);
})();
