<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Khôi phục mật khẩu — <?= e($brand) ?></title>
</head>
<body style="margin:0;padding:0;background-color:#0b0f17;font-family:'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#e5e7eb;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#0b0f17;padding:36px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:540px;background-color:#131a26;border:1px solid #243044;border-radius:16px;overflow:hidden;box-shadow:0 16px 40px rgba(0,0,0,0.45);">
                    <!-- Header -->
                    <tr>
                        <td style="background:linear-gradient(135deg,#ff6b00 0%,#d94e00 100%);padding:26px 32px;text-align:center;">
                            <div style="font-size:20px;font-weight:800;letter-spacing:0.6px;color:#ffffff;text-transform:uppercase;">
                                <?= e($brand) ?>
                            </div>
                            <div style="margin-top:4px;font-size:13px;color:rgba(255,255,255,0.88);">
                                Bảo mật tài khoản
                            </div>
                        </td>
                    </tr>

                    <!-- Body -->
                    <tr>
                        <td style="padding:32px 32px 24px;">
                            <h1 style="margin:0 0 14px;font-size:20px;font-weight:700;color:#ffffff;">
                                Yêu cầu đặt lại mật khẩu
                            </h1>

                            <p style="margin:0 0 14px;font-size:15px;line-height:1.65;color:#cbd5e1;">
                                Xin chào <strong style="color:#ffffff;"><?= e($username) ?></strong>,
                            </p>

                            <p style="margin:0 0 26px;font-size:15px;line-height:1.65;color:#cbd5e1;">
                                Chúng tôi vừa nhận được yêu cầu khôi phục mật khẩu cho tài khoản của bạn.
                                Nhấn vào nút bên dưới để xác nhận và tạo mật khẩu mới (hiệu lực trong
                                <strong style="color:#ff8533;"><?= (int) $minutes ?> phút</strong>):
                            </p>

                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0">
                                <tr>
                                    <td align="center" style="padding:4px 0 26px;">
                                        <a href="<?= e($resetUrl) ?>"
                                           target="_blank"
                                           style="display:inline-block;background:linear-gradient(135deg,#ff6b00 0%,#ea580c 100%);color:#ffffff;text-decoration:none;font-size:15px;font-weight:700;padding:14px 36px;border-radius:10px;letter-spacing:0.3px;">
                                            Đặt lại mật khẩu
                                        </a>
                                    </td>
                                </tr>
                            </table>

                            <div style="background-color:#0e141f;border:1px solid #243044;border-radius:10px;padding:14px 16px;">
                                <p style="margin:0 0 8px;font-size:13px;line-height:1.6;color:#94a3b8;">
                                    Nếu bạn không thực hiện yêu cầu này, mật khẩu hiện tại của bạn vẫn an toàn.
                                </p>
                                <?php if (!empty($cancelUrl)): ?>
                                    <p style="margin:0;font-size:13px;line-height:1.6;">
                                        <a href="<?= e($cancelUrl) ?>" target="_blank" style="color:#f87171;text-decoration:underline;">
                                            Không phải bạn yêu cầu? Hủy ngay yêu cầu đặt lại mật khẩu
                                        </a>
                                    </p>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>

                    <!-- Footer -->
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
