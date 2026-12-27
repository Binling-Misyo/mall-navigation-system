<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\SearchTerms;

/**
 * 商家模型
 *
 * 负责 merchants 表的数据访问：
 * - 公开列表（仅审核通过且营业中）与后台列表（全部状态）
 * - 商家详情原始行（含分类名 / 评分 / 评论数 / 收藏数聚合）
 * - 列表项、详情的数据结构整形
 */
class Merchant
{
    /**
     * 按主键查询原始行
     */
    public static function findById(int $id): ?array
    {
        return Database::fetchOne('SELECT * FROM merchants WHERE id = ?', 'i', [$id]);
    }

    /**
     * 按商家账号查询（一个账号对应一家店）
     */
    public static function findByUserId(int $userId): ?array
    {
        return Database::fetchOne('SELECT * FROM merchants WHERE user_id = ?', 'i', [$userId]);
    }

    /**
     * 商家是否公开可见（审核通过且营业中）
     */
    public static function isVisible(array $merchant): bool
    {
        return (int) $merchant['audit_status'] === 1 && (int) $merchant['status'] === 1;
    }

    /**
     * 新增商家（商家首次保存店铺资料时创建），返回自增主键
     */
    public static function create(array $data): int
    {
        return Database::insert(
            'INSERT INTO merchants
                (user_id, name, category_id, address, floor_no, shop_no, lng, lat,
                 opening_hours, phone, description, logo, status, audit_status, audit_remark)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            'isisssddssssiis',
            [
                (int) $data['user_id'],
                $data['name'],
                (int) $data['category_id'],
                $data['address'],
                $data['floor_no'],
                $data['shop_no'],
                (float) $data['lng'],
                (float) $data['lat'],
                $data['opening_hours'],
                $data['phone'] ?? '',
                $data['description'] ?? '',
                $data['logo'] ?? '',
                (int) ($data['status'] ?? 1),
                (int) ($data['audit_status'] ?? 0),
                $data['audit_remark'] ?? '',
            ]
        );
    }

    /**
     * 按字段白名单部分更新商家
     *
     * @param array<string, mixed> $fields 列名 => 新值
     * @return int 受影响行数
     */
    public static function update(int $id, array $fields): int
    {
        if ($fields === []) {
            return 0;
        }
        /** @var array<string, string> $columnTypes 允许更新的列及绑定类型 */
        $columnTypes = [
            'name' => 's',
            'category_id' => 'i',
            'address' => 's',
            'floor_no' => 's',
            'shop_no' => 's',
            'lng' => 'd',
            'lat' => 'd',
            'opening_hours' => 's',
            'phone' => 's',
            'description' => 's',
            'logo' => 's',
            'status' => 'i',
            'audit_status' => 'i',
            'audit_remark' => 's',
        ];

        $sets = [];
        $types = '';
        $params = [];
        foreach ($columnTypes as $column => $type) {
            if (!array_key_exists($column, $fields)) {
                continue;
            }
            $sets[] = $column . ' = ?';
            $types .= $type;
            $params[] = $fields[$column];
        }
        if ($sets === []) {
            return 0;
        }
        $types .= 'i';
        $params[] = $id;

        return Database::execute(
            'UPDATE merchants SET ' . implode(', ', $sets) . ' WHERE id = ?',
            $types,
            $params
        );
    }

    /**
     * 更新营业状态（0 休息 / 1 营业）
     */
    public static function updateStatus(int $id, int $status): void
    {
        Database::execute('UPDATE merchants SET status = ? WHERE id = ?', 'ii', [$status, $id]);
    }

    /**
     * 更新审核状态与审核备注
     */
    public static function updateAudit(int $id, int $auditStatus, string $remark): void
    {
        Database::execute(
            'UPDATE merchants SET audit_status = ?, audit_remark = ? WHERE id = ?',
            'isi',
            [$auditStatus, $remark, $id]
        );
    }

    /**
     * 查询商家详情原始行（含分类名、评分、评论数、收藏数）
     */
    public static function findDetailRow(int $id): ?array
    {
        return Database::fetchOne(
            'SELECT m.*, c.name AS category_name,
                    (SELECT ROUND(AVG(cm.rating), 1) FROM comments cm
                      WHERE cm.merchant_id = m.id AND cm.status = 1) AS rating,
                    (SELECT COUNT(*) FROM comments cm
                      WHERE cm.merchant_id = m.id AND cm.status = 1) AS comment_count,
                    (SELECT COUNT(*) FROM favorites f WHERE f.merchant_id = m.id) AS favorite_count
             FROM merchants m
             JOIN categories c ON c.id = m.category_id
             WHERE m.id = ?',
            'i',
            [$id]
        );
    }

    /**
     * 公开商家分页（仅审核通过且营业中）
     *
     * @param string $sort default(收藏数) / rating(评分) / newest(最新)
     * @return array{list: array, total: int, page: int, page_size: int}
     */
    public static function paginatePublic(
        ?string $keyword,
        ?int $categoryId,
        string $sort,
        int $page,
        int $pageSize
    ): array {
        $where = ['m.audit_status = 1', 'm.status = 1'];
        $types = '';
        $params = [];

        if ($keyword !== null && $keyword !== '') {
            // 同义词扩展 + 商家资料 / 在售商品 / 分类名 多列模糊匹配（搜「手机」可命中华为、小米等）
            $terms = SearchTerms::expand($keyword);
            [$shopSql, $shopTypes, $shopParams] = SearchTerms::likeAny(
                ['m.name', 'm.address', 'm.shop_no', 'm.description', 'm.search_tags'],
                $terms
            );
            [$prodSql, $prodTypes, $prodParams] = SearchTerms::likeAny(
                ['p.name', 'p.description', 'p.search_tags'],
                $terms
            );
            [$catSql, $catTypes, $catParams] = SearchTerms::likeAny(['c2.name'], $terms);
            $where[] = '(' . $shopSql
                . ' OR EXISTS (SELECT 1 FROM products p
                                WHERE p.merchant_id = m.id
                                  AND p.audit_status = 1 AND p.status = 1
                                  AND ' . $prodSql . ')'
                . ' OR EXISTS (SELECT 1 FROM categories c2
                                WHERE c2.id = m.category_id AND ' . $catSql . '))';
            $types .= $shopTypes . $prodTypes . $catTypes;
            $params = array_merge($params, $shopParams, $prodParams, $catParams);
        }
        if ($categoryId !== null) {
            $where[] = 'm.category_id = ?';
            $types .= 'i';
            $params[] = $categoryId;
        }
        $whereSql = implode(' AND ', $where);
        $total = (int) Database::fetchValue(
            'SELECT COUNT(*) FROM merchants m WHERE ' . $whereSql,
            $types,
            $params
        );

        $orderSql = match ($sort) {
            'rating' => 'rating DESC, m.id DESC',
            'newest' => 'm.created_at DESC, m.id DESC',
            default => 'favorite_count DESC, m.id DESC',
        };

        $rows = Database::fetchAll(
            'SELECT m.id, m.name, m.category_id, c.name AS category_name, m.address, m.floor_no,
                    m.shop_no, m.logo, m.opening_hours, m.lng, m.lat,
                    (SELECT ROUND(AVG(cm.rating), 1) FROM comments cm
                      WHERE cm.merchant_id = m.id AND cm.status = 1) AS rating,
                    (SELECT COUNT(*) FROM comments cm
                      WHERE cm.merchant_id = m.id AND cm.status = 1) AS comment_count,
                    (SELECT COUNT(*) FROM favorites f WHERE f.merchant_id = m.id) AS favorite_count
             FROM merchants m
             JOIN categories c ON c.id = m.category_id
             WHERE ' . $whereSql . '
             ORDER BY ' . $orderSql . '
             LIMIT ? OFFSET ?',
            $types . 'ii',
            array_merge($params, [$pageSize, ($page - 1) * $pageSize])
        );

        return [
            // 附加经纬度：前台卡片据此计算「距我多远」（详情接口另行返回 lng/lat）
            'list' => array_map(static function (array $row): array {
                $item = self::shapeList($row);
                $item['lng'] = (float) $row['lng'];
                $item['lat'] = (float) $row['lat'];
                return $item;
            }, $rows),
            'total' => $total,
            'page' => $page,
            'page_size' => $pageSize,
        ];
    }

    /**
     * 管理后台商家分页（含全部审核 / 营业状态）
     *
     * @return array{list: array, total: int, page: int, page_size: int}
     */
    public static function paginateAdmin(
        ?string $keyword,
        ?int $categoryId,
        ?int $auditStatus,
        int $page,
        int $pageSize
    ): array {
        [$whereSql, $types, $params] = self::adminFilters($keyword, $categoryId, $auditStatus);

        $total = (int) Database::fetchValue(
            'SELECT COUNT(*) FROM merchants m WHERE ' . $whereSql,
            $types,
            $params
        );

        $rows = Database::fetchAll(
            'SELECT m.id, m.name, m.category_id, c.name AS category_name, m.address, m.floor_no,
                    m.shop_no, m.logo, m.opening_hours, m.status, m.audit_status, m.audit_remark,
                    m.user_id, m.created_at,
                    (SELECT ROUND(AVG(cm.rating), 1) FROM comments cm
                      WHERE cm.merchant_id = m.id AND cm.status = 1) AS rating,
                    (SELECT COUNT(*) FROM comments cm
                      WHERE cm.merchant_id = m.id AND cm.status = 1) AS comment_count,
                    (SELECT COUNT(*) FROM favorites f WHERE f.merchant_id = m.id) AS favorite_count
             FROM merchants m
             JOIN categories c ON c.id = m.category_id
             WHERE ' . $whereSql . '
             ORDER BY m.id DESC
             LIMIT ? OFFSET ?',
            $types . 'ii',
            array_merge($params, [$pageSize, ($page - 1) * $pageSize])
        );

        return [
            'list' => array_map([self::class, 'shapeAdminList'], $rows),
            'total' => $total,
            'page' => $page,
            'page_size' => $pageSize,
        ];
    }

    /**
     * 导出商家 CSV 的原始行（不分页）
     */
    public static function rowsForExport(?string $keyword, ?int $categoryId, ?int $auditStatus): array
    {
        [$whereSql, $types, $params] = self::adminFilters($keyword, $categoryId, $auditStatus);

        return Database::fetchAll(
            'SELECT m.id, m.name, c.name AS category_name, m.floor_no, m.shop_no, m.address,
                    m.opening_hours, m.audit_status, m.created_at,
                    (SELECT ROUND(AVG(cm.rating), 1) FROM comments cm
                      WHERE cm.merchant_id = m.id AND cm.status = 1) AS rating,
                    (SELECT COUNT(*) FROM favorites f WHERE f.merchant_id = m.id) AS favorite_count
             FROM merchants m
             JOIN categories c ON c.id = m.category_id
             WHERE ' . $whereSql . '
             ORDER BY m.id ASC',
            $types,
            $params
        );
    }

    /**
     * 后台商家列表 / 导出的公共筛选条件
     *
     * @return array{0: string, 1: string, 2: array} [where 子句, 类型串, 参数]
     */
    private static function adminFilters(?string $keyword, ?int $categoryId, ?int $auditStatus): array
    {
        $where = ['1 = 1'];
        $types = '';
        $params = [];

        if ($keyword !== null && $keyword !== '') {
            $where[] = '(m.name LIKE ? OR m.address LIKE ? OR m.shop_no LIKE ?)';
            $like = '%' . $keyword . '%';
            $types .= 'sss';
            array_push($params, $like, $like, $like);
        }
        if ($categoryId !== null) {
            $where[] = 'm.category_id = ?';
            $types .= 'i';
            $params[] = $categoryId;
        }
        if ($auditStatus !== null) {
            $where[] = 'm.audit_status = ?';
            $types .= 'i';
            $params[] = $auditStatus;
        }

        return [implode(' AND ', $where), $types, $params];
    }

    /**
     * 列表项整形（公开列表与后台列表共用的基础字段）
     */
    public static function shapeList(array $row): array
    {
        return [
            'id' => (int) $row['id'],
            'name' => $row['name'],
            'category_id' => (int) $row['category_id'],
            'category_name' => (string) ($row['category_name'] ?? ''),
            'address' => $row['address'],
            'floor_no' => $row['floor_no'],
            'shop_no' => $row['shop_no'],
            'logo' => $row['logo'],
            'opening_hours' => $row['opening_hours'],
            'rating' => self::shapeRating($row['rating'] ?? null),
            'comment_count' => (int) ($row['comment_count'] ?? 0),
            'favorite_count' => (int) ($row['favorite_count'] ?? 0),
        ];
    }

    /**
     * 后台列表项整形（基础字段 + 审核 / 归属信息）
     */
    public static function shapeAdminList(array $row): array
    {
        $data = self::shapeList($row);
        $data['audit_status'] = (int) $row['audit_status'];
        $data['audit_remark'] = $row['audit_remark'];
        $data['status'] = (int) $row['status'];
        $data['user_id'] = (int) $row['user_id'];
        $data['created_at'] = $row['created_at'];
        return $data;
    }

    /**
     * 商家详情整形
     *
     * @param array  $row        详情原始行（findDetailRow 的返回值）
     * @param array  $images     店铺图片路径列表
     * @param array  $promotions 有效优惠列表
     * @param bool   $favorited  当前用户是否已收藏（未登录恒为 false）
     * @param bool   $withAudit  是否附带审核 / 归属字段（商家后台、管理后台使用）
     */
    public static function shapeDetail(
        array $row,
        array $images,
        array $promotions,
        bool $favorited,
        bool $withAudit = false
    ): array {
        $data = self::shapeList($row);
        $data['lng'] = (float) $row['lng'];
        $data['lat'] = (float) $row['lat'];
        $data['phone'] = $row['phone'];
        $data['description'] = $row['description'];
        $data['status'] = (int) $row['status'];
        if ($withAudit) {
            $data['audit_status'] = (int) $row['audit_status'];
            $data['audit_remark'] = $row['audit_remark'];
            $data['user_id'] = (int) $row['user_id'];
            $data['created_at'] = $row['created_at'];
        }
        $data['images'] = array_values($images);
        $data['promotions'] = $promotions;
        $data['favorited'] = $favorited;
        return $data;
    }

    /**
     * 评分整形：AVG 为空时按 0，保留 1 位小数
     */
    private static function shapeRating(mixed $rating): float
    {
        return $rating === null || $rating === '' ? 0.0 : round((float) $rating, 1);
    }
}
