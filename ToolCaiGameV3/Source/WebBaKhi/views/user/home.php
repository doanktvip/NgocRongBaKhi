<style>
    .ice-hero {
        background: linear-gradient(180deg, rgba(12, 35, 64, 0.75) 0%, rgba(3, 7, 18, 0.95) 100%);
        border: 1px solid rgba(0, 240, 255, 0.35);
        border-radius: 24px;
        padding: 50px 30px;
        text-align: center;
        box-shadow: 0 0 50px rgba(0, 240, 255, 0.15), inset 0 0 30px rgba(0, 240, 255, 0.05);
        margin-bottom: 36px;
        position: relative;
        overflow: hidden;
    }
    .ice-hero::before {
        content: '';
        position: absolute;
        top: -50%;
        left: -50%;
        width: 200%;
        height: 200%;
        background: radial-gradient(circle, rgba(0, 240, 255, 0.08) 0%, transparent 60%);
        pointer-events: none;
        animation: rotate-glow 15s linear infinite;
    }
    @keyframes rotate-glow {
        0% { transform: rotate(0deg); }
        100% { transform: rotate(360deg); }
    }
    .bakhi-meme-img {
        width: 130px;
        height: 130px;
        border-radius: 50%;
        border: 3px solid #00f0ff;
        box-shadow: 0 0 30px #00f0ff, 0 0 60px rgba(56, 189, 248, 0.6);
        margin-bottom: 20px;
        animation: meme-float 4s ease-in-out infinite alternate;
    }
    @keyframes meme-float {
        0% { transform: translateY(0px) scale(1); box-shadow: 0 0 25px #00f0ff; }
        100% { transform: translateY(-8px) scale(1.05); box-shadow: 0 0 45px #00f0ff, 0 0 80px rgba(0, 240, 255, 0.8); }
    }
    .ice-title {
        font-size: 2.8rem;
        font-weight: 900;
        letter-spacing: 1px;
        margin-bottom: 14px;
        text-transform: uppercase;
    }
    .ice-glow-text {
        color: #fff;
        text-shadow: 0 0 10px #00f0ff, 0 0 25px #00f0ff, 0 0 50px #38bdf8;
    }
    .ice-sub {
        font-size: 1.15rem;
        color: #94a3b8;
        max-width: 680px;
        margin: 0 auto 32px;
        line-height: 1.6;
        font-weight: 500;
    }
    .ice-badge-trend {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 6px 18px;
        background: rgba(0, 240, 255, 0.12);
        border: 1px solid #00f0ff;
        border-radius: 30px;
        color: #00f0ff;
        font-size: 0.85rem;
        font-weight: 800;
        margin-bottom: 20px;
        text-transform: uppercase;
        letter-spacing: 1px;
        box-shadow: 0 0 15px rgba(0, 240, 255, 0.3);
    }
    .btn-action-group {
        display: flex;
        justify-content: center;
        gap: 16px;
        flex-wrap: wrap;
        position: relative;
        z-index: 2;
    }
    .btn-laser {
        display: inline-flex;
        align-items: center;
        gap: 10px;
        padding: 16px 32px;
        border-radius: 14px;
        font-weight: 800;
        font-size: 1.05rem;
        text-decoration: none;
        transition: all 0.25s;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    .btn-laser-cyan {
        background: linear-gradient(135deg, #00f2fe 0%, #4facfe 100%);
        color: #030712;
        box-shadow: 0 0 25px rgba(0, 240, 255, 0.6);
    }
    .btn-laser-cyan:hover {
        transform: translateY(-3px) scale(1.02);
        box-shadow: 0 0 40px rgba(0, 240, 255, 0.9), 0 0 70px rgba(79, 172, 254, 0.6);
        color: #000;
    }
    .btn-laser-outline {
        background: rgba(15, 23, 42, 0.8);
        border: 2px solid #38bdf8;
        color: #38bdf8;
        box-shadow: 0 0 15px rgba(56, 189, 248, 0.3);
    }
    .btn-laser-outline:hover {
        background: rgba(56, 189, 248, 0.15);
        color: #fff;
        border-color: #00f0ff;
        transform: translateY(-3px);
        box-shadow: 0 0 30px rgba(0, 240, 255, 0.6);
    }
    .cards-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
        gap: 22px;
        margin-top: 20px;
    }
    .frost-card {
        background: rgba(10, 20, 36, 0.7);
        border: 1px solid rgba(0, 240, 255, 0.2);
        border-radius: 18px;
        padding: 28px 24px;
        backdrop-filter: blur(12px);
        transition: all 0.3s;
        position: relative;
        overflow: hidden;
    }
    .frost-card:hover {
        border-color: #00f0ff;
        transform: translateY(-4px);
        box-shadow: 0 10px 30px rgba(0, 240, 255, 0.2);
    }
    .frost-icon {
        width: 52px;
        height: 52px;
        background: rgba(0, 240, 255, 0.12);
        border: 1px solid #00f0ff;
        border-radius: 14px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #00f0ff;
        font-size: 1.5rem;
        margin-bottom: 18px;
        box-shadow: 0 0 15px rgba(0, 240, 255, 0.3);
    }
    .frost-card h3 {
        font-size: 1.2rem;
        font-weight: 800;
        margin-bottom: 10px;
        color: #fff;
    }
    .frost-card p {
        font-size: 0.92rem;
        color: #94a3b8;
        line-height: 1.6;
    }
</style>

<section class="ice-hero">
    <div class="ice-badge-trend"><i class="fa-solid fa-bolt"></i> TREND BÁ KHÍ TIKTOK 2026</div>
    <br>
    <img src="/images/bakhi_meme.jpg" alt="Bá Khí Meme" class="bakhi-meme-img">
    <h1 class="ice-title">NGỌC RỒNG <span class="ice-glow-text">BÁ KHÍ</span> 2D</h1>
    <p class="ice-sub">Máy chủ Ngọc Rồng phong cách <strong>BÁ KHÍ</strong> lạnh giá độc nhất vô nhị. Đồ họa mượt mà, cộng đồng đông vui, bảo mật đa luồng và chống gian lận tuyệt đối!</p>

    <div class="btn-action-group">
        <a href="<?= url('/tai-ve') ?>" class="btn-laser btn-laser-cyan">
            <i class="fa-solid fa-download"></i> TẢI GAME BÁ KHÍ NGAY
        </a>
        <a href="<?= url('/dang-ky') ?>" class="btn-laser btn-laser-outline">
            <i class="fa-solid fa-user-plus"></i> ĐĂNG KÝ MIỄN PHÍ
        </a>
    </div>
</section>

<div class="cards-grid">
    <div class="frost-card">
        <div class="frost-icon"><i class="fa-solid fa-snowflake"></i></div>
        <h3>Hàn Băng Thần Khí</h3>
        <p>Quy hoạch chuẩn hóa hơn 2.400 vật phẩm, cải trang & thú cưỡi siêu chất mang đậm phong cách Bá Khí TikTok.</p>
    </div>

    <div class="frost-card">
        <div class="frost-icon"><i class="fa-solid fa-shield-halved"></i></div>
        <h3>Chống Scam & Bảo Mật</h3>
        <p>Hệ thống giám sát giao dịch trực tiếp, ngăn chặn 100% bug dup và bảo vệ quyền lợi người chơi minh bạch.</p>
    </div>

    <div class="frost-card">
        <div class="frost-icon"><i class="fa-solid fa-trophy"></i></div>
        <h3>Đua Top Bá Vương</h3>
        <p>Đấu trường Siêu Hạng, Thách đấu Whis và Bảng xếp hạng cập nhật thời gian thực không độ trễ.</p>
    </div>

    <div class="frost-card">
        <div class="frost-icon"><i class="fa-solid fa-gem"></i></div>
        <h3>Tân Thủ Cực Khủng</h3>
        <p>Nhận ngay Giftcode khởi đầu: Thỏi vàng, Ngọc xanh và bộ trang bị tân thủ để bung xõa Bá Khí ngay khi vào game.</p>
    </div>
</div>
