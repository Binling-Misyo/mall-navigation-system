<?php

declare(strict_types=1);

namespace App\Core;

/**
 * 业务/HTTP 异常
 * 由路由层统一捕获并转换为 JSON 错误响应
 */
class HttpException extends \RuntimeException
{
    public function __construct(int $code, string $message)
    {
        parent::__construct($message, $code);
    }
}
