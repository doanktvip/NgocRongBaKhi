<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="light dark">
    <meta name="supported-color-schemes" content="light dark">
    <title><?= e($heading) ?> — <?= e($brand) ?></title>
    <style>
        :root {
            color-scheme: light dark;
            supported-color-schemes: light dark;
        }
        @media (prefers-color-scheme: dark) {
            .email-bg { background-color: #0b1120 !important; }
            .email-card { background-color: #111827 !important; border-color: #1f2937 !important; }
            .email-title, .email-strong { color: #f8fafc !important; }
            .email-text { color: #cbd5e1 !important; }
            .email-note-box { background-color: #0f172a !important; border-color: #334155 !important; }
            .email-note-text { color: #94a3b8 !important; }
            .email-cancel-link { color: #f87171 !important; }
            .email-footer { border-top-color: #1f2937 !important; color: #94a3b8 !important; }
        }
        [data-ogsc] .email-bg { background-color: #0b1120 !important; }
        [data-ogsc] .email-card { background-color: #111827 !important; border-color: #1f2937 !important; }
        [data-ogsc] .email-title, [data-ogsc] .email-strong { color: #f8fafc !important; }
        [data-ogsc] .email-text { color: #cbd5e1 !important; }
        [data-ogsc] .email-note-box { background-color: #0f172a !important; border-color: #334155 !important; }
        [data-ogsc] .email-note-text { color: #94a3b8 !important; }
        [data-ogsc] .email-cancel-link { color: #f87171 !important; }
    </style>
</head>
<body class="email-bg" style="margin:0;padding:0;background-color:#f1f5f9;font-family:'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#0f172a;">
    <table role="presentation" class="email-bg" width="100%" cellspacing="0" cellpadding="0" style="background-color:#f1f5f9;padding:32px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" class="email-card" width="100%" cellspacing="0" cellpadding="0" style="max-width:560px;background-color:#ffffff;border:1px solid #e2e8f0;border-radius:16px;overflow:hidden;">
                    <tr>
                        <td bgcolor="#ea580c" style="background-color:#ea580c;padding:24px 28px;text-align:center;">
                            <div style="font-size:20px;line-height:1.35;font-weight:800;letter-spacing:0.5px;color:#ffffff;text-transform:uppercase;">
                                <?= e($brand) ?>
                            </div>
                            <div style="margin-top:4px;font-size:13px;line-height:1.4;color:#ffedd5;">
                                <?= e($subtitle ?? 'Bảo mật tài khoản') ?>
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:28px 28px 22px;">
                            <h1 class="email-title" style="margin:0 0 14px;font-size:20px;line-height:1.35;font-weight:700;color:#0f172a;">
                                <?= e($heading) ?>
                            </h1>
                            <p class="email-text" style="margin:0 0 14px;font-size:15px;line-height:1.65;color:#475569;">
                                Xin chào <strong class="email-strong" style="color:#0f172a;"><?= e($username) ?></strong>,
                            </p>
                            <div class="email-text" style="margin:0 0 24px;font-size:15px;line-height:1.65;color:#475569;">
                                <?= $messageHtml ?>
                            </div>

                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="margin-bottom:24px;">
                                <tr>
                                    <td align="center">
                                        <table role="presentation" cellspacing="0" cellpadding="0">
                                            <tr>
                                                <td bgcolor="#ea580c" style="background-color:#ea580c;border-radius:8px;">
                                                    <a href="<?= e($ctaUrl) ?>"
                                                       target="_blank"
                                                       style="display:inline-block;padding:13px 28px;font-size:15px;font-weight:700;color:#ffffff;text-decoration:none;border-radius:8px;">
                                                        <?= e($ctaLabel) ?>
                                                    </a>
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>

                            <div class="email-note-box" style="background-color:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:14px 16px;">
                                <p class="email-note-text" style="margin:0 0 8px;font-size:13px;line-height:1.6;color:#475569;">
                                    <?= e($noteText) ?>
                                </p>
                                <?php if (!empty($cancelUrl) && !empty($cancelLabel)): ?>
                                    <p style="margin:0;font-size:13px;line-height:1.6;">
                                        <a class="email-cancel-link" href="<?= e($cancelUrl) ?>" target="_blank" style="color:#dc2626;text-decoration:underline;font-weight:600;">
                                            <?= e($cancelLabel) ?>
                                        </a>
                                    </p>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td class="email-footer" style="padding:16px 28px;border-top:1px solid #e2e8f0;text-align:center;font-size:12px;color:#64748b;">
                            &copy; <?= date('Y') ?> <?= e($brand) ?>. Email được gửi tự động, vui lòng không trả lời.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
