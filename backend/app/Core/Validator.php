<?php

declare(strict_types=1);

namespace App\Core;

/**
 * 参数校验工具（失败抛出 400 异常）
 */
class Validator
{
    /** 取字符串并校验长度（按字符数） */
    public static function str(array $src, string $key, string $label, int $min = 1, int $max = 255, bool $required = true): ?string
    {
        $value = $src[$key] ?? null;
        if ($value === null || (is_string($value) && trim($value) === '')) {
            if ($required) {
                throw new HttpException(400, $label . '不能为空');
            }
            return null;
        }
        if (!is_string($value)) {
            throw new HttpException(400, $label . '格式错误');
        }
        $value = trim($value);
        $length = mb_strlen($value, 'UTF-8');
        if ($length < $min || $length > $max) {
            throw new HttpException(400, sprintf('%s长度需在 %d-%d 个字符之间', $label, $min, $max));
        }
        return $value;
    }

    /** 取整数并校验范围 */
    public static function int(array $src, string $key, string $label, int $min = PHP_INT_MIN, int $max = PHP_INT_MAX, bool $required = true): ?int
    {
        $value = $src[$key] ?? null;
        if ($value === null || $value === '') {
            if ($required) {
                throw new HttpException(400, $label . '不能为空');
            }
            return null;
        }
        if (!is_int($value) && !(is_string($value) && preg_match('/^-?\d+$/', $value))) {
            throw new HttpException(400, $label . '必须为整数');
        }
        $value = (int) $value;
        if ($value < $min || $value > $max) {
            throw new HttpException(400, sprintf('%s需在 %d 到 %d 之间', $label, $min, $max));
        }
        return $value;
    }

    /** 取数值（允许小数）并校验范围 */
    public static function number(array $src, string $key, string $label, float $min, float $max, bool $required = true): ?float
    {
        $value = $src[$key] ?? null;
        if ($value === null || $value === '') {
            if ($required) {
                throw new HttpException(400, $label . '不能为空');
            }
            return null;
        }
        if (!is_numeric($value)) {
            throw new HttpException(400, $label . '必须为数字');
        }
        $value = (float) $value;
        if ($value < $min || $value > $max) {
            throw new HttpException(400, sprintf('%s需在 %s 到 %s 之间', $label, $min, $max));
        }
        return $value;
    }

    /** 枚举校验 */
    public static function in(array $src, string $key, array $allowed, string $label, bool $required = true): mixed
    {
        $value = $src[$key] ?? null;
        if ($value === null || $value === '') {
            if ($required) {
                throw new HttpException(400, $label . '不能为空');
            }
            return null;
        }
        if (!in_array($value, $allowed, true)) {
            throw new HttpException(400, $label . '取值非法');
        }
        return $value;
    }

    /** 手机号（11 位，可空） */
    public static function phone(array $src, string $key, bool $required = false): ?string
    {
        $value = $src[$key] ?? null;
        if ($value === null || (is_string($value) && trim($value) === '')) {
            if ($required) {
                throw new HttpException(400, '手机号不能为空');
            }
            return null;
        }
        if (!is_string($value) || !preg_match('/^1[3-9]\d{9}$/', $value)) {
            throw new HttpException(400, '手机号格式不正确');
        }
        return $value;
    }

    /** 分页参数：返回 [page, pageSize] */
    public static function page(): array
    {
        $page = Request::intQuery('page', 1);
        $pageSize = Request::intQuery('page_size', 10);
        $page = max(1, $page);
        $pageSize = min(50, max(1, $pageSize));
        return [$page, $pageSize];
    }
}
