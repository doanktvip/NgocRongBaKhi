<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Logger;
use Throwable;

class MailService
{
    public static function send(string $toEmail, string $subject, string $htmlBody): bool
    {
        $fromEmail = (string) env('MAIL_FROM_ADDRESS', 'noreply@nrobakhi.com');
        $fromName  = (string) config('brand.name', 'Ngọc Rồng Bá Khí');
        $smtpHost  = trim((string) env('MAIL_HOST', ''));
        $smtpUser  = trim((string) env('MAIL_USERNAME', ''));
        $smtpPass  = (string) env('MAIL_PASSWORD', '');

        if (class_exists(\PHPMailer\PHPMailer\PHPMailer::class) && $smtpHost !== '' && $smtpUser !== '') {
            try {
                $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
                $mail->CharSet    = 'UTF-8';
                $mail->Timeout    = 10;
                $mail->isSMTP();
                $mail->Host       = $smtpHost;
                $mail->SMTPAuth   = true;
                $mail->Username   = $smtpUser;
                $mail->Password   = $smtpPass;
                $mail->Port       = (int) env('MAIL_PORT', 587);

                $encryption = strtolower((string) env('MAIL_ENCRYPTION', 'tls'));
                if ($encryption === 'ssl') {
                    $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS;
                } elseif ($encryption === 'tls') {
                    $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
                }

                $mail->setFrom($fromEmail, $fromName);
                $mail->addAddress($toEmail);
                $mail->isHTML(true);
                $mail->Subject = $subject;
                $mail->Body    = $htmlBody;
                $mail->AltBody = strip_tags($htmlBody);

                return $mail->send();
            } catch (\PHPMailer\PHPMailer\Exception $e) {
                Logger::error('PHPMailer gửi email thất bại: ' . $e->getMessage(), ['to' => $toEmail]);
                return false;
            } catch (Throwable $e) {
                Logger::error('Lỗi gửi email SMTP: ' . $e->getMessage(), ['to' => $toEmail]);
                return false;
            }
        }

        Logger::info('MailService (chưa cài vendor/PHPMailer hoặc chưa cấu hình MAIL_USERNAME) — bỏ qua gửi SMTP thực tế', [
            'to'      => $toEmail,
            'subject' => $subject,
        ]);
        return false;
    }
}
