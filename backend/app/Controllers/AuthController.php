<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Captcha;
use App\Core\Crypto;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Models\User;

/**
 * 认证控制器
 *
 * 负责验证码、注册、登录、退出、当前用户、修改密码。
 * 登录 / 注册 / 改密均要求图形验证码（一次性、忽略大小写）。
 */
class AuthController
{
    /**
     * GET /api/captcha：输出图形验证码（PNG）
     */
    public function captcha(): void
    {
        Captcha::generate();
    }

    /**
     * POST /api/auth/register：注册（user/merchant），成功后自动登录
     */
    public function register(): void
    {
        $json = Request::json();

        $username = (string) Validator::str($json, 'username', '用户名', 3, 20);
        if (!preg_match('/^[A-Za-z0-9_]+$/', $username)) {
            throw new HttpException(400, '用户名只能包含字母、数字、下划线');
        }
        $password = (string) Validator::str($json, 'password', '密码', 6, 32);
        $confirm = (string) Validator::str($json, 'password_confirm', '确认密码', 6, 32);
        if ($password !== $confirm) {
            throw new HttpException(400, '两次输入的密码不一致');
        }
        $nickname = (string) Validator::str($json, 'nickname', '昵称', 1, 20);
        $phone = Validator::phone($json, 'phone');
        $role = (string) Validator::in($json, 'role', ['user', 'merchant'], '角色');

        Captcha::verify($this->captchaInput($json));

        if (User::existsByUsername($username)) {
            throw new HttpException(409, '用户名已存在');
        }

        $userId = User::create(
            $username,
            password_hash($password, PASSWORD_DEFAULT),
            $nickname,
            $phone === null ? '' : Crypto::encrypt($phone),
            $role
        );

        $user = User::findById($userId);
        Auth::login($user);
        Response::ok(User::toPublic($user), '注册成功');
    }

    /**
     * POST /api/auth/login：三角色统一登录入口
     *
     * 校验顺序：验证码（422）→ 用户名密码（401）→ 账号禁用（403）
     */
    public function login(): void
    {
        $json = Request::json();

        $username = (string) Validator::str($json, 'username', '用户名', 1, 50);
        $password = (string) Validator::str($json, 'password', '密码', 1, 64);

        Captcha::verify($this->captchaInput($json));

        $user = User::findByUsername($username);
        if ($user === null || !password_verify($password, (string) $user['password_hash'])) {
            throw new HttpException(401, '用户名或密码错误');
        }
        if ((int) $user['status'] !== 1) {
            throw new HttpException(403, '账号已被禁用');
        }

        Auth::login($user);
        Response::ok(User::toPublic($user), '登录成功');
    }

    /**
     * POST /api/auth/logout：退出登录，销毁 Session
     */
    public function logout(): void
    {
        Auth::logout();
        Response::ok(null, '已退出登录');
    }

    /**
     * GET /api/auth/me：当前登录用户信息（登录态恢复）
     */
    public function me(): void
    {
        $user = Auth::requireLogin();
        Response::ok(User::toPublic($user));
    }

    /**
     * POST /api/auth/change-password：修改密码
     *
     * 旧密码错误返回 422；新密码需 6-32 位且不同于旧密码。
     */
    public function changePassword(): void
    {
        $current = Auth::requireLogin();
        $json = Request::json();

        $oldPassword = (string) Validator::str($json, 'old_password', '旧密码', 1, 64);
        $newPassword = (string) Validator::str($json, 'new_password', '新密码', 6, 32);
        $confirm = (string) Validator::str($json, 'new_password_confirm', '确认新密码', 6, 32);

        Captcha::verify($this->captchaInput($json));

        if ($newPassword !== $confirm) {
            throw new HttpException(400, '两次输入的新密码不一致');
        }
        if ($newPassword === $oldPassword) {
            throw new HttpException(422, '新密码不能与旧密码相同');
        }

        $user = User::findById((int) $current['id']);
        if ($user === null || !password_verify($oldPassword, (string) $user['password_hash'])) {
            throw new HttpException(422, '旧密码错误');
        }

        User::updatePassword((int) $user['id'], password_hash($newPassword, PASSWORD_DEFAULT));
        Response::ok(null, '密码修改成功');
    }

    /**
     * 提取验证码输入值（仅接受字符串）
     */
    private function captchaInput(array $json): ?string
    {
        $value = $json['captcha'] ?? null;
        return is_string($value) ? $value : null;
    }
}
