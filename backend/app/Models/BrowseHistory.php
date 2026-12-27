<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * 浏览记录模型
 *
 * 负责 browse_history 表的数据访问：
 * - 记录 / 刷新浏览时间（同一用户同一商家保留一条）
 * - 我的浏览记录分页、清空
 */
class BrowseHistory
{
    /**
     * 记录浏览（同商家去重，仅刷新 viewed_at）
     */
    public static function touch(int $userId, int $merchantId): void
    {
        Database::execute(
            'INSERT INTO browse_history (user_id, merchant_id, viewed_at) VALUES (?, ?, NOW())
             ON DUPLICATE KEY UPDATE viewed_at = NOW()',
            'ii',
            [$userId, $merchantId]
        );
    }

    /**
     * 我的浏览记录分页（按浏览时间倒序）
     *
     * @return array{list: array, total: int, page: int, page_size: int}
     */
    public static function paginate(int $userId, int $page, int $pageSize): array
    {
        $total = (int) Database::fetchValue(
            'SELECT COUNT(*) FROM browse_history WHERE user_id = ?',
            'i',
            [$userId]
        );

        $rows = Database::fetchAll(
            'SELECT h.merchant_id, m.name, m.logo, m.floor_no, m.shop_no, h.viewed_at
             FROM browse_history h
             JOIN merchants m ON m.id = h.merchant_id
             WHERE h.user_id = ?
             ORDER BY h.viewed_at DESC, h.id DESC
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
                'viewed_at' => $row['viewed_at'],
            ];
        }

        return ['list' => $list, 'total' => $total, 'page' => $page, 'page_size' => $pageSize];
    }

    /**
     * 清空本人浏览记录
     *
     * @return int 删除行数
     */
    public static function clear(int $userId): int
    {
        return Database::execute('DELETE FROM browse_history WHERE user_id = ?', 'i', [$userId]);
    }
}
