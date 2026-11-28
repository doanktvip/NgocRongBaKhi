/**
 * Dynamic Animated Icon & Favicon - Ngọc Rồng Ba Khi
 * Tự động xoay vòng ảnh 7 Viên Ngọc Rồng (1.png -> 7.png) trên Tab trình duyệt & Header
 */
document.addEventListener('DOMContentLoaded', () => {
    // 1. Tự động nhận diện URL tuyệt đối của thư mục assets/ từ vị trí nạp script
    const script = document.querySelector('script[src*="dynamic-icon.js"]');
    let assetBase = 'assets';
    if (script && script.src) {
        assetBase = script.src.substring(0, script.src.lastIndexOf('/js'));
    }

    // 2. Danh sách 7 frame ảnh ngọc rồng
    const iconFrames = [
        assetBase + '/img/1.png',
        assetBase + '/img/2.png',
        assetBase + '/img/3.png',
        assetBase + '/img/4.png',
        assetBase + '/img/5.png',
        assetBase + '/img/6.png',
        assetBase + '/img/7.png'
    ];

    let currentFrame = 0;
    const logoElement = document.getElementById('site-logo');

    // 3. Pre-load toàn bộ 7 frame ảnh vào bộ nhớ cache của trình duyệt
    iconFrames.forEach(src => {
        const img = new Image();
        img.src = src;
    });

    // 4. Hàm cập nhật Favicon trên Tab trình duyệt (Hỗ trợ 100% Chrome, Firefox, Edge, Opera)
    function setFavicon(url) {
        // Xóa các link icon cũ để ép Chrome/Firefox render icon mới
        const oldLinks = document.querySelectorAll("link[rel*='icon']");
        oldLinks.forEach(link => link.remove());

        const newLink = document.createElement('link');
        newLink.id = 'site-favicon';
        newLink.rel = 'icon';
        newLink.type = 'image/png';
        newLink.href = url + '?v=' + currentFrame;
        document.head.appendChild(newLink);
    }

    // 5. Cập nhật xoay vòng liên tục
    function updateIcons() {
        currentFrame = (currentFrame + 1) % iconFrames.length;
        const currentSrc = iconFrames[currentFrame];

        // Cập nhật icon trên tab trình duyệt
        setFavicon(currentSrc);

        // Cập nhật logo trên thanh Header
        if (logoElement) {
            logoElement.src = currentSrc;
        }
    }

    // Chạy lần đầu ngay lập tức
    if (iconFrames.length > 0) {
        setFavicon(iconFrames[0]);
        if (logoElement) logoElement.src = iconFrames[0];
    }

    // Xoay vòng mỗi 400 mili-giây
    setInterval(updateIcons, 400);
});
