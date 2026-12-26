<?php

declare(strict_types=1);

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
     * Lấy sức mạnh đệ tử tại pet[1][1] trong cột player.pet.
     */
    public static function extractPetPower(?string $petJson): int
    {
        if ($petJson === null || trim($petJson) === '' || trim($petJson) === '[]') {
            return 0;
        }

        $decoded = json_decode($petJson, true);
        if (!is_array($decoded) || !isset($decoded[1])) {
            return 0;
        }

        $petPoint = is_string($decoded[1]) ? json_decode($decoded[1], true) : $decoded[1];
        if (!is_array($petPoint) || !isset($petPoint[1]) || !is_numeric($petPoint[1])) {
            return 0;
        }

        return max(0, (int) $petPoint[1]);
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

    /**
     * Đếm số thành viên từ cột JSON clan.members.
     */
    public static function countClanMembers(?string $membersJson): int
    {
        if ($membersJson === null || trim($membersJson) === '' || trim($membersJson) === '[]') {
            return 0;
        }

        $decoded = json_decode($membersJson, true);
        return is_array($decoded) ? count($decoded) : 0;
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
