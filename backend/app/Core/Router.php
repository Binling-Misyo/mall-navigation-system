<?php

declare(strict_types=1);

namespace App\Core;

/**
 * 极简路由（自研基础类，非第三方框架）
 * 支持 {参数} 占位符、HTTP 方法匹配、角色权限声明。
 */
class Router
{
    /** @var array<int, array{method: string, regex: string, handler: callable|array, roles: array}> */
    private array $routes = [];

    public function get(string $pattern, callable|array $handler, array $roles = []): void
    {
        $this->add('GET', $pattern, $handler, $roles);
    }

    public function post(string $pattern, callable|array $handler, array $roles = []): void
    {
        $this->add('POST', $pattern, $handler, $roles);
    }

    public function put(string $pattern, callable|array $handler, array $roles = []): void
    {
        $this->add('PUT', $pattern, $handler, $roles);
    }

    public function delete(string $pattern, callable|array $handler, array $roles = []): void
    {
        $this->add('DELETE', $pattern, $handler, $roles);
    }

    private function add(string $method, string $pattern, callable|array $handler, array $roles): void
    {
        $regex = preg_replace_callback(
            '/\{(\w+)\}/',
            static fn (array $m): string => '(?P<' . $m[1] . '>[^/]+)',
            $pattern
        );
        $this->routes[] = [
            'method'  => $method,
            'regex'   => '#^' . $regex . '$#',
            'handler' => $handler,
            'roles'   => $roles,
        ];
    }

    public function dispatch(): void
    {
        $method = Request::method();
        $path = Request::path();

        $pathMatched = false;
        foreach ($this->routes as $route) {
            if (!preg_match($route['regex'], $path, $matches)) {
                continue;
            }
            $pathMatched = true;
            if ($route['method'] !== $method && !($method === 'HEAD' && $route['method'] === 'GET')) {
                continue;
            }
            try {
                if ($route['roles'] !== []) {
                    Auth::requireRole($route['roles']);
                }
                $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
                $handler = $route['handler'];
                if (is_array($handler)) {
                    [$class, $methodName] = $handler;
                    $controller = new $class();
                    $controller->{$methodName}($params);
                } else {
                    $handler($params);
                }
                return;
            } catch (HttpException $e) {
                Response::error($e->getCode(), $e->getMessage());
            } catch (\Throwable $e) {
                error_log('[Unhandled] ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
                $debug = Config::get('app.debug') === true;
                Response::error(500, $debug ? $e->getMessage() : '服务器内部错误');
            }
        }

        if ($pathMatched) {
            Response::error(400, '请求方法不支持');
        }
        Response::error(404, '接口不存在');
    }
}
