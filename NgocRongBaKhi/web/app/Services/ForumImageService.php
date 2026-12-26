<?php

declare(strict_types=1);

namespace App\Services;

class ForumImageService
{
    private const MIME_MAP = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
        'image/gif'  => 'gif',
    ];

    /**
     * Xác thực, re-encode qua GD và lưu ảnh upload cho diễn đàn.
     *
     * @param array<string, mixed>|null $file
     * @return array{ok: bool, url?: string, error?: string, status?: int}
     */
    public static function store(?array $file): array
    {
        if (empty($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'error' => 'Tải ảnh lên thất bại.', 'status' => 400];
        }

        $maxMb    = max(1, (int) config('forum.upload_max_mb', 2));
        $maxBytes = $maxMb * 1024 * 1024;
        if ((int) ($file['size'] ?? 0) > $maxBytes) {
            return ['ok' => false, 'error' => "Ảnh vượt quá giới hạn {$maxMb}MB.", 'status' => 400];
        }

        $tmpPath = (string) ($file['tmp_name'] ?? '');
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = $finfo ? (string) finfo_file($finfo, $tmpPath) : '';
        if ($finfo) {
            finfo_close($finfo);
        }

        if (!isset(self::MIME_MAP[$mime])) {
            return ['ok' => false, 'error' => 'Chỉ hỗ trợ ảnh JPG, PNG, WEBP hoặc GIF.', 'status' => 400];
        }

        $ext = self::MIME_MAP[$mime];
        $subDir = date('Y/m');
        $targetDir = dirname(__DIR__, 2) . '/public/uploads/forum/' . $subDir;
        if (!is_dir($targetDir) && !mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
            return ['ok' => false, 'error' => 'Không thể tạo thư mục lưu ảnh.', 'status' => 500];
        }

        $filename = bin2hex(random_bytes(16)) . '.' . $ext;
        $targetPath = $targetDir . '/' . $filename;

        if (!self::saveCleanImage($tmpPath, $targetPath, $ext)) {
            return ['ok' => false, 'error' => 'Không thể xử lý tệp ảnh.', 'status' => 500];
        }

        return ['ok' => true, 'url' => url('uploads/forum/' . $subDir . '/' . $filename)];
    }

    private static function saveCleanImage(string $tmpPath, string $targetPath, string $ext): bool
    {
        if ($ext === 'gif') {
            return move_uploaded_file($tmpPath, $targetPath);
        }

        if ($ext === 'jpg' && function_exists('imagecreatefromjpeg')) {
            $img = @imagecreatefromjpeg($tmpPath);
            if ($img) {
                $ok = imagejpeg($img, $targetPath, 88);
                imagedestroy($img);
                return $ok;
            }
        } elseif ($ext === 'png' && function_exists('imagecreatefrompng')) {
            $img = @imagecreatefrompng($tmpPath);
            if ($img) {
                imagealphablending($img, false);
                imagesavealpha($img, true);
                $ok = imagepng($img, $targetPath, 6);
                imagedestroy($img);
                return $ok;
            }
        } elseif ($ext === 'webp' && function_exists('imagecreatefromwebp')) {
            $img = @imagecreatefromwebp($tmpPath);
            if ($img) {
                $ok = imagewebp($img, $targetPath, 88);
                imagedestroy($img);
                return $ok;
            }
        }

        return move_uploaded_file($tmpPath, $targetPath);
    }
}
