<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title ?? 'Ngọc Rồng Bá Khí - Game 2D Đỉnh Cao') ?></title>
    <link rel="icon" type="image/jpeg" href="/images/bakhi_meme.jpg">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        :root {
            --ice-cyan: #00f0ff;
            --ice-blue: #38bdf8;
            --ice-deep: #0284c7;
            --ice-glow: rgba(0, 240, 255, 0.6);
            --bg-dark: #050b14;
            --card-glass: rgba(10, 20, 36, 0.8);
            --card-border: rgba(0, 240, 255, 0.25);
            --text-main: #f0fdf4;
            --text-muted: #94a3b8;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: 'Montserrat', sans-serif;
            background: #030712 radial-gradient(ellipse at 50% -20%, #0c2d48 0%, #030712 85%);
            color: var(--text-main);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            position: relative;
            overflow-x: hidden;
        }

        /* Canvas hiệu ứng sương tuyết băng giá */
        #snow-canvas {
            position: fixed;
            top: 0;
            left: 0;
            width: 100vw;
            height: 100vh;
            pointer-events: none;
            z-index: 1;
        }

        /* Thanh điều hướng Navbar phong cách Hàn Băng */
        .navbar {
            background: rgba(5, 11, 20, 0.85);
            backdrop-filter: blur(16px);
            border-bottom: 1px solid var(--card-border);
            box-shadow: 0 4px 30px rgba(0, 240, 255, 0.1);
            position: sticky;
            top: 0;
            z-index: 1000;
            padding: 12px 24px;
        }
        .nav-container {
            max-width: 1140px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .nav-brand {
            display: flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
            color: #fff;
            font-weight: 900;
            font-size: 1.3rem;
            letter-spacing: 0.5px;
        }
        .nav-brand img {
            width: 44px;
            height: 44px;
            border-radius: 50%;
            border: 2px solid var(--ice-cyan);
            box-shadow: 0 0 15px var(--ice-cyan);
            animation: ice-pulse 3s infinite alternate;
        }
        .brand-text {
            background: linear-gradient(135deg, #ffffff 20%, #7dd3fc 60%, #00f0ff 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            text-shadow: 0 0 20px rgba(0, 240, 255, 0.4);
            font-weight: 900;
            text-transform: uppercase;
        }

        @keyframes ice-pulse {
            0% { box-shadow: 0 0 10px rgba(0, 240, 255, 0.5); transform: scale(1); }
            100% { box-shadow: 0 0 25px rgba(0, 240, 255, 0.9), 0 0 45px rgba(56, 189, 248, 0.5); transform: scale(1.04); }
        }

        .nav-links { display: flex; align-items: center; gap: 16px; list-style: none; }
        .nav-links a {
            text-decoration: none;
            color: #cbd5e1;
            font-size: 0.95rem;
            font-weight: 700;
            padding: 8px 14px;
            border-radius: 8px;
            transition: all 0.25s;
            display: flex;
            align-items: center;
            gap: 7px;
        }
        .nav-links a:hover, .nav-links a.active {
            color: var(--ice-cyan);
            background: rgba(0, 240, 255, 0.08);
            text-shadow: 0 0 10px var(--ice-cyan);
        }

        /* Nút phong cách Laser Bá Khí */
        .btn-ice {
            background: linear-gradient(135deg, #00f2fe 0%, #4facfe 100%);
            color: #030712 !important;
            padding: 9px 18px;
            border-radius: 10px;
            font-weight: 800 !important;
            box-shadow: 0 0 20px rgba(0, 240, 255, 0.5);
            transition: all 0.25s;
            border: none;
            text-shadow: none !important;
        }
        .btn-ice:hover {
            transform: translateY(-2px);
            box-shadow: 0 0 30px rgba(0, 240, 255, 0.9), 0 0 50px rgba(79, 172, 254, 0.6);
            color: #000 !important;
        }

        .btn-mod {
            background: linear-gradient(135deg, #818cf8 0%, #c084fc 100%);
            color: #fff !important;
            padding: 8px 16px;
            border-radius: 10px;
            font-weight: 800 !important;
            box-shadow: 0 0 15px rgba(192, 132, 252, 0.5);
        }

        .main-wrapper {
            flex: 1;
            max-width: 1140px;
            width: 100%;
            margin: 32px auto;
            padding: 0 16px;
            position: relative;
            z-index: 10;
        }

        /* Thông báo Alert */
        .alert {
            padding: 14px 20px;
            border-radius: 12px;
            margin-bottom: 24px;
            font-weight: 700;
            font-size: 0.95rem;
            display: flex;
            align-items: center;
            gap: 12px;
            backdrop-filter: blur(10px);
        }
        .alert-success {
            background: rgba(16, 185, 129, 0.15);
            border: 1px solid #10b981;
            color: #6ee7b7;
            box-shadow: 0 0 15px rgba(16, 185, 129, 0.2);
        }
        .alert-error {
            background: rgba(239, 68, 68, 0.15);
            border: 1px solid #ef4444;
            color: #fca5a5;
            box-shadow: 0 0 15px rgba(239, 68, 68, 0.2);
        }

        /* Footer */
        .footer {
            background: rgba(3, 7, 18, 0.95);
            border-top: 1px solid var(--card-border);
            text-align: center;
            padding: 28px 20px;
            color: var(--text-muted);
            font-size: 0.88rem;
            position: relative;
            z-index: 10;
        }
        .footer a { color: var(--ice-cyan); text-decoration: none; font-weight: 700; }

        @media (max-width: 768px) {
            .nav-container { flex-direction: column; gap: 14px; }
            .nav-links { flex-wrap: wrap; justify-content: center; gap: 8px; }
        }
    </style>
</head>
<body>
    <!-- Canvas Tuyết Băng Rơi Lấp Lánh -->
    <canvas id="snow-canvas"></canvas>

    <header class="navbar">
        <div class="nav-container">
            <a href="<?= url('/') ?>" class="nav-brand">
                <img src="/images/bakhi_meme.jpg" alt="Bá Khí Logo">
                <span class="brand-text">NGỌC RỒNG BÁ KHÍ</span>
            </a>
            <ul class="nav-links">
                <li><a href="<?= url('/') ?>"><i class="fa-solid fa-snowflake"></i> Trang Chủ</a></li>
                <li><a href="<?= url('/tai-ve') ?>"><i class="fa-solid fa-download"></i> Tải Game</a></li>
                <li><a href="<?= url('/bxh') ?>"><i class="fa-solid fa-trophy"></i> Bảng Xếp Hạng</a></li>
                <?php if (\App\Core\Auth::check()): ?>
                    <?php if (\App\Core\Auth::isMod()): ?>
                        <li><a href="<?= url('/admin') ?>" class="btn-mod"><i class="fa-solid fa-shield-halved"></i> Quản Trị</a></li>
                    <?php endif; ?>
                    <li><a href="<?= url('/tai-khoan') ?>" class="btn-ice"><i class="fa-solid fa-user-ninja"></i> <?= htmlspecialchars(\App\Core\Auth::user()['username']) ?></a></li>
                    <li><a href="<?= url('/dang-xuat') ?>" style="color:#f87171;"><i class="fa-solid fa-power-off"></i> Thoát</a></li>
                <?php else: ?>
                    <li><a href="<?= url('/dang-nhap') ?>"><i class="fa-solid fa-arrow-right-to-bracket"></i> Đăng Nhập</a></li>
                    <li><a href="<?= url('/dang-ky') ?>" class="btn-ice"><i class="fa-solid fa-user-plus"></i> Đăng Ký Ngay</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </header>

    <main class="main-wrapper">
        <?php if (!empty($success)): ?>
            <div class="alert alert-success"><i class="fa-solid fa-circle-check"></i> <?= htmlspecialchars($success) ?></div>
        <?php endif; ?>
        <?php if (!empty($error)): ?>
            <div class="alert alert-error"><i class="fa-solid fa-triangle-exclamation"></i> <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?= $content ?>
    </main>

    <footer class="footer">
        <p>&copy; <?= date('Y') ?> <strong style="color:var(--ice-cyan);">NGỌC RỒNG BÁ KHÍ</strong>. Máy chủ Game 2D phong cách BÁ KHÍ cực lạnh - cực cuốn.</p>
        <p style="margin-top:6px;">Chơi game điều độ dưới 180 phút mỗi ngày. Chúc các cư dân trải nghiệm Bá Khí thăng hoa!</p>
    </footer>

    <!-- Script tạo hiệu ứng hạt băng tuyết lấp lánh nhẹ nhàng -->
    <script>
        (function() {
            const canvas = document.getElementById('snow-canvas');
            const ctx = canvas.getContext('2d');
            let width = canvas.width = window.innerWidth;
            let height = canvas.height = window.innerHeight;

            window.addEventListener('resize', () => {
                width = canvas.width = window.innerWidth;
                height = canvas.height = window.innerHeight;
            });

            const flakes = [];
            const count = Math.min(width / 16, 75);

            for (let i = 0; i < count; i++) {
                flakes.push({
                    x: Math.random() * width,
                    y: Math.random() * height,
                    r: Math.random() * 2.5 + 0.8,
                    d: Math.random() * 1.5 + 0.5,
                    o: Math.random() * 0.7 + 0.2
                });
            }

            function render() {
                ctx.clearRect(0, 0, width, height);
                for (let i = 0; i < flakes.length; i++) {
                    const f = flakes[i];
                    ctx.beginPath();
                    ctx.arc(f.x, f.y, f.r, 0, Math.PI * 2);
                    ctx.fillStyle = `rgba(0, 240, 255, ${f.o})`;
                    ctx.shadowBlur = 6;
                    ctx.shadowColor = '#00f0ff';
                    ctx.fill();

                    f.y += f.d;
                    f.x += Math.sin(f.y * 0.01) * 0.5;

                    if (f.y > height) {
                        f.y = -5;
                        f.x = Math.random() * width;
                    }
                }
                requestAnimationFrame(render);
            }
            render();
        })();
    </script>
</body>
</html>
