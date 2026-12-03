<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>500 Debug - <?= e(get_class($exception)) ?></title>
    <style>
        body { background: #101217; color: #f3f4f6; font-family: monospace; padding: 24px; margin: 0; }
        .box { max-width: 960px; margin: 0 auto; background: #181c24; border: 1px solid #ea580c; padding: 20px; border-radius: 8px; }
        .head { display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; margin-bottom: 12px; }
        h1 { color: #ea580c; margin: 0; }
        .btn-copy {
            background: #ea580c; color: #fff; border: none; border-radius: 6px;
            padding: 8px 14px; font-family: inherit; font-size: 13px; font-weight: 700; cursor: pointer;
        }
        .btn-copy:hover { background: #f97316; }
        pre { background: #0b0d11; padding: 14px; overflow: auto; border-radius: 4px; color: #f59e0b; line-height: 1.5; }
    </style>
</head>
<body>
    <?php
        $debugText = "500 — " . get_class($exception) . "\n"
            . "Thông báo: " . $exception->getMessage() . "\n"
            . "Vị trí: " . $exception->getFile() . " (Dòng " . (int) $exception->getLine() . ")\n\n"
            . "Stack Trace:\n" . $exception->getTraceAsString();
    ?>
    <div class="box">
        <div class="head">
            <h1>500 — <?= e(get_class($exception)) ?></h1>
            <button id="btn-copy-debug" class="btn-copy" type="button">Copy thông tin lỗi</button>
        </div>
        <p><strong>Thông báo:</strong> <?= e($exception->getMessage()) ?></p>
        <p><strong>Vị trí:</strong> <?= e($exception->getFile()) ?> (Dòng <?= (int) $exception->getLine() ?>)</p>
        <h3>Stack Trace</h3>
        <pre><?= e($exception->getTraceAsString()) ?></pre>
    </div>

    <script>
        (function () {
            const btn = document.getElementById('btn-copy-debug');
            if (!btn) return;
            const payload = <?= json_encode($debugText, JSON_UNESCAPED_UNICODE) ?>;

            btn.addEventListener('click', function () {
                const done = function () {
                    btn.textContent = 'Đã copy!';
                    setTimeout(function () { btn.textContent = 'Copy thông tin lỗi'; }, 2000);
                };

                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(payload).then(done);
                    return;
                }

                const ta = document.createElement('textarea');
                ta.value = payload;
                ta.style.position = 'fixed';
                ta.style.opacity = '0';
                document.body.appendChild(ta);
                ta.select();
                document.execCommand('copy');
                document.body.removeChild(ta);
                done();
            });
        })();
    </script>
</body>
</html>
