<?php

namespace App\Services;

use App\Core\Logger;
use Exception;

class MailService
{
    /**
     * Gửi liên kết đặt lại mật khẩu
     */
    public function sendPasswordResetLink(string $toEmail, string $username, string $resetToken): bool
    {
        $resetUrl = url("/reset-password?token=" . urlencode($resetToken));
        $subject = "[Ngọc Rồng Ba Khí] Yêu cầu đặt lại mật khẩu tài khoản: {$username}";
        
        $message = "Xin chào {$username},\n\n";
        $message .= "Hệ thống nhận được yêu cầu đặt lại mật khẩu cho tài khoản của bạn tại Ngọc Rồng Ba Khí.\n";
        $message .= "Để tạo mật khẩu mới, vui lòng nhấp vào liên kết dưới đây (có hiệu lực trong 30 phút):\n\n";
        $message .= "{$resetUrl}\n\n";
        $message .= "Nếu bạn không thực hiện yêu cầu này, vui lòng bỏ qua thư này.\n";
        $message .= "Trân trọng,\nBQT Ngọc Rồng Ba Khí";

        // Ghi log link khôi phục để dễ dàng test cục bộ ngay cả khi chưa có SMTP
        Logger::info("MailService: Gửi mã khôi phục cho {$toEmail} ({$username}) -> Link: {$resetUrl}");

        $headers = "From: no-reply@nrobakhi.com\r\n" .
                   "Reply-To: support@nrobakhi.com\r\n" .
                   "Content-Type: text/plain; charset=UTF-8\r\n" .
                   "X-Mailer: PHP/" . phpversion();

        try {
            // Thử gửi qua hàm mail chuẩn nếu server có cấu hình sendmail
            if (function_exists('mail') && ini_get('sendmail_path')) {
                @mail($toEmail, $subject, $message, $headers);
            }
            return true;
        } catch (Exception $e) {
            Logger::error("MailService Error: " . $e->getMessage());
            return false;
        }
    }
}
