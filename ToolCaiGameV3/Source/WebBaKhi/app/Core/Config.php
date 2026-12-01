<?php

namespace App\Core;

class Config
{
    private static ?array $data = null;

    public static function all(): array
    {
        if (self::$data !== null) {
            return self::$data;
        }

        $file = dirname(__DIR__, 2) . '/config/app.json';
        if (!is_file($file)) {
            self::$data = [];
            return self::$data;
        }

        $raw = @file_get_contents($file);
        $decoded = is_string($raw) ? json_decode($raw, true) : null;
        self::$data = is_array($decoded) ? $decoded : [];

        return self::$data;
    }

    public static function get(string $key, $default = null)
    {
        $segments = explode('.', $key);
        $value = self::all();

        foreach ($segments as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return $default;
            }
            $value = $value[$segment];
        }

        return $value;
    }
}
