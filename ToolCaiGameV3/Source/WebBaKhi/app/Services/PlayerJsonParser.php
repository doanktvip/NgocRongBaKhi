<?php

namespace App\Services;

class PlayerJsonParser
{
    /**
     * Lấy chỉ số sức mạnh tại index [1] trong player.data_point (14 phần tử).
     */
    public static function extractPower(?string $dataPointJson): int
    {
        if ($dataPointJson === null || trim($dataPointJson) === '') {
            return 0;
        }

        $decoded = json_decode($dataPointJson, true);
        if (!is_array($decoded) || !isset($decoded[1]) || !is_numeric($decoded[1])) {
            return 0;
        }

        return max(0, (int) $decoded[1]);
    }

    /**
     * Trả về đường dẫn ảnh avatar tương ứng trong public/assets/img/avatar/.
     */
    public static function avatarPath(?int $gender, bool $isAdmin = false): string
{
    if ($isAdmin) {
        return 'img/avatar/admin.gif';
    }

    return match ($gender) {
        0 => 'img/avatar/traidat.png',
        1 => 'img/avatar/namec.png',
        2 => 'img/avatar/xayda.png',
        default => 'img/avatar/vodanh.png',
    };
}

    public static function genderLabel(?int $gender): string
    {
        return match ($gender) {
            0 => 'Trái Đất',
            1 => 'Namếc',
            2 => 'Xayda',
            default => 'Chưa tạo nhân vật',
        };
    }
}