<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Config;
use App\Core\Crypto;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Upload;
use App\Core\Validator;
use App\Models\BrowseHistory;
use App\Models\Favorite;
use App\Models\Merchant;
use App\Models\User;

/**
 * 用户中心控制器
 *
 * 个人资料、头像上传、收藏、浏览记录（评价相关接口见 CommentController）。
 * 允许角色：user / merchant / admin。
 */
class UserController
{
    /**
     * PUT /api/user/profile：修改资料（昵称必填，手机号可清空）
     */
    public function updateProfile(): void
    {
        $current = Auth::requireLogin();
        $json = Request::json();

        $nickname = (string) Validator::str($json, 'nickname', '昵称', 1, 20);
        $phone = Validator::phone($json, 'phone');

        // phone 字段缺省时保持原值；显式传空串表示清除
        $phoneCipher = array_key_exists('phone', $json)
            ? ($phone === null ? '' : Crypto::encrypt($phone))
            : null;

        User::updateProfile((int) $current['id'], $nickname, $phoneCipher);

        $user = User::findById((int) $current['id']);
        Response::ok(User::toPublic($user), '资料已更新');
    }

    /**
     * POST /api/user/avatar：上传头像（jpg/png/webp，≤2MB），旧头像文件删除
     */
    public function uploadAvatar(): void
    {
        $current = Auth::requireLogin();

        $file = Request::file('avatar');
        if ($file === null) {
            throw new HttpException(400, '请选择头像文件');
        }

        $maxBytes = (int) Config::get('upload.avatar_max', 2 * 1024 * 1024);
        $path = Upload::save($file, 'avatars', $maxBytes);

        User::updateAvatar((int) $current['id'], $path);
        Upload::delete($current['avatar'] ?? '');

        Response::ok(['avatar' => $path], '头像已更新');
    }

    /**
     * GET /api/user/favorites：我的收藏分页
     */
    public function favorites(): void
    {
        $current = Auth::requireLogin();
        [$page, $pageSize] = Validator::page();
        Response::ok(Favorite::paginate((int) $current['id'], $page, $pageSize));
    }

    /**
     * POST /api/user/favorites/{merchant_id}：收藏商家（重复收藏 409）
     */
    public function addFavorite(array $params): void
    {
        $current = Auth::requireLogin();
        $merchantId = $this->parseId($params['merchant_id'] ?? '');

        $merchant = Merchant::findById($merchantId);
        if ($merchant === null) {
            throw new HttpException(404, '商家不存在');
        }
        if (Favorite::isFavorited((int) $current['id'], $merchantId)) {
            throw new HttpException(409, '已收藏该商家');
        }

        Favorite::add((int) $current['id'], $merchantId);
        Response::ok(null, '收藏成功');
    }

    /**
     * DELETE /api/user/favorites/{merchant_id}：取消收藏（未收藏 404）
     */
    public function removeFavorite(array $params): void
    {
        $current = Auth::requireLogin();
        $merchantId = $this->parseId($params['merchant_id'] ?? '');

        if (Favorite::remove((int) $current['id'], $merchantId) === 0) {
            throw new HttpException(404, '未收藏该商家');
        }
        Response::ok(null, '已取消收藏');
    }

    /**
     * GET /api/user/history：我的浏览记录分页
     */
    public function history(): void
    {
        $current = Auth::requireLogin();
        [$page, $pageSize] = Validator::page();
        Response::ok(BrowseHistory::paginate((int) $current['id'], $page, $pageSize));
    }

    /**
     * POST /api/user/history/{merchant_id}：记录 / 刷新浏览时间
     */
    public function addHistory(array $params): void
    {
        $current = Auth::requireLogin();
        $merchantId = $this->parseId($params['merchant_id'] ?? '');

        if (Merchant::findById($merchantId) === null) {
            throw new HttpException(404, '商家不存在');
        }

        BrowseHistory::touch((int) $current['id'], $merchantId);
        Response::ok(null);
    }

    /**
     * DELETE /api/user/history：清空本人浏览记录
     */
    public function clearHistory(): void
    {
        $current = Auth::requireLogin();
        BrowseHistory::clear((int) $current['id']);
        Response::ok(null, '浏览记录已清空');
    }

    /**
     * 解析路径参数为正整数（格式非法视为资源不存在）
     */
    private function parseId(string $value): int
    {
        if (!ctype_digit($value) || (int) $value <= 0) {
            throw new HttpException(404, '资源不存在');
        }
        return (int) $value;
    }
}
