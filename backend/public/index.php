<?php

declare(strict_types=1);

/**
 * 后端唯一入口（前端控制器）
 * 所有 /api/* 请求经 .htaccess 重写至此，由路由分发给控制器。
 */

require dirname(__DIR__) . '/app/bootstrap.php';

\App\Core\Auth::start();

/** @var \App\Core\Router $router */
$router = require dirname(__DIR__) . '/routes/api.php';

$router->dispatch();
