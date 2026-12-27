<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * 收藏模型
 *
 * 负责 favorites 表的数据访问：
 * - 收藏 / 取消收藏 / 是否已收藏
 * - 我的收藏分页（关联商家名称、Logo、楼层、评分等展示字段）
 */
class Favorite
{
    /**
     * 用户是否已收藏指定商家
     */
    public static function isFavorited(int $userId, int $merchantId): bool
    {
        $count = Database::fetchValue(
            'SELECT COUNT(*) FROM favorites WHERE user_id = ? AND merchant_id = ?',
            'ii',
            [$userId, $merchantId]
        );
        return (int) $count > 0;
    }

    /**
     * 新增收藏，返回自增主键
     */
    public static function add(int $userId, int $merchantId): int
    {
        return Database::insert(
            'INSERT INTO favorites (user_id, merchant_id) VALUES (?, ?)',
            'ii',
            [$userId, $merchantId]
        );
    }

    /**
     * 取消收藏
     *
     * @return int 受影响行数（0 表示原本未收藏）
     */
    public static function remove(int $userId, int $merchantId): int
    {
        return Database::execute(
            'DELETE FROM favorites WHERE user_id = ? AND merchant_id = ?',
            'ii',
            [$userId, $merchantId]
        );
    }

    /**
     * 商家被收藏总数
     */
    public static function countByMerchant(int $merchantId): int
    {
        return (int) Database::fetchValue(
            'SELECT COUNT(*) FROM favorites WHERE merchant_id = ?',
            'i',
            [$merchantId]
        );
    }

    /**
     * 我的收藏分页（按收藏时间倒序）
     *
     * @return array{list: array, total: int, page: int, page_size: int}
     */
    public static function paginate(int $userId, int $page, int $pageSize): array
    {
        $total = (int) Database::fetchValue(
            'SELECT COUNT(*) FROM favorites WHERE user_id = ?',
            'i',
            [$userId]
        );

        $rows = Database::fetchAll(
            'SELECT f.merchant_id, m.name, m.logo, m.floor_no, m.shop_no, f.created_at,
                    (SELECT ROUND(AVG(cm.rating), 1) FROM comments cm
                      WHERE cm.merchant_id = m.id AND cm.status = 1) AS rating
             FROM favorites f
             JOIN merchants m ON m.id = f.merchant_id
             WHERE f.user_id = ?
             ORDER BY f.created_at DESC, f.id DESC
             LIMIT ? OFFSET ?',
            'iii',
            [$userId, $pageSize, ($page - 1) * $pageSize]
        );

        $list = [];
        foreach ($rows as $row) {
            $list[] = [
                'merchant_id' => (int) $row['merchant_id'],
                'name' => $row['name'],
                'logo' => $row['logo'],
                'floor_no' => $row['floor_no'],
                'shop_no' => $row['shop_no'],
                'rating' => $row['rating'] === null ? 0.0 : round((float) $row['rating'], 1),
                'created_at' => $row['created_at'],
            ];
        }

        return ['list' => $list, 'total' => $total, 'page' => $page, 'page_size' => $pageSize];
    }
}
