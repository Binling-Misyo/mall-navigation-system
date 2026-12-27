<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * 评价模型
 *
 * 负责 comments 表的数据访问：
 * - 发表 / 删除评价，商家回复，显示状态
 * - 公开评价列表、商家后台列表、我的评价、管理后台列表、CSV 导出行
 * - 评分统计与近 7 天评价趋势
 */
class Comment
{
    /**
     * 按主键查询评价原始行
     */
    public static function findById(int $id): ?array
    {
        return Database::fetchOne('SELECT * FROM comments WHERE id = ?', 'i', [$id]);
    }

    /**
     * 用户是否已评价过指定商家（同一用户同一商家仅一条）
     */
    public static function exists(int $userId, int $merchantId): bool
    {
        $count = Database::fetchValue(
            'SELECT COUNT(*) FROM comments WHERE user_id = ? AND merchant_id = ?',
            'ii',
            [$userId, $merchantId]
        );
        return (int) $count > 0;
    }

    /**
     * 新增评价，返回自增主键
     */
    public static function create(int $userId, int $merchantId, int $rating, string $content): int
    {
        return Database::insert(
            'INSERT INTO comments (user_id, merchant_id, rating, content, reply, status)
             VALUES (?, ?, ?, ?, \'\', 1)',
            'iiis',
            [$userId, $merchantId, $rating, $content]
        );
    }

    /**
     * 删除评价（物理删除）
     */
    public static function delete(int $id): void
    {
        Database::execute('DELETE FROM comments WHERE id = ?', 'i', [$id]);
    }

    /**
     * 商家回复评价（可多次回复覆盖，同时刷新回复时间）
     */
    public static function updateReply(int $id, string $reply): void
    {
        Database::execute(
            'UPDATE comments SET reply = ?, replied_at = NOW() WHERE id = ?',
            'si',
            [$reply, $id]
        );
    }

    /**
     * 显示 / 隐藏评价
     */
    public static function updateStatus(int $id, int $status): void
    {
        Database::execute('UPDATE comments SET status = ? WHERE id = ?', 'ii', [$status, $id]);
    }

    /**
     * 商家公开评价分页（仅显示中，含用户昵称头像）
     *
     * @return array{list: array, total: int, page: int, page_size: int}
     */
    public static function paginatePublic(int $merchantId, int $page, int $pageSize): array
    {
        $total = (int) Database::fetchValue(
            'SELECT COUNT(*) FROM comments WHERE merchant_id = ? AND status = 1',
            'i',
            [$merchantId]
        );

        $rows = Database::fetchAll(
            'SELECT cm.id, cm.rating, cm.content, cm.reply, cm.replied_at, cm.created_at,
                    u.id AS user_id, u.nickname, u.avatar
             FROM comments cm
             JOIN users u ON u.id = cm.user_id
             WHERE cm.merchant_id = ? AND cm.status = 1
             ORDER BY cm.created_at DESC, cm.id DESC
             LIMIT ? OFFSET ?',
            'iii',
            [$merchantId, $pageSize, ($page - 1) * $pageSize]
        );

        return [
            'list' => array_map([self::class, 'shapeView'], $rows),
            'total' => $total,
            'page' => $page,
            'page_size' => $pageSize,
        ];
    }

    /**
     * 商家后台评价分页（含隐藏评价，可按是否已回复筛选）
     *
     * @param bool|null $replied true 已回复 / false 未回复 / null 全部
     * @return array{list: array, total: int, page: int, page_size: int}
     */
    public static function paginateMerchant(int $merchantId, ?bool $replied, int $page, int $pageSize): array
    {
        $where = ['cm.merchant_id = ?'];
        $types = 'i';
        $params = [$merchantId];

        if ($replied === true) {
            $where[] = 'cm.reply <> \'\'';
        } elseif ($replied === false) {
            $where[] = 'cm.reply = \'\'';
        }
        $whereSql = implode(' AND ', $where);

        $total = (int) Database::fetchValue(
            'SELECT COUNT(*) FROM comments cm WHERE ' . $whereSql,
            $types,
            $params
        );

        $rows = Database::fetchAll(
            'SELECT cm.id, cm.rating, cm.content, cm.reply, cm.replied_at, cm.status, cm.created_at,
                    u.id AS user_id, u.nickname, u.avatar
             FROM comments cm
             JOIN users u ON u.id = cm.user_id
             WHERE ' . $whereSql . '
             ORDER BY cm.created_at DESC, cm.id DESC
             LIMIT ? OFFSET ?',
            $types . 'ii',
            array_merge($params, [$pageSize, ($page - 1) * $pageSize])
        );

        $list = [];
        foreach ($rows as $row) {
            $item = self::shapeView($row);
            $item['status'] = (int) $row['status'];
            $list[] = $item;
        }

        return ['list' => $list, 'total' => $total, 'page' => $page, 'page_size' => $pageSize];
    }

    /**
     * 我的评价分页（按时间倒序）
     *
     * @return array{list: array, total: int, page: int, page_size: int}
     */
    public static function paginateUser(int $userId, int $page, int $pageSize): array
    {
        $total = (int) Database::fetchValue(
            'SELECT COUNT(*) FROM comments WHERE user_id = ?',
            'i',
            [$userId]
        );

        $rows = Database::fetchAll(
            'SELECT cm.id, cm.merchant_id, m.name AS merchant_name, cm.rating, cm.content,
                    cm.reply, cm.status, cm.created_at
             FROM comments cm
             JOIN merchants m ON m.id = cm.merchant_id
             WHERE cm.user_id = ?
             ORDER BY cm.created_at DESC, cm.id DESC
             LIMIT ? OFFSET ?',
            'iii',
            [$userId, $pageSize, ($page - 1) * $pageSize]
        );

        $list = [];
        foreach ($rows as $row) {
            $list[] = [
                'id' => (int) $row['id'],
                'merchant_id' => (int) $row['merchant_id'],
                'merchant_name' => $row['merchant_name'],
                'rating' => (int) $row['rating'],
                'content' => $row['content'],
                'reply' => $row['reply'],
                'status' => (int) $row['status'],
                'created_at' => $row['created_at'],
            ];
        }

        return ['list' => $list, 'total' => $total, 'page' => $page, 'page_size' => $pageSize];
    }

    /**
     * 管理后台评价分页（可按商家 / 内容关键字 / 状态筛选）
     *
     * @return array{list: array, total: int, page: int, page_size: int}
     */
    public static function paginateAdmin(
        ?int $merchantId,
        ?string $keyword,
        ?int $status,
        int $page,
        int $pageSize
    ): array {
        [$whereSql, $types, $params] = self::adminFilters($merchantId, $keyword, $status);

        $total = (int) Database::fetchValue(
            'SELECT COUNT(*) FROM comments cm WHERE ' . $whereSql,
            $types,
            $params
        );

        $rows = Database::fetchAll(
            'SELECT cm.id, cm.merchant_id, m.name AS merchant_name, cm.user_id,
                    u.nickname, u.avatar, cm.rating, cm.content, cm.reply, cm.replied_at,
                    cm.status, cm.created_at
             FROM comments cm
             JOIN merchants m ON m.id = cm.merchant_id
             JOIN users u ON u.id = cm.user_id
             WHERE ' . $whereSql . '
             ORDER BY cm.created_at DESC, cm.id DESC
             LIMIT ? OFFSET ?',
            $types . 'ii',
            array_merge($params, [$pageSize, ($page - 1) * $pageSize])
        );

        $list = [];
        foreach ($rows as $row) {
            $list[] = [
                'id' => (int) $row['id'],
                'merchant_id' => (int) $row['merchant_id'],
                'merchant_name' => $row['merchant_name'],
                'user_id' => (int) $row['user_id'],
                'nickname' => $row['nickname'],
                'avatar' => $row['avatar'],
                'rating' => (int) $row['rating'],
                'content' => $row['content'],
                'reply' => $row['reply'],
                'replied_at' => $row['replied_at'],
                'status' => (int) $row['status'],
                'created_at' => $row['created_at'],
            ];
        }

        return ['list' => $list, 'total' => $total, 'page' => $page, 'page_size' => $pageSize];
    }

    /**
     * 导出评价 CSV 的原始行（不分页）
     */
    public static function rowsForExport(?int $merchantId, ?int $status): array
    {
        [$whereSql, $types, $params] = self::adminFilters($merchantId, null, $status);

        return Database::fetchAll(
            'SELECT cm.id, m.name AS merchant_name, u.nickname, cm.rating, cm.content,
                    cm.reply, cm.status, cm.created_at
             FROM comments cm
             JOIN merchants m ON m.id = cm.merchant_id
             JOIN users u ON u.id = cm.user_id
             WHERE ' . $whereSql . '
             ORDER BY cm.id ASC',
            $types,
            $params
        );
    }

    /**
     * 商家评价总数（仅显示中的评价）
     */
    public static function countByMerchant(int $merchantId): int
    {
        return (int) Database::fetchValue(
            'SELECT COUNT(*) FROM comments WHERE merchant_id = ? AND status = 1',
            'i',
            [$merchantId]
        );
    }

    /**
     * 商家未回复评价数（仅显示中的评价）
     */
    public static function countUnreplied(int $merchantId): int
    {
        return (int) Database::fetchValue(
            'SELECT COUNT(*) FROM comments WHERE merchant_id = ? AND status = 1 AND reply = \'\'',
            'i',
            [$merchantId]
        );
    }

    /**
     * 商家平均评分（保留 1 位小数，无评价按 0）
     */
    public static function avgRating(int $merchantId): float
    {
        $value = Database::fetchValue(
            'SELECT ROUND(AVG(rating), 1) FROM comments WHERE merchant_id = ? AND status = 1',
            'i',
            [$merchantId]
        );
        return $value === null ? 0.0 : round((float) $value, 1);
    }

    /**
     * 近 7 天评价趋势（含今天，缺失日期补 0）
     *
     * @param int $merchantId 商家 ID；传 0 表示不存在的商家（返回全 0）
     * @param bool $global true 表示统计全站（管理后台使用），忽略商家过滤
     * @return array<int, array{date: string, count: int}>
     */
    public static function trend7d(int $merchantId = 0, bool $global = false): array
    {
        $start = date('Y-m-d', strtotime('-6 days')) . ' 00:00:00';

        if ($global) {
            $rows = Database::fetchAll(
                'SELECT DATE(created_at) AS day, COUNT(*) AS total
                 FROM comments
                 WHERE created_at >= ?
                 GROUP BY DATE(created_at)',
                's',
                [$start]
            );
        } else {
            $rows = Database::fetchAll(
                'SELECT DATE(created_at) AS day, COUNT(*) AS total
                 FROM comments
                 WHERE merchant_id = ? AND status = 1 AND created_at >= ?
                 GROUP BY DATE(created_at)',
                'is',
                [$merchantId, $start]
            );
        }

        $map = [];
        foreach ($rows as $row) {
            $map[(string) $row['day']] = (int) $row['total'];
        }

        $trend = [];
        for ($i = 6; $i >= 0; $i--) {
            $day = date('Y-m-d', strtotime('-' . $i . ' days'));
            $trend[] = ['date' => $day, 'count' => $map[$day] ?? 0];
        }
        return $trend;
    }

    /**
     * 管理后台 / 导出的公共筛选条件
     *
     * @return array{0: string, 1: string, 2: array} [where 子句, 类型串, 参数]
     */
    private static function adminFilters(?int $merchantId, ?string $keyword, ?int $status): array
    {
        $where = ['1 = 1'];
        $types = '';
        $params = [];

        if ($merchantId !== null) {
            $where[] = 'cm.merchant_id = ?';
            $types .= 'i';
            $params[] = $merchantId;
        }
        if ($keyword !== null && $keyword !== '') {
            $where[] = 'cm.content LIKE ?';
            $types .= 's';
            $params[] = '%' . $keyword . '%';
        }
        if ($status !== null) {
            $where[] = 'cm.status = ?';
            $types .= 'i';
            $params[] = $status;
        }

        return [implode(' AND ', $where), $types, $params];
    }

    /**
     * 公开评价项整形（含 user 对象）
     */
    private static function shapeView(array $row): array
    {
        return [
            'id' => (int) $row['id'],
            'rating' => (int) $row['rating'],
            'content' => $row['content'],
            'reply' => $row['reply'],
            'replied_at' => $row['replied_at'],
            'created_at' => $row['created_at'],
            'user' => [
                'id' => (int) $row['user_id'],
                'nickname' => $row['nickname'],
                'avatar' => $row['avatar'],
            ],
        ];
    }
}
