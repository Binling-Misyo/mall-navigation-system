<?php

declare(strict_types=1);

namespace App\Core;

/**
 * 统一 JSON 响应输出
 * 响应体结构：{ code, message, data }
 */
class Response
{
    public static function json(mixed $data = null, string $message = 'ok', int $code = 0, int $httpStatus = 200): never
    {
        http_response_code($httpStatus);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode(
            ['code' => $code, 'message' => $message, 'data' => $data],
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );
        exit;
    }

    public static function ok(mixed $data = null, string $message = 'ok'): never
    {
        self::json($data, $message, 0, 200);
    }

    /** 错误响应：code 与 HTTP 状态码一致（400/401/403/404/409/422/500） */
    public static function error(int $code, string $message, mixed $data = null): never
    {
        $http = ($code >= 400 && $code <= 599) ? $code : 500;
        self::json($data, $message, $code, $http);
    }

    /** 文件下载响应（CSV 等） */
    public static function download(string $filePath, string $downloadName): never
    {
        if (!is_file($filePath)) {
            self::error(500, '文件生成失败');
        }
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $downloadName . '"');
        header('Content-Length: ' . (string) filesize($filePath));
        header('Cache-Control: no-store');
        readfile($filePath);
        exit;
    }
}
