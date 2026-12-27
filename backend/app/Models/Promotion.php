<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * 优惠信息模型
 *
 * 负责 promotions 表的数据访问：
 * - 商家后台优惠分页与增删改
 * - 前台详情页有效优惠（上架且当前日期在有效期内，未填日期视为长期有效）
 */
class Promotion
{
    /**
     * 商家后台优惠分页
     *
     * @return array{list: array, total: int, page: int, page_size: int}
     */
    public static function paginateByMerchant(int $merchantId, int $page, int $pageSize): array
    {
        $total = (int) Database::fetchValue(
            'SELECT COUNT(*) FROM promotions WHERE merchant_id = ?',
            'i',
            [$merchantId]
        );

        $rows = Database::fetchAll(
            'SELECT id, title, content, start_at, end_at, status, created_at
             FROM promotions
             WHERE merchant_id = ?
             ORDER BY id DESC
             LIMIT ? OFFSET ?',
            'iii',
            [$merchantId, $pageSize, ($page - 1) * $pageSize]
        );

        $list = [];
        foreach ($rows as $row) {
            $list[] = [
                'id' => (int) $row['id'],
                'title' => $row['title'],
                'content' => $row['content'],
                'start_at' => $row['start_at'],
                'end_at' => $row['end_at'],
                'status' => (int) $row['status'],
                'created_at' => $row['created_at'],
            ];
        }

        return ['list' => $list, 'total' => $total, 'page' => $page, 'page_size' => $pageSize];
    }

    /**
     * 前台商家详情有效优惠列表
     *
     * 条件：status=1 且（未填开始日期或已到开始日期）且（未填结束日期或未过结束日期）
     */
    public static function activeByMerchant(int $merchantId): array
    {
        $rows = Database::fetchAll(
            'SELECT id, title, content, start_at, end_at
             FROM promotions
             WHERE merchant_id = ? AND status = 1
               AND (start_at IS NULL OR start_at <= CURDATE())
               AND (end_at IS NULL OR end_at >= CURDATE())
             ORDER BY id DESC',
            'i',
            [$merchantId]
        );

        $list = [];
        foreach ($rows as $row) {
            $list[] = [
                'id' => (int) $row['id'],
                'title' => $row['title'],
                'content' => $row['content'],
                'start_at' => $row['start_at'],
                'end_at' => $row['end_at'],
            ];
        }
        return $list;
    }

    /**
     * 按主键查询优惠
     */
    public static function findById(int $id): ?array
    {
        return Database::fetchOne('SELECT * FROM promotions WHERE id = ?', 'i', [$id]);
    }

    /**
     * 新增优惠，返回自增主键
     */
    public static function create(
        int $merchantId,
        string $title,
        string $content,
        ?string $startAt,
        ?string $endAt,
        int $status
    ): int {
        return Database::insert(
            'INSERT INTO promotions (merchant_id, title, content, start_at, end_at, status)
             VALUES (?, ?, ?, ?, ?, ?)',
            'issssi',
            [$merchantId, $title, $content, $startAt, $endAt, $status]
        );
    }

    /**
     * 更新优惠（全量更新）
     */
    public static function update(
        int $id,
        string $title,
        string $content,
        ?string $startAt,
        ?string $endAt,
        int $status
    ): void {
        Database::execute(
            'UPDATE promotions SET title = ?, content = ?, start_at = ?, end_at = ?, status = ? WHERE id = ?',
            'ssssii',
            [$title, $content, $startAt, $endAt, $status, $id]
        );
    }

    /**
     * 删除优惠
     */
    public static function delete(int $id): void
    {
        Database::execute('DELETE FROM promotions WHERE id = ?', 'i', [$id]);
    }

    /**
     * 商家优惠总数
     */
    public static function countByMerchant(int $merchantId): int
    {
        return (int) Database::fetchValue(
            'SELECT COUNT(*) FROM promotions WHERE merchant_id = ?',
            'i',
            [$merchantId]
        );
    }
}
