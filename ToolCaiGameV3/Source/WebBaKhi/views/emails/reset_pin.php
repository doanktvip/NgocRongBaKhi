<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cảnh báo gỡ mã PIN — <?= e($brand) ?></title>
</head>
<body style="margin:0;padding:0;background-color:#0b0f17;font-family:'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#e5e7eb;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#0b0f17;padding:36px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:540px;background-color:#131a26;border:1px solid #243044;border-radius:16px;overflow:hidden;">
                    <tr>
                        <td style="background:linear-gradient(135deg,#dc2626 0%,#991b1b 100%);padding:24px 32px;text-align:center;">
                            <div style="font-size:20px;font-weight:800;letter-spacing:0.6px;color:#ffffff;text-transform:uppercase;">
                                <?= e($brand) ?>
                            </div>
                            <div style="margin-top:4px;font-size:13px;color:rgba(255,255,255,0.9);">
                                Cảnh báo bảo mật tài khoản
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:30px 32px 24px;">
                            <h1 style="margin:0 0 14px;font-size:19px;font-weight:700;color:#ffffff;">
                                Yêu cầu gỡ mã PIN bảo vệ
                            </h1>
                            <p style="margin:0 0 14px;font-size:15px;line-height:1.65;color:#cbd5e1;">
                                Xin chào <strong style="color:#ffffff;"><?= e($username) ?></strong>,
                            </p>
                            <p style="margin:0 0 20px;font-size:15px;line-height:1.65;color:#cbd5e1;">
                                Tài khoản của bạn vừa gửi yêu cầu <strong>gỡ mã PIN</strong>. Để đảm bảo an toàn, mã PIN sẽ chỉ được phép gỡ sau
                                <strong style="color:#fbbf24;"><?= (int) $cooldownHours ?> giờ</strong> (dự kiến lúc <strong><?= e($resetAtText) ?></strong>).
                            </p>
                            <div style="background-color:#0e141f;border:1px solid #243044;border-radius:10px;padding:16px;margin-bottom:22px;">
                                <p style="margin:0 0 14px;font-size:13px;line-height:1.6;color:#fca5a5;">
                                    Nếu <strong>KHÔNG PHẢI BẠN</strong> thực hiện yêu cầu này, hãy bấm nút bên dưới để hủy ngay lập tức:
                                </p>
                                <div style="text-align:center;">
                                    <a href="<?= e($cancelUrl) ?>"
                                       target="_blank"
                                       style="display:inline-block;background:#dc2626;color:#ffffff;text-decoration:none;font-size:14px;font-weight:700;padding:12px 28px;border-radius:8px;">
                                        Hủy yêu cầu gỡ mã PIN
                                    </a>
                                </div>
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:18px 32px;border-top:1px solid #1f293a;text-align:center;font-size:12px;color:#64748b;">
                            &copy; <?= date('Y') ?> <?= e($brand) ?>. Email được gửi tự động, vui lòng không trả lời.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
