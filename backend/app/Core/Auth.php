<?php

declare(strict_types=1);

namespace App\Core;

/**
 * 会话与权限控制
 * 登录态存于 PHP Session；每次鉴权时回查数据库，确保禁用/角色变更即时生效。
 */
class Auth
{
    private static ?array $currentUser = null;
    private static bool $loaded = false;

    /** 启动会话（项目唯一入口中调用一次） */
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        session_name('PHPSESSID');
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'domain'   => '',
            'secure'   => false,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }

    /** 登录成功：重建 Session ID 并写入身份信息 */
    public static function login(array $user): void
    {
        session_regenerate_id(true);
        $_SESSION['uid'] = (int) $user['id'];
        self::$currentUser = null;
        self::$loaded = false;
    }

    public static function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], (bool) $params['secure'], (bool) $params['httponly']);
        }
        session_destroy();
        self::$currentUser = null;
        self::$loaded = true;
    }

    /** 当前登录用户（实时回查数据库；未登录/已删除返回 null） */
    public static function current(): ?array
    {
        if (self::$loaded) {
            return self::$currentUser;
        }
        self::$loaded = true;
        $uid = $_SESSION['uid'] ?? null;
        if ($uid === null || !ctype_digit((string) $uid)) {
            self::$currentUser = null;
            return null;
        }
        self::$currentUser = Database::fetchOne(
            'SELECT id, username, nickname, avatar, phone, role, status FROM users WHERE id = ?',
            'i',
            [(int) $uid]
        );
        return self::$currentUser;
    }

    public static function check(): bool
    {
        return self::current() !== null;
    }

    public static function id(): ?int
    {
        $user = self::current();
        return $user === null ? null : (int) $user['id'];
    }

    /** 要求登录且未被禁用，否则 401/403 */
    public static function requireLogin(): array
    {
        $user = self::current();
        if ($user === null) {
            throw new HttpException(401, '请先登录');
        }
        if ((int) $user['status'] !== 1) {
            throw new HttpException(403, '账号已被禁用');
        }
        return $user;
    }

    /** 要求指定角色（登录 + 角色校验），否则 401/403 */
    public static function requireRole(array $roles): array
    {
        $user = self::requireLogin();
        if (!in_array($user['role'], $roles, true)) {
            throw new HttpException(403, '无权限访问');
        }
        return $user;
    }
}
