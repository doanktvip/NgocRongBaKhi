<?php

namespace App\Services;

class ContentFilter
{
    /**
     * Kiểm tra chuỗi có chứa từ ngữ vi phạm tiêu chuẩn cộng đồng hay không.
     */
    public static function containsProfanity(string $text): bool
    {
        $text = trim($text);
        if ($text === '') {
            return false;
        }

        $words = self::loadWordList();
        if ($words === []) {
            return false;
        }

        $normalized = mb_strtolower($text, 'UTF-8');
        // Loại bỏ các ký tự chèn lách luật giữa chữ cái (d.m, d*t, d-m, d_m)
        $compact = preg_replace('/[.\-_*~`]+/u', '', $normalized) ?? $normalized;
        $compact = preg_replace('/\s+/u', ' ', $compact) ?? $compact;

        foreach ($words as $word) {
            $pattern = '/(?<![\p{L}\p{N}])' . preg_quote($word, '/') . '(?![\p{L}\p{N}])/u';
            if (preg_match($pattern, $normalized) === 1 || preg_match($pattern, $compact) === 1) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return string[]
     */
    private static function loadWordList(): array
    {
        $path = dirname(__DIR__, 2) . '/config/profanity.php';
        if (!is_file($path)) {
            return [];
        }

        $list = require $path;
        if (!is_array($list)) {
            return [];
        }

        $clean = [];
        foreach ($list as $item) {
            if (is_string($item) && trim($item) !== '') {
                $clean[] = mb_strtolower(trim($item), 'UTF-8');
            }
        }

        return $clean;
    }
}
