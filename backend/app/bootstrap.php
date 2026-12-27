<?php

declare(strict_types=1);

/**
 * 应用引导：常量、配置、自动加载、时区、异常兜底
 */

define('BASE_PATH', dirname(__DIR__));

require BASE_PATH . '/app/Core/Config.php';
\App\Core\Config::load(BASE_PATH . '/config/config.php');

/** PSR-4 风格自动加载：App\ 命名空间 → app/ 目录 */
spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $relative = str_replace('\\', '/', substr($class, strlen($prefix)));
    $file = BASE_PATH . '/app/' . $relative . '.php';
    if (is_file($file)) {
        require $file;
    }
});

date_default_timezone_set('Asia/Shanghai');

header('X-Content-Type-Options: nosniff');

/** 未捕获异常统一输出 JSON 500 */
set_exception_handler(static function (\Throwable $e): void {
    error_log('[Fatal] ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    $debug = \App\Core\Config::get('app.debug') === true;
    \App\Core\Response::error(500, $debug ? $e->getMessage() : '服务器内部错误');
});
