<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Models\Comment;
use App\Models\Merchant;

/**
 * 评价控制器
 *
 * 用户侧：我的评价 / 发表评价 / 删除自己的评价；
 * 商家侧：本店评价列表 / 回复评价。
 */
class CommentController
{
    /**
     * GET /api/user/comments：我的评价分页
     */
    public function myComments(): void
    {
        $current = Auth::requireLogin();
        [$page, $pageSize] = Validator::page();
        Response::ok(Comment::paginateUser((int) $current['id'], $page, $pageSize));
    }

    /**
     * POST /api/user/comments：发表评价
     *
     * 目标商家须审核通过且营业中；同一用户对同一商家仅允许一条评价（重复 409）。
     */
    public function create(): void
    {
        $current = Auth::requireLogin();
        $json = Request::json();

        $merchantId = (int) Validator::int($json, 'merchant_id', '目标商家', 1);
        $rating = (int) Validator::int($json, 'rating', '评分', 1, 5);
        $content = (string) Validator::str($json, 'content', '评价内容', 5, 500);

        $merchant = Merchant::findById($merchantId);
        if ($merchant === null || !Merchant::isVisible($merchant)) {
            throw new HttpException(404, '商家不存在或暂不可评价');
        }
        if (Comment::exists((int) $current['id'], $merchantId)) {
            throw new HttpException(409, '您已评价过该商家');
        }

        $commentId = Comment::create((int) $current['id'], $merchantId, $rating, $content);
        Response::ok(['id' => $commentId], '评价成功');
    }

    /**
     * DELETE /api/user/comments/{id}：删除自己的评价（非本人 404）
     */
    public function delete(array $params): void
    {
        $current = Auth::requireLogin();
        $id = $this->parseId($params['id'] ?? '');

        $comment = Comment::findById($id);
        if ($comment === null || (int) $comment['user_id'] !== (int) $current['id']) {
            throw new HttpException(404, '评价不存在');
        }

        Comment::delete($id);
        Response::ok(null, '评价已删除');
    }

    /**
     * GET /api/merchant/comments：本店评价分页（可按已回复 / 未回复筛选）
     */
    public function merchantList(): void
    {
        $user = Auth::requireLogin();
        $shop = Merchant::findByUserId((int) $user['id']);
        if ($shop === null) {
            Response::ok(['list' => [], 'total' => 0, 'page' => 1, 'page_size' => 10]);
        }

        [$page, $pageSize] = Validator::page();
        $replied = null;
        $repliedParam = Request::query('replied');
        if ($repliedParam === '0') {
            $replied = false;
        } elseif ($repliedParam === '1') {
            $replied = true;
        }

        Response::ok(Comment::paginateMerchant((int) $shop['id'], $replied, $page, $pageSize));
    }

    /**
     * POST /api/merchant/comments/{id}/reply：回复本店评价（可多次回复覆盖）
     */
    public function reply(array $params): void
    {
        $user = Auth::requireLogin();
        $id = $this->parseId($params['id'] ?? '');

        $shop = Merchant::findByUserId((int) $user['id']);
        if ($shop === null) {
            throw new HttpException(404, '请先完善店铺资料');
        }

        $comment = Comment::findById($id);
        // 评价不存在或不属于本店，统一 404，避免泄露他人数据
        if ($comment === null || (int) $comment['merchant_id'] !== (int) $shop['id']) {
            throw new HttpException(404, '评价不存在');
        }

        $json = Request::json();
        $reply = (string) Validator::str($json, 'reply', '回复内容', 1, 300);

        Comment::updateReply($id, $reply);

        $updated = Comment::findById($id);
        Response::ok([
            'id' => (int) $updated['id'],
            'reply' => $updated['reply'],
            'replied_at' => $updated['replied_at'],
        ], '回复成功');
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
