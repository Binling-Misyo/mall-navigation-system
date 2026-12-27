<?php

declare(strict_types=1);

namespace App\Core;

/**
 * 全局配置读取类
 * 以点号路径访问配置项，如 Config::get('db.host')
 */
class Config
{
    private static ?array $data = null;

    public static function load(string $file): void
    {
        self::$data = require $file;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        if (self::$data === null) {
            return $default;
        }
        $value = self::$data;
        foreach (explode('.', $key) as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return $default;
            }
            $value = $value[$segment];
        }
        return $value;
    }
}
