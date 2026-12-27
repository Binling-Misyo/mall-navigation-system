<?php

declare(strict_types=1);

namespace App\Core;

/**
 * HTTP 请求封装：统一读取方法、路径、参数与上传文件
 */
class Request
{
    private static ?array $jsonBody = null;

    public static function method(): string
    {
        return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    }

    /** 仅取 URL 路径部分，如 /api/merchants/3 */
    public static function path(): string
    {
        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        $path = parse_url($uri, PHP_URL_PATH);
        return is_string($path) ? rtrim($path, '/') ?: '/' : '/';
    }

    /** JSON 请求体（缓存解析结果） */
    public static function json(): array
    {
        if (self::$jsonBody === null) {
            $raw = file_get_contents('php://input');
            $data = json_decode($raw === false ? '' : $raw, true);
            self::$jsonBody = is_array($data) ? $data : [];
        }
        return self::$jsonBody;
    }

    /** 统一取参：JSON body 优先，其次表单 POST / GET query */
    public static function input(string $key, mixed $default = null): mixed
    {
        $json = self::json();
        if (array_key_exists($key, $json)) {
            return $json[$key];
        }
        if (array_key_exists($key, $_POST)) {
            return $_POST[$key];
        }
        if (array_key_exists($key, $_GET)) {
            return $_GET[$key];
        }
        return $default;
    }

    public static function query(string $key, mixed $default = null): mixed
    {
        return $_GET[$key] ?? $default;
    }

    public static function intQuery(string $key, int $default): int
    {
        $value = filter_var($_GET[$key] ?? null, FILTER_VALIDATE_INT);
        return $value === false || $value === null ? $default : $value;
    }

    /** 单个上传文件，未上传返回 null */
    public static function file(string $key): ?array
    {
        $file = $_FILES[$key] ?? null;
        if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        return $file;
    }

    /** 多文件上传（字段名形如 images[]），返回文件数组 */
    public static function files(string $key): array
    {
        $files = $_FILES[$key] ?? null;
        if (!is_array($files) || !isset($files['name'])) {
            return [];
        }
        if (!is_array($files['name'])) {
            return self::file($key) === null ? [] : [$files];
        }
        $result = [];
        foreach ($files['name'] as $index => $name) {
            if (($files['error'][$index] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            $result[] = [
                'name'     => $name,
                'type'     => $files['type'][$index] ?? '',
                'tmp_name' => $files['tmp_name'][$index] ?? '',
                'error'    => $files['error'][$index] ?? UPLOAD_ERR_NO_FILE,
                'size'     => $files['size'][$index] ?? 0,
            ];
        }
        return $result;
    }
}
